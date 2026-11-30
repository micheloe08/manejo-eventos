<?php

function assertSecurityHeaders($res): void
{
    $res->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeaderMissing('X-Powered-By');

    $csp = (string) $res->headers->get('Content-Security-Policy');
    expect($csp)->toContain("frame-ancestors 'self'")->not->toContain('script-src');
    expect((string) $res->headers->get('Permissions-Policy'))->toContain('camera=()');
}

it('las páginas públicas y el panel mandan las cabeceras de seguridad', function () {
    assertSecurityHeaders($this->get('/'));
    assertSecurityHeaders($this->get('/'.config('registro.panel_path').'/login'));
});

it('HSTS solo en https', function () {
    $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');
    $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=604800');
});

it('las respuestas 404 también llevan las cabeceras', function () {
    $this->get('/admin')->assertNotFound()->assertHeader('X-Frame-Options', 'SAMEORIGIN');
});
