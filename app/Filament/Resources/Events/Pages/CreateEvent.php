<?php

namespace App\Filament\Resources\Events\Pages;

use App\Filament\Resources\Events\EventResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEvent extends CreateRecord
{
    protected static string $resource = EventResource::class;

    /** Copia las preguntas de la plantilla del tipo de evento. */
    protected function afterCreate(): void
    {
        // Plantillas viejas pueden traer claves repetidas o vacías: se conserva la primera de cada clave.
        $questions = collect($this->record->eventType->default_questions ?? [])
            ->filter(fn ($q) => filled($q['key'] ?? null))
            ->unique('key')
            ->values();

        foreach ($questions as $i => $q) {
            $this->record->allQuestions()->create([
                'key' => $q['key'],
                'label' => $q['label'],
                'type' => $q['type'],
                'required' => (bool) ($q['required'] ?? false),
                'options' => $q['options'] ?? null,
                'help_text' => $q['help_text'] ?? null,
                'sort' => $i + 1,
            ]);
        }
    }
}
