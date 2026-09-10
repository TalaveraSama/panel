<?php
/**
 * PANEL-OS 2 — Configuración local
 * Copia este archivo como `config.local.php` y edita tus datos.
 * `config.local.php` está en .gitignore: nunca se sube al repo.
 */
return [

    /* --- MySQL creado en aaPanel (Database → Add Database) --- */
    'db_host' => 'localhost',
    'db_user' => 'panelos2',
    'db_pass' => 'CAMBIA_ESTA_CLAVE',
    'db_name' => 'panelos2',

    /* --- OSCam en OTRO servidor (WebIF / XML-API) ---
     * En oscam.conf del servidor OSCam:
     *   [webif]
     *   httpport    = 8888
     *   httpuser    = apiuser
     *   httppwd     = api_password
     *   httpallowed = 127.0.0.1,IP.DEL.PANEL
     */
    'oscam_scheme'  => 'http',           // http | https
    'oscam_host'    => '10.0.0.2',       // IP/host del servidor OSCam
    'oscam_port'    => 8888,             // httpport del WebIF
    'oscam_user'    => 'apiuser',        // httpuser
    'oscam_pass'    => 'api_password',   // httppwd
    'oscam_timeout' => 8,

    /* Archivo de cuentas gestionado vía API */
    'oscam_userfile' => 'oscam.user',

    /* Plantilla de cuentas generadas */
    'account_caid'  => '1802',
    'account_ident' => '1802:000000',
    'account_group' => '1',
];
