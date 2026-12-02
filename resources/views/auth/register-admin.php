<section class="auth-shell">
  <div class="container">
    <form class="form-card compact" action="/admin/cadastrar" method="post">
      <?= csrf_field() ?>
      <span class="eyebrow">Configuração inicial segura</span>
      <h1>Criar conta de administrador.</h1>
      <p class="form-intro">Este cadastro só fica disponível antes da criação do primeiro administrador. O código de configuração está guardado no ambiente local da aplicação.</p>
      <div class="field">
        <label for="setup_token">Código de configuração</label>
        <input id="setup_token" name="setup_token" type="password" required autocomplete="off">
      </div>
      <div class="field" style="margin-top:1rem">
        <label for="name">Nome completo</label>
        <input id="name" name="name" required maxlength="160" autocomplete="name">
      </div>
      <div class="field" style="margin-top:1rem">
        <label for="email">E-mail administrativo</label>
        <input id="email" name="email" type="email" required maxlength="190" autocomplete="username">
      </div>
      <div class="field" style="margin-top:1rem">
        <label for="password">Palavra-passe</label>
        <input id="password" name="password" type="password" required minlength="14" autocomplete="new-password">
        <small>Use pelo menos 14 caracteres.</small>
      </div>
      <div class="field" style="margin-top:1rem">
        <label for="password_confirm">Confirmar palavra-passe</label>
        <input id="password_confirm" name="password_confirm" type="password" required minlength="14" autocomplete="new-password">
      </div>
      <div class="form-actions">
        <button class="button button-primary" type="submit">Criar conta administrativa</button>
        <a class="button button-ghost" href="/login">Voltar ao acesso</a>
      </div>
      <p class="notice-muted" style="margin-top:1rem">Depois do primeiro cadastro, esta página é desativada automaticamente.</p>
    </form>
  </div>
</section>
