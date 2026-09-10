# 🛡 PANEL-OS 2

**Panel administrador de OSCam construido desde cero sobre la API correcta de OSCam (WebIF / XML-API) — v2.0.0**

```
┌─────────────────────┐        API HTTP (Digest/Basic)      ┌──────────────────────┐
│  SERVIDOR PANEL      │  ────────────────────────────────▶ │  SERVIDOR OSCAM      │
│  aaPanel + PHP+MySQL │   oscamapi.html · oscamapi.json    │  oscam.conf [webif]  │
│  PANEL-OS 2          │   files.html · userconfig.html     │  httpallowed=IP panel│
│                      │   status.html?action=kill/restart  │                      │
└─────────────────────┘                                     └──────────────────────┘
```

OSCam **nunca se expone**: solo acepta la IP del panel (`httpallowed`). Los clientes finales solo ven el panel.

---

## ✅ API de OSCam implementada (endpoints reales documentados)

| Función | Endpoint OSCam | Referencia |
|---|---|---|
| Status: clientes, readers, versión | `oscamapi.json?part=status` → fallback `oscamapi.html?part=status` | XML API oficial |
| Log en vivo | `oscamapi.html?part=status&appendlog=1` | XML API oficial |
| Estadísticas por usuario | `oscamapi.html?part=userstats` | XML API (desde r4835) |
| Leer `oscam.user` | `oscamapi.html?part=files&file=oscam.user` | XML API |
| Guardar `oscam.user` | `POST files.html` (`file`,`filecontent`) | WebIF (botón *Save*) |
| Recargar cuentas en caliente | `userconfig.html?action=reinit` | WebIF (*Reinit User DB*) |
| Desconectar cliente | `status.html?action=kill&threadid=` | WebIF |
| Reiniciar reader | `status.html?action=restart&label=` | WebIF |

Autenticación **HTTP Digest** (default de OSCam) o **Basic**, vía `CURLAUTH_ANY`.

---

## 🧩 Qué incluye

- 📊 **Dashboard** — cuentas, activas, expiradas, online en vivo, créditos, estado y versión de OSCam
- 👤 **Cuentas** — CRUD completo + renovación rápida + toggle + kill; ve online/IP/canal por cuenta en la misma tabla
- 🟢 **Online** — clientes en tiempo real (IP, protocolo, tiempo online, idle, canal) con kill por threadid
- 📡 **Readers** *(nuevo)* — estado de readers/proxies (CARDOK/CONNECTED...) y **restart** individual vía API
- 📜 **Log OSCam** *(nuevo)* — log en vivo del servidor desde `appendlog=1`
- 🛠 **Operadores** — admins y resellers con sistema de créditos (1 crédito = crear o renovar cuenta)
- 🔄 **Publicar / Importar** — BD → `oscam.user` vía API + Reinit; o importa el `oscam.user` existente

### Arquitectura

```
panel-os2/
├── index.php            # shell único: login + SPA
├── api.php              # ★ router único de API (todas las acciones)
├── app/
│   ├── bootstrap.php    # config + sesión endurecida + DB + servicios
│   ├── OscamApi.php     # ★ cliente OOP de la API OSCam
│   └── Accounts.php     # BD ⇄ oscam.user (publish/import/parser)
├── assets/
│   ├── app.css          # UI moderna, 0 frameworks
│   └── app.js           # SPA vanilla JS, 0 dependencias
├── install.sql          # operators + accounts
├── install.sh           # instalador aaPanel
├── check.php            # verificador de requisitos (borrar tras usar)
├── config.sample.php    # plantilla → config.local.php
└── .htaccess            # endurecimiento Apache
```

**Cero dependencias**: sin jQuery, sin Bootstrap, sin AdminLTE, sin CDNs. Un solo endpoint de API con router, cliente OSCam orientado a objetos con caché por request (una sola llamada al status por petición).

---

## 📦 Requisitos

- **Panel**: PHP 7.4+ (recomendado 8.1/8.2) con `mysqli`, `curl`, `simplexml` · MySQL 5.7+/MariaDB 10.2+
- **OSCam**: build con WebIF y en `oscam.conf`:

```ini
[webif]
httpport    = 8888
httpuser    = apiuser
httppwd     = una_clave_fuerte
httpallowed = 127.0.0.1,IP.DEL.SERVIDOR.PANEL
```

---

## 🚀 Instalación en aaPanel

```bash
cd /www/wwwroot/tu-sitio
# (sube aquí el contenido de panel-os2/)
chmod +x install.sh && ./install.sh
```

O manual: crea BD en aaPanel → importa `install.sql` → `cp config.sample.php config.local.php` → edita → permisos (`chmod 640 config.local.php`).

Verifica con **`http://tu-dominio/check.php`** (PHP, extensiones, MySQL, tablas y conexión real a la API OSCam con diagnóstico 401/403/timeout). Bórralo al terminar.

**Login inicial:** `admin` / `admin123` → cámbiala inmediatamente.

### Nginx (aaPanel por defecto)

```nginx
location ~ ^/(config\.local\.php|config\.sample\.php|install\.sql|install\.sh|check\.php|\.gitignore|.*\.md)$ { deny all; }
location ~ ^/app/ { deny all; }
location ~ /\.git { deny all; }
```

---

## 🔒 Seguridad

- Sesiones HttpOnly + SameSite=Lax + strict mode + regeneración de ID en login
- CSRF (`hash_equals`) en todos los POST · solo-AJAX · rate limit por sesión · timeout 30 min
- bcrypt para operadores · prepared statements en el 100% de las consultas
- Validación estricta de cuentas OSCam (imposible inyectar directivas en `oscam.user`)
- Resellers aislados: solo ven/gestionan sus cuentas (también en Online y Kill)
- Créditos con descuento atómico (sin condiciones de carrera)
- Credenciales solo en `config.local.php` (gitignored) o variables de entorno
