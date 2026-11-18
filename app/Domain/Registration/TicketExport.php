<?php

namespace App\Domain\Registration;

use App\Models\Event;
use Illuminate\Support\Str;
use Spatie\SimpleExcel\SimpleExcelWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class TicketExport
{
    public static function stream(Event $event): BinaryFileResponse
    {
        $questions = $event->allQuestions()->get();
        $path = storage_path('app/private/exports/'.Str::uuid().'.xlsx');
        @mkdir(dirname($path), 0775, true);

        $writer = SimpleExcelWriter::create($path)->noHeaderRow();
        $writer->addRow(array_merge(
            ['Folio', 'Fecha de registro', 'Nombre', 'Celular', 'Correo', 'Patrocinador', 'Origen', 'Promociones', 'Clic WhatsApp'],
            $questions->pluck('label')->all(),
        ));

        $event->tickets()->with(['person', 'sponsor'])->orderBy('id')->chunk(500, function ($tickets) use ($writer, $questions) {
            foreach ($tickets as $t) {
                $answers = $t->answers ?? [];
                $writer->addRow(array_map([self::class, 'safe'], array_merge([
                    $t->folio,
                    $t->created_at->format('d/m/Y H:i'),
                    $t->full_name,
                    substr($t->person->phone, 3),
                    $t->email ?? '',
                    $t->sponsor?->name ?? '',
                    $t->source->label(),
                    $t->person->promo_consent ? 'Sí' : 'No',
                    $t->whatsapp_clicked_at ? 'Sí' : 'No',
                ], $questions->map(fn ($q) => self::answer($answers[$q->key] ?? null))->all())));
            }
        });

        $writer->close();

        return response()->download($path, Str::slug($event->name).'-registros.xlsx')->deleteFileAfterSend();
    }

    private static function answer(mixed $value): string
    {
        return match (true) {
            is_array($value) => implode(', ', $value),
            is_bool($value) => $value ? 'Sí' : 'No',
            default => (string) ($value ?? ''),
        };
    }

    /** Evita que Excel interprete datos capturados por el público como fórmulas. */
    private static function safe(string $value): string
    {
        return $value !== '' && in_array($value[0], ['=', '+', '-', '@'], true) ? "'".$value : $value;
    }
}
