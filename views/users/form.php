<?php
$mode = $mode ?? 'create';
$target = $userRow ?? [];
$roles = $roles ?? [];
$statuses = $statuses ?? [];
$isEdit = $mode === 'edit';
$action = $isEdit ? url('users/' . (int) $target['id']) : url('users');
$val = static fn (string $key, string $default = ''): string => (string) old($key, $target[$key] ?? $default);
?>
<div class="card" style="max-width:980px;">
    <div class="card-head">
        <div>
            <h2><?= $isEdit ? 'Editar usuario' : 'Nuevo usuario' ?></h2>
            <p><?= $isEdit ? 'Actualiza rol, estado y acceso.' : 'Crea una cuenta con rol y contraseña inicial.' ?></p>
        </div>
    </div>
    <div class="card-body">
        <form action="<?= $action ?>" method="post" data-loading>
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="field <?= has_error('name') ? 'has-error' : '' ?>">
                    <label for="name">Nombre</label>
                    <input class="input" type="text" id="name" name="name" value="<?= e($val('name')) ?>" required maxlength="120">
                    <?php if (has_error('name')): ?><div class="error-text"><?= e(error('name')) ?></div><?php endif; ?>
                </div>
                <div class="field <?= has_error('email') ? 'has-error' : '' ?>">
                    <label for="email">Correo electrónico</label>
                    <input class="input" type="email" id="email" name="email" value="<?= e($val('email')) ?>" required maxlength="190">
                    <?php if (has_error('email')): ?><div class="error-text"><?= e(error('email')) ?></div><?php endif; ?>
                </div>
                <div class="field <?= has_error('role_id') ? 'has-error' : '' ?>">
                    <label for="role_id">Rol</label>
                    <select class="select" id="role_id" name="role_id" required>
                        <?php foreach ($roles as $role): ?>
                            <option value="<?= e((string) $role['id']) ?>" <?= (string) $val('role_id') === (string) $role['id'] ? 'selected' : '' ?>><?= e($role['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (has_error('role_id')): ?><div class="error-text"><?= e(error('role_id')) ?></div><?php endif; ?>
                </div>
                <div class="field <?= has_error('status') ? 'has-error' : '' ?>">
                    <label for="status">Estado</label>
                    <select class="select" id="status" name="status" required>
                        <?php foreach ($statuses as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $val('status', 'active') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (has_error('status')): ?><div class="error-text"><?= e(error('status')) ?></div><?php endif; ?>
                </div>
                <div class="field <?= has_error('password') ? 'has-error' : '' ?>">
                    <label for="password"><?= $isEdit ? 'Nueva contraseña (opcional)' : 'Contraseña inicial' ?></label>
                    <div class="input-wrap">
                        <input class="input" type="password" id="password" name="password" <?= $isEdit ? '' : 'required' ?> minlength="10" autocomplete="new-password">
                        <button type="button" class="input-action" data-toggle-password="password" aria-label="Mostrar u ocultar"><?= icon('eye', 'icon icon-sm') ?></button>
                    </div>
                    <div class="help"><?= $isEdit ? 'Déjala en blanco para no cambiarla.' : 'Mínimo 10 caracteres. El usuario deberá cambiarla al entrar.' ?></div>
                    <?php if (has_error('password')): ?><div class="error-text"><?= e(error('password')) ?></div><?php endif; ?>
                </div>
                <div class="field <?= has_error('password_confirm') ? 'has-error' : '' ?>">
                    <label for="password_confirm">Confirmar contraseña</label>
                    <input class="input" type="password" id="password_confirm" name="password_confirm" <?= $isEdit ? '' : 'required' ?> minlength="10" autocomplete="new-password">
                    <?php if (has_error('password_confirm')): ?><div class="error-text"><?= e(error('password_confirm')) ?></div><?php endif; ?>
                </div>
            </div>

            <?php if ($isEdit): ?>
                <div class="divider"></div>
                <label class="checkbox">
                    <input type="checkbox" name="must_change_password" value="1" <?= ((int) ($target['must_change_password'] ?? 0) === 1) ? 'checked' : '' ?>>
                    <span>Obligar a cambiar contraseña en el próximo inicio de sesión</span>
                </label>
            <?php endif; ?>

            <div class="form-actions">
                <a class="btn btn-secondary" href="<?= url('users') ?>">Cancelar</a>
                <button type="submit" class="btn btn-primary" data-loading-label="Guardando…"><?= $isEdit ? 'Guardar cambios' : 'Crear usuario' ?></button>
            </div>
        </form>

        <?php if ($isEdit && can('users.manage')): ?>
            <div class="divider"></div>
            <form action="<?= url('users/' . (int) $target['id'] . '/delete') ?>" method="post" data-confirm="¿Eliminar esta cuenta? Esta acción no se puede deshacer.">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-danger btn-sm"><?= icon('trash', 'icon icon-sm') ?> Eliminar usuario</button>
            </form>
        <?php endif; ?>
    </div>
</div>
