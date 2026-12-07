<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;

final class ModelController extends BaseController
{
    public function index(): void
    {
        $q = query_str('q');
        $status = query_str('status');
        $page = max(1, query_int('page', 1));

        $where = ['1 = 1'];
        $params = [];
        if ($q !== '') {
            $where[] = '(display_name LIKE ? OR provider LIKE ? OR model_id LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like);
        }
        if (in_array($status, ['active', 'inactive'], true)) {
            $where[] = 'status = ?';
            $params[] = $status;
        }
        $whereSql = implode(' AND ', $where);

        $total = (int) Database::value('SELECT COUNT(*) FROM models WHERE ' . $whereSql, $params);
        $pager = paginate_data($total, $page, 15);
        $rows = Database::fetchAll(
            "SELECT m.*, (SELECT COUNT(*) FROM agents a WHERE a.model_id = m.id) AS agent_count
             FROM models m WHERE {$whereSql}
             ORDER BY m.provider ASC, m.display_name ASC
             LIMIT {$pager['perPage']} OFFSET {$pager['offset']}",
            $params
        );

        $this->render('models/index', [
            'title' => 'Modelos IA · ' . config('app.name'),
            'pageTitle' => 'Modelos IA',
            'pageSubtitle' => 'Proveedores y modelos disponibles para asignar a agentes.',
            'models' => $rows,
            'pager' => $pager,
            'filters' => ['q' => $q, 'status' => $status],
        ]);
    }

    public function create(): void
    {
        $this->render('models/form', [
            'title' => 'Nuevo modelo · ' . config('app.name'),
            'pageTitle' => 'Nuevo modelo IA',
            'pageSubtitle' => 'Registra un proveedor/modelo para usar en agentes.',
            'mode' => 'create',
            'model' => null,
        ]);
    }

    public function store(): void
    {
        verify_csrf();
        $data = $this->validated();
        $id = Database::insert('models', $data + [
            'created_at' => gmdate('Y-m-d H:i:s'),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
        audit('model_created', 'model', $id, 'Modelo creado: ' . $data['provider'] . '/' . $data['model_id']);
        flash('success', 'Modelo creado.');
        redirect('models');
    }

    public function edit(array $params): void
    {
        $model = $this->findOrFail($this->id($params));
        $this->render('models/form', [
            'title' => 'Editar modelo · ' . config('app.name'),
            'pageTitle' => 'Editar modelo IA',
            'pageSubtitle' => $model['display_name'],
            'mode' => 'edit',
            'model' => $model,
        ]);
    }

    public function update(array $params): void
    {
        verify_csrf();
        $id = $this->id($params);
        $this->findOrFail($id);
        $data = $this->validated($id);
        $data['updated_at'] = gmdate('Y-m-d H:i:s');
        Database::update('models', $data, 'id = ?', [$id]);
        audit('model_updated', 'model', $id, 'Modelo actualizado: ' . $data['provider'] . '/' . $data['model_id']);
        flash('success', 'Modelo actualizado.');
        redirect('models');
    }

    public function destroy(array $params): void
    {
        verify_csrf();
        $id = $this->id($params);
        $model = $this->findOrFail($id);
        $used = (int) Database::value('SELECT COUNT(*) FROM agents WHERE model_id = ?', [$id]);
        if ($used > 0) {
            flash('warning', 'No se puede eliminar: hay ' . $used . ' agente(s) usando este modelo.');
            redirect('models');
        }
        Database::delete('models', 'id = ?', [$id]);
        audit('model_deleted', 'model', $id, 'Modelo eliminado: ' . $model['display_name']);
        flash('success', 'Modelo eliminado.');
        redirect('models');
    }

    private function validated(?int $ignoreId = null): array
    {
        $data = $this->validateOrRedirect(
            $_POST,
            [
                'provider' => 'required|max:80',
                'model_id' => 'required|max:160',
                'display_name' => 'required|max:160',
                'context_window' => 'max:10',
                'input_cost' => 'max:20',
                'output_cost' => 'max:20',
                'status' => 'required|in:active,inactive',
                'is_default' => 'max:1',
            ],
            [
                'provider' => 'Proveedor',
                'model_id' => 'ID del modelo',
                'display_name' => 'Nombre',
            ],
            $ignoreId ? 'models/' . $ignoreId . '/edit' : 'models/create',
            ['provider', 'model_id', 'display_name', 'context_window', 'input_cost', 'output_cost', 'status', 'is_default']
        );

        $exists = Database::fetch(
            'SELECT id FROM models WHERE provider = ? AND model_id = ? AND id <> ? LIMIT 1',
            [$data['provider'], $data['model_id'], $ignoreId ?? 0]
        );
        if ($exists) {
            flash_input($_POST);
            flash('danger', 'Ya existe un modelo con ese proveedor e ID.');
            redirect($ignoreId ? 'models/' . $ignoreId . '/edit' : 'models/create');
        }

        return [
            'provider' => $data['provider'],
            'model_id' => $data['model_id'],
            'display_name' => $data['display_name'],
            'context_window' => $data['context_window'] !== '' ? max(0, (int) $data['context_window']) : null,
            'input_cost' => $data['input_cost'] !== '' ? (float) $data['input_cost'] : null,
            'output_cost' => $data['output_cost'] !== '' ? (float) $data['output_cost'] : null,
            'status' => $data['status'],
            'is_default' => !empty($_POST['is_default']) ? 1 : 0,
            'metadata' => null,
        ];
    }

    private function findOrFail(int $id): array
    {
        $row = Database::fetch('SELECT * FROM models WHERE id = ?', [$id]);
        if ($row === null) {
            abort(404, 'El modelo solicitado no existe.');
        }
        return $row;
    }
}
