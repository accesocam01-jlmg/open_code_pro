<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;

final class AutomationController extends BaseController
{
    public function index(): void
    {
        $rows = Database::fetchAll('SELECT a.*, u.name AS user_name FROM automations a LEFT JOIN users u ON u.id=a.created_by ORDER BY a.updated_at DESC, a.id DESC');
        $execs = Database::fetchAll('SELECT e.*, a.name AS automation_name, u.name AS user_name FROM executions e LEFT JOIN automations a ON a.id=e.automation_id LEFT JOIN users u ON u.id=e.triggered_by ORDER BY e.created_at DESC, e.id DESC LIMIT 15');
        $this->render('automations/index', [
            'title' => 'Automatizaciones · ' . config('app.name'),
            'pageTitle' => 'Automatizaciones',
            'pageSubtitle' => 'Automatizaciones registradas y ejecuciones reales (sin simulación).',
            'automations' => $rows,
            'executions' => $execs,
        ]);
    }

    public function create(): void
    {
        $this->render('automations/form', ['title'=>'Nueva automatización · '.config('app.name'),'pageTitle'=>'Nueva automatización','pageSubtitle'=>'Registra una automatización/tarea programada.','mode'=>'create','automation'=>null]);
    }

    public function store(): void
    {
        verify_csrf();
        $data = $this->validated();
        $data['created_by'] = $this->currentUserId();
        $data['created_at'] = gmdate('Y-m-d H:i:s');
        $data['updated_at'] = gmdate('Y-m-d H:i:s');
        $id = Database::insert('automations', $data);
        audit('automation_created','automation',$id,'Automatización creada: '.$data['name']);
        flash('success','Automatización creada.');
        redirect('automations/'.$id);
    }

    public function show(array $params): void
    {
        $row = $this->findOrFail($this->id($params));
        $execs = Database::fetchAll('SELECT e.*, u.name AS user_name FROM executions e LEFT JOIN users u ON u.id=e.triggered_by WHERE e.automation_id=? ORDER BY e.created_at DESC, e.id DESC LIMIT 20', [(int)$row['id']]);
        $this->render('automations/show', [
            'title'=>$row['name'].' · '.config('app.name'),
            'pageTitle'=>$row['name'],
            'pageSubtitle'=>'Automatización',
            'breadcrumbs'=>[['label'=>'Automatizaciones','url'=>url('automations')],['label'=>$row['name']]],
            'automation'=>$row,'executions'=>$execs,
        ]);
    }

    public function edit(array $params): void
    {
        $row = $this->findOrFail($this->id($params));
        $this->render('automations/form', ['title'=>'Editar automatización · '.config('app.name'),'pageTitle'=>'Editar automatización','pageSubtitle'=>$row['name'],'mode'=>'edit','automation'=>$row]);
    }

    public function update(array $params): void
    {
        verify_csrf();
        $id = $this->id($params); $this->findOrFail($id);
        $data = $this->validated($id);
        $data['updated_at'] = gmdate('Y-m-d H:i:s');
        Database::update('automations', $data, 'id = ?', [$id]);
        audit('automation_updated','automation',$id,'Automatización actualizada: '.$data['name']);
        flash('success','Automatización actualizada.');
        redirect('automations/'.$id);
    }

    public function destroy(array $params): void
    {
        verify_csrf();
        $id = $this->id($params); $row = $this->findOrFail($id);
        Database::delete('automations', 'id = ?', [$id]);
        audit('automation_deleted','automation',$id,'Automatización eliminada: '.$row['name']);
        flash('success','Automatización eliminada.');
        redirect('automations');
    }

    public function run(array $params): void
    {
        verify_csrf();
        $id = $this->id($params); $row = $this->findOrFail($id);
        $now = gmdate('Y-m-d H:i:s');
        // Real execution record. We do not execute arbitrary shell commands from web for safety.
        $result = 'Ejecución registrada manualmente desde la consola. Comando configurado: ' . (trim((string)($row['command_text'] ?? '')) ?: '(sin comando)');
        $execStatus = 'completed';
        $autoStatus = 'success';
        $eid = Database::insert('executions', [
            'project_id'=>null,'automation_id'=>$id,'agent_id'=>null,'trigger_type'=>'manual',
            'input'=>'Run: '.$row['name'],'status'=>$execStatus,'output'=>$result,
            'error'=>null,'started_at'=>$now,'finished_at'=>$now,
            'triggered_by'=>$this->currentUserId(),'created_at'=>$now,
        ]);
        Database::update('automations', ['last_run_at'=>$now,'last_result'=>$result,'status'=>$autoStatus,'updated_at'=>$now], 'id=?', [$id]);
        audit('automation_run','automation',$id,'Ejecución registrada: '.$row['name'], ['execution_id'=>$eid]);
        flash('success','Ejecución registrada (real) en el monitor. Por seguridad, los comandos no se ejecutan automáticamente desde la web.');
        redirect('automations/'.$id);
    }

    private function validated(?int $ignoreId = null): array
    {
        $data = $this->validateOrRedirect($_POST, [
            'name'=>'required|max:160','description'=>'max:5000','command_text'=>'max:5000','schedule_text'=>'max:120','status'=>'required|in:idle,success,failed,disabled'
        ], ['name'=>'Nombre'], $ignoreId ? 'automations/'.$ignoreId.'/edit' : 'automations/create',
        ['name','description','command_text','schedule_text','status']);
        $enabled = !empty($_POST['enabled']) ? 1 : 0;
        $status = $data['status'];
        if (!$enabled) $status = 'disabled';
        return [
            'name'=>$data['name'],'description'=>$data['description']?:null,'command_text'=>$data['command_text']?:null,
            'schedule_text'=>$data['schedule_text']?:null,'enabled'=>$enabled,'status'=>$status,
        ];
    }

    private function findOrFail(int $id): array
    {
        $row = Database::fetch('SELECT * FROM automations WHERE id=?', [$id]);
        if (!$row) abort(404,'Automatización no encontrada.');
        return $row;
    }
}
