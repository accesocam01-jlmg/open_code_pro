<?php
declare(strict_types=1);
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['HTTPS'] = $_SERVER['HTTPS'] ?? 'on';
$_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '/opencode-enterprise/';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/opencode-enterprise/index.php';
require __DIR__ . '/../app/bootstrap.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$_SESSION['user_id'] = 1; $_SESSION['_csrf'] = 'test';

$failed=0; $lines=[];
$ok=function(string $n,bool $c,string $d='') use (&$failed,&$lines){$lines[]=($c?'[OK]  ':'[ERR] ').$n.($d?" $d":''); if(!$c)$failed++;};
$now=gmdate('Y-m-d H:i:s');
$cleanup=[];

try {
    // Model + agent + export
    $mid = App\Core\Database::insert('models',['provider'=>'test','model_id'=>'test-model-'.time(),'display_name'=>'Test Model','context_window'=>1000,'status'=>'active','is_default'=>0,'created_at'=>$now,'updated_at'=>$now]);
    $cleanup[]=['models',$mid];
    $aid = App\Core\Database::insert('agents',['name'=>'Test Agent','slug'=>'test-agent-'.time(),'description'=>'t','specialty'=>'qa','model_id'=>$mid,'mode'=>'primary','system_prompt'=>'Test instructions','tools'=>'[]','skills'=>'[]','permissions'=>'[]','status'=>'active','source'=>'custom','created_by'=>1,'created_at'=>$now,'updated_at'=>$now]);
    $cleanup[]=['agents',$aid];
    $agent = App\Core\Database::fetch('SELECT a.*, m.display_name AS model_name, m.provider AS model_provider, m.model_id AS model_code FROM agents a LEFT JOIN models m ON m.id=a.model_id WHERE a.id=?',[$aid]);
    $path = App\Services\OpenCodeExporter::exportAgent($agent);
    $ok('agent export file', is_file($path) && str_contains((string)file_get_contents($path),'model: test/test-model'));
    @unlink($path);

    // Skill export
    $sid = App\Core\Database::insert('skills',['name'=>'Test Skill','slug'=>'test-skill-'.time(),'description'=>'d','category'=>'testing','instructions'=>'Do tests','version'=>'1.0.0','compatibility'=>'OpenCode V2','status'=>'active','source'=>'custom','created_by'=>1,'created_at'=>$now,'updated_at'=>$now]);
    $cleanup[]=['skills',$sid];
    $skill = App\Core\Database::fetch('SELECT * FROM skills WHERE id=?',[$sid]);
    $spath = App\Services\OpenCodeExporter::exportSkill($skill);
    $ok('skill export file', is_file($spath) && str_contains((string)file_get_contents($spath),'name: Test Skill'));
    @unlink($spath); @rmdir(dirname($spath));

    // Command export
    $cid = App\Core\Database::insert('commands',['name'=>'/test-cmd-'.time(),'slug'=>'test-cmd-'.time(),'description'=>'d','template'=>'Do $ARGUMENTS','category'=>'test','status'=>'active','source'=>'custom','created_by'=>1,'created_at'=>$now,'updated_at'=>$now]);
    $cleanup[]=['commands',$cid];
    $cmd = App\Core\Database::fetch('SELECT * FROM commands WHERE id=?',[$cid]);
    $cpath = App\Services\OpenCodeExporter::exportCommand($cmd);
    $ok('command export file', is_file($cpath) && str_contains((string)file_get_contents($cpath),'$ARGUMENTS'));
    @unlink($cpath);

    // Project + task + scaffold
    $ppath = '/tmp/opencode/functional-project-'.time();
    $pid = App\Core\Database::insert('projects',['name'=>'Functional Project','slug'=>'functional-project-'.time(),'description'=>'t','project_type'=>'api','status'=>'planning','local_path'=>$ppath,'owner_id'=>1,'created_at'=>$now,'updated_at'=>$now]);
    $cleanup[]=['projects',$pid];
    $proj = App\Core\Database::fetch('SELECT * FROM projects WHERE id=?',[$pid]);
    $res = App\Services\ProjectScaffolder::generate($proj);
    $ok('project scaffold', is_dir($ppath) && is_file($ppath.'/public/index.php') && count($res['created'])>=4, count($res['created']).' files');
    $tid = App\Core\Database::insert('project_tasks',['project_id'=>$pid,'title'=>'Task 1','status'=>'pending','priority'=>'medium','created_by'=>1,'created_at'=>$now,'updated_at'=>$now]);
    App\Core\Database::update('project_tasks',['status'=>'done','completed_at'=>$now,'updated_at'=>$now],'id=?',[$tid]);
    $task = App\Core\Database::fetch('SELECT status FROM project_tasks WHERE id=?',[$tid]);
    $ok('project task update', ($task['status'] ?? '')==='done');

    // Automation record
    $autoId = App\Core\Database::insert('automations',['name'=>'Test Auto','description'=>'t','command_text'=>'php tests/smoke.php','schedule_text'=>'manual','enabled'=>1,'status'=>'idle','created_by'=>1,'created_at'=>$now,'updated_at'=>$now]);
    $cleanup[]=['automations',$autoId];
    $eid = App\Core\Database::insert('executions',['automation_id'=>$autoId,'trigger_type'=>'manual','input'=>'Run: Test Auto','status'=>'completed','output'=>'ok','started_at'=>$now,'finished_at'=>$now,'triggered_by'=>1,'created_at'=>$now]);
    $cleanup[]=['executions',$eid];
    $ok('automation execution record', $eid > 0);

    // Render project show
    ob_start(); (new App\Controllers\ProjectController())->show(['id'=>(string)$pid]); $html = ob_get_clean();
    $ok('render project show with task', strlen((string)$html) > 1000);

    // Cleanup FS
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($ppath, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) { $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname()); }
    @rmdir($ppath);
} catch (Throwable $e) {
    $ok('exception', false, $e->getMessage());
} finally {
    // cleanup DB in reverse
    foreach (array_reverse($cleanup) as [$table,$id]) {
        try { App\Core\Database::delete($table,'id=?',[$id]); } catch (Throwable $e) {}
    }
}

echo implode("\n", $lines) . "\n\n" . ($failed===0?'ALL OK':'FAILED: '.$failed) . "\n";
exit($failed===0?0:1);
