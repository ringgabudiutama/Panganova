<?php
declare(strict_types=1);

function new_order_code(): string
{
    do {
        $c = 'PNV-' . random_int(30000, 99999);
    } while (qv('SELECT 1 FROM orders WHERE code = ?', [$c]));
    return $c;
}

/** Buat pembayaran + satu pesanan per toko. Stok langsung dipesan (dikurangi) di dalam transaksi. */
function order_checkout(): void
{
    $u = require_login('pembeli');
    $metode = input('metode') === 'toko' ? 'toko' : 'qris';
    $_SESSION['metode'] = $metode;
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $rows = q("SELECT ci.qty, ci.pickup_slot, l.id, l.price, l.active, b.id AS batch_id, b.qty AS stok, b.status, b.expiry_date,
                          p.id AS product_id, p.name, p.image, p.normal_price, p.weight_grams, s.id AS store_id, s.user_id AS store_user, s.open_time, s.close_time
                   FROM cart_items ci JOIN listings l ON l.id = ci.listing_id JOIN stock_batches b ON b.id = l.batch_id
                   JOIN products p ON p.id = b.product_id JOIN stores s ON s.id = p.store_id
                   WHERE ci.user_id = ? FOR UPDATE OF b", [$u['id']]);
        if (!$rows) { $pdo->rollBack(); flash('info', 'Keranjangmu masih kosong.'); redirect('/keranjang'); }
        $berubah = false;
        foreach ($rows as $r) {
            if (!$r['active'] || $r['status'] !== 'aktif' || $r['stok'] < $r['qty'] || sisa_hari($r['expiry_date']) < 0) $berubah = true;
        }
        if ($berubah) {
            $pdo->rollBack();
            $_SESSION['stok_berubah'] = true;
            redirect('/keranjang');   // halaman keranjang menyesuaikan stok & menjelaskan perubahannya
        }
        $total = array_sum(array_map(fn ($r) => $r['qty'] * $r['price'], $rows));
        $menit = (int) config('qris_minutes', 15);
        $payId = (int) qv("INSERT INTO payments (user_id, method, amount, status, qris_ref, expires_at) VALUES (?, ?, ?, 'menunggu', ?, now() + (? || ' minutes')::interval) RETURNING id",
            [$u['id'], $metode, $total, 'QR' . strtoupper(bin2hex(random_bytes(6))), $metode === 'qris' ? $menit : 600]);
        $perToko = [];
        foreach ($rows as $r) $perToko[$r['store_id']][] = $r;
        foreach ($perToko as $sid => $items) {
            $slots = pickup_slots($items[0]);
            $slot = $items[0]['pickup_slot'] && in_array($items[0]['pickup_slot'], $slots, true) ? $items[0]['pickup_slot'] : ($slots[0] ?? null);
            if (!$slot) {
                $pdo->rollBack();
                flash('err', 'Toko sudah tutup untuk hari ini, jadi belum bisa memesan. Coba lagi besok pagi.');
                redirect('/keranjang');
            }
            [$a, $b] = explode('-', $slot);
            $t = array_sum(array_map(fn ($r) => $r['qty'] * $r['price'], $items));
            $nt = array_sum(array_map(fn ($r) => $r['qty'] * $r['normal_price'], $items));
            $oid = (int) qv("INSERT INTO orders (code, payment_id, user_id, store_id, status, total, normal_total, pickup_start, pickup_end, pin, qr_token)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) RETURNING id",
                [new_order_code(), $payId, $u['id'], $sid, $metode === 'qris' ? 'menunggu_bayar' : 'disiapkan', $t, $nt, $a, $b,
                 str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT), bin2hex(random_bytes(12))]);
            foreach ($items as $r) {
                run('INSERT INTO order_items (order_id, listing_id, product_id, product_name, image, qty, price, normal_price, weight_grams) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$oid, $r['id'], $r['product_id'], $r['name'], $r['image'], $r['qty'], $r['price'], $r['normal_price'], $r['weight_grams']]);
                run('UPDATE stock_batches SET qty = qty - ? WHERE id = ?', [$r['qty'], $r['batch_id']]);
            }
            if ($metode === 'toko') {
                $code = qv('SELECT code FROM orders WHERE id = ?', [$oid]);
                notify((int) $items[0]['store_user'], 'pesanan', 'Pesanan baru ' . $code, $u['name'] . ' memesan ' . count($items) . ' produk, bayar di toko. Ambil ' . str_replace('-', '–', $slot) . '.', '/mitra/pesanan');
            }
        }
        run('DELETE FROM cart_items WHERE user_id = ?', [$u['id']]);
        run("UPDATE stock_batches SET status = 'habis' WHERE qty = 0 AND status = 'aktif'");
        run("UPDATE listings l SET active = FALSE FROM stock_batches b WHERE l.batch_id = b.id AND b.status = 'habis'");
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    if ($metode === 'toko') {
        view('buyer/sukses', ['title' => 'Pesanan dibuat', 'pay' => q1('SELECT * FROM payments WHERE id = ?', [$payId]), 'orders' => q('SELECT o.*, s.name AS store FROM orders o JOIN stores s ON s.id = o.store_id WHERE payment_id = ?', [$payId])], 'polos-app');
        return;
    }
    redirect('/bayar/' . $payId);
}

function my_payment(string $id, array $u): array
{
    $p = q1('SELECT * FROM payments WHERE id = ? AND user_id = ?', [(int) $id, $u['id']]);
    if (!$p) abort(404);
    return $p;
}

function order_pay(string $id): void
{
    $u = require_login('pembeli');
    $p = my_payment($id, $u);
    if ($p['status'] === 'lunas') redirect('/pesanan');
    $orders = q('SELECT o.*, s.name AS store FROM orders o JOIN stores s ON s.id = o.store_id WHERE payment_id = ?', [$p['id']]);
    if ($p['status'] === 'menunggu' && strtotime($p['expires_at']) < time()) {
        Housekeeping::run(true);
        $p = my_payment($id, $u);
    }
    if ($p['status'] !== 'menunggu') {
        view('buyer/bayar_gagal', ['title' => 'Pembayaran gagal', 'p' => $p], 'polos-app');
        return;
    }
    // isi QR: format contoh, bukan QRIS sungguhan
    $payload = 'PANGANOVA|' . $p['qris_ref'] . '|' . $p['amount'];
    view('buyer/bayar', ['title' => 'Bayar QRIS', 'p' => $p, 'orders' => $orders, 'payload' => $payload, 'sisa' => max(0, strtotime($p['expires_at']) - time())], 'polos-app');
}

function order_pay_status(string $id): void
{
    $u = require_login('pembeli');
    $p = my_payment($id, $u);
    json_out(['status' => $p['status'], 'sisa' => max(0, strtotime($p['expires_at']) - time())]);
}

/** Simulasi: di produksi, status lunas datang dari notifikasi penyedia pembayaran (webhook). */
function order_pay_confirm(string $id): void
{
    $u = require_login('pembeli');
    $p = my_payment($id, $u);
    if ($p['status'] !== 'menunggu' || strtotime($p['expires_at']) < time()) redirect('/bayar/' . $p['id']);
    $pdo = db();
    $pdo->beginTransaction();
    run("UPDATE payments SET status = 'lunas', paid_at = now() WHERE id = ?", [$p['id']]);
    $orders = q("UPDATE orders SET status = 'disiapkan', paid_at = now() WHERE payment_id = ? AND status = 'menunggu_bayar' RETURNING id, code, store_id, pickup_start, pickup_end", [$p['id']]);
    foreach ($orders as $o) {
        $su = (int) qv('SELECT user_id FROM stores WHERE id = ?', [$o['store_id']]);
        $isi = qv("SELECT string_agg(product_name || ' ×' || qty, ', ') FROM order_items WHERE order_id = ?", [$o['id']]);
        notify($su, 'pesanan', 'Pesanan baru ' . $o['code'], $u['name'] . ' memesan ' . $isi . '. Ambil ' . jam($o['pickup_start']) . '–' . jam($o['pickup_end']) . '.', '/mitra/pesanan');
    }
    notify((int) $u['id'], 'pesanan', 'Pembayaran berhasil', 'Pesananmu sedang disiapkan toko. Kode ambil ada di menu Pesanan.', '/pesanan');
    $pdo->commit();
    view('buyer/sukses', ['title' => 'Pembayaran berhasil', 'pay' => q1('SELECT * FROM payments WHERE id = ?', [$p['id']]), 'orders' => q('SELECT o.*, s.name AS store FROM orders o JOIN stores s ON s.id = o.store_id WHERE payment_id = ?', [$p['id']])], 'polos-app');
}

function order_pay_cancel(string $id): void
{
    $u = require_login('pembeli');
    $p = my_payment($id, $u);
    if ($p['status'] === 'menunggu') {
        $pdo = db();
        $pdo->beginTransaction();
        run("UPDATE payments SET status = 'batal' WHERE id = ?", [$p['id']]);
        foreach (q('SELECT id FROM orders WHERE payment_id = ?', [$p['id']]) as $o) Housekeeping::cancelOrder((int) $o['id'], 'Dibatalkan pembeli sebelum membayar.', false);
        // kembalikan isi ke keranjang
        foreach (q('SELECT oi.listing_id, oi.qty FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE o.payment_id = ? AND oi.listing_id IS NOT NULL', [$p['id']]) as $it) {
            run('INSERT INTO cart_items (user_id, listing_id, qty) VALUES (?, ?, ?) ON CONFLICT (user_id, listing_id) DO UPDATE SET qty = EXCLUDED.qty', [$u['id'], $it['listing_id'], $it['qty']]);
        }
        $pdo->commit();
        flash('info', 'Pembayaran dibatalkan. Barang dikembalikan ke keranjang.');
    }
    redirect('/keranjang');
}

const TAB_PESANAN = ['dibayar' => ['menunggu_bayar', 'disiapkan'], 'siap' => ['siap_diambil'], 'selesai' => ['selesai'], 'batal' => ['dibatalkan']];

function order_list(): void
{
    $u = require_login('pembeli');
    $tab = input('tab');
    if (!isset(TAB_PESANAN[$tab])) {
        $tab = qv("SELECT 1 FROM orders WHERE user_id = ? AND status = 'siap_diambil'", [$u['id']]) ? 'siap'
            : (qv("SELECT 1 FROM orders WHERE user_id = ? AND status IN ('menunggu_bayar','disiapkan')", [$u['id']]) ? 'dibayar' : 'selesai');
    }
    $st = TAB_PESANAN[$tab];
    $rows = q('SELECT o.*, s.name AS store, s.initials, (SELECT image FROM order_items WHERE order_id = o.id LIMIT 1) AS img,
                      (SELECT string_agg(product_name || \' ×\' || qty, \', \') FROM order_items WHERE order_id = o.id) AS isi,
                      r.rating
               FROM orders o JOIN stores s ON s.id = o.store_id LEFT JOIN reviews r ON r.order_id = o.id
               WHERE o.user_id = ? AND o.status = ANY(?::text[]) ORDER BY o.created_at DESC LIMIT 30', [$u['id'], '{' . implode(',', $st) . '}']);
    $hemat = q1("SELECT count(*) n, COALESCE(SUM(oi.qty * oi.weight_grams),0)/1000.0 kg FROM orders o JOIN order_items oi ON oi.order_id = o.id WHERE o.user_id = ? AND o.status = 'selesai'", [$u['id']]);
    view('buyer/orders', ['title' => 'Pesanan saya', 'rows' => $rows, 'tab' => $tab, 'hemat' => $hemat, 'nav' => 'pesanan']);
}

function my_order(string $code, array $u): array
{
    $o = q1('SELECT o.*, s.name AS store, s.address, s.initials, s.logo, s.lat, s.lng, s.distance_m, p.method, p.status AS pay_status, p.id AS pay_id
             FROM orders o JOIN stores s ON s.id = o.store_id JOIN payments p ON p.id = o.payment_id WHERE o.code = ? AND o.user_id = ?', [$code, $u['id']]);
    if (!$o) abort(404);
    return $o;
}

function order_detail(string $code): void
{
    $u = require_login('pembeli');
    $o = my_order($code, $u);
    $items = q('SELECT * FROM order_items WHERE order_id = ?', [$o['id']]);
    $review = q1('SELECT * FROM reviews WHERE order_id = ?', [$o['id']]);
    view('buyer/order', ['title' => $o['code'], 'o' => $o, 'items' => $items, 'review' => $review]);
}

function order_review_form(string $code): void
{
    $u = require_login('pembeli');
    $o = my_order($code, $u);
    if ($o['status'] !== 'selesai') redirect('/pesanan/' . $code);
    if (qv('SELECT 1 FROM reviews WHERE order_id = ?', [$o['id']])) { flash('info', 'Kamu sudah memberi ulasan untuk pesanan ini.'); redirect('/pesanan/' . $code); }
    view('buyer/review', ['title' => 'Beri ulasan', 'o' => $o, 'items' => q('SELECT * FROM order_items WHERE order_id = ?', [$o['id']])]);
}

function order_review(string $code): void
{
    $u = require_login('pembeli');
    $o = my_order($code, $u);
    $rating = (int) input('rating');
    if ($o['status'] !== 'selesai' || $rating < 1 || $rating > 5) {
        with_errors(['rating' => 'Pilih jumlah bintang dulu.'], ['komentar' => input('komentar')]);
        redirect('/pesanan/' . $code . '/ulasan');
    }
    $tags = implode(', ', array_intersect((array) ($_POST['tag'] ?? []), ['Masih segar', 'Sesuai foto', 'Toko ramah', 'Ambil cepat']));
    run('INSERT INTO reviews (order_id, rating, tags, comment) VALUES (?, ?, ?, ?) ON CONFLICT (order_id) DO NOTHING', [$o['id'], $rating, $tags, mb_substr(input('komentar'), 0, 1000)]);
    view('auth/hasil', ['title' => 'Ulasan terkirim', 'judul' => 'Terima kasih atas ulasanmu!', 'teks' => 'Ulasanmu membantu pembeli lain dan toko jadi lebih baik.', 'tombol' => ['Kembali ke pesanan', '/pesanan?tab=selesai']], 'polos-app');
}

function order_reorder(string $code): void
{
    $u = require_login('pembeli');
    $o = my_order($code, $u);
    $n = 0;
    foreach (q('SELECT product_id, qty FROM order_items WHERE order_id = ?', [$o['id']]) as $it) {
        $l = q1(LISTING_SQL . ' AND p.id = ? ORDER BY b.expiry_date DESC LIMIT 1', [$it['product_id']]);
        if (!$l) continue;
        run('INSERT INTO cart_items (user_id, listing_id, qty) VALUES (?, ?, ?) ON CONFLICT (user_id, listing_id) DO UPDATE SET qty = LEAST(?, cart_items.qty + EXCLUDED.qty)', [$u['id'], $l['id'], min($it['qty'], $l['qty']), $l['qty']]);
        $n++;
    }
    flash($n ? 'ok' : 'info', $n ? 'Produk yang masih tersedia masuk keranjang.' : 'Produk dari pesanan ini sedang tidak tersedia.');
    redirect($n ? '/keranjang' : '/beranda');
}
