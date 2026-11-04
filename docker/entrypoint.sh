#!/bin/sh
set -e

echo "[Entrypoint] Waiting for MySQL database (db_main:3306)..."
until php -r '
$host = getenv("DB_HOST") ?: "db_main";
$port = getenv("DB_PORT") ?: 3306;
$db   = getenv("DB_DATABASE") ?: "aboodm4_beershop";
$user = getenv("DB_USERNAME") ?: "beershop_user";
$pass = getenv("DB_PASSWORD") ?: "beershop_password";
try {
    $pdo = new PDO("mysql:host={$host};port={$port};dbname={$db}", $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    exit(0);
} catch (Exception $e) {
    exit(1);
}
' 2>/dev/null; do
    echo "[Entrypoint] MySQL is not ready yet - retrying in 2 seconds..."
    sleep 2
done

echo "[Entrypoint] MySQL is ready!"
echo "[Entrypoint] Running database migrations..."
php artisan migrate --force

echo "[Entrypoint] Running database seeds (idempotent)..."
php artisan db:seed --force

echo "[Entrypoint] Starting container process: $@"
exec "$@"
