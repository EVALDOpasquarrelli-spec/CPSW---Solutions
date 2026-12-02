<div class="customer-portal customer-portal-track">
  <div class="customer-light-orb customer-light-orb-one" aria-hidden="true"></div>
  <div class="customer-light-orb customer-light-orb-two" aria-hidden="true"></div>
  <section class="page-banner customer-track-banner">
    <div class="container">
      <div class="breadcrumbs"><a href="/">Início</a> / Acompanhamento</div>
      <span class="eyebrow">Área reservada do cliente</span>
      <h1 class="page-title">Pedido <?= e($request['reference_code']) ?></h1>
      <p class="lead">Estado: <span class="badge customer-status-badge"><?= e($request['status']) ?></span></p>
    </div>
  </section>
  <section class="page-content customer-track-content">
    <div class="container">
      <div class="detail-grid customer-detail-grid">
        <article class="panel-card customer-panel">
          <span class="customer-panel-kicker">Detalhes do evento</span>
          <h2>Resumo do pedido</h2>
          <p><strong>Categorias:</strong> <?= e(implode(' · ', $request['categories'] ?? [$request['category_name']])) ?></p>
          <p><strong>Descrição:</strong> <?= nl2br(e($request['service_description'])) ?></p>
          <p><strong>Local:</strong> <?= e($request['event_location']) ?></p>
          <p><strong>Data:</strong> <?= e($request['event_date'] ?: 'Por definir') ?></p>
          <p class="notice-muted customer-private-note">Os dados de contacto não são apresentados nesta área nem enviados aos fornecedores.</p>
        </article>
        <article class="panel-card customer-panel">
          <span class="customer-panel-kicker">Fale com a nossa equipa</span>
          <h2>Mensagens da LIRANDZU</h2>
          <?php if (!$messages): ?>
            <p class="empty-state">A equipa ainda não enviou mensagens sobre este pedido.</p>
          <?php else: foreach ($messages as $message): ?>
            <div class="message-card customer-message">
              <small><?= e($message['created_at']) ?> · <?= $message['direction']==='outbound'?'Mensagem LIRANDZU':'Resposta recebida pela equipa' ?></small>
              <strong><?= e($message['subject']) ?></strong>
              <p><?= nl2br(e($message['body'])) ?></p>
            </div>
          <?php endforeach; endif; ?>
          <form action="/acompanhar/<?= e($request['reference_code']) ?>/responder" method="post" class="field customer-reply-form">
            <?= csrf_field() ?>
            <label for="customer_message">Enviar uma resposta à LIRANDZU</label>
            <textarea id="customer_message" name="message" maxlength="2000" placeholder="A resposta será recebida pela LIRANDZU e mediada antes de chegar a qualquer fornecedor."></textarea>
            <button class="button button-primary button-small" type="submit">Enviar à equipa</button>
          </form>
        </article>
      </div>
      <section class="panel-card customer-panel customer-offers-panel">
        <span class="customer-panel-kicker">Opções para o seu evento</span>
        <h2>Propostas revistas pela LIRANDZU</h2>
        <?php if (!$offers): ?><p class="notice-muted">Ainda não existem propostas preparadas para si.</p><?php endif; ?>
        <?php foreach ($offers as $offer): ?>
          <article class="message-card customer-offer">
            <small>Proposta <?= e($offer['sent_at']) ?> · estado <?= e($offer['status']) ?></small>
            <h3><?= e(number_format((float) $offer['amount'],2,',','.')) ?> <?= e($offer['currency']) ?></h3>
            <p><?= nl2br(e($offer['details'])) ?></p>
            <?php if ($offer['status']==='sent'): ?>
              <form action="/acompanhar/<?= e($request['reference_code']) ?>/responder" method="post" class="field-grid">
                <?= csrf_field() ?>
                <input type="hidden" name="offer_id" value="<?= (int) $offer['id'] ?>">
                <div class="field">
                  <label for="action-<?= (int) $offer['id'] ?>">A sua decisão</label>
                  <select id="action-<?= (int) $offer['id'] ?>" name="action" required><option value="accepted">Aceitar para a LIRANDZU mediar</option><option value="declined">Recusar e pedir seguimento</option><option value="counter">Apresentar contraproposta</option></select>
                </div>
                <div class="field">
                  <label for="amount-<?= (int) $offer['id'] ?>">Valor da contraproposta (se aplicável, MZN)</label>
                  <input id="amount-<?= (int) $offer['id'] ?>" name="counter_amount" type="number" min="1" step="0.01">
                </div>
                <div class="field full">
                  <label for="reply-<?= (int) $offer['id'] ?>">Nota para a LIRANDZU (opcional)</label>
                  <textarea id="reply-<?= (int) $offer['id'] ?>" name="message" maxlength="2000"></textarea>
                </div>
                <div class="form-actions"><button class="button button-primary button-small" type="submit">Enviar decisão à LIRANDZU</button></div>
              </form>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </section>
      <p class="notice-muted customer-private-note">A sua decisão é recebida pela LIRANDZU. Nenhum contacto ou resposta é partilhado automaticamente com o fornecedor.</p>
    </div>
  </section>
</div>
