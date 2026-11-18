<?php

return [
    // Ruta oculta del panel de administración. No se enlaza desde ninguna página pública.
    'panel_path' => env('PANEL_PATH', 'acceso-gpm'),

    'privacy_notice_url' => env('PRIVACY_NOTICE_URL', '#'),

    'privacy_notice_version' => env('PRIVACY_NOTICE_VERSION', '2026-11'),

    'default_whatsapp_template' => 'Hola soy {nombre}, he adquirido mi acceso al evento {nombre_evento} con Folio: {folio}.',
];
