<?php

namespace App\Filament\Resources\Tickets\Schemas;

use App\Enums\QuestionType;
use App\Models\Event;
use App\Support\Phone;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class TicketForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('event_id')->label('Evento')->required()->live()
                ->options(fn () => Event::query()->orderByDesc('registration_opens_at')->pluck('name', 'id'))
                ->default(fn () => Event::current()?->id),
            TextInput::make('phone')->label('Celular')->tel()->required()
                ->rule(fn () => function ($attr, $value, $fail) {
                    if (Phone::normalize($value) === null) {
                        $fail('Ingresa un celular de 10 dígitos');
                    }
                }),
            TextInput::make('full_name')->label('Nombre completo')->maxLength(120)
                ->helperText('Si la persona ya existe, puedes dejarlo vacío y se usa su nombre guardado.'),
            TextInput::make('email')->label('Correo')->email(),
            Select::make('sponsor_id')->label('Patrocinador (opcional)')
                ->options(fn (Get $get) => Event::find($get('event_id'))?->sponsors()->pluck('name', 'sponsors.id') ?? []),
            Section::make('Preguntas del evento')->columnSpanFull()->columns(2)
                ->visible(fn (Get $get) => (bool) Event::find($get('event_id'))?->questions()->exists())
                ->schema(fn (Get $get) => self::questionFields(Event::find($get('event_id')))),
            Checkbox::make('privacy_by_phone')->label('La persona aceptó el aviso de privacidad por teléfono')->accepted()->columnSpanFull(),
            Checkbox::make('promo')->label('Acepta recibir promociones')->columnSpanFull(),
        ]);
    }

    private static function questionFields(?Event $event): array
    {
        if (! $event) {
            return [];
        }

        return $event->questions()->get()->map(function ($q) {
            $field = match ($q->type) {
                QuestionType::SingleChoice => Select::make("answers.{$q->key}")->options(array_combine($q->options ?? [], $q->options ?? [])),
                QuestionType::MultiChoice => Select::make("answers.{$q->key}")->multiple()->options(array_combine($q->options ?? [], $q->options ?? [])),
                QuestionType::Boolean => Select::make("answers.{$q->key}")->options(['1' => 'Sí', '0' => 'No']),
                QuestionType::Number, QuestionType::Currency => TextInput::make("answers.{$q->key}")->numeric(),
                default => TextInput::make("answers.{$q->key}"),
            };

            return $field->label($q->label)->required($q->required);
        })->all();
    }
}
