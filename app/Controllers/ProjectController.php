<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;

final class ProjectController extends BaseController
{
    public static function types(): array
    {
        return [
            'php' => 'PHP nativo',
            'laravel' => 'Laravel',
            'python' => 'Python',
            'django' => 'Django',
            'fastapi' => 'FastAPI',
            'html' => 'HTML / CSS / JavaScript',
            'javascript' => 'JavaScript / Node',
            'api' => 'API REST',
            'erp' => 'ERP',
            'crm' => 'CRM',
            'ecommerce' => 'E-commerce',
            'other' => 'Otro',
        ];
    }

    public static function statuses(): array
    {
        return [
            'planning' => 'Planeación',
            'active' => 'Activo',
            'paused' => 'Pausado',
            'completed' => 'Completado',
            'archived' => 'Archivado',
        ];
    }

    public function index(): void
    {
        $q = query_str('q');
        $type = query_str('type');
        $status = query_str('status');
        $page = max(1, query_int('page', 1));

        $where = ['1 = 1'];
        $params = [];
        if ($q !== '') {
            $where[] = '(p.name LIKE ? OR p.description LIKE ? OR p.technologies LIKE ?)';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }
        if (array_key_exists($type, self::types())) {
            $where[] = 'p.project_type = ?';
            $params[] = $type;
        }
        if (array_key_exists($status, self::statuses())) {
            $where[] = 'p.status = ?';
            $params[] = $status;
        }
        $whereSql = implode(' AND ', $where);

        $total = (int) Database::value("SELECT COUNT(*) FROM projects p WHERE {$whereSql}", $params);
        $pager = paginate_data($total, $page, 12);

        $projects = Database::fetchAll(
            "SELECT p.*, u.name AS owner_name,
                    (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id) AS task_count,
                    (SELECT COUNT(*) FROM project_agents pa WHERE pa.project_id = p.id) AS agent_count
             FROM projects p LEFT JOIN users u ON u.id = p.owner_id
             WHERE {$whereSql}
             ORDER BY p.updated_at DESC, p.id DESC
             LIMIT {$pager['perPage']} OFFSET {$pager['offset']}",
            $params
        );

        $this->render('projects/index', [
            'title' => 'Proyectos · ' . config('app.name'),
            'pageTitle' => 'Proyectos',
            'pageSubtitle' => 'Portafolio de sistemas, aplicaciones y APIs administrados por la plataforma.',
            'projects' => $projects,
            'types' => self::types(),
            'statuses' => self::statuses(),
            'pager' => $pager,
            'filters' => ['q' => $q, 'type' => $type, 'status' => $status],
        ]);
    }

    public function create(): void
    {
        $this->render('projects/form', [
            'title' => 'Nuevo proyecto · ' . config('app.name'),
            'pageTitle' => 'Nuevo proyecto',
            'pageSubtitle' => 'Registra el proyecto y su stack tecnológico.',
            'mode' => 'create',
            'project' => null,
            'types' => self::types(),
            'statuses' => self::statuses(),
        ]);
    }

    public function store(): void
    {
        verify_csrf();
        $types = self::types();
        $statuses = self::statuses();
        $data = $this->validateOrRedirect(
            $_POST,
            [
                'name' => 'required|max:160',
                'description' => 'max:5000',
                'project_type' => 'required|in:' . implode(',', array_keys($types)),
                'technologies' => 'max:500',
                'framework' => 'max:120',
                'database_engine' => 'max:80',
                'git_repository' => 'max:500',
                'local_path' => 'max:500',
                'status' => 'required|in:' . implode(',', array_keys($statuses)),
                'documentation' => 'max:20000',
            ],
            [
                'name' => 'Nombre',
                'project_type' => 'Tipo',
                'status' => 'Estado',
            ],
            'projects/create',
            ['name', 'description', 'project_type', 'technologies', 'framework', 'database_engine', 'git_repository', 'local_path', 'status', 'documentation']
        );

        $id = Database::insert('projects', [
            'name' => $data['name'],
            'slug' => unique_slug('projects', $data['name']),
            'description' => $data['description'] ?: null,
            'project_type' => $data['project_type'],
            'technologies' => $data['technologies'] ?: null,
            'framework' => $data['framework'] ?: null,
            'database_engine' => $data['database_engine'] ?: null,
            'git_repository' => $data['git_repository'] ?: null,
            'local_path' => $data['local_path'] ?: null,
            'status' => $data['status'],
            'documentation' => $data['documentation'] ?: null,
            'owner_id' => $this->currentUserId(),
            'created_at' => gmdate('Y-m-d H:i:s'),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);

        audit('project_created', 'project', $id, 'Proyecto creado: ' . $data['name']);
        flash('success', 'Proyecto creado correctamente.');
        redirect('projects/' . $id);
    }

    public function show(array $params): void
    {
        $project = $this->findOrFail($this->id($params));
        $agents = Database::fetchAll(
            'SELECT a.*, pa.role_in_project FROM project_agents pa
             JOIN agents a ON a.id = pa.agent_id
             WHERE pa.project_id = ? ORDER BY a.name',
            [(int) $project['id']]
        );
        $tasks = Database::fetchAll(
            'SELECT t.*, u.name AS assignee_name FROM tasks t
             LEFT JOIN users u ON u.id = t.assigned_to
             WHERE t.project_id = ? ORDER BY t.created_at DESC LIMIT 10',
            [(int) $project['id']]
        );
        $taskCounts = Database::fetchAll(
            'SELECT status, COUNT(*) AS total FROM tasks WHERE project_id = ? GROUP BY status',
            [(int) $project['id']]
        );
        $activity = Database::fetchAll(
            "SELECT a.*, u.name AS user_name FROM audit_logs a
             LEFT JOIN users u ON u.id = a.user_id
             WHERE a.entity_type = 'project' AND a.entity_id = ?
             ORDER BY a.created_at DESC, a.id DESC LIMIT 8",
            [(int) $project['id']]
        );
        try {
            $tasks = Database::fetchAll(
                'SELECT t.*, a.name AS agent_name FROM project_tasks t LEFT JOIN agents a ON a.id=t.assigned_agent_id WHERE t.project_id = ? ORDER BY (t.status="done") ASC, t.due_date IS NULL, t.due_date ASC, t.id DESC LIMIT 30',
                [(int) $project['id']]
            );
            $taskCounts = Database::fetch(
                "SELECT COUNT(*) AS total,
                        SUM(status='pending') AS pending,
                        SUM(status='in_progress') AS in_progress,
                        SUM(status='done') AS done
                 FROM project_tasks WHERE project_id=?",
                [(int) $project['id']]
            ) ?: ['total'=>0,'pending'=>0,'in_progress'=>0,'done'=>0];
        } catch (\Throwable $e) {
            $tasks = [];
            $taskCounts = ['total'=>0,'pending'=>0,'in_progress'=>0,'done'=>0];
        }
        $allAgents = Database::fetchAll('SELECT id,name,specialty,status FROM agents ORDER BY name ASC');
        $allSkills = Database::fetchAll('SELECT id,name,category,status FROM skills ORDER BY category,name ASC');
        $selectedAgents = array_map(static fn($r)=>(int)$r['id'], $agents);
        $projectSkills = Database::fetchAll('SELECT s.* FROM project_skills ps JOIN skills s ON s.id=ps.skill_id WHERE ps.project_id=? ORDER BY s.name', [(int)$project['id']]);
        $selectedSkills = array_map(static fn($r)=>(int)$r['id'], $projectSkills);

        $this->render('projects/show', [
            'title' => $project['name'] . ' · ' . config('app.name'),
            'pageTitle' => $project['name'],
            'pageSubtitle' => self::types()[$project['project_type']] ?? $project['project_type'],
            'breadcrumbs' => [['label' => 'Proyectos', 'url' => url('projects')], ['label' => $project['name']]],
            'project' => $project,
            'agents' => $agents,
            'tasks' => $tasks,
            'taskCounts' => $taskCounts,
            'activity' => $activity,
            'types' => self::types(),
            'statuses' => self::statuses(),
            'allAgents' => $allAgents,
            'allSkills' => $allSkills,
            'selectedAgents' => $selectedAgents,
            'projectSkills' => $projectSkills,
            'selectedSkills' => $selectedSkills,
        ]);
    }

    public function edit(array $params): void
    {
        $project = $this->findOrFail($this->id($params));
        $this->render('projects/form', [
            'title' => 'Editar proyecto · ' . config('app.name'),
            'pageTitle' => 'Editar proyecto',
            'pageSubtitle' => $project['name'],
            'mode' => 'edit',
            'project' => $project,
            'types' => self::types(),
            'statuses' => self::statuses(),
        ]);
    }

    public function update(array $params): void
    {
        verify_csrf();
        $id = $this->id($params);
        $project = $this->findOrFail($id);
        $types = self::types();
        $statuses = self::statuses();

        $data = $this->validateOrRedirect(
            $_POST,
            [
                'name' => 'required|max:160',
                'description' => 'max:5000',
                'project_type' => 'required|in:' . implode(',', array_keys($types)),
                'technologies' => 'max:500',
                'framework' => 'max:120',
                'database_engine' => 'max:80',
                'git_repository' => 'max:500',
                'local_path' => 'max:500',
                'status' => 'required|in:' . implode(',', array_keys($statuses)),
                'documentation' => 'max:20000',
            ],
            [
                'name' => 'Nombre',
                'project_type' => 'Tipo',
                'status' => 'Estado',
            ],
            'projects/' . $id . '/edit',
            ['name', 'description', 'project_type', 'technologies', 'framework', 'database_engine', 'git_repository', 'local_path', 'status', 'documentation']
        );

        $slug = $project['slug'];
        if ($data['name'] !== $project['name']) {
            $slug = unique_slug('projects', $data['name'], $id);
        }

        Database::update('projects', [
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?: null,
            'project_type' => $data['project_type'],
            'technologies' => $data['technologies'] ?: null,
            'framework' => $data['framework'] ?: null,
            'database_engine' => $data['database_engine'] ?: null,
            'git_repository' => $data['git_repository'] ?: null,
            'local_path' => $data['local_path'] ?: null,
            'status' => $data['status'],
            'documentation' => $data['documentation'] ?: null,
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ], 'id = ?', [$id]);

        audit('project_updated', 'project', $id, 'Proyecto actualizado: ' . $data['name']);
        flash('success', 'Proyecto actualizado.');
        redirect('projects/' . $id);
    }

    public function assign(array $params): void
    {
        verify_csrf();
        $id = $this->id($params);
        $project = $this->findOrFail($id);
        $agentIds = $this->sanitizeIds($_POST['agent_ids'] ?? [], 'agents');
        $skillIds = $this->sanitizeIds($_POST['skill_ids'] ?? [], 'skills');
        Database::delete('project_agents', 'project_id = ?', [$id]);
        foreach ($agentIds as $agentId) {
            Database::insert('project_agents', ['project_id' => $id, 'agent_id' => $agentId, 'role_in_project' => null, 'created_at' => gmdate('Y-m-d H:i:s')]);
        }
        Database::delete('project_skills', 'project_id = ?', [$id]);
        foreach ($skillIds as $skillId) {
            Database::insert('project_skills', ['project_id' => $id, 'skill_id' => $skillId]);
        }
        audit('project_assigned', 'project', $id, 'Asignaciones actualizadas: ' . $project['name'], ['agents' => $agentIds, 'skills' => $skillIds]);
        flash('success', 'Agentes y skills asignados.');
        redirect('projects/' . $id);
    }

    public function generate(array $params): void
    {
        verify_csrf();
        $id = $this->id($params);
        $project = $this->findOrFail($id);
        try {
            $result = \App\Services\ProjectScaffolder::generate($project);
            audit('project_generated', 'project', $id, 'Estructura generada: ' . $project['name'], $result);
            flash('success', 'Estructura generada en ' . $result['path'] . ' (' . count($result['created']) . ' archivos).');
        } catch (\Throwable $e) {
            audit('project_generate_failed', 'project', $id, 'Error generando estructura: ' . $e->getMessage());
            flash('danger', $e->getMessage());
        }
        redirect('projects/' . $id);
    }

    public function taskStore(array $params): void
    {
        verify_csrf();
        $projectId = $this->id($params);
        $project = $this->findOrFail($projectId);
        $title = trim((string) ($_POST['title'] ?? ''));
        if ($title === '') { flash('danger','El título de la tarea es obligatorio.'); redirect('projects/'.$projectId); }
        $status = (string) ($_POST['status'] ?? 'pending');
        $priority = (string) ($_POST['priority'] ?? 'medium');
        $allowedS = ['pending','in_progress','blocked','done','cancelled'];
        $allowedP = ['low','medium','high','critical'];
        $agentId = (int) ($_POST['assigned_agent_id'] ?? 0);
        $agentId = $agentId > 0 ? $agentId : null;
        $due = trim((string)($_POST['due_date'] ?? ''));
        $now = gmdate('Y-m-d H:i:s');
        Database::insert('project_tasks', [
            'project_id'=>$projectId,'title'=>$title,
            'description'=>trim((string)($_POST['description'] ?? '')) ?: null,
            'status'=>in_array($status,$allowedS,true)?$status:'pending',
            'priority'=>in_array($priority,$allowedP,true)?$priority:'medium',
            'assigned_agent_id'=>$agentId,
            'due_date'=>$due !== '' ? $due : null,
            'created_by'=>$this->currentUserId(),
            'completed_at'=>$status==='done'?$now:null,
            'created_at'=>$now,'updated_at'=>$now,
        ]);
        audit('project_task_created','project',$projectId,'Tarea creada: '.$title);
        flash('success','Tarea creada.');
        redirect('projects/'.$projectId);
    }

    public function taskUpdate(array $params): void
    {
        verify_csrf();
        $projectId = $this->id($params);
        $taskId = (int) ($params['taskId'] ?? 0);
        $this->findOrFail($projectId);
        $task = Database::fetch('SELECT * FROM project_tasks WHERE id=? AND project_id=?', [$taskId,$projectId]);
        if (!$task) abort(404,'Tarea no encontrada.');
        $title = trim((string) ($_POST['title'] ?? $task['title']));
        $status = (string) ($_POST['status'] ?? $task['status']);
        $priority = (string) ($_POST['priority'] ?? $task['priority']);
        $allowedS = ['pending','in_progress','blocked','done','cancelled'];
        $allowedP = ['low','medium','high','critical'];
        $agentId = (int) ($_POST['assigned_agent_id'] ?? 0);
        $due = trim((string)($_POST['due_date'] ?? ''));
        $now = gmdate('Y-m-d H:i:s');
        Database::update('project_tasks', [
            'title'=>$title !== '' ? $title : $task['title'],
            'description'=>trim((string)($_POST['description'] ?? '')) ?: null,
            'status'=>in_array($status,$allowedS,true)?$status:$task['status'],
            'priority'=>in_array($priority,$allowedP,true)?$priority:$task['priority'],
            'assigned_agent_id'=>$agentId>0?$agentId:null,
            'due_date'=>$due !== '' ? $due : null,
            'completed_at'=>($status==='done' && empty($task['completed_at'])) ? $now : ($status!=='done' ? null : $task['completed_at']),
            'updated_at'=>$now,
        ], 'id=? AND project_id=?', [$taskId,$projectId]);
        audit('project_task_updated','project',$projectId,'Tarea actualizada: '.$title,['task_id'=>$taskId]);
        flash('success','Tarea actualizada.');
        redirect('projects/'.$projectId);
    }

    public function taskDelete(array $params): void
    {
        verify_csrf();
        $projectId = $this->id($params);
        $taskId = (int) ($params['taskId'] ?? 0);
        $this->findOrFail($projectId);
        $task = Database::fetch('SELECT * FROM project_tasks WHERE id=? AND project_id=?', [$taskId,$projectId]);
        if ($task) {
            Database::delete('project_tasks', 'id=? AND project_id=?', [$taskId,$projectId]);
            audit('project_task_deleted','project',$projectId,'Tarea eliminada: '.$task['title'],['task_id'=>$taskId]);
            flash('success','Tarea eliminada.');
        }
        redirect('projects/'.$projectId);
    }

    public function destroy(array $params): void
    {
        verify_csrf();
        $id = $this->id($params);
        $project = $this->findOrFail($id);
        Database::delete('projects', 'id = ?', [$id]);
        audit('project_deleted', 'project', $id, 'Proyecto eliminado: ' . $project['name']);
        flash('success', 'Proyecto eliminado.');
        redirect('projects');
    }

    private function sanitizeIds(mixed $value, string $table): array
    {
        if (!is_array($value)) return [];
        $ids = array_values(array_unique(array_filter(array_map('intval', $value), static fn($v)=>$v>0)));
        if ($ids === []) return [];
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $rows = Database::fetchAll("SELECT id FROM {$table} WHERE id IN ({$ph})", $ids);
        return array_map(static fn($r)=>(int)$r['id'], $rows);
    }

    private function findOrFail(int $id): array
    {
        $project = Database::fetch(
            'SELECT p.*, u.name AS owner_name FROM projects p
             LEFT JOIN users u ON u.id = p.owner_id WHERE p.id = ?',
            [$id]
        );
        if ($project === null) {
            abort(404, 'El proyecto solicitado no existe.');
        }
        return $project;
    }
}
