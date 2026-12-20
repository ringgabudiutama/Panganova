@echo off
setlocal EnableDelayedExpansion
chcp 65001 >nul
title PANGANOVA - server lokal
cd /d "%~dp0"

set "PHP="
for /f "delims=" %%P in ('where php 2^>nul') do if not defined PHP set "PHP=%%P"
if not defined PHP if exist "C:\xampp\php\php.exe" set "PHP=C:\xampp\php\php.exe"
if not defined PHP for /d %%D in ("C:\laragon\bin\php\*") do if exist "%%D\php.exe" set "PHP=%%D\php.exe"
if not defined PHP (
  echo  [X] PHP tidak ketemu. Pasang XAMPP atau Laragon dulu, lalu jalankan file ini lagi.
  pause & exit /b 1
)

if not exist "config\db-lokal.txt" (
  echo  [!] Database belum disiapkan. Jalankan SETUP-DATABASE.bat dulu.
  pause & exit /b 1
)

set "EXT="
"!PHP!" -m 2>nul | findstr /i /x "pdo_pgsql" >nul
if errorlevel 1 (
  set "EXT=-d extension=pdo_pgsql -d extension=pgsql"
  "!PHP!" !EXT! -m 2>nul | findstr /i /x "pdo_pgsql" >nul
  if errorlevel 1 (
    echo  [X] PHP kamu belum bisa tersambung ke PostgreSQL ^(ekstensi pdo_pgsql belum aktif^).
    echo      Buka php.ini, hapus tanda ; di depan baris:
    echo        extension=pdo_pgsql
    echo        extension=pgsql
    echo      Simpan, lalu jalankan file ini lagi.
    echo      Lokasi php.ini:
    "!PHP!" --ini | findstr /i "Loaded"
    pause & exit /b 1
  )
)

echo.
echo  PANGANOVA jalan di  http://localhost:8123
echo  Jangan tutup jendela ini selama aplikasi dipakai. Tekan Ctrl+C untuk berhenti.
echo.
start "" "http://localhost:8123"
"!PHP!" !EXT! -d auto_prepend_file= -d auto_append_file= -S localhost:8123 -t public public\index.php
pause
