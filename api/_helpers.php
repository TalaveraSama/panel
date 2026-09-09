<?php
/**
 * PANEL-OS 1.0.2 — helpers compartidos de la API
 */

require_once __DIR__ . '/../includes/oscam_client.php';

/**
 * Regenera oscam.user desde la BD y lo publica en OSCam
 * (vía API remota o archivo local) + Reinit User DB.
 */
function safeRebuild($db)
{
    if (!function_exists('runRebuild')) {
        require_once __DIR__ . '/rebuild_core.php';
    }
    return runRebuild($db);
}
