<?php
declare(strict_types=1);
// Safe automation runner for system cron. Executes ONLY allowlisted internal commands.
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['HTTPS'] = $_SERVER['HTTPS'] ?? 'off';
$_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '/';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/cli';
require __DIR__ . '/../app/bootstrap.php';

$allowed = [
    'php tests/smoke.php' => [PHP_BINARY ?: '/opt/lampp/bin/php', BASE_PATH . '/tests/smoke.php'],
    'php database/migrate.php' => [PHP_BINARY ?: '/opt/lampp/bin/php', BASE_PATH . '/database/migrate.php'],
];

$rows = App\Core\Database::fetchAll("SELECT * FROM automations WHERE enabled = 1 ORDER BY id ASC");
$ran = 0; $skipped = 0;
foreach ($rows as $a) {
    $cmd = trim((string)($a['command_text'] ?? ''));
    $now = gmdate('Y-m-d H:i:s');
    if ($cmd === '' || !isset($allowed[$cmd])) {
        $skipped++;
        continue;
    }
    $spec = $allowed[$cmd];
    $desc = [1 => ['pipe','w'], 2 => ['pipe','w']];
    $proc = proc_open($spec, $desc, $pipes, BASE_PATH, null);
    $out = ''; $err = ''; $code = -1;
    if (is_resource($proc)) {
        $out = stream_get_contents($pipes[1]); fclose($pipes[1]);
        $err = stream_get_contents($pipes[2]); fclose($pipes[2]);
        $code = proc_close($proc);
    }
    $execStatus = ($code === 0) ? 'completed' : 'failed';
    $autoStatus = ($code === 0) ? 'success' : 'failed';
    $result = "cron: " . $cmd . " (exit=" . $code . ")\n" . trim(substr((string)$out, 0, 2000));
    if ($err) $result .= "\nERR: " . trim(substr((string)$err, 0, 1000));
    App\Core\Database::insert('executions', [
        'project_id'=>null,'automation_id'=>(int)$a['id'],'agent_id'=>null,'trigger_type'=>'cron',
        'input'=>'Cron: '.$a['name'],'status'=>$execStatus,'output'=>$result,
        'error'=>$err ? substr((string)$err,0,2000) : null,'started_at'=>$now,'finished_at'=>gmdate('Y-m-d H:i:s'),
        'triggered_by'=>null,'created_at'=>$now,
    ]);
    App\Core\Database::update('automations', ['last_run_at'=>$now,'last_result'=>substr($result,0,1000),'status'=>$autoStatus,'updated_at'=>$now], 'id=?', [(int)$a['id']]);
        audit('automation_cron_run','automation',(int)$a['id'],'Automatización ejecutada por cron: '.$a['name'], ['status'=>$autoStatus,'exit'=>$code]);
    if ($execStatus === 'failed') {
        App\Services\NotificationService::notifyAdmins('automation_failed', 'Automatización fallida: '.$a['name'], substr($result,0,300), 'automations/'.(int)$a['id']);
    }
    $ran++;
}
$overdue = App\Services\NotificationService::checkOverdueTasks();
echo "ran=$ran skipped=$skipped overdue_notified=$overdue\n";
