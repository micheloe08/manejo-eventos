<?php

namespace App\Domain\Registration;

use App\Enums\QuestionType;
use App\Models\Event;
use App\Models\EventQuestion;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Cell\EmptyCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use Spatie\SimpleExcel\SimpleExcelWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

final class TicketExport
{
    /** Límite de caracteres de una celda de Excel. */
    private const MAX_CELL = 32767;

    /** Las exportaciones que quedaron a medias (error, tiempo agotado) se borran después de esta antigüedad. */
    private const STALE_SECONDS = 3600;

    public static function stream(Event $event): BinaryFileResponse
    {
        $dir = storage_path('app/private/exports');
        @mkdir($dir, 0775, true);
        self::purgeStale($dir);

        $questions = $event->allQuestions()->get();
        $path = $dir.'/'.Str::uuid().'.xlsx';

        try {
            $writer = SimpleExcelWriter::create($path)->noHeaderRow();
            $writer->addRow(self::row(array_merge(
                ['Folio', 'Fecha de registro', 'Nombre', 'Celular', 'Correo', 'Patrocinador', 'Origen', 'Promociones', 'Clic WhatsApp'],
                $questions->pluck('label')->all(),
            )));

            $event->tickets()->with(['person', 'sponsor'])->orderBy('id')->chunk(500, function ($tickets) use ($writer, $questions) {
                foreach ($tickets as $t) {
                    $answers = $t->answers ?? [];
                    $writer->addRow(self::row(array_merge([
                        $t->folio,
                        $t->created_at->format('d/m/Y H:i'),
                        (string) $t->full_name,
                        substr($t->person->phone, 3),
                        $t->email ?? '',
                        $t->sponsor?->name ?? '',
                        $t->source->label(),
                        $t->person->promo_consent ? 'Sí' : 'No',
                        $t->whatsapp_clicked_at ? 'Sí' : 'No',
                    ], $questions->map(fn (EventQuestion $q) => self::answer($q, $answers[$q->key] ?? null))->all())));
                }
            });

            $writer->close();
        } catch (Throwable $e) {
            @unlink($path);

            throw $e;
        }

        $name = (Str::slug($event->name) ?: 'evento-'.$event->id).'-registros.xlsx';

        return response()->download($path, $name)->deleteFileAfterSend();
    }

    /**
     * Todas las celdas se escriben como texto: así ninguna puede volverse fórmula al abrir el archivo.
     *
     * @param  list<string>  $values
     */
    private static function row(array $values): Row
    {
        return new Row(array_map(
            fn (string $v) => $v === '' ? new EmptyCell(null, null) : new StringCell(self::fit(self::safe($v)), null),
            $values,
        ));
    }

    private static function answer(EventQuestion $question, mixed $value): string
    {
        if ($question->type === QuestionType::Boolean && $value !== null && $value !== '') {
            $yes = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

            if ($yes !== null) {
                return $yes ? 'Sí' : 'No';
            }
        }

        return match (true) {
            is_array($value) => implode(', ', $value),
            is_bool($value) => $value ? 'Sí' : 'No',
            default => (string) ($value ?? ''),
        };
    }

    /**
     * Si alguien edita la celda en Excel o guarda el archivo como CSV, un "=" inicial volvería a ser fórmula.
     * Por eso solo ese caso lleva apóstrofo; "+", "-" y "@" se dejan tal cual (números negativos, teléfonos, usuarios).
     */
    private static function safe(string $value): string
    {
        return str_starts_with($value, '=') ? "'".$value : $value;
    }

    private static function fit(string $value): string
    {
        return mb_strlen($value) > self::MAX_CELL ? mb_substr($value, 0, self::MAX_CELL - 1).'…' : $value;
    }

    private static function purgeStale(string $dir): void
    {
        foreach (glob($dir.'/*.xlsx') ?: [] as $file) {
            if (@filemtime($file) < time() - self::STALE_SECONDS) {
                @unlink($file);
            }
        }
    }
}
