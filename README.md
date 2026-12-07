# OpenCode Enterprise (Instituto Oxfordshire)

Plataforma web modular (PHP nativo 8.2 + MariaDB) para administrar agentes IA, equipos multiagente, repositorios GitHub, skills, comandos, MCP, modelos, proyectos, seguridad, QA, monitoreo y automatizaciones integradas con OpenCode.

## Stack
- PHP 8.2 (XAMPP, `/opt/lampp/bin/php`) + PDO MySQL
- MariaDB 10.4
- MVC modular propio (sin Composer, sin Docker)
- UI: HTML/CSS/JS propio (dark/light, responsive)

## Módulos
Dashboard, Proyectos, Agentes IA, Equipos, Repositorios GitHub, Skills, Comandos, Servidores MCP, Modelos IA, Automatizaciones, Seguridad, Pruebas y QA, Monitor de actividad, Configuración, Perfil/Usuarios.

## Instalación / despliegue (local XAMPP)
```bash
sudo /opt/lampp/bin/php setup/install.php
# o
sudo bash setup/install.sh
```
El instalador crea BD/usuario, aplica migraciones, carga datos de referencia y despliega en `/opt/lampp/htdocs/opencode-enterprise/`.

- App: `https://10.10.20.62/opencode-enterprise/`
- Admin inicial: `admin@opencode.local` (contraseña generada aleatoria, guardada root-only en `/root/.opencode-enterprise-credentials`; cambio obligatorio al primer inicio).
- Storage privado: `/opt/lampp/var/opencode-enterprise`

## OpenCode (real)
- Agentes: exporta a `~/.config/opencode/agents/*.md` (formato OpenCode V2).
- Comandos: `~/.config/opencode/commands/*.md`.
- Skills: `~/.config/opencode/skills/<slug>/SKILL.md`.
- MCP: exporta `mcp.servers` en `~/.config/opencode/opencode.json` (hace backup previo; preserva claves existentes como `mcp.rea`).

## GitHub
- Sync real por GitHub API (metadatos, licencia, lenguajes, README extracto).
- Token opcional por entorno: `GITHUB_TOKEN` (o el nombre configurado en `GITHUB_TOKEN_ENV`). **Nunca guardar tokens en BD ni en código**.
- Estado "registrado" no implica integrado/importado.

## Seguridad
- Login con password hash (`password_hash`), CSRF, sesiones seguras (HttpOnly/SameSite/Secure por HTTPS), throttling de login, auditoría.
- Roles/permisos por módulo.
- Sin secretos en texto plano: tokens por variables de entorno.
- Exportación/generación no sobrescribe proyectos no vacíos.
- La consola web no ejecuta comandos arbitrarios del sistema (las automatizaciones registran evidencia real).

## Pruebas
```bash
/opt/lampp/bin/php tests/smoke.php
```
Verifica conexión BD, tablas, seeds mínimos, validez de `opencode.json` y render de controladores principales.

## Estructura
Ver `docs/architecture.md`.

## Licencias
Los repositorios del catálogo conservan su licencia original. No se marca integración/importación sin análisis real y decisión explícita.
