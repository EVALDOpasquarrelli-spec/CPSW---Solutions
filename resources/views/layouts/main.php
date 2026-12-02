<?php
use Lirandzu\Core\Auth;
$user = null;
try { $user = current_user(); } catch (Throwable) {}
$title = $title ?? 'LIRANDZU — LC CONSULTORIA';
$success = flash('success');
$error = flash('error');
?>
<!doctype html>
<html lang="pt-MZ">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#6B1D38">
  <meta name="description" content="A LIRANDZU coordena serviços para casamentos e eventos, mediando cada proposta entre clientes e fornecedores.">
  <title><?= e($title) ?></title>
  <link rel="preload" href="/assets/fonts/inter-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="/assets/fonts/playfair-display-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="/assets/css/app.css">
  <link rel="stylesheet" href="/assets/css/motion.css">
  <link rel="stylesheet" href="/assets/css/customer-portal.css">
  <link rel="stylesheet" href="/assets/css/showcase.css">
  <link rel="stylesheet" href="/assets/css/market-hero.css">
  <link rel="stylesheet" href="/assets/css/category-picker.css">
  <link rel="stylesheet" href="/assets/css/brand.css">
  <script src="/assets/js/app.js" defer></script>
  <script src="/assets/js/category-picker.js" defer></script>
</head>
<body>
<div class="topbar">A LIRANDZU medeia cada etapa — cliente e fornecedor não comunicam diretamente</div>
<header class="site-header">
  <div class="container nav-wrap">
    <a class="brand" href="/" aria-label="LIRANDZU, página inicial">
      <span class="brand-mark" aria-hidden="true">L</span>
      <span><span class="brand-name">LIRANDZU</span><span class="brand-sub">LC CONSULTORIA</span></span>
    </a>
    <button class="menu-toggle" data-menu-toggle aria-expanded="false" aria-controls="main-nav" aria-label="Abrir menu">Menu</button>
    <nav class="main-nav" id="main-nav" data-main-nav aria-label="Navegação principal">
      <a href="/">Início</a><a href="/servicos">Serviços</a><a href="/fornecedores">Fornecedores</a><a href="/acompanhar">Acompanhar pedido</a>
    </nav>
    <div class="nav-actions">
      <?php if ($user): ?>
        <a class="button button-ghost button-small" href="<?= Auth::hasRole('administrator') ? '/admin' : '/fornecedor/painel' ?>">Painel</a>
        <form action="/logout" method="post"><?= csrf_field() ?><button class="button button-primary button-small" type="submit">Sair</button></form>
      <?php elseif (config('show_professional_link', false)): ?>
        <a class="button button-ghost button-small" href="/login">Área profissional</a>
      <?php endif; ?>
    </div>
  </div>
</header>
<?php if ($success): ?><div class="container"><div class="alert success" role="status"><?= e($success) ?></div></div><?php endif; ?>
<?php if ($error): ?><div class="container"><div class="alert error" role="alert"><?= e($error) ?></div></div><?php endif; ?>
<main><?= $content ?></main>
<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div><a class="brand" href="/"><span class="brand-mark" aria-hidden="true">L</span><span><span class="brand-name" style="color:#fff">LIRANDZU</span><span class="brand-sub" style="color:#e5cfd4">LC CONSULTORIA</span></span></a><p>Uma equipa de intermediação entre pessoas que planeiam celebrar e fornecedores de serviços para eventos.</p></div>
      <div><h3>Explore</h3><p><a href="/servicos">Categorias de serviços</a></p><p><a href="/fornecedores">Fornecedores aprovados</a></p><p><a href="/registar-fornecedor">Adesão de fornecedor</a></p></div>
      <div><h3>Acompanhe</h3><p><a href="/pedido">Submeter pedido</a></p><p><a href="/acompanhar">Consultar estado</a></p><p><a href="/termos">Termos de utilização — minuta</a></p><p><a href="/privacidade">Privacidade — minuta</a></p></div>
    </div>
    <div class="footer-bottom"><span>© <?= date('Y') ?> LIRANDZU — LC CONSULTORIA</span><span>Comunicação mediada pela LIRANDZU</span></div>
  </div>
</footer>
</body>
</html>
