<?php
declare(strict_types=1);
namespace Lirandzu\Controllers;

use Lirandzu\Core\Database;
use Lirandzu\Core\View;
use Throwable;

final class CustomerController
{
    public function requestForm(): void
    {
        View::render('customer/request', ['pageTitle' => 'Pedido de evento', 'categories' => $this->categories()]);
    }

    public function submitRequest(): void
    {
        if (!hash_equals(csrf_token(), (string)($_POST['_token'] ?? ''))) {
            http_response_code(419); echo 'Sessão expirada. Actualize a página e tente novamente.'; return;
        }
        $name = trim((string)($_POST['customer_name'] ?? ''));
        $phone = trim((string)($_POST['customer_phone'] ?? ''));
        $event = trim((string)($_POST['event_type'] ?? ''));
        $province = trim((string)($_POST['province'] ?? ''));
        $date = trim((string)($_POST['event_date'] ?? ''));
        $categoryIds = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['category_ids'] ?? [])), static fn(int $id): bool => $id > 0)));
        $budgetMin = is_numeric($_POST['budget_min'] ?? null) ? (float)$_POST['budget_min'] : null;
        $budgetMax = is_numeric($_POST['budget_max'] ?? null) ? (float)$_POST['budget_max'] : null;
        if ($name === '' || mb_strlen($name) > 160 || $phone === '' || mb_strlen($phone) > 40 || $event === '' || $province === '' || count($categoryIds) < 1 || count($categoryIds) > 8 || ($budgetMin !== null && $budgetMax !== null && $budgetMin > $budgetMax)) {
            View::render('customer/request', ['pageTitle' => 'Pedido de evento', 'categories' => $this->categories(), 'error' => 'Verifique os campos obrigatórios, o orçamento e escolha entre 1 e 8 categorias.']);
            return;
        }
        if ($date !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < date('Y-m-d'))) {
            View::render('customer/request', ['pageTitle' => 'Pedido de evento', 'categories' => $this->categories(), 'error' => 'Indique uma data válida, igual ou posterior a hoje.']);
            return;
        }
        $pdo = Database::connection();
        $placeholders = implode(',', array_fill(0, count($categoryIds), '?'));
        $check = $pdo->prepare("SELECT id FROM service_categories WHERE is_active=1 AND id IN ($placeholders)");
        $check->execute($categoryIds);
        if (count($check->fetchAll()) !== count($categoryIds)) {
            http_response_code(422); echo 'Uma ou mais categorias já não estão disponíveis.'; return;
        }
        $reference = 'LZ-' . strtoupper(bin2hex(random_bytes(4)));
        $pin = (string)random_int(100000, 999999);
        $pdo->beginTransaction();
        try {
            $insert = $pdo->prepare('INSERT INTO customer_requests (reference_code,pin_hash,customer_name,customer_email,customer_phone,event_type,event_date,province,guest_count,budget_min,budget_max,notes) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
            $insert->execute([
                $reference, password_hash($pin, PASSWORD_DEFAULT), $name,
                trim((string)($_POST['customer_email'] ?? '')) ?: null, $phone, $event,
                $date ?: null, $province,
                filter_var($_POST['guest_count'] ?? null, FILTER_VALIDATE_INT) ?: null,
                $budgetMin, $budgetMax, trim((string)($_POST['notes'] ?? '')) ?: null,
            ]);
            $requestId = (int)$pdo->lastInsertId();
            $link = $pdo->prepare('INSERT INTO customer_request_categories (request_id,category_id) VALUES (?,?)');
            foreach ($categoryIds as $categoryId) $link->execute([$requestId, $categoryId]);
            $pdo->commit();
            View::render('customer/request-success', ['pageTitle' => 'Pedido recebido', 'reference' => $reference, 'pin' => $pin]);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($e->__toString());
            http_response_code(500); echo 'Não foi possível registar o pedido. Tente novamente mais tarde.';
        }
    }

    public function track(): void
    {
        $request = null;
        $error = null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!hash_equals(csrf_token(), (string)($_POST['_token'] ?? ''))) {
                http_response_code(419); echo 'Sessão expirada. Actualize a página e tente novamente.'; return;
            }
            $reference = strtoupper(trim((string)($_POST['reference'] ?? '')));
            $pin = trim((string)($_POST['pin'] ?? ''));
            if (!preg_match('/^LZ-[A-F0-9]{8}$/', $reference) || !preg_match('/^\d{6}$/', $pin)) {
                $error = 'Não foi possível localizar o pedido com os dados fornecidos.';
            } else {
                $stmt = Database::connection()->prepare('SELECT reference_code,pin_hash,event_type,event_date,status,created_at,updated_at FROM customer_requests WHERE reference_code=? LIMIT 1');
                $stmt->execute([$reference]);
                $candidate = $stmt->fetch();
                if ($candidate && password_verify($pin, $candidate['pin_hash'])) $request = $candidate;
                else $error = 'Não foi possível localizar o pedido com os dados fornecidos.';
            }
        }
        View::render('customer/track', ['pageTitle' => 'Acompanhar pedido', 'request' => $request, 'error' => $error]);
    }

    private function categories(): array
    {
        return Database::connection()->query('SELECT id,name FROM service_categories WHERE is_active=1 ORDER BY sort_order,name')->fetchAll();
    }
}
