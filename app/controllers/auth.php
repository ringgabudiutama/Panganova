<?php
declare(strict_types=1);

function page_splash(): void
{
    if (user()) redirect(home_for(user()));
    view('auth/splash', ['title' => 'Selamat datang'], 'polos');
}

function auth_login_form(): void
{
    if (user() && user()['phone_verified_at']) redirect(home_for(user()));
    view('auth/form', ['title' => 'Masuk', 'mode' => 'masuk', 'peran' => input('peran') === 'mitra' ? 'mitra' : 'pembeli'], 'polos');
}

function auth_register_form(): void
{
    if (user() && user()['phone_verified_at']) redirect(home_for(user()));
    view('auth/form', ['title' => 'Daftar', 'mode' => 'daftar', 'peran' => input('peran') === 'mitra' ? 'mitra' : 'pembeli'], 'polos');
}

function auth_login(): void
{
    $peran = input('peran') === 'mitra' ? 'mitra' : 'pembeli';
    $id = input('identitas');
    $pass = (string) ($_POST['sandi'] ?? '');
    $old = ['identitas' => $id, 'peran' => $peran];
    $err = [];
    if ($id === '') $err['identitas'] = 'Isi nomor WhatsApp atau email.';
    if ($pass === '') $err['sandi'] = 'Isi kata sandi.';
    if ($err) { with_errors($err, $old); redirect('/masuk?peran=' . $peran); }

    $u = str_contains($id, '@')
        ? q1('SELECT * FROM users WHERE lower(email) = lower(?)', [$id])
        : q1('SELECT * FROM users WHERE phone = ?', [normal_phone($id)]);

    if ($u && $u['deleted_at']) $u = null;
    if ($u && $u['locked_until'] && strtotime($u['locked_until']) > time()) {
        $menit = (int) ceil((strtotime($u['locked_until']) - time()) / 60);
        with_errors(['_form' => "Akun dikunci sementara karena terlalu banyak percobaan. Coba lagi dalam $menit menit, atau atur ulang kata sandi."], $old);
        redirect('/masuk?peran=' . $peran);
    }
    if (!$u || !password_verify($pass, $u['password_hash'])) {
        if ($u) {
            catat_login((int) $u['id'], false);
            $gagal = (int) $u['failed_logins'] + 1;
            if ($gagal >= 5) {
                run("UPDATE users SET failed_logins = 0, locked_until = now() + interval '15 minutes' WHERE id = ?", [$u['id']]);
                with_errors(['_form' => 'Akun dikunci sementara 15 menit karena 5 kali salah kata sandi.'], $old);
            } else {
                run('UPDATE users SET failed_logins = ? WHERE id = ?', [$gagal, $u['id']]);
                with_errors(['_form' => 'Nomor atau kata sandi salah. Sisa ' . (5 - $gagal) . ' kali percobaan sebelum akun dikunci sementara 15 menit.'], $old);
            }
        } else {
            with_errors(['_form' => 'Nomor atau kata sandi salah.'], $old);
        }
        redirect('/masuk?peran=' . $peran);
    }
    if ($u['role'] !== $peran) {
        with_errors(['_form' => $u['role'] === 'mitra' ? 'Nomor ini terdaftar sebagai mitra toko. Pilih "Mitra toko" untuk masuk.' : 'Nomor ini terdaftar sebagai pembeli. Pilih "Pembeli" untuk masuk.'], $old);
        redirect('/masuk?peran=' . $peran);
    }
    run('UPDATE users SET failed_logins = 0, locked_until = NULL WHERE id = ?', [$u['id']]);
    $baru = !qv('SELECT 1 FROM login_history WHERE user_id = ? AND success AND agent = ? LIMIT 1', [$u['id'], mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300)]);
    $pernah = (bool) qv('SELECT 1 FROM login_history WHERE user_id = ? AND success LIMIT 1', [$u['id']]);
    login_user($u);
    catat_login((int) $u['id'], true);
    if ($baru && $pernah) notify((int) $u['id'], 'info', 'Masuk dari perangkat baru', 'Akunmu baru saja dipakai masuk lewat ' . nama_perangkat($_SERVER['HTTP_USER_AGENT'] ?? '') . '. Kalau bukan kamu, ganti kata sandi dan keluarkan semua perangkat.', '/akun/keamanan');
    if (!$u['phone_verified_at']) { otp_send((int) $u['id'], 'verifikasi'); redirect('/otp'); }
    $to = $_SESSION['after_login'] ?? home_for($u);
    unset($_SESSION['after_login']);
    flash('ok', 'Halo, ' . explode(' ', $u['name'])[0] . '! Senang ketemu lagi.');
    redirect($to);
}

function auth_register(): void
{
    $peran = input('peran') === 'mitra' ? 'mitra' : 'pembeli';
    $nama = input('nama');
    $hp = normal_phone(input('hp'));
    $alamat = input('alamat');
    $pass = (string) ($_POST['sandi'] ?? '');
    $setuju = !empty($_POST['setuju']);
    $old = ['nama' => $nama, 'hp' => input('hp'), 'alamat' => $alamat, 'peran' => $peran, 'setuju' => $setuju];
    $err = [];
    if (mb_strlen($nama) < 2) $err['nama'] = $peran === 'mitra' ? 'Nama toko wajib diisi.' : 'Nama wajib diisi.';
    if (!preg_match('/^8\d{8,12}$/', $hp)) $err['hp'] = 'Nomor WhatsApp minimal 10 digit dan diawali 08.';
    elseif (qv('SELECT 1 FROM users WHERE phone = ?', [$hp])) $err['hp'] = 'Nomor ini sudah terdaftar. Silakan masuk.';
    if ($peran === 'mitra' && mb_strlen($alamat) < 8) $err['alamat'] = 'Isi alamat toko lengkap agar pembeli bisa menemukannya.';
    if (strlen($pass) < 8) $err['sandi'] = 'Kata sandi minimal 8 karakter.';
    elseif (!preg_match('/[a-zA-Z]/', $pass) || !preg_match('/\d/', $pass)) $err['sandi'] = 'Kata sandi perlu campuran huruf dan angka.';
    if (!$setuju) $err['setuju'] = 'Centang persetujuan dulu, ya.';
    if ($err) { with_errors($err, $old); redirect('/daftar?peran=' . $peran); }

    $pdo = db();
    $pdo->beginTransaction();
    $uid = (int) qv('INSERT INTO users (role, name, phone, password_hash) VALUES (?, ?, ?, ?) RETURNING id', [$peran, $nama, $hp, password_hash($pass, PASSWORD_DEFAULT)]);
    if ($peran === 'mitra') {
        $ini = mb_strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', $nama), 0, 2))));
        run('INSERT INTO stores (user_id, name, initials, address, distance_m) VALUES (?, ?, ?, ?, ?)', [$uid, $nama, $ini ?: 'TK', $alamat, random_int(200, 900)]);
    }
    $pdo->commit();
    login_user(['id' => $uid]);
    otp_send($uid, 'verifikasi');
    redirect('/otp');
}

/** Buat kode OTP 6 angka. Tanpa layanan WhatsApp, kode disimpan di sesi agar tampil di layar saat mode pengembangan. */
function otp_send(int $uid, string $purpose): void
{
    $code = (string) random_int(100000, 999999);
    run('UPDATE otp_codes SET used_at = now() WHERE user_id = ? AND purpose = ? AND used_at IS NULL', [$uid, $purpose]);
    run("INSERT INTO otp_codes (user_id, purpose, code_hash, expires_at) VALUES (?, ?, ?, now() + interval '5 minutes')", [$uid, $purpose, password_hash($code, PASSWORD_DEFAULT)]);
    $_SESSION['otp_dev'] = config('debug') ? $code : null;
    $_SESSION['otp_sent_at'] = time();
}

function otp_check(int $uid, string $purpose, string $code): ?string
{
    $o = q1('SELECT * FROM otp_codes WHERE user_id = ? AND purpose = ? AND used_at IS NULL ORDER BY id DESC LIMIT 1', [$uid, $purpose]);
    if (!$o) return 'Kode tidak ditemukan. Kirim ulang kode.';
    if (strtotime($o['expires_at']) < time()) return 'Kode sudah kedaluwarsa. Kirim ulang kode.';
    if ($o['attempts'] >= 5) return 'Terlalu banyak percobaan. Kirim ulang kode.';
    if (!password_verify($code, $o['code_hash'])) {
        run('UPDATE otp_codes SET attempts = attempts + 1 WHERE id = ?', [$o['id']]);
        return 'Kode salah. Cek lagi pesan WhatsApp terbaru, atau kirim ulang kode.';
    }
    run('UPDATE otp_codes SET used_at = now() WHERE id = ?', [$o['id']]);
    return null;
}

function auth_otp_form(): void
{
    $u = user();
    if (!$u) redirect('/masuk');
    if ($u['phone_verified_at']) redirect(home_for($u));
    view('auth/otp', ['title' => 'Verifikasi nomor', 'u' => $u, 'tujuan' => '/otp', 'kirim' => '/otp/kirim-ulang'], 'polos');
}

function auth_otp(): void
{
    $u = user();
    if (!$u) redirect('/masuk');
    $code = preg_replace('/\D/', '', (string) input('kode'));
    $err = strlen($code) !== 6 ? 'Masukkan 6 angka kode verifikasi.' : otp_check((int) $u['id'], 'verifikasi', $code);
    if ($err) { with_errors(['kode' => $err], ['kode' => $code]); redirect('/otp'); }
    run('UPDATE users SET phone_verified_at = now() WHERE id = ?', [$u['id']]);
    unset($_SESSION['otp_dev']);
    flash('ok', $u['role'] === 'mitra' ? 'Toko berhasil didaftarkan. Yuk catat stok pertamamu!' : 'Akun berhasil dibuat. Selamat berbelanja hemat!');
    redirect(home_for($u));
}

function auth_otp_resend(): void
{
    $u = user();
    if (!$u) redirect('/masuk');
    if (($_SESSION['otp_sent_at'] ?? 0) > time() - 45) {
        flash('info', 'Tunggu sebentar sebelum mengirim ulang kode.');
        redirect('/otp');
    }
    otp_send((int) $u['id'], 'verifikasi');
    flash('ok', 'Kode baru sudah dikirim ke WhatsApp.');
    redirect('/otp');
}

function auth_forgot_form(): void
{
    view('auth/forgot', ['title' => 'Lupa kata sandi'], 'polos');
}

function auth_forgot(): void
{
    $hp = normal_phone(input('hp'));
    $u = q1('SELECT * FROM users WHERE phone = ?', [$hp]);
    if (!$u) { with_errors(['hp' => 'Nomor ini belum terdaftar.'], ['hp' => input('hp')]); redirect('/lupa-sandi'); }
    otp_send((int) $u['id'], 'reset');
    $_SESSION['reset_uid'] = $u['id'];
    redirect('/reset-sandi');
}

function auth_reset_form(): void
{
    if (empty($_SESSION['reset_uid'])) redirect('/lupa-sandi');
    $u = q1('SELECT * FROM users WHERE id = ?', [$_SESSION['reset_uid']]);
    view('auth/reset', ['title' => 'Buat kata sandi baru', 'u' => $u], 'polos');
}

function auth_reset(): void
{
    $uid = (int) ($_SESSION['reset_uid'] ?? 0);
    if (!$uid) redirect('/lupa-sandi');
    $code = preg_replace('/\D/', '', (string) input('kode'));
    $p1 = (string) ($_POST['sandi'] ?? '');
    $p2 = (string) ($_POST['sandi2'] ?? '');
    $err = [];
    if (strlen($p1) < 8 || !preg_match('/[a-zA-Z]/', $p1) || !preg_match('/\d/', $p1)) $err['sandi'] = 'Minimal 8 karakter, campur huruf dan angka.';
    if ($p1 !== $p2) $err['sandi2'] = 'Kata sandi tidak sama.';
    if (!$err) {
        $e = otp_check($uid, 'reset', $code);
        if ($e) $err['kode'] = $e;
    }
    if ($err) { with_errors($err, ['kode' => $code]); redirect('/reset-sandi'); }
    run('UPDATE users SET password_hash = ?, failed_logins = 0, locked_until = NULL WHERE id = ?', [password_hash($p1, PASSWORD_DEFAULT), $uid]);
    unset($_SESSION['reset_uid'], $_SESSION['otp_dev']);
    view('auth/hasil', ['title' => 'Kata sandi diperbarui', 'judul' => 'Kata sandi sudah diperbarui', 'teks' => 'Sekarang kamu bisa masuk pakai kata sandi baru.', 'tombol' => ['Masuk sekarang', '/masuk']], 'polos');
}

function auth_logout(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
    redirect('/');
}

function page_terms(): void { view('pages/syarat', ['title' => 'Syarat & kebijakan']); }
function page_about(): void { view('pages/tentang', ['title' => 'Tentang PANGANOVA']); }
function page_help(): void { view('pages/bantuan', ['title' => 'Bantuan']); }
function page_install(): void { view('pages/pasang', ['title' => 'Pasang di HP']); }

function notif_list(): void
{
    $u = require_login();
    $rows = q('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 60', [$u['id']]);
    run('UPDATE notifications SET read_at = now() WHERE user_id = ? AND read_at IS NULL', [$u['id']]);
    view('pages/notifikasi', ['title' => 'Notifikasi', 'rows' => $rows], $u['role'] === 'mitra' ? 'mitra' : 'app');
}

function account_settings(): void
{
    $u = require_login();
    view('pages/pengaturan', ['title' => 'Pengaturan', 'u' => $u], $u['role'] === 'mitra' ? 'mitra' : 'app');
}

function account_settings_save(): void
{
    $u = require_login();
    $b = fn ($k) => !empty($_POST[$k]) ? 't' : 'f';
    run('UPDATE users SET notif_promo = ?, notif_order = ?, notif_nova = ?, notif_wa = ? WHERE id = ?', [$b('notif_promo'), $b('notif_order'), $b('notif_nova'), $b('notif_wa'), $u['id']]);
    flash('ok', 'Pengaturan disimpan.');
    redirect('/pengaturan');
}

function account_profile(): void
{
    $u = require_login();
    view('pages/profil', ['title' => 'Ubah profil', 'u' => $u], $u['role'] === 'mitra' ? 'mitra' : 'app');
}

function account_profile_save(): void
{
    $u = require_login();
    $nama = input('nama');
    $email = input('email');
    $alamat = input('alamat');
    $err = [];
    if (mb_strlen($nama) < 2) $err['nama'] = 'Nama wajib diisi.';
    elseif (mb_strlen($nama) > 80) $err['nama'] = 'Nama maksimal 80 karakter.';
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $err['email'] = 'Format email belum benar.';
    elseif ($email !== '' && qv('SELECT 1 FROM users WHERE lower(email) = lower(?) AND id <> ?', [$email, $u['id']])) $err['email'] = 'Email ini sudah dipakai akun lain.';
    $foto = null;
    if (!empty($_FILES['foto']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        try { $foto = simpan_gambar($_FILES['foto'], 'avatar'); } catch (RuntimeException $ex) { $err['foto'] = $ex->getMessage(); }
    }
    if ($err) { if ($foto) hapus_gambar($foto); with_errors($err, compact('nama', 'email', 'alamat')); redirect('/profil'); }
    run('UPDATE users SET name = ?, email = NULLIF(?, \'\'), pickup_address = COALESCE(NULLIF(?, \'\'), pickup_address) WHERE id = ?', [$nama, $email, $alamat, $u['id']]);
    if ($foto) { hapus_gambar($u['avatar']); run('UPDATE users SET avatar = ? WHERE id = ?', [$foto, $u['id']]); }
    flash('ok', $foto ? 'Profil dan foto diperbarui.' : 'Profil diperbarui.');
    redirect('/profil');
}
