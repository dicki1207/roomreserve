#!/bin/sh
set -e

cd /var/www/html

# 1. Pastikan struktur direktori storage & cache tersedia dan dapat ditulis
mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    public/uploads/avatars

chown -R www-data:www-data storage bootstrap/cache public/uploads 2>/dev/null || true
chmod -R 775 storage bootstrap/cache public/uploads 2>/dev/null || true

# 2. Jika vendor kosong (misal akibat volume kosong), install autoloader
if [ ! -f vendor/autoload.php ]; then
    echo "[Entrypoint] Menginstal dependency Composer..."
    composer install --no-dev --optimize-autoloader --no-interaction
fi

# 3. Pastikan file .env tersedia sebagai fallback jika env tidak disuplai penuh dari luar
if [ ! -f .env ] && [ -f .env.example ]; then
    cp .env.example .env
fi

# 4. Pastikan APP_KEY tersedia
if [ -z "${APP_KEY}" ]; then
    CURRENT_KEY=$(grep -E '^APP_KEY=' .env 2>/dev/null | cut -d '=' -f2- || true)
    if [ -z "${CURRENT_KEY}" ]; then
        echo "[Entrypoint] Men-generate APP_KEY baru..."
        php artisan key:generate --force --no-interaction
    fi
fi

# Bersihkan cache konfigurasi lama agar environment variable container terbaca akurat
php artisan config:clear --no-interaction >/dev/null 2>&1 || true

# 5. Jika menggunakan MySQL, tunggu sampai server database siap menerima koneksi
DB_CONN="${DB_CONNECTION:-sqlite}"
if [ "${DB_CONN}" = "mysql" ]; then
    DB_H="${DB_HOST:-db}"
    DB_P="${DB_PORT:-3306}"
    DB_N="${DB_DATABASE:-roomreserve}"
    DB_U="${DB_USERNAME:-root}"
    DB_W="${DB_PASSWORD:-}"

    echo "[Entrypoint] Menunggu kesiapan MySQL di ${DB_H}:${DB_P} (database: ${DB_N})..."
    MAX_TRIES=30
    COUNT=0
    until DB_H="${DB_H}" DB_P="${DB_P}" DB_N="${DB_N}" DB_U="${DB_U}" DB_W="${DB_W}" php -r '
        try {
            new PDO("mysql:host=" . getenv("DB_H") . ";port=" . getenv("DB_P") . ";dbname=" . getenv("DB_N"), getenv("DB_U"), getenv("DB_W"), [PDO::ATTR_TIMEOUT => 3]);
            exit(0);
        } catch (Throwable $e) {
            exit(1);
        }
    ' >/dev/null 2>&1; do
        COUNT=$((COUNT + 1))
        if [ "${COUNT}" -ge "${MAX_TRIES}" ]; then
            echo "[Entrypoint] Peringatan: MySQL belum merespons setelah ${MAX_TRIES} percobaan, melanjutkan startup..."
            break
        fi
        echo "[Entrypoint] MySQL belum siap (${COUNT}/${MAX_TRIES}), mencoba lagi dalam 2 detik..."
        sleep 2
    done
    echo "[Entrypoint] Koneksi MySQL siap!"
else
    mkdir -p database
    touch database/database.sqlite
    chown -R www-data:www-data database 2>/dev/null || true
fi

# 6. Jalankan migrasi tabel secara otomatis
echo "[Entrypoint] Menjalankan migrasi database..."
php artisan migrate --force --no-interaction

# 7. Jalankan DatabaseSeeder HANYA jika tabel users masih kosong (aman saat container restart)
USER_COUNT=$(php -r "
    require 'vendor/autoload.php';
    \$app = require_once 'bootstrap/app.php';
    \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    echo App\Models\User::count();
" 2>/dev/null || echo "0")

if [ "${USER_COUNT}" = "0" ]; then
    echo "[Entrypoint] Database masih kosong, mengisi data awal (DatabaseSeeder)..."
    php artisan db:seed --force --no-interaction
else
    echo "[Entrypoint] Data master sudah tersedia (${USER_COUNT} akun), melewati proses seeding."
fi

echo "[Entrypoint] RoomReserve siap dijalankan!"
exec "$@"
