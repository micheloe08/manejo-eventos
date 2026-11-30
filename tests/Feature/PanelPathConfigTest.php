<?php

/** Carga config/registro.php con APP_ENV y PANEL_PATH dados, y restaura el entorno. */
function registroConfigCon(array $env): array
{
    $keys = ['APP_ENV', 'PANEL_PATH'];
    $backup = [];
    foreach ($keys as $k) {
        $backup[$k] = [$_ENV[$k] ?? null, $_SERVER[$k] ?? null, getenv($k)];
    }

    try {
        foreach ($keys as $k) {
            $v = $env[$k] ?? null;
            if ($v === null) {
                unset($_ENV[$k], $_SERVER[$k]);
                putenv($k);
            } else {
                $_ENV[$k] = $_SERVER[$k] = $v;
                putenv("$k=$v");
            }
        }

        return require config_path('registro.php');
    } finally {
        foreach ($keys as $k) {
            [$e, $s, $g] = $backup[$k];
            $e === null ? (function () use ($k) { unset($_ENV[$k]); })() : $_ENV[$k] = $e;
            $s === null ? (function () use ($k) { unset($_SERVER[$k]); })() : $_SERVER[$k] = $s;
            $g === false ? putenv($k) : putenv("$k=$g");
        }
    }
}

it('en producción sin PANEL_PATH no arranca', function () {
    expect(fn () => registroConfigCon(['APP_ENV' => 'production', 'PANEL_PATH' => null]))
        ->toThrow(RuntimeException::class, 'PANEL_PATH');
});

it('en producción usa la ruta secreta sin diagonales', function () {
    expect(registroConfigCon(['APP_ENV' => 'production', 'PANEL_PATH' => '/mi-ruta-x7/'])['panel_path'])->toBe('mi-ruta-x7');
});

it('fuera de producción conserva el valor de desarrollo', function () {
    expect(registroConfigCon(['APP_ENV' => 'local', 'PANEL_PATH' => null])['panel_path'])->toBe('acceso-gpm');
});
