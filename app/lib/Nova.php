<?php
declare(strict_types=1);

/**
 * Nova AI: asisten belanja hemat.
 * Bawaan: aturan pintar (tanpa internet). Jika API key Claude diisi di config, jawaban memakai AI
 * dengan data produk yang sedang tayang sebagai konteks; bila AI gagal, kembali ke aturan bawaan.
 * Balasan: ['text' => html aman, 'items' => [...], 'chips' => [...], 'error' => bool]
 */
final class Nova
{
    public static function listings(): array
    {
        return q("SELECT l.id, l.price, l.discount_pct, b.qty, b.expiry_date, p.name, p.image, p.unit, p.normal_price, p.label_type,
                         s.id AS store_id, s.name AS store, s.distance_m, s.open_time, s.close_time, c.slug AS kategori
                  FROM listings l JOIN stock_batches b ON b.id = l.batch_id JOIN products p ON p.id = b.product_id
                  JOIN stores s ON s.id = p.store_id JOIN categories c ON c.id = p.category_id
                  WHERE l.active AND NOT s.paused AND b.status = 'aktif' AND b.qty > 0 AND b.expiry_date >= CURRENT_DATE ORDER BY b.expiry_date, l.price");
    }

    /** Pengaturan AI aktif: ['provider','key','model','base_url'] atau null bila belum diisi. */
    public static function aiConfig(): ?array
    {
        $a = config('ai');
        if (is_array($a) && ($a['key'] ?? '') !== '' && ($a['provider'] ?? '') !== '') return $a;
        $k = (string) config('anthropic_api_key', '');
        return $k !== '' ? ['provider' => 'claude', 'key' => $k, 'model' => (string) config('anthropic_model', '')] : null;
    }

    public static function reply(string $msg, ?array $user): array
    {
        $msg = trim(mb_substr($msg, 0, 1000));
        if ($msg === '') return self::bantuan();
        $cfg = self::aiConfig();
        if ($cfg) {
            $ai = self::tanyaAI($msg, $user, $cfg);
            if ($ai !== null) return $ai;
        }
        return self::aturan($msg, $user);
    }

    public static function lupakan(): void { unset($_SESSION['nova_riwayat']); }

    private static function bantuan(): array
    {
        return ['text' => 'Aku bisa carikan menu hemat sesuai anggaranmu, jelaskan label tanggal di kemasan, atau kasih ide masak dari isi keranjangmu. Coba tulis: <b>"Aku punya Rp25.000 buat 2 hari"</b>.',
                'items' => [], 'chips' => self::CHIPS];
    }

    private const CHIPS = ['Aku punya Rp25.000 buat 2 hari', 'Resep dari keranjangku', 'Toko yang masih buka', 'Beda kedaluwarsa dan baik digunakan sebelum?'];

    public static function aturan(string $msg, ?array $user): array
    {
        $m = mb_strtolower($msg);
        // anggaran
        if (preg_match('/rp\s?([\d.,]+)\s*(rb|ribu|k)?|([\d.,]+)\s*(rb|ribu|k)\b/u', $m, $mm)) {
            $num = $mm[1] !== '' ? $mm[1] : $mm[3];
            $suf = ($mm[2] ?? '') ?: ($mm[4] ?? '');
            $budget = (int) str_replace(['.', ','], '', $num);
            if ($suf) $budget *= 1000;
            $hari = preg_match('/(\d+)\s*hari/u', $m, $h) ? max(1, (int) $h[1]) : 1;
            return self::paket($budget, $hari);
        }
        if (preg_match('/kedaluwarsa|baik digunakan|best before|label|tanggal/u', $m)) {
            return ['text' => '<b>Kedaluwarsa</b> menyangkut keamanan: produk tidak boleh dimakan atau dijual setelah tanggal itu.<br><br><b>Baik digunakan sebelum</b> menyangkut mutu: rasa atau tekstur paling baik sebelum tanggal itu, dan biasanya masih aman bila kemasan utuh dan disimpan dengan benar.<br><br>Di PANGANOVA, keduanya hanya dijual <b>sebelum</b> tanggalnya. Produk yang lewat tanggal otomatis turun dari etalase.',
                    'items' => [], 'chips' => self::CHIPS];
        }
        if (preg_match('/resep|masak|ide/u', $m)) {
            $rows = $user ? q('SELECT p.name FROM cart_items ci JOIN listings l ON l.id = ci.listing_id JOIN stock_batches b ON b.id = l.batch_id JOIN products p ON p.id = b.product_id WHERE ci.user_id = ?', [$user['id']]) : [];
            if (!$rows) {
                return ['text' => 'Keranjangmu masih kosong. Tambahkan beberapa produk dulu, nanti aku kasih ide masak dari isinya.', 'items' => [], 'chips' => self::CHIPS];
            }
            $names = array_map(fn ($r) => mb_strtolower($r['name']), $rows);
            $ide = [];
            $all = implode(' ', $names);
            if (str_contains($all, 'roti') && str_contains($all, 'susu')) $ide[] = '<b>Puding roti susu kukus</b>: sobek roti, siram susu hangat dan sedikit gula, kukus 15 menit.';
            if (str_contains($all, 'mi')) $ide[] = '<b>Mi goreng telur dadar</b>: masak mi, campur dengan telur kocok, dadar tipis di wajan.';
            if (str_contains($all, 'biskuit') && str_contains($all, 'susu')) $ide[] = '<b>Es susu biskuit</b>: blender biskuit dengan susu dingin, minum segera.';
            if (str_contains($all, 'roti') && !str_contains($all, 'susu')) $ide[] = '<b>Roti panggang</b>: panggang roti di wajan tanpa minyak sampai renyah.';
            if (!$ide) $ide[] = 'Habiskan dulu produk yang tanggalnya paling dekat, lalu sisanya simpan di tempat sejuk dan kering.';
            return ['text' => 'Dari ' . e(implode(', ', array_map(fn ($r) => $r['name'], $rows))) . ', ini ide cepat:<br><br>' . implode('<br><br>', $ide), 'items' => [], 'chips' => self::CHIPS];
        }
        if (preg_match('/toko|buka|dekat/u', $m)) {
            $now = date('H:i:s');
            $rows = q("SELECT s.id, s.name, s.distance_m, s.close_time, count(l.id) AS n FROM stores s
                       LEFT JOIN products p ON p.store_id = s.id LEFT JOIN stock_batches b ON b.product_id = p.id AND b.status = 'aktif' AND b.qty > 0
                       LEFT JOIN listings l ON l.batch_id = b.id AND l.active
                       WHERE s.open_time <= ? AND s.close_time > ? GROUP BY s.id ORDER BY s.distance_m", [$now, $now]);
            if (!$rows) return ['text' => 'Saat ini belum ada toko mitra yang buka di sekitarmu. Coba lagi besok pagi, ya.', 'items' => [], 'chips' => self::CHIPS];
            $t = 'Toko di sekitarmu yang masih buka:<br>';
            foreach ($rows as $r) $t .= '<br>• <a href="/toko/' . $r['id'] . '"><b>' . e($r['name']) . '</b></a> · ' . $r['distance_m'] . ' m · buka sampai ' . jam($r['close_time']) . ' · ' . $r['n'] . ' produk hemat';
            return ['text' => $t, 'items' => [], 'chips' => self::CHIPS];
        }
        if (preg_match('/murah|hemat|diskon|rekomendasi|apa aja|apa saja/u', $m)) {
            $ls = array_slice(self::listings(), 0, 4);
            return ['text' => $ls ? 'Ini produk hemat yang paling dekat tanggalnya. Cepat habiskan biar tidak terbuang:' : 'Belum ada produk hemat yang tayang saat ini.', 'items' => self::items($ls), 'chips' => self::CHIPS];
        }
        $info = self::aiConfig() ? 'Nova sedang tidak bisa terhubung ke AI' . (config('debug') && self::$galat ? ' (' . e(self::$galat) . ')' : '') . ', jadi untuk sementara cuma bisa menjawab soal belanja.'
                                 : 'Nova sedang mode hemat (belum disambungkan ke AI), jadi baru bisa menjawab soal belanja.' . (config('debug') ? ' <i>Untuk bisa ditanya apa saja, isi kunci AI di config/ai-lokal.txt (lihat CARA-PAKAI.txt).</i>' : '');
        return ['text' => 'Maaf, aku belum bisa menjawab itu. ' . $info . '<br><br>' . self::bantuan()['text'], 'items' => [], 'chips' => self::CHIPS];
    }

    /** Susun paket dengan anggaran: utamakan tanggal terdekat, maksimal 2 toko, 1–2 unit per produk. */
    private static function paket(int $budget, int $hari): array
    {
        if ($budget < 1000) return ['text' => 'Anggarannya terlalu kecil. Coba sebut minimal Rp5.000, ya.', 'items' => [], 'chips' => self::CHIPS];
        $ls = self::listings();
        $pilih = [];
        $total = 0;
        $toko = [];
        foreach ($ls as $l) {
            if (count($toko) >= 2 && !isset($toko[$l['store_id']])) continue;
            $maks = min((int) $l['qty'], $hari >= 2 && $l['price'] < 5000 ? 2 : 1);
            for ($i = 0; $i < $maks; $i++) {
                if ($total + $l['price'] > $budget) break;
                $total += $l['price'];
                $toko[$l['store_id']] = true;
                $k = $l['id'];
                if (!isset($pilih[$k])) { $pilih[$k] = $l; $pilih[$k]['n'] = 0; }
                $pilih[$k]['n']++;
            }
        }
        if (!$pilih) return ['text' => 'Dengan ' . rupiah($budget) . ' belum ada produk yang cukup. Produk termurah saat ini ' . ($ls ? rupiah(min(array_column($ls, 'price'))) : '–') . '.', 'items' => [], 'chips' => self::CHIPS];
        $normal = array_sum(array_map(fn ($p) => $p['normal_price'] * $p['n'], $pilih));
        $text = sprintf('Ini paket dari %d toko untuk %d hari. Semua masih jauh dari tanggal kedaluwarsa saat kamu ambil hari ini.<br><br>Total <b>%s</b> · kamu hemat <b>%s</b> · sisa anggaran <b>%s</b>.',
            count($toko), $hari, rupiah($total), rupiah($normal - $total), rupiah($budget - $total));
        return ['text' => $text, 'items' => self::items(array_values($pilih)), 'chips' => self::CHIPS, 'paket' => array_map(fn ($p) => ['id' => $p['id'], 'n' => $p['n']], array_values($pilih))];
    }

    private static function items(array $ls): array
    {
        return array_map(fn ($l) => [
            'id' => (int) $l['id'], 'nama' => $l['name'] . (($l['n'] ?? 1) > 1 ? ' × ' . $l['n'] : ''), 'toko' => $l['store'],
            'ed' => tgl($l['expiry_date'], false), 'harga' => rupiah($l['price'] * ($l['n'] ?? 1)), 'img' => img_produk($l['image']),
        ], $ls);
    }

    /** Kirim pertanyaan ke AI (Gemini / Claude / OpenAI-kompatibel). Null bila gagal, lalu dipakai aturan bawaan. */
    private static function tanyaAI(string $msg, ?array $user, array $cfg): ?array
    {
        if (!function_exists('curl_init')) { self::$galat = 'Ekstensi curl PHP belum aktif.'; return null; }
        $ls = self::listings();
        $ctx = array_map(fn ($l) => ['id' => (int) $l['id'], 'nama' => $l['name'], 'harga' => (int) $l['price'], 'harga_normal' => (int) $l['normal_price'],
            'potongan' => (int) $l['discount_pct'] . '%', 'kedaluwarsa' => $l['expiry_date'], 'label' => $l['label_type'], 'stok' => (int) $l['qty'],
            'toko' => $l['store'], 'jarak_m' => (int) $l['distance_m'], 'buka' => substr($l['open_time'], 0, 5) . '-' . substr($l['close_time'], 0, 5)], $ls);
        $keranjang = $user ? array_column(q('SELECT p.name FROM cart_items ci JOIN listings l ON l.id = ci.listing_id JOIN stock_batches b ON b.id = l.batch_id JOIN products p ON p.id = b.product_id WHERE ci.user_id = ?', [$user['id']]), 'name') : [];
        $system = "Kamu adalah Nova, asisten AI yang ramah di aplikasi PANGANOVA (Indonesia). PANGANOVA menjual pangan yang mendekati tanggal kedaluwarsa dari toko kelontong dengan harga lebih murah untuk mengurangi food waste, mendukung SDGs 12 dan 8.\n"
            . "ATURAN:\n"
            . "1. Kamu boleh menjawab pertanyaan APA SAJA, termasuk yang tidak berhubungan dengan belanja (pelajaran, pengetahuan umum, curhat ringan, matematika, coding, ide, terjemahan, dll). Jawab dengan benar dan membantu, jangan menolak hanya karena topiknya melenceng.\n"
            . "2. Pakai bahasa Indonesia yang santai dan mudah dipahami (ikuti bahasa pengguna bila ia memakai bahasa lain). Ringkas: biasanya di bawah 150 kata, kecuali pengguna minta penjelasan panjang.\n"
            . "3. Format boleh: **tebal** dan daftar dengan '- '. Jangan pakai tabel, judul markdown, atau kode HTML.\n"
            . "4. Kalau menyarankan produk PANGANOVA, hanya pakai produk dari daftar di bawah, sebutkan harga persisnya, lalu tulis di baris paling akhir penanda [[produk:ID,ID]] berisi id produk yang kamu sarankan (penanda ini akan diubah jadi kartu produk). Jangan mengarang produk atau harga.\n"
            . "5. Jangan menyarankan memakan produk yang sudah lewat tanggal kedaluwarsa. Untuk pertanyaan medis, hukum, atau keuangan yang serius, beri info umum dan sarankan bertanya ke ahlinya.\n"
            . "6. Kamu tidak bisa melihat gambar, membuka link, atau melakukan transaksi; arahkan pengguna ke menu aplikasi bila perlu (Keranjang, Pesanan, Toko).\n"
            . "Waktu sekarang: " . date('l, d F Y H:i') . " WIB. Pengguna: " . ($user ? explode(' ', $user['name'])[0] : 'tamu (belum masuk)') . ".\n"
            . "Isi keranjang pengguna: " . ($keranjang ? implode(', ', $keranjang) : 'kosong') . ".\n"
            . "Produk yang sedang tayang (JSON): " . json_encode($ctx, JSON_UNESCAPED_UNICODE);

        $riwayat = array_slice($_SESSION['nova_riwayat'] ?? [], -12);
        $pesan = array_merge($riwayat, [['role' => 'user', 'content' => $msg]]);
        $txt = self::kirim($cfg, $system, $pesan);
        if ($txt === null) return null;

        $_SESSION['nova_riwayat'] = array_slice(array_merge($pesan, [['role' => 'assistant', 'content' => $txt]]), -12);

        // ubah penanda [[produk:..]] jadi kartu produk
        $ids = [];
        if (preg_match_all('/\[\[\s*produk\s*:\s*([\d,\s]+)\]\]/iu', $txt, $mm)) {
            foreach ($mm[1] as $grp) foreach (preg_split('/[,\s]+/', $grp) as $x) if ((int) $x) $ids[] = (int) $x;
            $txt = trim(preg_replace('/\[\[\s*produk\s*:[^\]]*\]\]/iu', '', $txt));
        }
        $byId = array_column($ls, null, 'id');
        $pilih = array_values(array_filter(array_map(fn ($i) => $byId[$i] ?? null, array_unique($ids))));
        $out = ['text' => self::format($txt), 'items' => self::items($pilih), 'chips' => self::CHIPS, 'ai' => true];
        if ($pilih) $out['paket'] = array_map(fn ($l) => ['id' => (int) $l['id'], 'n' => 1], $pilih);
        return $out;
    }

    public static ?string $galat = null;

    /** Panggil API sesuai penyedia. Mengembalikan teks jawaban atau null. */
    private static function kirim(array $cfg, string $system, array $pesan): ?string
    {
        $prov = $cfg['provider'];
        if ($prov === 'claude' || $prov === 'anthropic') {
            [$code, $j] = self::http('https://api.anthropic.com/v1/messages', ['x-api-key: ' . $cfg['key'], 'anthropic-version: 2023-06-01'],
                ['model' => $cfg['model'] ?: 'claude-sonnet-5-5', 'max_tokens' => 900, 'system' => $system, 'messages' => $pesan]);
            if ($code !== 200) { self::$galat = self::pesanGalat($code, $j); return null; }
            $t = implode('', array_map(fn ($b) => $b['text'] ?? '', $j['content'] ?? []));
            return $t !== '' ? $t : null;
        }
        // gemini & openai memakai format chat completions yang sama
        $base = rtrim($cfg['base_url'] ?? '', '/');
        if ($base === '') $base = $prov === 'gemini' ? 'https://generativelanguage.googleapis.com/v1beta/openai' : 'https://api.openai.com/v1';
        $model = $cfg['model'] ?? '';
        if ($model === '') $model = $prov === 'gemini' ? self::modelGemini($base, $cfg['key']) : 'gpt-4o-mini';
        if ($model === null) return null;
        $body = ['model' => $model, 'messages' => array_merge([['role' => 'system', 'content' => $system]], $pesan), 'max_tokens' => 900];
        if ($prov === 'gemini') $body['reasoning_effort'] = 'low';
        [$code, $j] = self::http($base . '/chat/completions', ['Authorization: Bearer ' . $cfg['key']], $body);
        if ($code === 400 && isset($body['reasoning_effort'])) { // model lama tanpa pengaturan penalaran
            unset($body['reasoning_effort']);
            [$code, $j] = self::http($base . '/chat/completions', ['Authorization: Bearer ' . $cfg['key']], $body);
        }
        if ($code !== 200) { self::$galat = self::pesanGalat($code, $j); return null; }
        $t = (string) ($j['choices'][0]['message']['content'] ?? '');
        return $t !== '' ? $t : null;
    }

    /** Pilih model Gemini "flash" terbaru yang tersedia untuk kunci ini (disimpan sementara 1 hari). */
    private static function modelGemini(string $base, string $key): ?string
    {
        $f = sys_get_temp_dir() . '/panganova-gemini-model-' . md5($key);
        if (is_file($f) && filemtime($f) > time() - 86400 && ($m = trim((string) file_get_contents($f))) !== '') return $m;
        [$code, $j] = self::http($base . '/models', ['Authorization: Bearer ' . $key], null);
        if ($code !== 200) { self::$galat = self::pesanGalat($code, $j); return null; }
        $ids = array_map(fn ($m) => preg_replace('#^models/#', '', (string) ($m['id'] ?? '')), $j['data'] ?? []);
        $cocok = array_values(array_filter($ids, fn ($id) => preg_match('/^gemini-[\d.]+-flash(-latest)?$/', $id)));
        if (!$cocok) $cocok = array_values(array_filter($ids, fn ($id) => str_contains($id, 'flash') && !preg_match('/image|tts|audio|live|embed|thinking|exp|preview/', $id)));
        if (!$cocok) { self::$galat = 'Tidak ada model Gemini flash untuk kunci ini. Isi nama model di baris 3 config/ai-lokal.txt.'; return null; }
        usort($cocok, fn ($a, $b) => version_compare(preg_replace('/[^\d.]/', '', $b), preg_replace('/[^\d.]/', '', $a)));
        @file_put_contents($f, $cocok[0]);
        return $cocok[0];
    }

    private static function http(string $url, array $headers, ?array $body): array
    {
        $ch = curl_init($url);
        $opt = [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 40, CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_HTTPHEADER => array_merge(['content-type: application/json'], $headers)];
        if (is_file(__DIR__ . '/cacert.pem')) $opt[CURLOPT_CAINFO] = __DIR__ . '/cacert.pem';
        if ($body !== null) { $opt[CURLOPT_POST] = true; $opt[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE); }
        curl_setopt_array($ch, $opt);
        $res = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($res === false) { self::$galat = 'Tidak bisa terhubung ke layanan AI (' . curl_error($ch) . ').'; $code = 0; }
        curl_close($ch);
        return [$code, json_decode((string) $res, true) ?: []];
    }

    private static function pesanGalat(int $code, array $j): string
    {
        if ($code === 0) return self::$galat ?? 'Tidak bisa terhubung ke layanan AI.';
        $m = $j['error']['message'] ?? ($j[0]['error']['message'] ?? '');
        $why = [400 => 'permintaan ditolak', 401 => 'API key salah', 403 => 'API key tidak punya akses', 404 => 'nama model tidak ditemukan', 429 => 'kuota/batas pemakaian habis, coba lagi nanti'][$code] ?? 'kesalahan layanan';
        return "Layanan AI menjawab $code ($why)" . ($m ? ': ' . mb_substr((string) $m, 0, 160) : '.');
    }

    /** Teks AI → HTML aman: **tebal**, daftar "- ", baris baru. */
    private static function format(string $t): string
    {
        $t = e(trim($t));
        $t = preg_replace('/\*\*(.+?)\*\*/su', '<b>$1</b>', $t);
        $t = preg_replace('/^\s*[-*•]\s+/mu', '• ', $t);
        $t = preg_replace('/^#{1,6}\s*/mu', '', $t);
        return nl2br($t);
    }
}
