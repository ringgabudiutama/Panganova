<?php
declare(strict_types=1);

/**
 * Pekerjaan rutin yang dijalankan otomatis (paling sering sekali per menit):
 * - produk lewat tanggal kedaluwarsa dinonaktifkan dari etalase
 * - pembayaran QRIS yang lewat batas waktu dibatalkan dan stok dikembalikan
 * - pesanan yang tidak diambil sampai batas jam ambil dibatalkan
 */
final class Housekeeping
{
    public static function run(bool $force = false): void
    {
        $stamp = sys_get_temp_dir() . '/panganova-hk-' . md5(ROOT);
        if (!$force && is_file($stamp) && filemtime($stamp) > time() - 60) {
            db(); // tetap cek koneksi
            return;
        }
        @touch($stamp);
        $pdo = db();
        $pdo->beginTransaction();
        try {
            // 1. batch kedaluwarsa
            $exp = q("UPDATE stock_batches SET status = 'kedaluwarsa' WHERE status = 'aktif' AND expiry_date < CURRENT_DATE RETURNING id, product_id, qty");
            foreach ($exp as $b) {
                run('UPDATE listings SET active = FALSE WHERE batch_id = ?', [$b['id']]);
                $p = q1('SELECT p.name, s.user_id FROM products p JOIN stores s ON s.id = p.store_id WHERE p.id = ?', [$b['product_id']]);
                if ($p && $b['qty'] > 0) {
                    notify((int) $p['user_id'], 'stok', 'Produk dinonaktifkan otomatis', $p['name'] . ' (' . $b['qty'] . ' pcs) lewat tanggal kedaluwarsa. Tarik dari rak lalu catat.', '/mitra/stok?f=lewat');
                }
            }
            // 2. stok habis
            $habis = q("UPDATE stock_batches SET status = 'habis' WHERE status = 'aktif' AND qty = 0 RETURNING id");
            foreach ($habis as $b) run('UPDATE listings SET active = FALSE WHERE batch_id = ?', [$b['id']]);

            // 2b. tayang otomatis untuk toko yang mengaktifkannya (H-3 ke bawah, potongan sesuai saran Nova)
            $auto = q("SELECT b.*, p.normal_price, p.name, s.id AS sid, s.user_id FROM stock_batches b JOIN products p ON p.id = b.product_id JOIN stores s ON s.id = p.store_id
                       LEFT JOIN listings l ON l.batch_id = b.id
                       WHERE s.auto_publish AND NOT s.paused AND b.status = 'aktif' AND b.qty > 0 AND b.expiry_date <= CURRENT_DATE + 3 AND l.id IS NULL");
            foreach ($auto as $b) {
                $pr = Prediksi::untukBatch($b, (int) $b['normal_price']);
                $d = max(10, (int) $pr['saran']);
                $harga = harga_listing((int) $b['normal_price'], $d);
                run('INSERT INTO listings (batch_id, discount_pct, price, active) VALUES (?, ?, ?, TRUE) ON CONFLICT (batch_id) DO NOTHING', [$b['id'], $d, $harga]);
                notify((int) $b['user_id'], 'stok', 'Tayang otomatis', $b['name'] . ' ditayangkan ' . rupiah($harga) . ' (−' . $d . '%) sesuai saran Nova.', '/mitra/prediksi/' . $b['id']);
            }

            // 3. QRIS lewat waktu
            $pays = q("UPDATE payments SET status = 'kedaluwarsa' WHERE status = 'menunggu' AND method = 'qris' AND expires_at < now() RETURNING id");
            foreach ($pays as $pay) {
                foreach (q("SELECT id FROM orders WHERE payment_id = ? AND status = 'menunggu_bayar'", [$pay['id']]) as $o) {
                    self::cancelOrder((int) $o['id'], 'Waktu pembayaran QRIS habis.', false);
                }
            }
            // 4. pesanan tidak diambil (toleransi 15 menit setelah jam ambil berakhir)
            $late = q("SELECT id FROM orders WHERE status IN ('disiapkan', 'siap_diambil') AND (pickup_date + pickup_end) < (now() AT TIME ZONE current_setting('TimeZone')) - interval '15 minutes'");
            foreach ($late as $o) {
                self::cancelOrder((int) $o['id'], 'Pesanan tidak diambil sampai batas jam ambil.', true);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Batalkan pesanan, kembalikan stok ke batch yang masih aktif, beri tahu pembeli & toko. */
    public static function cancelOrder(int $orderId, string $reason, bool $refund): void
    {
        $o = q1('SELECT o.*, s.user_id AS store_user, s.name AS store_name FROM orders o JOIN stores s ON s.id = o.store_id WHERE o.id = ?', [$orderId]);
        if (!$o || in_array($o['status'], ['selesai', 'dibatalkan'], true)) return;
        run("UPDATE orders SET status = 'dibatalkan', cancel_reason = ? WHERE id = ?", [$reason, $orderId]);
        foreach (q('SELECT oi.qty, l.batch_id FROM order_items oi JOIN listings l ON l.id = oi.listing_id WHERE oi.order_id = ?', [$orderId]) as $it) {
            run("UPDATE stock_batches SET qty = qty + ?, status = CASE WHEN status = 'habis' AND expiry_date >= CURRENT_DATE THEN 'aktif' ELSE status END WHERE id = ?", [$it['qty'], $it['batch_id']]);
            run("UPDATE listings l SET active = TRUE FROM stock_batches b WHERE l.batch_id = b.id AND b.id = ? AND b.status = 'aktif'", [$it['batch_id']]);
        }
        $paid = $o['paid_at'] !== null;
        $body = $reason . ($refund && $paid ? ' Dana ' . rupiah((int) $o['total']) . ' dikembalikan ke metode bayarmu paling lambat 1×24 jam.' : '');
        notify((int) $o['user_id'], 'pesanan', 'Pesanan ' . $o['code'] . ' dibatalkan', $body, '/pesanan/' . $o['code']);
        notify((int) $o['store_user'], 'pesanan', 'Pesanan ' . $o['code'] . ' dibatalkan', $reason, '/mitra/pesanan');
    }
}
