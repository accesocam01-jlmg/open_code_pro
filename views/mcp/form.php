<?php $mode=$mode??'create'; $server=$server??[]; $agents=$agents??[]; $selectedAgents=array_map('intval',$selectedAgents??[]); $isEdit=$mode==='edit'; $action=$isEdit?url('mcp/'.(int)$server['id']):url('mcp'); $val=static fn(string $k,string $d=''):string => (string) old($k,$server[$k]??$d); $cmdVal=(string)old('command_json',$server['command']??''); $envVal=(string)old('environment_json',$server['environment']??''); $hdrVal=(string)old('headers_json',$server['headers']??''); $meta=json_decode((string)($server['metadata']??''),true); $toolsVal=(string)old('tools_json', isset($meta['declared_tools'])?json_encode($meta['declared_tools'],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES):''); $sel=array_map('intval',(array)old('agent_ids',$selectedAgents)); ?>
<div class="card"><div class="card-head"><div><h2><?= $isEdit?'Editar MCP':'Nuevo servidor MCP' ?></h2><p>La configuración se guarda en BD y puede exportarse a <span class="mono">opencode.json</span>.</p></div></div>
<div class="card-body">
<div class="alert alert-warning" style="margin-bottom:14px"><?= icon('alert') ?><div><strong>Seguridad:</strong> no pegues tokens/contraseñas reales. Usa referencias de entorno. No habilites servidores desconocidos sin revisión.</div></div>
<form action="<?= $action ?>" method="post" data-loading><?= csrf_field() ?>
<div class="form-grid">
  <div class="field"><label>Nombre <span class="req">*</span></label><input class="input mono" name="name" value="<?= e($val('name')) ?>" required maxlength="120" placeholder="github, mysql, filesystem..."></div>
  <div class="field"><label>Transporte</label><select class="select" name="transport"><option value="local" <?= $val('transport','local')==='local'?'selected':'' ?>>Local (command)</option><option value="remote" <?= $val('transport')==='remote'?'selected':'' ?>>Remote (URL)</option></select></div>
  <div class="field full"><label>Descripción</label><textarea class="textarea" name="description" rows="2"><?= e($val('description')) ?></textarea></div>
  <div class="field full"><label>Comando (JSON array, local)</label><textarea class="textarea mono" name="command_json" rows="3" placeholder='["npx","-y","@modelcontextprotocol/server-github"]'><?= e($cmdVal) ?></textarea></div>
  <div class="field full"><label>URL (remote)</label><input class="input mono" name="url" value="<?= e($val('url')) ?>" placeholder="https://..."></div>
  <div class="field"><label>Environment (JSON)</label><textarea class="textarea mono" name="environment_json" rows="5" placeholder='{"GITHUB_TOKEN":"{env:GITHUB_TOKEN}"}'><?= e($envVal) ?></textarea><div class="help">Usa referencias {env:VAR}.</div></div>
  <div class="field"><label>Headers (JSON, remote)</label><textarea class="textarea mono" name="headers_json" rows="5" placeholder='{"Authorization":"Bearer {env:API_TOKEN}"}'><?= e($hdrVal) ?></textarea></div>
  <div class="field"><label>Herramientas declaradas (JSON, opcional)</label><textarea class="textarea mono" name="tools_json" rows="5" placeholder='["search_repositories","get_file_contents"]'><?= e($toolsVal) ?></textarea><div class="help">Lista informativa (no se ejecuta probe automático).</div></div>
  <div class="field"><label>Estado</label><select class="select" name="status"><?php foreach(['unconfigured'=>'Sin configurar','configured'=>'Configurado','connected'=>'Conectado','error'=>'Error','disabled'=>'Deshabilitado'] as $v=>$l): ?><option value="<?= $v ?>" <?= $val('status','unconfigured')===$v?'selected':'' ?>><?= $l ?></option><?php endforeach; ?></select>
    <label class="checkbox" style="margin-top:10px"><input type="checkbox" name="enabled" value="1" <?= ((string)old('enabled',(string)($server['enabled']??'0'))==='1')?'checked':'' ?>><span>Habilitado para exportación</span></label>
    <label class="checkbox" style="margin-top:8px"><input type="checkbox" name="generate_config" value="1" <?= old('generate_config')?'checked':'' ?>><span>Exportar opencode.json al guardar</span></label>
  </div>
  <div class="field full"><label>Último error (opcional)</label><textarea class="textarea" name="last_error" rows="2"><?= e((string)old('last_error',$server['last_error']??'')) ?></textarea></div>
  <div class="field full"><label>Asociar a agentes</label><div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:8px;max-height:220px;overflow:auto;padding:10px;border:1px solid var(--border);border-radius:11px;background:var(--surface-2);">
    <?php foreach($agents as $a): $aid=(int)$a['id']; ?><label class="checkbox"><input type="checkbox" name="agent_ids[]" value="<?= $aid ?>" <?= in_array($aid,$sel,true)?'checked':'' ?>><span><?= e($a['name']) ?> <span class="muted tiny">(<?= e($a['specialty']?:'agente') ?>)</span></span></label><?php endforeach; ?>
    <?php if($agents===[]): ?><p class="muted">No hay agentes.</p><?php endif; ?>
  </div></div>
</div>
<div class="form-actions"><a class="btn btn-secondary" href="<?= url($isEdit?'mcp/'.(int)$server['id']:'mcp') ?>">Cancelar</a><button class="btn btn-primary" type="submit">Guardar</button></div>
</form></div></div>
