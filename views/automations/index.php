<?php $automations=$automations??[]; $executions=$executions??[]; ?>
<div class="card"><div class="card-head"><div><h2>Automatizaciones</h2><p>Registro real de automatizaciones y ejecuciones. No se muestra actividad simulada.</p></div><?php if(can('automations.manage')): ?><a class="btn btn-primary" href="<?= url('automations/create') ?>"><?= icon('plus','icon icon-sm') ?> Nueva automatización</a><?php endif; ?></div>
<div class="card-body">
<?php if($automations===[]): ?><div class="empty"><div class="empty-icon"><?= icon('zap') ?></div><h3>Sin automatizaciones</h3><p>Registra una automatización para llevar control y evidencia de ejecuciones.</p></div>
<?php else: ?><div class="table-wrap"><table class="data"><thead><tr><th>Nombre</th><th>Programación</th><th>Habilitada</th><th>Estado</th><th>Última ejecución</th><th></th></tr></thead><tbody>
<?php foreach($automations as $a): ?><tr>
<td><div class="table-title"><a href="<?= url('automations/'.(int)$a['id']) ?>"><?= e($a['name']) ?></a></div><div class="table-sub"><?= e(str_limit((string)($a['description']??''),90)) ?></div></td>
<td class="muted"><?= e($a['schedule_text']?:'Manual') ?></td>
<td><?= ((int)$a['enabled']===1)?'<span class="badge badge-success">Sí</span>':'<span class="badge badge-muted">No</span>' ?></td>
<td><?= badge($a['status']) ?></td>
<td class="muted tiny nowrap"><?= e($a['last_run_at']?format_datetime($a['last_run_at']):'—') ?></td>
<td class="table-actions"><a class="icon-btn" href="<?= url('automations/'.(int)$a['id']) ?>"><?= icon('eye','icon icon-sm') ?></a></td>
</tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</div></div>

<div class="card" style="margin-top:18px;"><div class="card-head"><div><h2>Ejecuciones recientes</h2><p>Datos reales de la tabla executions.</p></div></div>
<div class="card-body" style="padding-top:12px;">
<?php if($executions===[]): ?><p class="muted">No hay ejecuciones registradas.</p><?php else: ?>
<div class="table-wrap"><table class="data"><thead><tr><th>Fecha</th><th>Automatización</th><th>Estado</th><th>Disparador</th><th>Por</th></tr></thead><tbody>
<?php foreach($executions as $e): ?><tr>
<td class="muted tiny nowrap"><?= e(format_datetime($e['created_at'])) ?></td>
<td><?= e($e['automation_name'] ?: ($e['title'] ?? '—')) ?></td>
<td><?= badge($e['status']) ?></td>
<td class="muted"><?= e($e['trigger_type'] ?: '—') ?></td>
<td class="muted"><?= e($e['user_name'] ?: 'Sistema') ?></td>
</tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</div></div>
