<?php $repositories = $repositories ?? []; $pager = $pager ?? ['page'=>1,'pages'=>1,'total'=>0,'from'=>0,'to'=>0]; $filters = $filters ?? ['q'=>'','status'=>'','compatibility'=>'']; ?>
<div class="card">
    <div class="card-head">
        <div>
            <h2>Catálogo de repositorios</h2>
            <p><?= e((string)$pager['total']) ?> repositorio(s). Estado "registrado" = solo catalogado; "analizado" = revisado; "importado" = código/activos incorporados con licencia respetada.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <?php if (can('repositories.manage')): ?>
                <form action="<?= url('repositories/sync-all') ?>" method="post" data-confirm="¿Sincronizar todos los repositorios con la API de GitHub? Esto consume solicitudes a la API.">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-secondary"><?= icon('refresh','icon icon-sm') ?> Sincronizar todo</button>
                </form>
                <a class="btn btn-primary" href="<?= url('repositories/create') ?>"><?= icon('plus','icon icon-sm') ?> Registrar repo</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body">
        <form class="filters" method="get" action="<?= url('repositories') ?>">
            <div class="field grow"><label for="q">Buscar</label><input class="input" type="search" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="owner/repo, descripción, lenguaje..."></div>
            <div class="field"><label for="status">Estado</label>
                <select class="select" id="status" name="status"><option value="">Todos</option>
                    <?php foreach (['registered','analyzed','imported','rejected'] as $s): ?><option value="<?= $s ?>" <?= $filters['status']===$s?'selected':'' ?>><?= e(status_meta($s)['label']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="field"><label for="compatibility">Compatibilidad</label>
                <select class="select" id="compatibility" name="compatibility"><option value="">Todas</option>
                    <?php foreach (['direct','easy','intermediate','complex','not_recommended','unassessed'] as $s): ?><option value="<?= $s ?>" <?= $filters['compatibility']===$s?'selected':'' ?>><?= e(status_meta($s)['label']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-secondary" type="submit">Filtrar</button>
        </form>
        <?php if ($repositories === []): ?>
            <div class="empty"><div class="empty-icon"><?= icon('github') ?></div><h3>Sin repositorios</h3></div>
        <?php else: ?>
            <div class="table-wrap"><table class="data">
                <thead><tr><th>Repositorio</th><th>Licencia</th><th>Lenguaje</th><th>Compatibilidad</th><th>Estado</th><th>Sync</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($repositories as $r): ?>
                    <tr>
                        <td>
                            <div class="table-title"><a href="<?= url('repositories/' . (int)$r['id']) ?>"><?= e($r['full_name']) ?></a></div>
                            <div class="table-sub"><?= e(str_limit((string)($r['description'] ?? ''), 80)) ?></div>
                        </td>
                        <td class="muted"><?= e($r['license'] ?: '—') ?></td>
                        <td class="muted"><?= e($r['language'] ?: '—') ?></td>
                        <td><?= badge($r['compatibility']) ?></td>
                        <td><?= badge($r['status']) ?></td>
                        <td class="muted tiny nowrap"><?= e($r['last_synced_at'] ? time_ago($r['last_synced_at']) : 'Nunca') ?></td>
                        <td class="table-actions"><a class="icon-btn" href="<?= url('repositories/' . (int)$r['id']) ?>" aria-label="Ver"><?= icon('eye','icon icon-sm') ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
            <?php \App\Core\View::partial('partials/pagination', ['pager'=>$pager]); ?>
        <?php endif; ?>
    </div>
</div>
