<?php

return [
    // Ruta oculta del panel de administración. No se enlaza desde ninguna página pública.
    // En producción es obligatoria: sin ella la app no arranca, para no publicar el panel en una ruta conocida.
    'panel_path' => (function () {
        $path = trim((string) env('PANEL_PATH'), '/');

        if ($path === '' && env('APP_ENV') === 'production') {
            throw new RuntimeException('Falta PANEL_PATH en el .env de producción. Define una ruta secreta propia para el panel.');
        }

        return $path !== '' ? $path : 'acceso-gpm';
    })(),

    // Vacío = se usa el aviso propio en /aviso-de-privacidad.
    'privacy_notice_url' => env('PRIVACY_NOTICE_URL'),

    // Sitio de la marca que cita el aviso de privacidad.
    'brand_site_url' => env('BRAND_SITE_URL', 'https://gpmtuportal.com'),

    'privacy_notice_version' => env('PRIVACY_NOTICE_VERSION', '2026-11'),

    'default_whatsapp_template' => 'Hola soy {nombre}, he adquirido mi acceso al evento {nombre_evento} con Folio: {folio}.',
];
