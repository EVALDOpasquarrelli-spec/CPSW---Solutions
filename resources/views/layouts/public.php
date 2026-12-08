<?php
$pageTitle = $pageTitle ?? 'LIRANDZU';
?><!doctype html>
<html lang="pt-MZ">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#6B1D38">
  <meta name="description" content="A LIRANDZU medeia cada etapa para tornar o seu evento especial.">
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | LIRANDZU</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= htmlspecialchars(asset_url('css/app.css'), ENT_QUOTES, 'UTF-8') ?>">
  <link rel="stylesheet" href="<?= htmlspecialchars(asset_url('css/forms.css'), ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>
<header class="site-header">
  <a class="brand" href="<?= htmlspecialchars(app_url('/'), ENT_QUOTES, 'UTF-8') ?>" aria-label="LIRANDZU início"><span class="brand-mark">L</span><span>LIRANDZU<small>LC CONSULTORIA</small></span></a>
  <nav aria-label="Navegação principal"><a href="<?= htmlspecialchars(app_url('/servicos'), ENT_QUOTES, 'UTF-8') ?>">Serviços</a><a href="<?= htmlspecialchars(app_url('/acompanhar'), ENT_QUOTES, 'UTF-8') ?>">Acompanhar</a><a class="nav-cta" href="<?= htmlspecialchars(app_url('/pedido'), ENT_QUOTES, 'UTF-8') ?>">Planear evento</a></nav>
</header>
<main><?php require BASE_PATH . '/resources/views/' . $view . '.php'; ?></main>
<footer class="site-footer"><span class="brand-mark">L</span><p>O seu evento, a nossa dedicação.</p><small>© <?= date('Y') ?> LIRANDZU — LC CONSULTORIA. Todos os direitos reservados.</small></footer>
<script src="<?= htmlspecialchars(asset_url('js/app.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</body></html>
