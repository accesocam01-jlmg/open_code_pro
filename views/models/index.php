<?php $models = $models ?? []; $pager = $pager ?? ['page'=>1,'pages'=>1,'total'=>0,'from'=>0,'to'=>0]; $filters = $filters ?? ['q'=>'','status'=>'']; ?>
<div class="card">
    <div class="card-head">
        <div>
            <h2>Modelos registrados</h2>
            <p><?= e((string) $pager['total']) ?> modelo(s). Asigna modelos a agentes para controlar costo y capacidad.</p>
        </div>
        <?php if (can('models.manage')): ?>
            <a class="btn btn-primary" href="<?= url('models/create') ?>"><?= icon('plus', 'icon icon-sm') ?> Nuevo modelo</a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <form class="filters" method="get" action="<?= url('models') ?>">
            <div class="field grow">
                <label for="q">Buscar</label>
                <input class="input" type="search" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Proveedor, nombre o ID">
            </div>
            <div class="field">
                <label for="status">Estado</label>
                <select class="select" id="status" name="status">
                    <option value="">Todos</option>
                    <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Activo</option>
                    <option value="inactive" <?= $filters['status'] === 'inactive' ? 'selected' : '' ?>>Inactivo</option>
                </select>
            </div>
            <button class="btn btn-secondary" type="submit">Filtrar</button>
        </form>

        <?php if ($models === []): ?>
            <div class="empty"><div class="empty-icon"><?= icon('cpu') ?></div><h3>Sin modelos</h3><p>Registra un modelo para asignarlo a agentes.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Modelo</th><th>Proveedor / ID</th><th>Contexto</th><th>Agentes</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($models as $m): ?>
                            <tr>
                                <td>
                                    <div class="table-title"><?= e($m['display_name']) ?><?php if ((int) ($m['is_default'] ?? 0) === 1): ?> <span class="badge badge-info">Por defecto</span><?php endif; ?></div>
                                </td>
                                <td class="muted mono tiny"><?= e($m['provider']) ?>/<?= e($m['model_id']) ?></td>
                                <td class="muted"><?= $m['context_window'] ? e(number_format((int)$m['context_window'])) . ' tokens' : '—' ?></td>
                                <td class="muted"><?= e((string) $m['agent_count']) ?></td>
                                <td><?= badge($m['status']) ?></td>
                                <td class="table-actions">
                                    <?php if (can('models.manage')): ?>
                                        <a class="icon-btn" href="<?= url('models/' . (int) $m['id'] . '/edit') ?>" aria-label="Editar"><?= icon('edit', 'icon icon-sm') ?></a>
                                        <form action="<?= url('models/' . (int) $m['id'] . '/delete') ?>" method="post" data-confirm="¿Eliminar este modelo?" style="display:inline">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="icon-btn" aria-label="Eliminar"><?= icon('trash', 'icon icon-sm') ?></button>
                                        </form>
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
