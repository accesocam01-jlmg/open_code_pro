<?php $skill=$skill??[]; $agents=$agents??[]; $tools=json_decode((string)($skill['required_tools']??''),true); ?>
<div class="section-grid grid-2-1">
  <article class="card"><div class="card-head"><div><h2><?= e($skill['name']) ?></h2><p>Skill OpenCode.</p></div><div style="display:flex;gap:8px;flex-wrap:wrap"><?= badge($skill['status']) ?><?php if(can('skills.manage')): ?><a class="btn btn-secondary btn-sm" href="<?= url('skills/'.(int)$skill['id'].'/edit') ?>"><?= icon('edit','icon icon-sm') ?> Editar</a><?php endif; ?></div></div>
  <div class="card-body">
    <div class="detail-grid">
      <div class="detail-item"><div class="label">Categoría</div><div class="value"><?= e($skill['category']?:'—') ?></div></div>
      <div class="detail-item"><div class="label">Versión</div><div class="value mono"><?= e($skill['version']?:'—') ?></div></div>
      <div class="detail-item"><div class="label">Compatibilidad</div><div class="value"><?= e($skill['compatibility']?:'—') ?></div></div>
      <div class="detail-item"><div class="label">Archivo</div><div class="value mono tiny"><?= e($skill['config_path']?:'No generado') ?></div></div>
      <div class="detail-item" style="grid-column:1/-1"><div class="label">Descripción</div><div class="value"><?= e($skill['description']?:'—') ?></div></div>
    </div>
    <div class="divider"></div>
    <div class="label">Instrucciones</div>
    <pre class="code-block" style="margin-top:10px;max-height:420px"><?= e((string)($skill['instructions']??'')) ?: '—' ?></pre>
    <div class="divider"></div>
    <div class="label">Herramientas requeridas</div>
    <pre class="code-block" style="margin-top:10px"><?= e($tools ? json_encode($tools, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) : '—') ?></pre>
    <?php if(can('skills.manage')): ?><div class="divider"></div><div style="display:flex;gap:10px;flex-wrap:wrap">
      <form action="<?= url('skills/'.(int)$skill['id'].'/generate') ?>" method="post"><?= csrf_field() ?><button class="btn btn-primary btn-sm" type="submit"><?= icon('download','icon icon-sm') ?> Generar SKILL.md</button></form>
      <a class="btn btn-secondary btn-sm" href="<?= url('skills/'.(int)$skill['id'].'/export') ?>"><?= icon('external','icon icon-sm') ?> Exportar JSON</a>
      <form action="<?= url('skills/'.(int)$skill['id'].'/delete') ?>" method="post" data-confirm="¿Eliminar esta skill?"><?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit"><?= icon('trash','icon icon-sm') ?> Eliminar</button></form>
    </div><?php endif; ?>
  </div></article>
  <article class="card"><div class="card-head"><div><h2>Agentes que la usan</h2></div></div><div class="card-body"><?php if($agents===[]): ?><p class="muted">Ningún agente asociado.</p><?php else: ?><div class="chip-row"><?php foreach($agents as $a): ?><a class="chip" href="<?= url('agents/'.(int)$a['id']) ?>"><?= e($a['name']) ?></a><?php endforeach; ?></div><?php endif; ?></div></article>
</div>
