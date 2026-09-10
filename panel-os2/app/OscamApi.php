<?php
/**
 * PANEL-OS 2 — Cliente oficial de la API de OSCam (WebIF / XML-API)
 * =================================================================
 * Implementa los endpoints REALES documentados del WebIF de OSCam
 * (wiki.streamboard.tv → OSCam XML API):
 *
 *   GET  /oscamapi.html?part=status                → clientes/readers (XML, todas las versiones)
 *   GET  /oscamapi.html?part=status&appendlog=1    → status + log
 *   GET  /oscamapi.json?part=status                → JSON (builds recientes)
 *   GET  /oscamapi.html?part=userstats             → estadísticas por usuario
 *   GET  /oscamapi.html?part=files&file=oscam.user → leer archivo (CDATA)
 *   POST /files.html (file, filecontent)           → guardar archivo (botón Save del WebIF)
 *   GET  /userconfig.html?action=reinit            → Reinit User DB (recarga en caliente)
 *   GET  /status.html?action=kill&threadid=XX      → matar sesión de cliente
 *   GET  /status.html?action=restart&label=XX      → reiniciar reader
 *
 * Autenticación: HTTP Digest (por defecto en OSCam) o Basic → CURLAUTH_ANY.
 * OSCam puede estar en OTRO servidor: protégelo con httpallowed.
 */

class OscamApi
{
    private string $base;
    private string $user;
    private string $pass;
    private int $timeout;
    private string $userfile;

    /** cache por-request del status parseado */
    private ?array $statusCache = null;

    public function __construct(array $cfg)
    {
        $this->base = sprintf(
            '%s://%s:%d',
            $cfg['oscam_scheme'] ?? 'http',
            $cfg['oscam_host'] ?? '127.0.0.1',
            (int)($cfg['oscam_port'] ?? 8888)
        );
        $this->user     = (string)($cfg['oscam_user'] ?? '');
        $this->pass     = (string)($cfg['oscam_pass'] ?? '');
        $this->timeout  = (int)($cfg['oscam_timeout'] ?? 8);
        $this->userfile = (string)($cfg['oscam_userfile'] ?? 'oscam.user');
    }

    /* ============================================================
     * HTTP
     * ========================================================== */

    /** @return array{ok:bool, code:int, body:string, error:string} */
    public function request(string $path, ?array $post = null): array
    {
        $ch = curl_init($this->base . $path);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => $this->timeout,
            CURLOPT_TIMEOUT        => $this->timeout + 4,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => false,   // WebIF: cert autofirmado
            CURLOPT_SSL_VERIFYHOST => false,
        ]);

        if ($this->user !== '') {
            curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_ANY);  // Digest o Basic
            curl_setopt($ch, CURLOPT_USERPWD, $this->user . ':' . $this->pass);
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

    /* ============================================================
     * STATUS (clientes + readers + versión)
     * ========================================================== */

    /**
     * Status completo parseado (con fallback JSON → XML).
     * @return array{alive:bool, version:string, clients:array, readers:array, error:string}
     */
    public function status(bool $fresh = false): array
    {
        if ($this->statusCache !== null && !$fresh) {
            return $this->statusCache;
        }

        $out = ['alive' => false, 'version' => '', 'clients' => [], 'readers' => [], 'error' => ''];

        /* --- 1) JSON API --- */
        $r = $this->request('/oscamapi.json?part=status');

        if ($r['ok'] && $r['body'] !== '') {
            $j = json_decode($r['body'], true);
            $clients = $j['oscam']['status']['client'] ?? null;

            if (is_array($clients)) {
                $out['alive']   = true;
                $out['version'] = (string)($j['oscam']['version'] ?? '');

                foreach ($clients as $c) {
                    $this->collectClient(
                        $out,
                        (string)($c['type'] ?? ''),
                        urldecode((string)($c['name'] ?? ($c['name_enc'] ?? ''))),
                        (string)($c['protocol'] ?? '-'),
                        (string)($c['connection']['ip'] ?? '-'),
                        $c['times']['online'] ?? 0,
                        $c['times']['idle'] ?? 0,
                        (string)($c['request']['channelname'] ?? ''),
                        (string)($c['thid'] ?? ''),
                        (string)($c['connection']['state'] ?? ($c['connection']['$'] ?? 'CONNECTED')),
                        (string)($c['request']['caid'] ?? ''),
                        (string)($c['request']['srvid'] ?? '')
                    );
                }
                return $this->statusCache = $out;
            }
        }

        /* --- 2) XML API (universal) --- */
        $r = $this->request('/oscamapi.html?part=status');

        if (!$r['ok'] || $r['body'] === '') {
            $out['error'] = $r['error'] !== '' ? $r['error'] : ('HTTP ' . $r['code']);
            return $this->statusCache = $out;
        }

        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($r['body']);

        if (!$xml) {
            $out['error'] = 'XML inválido';
            return $this->statusCache = $out;
        }

        $out['alive']   = true;
        $out['version'] = trim((string)($xml['version'] ?? ''));

        if (isset($xml->status->client)) {
            foreach ($xml->status->client as $c) {
                $this->collectClient(
                    $out,
                    (string)$c['type'],
                    (string)$c['name'],
                    (string)$c['protocol'],
                    (string)($c->connection['ip'] ?? '-'),
                    (int)($c->times['online'] ?? 0),
                    (int)($c->times['idle'] ?? 0),
                    trim((string)$c->request),
                    (string)$c['thid'],
                    trim((string)$c->connection),
                    (string)($c->request['caid'] ?? ''),
                    (string)($c->request['srvid'] ?? '')
                );
            }
        }

        return $this->statusCache = $out;
    }

    /** normaliza y clasifica un cliente del status */
    private function collectClient(
        array &$out, string $type, string $name, string $protocol,
        string $ip, $online, $idle, string $channel, string $thid,
        string $connState, string $caid, string $srvid
    ): void {
        if ($name === '') return;

        $row = [
            'name'     => $name,
            'protocol' => $protocol ?: '-',
            'ip'       => $ip ?: '-',
            'online'   => self::fmtTime($online),
            'idle'     => self::fmtTime($idle),
            'channel'  => $channel !== '' ? $channel : '-',
            'thid'     => $thid,
            'state'    => $connState ?: '-',
            'caid'     => $caid,
            'srvid'    => $srvid,
        ];

        if ($type === 'c') {
            $out['clients'][$name] = $row;
        } elseif ($type === 'r' || $type === 'p') {
            $row['type'] = $type === 'r' ? 'reader' : 'proxy';
            $out['readers'][] = $row;
        }
    }

    public function isAlive(): bool
    {
        return $this->status()['alive'];
    }

    public function version(): string
    {
        return $this->status()['version'];
    }

    /** @return array<string,array> clientes (type=c) indexados por usuario */
    public function onlineClients(): array
    {
        return $this->status()['clients'];
    }

    /** @return array[] readers/proxies (type=r|p) */
    public function readers(): array
    {
        return $this->status()['readers'];
    }

    /* ============================================================
     * LOG EN VIVO (part=status&appendlog=1)
     * ========================================================== */

    public function log(int $maxLines = 120): array
    {
        $r = $this->request('/oscamapi.html?part=status&appendlog=1');

        if (!$r['ok']) return [];

        if (!preg_match('/<log>\s*<!\[CDATA\[(.*?)\]\]>\s*<\/log>/s', $r['body'], $m)) {
            /* algunos builds sin CDATA */
            if (!preg_match('/<log>(.*?)<\/log>/s', $r['body'], $m)) return [];
        }

        $lines = preg_split('/\r?\n/', trim($m[1]));
        $lines = array_values(array_filter($lines, fn($l) => trim($l) !== ''));

        return array_slice($lines, -$maxLines);
    }

    /* ============================================================
     * ESTADÍSTICAS POR USUARIO (part=userstats)
     * ========================================================== */

    public function userStats(): array
    {
        $r = $this->request('/oscamapi.html?part=userstats');
        if (!$r['ok']) return [];

        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($r['body']);
        if (!$xml || !isset($xml->users->user)) return [];

        $out = [];
        foreach ($xml->users->user as $u) {
            $name = (string)$u['name'];
            if ($name === '') continue;

            $out[$name] = [
                'status'        => (string)$u['status'],
                'ip'            => (string)$u['ip'] ?: '-',
                'cwok'          => (int)($u->stats->cwok ?? 0),
                'cwnok'         => (int)($u->stats->cwnok ?? 0),
                'ecmtime'       => (string)($u->stats->cwlastresptime ?? ''),
                'lastchannel'   => (string)($u->stats->lastchannel ?? '') ?: '-',
                'timeonchannel' => self::fmtTime((int)($u->stats->timeonchannel ?? 0)),
            ];
        }
        return $out;
    }

    /* ============================================================
     * ARCHIVO oscam.user VÍA API
     * ========================================================== */

    public function readUserfile(): ?string
    {
        $r = $this->request('/oscamapi.html?part=files&file=' . rawurlencode($this->userfile));

        if (!$r['ok'] || $r['body'] === '') return null;

        if (preg_match('/<!\[CDATA\[(.*?)\]\]>/s', $r['body'], $m)) {
            return $m[1];
        }
        return null;
    }

    /** @return array{ok:bool, msg:string} */
    public function writeUserfile(string $content): array
    {
        $r = $this->request('/files.html', [
            'part'        => 'files',
            'file'        => $this->userfile,
            'filecontent' => $content,
        ]);

        if (!$r['ok']) {
            return ['ok' => false, 'msg' => 'OSCam rechazó el archivo (HTTP ' . $r['code'] . ') ' . $r['error']];
        }
        return ['ok' => true, 'msg' => 'oscam.user publicado vía API'];
    }

    /** Reinit User DB — aplica cuentas sin reiniciar OSCam */
    public function reinitUsers(): bool
    {
        return $this->request('/userconfig.html?action=reinit')['ok'];
    }

    /* ============================================================
     * ACCIONES
     * ========================================================== */

    /** Desconecta a un usuario por threadid real. @return array{ok:bool,msg:string} */
    public function killUser(string $username): array
    {
        $clients = $this->onlineClients();

        if (!isset($clients[$username]) || $clients[$username]['thid'] === '') {
            return ['ok' => false, 'msg' => 'El usuario no está conectado'];
        }

        $r = $this->request('/status.html?action=kill&threadid=' . rawurlencode($clients[$username]['thid']));

        return $r['ok']
            ? ['ok' => true,  'msg' => 'Sesión terminada']
            : ['ok' => false, 'msg' => 'OSCam no respondió (HTTP ' . $r['code'] . ')'];
    }

    /** Reinicia un reader por label. */
    public function restartReader(string $label): bool
    {
        return $this->request('/status.html?action=restart&label=' . rawurlencode($label))['ok'];
    }

    /* ============================================================
     * HELPERS
     * ========================================================== */

    public static function fmtTime($sec): string
    {
        if (is_string($sec) && strpos($sec, ':') !== false) return $sec;

        $sec = (int)$sec;
        if ($sec <= 0) return '-';

        if ($sec >= 86400) {
            $d = floor($sec / 86400);
            return sprintf('%dd %02d:%02d', $d, floor(($sec % 86400) / 3600), floor(($sec % 3600) / 60));
        }
        return sprintf('%02d:%02d:%02d', floor($sec / 3600), floor(($sec % 3600) / 60), $sec % 60);
    }

    public static function validUsername(string $u): bool
    {
        return (bool)preg_match('/^[A-Za-z0-9._-]{2,64}$/', $u);
    }

    public static function validPassword(string $p): bool
    {
        return $p !== '' && strlen($p) <= 64 && !preg_match('/[\s=\[\]#]/', $p);
    }
}
