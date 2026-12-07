<?php $mode=$mode??'create'; $skill=$skill??[]; $categories=$categories??[]; $isEdit=$mode==='edit'; $action=$isEdit?url('skills/'.(int)$skill['id']):url('skills'); $val=static fn(string $k,string $d=''):string => (string) old($k,$skill[$k]??$d); $toolsVal=(string)old('required_tools_json',$skill['required_tools']??''); ?>
<div class="card"><div class="card-head"><div><h2><?= $isEdit?'Editar skill':'Nueva skill' ?></h2><p>Se exporta como <span class="mono">skills/&lt;slug&gt;/SKILL.md</span>.</p></div></div>
<div class="card-body"><form action="<?= $action ?>" method="post" data-loading><?= csrf_field() ?>
  <div class="form-grid">
    <div class="field"><label>Nombre <span class="req">*</span></label><input class="input" name="name" value="<?= e($val('name')) ?>" required maxlength="160"></div>
    <div class="field"><label>Categoría</label><input class="input" name="category" list="skill-cats" value="<?= e($val('category')) ?>" maxlength="80"><datalist id="skill-cats"><?php foreach($categories as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist></div>
    <div class="field full"><label>Descripción</label><textarea class="textarea" name="description" rows="2" maxlength="500"><?= e($val('description')) ?></textarea></div>
    <div class="field"><label>Versión</label><input class="input" name="version" value="<?= e($val('version','1.0.0')) ?>" maxlength="40"></div>
    <div class="field"><label>Compatibilidad</label><input class="input" name="compatibility" value="<?= e($val('compatibility','OpenCode V2')) ?>" maxlength="255"></div>
    <div class="field"><label>Estado</label><select class="select" name="status"><option value="active" <?= $val('status','active')==='active'?'selected':'' ?>>Activo</option><option value="inactive" <?= $val('status')==='inactive'?'selected':'' ?>>Inactivo</option></select></div>
    <div class="field"><label>Exportación</label><label class="checkbox" style="margin-top:10px"><input type="checkbox" name="generate_file" value="1" <?= old('generate_file')?'checked':'' ?>><span>Generar SKILL.md al guardar</span></label></div>
    <div class="field full"><label>Instrucciones (Markdown)</label><textarea class="textarea mono" name="instructions" rows="14" style="font-size:12px"><?= e($val('instructions')) ?></textarea></div>
    <div class="field full"><label>Herramientas requeridas (JSON)</label><textarea class="textarea mono" name="required_tools_json" rows="4" placeholder='["shell","read","edit"]'><?= e($toolsVal) ?></textarea></div>
  </div>
  <div class="form-actions"><a class="btn btn-secondary" href="<?= url($isEdit?'skills/'.(int)$skill['id']:'skills') ?>">Cancelar</a><button class="btn btn-primary" type="submit">Guardar</button></div>
</form></div></div>
