#!/bin/bash

# Script de instalación para aaPanel
# Adaptado para aaPanel con NCam local

echo "🚀 INSTALADOR NCam Panel para aaPanel"
echo "====================================="
echo ""

# Verificar si estamos en aaPanel
if [ ! -d "/www/server" ]; then
    echo "❌ Error: No se detectó aaPanel"
    echo "Este script debe ejecutarse en un servidor con aaPanel instalado"
    exit 1
fi

echo "✅ aaPanel detectado correctamente"

# Obtener información del usuario
echo ""
read -p "Introduce tu dominio o IP para el panel: " DOMAIN
read -p "Introduce el nombre de usuario MySQL para el panel: " DB_USER
read -s -p "Introduce la contraseña MySQL: " DB_PASS
echo ""

# Verificar MySQL en aaPanel
if [ ! -f "/www/server/mysql/bin/mysql" ]; then
    echo "❌ Error: MySQL no está instalado en aaPanel"
    exit 1
fi

echo "✅ MySQL de aaPanel detectado"

# Verificar Apache/Nginx
if [ -d "/www/server/apache" ]; then
    WEB_SERVER="apache"
    WEB_ROOT="/www/wwwroot"
elif [ -d "/www/server/nginx" ]; then
    WEB_SERVER="nginx"
    WEB_ROOT="/www/wwwroot"
else
    echo "❌ Error: No se detectó servidor web (Apache/Nginx) en aaPanel"
    exit 1
fi

echo "✅ Servidor web detectado: $WEB_SERVER"

# Crear directorio del sitio
SITE_DIR="$WEB_ROOT/$DOMAIN"
mkdir -p "$SITE_DIR"

echo "📁 Creando sitio en: $SITE_DIR"

# Copiar archivos del panel
if [ -d "assets" ] && [ -f "index.html" ]; then
    cp -r . "$SITE_DIR/"
    echo "✅ Archivos del panel copiados"
else
    echo "❌ Error: No se encontraron los archivos del panel"
    exit 1
fi

# Configurar permisos
chown -R www:www "$SITE_DIR"
chmod -R 755 "$SITE_DIR"

echo "✅ Permisos configurados"

# Crear base de datos en MySQL de aaPanel
echo "🗄️ Creando base de datos..."
$MYSQL_CMD -u root << EOF
CREATE DATABASE IF NOT EXISTS ncam_panel;
CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON ncam_panel.* TO '$DB_USER'@'localhost';
FLUSH PRIVILEGES;
EOF

# Actualizar configuración con datos de aaPanel
sed -i "s/'ncam_user'/'${DB_USER}'/g" "$SITE_DIR/api/config.php"
sed -i "s/'ncam_password_2024'/'${DB_PASS}'/g" "$SITE_DIR/api/config.php"

# Instalar esquema de base de datos
if [ -f "install.sql" ]; then
    $MYSQL_CMD -u "$DB_USER" -p"$DB_PASS" ncam_panel < install.sql
    echo "✅ Esquema de base de datos instalado"
else
    echo "⚠️ Archivo install.sql no encontrado, creando esquema básico..."
    
    $MYSQL_CMD -u "$DB_USER" -p"$DB_PASS" ncam_panel << 'EOF'
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'revendedor', 'usuario') DEFAULT 'usuario',
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO users (username, email, password, role, status) VALUES 
('admin', 'admin@ncampanel.com', '$2y$10$Hv1NTnTw3zNIIOCNIy29XOIIneaTC.b.vupzvZTOVnOSvDxty3DyW', 'admin', 'active'),
('revendedor', 'revendedor@ncampanel.com', '$2y$10$NG6HPCMOmWAKzERHsPq60OKXJwjvteT4xVt7ZX3R2BHH9RpaJTMl6', 'revendedor', 'active'),
('usuario', 'usuario@ncampanel.com', '$2y$10$bMMMvg4STjiiySzdkjJg/eJYVD7DFwcLjbmhGciRdl/bYmfkX0tuW', 'usuario', 'active');
EOF
fi

# Crear directorio de logs
mkdir -p "$SITE_DIR/logs"
chown www:www "$SITE_DIR/logs"
chmod 755 "$SITE_DIR/logs"

# Crear .htaccess para seguridad
cat > "$SITE_DIR/.htaccess" << 'EOF'
# Configuración de seguridad para aaPanel
<IfModule mod_rewrite.c>
    RewriteEngine On
    
    # Proteger archivos sensibles
    RewriteRule ^api/(.*)\.php$ - [F,L]
    RewriteRule ^config\.(.*)$ - [F,L]
    RewriteRule ^(.*)\.sql$ - [F,L]
    
    # URLs limpias para API
    RewriteRule ^api/(.*)/?$ api/$1.php [QSA,L]
    
    # Cabeceras de seguridad
    Header always set X-Content-Type-Options nosniff
    Header always set X-Frame-Options DENY
    Header always set X-XSS-Protection "1; mode=block"
    Header always set Content-Security-Policy "default-src 'self'; script-src 'self' 'unsafe-inline'"
</IfModule>

# Proteger archivos de configuración
<Files "*.sql">
    Order allow,deny
    Deny from all
</Files>

<Files "*.conf">
    Order allow,deny
    Deny from all
</Files>
EOF

echo "✅ .htaccess configurado"

# Verificar NCam local
echo "🔍 Verificando NCam local..."
if [ -f "/mnt/datadocker/multicsmain/ncam/ncam.server" ]; then
    echo "✅ NCam encontrado en /mnt/datadocker/multicsmain/ncam/"
    NCAM_DETECTED=true
else
    echo "⚠️ NCam no encontrado en la ubicación esperada"
    echo "   Verificar ruta: /mnt/datadocker/multicsmain/ncam/ncam.server"
    NCAM_DETECTED=false
fi

echo ""
echo "🎉 INSTALACIÓN COMPLETADA"
echo "========================="
echo ""
echo "📱 INFORMACIÓN DEL PANEL:"
echo "   🌐 URL: http://$DOMAIN/"
echo "   📂 Directorio: $SITE_DIR"
echo "   🗄️ Base de datos: ncam_panel"
echo "   👤 Usuario MySQL: $DB_USER"
echo ""
echo "👤 CREDENCIALES POR DEFECTO:"
echo "   👑 Admin: admin / admin123"
echo "   🏪 Revendedor: revendedor / revendedor123"
echo "   👤 Usuario: usuario / usuario123"
echo ""

if [ "$NCAM_DETECTED" = true ]; then
    echo "🔧 NCam LOCAL DETECTADO:"
    echo "   📁 Ejecutable: /mnt/datadocker/multicsmain/ncam/ncam.server"
    echo "   ⚙️ Configuración: /mnt/datadocker/multicsmain/ncam/ncam.conf"
    echo "   👥 Usuarios: /mnt/datadocker/multicsmain/ncam/ncam.user"
    echo "   📡 Servicios: /mnt/datadocker/multicsmain/ncam/ncam.services"
else
    echo "⚠️ NCam no detectado automáticamente"
    echo "   Verificar ruta en: $SITE_DIR/api/config.php"
fi

echo ""
echo "📋 PRÓXIMOS PASOS:"
echo "1. Accede a: http://$DOMAIN/"
echo "2. Inicia sesión con las credenciales por defecto"
echo "3. Cambia las contraseñas por seguridad"
echo "4. Configura tu NCam desde el panel"
echo ""
echo "🔧 GESTIÓN CON aaPanel:"
echo "- Panel Web: http://tu-servidor-aapanel:8888/"
echo "- Gestión de archivos: Administrador de archivos en aaPanel"
echo "- Base de datos: Database en aaPanel"
echo "- Logs: $SITE_DIR/logs/"