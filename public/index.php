<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$scriptPath = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
$basePath = rtrim(str_replace('\\', '/', dirname($scriptPath)), '/');
$requestedPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';

if ($basePath !== '' && $basePath !== '.' && ($requestedPath === $basePath || str_starts_with($requestedPath, $basePath . '/'))) {
    $requestedPath = substr($requestedPath, strlen($basePath)) ?: '/';
}

if (PHP_SAPI === 'cli-server' && $requestedPath !== '/' && is_file(__DIR__ . $requestedPath)) {
    return false;
}

require $root . '/app/bootstrap.php';

use Lirandzu\\Controllers\\AdminController;
use Lirandzu\\Controllers\\AuthController;
use Lirandzu\\Controllers\\CustomerController;
use Lirandzu\\Controllers\\ProviderController;
use Lirandzu\\Controllers\\PublicController;
use Lirandzu\\Core\\Router;
use Lirandzu\\Core\\View;

$router = new Router();
$public = new PublicController();
$customer = new CustomerController();
$auth = new AuthController();
$provider = new ProviderController();
$admin = new AdminController();

$router->get('/_health', static function (): void { header('Content-Type: text/plain; charset=utf-8'); echo 'ok'; });
$router->get('/', [$public, 'home']);
$router->get('/servicos', [$public, 'services']);
$router->get('/fornecedores', [$public, 'providers']);
$router->get('/fornecedores/{slug}', [$public, 'provider']);
$router->get('/portfolio/{id}', [$public, 'portfolioImage']);

$router->get('/pedido', [$customer, 'requestForm']);
$router->post('/pedido', [$customer, 'submitRequest']);
$router->get('/pedido/confirmado', [$customer, 'requestSuccess']);
$router->get('/acompanhar', [$customer, 'trackForm']);
$router->post('/acompanhar', [$customer, 'verifyRequest']);
$router->get('/acompanhar/{reference}', [$customer, 'track']);
$router->post('/acompanhar/{reference}/responder', [$customer, 'respond']);

$router->get('/login', [$auth, 'form']);
$router->post('/login', [$auth, 'login']);
$router->get('/admin/login', [$auth, 'adminForm']);
$router->post('/admin/login', [$auth, 'adminLogin']);
$router->get('/admin/cadastrar', [$auth, 'adminRegistrationForm']);
$router->post('/admin/cadastrar', [$auth, 'registerAdmin']);
$router->post('/logout', [$auth, 'logout']);
$router->get('/recuperar-palavra-passe', [$auth, 'forgotForm']);
$router->post('/recuperar-palavra-passe', [$auth, 'forgot']);
$router->get('/redefinir-palavra-passe/{token}', [$auth, 'resetForm']);
$router->post('/redefinir-palavra-passe/{token}', [$auth, 'reset']);

$router->get('/registar-fornecedor', [$customer, 'providerRegistrationForm']);
$router->post('/registar-fornecedor', [$customer, 'providerRegistration']);
$router->get('/termos', static fn() => View::render('public/legal-terms', ['heading' => 'Termos de utilização']));
$router->get('/privacidade', static fn() => View::render('public/legal-privacy', ['heading' => 'Política de privacidade']));

$router->get('/fornecedor/painel', [$provider, 'dashboard']);
$router->get('/fornecedor/pedidos', [$provider, 'requests']);
$router->get('/fornecedor/pedidos/{id}', [$provider, 'request']);
$router->post('/fornecedor/pedidos/{id}/responder', [$provider, 'respond']);
$router->get('/fornecedor/perfil', [$provider, 'profile']);
$router->post('/fornecedor/perfil', [$provider, 'updateProfile']);
$router->get('/fornecedor/financeiro', [$provider, 'finances']);

$router->get('/admin', [$admin, 'dashboard']);
$router->get('/admin/pedidos', [$admin, 'requests']);
$router->get('/admin/pedidos/exportar.csv', [$admin, 'exportRequests']);
$router->get('/admin/pedidos/{id}', [$admin, 'request']);
$router->post('/admin/pedidos/{id}', [$admin, 'requestAction']);
$router->get('/admin/anexos/{id}', [$admin, 'requestAttachment']);
$router->get('/admin/fornecedores', [$admin, 'providers']);
$router->get('/admin/fornecedores/{id}', [$admin, 'provider']);
$router->post('/admin/fornecedores/{id}', [$admin, 'providerAction']);
$router->get('/admin/documentos/{id}', [$admin, 'providerDocument']);
$router->get('/admin/categorias', [$admin, 'categories']);
$router->post('/admin/categorias', [$admin, 'saveCategory']);
$router->get('/admin/regras-financeiras', [$admin, 'rules']);
$router->post('/admin/regras-financeiras', [$admin, 'saveRule']);
$router->get('/admin/negocios', [$admin, 'deals']);
$router->get('/admin/negocios/{id}/contrato.pdf', [$admin, 'contractPdf']);
$router->post('/admin/pagamentos', [$admin, 'recordPayment']);
$router->get('/admin/relatorios', [$admin, 'reports']);

$path = rawurldecode($requestedPath);
$router->dispatch((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'), $path);
