<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$pdo = \Lirandzu\Core\Database::connection();
$pdo->exec("CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(120) PRIMARY KEY, applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$files = glob(dirname(__DIR__) . '/database/migrations/*.sql') ?: [];
sort($files, SORT_STRING);
foreach ($files as $file) {
    $version = basename($file, '.sql');
    $check = $pdo->prepare('SELECT 1 FROM schema_migrations WHERE version=:version');
    $check->execute(['version' => $version]);
    if ($check->fetchColumn()) {
        fwrite(STDOUT, "Já aplicada: {$version}\n");
        continue;
    }
    $sql = file_get_contents($file);
    if ($sql === false) throw new RuntimeException("Não foi possível ler {$version}");
    $statements = array_filter(array_map('trim', explode(';', $sql)), static fn(string $statement): bool => $statement !== '');
    foreach ($statements as $statement) $pdo->exec($statement);
    $record = $pdo->prepare('INSERT INTO schema_migrations (version) VALUES (:version)');
    $record->execute(['version' => $version]);
    fwrite(STDOUT, "Aplicada: {$version}\n");
}
