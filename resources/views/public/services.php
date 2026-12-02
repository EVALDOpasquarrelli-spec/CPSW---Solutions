<?php
$artBySlug = [
    'vestidos-e-fatos' => 'fashion.svg', 'fotografia-video' => 'photography.svg',
    'decoracao' => 'decoration.svg', 'catering' => 'catering.svg',
    'bolos-pastelaria' => 'catering.svg', 'espacos-eventos' => 'hero-wedding.svg',
    'musica-dj' => 'photography.svg', 'beleza-maquilhagem' => 'florals.svg',
    'floristas' => 'florals.svg', 'convites-papelaria' => 'decoration.svg',
    'transporte' => 'hero-wedding.svg', 'organizacao-assessoria' => 'decoration.svg',
];
?>
<section class="page-banner"><div class="container"><div class="breadcrumbs"><a href="/">Início</a> / Serviços</div><span class="eyebrow">A rede LIRANDZU</span><h1 class="page-title">Serviços para a sua celebração.</h1><p class="lead">Escolha a categoria que melhor representa o que procura. A equipa LIRANDZU recebe o pedido e faz a mediação com fornecedores aprovados.</p></div></section>
<section class="page-content"><div class="container">
  <div class="service-filter"><label class="service-search"><span class="sr-only">Pesquisar categorias</span><span aria-hidden="true">⌕</span><input type="search" placeholder="Pesquisar uma categoria…" data-service-search></label><p data-service-count aria-live="polite"><?= count($categories) ?> categorias disponíveis</p></div>
  <div class="category-grid" data-service-grid>
  <?php foreach ($categories as $category): $slug=(string) $category['slug']; $art=$artBySlug[$slug] ?? 'decoration.svg'; ?>
    <article class="category-card" data-service-card data-service-name="<?= e(mb_strtolower($category['name'])) ?>">
      <a class="category-card-image" href="/pedido?categoria=<?= e($slug) ?>" aria-label="Pedir serviço: <?= e($category['name']) ?>"><img src="/assets/illustrations/<?= e($art) ?>" alt="" loading="lazy"><span aria-hidden="true">↗</span></a>
      <div class="category-card-body"><span class="section-kicker">Categoria</span><h2><?= e($category['name']) ?></h2><p>Descreva o serviço pretendido e a equipa LIRANDZU procurará fornecedores adequados.</p><a class="category-card-link" href="/pedido?categoria=<?= e($slug) ?>">Pedir este serviço <span aria-hidden="true">→</span></a></div>
    </article>
  <?php endforeach; ?>
  </div>
  <div class="empty-state service-empty" data-service-empty hidden><strong>Nenhuma categoria encontrada</strong>Experimente outro termo ou veja todas as categorias.</div>
</div></section>
