# 🚀 PANEL-OS 1.0.2 — Despliegue en aaPanel (paso a paso)

Guía completa para pasar el panel a tu servidor aaPanel, **incluyendo la instalación de PHP** y sus extensiones.

---

## PASO 1 — Instalar PHP en aaPanel

El panel necesita **PHP 7.4 o superior** (recomendado: **PHP 8.1 o 8.2**).

1. Entra a aaPanel: `http://tu-servidor:8888/`
2. Ve a **App Store** (tienda de aplicaciones)
3. Busca **PHP** → instala **PHP 8.1** (o 8.2). Elige *Fast install* si tienes prisa o *Compile* para máximo rendimiento
4. Espera a que termine (compilado puede tardar 10–30 min)

### 1.1 — Instalar las extensiones de PHP (OBLIGATORIO)

El panel necesita estas extensiones:

| Extensión | Para qué |
|---|---|
| `mysqli` | conexión a MySQL *(normalmente ya viene)* |
| `curl` | hablar con la API de OSCam *(normalmente ya viene)* |
| `simplexml` / `xml` | leer la XML-API de OSCam *(normalmente ya viene)* |
| `opcache` | rendimiento (recomendada) |

Cómo instalarlas:

1. **App Store → PHP-8.1 → clic en "Setting"**
2. Pestaña **"Install extensions"**
3. Instala las que falten de la lista de arriba

> 💡 En la mayoría de builds de aaPanel, `mysqli`, `curl` y `xml` ya vienen incluidas. El archivo `check.php` del panel te dirá exactamente si falta alguna.

### 1.2 — Quitar funciones deshabilitadas conflictivas (si aplica)

aaPanel a veces deshabilita funciones PHP. El panel **no usa** `exec/shell_exec/system`, así que la configuración por defecto funciona sin tocar nada.

---

## PASO 2 — Instalar MySQL (si no lo tienes)

1. **App Store** → instala **MySQL 5.7** o superior (o MariaDB 10.x)
2. Ve a **Database → Add Database**:
   - Database name: `panelos`
   - Username: `panelos`
   - Password: *(genera una fuerte y guárdala)*
   - Access: `localhost`

---

## PASO 3 — Crear el sitio web

1. **Website → Add Site**
   - **Domain**: `panel.tudominio.com` (o la IP del servidor)
   - **PHP version**: selecciona el PHP 8.1/8.2 que instalaste
   - **Database**: puedes dejarlo en blanco (ya la creaste en el paso 2)
2. (Recomendado) **SSL**: en el sitio → pestaña SSL → Let's Encrypt → aplica certificado y activa *Force HTTPS*

---

## PASO 4 — Subir los archivos del panel

### Opción A — Desde el release de GitHub (recomendado)

En la terminal SSH del servidor aaPanel:

```bash
cd /www/wwwroot/panel.tudominio.com
wget https://github.com/TalaveraSama/panel/archive/refs/tags/panel-os-1.0.2.tar.gz
tar -xzf panel-os-1.0.2.tar.gz --strip-components=1
rm panel-os-1.0.2.tar.gz
```

### Opción B — File Manager de aaPanel

1. Descarga el ZIP del release: `https://github.com/TalaveraSama/panel/releases/tag/panel-os-1.0.2` → *Source code (zip)*
2. aaPanel → **Files** → navega a `/www/wwwroot/panel.tudominio.com`
3. Sube el ZIP → clic derecho → **Unzip** → mueve el contenido a la raíz del sitio

### Opción C — Instalador automático

```bash
cd /www/wwwroot/panel.tudominio.com
chmod +x install.sh
./install.sh          # pregunta BD + datos de OSCam y configura todo
```

*(Si usas la opción C, salta directo al PASO 8.)*

---

## PASO 5 — Importar la base de datos

1. aaPanel → **Database** → botón **phpMyAdmin** (o `http://tu-servidor:888/phpmyadmin`)
2. Selecciona la base `panelos`
3. Pestaña **Import** → elige `install.sql` → **Go**
4. Verás: *"PANEL-OS 1.0.2 — base de datos instalada"*

Esto crea las tablas `admins` y `users` + el usuario inicial **admin / admin123**.

---

## PASO 6 — Configurar el panel

```bash
cd /www/wwwroot/panel.tudominio.com
cp config.sample.php config.local.php
nano config.local.php     # o edítalo desde aaPanel → Files
```

Edita:

```php
return [
    /* MySQL creado en el PASO 2 */
    'db_host' => 'localhost',
    'db_user' => 'panelos',
    'db_pass' => 'TU_CLAVE_MYSQL',
    'db_name' => 'panelos',

    /* Servidor OSCam remoto (WebIF) */
    'oscam_scheme' => 'http',
    'oscam_host'   => '10.0.0.2',      // IP del server OSCam
    'oscam_port'   => 8888,            // httpport del [webif]
    'oscam_user'   => 'apiuser',       // httpuser
    'oscam_pass'   => 'clave_api',     // httppwd

    'oscam_mode'   => 'remote',
];
```

---

## PASO 7 — Permisos

```bash
cd /www/wwwroot/panel.tudominio.com
chown -R www:www .
chmod -R 755 .
chmod 640 config.local.php
rm install.sql            # ya importado, no lo dejes accesible
```

---

## PASO 8 — Configurar el servidor OSCam (el OTRO server)

En `oscam.conf` del servidor OSCam:

```ini
[webif]
httpport    = 8888
httpuser    = apiuser
httppwd     = clave_api_fuerte
httpallowed = 127.0.0.1,IP.DEL.SERVER.AAPANEL
```

- `httpallowed` = la clave de la seguridad: **solo el servidor del panel** puede hablar con OSCam
- Reinicia OSCam después del cambio
- Si el server OSCam tiene firewall (ufw/iptables/panel del VPS): abre el puerto 8888 **solo** para la IP del server aaPanel:

```bash
# ejemplo con ufw en el server OSCam:
ufw allow from IP.DEL.SERVER.AAPANEL to any port 8888
```

---

## PASO 9 — Verificar todo con check.php

Abre en el navegador:

```
http://panel.tudominio.com/check.php
```

Te mostrará en verde/rojo: versión de PHP, extensiones, config, MySQL, tablas y **la conexión real con la API de OSCam** (con diagnóstico específico: 401 = credenciales, 403 = falta tu IP en `httpallowed`, timeout = firewall/puerto).

Cuando todo esté ✅:

```bash
rm /www/wwwroot/panel.tudominio.com/check.php
```

---

## PASO 10 — Nginx: bloquear archivos sensibles

aaPanel usa **Nginx** por defecto y el `.htaccess` solo funciona en Apache. Ve a **Website → tu sitio → Config** y añade dentro del bloque `server { }`:

```nginx
location ~ ^/(config\.local\.php|config\.sample\.php|install\.sql|install\.sh|check\.php|\.gitignore|.*\.md)$ { deny all; }
location ~ ^/includes/ { deny all; }
location ~ /\.git { deny all; }
```

Guarda y recarga Nginx (aaPanel lo hace solo).

> Si usas **Apache** en aaPanel, el `.htaccess` incluido ya hace esto automáticamente.

---

## PASO 11 — Primer login

```
http://panel.tudominio.com/login.php
Usuario: admin
Clave:   admin123
```

1. **Cambia la contraseña inmediatamente** (menú Admins → ✏ sobre admin)
2. Si ya tenías cuentas en OSCam: **Dashboard → "⬇ Importar oscam.user desde OSCam"** para traerlas al panel
3. Crea tus resellers y asigna créditos

---

## ❓ Problemas frecuentes

| Síntoma | Causa / Solución |
|---|---|
| Página en blanco | Falta una extensión PHP → abre `check.php`. O revisa el log: aaPanel → Website → sitio → Log |
| "Error de base de datos" | Credenciales MySQL mal en `config.local.php` |
| OSCam OFFLINE en el panel | 403 → falta la IP del panel en `httpallowed`; timeout → firewall del server OSCam no permite el puerto |
| HTTP 401 al probar API | `oscam_user/oscam_pass` no coinciden con `httpuser/httppwd` |
| Login redirige en bucle | Sesiones PHP sin permisos → `check.php` lo detecta (session.save_path) |
| 404 en api/*.php | El sitio apunta a otra carpeta → revisa el *root directory* del sitio en aaPanel |
