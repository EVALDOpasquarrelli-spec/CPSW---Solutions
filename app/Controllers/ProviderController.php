<?php

declare(strict_types=1);

namespace Lirandzu\Controllers;

use Lirandzu\Core\Auth;
use Lirandzu\Core\View;
use Lirandzu\Services\AuditService;
use Lirandzu\Services\ContactGuard;
use Lirandzu\Services\UploadService;
use RuntimeException;

final class ProviderController
{
    private function provider(): array
    {
        Auth::requireRole('provider');
        $query = db()->prepare("SELECT p.id,p.user_id,p.business_name,p.general_location,p.public_description,p.status,p.primary_category_id,c.name AS category_name FROM providers p JOIN service_categories c ON c.id=p.primary_category_id WHERE p.user_id=:user LIMIT 1");
        $query->execute(['user' => current_user()['id']]);
        $provider = $query->fetch();
        if (!$provider || $provider['status'] !== 'approved') throw new RuntimeException('A conta de fornecedor não está aprovada.');
        return $provider;
    }

    public function dashboard(): void
    {
        $provider = $this->provider();
        $stats = db()->prepare("SELECT COUNT(DISTINCT ra.id) AS assignments, SUM(ra.status IN ('sent','available')) AS open_assignments FROM request_assignments ra WHERE ra.provider_id=:provider");
        $stats->execute(['provider' => $provider['id']]);
        $numbers = $stats->fetch() ?: ['assignments' => 0, 'open_assignments' => 0];
        $proposals = db()->prepare('SELECT COUNT(*) FROM proposals p JOIN request_assignments ra ON ra.id=p.assignment_id WHERE ra.provider_id=:provider');
        $proposals->execute(['provider' => $provider['id']]);
        $deals = db()->prepare('SELECT COUNT(*) FROM deals d JOIN request_assignments ra ON ra.id=d.assignment_id WHERE ra.provider_id=:provider AND d.status<>\'cancelled\'');
        $deals->execute(['provider' => $provider['id']]);
        $requests = $this->assignedRequests((int) $provider['id'], 5);
        View::render('provider/dashboard', ['provider' => $provider, 'stats' => $numbers, 'proposalCount' => (int) $proposals->fetchColumn(), 'dealCount' => (int) $deals->fetchColumn(), 'requests' => $requests]);
    }

    private function assignedRequests(int $providerId, int $limit = 100): array
    {
        $sql = "SELECT ra.id AS assignment_id,ra.status AS assignment_status,ra.assigned_at,cr.id AS request_id,cr.reference_code,cr.service_description,cr.event_date,cr.estimated_budget,cr.currency,cr.status AS request_status,c.name AS category_name FROM request_assignments ra JOIN customer_requests cr ON cr.id=ra.request_id JOIN service_categories c ON c.id=COALESCE(ra.category_id,cr.category_id) WHERE ra.provider_id=:provider ORDER BY ra.assigned_at DESC LIMIT " . max(1, min($limit, 200));
        $query = db()->prepare($sql);
        $query->execute(['provider' => $providerId]);
        return array_map(static function (array $row): array {
            if (ContactGuard::containsPrivateContact((string) $row['service_description'])) {
                $row['service_description'] = 'A descrição foi encaminhada à equipa LIRANDZU para revisão de privacidade.';
            }
            return $row;
        }, $query->fetchAll());
    }

    public function requests(): void
    {
        $provider = $this->provider();
        View::render('provider/requests', ['provider' => $provider, 'requests' => $this->assignedRequests((int) $provider['id'])]);
    }

    public function request(string $id): void
    {
        $provider = $this->provider();
        $query = db()->prepare("SELECT ra.id AS assignment_id,ra.status AS assignment_status,ra.assigned_at,cr.id AS request_id,cr.reference_code,cr.service_description,cr.event_date,cr.estimated_budget,cr.currency,cr.status AS request_status,c.name AS category_name FROM request_assignments ra JOIN customer_requests cr ON cr.id=ra.request_id JOIN service_categories c ON c.id=COALESCE(ra.category_id,cr.category_id) WHERE ra.id=:assignment AND ra.provider_id=:provider LIMIT 1");
        $query->execute(['assignment' => (int) $id, 'provider' => $provider['id']]);
        $request = $query->fetch();
        if (!$request) { http_response_code(404); View::render('errors/404'); return; }
        if (ContactGuard::containsPrivateContact((string) $request['service_description'])) {
            $request['service_description'] = 'A descrição foi encaminhada à equipa LIRANDZU para revisão de privacidade.';
        }
        $messages = db()->prepare("SELECT subject,body,direction,created_at FROM intermediary_messages WHERE request_id=:request AND audience='provider' AND provider_id=:provider ORDER BY created_at");
        $messages->execute(['request' => $request['request_id'], 'provider' => $provider['id']]);
        $safeMessages = array_values(array_filter($messages->fetchAll(), static fn(array $row): bool => !ContactGuard::containsPrivateContact((string) $row['subject'] . ' ' . (string) $row['body'])));
        $offers = db()->prepare('SELECT id,version,amount,currency,details,status,submitted_at FROM proposals WHERE assignment_id=:assignment ORDER BY version DESC');
        $offers->execute(['assignment' => $request['assignment_id']]);
        View::render('provider/request', ['provider' => $provider, 'request' => $request, 'messages' => $safeMessages, 'proposals' => $offers->fetchAll()]);
    }

    public function respond(string $id): void
    {
        verify_csrf();
        $provider = $this->provider();
        $pdo = db();
        $pdo->beginTransaction();
        $find = $pdo->prepare('SELECT id,request_id,status FROM request_assignments WHERE id=:id AND provider_id=:provider FOR UPDATE');
        $find->execute(['id' => (int) $id, 'provider' => $provider['id']]);
        $assignment = $find->fetch();
        if (!$assignment || !in_array($assignment['status'], ['sent','available'], true)) { $pdo->rollBack(); flash('error', 'Esta atribuição não pode ser alterada.'); redirect('/fornecedor/pedidos'); }
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'availability') {
            $message = trim((string) ($_POST['message'] ?? ''));
            if ($message !== '' && (mb_strlen($message) > 6000 || ContactGuard::containsPrivateContact($message))) { $pdo->rollBack(); flash('error', 'A mensagem não pode conter contactos, links, redes sociais ou moradas.'); redirect('/fornecedor/pedidos/' . $id); }
            $update = $pdo->prepare("UPDATE request_assignments SET status='available',responded_at=NOW() WHERE id=:id");
            $update->execute(['id' => $assignment['id']]);
            if ($message !== '') $this->providerMessage((int) $assignment['request_id'], (int) $provider['id'], 'Disponibilidade confirmada', $message);
            $this->notifyAdmins((int) $assignment['request_id'], 'Fornecedor disponível', 'Um fornecedor atribuído confirmou disponibilidade.');
            AuditService::record((int) current_user()['id'], 'assignment.available', 'request_assignment', (int) $assignment['id']);
            flash('success', 'Disponibilidade registada. A LIRANDZU continuará a mediação.');
        } elseif ($action === 'decline') {
            $reason = trim((string) ($_POST['message'] ?? ''));
            if (mb_strlen($reason) < 8 || mb_strlen($reason) > 6000 || ContactGuard::containsPrivateContact($reason)) { $pdo->rollBack(); flash('error', 'Indique uma justificação breve sem contactos, links, redes sociais ou moradas.'); redirect('/fornecedor/pedidos/' . $id); }
            $update = $pdo->prepare("UPDATE request_assignments SET status='declined',responded_at=NOW() WHERE id=:id");
            $update->execute(['id' => $assignment['id']]);
            $this->providerMessage((int) $assignment['request_id'], (int) $provider['id'], 'Atribuição recusada', $reason);
            $this->notifyAdmins((int) $assignment['request_id'], 'Fornecedor recusou a atribuição', 'Uma justificação foi registada no pedido.');
            AuditService::record((int) current_user()['id'], 'assignment.declined', 'request_assignment', (int) $assignment['id']);
            flash('success', 'A recusa foi enviada à LIRANDZU.');
        } elseif ($action === 'proposal') {
            if ($assignment['status'] !== 'available') { $pdo->rollBack(); flash('error', 'Confirme primeiro a disponibilidade.'); redirect('/fornecedor/pedidos/' . $id); }
            $amount = trim((string) ($_POST['amount'] ?? ''));
            $details = trim((string) ($_POST['details'] ?? ''));
            if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $amount) || (float) $amount <= 0 || mb_strlen($details) < 10 || mb_strlen($details) > 6000 || ContactGuard::containsPrivateContact($details)) { $pdo->rollBack(); flash('error', 'Indique um valor e detalhe a proposta sem contactos, redes sociais, links ou moradas.'); redirect('/fornecedor/pedidos/' . $id); }
            $version = $pdo->prepare('SELECT COALESCE(MAX(version),0)+1 FROM proposals WHERE assignment_id=:id');
            $version->execute(['id' => $assignment['id']]);
            $insert = $pdo->prepare("INSERT INTO proposals (assignment_id,version,amount,currency,details,status) VALUES (:assignment,:version,:amount,'MZN',:details,'submitted')");
            $insert->execute(['assignment' => $assignment['id'], 'version' => $version->fetchColumn(), 'amount' => $amount, 'details' => $details]);
            $this->notifyAdmins((int) $assignment['request_id'], 'Proposta recebida', 'Um fornecedor enviou uma proposta para análise da LIRANDZU.');
            AuditService::record((int) current_user()['id'], 'proposal.submitted', 'proposal', (int) $pdo->lastInsertId());
            flash('success', 'Proposta enviada à LIRANDZU para revisão. Não será exibida ao cliente até ser mediada.');
        } else {
            $pdo->rollBack();
            flash('error', 'Ação desconhecida.');
            redirect('/fornecedor/pedidos/' . $id);
        }
        $pdo->commit();
        redirect('/fornecedor/pedidos/' . $id);
    }

    private function providerMessage(int $requestId, int $providerId, string $subject, string $body): void
    {
        $message = db()->prepare("INSERT INTO intermediary_messages (request_id,audience,provider_id,direction,subject,body,author_user_id) VALUES (:request,'provider',:provider,'inbound',:subject,:body,:author)");
        $message->execute(['request' => $requestId, 'provider' => $providerId, 'subject' => $subject, 'body' => mb_substr($body, 0, 6000), 'author' => current_user()['id']]);
    }

    private function notifyAdmins(int $requestId, string $title, string $body): void
    {
        $query = db()->prepare("INSERT INTO notifications (user_id,request_id,title,body) SELECT ur.user_id,:request,:title,:body FROM user_roles ur JOIN roles r ON r.id=ur.role_id JOIN users u ON u.id=ur.user_id WHERE r.name='administrator' AND u.status='active'");
        $query->execute(['request' => $requestId, 'title' => $title, 'body' => $body]);
    }

    public function profile(): void
    {
        $provider = $this->provider();
        $services = db()->prepare('SELECT id,title,description,price_from,is_public FROM provider_services WHERE provider_id=:id ORDER BY id DESC');
        $services->execute(['id' => $provider['id']]);
        $categories = db()->query('SELECT id,name FROM service_categories WHERE is_active=1 ORDER BY sort_order,name')->fetchAll();
        View::render('provider/profile', ['provider' => $provider, 'services' => $services->fetchAll(), 'categories' => $categories]);
    }

    public function updateProfile(): void
    {
        verify_csrf();
        $provider = $this->provider();
        $proposed = [
            'business_name' => mb_substr(trim((string) ($_POST['business_name'] ?? '')), 0, 180),
            'primary_category_id' => (int) ($_POST['primary_category_id'] ?? 0),
            'general_location' => mb_substr(trim((string) ($_POST['general_location'] ?? '')), 0, 180),
            'public_description' => mb_substr(trim((string) ($_POST['public_description'] ?? '')), 0, 8000),
            'experience_years' => max(0, min(80, (int) ($_POST['experience_years'] ?? 0))),
        ];
        if (mb_strlen($proposed['business_name']) < 2 || mb_strlen($proposed['general_location']) < 2 || mb_strlen($proposed['public_description']) < 30 || ContactGuard::containsPrivateContact($proposed['business_name']) || ContactGuard::containsPrivateContact($proposed['general_location']) || ContactGuard::containsPrivateContact($proposed['public_description'])) { flash('error', 'Revise os campos públicos do perfil. Não inclua contactos, redes sociais, links ou moradas detalhadas.'); redirect('/fornecedor/perfil'); }
        $category = db()->prepare('SELECT 1 FROM service_categories WHERE id=:id AND is_active=1');
        $category->execute(['id' => $proposed['primary_category_id']]);
        if (!$category->fetchColumn()) { flash('error', 'A categoria selecionada não é válida.'); redirect('/fornecedor/perfil'); }
        $insert = db()->prepare("INSERT INTO provider_profile_changes (provider_id,changes_json,submitted_by) VALUES (:provider,:changes,:user)");
        $insert->execute(['provider' => $provider['id'], 'changes' => json_encode($proposed, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'user' => current_user()['id']]);
        AuditService::record((int) current_user()['id'], 'provider.profile_change_submitted', 'provider', (int) $provider['id']);
        flash('success', 'Alterações enviadas para aprovação da equipa LIRANDZU; o perfil público atual mantém-se até à decisão.');
        redirect('/fornecedor/perfil');
    }

    public function finances(): void
    {
        $provider = $this->provider();
        $query = db()->prepare('SELECT d.id,d.agreed_amount,d.currency,d.status,d.commission_due,d.confirmed_at,cr.reference_code,(SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.deal_id=d.id AND p.status IN (\'recorded\',\'reconciled\')) AS paid_total FROM deals d JOIN request_assignments ra ON ra.id=d.assignment_id JOIN customer_requests cr ON cr.id=d.request_id WHERE ra.provider_id=:provider ORDER BY d.confirmed_at DESC');
        $query->execute(['provider' => $provider['id']]);
        View::render('provider/finances', ['provider' => $provider, 'deals' => $query->fetchAll()]);
    }
}
