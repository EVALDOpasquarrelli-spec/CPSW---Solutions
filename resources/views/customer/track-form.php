<section class="form-shell customer-portal customer-portal-entry">
  <div class="customer-light-orb customer-light-orb-one" aria-hidden="true"></div>
  <div class="customer-light-orb customer-light-orb-two" aria-hidden="true"></div>
  <div class="container customer-entry-container">
    <div class="customer-entry-intro">
      <span class="eyebrow">Acompanhamento reservado</span>
      <h1>O seu pedido, em harmonia.</h1>
      <p>Entre no seu espaço privado para acompanhar cada detalhe com a equipa LIRANDZU.</p>
      <div class="customer-entry-flourish" aria-hidden="true"><span>✦</span><i></i><span>✦</span></div>
    </div>
    <form class="form-card compact customer-access-card" action="/acompanhar" method="post">
      <?= csrf_field() ?>
      <div class="customer-card-emblem" aria-hidden="true">L</div>
      <span class="eyebrow">Área exclusiva do cliente</span>
      <h2>Bem-vindo de volta.</h2>
      <p class="form-intro">Introduza a referência e o código privado apresentados após a submissão.</p>
      <div class="field">
        <label for="reference">Referência</label>
        <input id="reference" name="reference" required maxlength="24" autocomplete="off" placeholder="LIR-XXXXXXXXXXXX">
      </div>
      <div class="field" style="margin-top:1rem">
        <label for="pin">Código privado</label>
        <input id="pin" name="pin" required minlength="12" maxlength="12" autocomplete="off" placeholder="12 caracteres">
      </div>
      <div class="form-actions">
        <button class="button button-primary customer-submit-button" type="submit">Consultar o meu pedido <span aria-hidden="true">→</span></button>
      </div>
      <p class="notice-muted customer-private-note">Os seus dados são privados e a comunicação com fornecedores é sempre mediada pela LIRANDZU.</p>
    </form>
  </div>
</section>
