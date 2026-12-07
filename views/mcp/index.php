<?php $servers=$servers??[]; $filters=$filters??['q'=>'','status'=>'']; ?>
<div class="card">
  <div class="card-head"><div><h2>Servidores MCP</h2><p>Registro y exportación a <span class="mono">opencode.json</span> (<span class="mono">mcp.servers</span>). No se ejecutan servidores desconocidos sin revisión.</p></div>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <?php if(can('mcp.manage')): ?><form action="<?= url('mcp/generate-config') ?>" method="post" data-confirm="¿Exportar la configuración MCP a opencode.json? Se hará respaldo del archivo actual."><?= csrf_field() ?><button class="btn btn-secondary" type="submit"><?= icon('download','icon icon-sm') ?> Exportar config</button></form><a class="btn btn-primary" href="<?= url('mcp/create') ?>"><?= icon('plus','icon icon-sm') ?> Nuevo MCP</a><?php endif; ?>
  </div></div>
  <div class="card-body">
    <div class="alert alert-warning" style="margin-bottom:14px"><?= icon('alert') ?><div>Los secretos deben ir como variables de entorno/referencias (<span class="mono">{env:VAR}</span>), nunca en texto plano. Revisa seguridad antes de habilitar un servidor nuevo.</div></div>
    <form class="filters" method="get" action="<?= url('mcp') ?>">
      <div class="field grow"><label>Buscar</label><input class="input" type="search" name="q" value="<?= e($filters['q']) ?>"></div>
      <div class="field"><label>Estado</label><select class="select" name="status"><option value="">Todos</option><?php foreach(['unconfigured','configured','connected','error','disabled'] as $s): ?><option value="<?= $s ?>" <?= $filters['status']===$s?'selected':'' ?>><?= e(status_meta($s)['label']) ?></option><?php endforeach; ?></select></div>
      <button class="btn btn-secondary" type="submit">Filtrar</button>
    </form>
    <?php if($servers===[]): ?><div class="empty"><div class="empty-icon"><?= icon('server') ?></div><h3>Sin servidores MCP</h3></div><?php else: ?>
    <div class="table-wrap"><table class="data"><thead><tr><th>Servidor</th><th>Transporte</th><th>Habilitado</th><th>Estado</th><th>Última verificación</th><th></th></tr></thead><tbody>
      <?php foreach($servers as $s): ?><tr>
        <td><div class="table-title"><a href="<?= url('mcp/'.(int)$s['id']) ?>"><?= e($s['name']) ?></a></div><div class="table-sub"><?= e(str_limit((string)($s['description']??''),80)) ?></div></td>
        <td class="muted"><?= e($s['transport']) ?></td>
        <td><?= ((int)$s['enabled']===1)?'<span class="badge badge-success">Sí</span>':'<span class="badge badge-muted">No</span>' ?></td>
        <td><?= badge($s['status']) ?></td>
        <td class="muted tiny nowrap"><?= e($s['last_checked_at']?format_datetime($s['last_checked_at']):'—') ?></td>
        <td class="table-actions"><a class="icon-btn" href="<?= url('mcp/'.(int)$s['id']) ?>"><?= icon('eye','icon icon-sm') ?></a></td>
      </tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
  </div>
</div>
