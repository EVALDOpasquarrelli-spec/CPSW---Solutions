<section class="simple-page request-page">
  <span class="eyebrow">COMECE A PLANEAR</span>
  <h1>Conte-nos sobre<br><em>o seu evento.</em></h1>
  <p>Preencha o pedido. A equipa LIRANDZU irá analisar as suas necessidades e acompanhar a intermediação.</p>
  <?php if (!empty($error)): ?><p class="form-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
  <form class="request-form" method="post" action="<?= htmlspecialchars(app_url('/pedido'), ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
    <div class="form-grid">
      <label>Nome completo *<input name="customer_name" maxlength="160" required autocomplete="name"></label>
      <label>Telefone *<input name="customer_phone" maxlength="40" required autocomplete="tel" placeholder="+258 8X XXX XXXX"></label>
      <label>Email (opcional)<input type="email" name="customer_email" maxlength="190" autocomplete="email"></label>
      <label>Tipo de evento *<select name="event_type" required><option value="">Seleccione</option><option>Casamento</option><option>Noivado</option><option>Aniversário</option><option>Baptizado</option><option>Graduação</option><option>Evento empresarial</option><option>Outro</option></select></label>
      <label>Província *<select name="province" required><option value="">Seleccione</option><?php foreach (['Maputo Cidade','Maputo Província','Gaza','Inhambane','Sofala','Manica','Tete','Zambézia','Nampula','Niassa','Cabo Delgado'] as $province): ?><option><?= htmlspecialchars($province, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label>
      <label>Data prevista<input type="date" name="event_date" min="<?= date('Y-m-d') ?>"></label>
      <label>Número estimado de convidados<input type="number" name="guest_count" min="1" max="100000"></label>
      <label>Orçamento mínimo (MT)<input type="number" name="budget_min" min="0" step="0.01"></label>
      <label>Orçamento máximo (MT)<input type="number" name="budget_max" min="0" step="0.01"></label>
    </div>
    <fieldset><legend>Que serviços procura? * <small>Escolha entre 1 e 8 categorias</small></legend><div class="category-options"><?php foreach ($categories as $category): ?><label><input type="checkbox" name="category_ids[]" value="<?= (int)$category['id'] ?>"><span><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></span></label><?php endforeach; ?></div></fieldset>
    <label class="full-field">Conte-nos mais sobre a sua ideia<textarea name="notes" rows="4" maxlength="3000" placeholder="Preferências, local, detalhes importantes..."></textarea></label>
    <button class="button button-primary" type="submit">Enviar pedido <span>↗</span></button>
    <p class="privacy-note">O envio não confirma uma reserva nem implica pagamento. A LIRANDZU entrará em contacto através dos dados fornecidos.</p>
  </form>
</section>
