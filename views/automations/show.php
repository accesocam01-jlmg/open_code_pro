<?php $automation=$automation??[]; $executions=$executions??[]; ?>
<div class="section-grid grid-2-1">
<article class="card"><div class="card-head"><div><h2><?= e($automation['name']) ?></h2><p>Automatización registrada.</p></div><div style="display:flex;gap:8px;flex-wrap:wrap"><?= ((int)$automation['enabled']===1)?'<span class="badge badge-success">Habilitada</span>':'<span class="badge badge-muted">Deshabilitada</span>' ?> <?= badge($automation['status']) ?><?php if(can('automations.manage')): ?><a class="btn btn-secondary btn-sm" href="<?= url('automations/'.(int)$automation['id'].'/edit') ?>">Editar</a><?php endif; ?></div></div>
<div class="card-body">
  <div class="detail-grid">
    <div class="detail-item"><div class="label">Programación</div><div class="value"><?= e($automation['schedule_text']?:'Manual') ?></div></div>
    <div class="detail-item"><div class="label">Última ejecución</div><div class="value"><?= e($automation['last_run_at']?format_datetime($automation['last_run_at']):'—') ?></div></div>
    <div class="detail-item" style="grid-column:1/-1"><div class="label">Descripción</div><div class="value"><?= e($automation['description']?:'—') ?></div></div>
    <div class="detail-item" style="grid-column:1/-1"><div class="label">Comando/acción (referencia)</div><div class="value mono tiny"><?= e($automation['command_text']?:'—') ?></div></div>
    <div class="detail-item" style="grid-column:1/-1"><div class="label">Último resultado</div><div class="value"><?= e($automation['last_result']?:'—') ?></div></div>
  </div>
  <?php if(can('automations.manage')): ?><div class="divider"></div><div style="display:flex;gap:10px;flex-wrap:wrap">
    <form action="<?= url('automations/'.(int)$automation['id'].'/run') ?>" method="post" data-confirm="¿Registrar una ejecución manual de esta automatización? (No ejecuta comandos del sistema desde web)"><?= csrf_field() ?><button class="btn btn-primary btn-sm" type="submit">Registrar ejecución</button></form>
    <form action="<?= url('automations/'.(int)$automation['id'].'/delete') ?>" method="post" data-confirm="¿Eliminar esta automatización?"><?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit">Eliminar</button></form>
  </div><?php endif; ?>
</div></article>
<article class="card"><div class="card-head"><div><h2>Nota de seguridad</h2></div></div><div class="card-body"><p class="muted">Por seguridad, la consola web no ejecuta comandos arbitrarios del sistema. Las ejecuciones aquí registradas son evidencia real en auditoría/monitor. Para automatizar comandos del SO, usa cron del sistema con scripts revisados y principio de mínimo privilegio.</p></div></article>
</div>
<div class="card" style="margin-top:18px;"><div class="card-head"><div><h2>Ejecuciones</h2></div></div><div class="card-body" style="padding-top:12px;">
<?php if($executions===[]): ?><p class="muted">Sin ejecuciones.</p><?php else: ?><div class="table-wrap"><table class="data"><thead><tr><th>Fecha</th><th>Estado</th><th>Trigger</th><th>Resultado</th><th>Por</th></tr></thead><tbody>
<?php foreach($executions as $e): ?><tr><td class="muted tiny nowrap"><?= e(format_datetime($e['created_at'])) ?></td><td><?= badge($e['status']) ?></td><td class="muted"><?= e($e['trigger_type']?:'—') ?></td><td><?= e(str_limit((string)($e['output']??''),120)) ?></td><td class="muted"><?= e($e['user_name']?:'Sistema') ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
</div></div>
