<?php
declare(strict_types=1);

/**
 * Pembaruan struktur database otomatis untuk database yang dibuat sebelum fitur pengaturan akun ada.
 * Aman dijalankan berulang (IF NOT EXISTS). Hanya berjalan sekali per versi per komputer.
 */
final class Migrasi
{
    public const VERSI = 3;

    public static function jalankan(): void
    {
        $c = config('db');
        $flag = sys_get_temp_dir() . '/panganova-migrasi-' . md5(ROOT . ($c['host'] ?? '') . ($c['port'] ?? '') . ($c['name'] ?? '')) . '-v' . self::VERSI;
        if (is_file($flag)) return;
        db()->exec(self::SQL);
        @touch($flag);
    }

    public const SQL = <<<'SQL'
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
SQL;
}
