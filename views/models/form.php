<?php
$mode = $mode ?? 'create';
$model = $model ?? [];
$isEdit = $mode === 'edit';
$action = $isEdit ? url('models/' . (int) $model['id']) : url('models');
$val = static fn (string $key, string $default = ''): string => (string) old($key, $model[$key] ?? $default);
?>
<div class="card" style="max-width:980px;">
    <div class="card-head">
        <div>
            <h2><?= $isEdit ? 'Editar modelo' : 'Nuevo modelo' ?></h2>
            <p>Define proveedor e identificador real del modelo. No se valida contra el proveedor sin credenciales; la ejecución depende de la configuración de OpenCode.</p>
        </div>
    </div>
    <div class="card-body">
        <form action="<?= $action ?>" method="post" data-loading>
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="field <?= has_error('provider') ? 'has-error' : '' ?>">
                    <label for="provider">Proveedor <span class="req">*</span></label>
                    <input class="input" id="provider" name="provider" value="<?= e($val('provider')) ?>" required maxlength="80" placeholder="openai, anthropic, google, opencode...">
                    <?php if (has_error('provider')): ?><div class="error-text"><?= e(error('provider')) ?></div><?php endif; ?>
                </div>
                <div class="field <?= has_error('model_id') ? 'has-error' : '' ?>">
                    <label for="model_id">ID del modelo <span class="req">*</span></label>
                    <input class="input mono" id="model_id" name="model_id" value="<?= e($val('model_id')) ?>" required maxlength="160" placeholder="gpt-5, claude-sonnet-4...">
                    <?php if (has_error('model_id')): ?><div class="error-text"><?= e(error('model_id')) ?></div><?php endif; ?>
                </div>
                <div class="field <?= has_error('display_name') ? 'has-error' : '' ?>">
                    <label for="display_name">Nombre visible <span class="req">*</span></label>
                    <input class="input" id="display_name" name="display_name" value="<?= e($val('display_name')) ?>" required maxlength="160">
                    <?php if (has_error('display_name')): ?><div class="error-text"><?= e(error('display_name')) ?></div><?php endif; ?>
                </div>
                <div class="field <?= has_error('context_window') ? 'has-error' : '' ?>">
                    <label for="context_window">Ventana de contexto (tokens)</label>
                    <input class="input" id="context_window" name="context_window" type="number" min="0" value="<?= e($val('context_window')) ?>">
                </div>
                <div class="field <?= has_error('input_cost') ? 'has-error' : '' ?>">
                    <label for="input_cost">Costo entrada (por 1M, opcional)</label>
                    <input class="input" id="input_cost" name="input_cost" type="number" step="0.0001" min="0" value="<?= e($val('input_cost')) ?>">
                </div>
                <div class="field <?= has_error('output_cost') ? 'has-error' : '' ?>">
                    <label for="output_cost">Costo salida (por 1M, opcional)</label>
                    <input class="input" id="output_cost" name="output_cost" type="number" step="0.0001" min="0" value="<?= e($val('output_cost')) ?>">
                </div>
                <div class="field">
                    <label for="status">Estado</label>
                    <select class="select" id="status" name="status">
                        <option value="active" <?= $val('status', 'active') === 'active' ? 'selected' : '' ?>>Activo</option>
                        <option value="inactive" <?= $val('status') === 'inactive' ? 'selected' : '' ?>>Inactivo</option>
                    </select>
                </div>
                <div class="field" style="justify-content:flex-end">
                    <label class="checkbox" style="margin-top:28px">
                        <input type="checkbox" name="is_default" value="1" <?= ((string) old('is_default', (string) ($model['is_default'] ?? '0')) === '1') ? 'checked' : '' ?>>
                        <span>Modelo por defecto</span>
                    </label>
                </div>
            </div>
            <div class="form-actions">
                <a class="btn btn-secondary" href="<?= url('models') ?>">Cancelar</a>
                <button type="submit" class="btn btn-primary" data-loading-label="Guardando…">Guardar modelo</button>
            </div>
        </form>
    </div>
</div>
