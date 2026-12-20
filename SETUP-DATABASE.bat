@echo off
setlocal EnableDelayedExpansion
chcp 65001 >nul
title PANGANOVA - Siapkan database
cd /d "%~dp0"
echo.
echo  ==========================================================
echo   PANGANOVA - memasukkan database ke PostgreSQL kamu
echo  ==========================================================
echo.

set "PSQL="
for /f "delims=" %%P in ('where psql 2^>nul') do if not defined PSQL set "PSQL=%%P"
if not defined PSQL for /d %%D in ("%ProgramFiles%\PostgreSQL\*") do if exist "%%D\bin\psql.exe" set "PSQL=%%D\bin\psql.exe"
if not defined PSQL for /d %%D in ("%ProgramFiles(x86)%\PostgreSQL\*") do if exist "%%D\bin\psql.exe" set "PSQL=%%D\bin\psql.exe"
if not defined PSQL (
  echo  [X] psql.exe tidak ketemu.
  echo      Pakai cara pgAdmin saja: lihat file CARA-PAKAI.txt bagian B.
  pause & exit /b 1
)
echo  PostgreSQL ditemukan: !PSQL!
echo.

set "PGHOST=localhost"
set "PGPORT="
set /p "PGPORT= Port PostgreSQL (Enter = 5432): "
if "!PGPORT!"=="" set "PGPORT=5432"
set "PGUSER="
set /p "PGUSER= User PostgreSQL (Enter = postgres): "
if "!PGUSER!"=="" set "PGUSER=postgres"
set "PGPASSWORD="
set /p "PGPASSWORD= Password PostgreSQL (yang dipakai buka pgAdmin): "
echo.

"!PSQL!" -d postgres -tAc "SELECT 1" >nul 2>"%TEMP%\pnv_err.txt"
if errorlevel 1 (
  echo  [X] Gagal tersambung ke PostgreSQL. Pesan dari PostgreSQL:
  type "%TEMP%\pnv_err.txt"
  echo.
  echo      Cek lagi password/port, dan pastikan service PostgreSQL menyala.
  pause & exit /b 1
)

set "ADA="
for /f %%A in ('"!PSQL!" -d postgres -tAc "SELECT 1 FROM pg_database WHERE datname='panganova'"') do set "ADA=%%A"
if "!ADA!"=="1" (
  echo  Database panganova sudah ada. Isinya akan DIHAPUS dan diisi ulang dengan data demo.
  set "LANJUT="
  set /p "LANJUT= Lanjut? ketik y lalu Enter: "
  if /i not "!LANJUT!"=="y" ( echo  Dibatalkan. & pause & exit /b 0 )
) else (
  echo  Membuat database panganova...
  "!PSQL!" -d postgres -q -c "CREATE DATABASE panganova ENCODING 'UTF8' TEMPLATE template0"
  if errorlevel 1 ( echo  [X] Gagal membuat database. & pause & exit /b 1 )
)

echo  Mengisi tabel dan data demo...
"!PSQL!" -d panganova -q -v ON_ERROR_STOP=1 -f "database\panganova_lengkap.sql" >nul
if errorlevel 1 ( echo  [X] Gagal mengisi database. Lihat pesan di atas. & pause & exit /b 1 )

> "config\db-lokal.txt" echo(!PGPORT!
>> "config\db-lokal.txt" echo(!PGUSER!
>> "config\db-lokal.txt" echo(!PGPASSWORD!

echo.
echo  [OK] Database panganova siap dan sudah muncul di pgAdmin (klik Refresh).
echo  [OK] Pengaturan koneksi disimpan di config\db-lokal.txt
echo.
echo  Sekarang klik dua kali JALANKAN.bat
echo.
pause
