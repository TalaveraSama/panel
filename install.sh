#!/bin/bash
# ============================================================
# PANEL-OS 1.0.2 — Instalador para aaPanel
# Administrador OSCam vía API (OSCam puede estar en otro server)
# ============================================================

set -e

GREEN='\033[0;32m'; RED='\033[0;31m'; YELLOW='\033[1;33m'; NC='\033[0m'
ok(){   echo -e "${GREEN}✅ $1${NC}"; }
err(){  echo -e "${RED}❌ $1${NC}"; }
warn(){ echo -e "${YELLOW}⚠️  $1${NC}"; }

echo "============================================"
echo " PANEL-OS 1.0.2 — Instalador aaPanel"
echo "============================================"
echo ""

# --- Verificar aaPanel ---
if [ ! -d "/www/server" ]; then
    err "aaPanel no detectado (/www/server no existe)"
    exit 1
fi
ok "aaPanel detectado"

# --- Datos ---
read -p "Dominio o carpeta del sitio (ej: panel.midominio.com): " DOMAIN
read -p "Base de datos MySQL [panelos]: " DB_NAME;  DB_NAME=${DB_NAME:-panelos}
read -p "Usuario MySQL [panelos]: "        DB_USER;  DB_USER=${DB_USER:-panelos}
read -s -p "Contraseña MySQL: "            DB_PASS; echo ""
echo ""
echo "--- Datos del servidor OSCam (remoto) ---"
read -p "Host/IP de OSCam: "               OS_HOST
read -p "Puerto WebIF (httpport) [8888]: " OS_PORT;  OS_PORT=${OS_PORT:-8888}
read -p "httpuser de OSCam: "              OS_USER
read -s -p "httppwd de OSCam: "            OS_PASS; echo ""

SITE_DIR="/www/wwwroot/$DOMAIN"

# --- Copiar archivos ---
mkdir -p "$SITE_DIR"
cp -r ./* "$SITE_DIR/" 2>/dev/null || true
cp .htaccess "$SITE_DIR/" 2>/dev/null || true
ok "Archivos copiados a $SITE_DIR"

# --- config.local.php ---
cat > "$SITE_DIR/config.local.php" <<EOF
<?php
return [
    'db_host' => 'localhost',
    'db_user' => '$DB_USER',
    'db_pass' => '$DB_PASS',
    'db_name' => '$DB_NAME',

    'oscam_scheme'  => 'http',
    'oscam_host'    => '$OS_HOST',
    'oscam_port'    => $OS_PORT,
    'oscam_user'    => '$OS_USER',
    'oscam_pass'    => '$OS_PASS',
    'oscam_timeout' => 8,

    'oscam_userfile' => 'oscam.user',
    'oscam_mode'     => 'remote',
];
EOF
chmod 640 "$SITE_DIR/config.local.php"
ok "config.local.php generado"

# --- Permisos ---
chown -R www:www "$SITE_DIR" 2>/dev/null || true
chmod -R 755 "$SITE_DIR"
chmod 640 "$SITE_DIR/config.local.php"
ok "Permisos configurados"

# --- Base de datos ---
MYSQL_BIN="/www/server/mysql/bin/mysql"
[ -x "$MYSQL_BIN" ] || MYSQL_BIN="mysql"

if $MYSQL_BIN -u "$DB_USER" -p"$DB_PASS" "$DB_NAME" < "$SITE_DIR/install.sql" 2>/dev/null; then
    ok "Base de datos importada"
else
    warn "No se pudo importar automáticamente."
    warn "Crea la BD '$DB_NAME' en aaPanel (Database → Add Database)"
    warn "e importa install.sql desde phpMyAdmin."
fi

echo ""
echo "============================================"
ok "INSTALACIÓN COMPLETADA"
echo "============================================"
echo ""
echo "🌐 Panel:  http://$DOMAIN/"
echo "👤 Login:  admin / admin123   (¡CÁMBIALA YA!)"
echo ""
echo "📡 En el servidor OSCam (oscam.conf → [webif]):"
echo "   httpport    = $OS_PORT"
echo "   httpuser    = $OS_USER"
echo "   httppwd     = ********"
echo "   httpallowed = 127.0.0.1,IP.DE.ESTE.SERVIDOR"
echo ""
warn "Requisitos PHP: extensiones curl, mysqli, xml (aaPanel → PHP → Install extensions)"
warn "Borra install.sql del sitio tras importar: rm $SITE_DIR/install.sql"
