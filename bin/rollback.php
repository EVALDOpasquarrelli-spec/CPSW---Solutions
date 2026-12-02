<?php

declare(strict_types=1);

// Uso: php bin/rollback.php 002_multi_category_requests
// Executa database/rollback/<versão>.down.sql (faça uma cópia de segurança da base de dados antes).
require dirname(__DIR__) . '/app/bootstrap.php';

$version = (string) ($argv[1] ?? '');
if (!preg_match('/^[0-9]{3}_[a-z0-9_]+$/', $version)) { fwrite(STDERR, "Indique a versão, ex.: php bin/rollback.php 002_multi_category_requests\n"); exit(1); }
$file = dirname(__DIR__) . '/database/rollback/' . $version . '.down.sql';
if (!is_file($file)) { fwrite(STDERR, "Não existe script de reversão para {$version}.\n"); exit(1); }
$pdo = \Lirandzu\Core\Database::connection();
$statements = array_filter(array_map('trim', explode(';', (string) file_get_contents($file))), static fn(string $s): bool => $s !== '');
foreach ($statements as $statement) $pdo->exec($statement);
fwrite(STDOUT, "Revertida: {$version}\n");
