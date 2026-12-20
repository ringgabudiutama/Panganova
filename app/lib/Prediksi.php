<?php
declare(strict_types=1);

/**
 * Prediksi laku sederhana untuk Smart Inventory.
 * laku_per_hari = rata-rata terjual 14 hari terakhir (minimal 0,3)
 * kepekaan harga: setiap potongan 1% menaikkan laku 2,5%
 * perkiraan laku = laku_per_hari × sisa hari × (1 + 2,5 × potongan)
 * Saran = potongan terkecil yang diperkirakan menghabiskan stok.
 */
final class Prediksi
{
    public const OPSI = [0, 10, 15, 20, 30, 40, 50];

    public static function lakuPerHari(int $productId): float
    {
        $sold = (float) qv("SELECT COALESCE(SUM(oi.qty), 0) FROM order_items oi JOIN orders o ON o.id = oi.order_id
                            WHERE oi.product_id = ? AND o.status = 'selesai' AND o.completed_at > now() - interval '14 days'", [$productId]);
        return max(0.3, round($sold / 14, 1));
    }

    /** @return array{laku:float, hari:int, stok:int, skenario:array, saran:int} */
    public static function untukBatch(array $batch, int $normalPrice): array
    {
        $laku = self::lakuPerHari((int) $batch['product_id']);
        $hari = max(1, sisa_hari($batch['expiry_date']) + 1); // termasuk hari ini
        $stok = (int) $batch['qty'];
        $komisi = (int) config('commission_pct', 12);
        $sk = [];
        $saran = null;
        foreach (self::OPSI as $d) {
            $perkiraan = round($laku * $hari * (1 + 2.5 * $d / 100), 1);
            $harga = harga_listing($normalPrice, $d);
            $habis = $perkiraan >= $stok;
            $sk[] = [
                'd' => $d, 'perkiraan' => $perkiraan, 'habis' => $habis, 'harga' => $harga,
                'terima' => (int) round($harga * (100 - $komisi) / 100),
                'sisa' => max(0, (int) ceil($stok - $perkiraan)),
            ];
            if ($habis && $saran === null) $saran = $d;
        }
        return ['laku' => $laku, 'hari' => $hari, 'stok' => $stok, 'skenario' => $sk, 'saran' => $saran ?? 50];
    }

    /** Batch aktif yang diperkirakan tidak habis tanpa potongan (untuk ringkasan pagi). */
    public static function berisiko(int $storeId): array
    {
        $rows = q("SELECT b.*, p.name, p.image, p.normal_price, l.discount_pct, l.active AS tayang
                   FROM stock_batches b JOIN products p ON p.id = b.product_id LEFT JOIN listings l ON l.batch_id = b.id
                   WHERE p.store_id = ? AND b.status = 'aktif' AND b.qty > 0 AND b.expiry_date <= CURRENT_DATE + (SELECT remind_days FROM stores WHERE id = ?)
                   ORDER BY b.expiry_date", [$storeId, $storeId]);
        $out = [];
        foreach ($rows as $r) {
            $p = self::untukBatch($r, (int) $r['normal_price']);
            $tanpa = $p['skenario'][0];
            if (!$tanpa['habis']) {
                $r['pred'] = $p;
                $r['rugi'] = (int) ($tanpa['sisa'] * $r['normal_price']);
                $out[] = $r;
            }
        }
        return $out;
    }
}
