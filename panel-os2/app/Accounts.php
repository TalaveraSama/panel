<?php
/**
 * PANEL-OS 2 — Gestión de cuentas OSCam
 * BD (fuente de verdad) ⇄ oscam.user (publicado vía API).
 */

class Accounts
{
    /**
     * Genera oscam.user desde la BD, lo publica vía API y hace reinit.
     * @return array{ok:bool, msg:string, count:int}
     */
    public static function publish(): array
    {
        global $CFG;

        $res = db()->query("SELECT * FROM accounts ORDER BY id ASC");
        if (!$res) {
            return ['ok' => false, 'msg' => 'Error BD: ' . db()->error, 'count' => 0];
        }

        $content = "# " . PANEL2_NAME . " " . PANEL2_VERSION . " — " . date('Y-m-d H:i:s') . "\n\n";
        $count = 0;

        while ($a = $res->fetch_assoc()) {

            if (!OscamApi::validUsername($a['username']) || !OscamApi::validPassword($a['password'])) {
                continue;
            }

            $exp  = preg_replace('/[^0-9\/\- :]/', '', (string)$a['expire_at']);
            $maxc = max(1, (int)$a['max_connections']);

            $content .= "[account]\n";
            if ((int)$a['enabled'] === 0) {
                $content .= "disabled                      = 1\n";
            }
            $content .= "user                          = {$a['username']}\n";
            $content .= "pwd                           = {$a['password']}\n";
            $content .= "caid                          = {$CFG['account_caid']}\n";
            $content .= "expdate                       = {$exp}\n";
            $content .= "group                         = {$CFG['account_group']}\n";
            $content .= "ident                         = {$CFG['account_ident']}\n";
            $content .= "max_connections               = {$maxc}\n";
            $content .= "cacheex                       = 0\n";
            $content .= "cacheex_allow_request         = 1\n\n";
            $count++;
        }

        if ($count === 0) {
            return ['ok' => false, 'msg' => 'Sin cuentas válidas — publicación cancelada', 'count' => 0];
        }

        $w = oscam()->writeUserfile($content);
        if (!$w['ok']) {
            return ['ok' => false, 'msg' => $w['msg'], 'count' => $count];
        }

        $re = oscam()->reinitUsers();

        return [
            'ok'    => true,
            'msg'   => "Publicadas $count cuentas" . ($re ? ' + reinit OK' : ' (reinit falló)'),
            'count' => $count,
        ];
    }

    /**
     * Importa el oscam.user actual del servidor OSCam hacia la BD.
     * @return array{ok:bool, msg:string, imported:int, total:int}
     */
    public static function import(int $ownerId): array
    {
        $text = oscam()->readUserfile();

        if ($text === null) {
            return ['ok' => false, 'msg' => 'No se pudo leer oscam.user vía API', 'imported' => 0, 'total' => 0];
        }

        $accounts = self::parseUserfile($text);

        $stmt = db()->prepare("
            INSERT INTO accounts (username, password, expire_at, max_connections, enabled, owner_id)
            VALUES (?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE
                password        = VALUES(password),
                expire_at       = VALUES(expire_at),
                max_connections = VALUES(max_connections),
                enabled         = VALUES(enabled)
        ");

        $n = 0;
        foreach ($accounts as $a) {
            if (empty($a['username']) || empty($a['password'])) continue;

            $exp  = $a['expire_at'] ?? null;
            $maxc = $a['max_connections'] ?? 1;
            $en   = $a['enabled'] ?? 1;

            $stmt->bind_param('sssiii', $a['username'], $a['password'], $exp, $maxc, $en, $ownerId);
            if ($stmt->execute()) $n++;
        }

        return ['ok' => true, 'msg' => "Importadas $n de " . count($accounts), 'imported' => $n, 'total' => count($accounts)];
    }

    /** Parser del formato [account] de oscam.user */
    public static function parseUserfile(string $text): array
    {
        $accounts = [];
        $cur = null;

        foreach (preg_split('/\r?\n/', $text) as $line) {
            $line = trim($line);

            if ($line === '[account]') {
                if ($cur && !empty($cur['username'])) $accounts[] = $cur;
                $cur = ['enabled' => 1];
                continue;
            }

            if ($cur === null || $line === '' || $line[0] === '#') continue;

            $p = explode('=', $line, 2);
            if (count($p) !== 2) continue;

            $k = trim($p[0]);
            $v = trim($p[1]);

            switch ($k) {
                case 'user':            $cur['username'] = $v; break;
                case 'pwd':             $cur['password'] = $v; break;
                case 'expdate':         $cur['expire_at'] = $v; break;
                case 'max_connections': $cur['max_connections'] = (int)$v; break;
                case 'disabled':        if ($v === '1') $cur['enabled'] = 0; break;
            }
        }

        if ($cur && !empty($cur['username'])) $accounts[] = $cur;

        return $accounts;
    }
}
