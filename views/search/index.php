<?php
$q = $q ?? '';
$groups = $groups ?? [];
$total = $total ?? 0;
?>
<div class="card">
    <div class="card-head">
        <div>
            <h2>Resultados</h2>
            <p><?= $q === '' ? 'Escribe al menos 2 caracteres para buscar.' : e((string) $total) . ' resultado(s) para “' . e($q) . '”.' ?></p>
        </div>
    </div>
    <div class="card-body">
        <form class="filters" method="get" action="<?= url('search') ?>" role="search">
            <div class="field grow">
                <label for="search-q">Consulta</label>
                <input class="input" type="search" id="search-q" name="q" value="<?= e($q) ?>" placeholder="Buscar proyectos, agentes, repositorios, skills, comandos…" autofocus>
            </div>
            <button class="btn btn-primary" type="submit"><?= icon('search', 'icon icon-sm') ?> Buscar</button>
        </form>

        <?php if ($q === ''): ?>
            <div class="empty">
                <div class="empty-icon"><?= icon('search') ?></div>
                <h3>Búsqueda global</h3>
                <p>Busca en proyectos, agentes, equipos, repositorios, skills, comandos y usuarios.</p>
            </div>
        <?php elseif ($total === 0): ?>
            <div class="empty">
                <div class="empty-icon"><?= icon('search') ?></div>
                <h3>Sin resultados</h3>
                <p>No se encontraron coincidencias para “<?= e($q) ?>”.</p>
            </div>
        <?php else: ?>
            <div class="section-grid" style="gap:16px">
                <?php foreach ($groups as $group): ?>
                    <?php if (($group['items'] ?? []) === []) continue; ?>
                    <div>
                        <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">
                            <?= icon($group['icon'] ?? 'circle', 'icon icon-sm') ?>
                            <strong style="font-size:13px"><?= e($group['label']) ?></strong>
                            <span class="badge badge-muted"><?= count($group['items']) ?></span>
                        </div>
                        <div class="table-wrap">
                            <table class="data">
                                <tbody>
                                    <?php foreach ($group['items'] as $item): ?>
                                        <tr>
                                            <td>
                                                <div class="table-title"><a href="<?= e($item['url']) ?>"><?= e($item['title']) ?></a></div>
                                                <?php if (!empty($item['subtitle'])): ?><div class="table-sub"><?= e(str_limit((string) $item['subtitle'], 120)) ?></div><?php endif; ?>
                                            </td>
                                            <td class="table-actions">
                                                <a class="icon-btn" href="<?= e($item['url']) ?>" aria-label="Abrir"><?= icon('arrow-right', 'icon icon-sm') ?></a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
