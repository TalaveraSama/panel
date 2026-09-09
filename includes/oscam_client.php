<?php
/**
 * PANEL-OS 1.0.2 — Cliente API OSCam (WebIF / XML-API)
 *
 * Toda la comunicación con OSCam pasa por aquí. OSCam puede estar
 * en OTRO servidor: el panel solo necesita alcanzar su WebIF
 * (httpport) y autenticarse con httpuser/httppwd (Digest o Basic).
 *
 * Endpoints usados (OSCam WebIF estándar):
 *   oscamapi.json?part=status          → clientes online (JSON, builds nuevos)
 *   oscamapi.html?part=status          → clientes online (XML, fallback)
 *   oscamapi.html?part=files&file=...  → leer oscam.user (CDATA)
 *   files.html (POST filecontent)      → guardar oscam.user
 *   userconfig.html?action=reinit      → recargar cuentas (Reinit User DB)
 *   status.html?action=kill&threadid=  → desconectar cliente
 */

if (!isset($PANEL_CONFIG)) {
    require_once __DIR__ . '/../config.php';
}

/* ------------------------------------------------------------ */

function oscam_base_url(): string
{
    global $PANEL_CONFIG;
    return sprintf(
        '%s://%s:%d',
        $PANEL_CONFIG['oscam_scheme'],
        $PANEL_CONFIG['oscam_host'],
        $PANEL_CONFIG['oscam_port']
    );
}

/**
 * Petición HTTP al WebIF de OSCam.
 * Soporta Digest y Basic (CURLAUTH_ANY) — OSCam usa Digest por defecto.
 *
 * @param string     $path  ruta + query, ej. "/oscamapi.html?part=status"
 * @param array|null $post  campos POST (null = GET)
 * @return array{ok:bool, code:int, body:string, error:string}
 */
function oscam_request(string $path, ?array $post = null): array
{
    global $PANEL_CONFIG;

    $ch = curl_init(oscam_base_url() . $path);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => $PANEL_CONFIG['oscam_timeout'],
        CURLOPT_TIMEOUT        => $PANEL_CONFIG['oscam_timeout'] + 4,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => false,   // WebIF suele usar cert autofirmado
        CURLOPT_SSL_VERIFYHOST => false,
    ]);

    if ($PANEL_CONFIG['oscam_user'] !== '') {
        curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_ANY); // Digest o Basic
        curl_setopt(
            $ch,
            CURLOPT_USERPWD,
            $PANEL_CONFIG['oscam_user'] . ':' . $PANEL_CONFIG['oscam_pass']
        );
    }

    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }

    $body  = curl_exec($ch);
    $code  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    return [
        'ok'    => ($body !== false && $code >= 200 && $code < 400),
        'code'  => $code,
        'body'  => (string)$body,
        'error' => $error,
    ];
}

/* ------------------------------------------------------------
 * ESTADO / CLIENTES ONLINE
 * ---------------------------------------------------------- */

/**
 * Devuelve los clientes (type=c) conectados a OSCam.
 * Intenta JSON API primero y cae a XML API para máxima
 * compatibilidad entre builds de OSCam.
 *
 * @return array<string,array{ip:string,time:string,channel:string,protocol:string,thid:string}>
 *         indexado por nombre de usuario. Array vacío si no hay conexión.
 */
function oscam_online_clients(): array
{
    /* --- 1) JSON API (builds recientes) --- */
    $r = oscam_request('/oscamapi.json?part=status');

    if ($r['ok'] && $r['body'] !== '') {
        $j = json_decode($r['body'], true);
        $clients = $j['oscam']['status']['client'] ?? null;

        if (is_array($clients)) {
            $out = [];
            foreach ($clients as $c) {
                if (($c['type'] ?? '') !== 'c') continue;

                $name = $c['name'] ?? ($c['name_enc'] ?? '');
                if ($name === '') continue;
                $name = urldecode($name);

                $out[$name] = [
                    'ip'       => $c['connection']['ip'] ?? '-',
                    'time'     => oscam_fmt_time($c['times']['online'] ?? 0),
                    'channel'  => $c['request']['channelname']
                                  ?? ($c['user']['lastchannel'] ?? '-'),
                    'protocol' => $c['protocol'] ?? '-',
                    'thid'     => $c['thid'] ?? '',
                ];
            }
            return $out;
        }
    }

    /* --- 2) XML API (todas las versiones con WebIF) --- */
    $r = oscam_request('/oscamapi.html?part=status');

    if (!$r['ok'] || $r['body'] === '') {
        return [];
    }

    libxml_use_internal_errors(true);
    $xml = simplexml_load_string($r['body']);

    if (!$xml || !isset($xml->status->client)) {
        return [];
    }

    $out = [];
    foreach ($xml->status->client as $c) {
        if ((string)$c['type'] !== 'c') continue;

        $name = (string)$c['name'];
        if ($name === '') continue;

        $channel = trim((string)$c->request);
        $out[$name] = [
            'ip'       => (string)($c->connection['ip'] ?? '-') ?: '-',
            'time'     => oscam_fmt_time((int)($c->times['online'] ?? 0)),
            'channel'  => $channel !== '' ? $channel : '-',
            'protocol' => (string)$c['protocol'] ?: '-',
            'thid'     => (string)$c['thid'],
        ];
    }

    return $out;
}

/** ¿Responde el WebIF de OSCam? */
function oscam_is_alive(): bool
{
    $r = oscam_request('/oscamapi.html?part=status');
    return $r['ok'];
}

/* ------------------------------------------------------------
 * ARCHIVO DE USUARIOS (oscam.user) VÍA API
 * ---------------------------------------------------------- */

/** Lee oscam.user a través de la XML-API. Devuelve null si falla. */
function oscam_read_userfile(): ?string
{
    global $PANEL_CONFIG;

    $file = rawurlencode($PANEL_CONFIG['oscam_userfile']);
    $r = oscam_request('/oscamapi.html?part=files&file=' . $file);

    if (!$r['ok'] || $r['body'] === '') {
        return null;
    }

    if (preg_match('/<!\[CDATA\[(.*?)\]\]>/s', $r['body'], $m)) {
        return $m[1];
    }

    return null;
}

/**
 * Escribe oscam.user.
 *  - remote: POST files.html (mismo mecanismo que "Save" del WebIF)
 *  - local : escribe el archivo en disco (OSCam en este servidor)
 *
 * @return array{ok:bool, msg:string}
 */
function oscam_write_userfile(string $content): array
{
    global $PANEL_CONFIG;

    if ($PANEL_CONFIG['oscam_mode'] === 'local') {
        $file = $PANEL_CONFIG['oscam_local_userfile'];

        if (is_file($file)) {
            @copy($file, $file . '.bak');
        }
        if (@file_put_contents($file, $content) === false) {
            return ['ok' => false, 'msg' => 'No se pudo escribir ' . $file];
        }
        return ['ok' => true, 'msg' => 'Archivo local actualizado'];
    }

    /* remoto: subir por WebIF */
    $r = oscam_request('/files.html', [
        'part'        => 'files',
        'file'        => $PANEL_CONFIG['oscam_userfile'],
        'filecontent' => $content,
    ]);

    if (!$r['ok']) {
        return [
            'ok'  => false,
            'msg' => 'OSCam no aceptó el archivo (HTTP ' . $r['code'] . ') ' . $r['error'],
        ];
    }

    return ['ok' => true, 'msg' => 'oscam.user subido vía API'];
}

/** Recarga la base de cuentas de OSCam (Reinit User DB). */
function oscam_reinit_users(): bool
{
    $r = oscam_request('/userconfig.html?action=reinit');
    return $r['ok'];
}

/* ------------------------------------------------------------
 * KILL DE SESIÓN
 * ---------------------------------------------------------- */

/**
 * Desconecta a un usuario: busca su threadid en el status
 * y ejecuta status.html?action=kill&threadid=...
 *
 * @return array{ok:bool, msg:string}
 */
function oscam_kill_user(string $username): array
{
    $clients = oscam_online_clients();

    if (!isset($clients[$username]) || $clients[$username]['thid'] === '') {
        return ['ok' => false, 'msg' => 'Usuario no está conectado'];
    }

    $thid = $clients[$username]['thid'];
    $r = oscam_request('/status.html?action=kill&threadid=' . rawurlencode($thid));

    if (!$r['ok']) {
        return ['ok' => false, 'msg' => 'OSCam no respondió (HTTP ' . $r['code'] . ')'];
    }

    return ['ok' => true, 'msg' => 'Sesión terminada'];
}

/* ------------------------------------------------------------
 * HELPERS
 * ---------------------------------------------------------- */

/** Formatea segundos como HH:MM:SS. */
function oscam_fmt_time($sec): string
{
    /* algunos builds ya devuelven "hh:mm:ss" */
    if (is_string($sec) && strpos($sec, ':') !== false) {
        return $sec;
    }

    $sec = (int)$sec;
    if ($sec <= 0) return '-';

    return sprintf('%02d:%02d:%02d', floor($sec / 3600), floor(($sec % 3600) / 60), $sec % 60);
}

/** Valida nombre de usuario OSCam (sin espacios, =, saltos de línea). */
function oscam_valid_username(string $u): bool
{
    return (bool)preg_match('/^[A-Za-z0-9._-]{2,64}$/', $u);
}

/** Valida password OSCam (sin caracteres que rompan el archivo .user). */
function oscam_valid_password(string $p): bool
{
    return $p !== '' && strlen($p) <= 64 && !preg_match('/[\s=\[\]]/', $p);
}
