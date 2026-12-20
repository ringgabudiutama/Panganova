<?php
declare(strict_types=1);

/* ---------- Pengaturan akun lanjutan: foto, kata sandi, nomor, keamanan, preferensi, privasi ---------- */

function akun_layout(array $u): string { return $u['role'] === 'mitra' ? 'mitra' : 'app'; }

function akun_foto_hapus(): void
{
    $u = require_login();
    hapus_gambar($u['avatar']);
    run('UPDATE users SET avatar = NULL WHERE id = ?', [$u['id']]);
    flash('ok', 'Foto profil dihapus.');
    redirect('/profil');
}

// ----- kata sandi -----
function akun_sandi_form(): void
{
    $u = require_login();
    view('pages/sandi', ['title' => 'Ganti kata sandi', 'u' => $u], akun_layout($u));
}

function akun_sandi(): void
{
    $u = require_login();
    $lama = (string) ($_POST['lama'] ?? '');
    $baru = (string) ($_POST['baru'] ?? '');
    $ulang = (string) ($_POST['ulang'] ?? '');
    $err = [];
    if (!password_verify($lama, $u['password_hash'])) $err['lama'] = 'Kata sandi saat ini salah.';
    if (strlen($baru) < 8) $err['baru'] = 'Kata sandi baru minimal 8 karakter.';
    elseif (!preg_match('/[a-zA-Z]/', $baru) || !preg_match('/\d/', $baru)) $err['baru'] = 'Kata sandi perlu campuran huruf dan angka.';
    elseif (password_verify($baru, $u['password_hash'])) $err['baru'] = 'Kata sandi baru harus berbeda dari yang lama.';
    if ($baru !== $ulang) $err['ulang'] = 'Ulangi kata sandi baru dengan sama persis.';
    if ($err) { with_errors($err); redirect('/akun/sandi'); }
    $keluarkan = !empty($_POST['keluar_semua']);
    run('UPDATE users SET password_hash = ?' . ($keluarkan ? ', session_ver = session_ver + 1' : '') . ' WHERE id = ?', [password_hash($baru, PASSWORD_DEFAULT), $u['id']]);
    if ($keluarkan) $_SESSION['ver'] = (int) $u['session_ver'] + 1;
    notify((int) $u['id'], 'info', 'Kata sandi diganti', 'Kata sandi akunmu baru saja diganti. Kalau bukan kamu, segera hubungi bantuan.', '/akun/keamanan');
    flash('ok', 'Kata sandi diganti.' . ($keluarkan ? ' Perangkat lain sudah dikeluarkan.' : ''));
    redirect('/pengaturan');
}

// ----- ganti nomor WhatsApp (verifikasi ke nomor baru) -----
function akun_nomor_form(): void
{
    $u = require_login();
    view('pages/nomor', ['title' => 'Ganti nomor WhatsApp', 'u' => $u], akun_layout($u));
}

function akun_nomor(): void
{
    $u = require_login();
    $hp = normal_phone(input('hp'));
    $err = [];
    if (!preg_match('/^8\d{8,12}$/', $hp)) $err['hp'] = 'Nomor WhatsApp belum benar. Contoh: 0812 3456 7890.';
    elseif ($hp === $u['phone']) $err['hp'] = 'Ini nomor yang sedang kamu pakai.';
    elseif (qv('SELECT 1 FROM users WHERE phone = ?', [$hp])) $err['hp'] = 'Nomor ini sudah dipakai akun lain.';
    if (!password_verify((string) ($_POST['sandi'] ?? ''), $u['password_hash'])) $err['sandi'] = 'Kata sandi salah.';
    if ($err) { with_errors($err, ['hp' => input('hp')]); redirect('/akun/nomor'); }
    $_SESSION['hp_baru'] = $hp;
    otp_send((int) $u['id'], 'ganti_hp');
    redirect('/akun/nomor/verifikasi');
}

function akun_nomor_otp_form(): void
{
    $u = require_login();
    if (empty($_SESSION['hp_baru'])) redirect('/akun/nomor');
    view('auth/otp', ['title' => 'Verifikasi nomor baru', 'u' => ['phone' => $_SESSION['hp_baru']] + $u, 'tujuan' => '/akun/nomor/verifikasi', 'kirim' => '/akun/nomor/kirim-ulang', 'kembali' => '/akun/nomor'], 'polos');
}

function akun_nomor_otp(): void
{
    $u = require_login();
    $hp = $_SESSION['hp_baru'] ?? '';
    if ($hp === '') redirect('/akun/nomor');
    $code = preg_replace('/\D/', '', (string) input('kode'));
    $err = strlen($code) !== 6 ? 'Masukkan 6 angka kode verifikasi.' : otp_check((int) $u['id'], 'ganti_hp', $code);
    if ($err) { with_errors(['kode' => $err]); redirect('/akun/nomor/verifikasi'); }
    if (qv('SELECT 1 FROM users WHERE phone = ? AND id <> ?', [$hp, $u['id']])) { flash('err', 'Nomor ini baru saja dipakai akun lain.'); redirect('/akun/nomor'); }
    run('UPDATE users SET phone = ?, phone_verified_at = now() WHERE id = ?', [$hp, $u['id']]);
    unset($_SESSION['hp_baru'], $_SESSION['otp_dev']);
    notify((int) $u['id'], 'info', 'Nomor WhatsApp diganti', 'Sekarang kamu masuk dengan nomor ' . tampil_phone($hp) . '.', '/pengaturan');
    flash('ok', 'Nomor WhatsApp diganti ke ' . tampil_phone($hp) . '.');
    redirect('/pengaturan');
}

function akun_nomor_kirim_ulang(): void
{
    $u = require_login();
    if (empty($_SESSION['hp_baru'])) redirect('/akun/nomor');
    if (($_SESSION['otp_sent_at'] ?? 0) > time() - 45) { flash('info', 'Tunggu sebentar sebelum mengirim ulang kode.'); redirect('/akun/nomor/verifikasi'); }
    otp_send((int) $u['id'], 'ganti_hp');
    flash('ok', 'Kode baru sudah dikirim.');
    redirect('/akun/nomor/verifikasi');
}

// ----- keamanan: riwayat masuk & keluar dari semua perangkat -----
function akun_keamanan(): void
{
    $u = require_login();
    $rows = q('SELECT * FROM login_history WHERE user_id = ? ORDER BY created_at DESC LIMIT 15', [$u['id']]);
    view('pages/keamanan', ['title' => 'Keamanan akun', 'u' => $u, 'rows' => $rows], akun_layout($u));
}

function akun_keluar_semua(): void
{
    $u = require_login();
    run('UPDATE users SET session_ver = session_ver + 1 WHERE id = ?', [$u['id']]);
    $_SESSION['ver'] = (int) $u['session_ver'] + 1;
    flash('ok', 'Semua perangkat lain sudah dikeluarkan. Perangkat ini tetap masuk.');
    redirect('/akun/keamanan');
}

// ----- preferensi belanja (pembeli) -----
function akun_preferensi_form(): void
{
    $u = require_login('pembeli');
    view('pages/preferensi', ['title' => 'Preferensi belanja', 'u' => $u, 'cats' => q('SELECT * FROM categories ORDER BY sort')]);
}

function akun_preferensi(): void
{
    $u = require_login('pembeli');
    $radius = in_array((int) input('radius'), [0, 500, 1000, 2000, 5000], true) ? (int) input('radius') : 0;
    $urut = in_array(input('urut'), ['dekat', 'diskon', 'tanggal', 'murah'], true) ? input('urut') : 'dekat';
    $slugs = array_column(q('SELECT slug FROM categories'), 'slug');
    $kat = array_values(array_intersect((array) ($_POST['kategori'] ?? []), $slugs));
    run('UPDATE users SET pref_radius = ?, pref_urut = ?, pref_kategori = ?, pref_label = ? WHERE id = ?', [$radius, $urut, implode(',', $kat), !empty($_POST['label']) ? 't' : 'f', $u['id']]);
    flash('ok', 'Preferensi belanja disimpan. Beranda dan pencarian sudah menyesuaikan.');
    redirect('/akun/preferensi');
}

// ----- privasi & data -----
function akun_privasi(): void
{
    $u = require_login();
    $aktif = (int) qv("SELECT count(*) FROM orders WHERE user_id = ? AND status IN ('menunggu_bayar','disiapkan','siap_diambil')", [$u['id']]);
    view('pages/privasi', ['title' => 'Privasi & data', 'u' => $u, 'aktif' => $aktif], akun_layout($u));
}

function akun_unduh_data(): void
{
    $u = require_login();
    $data = [
        'diunduh_pada' => date('c'),
        'akun' => array_intersect_key($u, array_flip(['name', 'phone', 'email', 'role', 'pickup_address', 'created_at', 'notif_promo', 'notif_order', 'notif_nova', 'notif_wa', 'pref_radius', 'pref_urut', 'pref_kategori'])),
        'pesanan' => q('SELECT o.code, s.name AS toko, o.status, o.total, o.pickup_date, o.created_at,
                        (SELECT json_agg(json_build_object(\'produk\', product_name, \'jumlah\', qty, \'harga\', price)) FROM order_items WHERE order_id = o.id) AS isi
                        FROM orders o JOIN stores s ON s.id = o.store_id WHERE o.user_id = ? ORDER BY o.created_at DESC', [$u['id']]),
        'ulasan' => q('SELECT o.code, r.rating, r.tags, r.comment, r.created_at FROM reviews r JOIN orders o ON o.id = r.order_id WHERE o.user_id = ?', [$u['id']]),
        'toko_favorit' => q('SELECT s.name FROM favorites f JOIN stores s ON s.id = f.store_id WHERE f.user_id = ?', [$u['id']]),
        'riwayat_masuk' => q('SELECT success AS berhasil, ip, agent AS perangkat, created_at FROM login_history WHERE user_id = ? ORDER BY created_at DESC', [$u['id']]),
    ];
    if ($u['role'] === 'mitra' && ($s = my_store())) {
        $data['toko'] = array_intersect_key($s, array_flip(['name', 'address', 'open_time', 'close_time', 'description', 'phone_store', 'bank_name', 'created_at']));
    }
    foreach ($data['pesanan'] as &$o) $o['isi'] = json_decode((string) $o['isi'], true);
    unset($o);
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="data-panganova-' . date('Ymd') . '.json"');
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function akun_hapus(): void
{
    $u = require_login();
    if ($u['role'] === 'mitra') { flash('err', 'Akun mitra dihapus lewat tim PANGANOVA supaya saldo dan laporan toko diselesaikan dulu. Hubungi kami lewat menu Bantuan.'); redirect('/akun/privasi'); }
    $err = [];
    if (!password_verify((string) ($_POST['sandi'] ?? ''), $u['password_hash'])) $err['sandi'] = 'Kata sandi salah.';
    if (trim((string) input('konfirmasi')) !== 'HAPUS') $err['konfirmasi'] = 'Ketik HAPUS (huruf besar) untuk konfirmasi.';
    if (qv("SELECT 1 FROM orders WHERE user_id = ? AND status IN ('menunggu_bayar','disiapkan','siap_diambil')", [$u['id']])) $err['konfirmasi'] = 'Masih ada pesanan berjalan. Selesaikan atau batalkan dulu.';
    if ($err) { with_errors($err); redirect('/akun/privasi'); }
    hapus_gambar($u['avatar']);
    // anonimkan: riwayat pesanan toko tetap utuh, data pribadi dihapus
    run("UPDATE users SET name = 'Pengguna dihapus', phone = ?, email = NULL, avatar = NULL, pickup_address = NULL, password_hash = ?, deleted_at = now(), session_ver = session_ver + 1 WHERE id = ?",
        ['hapus-' . $u['id'], password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), $u['id']]);
    run('DELETE FROM cart_items WHERE user_id = ?', [$u['id']]);
    run('DELETE FROM favorites WHERE user_id = ?', [$u['id']]);
    run('DELETE FROM notifications WHERE user_id = ?', [$u['id']]);
    run('DELETE FROM login_history WHERE user_id = ?', [$u['id']]);
    $_SESSION = [];
    session_regenerate_id(true);
    flash('ok', 'Akunmu sudah dihapus. Terima kasih sudah ikut menyelamatkan pangan.');
    redirect('/');
}

// ----- toko: operasional & logo -----
function mitra_operasional_form(): void
{
    $s = mitra();
    view('mitra/operasional', ['title' => 'Operasional toko', 's' => $s, 'nav' => 'akun'], 'mitra');
}

function mitra_operasional(): void
{
    $s = mitra();
    $tutup = !empty($_POST['paused']);
    $hari = array_values(array_intersect(array_map('strval', (array) ($_POST['libur'] ?? [])), ['1', '2', '3', '4', '5', '6', '7']));
    $ingat = in_array((int) input('ingat'), [3, 5, 7, 14], true) ? (int) input('ingat') : 7;
    run('UPDATE stores SET paused = ?, paused_note = NULLIF(?, \'\'), auto_publish = ?, remind_days = ?, closed_days = ? WHERE id = ?',
        [$tutup ? 't' : 'f', mb_substr(input('catatan'), 0, 160), !empty($_POST['auto']) ? 't' : 'f', $ingat, implode(',', $hari), $s['id']]);
    flash('ok', $tutup ? 'Toko ditutup sementara. Produkmu disembunyikan dari pembeli.' : 'Pengaturan operasional disimpan.');
    redirect('/mitra/operasional');
}

function mitra_logo_hapus(): void
{
    $s = mitra();
    hapus_gambar($s['logo']);
    run('UPDATE stores SET logo = NULL WHERE id = ?', [$s['id']]);
    flash('ok', 'Logo toko dihapus.');
    redirect('/mitra/profil');
}
