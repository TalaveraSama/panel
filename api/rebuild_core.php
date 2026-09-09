<?php
/**
 * PANEL-OS 1.0.2 — Rebuild de oscam.user
 *
 * Genera el archivo de cuentas desde la BD del panel y lo publica
 * en OSCam a través de su API WebIF (o en disco si oscam_mode=local).
 * Después ejecuta "Reinit User DB" para aplicar cambios sin reiniciar.
 */

require_once __DIR__ . '/_secure.php';
require_once __DIR__ . '/../includes/oscam_client.php';

function runRebuild($db)
{
    global $PANEL_CONFIG;

    $res = $db->query("SELECT * FROM users ORDER BY id ASC");

    if (!$res) {
        return "DB ERROR: " . $db->error;
    }

    if ($res->num_rows === 0) {
        return "❌ DB VACIA - CANCELADO";
    }

    $caid  = $PANEL_CONFIG['account_caid'];
    $ident = $PANEL_CONFIG['account_ident'];
    $group = $PANEL_CONFIG['account_group'];

    $content = "# Generado por " . PANEL_NAME . " " . PANEL_VERSION .
               " — " . date('Y-m-d H:i:s') . "\n\n";
    $count = 0;

    while ($u = $res->fetch_assoc()) {

        if (empty($u['user']) || empty($u['pass'])) {
            continue;
        }

        /* defensa extra: nunca escribir valores que rompan el archivo */
        if (!oscam_valid_username($u['user']) || !oscam_valid_password($u['pass'])) {
            continue;
        }

        $exp  = preg_replace('/[^0-9\/\- :]/', '', (string)$u['expdate']);
        $maxc = max(1, (int)$u['max_conn']);

        $content .= "[account]\n";
        if ((int)$u['status'] === 0) {
            $content .= "disabled                      = 1\n";
        }
        $content .= "user                          = {$u['user']}\n";
        $content .= "pwd                           = {$u['pass']}\n";
        $content .= "caid                          = {$caid}\n";
        $content .= "expdate                       = {$exp}\n";
        $content .= "group                         = {$group}\n";
        $content .= "ident                         = {$ident}\n";
        $content .= "max_connections               = {$maxc}\n";
        $content .= "cacheex                       = 0\n";
        $content .= "cacheex_allow_request         = 1\n\n";

        $count++;
    }

    if ($count === 0) {
        return "❌ ERROR: SIN CUENTAS VÁLIDAS";
    }

    /* Publicar en OSCam (API remota o archivo local) */
    $w = oscam_write_userfile($content);

    if (!$w['ok']) {
        return "ERROR OSCAM: " . $w['msg'];
    }

    /* Recargar cuentas en caliente */
    $reinit = oscam_reinit_users();

    return "REBUILD OK ($count usuarios)" . ($reinit ? " + reinit" : " (reinit falló)");
}

/* ejecución directa: api/rebuild_core.php */
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    require_admin();
    echo json_encode(["result" => runRebuild($db)]);
}
