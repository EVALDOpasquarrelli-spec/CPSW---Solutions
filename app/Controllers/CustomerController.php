<?php

declare(strict_types=1);

namespace Lirandzu\Controllers;

use Lirandzu\Core\View;
use Lirandzu\Services\AuditService;
use Lirandzu\Services\ContactGuard;
use Lirandzu\Services\RateLimiter;
use Lirandzu\Services\UploadService;
use RuntimeException;

final class CustomerController
{
    private function categories(): array { return db()->query('SELECT id,name,slug,description FROM service_categories WHERE is_active=1 ORDER BY sort_order,name')->fetchAll(); }

    public function requestForm(): void { View::render('public/request', ['categories' => $this->categories()]); }

    public function submitRequest(): void
    {
        verify_csrf();
        if (trim((string) ($_POST['website'] ?? '')) !== '') { http_response_code(400); exit; }
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        // Várias categorias (category_ids[]); aceita também o campo antigo category_id.
        $rawCategories = $_POST['category_ids'] ?? ($_POST['category_id'] ?? []);
        $categoryIds = array_values(array_unique(array_filter(array_map('intval', (array) $rawCategories), static fn(int $id): bool => $id > 0)));
        $category = $categoryIds[0] ?? 0;
        $description = trim((string) ($_POST['service_description'] ?? ''));
        $location = trim((string) ($_POST['event_location'] ?? ''));
        $date = trim((string) ($_POST['event_date'] ?? ''));
        $budget = trim((string) ($_POST['estimated_budget'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($name) < 2 || mb_strlen($name) > 160 || mb_strlen($phone) < 7 || mb_strlen($phone) > 60 || mb_strlen($description) < 15 || mb_strlen($description) > 8000 || mb_strlen($location) < 2 || mb_strlen($location) > 180 || empty($_POST['consent'])) {
            flash('error', 'Revise os dados obrigatórios, a descrição (mínimo 15 caracteres) e o consentimento.');
            redirect('/pedido');
        }
        if (ContactGuard::containsPrivateContact($description) || ContactGuard::containsPrivateContact($location)) {
            flash('error', 'Não inclua telefones, e-mails, redes sociais, links ou moradas detalhadas na descrição/localização. A LIRANDZU gere os contactos em separado.');
            redirect('/pedido');
        }
        if (!RateLimiter::allowed('public-request:' . request_ip_hash(), 4, 10)) {
            flash('error', 'Foram submetidos muitos pedidos deste acesso. Aguarde e tente novamente.');
            redirect('/pedido');
        }
        if (!$categoryIds || count($categoryIds) > 12) { flash('error', 'Selecione entre 1 e 12 categorias de serviço.'); redirect('/pedido'); }
        $categoryCheck = db()->prepare('SELECT COUNT(*) FROM service_categories WHERE is_active=1 AND id IN (' . implode(',', array_fill(0, count($categoryIds), '?')) . ')');
        $categoryCheck->execute($categoryIds);
        if ((int) $categoryCheck->fetchColumn() !== count($categoryIds)) { flash('error', 'Uma das categorias selecionadas não é válida.'); redirect('/pedido'); }
        $eventDate = null;
        if ($date !== '') {
            $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if (!$parsed || $parsed->format('Y-m-d') !== $date || $parsed < new \DateTimeImmutable('today')) { flash('error', 'Indique uma data válida, não passada.'); redirect('/pedido'); }
            $eventDate = $date;
        }
        $budgetAmount = null;
        if ($budget !== '') {
            if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $budget) || (float) $budget < 0) { flash('error', 'O orçamento deve ser um valor em MZN válido.'); redirect('/pedido'); }
            $budgetAmount = $budget;
        }
        $file = UploadService::save($_FILES['attachment'] ?? [], 'requests', false);
        $reference = 'LIR-' . strtoupper(bin2hex(random_bytes(6)));
        $pin = strtoupper(substr(bin2hex(random_bytes(10)), 0, 12));
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $insert = $pdo->prepare("INSERT INTO customer_requests (reference_code,lookup_hash,customer_name,customer_email,customer_phone,category_id,service_description,event_location,event_date,estimated_budget,currency,consent_at,status) VALUES (:ref,:hash,:name,:email,:phone,:category,:description,:location,:date,:budget,'MZN',NOW(),'new')");
            $insert->execute(['ref' => $reference, 'hash' => hash('sha256', $pin), 'name' => $name, 'email' => $email, 'phone' => $phone, 'category' => $category, 'description' => $description, 'location' => $location, 'date' => $eventDate, 'budget' => $budgetAmount]);
            $requestId = (int) $pdo->lastInsertId();
            $link = $pdo->prepare('INSERT INTO customer_request_categories (request_id,category_id,position) VALUES (:request,:category,:position)');
            foreach ($categoryIds as $position => $categoryId) $link->execute(['request' => $requestId, 'category' => $categoryId, 'position' => $position]);
            if ($file) {
                $add = $pdo->prepare('INSERT INTO request_attachments (request_id,original_name,stored_path,mime_type) VALUES (:request,:name,:path,:mime)');
                $add->execute(['request' => $requestId, 'name' => $file['original_name'], 'path' => $file['path'], 'mime' => $file['mime']]);
            }
            $pdo->commit();
            RateLimiter::record('public-request:' . request_ip_hash(), true);
            $_SESSION['new_request'] = ['reference' => $reference, 'pin' => $pin];
            AuditService::record(null, 'request.submitted', 'customer_request', $requestId, ['category_id' => $category, 'category_ids' => $categoryIds]);
            redirect('/pedido/confirmado');
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($file) @unlink(rtrim((string) config('storage_private'), '/') . '/' . $file['path']);
            throw $error;
        }
    }

    public function requestSuccess(): void
    {
        $credentials = $_SESSION['new_request'] ?? null;
        unset($_SESSION['new_request']);
        if (!$credentials) { redirect('/pedido'); }
        View::render('public/request-success', ['credentials' => $credentials]);
    }

    public function trackForm(): void { View::render('customer/track-form'); }

    public function verifyRequest(): void
    {
        verify_csrf();
        $reference = strtoupper(trim((string) ($_POST['reference'] ?? '')));
        $pin = strtoupper(trim((string) ($_POST['pin'] ?? '')));
        if (!preg_match('/^LIR-[A-F0-9]{12}$/', $reference) || !preg_match('/^[A-F0-9]{12}$/', $pin) || !RateLimiter::allowed('customer-track:' . $reference, 5, 15)) {
            flash('error', 'Não foi possível validar a referência e o código de consulta.'); redirect('/acompanhar');
        }
        $query = db()->prepare('SELECT id,lookup_hash FROM customer_requests WHERE reference_code=:reference LIMIT 1');
        $query->execute(['reference' => $reference]);
        $request = $query->fetch();
        $ok = $request && hash_equals((string) $request['lookup_hash'], hash('sha256', $pin));
        RateLimiter::record('customer-track:' . $reference, $ok);
        if (!$ok) { flash('error', 'Não foi possível validar a referência e o código de consulta.'); redirect('/acompanhar'); }
        $_SESSION['verified_customer_requests'][(int) $request['id']] = time();
        redirect('/acompanhar/' . rawurlencode($reference));
    }

    public function track(string $reference): void
    {
        $query = db()->prepare('SELECT cr.id,cr.reference_code,cr.customer_name,cr.service_description,cr.event_location,cr.event_date,cr.status,cr.submitted_at,c.name AS category_name FROM customer_requests cr JOIN service_categories c ON c.id=cr.category_id WHERE cr.reference_code=:reference LIMIT 1');
        $query->execute(['reference' => strtoupper($reference)]);
        $request = $query->fetch();
        $verifiedAt = (int) ($_SESSION['verified_customer_requests'][(int) ($request['id'] ?? 0)] ?? 0);
        if (!$request || $verifiedAt < time() - 3600) { redirect('/acompanhar'); }
        $categoryNames = db()->prepare('SELECT c.name FROM customer_request_categories crc JOIN service_categories c ON c.id=crc.category_id WHERE crc.request_id=:id ORDER BY crc.position,c.name');
        $categoryNames->execute(['id' => $request['id']]);
        $request['categories'] = array_column($categoryNames->fetchAll(), 'name') ?: [$request['category_name']];
        $messages = db()->prepare("SELECT subject,body,direction,created_at FROM intermediary_messages WHERE request_id=:id AND audience='customer' AND provider_id IS NULL ORDER BY created_at");
        $messages->execute(['id' => $request['id']]);
        $offers = db()->prepare("SELECT id,amount,currency,details,status,sent_at FROM client_offers WHERE request_id=:id AND status<>'withdrawn' ORDER BY sent_at DESC");
        $offers->execute(['id' => $request['id']]);
        $safeMessages = array_values(array_filter($messages->fetchAll(), static fn(array $row): bool => !ContactGuard::containsPrivateContact((string) $row['subject'] . ' ' . (string) $row['body'])));
        $safeOffers = array_values(array_filter($offers->fetchAll(), static fn(array $row): bool => !ContactGuard::containsPrivateContact((string) $row['details'])));
        View::render('customer/track', ['request' => $request, 'messages' => $safeMessages, 'offers' => $safeOffers]);
    }

    public function respond(string $reference): void
    {
        verify_csrf();
        $query = db()->prepare('SELECT id FROM customer_requests WHERE reference_code=:ref');
        $query->execute(['ref' => strtoupper($reference)]);
        $requestId = (int) $query->fetchColumn();
        $verifiedAt = (int) ($_SESSION['verified_customer_requests'][$requestId] ?? 0);
        if ($requestId < 1 || $verifiedAt < time() - 3600) redirect('/acompanhar');
        $offerId = (int) ($_POST['offer_id'] ?? 0);
        $action = (string) ($_POST['action'] ?? '');
        $amount = trim((string) ($_POST['counter_amount'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));
        if (!in_array($action, ['accepted', 'declined', 'counter'], true) || ($action === 'counter' && (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $amount) || (float) $amount <= 0))) {
            flash('error', 'Resposta inválida; reveja os campos e tente novamente.'); redirect('/acompanhar/' . rawurlencode($reference));
        }
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $offer = $pdo->prepare("SELECT id,status FROM client_offers WHERE id=:offer AND request_id=:request AND status='sent' FOR UPDATE");
            $offer->execute(['offer' => $offerId, 'request' => $requestId]);
            if (!$offer->fetch()) throw new RuntimeException('Esta proposta já foi respondida ou não está disponível.');
            $change = $pdo->prepare('UPDATE client_offers SET status=:status WHERE id=:id');
            $change->execute(['status' => $action === 'counter' ? 'countered' : ($action === 'accepted' ? 'accepted' : 'declined'), 'id' => $offerId]);
            $negotiation = $pdo->prepare("INSERT INTO negotiations (request_id,offer_id,actor_side,action,counter_amount,message) VALUES (:request,:offer,'customer',:action,:amount,:message)");
            $negotiation->execute(['request' => $requestId, 'offer' => $offerId, 'action' => $action, 'amount' => $action === 'counter' ? $amount : null, 'message' => $message === '' ? null : mb_substr($message, 0, 2000)]);
            $status = $action === 'accepted' ? 'negotiating' : 'negotiating';
            $update = $pdo->prepare('UPDATE customer_requests SET status=:status WHERE id=:id');
            $update->execute(['status' => $status, 'id' => $requestId]);
            $pdo->commit();
            log_event('customer.reply_received', ['request_id' => $requestId, 'action' => $action]);
            flash('success', 'A sua resposta foi recebida pela LIRANDZU. A equipa fará a mediação e dará seguimento.');
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('error', $error->getMessage());
        }
        redirect('/acompanhar/' . rawurlencode($reference));
    }

    public function providerRegistrationForm(): void { View::render('public/provider-register', ['categories' => $this->categories()]); }

    public function providerRegistration(): void
    {
        verify_csrf();
        $business = trim((string) ($_POST['business_name'] ?? ''));
        $representative = trim((string) ($_POST['representative_name'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $location = trim((string) ($_POST['location'] ?? ''));
        $category = (int) ($_POST['category_id'] ?? 0);
        $description = trim((string) ($_POST['description'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        if (mb_strlen($business) < 2 || mb_strlen($representative) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($phone) < 7 || mb_strlen($location) < 2 || mb_strlen($description) < 30 || ContactGuard::containsPrivateContact($business) || ContactGuard::containsPrivateContact($location) || ContactGuard::containsPrivateContact($description) || strlen($password) < 14 || !isset($_POST['terms'])) {
            flash('error', 'Revise os campos obrigatórios. A palavra-passe deve ter pelo menos 14 caracteres; o consentimento é obrigatório.'); redirect('/registar-fornecedor');
        }
        if (!RateLimiter::allowed('provider-signup:' . $email, 4, 10)) { flash('error', 'Muitas tentativas deste acesso. Aguarde e tente novamente.'); redirect('/registar-fornecedor'); }
        $categoryCheck = db()->prepare('SELECT id FROM service_categories WHERE id=:id AND is_active=1');
        $categoryCheck->execute(['id' => $category]);
        if (!$categoryCheck->fetchColumn()) { flash('error', 'Selecione uma categoria válida.'); redirect('/registar-fornecedor'); }
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $user = $pdo->prepare("INSERT INTO users (email,name,password_hash,status) VALUES (:email,:name,:hash,'pending')");
            $user->execute(['email' => $email, 'name' => $representative, 'hash' => password_hash($password, PASSWORD_DEFAULT)]);
            $userId = (int) $pdo->lastInsertId();
            $role = $pdo->query("SELECT id FROM roles WHERE name='provider'")->fetchColumn();
            $grant = $pdo->prepare('INSERT INTO user_roles (user_id,role_id) VALUES (:user,:role)');
            $grant->execute(['user' => $userId, 'role' => $role]);
            $slugBase = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $business) ?: 'fornecedor'), '-'));
            $slug = ($slugBase ?: 'fornecedor') . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
            $provider = $pdo->prepare("INSERT INTO providers (user_id,business_name,slug,representative_name,nuit,private_email,private_phone,private_address,general_location,primary_category_id,public_description,experience_years,status) VALUES (:user,:business,:slug,:representative,:nuit,:email,:phone,:address,:location,:category,:description,:experience,'pending')");
            $provider->execute(['user' => $userId, 'business' => mb_substr($business, 0, 180), 'slug' => $slug, 'representative' => mb_substr($representative, 0, 160), 'nuit' => trim((string) ($_POST['nuit'] ?? '')) ?: null, 'email' => $email, 'phone' => $phone, 'address' => trim((string) ($_POST['address'] ?? '')) ?: null, 'location' => mb_substr($location, 0, 180), 'category' => $category, 'description' => mb_substr($description, 0, 8000), 'experience' => max(0, min(80, (int) ($_POST['experience_years'] ?? 0)))]);
            $providerId = (int) $pdo->lastInsertId();
            if (!empty($_FILES['document']['name'])) {
                $file = UploadService::save($_FILES['document'], 'providers', false);
                if ($file) {
                    $insert = $pdo->prepare("INSERT INTO provider_documents (provider_id,original_name,stored_path,mime_type) VALUES (:provider,:name,:path,:mime)");
                    $insert->execute(['provider' => $providerId, 'name' => $file['original_name'], 'path' => $file['path'], 'mime' => $file['mime']]);
                }
            }
            $pdo->commit();
            RateLimiter::record('provider-signup:' . $email, true);
            AuditService::record($userId, 'provider.registered', 'provider', $providerId, ['status' => 'pending']);
            View::render('public/provider-registration-success');
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }
}
