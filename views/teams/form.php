<?php
$mode = $mode ?? 'create';
$team = $team ?? [];
$agents = $agents ?? [];
$selectedMembers = array_map('intval', $selectedMembers ?? []);
$memberRoles = $memberRoles ?? [];
$isEdit = $mode === 'edit';
$action = $isEdit ? url('teams/' . (int) $team['id']) : url('teams');
$val = static fn (string $key, string $default = ''): string => (string) old($key, $team[$key] ?? $default);
$oldMembers = old('member_ids');
if (is_array($oldMembers)) { $selectedMembers = array_map('intval', $oldMembers); }
$oldRoles = old('member_role');
if (is_array($oldRoles)) { foreach ($oldRoles as $k=>$v) { $memberRoles[(int)$k] = is_string($v)?$v:''; } }
?>
<div class="card">
    <div class="card-head">
        <div>
            <h2><?= $isEdit ? 'Editar equipo' : 'Nuevo equipo multiagente' ?></h2>
            <p>El líder coordina y los miembros se exportan como agentes OpenCode reales. No se simula coordinación.</p>
        </div>
    </div>
    <div class="card-body">
        <form action="<?= $action ?>" method="post" data-loading>
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="field <?= has_error('name') ? 'has-error' : '' ?>">
                    <label for="name">Nombre <span class="req">*</span></label>
                    <input class="input" id="name" name="name" value="<?= e($val('name')) ?>" required maxlength="160">
                </div>
                <div class="field">
                    <label for="status">Estado</label>
                    <select class="select" id="status" name="status">
                        <?php foreach (['draft'=>'Borrador','active'=>'Activo','paused'=>'Pausado','completed'=>'Completado','archived'=>'Archivado'] as $v=>$l): ?>
                            <option value="<?= e($v) ?>" <?= $val('status','active')===$v?'selected':'' ?>><?= e($l) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field full">
                    <label for="description">Descripción</label>
                    <textarea class="textarea" id="description" name="description" rows="2"><?= e($val('description')) ?></textarea>
                </div>
                <div class="field full">
                    <label for="objective">Objetivo</label>
                    <textarea class="textarea" id="objective" name="objective" rows="4" placeholder="Qué debe lograr el equipo, entregables, criterios..."><?= e($val('objective')) ?></textarea>
                </div>
                <div class="field">
                    <label for="leader_agent_id">Agente líder</label>
                    <select class="select" id="leader_agent_id" name="leader_agent_id">
                        <option value="">Sin líder asignado</option>
                        <?php foreach ($agents as $a): ?>
                            <option value="<?= e((string)$a['id']) ?>" <?= (string)$val('leader_agent_id') === (string)$a['id'] ? 'selected' : '' ?>><?= e($a['name']) ?><?= $a['specialty'] ? ' — ' . e($a['specialty']) : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="help">El líder se incluirá automáticamente como miembro.</div>
                </div>
                <div class="field">
                    <label>Exportación OpenCode</label>
                    <label class="checkbox" style="margin-top:10px">
                        <input type="checkbox" name="generate_files" value="1" <?= old('generate_files') ? 'checked' : '' ?>>
                        <span>Generar archivos OpenCode al guardar (líder/equipo + miembros)</span>
                    </label>
                </div>

                <div class="field full">
                    <label>Miembros del equipo</label>
                    <div class="table-wrap" style="border:1px solid var(--border);border-radius:11px;">
                        <table class="data">
                            <thead><tr><th style="width:60px">Incluir</th><th>Agente</th><th>Rol en el equipo</th></tr></thead>
                            <tbody>
                                <?php foreach ($agents as $a): $aid=(int)$a['id']; $checked=in_array($aid,$selectedMembers,true); ?>
                                    <tr>
                                        <td><input type="checkbox" name="member_ids[]" value="<?= $aid ?>" <?= $checked?'checked':'' ?>></td>
                                        <td>
                                            <div class="table-title"><?= e($a['name']) ?></div>
                                            <div class="table-sub"><?= e($a['specialty'] ?? '—') ?> · <?= e($a['status']) ?></div>
                                        </td>
                                        <td><input class="input" type="text" name="member_role[<?= $aid ?>]" value="<?= e((string)($memberRoles[$aid] ?? '')) ?>" placeholder="Ej. Backend, QA, Líder..." maxlength="120"></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if ($agents === []): ?><tr><td colspan="3" class="muted">No hay agentes disponibles.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="form-actions">
                <a class="btn btn-secondary" href="<?= url($isEdit ? 'teams/' . (int) $team['id'] : 'teams') ?>">Cancelar</a>
                <button type="submit" class="btn btn-primary" data-loading-label="Guardando…"><?= $isEdit ? 'Guardar cambios' : 'Crear equipo' ?></button>
            </div>
        </form>
    </div>
</div>
