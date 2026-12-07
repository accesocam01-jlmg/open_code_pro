<?php $command=$command??[]; ?>
<div class="section-grid grid-2-1">
  <article class="card"><div class="card-head"><div><h2><?= e($command['name']) ?></h2><p>Comando OpenCode.</p></div><div style="display:flex;gap:8px;flex-wrap:wrap"><?= badge($command['status']) ?><?php if(can('commands.manage')): ?><a class="btn btn-secondary btn-sm" href="<?= url('commands/'.(int)$command['id'].'/edit') ?>"><?= icon('edit','icon icon-sm') ?> Editar</a><?php endif; ?></div></div>
  <div class="card-body">
    <div class="detail-grid">
      <div class="detail-item"><div class="label">Categoría</div><div class="value"><?= e($command['category']?:'—') ?></div></div>
      <div class="detail-item"><div class="label">Agente</div><div class="value"><?= e($command['agent_name']?:'—') ?></div></div>
      <div class="detail-item"><div class="label">Modelo</div><div class="value"><?= e(!empty($command['model_name']) ? $command['model_name'].' ('.$command['model_provider'].'/'.$command['model_code'].')' : '—') ?></div></div>
      <div class="detail-item"><div class="label">Subtask</div><div class="value"><?= !empty($command['subagent']) ? 'Sí' : 'No' ?></div></div>
      <div class="detail-item" style="grid-column:1/-1"><div class="label">Descripción</div><div class="value"><?= e($command['description']?:'—') ?></div></div>
      <div class="detail-item" style="grid-column:1/-1"><div class="label">Archivo</div><div class="value mono tiny"><?= e($command['config_path']?:'No generado') ?></div></div>
    </div>
    <div class="divider"></div>
    <div class="label">Plantilla</div>
    <pre class="code-block" style="margin-top:10px;max-height:420px"><?= e((string)($command['template']??'')) ?></pre>
    <?php if(can('commands.manage')): ?><div class="divider"></div><div style="display:flex;gap:10px;flex-wrap:wrap">
      <form action="<?= url('commands/'.(int)$command['id'].'/generate') ?>" method="post"><?= csrf_field() ?><button class="btn btn-primary btn-sm" type="submit"><?= icon('download','icon icon-sm') ?> Generar archivo</button></form>
      <form action="<?= url('commands/'.(int)$command['id'].'/delete') ?>" method="post" data-confirm="¿Eliminar este comando?"><?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit"><?= icon('trash','icon icon-sm') ?> Eliminar</button></form>
    </div><?php endif; ?>
  </div></article>
  <article class="card"><div class="card-head"><div><h2>Uso</h2></div></div><div class="card-body"><p class="muted">Ejecuta el comando en OpenCode como <span class="mono"><?= e($command['name']) ?></span>. El texto de plantilla se envía como prompt; <span class="mono">$ARGUMENTS</span> se reemplaza por los argumentos del usuario.</p></div></article>
</div>
