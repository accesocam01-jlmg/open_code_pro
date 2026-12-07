<?php $mode=$mode??'create'; $automation=$automation??[]; $isEdit=$mode==='edit'; $action=$isEdit?url('automations/'.(int)$automation['id']):url('automations'); $val=static fn(string $k,string $d=''):string => (string) old($k,$automation[$k]??$d); ?>
<div class="card"><div class="card-head"><div><h2><?= $isEdit?'Editar automatización':'Nueva automatización' ?></h2><p>Define la tarea. La ejecución desde web registra evidencia; no ejecuta comandos arbitrarios del sistema por seguridad.</p></div></div>
<div class="card-body"><form action="<?= $action ?>" method="post" data-loading><?= csrf_field() ?>
<div class="form-grid">
  <div class="field"><label>Nombre <span class="req">*</span></label><input class="input" name="name" value="<?= e($val('name')) ?>" required maxlength="160"></div>
  <div class="field"><label>Programación (texto)</label><input class="input" name="schedule_text" value="<?= e($val('schedule_text')) ?>" placeholder="manual / diario 02:00 / cron ..." maxlength="120"></div>
  <div class="field full"><label>Descripción</label><textarea class="textarea" name="description" rows="3"><?= e($val('description')) ?></textarea></div>
  <div class="field full"><label>Comando / acción (referencia)</label><textarea class="textarea mono" name="command_text" rows="4" placeholder="Ej: php database/migrate.php (referencia; no se ejecuta automáticamente desde web)"><?= e($val('command_text')) ?></textarea></div>
  <div class="field"><label>Estado</label><select class="select" name="status"><?php foreach(['idle'=>'Inactiva/idle','success'=>'Última OK','failed'=>'Última fallida','disabled'=>'Deshabilitada'] as $v=>$l): ?><option value="<?= $v ?>" <?= $val('status','idle')===$v?'selected':'' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  <div class="field"><label>Habilitada</label><label class="checkbox" style="margin-top:10px"><input type="checkbox" name="enabled" value="1" <?= ((string)old('enabled',(string)($automation['enabled']??'1'))==='1')?'checked':'' ?>><span>Habilitada</span></label></div>
</div>
<div class="form-actions"><a class="btn btn-secondary" href="<?= url($isEdit?'automations/'.(int)$automation['id']:'automations') ?>">Cancelar</a><button class="btn btn-primary" type="submit">Guardar</button></div>
</form></div></div>
