<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Services\OpenCodeExporter;

final class TeamController extends BaseController
{
    public function index(): void
    {
        $q = query_str('q');
        $status = query_str('status');
        $page = max(1, query_int('page', 1));

        $where = ['1 = 1'];
        $params = [];
        if ($q !== '') {
            $where[] = '(t.name LIKE ? OR t.description LIKE ? OR t.objective LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like);
        }
        if (in_array($status, ['draft', 'active', 'paused', 'completed', 'archived'], true)) {
            $where[] = 't.status = ?';
            $params[] = $status;
        }
        $whereSql = implode(' AND ', $where);

        $total = (int) Database::value("SELECT COUNT(*) FROM agent_teams t WHERE {$whereSql}", $params);
        $pager = paginate_data($total, $page, 12);
        $rows = Database::fetchAll(
            "SELECT t.*, a.name AS leader_name,
                    (SELECT COUNT(*) FROM agent_team_members m WHERE m.team_id = t.id) AS member_count
             FROM agent_teams t LEFT JOIN agents a ON a.id = t.leader_agent_id
             WHERE {$whereSql}
             ORDER BY t.name ASC
             LIMIT {$pager['perPage']} OFFSET {$pager['offset']}",
            $params
        );

        $this->render('teams/index', [
            'title' => 'Equipos multiagente · ' . config('app.name'),
            'pageTitle' => 'Equipos multiagente',
            'pageSubtitle' => 'Equipos coordinados con líder, miembros y objetivo real.',
            'teams' => $rows,
            'pager' => $pager,
            'filters' => ['q' => $q, 'status' => $status],
        ]);
    }

    public function create(): void
    {
        $this->render('teams/form', [
            'title' => 'Nuevo equipo · ' . config('app.name'),
            'pageTitle' => 'Nuevo equipo multiagente',
            'pageSubtitle' => 'Define objetivo, líder y miembros.',
            'mode' => 'create',
            'team' => null,
            'agents' => $this->agentOptions(),
            'selectedMembers' => [],
            'memberRoles' => [],
        ]);
    }

    public function store(): void
    {
        verify_csrf();
        [$data, $memberIds, $memberRoles] = $this->validated();
        $data['slug'] = unique_slug('agent_teams', $data['name']);
        $data['created_by'] = $this->currentUserId();
        $data['created_at'] = gmdate('Y-m-d H:i:s');
        $data['updated_at'] = gmdate('Y-m-d H:i:s');
        $id = Database::insert('agent_teams', $data);
        $this->syncMembers($id, $memberIds, $memberRoles, (int) ($data['leader_agent_id'] ?? 0));

        $team = $this->findOrFail($id);
        $files = null;
        if (!empty($_POST['generate_files'])) {
            $files = $this->tryExport($team);
        }
        audit('team_created', 'agent_team', $id, 'Equipo creado: ' . $data['name'], ['files' => $files]);
        flash('success', 'Equipo creado.' . ($files ? ' Archivos OpenCode generados (' . count($files) . ').' : ''));
        redirect('teams/' . $id);
    }

    public function show(array $params): void
    {
        $team = $this->findOrFail($this->id($params));
        $members = $this->members((int) $team['id']);
        $tasks = Database::fetchAll(
            'SELECT * FROM tasks WHERE team_id = ? ORDER BY created_at DESC LIMIT 10',
            [(int) $team['id']]
        );
        $history = Database::fetchAll(
            "SELECT a.*, u.name AS user_name FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id
             WHERE a.entity_type = 'agent_team' AND a.entity_id = ? ORDER BY a.created_at DESC, a.id DESC LIMIT 10",
            [(int) $team['id']]
        );
        $this->render('teams/show', [
            'title' => $team['name'] . ' · ' . config('app.name'),
            'pageTitle' => $team['name'],
            'pageSubtitle' => 'Equipo multiagente',
            'breadcrumbs' => [['label' => 'Equipos', 'url' => url('teams')], ['label' => $team['name']]],
            'team' => $team,
            'members' => $members,
            'tasks' => $tasks,
            'history' => $history,
        ]);
    }

    public function edit(array $params): void
    {
        $team = $this->findOrFail($this->id($params));
        $members = $this->members((int) $team['id']);
        $selectedMembers = [];
        $memberRoles = [];
        foreach ($members as $m) {
            $selectedMembers[] = (int) $m['id'];
            $memberRoles[(int) $m['id']] = (string) ($m['role_in_team'] ?? '');
        }
        $this->render('teams/form', [
            'title' => 'Editar equipo · ' . config('app.name'),
            'pageTitle' => 'Editar equipo',
            'pageSubtitle' => $team['name'],
            'mode' => 'edit',
            'team' => $team,
            'agents' => $this->agentOptions(),
            'selectedMembers' => $selectedMembers,
            'memberRoles' => $memberRoles,
        ]);
    }

    public function update(array $params): void
    {
        verify_csrf();
        $id = $this->id($params);
        $team = $this->findOrFail($id);
        [$data, $memberIds, $memberRoles] = $this->validated($id);
        if ($data['name'] !== $team['name']) {
            $data['slug'] = unique_slug('agent_teams', $data['name'], $id);
        }
        $data['updated_at'] = gmdate('Y-m-d H:i:s');
        Database::update('agent_teams', $data, 'id = ?', [$id]);
        $this->syncMembers($id, $memberIds, $memberRoles, (int) ($data['leader_agent_id'] ?? 0));

        $team = $this->findOrFail($id);
        $files = null;
        if (!empty($_POST['generate_files'])) {
            $files = $this->tryExport($team);
        }
        audit('team_updated', 'agent_team', $id, 'Equipo actualizado: ' . $data['name'], ['files' => $files]);
        flash('success', 'Equipo actualizado.' . ($files ? ' Archivos OpenCode generados (' . count($files) . ').' : ''));
        redirect('teams/' . $id);
    }

    public function destroy(array $params): void
    {
        verify_csrf();
        $id = $this->id($params);
        $team = $this->findOrFail($id);
        Database::delete('agent_teams', 'id = ?', [$id]);
        audit('team_deleted', 'agent_team', $id, 'Equipo eliminado: ' . $team['name']);
        flash('success', 'Equipo eliminado.');
        redirect('teams');
    }

    public function generate(array $params): void
    {
        verify_csrf();
        $id = $this->id($params);
        $team = $this->findOrFail($id);
        $files = $this->tryExport($team);
        if ($files) {
            audit('team_generated', 'agent_team', $id, 'Archivos OpenCode generados: ' . $team['name'], ['files' => $files]);
            flash('success', 'Archivos OpenCode generados (' . count($files) . ').');
        }
        redirect('teams/' . $id);
    }

    /** @return array{0:array<string,mixed>,1:array<int>,2:array<int,string>} */
    private function validated(?int $ignoreId = null): array
    {
        $data = $this->validateOrRedirect(
            $_POST,
            [
                'name' => 'required|max:160',
                'description' => 'max:5000',
                'objective' => 'max:10000',
                'leader_agent_id' => 'max:20',
                'status' => 'required|in:draft,active,paused,completed,archived',
            ],
            ['name' => 'Nombre', 'status' => 'Estado'],
            $ignoreId ? 'teams/' . $ignoreId . '/edit' : 'teams/create',
            ['name', 'description', 'objective', 'leader_agent_id', 'status']
        );

        $leaderId = $data['leader_agent_id'] !== '' ? (int) $data['leader_agent_id'] : null;
        if ($leaderId) {
            $exists = Database::fetch('SELECT id FROM agents WHERE id = ?', [$leaderId]);
            if (!$exists) {
                flash_input($_POST);
                flash('danger', 'El líder seleccionado no existe.');
                redirect($ignoreId ? 'teams/' . $ignoreId . '/edit' : 'teams/create');
            }
        }

        $memberIds = $this->sanitizeIds($_POST['member_ids'] ?? []);
        $memberRoles = [];
        $rolesInput = $_POST['member_role'] ?? [];
        if (is_array($rolesInput)) {
            foreach ($rolesInput as $agentId => $role) {
                $agentId = (int) $agentId;
                if ($agentId > 0 && is_string($role)) {
                    $memberRoles[$agentId] = trim(mb_substr($role, 0, 120));
                }
            }
        }
        if ($leaderId && !in_array($leaderId, $memberIds, true)) {
            $memberIds[] = $leaderId;
            $memberRoles[$leaderId] = $memberRoles[$leaderId] ?? 'Líder';
        }

        return [[
            'name' => $data['name'],
            'description' => $data['description'] ?: null,
            'objective' => $data['objective'] ?: null,
            'leader_agent_id' => $leaderId,
            'status' => $data['status'],
        ], $memberIds, $memberRoles];
    }

    /** @return array<int> */
    private function sanitizeIds(mixed $value): array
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
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $rows = Database::fetchAll("SELECT id FROM agents WHERE id IN ({$ph})", $ids);
        return array_map(static fn (array $r): int => (int) $r['id'], $rows);
    }

    /** @param array<int> $memberIds @param array<int,string> $roles */
    private function syncMembers(int $teamId, array $memberIds, array $roles, int $leaderId): void
    {
        Database::delete('agent_team_members', 'team_id = ?', [$teamId]);
        $pos = 1;
        foreach ($memberIds as $agentId) {
            Database::insert('agent_team_members', [
                'team_id' => $teamId,
                'agent_id' => $agentId,
                'role_in_team' => $roles[$agentId] ?? ($agentId === $leaderId ? 'Líder' : null),
                'position' => $pos++,
            ]);
        }
    }

    private function tryExport(array $team): ?array
    {
        try {
            $members = $this->members((int) $team['id']);
            return OpenCodeExporter::exportTeam($team, $members);
        } catch (\Throwable $e) {
            flash('warning', 'Equipo guardado, pero no se pudieron generar archivos OpenCode: ' . $e->getMessage());
            return null;
        }
    }

    private function findOrFail(int $id): array
    {
        $row = Database::fetch(
            'SELECT t.*, a.name AS leader_name, a.slug AS leader_slug
             FROM agent_teams t LEFT JOIN agents a ON a.id = t.leader_agent_id WHERE t.id = ?',
            [$id]
        );
        if ($row === null) {
            abort(404, 'El equipo solicitado no existe.');
        }
        return $row;
    }

    private function members(int $teamId): array
    {
        return Database::fetchAll(
            'SELECT a.*, m.role_in_team, m.position
             FROM agent_team_members m JOIN agents a ON a.id = m.agent_id
             WHERE m.team_id = ? ORDER BY m.position ASC, a.name ASC',
            [$teamId]
        );
    }

    private function agentOptions(): array
    {
        return Database::fetchAll("SELECT id, name, specialty, status FROM agents ORDER BY status DESC, name ASC");
    }
}
