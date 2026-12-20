<?php
declare(strict_types=1);

/** Tentukan rentang laporan dari parameter: p = minggu | bulan | pilih (dari, sampai). */
function report_period(): array
{
    $p = in_array(input('p'), ['minggu', 'bulan', 'pilih'], true) ? input('p') : 'bulan';
    $today = date('Y-m-d');
    if ($p === 'minggu') return ['p' => $p, 'dari' => date('Y-m-d', strtotime('-6 days')), 'sampai' => $today, 'err' => null];
    if ($p === 'bulan') return ['p' => $p, 'dari' => date('Y-m-01'), 'sampai' => $today, 'err' => null];
    $dari = input('dari');
    $sampai = input('sampai');
    $ok = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai);
    $err = null;
    if (!$ok) { $dari = date('Y-m-d', strtotime('-29 days')); $sampai = $today; }
    elseif ($dari > $sampai) $err = 'Tanggal mulai harus sebelum tanggal akhir.';
    elseif ($sampai > $today) $err = 'Tanggal akhir tidak boleh melewati hari ini.';
    elseif ((strtotime($sampai) - strtotime($dari)) / 86400 > 366) $err = 'Rentang maksimal 1 tahun.';
    return ['p' => $p, 'dari' => $dari, 'sampai' => $sampai, 'err' => $err];
}

function report_data(int $sid, string $dari, string $sampai): array
{
    $b = [$sid, $dari, $sampai];
    $win = "o.store_id = ? AND o.status = 'selesai' AND o.completed_at::date BETWEEN ?::date AND ?::date";
    $agg = q1("SELECT COALESCE(SUM(oi.qty * oi.price),0) AS pendapatan, COALESCE(SUM(oi.qty),0) AS pcs, COALESCE(SUM(oi.qty * oi.weight_grams),0)/1000.0 AS kg,
                      COALESCE(SUM(oi.qty * (oi.normal_price - oi.price)),0) AS potongan, count(DISTINCT o.id) AS pesanan
               FROM orders o JOIN order_items oi ON oi.order_id = o.id WHERE $win", $b);
    $tarik = (int) qv("SELECT COALESCE(SUM(b.withdrawn_qty),0) FROM stock_batches b JOIN products p ON p.id = b.product_id
                       WHERE p.store_id = ? AND b.status = 'ditarik' AND b.withdrawn_at::date BETWEEN ?::date AND ?::date", $b);
    $produk = q("SELECT oi.product_name AS nama, SUM(oi.qty) AS qty, SUM(oi.qty * (oi.normal_price - oi.price)) AS potongan, SUM(oi.qty * oi.price) AS pendapatan
                 FROM orders o JOIN order_items oi ON oi.order_id = o.id WHERE $win GROUP BY oi.product_name ORDER BY pendapatan DESC", $b);
    $ditarik = q("SELECT p.name AS nama, SUM(b.withdrawn_qty) AS qty FROM stock_batches b JOIN products p ON p.id = b.product_id
                  WHERE p.store_id = ? AND b.status = 'ditarik' AND b.withdrawn_at::date BETWEEN ?::date AND ?::date GROUP BY p.name ORDER BY qty DESC", $b);
    $harian = q("SELECT o.completed_at::date AS d, SUM(o.total) AS t FROM orders o WHERE $win GROUP BY 1 ORDER BY 1", $b);
    $komisi = (int) config('commission_pct', 12);
    $pend = (int) $agg['pendapatan'];
    $pcs = (int) $agg['pcs'];
    return [
        'pendapatan' => $pend, 'pcs' => $pcs, 'kg' => (float) $agg['kg'], 'potongan' => (int) $agg['potongan'], 'pesanan' => (int) $agg['pesanan'],
        'tarik' => $tarik, 'persen' => $pcs + $tarik > 0 ? (int) round($pcs / ($pcs + $tarik) * 100) : null,
        'komisi' => (int) round($pend * $komisi / 100), 'bersih' => (int) round($pend * (100 - $komisi) / 100), 'komisi_pct' => $komisi,
        'produk' => $produk, 'ditarik' => $ditarik, 'harian' => $harian,
        'cair' => (int) qv("SELECT COALESCE(SUM(amount),0) FROM payouts WHERE store_id = ? AND created_at::date BETWEEN ?::date AND ?::date", $b),
    ];
}

function report_show(): void
{
    $s = mitra();
    $per = report_period();
    $data = $per['err'] ? null : report_data((int) $s['id'], $per['dari'], $per['sampai']);
    $riwayat = [];
    for ($i = 1; $i <= 3; $i++) {
        $m = date('Y-m', strtotime(date('Y-m-01') . " -$i month"));
        if ($m < date('Y-m', strtotime($s['created_at']))) break;
        $riwayat[] = ['label' => 'Laporan ' . BULAN_PANJANG[(int) substr($m, 5)] . ' ' . substr($m, 0, 4), 'dari' => $m . '-01', 'sampai' => date('Y-m-t', strtotime($m . '-01'))];
    }
    view('mitra/report', ['title' => 'Laporan toko', 's' => $s, 'per' => $per, 'd' => $data, 'riwayat' => $riwayat, 'nav' => 'laporan'], 'mitra');
}

function report_pdf(): void
{
    $s = mitra();
    $per = report_period();
    if ($per['err']) { with_errors(['periode' => $per['err']]); redirect('/mitra/laporan?' . http_build_query($_GET)); }
    $d = report_data((int) $s['id'], $per['dari'], $per['sampai']);
    if ($d['pesanan'] === 0 && $d['tarik'] === 0) {
        flash('err', 'Belum ada transaksi di periode ini, jadi PDF belum bisa dibuat.');
        redirect('/mitra/laporan?' . http_build_query($_GET));
    }
    $rentang = tgl($per['dari']) . ' - ' . tgl($per['sampai']);
    $pdf = new Pdf();
    $pdf->addPage();
    $red = [210, 31, 44];
    // kepala
    $pdf->fillColor(...$red);
    $pdf->rect(0, 0, 210, 8);
    $logo = ROOT . '/public/assets/img/logo-pdf.jpg';
    if (is_file($logo)) $pdf->jpeg($logo, 18, 16, 12);
    $pdf->font(true, 16); $pdf->color(...$red); $pdf->text(33, 24, 'PANGANOVA');
    $pdf->font(false, 9); $pdf->color(95, 95, 95); $pdf->text(192, 20, 'Laporan toko', 'R'); $pdf->text(192, 25, $rentang, 'R');
    $pdf->font(true, 18); $pdf->color(30, 27, 27); $pdf->text(18, 42, $s['name']);
    $pdf->font(false, 9.5); $pdf->color(95, 95, 95); $pdf->text(18, 48, $s['address']);
    // kartu angka
    $tiles = [[rupiah($d['pendapatan']), 'pendapatan produk surplus'], [(string) $d['pesanan'], 'pesanan selesai'], [$d['pcs'] . ' pcs', 'terjual sebelum kedaluwarsa'],
              [angka($d['kg'], 1) . ' kg', 'pangan terselamatkan'], [rupiah($d['potongan']), 'potongan harga diberikan'], [$d['tarik'] . ' pcs', 'produk kedaluwarsa ditarik']];
    foreach ($tiles as $i => [$v, $k]) {
        $x = 18 + ($i % 3) * 59; $y = 56 + intdiv($i, 3) * 22;
        $pdf->fillColor(255, 241, 242); $pdf->rect($x, $y, 56, 19);
        $pdf->font(true, 13); $pdf->color(163, 17, 27); $pdf->text($x + 4, $y + 8.5, $v);
        $pdf->font(false, 8.5); $pdf->color(74, 74, 74); $pdf->text($x + 4, $y + 14.5, $k);
    }
    $y = 108;
    if ($d['persen'] !== null) {
        $pdf->font(false, 9.5); $pdf->color(58, 58, 58); $pdf->text(18, $y, 'Stok berisiko yang terjual sebelum kedaluwarsa');
        $pdf->font(true, 9.5); $pdf->color(...$red); $pdf->text(192, $y, $d['persen'] . '%', 'R');
        $pdf->fillColor(241, 227, 228); $pdf->rect(18, $y + 3, 174, 3);
        $pdf->fillColor(...$red); $pdf->rect(18, $y + 3, 174 * $d['persen'] / 100, 3);
        $y += 16;
    }
    // tabel produk
    $sec = function (string $t) use ($pdf, &$y) { $pdf->font(true, 11.5); $pdf->color(30, 27, 27); $pdf->text(18, $y, $t); $y += 6; };
    $row = function (array $cols, bool $head = false) use ($pdf, &$y) {
        $xs = [18, 110, 138, 192];
        if ($head) { $pdf->fillColor(244, 244, 245); $pdf->rect(18, $y - 4.5, 174, 7); }
        $pdf->font($head, 9); $pdf->color(30, 27, 27);
        foreach ($cols as $i => $c) $pdf->text($xs[$i], $y, (string) $c, $i === 0 ? 'L' : ($i === 3 ? 'R' : 'L'));
        $y += 7;
        $pdf->fillColor(236, 236, 236); $pdf->line(18, $y - 4, 192, $y - 4);
    };
    $sec('1. Produk surplus terjual');
    $row(['Produk', 'Terjual', 'Potongan', 'Pendapatan'], true);
    foreach ($d['produk'] as $p) {
        if ($y > 265) { $pdf->addPage(); $y = 20; }
        $row([mb_strimwidth($p['nama'], 0, 48, '...'), $p['qty'], rupiah((int) $p['potongan']), rupiah((int) $p['pendapatan'])]);
    }
    if (!$d['produk']) $row(['Belum ada penjualan', '', '', '']);
    $y += 4;
    $sec('2. Produk kedaluwarsa yang ditarik dari rak');
    $pdf->font(false, 9.5); $pdf->color(58, 58, 58);
    $y = $pdf->para(18, $y, 174, $d['ditarik'] ? implode(', ', array_map(fn ($r) => $r['nama'] . ' ' . $r['qty'] . ' pcs', $d['ditarik'])) . '.' : 'Tidak ada produk yang ditarik di periode ini.') + 4;
    if ($y > 240) { $pdf->addPage(); $y = 20; }
    $sec('3. Dampak');
    $y = $pdf->para(18, $y, 174, 'Sebanyak ' . angka($d['kg'], 1) . ' kg pangan terjual sebelum kedaluwarsa dan tidak berakhir sebagai sampah. Ini mendukung SDG 12.3: mengurangi sampah makanan di tingkat ritel dan konsumen.') + 4;
    $sec('4. Komisi dan pencairan dana');
    $pdf->font(false, 9.5); $pdf->color(58, 58, 58);
    foreach ([['Pendapatan', rupiah($d['pendapatan'])], ['Komisi PANGANOVA (' . $d['komisi_pct'] . '%)', '-' . rupiah($d['komisi'])], ['Pendapatan bersih', rupiah($d['bersih'])], ['Dicairkan di periode ini', rupiah($d['cair'])]] as [$k, $v]) {
        $pdf->text(18, $y, $k); $pdf->text(192, $y, $v, 'R'); $y += 6;
    }
    $pdf->font(false, 8); $pdf->color(138, 138, 138);
    $pdf->text(18, 287, 'Dibuat otomatis oleh PANGANOVA pada ' . tgl(date('Y-m-d')) . ' ' . date('H.i') . ' WIB.');
    $out = $pdf->output();
    $fn = 'Laporan_' . preg_replace('/[^A-Za-z0-9]+/', '-', $s['name']) . '_' . $per['dari'] . '_' . $per['sampai'] . '.pdf';
    header('Content-Type: application/pdf');
    header('Content-Disposition: ' . (input('lihat') ? 'inline' : 'attachment') . '; filename="' . $fn . '"');
    header('Content-Length: ' . strlen($out));
    echo $out;
}
