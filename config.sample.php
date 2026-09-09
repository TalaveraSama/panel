<?php
/**
 * PANEL-OS 1.0.2 — Configuración local
 *
 * Copia este archivo como `config.local.php` y edita tus datos.
 * `config.local.php` está en .gitignore: nunca se sube al repo.
 */
return [

    /* --- MySQL creado en aaPanel (Database → Add Database) --- */
    'db_host' => 'localhost',
    'db_user' => 'panelos',
    'db_pass' => 'CAMBIA_ESTA_CLAVE',
    'db_name' => 'panelos',

    /* --- OSCam en OTRO servidor (WebIF / XML-API) ---
     * En el servidor OSCam, dentro de oscam.conf:
     *   [webif]
     *   httpport    = 8888
     *   httpuser    = apiuser
     *   httppwd     = api_password
     *   httpallowed = 127.0.0.1,IP.DEL.PANEL     <- IP del server aaPanel
     */
    'oscam_scheme'  => 'http',            // http | https
    'oscam_host'    => '10.0.0.2',        // IP/host del servidor OSCam
    'oscam_port'    => 8888,              // httpport del WebIF
    'oscam_user'    => 'apiuser',         // httpuser
    'oscam_pass'    => 'api_password',    // httppwd
    'oscam_timeout' => 8,

    /* Archivo de cuentas gestionado vía API */
    'oscam_userfile' => 'oscam.user',

    /* remote = OSCam en otro server (recomendado)
     * local  = OSCam en este mismo server (escribe el archivo) */
    'oscam_mode'           => 'remote',
    'oscam_local_userfile' => '/etc/oscam/oscam.user',

    /* Plantilla de cuentas generadas */
    'account_caid'  => '1802',
    'account_ident' => '1802:000000',
    'account_group' => '1',
];
