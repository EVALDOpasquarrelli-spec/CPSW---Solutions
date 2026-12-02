<?php
declare(strict_types=1);
namespace Lirandzu\Controllers;

use Lirandzu\Core\Auth;
use Lirandzu\Core\View;
use Lirandzu\Services\AuditService;
use Lirandzu\Services\Mailer;
use Lirandzu\Services\RateLimiter;

final class AuthController
{
    private function adminBootstrapAvailable(): bool
    {
        $token = (string) env('ADMIN_SETUP_TOKEN', '');

        if (strlen($token) < 32) {
            return false;
        }

        $statement = db()->query(
            "SELECT COUNT(*)
             FROM user_roles ur
             JOIN roles r ON r.id = ur.role_id
             WHERE r.name = 'administrator'"
        );

        return (int) $statement->fetchColumn() === 0;
    }

    public function form(): void
    {
        if (Auth::user()) {
            redirect(
                Auth::hasRole('administrator')
                    ? '/admin'
                    : '/fornecedor/painel'
            );
        }

        View::render('auth/login', [
            'adminBootstrapAvailable' => $this->adminBootstrapAvailable()
        ]);
    }

    /**
     * Formulário exclusivo de autenticação administrativa.
     */
    public function adminForm(): void
    {
        if (Auth::user()) {
            redirect(
                Auth::hasRole('administrator')
                    ? '/admin'
                    : '/fornecedor/painel'
            );
        }

        View::render('auth/admin-login');
    }

    public function adminRegistrationForm(): void
    {
        if (!$this->adminBootstrapAvailable()) {
            http_response_code(404);
            View::render('errors/404');
            return;
        }

        View::render('auth/register-admin');
    }

    public function registerAdmin(): void
    {
        verify_csrf();

        $setupToken = (string) env('ADMIN_SETUP_TOKEN', '');

        if (!$this->adminBootstrapAvailable()) {
            http_response_code(404);
            View::render('errors/404');
            return;
        }

        if (!hash_equals($setupToken, trim((string) ($_POST['setup_token'] ?? '')))) {
            flash('error', 'Não foi possível validar o código de configuração.');
            redirect('/admin/cadastrar');
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['password_confirm'] ?? '');

        if (
            mb_strlen($name) < 2
            || mb_strlen($name) > 160
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($email) > 190
            || strlen($password) < 14
            || !hash_equals($password, $confirmation)
        ) {
            flash(
                'error',
                'Revise o nome, o e-mail e a palavra-passe (mínimo de 14 caracteres, confirmada corretamente).'
            );

            redirect('/admin/cadastrar');
        }

        $pdo = db();
        $pdo->beginTransaction();

        try {
            $role = $pdo->query(
                "SELECT id FROM roles WHERE name = 'administrator' FOR UPDATE"
            )->fetchColumn();

            if (!$role) {
                throw new \RuntimeException(
                    'Execute primeiro as migrations da aplicação.'
                );
            }

            $existing = $pdo->prepare(
                'SELECT COUNT(*) FROM user_roles WHERE role_id = :role'
            );

            $existing->execute(['role' => $role]);

            if ((int) $existing->fetchColumn() > 0) {
                throw new \RuntimeException(
                    'O cadastro inicial de administrador já foi concluído.'
                );
            }

            $user = $pdo->prepare(
                "INSERT INTO users (email, name, password_hash, status)
                 VALUES (:email, :name, :hash, 'active')"
            );

            $user->execute([
                'email' => $email,
                'name' => $name,
                'hash' => password_hash($password, PASSWORD_DEFAULT)
            ]);

            $userId = (int) $pdo->lastInsertId();

            $grant = $pdo->prepare(
                'INSERT INTO user_roles (user_id, role_id)
                 VALUES (:user, :role)'
            );

            $grant->execute([
                'user' => $userId,
                'role' => $role
            ]);

            $pdo->commit();

        } catch (\PDOException $error) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($error->getCode() === '23000') {
                flash('error', 'Já existe uma conta com este e-mail.');
                redirect('/admin/cadastrar');
            }

            throw $error;

        } catch (\Throwable $error) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            flash('error', $error->getMessage());
            redirect('/admin/cadastrar');
        }

        flash(
            'success',
            'Conta administrativa criada. Inicie sessão com o e-mail e a palavra-passe definidos.'
        );

        redirect('/login');
    }

    /**
     * Autenticação geral de fornecedores e administradores.
     */
    public function login(): void
    {
        verify_csrf();

        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if (
            $email === ''
            || strlen($email) > 190
            || !RateLimiter::allowed($email)
        ) {
            flash(
                'error',
                'Não foi possível iniciar sessão. Verifique os dados ou aguarde antes de tentar novamente.'
            );

            redirect('/login');
        }

        $ok = Auth::attempt($email, $password);

        RateLimiter::record($email, $ok);

        if (!$ok) {
            flash(
                'error',
                'Não foi possível iniciar sessão. Verifique os dados ou aguarde antes de tentar novamente.'
            );

            redirect('/login');
        }

        $user = Auth::user();

        AuditService::record(
            (int) $user['id'],
            'auth.login',
            'user',
            (int) $user['id']
        );

        redirect(
            Auth::hasRole('administrator')
                ? '/admin'
                : '/fornecedor/painel'
        );
    }

    /**
     * Autenticação exclusiva de administradores.
     */
    public function adminLogin(): void
    {
        verify_csrf();

        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if (
            $email === ''
            || strlen($email) > 190
            || !RateLimiter::allowed($email)
        ) {
            flash(
                'error',
                'Não foi possível iniciar sessão. Verifique os dados ou aguarde antes de tentar novamente.'
            );

            redirect('/admin/login');
        }

        $ok = Auth::attempt($email, $password);

        RateLimiter::record($email, $ok);

        if (!$ok) {
            flash(
                'error',
                'Não foi possível iniciar sessão. Verifique os dados ou aguarde antes de tentar novamente.'
            );

            redirect('/admin/login');
        }

        if (!Auth::hasRole('administrator')) {
            Auth::logout();

            session_start();

            flash(
                'error',
                'Esta área é exclusiva para administradores autorizados.'
            );

            redirect('/admin/login');
        }

        $user = Auth::user();

        AuditService::record(
            (int) $user['id'],
            'auth.admin_login',
            'user',
            (int) $user['id']
        );

        redirect('/admin');
    }

    public function logout(): void
    {
        verify_csrf();

        $user = Auth::user();

        if ($user) {
            try {
                AuditService::record(
                    (int) $user['id'],
                    'auth.logout',
                    'user',
                    (int) $user['id']
                );
            } catch (\Throwable) {
            }
        }

        Auth::logout();

        session_start();

        flash('success', 'Sessão terminada.');

        redirect('/');
    }

    public function forgotForm(): void
    {
        View::render('auth/forgot');
    }

    public function forgot(): void
    {
        verify_csrf();

        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));

        $generic = 'Se existir uma conta ativa, será enviada uma mensagem de recuperação para o e-mail registado quando o serviço de e-mail estiver configurado.';

        if (
            filter_var($email, FILTER_VALIDATE_EMAIL)
            && RateLimiter::allowed('reset:' . $email, 3, 20)
        ) {
            $find = db()->prepare(
                "SELECT id, email, name
                 FROM users
                 WHERE email = :email AND status = 'active'
                 LIMIT 1"
            );

            $find->execute(['email' => $email]);

            if ($user = $find->fetch()) {
                $token = bin2hex(random_bytes(32));

                $insert = db()->prepare(
                    'INSERT INTO password_reset_tokens
                     (user_id, token_hash, expires_at)
                     VALUES (:user, :hash, DATE_ADD(NOW(), INTERVAL 30 MINUTE))'
                );

                $insert->execute([
                    'user' => $user['id'],
                    'hash' => hash('sha256', $token)
                ]);

                $url = rtrim((string) env('APP_URL', ''), '/')
                    . '/redefinir-palavra-passe/'
                    . $token;

                $sent = $url !== '/redefinir-palavra-passe/'
                    && Mailer::send(
                        (string) $user['email'],
                        'Recuperação de palavra-passe — LIRANDZU',
                        "Olá {$user['name']},\n\n"
                        . "Use o link seguinte nos próximos 30 minutos para redefinir a palavra-passe:\n"
                        . "{$url}\n\n"
                        . "Se não pediu esta alteração, ignore esta mensagem."
                    );

                if (!$sent) {
                    $remove = db()->prepare(
                        'DELETE FROM password_reset_tokens WHERE token_hash = :hash'
                    );

                    $remove->execute([
                        'hash' => hash('sha256', $token)
                    ]);

                    log_event(
                        'password_reset.mail_not_configured',
                        ['user_id' => (int) $user['id']]
                    );
                }

                RateLimiter::record('reset:' . $email, true);
            }
        }

        View::render('auth/forgot-result', [
            'message' => $generic
        ]);
    }

    public function resetForm(string $token): void
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            http_response_code(404);
            View::render('errors/404');
            return;
        }

        $query = db()->prepare(
            'SELECT id
             FROM password_reset_tokens
             WHERE token_hash = :hash
             AND used_at IS NULL
             AND expires_at > NOW()
             LIMIT 1'
        );

        $query->execute([
            'hash' => hash('sha256', $token)
        ]);

        if (!$query->fetchColumn()) {
            http_response_code(410);
            View::render('auth/reset-expired');
            return;
        }

        View::render('auth/reset', [
            'token' => $token
        ]);
    }

    public function reset(string $token): void
    {
        verify_csrf();

        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');

        if (
            strlen($password) < 14
            || !hash_equals($password, $confirm)
        ) {
            flash(
                'error',
                'Use uma palavra-passe com pelo menos 14 caracteres e confirme-a corretamente.'
            );

            redirect('/redefinir-palavra-passe/' . rawurlencode($token));
        }

        $pdo = db();
        $pdo->beginTransaction();

        try {
            $query = $pdo->prepare(
                'SELECT id, user_id
                 FROM password_reset_tokens
                 WHERE token_hash = :hash
                 AND used_at IS NULL
                 AND expires_at > NOW()
                 FOR UPDATE'
            );

            $query->execute([
                'hash' => hash('sha256', $token)
            ]);

            $row = $query->fetch();

            if (!$row) {
                throw new \RuntimeException(
                    'O link de recuperação expirou.'
                );
            }

            $update = $pdo->prepare(
                'UPDATE users
                 SET password_hash = :hash
                 WHERE id = :id'
            );

            $update->execute([
                'hash' => password_hash($password, PASSWORD_DEFAULT),
                'id' => $row['user_id']
            ]);

            $done = $pdo->prepare(
                'UPDATE password_reset_tokens
                 SET used_at = NOW()
                 WHERE user_id = :id AND used_at IS NULL'
            );

            $done->execute([
                'id' => $row['user_id']
            ]);

            $pdo->commit();

            flash(
                'success',
                'Palavra-passe atualizada. Inicie sessão com a nova palavra-passe.'
            );

            redirect('/login');

        } catch (\Throwable $error) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            flash('error', $error->getMessage());

            redirect(
                '/redefinir-palavra-passe/' . rawurlencode($token)
            );
        }
    }
}
