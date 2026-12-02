<section class="form-shell request-shell"><div class="container"><form class="form-card request-form" action="/pedido" method="post" enctype="multipart/form-data" data-multistep-form>
<?= csrf_field() ?><input type="hidden" name="MAX_FILE_SIZE" value="5242880"><div class="honeypot" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
<span class="eyebrow">Pedido sem criar conta</span><h1>Conte-nos o que procura.</h1><p class="form-intro">A equipa LIRANDZU analisa o seu pedido, encaminha-o a fornecedores selecionados e acompanha todas as propostas. Os seus contactos não serão mostrados aos fornecedores.</p>
<div class="request-progress" data-step-progress hidden>
  <div class="request-progress-heading"><span class="section-kicker">O seu pedido</span><span data-step-label aria-live="polite">Etapa 1 de 3</span></div>
  <progress value="1" max="3" data-step-meter aria-label="Progresso do formulário">1 de 3</progress>
  <ol class="request-step-list" aria-label="Etapas do pedido"><li aria-current="step" data-step-indicator="0"><span>01</span><small>Contacto</small></li><li data-step-indicator="1"><span>02</span><small>Evento</small></li><li data-step-indicator="2"><span>03</span><small>Revisão</small></li></ol>
</div>
<section class="request-step" data-form-step="0" aria-labelledby="step-contact-title"><h2 id="step-contact-title" class="step-title" tabindex="-1">Como podemos falar consigo?</h2><p class="step-intro">Os seus dados de contacto ficam protegidos e só a equipa LIRANDZU os consulta.</p><div class="field-grid">
  <div class="field full"><label for="name">Nome completo *</label><input id="name" name="name" required maxlength="160" autocomplete="name"></div>
  <div class="field"><label for="email">E-mail *</label><input id="email" name="email" type="email" required maxlength="190" autocomplete="email"></div>
  <div class="field"><label for="phone">Telefone *</label><input id="phone" name="phone" type="tel" required minlength="7" maxlength="60" autocomplete="tel"></div>
</div></section>
<section class="request-step" data-form-step="1" aria-labelledby="step-event-title"><h2 id="step-event-title" class="step-title" tabindex="-1">Conte-nos sobre o evento</h2><p class="step-intro">Pode ajustar estes detalhes mais tarde através da equipa LIRANDZU.</p><div class="field-grid">
  <fieldset class="field full category-picker" data-category-picker><legend>Serviços de que precisa *</legend>
    <span class="picker-hint">Pode escolher várias categorias no mesmo pedido. A LIRANDZU encaminha cada serviço aos fornecedores certos.</span>
    <?php $preselected = array_filter(array_map('trim', explode(',', (string) ($_GET['categoria'] ?? '')))); ?>
    <div class="category-grid-select">
    <?php foreach ($categories as $category): $isChosen = in_array((string) ($category['slug'] ?? ''), $preselected, true) || in_array((string) $category['id'], $preselected, true); ?>
      <label class="category-option"><input type="checkbox" name="category_ids[]" value="<?= (int) $category['id'] ?>" data-name="<?= e($category['name']) ?>" <?= $isChosen ? 'checked' : '' ?>><span class="category-option-card"><span class="tick" aria-hidden="true">✓</span><img src="<?= e(category_art((string) ($category['slug'] ?? ''))) ?>" alt="" width="42" height="42" loading="lazy"><strong><?= e($category['name']) ?></strong><?php if (!empty($category['description'])): ?><small><?= e($category['description']) ?></small><?php endif; ?></span></label>
    <?php endforeach; ?>
    </div>
    <div class="category-summary" data-category-summary aria-live="polite"></div>
  </fieldset>
  <div class="field full"><label for="service_description">Descreva o serviço que imagina *</label><textarea id="service_description" name="service_description" required minlength="15" maxlength="8000" placeholder="Estilo, número de convidados, necessidades especiais ou outras referências"></textarea><small>Inclua apenas detalhes operacionais. Não envie contactos de fornecedores.</small></div>
  <div class="field"><label for="event_location">Localização prevista *</label><input id="event_location" name="event_location" required maxlength="180" placeholder="Cidade ou distrito"></div>
  <div class="field"><label for="event_date">Data prevista</label><input id="event_date" name="event_date" type="date" min="<?= date('Y-m-d') ?>"></div>
  <div class="field"><label for="estimated_budget">Orçamento estimado (MZN)</label><input id="estimated_budget" name="estimated_budget" type="number" min="0" step="0.01"></div>
</div></section>
<section class="request-step" data-form-step="2" aria-labelledby="step-review-title"><h2 id="step-review-title" class="step-title" tabindex="-1">Últimos detalhes</h2><p class="step-intro">Reveja a referência opcional e confirme como os seus dados serão usados.</p><div class="review-categories"><strong>Serviços selecionados</strong><span data-category-review></span></div><div class="field-grid">
  <div class="field full"><label for="attachment">Referência ou imagem (opcional)</label><input id="attachment" name="attachment" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf"><small>JPG, PNG, WEBP ou PDF — máximo 5 MB; armazenado em área privada.</small></div>
</div>
<label class="check-row"><input type="checkbox" name="consent" value="1" required><span>Li e aceito os <a href="/termos" target="_blank" rel="noopener">termos de utilização</a> e a <a href="/privacidade" target="_blank" rel="noopener">política de privacidade</a>. Autorizo a LIRANDZU a usar estes dados para mediar este pedido; os contactos não serão partilhados diretamente com fornecedores. *</span></label>
<div class="request-review-note"><span aria-hidden="true">✦</span><p>A sua submissão será analisada pela equipa LIRANDZU antes de ser encaminhada.</p></div>
<div class="form-actions"><button type="submit" class="button button-primary">Enviar pedido à LIRANDZU</button><a class="button button-ghost" href="/">Cancelar</a></div>
</section>
<div class="step-controls" data-step-controls hidden><button class="button button-ghost" type="button" data-step-back>Voltar</button><button class="button button-primary" type="button" data-step-next>Continuar <span aria-hidden="true">→</span></button></div>
</form></div></section>
