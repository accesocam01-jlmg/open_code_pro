<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;

final class ModuleController extends BaseController
{
    public function agents(): void
    {
        $this->listing('agents');
    }

    public function agent(array $params): void
    {
        $this->detail('agents', $this->id($params));
    }

    public function teams(): void
    {
        $this->listing('teams');
    }

    public function team(array $params): void
    {
        $this->detail('teams', $this->id($params));
    }

    public function repositories(): void
    {
        $this->listing('repositories');
    }

    public function repository(array $params): void
    {
        $this->detail('repositories', $this->id($params));
    }

    public function skills(): void
    {
        $this->listing('skills');
    }

    public function skill(array $params): void
    {
        $this->detail('skills', $this->id($params));
    }

    public function commands(): void
    {
        $this->listing('commands');
    }

    public function command(array $params): void
    {
        $this->detail('commands', $this->id($params));
    }

    public function mcp(): void
    {
        $this->listing('mcp');
    }

    public function mcpServer(array $params): void
    {
        $this->detail('mcp', $this->id($params));
    }

    public function models(): void
    {
        $this->listing('models');
    }

    public function model(array $params): void
    {
        $this->detail('models', $this->id($params));
    }

    public function tools(): void
    {
        $this->render('modules/placeholder', [
            'title' => 'Herramientas · ' . config('app.name'),
            'pageTitle' => 'Herramientas',
            'pageSubtitle' => 'Catálogo de herramientas autorizadas para los agentes.',
            'phase' => 'Fase 2',
            'iconName' => 'wrench',
            'description' => 'Las herramientas se asociarán a agentes y a servidores MCP verificados. Las herramientas se declaran en las instrucciones del agente y en la configuración de OpenCode; esta plataforma no ejecuta binarios desconocidos.',
            'count' => null,
            'route' => 'tools',
        ]);
    }

    public function automations(): void
    {
        $this->render('modules/placeholder', [
            'title' => 'Automatizaciones · ' . config('app.name'),
            'pageTitle' => 'Automatizaciones',
            'pageSubtitle' => 'Tareas programadas y flujos de trabajo.',
            'phase' => 'Fase 7',
            'iconName' => 'zap',
            'description' => 'Las automatizaciones se apoyarán en ejecuciones reales registradas en la tabla executions y en tareas programadas del sistema. No se mostrará actividad simulada.',
            'count' => (int) Database::value('SELECT COUNT(*) FROM executions'),
            'countLabel' => 'ejecuciones registradas',
            'route' => 'automations',
        ]);
    }

    private function listing(string $key): void
    {
        $module = $this->modules()[$key];
        $q = query_str('q');
        $status = query_str('status');
        $page = max(1, query_int('page', 1));

        $where = ['1 = 1'];
        $params = [];
        if ($q !== '') {
            $parts = [];
            foreach ($module['search'] as $field) {
                $parts[] = $field . ' LIKE ?';
                $params[] = '%' . $q . '%';
            }
            $where[] = '(' . implode(' OR ', $parts) . ')';
        }
        if ($status !== '' && !empty($module['statusColumn'])) {
            $where[] = $module['statusColumn'] . ' = ?';
            $params[] = $status;
        }
        $whereSql = implode(' AND ', $where);

        $total = (int) Database::value(
            'SELECT COUNT(*) FROM ' . $module['from'] . ' WHERE ' . $whereSql,
            $params
        );
        $pager = paginate_data($total, $page, 12);
        $rows = Database::fetchAll(
            'SELECT ' . $module['select'] . ' FROM ' . $module['from'] .
            ' WHERE ' . $whereSql . ' ORDER BY ' . $module['order'] .
            " LIMIT {$pager['perPage']} OFFSET {$pager['offset']}",
            $params
        );

        $statuses = [];
        if (!empty($module['statusColumn'])) {
            $statusRows = Database::fetchAll(
                'SELECT DISTINCT ' . $module['statusColumn'] . ' AS s FROM ' . $module['from'] .
                ' WHERE ' . $module['statusColumn'] . " IS NOT NULL AND " . $module['statusColumn'] . " <> '' ORDER BY 1"
            );
            $statuses = array_map(static fn (array $r): string => (string) $r['s'], $statusRows);
        }

        $this->render('modules/list', [
            'title' => $module['title'] . ' · ' . config('app.name'),
            'pageTitle' => $module['title'],
            'pageSubtitle' => $module['subtitle'],
            'moduleKey' => $key,
            'module' => $module,
            'rows' => $rows,
            'statuses' => $statuses,
            'pager' => $pager,
            'filters' => ['q' => $q, 'status' => $status],
        ]);
    }

    private function detail(string $key, int $id): void
    {
        $module = $this->modules()[$key];
        $row = Database::fetch(
            'SELECT ' . $module['select'] . ' FROM ' . $module['from'] . ' WHERE t.id = ?',
            [$id]
        );
        if ($row === null) {
            abort(404, 'El registro solicitado no existe.');
        }

        $extra = [];
        if ($key === 'teams') {
            $extra['members'] = Database::fetchAll(
                'SELECT a.*, m.role_in_team FROM agent_team_members m
                 JOIN agents a ON a.id = m.agent_id WHERE m.team_id = ? ORDER BY m.position, a.name',
                [$id]
            );
        }

        $this->render('modules/detail', [
            'title' => ($row['name'] ?? $row['full_name'] ?? 'Detalle') . ' · ' . config('app.name'),
            'pageTitle' => (string) ($row['name'] ?? $row['full_name'] ?? 'Detalle'),
            'pageSubtitle' => $module['title'],
            'moduleKey' => $key,
            'module' => $module,
            'row' => $row,
            'extra' => $extra,
        ]);
    }

    /** @return array<string, array<string, mixed>> */
    private function modules(): array
    {
        return [
            'agents' => [
                'title' => 'Agentes IA',
                'subtitle' => 'Perfiles especializados, instrucciones, modelo y estado.',
                'phase' => 'Fase 2',
                'icon' => 'sparkles',
                'from' => '`agents` t LEFT JOIN `models` m ON m.id = t.model_id',
                'select' => "t.*, CONCAT(COALESCE(m.provider,''), CASE WHEN m.id IS NULL THEN '' ELSE '/' END, COALESCE(m.model_id,'')) AS model_name",
                'search' => ['t.name', 't.description', 't.specialty'],
                'statusColumn' => 't.status',
                'order' => 't.name ASC',
                'columns' => [
                    ['key' => 'name', 'label' => 'Agente', 'link' => true],
                    ['key' => 'specialty', 'label' => 'Especialidad'],
                    ['key' => 'mode', 'label' => 'Modo'],
                    ['key' => 'model_name', 'label' => 'Modelo'],
                    ['key' => 'status', 'label' => 'Estado', 'format' => 'badge'],
                ],
                'fields' => [
                    ['key' => 'description', 'label' => 'Descripción'],
                    ['key' => 'specialty', 'label' => 'Especialidad'],
                    ['key' => 'mode', 'label' => 'Modo'],
                    ['key' => 'status', 'label' => 'Estado', 'format' => 'badge'],
                    ['key' => 'model_name', 'label' => 'Modelo asignado'],
                    ['key' => 'system_prompt', 'label' => 'Instrucciones del agente', 'format' => 'pre'],
                    ['key' => 'permissions', 'label' => 'Permisos', 'format' => 'json'],
                    ['key' => 'skills', 'label' => 'Skills asociados', 'format' => 'json'],
                ],
            ],
            'teams' => [
                'title' => 'Equipos multiagente',
                'subtitle' => 'Coordinación de agentes por objetivo, líder y estado.',
                'phase' => 'Fase 2',
                'icon' => 'network',
                'from' => '`agent_teams` t LEFT JOIN `agents` l ON l.id = t.leader_agent_id',
                'select' => 't.*, l.name AS leader_name',
                'search' => ['t.name', 't.description', 't.objective'],
                'statusColumn' => 't.status',
                'order' => 't.name ASC',
                'columns' => [
                    ['key' => 'name', 'label' => 'Equipo', 'link' => true],
                    ['key' => 'leader_name', 'label' => 'Líder'],
                    ['key' => 'status', 'label' => 'Estado', 'format' => 'badge'],
                    ['key' => 'created_at', 'label' => 'Creado', 'format' => 'date'],
                ],
                'fields' => [
                    ['key' => 'description', 'label' => 'Descripción'],
                    ['key' => 'objective', 'label' => 'Objetivo', 'format' => 'pre'],
                    ['key' => 'leader_name', 'label' => 'Líder'],
                    ['key' => 'status', 'label' => 'Estado', 'format' => 'badge'],
                    ['key' => 'created_at', 'label' => 'Creado', 'format' => 'date'],
                ],
            ],
            'repositories' => [
                'title' => 'Repositorios GitHub',
                'subtitle' => 'Catálogo, licencia, compatibilidad y estado de análisis.',
                'phase' => 'Fase 3',
                'icon' => 'github',
                'from' => '`repositories` t',
                'select' => 't.*',
                'search' => ['t.full_name', 't.description', 't.category'],
                'statusColumn' => 't.status',
                'order' => 't.full_name ASC',
                'columns' => [
                    ['key' => 'full_name', 'label' => 'Repositorio', 'link' => true],
                    ['key' => 'language', 'label' => 'Lenguaje'],
                    ['key' => 'license', 'label' => 'Licencia'],
                    ['key' => 'compatibility', 'label' => 'Compatibilidad', 'format' => 'badge'],
                    ['key' => 'status', 'label' => 'Estado', 'format' => 'badge'],
                ],
                'fields' => [
                    ['key' => 'html_url', 'label' => 'URL', 'format' => 'link'],
                    ['key' => 'description', 'label' => 'Descripción'],
                    ['key' => 'license', 'label' => 'Licencia'],
                    ['key' => 'language', 'label' => 'Lenguaje principal'],
                    ['key' => 'stars', 'label' => 'Estrellas'],
                    ['key' => 'category', 'label' => 'Clasificación'],
                    ['key' => 'compatibility', 'label' => 'Compatibilidad', 'format' => 'badge'],
                    ['key' => 'risk_level', 'label' => 'Riesgo', 'format' => 'badge'],
                    ['key' => 'reusable_features', 'label' => 'Funcionalidades reutilizables', 'format' => 'pre'],
                    ['key' => 'adaptation_steps', 'label' => 'Pasos de adaptación', 'format' => 'pre'],
                    ['key' => 'status', 'label' => 'Estado', 'format' => 'badge'],
                    ['key' => 'last_synced_at', 'label' => 'Última sincronización', 'format' => 'date'],
                ],
            ],
            'skills' => [
                'title' => 'Skills',
                'subtitle' => 'Instrucciones reutilizables compatibles con OpenCode.',
                'phase' => 'Fase 4',
                'icon' => 'layers',
                'from' => '`skills` t',
                'select' => 't.*',
                'search' => ['t.name', 't.description', 't.category'],
                'statusColumn' => 't.status',
                'order' => 't.category ASC, t.name ASC',
                'columns' => [
                    ['key' => 'name', 'label' => 'Skill', 'link' => true],
                    ['key' => 'category', 'label' => 'Categoría'],
                    ['key' => 'version', 'label' => 'Versión'],
                    ['key' => 'status', 'label' => 'Estado', 'format' => 'badge'],
                ],
                'fields' => [
                    ['key' => 'description', 'label' => 'Descripción'],
                    ['key' => 'category', 'label' => 'Categoría'],
                    ['key' => 'version', 'label' => 'Versión'],
                    ['key' => 'compatibility', 'label' => 'Compatibilidad'],
                    ['key' => 'status', 'label' => 'Estado', 'format' => 'badge'],
                    ['key' => 'instructions', 'label' => 'Instrucciones', 'format' => 'pre'],
                ],
            ],
            'commands' => [
                'title' => 'Comandos',
                'subtitle' => 'Biblioteca de comandos reutilizables para OpenCode.',
                'phase' => 'Fase 4',
                'icon' => 'terminal',
                'from' => '`commands` t',
                'select' => 't.*',
                'search' => ['t.name', 't.description', 't.category'],
                'statusColumn' => 't.status',
                'order' => 't.category ASC, t.name ASC',
                'columns' => [
                    ['key' => 'name', 'label' => 'Comando', 'link' => true],
                    ['key' => 'category', 'label' => 'Categoría'],
                    ['key' => 'status', 'label' => 'Estado', 'format' => 'badge'],
                ],
                'fields' => [
                    ['key' => 'description', 'label' => 'Descripción'],
                    ['key' => 'category', 'label' => 'Categoría'],
                    ['key' => 'status', 'label' => 'Estado', 'format' => 'badge'],
                    ['key' => 'template', 'label' => 'Plantilla', 'format' => 'pre'],
                ],
            ],
            'mcp' => [
                'title' => 'Servidores MCP',
                'subtitle' => 'Conexiones MCP registradas y su estado real.',
                'phase' => 'Fase 5',
                'icon' => 'server',
                'from' => '`mcp_servers` t',
                'select' => 't.*',
                'search' => ['t.name'],
                'statusColumn' => 't.status',
                'order' => 't.name ASC',
                'columns' => [
                    ['key' => 'name', 'label' => 'Servidor', 'link' => true],
                    ['key' => 'transport', 'label' => 'Transporte'],
                    ['key' => 'status', 'label' => 'Estado', 'format' => 'badge'],
                ],
                'fields' => [
                    ['key' => 'transport', 'label' => 'Transporte'],
                    ['key' => 'url', 'label' => 'URL', 'format' => 'link'],
                    ['key' => 'command', 'label' => 'Comando', 'format' => 'json'],
                    ['key' => 'environment', 'label' => 'Variables de entorno (referencias)', 'format' => 'json'],
                    ['key' => 'status', 'label' => 'Estado', 'format' => 'badge'],
                    ['key' => 'last_error', 'label' => 'Último error', 'format' => 'pre'],
                ],
            ],
            'models' => [
                'title' => 'Modelos IA',
                'subtitle' => 'Proveedores y modelos disponibles para los agentes.',
                'phase' => 'Fase 2',
                'icon' => 'cpu',
                'from' => '`models` t',
                'select' => 't.*',
                'search' => ['t.display_name', 't.provider', 't.model_id'],
                'statusColumn' => 't.status',
                'order' => 't.provider ASC, t.model_id ASC',
                'columns' => [
                    ['key' => 'display_name', 'label' => 'Modelo', 'link' => true],
                    ['key' => 'provider', 'label' => 'Proveedor'],
                    ['key' => 'model_id', 'label' => 'ID'],
                    ['key' => 'status', 'label' => 'Estado', 'format' => 'badge'],
                ],
                'fields' => [
                    ['key' => 'provider', 'label' => 'Proveedor'],
                    ['key' => 'model_id', 'label' => 'ID del modelo'],
                    ['key' => 'display_name', 'label' => 'Nombre'],
                    ['key' => 'context_window', 'label' => 'Ventana de contexto'],
                    ['key' => 'status', 'label' => 'Estado', 'format' => 'badge'],
                ],
            ],
        ];
    }
}
