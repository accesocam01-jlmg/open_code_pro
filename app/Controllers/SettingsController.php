<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Settings;

final class SettingsController extends BaseController
{
    private const KEYS = [
        'platform_name',
        'platform_tagline',
        'default_project_type',
        'opencode_config_dir',
        'opencode_agents_dir',
        'opencode_commands_dir',
        'opencode_skills_dir',
        'github_token_env',
        'timezone',
        'theme_default',
    ];

    public function index(): void
    {
        $settings = [];
        foreach (self::KEYS as $key) {
            $settings[$key] = (string) setting($key, $this->defaultFor($key));
        }

        $this->render('settings/index', [
            'title' => 'Configuración · ' . config('app.name'),
            'pageTitle' => 'Configuración',
            'pageSubtitle' => 'Parámetros de la plataforma e integración con OpenCode.',
            'settings' => $settings,
            'projectTypes' => ProjectController::types(),
            'timezones' => \DateTimeZone::listIdentifiers(),
        ]);
    }

    public function update(): void
    {
        verify_csrf();
        $timezones = \DateTimeZone::listIdentifiers();
        $types = ProjectController::types();

        $data = $this->validateOrRedirect(
            $_POST,
            [
                'platform_name' => 'required|max:120',
                'platform_tagline' => 'max:200',
                'default_project_type' => 'required|in:' . implode(',', array_keys($types)),
                'opencode_config_dir' => 'required|max:500',
                'opencode_agents_dir' => 'required|max:500',
                'opencode_commands_dir' => 'required|max:500',
                'opencode_skills_dir' => 'required|max:500',
                'github_token_env' => 'required|max:80',
                'timezone' => 'required|in:' . implode(',', $timezones),
                'theme_default' => 'required|in:dark,light',
            ],
            [
                'platform_name' => 'Nombre de la plataforma',
                'opencode_config_dir' => 'Directorio de configuración de OpenCode',
                'timezone' => 'Zona horaria',
            ],
            'settings',
            self::KEYS
        );

        foreach (self::KEYS as $key) {
            Settings::set($key, (string) ($data[$key] ?? ''));
        }
        Settings::flush();

        audit('settings_updated', 'settings', null, 'Configuración de plataforma actualizada');
        flash('success', 'Configuración guardada.');
        redirect('settings');
    }

    private function defaultFor(string $key): string
    {
        return match ($key) {
            'platform_name' => (string) config('app.name', 'OpenCode Enterprise'),
            'platform_tagline' => 'Plataforma profesional de desarrollo asistido por IA',
            'default_project_type' => 'php',
            'opencode_config_dir' => (string) config('opencode.config_dir'),
            'opencode_agents_dir' => (string) config('opencode.agents_dir'),
            'opencode_commands_dir' => (string) config('opencode.commands_dir'),
            'opencode_skills_dir' => (string) config('opencode.skills_dir'),
            'github_token_env' => (string) config('github.token_env'),
            'timezone' => (string) config('app.timezone'),
            'theme_default' => 'dark',
            default => '',
        };
    }
}
