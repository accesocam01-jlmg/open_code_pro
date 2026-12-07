<?php $forced = $forced ?? false; ?>
<div class="card" style="max-width:760px;">
    <div class="card-head">
        <div>
            <h2><?= $forced ? 'Cambio de contraseña requerido' : 'Cambiar contraseña' ?></h2>
            <p><?= $forced ? 'Por seguridad debes definir una nueva contraseña antes de continuar.' : 'Usa una contraseña robusta y única.' ?></p>
        </div>
    </div>
    <div class="card-body">
        <?php if ($forced): ?>
            <div class="alert alert-warning" style="margin-bottom:18px">
                <?= icon('alert') ?>
                <div>Tu cuenta fue creada con una contraseña inicial. Cámbiala para habilitar el resto de la plataforma.</div>
            </div>
        <?php endif; ?>

        <form action="<?= url('profile/password') ?>" method="post" data-loading>
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="field full <?= has_error('current_password') ? 'has-error' : '' ?>">
                    <label for="current_password">Contraseña actual</label>
                    <div class="input-wrap">
                        <input class="input" type="password" id="current_password" name="current_password" required autocomplete="current-password">
                        <button type="button" class="input-action" data-toggle-password="current_password" aria-label="Mostrar u ocultar"><?= icon('eye', 'icon icon-sm') ?></button>
                    </div>
                    <?php if (has_error('current_password')): ?><div class="error-text"><?= e(error('current_password')) ?></div><?php endif; ?>
                </div>
                <div class="field <?= has_error('password') ? 'has-error' : '' ?>">
                    <label for="password">Nueva contraseña</label>
                    <div class="input-wrap">
                        <input class="input" type="password" id="password" name="password" required autocomplete="new-password" minlength="10">
                        <button type="button" class="input-action" data-toggle-password="password" aria-label="Mostrar u ocultar"><?= icon('eye', 'icon icon-sm') ?></button>
                    </div>
                    <div class="help">Mínimo 10 caracteres.</div>
                    <?php if (has_error('password')): ?><div class="error-text"><?= e(error('password')) ?></div><?php endif; ?>
                </div>
                <div class="field <?= has_error('password_confirm') ? 'has-error' : '' ?>">
                    <label for="password_confirm">Confirmar contraseña</label>
                    <input class="input" type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password" minlength="10">
                    <?php if (has_error('password_confirm')): ?><div class="error-text"><?= e(error('password_confirm')) ?></div><?php endif; ?>
                </div>
            </div>
            <div class="form-actions">
                <?php if (!$forced): ?><a class="btn btn-secondary" href="<?= url('profile') ?>">Cancelar</a><?php endif; ?>
                <button type="submit" class="btn btn-primary" data-loading-label="Actualizando…">Actualizar contraseña</button>
            </div>
        </form>
    </div>
</div>
