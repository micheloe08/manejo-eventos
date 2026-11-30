<?php

uses(Tests\TestCase::class, Illuminate\Foundation\Testing\RefreshDatabase::class);

use App\Domain\Import\HistoricalImport;
use App\Models\Event;
use App\Models\Person;
use App\Models\Ticket;
use Illuminate\Support\Facades\DB;

/** Genera un archivo sintético parecido al real: BOM, CRLF, correos compartidos, mayúsculas, URLs, 3 origenes. */
function qaBigCsv(int $n): string
{
    $out = ["\xEF\xBB\xBFID,Nombre completo,Número de celular,Correo,Usuario de red social,Fecha de registro,Origen,Veces registrado"];
    $origins = ['CSV', 'Excel', 'Ambos'];
    for ($i = 1; $i <= $n; $i++) {
        $phone = '667'.str_pad((string) (2000000 + $i), 7, '0', STR_PAD_LEFT);
        $email = $i % 15 === 0 ? 'Familia'.($i % 130).'@Ejemplo.MX ' : "prueba{$i}@ejemplo.mx";
        $name = $i % 2 ? "PRUEBA NÚMERO {$i}" : "prueba número {$i}";
        $social = match ($i % 3) { 0 => "@prueba{$i}", 1 => "https://instagram.com/prueba{$i}", default => "Prueba Texto {$i}" };
        $date = $i % 2 ? sprintf('%d/%02d/2025 %d:%02d:%02d', ($i % 28) + 1, ($i % 12) + 1, $i % 24, $i % 60, $i % 60)
            : sprintf('2025-%02d-%02d %02d:%02d:%02d', ($i % 12) + 1, ($i % 28) + 1, $i % 24, $i % 60, $i % 60);
        $out[] = "{$i},\"{$name}\",{$phone},{$email},{$social},{$date},{$origins[$i % 3]},1";
    }
    $path = tempnam(sys_get_temp_dir(), 'qabig').'.csv';
    file_put_contents($path, implode("\r\n", $out)."\r\n");

    return $path;
}

it('2,500 filas: analyze + commit en tiempo razonable, sin rechazos y reimport idempotente', function () {
    $e1 = Event::factory()->closed()->create();
    $e2 = Event::factory()->closed()->create();
    $path = qaBigCsv(2500);
    $imp = app(HistoricalImport::class);

    $t0 = microtime(true);
    $report = $imp->analyze($path);
    $tAnalyze = microtime(true) - $t0;

    $queries = 0;
    DB::listen(function () use (&$queries) { $queries++; });
    $t1 = microtime(true);
    $imp->commit($report, $e1, $e2);
    $tCommit = microtime(true) - $t1;
    $mem = memory_get_peak_usage(true) / 1048576;

    fwrite(STDERR, sprintf("\n[QA] 2500 filas: analyze %.2fs, commit %.2fs, %d consultas (%.1f/fila), pico memoria %.0f MB\n",
        $tAnalyze, $tCommit, $queries, $queries / 2500, $mem));

    expect($report->accepted)->toBe(2500)->and($report->rejected)->toBe([])
        ->and(Person::count())->toBe(2500)
        ->and($e1->tickets()->count())->toBe(1666)   // CSV (i%3=0) + Ambos (i%3=2)
        ->and($e2->tickets()->count())->toBe(1667)   // Excel (i%3=1) + Ambos
        ->and($tAnalyze + $tCommit)->toBeLessThan(60.0);

    $t2 = microtime(true);
    $again = $imp->commit($imp->analyze($path), $e1, $e2);
    fwrite(STDERR, sprintf("[QA] reimport 2500 filas: %.2fs\n", microtime(true) - $t2));
    expect($again->created)->toBe(0)->and(Ticket::count())->toBe(3333);
});
