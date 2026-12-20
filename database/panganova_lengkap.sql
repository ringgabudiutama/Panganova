-- =============================================================
-- PANGANOVA · file SQL lengkap (struktur + data dummy)
-- Cara pakai di pgAdmin: buat database 'panganova', klik kanan > Query Tool,
-- buka file ini (ikon folder), lalu tekan F5 / tombol Execute.
-- =============================================================
-- =============================================================
-- PANGANOVA · skema database PostgreSQL
-- Jalankan: psql -U postgres -d panganova -f database/schema.sql
-- =============================================================
SET client_encoding = 'UTF8';
SET client_min_messages = warning;

DROP TABLE IF EXISTS login_history CASCADE;
DROP TABLE IF EXISTS chat_messages, notifications, payouts, reviews, favorites, order_items, orders, payments,
  cart_items, listings, stock_batches, products, categories, stores, otp_codes, users CASCADE;

-- ---------- akun ----------
CREATE TABLE users (
  id              SERIAL PRIMARY KEY,
  role            VARCHAR(10)  NOT NULL CHECK (role IN ('pembeli', 'mitra')),
  name            VARCHAR(120) NOT NULL,
  phone           VARCHAR(20)  NOT NULL UNIQUE,          -- disimpan tanpa awalan 0/62, contoh 81234567890
  email           VARCHAR(160),
  password_hash   VARCHAR(255) NOT NULL,
  phone_verified_at TIMESTAMPTZ,
  failed_logins   INT NOT NULL DEFAULT 0,
  locked_until    TIMESTAMPTZ,
  pickup_address  VARCHAR(200) DEFAULT 'Jl. Soekarno Hatta, Lowokwaru, Malang',
  notif_promo     BOOLEAN NOT NULL DEFAULT TRUE,
  notif_order     BOOLEAN NOT NULL DEFAULT TRUE,
  notif_nova      BOOLEAN NOT NULL DEFAULT FALSE,
  created_at      TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE otp_codes (
  id         SERIAL PRIMARY KEY,
  user_id    INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  purpose    VARCHAR(20) NOT NULL CONSTRAINT otp_codes_purpose_check CHECK (purpose IN ('verifikasi', 'reset', 'ganti_hp')),
  code_hash  VARCHAR(255) NOT NULL,
  attempts   INT NOT NULL DEFAULT 0,
  expires_at TIMESTAMPTZ NOT NULL,
  used_at    TIMESTAMPTZ,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

-- ---------- toko & produk ----------
CREATE TABLE stores (
  id           SERIAL PRIMARY KEY,
  user_id      INT NOT NULL UNIQUE REFERENCES users(id) ON DELETE CASCADE,
  name         VARCHAR(120) NOT NULL,
  initials     VARCHAR(3)   NOT NULL,
  address      VARCHAR(200) NOT NULL,
  distance_m   INT NOT NULL DEFAULT 500,                -- jarak contoh dari lokasi pembeli
  lat          NUMERIC(9,6),
  lng          NUMERIC(9,6),
  open_time    TIME NOT NULL DEFAULT '07:00',
  close_time   TIME NOT NULL DEFAULT '21:00',
  bank_name    VARCHAR(40),
  bank_account VARCHAR(40),
  bank_holder  VARCHAR(120),
  created_at   TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE categories (
  id    SERIAL PRIMARY KEY,
  slug  VARCHAR(40) NOT NULL UNIQUE,
  name  VARCHAR(40) NOT NULL,
  icon  VARCHAR(400) NOT NULL,                          -- path SVG 24x24
  sort  INT NOT NULL DEFAULT 0
);

CREATE TABLE products (
  id            SERIAL PRIMARY KEY,
  store_id      INT NOT NULL REFERENCES stores(id) ON DELETE CASCADE,
  category_id   INT NOT NULL REFERENCES categories(id),
  barcode       VARCHAR(32),
  name          VARCHAR(160) NOT NULL,
  unit          VARCHAR(20)  NOT NULL DEFAULT 'pcs',
  normal_price  INT NOT NULL CHECK (normal_price > 0),
  weight_grams  INT NOT NULL DEFAULT 250,
  image         VARCHAR(200),
  description   TEXT,
  label_type    VARCHAR(20) NOT NULL DEFAULT 'kedaluwarsa' CHECK (label_type IN ('kedaluwarsa', 'baik_sebelum')),
  created_at    TIMESTAMPTZ NOT NULL DEFAULT now(),
  UNIQUE (store_id, barcode)
);

-- Satu batch = stok yang masuk dengan tanggal kedaluwarsa yang sama
CREATE TABLE stock_batches (
  id           SERIAL PRIMARY KEY,
  product_id   INT NOT NULL REFERENCES products(id) ON DELETE CASCADE,
  qty          INT NOT NULL CHECK (qty >= 0),
  expiry_date  DATE NOT NULL,
  status       VARCHAR(12) NOT NULL DEFAULT 'aktif' CHECK (status IN ('aktif', 'kedaluwarsa', 'ditarik', 'habis')),
  withdrawn_qty INT NOT NULL DEFAULT 0,
  withdrawn_at TIMESTAMPTZ,
  received_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);

-- Batch yang ditayangkan di etalase dengan potongan harga
CREATE TABLE listings (
  id            SERIAL PRIMARY KEY,
  batch_id      INT NOT NULL UNIQUE REFERENCES stock_batches(id) ON DELETE CASCADE,
  discount_pct  INT NOT NULL CHECK (discount_pct BETWEEN 0 AND 90),
  price         INT NOT NULL CHECK (price > 0),
  active        BOOLEAN NOT NULL DEFAULT TRUE,
  created_at    TIMESTAMPTZ NOT NULL DEFAULT now()
);

-- ---------- belanja ----------
CREATE TABLE cart_items (
  user_id      INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  listing_id   INT NOT NULL REFERENCES listings(id) ON DELETE CASCADE,
  qty          INT NOT NULL CHECK (qty > 0),
  pickup_slot  VARCHAR(11),                              -- contoh '17:00-17:30'
  PRIMARY KEY (user_id, listing_id)
);

CREATE TABLE payments (
  id          SERIAL PRIMARY KEY,
  user_id     INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  method      VARCHAR(10) NOT NULL CHECK (method IN ('qris', 'toko')),
  amount      INT NOT NULL,
  status      VARCHAR(12) NOT NULL DEFAULT 'menunggu' CHECK (status IN ('menunggu', 'lunas', 'kedaluwarsa', 'batal')),
  qris_ref    VARCHAR(40) NOT NULL,
  expires_at  TIMESTAMPTZ NOT NULL,
  paid_at     TIMESTAMPTZ,
  created_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE orders (
  id            SERIAL PRIMARY KEY,
  code          VARCHAR(12) NOT NULL UNIQUE,            -- PNV-24818
  payment_id    INT NOT NULL REFERENCES payments(id) ON DELETE CASCADE,
  user_id       INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  store_id      INT NOT NULL REFERENCES stores(id),
  status        VARCHAR(16) NOT NULL DEFAULT 'menunggu_bayar'
                CHECK (status IN ('menunggu_bayar', 'disiapkan', 'siap_diambil', 'selesai', 'dibatalkan')),
  total         INT NOT NULL,
  normal_total  INT NOT NULL,
  pickup_date   DATE NOT NULL DEFAULT CURRENT_DATE,
  pickup_start  TIME NOT NULL,
  pickup_end    TIME NOT NULL,
  pin           CHAR(4) NOT NULL,
  qr_token      VARCHAR(40) NOT NULL UNIQUE,
  pin_attempts  INT NOT NULL DEFAULT 0,
  pin_locked_until TIMESTAMPTZ,
  cancel_reason VARCHAR(200),
  paid_at       TIMESTAMPTZ,
  ready_at      TIMESTAMPTZ,
  completed_at  TIMESTAMPTZ,
  created_at    TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE order_items (
  id            SERIAL PRIMARY KEY,
  order_id      INT NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
  listing_id    INT REFERENCES listings(id) ON DELETE SET NULL,
  product_id    INT REFERENCES products(id) ON DELETE SET NULL,
  product_name  VARCHAR(160) NOT NULL,
  image         VARCHAR(200),
  qty           INT NOT NULL CHECK (qty > 0),
  price         INT NOT NULL,
  normal_price  INT NOT NULL,
  weight_grams  INT NOT NULL DEFAULT 250
);

CREATE TABLE reviews (
  order_id   INT PRIMARY KEY REFERENCES orders(id) ON DELETE CASCADE,
  rating     INT NOT NULL CHECK (rating BETWEEN 1 AND 5),
  tags       VARCHAR(200),
  comment    TEXT,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE favorites (
  user_id  INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  store_id INT NOT NULL REFERENCES stores(id) ON DELETE CASCADE,
  notify   BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (user_id, store_id)
);

CREATE TABLE payouts (
  id         SERIAL PRIMARY KEY,
  store_id   INT NOT NULL REFERENCES stores(id) ON DELETE CASCADE,
  amount     INT NOT NULL CHECK (amount > 0),
  status     VARCHAR(10) NOT NULL DEFAULT 'diproses' CHECK (status IN ('diproses', 'cair')),
  created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE notifications (
  id         SERIAL PRIMARY KEY,
  user_id    INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  kind       VARCHAR(12) NOT NULL DEFAULT 'info',        -- pesanan, stok, dana, info
  title      VARCHAR(160) NOT NULL,
  body       VARCHAR(400) NOT NULL,
  link       VARCHAR(200),
  read_at    TIMESTAMPTZ,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE chat_messages (
  id         SERIAL PRIMARY KEY,
  store_id   INT NOT NULL REFERENCES stores(id) ON DELETE CASCADE,
  buyer_id   INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  sender     VARCHAR(8) NOT NULL CHECK (sender IN ('pembeli', 'toko')),
  body       VARCHAR(1000) NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE INDEX idx_batches_expiry ON stock_batches (expiry_date) WHERE status = 'aktif';
CREATE INDEX idx_orders_store ON orders (store_id, status);
CREATE INDEX idx_orders_user ON orders (user_id, status);
CREATE INDEX idx_notif_user ON notifications (user_id, read_at);
CREATE INDEX idx_chat ON chat_messages (store_id, buyer_id, created_at);

-- Pengaturan akun & toko (versi 2)
ALTER TABLE users  ADD COLUMN IF NOT EXISTS avatar        VARCHAR(200);
ALTER TABLE users  ADD COLUMN IF NOT EXISTS session_ver   INT NOT NULL DEFAULT 1;
ALTER TABLE users  ADD COLUMN IF NOT EXISTS deleted_at    TIMESTAMPTZ;
ALTER TABLE users  ADD COLUMN IF NOT EXISTS notif_wa      BOOLEAN NOT NULL DEFAULT TRUE;
ALTER TABLE users  ADD COLUMN IF NOT EXISTS pref_radius   INT NOT NULL DEFAULT 0;
ALTER TABLE users  ADD COLUMN IF NOT EXISTS pref_urut     VARCHAR(10) NOT NULL DEFAULT 'dekat';
ALTER TABLE users  ADD COLUMN IF NOT EXISTS pref_kategori VARCHAR(200) NOT NULL DEFAULT '';
ALTER TABLE users  ADD COLUMN IF NOT EXISTS pref_label    BOOLEAN NOT NULL DEFAULT TRUE;
ALTER TABLE stores ADD COLUMN IF NOT EXISTS logo          VARCHAR(200);
ALTER TABLE stores ADD COLUMN IF NOT EXISTS description   VARCHAR(300);
ALTER TABLE stores ADD COLUMN IF NOT EXISTS phone_store   VARCHAR(20);
ALTER TABLE stores ADD COLUMN IF NOT EXISTS paused        BOOLEAN NOT NULL DEFAULT FALSE;
ALTER TABLE stores ADD COLUMN IF NOT EXISTS paused_note   VARCHAR(160);
ALTER TABLE stores ADD COLUMN IF NOT EXISTS auto_publish  BOOLEAN NOT NULL DEFAULT FALSE;
ALTER TABLE stores ADD COLUMN IF NOT EXISTS remind_days   INT NOT NULL DEFAULT 7;
ALTER TABLE stores ADD COLUMN IF NOT EXISTS closed_days   VARCHAR(20) NOT NULL DEFAULT '';
ALTER TABLE otp_codes DROP CONSTRAINT IF EXISTS otp_codes_purpose_check;
ALTER TABLE otp_codes ADD CONSTRAINT otp_codes_purpose_check CHECK (purpose IN ('verifikasi', 'reset', 'ganti_hp'));
CREATE TABLE IF NOT EXISTS login_history (
  id         SERIAL PRIMARY KEY,
  user_id    INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  success    BOOLEAN NOT NULL,
  ip         VARCHAR(64),
  agent      VARCHAR(300),
  created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS login_history_user ON login_history (user_id, created_at DESC);

-- =============================================================
-- PANGANOVA · data contoh / dummy (tanggal & jam dihitung dari saat file ini dijalankan)
-- Semua nama orang, toko, nomor, dan transaksi di bawah ini FIKTIF, hanya untuk mencoba alur.
--
-- Akun pembeli (sandi: nova12345)
--   0812 3456 7890  Ringga Budi     (akun utama, punya pesanan di semua status)
--   0812 3450 0001  Sinta Maharani  · 0812 3450 0002 Bayu Pratama
--   0812 3450 0003  Dewi Lestari    · 0812 3450 0004 Andi Saputra
-- Akun mitra toko (sandi: mitra12345)
--   0812 0000 0001  Toko Berkah     · 0812 0000 0002 Kios Bu Sri
-- =============================================================
SET client_encoding = 'UTF8';
SET TIME ZONE 'Asia/Jakarta';

INSERT INTO users (id, role, name, phone, email, password_hash, phone_verified_at, created_at) VALUES
 (1,  'pembeli', 'Ringga Budi',     '81234567890', 'ringga@contoh.id', '$2y$10$WFlhsYLbW2.7RO0HOEP/ze.hdW3ZKsikYUi4AgwFYq31o3tKgVqP.', now(), now() - interval '75 days'),
 (2,  'mitra',   'Toko Berkah',     '81200000001', NULL, '$2y$10$lV1EyqEwHt1zdmxp7sPUQej1V1YWCydGXXVvHF2ilmVOAfS1NbS3C', now(), now() - interval '90 days'),
 (3,  'mitra',   'Kios Bu Sri',     '81200000002', NULL, '$2y$10$lV1EyqEwHt1zdmxp7sPUQej1V1YWCydGXXVvHF2ilmVOAfS1NbS3C', now(), now() - interval '90 days'),
 (4,  'pembeli', 'Sinta Maharani',  '81234500001', 'sinta@contoh.id', '$2y$10$WFlhsYLbW2.7RO0HOEP/ze.hdW3ZKsikYUi4AgwFYq31o3tKgVqP.', now(), now() - interval '60 days'),
 (5,  'pembeli', 'Bayu Pratama',    '81234500002', NULL, '$2y$10$WFlhsYLbW2.7RO0HOEP/ze.hdW3ZKsikYUi4AgwFYq31o3tKgVqP.', now(), now() - interval '55 days'),
 (6,  'pembeli', 'Dewi Lestari',    '81234500003', 'dewi@contoh.id', '$2y$10$WFlhsYLbW2.7RO0HOEP/ze.hdW3ZKsikYUi4AgwFYq31o3tKgVqP.', now(), now() - interval '40 days'),
 (7,  'pembeli', 'Andi Saputra',    '81234500004', NULL, '$2y$10$WFlhsYLbW2.7RO0HOEP/ze.hdW3ZKsikYUi4AgwFYq31o3tKgVqP.', now(), now() - interval '20 days');
SELECT setval('users_id_seq', 7);
UPDATE users SET pref_kategori = 'roti,susu' WHERE id = 1;

INSERT INTO stores (id, user_id, name, initials, address, distance_m, lat, lng, open_time, close_time, bank_name, bank_account, bank_holder, description, phone_store, closed_days, auto_publish, remind_days, created_at) VALUES
 (1, 2,  'Toko Berkah', 'TB', 'Jl. Soekarno Hatta No. 9, Lowokwaru, Malang', 350, -7.946100, 112.616300, '06:00', '21:00', 'BRI', '012301004821507', 'Toko Berkah',
     'Toko kelontong keluarga dekat kampus. Roti dan susu datang tiap pagi, sisa stok yang mendekati tanggal dijual lebih murah di PANGANOVA.', '81233300001', '', FALSE, 7, now() - interval '90 days'),
 (2, 3,  'Kios Bu Sri', 'BS', 'Jl. Kertoraharjo No. 21, Lowokwaru, Malang', 500, -7.943900, 112.612800, '06:00', '20:00', 'BNI', '0882104417', 'Sri Wahyuni',
     'Kios kecil serba ada: mi instan, bumbu dapur, dan camilan.', NULL, '', FALSE, 7, now() - interval '90 days');
SELECT setval('stores_id_seq', 2);

INSERT INTO categories (slug, name, icon, sort) VALUES
 ('roti', 'Roti', 'M5 10a4 4 0 0 1 4-4h6a4 4 0 0 1 4 4v1a1 1 0 0 1-1 1v7H6v-7a1 1 0 0 1-1-1z', 1),
 ('susu', 'Susu', 'M8 3h8v3l2 3v12H6V9l2-3zM6 12h12', 2),
 ('mi-instan', 'Mi Instan', 'M3 11h18a9 9 0 0 1-18 0zM8 7c0-1 1-1 1-2s-1-1-1-2M12 7c0-1 1-1 1-2s-1-1-1-2M16 7c0-1 1-1 1-2s-1-1-1-2', 3),
 ('camilan', 'Camilan', 'M12 3a9 9 0 1 0 9 9 3 3 0 0 1-3-3 3 3 0 0 1-3-3 3 3 0 0 1-3-3zM9 12h.01M14 15h.01M10 16h.01', 4),
 ('minuman', 'Minuman', 'M7 4h10l-1.5 16h-7zM7.5 9h9', 5),
 ('bumbu', 'Bumbu', 'M9 3h6v4H9zM7 7h10v14H7z', 6),
 ('beku', 'Beku', 'M12 3v18M4.5 7.5l15 9M19.5 7.5l-15 9', 7),
 ('sarapan', 'Sarapan', 'M12 5a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6z', 8);

INSERT INTO products (id, store_id, category_id, barcode, name, unit, normal_price, weight_grams, image, description, label_type) VALUES
 (1, 1, (SELECT id FROM categories WHERE slug='roti'),      '8996001600016', 'Roti sobek cokelat, isi 4', 'bungkus', 16500, 300, 'roti.jpg', 'Roti sobek isi cokelat, empat potong per bungkus.', 'kedaluwarsa'),
 (2, 1, (SELECT id FROM categories WHERE slug='susu'),      '8992753102034', 'Susu UHT full cream 1 L', 'kotak', 19900, 1030, 'susu.jpg', 'Susu UHT full cream kemasan 1 liter.', 'baik_sebelum'),
 (3, 1, (SELECT id FROM categories WHERE slug='camilan'),   '8996001302101', 'Biskuit sandwich cokelat', 'bungkus', 8500, 150, 'biskuit.jpg', 'Biskuit gandum isi krim cokelat.', 'baik_sebelum'),
 (4, 1, (SELECT id FROM categories WHERE slug='mi-instan'), '089686010947', 'Mi instan rasa ayam bawang', 'pcs', 3500, 80, 'mi-ayam.jpg', 'Mi instan kuah rasa ayam bawang.', 'baik_sebelum'),
 (5, 2, (SELECT id FROM categories WHERE slug='mi-instan'), '089686010015', 'Mi instan goreng, isi 5', 'pak', 17500, 425, 'mi-goreng.jpg', 'Mi instan goreng, lima bungkus per pak.', 'baik_sebelum'),
 (6, 2, (SELECT id FROM categories WHERE slug='mi-instan'), '089686010961', 'Mi instan rasa ayam bawang, isi 5', 'pak', 17000, 400, 'mi-ayam.jpg', 'Mi instan kuah rasa ayam bawang, lima bungkus per pak.', 'baik_sebelum'),
 (7, 2, (SELECT id FROM categories WHERE slug='mi-instan'), '089686010022', 'Mi instan goreng', 'pcs', 3500, 85, 'mi-goreng.jpg', 'Mi instan goreng satuan.', 'baik_sebelum');
SELECT setval('products_id_seq', 7);

-- stok di rak: campuran lewat tanggal, hari ini, ≤3 hari, 4–7 hari, dan masih aman
INSERT INTO stock_batches (id, product_id, qty, expiry_date, status, received_at) VALUES
 (1, 1, 10, CURRENT_DATE + 2,  'aktif', now() - interval '3 days'),
 (2, 2, 6,  CURRENT_DATE + 4,  'aktif', now() - interval '20 days'),
 (3, 3, 14, CURRENT_DATE + 7,  'aktif', now() - interval '30 days'),
 (4, 4, 3,  CURRENT_DATE - 1,  'aktif', now() - interval '90 days'),
 (5, 5, 6,  CURRENT_DATE + 14, 'aktif', now() - interval '40 days'),
 (6, 6, 4,  CURRENT_DATE + 16, 'aktif', now() - interval '40 days'),
 (7, 7, 24, CURRENT_DATE + 14, 'aktif', now() - interval '10 days');
SELECT setval('stock_batches_id_seq', 7);

-- etalase (batch 4 sudah lewat tanggal → muncul di Smart Inventory sebagai "Kedaluwarsa")
INSERT INTO listings (batch_id, discount_pct, price) VALUES
 (1, 20, 13200), (2, 10, 17900), (3, 15, 7200), (5, 10, 15700), (6, 10, 15300), (7, 10, 3150);

-- ---------- riwayat penjualan 60 hari (untuk laporan, prediksi, ulasan) ----------
DO $$
DECLARE
  d INT; n INT; k INT; oid INT; pay INT; q INT; st INT; c INT := 14000; buyer INT;
  pr RECORD; buyers INT[] := ARRAY[1, 4, 5, 6, 7, 1, 4, 5];
  ramai INT[] := ARRAY[3, 2];
  tag TEXT[] := ARRAY['Masih segar', 'Sesuai foto', 'Toko ramah', 'Ambil cepat'];
  kom TEXT[] := ARRAY['Rotinya masih empuk, mantap.', 'Lumayan hemat buat anak kos.', 'Penjual ramah, pesanan sudah disiapkan.', 'Sesuai deskripsi.', NULL, NULL, NULL];
  mulai INT;
BEGIN
  PERFORM setseed(0.42);
  FOR d IN 1..60 LOOP
    FOR st IN 1..2 LOOP
      n := floor(random() * (ramai[st] + 1))::int + (CASE WHEN st = 1 THEN 1 ELSE 0 END);
      FOR k IN 1..n LOOP
        buyer := buyers[1 + floor(random() * array_length(buyers, 1))::int];
        mulai := 9 + floor(random() * 10)::int;
        INSERT INTO payments (user_id, method, amount, status, qris_ref, expires_at, paid_at, created_at)
          VALUES (buyer, CASE WHEN random() < 0.75 THEN 'qris' ELSE 'toko' END, 0, 'lunas', 'HIST' || d || '-' || st || '-' || k,
                  now() - (d || ' days')::interval, now() - (d || ' days')::interval, now() - (d || ' days')::interval)
          RETURNING id INTO pay;
        INSERT INTO orders (code, payment_id, user_id, store_id, status, total, normal_total, pickup_date, pickup_start, pickup_end, pin, qr_token, paid_at, ready_at, completed_at, created_at)
          VALUES ('PNV-' || c, pay, buyer, st, 'selesai', 0, 0, CURRENT_DATE - d, make_time(mulai, 0, 0), make_time(mulai, 30, 0),
                  lpad((floor(random() * 10000))::text, 4, '0'), md5(random()::text), now() - (d || ' days')::interval, now() - (d || ' days')::interval,
                  (CURRENT_DATE - d) + make_time(mulai, 10, 0), now() - (d || ' days')::interval - interval '2 hours')
          RETURNING id INTO oid;
        c := c + 1;
        FOR pr IN SELECT p.id, p.name, p.image, p.normal_price, p.weight_grams FROM products p WHERE p.store_id = st ORDER BY random() LIMIT 1 + floor(random() * 2)::int LOOP
          q := 1 + floor(random() * 2)::int;
          INSERT INTO order_items (order_id, product_id, product_name, image, qty, price, normal_price, weight_grams)
            VALUES (oid, pr.id, pr.name, pr.image, q, (round(pr.normal_price * (0.6 + random() * 0.3) / 100) * 100)::int, pr.normal_price, pr.weight_grams);
        END LOOP;
        UPDATE orders o SET total = s.t, normal_total = s.nt FROM (SELECT sum(qty * price) t, sum(qty * normal_price) nt FROM order_items WHERE order_id = oid) s WHERE o.id = oid;
        UPDATE payments SET amount = (SELECT total FROM orders WHERE id = oid) WHERE id = pay;
        -- sebagian pesanan diberi ulasan (pesanan Ringga 1–3 hari terakhir sengaja dibiarkan tanpa ulasan)
        IF random() < 0.45 AND NOT (buyer = 1 AND d <= 3) THEN
          INSERT INTO reviews (order_id, rating, tags, comment, created_at)
          VALUES (oid, CASE WHEN random() < 0.7 THEN 5 WHEN random() < 0.8 THEN 4 ELSE 3 END,
                  tag[1 + floor(random() * 4)::int] || ', ' || tag[1 + floor(random() * 4)::int],
                  kom[1 + floor(random() * 7)::int], now() - (d || ' days')::interval + interval '3 hours');
        END IF;
      END LOOP;
    END LOOP;
  END LOOP;
  -- produk yang pernah ditarik karena kedaluwarsa (riwayat laporan)
  INSERT INTO stock_batches (product_id, qty, expiry_date, status, withdrawn_qty, withdrawn_at, received_at)
  SELECT p, 0, CURRENT_DATE - (g * 5), 'ditarik', 1 + (g % 4), now() - ((g * 5) || ' days')::interval, now() - ((g * 5 + 10) || ' days')::interval
  FROM generate_series(1, 10) g, unnest(ARRAY[1, 2, 3]) p
  WHERE (g + p) % 3 = 0;
END $$;

-- ---------- pesanan hari ini (jam ambil dihitung dari jam saat file dijalankan) ----------
DO $$
DECLARE
  j INT := LEAST(GREATEST(extract(hour FROM now())::int + 1, 8), 22);
  a TIME := make_time(j, 0, 0); b TIME := make_time(j, 30, 0);
  a2 TIME := make_time(LEAST(j + 1, 22), 0, 0); b2 TIME := make_time(LEAST(j + 1, 22), 30, 0);
  pay INT;
BEGIN
  -- Ringga · Toko Berkah · siap diambil · PIN 4821
  INSERT INTO payments (id, user_id, method, amount, status, qris_ref, expires_at, paid_at) VALUES (100000, 1, 'qris', 13200, 'lunas', 'QR-DEMO-1', now() + interval '15 minutes', now() - interval '30 minutes');
  INSERT INTO orders (code, payment_id, user_id, store_id, status, total, normal_total, pickup_start, pickup_end, pin, qr_token, paid_at, ready_at, created_at)
  VALUES ('PNV-24821', 100000, 1, 1, 'siap_diambil', 13200, 16500, a, b, '4821', 'demo-qr-24821', now() - interval '30 minutes', now() - interval '10 minutes', now() - interval '35 minutes');
  INSERT INTO order_items (order_id, product_id, product_name, image, qty, price, normal_price, weight_grams)
  VALUES (currval('orders_id_seq'), 1, 'Roti sobek cokelat, isi 4', 'roti.jpg', 1, 13200, 16500, 300);

  -- Ringga · Kios Bu Sri · sedang disiapkan · PIN 7310
  INSERT INTO payments (id, user_id, method, amount, status, qris_ref, expires_at, paid_at) VALUES (100001, 1, 'qris', 15700, 'lunas', 'QR-DEMO-2', now() + interval '15 minutes', now() - interval '12 minutes');
  INSERT INTO orders (code, payment_id, user_id, store_id, status, total, normal_total, pickup_start, pickup_end, pin, qr_token, paid_at, created_at)
  VALUES ('PNV-24822', 100001, 1, 2, 'disiapkan', 15700, 17500, a2, b2, '7310', 'demo-qr-24822', now() - interval '12 minutes', now() - interval '15 minutes');
  INSERT INTO order_items (order_id, product_id, product_name, image, qty, price, normal_price, weight_grams)
  VALUES (currval('orders_id_seq'), 5, 'Mi instan goreng, isi 5', 'mi-goreng.jpg', 1, 15700, 17500, 425);

  -- Ringga · Toko Berkah · menunggu bayar QRIS (batas 15 menit sejak file dijalankan)
  INSERT INTO payments (id, user_id, method, amount, status, qris_ref, expires_at) VALUES (100002, 1, 'qris', 7200, 'menunggu', 'QR-DEMO-3', now() + interval '15 minutes');
  INSERT INTO orders (code, payment_id, user_id, store_id, status, total, normal_total, pickup_start, pickup_end, pin, qr_token)
  VALUES ('PNV-24823', 100002, 1, 1, 'menunggu_bayar', 7200, 8500, a2, b2, '2290', 'demo-qr-24823');
  INSERT INTO order_items (order_id, product_id, product_name, image, qty, price, normal_price, weight_grams)
  VALUES (currval('orders_id_seq'), 3, 'Biskuit sandwich cokelat', 'biskuit.jpg', 1, 7200, 8500, 150);
  UPDATE stock_batches SET qty = qty - 1 WHERE id = 3;

  -- Ringga · Kios Bu Sri · dibatalkan kemarin (tidak diambil)
  INSERT INTO payments (id, user_id, method, amount, status, qris_ref, expires_at, paid_at, created_at) VALUES (100003, 1, 'qris', 15300, 'batal', 'QR-DEMO-4', now() - interval '1 day', now() - interval '1 day', now() - interval '1 day');
  INSERT INTO orders (code, payment_id, user_id, store_id, status, total, normal_total, pickup_date, pickup_start, pickup_end, pin, qr_token, paid_at, cancel_reason, created_at)
  VALUES ('PNV-24790', 100003, 1, 2, 'dibatalkan', 15300, 17000, CURRENT_DATE - 1, '18:00', '18:30', '6618', 'demo-qr-24790', now() - interval '1 day',
          'Tidak diambil sampai 15 menit setelah jam ambil berakhir. Dana dikembalikan.', now() - interval '1 day');
  INSERT INTO order_items (order_id, product_id, product_name, image, qty, price, normal_price, weight_grams)
  VALUES (currval('orders_id_seq'), 6, 'Mi instan rasa ayam bawang, isi 5', 'mi-ayam.jpg', 1, 15300, 17000, 400);

  -- pembeli lain di Toko Berkah (untuk dicoba di akun mitra): Sinta bayar di toko (PIN 3307), Bayu sudah siap (PIN 5512)
  INSERT INTO payments (id, user_id, method, amount, status, qris_ref, expires_at, created_at) VALUES (100004, 4, 'toko', 17900, 'menunggu', 'TOKO-DEMO-5', now() + interval '1 day', now() - interval '20 minutes');
  INSERT INTO orders (code, payment_id, user_id, store_id, status, total, normal_total, pickup_start, pickup_end, pin, qr_token, created_at)
  VALUES ('PNV-24824', 100004, 4, 1, 'disiapkan', 17900, 19900, a2, b2, '3307', 'demo-qr-24824', now() - interval '20 minutes');
  INSERT INTO order_items (order_id, product_id, product_name, image, qty, price, normal_price, weight_grams)
  VALUES (currval('orders_id_seq'), 2, 'Susu UHT full cream 1 L', 'susu.jpg', 1, 17900, 19900, 1030);

  INSERT INTO payments (id, user_id, method, amount, status, qris_ref, expires_at, paid_at, created_at) VALUES (100005, 5, 'qris', 14400, 'lunas', 'QR-DEMO-6', now() + interval '15 minutes', now() - interval '40 minutes', now() - interval '42 minutes');
  INSERT INTO orders (code, payment_id, user_id, store_id, status, total, normal_total, pickup_start, pickup_end, pin, qr_token, paid_at, ready_at, created_at)
  VALUES ('PNV-24825', 100005, 5, 1, 'siap_diambil', 14400, 17000, a, b, '5512', 'demo-qr-24825', now() - interval '40 minutes', now() - interval '5 minutes', now() - interval '42 minutes');
  INSERT INTO order_items (order_id, product_id, product_name, image, qty, price, normal_price, weight_grams)
  VALUES (currval('orders_id_seq'), 3, 'Biskuit sandwich cokelat', 'biskuit.jpg', 2, 7200, 8500, 150);

  -- Dewi · Kios Bu Sri · disiapkan (PIN 9024)
  INSERT INTO payments (id, user_id, method, amount, status, qris_ref, expires_at, paid_at) VALUES (100006, 6, 'qris', 12600, 'lunas', 'QR-DEMO-7', now() + interval '15 minutes', now() - interval '8 minutes');
  INSERT INTO orders (code, payment_id, user_id, store_id, status, total, normal_total, pickup_start, pickup_end, pin, qr_token, paid_at)
  VALUES ('PNV-24826', 100006, 6, 2, 'disiapkan', 12600, 14000, a2, b2, '9024', 'demo-qr-24826', now() - interval '8 minutes');
  INSERT INTO order_items (order_id, product_id, product_name, image, qty, price, normal_price, weight_grams)
  VALUES (currval('orders_id_seq'), 7, 'Mi instan goreng', 'mi-goreng.jpg', 4, 3150, 3500, 85);
END $$;
SELECT setval('payments_id_seq', 100010);

-- ---------- data pendukung ----------
INSERT INTO cart_items (user_id, listing_id, qty)
SELECT 1, l.id, 1 FROM listings l JOIN stock_batches b ON b.id = l.batch_id WHERE b.product_id IN (2, 7);

INSERT INTO favorites (user_id, store_id) VALUES (1, 1), (1, 2), (4, 1), (5, 2), (6, 2), (7, 1);

INSERT INTO payouts (store_id, amount, status, created_at) VALUES
 (1, 612000, 'cair', now() - interval '2 days'), (1, 540500, 'cair', now() - interval '9 days'), (1, 488000, 'cair', now() - interval '16 days'),
 (2, 215000, 'cair', now() - interval '5 days'), (2, 128000, 'diproses', now() - interval '3 hours');

INSERT INTO notifications (user_id, kind, title, body, link, read_at, created_at) VALUES
 (1, 'pesanan', 'Pesanan siap diambil', 'PNV-24821 di Toko Berkah siap diambil hari ini. Tunjukkan kode QR atau PIN ke kasir.', '/pesanan/PNV-24821', NULL, now() - interval '10 minutes'),
 (1, 'pesanan', 'Pembayaran berhasil', 'PNV-24822 di Kios Bu Sri sedang disiapkan.', '/pesanan/PNV-24822', NULL, now() - interval '12 minutes'),
 (1, 'info', 'Produk hemat baru di Kios Bu Sri', 'Mi instan goreng sekarang Rp3.150 (−10%).', '/toko/2', NULL, now() - interval '2 hours'),
 (1, 'pesanan', 'Pesanan dibatalkan', 'PNV-24790 tidak diambil sampai batas waktu. Rp15.300 dikembalikan paling lambat 1×24 jam.', '/pesanan/PNV-24790', now() - interval '20 hours', now() - interval '22 hours'),
 (1, 'info', 'Tips dari Nova', 'Yogurt dan susu paling enak dihabiskan sebelum tanggalnya. Simpan di bagian dalam kulkas, bukan di pintu.', '/nova', now() - interval '2 days', now() - interval '3 days'),
 (2, 'pesanan', 'Pesanan baru PNV-24824', 'Sinta memesan Susu UHT full cream 1 L ×1. Bayar di toko.', '/mitra/pesanan', NULL, now() - interval '20 minutes'),
 (2, 'pesanan', 'Pesanan baru PNV-24825', 'Bayu memesan Biskuit sandwich cokelat ×2. Sudah dibayar QRIS.', '/mitra/pesanan', NULL, now() - interval '40 minutes'),
 (2, 'stok', 'Produk dinonaktifkan otomatis', 'Mi instan rasa ayam bawang (3 pcs) lewat tanggal kedaluwarsa. Tarik dari rak lalu catat.', '/mitra/stok?f=lewat', NULL, now() - interval '6 hours'),
 (2, 'dana', 'Pencairan berhasil', 'Rp612.000 sudah masuk ke BRI •••• 1507.', '/mitra/dana', now() - interval '1 day', now() - interval '2 days'),
 (3, 'pesanan', 'Pesanan baru PNV-24822', 'Ringga memesan Mi instan goreng, isi 5 ×1. Sudah dibayar QRIS.', '/mitra/pesanan', NULL, now() - interval '12 minutes'),
 (3, 'pesanan', 'Pesanan baru PNV-24826', 'Dewi memesan Mi instan goreng ×4. Sudah dibayar QRIS.', '/mitra/pesanan', NULL, now() - interval '8 minutes');

INSERT INTO chat_messages (store_id, buyer_id, sender, body, created_at) VALUES
 (1, 1, 'pembeli', 'Halo kak, roti sobek cokelatnya masih ada?', now() - interval '50 minutes'),
 (1, 1, 'toko', 'Masih ada, Kak. Bisa diambil sesuai jam ambil ya.', now() - interval '48 minutes'),
 (1, 1, 'pembeli', 'Oke kak, nanti saya ambil. Terima kasih!', now() - interval '47 minutes'),
 (2, 1, 'pembeli', 'Bu, mi gorengnya yang isi 5 masih ada?', now() - interval '14 minutes'),
 (2, 1, 'toko', 'Masih, Mas. Tanggalnya masih lama, aman.', now() - interval '11 minutes'),
 (1, 5, 'pembeli', 'Saya agak telat 10 menit ya kak, masih di jalan.', now() - interval '6 minutes'),
 (1, 4, 'pembeli', 'Bisa bayar pakai uang pas di kasir kan kak?', now() - interval '18 minutes'),
 (1, 4, 'toko', 'Bisa, Kak. Sebutkan PIN-nya saja ke kasir.', now() - interval '16 minutes'),
 (2, 6, 'pembeli', 'Bu, saya ambil 4 mi goreng ya nanti sore.', now() - interval '9 minutes');

INSERT INTO login_history (user_id, success, ip, agent, created_at) VALUES
 (1, TRUE,  '192.168.1.12', 'Mozilla/5.0 (Linux; Android 14; SM-A546E) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36', now() - interval '3 days'),
 (1, FALSE, '36.72.214.9',  'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36', now() - interval '2 days'),
 (1, TRUE,  '192.168.1.12', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36 Edg/131.0', now() - interval '1 day'),
 (2, TRUE,  '192.168.1.20', 'Mozilla/5.0 (Linux; Android 13; Redmi Note 12) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36', now() - interval '1 day');
