# 🔧 NCam Panel para aaPanel

## 📋 Resumen del proyecto

Panel web moderno para gestión de NCam integrado con **aaPanel**. Diseñado específicamente para servidores que usan aaPanel como panel de control web y MySQL como base de datos.

### ✅ Características principales

- **🔧 Control total de NCam**: Iniciar, parar, reiniciar y monitorear NCam
- **👥 Gestión multi-usuario**: Admin, Revendedor y Usuario con permisos diferenciados  
- **🌐 Interfaz moderna**: Diseño responsive y moderno
- **📊 Monitoreo en tiempo real**: Estado de NCam, logs y estadísticas
- **🔒 Seguridad avanzada**: Autenticación segura y protección CSRF
- **📱 Responsive**: Compatible con dispositivos móviles
- **🔄 Integración aaPanel**: Configuración optimizada para aaPanel

## 🗂️ Estructura de archivos

```
ncam_panel_apanel/
├── 📄 index.html              # Página de login
├── 📄 dashboard.html          # Dashboard principal
├── 📄 install_apanel.sh       # Script de instalación
├── 📄 install.sql             # Esquema de base de datos
├── 📄 INSTALACION_AAPANEL.md  # Guía de instalación
├── 📁 api/                    # APIs del backend
│   ├── config.php             # Configuración
│   ├── auth.php               # Autenticación
│   ├── ncam.php               # Control de NCam
│   ├── users.php              # Gestión de usuarios
│   └── logs.php               # Logs del sistema
└── 📁 assets/                 # Recursos frontend
    ├── css/
    │   └── style.css          # Estilos principales
    └── js/
        ├── login.js           # JavaScript del login
        └── dashboard.js       # JavaScript del dashboard
```

## 🚀 Instalación rápida

### Opción 1: Instalación manual

1. **Crear sitio en aaPanel**
   - Website → Add Site
   - Configurar dominio y PHP

2. **Crear base de datos**
   - Database → Add Database
   - Nombre: `ncam_panel`
   - Usuario: `ncam_user`
   - Contraseña: `ncam_password_2024`

3. **Subir archivos**
   - Subir todos los archivos al directorio del sitio

4. **Importar base de datos**
   - Usar `install.sql` en phpMyAdmin

5. **Configurar permisos**
   ```bash
   chown -R www:www /www/wwwroot/ncam-panel/
   chmod -R 755 /www/wwwroot/ncam-panel/
   ```

### Opción 2: Instalación automática

```bash
# Ejecutar script de instalación
chmod +x install_apanel.sh
./install_apanel.sh
```

## ⚙️ Configuración

### NCam local
El panel detecta automáticamente NCam en:
- **Binario**: `/mnt/datadocker/multicsmain/ncam/ncam.server`
- **Configuración**: `/mnt/datadocker/multicsmain/ncam/ncam.conf`
- **Usuarios**: `/mnt/datadocker/multicsmain/ncam/ncam.user`
- **Servicios**: `/mnt/datadocker/multicsmain/ncam/ncam.services`

Si NCam está en otra ubicación, actualizar en `api/config.php`.

### Base de datos
Configurar en `api/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'ncam_panel');
define('DB_USER', 'ncam_user');
define('DB_PASS', 'ncam_password_2024');
```

## 👤 Usuarios por defecto

| Rol | Usuario | Contraseña |
|-----|---------|------------|
| Admin | `admin` | `admin123` |
| Revendedor | `revendedor` | `revendedor123` |
| Usuario | `usuario` | `usuario123` |

**⚠️ Cambiar contraseñas después del primer login**

## 🌐 URLs de acceso

- **Panel web**: `http://tu-dominio.com/`
- **Panel (directo)**: `http://servidor-aapanel:8888/ncam-panel/`
- **NCam WebIF**: `http://servidor:8888/`

## 🔧 Funcionalidades

### Control de NCam
- ✅ Iniciar/Parar NCam
- ✅ Reiniciar NCam
- ✅ Estado en tiempo real
- ✅ Información de proceso (PID, memoria, uptime)
- ✅ Verificación de puertos

### Gestión de usuarios (Admin)
- ✅ Crear/Editar/Eliminar usuarios
- ✅ Asignar roles
- ✅ Gestionar permisos
- ✅ Ver estadísticas de login

### Configuración (Admin)
- ✅ Rutas personalizables de NCam
- ✅ Puertos configurables
- ✅ Configuración de seguridad

### Logs y monitoreo
- ✅ Logs de actividad del panel
- ✅ Logs de NCam
- ✅ Monitoreo en tiempo real
- ✅ Exportación de logs

## 🔒 Seguridad

### Características de seguridad
- ✅ Autenticación segura con password_hash
- ✅ Protección CSRF
- ✅ Validación de entrada
- ✅ Sesiones seguras
- ✅ Headers de seguridad
- ✅ Protección contra inyecciones SQL

### Configuración recomendada
1. **SSL/HTTPS**: Activar certificado SSL
2. **Firewall**: Configurar reglas en aaPanel
3. **Backups**: Programar backups automáticos
4. **Actualizaciones**: Mantener aaPanel actualizado

## 🐛 Solución de problemas

### NCam no detectado
1. Verificar ruta en `api/config.php`
2. Comprobar permisos: `chmod +x ncam.server`
3. Verificar que NCam esté ejecutándose

### Panel no carga
1. Verificar permisos: `chown -R www:www .`
2. Verificar logs de Apache/Nginx
3. Verificar configuración PHP

### Error de base de datos
1. Verificar credenciales en `api/config.php`
2. Comprobar que la BD existe
3. Verificar permisos de usuario MySQL

## 📞 Logs importantes

- **Panel**: `/www/wwwroot/ncam-panel/logs/errors.log`
- **Apache/Nginx**: Desde interfaz aaPanel
- **MySQL**: Desde interfaz aaPanel
- **NCam**: Configurado en `ncam.conf`

## 🔧 Comandos útiles

### Gestión de NCam
```bash
# Verificar estado
ps aux | grep ncam

# Verificar puertos
netstat -tlnp | grep 8888

# Reiniciar NCam
pkill -f ncam.server && sleep 2 && /ruta/a/ncam.server -b
```

### Gestión de base de datos
```bash
# Conectar a MySQL
mysql -u ncam_user -p ncam_panel

# Ver usuarios
SELECT * FROM users;

# Ver logs
SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 10;
```

## 📊 Base de datos

### Tablas principales
- `users`: Usuarios del panel
- `activity_logs`: Logs de actividad
- `user_sessions`: Sesiones de usuario
- `ncam_servers`: Servidores NCam
- `panel_settings`: Configuración del panel

### Procedimientos almacenados
- `CleanExpiredSessions()`: Limpiar sesiones expiradas
- `GetPanelStats()`: Estadísticas del panel
- `CheckNCamStatus()`: Estado de NCam

## 🎯 Compatibilidad

### Requisitos del sistema
- **aaPanel**: Versión 7.x o superior
- **PHP**: 7.4 o superior
- **MySQL**: 5.7 o superior / MariaDB 10.x
- **Servidor web**: Apache o Nginx (incluido en aaPanel)
- **NCam**: Cualquier versión compilada

### Rutas compatibles
- `/mnt/datadocker/multicsmain/ncam/` (por defecto)
- Configurable en `api/config.php`

## 📈 Estadísticas y métricas

### Dashboard muestra
- Estado de NCam (Activo/Inactivo)
- Información de proceso (PID, memoria, uptime)
- Estado de archivos de configuración
- Estadísticas de usuarios
- Logs de actividad recientes

### Métricas de rendimiento
- Tiempo de respuesta de APIs
- Uso de memoria de NCam
- Uptime del servicio
- Número de conexiones activas

## 🚀 Próximas características

- [ ] Notificaciones push
- [ ] Integración con Telegram
- [ ] Dashboard personalizado
- [ ] API REST completa
- [ ] Módulo de facturación
- [ ] Monitoreo de servicios

## 📄 Licencia

Este proyecto está desarrollado específicamente para uso personal y educativo. NCam es software propietario, por favor verifica su licencia antes de usar.

## 🙏 Agradecimientos

- **aaPanel**: Por el excelente panel de control
- **NCam**: Por el servidor card sharing
- **Comunidad**: Por la documentación y soporte

---

**Desarrollado para aaPanel con ❤️**

Para más información, consulta `INSTALACION_AAPANEL.md`