<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Services\OpenCodeExporter;

final class SkillController extends BaseController
{
    public static function categories(): array
    {
        return ['php','laravel','python','fastapi','mysql','html','css','javascript','frontend','backend','api-development','erp','crm','inventory','invoicing','ecommerce','automation','security','testing','devops','docker','git','other'];
    }

    public function index(): void
    {
        $q = query_str('q'); $category = query_str('category'); $status = query_str('status');
        $page = max(1, query_int('page', 1));
        $where = ['1 = 1']; $params = [];
        if ($q !== '') { $like = '%' . $q . '%'; $where[] = '(name LIKE ? OR description LIKE ? OR category LIKE ?)'; array_push($params, $like, $like, $like); }
        if ($category !== '') { $where[] = 'category = ?'; $params[] = $category; }
        if (in_array($status, ['active','inactive'], true)) { $where[] = 'status = ?'; $params[] = $status; }
        $whereSql = implode(' AND ', $where);
        $total = (int) Database::value("SELECT COUNT(*) FROM skills WHERE {$whereSql}", $params);
        $pager = paginate_data($total, $page, 15);
        $rows = Database::fetchAll("SELECT * FROM skills WHERE {$whereSql} ORDER BY category ASC, name ASC LIMIT {$pager['perPage']} OFFSET {$pager['offset']}", $params);
        $this->render('skills/index', [
            'title' => 'Skills · ' . config('app.name'),
            'pageTitle' => 'Skills',
            'pageSubtitle' => 'Instrucciones reutilizables compatibles con OpenCode (SKILL.md).',
            'skills' => $rows, 'pager' => $pager,
            'filters' => ['q'=>$q,'category'=>$category,'status'=>$status],
            'categories' => self::categories(),
        ]);
    }

    public function create(): void
    {
        $this->render('skills/form', ['title'=>'Nueva skill · '.config('app.name'),'pageTitle'=>'Nueva skill','pageSubtitle'=>'Define una skill compatible con OpenCode.','mode'=>'create','skill'=>null,'categories'=>self::categories()]);
    }

    public function store(): void
    {
        verify_csrf();
        $data = $this->validated();
        $data['slug'] = unique_slug('skills', $data['name']);
        $data['source'] = 'custom';
        $data['created_by'] = $this->currentUserId();
        $data['created_at'] = gmdate('Y-m-d H:i:s');
        $data['updated_at'] = gmdate('Y-m-d H:i:s');
        $id = Database::insert('skills', $data);
        $file = null;
        if (!empty($_POST['generate_file'])) $file = $this->tryExport($this->findOrFail($id));
        audit('skill_created','skill',$id,'Skill creada: '.$data['name'],['config_path'=>$file]);
        flash('success','Skill creada.' . ($file ? ' Archivo generado: '.$file : ''));
        redirect('skills/'.$id);
    }

    public function show(array $params): void
    {
        $skill = $this->findOrFail($this->id($params));
        $agents = Database::fetchAll('SELECT a.id,a.name,a.specialty FROM agent_skills ags JOIN agents a ON a.id=ags.agent_id WHERE ags.skill_id=? ORDER BY a.name', [(int)$skill['id']]);
        $this->render('skills/show', ['title'=>$skill['name'].' · '.config('app.name'),'pageTitle'=>$skill['name'],'pageSubtitle'=>'Skill OpenCode','breadcrumbs'=>[['label'=>'Skills','url'=>url('skills')],['label'=>$skill['name']]],'skill'=>$skill,'agents'=>$agents]);
    }

    public function edit(array $params): void
    {
        $skill = $this->findOrFail($this->id($params));
        $this->render('skills/form', ['title'=>'Editar skill · '.config('app.name'),'pageTitle'=>'Editar skill','pageSubtitle'=>$skill['name'],'mode'=>'edit','skill'=>$skill,'categories'=>self::categories()]);
    }

    public function update(array $params): void
    {
        verify_csrf();
        $id = $this->id($params); $skill = $this->findOrFail($id);
        $data = $this->validated($id);
        if ($data['name'] !== $skill['name']) $data['slug'] = unique_slug('skills', $data['name'], $id);
        $data['updated_at'] = gmdate('Y-m-d H:i:s');
        Database::update('skills', $data, 'id = ?', [$id]);
        $file = null;
        if (!empty($_POST['generate_file'])) $file = $this->tryExport($this->findOrFail($id));
        audit('skill_updated','skill',$id,'Skill actualizada: '.$data['name'],['config_path'=>$file]);
        flash('success','Skill actualizada.' . ($file ? ' Archivo generado: '.$file : ''));
        redirect('skills/'.$id);
    }

    public function destroy(array $params): void
    {
        verify_csrf();
        $id = $this->id($params); $skill = $this->findOrFail($id);
        Database::delete('skills', 'id = ?', [$id]);
        audit('skill_deleted','skill',$id,'Skill eliminada: '.$skill['name']);
        flash('success','Skill eliminada.');
        redirect('skills');
    }

    public function generate(array $params): void
    {
        verify_csrf();
        $skill = $this->findOrFail($this->id($params));
        $file = $this->tryExport($skill);
        if ($file) { audit('skill_generated','skill',(int)$skill['id'],'SKILL.md generado: '.$skill['name'],['config_path'=>$file]); flash('success','Archivo generado: '.$file); }
        redirect('skills/'.$skill['id']);
    }

    public function generateAll(): void
    {
        verify_csrf();
        $rows = Database::fetchAll('SELECT * FROM skills ORDER BY id ASC');
        $ok=0; $fail=0;
        foreach ($rows as $row) {
            try { OpenCodeExporter::exportSkill($row); $ok++; } catch (\Throwable $e) { $fail++; }
        }
        audit('skills_generated_all','skill',null,"Skills exportadas: {$ok} ok, {$fail} fallos",['ok'=>$ok,'fail'=>$fail]);
        flash($fail? 'warning':'success', "Exportación de skills: {$ok} ok, {$fail} fallos.");
        redirect('skills');
    }

    public function exportOne(array $params): void
    {
        $skill = $this->findOrFail($this->id($params));
        $payload = $this->exportPayload($skill);
        $name = ($skill['slug'] ?: 'skill') . '.json';
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public function import(): void
    {
        verify_csrf();
        $json = trim((string) ($_POST['json'] ?? ''));
        if ($json === '' && isset($_FILES['json_file']) && is_uploaded_file($_FILES['json_file']['tmp_name'])) {
            $json = (string) file_get_contents($_FILES['json_file']['tmp_name']);
        }
        $data = json_decode($json, true);
        if (!is_array($data)) { flash('danger','JSON inválido.'); redirect('skills'); }
        $items = isset($data['skills']) && is_array($data['skills']) ? $data['skills'] : [$data];
        $ok=0;
        foreach ($items as $item) {
            if (!is_array($item) || empty($item['name'])) continue;
            $name = trim((string)$item['name']);
            $slug = unique_slug('skills', $name);
            Database::insert('skills', [
                'name'=>$name,'slug'=>$slug,
                'description'=>trim((string)($item['description'] ?? '')) ?: null,
                'category'=>trim((string)($item['category'] ?? '')) ?: null,
                'instructions'=> (string)($item['instructions'] ?? ''),
                'version'=>trim((string)($item['version'] ?? '1.0.0')) ?: '1.0.0',
                'compatibility'=>trim((string)($item['compatibility'] ?? 'OpenCode V2')) ?: null,
                'required_tools'=>isset($item['required_tools']) ? json_encode($item['required_tools'], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) : null,
                'auxiliary_files'=>isset($item['auxiliary_files']) ? json_encode($item['auxiliary_files'], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) : null,
                'status'=>'active','source'=>'imported','created_by'=>$this->currentUserId(),
                'created_at'=>gmdate('Y-m-d H:i:s'),'updated_at'=>gmdate('Y-m-d H:i:s'),
            ]);
            $ok++;
        }
        audit('skills_imported','skill',null,"Skills importadas: {$ok}");
        flash($ok? 'success':'warning', $ok ? "Se importaron {$ok} skill(s)." : 'No se importaron skills.');
        redirect('skills');
    }

    private function validated(?int $ignoreId = null): array
    {
        $data = $this->validateOrRedirect($_POST, [
            'name'=>'required|max:160','description'=>'max:500','category'=>'max:80','instructions'=>'max:100000',
            'version'=>'max:40','compatibility'=>'max:255','required_tools_json'=>'max:10000','status'=>'required|in:active,inactive'
        ], ['name'=>'Nombre'], $ignoreId ? 'skills/'.$ignoreId.'/edit' : 'skills/create',
        ['name','description','category','instructions','version','compatibility','required_tools_json','status']);
        $tools = $this->decodeJsonOrFail($data['required_tools_json'], $ignoreId);
        return [
            'name'=>$data['name'],
            'description'=>$data['description'] ?: null,
            'category'=>$data['category'] ?: null,
            'instructions'=>$data['instructions'] ?: null,
            'version'=>$data['version'] ?: '1.0.0',
            'compatibility'=>$data['compatibility'] ?: 'OpenCode V2',
            'required_tools'=>$tools !== null ? json_encode($tools, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) : null,
            'status'=>$data['status'],
        ];
    }

    private function decodeJsonOrFail(string $value, ?int $ignoreId): mixed
    {
        $value = trim($value); if ($value === '') return null;
        $d = json_decode($value, true);
        if (json_last_error() !== JSON_ERROR_NONE) { flash_input($_POST); flash('danger','required_tools debe ser JSON válido.'); redirect($ignoreId ? 'skills/'.$ignoreId.'/edit' : 'skills/create'); }
        return $d;
    }

    private function tryExport(array $skill): ?string
    {
        try { return OpenCodeExporter::exportSkill($skill); }
        catch (\Throwable $e) { flash('warning','Guardado, pero no se pudo generar SKILL.md: '.$e->getMessage()); return null; }
    }

    private function exportPayload(array $skill): array
    {
        return [
            'name'=>$skill['name'],'slug'=>$skill['slug'],'description'=>$skill['description'],'category'=>$skill['category'],
            'version'=>$skill['version'],'compatibility'=>$skill['compatibility'],'instructions'=>$skill['instructions'],
            'required_tools'=>json_decode((string)($skill['required_tools'] ?? ''), true),
        ];
    }

    private function findOrFail(int $id): array
    {
        $row = Database::fetch('SELECT * FROM skills WHERE id = ?', [$id]);
        if (!$row) abort(404,'Skill no encontrada.');
        return $row;
    }
}
