<section class="market-hero">
  <div class="market-hero-backdrop" aria-hidden="true"></div>
  <div class="container market-hero-content">
    <div class="market-hero-intro"><span class="market-kicker">LIRANDZU · LC CONSULTORIA</span><span class="market-divider" aria-hidden="true"></span><span>Rede de celebrações mediadas</span></div>
    <h1>Encontre o serviço certo<br>para a sua celebração.</h1>
    <p class="market-hero-lead">Profissionais aprovados, pedidos analisados e propostas coordenadas pela LIRANDZU do primeiro detalhe à decisão.</p>
    <form class="hero-discovery" action="/servicos" method="get" role="search"><label class="sr-only" for="hero-service-search">Pesquisar serviço</label><span class="hero-search-icon" aria-hidden="true">⌕</span><input id="hero-service-search" name="pesquisa" type="search" placeholder="Pesquisar decoração, fotografia, catering…" autocomplete="off"><button class="button button-primary" type="submit">Pesquisar</button></form>
    <nav class="hero-category-links" aria-label="Categorias mais procuradas"><a href="/pedido?categoria=espacos-eventos">Espaços</a><a href="/pedido?categoria=fotografia-video">Fotografia</a><a href="/pedido?categoria=catering">Catering</a><a href="/pedido?categoria=floristas">Floristas</a><a href="/pedido?categoria=musica-dj">Música e DJ</a><a href="/pedido?categoria=organizacao-assessoria">Assessoria</a></nav>
    <div class="market-trust"><span><b>✓</b> Pedido sem conta</span><span><b>✓</b> Contactos protegidos</span><span><b>✓</b> Mediação em cada passo</span></div>
  </div>
</section>

<section class="signal-strip"><div class="container signal-grid"><div><strong>Pedido livre</strong><span>Comece sem abrir uma conta.</span></div><div><strong>Rede aprovada</strong><span>Perfis visíveis depois de validação.</span></div><div><strong>Mediação LIRANDZU</strong><span>Respostas e propostas passam pela equipa.</span></div></div></section>

<section class="section section-intro">
  <div class="container"><div class="section-head center"><span class="eyebrow">Comece pela sua prioridade</span><h2>O que precisa para celebrar?</h2><p>Escolha uma categoria para iniciar o pedido com um contexto já preparado. Pode acrescentar todos os detalhes nas etapas seguintes.</p></div>
    <div class="showcase-category-grid">
      <a class="showcase-category-card" href="/pedido?categoria=decoracao"><img src="/assets/illustrations/decoration.svg" alt="Ilustração de uma mesa decorada para celebração"><span class="showcase-category-copy"><small>Ambiente</small><strong>Decoração</strong><em>Começar pedido <span aria-hidden="true">→</span></em></span></a>
      <a class="showcase-category-card" href="/pedido?categoria=catering"><img src="/assets/illustrations/catering.svg" alt="Ilustração de serviço de catering"><span class="showcase-category-copy"><small>Receção</small><strong>Catering</strong><em>Começar pedido <span aria-hidden="true">→</span></em></span></a>
      <a class="showcase-category-card" href="/pedido?categoria=fotografia-video"><img src="/assets/illustrations/photography.svg" alt="Ilustração de câmara fotográfica"><span class="showcase-category-copy"><small>Memórias</small><strong>Fotografia e vídeo</strong><em>Começar pedido <span aria-hidden="true">→</span></em></span></a>
    </div>
    <p class="section-link"><a class="text-action" href="/servicos">Ver todas as categorias <span aria-hidden="true">→</span></a></p>
  </div>
</section>

<section class="section section-soft"><div class="container journey-layout">
  <div class="journey-visual"><img src="/assets/illustrations/hero-wedding.svg" alt="Ilustração de uma receção de casamento preparada para celebrar"><div class="journey-note"><span aria-hidden="true">✓</span><div><strong>Acompanhamento cuidadoso</strong><small>Da ideia à proposta</small></div></div></div>
  <div class="journey-copy"><span class="eyebrow">Um percurso claro</span><h2>Avance com confiança, etapa por etapa.</h2><p>O pedido não abre uma conversa direta. A LIRANDZU mantém o acompanhamento entre cliente e fornecedor em cada decisão.</p><ol class="journey-steps"><li><span>01</span><div><h3>Descreva o que procura</h3><p>Indique a categoria, a data e o contexto da celebração.</p></div></li><li><span>02</span><div><h3>Receba a análise da equipa</h3><p>Selecionamos fornecedores aprovados que possam responder ao pedido.</p></div></li><li><span>03</span><div><h3>Compare propostas mediadas</h3><p>Consulte, responda e acompanhe tudo por uma área segura.</p></div></li></ol><a class="button button-primary" href="/pedido">Fazer um pedido <span aria-hidden="true">→</span></a></div>
</div></section>

<section class="section"><div class="container"><div class="section-head section-head-row"><div><span class="eyebrow">Profissionais selecionados</span><h2>Fornecedores aprovados pela LIRANDZU.</h2></div><a class="text-action" href="/fornecedores">Ver a rede <span aria-hidden="true">→</span></a></div>
  <?php if ($featured): ?><div class="provider-grid provider-grid-showcase"><?php foreach ($featured as $provider): ?><article class="provider-card"><div class="provider-image"><img src="/assets/illustrations/florals.svg" alt="" loading="lazy"></div><div class="provider-card-body"><span class="badge"><?= e($provider['category_name']) ?></span><h3><?= e($provider['business_name']) ?></h3><p class="provider-meta"><?= e($provider['general_location']) ?></p><p><?= e(mb_strimwidth($provider['public_description'],0,150,'…')) ?></p><a href="/fornecedores/<?= e($provider['slug']) ?>">Ver perfil mediado <span aria-hidden="true">→</span></a></div></article><?php endforeach; ?></div>
  <?php else: ?><div class="empty-state"><strong>Rede em formação</strong>Os perfis de fornecedores serão apresentados depois de aprovados pela equipa LIRANDZU. <a href="/pedido">Pode submeter o seu pedido sem criar conta.</a></div><?php endif; ?>
</div></section>

<section class="section final-call"><div class="container"><div class="final-call-card"><div><span class="eyebrow">Preparado para começar?</span><h2>Conte-nos o que imagina para o seu dia.</h2><p>O primeiro passo leva poucos minutos e a equipa LIRANDZU trata do seguimento.</p></div><a class="button button-gold" href="/pedido">Começar pedido <span aria-hidden="true">→</span></a></div></div></section>
