<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use Lirandzu\Core\Database;

$pdo = Database::connection();
$categoryId = (int) $pdo->query('SELECT id FROM service_categories WHERE is_active=1 ORDER BY id LIMIT 1')->fetchColumn();
if ($categoryId < 1) {
    throw new RuntimeException('Migration did not seed an active service category.');
}

$password = password_hash('it-test-only-password', PASSWORD_DEFAULT);
$insertUser = $pdo->prepare("INSERT INTO users (email,name,password_hash,status) VALUES (:email,:name,:hash,'active')");
$insertUserRole = $pdo->prepare('INSERT INTO user_roles (user_id,role_id) VALUES (:user,:role)');
$roleIds = $pdo->query('SELECT name,id FROM roles')->fetchAll(PDO::FETCH_KEY_PAIR);
foreach (['administrator', 'provider'] as $requiredRole) {
    if (!isset($roleIds[$requiredRole])) {
        throw new RuntimeException('Missing role after migration: ' . $requiredRole);
    }
}

$createUser = static function (string $email, string $name, string $role) use ($pdo, $insertUser, $insertUserRole, $password, $roleIds): int {
    $insertUser->execute(['email' => $email, 'name' => $name, 'hash' => $password]);
    $id = (int) $pdo->lastInsertId();
    $insertUserRole->execute(['user' => $id, 'role' => $roleIds[$role]]);
    return $id;
};

$adminId = $createUser('it-admin@invalid.example', 'SYNTHETIC LOCAL ADMIN', 'administrator');
$providerAUserId = $createUser('it-provider-a@invalid.example', 'SYNTHETIC PROVIDER ALPHA', 'provider');
$providerBUserId = $createUser('it-provider-b@invalid.example', 'SYNTHETIC PROVIDER BETA', 'provider');
$providerLeakUserId = $createUser('it-provider-leak@invalid.example', 'SYNTHETIC PUBLIC FILTER TEST', 'provider');

$insertProvider = $pdo->prepare("INSERT INTO providers (user_id,business_name,slug,representative_name,private_email,private_phone,private_address,general_location,primary_category_id,public_description,status,approved_at) VALUES (:user,:business,:slug,:representative,:email,:phone,:address,'Maputo',:category,:description,'approved',NOW())");
$insertProvider->execute(['user' => $providerAUserId, 'business' => 'Studio Alpha Synthetic', 'slug' => 'it-studio-alpha', 'representative' => 'SYNTHETIC REPRESENTATIVE ALPHA', 'email' => 'provider-alpha-private@invalid.example', 'phone' => '+258 84 911 1001', 'address' => 'PRIVATE ALPHA ADDRESS 101', 'category' => $categoryId, 'description' => 'Serviços fotográficos para eventos, com comunicação sempre mediada pela LIRANDZU.']);
$providerAId = (int) $pdo->lastInsertId();
$insertProvider->execute(['user' => $providerBUserId, 'business' => 'Studio Beta Synthetic', 'slug' => 'it-studio-beta', 'representative' => 'SYNTHETIC REPRESENTATIVE BETA', 'email' => 'provider-beta-private@invalid.example', 'phone' => '+258 84 911 1002', 'address' => 'PRIVATE BETA ADDRESS 202', 'category' => $categoryId, 'description' => 'Serviços profissionais para eventos, com comunicação sempre mediada pela LIRANDZU.']);
$providerBId = (int) $pdo->lastInsertId();
$insertProvider->execute(['user' => $providerLeakUserId, 'business' => 'Studio Legacy Contact Synthetic', 'slug' => 'it-studio-legacy-contact', 'representative' => 'SYNTHETIC REPRESENTATIVE LEGACY', 'email' => 'provider-legacy-private@invalid.example', 'phone' => '+258 84 911 1003', 'address' => 'PRIVATE LEGACY ADDRESS 303', 'category' => $categoryId, 'description' => 'Texto antigo com ligação externa: legacy-studio-contact.co.mz.']);
$providerLeakId = (int) $pdo->lastInsertId();

$service = $pdo->prepare('INSERT INTO provider_services (provider_id,category_id,title,description,price_from,currency,is_public) VALUES (:provider,:category,:title,:description,2500,\'MZN\',1)');
$service->execute(['provider' => $providerAId, 'category' => $categoryId, 'title' => 'Pacote sintético seguro', 'description' => 'Cobertura fotográfica de evento, com entrega digital.']);
$service->execute(['provider' => $providerAId, 'category' => $categoryId, 'title' => 'SYNTHETIC LEGACY SERVICE LEAK', 'description' => 'Texto antigo: email service-leak@invalid.example.']);
$portfolio = $pdo->prepare("INSERT INTO provider_portfolio (provider_id,title,alt_text,stored_path,visibility) VALUES (:provider,:title,:alt,'portfolio/test-only.webp','public')");
$portfolio->execute(['provider' => $providerAId, 'title' => 'Exemplo sintético seguro', 'alt' => 'Imagem de teste sintética']);
$portfolio->execute(['provider' => $providerAId, 'title' => 'SYNTHETIC LEGACY PORTFOLIO LEAK', 'alt' => 'Texto antigo portfolio-leak@invalid.example']);

$insertRequest = $pdo->prepare("INSERT INTO customer_requests (reference_code,lookup_hash,customer_name,customer_email,customer_phone,category_id,service_description,event_location,event_date,estimated_budget,currency,consent_at,status) VALUES (:reference,:hash,:name,:email,:phone,:category,:description,:location,'2027-04-15',25000,'MZN',NOW(),'routed')");
$insertRequest->execute(['reference' => 'LIR-AABBCCDDEEFF', 'hash' => hash('sha256', '112233AABBCC'), 'name' => 'SYNTHETIC CUSTOMER ALPHA NAME', 'email' => 'customer-alpha-private@invalid.example', 'phone' => '+258 84 922 2001', 'category' => $categoryId, 'description' => 'Pedido legado com texto antigo alpha-contact@invalid.example e fotografia de casamento.', 'location' => 'PRIVATE CUSTOMER ALPHA ADDRESS 404']);
$requestAId = (int) $pdo->lastInsertId();
$insertRequest->execute(['reference' => 'LIR-112233445566', 'hash' => hash('sha256', 'A1B2C3D4E5F6'), 'name' => 'SYNTHETIC CUSTOMER BETA NAME', 'email' => 'customer-beta-private@invalid.example', 'phone' => '+258 84 922 2002', 'category' => $categoryId, 'description' => 'Pedido sintético para cobertura de evento com cerca de cem convidados.', 'location' => 'PRIVATE CUSTOMER BETA ADDRESS 505']);
$requestBId = (int) $pdo->lastInsertId();

$assignment = $pdo->prepare("INSERT INTO request_assignments (request_id,provider_id,assigned_by,status) VALUES (:request,:provider,:admin,'sent')");
$assignment->execute(['request' => $requestAId, 'provider' => $providerAId, 'admin' => $adminId]);
$assignmentAId = (int) $pdo->lastInsertId();
$assignment->execute(['request' => $requestBId, 'provider' => $providerBId, 'admin' => $adminId]);
$assignmentBId = (int) $pdo->lastInsertId();

$messages = $pdo->prepare('INSERT INTO intermediary_messages (request_id,audience,provider_id,direction,subject,body,author_user_id) VALUES (:request,:audience,:provider,:direction,:subject,:body,:author)');
$messages->execute(['request' => $requestAId, 'audience' => 'provider', 'provider' => $providerAId, 'direction' => 'outbound', 'subject' => 'Mensagem legada com contacto', 'body' => 'Contacto antigo customer-alpha-private@invalid.example', 'author' => $adminId]);
$messages->execute(['request' => $requestAId, 'audience' => 'customer', 'provider' => null, 'direction' => 'outbound', 'subject' => 'Mensagem sintética segura', 'body' => 'A equipa LIRANDZU está a rever o seu pedido.', 'author' => $adminId]);
$messages->execute(['request' => $requestAId, 'audience' => 'customer', 'provider' => null, 'direction' => 'outbound', 'subject' => 'Mensagem legada com contacto', 'body' => 'Texto antigo com contacto provider-alpha-private@invalid.example', 'author' => $adminId]);

$offer = $pdo->prepare("INSERT INTO client_offers (request_id,amount,currency,details,status,sent_by) VALUES (:request,25000,'MZN',:details,'sent',:admin)");
$offer->execute(['request' => $requestAId, 'details' => 'Proposta sintética segura para cobertura fotográfica.', 'admin' => $adminId]);
$offer->execute(['request' => $requestAId, 'details' => 'Proposta legada com contacto provider-alpha-private@invalid.example', 'admin' => $adminId]);

$note = $pdo->prepare('INSERT INTO internal_notes (request_id,author_user_id,body) VALUES (:request,:author,:body)');
$note->execute(['request' => $requestAId, 'author' => $adminId, 'body' => 'SYNTHETIC INTERNAL NOTE ALPHA']);

$privateDir = (string) config('storage_private');
$attachmentRel = 'requests/' . getenv('TEST_ATTACHMENT_NAME');
$documentRel = 'providers/' . getenv('TEST_DOCUMENT_NAME');
foreach ([$attachmentRel, $documentRel] as $relative) {
    $full = $privateDir . '/' . $relative;
    if (!is_dir(dirname($full)) && !mkdir(dirname($full), 0700, true) && !is_dir(dirname($full))) {
        throw new RuntimeException('Could not create temporary private test directory.');
    }
    if (file_put_contents($full, "SYNTHETIC LOCAL PRIVATE ATTACHMENT\n") === false) {
        throw new RuntimeException('Could not write temporary private test attachment.');
    }
    chmod($full, 0600);
}

$addRequestAttachment = $pdo->prepare('INSERT INTO request_attachments (request_id,original_name,stored_path,mime_type) VALUES (:request,:name,:path,\'application/pdf\')');
$addRequestAttachment->execute(['request' => $requestAId, 'name' => 'synthetic-local-test.pdf', 'path' => $attachmentRel]);
$requestAttachmentId = (int) $pdo->lastInsertId();
$addProviderDocument = $pdo->prepare("INSERT INTO provider_documents (provider_id,original_name,stored_path,mime_type,review_status) VALUES (:provider,'synthetic-local-test.pdf',:path,'application/pdf','pending')");
$addProviderDocument->execute(['provider' => $providerAId, 'path' => $documentRel]);
$providerDocumentId = (int) $pdo->lastInsertId();

$result = [
    'admin_email' => 'it-admin@invalid.example',
    'provider_b_email' => 'it-provider-b@invalid.example',
    'customer_alpha_reference' => 'LIR-AABBCCDDEEFF',
    'customer_alpha_pin' => '112233AABBCC',
    'customer_beta_reference' => 'LIR-112233445566',
    'assignment_alpha_id' => $assignmentAId,
    'assignment_beta_id' => $assignmentBId,
    'request_alpha_id' => $requestAId,
    'request_attachment_id' => $requestAttachmentId,
    'provider_document_id' => $providerDocumentId,
    'attachment_relative_path' => $attachmentRel,
];
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
