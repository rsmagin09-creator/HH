<?php
/**
 * Создание базы данных с нуля + импорт db-dump.sql.
 * Запуск из папки проекта:  php setup-db.php
 * Настройки подключения берутся из .env (DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD).
 * ВНИМАНИЕ: база DB_DATABASE удаляется и создаётся заново.
 */

require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$cfg = config('database.connections.mysql');
$db = $cfg['database'];
$dumpFile = __DIR__.'/database/sql/db-dump.sql';

echo "Подключение к MySQL: {$cfg['host']}:{$cfg['port']} пользователь {$cfg['username']}\n";

try {
    $pdo = new PDO(
        "mysql:host={$cfg['host']};port={$cfg['port']};charset=utf8mb4",
        $cfg['username'],
        $cfg['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    exit("ОШИБКА подключения: ".$e->getMessage()."\nПроверьте, что модуль MySQL включён в Open Server и DB_HOST в .env указан верно.\n");
}

echo "Пересоздаю базу `$db`...\n";
$pdo->exec("DROP DATABASE IF EXISTS `$db`");
$pdo->exec("CREATE DATABASE `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `$db`");

if (! is_file($dumpFile)) {
    exit("ОШИБКА: не найден файл $dumpFile\n");
}

echo "Импортирую db-dump.sql...\n";
$sql = file_get_contents($dumpFile);
$statements = preg_split('/;\s*[\r\n]+/', $sql);
$count = 0;
foreach ($statements as $st) {
    // убираем строки-комментарии
    $lines = array_filter(preg_split('/\r?\n/', $st), fn ($l) => ! str_starts_with(ltrim($l), '--'));
    $st = trim(implode("\n", $lines));
    if ($st === '' || str_starts_with($st, '/*')) {
        continue;
    }
    try {
        $pdo->exec($st);
        $count++;
    } catch (PDOException $e) {
        exit("ОШИБКА в запросе:\n".substr($st, 0, 300)."\n".$e->getMessage()."\n");
    }
}

$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
echo "Готово: выполнено запросов $count, таблиц: ".count($tables)." (".implode(', ', $tables).")\n";
echo "Теперь выполните: php artisan migrate\n";
