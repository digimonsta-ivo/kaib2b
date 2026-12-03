#!/bin/sh
# Dijalankan saat container start (Railway): tunggu database siap, migrasi, isi data demo
# sekali saja (--if-empty), lalu jalankan web server di port yang diberikan Railway ($PORT).
set -e
cd "$(dirname "$0")/.."

echo "Menunggu database..."
i=0
until php -r 'require "app/bootstrap.php"; $c = require "config/database.php";
  new PDO(sprintf("mysql:host=%s;port=%d", $c["host"], $c["port"]), $c["username"], $c["password"]);' >/dev/null 2>&1; do
  i=$((i + 1))
  if [ "$i" -ge 30 ]; then echo "Database tidak bisa dihubungi. Cek variabel MYSQL_URL."; exit 1; fi
  sleep 2
done

php bin/migrate.php
php bin/seed.php --if-empty

echo "Server jalan di port ${PORT:-8080}"
exec php -S 0.0.0.0:"${PORT:-8080}" -t public public/index.php
