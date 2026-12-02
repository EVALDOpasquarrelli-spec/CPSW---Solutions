<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

function ask(string $label, bool $hidden = false): string
{
    fwrite(STDOUT, $label);
    if ($hidden && DIRECTORY_SEPARATOR !== '\\') {
        shell_exec('stty -echo');
    }
    $value = trim((string) fgets(STDIN));
    if ($hidden && DIRECTORY_SEPARATOR !== '\\') {
        shell_exec('stty echo');
        fwrite(STDOUT, PHP_EOL);
    }
    return $value;
}

$email = mb_strtolower(ask('E-mail do administrador: '));
$name = ask('Nome completo: ');
$password = ask('Palavra-passe (mínimo 14 caracteres): ', true);
$confirm = ask('Confirmar palavra-passe: ', true);
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '' || strlen($password) < 14 || !hash_equals($password, $confirm)) {
    fwrite(STDERR, "Dados inválidos; nada foi criado.\n");
    exit(1);
}
$pdo = \Lirandzu\Core\Database::connection();
$pdo->beginTransaction();
try {
    $user = $pdo->prepare("INSERT INTO users (email,name,password_hash,status) VALUES (:email,:name,:hash,'active')");
    $user->execute(['email' => $email, 'name' => $name, 'hash' => password_hash($password, PASSWORD_DEFAULT)]);
    $id = (int) $pdo->lastInsertId();
    $role = $pdo->query("SELECT id FROM roles WHERE name='administrator'")->fetchColumn();
    if (!$role) throw new RuntimeException('Execute primeiro as migrations.');
    $grant = $pdo->prepare('INSERT INTO user_roles (user_id,role_id) VALUES (:user,:role)');
    $grant->execute(['user' => $id, 'role' => $role]);
    $pdo->commit();
    fwrite(STDOUT, "Administrador criado. Guarde a palavra-passe num gestor seguro; ela não será mostrada novamente.\n");
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, "Falha ao criar administrador; verifique se o e-mail já existe e se as migrations foram aplicadas.\n");
    exit(1);
}
