# Seguridad

- Credenciales de BD/app en `.env` (no versionado) o variables de entorno.
- Tokens externos (GitHub, etc.) solo por variables de entorno (`GITHUB_TOKEN_ENV` configurable). Nunca en BD/código.
- Contraseñas con `password_hash` (bcrypt/argon según PHP), cambio obligatorio inicial.
- CSRF en formularios POST.
- Sesiones: HttpOnly, SameSite=Lax, Secure en HTTPS.
- Throttling de login + registro en `login_attempts` y `audit_logs`.
- RBAC por roles/permisos.
- Exportaciones OpenCode: backup antes de escribir `opencode.json`; no sobrescribe proyectos no vacíos.
- La UI no ejecuta comandos arbitrarios del sistema. Acciones destructivas requieren confirmación.
- Revisar permisos de `/opt/lampp/htdocs/opencode-enterprise/.env` y `/opt/lampp/var/opencode-enterprise`.
