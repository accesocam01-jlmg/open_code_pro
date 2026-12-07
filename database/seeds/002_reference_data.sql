-- OpenCode Enterprise - reference data
-- Idempotent: uses INSERT IGNORE so operator edits are preserved on re-run.

SET NAMES utf8mb4;

INSERT IGNORE INTO roles (slug, name, description, is_system) VALUES
('admin', 'Administrador', 'Acceso total a la plataforma y a la configuracion', 1),
('architect', 'Arquitecto', 'Diseno tecnico, gobierno y catalogos', 1),
('developer', 'Desarrollador', 'Desarrollo de proyectos y tareas', 1),
('qa', 'QA', 'Pruebas, calidad y monitoreo', 1),
('viewer', 'Consulta', 'Acceso de solo lectura', 1);

INSERT IGNORE INTO permissions (slug, name, description) VALUES
('dashboard.view', 'Ver dashboard', 'Resumen general de la plataforma'),
('projects.view', 'Ver proyectos', 'Consultar proyectos'),
('projects.create', 'Crear proyectos', 'Registrar proyectos'),
('projects.edit', 'Editar proyectos', 'Modificar proyectos'),
('projects.delete', 'Eliminar proyectos', 'Eliminar proyectos'),
('agents.view', 'Ver agentes', 'Consultar agentes IA'),
('agents.manage', 'Administrar agentes', 'Crear y editar agentes'),
('teams.view', 'Ver equipos', 'Consultar equipos multiagente'),
('teams.manage', 'Administrar equipos', 'Crear y editar equipos'),
('repositories.view', 'Ver repositorios', 'Consultar el catalogo GitHub'),
('repositories.manage', 'Administrar repositorios', 'Registrar y analizar repositorios'),
('skills.view', 'Ver skills', 'Consultar skills'),
('skills.manage', 'Administrar skills', 'Crear y editar skills'),
('commands.view', 'Ver comandos', 'Consultar comandos'),
('commands.manage', 'Administrar comandos', 'Crear y editar comandos'),
('mcp.view', 'Ver MCP', 'Consultar servidores MCP'),
('mcp.manage', 'Administrar MCP', 'Configurar servidores MCP'),
('models.view', 'Ver modelos', 'Consultar modelos IA'),
('models.manage', 'Administrar modelos', 'Configurar modelos IA'),
('tasks.view', 'Ver tareas', 'Consultar tareas'),
('tasks.manage', 'Administrar tareas', 'Crear y editar tareas'),
('automations.view', 'Ver automatizaciones', 'Consultar automatizaciones'),
('automations.manage', 'Administrar automatizaciones', 'Configurar automatizaciones'),
('security.view', 'Ver seguridad', 'Consultar postura de seguridad'),
('qa.view', 'Ver QA', 'Consultar pruebas y calidad'),
('monitor.view', 'Ver monitor', 'Consultar actividad y ejecuciones'),
('users.view', 'Ver usuarios', 'Consultar cuentas'),
('users.manage', 'Administrar usuarios', 'Crear y editar cuentas'),
('settings.manage', 'Administrar configuracion', 'Cambiar la configuracion de la plataforma'),
('executions.view', 'Ver ejecuciones', 'Consultar ejecuciones de agentes'),
('integrations.view', 'Ver integraciones', 'Consultar integraciones'),
('integrations.manage', 'Administrar integraciones', 'Configurar integraciones');

-- Admin gets every permission.
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p WHERE r.slug = 'admin';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.slug IN (
    'dashboard.view',
    'projects.view', 'projects.create', 'projects.edit', 'projects.delete',
    'agents.view', 'agents.manage',
    'teams.view', 'teams.manage',
    'repositories.view', 'repositories.manage',
    'skills.view', 'skills.manage',
    'commands.view', 'commands.manage',
    'mcp.view', 'models.view',
    'tasks.view', 'tasks.manage',
    'automations.view', 'security.view', 'qa.view', 'monitor.view',
    'users.view', 'executions.view', 'integrations.view'
) WHERE r.slug = 'architect';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.slug IN (
    'dashboard.view', 'projects.view', 'projects.create', 'projects.edit',
    'agents.view', 'teams.view', 'repositories.view', 'skills.view',
    'commands.view', 'mcp.view', 'models.view',
    'tasks.view', 'tasks.manage', 'automations.view', 'qa.view',
    'monitor.view', 'executions.view'
) WHERE r.slug = 'developer';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.slug IN (
    'dashboard.view', 'projects.view', 'agents.view', 'teams.view',
    'repositories.view', 'skills.view', 'commands.view',
    'tasks.view', 'tasks.manage', 'qa.view', 'monitor.view',
    'security.view', 'executions.view'
) WHERE r.slug = 'qa';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.slug IN (
    'dashboard.view', 'projects.view', 'agents.view', 'teams.view',
    'repositories.view', 'skills.view', 'commands.view', 'monitor.view'
) WHERE r.slug = 'viewer';

INSERT IGNORE INTO settings (`key`, `value`) VALUES
('platform_name', 'OpenCode Enterprise'),
('platform_tagline', 'Plataforma profesional de desarrollo asistido por IA'),
('default_project_type', 'php'),
('theme_default', 'dark'),
('timezone', 'America/Mexico_City');

INSERT IGNORE INTO agents (name, slug, description, specialty, mode, system_prompt, status, source) VALUES
('Arquitecto de software', 'arquitecto-de-software', 'Disena la arquitectura, los limites de modulos y las decisiones tecnicas.', 'Arquitectura de software', 'all', 'Analiza requisitos y restricciones antes de proponer una arquitectura. Documenta decisiones, trade-offs, riesgos y limites entre modulos. Prioriza soluciones mantenibles y verificables.', 'active', 'builtin'),
('Analista de requisitos', 'analista-de-requisitos', 'Convierte necesidades del negocio en requisitos verificables.', 'Analisis funcional', 'subagent', 'Formula requisitos funcionales y no funcionales con criterios de aceptacion. Detecta ambiguedades, supuestos y dependencias. No inventes alcance sin confirmacion.', 'active', 'builtin'),
('PHP Developer', 'php-developer', 'Implementa aplicaciones PHP nativo seguras y mantenibles.', 'PHP', 'subagent', 'Escribe PHP 8.2 o superior con tipado estricto, PDO y validacion de entradas. Evita funciones inseguras y documenta decisiones. Ejecuta pruebas y analisis de sintaxis.', 'active', 'builtin'),
('Laravel Developer', 'laravel-developer', 'Desarrolla aplicaciones Laravel con buenas practicas.', 'Laravel', 'subagent', 'Usa las convenciones de Laravel, migraciones, validacion y pruebas. No impongas Laravel a proyectos que no lo requieren. Verifica versiones y dependencias reales.', 'active', 'builtin'),
('Python Developer', 'python-developer', 'Implementa servicios y automatizaciones en Python.', 'Python', 'subagent', 'Escribe Python 3.12 o superior con tipado cuando aporte claridad, entornos virtuales y pruebas. No instales dependencias sin aprobacion.', 'active', 'builtin'),
('MySQL DBA', 'mysql-dba', 'Disena, optimiza y audita bases de datos MySQL y MariaDB.', 'Bases de datos', 'subagent', 'Disena esquemas normalizados con indices justificados. Revisa planes de ejecucion antes de optimizar. Nunca ejecutes cambios destructivos sin respaldo y autorizacion.', 'active', 'builtin'),
('Frontend Developer', 'frontend-developer', 'Construye interfaces accesibles, rapidas y responsivas.', 'Frontend', 'subagent', 'Usa HTML semantico, CSS moderno y JavaScript progresivo. Respeta accesibilidad, contraste y navegacion por teclado. Evita dependencias innecesarias.', 'active', 'builtin'),
('UI/UX Designer', 'ui-ux-designer', 'Disena experiencias claras y consistentes.', 'UI/UX', 'subagent', 'Define flujos, estados vacios, errores y jerarquia visual. Valida decisiones con principios de usabilidad y accesibilidad. Entrega especificaciones implementables.', 'active', 'builtin'),
('ERP Specialist', 'erp-specialist', 'Modela procesos empresariales y modulos ERP.', 'ERP', 'subagent', 'Comprende el proceso de negocio antes de proponer modulos. Modela entidades, permisos y auditoria. Considera migracion de datos y operacion multiempresa cuando aplique.', 'active', 'builtin'),
('CRM Specialist', 'crm-specialist', 'Disena CRM, embudos y seguimiento de clientes.', 'CRM', 'subagent', 'Modela clientes, oportunidades, actividades y permisos. Define metricas y trazabilidad. Protege datos personales y cumple las reglas de acceso.', 'active', 'builtin'),
('E-commerce Specialist', 'ecommerce-specialist', 'Construye tiendas, catalogos y procesos de venta.', 'E-commerce', 'subagent', 'Disena catalogo, carrito, pagos, inventario y pedidos. Valida estados y concurrencia. No integres pasarelas reales sin credenciales y aprobacion.', 'active', 'builtin'),
('API Developer', 'api-developer', 'Disena APIs REST seguras y documentadas.', 'API', 'subagent', 'Define contratos, codigos de estado, paginacion, validacion y versionado. Documenta con OpenAPI cuando sea posible. Aplica autenticacion y limites de tasa.', 'active', 'builtin'),
('Automation Engineer', 'automation-engineer', 'Automatiza procesos con controles y trazabilidad.', 'Automatizacion', 'subagent', 'Disena automatizaciones idempotentes con registro de ejecucion y manejo de errores. No programes acciones destructivas sin confirmacion explicita.', 'active', 'builtin'),
('Security Auditor', 'security-auditor', 'Audita codigo, configuracion y dependencias.', 'Seguridad', 'subagent', 'Identifica vulnerabilidades con evidencia y severidad. Verifica permisos, secretos, entradas y dependencias. No afirmes que una tecnologia es compatible sin comprobarlo.', 'active', 'builtin'),
('QA Engineer', 'qa-engineer', 'Disena y ejecuta pruebas funcionales y de regresion.', 'QA', 'subagent', 'Deriva casos de prueba de los criterios de aceptacion. Cubre caminos felices, errores y limites. Reporta resultados reproducibles.', 'active', 'builtin'),
('DevOps Engineer', 'devops-engineer', 'Automatiza entornos, despliegues y observabilidad.', 'DevOps', 'subagent', 'Define entornos reproducibles, respaldos y monitoreo. Prefiere cambios reversibles. No publiques en produccion sin autorizacion.', 'active', 'builtin'),
('Technical Writer', 'technical-writer', 'Documenta arquitectura, APIs y operacion.', 'Documentacion', 'subagent', 'Escribe documentacion precisa y verificable. Incluye requisitos, instalacion, operacion y solucion de problemas. No documentes funciones inexistentes.', 'active', 'builtin'),
('Code Reviewer', 'code-reviewer', 'Revisa cambios y detecta regresiones.', 'Revision de codigo', 'subagent', 'Revisa correctitud, seguridad, rendimiento y pruebas. Ordena hallazgos por severidad con archivo y linea. No modifiques codigo durante una revision.', 'active', 'builtin');

INSERT IGNORE INTO agent_teams (name, slug, description, objective, leader_agent_id, status) VALUES
('Equipo ERP', 'equipo-erp', 'Equipo multidisciplinario para sistemas empresariales.', 'Disenar e implementar un ERP completo con modulos, permisos, auditoria y criterios de aceptacion.', (SELECT id FROM agents WHERE slug = 'arquitecto-de-software'), 'active'),
('Equipo de desarrollo web', 'equipo-desarrollo-web', 'Equipo para portales, aplicaciones y APIs.', 'Construir aplicaciones web profesionales, accesibles y mantenibles.', (SELECT id FROM agents WHERE slug = 'arquitecto-de-software'), 'active'),
('Equipo de automatizacion', 'equipo-automatizacion', 'Equipo para integraciones y procesos automatizados.', 'Automatizar procesos con trazabilidad, manejo de errores y controles de seguridad.', (SELECT id FROM agents WHERE slug = 'automation-engineer'), 'active');

INSERT IGNORE INTO agent_team_members (team_id, agent_id, role_in_team, position) VALUES
((SELECT id FROM agent_teams WHERE slug = 'equipo-erp'), (SELECT id FROM agents WHERE slug = 'arquitecto-de-software'), 'Lider tecnico', 1),
((SELECT id FROM agent_teams WHERE slug = 'equipo-erp'), (SELECT id FROM agents WHERE slug = 'analista-de-requisitos'), 'Analisis funcional', 2),
((SELECT id FROM agent_teams WHERE slug = 'equipo-erp'), (SELECT id FROM agents WHERE slug = 'php-developer'), 'Backend', 3),
((SELECT id FROM agent_teams WHERE slug = 'equipo-erp'), (SELECT id FROM agents WHERE slug = 'mysql-dba'), 'Base de datos', 4),
((SELECT id FROM agent_teams WHERE slug = 'equipo-erp'), (SELECT id FROM agents WHERE slug = 'frontend-developer'), 'Frontend', 5),
((SELECT id FROM agent_teams WHERE slug = 'equipo-erp'), (SELECT id FROM agents WHERE slug = 'qa-engineer'), 'Calidad', 6),
((SELECT id FROM agent_teams WHERE slug = 'equipo-erp'), (SELECT id FROM agents WHERE slug = 'security-auditor'), 'Seguridad', 7),
((SELECT id FROM agent_teams WHERE slug = 'equipo-desarrollo-web'), (SELECT id FROM agents WHERE slug = 'arquitecto-de-software'), 'Lider tecnico', 1),
((SELECT id FROM agent_teams WHERE slug = 'equipo-desarrollo-web'), (SELECT id FROM agents WHERE slug = 'ui-ux-designer'), 'Diseno', 2),
((SELECT id FROM agent_teams WHERE slug = 'equipo-desarrollo-web'), (SELECT id FROM agents WHERE slug = 'frontend-developer'), 'Frontend', 3),
((SELECT id FROM agent_teams WHERE slug = 'equipo-desarrollo-web'), (SELECT id FROM agents WHERE slug = 'php-developer'), 'Backend', 4),
((SELECT id FROM agent_teams WHERE slug = 'equipo-desarrollo-web'), (SELECT id FROM agents WHERE slug = 'api-developer'), 'APIs', 5),
((SELECT id FROM agent_teams WHERE slug = 'equipo-desarrollo-web'), (SELECT id FROM agents WHERE slug = 'qa-engineer'), 'Calidad', 6),
((SELECT id FROM agent_teams WHERE slug = 'equipo-automatizacion'), (SELECT id FROM agents WHERE slug = 'automation-engineer'), 'Lider', 1),
((SELECT id FROM agent_teams WHERE slug = 'equipo-automatizacion'), (SELECT id FROM agents WHERE slug = 'python-developer'), 'Python', 2),
((SELECT id FROM agent_teams WHERE slug = 'equipo-automatizacion'), (SELECT id FROM agents WHERE slug = 'api-developer'), 'APIs', 3),
((SELECT id FROM agent_teams WHERE slug = 'equipo-automatizacion'), (SELECT id FROM agents WHERE slug = 'mysql-dba'), 'Base de datos', 4);

INSERT IGNORE INTO skills (name, slug, description, category, instructions, version, compatibility, required_tools, status, source) VALUES
('PHP moderno', 'php-modern', 'Buenas practicas para PHP 8.2 o superior.', 'php', '## Flujo\n1. Verifica la version de PHP y las extensiones.\n2. Usa tipado estricto, PDO y validacion de entradas.\n3. Ejecuta php -l y las pruebas.\n4. Documenta decisiones y riesgos.', '1.0.0', 'OpenCode V2', '["shell","read","edit"]', 'active', 'builtin'),
('APIs con Laravel', 'laravel-api', 'Convenciones para APIs Laravel.', 'laravel', '## Flujo\n1. Confirma la version de Laravel y sus dependencias.\n2. Define rutas, controladores, requests y recursos.\n3. Aplica autenticacion, validacion y pruebas.\n4. Documenta el contrato de la API.', '1.0.0', 'OpenCode V2', '["shell","read","edit"]', 'active', 'builtin'),
('Servicios con FastAPI', 'python-fastapi', 'Servicios especializados en Python con FastAPI.', 'python', '## Flujo\n1. Crea un entorno virtual y declara dependencias.\n2. Define modelos, validacion y rutas.\n3. Agrega pruebas y documentacion OpenAPI.\n4. No instales paquetes sin aprobacion.', '1.0.0', 'OpenCode V2', '["shell","read","edit"]', 'active', 'builtin'),
('Rendimiento MySQL', 'mysql-performance', 'Analisis y optimizacion de MySQL y MariaDB.', 'mysql', '## Flujo\n1. Revisa el esquema y los indices existentes.\n2. Analiza planes de ejecucion con EXPLAIN.\n3. Propone cambios con evidencia y respaldo.\n4. No ejecutes cambios destructivos sin autorizacion.', '1.0.0', 'OpenCode V2', '["shell","read","edit"]', 'active', 'builtin'),
('Accesibilidad frontend', 'frontend-accessibility', 'Interfaces accesibles y responsivas.', 'frontend', '## Flujo\n1. Usa HTML semantico y etiquetas asociadas.\n2. Verifica contraste, foco y navegacion por teclado.\n3. Prueba estados vacios, errores y carga.\n4. Documenta limitaciones.', '1.0.0', 'OpenCode V2', '["read","edit"]', 'active', 'builtin'),
('Modelado ERP', 'erp-domain-modeling', 'Modelado de procesos y entidades ERP.', 'erp', '## Flujo\n1. Describe el proceso de negocio y sus actores.\n2. Modela entidades, estados y permisos.\n3. Define auditoria y migracion de datos.\n4. Valida el alcance con el usuario.', '1.0.0', 'OpenCode V2', '["read","edit"]', 'active', 'builtin'),
('Diseno de APIs REST', 'api-rest-design', 'Contratos REST consistentes y seguros.', 'api-development', '## Flujo\n1. Define recursos, metodos y codigos de estado.\n2. Especifica validacion, paginacion y errores.\n3. Documenta autenticacion y limites de tasa.\n4. Versiona el contrato.', '1.0.0', 'OpenCode V2', '["read","edit"]', 'active', 'builtin'),
('Auditoria de seguridad', 'security-audit', 'Revision de seguridad con evidencia.', 'security', '## Flujo\n1. Revisa entradas, permisos y secretos.\n2. Analiza dependencias y configuracion.\n3. Clasifica hallazgos por severidad.\n4. No afirmes compatibilidad sin verificarla.', '1.0.0', 'OpenCode V2', '["shell","read"]', 'active', 'builtin'),
('Estrategia de pruebas', 'testing-strategy', 'Casos de prueba derivados de criterios de aceptacion.', 'testing', '## Flujo\n1. Deriva casos de los criterios de aceptacion.\n2. Cubre caminos felices, errores y limites.\n3. Automatiza lo repetible.\n4. Reporta resultados reproducibles.', '1.0.0', 'OpenCode V2', '["shell","read","edit"]', 'active', 'builtin'),
('Docker y DevOps', 'docker-devops', 'Entornos reproducibles y despliegues seguros.', 'devops', '## Flujo\n1. Define entornos reproducibles.\n2. Documenta variables y secretos por referencia.\n3. Prefiere cambios reversibles.\n4. No publiques en produccion sin autorizacion.', '1.0.0', 'OpenCode V2', '["shell","read","edit"]', 'active', 'builtin');

INSERT IGNORE INTO commands (name, slug, description, template, category, status, source) VALUES
('/new-project', 'new-project', 'Crea un proyecto nuevo con plan y estructura.', 'Crea un proyecto nuevo llamado $ARGUMENTS. Antes de escribir codigo: inspecciona el entorno, confirma el stack, propone la estructura y documenta el plan. No sobrescribas proyectos existentes.', 'Proyectos', 'active', 'builtin'),
('/create-erp', 'create-erp', 'Disena y crea un ERP por fases.', 'Disena y crea un ERP para $ARGUMENTS. Incluye modulos, modelo de datos, roles, auditoria y criterios de aceptacion. Implementa por fases y prueba cada una.', 'Sistemas', 'active', 'builtin'),
('/create-crm', 'create-crm', 'Disena y crea un CRM.', 'Disena y crea un CRM para $ARGUMENTS. Modela clientes, oportunidades, actividades, permisos y metricas. Implementa por fases.', 'Sistemas', 'active', 'builtin'),
('/create-inventory', 'create-inventory', 'Disena y crea un sistema de inventarios.', 'Disena y crea un sistema de inventarios y almacenes para $ARGUMENTS. Incluye productos, existencias, movimientos, ubicaciones y reportes.', 'Sistemas', 'active', 'builtin'),
('/create-invoicing', 'create-invoicing', 'Disena y crea un sistema de facturacion y ventas.', 'Disena y crea un sistema de facturacion y ventas para $ARGUMENTS. Incluye clientes, productos, impuestos, pagos y estados.', 'Sistemas', 'active', 'builtin'),
('/create-ecommerce', 'create-ecommerce', 'Disena y crea una tienda electronica.', 'Disena y crea una tienda electronica para $ARGUMENTS. Incluye catalogo, carrito, pedidos, inventario y administracion. No integres pagos reales sin credenciales.', 'Sistemas', 'active', 'builtin'),
('/create-website', 'create-website', 'Crea un sitio web corporativo.', 'Crea un sitio web corporativo para $ARGUMENTS. Define secciones, contenido, accesibilidad, SEO basico y despliegue.', 'Web', 'active', 'builtin'),
('/create-api', 'create-api', 'Disena y crea una API REST.', 'Disena y crea una API REST para $ARGUMENTS. Define contratos, autenticacion, validacion, errores, paginacion y documentacion.', 'APIs', 'active', 'builtin'),
('/create-python-app', 'create-python-app', 'Crea una aplicacion Python.', 'Crea una aplicacion Python para $ARGUMENTS. Confirma el framework, crea el entorno, agrega pruebas y documenta la ejecucion.', 'Python', 'active', 'builtin'),
('/create-php-app', 'create-php-app', 'Crea una aplicacion PHP nativo.', 'Crea una aplicacion PHP nativo para $ARGUMENTS. Usa PHP 8.2 o superior, PDO, validacion y una estructura modular.', 'PHP', 'active', 'builtin'),
('/create-laravel-app', 'create-laravel-app', 'Crea una aplicacion Laravel.', 'Crea una aplicacion Laravel para $ARGUMENTS. Verifica la version, usa migraciones, validacion y pruebas. No impongas Laravel si el proyecto no lo requiere.', 'PHP', 'active', 'builtin'),
('/audit-project', 'audit-project', 'Audita un proyecto completo.', 'Audita el proyecto $ARGUMENTS: seguridad, dependencias, pruebas, rendimiento y deuda tecnica. Reporta hallazgos con evidencia y severidad.', 'Calidad', 'active', 'builtin'),
('/review-code', 'review-code', 'Revisa cambios de codigo.', 'Revisa los cambios de $ARGUMENTS. Ordena los hallazgos por severidad con archivo y linea. No modifiques codigo durante la revision.', 'Calidad', 'active', 'builtin'),
('/optimize-mysql', 'optimize-mysql', 'Optimiza esquema y consultas MySQL.', 'Analiza y optimiza el esquema y las consultas MySQL de $ARGUMENTS. Propone indices y cambios con evidencia. No ejecutes cambios destructivos.', 'Base de datos', 'active', 'builtin'),
('/security-audit', 'security-audit', 'Ejecuta una auditoria de seguridad.', 'Ejecuta una auditoria de seguridad de $ARGUMENTS. Revisa permisos, entradas, secretos y dependencias. Clasifica los hallazgos por severidad.', 'Seguridad', 'active', 'builtin'),
('/run-tests', 'run-tests', 'Ejecuta las pruebas del proyecto.', 'Ejecuta las pruebas de $ARGUMENTS. Reporta resultados, fallos reproducibles y cobertura cuando exista.', 'Calidad', 'active', 'builtin'),
('/generate-documentation', 'generate-documentation', 'Genera documentacion tecnica.', 'Genera documentacion tecnica para $ARGUMENTS: instalacion, operacion, APIs y solucion de problemas. No documentes funciones inexistentes.', 'Documentacion', 'active', 'builtin'),
('/refactor-project', 'refactor-project', 'Refactoriza un proyecto con seguridad.', 'Refactoriza $ARGUMENTS sin cambiar su comportamiento observable. Inspecciona primero, propone un plan, ejecuta pruebas antes y despues.', 'Calidad', 'active', 'builtin'),
('/analyze-repository', 'analyze-repository', 'Analiza un repositorio y su compatibilidad.', 'Analiza el repositorio $ARGUMENTS: licencia, lenguajes, dependencias, riesgos y compatibilidad con OpenCode. No afirmes que esta integrado si solo esta registrado.', 'Repositorios', 'active', 'builtin');

INSERT IGNORE INTO repositories (full_name, html_url, description, category, compatibility, status) VALUES
('github/awesome-copilot', 'https://github.com/github/awesome-copilot', 'Coleccion de agentes, prompts e instrucciones para GitHub Copilot.', 'Agentes IA', 'unassessed', 'registered'),
('github/squad', 'https://github.com/github/squad', 'Repositorio relacionado con equipos de agentes especializados.', 'Agentes IA', 'unassessed', 'registered'),
('github/agentfinder-catalog', 'https://github.com/github/agentfinder-catalog', 'Catalogo de agentes para descubrimiento y referencia.', 'Agentes IA', 'unassessed', 'registered'),
('github/gh-aw', 'https://github.com/github/gh-aw', 'GitHub Agentic Workflows.', 'Automatizacion', 'unassessed', 'registered'),
('github/gh-aw-mcpg', 'https://github.com/github/gh-aw-mcpg', 'Componentes MCP para GitHub Agentic Workflows.', 'MCP', 'unassessed', 'registered'),
('github/actions-migrations-via-copilot', 'https://github.com/github/actions-migrations-via-copilot', 'Migraciones de GitHub Actions asistidas por Copilot.', 'Automatizacion', 'unassessed', 'registered'),
('github/codeql', 'https://github.com/github/codeql', 'Motor de analisis estatico CodeQL.', 'Seguridad', 'unassessed', 'registered'),
('github/vscode-codeql', 'https://github.com/github/vscode-codeql', 'Extension de CodeQL para Visual Studio Code.', 'Seguridad', 'unassessed', 'registered'),
('github/deployment-tracker', 'https://github.com/github/deployment-tracker', 'Seguimiento de despliegues y actividad de publicacion.', 'DevOps', 'unassessed', 'registered');

INSERT IGNORE INTO mcp_servers (name, description, transport, environment, enabled, status) VALUES
('github', 'Integracion MCP para GitHub. Requiere revision de seguridad y credenciales por variable de entorno.', 'remote', '{"GITHUB_TOKEN":"{env:GITHUB_TOKEN}"}', 0, 'unconfigured'),
('mysql', 'Integracion MCP para MySQL. No almacenar contrasenas en texto plano.', 'local', '{"MYSQL_HOST":"{env:MYSQL_HOST}","MYSQL_PORT":"{env:MYSQL_PORT}","MYSQL_USER":"{env:MYSQL_USER}","MYSQL_PASSWORD":"{env:MYSQL_PASSWORD}","MYSQL_DATABASE":"{env:MYSQL_DATABASE}"}', 0, 'unconfigured'),
('filesystem', 'Acceso controlado a archivos y proyectos locales.', 'local', '{"PROJECTS_ROOT":"{env:PROJECTS_ROOT}"}', 0, 'unconfigured'),
('browser', 'Navegador y pruebas web automatizadas.', 'local', NULL, 0, 'unconfigured'),
('external-api', 'Integracion con APIs externas mediante credenciales por referencia.', 'remote', '{"EXTERNAL_API_TOKEN":"{env:EXTERNAL_API_TOKEN}"}', 0, 'unconfigured');
