<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Services\OpenCodeExporter;

final class AgentController extends BaseController
{
    public function index(): void
    {
        $q = query_str('q');
        $status = query_str('status');
        $mode = query_str('mode');
        $page = max(1, query_int('page', 1));

        $where = ['1 = 1'];
        $params = [];
        if ($q !== '') {
            $where[] = '(a.name LIKE ? OR a.description LIKE ? OR a.specialty LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like);
        }
        if (in_array($status, ['active', 'inactive'], true)) {
            $where[] = 'a.status = ?';
            $params[] = $status;
        }
        if (in_array($mode, ['primary', 'subagent', 'all'], true)) {
            $where[] = 'a.mode = ?';
            $params[] = $mode;
        }
        $whereSql = implode(' AND ', $where);

        $total = (int) Database::value("SELECT COUNT(*) FROM agents a WHERE {$whereSql}", $params);
        $pager = paginate_data($total, $page, 12);
        $rows = Database::fetchAll(
            "SELECT a.*, m.display_name AS model_name, m.provider AS model_provider, m.model_id AS model_code
             FROM agents a LEFT JOIN models m ON m.id = a.model_id
             WHERE {$whereSql}
             ORDER BY a.name ASC
             LIMIT {$pager['perPage']} OFFSET {$pager['offset']}",
            $params
        );

        $this->render('agents/index', [
            'title' => 'Agentes IA · ' . config('app.name'),
            'pageTitle' => 'Agentes IA',
            'pageSubtitle' => 'Perfiles especializados, instrucciones, modelo y configuración OpenCode.',
            'agents' => $rows,
            'pager' => $pager,
            'filters' => ['q' => $q, 'status' => $status, 'mode' => $mode],
        ]);
    }

    public function create(): void
    {
        $this->render('agents/form', [
            'title' => 'Nuevo agente · ' . config('app.name'),
            'pageTitle' => 'Nuevo agente IA',
            'pageSubtitle' => 'Define el perfil, instrucciones y permisos del agente.',
            'mode' => 'create',
            'agent' => null,
            'models' => $this->modelOptions(),
            'skills' => $this->skillOptions(),
            'selectedSkills' => [],
        ]);
    }

    public function store(): void
    {
        verify_csrf();
        [$data, $skillIds] = $this->validated();
        $data['slug'] = unique_slug('agents', $data['name']);
        $data['source'] = 'custom';
        $data['created_by'] = $this->currentUserId();
        $data['created_at'] = gmdate('Y-m-d H:i:s');
        $data['updated_at'] = gmdate('Y-m-d H:i:s');

        $id = Database::insert('agents', $data);
        $this->syncSkills($id, $skillIds);

        $agent = $this->findOrFail($id);
        $file = null;
        if (!empty($_POST['generate_file'])) {
            $file = $this->tryExport($agent);
        }

        audit('agent_created', 'agent', $id, 'Agente creado: ' . $data['name'], ['config_path' => $file]);
        flash('success', 'Agente creado.' . ($file ? ' Archivo OpenCode generado: ' . $file : ''));
        redirect('agents/' . $id);
    }

    public function show(array $params): void
    {
        $agent = $this->findOrFail($this->id($params));
        $skills = Database::fetchAll(
            'SELECT s.* FROM agent_skills ags JOIN skills s ON s.id = ags.skill_id WHERE ags.agent_id = ? ORDER BY s.name',
            [(int) $agent['id']]
        );
        $teams = Database::fetchAll(
            'SELECT t.*, atm.role_in_team FROM agent_team_members atm JOIN agent_teams t ON t.id = atm.team_id WHERE atm.agent_id = ? ORDER BY t.name',
            [(int) $agent['id']]
        );
        $projects = Database::fetchAll(
            'SELECT p.*, pa.role_in_project FROM project_agents pa JOIN projects p ON p.id = pa.project_id WHERE pa.agent_id = ? ORDER BY p.name',
            [(int) $agent['id']]
        );
        $history = Database::fetchAll(
            "SELECT a.*, u.name AS user_name FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id
             WHERE a.entity_type = 'agent' AND a.entity_id = ? ORDER BY a.created_at DESC, a.id DESC LIMIT 10",
            [(int) $agent['id']]
        );

        $this->render('agents/show', [
            'title' => $agent['name'] . ' · ' . config('app.name'),
            'pageTitle' => $agent['name'],
            'pageSubtitle' => $agent['specialty'] ?: 'Agente IA',
            'breadcrumbs' => [['label' => 'Agentes', 'url' => url('agents')], ['label' => $agent['name']]],
            'agent' => $agent,
            'skills' => $skills,
            'teams' => $teams,
            'projects' => $projects,
            'history' => $history,
        ]);
    }

    public function edit(array $params): void
    {
        $agent = $this->findOrFail($this->id($params));
        $selectedSkills = array_map(
            static fn (array $r): int => (int) $r['skill_id'],
            Database::fetchAll('SELECT skill_id FROM agent_skills WHERE agent_id = ?', [(int) $agent['id']])
        );
        $this->render('agents/form', [
            'title' => 'Editar agente · ' . config('app.name'),
            'pageTitle' => 'Editar agente',
            'pageSubtitle' => $agent['name'],
            'mode' => 'edit',
            'agent' => $agent,
            'models' => $this->modelOptions(),
            'skills' => $this->skillOptions(),
            'selectedSkills' => $selectedSkills,
        ]);
    }

    public function update(array $params): void
    {
        verify_csrf();
        $id = $this->id($params);
        $agent = $this->findOrFail($id);
        [$data, $skillIds] = $this->validated($id);

        if ($data['name'] !== $agent['name']) {
            $data['slug'] = unique_slug('agents', $data['name'], $id);
        }
        $data['updated_at'] = gmdate('Y-m-d H:i:s');
        Database::update('agents', $data, 'id = ?', [$id]);
        $this->syncSkills($id, $skillIds);

        $agent = $this->findOrFail($id);
        $file = null;
        if (!empty($_POST['generate_file'])) {
            $file = $this->tryExport($agent);
        }

        audit('agent_updated', 'agent', $id, 'Agente actualizado: ' . $data['name'], ['config_path' => $file]);
        flash('success', 'Agente actualizado.' . ($file ? ' Archivo OpenCode generado: ' . $file : ''));
        redirect('agents/' . $id);
    }

    public function destroy(array $params): void
    {
        verify_csrf();
        $id = $this->id($params);
        $agent = $this->findOrFail($id);
        Database::delete('agents', 'id = ?', [$id]);
        audit('agent_deleted', 'agent', $id, 'Agente eliminado: ' . $agent['name']);
        flash('success', 'Agente eliminado.');
        redirect('agents');
    }

    public function generate(array $params): void
    {
        verify_csrf();
        $id = $this->id($params);
        $agent = $this->findOrFail($id);
        $file = $this->tryExport($agent);
        if ($file) {
            audit('agent_generated', 'agent', $id, 'Archivo OpenCode generado: ' . $agent['name'], ['config_path' => $file]);
            flash('success', 'Archivo OpenCode generado: ' . $file);
        }
        redirect('agents/' . $id);
    }

    /** @return array{0:array<string,mixed>,1:array<int>} */
    private function validated(?int $ignoreId = null): array
    {
        $data = $this->validateOrRedirect(
            $_POST,
            [
                'name' => 'required|max:120',
                'description' => 'max:500',
                'specialty' => 'max:160',
                'mode' => 'required|in:primary,subagent,all',
                'model_id' => 'max:20',
                'status' => 'required|in:active,inactive',
                'system_prompt' => 'max:50000',
                'tools_json' => 'max:20000',
                'permissions_json' => 'max:20000',
            ],
            ['name' => 'Nombre', 'mode' => 'Modo', 'status' => 'Estado'],
            $ignoreId ? 'agents/' . $ignoreId . '/edit' : 'agents/create',
            ['name', 'description', 'specialty', 'mode', 'model_id', 'status', 'system_prompt', 'tools_json', 'permissions_json']
        );

        $modelId = $data['model_id'] !== '' ? (int) $data['model_id'] : null;
        if ($modelId) {
            $exists = Database::fetch('SELECT id FROM models WHERE id = ?', [$modelId]);
            if (!$exists) {
                flash_input($_POST);
                flash('danger', 'El modelo seleccionado no existe.');
                redirect($ignoreId ? 'agents/' . $ignoreId . '/edit' : 'agents/create');
            }
        }

        $tools = $this->decodeJsonField('tools_json', $data['tools_json'], $ignoreId);
        $permissions = $this->decodeJsonField('permissions_json', $data['permissions_json'], $ignoreId);
        $skillIds = $this->sanitizeSkillIds($_POST['skill_ids'] ?? []);

        return [[
            'name' => $data['name'],
            'description' => $data['description'] ?: null,
            'specialty' => $data['specialty'] ?: null,
            'mode' => $data['mode'],
            'model_id' => $modelId,
            'system_prompt' => $data['system_prompt'] ?: null,
            'permissions' => $permissions !== null ? json_encode($permissions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'tools' => $tools !== null ? json_encode($tools, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'skills' => $skillIds !== [] ? json_encode(array_values($skillIds)) : null,
            'status' => $data['status'],
        ], $skillIds];
    }

    private function decodeJsonField(string $field, string $value, ?int $ignoreId): mixed
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        $decoded = json_decode($value, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            flash_input($_POST);
            flash('danger', 'El campo ' . $field . ' debe ser JSON válido.');
            redirect($ignoreId ? 'agents/' . $ignoreId . '/edit' : 'agents/create');
        }
        return $decoded;
    }

    /** @return array<int> */
    private function sanitizeSkillIds(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }
        $ids = [];
        foreach ($value as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $ids[] = $id;
            }
        }
        $ids = array_values(array_unique($ids));
        if ($ids === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $rows = Database::fetchAll("SELECT id FROM skills WHERE id IN ({$placeholders})", $ids);
        return array_map(static fn (array $r): int => (int) $r['id'], $rows);
    }

    private function syncSkills(int $agentId, array $skillIds): void
    {
        Database::delete('agent_skills', 'agent_id = ?', [$agentId]);
        foreach ($skillIds as $skillId) {
            Database::insert('agent_skills', ['agent_id' => $agentId, 'skill_id' => $skillId]);
        }
    }

    private function tryExport(array $agent): ?string
    {
        try {
            return OpenCodeExporter::exportAgent($agent);
        } catch (\Throwable $e) {
            flash('warning', 'Agente guardado, pero no se pudo generar el archivo OpenCode: ' . $e->getMessage());
            return null;
        }
    }

    private function findOrFail(int $id): array
    {
        $row = Database::fetch(
            'SELECT a.*, m.display_name AS model_name, m.provider AS model_provider, m.model_id AS model_code
             FROM agents a LEFT JOIN models m ON m.id = a.model_id WHERE a.id = ?',
            [$id]
        );
        if ($row === null) {
            abort(404, 'El agente solicitado no existe.');
        }
        return $row;
    }

    private function modelOptions(): array
    {
        return Database::fetchAll("SELECT id, display_name, provider, model_id, status FROM models ORDER BY status DESC, provider ASC, display_name ASC");
    }

    private function skillOptions(): array
    {
        return Database::fetchAll("SELECT id, name, category, status FROM skills ORDER BY category ASC, name ASC");
    }
}
