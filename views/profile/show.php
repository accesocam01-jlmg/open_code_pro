<?php $user = $user ?? auth_user(); ?>
<div class="section-grid grid-2-1">
    <article class="card">
        <div class="card-head">
            <div>
                <h2>Información personal</h2>
                <p>Actualiza tu nombre y correo de acceso.</p>
            </div>
        </div>
        <div class="card-body">
            <form action="<?= url('profile') ?>" method="post" data-loading>
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="field <?= has_error('name') ? 'has-error' : '' ?>">
                        <label for="name">Nombre</label>
                        <input class="input" type="text" id="name" name="name" value="<?= e((string) old('name', $user['name'] ?? '')) ?>" required maxlength="120">
                        <?php if (has_error('name')): ?><div class="error-text"><?= e(error('name')) ?></div><?php endif; ?>
                    </div>
                    <div class="field <?= has_error('email') ? 'has-error' : '' ?>">
                        <label for="email">Correo electrónico</label>
                        <input class="input" type="email" id="email" name="email" value="<?= e((string) old('email', $user['email'] ?? '')) ?>" required maxlength="190">
                        <?php if (has_error('email')): ?><div class="error-text"><?= e(error('email')) ?></div><?php endif; ?>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" data-loading-label="Guardando…">Guardar cambios</button>
                </div>
            </form>
        </div>
    </article>

    <article class="card">
        <div class="card-head">
            <div>
                <h2>Cuenta</h2>
                <p>Resumen de acceso.</p>
            </div>
        </div>
        <div class="card-body">
            <div style="display:flex;align-items:center;gap:14px;margin-bottom:18px">
                <span class="avatar avatar-lg"><?= e(initials((string) ($user['name'] ?? '?'))) ?></span>
                <div>
                    <div style="font-weight:700;font-size:16px"><?= e($user['name'] ?? '') ?></div>
                    <div class="muted"><?= e($user['email'] ?? '') ?></div>
                    <div style="margin-top:6px"><?= badge('active') ?> <span class="chip"><?= e($user['role_name'] ?? '') ?></span></div>
                </div>
            </div>
            <dl class="kv">
                <dt>Rol</dt><dd><?= e($user['role_name'] ?? '—') ?></dd>
                <dt>Último acceso</dt><dd><?= e(format_datetime($user['last_login_at'] ?? null)) ?></dd>
                <dt>Miembro desde</dt><dd><?= e(format_datetime($user['created_at'] ?? null, 'd/m/Y')) ?></dd>
            </dl>
            <div class="divider"></div>
            <a class="btn btn-secondary" href="<?= url('profile/password') ?>"><?= icon('lock', 'icon icon-sm') ?> Cambiar contraseña</a>
        </div>
    </article>
</div>
