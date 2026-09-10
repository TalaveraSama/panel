#!/bin/bash
# ============================================================
# PANEL-OS 2.0.0 — Instalador para aaPanel
# ============================================================

set -e

GREEN='\033[0;32m'; RED='\033[0;31m'; YELLOW='\033[1;33m'; NC='\033[0m'
ok(){   echo -e "${GREEN}✅ $1${NC}"; }
err(){  echo -e "${RED}❌ $1${NC}"; }
warn(){ echo -e "${YELLOW}⚠️  $1${NC}"; }

echo "============================================"
echo " PANEL-OS 2.0.0 — Instalador aaPanel"
echo "============================================"
echo ""

if [ ! -d "/www/server" ]; then
    err "aaPanel no detectado (/www/server no existe)"
    exit 1
fi
ok "aaPanel detectado"

read -p "Dominio o carpeta del sitio: " DOMAIN
read -p "Base de datos MySQL [panelos2]: " DB_NAME;  DB_NAME=${DB_NAME:-panelos2}
read -p "Usuario MySQL [panelos2]: "        DB_USER;  DB_USER=${DB_USER:-panelos2}
read -s -p "Contraseña MySQL: "             DB_PASS; echo ""
echo ""
echo "--- Servidor OSCam (remoto) ---"
read -p "Host/IP de OSCam: "               OS_HOST
read -p "Puerto WebIF (httpport) [8888]: " OS_PORT;  OS_PORT=${OS_PORT:-8888}
read -p "httpuser: "                       OS_USER
read -s -p "httppwd: "                     OS_PASS; echo ""

SITE_DIR="/www/wwwroot/$DOMAIN"

mkdir -p "$SITE_DIR"
cp -r ./* "$SITE_DIR/" 2>/dev/null || true
cp .htaccess "$SITE_DIR/" 2>/dev/null || true
ok "Archivos copiados a $SITE_DIR"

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
];
EOF
chmod 640 "$SITE_DIR/config.local.php"
ok "config.local.php generado"

chown -R www:www "$SITE_DIR" 2>/dev/null || true
chmod -R 755 "$SITE_DIR"
chmod 640 "$SITE_DIR/config.local.php"
ok "Permisos configurados"

MYSQL_BIN="/www/server/mysql/bin/mysql"
[ -x "$MYSQL_BIN" ] || MYSQL_BIN="mysql"

if $MYSQL_BIN -u "$DB_USER" -p"$DB_PASS" "$DB_NAME" < "$SITE_DIR/install.sql" 2>/dev/null; then
    ok "Base de datos importada"
    rm -f "$SITE_DIR/install.sql"
else
    warn "No se pudo importar automáticamente."
    warn "Crea la BD '$DB_NAME' en aaPanel e importa install.sql desde phpMyAdmin."
fi

echo ""
echo "============================================"
ok "INSTALACIÓN COMPLETADA"
echo "============================================"
echo ""
echo "🌐 Panel:      http://$DOMAIN/"
echo "🧪 Verificar:  http://$DOMAIN/check.php"
echo "👤 Login:      admin / admin123   (¡CÁMBIALA YA!)"
echo ""
echo "📡 En el servidor OSCam (oscam.conf → [webif]):"
echo "   httpallowed = 127.0.0.1,IP.DE.ESTE.SERVIDOR"
echo ""
warn "PHP requiere extensiones: mysqli, curl, xml"
