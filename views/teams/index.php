<?php $teams = $teams ?? []; $pager = $pager ?? ['page'=>1,'pages'=>1,'total'=>0,'from'=>0,'to'=>0]; $filters = $filters ?? ['q'=>'','status'=>'']; ?>
<div class="card">
    <div class="card-head">
        <div>
            <h2>Equipos configurados</h2>
            <p><?= e((string) $pager['total']) ?> equipo(s). La coordinación se exporta como agentes OpenCode reales (líder + miembros).</p>
        </div>
        <?php if (can('teams.manage')): ?>
            <a class="btn btn-primary" href="<?= url('teams/create') ?>"><?= icon('plus', 'icon icon-sm') ?> Nuevo equipo</a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <form class="filters" method="get" action="<?= url('teams') ?>">
            <div class="field grow"><label for="q">Buscar</label><input class="input" type="search" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Nombre, objetivo..."></div>
            <div class="field">
                <label for="status">Estado</label>
                <select class="select" id="status" name="status">
                    <option value="">Todos</option>
                    <?php foreach (['draft'=>'Borrador','active'=>'Activo','paused'=>'Pausado','completed'=>'Completado','archived'=>'Archivado'] as $v=>$l): ?>
                        <option value="<?= e($v) ?>" <?= $filters['status']===$v?'selected':'' ?>><?= e($l) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-secondary" type="submit">Filtrar</button>
        </form>
        <?php if ($teams === []): ?>
            <div class="empty"><div class="empty-icon"><?= icon('network') ?></div><h3>Sin equipos</h3><p>Crea un equipo para coordinar agentes.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Equipo</th><th>Líder</th><th>Miembros</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($teams as $t): ?>
                        <tr>
                            <td>
                                <div class="table-title"><a href="<?= url('teams/' . (int) $t['id']) ?>"><?= e($t['name']) ?></a></div>
                                <div class="table-sub"><?= e(str_limit((string) ($t['objective'] ?? $t['description'] ?? ''), 80)) ?></div>
                            </td>
                            <td class="muted"><?= e($t['leader_name'] ?? '—') ?></td>
                            <td class="muted"><?= e((string) $t['member_count']) ?></td>
                            <td><?= badge($t['status']) ?></td>
                            <td class="table-actions">
                                <a class="icon-btn" href="<?= url('teams/' . (int) $t['id']) ?>" aria-label="Ver"><?= icon('eye', 'icon icon-sm') ?></a>
                                <?php if (can('teams.manage')): ?><a class="icon-btn" href="<?= url('teams/' . (int) $t['id'] . '/edit') ?>" aria-label="Editar"><?= icon('edit', 'icon icon-sm') ?></a><?php endif; ?>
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
