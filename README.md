# 🛡 PANEL-OS

> ⭐ **NUEVO — [PANEL-OS 2](panel-os2/)**: panel reescrito desde cero sobre la API correcta de OSCam, con readers, log en vivo, UI moderna sin dependencias y router de API único. Ver [`panel-os2/README.md`](panel-os2/README.md).

**Administrador web de OSCam vía API — v1.0.2** *(versión clásica, raíz del repo)*

Panel de gestión (admins, resellers, usuarios y créditos) que se comunica con **OSCam a través de su API WebIF/XML-API**. Pensado para el escenario:

```
┌─────────────────────┐         API HTTP (WebIF)        ┌──────────────────────┐
│  SERVIDOR PANEL      │  ─────────────────────────────▶ │  SERVIDOR OSCAM      │
│  aaPanel + PHP+MySQL │   oscamapi.html / files.html    │  oscam.conf [webif]  │
│  PANEL-OS            │   userconfig.html / status.html │  httpallowed=IP panel│
└─────────────────────┘                                  └──────────────────────┘
```

👉 **OSCam nunca se expone a Internet**: solo permite la IP del servidor del panel (`httpallowed`), y los clientes finales interactúan únicamente con el panel.

---

## ✅ Compatibilidad con la API de OSCam

El panel usa exclusivamente endpoints estándar del WebIF de OSCam:

| Función del panel | Endpoint OSCam |
|---|---|
| Usuarios online / estado | `oscamapi.json?part=status` con fallback a `oscamapi.html?part=status` (XML-API, todas las versiones) |
| Leer `oscam.user` | `oscamapi.html?part=files&file=oscam.user` |
| Publicar `oscam.user` | `POST files.html` (mismo mecanismo que el botón *Save* del WebIF) |
| Recargar cuentas | `userconfig.html?action=reinit` (*Reinit User DB*, sin reiniciar OSCam) |
| Desconectar sesión | `status.html?action=kill&threadid=` |

Autenticación: **HTTP Digest o Basic** (`CURLAUTH_ANY`), compatible con `httpuser`/`httppwd` de OSCam.

---

## 📦 Requisitos

**Servidor del panel (aaPanel):**
- PHP 7.4+ con extensiones: `mysqli`, `curl`, `xml` (simplexml)
- MySQL 5.7+ / MariaDB 10.2+
- Apache o Nginx

**Servidor OSCam:**
- OSCam compilado con WebIF (estándar en casi todos los builds)
- En `oscam.conf`:

```ini
[webif]
httpport    = 8888
httpuser    = apiuser
httppwd     = una_clave_fuerte
httpallowed = 127.0.0.1,IP.DEL.SERVIDOR.PANEL
```

> ⚠️ `httpallowed` es la clave para no exponer OSCam: solo el panel puede hablar con él.

---

## 🚀 Instalación en aaPanel

> 📘 **Guía completa paso a paso (incluye instalación de PHP):** ver [`DESPLIEGUE_AAPANEL.md`](DESPLIEGUE_AAPANEL.md)
>
> 🧪 **Verificador de requisitos:** sube el panel y abre `http://tu-dominio/check.php` — valida PHP, extensiones, MySQL, tablas y la conexión real con la API de OSCam (bórralo al terminar).

### Opción A — Script automático

```bash
chmod +x install.sh
./install.sh
```

### Opción B — Manual

1. **aaPanel → Website → Add Site** (dominio + PHP 7.4/8.x)
2. **aaPanel → Database → Add Database**: `panelos` / usuario / contraseña
3. Subir los archivos del panel al directorio del sitio
4. Importar `install.sql` desde phpMyAdmin
5. Copiar `config.sample.php` → `config.local.php` y editar:
   - credenciales MySQL
   - host/puerto/httpuser/httppwd del servidor OSCam
6. Permisos:
   ```bash
   chown -R www:www /www/wwwroot/tu-sitio
   chmod 640 /www/wwwroot/tu-sitio/config.local.php
   rm /www/wwwroot/tu-sitio/install.sql   # tras importar
   ```

**Login inicial:** `admin` / `admin123` → **cámbiala inmediatamente**.

### Nginx (aaPanel usa Nginx por defecto)

El `.htaccess` solo aplica a Apache. En Nginx añade en *Website → Config*:

```nginx
location ~ ^/(config\.local\.php|config\.sample\.php|install\.sql|install\.sh|\.gitignore|.*\.md)$ { deny all; }
location ~ ^/includes/ { deny all; }
location ~ /\.git { deny all; }
```

---

## ⚙️ Configuración (`config.local.php`)

| Clave | Descripción |
|---|---|
| `db_*` | MySQL local del panel |
| `oscam_host` / `oscam_port` | IP y `httpport` del WebIF de OSCam (otro servidor) |
| `oscam_user` / `oscam_pass` | `httpuser` / `httppwd` |
| `oscam_mode` | `remote` (API, recomendado) o `local` (escribe el archivo en disco) |
| `oscam_userfile` | Nombre del archivo de cuentas (`oscam.user`) |
| `account_caid` / `account_ident` / `account_group` | Plantilla de las cuentas generadas |

También puede configurarse por **variables de entorno**: `PANEL_DB_*`, `OSCAM_HOST`, `OSCAM_PORT`, `OSCAM_USER`, `OSCAM_PASS`, etc.

---

## 🧩 Funcionalidades

- 📊 **Dashboard**: totales, activos, online en vivo, créditos y estado de conexión con OSCam
- 👤 **Usuarios**: crear / editar / activar-desactivar / eliminar / desconectar (kill), buscador y paginación
- 🟢 **Online**: clientes conectados en tiempo real (IP, tiempo, canal, protocolo) con botón *kill*
- 💰 **Resellers**: sistema de créditos (1 crédito = 1 cuenta), descuento atómico sin condiciones de carrera
- 🛠 **Admins**: gestión de administradores (protección contra auto-borrado y borrado del último admin)
- ⬇ **Importar**: sincroniza el `oscam.user` existente del servidor OSCam hacia la BD del panel
- 🔄 **Rebuild**: regenera `oscam.user` desde la BD, lo sube por API y ejecuta *Reinit User DB* (sin reiniciar OSCam)

## 🔒 Seguridad

- Sesiones endurecidas (HttpOnly, SameSite=Lax, strict mode, regeneración de ID en login)
- CSRF token en todos los POST + verificación `hash_equals`
- Solo AJAX en la API, rate-limit por sesión, timeout de sesión de 30 min
- Passwords de panel con **bcrypt** (migración automática desde MD5 en instalaciones viejas)
- Prepared statements en el 100% de las consultas
- Validación estricta de usuarios/contraseñas OSCam (evita inyección en `oscam.user`)
- Aislamiento por rol: los resellers solo ven/gestionan **sus** usuarios (incluido el listado online)
- Credenciales fuera del repositorio (`config.local.php` en `.gitignore`)
- Sin CDNs externos: todos los assets se sirven localmente

---

## 📁 Estructura

```
panel/
├── config.php            # bootstrap + defaults (no editar)
├── config.sample.php     # plantilla → copiar a config.local.php
├── index.php             # SPA principal
├── login.php / logout.php
├── auth.php              # guardia de sesión
├── install.sql           # esquema BD (admins + users)
├── install.sh            # instalador aaPanel
├── .htaccess             # endurecimiento Apache
├── includes/
│   └── oscam_client.php  # ★ cliente API OSCam (todo pasa por aquí)
├── api/                  # endpoints JSON (AJAX + CSRF)
│   ├── _secure.php       # middleware de seguridad
│   ├── users / create / edit / delete / toggle
│   ├── online / ncam_status / status / kill_user
│   ├── sync (importar oscam.user) / rebuild_core (publicar)
│   └── admins / resellers / add_credits ...
├── pages/                # fragmentos SPA
└── assets/               # AdminLTE, Bootstrap, jQuery (locales)
```

---

## 📝 Changelog

### v1.0.2 (PANEL-OS)
- ✅ **Compatibilidad total con la API de OSCam** (JSON API + fallback XML-API) con autenticación Digest/Basic
- ✅ Cliente API centralizado (`includes/oscam_client.php`) — OSCam puede estar en **otro servidor**
- ✅ Publicación remota de `oscam.user` vía `files.html` + *Reinit User DB* (ya no requiere acceso al filesystem de OSCam)
- ✅ Kill de sesiones vía `status.html?action=kill&threadid=` (antes usaba un endpoint inexistente)
- ✅ Credenciales movidas a `config.local.php` (no versionado) / variables de entorno
- ✅ `install.sql` corregido para coincidir con el esquema real (`admins`, `users`)
- ✅ Roles reforzados: endpoints de admins/resellers exigen rol admin; kill/online filtrados por owner
- ✅ Descuento de créditos atómico, sin dobles descuentos
- ✅ Sesiones endurecidas, CSRF con `hash_equals`, login sin enumeración de usuarios
- ✅ Sin fugas de IPs de clientes a APIs externas (se eliminó geolocalización vía terceros)
- ✅ Limpieza: eliminados archivos legacy (admin.php, reseller.php, dashboard.html, tarball con backup del sitio, etc.)
- ✅ Instalador `install.sh` específico para aaPanel + `.htaccess` y reglas Nginx
