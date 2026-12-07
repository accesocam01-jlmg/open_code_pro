<?php
$mode = $mode ?? 'create';
$project = $project ?? [];
$types = $types ?? [];
$statuses = $statuses ?? [];
$isEdit = $mode === 'edit';
$action = $isEdit ? url('projects/' . (int) $project['id']) : url('projects');
$val = static fn (string $key, string $default = ''): string => (string) old($key, $project[$key] ?? $default);
?>

<div class="card">
    <div class="card-head">
        <div>
            <h2><?= $isEdit ? 'Datos del proyecto' : 'Registrar proyecto' ?></h2>
            <p>Define el contexto técnico para que los agentes y equipos trabajen con información real.</p>
        </div>
    </div>
    <div class="card-body">
        <form action="<?= $action ?>" method="post" data-loading>
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="field <?= has_error('name') ? 'has-error' : '' ?>">
                    <label for="name">Nombre <span class="req">*</span></label>
                    <input class="input" type="text" id="name" name="name" value="<?= e($val('name')) ?>" required maxlength="160" placeholder="Ej. ERP Oxfordshire">
                    <?php if (has_error('name')): ?><div class="error-text"><?= e(error('name')) ?></div><?php endif; ?>
                </div>

                <div class="field <?= has_error('project_type') ? 'has-error' : '' ?>">
                    <label for="project_type">Tipo <span class="req">*</span></label>
                    <select class="select" id="project_type" name="project_type" required>
                        <?php foreach ($types as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $val('project_type', 'php') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (has_error('project_type')): ?><div class="error-text"><?= e(error('project_type')) ?></div><?php endif; ?>
                </div>

                <div class="field full <?= has_error('description') ? 'has-error' : '' ?>">
                    <label for="description">Descripción</label>
                    <textarea class="textarea" id="description" name="description" rows="3" maxlength="5000" placeholder="Objetivo, alcance y contexto del proyecto"><?= e($val('description')) ?></textarea>
                    <?php if (has_error('description')): ?><div class="error-text"><?= e(error('description')) ?></div><?php endif; ?>
                </div>

                <div class="field <?= has_error('technologies') ? 'has-error' : '' ?>">
                    <label for="technologies">Tecnologías</label>
                    <input class="input" type="text" id="technologies" name="technologies" value="<?= e($val('technologies')) ?>" maxlength="500" placeholder="PHP, MySQL, JavaScript">
                    <div class="help">Separadas por comas.</div>
                </div>

                <div class="field <?= has_error('framework') ? 'has-error' : '' ?>">
                    <label for="framework">Framework</label>
                    <input class="input" type="text" id="framework" name="framework" value="<?= e($val('framework')) ?>" maxlength="120" placeholder="Laravel, FastAPI, ninguno…">
                </div>

                <div class="field <?= has_error('database_engine') ? 'has-error' : '' ?>">
                    <label for="database_engine">Base de datos</label>
                    <input class="input" type="text" id="database_engine" name="database_engine" value="<?= e($val('database_engine')) ?>" maxlength="80" placeholder="MariaDB, MySQL, PostgreSQL…">
                </div>

                <div class="field <?= has_error('status') ? 'has-error' : '' ?>">
                    <label for="status">Estado <span class="req">*</span></label>
                    <select class="select" id="status" name="status" required>
                        <?php foreach ($statuses as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $val('status', 'planning') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field <?= has_error('git_repository') ? 'has-error' : '' ?>">
                    <label for="git_repository">Repositorio Git</label>
                    <input class="input" type="text" id="git_repository" name="git_repository" value="<?= e($val('git_repository')) ?>" maxlength="500" placeholder="https://github.com/org/repo">
                </div>

                <div class="field <?= has_error('local_path') ? 'has-error' : '' ?>">
                    <label for="local_path">Ruta local</label>
                    <input class="input" type="text" id="local_path" name="local_path" value="<?= e($val('local_path')) ?>" maxlength="500" placeholder="/home/oxylab/Documentos/Proyecto predeterminado/mi-proyecto">
                    <div class="help">Ruta en el servidor. Se usa como referencia, no se ejecuta automáticamente.</div>
                </div>

                <div class="field full <?= has_error('documentation') ? 'has-error' : '' ?>">
                    <label for="documentation">Documentación / notas</label>
                    <textarea class="textarea" id="documentation" name="documentation" rows="8" maxlength="20000" placeholder="Notas técnicas, decisiones, módulos, pendientes…"><?= e($val('documentation')) ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <a class="btn btn-secondary" href="<?= url($isEdit ? 'projects/' . (int) $project['id'] : 'projects') ?>">Cancelar</a>
                <button type="submit" class="btn btn-primary" data-loading-label="Guardando…"><?= $isEdit ? 'Guardar cambios' : 'Crear proyecto' ?></button>
            </div>
        </form>
    </div>
</div>
