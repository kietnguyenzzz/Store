<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/autoload.php';

use App\Core\Database;
use App\Core\Env;

Env::load();

$seed = !in_array('--no-seed', $argv ?? [], true);
$driver = strtolower(Env::get('DB_DRIVER', 'mysql'));

echo "[CodeVault Store] Initializing database (driver: {$driver})...\n";

if ($driver === 'mysql') {
    $host = Env::get('DB_HOST', '127.0.0.1');
    $port = Env::get('DB_PORT', '3306');
    $db = Env::get('DB_DATABASE', 'codevault_db');
    $user = Env::get('DB_USERNAME', 'root');
    $pass = Env::get('DB_PASSWORD', '');
    $rootPdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $rootPdo->exec("CREATE DATABASE IF NOT EXISTS `{$db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "  ✓ Database `{$db}` ready.\n";
}

$pdo = Database::connection();
$schemaFile = $driver === 'sqlite' ? __DIR__ . '/schema_sqlite.sql' : __DIR__ . '/schema.sql';
$sql = (string) file_get_contents($schemaFile);
$pdo->exec($sql);
echo "  ✓ Schema applied successfully.\n";

if ($seed) {
    require_once __DIR__ . '/seeder.php';
    seed_codevault_database($pdo);
    echo "  ✓ Demo data seeded successfully.\n";
    echo "\nDemo Accounts:\n";
    echo "  ADMIN:    admin / Admin@123\n";
    echo "  CUSTOMER: customer / Customer@123\n";
}
echo "\nDone! Run: php -S 127.0.0.1:8000 -t public public/router.php\n";
