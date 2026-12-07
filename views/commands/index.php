<?php $commands=$commands??[]; $pager=$pager??['page'=>1,'pages'=>1,'total'=>0,'from'=>0,'to'=>0]; $filters=$filters??['q'=>'','category'=>'','status'=>'']; $categories=$categories??[]; ?>
<div class="card">
  <div class="card-head"><div><h2>Comandos</h2><p><?= e((string)$pager['total']) ?> comando(s). Se exportan como `commands/&lt;slug&gt;.md`.</p></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <?php if(can('commands.manage')): ?><form action="<?= url('commands/generate-all') ?>" method="post" data-confirm="¿Generar archivos .md para todos los comandos?"><?= csrf_field() ?><button class="btn btn-secondary" type="submit"><?= icon('download','icon icon-sm') ?> Generar todos</button></form><a class="btn btn-primary" href="<?= url('commands/create') ?>"><?= icon('plus','icon icon-sm') ?> Nuevo comando</a><?php endif; ?>
    </div>
  </div>
  <div class="card-body">
    <form class="filters" method="get" action="<?= url('commands') ?>">
      <div class="field grow"><label>Buscar</label><input class="input" type="search" name="q" value="<?= e($filters['q']) ?>"></div>
      <div class="field"><label>Categoría</label><select class="select" name="category"><option value="">Todas</option><?php foreach($categories as $c): ?><option value="<?= e($c) ?>" <?= $filters['category']===$c?'selected':'' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Estado</label><select class="select" name="status"><option value="">Todos</option><option value="active" <?= $filters['status']==='active'?'selected':'' ?>>Activo</option><option value="inactive" <?= $filters['status']==='inactive'?'selected':'' ?>>Inactivo</option></select></div>
      <button class="btn btn-secondary" type="submit">Filtrar</button>
    </form>
    <?php if($commands===[]): ?><div class="empty"><div class="empty-icon"><?= icon('terminal') ?></div><h3>Sin comandos</h3></div><?php else: ?>
    <div class="table-wrap"><table class="data"><thead><tr><th>Comando</th><th>Categoría</th><th>Agente</th><th>Config</th><th>Estado</th><th></th></tr></thead><tbody>
      <?php foreach($commands as $c): ?><tr>
        <td><div class="table-title"><a href="<?= url('commands/'.(int)$c['id']) ?>"><?= e($c['name']) ?></a></div><div class="table-sub"><?= e(str_limit((string)($c['description']??''),90)) ?></div></td>
        <td class="muted"><?= e($c['category']?:'—') ?></td>
        <td class="muted"><?= e($c['agent_name']?:'—') ?></td>
        <td><?= !empty($c['config_path']) ? '<span class="badge badge-success">Generado</span>' : '<span class="badge badge-muted">Pendiente</span>' ?></td>
        <td><?= badge($c['status']) ?></td>
        <td class="table-actions"><a class="icon-btn" href="<?= url('commands/'.(int)$c['id']) ?>" aria-label="Ver"><?= icon('eye','icon icon-sm') ?></a><?php if(can('commands.manage')): ?><a class="icon-btn" href="<?= url('commands/'.(int)$c['id'].'/edit') ?>" aria-label="Editar"><?= icon('edit','icon icon-sm') ?></a><?php endif; ?></td>
      </tr><?php endforeach; ?>
    </tbody></table></div>
    <?php \App\Core\View::partial('partials/pagination',['pager'=>$pager]); endif; ?>
  </div>
</div>
