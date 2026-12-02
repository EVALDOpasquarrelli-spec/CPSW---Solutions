<?php

declare(strict_types=1);

namespace Lirandzu\Controllers;

use Dompdf\Dompdf;
use Dompdf\Options;
use Lirandzu\Core\Auth;
use Lirandzu\Core\View;
use Lirandzu\Services\AuditService;
use Lirandzu\Services\ContactGuard;
use Lirandzu\Services\FinancialRules;
use RuntimeException;

final class AdminController
{
    private const CATEGORY_LIST_SQL = "COALESCE((SELECT GROUP_CONCAT(sc.name ORDER BY crc.position,sc.name SEPARATOR ', ') FROM customer_request_categories crc JOIN service_categories sc ON sc.id=crc.category_id WHERE crc.request_id=cr.id),c.name)";

    private function admin(): array
    {
        Auth::requireRole('administrator');
        return current_user() ?? throw new RuntimeException('Acesso administrativo necessário.');
    }

    public function dashboard(): void
    {
        $this->admin();
        $pdo = db();
        $stats = [
            'requests' => (int) $pdo->query('SELECT COUNT(*) FROM customer_requests')->fetchColumn(),
            'new' => (int) $pdo->query("SELECT COUNT(*) FROM customer_requests WHERE status='new'")->fetchColumn(),
            'review' => (int) $pdo->query("SELECT COUNT(*) FROM customer_requests WHERE status='under_review'")->fetchColumn(),
            'routed' => (int) $pdo->query("SELECT COUNT(*) FROM customer_requests WHERE status='routed'")->fetchColumn(),
            'proposals' => (int) $pdo->query("SELECT COUNT(*) FROM proposals WHERE status='submitted'")->fetchColumn(),
            'deals' => (int) $pdo->query("SELECT COUNT(*) FROM deals WHERE status IN ('confirmed','in_progress','completed')")->fetchColumn(),
            'providers' => (int) $pdo->query('SELECT COUNT(*) FROM providers')->fetchColumn(),
            'pending_providers' => (int) $pdo->query("SELECT COUNT(*) FROM providers WHERE status='pending'")->fetchColumn(),
            'volume' => (string) $pdo->query("SELECT COALESCE(SUM(agreed_amount),0) FROM deals WHERE status<>'cancelled'")->fetchColumn(),
            'commission_expected' => (string) $pdo->query("SELECT COALESCE(SUM(commission_due),0) FROM deals WHERE status<>'cancelled'")->fetchColumn(),
            'received' => (string) $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status IN ('recorded','reconciled') AND payer_side<>'platform'")->fetchColumn(),
        ];
        $latest = $pdo->query('SELECT cr.id,cr.reference_code,cr.customer_name,cr.status,cr.submitted_at,' . self::CATEGORY_LIST_SQL . ' AS category_name FROM customer_requests cr JOIN service_categories c ON c.id=cr.category_id ORDER BY cr.submitted_at DESC LIMIT 8')->fetchAll();
        View::render('admin/dashboard', ['stats' => $stats, 'latest' => $latest]);
    }

    public function requests(): void
    {
        $this->admin();
        $status = (string) ($_GET['status'] ?? '');
        $sql = 'SELECT cr.id,cr.reference_code,cr.customer_name,cr.customer_email,cr.customer_phone,cr.status,cr.submitted_at,' . self::CATEGORY_LIST_SQL . ' AS category_name,(SELECT COUNT(*) FROM request_assignments ra WHERE ra.request_id=cr.id) AS assignment_count,(SELECT COUNT(*) FROM proposals pr JOIN request_assignments ra ON ra.id=pr.assignment_id WHERE ra.request_id=cr.id) AS proposal_count FROM customer_requests cr JOIN service_categories c ON c.id=cr.category_id';
        $params = [];
        if (in_array($status, ['new','under_review','routed','proposal_ready','negotiating','confirmed','closed','cancelled'], true)) { $sql .= ' WHERE cr.status=:status'; $params['status'] = $status; }
        $sql .= ' ORDER BY cr.submitted_at DESC LIMIT 250';
        $query = db()->prepare($sql); $query->execute($params);
        View::render('admin/requests', ['requests' => $query->fetchAll(), 'statusFilter' => $status]);
    }

    public function request(string $id): void
    {
        $this->admin();
        $pdo = db();
        $query = $pdo->prepare('SELECT cr.*,' . self::CATEGORY_LIST_SQL . ' AS category_name FROM customer_requests cr JOIN service_categories c ON c.id=cr.category_id WHERE cr.id=:id');
        $query->execute(['id' => (int) $id]); $request = $query->fetch();
        if (!$request) { http_response_code(404); View::render('errors/404'); return; }
        $categoryRows = $pdo->prepare('SELECT c.id,c.name FROM customer_request_categories crc JOIN service_categories c ON c.id=crc.category_id WHERE crc.request_id=:id ORDER BY crc.position,c.name');
        $categoryRows->execute(['id' => $request['id']]);
        $requestCategories = $categoryRows->fetchAll();
        if (!$requestCategories) { // pedido sem linhas na tabela nova: usa a categoria principal
            $fallback = $pdo->prepare('SELECT id,name FROM service_categories WHERE id=:id'); $fallback->execute(['id' => $request['category_id']]);
            $requestCategories = $fallback->fetchAll();
        }
        $categoryIds = array_map('intval', array_column($requestCategories, 'id')) ?: [0];
        $providers = $pdo->prepare("SELECT p.id,p.business_name,p.general_location,p.primary_category_id,c.name AS category_name,ra.id AS assignment_id,ra.status AS assignment_status FROM providers p JOIN service_categories c ON c.id=p.primary_category_id LEFT JOIN request_assignments ra ON ra.provider_id=p.id AND ra.request_id=:request WHERE p.status='approved' AND p.primary_category_id IN (" . implode(',', $categoryIds) . ") ORDER BY p.business_name");
        $providers->execute(['request' => $request['id']]);
        $providerList = $providers->fetchAll();
        $dealRows = $pdo->prepare("SELECT COALESCE(ra.category_id,:fallback) AS category_id FROM deals d JOIN request_assignments ra ON ra.id=d.assignment_id WHERE d.request_id=:request AND d.status<>'cancelled'");
        $dealRows->execute(['fallback' => $request['category_id'], 'request' => $request['id']]);
        $dealCategories = array_map('intval', array_column($dealRows->fetchAll(), 'category_id'));
        $categoryGroups = array_map(static function (array $category) use ($providerList, $dealCategories): array {
            $category['providers'] = array_values(array_filter($providerList, static fn(array $p): bool => (int) $p['primary_category_id'] === (int) $category['id']));
            $category['has_deal'] = in_array((int) $category['id'], $dealCategories, true);
            $category['assigned'] = count(array_filter($category['providers'], static fn(array $p): bool => !empty($p['assignment_id'])));
            return $category;
        }, $requestCategories);
        $messages = $pdo->prepare('SELECT m.*,p.business_name,u.name AS author_name FROM intermediary_messages m LEFT JOIN providers p ON p.id=m.provider_id LEFT JOIN users u ON u.id=m.author_user_id WHERE m.request_id=:id ORDER BY m.created_at');
        $messages->execute(['id' => $request['id']]);
        $notes = $pdo->prepare('SELECT n.body,n.created_at,u.name AS author_name FROM internal_notes n JOIN users u ON u.id=n.author_user_id WHERE n.request_id=:id ORDER BY n.created_at DESC');
        $notes->execute(['id' => $request['id']]);
        $proposals = $pdo->prepare('SELECT pr.id,pr.amount,pr.currency,pr.details,pr.status,pr.version,pr.submitted_at,p.business_name,ra.id AS assignment_id FROM proposals pr JOIN request_assignments ra ON ra.id=pr.assignment_id JOIN providers p ON p.id=ra.provider_id WHERE ra.request_id=:id ORDER BY pr.submitted_at DESC');
        $proposals->execute(['id' => $request['id']]);
        $offers = $pdo->prepare('SELECT * FROM client_offers WHERE request_id=:id ORDER BY sent_at DESC'); $offers->execute(['id' => $request['id']]);
        $negotiations = $pdo->prepare('SELECT n.*,p.business_name FROM negotiations n LEFT JOIN providers p ON p.id=n.provider_id WHERE n.request_id=:id ORDER BY n.created_at DESC'); $negotiations->execute(['id' => $request['id']]);
        $attachments = $pdo->prepare('SELECT id,original_name,mime_type,uploaded_at FROM request_attachments WHERE request_id=:id'); $attachments->execute(['id' => $request['id']]);
        View::render('admin/request', ['request' => $request, 'providers' => $providerList, 'categoryGroups' => $categoryGroups, 'messages' => $messages->fetchAll(), 'notes' => $notes->fetchAll(), 'proposals' => $proposals->fetchAll(), 'offers' => $offers->fetchAll(), 'negotiations' => $negotiations->fetchAll(), 'attachments' => $attachments->fetchAll()]);
    }

    public function requestAction(string $id): void
    {
        verify_csrf(); $admin = $this->admin();
        $pdo = db();
        $check = $pdo->prepare('SELECT id,category_id,status FROM customer_requests WHERE id=:id'); $check->execute(['id' => (int) $id]);
        $request = $check->fetch();
        if (!$request) { http_response_code(404); exit; }
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'assign') {
            $providerId = (int) ($_POST['provider_id'] ?? 0);
            $provider = $pdo->prepare("SELECT id,user_id,primary_category_id FROM providers WHERE id=:provider AND status='approved'"); $provider->execute(['provider' => $providerId]);
            $providerRow = $provider->fetch();
            if (!$providerRow) { flash('error', 'Selecione um fornecedor aprovado.'); redirect('/admin/pedidos/' . $id); }
            // O fornecedor só recebe a tarefa da categoria que presta, e essa categoria tem de fazer parte do pedido.
            $taskCategory = (int) $providerRow['primary_category_id'];
            $inRequest = $pdo->prepare('SELECT 1 FROM customer_request_categories WHERE request_id=:request AND category_id=:category');
            $inRequest->execute(['request' => $request['id'], 'category' => $taskCategory]);
            if (!$inRequest->fetchColumn()) { flash('error', 'Este fornecedor não presta nenhum dos serviços solicitados neste pedido.'); redirect('/admin/pedidos/' . $id); }
            $insert = $pdo->prepare("INSERT INTO request_assignments (request_id,provider_id,category_id,assigned_by,status) VALUES (:request,:provider,:category,:admin,'sent') ON DUPLICATE KEY UPDATE category_id=VALUES(category_id),assigned_by=VALUES(assigned_by),assigned_at=NOW(),status='sent'");
            $insert->execute(['request' => $request['id'], 'provider' => $providerId, 'category' => $taskCategory, 'admin' => $admin['id']]);
            $pdo->prepare("UPDATE customer_requests SET status='routed' WHERE id=:id AND status IN ('new','under_review','routed')")->execute(['id' => $request['id']]);
            $pdo->prepare("INSERT INTO notifications (user_id,request_id,title,body) VALUES (:user,:request,'Novo pedido atribuído','A LIRANDZU encaminhou-lhe um pedido para avaliação.')")->execute(['user' => $providerRow['user_id'], 'request' => $request['id']]);
            AuditService::record((int) $admin['id'], 'request.assigned', 'customer_request', (int) $request['id'], ['provider_id' => $providerId, 'category_id' => $taskCategory]);
            flash('success', 'Pedido encaminhado ao fornecedor dentro da plataforma.');
        } elseif ($action === 'status') {
            $status = (string) ($_POST['status'] ?? '');
            if (!in_array($status, ['under_review','routed','proposal_ready','negotiating','closed','cancelled'], true)) { flash('error', 'Estado inválido.'); redirect('/admin/pedidos/' . $id); }
            $pdo->prepare('UPDATE customer_requests SET status=:status WHERE id=:id')->execute(['status' => $status, 'id' => $request['id']]);
            AuditService::record((int) $admin['id'], 'request.status_changed', 'customer_request', (int) $request['id'], ['status' => $status]);
            flash('success', 'Estado atualizado.');
        } elseif ($action === 'internal_note') {
            $body = trim((string) ($_POST['body'] ?? ''));
            if ($body === '' || mb_strlen($body) > 6000) { flash('error', 'A nota não pode estar vazia e tem limite de 6.000 caracteres.'); redirect('/admin/pedidos/' . $id); }
            $pdo->prepare('INSERT INTO internal_notes (request_id,author_user_id,body) VALUES (:request,:author,:body)')->execute(['request' => $request['id'], 'author' => $admin['id'], 'body' => $body]);
            AuditService::record((int) $admin['id'], 'request.internal_note', 'customer_request', (int) $request['id']);
            flash('success', 'Nota interna guardada; não foi enviada a nenhuma das partes.');
        } elseif (in_array($action, ['message_customer','message_provider'], true)) {
            $body = trim((string) ($_POST['body'] ?? ''));
            $subject = trim((string) ($_POST['subject'] ?? 'Mensagem LIRANDZU'));
            if ($body === '' || mb_strlen($body) > 6000) { flash('error', 'Escreva uma mensagem até 6.000 caracteres.'); redirect('/admin/pedidos/' . $id); }
            if (ContactGuard::containsPrivateContact($body) || ContactGuard::containsPrivateContact($subject)) { flash('error', 'Mensagens mediadas não podem incluir contactos, redes sociais, links ou moradas.'); redirect('/admin/pedidos/' . $id); }
            $audience = $action === 'message_customer' ? 'customer' : 'provider';
            $providerId = $audience === 'provider' ? (int) ($_POST['provider_id'] ?? 0) : null;
            if ($providerId !== null) {
                $assigned = $pdo->prepare("SELECT 1 FROM request_assignments ra JOIN providers p ON p.id=ra.provider_id WHERE ra.request_id=:request AND ra.provider_id=:provider AND p.status='approved'");
                $assigned->execute(['request' => $request['id'], 'provider' => $providerId]);
                if (!$assigned->fetchColumn()) { flash('error', 'O fornecedor não está associado a este pedido.'); redirect('/admin/pedidos/' . $id); }
            }
            $message = $pdo->prepare('INSERT INTO intermediary_messages (request_id,audience,provider_id,direction,subject,body,author_user_id) VALUES (:request,:audience,:provider,\'outbound\',:subject,:body,:author)');
            $message->execute(['request' => $request['id'], 'audience' => $audience, 'provider' => $providerId, 'subject' => mb_substr($subject, 0, 180), 'body' => $body, 'author' => $admin['id']]);
            AuditService::record((int) $admin['id'], 'message.outbound', 'customer_request', (int) $request['id'], ['audience' => $audience, 'provider_id' => $providerId]);
            flash('success', 'Mensagem registada e enviada apenas para a caixa ' . ($audience === 'customer' ? 'LIRANDZU do cliente.' : 'deste fornecedor.'));
        } elseif ($action === 'present_proposal') {
            $proposalId = (int) ($_POST['proposal_id'] ?? 0);
            $proposal = $pdo->prepare("SELECT pr.id,pr.assignment_id,pr.amount,pr.currency,pr.details,ra.provider_id FROM proposals pr JOIN request_assignments ra ON ra.id=pr.assignment_id WHERE pr.id=:proposal AND ra.request_id=:request AND pr.status IN ('submitted','revised')");
            $proposal->execute(['proposal' => $proposalId, 'request' => $request['id']]); $row = $proposal->fetch();
            $details = trim((string) ($_POST['offer_details'] ?? ''));
            if (!$row || $details === '' || ContactGuard::containsPrivateContact($details) || ContactGuard::containsPrivateContact((string) ($row['details'] ?? ''))) { flash('error', 'Selecione uma proposta válida e prepare condições sem contactos, links ou moradas.'); redirect('/admin/pedidos/' . $id); }
            $offer = $pdo->prepare("INSERT INTO client_offers (request_id,source_proposal_id,amount,currency,details,status,sent_by) VALUES (:request,:proposal,:amount,:currency,:details,'sent',:admin)");
            $offer->execute(['request' => $request['id'], 'proposal' => $proposalId, 'amount' => $row['amount'], 'currency' => $row['currency'], 'details' => $details, 'admin' => $admin['id']]);
            $pdo->prepare("UPDATE customer_requests SET status='proposal_ready' WHERE id=:id")->execute(['id' => $request['id']]);
            $pdo->prepare("INSERT INTO intermediary_messages (request_id,audience,provider_id,direction,subject,body,author_user_id) VALUES (:request,'customer',NULL,'outbound','Proposta preparada pela LIRANDZU',:body,:admin)")->execute(['request' => $request['id'], 'body' => $details, 'admin' => $admin['id']]);
            AuditService::record((int) $admin['id'], 'proposal.presented_to_customer', 'customer_request', (int) $request['id'], ['proposal_id' => $proposalId]);
            flash('success', 'Proposta revista e disponibilizada à área segura do cliente.');
        } elseif ($action === 'create_deal') {
            $offerId = (int) ($_POST['offer_id'] ?? 0);
            $pdo->beginTransaction();
            try {
                $offerQuery = $pdo->prepare("SELECT co.id,co.amount,co.currency,co.request_id,ra.id AS assignment_id,ra.provider_id,ra.category_id AS task_category_id FROM client_offers co JOIN proposals pr ON pr.id=co.source_proposal_id JOIN request_assignments ra ON ra.id=pr.assignment_id WHERE co.id=:offer AND co.request_id=:request AND co.status='accepted' FOR UPDATE");
                $offerQuery->execute(['offer' => $offerId, 'request' => $request['id']]);
                $offerRow = $offerQuery->fetch();
                if (!$offerRow) throw new RuntimeException('Só pode confirmar um acordo aceite pelo cliente.');
                $taskCategory = (int) ($offerRow['task_category_id'] ?: $request['category_id']);
                $existing = $pdo->prepare("SELECT d.id FROM deals d JOIN request_assignments ra ON ra.id=d.assignment_id WHERE d.request_id=:request AND d.status<>'cancelled' AND COALESCE(ra.category_id,:fallback)=:category LIMIT 1");
                $existing->execute(['request' => $request['id'], 'fallback' => $request['category_id'], 'category' => $taskCategory]);
                if ($existing->fetchColumn()) throw new RuntimeException('Já existe um negócio ativo para esta categoria do pedido.');
                $snapshot = FinancialRules::snapshot($pdo, (int) $offerRow['provider_id'], $taskCategory, (string) $offerRow['amount']);
                $insert = $pdo->prepare("INSERT INTO deals (request_id,assignment_id,agreed_amount,currency,status,commission_rule_id,rule_snapshot,commission_due,confirmed_at,event_date,created_by) SELECT :request,:assignment,:amount,:currency,'confirmed',:rule,:snapshot,:due,NOW(),event_date,:admin FROM customer_requests WHERE id=:request_id");
                $insert->execute(['request' => $request['id'], 'assignment' => $offerRow['assignment_id'], 'amount' => $offerRow['amount'], 'currency' => $offerRow['currency'], 'rule' => $snapshot['rule_id'], 'snapshot' => json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'due' => $snapshot['commission_due'], 'admin' => $admin['id'], 'request_id' => $request['id']]);
                $dealId = (int) $pdo->lastInsertId();
                // O pedido só fica "confirmado" quando todas as categorias solicitadas têm negócio; até lá continua em negociação.
                $pending = $pdo->prepare("SELECT COUNT(*) FROM customer_request_categories crc WHERE crc.request_id=:request AND NOT EXISTS (SELECT 1 FROM deals d JOIN request_assignments ra2 ON ra2.id=d.assignment_id WHERE d.request_id=crc.request_id AND d.status<>'cancelled' AND COALESCE(ra2.category_id,:fallback)=crc.category_id)");
                $pending->execute(['request' => $request['id'], 'fallback' => $request['category_id']]);
                $pdo->prepare("UPDATE customer_requests SET status=:status WHERE id=:id")->execute(['status' => ((int) $pending->fetchColumn() === 0) ? 'confirmed' : 'negotiating', 'id' => $request['id']]);
                $pdo->prepare("UPDATE request_assignments SET status='completed' WHERE id=:id")->execute(['id' => $offerRow['assignment_id']]);
                $pdo->prepare("INSERT INTO intermediary_messages (request_id,audience,provider_id,direction,subject,body,author_user_id) VALUES (:request,'provider',:provider,'outbound','Negócio confirmado pela LIRANDZU','O acordo foi confirmado. Consulte o painel para os próximos passos.',:admin)")->execute(['request' => $request['id'], 'provider' => $offerRow['provider_id'], 'admin' => $admin['id']]);
                $userQuery = $pdo->prepare('SELECT user_id FROM providers WHERE id=:id'); $userQuery->execute(['id' => $offerRow['provider_id']]); $vendorUser = (int) $userQuery->fetchColumn();
                $pdo->prepare("INSERT INTO notifications (user_id,request_id,title,body) VALUES (:user,:request,'Negócio confirmado','A equipa LIRANDZU registou um acordo para um pedido que lhe foi atribuído.')")->execute(['user' => $vendorUser, 'request' => $request['id']]);
                $pdo->commit();
                AuditService::record((int) $admin['id'], 'deal.confirmed', 'deal', $dealId, ['rule_id' => $snapshot['rule_id']]);
                flash('success', 'Negócio registado. A regra financeira vigente foi guardada neste negócio.');
            } catch (\Throwable $error) { if ($pdo->inTransaction()) $pdo->rollBack(); flash('error', $error->getMessage()); }
        } else {
            flash('error', 'Ação desconhecida.');
        }
        redirect('/admin/pedidos/' . $id);
    }

    public function providers(): void
    {
        $this->admin();
        $providers = db()->query('SELECT p.id,p.business_name,p.representative_name,p.private_email,p.general_location,p.status,p.created_at,c.name AS category_name FROM providers p JOIN service_categories c ON c.id=p.primary_category_id ORDER BY FIELD(p.status,\'pending\',\'approved\',\'rejected\',\'suspended\'),p.created_at DESC LIMIT 300')->fetchAll();
        View::render('admin/providers', ['providers' => $providers]);
    }

    public function provider(string $id): void
    {
        $this->admin();
        $query = db()->prepare('SELECT p.*,u.email AS account_email,u.status AS user_status,c.name AS category_name FROM providers p JOIN users u ON u.id=p.user_id JOIN service_categories c ON c.id=p.primary_category_id WHERE p.id=:id');
        $query->execute(['id' => (int) $id]); $provider = $query->fetch();
        if (!$provider) { http_response_code(404); View::render('errors/404'); return; }
        $documents = db()->prepare('SELECT id,original_name,mime_type,review_status,uploaded_at FROM provider_documents WHERE provider_id=:id'); $documents->execute(['id' => $provider['id']]);
        $changes = db()->prepare("SELECT id,changes_json,submitted_at FROM provider_profile_changes WHERE provider_id=:id AND status='pending' ORDER BY submitted_at DESC"); $changes->execute(['id' => $provider['id']]);
        View::render('admin/provider', ['provider' => $provider, 'documents' => $documents->fetchAll(), 'changes' => $changes->fetchAll()]);
    }

    public function providerAction(string $id): void
    {
        verify_csrf(); $admin = $this->admin(); $pdo = db();
        $query = $pdo->prepare('SELECT id,user_id,status FROM providers WHERE id=:id'); $query->execute(['id' => (int) $id]); $provider = $query->fetch();
        if (!$provider) { http_response_code(404); exit; }
        $action = (string) ($_POST['action'] ?? '');
        if (in_array($action, ['approve','reject','suspend','reactivate'], true)) {
            $status = ['approve' => 'approved', 'reject' => 'rejected', 'suspend' => 'suspended', 'reactivate' => 'approved'][$action];
            $userStatus = $status === 'approved' ? 'active' : ($status === 'rejected' ? 'suspended' : 'suspended');
            $pdo->prepare('UPDATE providers SET status=:status,approved_at=IF(:approved=\'approved\',NOW(),approved_at) WHERE id=:id')->execute(['status' => $status, 'approved' => $status, 'id' => $provider['id']]);
            $pdo->prepare('UPDATE users SET status=:status WHERE id=:id')->execute(['status' => $userStatus, 'id' => $provider['user_id']]);
            AuditService::record((int) $admin['id'], 'provider.' . $action, 'provider', (int) $provider['id']);
            flash('success', 'Estado do fornecedor atualizado.');
        } elseif ($action === 'review_change') {
            $changeId = (int) ($_POST['change_id'] ?? 0); $decision = (string) ($_POST['decision'] ?? '');
            $change = $pdo->prepare("SELECT id,changes_json FROM provider_profile_changes WHERE id=:id AND provider_id=:provider AND status='pending'"); $change->execute(['id' => $changeId, 'provider' => $provider['id']]);
            $row = $change->fetch();
            if (!$row || !in_array($decision, ['approve','reject'], true)) { flash('error', 'Alteração pendente não encontrada.'); redirect('/admin/fornecedores/' . $id); }
            if ($decision === 'approve') {
                $fields = json_decode($row['changes_json'], true, 512, JSON_THROW_ON_ERROR);
                $update = $pdo->prepare('UPDATE providers SET business_name=:business,primary_category_id=:category,general_location=:location,public_description=:description,experience_years=:experience WHERE id=:id');
                $update->execute(['business' => $fields['business_name'], 'category' => $fields['primary_category_id'], 'location' => $fields['general_location'], 'description' => $fields['public_description'], 'experience' => $fields['experience_years'], 'id' => $provider['id']]);
            }
            $pdo->prepare('UPDATE provider_profile_changes SET status=:status,reviewed_by=:admin,reviewed_at=NOW() WHERE id=:id')->execute(['status' => $decision === 'approve' ? 'approved' : 'rejected', 'admin' => $admin['id'], 'id' => $changeId]);
            AuditService::record((int) $admin['id'], 'provider.profile_change_' . $decision, 'provider', (int) $provider['id']);
            flash('success', 'Alteração do perfil revista.');
        } elseif ($action === 'review_document') {
            $docId = (int) ($_POST['document_id'] ?? 0); $decision = (string) ($_POST['decision'] ?? '');
            if (!in_array($decision, ['approved','rejected'], true)) { flash('error', 'Decisão inválida.'); redirect('/admin/fornecedores/' . $id); }
            $pdo->prepare('UPDATE provider_documents SET review_status=:status WHERE id=:id AND provider_id=:provider')->execute(['status' => $decision, 'id' => $docId, 'provider' => $provider['id']]);
            AuditService::record((int) $admin['id'], 'provider.document_review', 'provider_document', $docId, ['decision' => $decision]);
            flash('success', 'Documento revisto.');
        } else flash('error', 'Ação desconhecida.');
        redirect('/admin/fornecedores/' . $id);
    }

    public function providerDocument(string $id): void
    {
        $this->admin();
        $query = db()->prepare('SELECT stored_path,original_name,mime_type FROM provider_documents WHERE id=:id'); $query->execute(['id' => (int) $id]); $file = $query->fetch();
        $this->streamPrivate($file);
    }

    public function requestAttachment(string $id): void
    {
        $this->admin();
        $query = db()->prepare('SELECT stored_path,original_name,mime_type FROM request_attachments WHERE id=:id'); $query->execute(['id' => (int) $id]); $file = $query->fetch();
        $this->streamPrivate($file);
    }

    private function streamPrivate(?array $record): never
    {
        if (!$record || str_contains((string) $record['stored_path'], '..')) { http_response_code(404); exit; }
        $path = rtrim((string) config('storage_private'), '/') . '/' . $record['stored_path'];
        if (!is_file($path)) { http_response_code(404); exit; }
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . rawurlencode(basename($record['original_name'])) . '"');
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: ' . filesize($path));
        readfile($path); exit;
    }

    public function categories(): void
    {
        $this->admin();
        $items = db()->query('SELECT c.id,c.name,c.slug,c.description,c.is_active,c.sort_order,COUNT(p.id) AS provider_count FROM service_categories c LEFT JOIN providers p ON p.primary_category_id=c.id GROUP BY c.id ORDER BY c.sort_order,c.name')->fetchAll();
        View::render('admin/categories', ['categories' => $items]);
    }

    public function saveCategory(): void
    {
        verify_csrf(); $admin = $this->admin();
        $id = (int) ($_POST['id'] ?? 0); $name = trim((string) ($_POST['name'] ?? '')); $description = trim((string) ($_POST['description'] ?? '')); $order = max(0, min(999, (int) ($_POST['sort_order'] ?? 0)));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 140 || mb_strlen($description) > 500) { flash('error', 'Nome ou descrição de categoria inválidos.'); redirect('/admin/categorias'); }
        $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name) ?: 'categoria'), '-')) . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
        if ($id > 0) {
            $stmt = db()->prepare('UPDATE service_categories SET name=:name,description=:description,sort_order=:sort,is_active=:active WHERE id=:id');
            $stmt->execute(['name' => $name, 'description' => $description, 'sort' => $order, 'active' => isset($_POST['is_active']) ? 1 : 0, 'id' => $id]);
        } else {
            $stmt = db()->prepare('INSERT INTO service_categories (name,slug,description,sort_order,is_active) VALUES (:name,:slug,:description,:sort,1)');
            $stmt->execute(['name' => $name, 'slug' => $slug, 'description' => $description, 'sort' => $order]);
        }
        AuditService::record((int) $admin['id'], $id ? 'category.updated' : 'category.created', 'service_category', $id ?: (int) db()->lastInsertId());
        flash('success', 'Categoria guardada.'); redirect('/admin/categorias');
    }

    public function rules(): void
    {
        $this->admin();
        $rules = db()->query('SELECT r.*,c.name AS category_name,p.business_name FROM commission_rules r LEFT JOIN service_categories c ON c.id=r.category_id LEFT JOIN providers p ON p.id=r.provider_id ORDER BY r.is_active DESC,r.created_at DESC')->fetchAll();
        $categories = db()->query('SELECT id,name FROM service_categories WHERE is_active=1 ORDER BY sort_order,name')->fetchAll();
        $providers = db()->query("SELECT id,business_name FROM providers WHERE status='approved' ORDER BY business_name")->fetchAll();
        View::render('admin/rules', ['rules' => $rules, 'categories' => $categories, 'providers' => $providers]);
    }

    public function saveRule(): void
    {
        verify_csrf(); $admin = $this->admin();
        $name = trim((string) ($_POST['name'] ?? '')); $percent = trim((string) ($_POST['commission_percent'] ?? '0')); $onboarding = trim((string) ($_POST['fixed_onboarding_fee'] ?? '0')); $dealFee = trim((string) ($_POST['fixed_deal_fee'] ?? '0'));
        if ($name === '' || !is_numeric($percent) || (float) $percent < 0 || (float) $percent > 100 || !is_numeric($onboarding) || (float) $onboarding < 0 || !is_numeric($dealFee) || (float) $dealFee < 0) { flash('error', 'Revise os valores da regra. A percentagem deve ficar entre 0 e 100, sem valores negativos.'); redirect('/admin/regras-financeiras'); }
        $category = (int) ($_POST['category_id'] ?? 0) ?: null; $provider = (int) ($_POST['provider_id'] ?? 0) ?: null;
        $stmt = db()->prepare('INSERT INTO commission_rules (name,category_id,provider_id,commission_percent,fixed_onboarding_fee,fixed_deal_fee,currency,is_active,effective_from,created_by) VALUES (:name,:category,:provider,:percent,:onboarding,:fee,\'MZN\',:active,NOW(),:admin)');
        $stmt->execute(['name' => mb_substr($name, 0, 160), 'category' => $category, 'provider' => $provider, 'percent' => $percent, 'onboarding' => $onboarding, 'fee' => $dealFee, 'active' => isset($_POST['is_active']) ? 1 : 0, 'admin' => $admin['id']]);
        $ruleId = (int) db()->lastInsertId();
        AuditService::record((int) $admin['id'], 'finance.rule_created', 'commission_rule', $ruleId, ['active' => isset($_POST['is_active'])]);
        flash('success', 'Regra criada. Negócios existentes mantêm a fotografia financeira já registada.'); redirect('/admin/regras-financeiras');
    }

    public function deals(): void
    {
        $this->admin();
        $deals = db()->query('SELECT d.id,d.agreed_amount,d.currency,d.status,d.commission_due,d.confirmed_at,cr.reference_code,p.business_name,(SELECT COALESCE(SUM(pm.amount),0) FROM payments pm WHERE pm.deal_id=d.id AND pm.status IN (\'recorded\',\'reconciled\')) AS paid_total FROM deals d JOIN customer_requests cr ON cr.id=d.request_id JOIN request_assignments ra ON ra.id=d.assignment_id JOIN providers p ON p.id=ra.provider_id ORDER BY d.confirmed_at DESC LIMIT 300')->fetchAll();
        View::render('admin/deals', ['deals' => $deals]);
    }

    public function recordPayment(): void
    {
        verify_csrf(); $admin = $this->admin();
        $dealId = (int) ($_POST['deal_id'] ?? 0); $amount = trim((string) ($_POST['amount'] ?? '')); $side = (string) ($_POST['payer_side'] ?? '');
        if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $amount) || (float) $amount <= 0 || !in_array($side, ['provider','customer','platform'], true)) { flash('error', 'Indique um montante positivo e uma origem válida.'); redirect('/admin/negocios'); }
        $pdo = db(); $pdo->beginTransaction();
        try {
            $hasDeal = $pdo->prepare('SELECT id,currency FROM deals WHERE id=:id'); $hasDeal->execute(['id' => $dealId]); $deal = $hasDeal->fetch();
            if (!$deal) throw new RuntimeException('Negócio não encontrado.');
            $status = (string) ($_POST['status'] ?? 'recorded');
            if (!in_array($status, ['pending','recorded','reconciled','refunded','cancelled'], true)) throw new RuntimeException('Estado de pagamento inválido.');
            $insert = $pdo->prepare('INSERT INTO payments (deal_id,payer_side,amount,currency,status,paid_at,reference,notes,recorded_by) VALUES (:deal,:side,:amount,:currency,:status,:paid,:reference,:notes,:admin)');
            $insert->execute(['deal' => $dealId, 'side' => $side, 'amount' => $amount, 'currency' => $deal['currency'], 'status' => $status, 'paid' => in_array($status, ['recorded','reconciled'], true) ? date('Y-m-d H:i:s') : null, 'reference' => trim((string) ($_POST['reference'] ?? '')) ?: null, 'notes' => trim((string) ($_POST['notes'] ?? '')) ?: null, 'admin' => $admin['id']]);
            $paymentId = (int) $pdo->lastInsertId();
            if (in_array($status, ['recorded','reconciled'], true)) {
                $direction = $side === 'platform' ? 'expense' : 'income';
                $pdo->prepare('INSERT INTO financial_transactions (deal_id,payment_id,transaction_type,direction,amount,currency,description,created_by) VALUES (:deal,:payment,\'payment\',:direction,:amount,:currency,:description,:admin)')->execute(['deal' => $dealId, 'payment' => $paymentId, 'direction' => $direction, 'amount' => $amount, 'currency' => $deal['currency'], 'description' => 'Pagamento registado administrativamente', 'admin' => $admin['id']]);
            }
            $pdo->commit();
            AuditService::record((int) $admin['id'], 'payment.recorded', 'payment', $paymentId, ['deal_id' => $dealId, 'status' => $status]);
            flash('success', 'Lançamento registado manualmente. Nenhum pagamento eletrónico foi executado.');
        } catch (\Throwable $error) { if ($pdo->inTransaction()) $pdo->rollBack(); flash('error', $error->getMessage()); }
        redirect('/admin/negocios');
    }

    public function reports(): void
    {
        $this->admin();
        $totals = db()->query("SELECT 'Pedidos' AS label, COUNT(*) AS amount FROM customer_requests UNION ALL SELECT 'Fornecedores aprovados',COUNT(*) FROM providers WHERE status='approved' UNION ALL SELECT 'Negócios ativos',COUNT(*) FROM deals WHERE status IN ('confirmed','in_progress','completed') UNION ALL SELECT 'Volume em MZN',COALESCE(SUM(agreed_amount),0) FROM deals WHERE status<>'cancelled' UNION ALL SELECT 'Comissões previstas em MZN',COALESCE(SUM(commission_due),0) FROM deals WHERE status<>'cancelled'")->fetchAll();
        View::render('admin/reports', ['totals' => $totals]);
    }

    public function exportRequests(): void
    {
        $this->admin();
        $rows = db()->query('SELECT cr.reference_code,cr.status,cr.submitted_at,' . self::CATEGORY_LIST_SQL . ' AS category,cr.customer_name,cr.customer_email,cr.event_location,cr.event_date,cr.estimated_budget,cr.currency FROM customer_requests cr JOIN service_categories c ON c.id=cr.category_id ORDER BY cr.submitted_at DESC')->fetchAll();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="lirandzu-pedidos-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'wb'); fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Referência','Estado','Recebido em','Categoria','Cliente','E-mail','Localização','Data do evento','Orçamento','Moeda'], ';');
        foreach ($rows as $row) fputcsv($out, array_map([$this, 'csvSafe'], array_values($row)), ';');
        fclose($out); exit;
    }

    private function csvSafe(mixed $value): string
    {
        $value = (string) $value;
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }

    public function contractPdf(string $id): void
    {
        $this->admin();
        $query = db()->prepare('SELECT d.id,d.agreed_amount,d.currency,d.status,d.confirmed_at,d.event_date,cr.reference_code,cr.service_description,cr.event_location,p.business_name FROM deals d JOIN customer_requests cr ON cr.id=d.request_id JOIN request_assignments ra ON ra.id=d.assignment_id JOIN providers p ON p.id=ra.provider_id WHERE d.id=:id');
        $query->execute(['id' => (int) $id]); $deal = $query->fetch();
        if (!$deal) { http_response_code(404); exit; }
        $html = '<html><meta charset="utf-8"><style>body{font:12px DejaVu Sans, sans-serif;color:#241a1d}h1{color:#471023}table{width:100%;border-collapse:collapse}td,th{padding:8px;border-bottom:1px solid #ddd;text-align:left}</style><h1>Minuta de resumo do negócio — LIRANDZU</h1><p>Documento informativo para revisão. Não constitui aconselhamento jurídico nem substitui o contrato assinado pelas partes.</p><table>';
        foreach (['Referência' => $deal['reference_code'],'Fornecedor' => $deal['business_name'],'Local' => $deal['event_location'],'Data prevista' => $deal['event_date'] ?: 'Não indicada','Valor acordado' => number_format((float) $deal['agreed_amount'], 2, ',', '.') . ' ' . $deal['currency'],'Estado' => $deal['status'],'Descrição' => $deal['service_description']] as $label => $value) $html .= '<tr><th>' . e($label) . '</th><td>' . nl2br(e($value)) . '</td></tr>';
        $html .= '</table><p>Condições detalhadas, assinatura e obrigações devem ser validadas pela LC CONSULTORIA antes de utilização.</p></html>';
        $options = new Options(); $options->set('isRemoteEnabled', false); $options->set('isPhpEnabled', false); $dompdf = new Dompdf($options); $dompdf->loadHtml($html, 'UTF-8'); $dompdf->setPaper('A4'); $dompdf->render();
        header('Content-Type: application/pdf'); header('Content-Disposition: attachment; filename="lirandzu-negocio-' . (int) $id . '.pdf"'); echo $dompdf->output(); exit;
    }
}
