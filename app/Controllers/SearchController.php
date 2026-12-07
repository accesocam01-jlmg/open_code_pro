<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;

final class SearchController extends BaseController
{
    public function index(): void
    {
        $q = query_str('q');
        $groups = [];
        if (mb_strlen($q) >= 2) {
            $like = '%' . $q . '%';
            $groups[] = [
                'label' => 'Proyectos',
                'icon' => 'folder',
                'route' => 'projects',
                'items' => $this->mapItems(
                    Database::fetchAll(
                        'SELECT id, name AS title, description AS subtitle FROM projects
                         WHERE name LIKE ? OR description LIKE ? OR technologies LIKE ?
                         ORDER BY updated_at DESC LIMIT 6',
                        [$like, $like, $like]
                    ),
                    'projects/'
                ),
            ];
            $groups[] = [
                'label' => 'Agentes IA',
                'icon' => 'sparkles',
                'route' => 'agents',
                'items' => $this->mapItems(
                    Database::fetchAll(
                        'SELECT id, name AS title, specialty AS subtitle FROM agents
                         WHERE name LIKE ? OR description LIKE ? OR specialty LIKE ?
                         ORDER BY name LIMIT 6',
                        [$like, $like, $like]
                    ),
                    'agents/'
                ),
            ];
            $groups[] = [
                'label' => 'Equipos',
                'icon' => 'network',
                'route' => 'teams',
                'items' => $this->mapItems(
                    Database::fetchAll(
                        'SELECT id, name AS title, objective AS subtitle FROM agent_teams
                         WHERE name LIKE ? OR description LIKE ? OR objective LIKE ?
                         ORDER BY name LIMIT 6',
                        [$like, $like, $like]
                    ),
                    'teams/'
                ),
            ];
            $groups[] = [
                'label' => 'Repositorios',
                'icon' => 'github',
                'route' => 'repositories',
                'items' => $this->mapItems(
                    Database::fetchAll(
                        'SELECT id, full_name AS title, description AS subtitle FROM repositories
                         WHERE full_name LIKE ? OR description LIKE ? OR category LIKE ?
                         ORDER BY full_name LIMIT 6',
                        [$like, $like, $like]
                    ),
                    'repositories/'
                ),
            ];
            $groups[] = [
                'label' => 'Skills',
                'icon' => 'layers',
                'route' => 'skills',
                'items' => $this->mapItems(
                    Database::fetchAll(
                        'SELECT id, name AS title, description AS subtitle FROM skills
                         WHERE name LIKE ? OR description LIKE ? OR category LIKE ?
                         ORDER BY name LIMIT 6',
                        [$like, $like, $like]
                    ),
                    'skills/'
                ),
            ];
            $groups[] = [
                'label' => 'Comandos',
                'icon' => 'terminal',
                'route' => 'commands',
                'items' => $this->mapItems(
                    Database::fetchAll(
                        'SELECT id, name AS title, description AS subtitle FROM commands
                         WHERE name LIKE ? OR description LIKE ? OR category LIKE ?
                         ORDER BY name LIMIT 6',
                        [$like, $like, $like]
                    ),
                    'commands/'
                ),
            ];
            if (Auth::can('users.view')) {
                $groups[] = [
                    'label' => 'Usuarios',
                    'icon' => 'users',
                    'route' => 'users',
                    'items' => $this->mapItems(
                        Database::fetchAll(
                            'SELECT id, name AS title, email AS subtitle FROM users
                             WHERE name LIKE ? OR email LIKE ? ORDER BY name LIMIT 6',
                            [$like, $like]
                        ),
                        'users/'
                    ),
                ];
            }
        }

        $total = array_sum(array_map(static fn (array $g): int => count($g['items']), $groups));

        $this->render('search/index', [
            'title' => 'Buscar · ' . config('app.name'),
            'pageTitle' => 'Búsqueda global',
            'pageSubtitle' => $q === '' ? 'Encuentra proyectos, agentes, repositorios, skills y comandos.' : 'Resultados para “' . $q . '”.',
            'q' => $q,
            'groups' => $groups,
            'total' => $total,
        ]);
    }

    private function mapItems(array $rows, string $urlPrefix): array
    {
        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'title' => (string) $row['title'],
            'subtitle' => (string) ($row['subtitle'] ?? ''),
            'url' => url($urlPrefix . (int) $row['id']),
        ], $rows);
    }
}
