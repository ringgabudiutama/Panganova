<?php
declare(strict_types=1);

// ---------- keluaran ----------
function e($v): string
{
    return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rupiah(int|float|null $n): string
{
    return 'Rp' . number_format((float) $n, 0, ',', '.');
}

function rupiah_singkat(int|float $n): string
{
    if ($n >= 1000000) {
        return 'Rp' . str_replace('.', ',', rtrim(rtrim(number_format($n / 1000000, 2, '.', ''), '0'), '.')) . ' jt';
    }
    if ($n >= 1000) {
        return 'Rp' . number_format($n / 1000, 0, ',', '.') . 'rb';
    }
    return rupiah($n);
}

function angka(float $n, int $dec = 0): string
{
    return number_format($n, $dec, ',', '.');
}

const BULAN = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const BULAN_PANJANG = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

function tgl(?string $date, bool $tahun = true): string
{
    if (!$date) {
        return '–';
    }
    $t = strtotime($date);
    return (int) date('j', $t) . ' ' . BULAN[(int) date('n', $t)] . ($tahun ? ' ' . date('Y', $t) : '');
}

function jam(?string $time): string
{
    return $time ? str_replace(':', '.', substr($time, 0, 5)) : '';
}

function sisa_hari(string $date): int
{
    $today = new DateTimeImmutable('today');
    $d = new DateTimeImmutable($date);
    return (int) $today->diff($d)->format('%r%a');
}

function label_sisa(string $date): string
{
    $n = sisa_hari($date);
    if ($n < 0) return 'Sudah kedaluwarsa';
    if ($n === 0) return 'Hari ini';
    if ($n === 1) return 'Besok';
    return $n . ' hari lagi';
}

function waktu_lalu(string $ts): string
{
    $s = time() - strtotime($ts);
    if ($s < 60) return 'baru saja';
    if ($s < 3600) return floor($s / 60) . ' menit lalu';
    if ($s < 86400) return floor($s / 3600) . ' jam lalu';
    if ($s < 172800) return 'Kemarin';
    return tgl($ts, false);
}

function normal_phone(string $p): string
{
    $p = preg_replace('/\D+/', '', $p);
    if (str_starts_with($p, '62')) $p = substr($p, 2);
    if (str_starts_with($p, '0')) $p = substr($p, 1);
    return $p;
}

function tampil_phone(string $p): string
{
    return '+62 ' . trim(chunk_split(substr($p, 0, 3), 3, '-') . chunk_split(substr($p, 3), 4, '-'), '-');
}

// ---------- url & respons ----------
function url(string $path = '/', array $q = []): string
{
    return $path . ($q ? '?' . http_build_query($q) : '');
}

function asset(string $path): string
{
    $f = ROOT . '/public/assets/' . $path;
    return '/assets/' . $path . (is_file($f) ? '?v=' . filemtime($f) : '');
}

function img_produk(?string $file): string
{
    if (!$file) return '/assets/img/produk/kosong.svg';
    if (str_starts_with($file, '/uploads/')) return is_file(ROOT . '/public' . $file) ? $file : '/assets/img/produk/kosong.svg';
    // foto bawaan: kalau filenya tidak ada, tampilkan gambar kosong
    return is_file(ROOT . '/public/assets/img/produk/' . $file) ? '/assets/img/produk/' . rawurlencode($file) : '/assets/img/produk/kosong.svg';
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function back(string $fallback = '/'): never
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    redirect($ref && parse_url($ref, PHP_URL_HOST) === ($_SERVER['HTTP_HOST'] ?? '') ? $ref : $fallback);
}

function json_out($data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function input(string $k, $default = '')
{
    $v = $_POST[$k] ?? $_GET[$k] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

// ---------- flash, old input, error form ----------
function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function take_flash(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function with_errors(array $errors, array $old = []): void
{
    $_SESSION['errors'] = $errors;
    $_SESSION['old'] = $old;
}

function errors(): array
{
    static $e = null;
    if ($e === null) {
        $e = $_SESSION['errors'] ?? [];
        unset($_SESSION['errors']);
    }
    return $e;
}

function old(string $k, $default = '')
{
    static $o = null;
    if ($o === null) {
        $o = $_SESSION['old'] ?? [];
        unset($_SESSION['old']);
    }
    return $o[$k] ?? $default;
}

// ---------- CSRF ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $t = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(419);
        view('errors/419', ['title' => 'Sesi formulir habis'], layout_fokus());
        exit;
    }
}

// ---------- database ----------
function q(string $sql, array $p = []): array
{
    $st = db()->prepare($sql);
    $st->execute($p);
    return $st->fetchAll();
}

function q1(string $sql, array $p = []): ?array
{
    $st = db()->prepare($sql);
    $st->execute($p);
    $r = $st->fetch();
    return $r === false ? null : $r;
}

function qv(string $sql, array $p = [])
{
    $st = db()->prepare($sql);
    $st->execute($p);
    $v = $st->fetchColumn();
    return $v === false ? null : $v;
}

function run(string $sql, array $p = []): int
{
    $st = db()->prepare($sql);
    $st->execute($p);
    return $st->rowCount();
}

// ---------- akun ----------
function user(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = !empty($_SESSION['uid']) ? q1('SELECT * FROM users WHERE id = ?', [$_SESSION['uid']]) : null;
        // sesi dicabut (ganti sandi / keluar dari semua perangkat) atau akun dihapus
        if ($u && ($u['deleted_at'] || (int) ($_SESSION['ver'] ?? 1) !== (int) $u['session_ver'])) {
            $_SESSION = [];
            $u = null;
        }
    }
    return $u;
}

function my_store(): ?array
{
    static $s = false;
    if ($s === false) {
        $u = user();
        $s = $u && $u['role'] === 'mitra' ? q1('SELECT * FROM stores WHERE user_id = ?', [$u['id']]) : null;
    }
    return $s;
}

function require_login(?string $role = null): array
{
    $u = user();
    if (!$u) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '/';
        flash('info', 'Masuk dulu untuk melanjutkan, ya.');
        redirect('/masuk' . ($role === 'mitra' ? '?peran=mitra' : ''));
    }
    if (!$u['phone_verified_at']) {
        redirect('/otp');
    }
    if ($role && $u['role'] !== $role) {
        abort(403);
    }
    return $u;
}

function login_user(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = $u['id'];
    $_SESSION['ver'] = (int) ($u['session_ver'] ?? 1);
}

function catat_login(int $uid, bool $ok): void
{
    run('INSERT INTO login_history (user_id, success, ip, agent) VALUES (?, ?, ?, ?)',
        [$uid, $ok ? 't' : 'f', substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 64), mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300)]);
}

/** Nama perangkat sederhana dari user agent. */
function nama_perangkat(?string $ua): string
{
    $ua = (string) $ua;
    $os = preg_match('/Android/i', $ua) ? 'Android' : (preg_match('/iPhone|iPad/i', $ua) ? 'iPhone/iPad' : (preg_match('/Windows/i', $ua) ? 'Windows' : (preg_match('/Mac OS/i', $ua) ? 'Mac' : (preg_match('/Linux/i', $ua) ? 'Linux' : 'Perangkat lain'))));
    $br = preg_match('/Edg\//', $ua) ? 'Edge' : (preg_match('/OPR\//', $ua) ? 'Opera' : (preg_match('/Chrome\//', $ua) ? 'Chrome' : (preg_match('/Firefox\//', $ua) ? 'Firefox' : (preg_match('/Safari\//', $ua) ? 'Safari' : 'Browser'))));
    return $br . ' di ' . $os;
}

/**
 * Simpan gambar unggahan (foto profil / logo toko): dicek tipenya, dipotong persegi dan diperkecil.
 * Mengembalikan path publik (/uploads/...) atau melempar RuntimeException berisi pesan untuk pengguna.
 */
function simpan_gambar(array $file, string $folder, int $sisi = 320, bool $utuh = false): string
{
    $kode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($kode === UPLOAD_ERR_INI_SIZE || $kode === UPLOAD_ERR_FORM_SIZE) throw new RuntimeException('Ukuran foto maksimal 3 MB.');
    if ($kode !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) throw new RuntimeException('Foto gagal diunggah. Coba pilih ulang.');
    if ($file['size'] > 3 * 1024 * 1024) throw new RuntimeException('Ukuran foto maksimal 3 MB.');
    $info = @getimagesize($file['tmp_name']);
    $tipe = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
    if (!$info || !isset($tipe[$info[2]])) throw new RuntimeException('Format foto harus JPG, PNG, atau WEBP.');
    $dir = ROOT . '/public/uploads/' . $folder;
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $nama = bin2hex(random_bytes(10));
    $gd = function_exists('imagecreatetruecolor');
    $buka = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp', IMAGETYPE_GIF => 'imagecreatefromgif'][$info[2]];
    if ($gd && function_exists($buka) && ($src = @$buka($file['tmp_name']))) {
        [$w, $h] = [$info[0], $info[1]];
        $dst = imagecreatetruecolor($sisi, $sisi);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        if ($utuh) { // foto produk: tampil utuh di tengah, sisi kosong diberi latar putih
            $r = min($sisi / $w, $sisi / $h);
            [$nw, $nh] = [(int) round($w * $r), (int) round($h * $r)];
            imagecopyresampled($dst, $src, (int) (($sisi - $nw) / 2), (int) (($sisi - $nh) / 2), 0, 0, $nw, $nh, $w, $h);
        } else {
            $k = min($w, $h);
            imagecopyresampled($dst, $src, 0, 0, (int) (($w - $k) / 2), (int) (($h - $k) / 2), $sisi, $sisi, $k, $k);
        }
        imagejpeg($dst, "$dir/$nama.jpg", 86);
        return "/uploads/$folder/$nama.jpg";
    }
    // tanpa GD: simpan apa adanya (tetap sudah dicek benar-benar gambar)
    $ext = $tipe[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], "$dir/$nama.$ext")) throw new RuntimeException('Foto gagal disimpan.');
    return "/uploads/$folder/$nama.$ext";
}

function hapus_gambar(?string $path): void
{
    if ($path && preg_match('#^/uploads/(avatar|logo|produk)/[a-f0-9]{20}\.(jpg|png|webp|gif)$#', $path)) @unlink(ROOT . '/public' . $path);
}

/** Foto profil bulat, atau huruf depan nama bila belum ada foto. */
function avatar(array $u, int $size = 44, string $bg = 'var(--merah-muda)', string $fg = 'var(--merah-tua)'): string
{
    $s = $size . 'px';
    if (!empty($u['avatar'])) return '<img src="' . e($u['avatar']) . '" alt="Foto profil" width="' . $size . '" height="' . $size . '" style="width:' . $s . ';height:' . $s . ';border-radius:50%;object-fit:cover;flex:none">';
    return '<span aria-hidden="true" style="width:' . $s . ';height:' . $s . ';border-radius:50%;background:' . $bg . ';color:' . $fg . ';font-weight:800;font-size:' . round($size * 0.4) . 'px;display:flex;align-items:center;justify-content:center;flex:none">' . e(mb_strtoupper(mb_substr((string) $u['name'], 0, 1))) . '</span>';
}

/** Logo toko persegi membulat, atau inisial toko. */
function logo_toko(array $s, int $size = 48): string
{
    $px = $size . 'px';
    if (!empty($s['logo'])) return '<img src="' . e($s['logo']) . '" alt="Logo ' . e($s['name'] ?? $s['store'] ?? 'toko') . '" width="' . $size . '" height="' . $size . '" style="width:' . $px . ';height:' . $px . ';border-radius:' . round($size / 3.5) . 'px;object-fit:cover;flex:none">';
    return '<span aria-hidden="true" style="width:' . $px . ';height:' . $px . ';border-radius:' . round($size / 3.5) . 'px;background:var(--merah-muda);color:var(--merah-tua);font-weight:800;font-size:' . round($size * 0.34) . 'px;display:flex;align-items:center;justify-content:center;flex:none">' . e($s['initials'] ?? '') . '</span>';
}

/** Toko libur hari ini? closed_days berisi angka hari ISO (1 = Senin … 7 = Minggu). */
function toko_libur(array $s): bool
{
    $hari = array_filter(explode(',', (string) ($s['closed_days'] ?? '')));
    return in_array(date('N'), $hari, true);
}

const NAMA_HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

function home_for(?array $u): string
{
    return $u && $u['role'] === 'mitra' ? '/mitra' : '/beranda';
}

function notify(int $userId, string $kind, string $title, string $body, ?string $link = null): void
{
    run('INSERT INTO notifications (user_id, kind, title, body, link) VALUES (?, ?, ?, ?, ?)', [$userId, $kind, $title, $body, $link]);
}

function cart_count(): int
{
    $u = user();
    return $u && $u['role'] === 'pembeli' ? (int) qv('SELECT COALESCE(SUM(qty),0) FROM cart_items WHERE user_id = ?', [$u['id']]) : 0;
}

function unread_count(): int
{
    $u = user();
    return $u ? (int) qv('SELECT count(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$u['id']]) : 0;
}

// ---------- tampilan ----------
function view(string $tpl, array $data = [], string $layout = 'app'): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require APP . '/views/' . $tpl . '.php';
    $content = ob_get_clean();
    if ($layout === 'none') {
        echo $content;
        return;
    }
    require APP . '/views/layouts/' . $layout . '.php';
}

function partial(string $tpl, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require APP . '/views/partials/' . $tpl . '.php';
}

/** Layout untuk halaman error: ikut menu pengguna yang sedang masuk. */
function layout_fokus(): string
{
    try { $u = user(); } catch (Throwable $e) { return 'polos'; }
    return $u && $u['role'] === 'mitra' ? 'polos-mitra' : 'polos-app';
}

function abort(int $code): never
{
    http_response_code($code);
    $t = [403 => 'Akses ditolak', 404 => 'Halaman tidak ditemukan', 500 => 'Terjadi kesalahan'][$code] ?? 'Kesalahan';
    view('errors/' . ($code === 403 ? '403' : ($code === 404 ? '404' : '500')), ['title' => $t], layout_fokus());
    exit;
}

function icon(string $name, int $size = 22, string $extra = ''): string
{
    static $I = [
        'back' => '<path d="M15 5l-7 7 7 7"/>', 'chev' => '<path d="M9 5l7 7-7 7"/>', 'check' => '<path d="M5 12l5 5 9-10"/>',
        'home' => '<path d="M3 11 12 4l9 7v9H3z"/>', 'grid' => '<rect x="4" y="4" width="7" height="7" rx="2"/><rect x="13" y="4" width="7" height="7" rx="2"/><rect x="4" y="13" width="7" height="7" rx="2"/><rect x="13" y="13" width="7" height="7" rx="2"/>',
        'struk' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>', 'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
        'cart' => '<path d="M3 4h2l2.2 11h11l2-8H6.2"/><circle cx="9" cy="19.5" r="1.3"/><circle cx="17" cy="19.5" r="1.3"/>', 'search' => '<circle cx="11" cy="11" r="6"/><path d="M20 20l-4-4"/>',
        'bell' => '<path d="M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15z"/><path d="M10 20a2 2 0 0 0 4 0"/>', 'chat' => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/>',
        'pin' => '<path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>', 'jam' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'kal' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>', 'share' => '<circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="M8.2 10.9l7.6-4.3M8.2 13.1l7.6 4.3"/>',
        'unduh' => '<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>', 'kirim' => '<path d="M4 12h15M13 6l6 6-6 6"/>', 'kamera' => '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>',
        'scan' => '<path d="M4 7V4h3M17 4h3v3M20 17v3h-3M7 20H4v-3M8 8v8M11 8v8M14 8v8M17 8v8"/>', 'box' => '<path d="M3 7l9-4 9 4-9 4zM3 7v10l9 4 9-4V7"/>',
        'pred' => '<path d="M4 19h16M6 15l4-4 3 3 5-6"/>', 'lap' => '<path d="M6 3h9l3 3v15H6zM9 12h6M9 16h6"/>', 'tag' => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.5"/>',
        'bank' => '<path d="M3 10l9-6 9 6M5 10v8M10 10v8M14 10v8M19 10v8M3 20h18"/>', 'gear' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
        'trash' => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>', 'warn' => '<path d="M12 4 2.5 20h19z"/><path d="M12 10v4M12 17h.01"/>', 'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
        'x' => '<path d="M6 6l12 12M18 6 6 18"/>', 'wifi' => '<path d="M2 8.5a15 15 0 0 1 20 0M5 12a10 10 0 0 1 14 0M8.5 15.5a5 5 0 0 1 7 0"/><path d="M12 19h.01"/><path d="M3 3l21 21"/>',
        'doc' => '<path d="M6 3h9l3 3v15H6z"/><path d="M9 12h6M9 16h4"/>', 'lock' => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'star' => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>', 'heart' => '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>', 'minus' => '<path d="M5 12h14"/>', 'wa' => '<path d="M21 11.5a8.4 8.4 0 0 1-12.4 7.4L3 21l2.1-5.5A8.4 8.4 0 1 1 21 11.5z"/>',
        'keluar' => '<path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/>', 'link' => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
    ];
    return '<svg class="ic" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"' . $extra . '>' . ($I[$name] ?? '') . '</svg>';
}

function nova_head(int $size = 32): string
{
    return '<img src="/assets/img/nova-kepala.svg" alt="" width="' . $size . '" height="' . $size . '" class="nova-head">';
}

function harga_listing(int $normal, int $pct): int
{
    return max(100, (int) (round($normal * (100 - $pct) / 100 / 100) * 100));
}
