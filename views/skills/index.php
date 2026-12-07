<?php $skills=$skills??[]; $pager=$pager??['page'=>1,'pages'=>1,'total'=>0,'from'=>0,'to'=>0]; $filters=$filters??['q'=>'','category'=>'','status'=>'']; $categories=$categories??[]; ?>
<div class="card">
  <div class="card-head">
    <div><h2>Skills</h2><p><?= e((string)$pager['total']) ?> skill(s). Compatibles con OpenCode (`skills/&lt;slug&gt;/SKILL.md`).</p></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <?php if (can('skills.manage')): ?>
      <form action="<?= url('skills/generate-all') ?>" method="post" data-confirm="¿Generar archivos SKILL.md para todas las skills?"><?= csrf_field() ?><button class="btn btn-secondary" type="submit"><?= icon('download','icon icon-sm') ?> Generar todas</button></form>
      <a class="btn btn-primary" href="<?= url('skills/create') ?>"><?= icon('plus','icon icon-sm') ?> Nueva skill</a>
      <?php endif; ?>
    </div>
  </div>
  <div class="card-body">
    <form class="filters" method="get" action="<?= url('skills') ?>">
      <div class="field grow"><label>Buscar</label><input class="input" type="search" name="q" value="<?= e($filters['q']) ?>"></div>
      <div class="field"><label>Categoría</label><select class="select" name="category"><option value="">Todas</option><?php foreach($categories as $c): ?><option value="<?= e($c) ?>" <?= $filters['category']===$c?'selected':'' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Estado</label><select class="select" name="status"><option value="">Todos</option><option value="active" <?= $filters['status']==='active'?'selected':'' ?>>Activo</option><option value="inactive" <?= $filters['status']==='inactive'?'selected':'' ?>>Inactivo</option></select></div>
      <button class="btn btn-secondary" type="submit">Filtrar</button>
    </form>
    <?php if($skills===[]): ?><div class="empty"><div class="empty-icon"><?= icon('layers') ?></div><h3>Sin skills</h3></div>
    <?php else: ?>
    <div class="table-wrap"><table class="data"><thead><tr><th>Skill</th><th>Categoría</th><th>Versión</th><th>Config</th><th>Estado</th><th></th></tr></thead><tbody>
      <?php foreach($skills as $s): ?><tr>
        <td><div class="table-title"><a href="<?= url('skills/'.(int)$s['id']) ?>"><?= e($s['name']) ?></a></div><div class="table-sub"><?= e(str_limit((string)($s['description']??''),90)) ?></div></td>
        <td class="muted"><?= e($s['category'] ?: '—') ?></td>
        <td class="muted mono tiny"><?= e($s['version'] ?: '—') ?></td>
        <td><?= !empty($s['config_path']) ? '<span class="badge badge-success">Generada</span>' : '<span class="badge badge-muted">Pendiente</span>' ?></td>
        <td><?= badge($s['status']) ?></td>
        <td class="table-actions"><a class="icon-btn" href="<?= url('skills/'.(int)$s['id']) ?>" aria-label="Ver"><?= icon('eye','icon icon-sm') ?></a><?php if(can('skills.manage')): ?><a class="icon-btn" href="<?= url('skills/'.(int)$s['id'].'/edit') ?>" aria-label="Editar"><?= icon('edit','icon icon-sm') ?></a><?php endif; ?></td>
      </tr><?php endforeach; ?>
    </tbody></table></div>
    <?php \App\Core\View::partial('partials/pagination',['pager'=>$pager]); endif; ?>

    <?php if(can('skills.manage')): ?>
    <div class="divider"></div>
    <details>
      <summary class="btn btn-secondary btn-sm" style="display:inline-flex;cursor:pointer">Importar skills (JSON)</summary>
      <form action="<?= url('skills/import') ?>" method="post" enctype="multipart/form-data" style="margin-top:12px" data-loading>
        <?= csrf_field() ?>
        <div class="field"><label>Archivo JSON</label><input class="input" type="file" name="json_file" accept=".json,application/json"></div>
        <div class="field"><label>O pega JSON</label><textarea class="textarea mono" name="json" rows="6" placeholder='{"name":"...","description":"...","instructions":"..."} o {"skills":[...]}'></textarea></div>
        <button class="btn btn-primary btn-sm" type="submit">Importar</button>
      </form>
    </details>
    <?php endif; ?>
  </div>
</div>
