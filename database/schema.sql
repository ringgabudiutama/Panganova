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
