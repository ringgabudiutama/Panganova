<?php
declare(strict_types=1);

const LISTING_SQL = "SELECT l.id, l.price, l.discount_pct, l.batch_id, b.qty, b.expiry_date, p.id AS product_id, p.name, p.image, p.unit, p.normal_price,
       p.description, p.label_type, p.weight_grams, c.slug AS kategori, c.name AS kategori_nama,
       s.id AS store_id, s.name AS store, s.initials, s.distance_m, s.open_time, s.close_time, s.address, s.logo, s.closed_days,
       (SELECT COALESCE(SUM(oi.qty),0) FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE oi.product_id = p.id AND o.status = 'selesai') AS terjual
  FROM listings l JOIN stock_batches b ON b.id = l.batch_id JOIN products p ON p.id = b.product_id
  JOIN categories c ON c.id = p.category_id JOIN stores s ON s.id = p.store_id
 WHERE l.active AND NOT s.paused AND b.status = 'aktif' AND b.qty > 0 AND b.expiry_date >= CURRENT_DATE";

/** Filter jarak dari preferensi pembeli (0 = semua). */
function pref_jarak(array &$p): string
{
    $u = user();
    if ($u && $u['role'] === 'pembeli' && (int) $u['pref_radius'] > 0) { $p[] = (int) $u['pref_radius']; return ' AND s.distance_m <= ?'; }
    return '';
}

function buyer_home(): void
{
    $cats = q('SELECT * FROM categories ORDER BY sort');
    $p = [];
    $jarak = pref_jarak($p);
    $flash = q(LISTING_SQL . $jarak . ' AND b.expiry_date <= CURRENT_DATE + 7 ORDER BY b.expiry_date, l.discount_pct DESC LIMIT 8', $p);
    $u = user();
    $fav = $u && $u['role'] === 'pembeli' ? array_values(array_filter(explode(',', (string) $u['pref_kategori']))) : [];
    $p2 = $p;
    $urutFav = '';
    if ($fav) { $urutFav = '(c.slug = ANY(?::text[])) DESC, '; $p2[] = '{' . implode(',', $fav) . '}'; }
    $all = q(LISTING_SQL . $jarak . ' ORDER BY ' . $urutFav . 's.distance_m, l.discount_pct DESC LIMIT 12', $p2);
    view('buyer/home', ['title' => 'Beranda', 'cats' => $cats, 'flash' => $flash, 'all' => $all, 'nav' => 'beranda']);
}

function buyer_categories(): void
{
    $cats = q("SELECT c.*, (SELECT count(*) FROM listings l JOIN stock_batches b ON b.id = l.batch_id JOIN products p ON p.id = b.product_id
                WHERE p.category_id = c.id AND l.active AND b.status = 'aktif' AND b.qty > 0) AS n FROM categories c ORDER BY sort");
    view('buyer/categories', ['title' => 'Kategori', 'cats' => $cats, 'nav' => 'kategori']);
}

function buyer_search(): void
{
    $qq = mb_substr(input('q'), 0, 60);
    $kat = input('kategori');
    $u = user();
    $urutDefault = $u && in_array($u['pref_urut'] ?? '', ['dekat', 'diskon', 'tanggal', 'murah'], true) ? $u['pref_urut'] : 'dekat';
    $urut = in_array(input('urut'), ['dekat', 'diskon', 'tanggal', 'murah'], true) ? input('urut') : (input('hampir') ? 'tanggal' : $urutDefault);
    $p = [];
    $sql = LISTING_SQL . pref_jarak($p);
    if ($qq !== '') { $sql .= ' AND (p.name ILIKE ? OR c.name ILIKE ? OR s.name ILIKE ?)'; array_push($p, "%$qq%", "%$qq%", "%$qq%"); }
    $katRow = null;
    if ($kat !== '') {
        $katRow = q1('SELECT * FROM categories WHERE slug = ?', [$kat]);
        if (!$katRow) abort(404);
        if ($kat === 'sarapan') $sql .= " AND c.slug IN ('roti', 'susu', 'sarapan')";
        elseif ($kat === 'minuman') $sql .= " AND c.slug IN ('minuman', 'susu')";
        else { $sql .= ' AND c.slug = ?'; $p[] = $kat; }
    }
    $sql .= ' ORDER BY ' . ['dekat' => 's.distance_m, b.expiry_date', 'diskon' => 'l.discount_pct DESC', 'tanggal' => 'b.expiry_date', 'murah' => 'l.price'][$urut];
    $rows = q($sql, $p);
    $judul = $qq !== '' ? 'Hasil untuk "' . $qq . '"' : ($katRow['name'] ?? (input('hampir') ? 'Hampir kedaluwarsa' : 'Semua produk'));
    view('buyer/search', ['title' => $judul, 'rows' => $rows, 'q' => $qq, 'kat' => $kat, 'urut' => $urut, 'judul' => $judul, 'nav' => 'kategori']);
}

function find_listing(int $id): ?array
{
    return q1(LISTING_SQL . ' AND l.id = ?', [$id]);
}

function buyer_product(string $id): void
{
    $l = find_listing((int) $id);
    if (!$l) {
        // mungkin sudah habis atau kedaluwarsa
        http_response_code(404);
        view('errors/produk', ['title' => 'Produk tidak tersedia'], 'app');
        return;
    }
    $lain = q(LISTING_SQL . ' AND s.id = ? AND l.id <> ? ORDER BY b.expiry_date LIMIT 4', [$l['store_id'], $l['id']]);
    view('buyer/product', ['title' => $l['name'], 'l' => $l, 'lain' => $lain, 'slots' => pickup_slots($l)]);
}

/** Jam ambil hari ini per 30 menit, mulai jam berikutnya sampai toko tutup. */
function pickup_slots(array $store): array
{
    $out = [];
    if (toko_libur($store)) return $out;
    $start = max(strtotime(date('Y-m-d') . ' ' . $store['open_time']), (int) (ceil((time() + 1800) / 1800) * 1800));
    $end = strtotime(date('Y-m-d') . ' ' . $store['close_time']);
    for ($t = $start; $t + 1800 <= $end && count($out) < 12; $t += 1800) {
        $out[] = date('H:i', $t) . '-' . date('H:i', $t + 1800);
    }
    return $out;
}

function buyer_store(string $id): void
{
    $s = q1('SELECT * FROM stores WHERE id = ?', [(int) $id]);
    if (!$s) abort(404);
    $rows = q(LISTING_SQL . ' AND s.id = ? ORDER BY b.expiry_date', [$s['id']]);
    $fav = user() ? (bool) qv('SELECT 1 FROM favorites WHERE user_id = ? AND store_id = ?', [user()['id'], $s['id']]) : false;
    $rating = q1("SELECT round(avg(r.rating), 1) AS r, count(*) AS n FROM reviews r JOIN orders o ON o.id = r.order_id WHERE o.store_id = ?", [$s['id']]);
    $ulasan = q("SELECT r.*, u.name, u.avatar, u.deleted_at FROM reviews r JOIN orders o ON o.id = r.order_id JOIN users u ON u.id = o.user_id
                 WHERE o.store_id = ? ORDER BY r.created_at DESC LIMIT 6", [$s['id']]);
    view('buyer/store', ['title' => $s['name'], 's' => $s, 'rows' => $rows, 'fav' => $fav, 'rating' => $rating, 'ulasan' => $ulasan]);
}

function buyer_favorite_toggle(string $id): void
{
    $u = require_login('pembeli');
    if (qv('SELECT 1 FROM favorites WHERE user_id = ? AND store_id = ?', [$u['id'], (int) $id])) {
        run('DELETE FROM favorites WHERE user_id = ? AND store_id = ?', [$u['id'], (int) $id]);
        flash('ok', 'Toko dihapus dari favorit.');
    } else {
        run('INSERT INTO favorites (user_id, store_id) VALUES (?, ?) ON CONFLICT DO NOTHING', [$u['id'], (int) $id]);
        flash('ok', 'Toko masuk favorit. Kamu akan dikabari saat ada produk surplus baru.');
    }
    back('/toko/' . (int) $id);
}

function buyer_favorites(): void
{
    $u = require_login('pembeli');
    $rows = q("SELECT s.*, f.notify, (SELECT count(*) FROM listings l JOIN stock_batches b ON b.id = l.batch_id JOIN products p ON p.id = b.product_id
                 WHERE p.store_id = s.id AND l.active AND b.status = 'aktif' AND b.qty > 0) AS n
               FROM favorites f JOIN stores s ON s.id = f.store_id WHERE f.user_id = ? ORDER BY s.distance_m", [$u['id']]);
    view('buyer/favorites', ['title' => 'Toko favorit', 'rows' => $rows]);
}

// ---------- keranjang ----------
function cart_rows(int $uid): array
{
    return q("SELECT ci.qty, ci.pickup_slot, l.id, l.price, l.active, b.qty AS stok, b.status, b.expiry_date, p.name, p.image, p.normal_price, p.weight_grams,
                     s.id AS store_id, s.name AS store, s.distance_m, s.open_time, s.close_time
              FROM cart_items ci JOIN listings l ON l.id = ci.listing_id JOIN stock_batches b ON b.id = l.batch_id
              JOIN products p ON p.id = b.product_id JOIN stores s ON s.id = p.store_id
              WHERE ci.user_id = ? ORDER BY s.distance_m, p.name", [$uid]);
}

/** Cocokkan isi keranjang dengan stok terkini. Mengembalikan daftar pesan perubahan. */
function cart_sync(int $uid): array
{
    $msg = [];
    foreach (cart_rows($uid) as $r) {
        $habis = !$r['active'] || $r['status'] !== 'aktif' || $r['stok'] <= 0 || sisa_hari($r['expiry_date']) < 0;
        if ($habis) {
            run('DELETE FROM cart_items WHERE user_id = ? AND listing_id = ?', [$uid, $r['id']]);
            $msg[] = '<b>' . e($r['name']) . '</b> sudah habis terjual, jadi kami keluarkan dari keranjang.';
        } elseif ($r['qty'] > $r['stok']) {
            run('UPDATE cart_items SET qty = ? WHERE user_id = ? AND listing_id = ?', [$r['stok'], $uid, $r['id']]);
            $msg[] = 'Stok <b>' . e($r['name']) . '</b> tinggal ' . $r['stok'] . ', jumlah di keranjang sudah disesuaikan.';
        }
    }
    return $msg;
}

function cart_show(): void
{
    $u = require_login('pembeli');
    $changes = cart_sync((int) $u['id']);
    $rows = cart_rows((int) $u['id']);
    $groups = [];
    foreach ($rows as $r) {
        $g = &$groups[$r['store_id']];
        $g['store'] = $r['store']; $g['distance_m'] = $r['distance_m'];
        $g['slots'] = pickup_slots($r);
        $g['slot'] = $r['pickup_slot'] ?: ($g['slots'][0] ?? null);
        $g['items'][] = $r;
        unset($g);
    }
    view('buyer/cart', ['title' => 'Keranjang', 'groups' => $groups, 'changes' => $changes, 'metode' => $_SESSION['metode'] ?? 'qris']);
}

function cart_add(): void
{
    $u = require_login('pembeli');
    $id = (int) input('listing');
    $n = max(1, (int) input('qty', 1));
    $l = find_listing($id);
    if (!$l) { flash('err', 'Produk ini sudah tidak tersedia.'); back('/beranda'); }
    $ada = (int) qv('SELECT qty FROM cart_items WHERE user_id = ? AND listing_id = ?', [$u['id'], $id]);
    $baru = min((int) $l['qty'], $ada + $n);
    if ($ada + $n > $l['qty']) flash('info', 'Stok tinggal ' . $l['qty'] . ', jumlah disesuaikan.');
    $slot = input('slot');
    if ($slot !== '' && !in_array($slot, pickup_slots($l), true)) $slot = '';
    run('INSERT INTO cart_items (user_id, listing_id, qty, pickup_slot) VALUES (?, ?, ?, NULLIF(?, \'\'))
         ON CONFLICT (user_id, listing_id) DO UPDATE SET qty = EXCLUDED.qty, pickup_slot = COALESCE(EXCLUDED.pickup_slot, cart_items.pickup_slot)', [$u['id'], $id, $baru, $slot]);
    if ($slot !== '') run('UPDATE cart_items ci SET pickup_slot = ? FROM listings l JOIN stock_batches b ON b.id = l.batch_id JOIN products p ON p.id = b.product_id WHERE ci.listing_id = l.id AND ci.user_id = ? AND p.store_id = ?', [$slot, $u['id'], $l['store_id']]);
    if (input('langsung')) redirect('/keranjang');
    flash('ok', 'Masuk keranjang: ' . $l['name'] . '.');
    back('/keranjang');
}

function cart_add_bundle(): void
{
    $u = require_login('pembeli');
    $items = json_decode((string) input('paket'), true) ?: [];
    $n = 0;
    foreach ($items as $it) {
        $l = find_listing((int) ($it['id'] ?? 0));
        if (!$l) continue;
        $q = min((int) $l['qty'], max(1, (int) ($it['n'] ?? 1)));
        run('INSERT INTO cart_items (user_id, listing_id, qty) VALUES (?, ?, ?) ON CONFLICT (user_id, listing_id) DO UPDATE SET qty = LEAST(?, cart_items.qty + EXCLUDED.qty)', [$u['id'], $l['id'], $q, $l['qty']]);
        $n++;
    }
    flash($n ? 'ok' : 'err', $n ? 'Paket dari Nova masuk keranjang.' : 'Produk di paket ini sudah tidak tersedia.');
    redirect('/keranjang');
}

function cart_update(): void
{
    $u = require_login('pembeli');
    $id = (int) input('listing');
    $q = (int) input('qty');
    if ($q <= 0) {
        run('DELETE FROM cart_items WHERE user_id = ? AND listing_id = ?', [$u['id'], $id]);
    } else {
        $stok = (int) qv('SELECT b.qty FROM listings l JOIN stock_batches b ON b.id = l.batch_id WHERE l.id = ?', [$id]);
        if ($q > $stok) flash('info', 'Stok tinggal ' . $stok . '.');
        run('UPDATE cart_items SET qty = ? WHERE user_id = ? AND listing_id = ?', [max(1, min($q, $stok)), $u['id'], $id]);
    }
    if (isset($_POST['metode'])) $_SESSION['metode'] = input('metode') === 'toko' ? 'toko' : 'qris';
    redirect('/keranjang');
}

function cart_remove(): void
{
    $u = require_login('pembeli');
    $ids = array_map('intval', (array) ($_POST['listing'] ?? []));
    if ($ids) {
        run('DELETE FROM cart_items WHERE user_id = ? AND listing_id = ANY(?::int[])', [$u['id'], '{' . implode(',', $ids) . '}']);
        flash('ok', count($ids) . ' barang dihapus dari keranjang.');
    }
    redirect('/keranjang');
}

function cart_slot(): void
{
    $u = require_login('pembeli');
    $store = (int) input('toko');
    $slot = input('slot');
    $s = q1('SELECT * FROM stores WHERE id = ?', [$store]);
    if ($s && in_array($slot, pickup_slots($s), true)) {
        run('UPDATE cart_items ci SET pickup_slot = ? FROM listings l JOIN stock_batches b ON b.id = l.batch_id JOIN products p ON p.id = b.product_id
             WHERE ci.listing_id = l.id AND ci.user_id = ? AND p.store_id = ?', [$slot, $u['id'], $store]);
        flash('ok', 'Jam ambil di ' . $s['name'] . ' diubah ke ' . str_replace(['-', ':'], ['–', '.'], $slot) . '.');
    }
    redirect('/keranjang');
}

// ---------- profil pembeli ----------
function buyer_me(): void
{
    $u = require_login('pembeli');
    $d = q1("SELECT COALESCE(SUM(oi.qty * oi.weight_grams), 0) / 1000.0 AS kg, COALESCE(SUM(oi.qty * (oi.normal_price - oi.price)), 0) AS hemat
             FROM orders o JOIN order_items oi ON oi.order_id = o.id
             WHERE o.user_id = ? AND o.status = 'selesai' AND date_trunc('month', o.completed_at) = date_trunc('month', now())", [$u['id']]);
    $cnt = [];
    foreach (q("SELECT status, count(*) n FROM orders WHERE user_id = ? GROUP BY status", [$u['id']]) as $r) $cnt[$r['status']] = (int) $r['n'];
    $ulasan = (int) qv("SELECT count(*) FROM orders o LEFT JOIN reviews r ON r.order_id = o.id WHERE o.user_id = ? AND o.status = 'selesai' AND r.order_id IS NULL AND o.completed_at > now() - interval '14 days'", [$u['id']]);
    view('buyer/me', ['title' => 'Saya', 'u' => $u, 'd' => $d, 'cnt' => $cnt, 'ulasan' => $ulasan, 'nav' => 'saya']);
}

// ---------- Nova ----------
function nova_page(): void
{
    if (input('baru')) Nova::lupakan();
    $ai = Nova::aiConfig();
    view('buyer/nova', ['title' => 'Nova AI', 'nav' => 'nova', 'pakaiAI' => $ai !== null, 'tanya' => input('tanya')], 'app');
}

function nova_ask(): void
{
    $u = user();
    $key = 'nova_' . session_id();
    $_SESSION['nova_hits'] = array_filter($_SESSION['nova_hits'] ?? [], fn ($t) => $t > time() - 60);
    if (count($_SESSION['nova_hits']) >= 15) json_out(['text' => 'Nova perlu istirahat sebentar. Coba lagi dalam satu menit, ya.', 'items' => [], 'chips' => [], 'error' => true], 429);
    $_SESSION['nova_hits'][] = time();
    try {
        json_out(Nova::reply((string) input('pesan'), $u));
    } catch (Throwable $e) {
        error_log((string) $e);
        json_out(['text' => 'Maaf, Nova lagi kesulitan menjawab. Pesanmu tidak hilang, coba lagi sebentar.', 'items' => [], 'chips' => [], 'error' => true], 500);
    }
}

// ---------- chat pembeli <-> toko ----------
function chat_buyer(string $id): void
{
    $u = require_login('pembeli');
    $s = q1('SELECT * FROM stores WHERE id = ?', [(int) $id]);
    if (!$s) abort(404);
    $msgs = q('SELECT * FROM chat_messages WHERE store_id = ? AND buyer_id = ? ORDER BY created_at', [$s['id'], $u['id']]);
    view('shared/chat', ['title' => 'Chat ' . $s['name'], 'foto' => logo_toko($s, 38), 'judul' => $s['name'], 'sub' => 'Biasanya membalas dalam 10 menit', 'msgs' => $msgs, 'aku' => 'pembeli', 'aksi' => '/chat/' . $s['id'], 'kembali' => '/toko/' . $s['id']], 'polos-app');
}

function chat_buyer_send(string $id): void
{
    $u = require_login('pembeli');
    $s = q1('SELECT * FROM stores WHERE id = ?', [(int) $id]);
    $t = mb_substr(input('pesan'), 0, 1000);
    if ($s && $t !== '') {
        run("INSERT INTO chat_messages (store_id, buyer_id, sender, body) VALUES (?, ?, 'pembeli', ?)", [$s['id'], $u['id'], $t]);
        notify((int) $s['user_id'], 'info', 'Pesan dari ' . $u['name'], mb_substr($t, 0, 120), '/mitra/chat/' . $u['id']);
    }
    redirect('/chat/' . (int) $id);
}
