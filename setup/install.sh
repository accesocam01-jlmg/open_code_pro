#!/usr/bin/env bash
set -euo pipefail

# OpenCode Enterprise installer (XAMPP + MariaDB).
# - Reads MySQL root password from /root/.oxfordshire-credentials
# - Creates DB/user (least privilege)
# - Writes .env (root-only template values)
# - Runs migrations + seed
# - Deploys to /opt/lampp/htdocs/opencode-enterprise
# - Creates initial admin credentials (root-only)

APP_NAME="opencode-enterprise"
SRC_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DEPLOY_DIR="/opt/lampp/htdocs/${APP_NAME}"
STORAGE_DIR="/opt/lampp/var/${APP_NAME}"
PHP_BIN="/opt/lampp/bin/php"
MYSQL_BIN="/opt/lampp/bin/mysql"
CRED_FILE="/root/.oxfordshire-credentials"
ADMIN_CRED_FILE="/root/.opencode-enterprise-credentials"
ENV_FILE="${SRC_DIR}/.env"

if [[ $EUID -ne 0 ]]; then
  echo "Ejecuta este instalador como root." >&2
  exit 1
fi

if [[ ! -x "$PHP_BIN" ]]; then
  echo "No se encontró PHP en $PHP_BIN" >&2
  exit 1
fi
if [[ ! -x "$MYSQL_BIN" ]]; then
  echo "No se encontró MySQL/MariaDB client en $MYSQL_BIN" >&2
  exit 1
fi
if [[ ! -f "$CRED_FILE" ]]; then
  echo "No existe $CRED_FILE" >&2
  exit 1
fi

# shellcheck disable=SC1090
source "$CRED_FILE"
: "${MYSQL_ROOT_PASSWORD:?MYSQL_ROOT_PASSWORD no definido en $CRED_FILE}"

DB_NAME="opencode_enterprise"
DB_USER="oce_app"
DB_HOST="127.0.0.1"
DB_PORT="3306"

# Generate DB password if missing.
if [[ -f "$ENV_FILE" ]] && grep -q '^DB_PASS=' "$ENV_FILE"; then
  DB_PASS="$(grep '^DB_PASS=' "$ENV_FILE" | tail -n1 | cut -d= -f2-)"
fi
if [[ -z "${DB_PASS:-}" || "${DB_PASS}" == "change-me" ]]; then
  DB_PASS="$(openssl rand -base64 24 | tr -d '\n' | tr '/+' 'Aa' | cut -c1-24)"
fi

echo "[1/7] Creando base de datos y usuario..."
"$MYSQL_BIN" -u root -p"$MYSQL_ROOT_PASSWORD" -h "$DB_HOST" -P "$DB_PORT" <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
CREATE USER IF NOT EXISTS '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';
ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
ALTER USER '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES
  ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES
  ON \`${DB_NAME}\`.* TO '${DB_USER}'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL

echo "[2/7] Preparando almacenamiento privado en ${STORAGE_DIR}..."
mkdir -p "$STORAGE_DIR"/{logs,cache,generated,uploads}
chown -R daemon:daemon "$STORAGE_DIR"
chmod 770 "$STORAGE_DIR" "$STORAGE_DIR"/{logs,cache,generated,uploads}

echo "[3/7] Escribiendo .env..."
cat > "$ENV_FILE" <<ENV
APP_NAME="OpenCode Enterprise"
APP_ENV=production
APP_DEBUG=false
APP_TIMEZONE=America/Mexico_City
APP_URL=https://10.10.20.62/opencode-enterprise

DB_HOST=${DB_HOST}
DB_PORT=${DB_PORT}
DB_NAME=${DB_NAME}
DB_USER=${DB_USER}
DB_PASS=${DB_PASS}

STORAGE_PATH=${STORAGE_DIR}

OPENCODE_CONFIG_DIR=/home/oxylab/.config/opencode
OPENCODE_AGENTS_DIR=/home/oxylab/.config/opencode/agents
OPENCODE_COMMANDS_DIR=/home/oxylab/.config/opencode/commands
OPENCODE_SKILLS_DIR=/home/oxylab/.config/opencode/skills
OPENCODE_CONFIG_FILE=/home/oxylab/.config/opencode/opencode.json

GITHUB_TOKEN_ENV=GITHUB_TOKEN
GITHUB_API_URL=https://api.github.com

SESSION_NAME=oce_session
LOGIN_MAX_ATTEMPTS=5
LOGIN_WINDOW=900
ENV
chmod 640 "$ENV_FILE"
chown root:daemon "$ENV_FILE"

echo "[4/7] Ejecutando migraciones..."
cd "$SRC_DIR"
"$PHP_BIN" database/migrate.php

echo "[5/7] Ejecutando seed / administrador inicial..."
export ADMIN_EMAIL="${ADMIN_EMAIL:-admin@opencode.local}"
export ADMIN_NAME="${ADMIN_NAME:-Administrador}"
export CREDENTIALS_FILE="$ADMIN_CRED_FILE"
"$PHP_BIN" database/seed.php

echo "[6/7] Desplegando a ${DEPLOY_DIR}..."
mkdir -p "$DEPLOY_DIR"
SRC_REAL="$(cd "$SRC_DIR" && pwd -P)"
DST_REAL="$(cd "$DEPLOY_DIR" && pwd -P)"
if [[ "$SRC_REAL" != "$DST_REAL" ]]; then
  if command -v rsync >/dev/null 2>&1; then
    rsync -a --delete       --exclude '.env'       --exclude 'storage/'       --exclude '.git/'       "${SRC_DIR}/" "${DEPLOY_DIR}/"
  else
    # Fallback when rsync is unavailable.
    find "$DEPLOY_DIR" -mindepth 1 -maxdepth 1 ! -name '.env' ! -name 'storage' -exec rm -rf {} +
    cp -a "$SRC_DIR/." "$DEPLOY_DIR/"
    rm -rf "$DEPLOY_DIR/.git" "$DEPLOY_DIR/storage" "$DEPLOY_DIR/.env" 2>/dev/null || true
  fi
  # Keep a copy of .env in deploy dir (readable by web server group only).
  install -m 640 -o root -g daemon "$ENV_FILE" "${DEPLOY_DIR}/.env"
else
  echo "       Origen y destino son el mismo directorio; se omite copia."
  chown root:daemon "$ENV_FILE" 2>/dev/null || true
  chmod 640 "$ENV_FILE" 2>/dev/null || true
fi

# Ensure runtime storage is outside web root but linked path exists in config.
chown -R root:daemon "$DEPLOY_DIR"
find "$DEPLOY_DIR" -type d -exec chmod 750 {} \;
find "$DEPLOY_DIR" -type f -exec chmod 640 {} \;
chmod 750 "$DEPLOY_DIR/setup/install.sh" || true

# Make sure XAMPP can read app files.
chmod 755 "$DEPLOY_DIR"

echo "[7/7] Verificación rápida..."
"$PHP_BIN" -l "$DEPLOY_DIR/index.php" >/dev/null
curl -sk -o /tmp/oce-health.json -w "%{http_code}" "https://127.0.0.1/opencode-enterprise/api/health" | grep -q "200\|503" || true

echo
echo "Instalación completada."
echo "URL: https://10.10.20.62/opencode-enterprise/"
echo "Credenciales iniciales (root-only): ${ADMIN_CRED_FILE}"
echo "NOTA: cambia la contraseña en el primer inicio de sesión."
