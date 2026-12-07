<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Services\GitHubService;
use App\Services\NotificationService;

final class RepositoryController extends BaseController
{
    public function index(): void
    {
        $q = query_str('q');
        $status = query_str('status');
        $compat = query_str('compatibility');
        $page = max(1, query_int('page', 1));

        $where = ['1 = 1'];
        $params = [];
        if ($q !== '') {
            $where[] = '(full_name LIKE ? OR description LIKE ? OR category LIKE ? OR language LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like);
        }
        if ($status !== '') {
            $where[] = 'status = ?';
            $params[] = $status;
        }
        if ($compat !== '') {
            $where[] = 'compatibility = ?';
            $params[] = $compat;
        }
        $whereSql = implode(' AND ', $where);
        $total = (int) Database::value("SELECT COUNT(*) FROM repositories WHERE {$whereSql}", $params);
        $pager = paginate_data($total, $page, 15);
        $rows = Database::fetchAll(
            "SELECT * FROM repositories WHERE {$whereSql} ORDER BY full_name ASC LIMIT {$pager['perPage']} OFFSET {$pager['offset']}",
            $params
        );

        $this->render('repositories/index', [
            'title' => 'Repositorios GitHub · ' . config('app.name'),
            'pageTitle' => 'Repositorios GitHub',
            'pageSubtitle' => 'Catálogo registrado. La sincronización usa la API de GitHub; "registrado" no significa integrado.',
            'repositories' => $rows,
            'pager' => $pager,
            'filters' => ['q' => $q, 'status' => $status, 'compatibility' => $compat],
        ]);
    }

    public function show(array $params): void
    {
        $repo = $this->findOrFail($this->id($params));
        $analyses = Database::fetchAll(
            'SELECT ra.*, u.name AS user_name FROM repository_analyses ra LEFT JOIN users u ON u.id = ra.performed_by WHERE ra.repository_id = ? ORDER BY ra.created_at DESC LIMIT 10',
            [(int) $repo['id']]
        );
        $meta = json_decode((string) ($repo['metadata'] ?? ''), true);
        $this->render('repositories/show', [
            'title' => $repo['full_name'] . ' · ' . config('app.name'),
            'pageTitle' => $repo['full_name'],
            'pageSubtitle' => 'Ficha de repositorio y análisis de compatibilidad.',
            'breadcrumbs' => [['label' => 'Repositorios', 'url' => url('repositories')], ['label' => $repo['full_name']]],
            'repo' => $repo,
            'analyses' => $analyses,
            'meta' => is_array($meta) ? $meta : [],
        ]);
    }

    public function create(): void
    {
        $this->render('repositories/form', [
            'title' => 'Registrar repositorio · ' . config('app.name'),
            'pageTitle' => 'Registrar repositorio',
            'pageSubtitle' => 'Registra un repositorio por owner/repo. Luego puedes sincronizar con GitHub API.',
            'repo' => null,
        ]);
    }

    public function store(): void
    {
        verify_csrf();
        $fullName = trim(post_str('full_name'));
        $category = trim(post_str('category'));
        if (!preg_match('#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $fullName)) {
            flash_input($_POST);
            flash('danger', 'Formato inválido. Usa owner/repo.');
            redirect('repositories/create');
        }
        $exists = Database::fetch('SELECT id FROM repositories WHERE full_name = ?', [$fullName]);
        if ($exists) {
            flash('warning', 'El repositorio ya está registrado.');
            redirect('repositories/' . (int) $exists['id']);
        }
        $id = Database::insert('repositories', [
            'full_name' => $fullName,
            'html_url' => 'https://github.com/' . $fullName,
            'category' => $category ?: null,
            'status' => 'registered',
            'compatibility' => 'unassessed',
            'risk_level' => 'unknown',
            'created_by' => $this->currentUserId(),
            'created_at' => gmdate('Y-m-d H:i:s'),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
        audit('repository_registered', 'repository', $id, 'Repositorio registrado: ' . $fullName);
        flash('success', 'Repositorio registrado. Puedes sincronizarlo ahora.');
        redirect('repositories/' . $id);
    }

    public function sync(array $params): void
    {
        verify_csrf();
        $id = $this->id($params);
        $repo = $this->findOrFail($id);
        try {
            $this->doSync($repo);
        } catch (\Throwable $e) {
            $this->saveAnalysis((int)$repo['id'], 'sync', 'failed', 'Error de sincronización: '.$e->getMessage(), ['error'=>$e->getMessage()], null);
            NotificationService::notifyAdmins('repo_sync_failed', 'Fallo sync repo: '.$repo['full_name'], $e->getMessage(), 'repositories/'.$id);
            flash('danger', 'Error al sincronizar: ' . $e->getMessage());
            redirect('repositories/' . $id);
        }
        redirect('repositories/' . $id);
    }

    public function syncAll(): void
    {
        verify_csrf();
        $rows = Database::fetchAll("SELECT * FROM repositories ORDER BY id ASC");
        $ok = 0; $fail = 0;
        foreach ($rows as $repo) {
            try {
                $this->doSync($repo, true);
                $ok++;
            } catch (\Throwable $e) {
                $fail++;
                $this->saveAnalysis((int) $repo['id'], 'sync', 'failed', 'Error de sincronización: ' . $e->getMessage(), ['error' => $e->getMessage()], null);
                \App\Services\NotificationService::notifyAdmins('repo_sync_failed', 'Fallo sync repo: '.$repo['full_name'], $e->getMessage(), 'repositories/'.$repo['id']);
            }
        }
        audit('repositories_synced', 'repository', null, "Sincronización masiva: {$ok} ok, {$fail} fallos", ['ok' => $ok, 'fail' => $fail]);
        flash($fail > 0 ? 'warning' : 'success', "Sincronización finalizada: {$ok} ok, {$fail} con error.");
        redirect('repositories');
    }

    public function updateAnalysis(array $params): void
    {
        verify_csrf();
        $id = $this->id($params);
        $repo = $this->findOrFail($id);
        $compat = post_str('compatibility');
        $allowedCompat = ['direct','easy','intermediate','complex','not_recommended','unassessed'];
        $risk = post_str('risk_level');
        $allowedRisk = ['low','medium','high','unknown'];
        $status = post_str('status');
        $allowedStatus = ['registered','analyzed','imported','rejected'];

        $data = [
            'category' => post_str('category') ?: null,
            'compatibility' => in_array($compat, $allowedCompat, true) ? $compat : $repo['compatibility'],
            'compatibility_score' => ($_POST['compatibility_score'] ?? '') !== '' ? max(0, min(100, (int) $_POST['compatibility_score'])) : null,
            'risk_level' => in_array($risk, $allowedRisk, true) ? $risk : $repo['risk_level'],
            'reusable_features' => trim((string) ($_POST['reusable_features'] ?? '')) ?: null,
            'adaptation_steps' => trim((string) ($_POST['adaptation_steps'] ?? '')) ?: null,
            'status' => in_array($status, $allowedStatus, true) ? $status : $repo['status'],
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ];
        Database::update('repositories', $data, 'id = ?', [$id]);

        $summary = trim((string) ($_POST['analysis_summary'] ?? ''));
        if ($summary !== '' || $data['compatibility'] !== 'unassessed') {
            $this->saveAnalysis($id, 'manual_review', 'completed', $summary ?: 'Clasificación de compatibilidad actualizada.', [
                'compatibility' => $data['compatibility'],
                'risk_level' => $data['risk_level'],
                'category' => $data['category'],
                'reusable_features' => $data['reusable_features'],
                'adaptation_steps' => $data['adaptation_steps'],
            ], $data['compatibility_score']);
        }

        audit('repository_analyzed', 'repository', $id, 'Análisis/clasificación actualizada: ' . $repo['full_name']);
        flash('success', 'Análisis guardado.');
        redirect('repositories/' . $id);
    }

    private function doSync(array $repo, bool $quiet = false): void
    {
        $data = GitHubService::syncRepo((string) $repo['full_name']);
        $meta = json_decode((string) ($repo['metadata'] ?? ''), true);
        if (!is_array($meta)) $meta = [];
        $meta['github'] = [
            'pushed_at' => $data['pushed_at'] ?? null,
            'updated_at' => $data['updated_at_github'] ?? null,
            'archived' => $data['archived'] ?? false,
            'disabled' => $data['disabled'] ?? false,
            'visibility' => $data['visibility'] ?? null,
            'topics' => $data['topics'] ?? [],
        ];
        $meta['readme_excerpt'] = $data['readme'] ?? null;

        Database::update('repositories', [
            'full_name' => $data['full_name'],
            'html_url' => $data['html_url'],
            'description' => $data['description'],
            'default_branch' => $data['default_branch'],
            'license' => $data['license'],
            'language' => $data['language'],
            'languages' => json_encode($data['languages'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'stars' => $data['stars'],
            'forks' => $data['forks'],
            'open_issues' => $data['open_issues'],
            'topics' => json_encode($data['topics'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'metadata' => json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'last_synced_at' => gmdate('Y-m-d H:i:s'),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ], 'id = ?', [(int) $repo['id']]);

        $summary = 'Sincronizado desde GitHub API. Licencia: ' . ($data['license'] ?: 'no detectada') . '. Lenguaje principal: ' . ($data['language'] ?: 'N/A') . '.';
        $this->saveAnalysis((int) $repo['id'], 'github_sync', 'completed', $summary, [
            'languages' => $data['languages'],
            'topics' => $data['topics'],
            'stars' => $data['stars'],
            'forks' => $data['forks'],
            'open_issues' => $data['open_issues'],
            'license' => $data['license'],
        ], null);

        audit('repository_synced', 'repository', (int) $repo['id'], 'Repositorio sincronizado: ' . $data['full_name']);
        if (!$quiet) {
            flash('success', 'Repositorio sincronizado desde GitHub.');
        }
    }

    private function saveAnalysis(int $repoId, string $type, string $status, string $summary, array $findings, ?int $score): void
    {
        Database::insert('repository_analyses', [
            'repository_id' => $repoId,
            'analysis_type' => $type,
            'status' => $status,
            'summary' => $summary,
            'findings' => json_encode($findings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'score' => $score,
            'performed_by' => $this->currentUserId(),
            'started_at' => gmdate('Y-m-d H:i:s'),
            'finished_at' => gmdate('Y-m-d H:i:s'),
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    private function findOrFail(int $id): array
    {
        $row = Database::fetch('SELECT * FROM repositories WHERE id = ?', [$id]);
        if ($row === null) {
            abort(404, 'Repositorio no encontrado.');
        }
        return $row;
    }
}
