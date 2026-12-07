<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Settings;

final class OpenCodeExporter
{
    public static function agentsDir(): string
    {
        return (string) (setting('opencode_agents_dir', config('opencode.agents_dir')) ?: config('opencode.agents_dir'));
    }

    public static function commandsDir(): string
    {
        return (string) (setting('opencode_commands_dir', config('opencode.commands_dir')) ?: config('opencode.commands_dir'));
    }

    public static function skillsDir(): string
    {
        return (string) (setting('opencode_skills_dir', config('opencode.skills_dir')) ?: config('opencode.skills_dir'));
    }

    public static function configFile(): string
    {
        return (string) (setting('opencode_config_file', config('opencode.config_file')) ?: config('opencode.config_file'));
    }

    /** @param array<string,mixed> $skill */
    public static function exportSkill(array $skill): string
    {
        $dir = self::skillsDir();
        $slug = (string) ($skill['slug'] ?? slugify((string) $skill['name']));
        $skillDir = $dir . '/' . $slug;
        self::ensureDir($skillDir);

        $frontmatter = [
            'name' => (string) ($skill['name'] ?? $slug),
            'description' => (string) ($skill['description'] ?? ''),
        ];
        $version = trim((string) ($skill['version'] ?? ''));
        if ($version !== '') $frontmatter['version'] = $version;
        $compat = trim((string) ($skill['compatibility'] ?? ''));
        if ($compat !== '') $frontmatter['compatibility'] = $compat;

        $body = trim((string) ($skill['instructions'] ?? ''));
        $content = self::yamlFrontmatter($frontmatter) . "\n" . ($body !== '' ? $body . "\n" : "");
        $file = $skillDir . '/SKILL.md';
        self::writeFile($file, $content);
        Database::update('skills', ['config_path' => $file, 'updated_at' => gmdate('Y-m-d H:i:s')], 'id = ?', [(int) $skill['id']]);
        return $file;
    }

    /** @param array<string,mixed> $command */
    public static function exportCommand(array $command): string
    {
        $dir = self::commandsDir();
        self::ensureDir($dir);
        $slug = (string) ($command['slug'] ?? slugify((string) $command['name']));
        $file = $dir . '/' . $slug . '.md';

        $frontmatter = [];
        $desc = trim((string) ($command['description'] ?? ''));
        if ($desc !== '') $frontmatter['description'] = $desc;
        $agentSlug = self::resolveAgentSlug($command['agent_id'] ?? null);
        if ($agentSlug !== null) $frontmatter['agent'] = $agentSlug;
        $model = self::resolveModel($command['model_id'] ?? null);
        if ($model !== null) $frontmatter['model'] = $model;
        if (!empty($command['subagent'])) $frontmatter['subtask'] = true;

        $body = trim((string) ($command['template'] ?? ''));
        $content = ($frontmatter !== [] ? self::yamlFrontmatter($frontmatter) . "\n" : '') . $body . "\n";
        self::writeFile($file, $content);
        Database::update('commands', ['config_path' => $file, 'updated_at' => gmdate('Y-m-d H:i:s')], 'id = ?', [(int) $command['id']]);
        return $file;
    }

    private static function resolveAgentSlug(mixed $agentId): ?string
    {
        $id = (int) $agentId;
        if ($id <= 0) return null;
        $row = Database::fetch('SELECT slug FROM agents WHERE id = ?', [$id]);
        return $row ? (string) $row['slug'] : null;
    }

    public static function exportMcpConfig(): string
    {
        $configFile = self::configFile();
        $dir = dirname($configFile);
        self::ensureDir($dir);

        $config = [];
        if (is_file($configFile)) {
            $raw = file_get_contents($configFile);
            $decoded = json_decode((string) $raw, true);
            if (is_array($decoded)) $config = $decoded;
        }
        if (!isset($config['mcp']) || !is_array($config['mcp'])) $config['mcp'] = [];
        if (!isset($config['mcp']['servers']) || !is_array($config['mcp']['servers'])) $config['mcp']['servers'] = [];

        $rows = Database::fetchAll('SELECT * FROM mcp_servers ORDER BY name ASC');
        foreach ($rows as $row) {
            $name = (string) $row['name'];
            $entry = [
                'type' => $row['transport'] === 'remote' ? 'remote' : 'local',
                'enabled' => (int) $row['enabled'] === 1,
            ];
            if ($entry['type'] === 'local') {
                $cmd = self::decodeJson($row['command'] ?? null);
                if (is_array($cmd)) $entry['command'] = array_values($cmd);
                $env = self::decodeJson($row['environment'] ?? null);
                if (is_array($env) && $env !== []) $entry['environment'] = $env;
            } else {
                $url = trim((string) ($row['url'] ?? ''));
                if ($url !== '') $entry['url'] = $url;
                $headers = self::decodeJson($row['headers'] ?? null);
                if (is_array($headers) && $headers !== []) $entry['headers'] = $headers;
                $env = self::decodeJson($row['environment'] ?? null);
                if (is_array($env) && $env !== []) $entry['environment'] = $env;
            }
            $config['mcp']['servers'][$name] = $entry;
            Database::update('mcp_servers', ['config_path' => $configFile, 'updated_at' => gmdate('Y-m-d H:i:s')], 'id = ?', [(int) $row['id']]);
        }

        // backup before write
        if (is_file($configFile)) {
            @copy($configFile, $configFile . '.bak-' . date('YmdHis'));
        }
        self::writeFile($configFile, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
        return $configFile;
    }

    /** @param array<string,mixed> $agent */
    public static function exportAgent(array $agent): string
    {
        $dir = self::agentsDir();
        self::ensureDir($dir);

        $slug = (string) ($agent['slug'] ?? slugify((string) $agent['name']));
        $file = $dir . '/' . $slug . '.md';

        $frontmatter = [];
        $frontmatter['description'] = (string) ($agent['description'] ?? '');
        $mode = (string) ($agent['mode'] ?? 'subagent');
        if (in_array($mode, ['primary', 'subagent', 'all'], true)) {
            $frontmatter['mode'] = $mode;
        }

        $model = self::resolveModel($agent['model_id'] ?? null);
        if ($model !== null) {
            $frontmatter['model'] = $model;
        }

        $tools = self::decodeJson($agent['tools'] ?? null);
        if (is_array($tools) && $tools !== []) {
            $frontmatter['tools'] = $tools;
        }

        $permissions = self::decodeJson($agent['permissions'] ?? null);
        if (is_array($permissions) && $permissions !== []) {
            $frontmatter['permission'] = $permissions;
        }

        $content = self::yamlFrontmatter($frontmatter);
        $content .= "\n" . trim((string) ($agent['system_prompt'] ?? '')) . "\n";

        self::writeFile($file, $content);

        Database::update('agents', [
            'config_path' => $file,
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ], 'id = ?', [(int) $agent['id']]);

        return $file;
    }

    /** @param array<string,mixed> $team */
    public static function exportTeam(array $team, array $members): array
    {
        $dir = self::agentsDir();
        self::ensureDir($dir);

        $slug = (string) ($team['slug'] ?? slugify((string) $team['name']));
        $file = $dir . '/team-' . $slug . '.md';

        $leader = null;
        foreach ($members as $member) {
            if ((int) ($member['id'] ?? 0) === (int) ($team['leader_agent_id'] ?? 0)) {
                $leader = $member;
                break;
            }
        }

        $memberLines = [];
        foreach ($members as $member) {
            $line = '- ' . $member['name'];
            $role = trim((string) ($member['role_in_team'] ?? ''));
            if ($role !== '') {
                $line .= ' — ' . $role;
            }
            $line .= ' (agent: ' . $member['slug'] . ')';
            $memberLines[] = $line;
        }

        $frontmatter = [
            'description' => (string) ($team['description'] ?? ('Equipo multiagente: ' . $team['name'])),
            'mode' => 'primary',
        ];
        if ($leader && !empty($leader['model_id'])) {
            $model = self::resolveModel($leader['model_id']);
            if ($model !== null) {
                $frontmatter['model'] = $model;
            }
        }

        $body = [];
        $body[] = '# ' . $team['name'];
        $body[] = '';
        if (!empty($team['objective'])) {
            $body[] = '## Objetivo';
            $body[] = (string) $team['objective'];
            $body[] = '';
        }
        $body[] = '## Miembros del equipo';
        $body[] = $memberLines !== [] ? implode("\n", $memberLines) : '- (sin miembros asignados)';
        $body[] = '';
        $body[] = '## Coordinación';
        $body[] = 'Actúa como líder del equipo. Delegá subtareas a los agentes miembros según su especialidad. Usa el mecanismo de subagentes de OpenCode para asignar trabajo; no simules resultados. Consolida entregables, revisa dependencias y reporta bloqueos con evidencia.';
        if ($leader) {
            $body[] = '';
            $body[] = 'Líder configurado: ' . $leader['name'] . ' (' . $leader['slug'] . ').';
        }

        $content = self::yamlFrontmatter($frontmatter) . "\n" . implode("\n", $body) . "\n";
        self::writeFile($file, $content);

        // Also export members as individual agents so the team references real files.
        $exported = [$file];
        foreach ($members as $member) {
            $exported[] = self::exportAgent($member);
        }

        return array_values(array_unique($exported));
    }

    private static function resolveModel(mixed $modelId): ?string
    {
        $id = (int) $modelId;
        if ($id <= 0) {
            return null;
        }
        $row = Database::fetch("SELECT provider, model_id FROM models WHERE id = ? AND status = 'active'", [$id]);
        if ($row === null) {
            return null;
        }
        $provider = trim((string) $row['provider']);
        $model = trim((string) $row['model_id']);
        if ($provider === '' || $model === '') {
            return null;
        }
        return $provider . '/' . $model;
    }

    /** @return mixed */
    private static function decodeJson(mixed $value): mixed
    {
        if (is_array($value)) {
            return $value;
        }
        if (!is_string($value) || trim($value) === '') {
            return null;
        }
        $decoded = json_decode($value, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : null;
    }

    /** @param array<string,mixed> $data */
    private static function yamlFrontmatter(array $data): string
    {
        $lines = ['---'];
        foreach ($data as $key => $value) {
            $lines[] = self::yamlLine((string) $key, $value, 0);
        }
        $lines[] = '---';
        return implode("\n", $lines);
    }

    private static function yamlLine(string $key, mixed $value, int $indent): string
    {
        $pad = str_repeat('  ', $indent);
        if (is_array($value)) {
            if (self::isAssoc($value)) {
                $lines = [$pad . $key . ':'];
                foreach ($value as $k => $v) {
                    if (is_array($v)) {
                        $lines[] = self::yamlLine((string) $k, $v, $indent + 1);
                    } else {
                        $lines[] = $pad . '  ' . $k . ': ' . self::yamlScalar($v);
                    }
                }
                return implode("\n", $lines);
            }
            $lines = [$pad . $key . ':'];
            foreach ($value as $item) {
                $lines[] = $pad . '  - ' . self::yamlScalar($item);
            }
            return implode("\n", $lines);
        }
        return $pad . $key . ': ' . self::yamlScalar($value);
    }

    private static function yamlScalar(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        $string = (string) $value;
        if ($string === '' || preg_match('/[:#\n\r\t"\'\[\]{},&*?|>@`]/', $string) || preg_match('/^\s|\s$/', $string)) {
            return '"' . str_replace(['\\', '"', "\n", "\r"], ['\\\\', '\\"', '\\n', ''], $string) . '"';
        }
        return $string;
    }

    /** @param array<mixed> $value */
    private static function isAssoc(array $value): bool
    {
        $i = 0;
        foreach (array_keys($value) as $k) {
            if ($k !== $i) {
                return true;
            }
            $i++;
        }
        return false;
    }

    private static function ensureDir(string $dir): void
    {
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('No se pudo crear el directorio: ' . $dir);
        }
        if (!is_writable($dir)) {
            throw new \RuntimeException('El directorio no es escribible: ' . $dir);
        }
    }

    private static function writeFile(string $file, string $content): void
    {
        $tmp = $file . '.tmp';
        if (@file_put_contents($tmp, $content, LOCK_EX) === false) {
            throw new \RuntimeException('No se pudo escribir: ' . $file);
        }
        @chmod($tmp, 0664);
        if (!@rename($tmp, $file)) {
            @unlink($tmp);
            throw new \RuntimeException('No se pudo mover el archivo: ' . $file);
        }
    }
}
