<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Services\OpenCodeExporter;

final class CommandController extends BaseController
{
    public function index(): void
    {
        $q = query_str('q'); $category = query_str('category'); $status = query_str('status');
        $page = max(1, query_int('page', 1));
        $where = ['1 = 1']; $params = [];
        if ($q !== '') { $like='%'.$q.'%'; $where[]='(name LIKE ? OR description LIKE ? OR category LIKE ?)'; array_push($params,$like,$like,$like); }
        if ($category !== '') { $where[]='category = ?'; $params[]=$category; }
        if (in_array($status,['active','inactive'],true)) { $where[]='status = ?'; $params[]=$status; }
        $whereSql = implode(' AND ', $where);
        $total = (int) Database::value("SELECT COUNT(*) FROM commands WHERE {$whereSql}", $params);
        $pager = paginate_data($total, $page, 20);
        $rows = Database::fetchAll("SELECT c.*, a.name AS agent_name, m.display_name AS model_name FROM commands c LEFT JOIN agents a ON a.id=c.agent_id LEFT JOIN models m ON m.id=c.model_id WHERE {$whereSql} ORDER BY c.category ASC, c.name ASC LIMIT {$pager['perPage']} OFFSET {$pager['offset']}", $params);
        $cats = Database::fetchAll('SELECT DISTINCT category FROM commands WHERE category IS NOT NULL AND category <> "" ORDER BY category');
        $this->render('commands/index', [
            'title'=>'Comandos · '.config('app.name'),
            'pageTitle'=>'Comandos',
            'pageSubtitle'=>'Comandos OpenCode (archivos .md) para flujos de desarrollo.',
            'commands'=>$rows,'pager'=>$pager,
            'filters'=>['q'=>$q,'category'=>$category,'status'=>$status],
            'categories'=>array_map(static fn($r)=>(string)$r['category'], $cats),
        ]);
    }

    public function create(): void
    {
        $this->render('commands/form', ['title'=>'Nuevo comando · '.config('app.name'),'pageTitle'=>'Nuevo comando','pageSubtitle'=>'Crea un comando compatible con OpenCode.','mode'=>'create','command'=>null,'agents'=>$this->agents(),'models'=>$this->models()]);
    }

    public function store(): void
    {
        verify_csrf();
        $data = $this->validated();
        $data['slug'] = unique_slug('commands', ltrim($data['name'], '/'));
        $data['source'] = 'custom';
        $data['created_by'] = $this->currentUserId();
        $data['created_at'] = gmdate('Y-m-d H:i:s');
        $data['updated_at'] = gmdate('Y-m-d H:i:s');
        $id = Database::insert('commands', $data);
        $file = null;
        if (!empty($_POST['generate_file'])) $file = $this->tryExport($this->findOrFail($id));
        audit('command_created','command',$id,'Comando creado: '.$data['name'],['config_path'=>$file]);
        flash('success','Comando creado.' . ($file ? ' Archivo generado: '.$file : ''));
        redirect('commands/'.$id);
    }

    public function show(array $params): void
    {
        $command = $this->findOrFail($this->id($params));
        $this->render('commands/show', ['title'=>$command['name'].' · '.config('app.name'),'pageTitle'=>$command['name'],'pageSubtitle'=>'Comando OpenCode','breadcrumbs'=>[['label'=>'Comandos','url'=>url('commands')],['label'=>$command['name']]],'command'=>$command]);
    }

    public function edit(array $params): void
    {
        $command = $this->findOrFail($this->id($params));
        $this->render('commands/form', ['title'=>'Editar comando · '.config('app.name'),'pageTitle'=>'Editar comando','pageSubtitle'=>$command['name'],'mode'=>'edit','command'=>$command,'agents'=>$this->agents(),'models'=>$this->models()]);
    }

    public function update(array $params): void
    {
        verify_csrf();
        $id = $this->id($params); $command = $this->findOrFail($id);
        $data = $this->validated($id);
        $newSlug = unique_slug('commands', ltrim($data['name'], '/'), $id);
        $data['slug'] = $newSlug;
        $data['updated_at'] = gmdate('Y-m-d H:i:s');
        Database::update('commands', $data, 'id = ?', [$id]);
        $file = null;
        if (!empty($_POST['generate_file'])) $file = $this->tryExport($this->findOrFail($id));
        audit('command_updated','command',$id,'Comando actualizado: '.$data['name'],['config_path'=>$file]);
        flash('success','Comando actualizado.' . ($file ? ' Archivo generado: '.$file : ''));
        redirect('commands/'.$id);
    }

    public function destroy(array $params): void
    {
        verify_csrf();
        $id = $this->id($params); $cmd = $this->findOrFail($id);
        Database::delete('commands', 'id = ?', [$id]);
        audit('command_deleted','command',$id,'Comando eliminado: '.$cmd['name']);
        flash('success','Comando eliminado.');
        redirect('commands');
    }

    public function generate(array $params): void
    {
        verify_csrf();
        $cmd = $this->findOrFail($this->id($params));
        $file = $this->tryExport($cmd);
        if ($file) { audit('command_generated','command',(int)$cmd['id'],'Comando generado: '.$cmd['name'],['config_path'=>$file]); flash('success','Archivo generado: '.$file); }
        redirect('commands/'.$cmd['id']);
    }

    public function generateAll(): void
    {
        verify_csrf();
        $rows = Database::fetchAll('SELECT * FROM commands ORDER BY id ASC');
        $ok=0; $fail=0;
        foreach ($rows as $row) { try { OpenCodeExporter::exportCommand($row); $ok++; } catch (\Throwable $e) { $fail++; } }
        audit('commands_generated_all','command',null,"Comandos exportados: {$ok} ok, {$fail} fallos",['ok'=>$ok,'fail'=>$fail]);
        flash($fail?'warning':'success',"Exportación de comandos: {$ok} ok, {$fail} fallos.");
        redirect('commands');
    }

    private function validated(?int $ignoreId = null): array
    {
        $data = $this->validateOrRedirect($_POST, [
            'name'=>'required|max:120','description'=>'max:500','template'=>'required|max:100000',
            'agent_id'=>'max:20','model_id'=>'max:20','category'=>'max:80','status'=>'required|in:active,inactive'
        ], ['name'=>'Nombre','template'=>'Plantilla'], $ignoreId ? 'commands/'.$ignoreId.'/edit' : 'commands/create',
        ['name','description','template','agent_id','model_id','category','status']);
        $agentId = $data['agent_id'] !== '' ? (int)$data['agent_id'] : null;
        $modelId = $data['model_id'] !== '' ? (int)$data['model_id'] : null;
        if ($agentId && !Database::fetch('SELECT id FROM agents WHERE id=?',[$agentId])) { flash_input($_POST); flash('danger','Agente inválido.'); redirect($ignoreId?'commands/'.$ignoreId.'/edit':'commands/create'); }
        if ($modelId && !Database::fetch('SELECT id FROM models WHERE id=?',[$modelId])) { flash_input($_POST); flash('danger','Modelo inválido.'); redirect($ignoreId?'commands/'.$ignoreId.'/edit':'commands/create'); }
        return [
            'name'=>$data['name'],'description'=>$data['description'] ?: null,'template'=>$data['template'],
            'agent_id'=>$agentId,'model_id'=>$modelId,'subagent'=>!empty($_POST['subagent'])?1:0,
            'category'=>$data['category'] ?: null,'status'=>$data['status'],
        ];
    }

    private function tryExport(array $cmd): ?string
    {
        try { return OpenCodeExporter::exportCommand($cmd); }
        catch (\Throwable $e) { flash('warning','Guardado, pero no se pudo generar el archivo: '.$e->getMessage()); return null; }
    }

    private function findOrFail(int $id): array
    {
        $row = Database::fetch('SELECT c.*, a.name AS agent_name, a.slug AS agent_slug, m.display_name AS model_name, m.provider AS model_provider, m.model_id AS model_code FROM commands c LEFT JOIN agents a ON a.id=c.agent_id LEFT JOIN models m ON m.id=c.model_id WHERE c.id=?', [$id]);
        if (!$row) abort(404,'Comando no encontrado.');
        return $row;
    }
    private function agents(): array { return Database::fetchAll('SELECT id,name,status FROM agents ORDER BY name ASC'); }
    private function models(): array { return Database::fetchAll('SELECT id,display_name,provider,model_id,status FROM models ORDER BY provider,display_name'); }
}
