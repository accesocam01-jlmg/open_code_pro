<?php
$users = $users ?? [];
$roles = $roles ?? [];
$pager = $pager ?? ['page' => 1, 'pages' => 1, 'total' => 0, 'from' => 0, 'to' => 0];
$filters = $filters ?? ['q' => '', 'role' => '', 'status' => ''];
?>
<div class="card">
    <div class="card-head">
        <div>
            <h2>Usuarios</h2>
            <p><?= e((string) $pager['total']) ?> cuenta(s) registradas.</p>
        </div>
        <?php if (can('users.manage')): ?>
            <a class="btn btn-primary" href="<?= url('users/create') ?>"><?= icon('plus', 'icon icon-sm') ?> Nuevo usuario</a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <form class="filters" method="get" action="<?= url('users') ?>">
            <div class="field grow">
                <label for="q">Buscar</label>
                <input class="input" type="search" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Nombre o correo">
            </div>
            <div class="field">
                <label for="role">Rol</label>
                <select class="select" id="role" name="role">
                    <option value="">Todos</option>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= e($role['slug']) ?>" <?= $filters['role'] === $role['slug'] ? 'selected' : '' ?>><?= e($role['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="status">Estado</label>
                <select class="select" id="status" name="status">
                    <option value="">Todos</option>
                    <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Activo</option>
                    <option value="suspended" <?= $filters['status'] === 'suspended' ? 'selected' : '' ?>>Suspendido</option>
                </select>
            </div>
            <button class="btn btn-secondary" type="submit">Filtrar</button>
        </form>

        <?php if ($users === []): ?>
            <div class="empty">
                <div class="empty-icon"><?= icon('users') ?></div>
                <h3>No hay usuarios</h3>
                <p>No se encontraron cuentas con los filtros actuales.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data">
                    <thead>
                        <tr><th>Usuario</th><th>Rol</th><th>Estado</th><th>Último acceso</th><th>Creado</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $row): ?>
                            <tr>
                                <td>
                                    <div class="table-title">
                                        <span class="avatar avatar-sm"><?= e(initials((string) $row['name'])) ?></span>
                                        <div>
                                            <div><?= e($row['name']) ?></div>
                                            <div class="table-sub"><?= e($row['email']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="muted"><?= e($row['role_name']) ?></td>
                                <td>
                                    <?= badge($row['status']) ?>
                                    <?php if ((int) $row['must_change_password'] === 1): ?><span class="badge badge-warning">Cambio pendiente</span><?php endif; ?>
                                </td>
                                <td class="muted nowrap"><?= e(format_datetime($row['last_login_at'])) ?></td>
                                <td class="muted nowrap"><?= e(format_datetime($row['created_at'], 'd/m/Y')) ?></td>
                                <td class="table-actions">
                                    <?php if (can('users.manage')): ?>
                                        <a class="icon-btn" href="<?= url('users/' . (int) $row['id'] . '/edit') ?>" aria-label="Editar"><?= icon('edit', 'icon icon-sm') ?></a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php \App\Core\View::partial('partials/pagination', ['pager' => $pager]); ?>
        <?php endif; ?>
    </div>
</div>
