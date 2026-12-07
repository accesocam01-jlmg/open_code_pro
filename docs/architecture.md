# Arquitectura - OpenCode Enterprise

## Resumen
Aplicación PHP 8.2 nativa (MVC modular) servida por XAMPP/Apache, con MariaDB como persistencia.

## Capas
- `public/index.php`: front controller.
- `routes.php`: mapa de rutas.
- `app/Core/`: Router, Database (PDO), Auth, View, Validator, helpers.
- `app/Controllers/`: controladores por módulo (auth, dashboard, projects, agents, teams, repos, skills, commands, mcp, models, automations, security, qa, monitor, settings, users, profile, search, notifications).
- `app/Services/`: integración OpenCode (`OpenCodeExporter`), GitHub API (`GitHubService`), scaffolding de proyectos (`ProjectScaffolder`).
- `views/`: vistas PHP con layout/partials.
- `database/migrations` + `database/seeds`: esquema y datos de referencia.
- `storage/`: logs/cache/uploads/sessions (fuera del webroot en deploy).

## Datos (principales)
users/roles/permissions, models, agents/agent_skills/agent_mcp_servers, agent_teams/agent_team_members, projects/project_agents/project_skills, repositories/repository_analyses, skills, commands, mcp_servers, automations/executions, audit_logs, login_attempts, notifications, integrations, settings.

## Integración OpenCode
La plataforma genera archivos compatibles con OpenCode V2 y exporta MCP a `opencode.json` (merge seguro con backup). No ejecuta binarios MCP desconocidos.

## Seguridad
Hash de contraseñas, RBAC, CSRF, sesiones seguras, rate-limit login, auditoría, secretos por env vars, validación de entrada.

## Despliegue
`setup/install.sh`/`setup/install.php` despliega en XAMPP, aplica migraciones y seed idempotente.
