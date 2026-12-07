<?php
$types = $types ?? [];
$statuses = $statuses ?? [];
$filters = $filters ?? ['q' => '', 'type' => '', 'status' => ''];
$projects = $projects ?? [];
$pager = $pager ?? ['page' => 1, 'pages' => 1, 'total' => 0, 'from' => 0, 'to' => 0];
?>
<div class="card">
    <div class="card-head">
        <div>
            <h2>Catálogo de proyectos</h2>
            <p><?= e((string) $pager['total']) ?> proyecto(s) encontrados.</p>
        </div>
        <?php if (can('projects.create')): ?>
            <a class="btn btn-primary" href="<?= url('projects/create') ?>"><?= icon('plus', 'icon icon-sm') ?> Nuevo proyecto</a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <form class="filters" method="get" action="<?= url('projects') ?>">
            <div class="field grow">
                <label for="q">Buscar</label>
                <input class="input" type="search" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Nombre, descripción o tecnología">
            </div>
            <div class="field">
                <label for="type">Tipo</label>
                <select class="select" id="type" name="type">
                    <option value="">Todos</option>
                    <?php foreach ($types as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= $filters['type'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="status">Estado</label>
                <select class="select" id="status" name="status">
                    <option value="">Todos</option>
                    <?php foreach ($statuses as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-secondary" type="submit"><?= icon('filter', 'icon icon-sm') ?> Filtrar</button>
            <?php if ($filters['q'] !== '' || $filters['type'] !== '' || $filters['status'] !== ''): ?>
                <a class="btn btn-ghost" href="<?= url('projects') ?>">Limpiar</a>
            <?php endif; ?>
        </form>

        <?php if ($projects === []): ?>
            <div class="empty">
                <div class="empty-icon"><?= icon('folder') ?></div>
                <h3>No hay proyectos para mostrar</h3>
                <p>Crea un proyecto o ajusta los filtros de búsqueda.</p>
                <?php if (can('projects.create')): ?>
                    <a class="btn btn-primary" href="<?= url('projects/create') ?>">Crear proyecto</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data">
                    <thead>
                        <tr>
                            <th>Proyecto</th>
                            <th>Tipo</th>
                            <th>Stack</th>
                            <th>Agentes</th>
                            <th>Tareas</th>
                            <th>Estado</th>
                            <th>Actualizado</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($projects as $project): ?>
                            <tr>
                                <td>
                                    <div class="table-title">
                                        <a href="<?= url('projects/' . (int) $project['id']) ?>"><?= e($project['name']) ?></a>
                                    </div>
                                    <div class="table-sub"><?= e(str_limit((string) ($project['description'] ?? 'Sin descripción'), 72)) ?></div>
                                </td>
                                <td class="muted"><?= e($types[$project['project_type']] ?? $project['project_type']) ?></td>
                                <td class="muted"><?= e(str_limit((string) ($project['technologies'] ?: $project['framework'] ?: '—'), 34)) ?></td>
                                <td class="muted"><?= e((string) ($project['agent_count'] ?? 0)) ?></td>
                                <td class="muted"><?= e((string) ($project['task_count'] ?? 0)) ?></td>
                                <td><?= badge($project['status']) ?></td>
                                <td class="muted nowrap"><?= e(time_ago($project['updated_at'])) ?></td>
                                <td class="table-actions">
                                    <a class="icon-btn" href="<?= url('projects/' . (int) $project['id']) ?>" aria-label="Ver"><?= icon('eye', 'icon icon-sm') ?></a>
                                    <?php if (can('projects.edit')): ?>
                                        <a class="icon-btn" href="<?= url('projects/' . (int) $project['id'] . '/edit') ?>" aria-label="Editar"><?= icon('edit', 'icon icon-sm') ?></a>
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
