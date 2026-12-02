
<section class="auth-shell">
    <div class="container">
        <form class="form-card compact" action="/admin/login" method="post">
            <?= csrf_field() ?>

            <span class="eyebrow">Acesso reservado</span>

            <h1>Portal administrativo.</h1>

            <p class="form-intro">
                Área exclusiva da equipa de administração da
                LIRANDZU — LC CONSULTORIA.
            </p>

            <div class="field">
                <label for="email">E-mail administrativo</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    required
                    autocomplete="username"
                >
            </div>

            <div class="field" style="margin-top:1rem">
                <label for="password">Palavra-passe</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                >
            </div>

            <div class="form-actions">
                <button class="button button-primary" type="submit">
                    Entrar no painel administrativo
                </button>
            </div>

            <div class="login-links">
                <a href="/recuperar-palavra-passe">
                    Esqueci-me da palavra-passe
                </a>

                <a href="/">
                    Voltar à página inicial
                </a>
            </div>
        </form>
    </div>
</section>
