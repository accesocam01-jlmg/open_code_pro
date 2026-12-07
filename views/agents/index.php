<?php $agents = $agents ?? []; $pager = $pager ?? ['page'=>1,'pages'=>1,'total'=>0,'from'=>0,'to'=>0]; $filters = $filters ?? ['q'=>'','status'=>'','mode'=>'']; ?>
<div class="card">
    <div class="card-head">
        <div>
            <h2>Agentes configurados</h2>
            <p><?= e((string) $pager['total']) ?> agente(s). Los archivos OpenCode se generan bajo demanda.</p>
        </div>
        <?php if (can('agents.manage')): ?>
            <a class="btn btn-primary" href="<?= url('agents/create') ?>"><?= icon('plus', 'icon icon-sm') ?> Nuevo agente</a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <form class="filters" method="get" action="<?= url('agents') ?>">
            <div class="field grow"><label for="q">Buscar</label><input class="input" type="search" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Nombre, especialidad o descripción"></div>
            <div class="field">
                <label for="mode">Modo</label>
                <select class="select" id="mode" name="mode">
                    <option value="">Todos</option>
                    <option value="primary" <?= $filters['mode']==='primary'?'selected':'' ?>>Primary</option>
                    <option value="subagent" <?= $filters['mode']==='subagent'?'selected':'' ?>>Subagent</option>
                    <option value="all" <?= $filters['mode']==='all'?'selected':'' ?>>All</option>
                </select>
            </div>
            <div class="field">
                <label for="status">Estado</label>
                <select class="select" id="status" name="status">
                    <option value="">Todos</option>
                    <option value="active" <?= $filters['status']==='active'?'selected':'' ?>>Activo</option>
                    <option value="inactive" <?= $filters['status']==='inactive'?'selected':'' ?>>Inactivo</option>
                </select>
            </div>
            <button class="btn btn-secondary" type="submit">Filtrar</button>
        </form>

        <?php if ($agents === []): ?>
            <div class="empty"><div class="empty-icon"><?= icon('sparkles') ?></div><h3>Sin agentes</h3><p>Crea el primer agente para comenzar.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Agente</th><th>Especialidad</th><th>Modo</th><th>Modelo</th><th>Config</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($agents as $a): ?>
                        <tr>
                            <td>
                                <div class="table-title"><a href="<?= url('agents/' . (int) $a['id']) ?>"><?= e($a['name']) ?></a></div>
                                <div class="table-sub"><?= e(str_limit((string) ($a['description'] ?? ''), 70)) ?></div>
                            </td>
                            <td class="muted"><?= e($a['specialty'] ?? '—') ?></td>
                            <td><span class="chip mono"><?= e($a['mode']) ?></span></td>
                            <td class="muted tiny"><?= e($a['model_name'] ? ($a['model_provider'] . '/' . $a['model_code']) : '—') ?></td>
                            <td><?= !empty($a['config_path']) ? '<span class="badge badge-success">Generado</span>' : '<span class="badge badge-muted">Pendiente</span>' ?></td>
                            <td><?= badge($a['status']) ?></td>
                            <td class="table-actions">
                                <a class="icon-btn" href="<?= url('agents/' . (int) $a['id']) ?>" aria-label="Ver"><?= icon('eye', 'icon icon-sm') ?></a>
                                <?php if (can('agents.manage')): ?><a class="icon-btn" href="<?= url('agents/' . (int) $a['id'] . '/edit') ?>" aria-label="Editar"><?= icon('edit', 'icon icon-sm') ?></a><?php endif; ?>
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
