<?php
declare(strict_types=1);

function mitra(): array
{
    require_login('mitra');
    $s = my_store();
    if (!$s) abort(403);
    return $s;
}

function mitra_home(): void
{
    $s = mitra();
    $hari = q1("SELECT COALESCE(SUM(o.total),0) AS uang, count(*) AS n FROM orders o WHERE o.store_id = ? AND o.status = 'selesai' AND o.completed_at::date = CURRENT_DATE", [$s['id']]);
    $masuk = (int) qv("SELECT count(*) FROM orders WHERE store_id = ? AND status IN ('disiapkan','siap_diambil')", [$s['id']]);
    $kg = (float) qv("SELECT COALESCE(SUM(oi.qty * oi.weight_grams),0)/1000.0 FROM orders o JOIN order_items oi ON oi.order_id = o.id WHERE o.store_id = ? AND o.status = 'selesai' AND o.completed_at::date = CURRENT_DATE", [$s['id']]);
    $risiko = Prediksi::berisiko((int) $s['id']);
    $pesanan = q("SELECT o.*, u.name AS pembeli, u.avatar AS pembeli_foto, (SELECT string_agg(product_name || ' ×' || qty, ', ') FROM order_items WHERE order_id = o.id) AS isi
                  FROM orders o JOIN users u ON u.id = o.user_id WHERE o.store_id = ? AND o.status IN ('disiapkan','siap_diambil') ORDER BY o.pickup_date, o.pickup_start LIMIT 5", [$s['id']]);
    $lewat = (int) qv("SELECT count(*) FROM stock_batches b JOIN products p ON p.id = b.product_id WHERE p.store_id = ? AND b.status = 'kedaluwarsa' AND b.qty > 0", [$s['id']]);
    view('mitra/home', ['title' => 'Dasbor ' . $s['name'], 's' => $s, 'hari' => $hari, 'masuk' => $masuk, 'kg' => $kg, 'risiko' => $risiko, 'pesanan' => $pesanan, 'lewat' => $lewat, 'nav' => 'beranda'], 'mitra');
}

const FILTER_STOK = ['semua' => 'Semua', 'segera' => '≤ 3 hari', 'minggu' => '4–7 hari', 'aman' => 'Aman', 'lewat' => 'Kedaluwarsa'];

function mitra_stock(): void
{
    $s = mitra();
    $f = isset(FILTER_STOK[input('f')]) ? input('f') : 'semua';
    $rows = q("SELECT b.*, p.name, p.image, p.unit, p.normal_price, l.id AS listing_id, l.discount_pct, l.price, l.active AS tayang
               FROM stock_batches b JOIN products p ON p.id = b.product_id LEFT JOIN listings l ON l.batch_id = b.id
               WHERE p.store_id = ? AND (b.status = 'aktif' OR (b.status = 'kedaluwarsa' AND b.qty > 0))
               ORDER BY (b.status = 'kedaluwarsa') DESC, b.expiry_date", [$s['id']]);
    $grp = fn ($r) => $r['status'] === 'kedaluwarsa' || sisa_hari($r['expiry_date']) < 0 ? 'lewat' : (sisa_hari($r['expiry_date']) <= 3 ? 'segera' : (sisa_hari($r['expiry_date']) <= 7 ? 'minggu' : 'aman'));
    $count = array_fill_keys(array_keys(FILTER_STOK), 0);
    foreach ($rows as &$r) { $r['grp'] = $grp($r); $count[$r['grp']]++; $count['semua']++; }
    unset($r);
    $show = $f === 'semua' ? $rows : array_values(array_filter($rows, fn ($r) => $r['grp'] === $f));
    view('mitra/stock', ['title' => 'Smart Inventory', 's' => $s, 'rows' => $show, 'count' => $count, 'f' => $f, 'total' => count($rows), 'nav' => 'stok'], 'mitra');
}

function mitra_scan(): void
{
    mitra();
    view('mitra/scan', ['title' => 'Scan barcode', 'mode' => 'stok'], 'polos-mitra');
}

function mitra_stock_form(): void
{
    $s = mitra();
    $bc = preg_replace('/\D/', '', (string) input('barcode'));
    $produk = $bc !== '' ? q1('SELECT * FROM products WHERE store_id = ? AND barcode = ?', [$s['id'], $bc]) : null;
    if (!$produk && input('produk')) $produk = q1('SELECT * FROM products WHERE store_id = ? AND id = ?', [$s['id'], (int) input('produk')]);
    $baru = !$produk && ($bc !== '' || input('baru') === '1');
    view('mitra/stock_form', ['title' => 'Tambah stok', 's' => $s, 'bc' => $bc, 'produk' => $produk, 'baru' => $baru,
        'cats' => q('SELECT * FROM categories ORDER BY sort'), 'produkList' => q('SELECT id, name FROM products WHERE store_id = ? ORDER BY name', [$s['id']])], 'mitra');
}

function mitra_stock_save(): void
{
    $s = mitra();
    $pid = (int) input('produk');
    $qty = (int) input('qty');
    $ed = input('kedaluwarsa');
    $old = $_POST;
    unset($old['_csrf']);
    $err = [];
    if ($qty < 1) $err['qty'] = 'Isi jumlah minimal 1.';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ed)) $err['kedaluwarsa'] = 'Isi tanggal kedaluwarsa.';
    elseif (sisa_hari($ed) < 0) $err['kedaluwarsa'] = 'Tanggal sudah lewat. Produk kedaluwarsa tidak boleh dijual.';
    if ($pid === 0) {
        $nama = input('nama');
        $harga = (int) preg_replace('/\D/', '', (string) input('harga'));
        $cat = (int) input('kategori');
        if (mb_strlen($nama) < 3) $err['nama'] = 'Isi nama produk.';
        if ($harga < 100) $err['harga'] = 'Isi harga normal.';
        if (!qv('SELECT 1 FROM categories WHERE id = ?', [$cat])) $err['kategori'] = 'Pilih kategori.';
    } elseif (!qv('SELECT 1 FROM products WHERE id = ? AND store_id = ?', [$pid, $s['id']])) {
        $err['produk'] = 'Produk tidak ditemukan.';
    }
    $foto = null;
    if ($pid === 0 && !$err && !empty($_FILES['foto']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        try { $foto = simpan_gambar($_FILES['foto'], 'produk', 600, true); } catch (RuntimeException $ex) { $err['foto'] = $ex->getMessage(); }
    }
    if ($err) {
        with_errors($err, $old);
        redirect('/mitra/stok/tambah?' . http_build_query(['barcode' => input('barcode'), 'produk' => $pid ?: null, 'baru' => $pid ? null : 1]));
    }
    if ($pid === 0) {
        $pid = (int) qv('INSERT INTO products (store_id, category_id, barcode, name, unit, normal_price, weight_grams, label_type, image) VALUES (?, ?, NULLIF(?, \'\'), ?, ?, ?, ?, ?, ?) RETURNING id',
            [$s['id'], (int) input('kategori'), preg_replace('/\D/', '', (string) input('barcode')), input('nama'), input('satuan') ?: 'pcs', (int) preg_replace('/\D/', '', (string) input('harga')),
             max(10, (int) input('berat', 250)), input('label') === 'baik_sebelum' ? 'baik_sebelum' : 'kedaluwarsa', $foto]);
    }
    $bid = (int) qv('INSERT INTO stock_batches (product_id, qty, expiry_date) VALUES (?, ?, ?) RETURNING id', [$pid, $qty, $ed]);
    $p = q1('SELECT * FROM products WHERE id = ?', [$pid]);
    $ing = date('Y-m-d', strtotime($ed . ' -7 days'));
    view('auth/hasil', ['title' => 'Stok tersimpan', 'judul' => 'Stok tersimpan',
        'teks' => e($qty . ' ' . $p['unit'] . ' ' . $p['name']) . ' masuk ke Smart Inventory. Kedaluwarsa ' . tgl($ed) . (sisa_hari($ing) > 0 ? ', Nova akan mengingatkan mulai ' . tgl($ing, false) . '.' : '. Tanggalnya sudah dekat, sebaiknya langsung tayangkan dengan potongan.'),
        'tombol' => ['Lihat saran harga', '/mitra/prediksi/' . $bid], 'tombol2' => ['Kembali ke Smart Inventory', '/mitra/stok']], 'polos-mitra');
}

function mitra_product(string $id): void
{
    $s = mitra();
    $p = q1('SELECT p.*, c.name AS kategori FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = ? AND p.store_id = ?', [(int) $id, $s['id']]);
    if (!$p) abort(404);
    $batches = q("SELECT b.*, l.id AS listing_id, l.price, l.discount_pct, l.active AS tayang FROM stock_batches b LEFT JOIN listings l ON l.batch_id = b.id WHERE b.product_id = ? AND b.status IN ('aktif','kedaluwarsa') ORDER BY b.expiry_date", [$p['id']]);
    $laku = Prediksi::lakuPerHari((int) $p['id']);
    $terjual = (int) qv("SELECT COALESCE(SUM(oi.qty),0) FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE oi.product_id = ? AND o.status = 'selesai' AND o.completed_at > now() - interval '14 days'", [$p['id']]);
    view('mitra/product', ['title' => $p['name'], 'p' => $p, 'batches' => $batches, 'laku' => $laku, 'terjual' => $terjual], 'mitra');
}

function mitra_product_photo(string $id): void
{
    $s = mitra();
    $p = q1('SELECT * FROM products WHERE id = ? AND store_id = ?', [(int) $id, $s['id']]);
    if (!$p) abort(404);
    try {
        $foto = simpan_gambar($_FILES['foto'] ?? [], 'produk', 600, true);
    } catch (RuntimeException $ex) {
        flash('err', $ex->getMessage());
        redirect('/mitra/produk/' . $p['id']);
    }
    if (str_starts_with((string) $p['image'], '/uploads/')) hapus_gambar($p['image']);
    run('UPDATE products SET image = ? WHERE id = ?', [$foto, $p['id']]);
    flash('ok', 'Foto produk diganti. Pembeli langsung melihat foto baru.');
    redirect('/mitra/produk/' . $p['id']);
}

function my_batch(int $id, array $s): array
{
    $b = q1('SELECT b.*, p.name, p.image, p.unit, p.normal_price, p.store_id, l.id AS listing_id, l.discount_pct, l.price, l.active AS tayang
             FROM stock_batches b JOIN products p ON p.id = b.product_id LEFT JOIN listings l ON l.batch_id = b.id WHERE b.id = ?', [$id]);
    if (!$b || (int) $b['store_id'] !== (int) $s['id']) abort(404);
    return $b;
}

function mitra_batch_withdraw(string $id): void
{
    $s = mitra();
    $b = my_batch((int) $id, $s);
    if ($b['qty'] <= 0) redirect('/mitra/stok');
    run("UPDATE stock_batches SET status = 'ditarik', withdrawn_qty = qty, qty = 0, withdrawn_at = now() WHERE id = ?", [$b['id']]);
    run('UPDATE listings SET active = FALSE WHERE batch_id = ?', [$b['id']]);
    view('auth/hasil', ['title' => 'Tercatat', 'judul' => 'Tercatat sebagai ditarik',
        'teks' => e($b['qty'] . ' ' . $b['unit'] . ' ' . $b['name']) . ' dicatat di laporan bulan ini. Tips dari Nova: pasang potongan lebih awal untuk stok berikutnya.',
        'tombol' => ['Kembali ke Smart Inventory', '/mitra/stok'], 'tombol2' => ['Lihat laporan', '/mitra/laporan']], 'polos-mitra');
}

function mitra_predict_index(): void
{
    $s = mitra();
    $b = q1("SELECT b.id FROM stock_batches b JOIN products p ON p.id = b.product_id WHERE p.store_id = ? AND b.status = 'aktif' AND b.qty > 0 ORDER BY b.expiry_date LIMIT 1", [$s['id']]);
    if (!$b) {
        view('mitra/empty_stock', ['title' => 'Prediksi', 'nav' => 'prediksi'], 'mitra');
        return;
    }
    redirect('/mitra/prediksi/' . $b['id']);
}

function mitra_predict(string $id): void
{
    $s = mitra();
    $b = my_batch((int) $id, $s);
    if ($b['status'] !== 'aktif') { flash('info', 'Batch ini sudah tidak aktif.'); redirect('/mitra/stok'); }
    $pred = Prediksi::untukBatch($b, (int) $b['normal_price']);
    $pilih = input('d') !== '' && in_array((int) input('d'), Prediksi::OPSI, true) ? (int) input('d') : ($b['tayang'] ? (int) $b['discount_pct'] : $pred['saran']);
    $lain = q("SELECT b.id, p.name, b.expiry_date FROM stock_batches b JOIN products p ON p.id = b.product_id WHERE p.store_id = ? AND b.status = 'aktif' AND b.qty > 0 AND b.id <> ? ORDER BY b.expiry_date LIMIT 6", [$s['id'], $b['id']]);
    view('mitra/predict', ['title' => 'Prediksi & saran harga', 'b' => $b, 'pred' => $pred, 'pilih' => $pilih, 'lain' => $lain, 'manual' => input('manual') !== '', 'nav' => 'prediksi'], 'mitra');
}

function mitra_publish(string $id): void
{
    $s = mitra();
    $b = my_batch((int) $id, $s);
    if ($b['status'] !== 'aktif' || $b['qty'] <= 0) { flash('err', 'Batch ini sudah tidak bisa ditayangkan.'); redirect('/mitra/stok'); }
    $manual = (int) preg_replace('/\D/', '', (string) input('harga_manual'));
    if ($manual > 0) {
        if ($manual >= (int) $b['normal_price']) { with_errors(['harga_manual' => 'Harga harus lebih rendah dari harga normal ' . rupiah((int) $b['normal_price']) . '.'], ['harga_manual' => input('harga_manual')]); redirect('/mitra/prediksi/' . $b['id'] . '?manual=1'); }
        if ($manual < $b['normal_price'] * 0.1) { with_errors(['harga_manual' => 'Potongan maksimal 90%.'], ['harga_manual' => input('harga_manual')]); redirect('/mitra/prediksi/' . $b['id'] . '?manual=1'); }
        $harga = $manual;
        $d = (int) round((1 - $manual / $b['normal_price']) * 100);
    } else {
        $d = (int) input('d');
        if (!in_array($d, Prediksi::OPSI, true)) $d = 20;
        $harga = $d === 0 ? (int) $b['normal_price'] : harga_listing((int) $b['normal_price'], $d);
    }
    run('INSERT INTO listings (batch_id, discount_pct, price, active) VALUES (?, ?, ?, TRUE) ON CONFLICT (batch_id) DO UPDATE SET discount_pct = EXCLUDED.discount_pct, price = EXCLUDED.price, active = TRUE', [$b['id'], $d, $harga]);
    // kabari pembeli yang memfavoritkan toko
    foreach (q('SELECT f.user_id FROM favorites f JOIN users u ON u.id = f.user_id WHERE f.store_id = ? AND f.notify AND u.notif_promo', [$s['id']]) as $f) {
        notify((int) $f['user_id'], 'info', 'Produk hemat baru di ' . $s['name'], $b['name'] . ' sekarang ' . rupiah($harga) . ' (−' . $d . '%).', '/toko/' . $s['id']);
    }
    view('auth/hasil', ['title' => 'Sudah tayang', 'judul' => 'Sudah tayang di etalase',
        'teks' => e($b['name']) . ' tampil untuk pembeli di sekitar tokomu dengan harga ' . rupiah($harga) . ($d ? ' (potongan ' . $d . '%).' : '.'),
        'tombol' => ['Kembali ke Smart Inventory', '/mitra/stok'], 'tombol2' => ['Ke beranda', '/mitra']], 'polos-mitra');
}

function mitra_listing_off(string $id): void
{
    $s = mitra();
    $l = q1('SELECT l.*, p.store_id FROM listings l JOIN stock_batches b ON b.id = l.batch_id JOIN products p ON p.id = b.product_id WHERE l.id = ?', [(int) $id]);
    if (!$l || (int) $l['store_id'] !== (int) $s['id']) abort(404);
    run('UPDATE listings SET active = FALSE WHERE id = ?', [$l['id']]);
    flash('ok', 'Produk diturunkan dari etalase.');
    back('/mitra/stok');
}

function mitra_calendar(): void
{
    $s = mitra();
    $ym = preg_match('/^\d{4}-\d{2}$/', (string) input('bulan')) ? input('bulan') : date('Y-m');
    $start = $ym . '-01';
    $rows = q("SELECT b.id, b.expiry_date, b.qty, b.status, p.name FROM stock_batches b JOIN products p ON p.id = b.product_id
               WHERE p.store_id = ? AND b.expiry_date BETWEEN ?::date AND (?::date + interval '1 month - 1 day') AND b.status IN ('aktif','kedaluwarsa') AND b.qty > 0 ORDER BY b.expiry_date", [$s['id'], $start, $start]);
    $by = [];
    foreach ($rows as $r) $by[$r['expiry_date']][] = $r;
    view('mitra/calendar', ['title' => 'Kalender kedaluwarsa', 'ym' => $ym, 'by' => $by, 'rows' => $rows, 'nav' => 'stok'], 'mitra');
}

function mitra_orders(): void
{
    $s = mitra();
    $tab = in_array(input('tab'), ['aktif', 'selesai', 'batal'], true) ? input('tab') : 'aktif';
    $st = ['aktif' => '{disiapkan,siap_diambil,menunggu_bayar}', 'selesai' => '{selesai}', 'batal' => '{dibatalkan}'][$tab];
    $rows = q("SELECT o.*, u.name AS pembeli, u.avatar AS pembeli_foto, p.method, (SELECT string_agg(product_name || ' ×' || qty, ', ') FROM order_items WHERE order_id = o.id) AS isi
               FROM orders o JOIN users u ON u.id = o.user_id JOIN payments p ON p.id = o.payment_id WHERE o.store_id = ? AND o.status = ANY(?::text[])
               ORDER BY o.pickup_date DESC, o.pickup_start LIMIT 40", [$s['id'], $st]);
    view('mitra/orders', ['title' => 'Pesanan', 'rows' => $rows, 'tab' => $tab, 'nav' => 'beranda'], 'mitra');
}

function mitra_order_ready(string $id): void
{
    $s = mitra();
    $o = q1("SELECT * FROM orders WHERE id = ? AND store_id = ? AND status = 'disiapkan'", [(int) $id, $s['id']]);
    if ($o) {
        run("UPDATE orders SET status = 'siap_diambil', ready_at = now() WHERE id = ?", [$o['id']]);
        notify((int) $o['user_id'], 'pesanan', 'Pesanan siap diambil', $o['code'] . ' di ' . $s['name'] . ' siap diambil ' . jam($o['pickup_start']) . '–' . jam($o['pickup_end']) . '.', '/pesanan/' . $o['code']);
        flash('ok', $o['code'] . ' ditandai siap diambil. Pembeli sudah dikabari.');
    }
    back('/mitra/pesanan');
}

function mitra_verify_form(): void
{
    mitra();
    view('mitra/verify', ['title' => 'Verifikasi pengambilan', 'mode' => input('mode') === 'qr' ? 'qr' : 'pin'], 'polos-mitra');
}

function mitra_verify(): void
{
    $s = mitra();
    $pin = preg_replace('/\D/', '', (string) input('pin'));
    $token = preg_replace('/[^a-z0-9-]/i', '', (string) input('qr'));
    $key = 'pin_gagal_' . $s['id'];
    $lock = $_SESSION[$key . '_lock'] ?? 0;
    if ($lock > time()) {
        with_errors(['pin' => 'Verifikasi dikunci sementara. Coba lagi dalam ' . ceil(($lock - time()) / 60) . ' menit atau pindai QR pembeli.']);
        redirect('/mitra/verifikasi');
    }
    $sql = "SELECT * FROM orders WHERE store_id = ? AND status IN ('disiapkan','siap_diambil') AND pickup_date = CURRENT_DATE AND ";
    $o = $token !== '' ? q1($sql . 'qr_token = ?', [$s['id'], $token]) : (strlen($pin) === 4 ? q1($sql . 'pin = ? ORDER BY pickup_start LIMIT 1', [$s['id'], $pin]) : null);
    if (!$o) {
        $n = ($_SESSION[$key] ?? 0) + 1;
        $_SESSION[$key] = $n;
        if ($n >= 3) { $_SESSION[$key . '_lock'] = time() + 300; $_SESSION[$key] = 0; }
        $msg = $token !== '' ? 'Kode QR tidak cocok dengan pesanan aktif hari ini.' : (strlen($pin) !== 4 ? 'Masukkan 4 angka PIN.' : 'PIN ' . $pin . ' tidak cocok dengan pesanan mana pun hari ini.');
        with_errors(['pin' => $msg . ($n >= 3 ? ' Verifikasi dikunci 5 menit.' : ' Sisa ' . (3 - $n) . ' kali percobaan.')], ['pin' => $pin]);
        redirect('/mitra/verifikasi' . ($token !== '' ? '?mode=qr' : ''));
    }
    $_SESSION[$key] = 0;
    redirect('/mitra/serah/' . $o['id']);
}

function mitra_handover(string $id): void
{
    $s = mitra();
    $o = q1('SELECT o.*, u.name AS pembeli, u.avatar AS pembeli_foto, p.method, p.status AS pay_status FROM orders o JOIN users u ON u.id = o.user_id JOIN payments p ON p.id = o.payment_id WHERE o.id = ? AND o.store_id = ?', [(int) $id, $s['id']]);
    if (!$o) abort(404);
    view('mitra/handover', ['title' => 'Serahkan pesanan', 'o' => $o, 'items' => q('SELECT * FROM order_items WHERE order_id = ?', [$o['id']])], 'polos-mitra');
}

function mitra_handover_done(string $id): void
{
    $s = mitra();
    $o = q1("SELECT * FROM orders WHERE id = ? AND store_id = ? AND status IN ('disiapkan','siap_diambil')", [(int) $id, $s['id']]);
    if (!$o) { flash('info', 'Pesanan ini sudah selesai atau dibatalkan.'); redirect('/mitra/pesanan'); }
    run("UPDATE orders SET status = 'selesai', completed_at = now() WHERE id = ?", [$o['id']]);
    run("UPDATE payments SET status = 'lunas', paid_at = COALESCE(paid_at, now()) WHERE id = ?", [$o['payment_id']]);
    notify((int) $o['user_id'], 'pesanan', 'Pesanan selesai', 'Terima kasih sudah menyelamatkan pangan! Beri ulasan untuk ' . $s['name'] . ', yuk.', '/pesanan/' . $o['code'] . '/ulasan');
    view('auth/hasil', ['title' => 'Pesanan selesai', 'judul' => 'Pesanan selesai', 'teks' => $o['code'] . ' sudah diambil. Dana masuk ke saldo toko dan pangan terselamatkan tercatat di laporan.',
        'tombol' => ['Verifikasi pesanan lain', '/mitra/verifikasi'], 'tombol2' => ['Kembali ke beranda', '/mitra']], 'polos-mitra');
}

function store_balance(int $sid): int
{
    $komisi = (int) config('commission_pct', 12);
    $masuk = (int) qv("SELECT COALESCE(SUM(total),0) FROM orders o JOIN payments p ON p.id = o.payment_id WHERE o.store_id = ? AND o.status = 'selesai' AND p.method = 'qris'", [$sid]);
    $komisiToko = (int) qv("SELECT COALESCE(SUM(total),0) FROM orders o JOIN payments p ON p.id = o.payment_id WHERE o.store_id = ? AND o.status = 'selesai' AND p.method = 'toko'", [$sid]);
    $keluar = (int) qv('SELECT COALESCE(SUM(amount),0) FROM payouts WHERE store_id = ?', [$sid]);
    // penjualan QRIS dipotong komisi; komisi penjualan tunai di toko juga ditagihkan dari saldo
    return (int) floor($masuk * (100 - $komisi) / 100 - $komisiToko * $komisi / 100 - $keluar);
}

function mitra_payout(): void
{
    $s = mitra();
    view('mitra/payout', ['title' => 'Pencairan dana', 's' => $s, 'saldo' => max(0, store_balance((int) $s['id'])), 'riwayat' => q('SELECT * FROM payouts WHERE store_id = ? ORDER BY created_at DESC LIMIT 10', [$s['id']]), 'nav' => 'akun'], 'mitra');
}

function mitra_payout_request(): void
{
    $s = mitra();
    $saldo = store_balance((int) $s['id']);
    if (!$s['bank_account']) { flash('err', 'Isi rekening pencairan dulu.'); redirect('/mitra/rekening'); }
    if ($saldo < 10000) { flash('err', 'Saldo minimal Rp10.000 untuk dicairkan.'); redirect('/mitra/dana'); }
    run('INSERT INTO payouts (store_id, amount) VALUES (?, ?)', [$s['id'], $saldo]);
    notify((int) $s['user_id'], 'dana', 'Pencairan diproses', rupiah($saldo) . ' dikirim ke ' . $s['bank_name'] . ' •••• ' . substr($s['bank_account'], -4) . '.', '/mitra/dana');
    view('auth/hasil', ['title' => 'Pencairan diproses', 'judul' => 'Pencairan diproses', 'teks' => rupiah($saldo) . ' dikirim ke rekening ' . e($s['bank_name']) . ' •••• ' . e(substr($s['bank_account'], -4)) . '. Biasanya masuk dalam 1 hari kerja.',
        'tombol' => ['Kembali ke beranda', '/mitra']], 'polos-mitra');
}

function mitra_bank_form(): void
{
    $s = mitra();
    view('mitra/bank', ['title' => 'Rekening pencairan', 's' => $s, 'nav' => 'akun'], 'mitra');
}

function mitra_bank_save(): void
{
    $s = mitra();
    $bank = input('bank');
    $no = preg_replace('/\D/', '', (string) input('rekening'));
    $nama = input('pemilik');
    $err = [];
    if (mb_strlen($bank) < 2) $err['bank'] = 'Isi nama bank.';
    if (strlen($no) < 8) $err['rekening'] = 'Nomor rekening minimal 8 angka.';
    if (mb_strlen($nama) < 2) $err['pemilik'] = 'Isi nama pemilik rekening.';
    if ($err) { with_errors($err, $_POST); redirect('/mitra/rekening'); }
    run('UPDATE stores SET bank_name = ?, bank_account = ?, bank_holder = ? WHERE id = ?', [$bank, $no, $nama, $s['id']]);
    flash('ok', 'Rekening disimpan.');
    redirect('/mitra/dana');
}

function mitra_account(): void
{
    $s = mitra();
    view('mitra/account', ['title' => 'Akun toko', 's' => $s, 'nav' => 'akun'], 'mitra');
}

function mitra_profile_form(): void
{
    $s = mitra();
    view('mitra/profile', ['title' => 'Profil toko', 's' => $s, 'nav' => 'akun'], 'mitra');
}

function mitra_profile_save(): void
{
    $s = mitra();
    $nama = input('nama');
    $alamat = input('alamat');
    $buka = input('buka');
    $tutup = input('tutup');
    $desk = mb_substr(input('deskripsi'), 0, 300);
    $telp = input('telepon') === '' ? '' : normal_phone(input('telepon'));
    $err = [];
    if (mb_strlen($nama) < 2) $err['nama'] = 'Isi nama toko.';
    if (mb_strlen($alamat) < 8) $err['alamat'] = 'Isi alamat lengkap.';
    if (!preg_match('/^\d{2}:\d{2}$/', $buka) || !preg_match('/^\d{2}:\d{2}$/', $tutup) || $buka >= $tutup) $err['jam'] = 'Jam tutup harus setelah jam buka.';
    if ($telp !== '' && !preg_match('/^8\d{8,12}$/', $telp)) $err['telepon'] = 'Nomor toko belum benar.';
    $logo = null;
    if (!empty($_FILES['logo']) && ($_FILES['logo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        try { $logo = simpan_gambar($_FILES['logo'], 'logo'); } catch (RuntimeException $ex) { $err['logo'] = $ex->getMessage(); }
    }
    if ($err) { if ($logo) hapus_gambar($logo); with_errors($err, $_POST); redirect('/mitra/profil'); }
    $ini = mb_strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim($nama)), 0, 2))));
    run('UPDATE stores SET name = ?, initials = ?, address = ?, open_time = ?, close_time = ?, description = NULLIF(?, \'\'), phone_store = NULLIF(?, \'\') WHERE id = ?',
        [$nama, $ini ?: 'T', $alamat, $buka, $tutup, $desk, $telp, $s['id']]);
    if ($logo) { hapus_gambar($s['logo']); run('UPDATE stores SET logo = ? WHERE id = ?', [$logo, $s['id']]); }
    flash('ok', 'Profil toko diperbarui.');
    redirect('/mitra/profil');
}

// ---------- chat sisi toko ----------
function chat_store_list(): void
{
    $s = mitra();
    $rows = q("SELECT DISTINCT ON (c.buyer_id) c.buyer_id, c.body, c.created_at, c.sender, u.name, u.avatar FROM chat_messages c JOIN users u ON u.id = c.buyer_id
               WHERE c.store_id = ? ORDER BY c.buyer_id, c.created_at DESC", [$s['id']]);
    usort($rows, fn ($a, $b) => strcmp($b['created_at'], $a['created_at']));
    view('mitra/chat_list', ['title' => 'Chat pembeli', 'rows' => $rows, 'nav' => 'beranda'], 'mitra');
}

function chat_store(string $id): void
{
    $s = mitra();
    $b = q1('SELECT * FROM users WHERE id = ?', [(int) $id]);
    if (!$b) abort(404);
    $msgs = q('SELECT * FROM chat_messages WHERE store_id = ? AND buyer_id = ? ORDER BY created_at', [$s['id'], $b['id']]);
    view('shared/chat', ['title' => 'Chat ' . $b['name'], 'foto' => avatar($b, 38), 'judul' => $b['name'], 'sub' => 'Balas dengan sopan dan singkat', 'msgs' => $msgs, 'aku' => 'toko', 'aksi' => '/mitra/chat/' . $b['id'], 'kembali' => '/mitra/chat'], 'polos-mitra');
}

function chat_store_send(string $id): void
{
    $s = mitra();
    $t = mb_substr(input('pesan'), 0, 1000);
    $b = q1('SELECT * FROM users WHERE id = ?', [(int) $id]);
    if ($b && $t !== '') {
        run("INSERT INTO chat_messages (store_id, buyer_id, sender, body) VALUES (?, ?, 'toko', ?)", [$s['id'], $b['id'], $t]);
        notify((int) $b['id'], 'info', 'Balasan dari ' . $s['name'], mb_substr($t, 0, 120), '/chat/' . $s['id']);
    }
    redirect('/mitra/chat/' . (int) $id);
}
