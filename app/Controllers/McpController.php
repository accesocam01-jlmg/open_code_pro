<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Services\OpenCodeExporter;

final class McpController extends BaseController
{
    public function index(): void
    {
        $q = query_str('q'); $status = query_str('status');
        $where = ['1 = 1']; $params = [];
        if ($q !== '') { $like='%'.$q.'%'; $where[]='(name LIKE ? OR description LIKE ?)'; array_push($params,$like,$like); }
        if ($status !== '') { $where[]='status = ?'; $params[]=$status; }
        $whereSql = implode(' AND ', $where);
        $rows = Database::fetchAll("SELECT * FROM mcp_servers WHERE {$whereSql} ORDER BY name ASC", $params);
        $this->render('mcp/index', [
            'title'=>'Servidores MCP · '.config('app.name'),
            'pageTitle'=>'Servidores MCP',
            'pageSubtitle'=>'Configura MCP para OpenCode. No se ejecutan servidores desconocidos sin revisión; los tokens van por variables de entorno.',
            'servers'=>$rows,
            'filters'=>['q'=>$q,'status'=>$status],
        ]);
    }

    public function create(): void
    {
        $this->render('mcp/form', ['title'=>'Nuevo MCP · '.config('app.name'),'pageTitle'=>'Nuevo servidor MCP','pageSubtitle'=>'Registra la configuración (se exporta a opencode.json en mcp.servers).','mode'=>'create','server'=>null,'agents'=>$this->agents(),'selectedAgents'=>[]]);
    }

    public function store(): void
    {
        verify_csrf();
        [$data,$agentIds] = $this->validated();
        $data['created_by'] = $this->currentUserId();
        $data['created_at'] = gmdate('Y-m-d H:i:s');
        $data['updated_at'] = gmdate('Y-m-d H:i:s');
        $id = Database::insert('mcp_servers', $data);
        $this->syncAgents($id, $agentIds);
        $file = null;
        if (!empty($_POST['generate_config'])) $file = $this->tryExport();
        audit('mcp_created','mcp_server',$id,'MCP creado: '.$data['name'],['config_path'=>$file]);
        flash('success','Servidor MCP registrado.' . ($file ? ' opencode.json actualizado.' : ''));
        redirect('mcp/'.$id);
    }

    public function show(array $params): void
    {
        $server = $this->findOrFail($this->id($params));
        $agents = Database::fetchAll('SELECT a.id,a.name,a.specialty FROM agent_mcp_servers am JOIN agents a ON a.id=am.agent_id WHERE am.mcp_server_id=? ORDER BY a.name', [(int)$server['id']]);
        $tools = json_decode((string)($server['metadata'] ?? ''), true);
        $this->render('mcp/show', [
            'title'=>$server['name'].' · '.config('app.name'),
            'pageTitle'=>$server['name'],
            'pageSubtitle'=>'Servidor MCP',
            'breadcrumbs'=>[['label'=>'MCP','url'=>url('mcp')],['label'=>$server['name']]],
            'server'=>$server,'agents'=>$agents,'meta'=>is_array($tools)?$tools:[],
        ]);
    }

    public function edit(array $params): void
    {
        $server = $this->findOrFail($this->id($params));
        $selected = array_map(static fn($r)=>(int)$r['agent_id'], Database::fetchAll('SELECT agent_id FROM agent_mcp_servers WHERE mcp_server_id=?', [(int)$server['id']]));
        $this->render('mcp/form', ['title'=>'Editar MCP · '.config('app.name'),'pageTitle'=>'Editar servidor MCP','pageSubtitle'=>$server['name'],'mode'=>'edit','server'=>$server,'agents'=>$this->agents(),'selectedAgents'=>$selected]);
    }

    public function update(array $params): void
    {
        verify_csrf();
        $id = $this->id($params); $this->findOrFail($id);
        [$data,$agentIds] = $this->validated($id);
        $data['updated_at'] = gmdate('Y-m-d H:i:s');
        Database::update('mcp_servers', $data, 'id = ?', [$id]);
        $this->syncAgents($id, $agentIds);
        $file = null;
        if (!empty($_POST['generate_config'])) $file = $this->tryExport();
        audit('mcp_updated','mcp_server',$id,'MCP actualizado: '.$data['name'],['config_path'=>$file]);
        flash('success','Servidor MCP actualizado.' . ($file ? ' opencode.json actualizado.' : ''));
        redirect('mcp/'.$id);
    }

    public function destroy(array $params): void
    {
        verify_csrf();
        $id = $this->id($params); $server = $this->findOrFail($id);
        Database::delete('mcp_servers', 'id = ?', [$id]);
        audit('mcp_deleted','mcp_server',$id,'MCP eliminado: '.$server['name']);
        flash('success','Servidor MCP eliminado.');
        redirect('mcp');
    }

    public function toggle(array $params): void
    {
        verify_csrf();
        $server = $this->findOrFail($this->id($params));
        $enabled = (int)$server['enabled'] === 1 ? 0 : 1;
        $status = $enabled ? 'configured' : 'disabled';
        Database::update('mcp_servers', ['enabled'=>$enabled,'status'=>$status,'updated_at'=>gmdate('Y-m-d H:i:s')], 'id=?', [(int)$server['id']]);
        $file = null;
        if (!empty($_POST['generate_config'])) $file = $this->tryExport();
        audit('mcp_toggled','mcp_server',(int)$server['id'],'MCP '.($enabled?'habilitado':'deshabilitado').': '.$server['name']);
        flash('success','Servidor MCP '.($enabled?'habilitado':'deshabilitado').'.' . ($file ? ' opencode.json actualizado.' : ''));
        redirect('mcp/'.$server['id']);
    }

    public function generateConfig(): void
    {
        verify_csrf();
        $file = $this->tryExport();
        if ($file) { audit('mcp_config_generated','mcp_server',null,'opencode.json MCP actualizado',['config_path'=>$file]); flash('success','Configuración MCP exportada: '.$file); }
        redirect('mcp');
    }

    /** @return array{0:array<string,mixed>,1:array<int>} */
    private function validated(?int $ignoreId = null): array
    {
        $data = $this->validateOrRedirect($_POST, [
            'name'=>'required|max:120','description'=>'max:500','transport'=>'required|in:local,remote',
            'command_json'=>'max:10000','url'=>'max:500','environment_json'=>'max:10000','headers_json'=>'max:10000',
            'tools_json'=>'max:20000','status'=>'required|in:unconfigured,configured,connected,error,disabled'
        ], ['name'=>'Nombre','transport'=>'Transporte'], $ignoreId ? 'mcp/'.$ignoreId.'/edit' : 'mcp/create',
        ['name','description','transport','command_json','url','environment_json','headers_json','tools_json','status']);

        $command = $this->decodeJsonOrFail('command_json', $data['command_json'], $ignoreId);
        $env = $this->decodeJsonOrFail('environment_json', $data['environment_json'], $ignoreId);
        $headers = $this->decodeJsonOrFail('headers_json', $data['headers_json'], $ignoreId);
        $tools = $this->decodeJsonOrFail('tools_json', $data['tools_json'], $ignoreId);

        $url = $data['url'] ?: null;
        if ($data['transport'] === 'remote' && $url && !preg_match('#^https?://#i', $url)) {
            flash_input($_POST); flash('danger','La URL debe iniciar con http:// o https://'); redirect($ignoreId?'mcp/'.$ignoreId.'/edit':'mcp/create');
        }
        if ($data['transport'] === 'local' && !is_array($command)) {
            // allow null but warn by validation? no, keep flexible
        }
        $meta = $tools !== null ? ['declared_tools' => $tools] : null;
        $agentIds = $this->sanitizeAgentIds($_POST['agent_ids'] ?? []);
        $enabled = !empty($_POST['enabled']) ? 1 : 0;
        $status = $data['status'];
        if (!$enabled && $status !== 'error') $status = 'disabled';

        return [[
            'name'=>$data['name'],
            'description'=>$data['description'] ?: null,
            'transport'=>$data['transport'],
            'command'=>$command !== null ? json_encode($command, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) : null,
            'url'=>$url,
            'environment'=>$env !== null ? json_encode($env, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) : null,
            'headers'=>$headers !== null ? json_encode($headers, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) : null,
            'enabled'=>$enabled,
            'status'=>$status,
            'last_error'=> trim((string)($_POST['last_error'] ?? '')) ?: null,
        ] + ($meta !== null ? ['metadata'=>json_encode($meta, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)] : []), $agentIds];
    }

    private function decodeJsonOrFail(string $field, string $value, ?int $ignoreId): mixed
    {
        $value = trim($value); if ($value === '') return null;
        $d = json_decode($value, true);
        if (json_last_error() !== JSON_ERROR_NONE) { flash_input($_POST); flash('danger',$field.' debe ser JSON válido.'); redirect($ignoreId?'mcp/'.$ignoreId.'/edit':'mcp/create'); }
        return $d;
    }

    /** @return array<int> */
    private function sanitizeAgentIds(mixed $value): array
    {
        if (!is_array($value)) return [];
        $ids = array_values(array_unique(array_filter(array_map('intval', $value), static fn($v)=>$v>0)));
        if ($ids===[]) return [];
        $ph = implode(',', array_fill(0,count($ids),'?'));
        return array_map(static fn($r)=>(int)$r['id'], Database::fetchAll("SELECT id FROM agents WHERE id IN ($ph)", $ids));
    }

    private function syncAgents(int $mcpId, array $agentIds): void
    {
        Database::delete('agent_mcp_servers', 'mcp_server_id = ?', [$mcpId]);
        foreach ($agentIds as $agentId) Database::insert('agent_mcp_servers', ['agent_id'=>$agentId,'mcp_server_id'=>$mcpId,'created_at'=>gmdate('Y-m-d H:i:s')]);
    }

    private function tryExport(): ?string
    {
        try { return OpenCodeExporter::exportMcpConfig(); }
        catch (\Throwable $e) { flash('warning','Configuración guardada en BD, pero no se pudo exportar opencode.json: '.$e->getMessage()); return null; }
    }

    private function findOrFail(int $id): array
    {
        $row = Database::fetch('SELECT * FROM mcp_servers WHERE id = ?', [$id]);
        if (!$row) abort(404,'Servidor MCP no encontrado.');
        return $row;
    }
    private function agents(): array { return Database::fetchAll('SELECT id,name,specialty,status FROM agents ORDER BY name ASC'); }
}
