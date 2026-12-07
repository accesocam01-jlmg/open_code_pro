<?php
$settings = $settings ?? [];
$projectTypes = $projectTypes ?? [];
$timezones = $timezones ?? [];
$val = static fn (string $key, string $default = ''): string => (string) old($key, $settings[$key] ?? $default);
?>
<div class="card" style="max-width:980px;">
    <div class="card-head">
        <div>
            <h2>Configuración de la plataforma</h2>
            <p>Estos valores controlan la identidad de la plataforma y las rutas de integración con OpenCode.</p>
        </div>
    </div>
    <div class="card-body">
        <form action="<?= url('settings') ?>" method="post" data-loading>
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="field <?= has_error('platform_name') ? 'has-error' : '' ?>">
                    <label for="platform_name">Nombre de la plataforma</label>
                    <input class="input" type="text" id="platform_name" name="platform_name" value="<?= e($val('platform_name')) ?>" required maxlength="120">
                    <?php if (has_error('platform_name')): ?><div class="error-text"><?= e(error('platform_name')) ?></div><?php endif; ?>
                </div>
                <div class="field <?= has_error('platform_tagline') ? 'has-error' : '' ?>">
                    <label for="platform_tagline">Descripción corta</label>
                    <input class="input" type="text" id="platform_tagline" name="platform_tagline" value="<?= e($val('platform_tagline')) ?>" maxlength="200">
                </div>
                <div class="field <?= has_error('default_project_type') ? 'has-error' : '' ?>">
                    <label for="default_project_type">Tipo de proyecto por defecto</label>
                    <select class="select" id="default_project_type" name="default_project_type">
                        <?php foreach ($projectTypes as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $val('default_project_type') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field <?= has_error('theme_default') ? 'has-error' : '' ?>">
                    <label for="theme_default">Tema por defecto</label>
                    <select class="select" id="theme_default" name="theme_default">
                        <option value="dark" <?= $val('theme_default', 'dark') === 'dark' ? 'selected' : '' ?>>Oscuro</option>
                        <option value="light" <?= $val('theme_default') === 'light' ? 'selected' : '' ?>>Claro</option>
                    </select>
                </div>
                <div class="field <?= has_error('timezone') ? 'has-error' : '' ?>">
                    <label for="timezone">Zona horaria</label>
                    <select class="select" id="timezone" name="timezone">
                        <?php foreach ($timezones as $tz): ?>
                            <option value="<?= e($tz) ?>" <?= $val('timezone') === $tz ? 'selected' : '' ?>><?= e($tz) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field <?= has_error('github_token_env') ? 'has-error' : '' ?>">
                    <label for="github_token_env">Variable de entorno para GitHub</label>
                    <input class="input mono" type="text" id="github_token_env" name="github_token_env" value="<?= e($val('github_token_env', 'GITHUB_TOKEN')) ?>" maxlength="80">
                    <div class="help">La plataforma lee el token desde el entorno; no lo almacena en base de datos.</div>
                </div>

                <div class="field full" style="margin-top:8px">
                    <h3 style="font-size:14px;margin-bottom:4px">Integración OpenCode</h3>
                    <p class="muted tiny">Rutas usadas para generar archivos compatibles con OpenCode V2.</p>
                </div>

                <div class="field <?= has_error('opencode_config_dir') ? 'has-error' : '' ?>">
                    <label for="opencode_config_dir">Directorio base de OpenCode</label>
                    <input class="input mono" type="text" id="opencode_config_dir" name="opencode_config_dir" value="<?= e($val('opencode_config_dir')) ?>" required maxlength="500">
                </div>
                <div class="field <?= has_error('opencode_agents_dir') ? 'has-error' : '' ?>">
                    <label for="opencode_agents_dir">Directorio de agentes</label>
                    <input class="input mono" type="text" id="opencode_agents_dir" name="opencode_agents_dir" value="<?= e($val('opencode_agents_dir')) ?>" required maxlength="500">
                </div>
                <div class="field <?= has_error('opencode_commands_dir') ? 'has-error' : '' ?>">
                    <label for="opencode_commands_dir">Directorio de comandos</label>
                    <input class="input mono" type="text" id="opencode_commands_dir" name="opencode_commands_dir" value="<?= e($val('opencode_commands_dir')) ?>" required maxlength="500">
                </div>
                <div class="field <?= has_error('opencode_skills_dir') ? 'has-error' : '' ?>">
                    <label for="opencode_skills_dir">Directorio de skills</label>
                    <input class="input mono" type="text" id="opencode_skills_dir" name="opencode_skills_dir" value="<?= e($val('opencode_skills_dir')) ?>" required maxlength="500">
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary" data-loading-label="Guardando…">Guardar configuración</button>
            </div>
        </form>
    </div>
</div>
