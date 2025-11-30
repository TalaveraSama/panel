# 🚀 NCam Panel para aaPanel - Guía de Instalación Completa

## 📋 INFORMACIÓN GENERAL

Este panel está específicamente diseñado para **aaPanel** y se integra con tu instalación local de NCam en `/mnt/datadocker/multicsmain/ncam/`.

### ✅ Características principales:
- ✅ Compatible con aaPanel (Apache/Nginx + MySQL)
- ✅ Integración con NCam local existente
- ✅ Panel web moderno y responsive
- ✅ Control total de NCam desde interfaz web
- ✅ Sistema multi-usuario (Admin, Revendedor, Usuario)
- ✅ Gestión de usuarios y configuraciones
- ✅ Logs y monitoreo en tiempo real

## 🔧 INSTALACIÓN EN aaPanel

### PASO 1: Preparar aaPanel

1. **Acceder a aaPanel**
   ```
   http://tu-servidor-aapanel:8888/
   ```

2. **Verificar servicios activos**
   - Apache o Nginx
   - MySQL
   - PHP (versión 7.4 o superior)

### PASO 2: Crear sitio web

1. **En aaPanel:** Website → Add Site
2. **Configuración:**
   - Domain: `ncam-panel.tudominio.com` (o tu IP)
   - Root directory: `/www/wwwroot/ncam-panel`
   - PHP version: Seleccionar la más reciente
   - Database: Crear nueva base de datos MySQL
   - Username: `ncam_user`
   - Password: `ncam_password_2024`

### PASO 3: Subir archivos

#### Opción A: Subir vía FTP
1. Usar el cliente FTP configurado en aaPanel
2. Subir todos los archivos del panel al directorio del sitio

#### Opción B: Usar Administrador de archivos
1. En aaPanel: Files → File Manager
2. Navegar a `/www/wwwroot/ncam-panel`
3. Subir y extraer archivos ZIP

### PASO 4: Configurar permisos
```bash
# En terminal SSH o consola de aaPanel
cd /www/wwwroot/ncam-panel
chown -R www:www .
chmod -R 755 .
chmod -R 777 logs/ 2>/dev/null || mkdir logs
```

### PASO 5: Crear base de datos
1. En aaPanel: Database → Add Database
2. Database name: `ncam_panel`
3. Username: `ncam_user`
4. Password: `ncam_password_2024`
5. Importar `install.sql` desde la interfaz de MySQL

## 🗄️ CONFIGURACIÓN DE BASE DE DATOS

### Opción 1: Desde phpMyAdmin (aaPanel)
1. Acceder a phpMyAdmin desde aaPanel
2. Seleccionar base de datos `ncam_panel`
3. Pestaña SQL → Pegar contenido de `install.sql`
4. Ejecutar

### Opción 2: Desde terminal
```bash
# En la consola SSH de aaPanel
mysql -u ncam_user -p ncam_panel < install.sql
```

## ⚙️ CONFIGURACIÓN DEL PANEL

### Verificar NCam
El panel automáticamente detecta NCam en:
- **Binario:** `/mnt/datadocker/multicsmain/ncam/ncam.server`
- **Config:** `/mnt/datadocker/multicsmain/ncam/ncam.conf`
- **Usuarios:** `/mnt/datadocker/multicsmain/ncam/ncam.user`
- **Servicios:** `/mnt/datadocker/multicsmain/ncam/ncam.services`

Si NCam está en otra ubicación, actualizar en:
`/www/wwwroot/ncam-panel/api/config.php`

### Configuración de puertos
- **Panel web:** Puerto estándar (80/443)
- **NCam WebIF:** Puerto 8888 (configurado en `ncam.conf`)

## 🔐 CREDENCIALES POR DEFECTO

| Rol | Usuario | Contraseña |
|-----|---------|------------|
| **Admin** | `admin` | `admin123` |
| **Revendedor** | `revendedor` | `revendedor123` |
| **Usuario** | `usuario` | `usuario123` |

**⚠️ IMPORTANTE:** Cambiar estas contraseñas después del primer login por seguridad.

## 🌐 ACCESO AL PANEL

### URLs de acceso:
- **Panel web:** `http://tu-dominio.com/`
- **Panel directo:** `http://tu-servidor-aapanel:8888/ncam-panel/`
- **NCam WebIF:** `http://tu-servidor:8888/`

### Dashboard principal:
- **Resumen:** Estado general del sistema
- **NCam Control:** Iniciar/Parar/Reiniciar NCam
- **Usuarios:** Gestión de usuarios (solo admin)
- **Configuración:** Ajustes del panel (solo admin)
- **Logs:** Visualización de logs del sistema

## 🔧 FUNCIONALIDADES DEL PANEL

### Control de NCam
- ✅ Iniciar/Parar NCam
- ✅ Reiniciar NCam
- ✅ Ver estado en tiempo real
- ✅ Monitoreo de uso de memoria
- ✅ Verificación de configuración

### Gestión de usuarios
- ✅ Crear/Editar/Eliminar usuarios
- ✅ Asignar roles (Admin/Revendedor/Usuario)
- ✅ Gestionar permisos
- ✅ Ver estadísticas de login

### Configuración
- ✅ Rutas de NCam personalizables
- ✅ Puertos configurables
- ✅ Configuración de seguridad
- ✅ Logs y monitoreo

## 🛠️ GESTIÓN CON aaPanel

### Backup del panel
```bash
# Crear backup del sitio
cd /www/backup/website
tar -czf ncam-panel-backup-$(date +%Y%m%d).tar.gz /www/wwwroot/ncam-panel/

# Backup de base de datos
mysqldump -u ncam_user -p ncam_panel > ncam_panel_backup_$(date +%Y%m%d).sql
```

### Restauración
```bash
# Restaurar archivos
cd /www/wwwroot/
tar -xzf backup/ncam-panel-backup-YYYYMMDD.tar.gz

# Restaurar base de datos
mysql -u ncam_user -p ncam_panel < ncam_panel_backup_YYYYMMDD.sql
```

### Logs y monitoreo
- **Panel logs:** `/www/wwwroot/ncam-panel/logs/`
- **NCam logs:** Configurar en `/mnt/datadocker/multicsmain/ncam/ncam.conf`
- **Apache/Nginx logs:** Desde la interfaz de aaPanel

## 🔒 SEGURIDAD

### Configuración recomendada en aaPanel:
1. **SSL/HTTPS:** Activar certificado SSL para el sitio
2. **Firewall:** Configurar reglas en el firewall de aaPanel
3. **Backup automático:** Programar backups regulares
4. **Actualizaciones:** Mantener aaPanel y dependencias actualizados

### Configuración de seguridad del panel:
- Headers de seguridad configurados en `.htaccess`
- Protección CSRF implementada
- Validación de entrada en todas las APIs
- Sesiones seguras con cookies HTTPOnly

## 🐛 SOLUCIÓN DE PROBLEMAS

### NCam no detectado
1. Verificar ruta en `api/config.php`
2. Verificar permisos del archivo `ncam.server`
3. Comprobar que NCam esté ejecutándose: `ps aux | grep ncam`

### Panel no carga
1. Verificar permisos de archivos: `chown -R www:www /www/wwwroot/ncam-panel/`
2. Verificar logs de Apache/Nginx en aaPanel
3. Verificar configuración PHP

### Error de base de datos
1. Verificar credenciales en `api/config.php`
2. Verificar que la base de datos existe
3. Verificar permisos del usuario MySQL

### NCam no responde
1. Verificar que NCam esté ejecutándose
2. Comprobar configuración de red/firewall
3. Verificar logs de NCam

## 📞 SOPORTE

### Logs importantes:
- **Panel:** `/www/wwwroot/ncam-panel/logs/errors.log`
- **Apache/Nginx:** Desde interfaz aaPanel
- **MySQL:** Desde interfaz aaPanel
- **NCam:** Configurado en `ncam.conf`

### Verificación de estado:
```bash
# Estado de NCam
ps aux | grep ncam

# Verificar puertos
netstat -tlnp | grep 8888

# Verificar panel web
curl -I http://localhost/ncam-panel/
```

## 🎯 COMANDOS ÚTILES PARA aaPanel

### Gestión de NCam desde terminal:
```bash
# Iniciar NCam
/mnt/datadocker/multicsmain/ncam/ncam.server -b

# Parar NCam
pkill -f ncam.server

# Reiniciar NCam
pkill -f ncam.server && sleep 2 && /mnt/datadocker/multicsmain/ncam/ncam.server -b

# Ver estado
ps aux | grep ncam.server
```

### Gestión de la base de datos:
```bash
# Conectar a MySQL
mysql -u ncam_user -p ncam_panel

# Ver usuarios
SELECT * FROM users;

# Ver logs de actividad
SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 10;
```

---

## 🎉 ¡INSTALACIÓN COMPLETADA!

Tu NCam Panel está listo para usar con aaPanel. Accede a `http://tu-dominio.com/` y comienza a gestionar NCam desde la interfaz web moderna.

**📋 Próximos pasos:**
1. Cambiar contraseñas por defecto
2. Configurar NCam según tus necesidades
3. Crear usuarios adicionales si es necesario
4. Configurar backups automáticos