#!/bin/bash

# Script rápido de instalación para aaPanel
# NCam Panel - Instalación automatizada

echo "🚀 INSTALACIÓN NCam PANEL PARA AAPANEL"
echo "======================================"
echo ""

# Colores
GREEN='\033[0;32m'
RED='\033[0;31m'
YELLOW='\033[1;33m'
NC='\033[0m'

print_success() { echo -e "${GREEN}✅ $1${NC}"; }
print_error() { echo -e "${RED}❌ $1${NC}"; }
print_warning() { echo -e "${YELLOW}⚠️ $1${NC}"; }

# Verificar aaPanel
if [ ! -d "/www/server" ]; then
    print_error "aaPanel no detectado. Este script requiere aaPanel instalado."
    exit 1
fi

print_success "aaPanel detectado correctamente"

# Solicitar información
read -p "Introduce tu dominio o IP para el panel: " DOMAIN
read -p "Introduce el nombre de la base de datos: " DB_NAME
read -p "Introduce el usuario MySQL: " DB_USER
read -s -p "Introduce la contraseña MySQL: " DB_PASS
echo ""

# Crear sitio
SITE_DIR="/www/wwwroot/$DOMAIN"
mkdir -p "$SITE_DIR"
print_success "Directorio creado: $SITE_DIR"

# Copiar archivos
if [ -d "assets" ] && [ -f "index.html" ]; then
    cp -r . "$SITE_DIR/"
    print_success "Archivos copiados al sitio"
else
    print_error "Archivos del panel no encontrados"
    exit 1
fi

# Configurar permisos
chown -R www:www "$SITE_DIR"
chmod -R 755 "$SITE_DIR"
mkdir -p "$SITE_DIR/logs"
chmod 777 "$SITE_DIR/logs"
print_success "Permisos configurados"

# Crear base de datos (requiere configuración manual en aaPanel)
print_warning "NOTA: Crea la base de datos '$DB_NAME' y usuario '$DB_USER' en aaPanel:"
print_warning "1. Ve a Database en aaPanel"
print_warning "2. Añade la base de datos y usuario"
print_warning "3. Importa el archivo install.sql"

# Actualizar configuración
sed -i "s/'ncam_user'/'$DB_USER'/g" "$SITE_DIR/api/config.php"
sed -i "s/'ncam_password_2024'/'$DB_PASS'/g" "$SITE_DIR/api/config.php"
sed -i "s/'ncam_panel'/'$DB_NAME'/g" "$SITE_DIR/api/config.php"
print_success "Configuración actualizada"

echo ""
echo "🎉 INSTALACIÓN BÁSICA COMPLETADA"
echo "================================"
echo ""
echo "📋 PRÓXIMOS PASOS:"
echo "1. ✅ Crear sitio web en aaPanel (si no está creado)"
echo "2. ✅ Crear base de datos MySQL en aaPanel"
echo "3. ✅ Importar install.sql en phpMyAdmin"
echo "4. ✅ Acceder a: http://$DOMAIN/"
echo ""
echo "👤 CREDENCIALES:"
echo "   Admin: admin / admin123"
echo "   Revendedor: revendedor / revendedor123"
echo "   Usuario: usuario / usuario123"
echo ""
print_warning "¡Cambia las contraseñas después del primer login!"
echo ""
echo "🔧 NCam detectado automáticamente en:"
echo "   /mnt/datadocker/multicsmain/ncam/"
echo ""
echo "🌐 Acceso al panel: http://$DOMAIN/"
echo "🌐 aaPanel: http://tu-servidor:8888/"