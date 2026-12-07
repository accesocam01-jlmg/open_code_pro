<?php $server=$server??[]; $agents=$agents??[]; $meta=$meta??[]; $cmd=json_decode((string)($server['command']??''),true); $env=json_decode((string)($server['environment']??''),true); $hdr=json_decode((string)($server['headers']??''),true); $tools=$meta['declared_tools']??null; ?>
<div class="section-grid grid-2-1">
  <article class="card"><div class="card-head"><div><h2><?= e($server['name']) ?></h2><p>Configuración MCP.</p></div><div style="display:flex;gap:8px;flex-wrap:wrap"><?= ((int)$server['enabled']===1)?'<span class="badge badge-success">Habilitado</span>':'<span class="badge badge-muted">Deshabilitado</span>' ?> <?= badge($server['status']) ?><?php if(can('mcp.manage')): ?><a class="btn btn-secondary btn-sm" href="<?= url('mcp/'.(int)$server['id'].'/edit') ?>"><?= icon('edit','icon icon-sm') ?> Editar</a><?php endif; ?></div></div>
  <div class="card-body">
    <div class="detail-grid">
      <div class="detail-item"><div class="label">Transporte</div><div class="value"><?= e($server['transport']) ?></div></div>
      <div class="detail-item"><div class="label">URL</div><div class="value mono tiny"><?= e($server['url']?:'—') ?></div></div>
      <div class="detail-item" style="grid-column:1/-1"><div class="label">Descripción</div><div class="value"><?= e($server['description']?:'—') ?></div></div>
      <div class="detail-item" style="grid-column:1/-1"><div class="label">Archivo config</div><div class="value mono tiny"><?= e($server['config_path']?:'—') ?></div></div>
    </div>
    <div class="divider"></div>
    <div class="label">Command</div><pre class="code-block" style="margin-top:8px"><?= e($cmd?json_encode($cmd,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES):'—') ?></pre>
    <div class="divider"></div>
    <div class="section-grid grid-2">
      <div><div class="label">Environment (referencias)</div><pre class="code-block" style="margin-top:8px"><?= e($env?json_encode($env,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES):'—') ?></pre></div>
      <div><div class="label">Headers</div><pre class="code-block" style="margin-top:8px"><?= e($hdr?json_encode($hdr,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES):'—') ?></pre></div>
    </div>
    <div class="divider"></div>
    <div class="label">Herramientas declaradas</div><pre class="code-block" style="margin-top:8px"><?= e($tools?json_encode($tools,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES):'—') ?></pre>
    <?php if(!empty($server['last_error'])): ?><div class="divider"></div><div class="label">Último error</div><pre class="code-block" style="margin-top:8px"><?= e((string)$server['last_error']) ?></pre><?php endif; ?>
    <?php if(can('mcp.manage')): ?><div class="divider"></div><div style="display:flex;gap:10px;flex-wrap:wrap">
      <form action="<?= url('mcp/'.(int)$server['id'].'/toggle') ?>" method="post"><?= csrf_field() ?><input type="hidden" name="generate_config" value="1"><button class="btn btn-secondary btn-sm" type="submit"><?= ((int)$server['enabled']===1)?'Deshabilitar':'Habilitar' ?></button></form>
      <form action="<?= url('mcp/'.(int)$server['id'].'/delete') ?>" method="post" data-confirm="¿Eliminar este servidor MCP?"><?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit">Eliminar</button></form>
    </div><?php endif; ?>
  </div></article>
  <article class="card"><div class="card-head"><div><h2>Agentes asociados</h2></div></div><div class="card-body"><?php if($agents===[]): ?><p class="muted">Sin agentes asociados.</p><?php else: ?><div class="chip-row"><?php foreach($agents as $a): ?><a class="chip" href="<?= url('agents/'.(int)$a['id']) ?>"><?= e($a['name']) ?></a><?php endforeach; ?></div><?php endif; ?><div class="divider"></div><p class="muted tiny">La asociación se usa para gobernanza interna. La disponibilidad real de herramientas MCP la controla OpenCode según <span class="mono">opencode.json</span> y permisos del agente.</p></div></article>
</div>
