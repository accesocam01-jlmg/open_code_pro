<h2>Iniciar sesión</h2>
<p>Accede al panel de OpenCode Enterprise.</p>

<form action="<?= url('login') ?>" method="post" data-loading>
    <?= csrf_field() ?>

    <div class="field <?= has_error('email') ? 'has-error' : '' ?>">
        <label for="email">Correo electrónico</label>
        <input class="input" type="email" id="email" name="email" value="<?= e(old('email')) ?>" autocomplete="username" required autofocus maxlength="190" placeholder="admin@opencode.local">
        <?php if (has_error('email')): ?><div class="error-text"><?= e(error('email')) ?></div><?php endif; ?>
    </div>

    <div class="field <?= has_error('password') ? 'has-error' : '' ?>">
        <label for="password">Contraseña</label>
        <div class="input-wrap">
            <input class="input" type="password" id="password" name="password" autocomplete="current-password" required>
            <button type="button" class="input-action" data-toggle-password="password" aria-label="Mostrar u ocultar contraseña" aria-pressed="false"><?= icon('eye', 'icon icon-sm') ?></button>
        </div>
        <?php if (has_error('password')): ?><div class="error-text"><?= e(error('password')) ?></div><?php endif; ?>
    </div>

    <div class="auth-extra">
        <label class="checkbox">
            <input type="checkbox" name="remember" value="1">
            <span>Mantener sesión iniciada</span>
        </label>
        <span class="muted tiny">HTTPS requerido</span>
    </div>

    <button type="submit" class="btn btn-primary btn-block" data-loading-label="Verificando…">Entrar al panel</button>
</form>
