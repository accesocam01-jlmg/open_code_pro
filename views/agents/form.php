<?php
$mode = $mode ?? 'create';
$agent = $agent ?? [];
$models = $models ?? [];
$skills = $skills ?? [];
$selectedSkills = $selectedSkills ?? [];
$isEdit = $mode === 'edit';
$action = $isEdit ? url('agents/' . (int) $agent['id']) : url('agents');
$val = static fn (string $key, string $default = ''): string => (string) old($key, $agent[$key] ?? $default);
$selected = array_map('intval', (array) old('skill_ids', $selectedSkills));
$toolsVal = (string) old('tools_json', $agent['tools'] ?? '');
$permsVal = (string) old('permissions_json', $agent['permissions'] ?? '');
?>
<div class="card">
    <div class="card-head">
        <div>
            <h2><?= $isEdit ? 'Editar agente' : 'Nuevo agente IA' ?></h2>
            <p>El prompt, modelo, herramientas y permisos se guardan en BD y pueden exportarse a un archivo OpenCode compatible.</p>
        </div>
    </div>
    <div class="card-body">
        <form action="<?= $action ?>" method="post" data-loading>
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="field <?= has_error('name') ? 'has-error' : '' ?>">
                    <label for="name">Nombre <span class="req">*</span></label>
                    <input class="input" id="name" name="name" value="<?= e($val('name')) ?>" required maxlength="120">
                    <?php if (has_error('name')): ?><div class="error-text"><?= e(error('name')) ?></div><?php endif; ?>
                </div>
                <div class="field">
                    <label for="specialty">Especialidad</label>
                    <input class="input" id="specialty" name="specialty" value="<?= e($val('specialty')) ?>" maxlength="160" placeholder="PHP, MySQL, Seguridad...">
                </div>
                <div class="field full">
                    <label for="description">Descripción</label>
                    <textarea class="textarea" id="description" name="description" rows="2" maxlength="500"><?= e($val('description')) ?></textarea>
                </div>
                <div class="field">
                    <label for="mode">Modo OpenCode <span class="req">*</span></label>
                    <select class="select" id="mode" name="mode">
                        <?php foreach (['subagent' => 'Subagent (delegado)', 'primary' => 'Primary (principal)', 'all' => 'All'] as $v => $l): ?>
                            <option value="<?= e($v) ?>" <?= $val('mode', 'subagent') === $v ? 'selected' : '' ?>><?= e($l) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="model_id">Modelo</label>
                    <select class="select" id="model_id" name="model_id">
                        <option value="">Sin modelo asignado</option>
                        <?php foreach ($models as $m): ?>
                            <option value="<?= e((string) $m['id']) ?>" <?= (string) $val('model_id') === (string) $m['id'] ? 'selected' : '' ?>>
                                <?= e($m['display_name']) ?> (<?= e($m['provider']) ?>/<?= e($m['model_id']) ?>)<?= $m['status'] !== 'active' ? ' — inactivo' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="status">Estado</label>
                    <select class="select" id="status" name="status">
                        <option value="active" <?= $val('status', 'active') === 'active' ? 'selected' : '' ?>>Activo</option>
                        <option value="inactive" <?= $val('status') === 'inactive' ? 'selected' : '' ?>>Inactivo</option>
                    </select>
                </div>
                <div class="field">
                    <label>Exportación OpenCode</label>
                    <label class="checkbox" style="margin-top:10px">
                        <input type="checkbox" name="generate_file" value="1" <?= old('generate_file') ? 'checked' : '' ?>>
                        <span>Generar/actualizar archivo .md al guardar</span>
                    </label>
                    <div class="help">Se escribe en el directorio configurado de agentes OpenCode.</div>
                </div>

                <div class="field full">
                    <label for="system_prompt">Instrucciones del agente (system prompt)</label>
                    <textarea class="textarea mono" id="system_prompt" name="system_prompt" rows="12" maxlength="50000" style="font-size:12px"><?= e($val('system_prompt')) ?></textarea>
                </div>

                <div class="field">
                    <label for="tools_json">Herramientas (JSON)</label>
                    <textarea class="textarea mono" id="tools_json" name="tools_json" rows="7" placeholder='{"write": true, "edit": true, "bash": false}'><?= e($toolsVal) ?></textarea>
                    <div class="help">Objeto JSON de herramientas/permisos de tools OpenCode. Vacío = no incluir.</div>
                </div>
                <div class="field">
                    <label for="permissions_json">Permisos (JSON)</label>
                    <textarea class="textarea mono" id="permissions_json" name="permissions_json" rows="7" placeholder='{"edit": "ask", "bash": "ask"}'><?= e($permsVal) ?></textarea>
                    <div class="help">Objeto JSON para la clave <span class="mono">permission</span> de OpenCode. Vacío = no incluir.</div>
                </div>

                <div class="field full">
                    <label>Skills asociadas</label>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:8px;max-height:260px;overflow:auto;padding:10px;border:1px solid var(--border);border-radius:11px;background:var(--surface-2);">
                        <?php foreach ($skills as $s): ?>
                            <?php $sid = (int) $s['id']; $checked = in_array($sid, $selected, true); ?>
                            <label class="checkbox" style="align-items:flex-start">
                                <input type="checkbox" name="skill_ids[]" value="<?= $sid ?>" <?= $checked ? 'checked' : '' ?>>
                                <span>
                                    <span style="display:block;font-size:13px"><?= e($s['name']) ?></span>
                                    <span class="muted tiny"><?= e($s['category'] ?? '—') ?><?= $s['status'] !== 'active' ? ' · inactiva' : '' ?></span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                        <?php if ($skills === []): ?><p class="muted">No hay skills registradas.</p><?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <a class="btn btn-secondary" href="<?= url($isEdit ? 'agents/' . (int) $agent['id'] : 'agents') ?>">Cancelar</a>
                <button type="submit" class="btn btn-primary" data-loading-label="Guardando…"><?= $isEdit ? 'Guardar cambios' : 'Crear agente' ?></button>
            </div>
        </form>
    </div>
</div>
