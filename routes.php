<?php
declare(strict_types=1);

use App\Controllers\AgentController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\ModelController;
use App\Controllers\ModuleController;
use App\Controllers\MonitorController;
use App\Controllers\NotificationController;
use App\Controllers\ProfileController;
use App\Controllers\ProjectController;
use App\Controllers\QaController;
use App\Controllers\RepositoryController;
use App\Controllers\SearchController;
use App\Controllers\SecurityController;
use App\Controllers\SettingsController;
use App\Controllers\SystemController;
use App\Controllers\TeamController;
use App\Controllers\UserController;
use App\Core\Router;

$router = new Router();

// Public
$router->get('/login', [AuthController::class, 'showLogin'], 'public');
$router->post('/login', [AuthController::class, 'login'], 'public');
$router->get('/api/health', [SystemController::class, 'health'], 'public');

// Authenticated
$router->get('/', [DashboardController::class, 'index']);
$router->post('/logout', [AuthController::class, 'logout']);

$router->get('/profile', [ProfileController::class, 'show']);
$router->post('/profile', [ProfileController::class, 'update']);
$router->get('/profile/password', [ProfileController::class, 'passwordForm']);
$router->post('/profile/password', [ProfileController::class, 'passwordUpdate']);

$router->get('/search', [SearchController::class, 'index']);

$router->get('/notifications', [NotificationController::class, 'index']);
$router->post('/notifications/read-all', [NotificationController::class, 'readAll']);
$router->post('/notifications/{id}/read', [NotificationController::class, 'read']);

// Projects
$router->get('/projects', [ProjectController::class, 'index'], 'projects.view');
$router->get('/projects/create', [ProjectController::class, 'create'], 'projects.create');
$router->post('/projects', [ProjectController::class, 'store'], 'projects.create');
$router->get('/projects/{id}', [ProjectController::class, 'show'], 'projects.view');
$router->get('/projects/{id}/edit', [ProjectController::class, 'edit'], 'projects.edit');
$router->post('/projects/{id}', [ProjectController::class, 'update'], 'projects.edit');
$router->post('/projects/{id}/delete', [ProjectController::class, 'destroy'], 'projects.delete');

// Agents
$router->get('/agents', [AgentController::class, 'index'], 'agents.view');
$router->get('/agents/create', [AgentController::class, 'create'], 'agents.manage');
$router->post('/agents', [AgentController::class, 'store'], 'agents.manage');
$router->get('/agents/{id}', [AgentController::class, 'show'], 'agents.view');
$router->get('/agents/{id}/edit', [AgentController::class, 'edit'], 'agents.manage');
$router->post('/agents/{id}', [AgentController::class, 'update'], 'agents.manage');
$router->post('/agents/{id}/delete', [AgentController::class, 'destroy'], 'agents.manage');
$router->post('/agents/{id}/generate', [AgentController::class, 'generate'], 'agents.manage');

// Teams
$router->get('/teams', [TeamController::class, 'index'], 'teams.view');
$router->get('/teams/create', [TeamController::class, 'create'], 'teams.manage');
$router->post('/teams', [TeamController::class, 'store'], 'teams.manage');
$router->get('/teams/{id}', [TeamController::class, 'show'], 'teams.view');
$router->get('/teams/{id}/edit', [TeamController::class, 'edit'], 'teams.manage');
$router->post('/teams/{id}', [TeamController::class, 'update'], 'teams.manage');
$router->post('/teams/{id}/delete', [TeamController::class, 'destroy'], 'teams.manage');
$router->post('/teams/{id}/generate', [TeamController::class, 'generate'], 'teams.manage');

// Models
$router->get('/models', [ModelController::class, 'index'], 'models.view');
$router->get('/models/create', [ModelController::class, 'create'], 'models.manage');
$router->post('/models', [ModelController::class, 'store'], 'models.manage');
$router->get('/models/{id}/edit', [ModelController::class, 'edit'], 'models.manage');
$router->post('/models/{id}', [ModelController::class, 'update'], 'models.manage');
$router->post('/models/{id}/delete', [ModelController::class, 'destroy'], 'models.manage');

// Repositories (GitHub catalog)
$router->get('/repositories', [RepositoryController::class, 'index'], 'repositories.view');
$router->get('/repositories/create', [RepositoryController::class, 'create'], 'repositories.manage');
$router->post('/repositories', [RepositoryController::class, 'store'], 'repositories.manage');
$router->post('/repositories/sync-all', [RepositoryController::class, 'syncAll'], 'repositories.manage');
$router->get('/repositories/{id}', [RepositoryController::class, 'show'], 'repositories.view');
$router->post('/repositories/{id}/sync', [RepositoryController::class, 'sync'], 'repositories.manage');
$router->post('/repositories/{id}/analysis', [RepositoryController::class, 'updateAnalysis'], 'repositories.manage');

// Catalog / platform modules (read-only for now)
$router->get('/skills', [ModuleController::class, 'skills'], 'skills.view');
$router->get('/skills/{id}', [ModuleController::class, 'skill'], 'skills.view');
$router->get('/commands', [ModuleController::class, 'commands'], 'commands.view');
$router->get('/commands/{id}', [ModuleController::class, 'command'], 'commands.view');
$router->get('/mcp', [ModuleController::class, 'mcp'], 'mcp.view');
$router->get('/mcp/{id}', [ModuleController::class, 'mcpServer'], 'mcp.view');
$router->get('/tools', [ModuleController::class, 'tools'], 'agents.view');
$router->get('/automations', [ModuleController::class, 'automations'], 'automations.view');

// Operations
$router->get('/security', [SecurityController::class, 'index'], 'security.view');
$router->get('/qa', [QaController::class, 'index'], 'qa.view');
$router->get('/monitor', [MonitorController::class, 'index'], 'monitor.view');

// Administration
$router->get('/users', [UserController::class, 'index'], 'users.view');
$router->get('/users/create', [UserController::class, 'create'], 'users.manage');
$router->post('/users', [UserController::class, 'store'], 'users.manage');
$router->get('/users/{id}/edit', [UserController::class, 'edit'], 'users.manage');
$router->post('/users/{id}', [UserController::class, 'update'], 'users.manage');
$router->post('/users/{id}/delete', [UserController::class, 'destroy'], 'users.manage');

$router->get('/settings', [SettingsController::class, 'index'], 'settings.manage');
$router->post('/settings', [SettingsController::class, 'update'], 'settings.manage');
$router->get('/system', [SystemController::class, 'index'], 'settings.manage');

return $router;
