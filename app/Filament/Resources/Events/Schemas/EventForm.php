<?php

namespace App\Filament\Resources\Events\Schemas;

use App\Enums\DuplicateRule;
use App\Models\Event;
use App\Models\EventType;
use App\Support\Phone;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class EventForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make('Datos generales')->columns(2)->columnSpanFull()->schema([
                Select::make('station_id')->label('Estación')->relationship('station', 'name')->required()->preload(),
                Select::make('event_type_id')->label('Tipo de evento')->relationship('eventType', 'name')->required()->preload()->live()
                    ->afterStateUpdated(function ($state, callable $set) {
                        if ($type = EventType::find($state)) {
                            $set('duplicate_rule', $type->default_duplicate_rule->value);
                        }
                    }),
                TextInput::make('name')->label('Nombre del evento')->required()->maxLength(150)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, callable $set, $get) => $get('slug') ? null : $set('slug', Str::slug($state))),
                TextInput::make('slug')->label('Dirección (URL)')->prefix('/e/')->required()->alphaDash()->unique(ignoreRecord: true),
                DateTimePicker::make('event_date')->label('Fecha del evento')->seconds(false),
                Select::make('manager_user_id')->label('Encargado del evento')->relationship('manager', 'name')->preload(),
                Textarea::make('description')->label('Descripción')->rows(3)->maxLength(500)->columnSpanFull(),
                FileUpload::make('image_path')->label('Imagen principal (cartel 4:5)')->image()->maxSize(3072)
                    ->disk('public')->directory('events')->columnSpanFull(),
            ]),
            Section::make('Periodo de registro')->columns(2)->columnSpanFull()->schema([
                DateTimePicker::make('registration_opens_at')->label('Abre')->seconds(false)->required(),
                DateTimePicker::make('registration_closes_at')->label('Cierra')->seconds(false)->required()->after('registration_opens_at'),
            ]),
            Section::make('Reglas y WhatsApp')->columns(2)->columnSpanFull()->schema([
                Select::make('duplicate_rule')->label('Regla de duplicado')->required()->default('per_event')
                    ->options(collect(DuplicateRule::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()]))
                    ->helperText('Con "por patrocinador", el registro público cuenta como "sin patrocinador"; el patrocinador solo se elige en el alta manual.'),
                Select::make('sponsors')->label('Patrocinadores')->relationship('sponsors', 'name')->multiple()->preload(),
                TextInput::make('whatsapp_number')->label('WhatsApp del evento')->tel()
                    ->helperText('Vacío = se usa el de la estación.')
                    ->rule(fn () => function ($attr, $value, $fail) {
                        if (filled($value) && Phone::normalize($value) === null) {
                            $fail('Ingresa un celular de 10 dígitos');
                        }
                    })
                    ->dehydrateStateUsing(fn ($state) => Phone::normalize($state)),
                Textarea::make('whatsapp_template')->label('Mensaje de WhatsApp')->rows(3)
                    ->placeholder(config('registro.default_whatsapp_template'))
                    ->helperText('Variables: {nombre}, {nombre_evento}, {folio}, {fecha}, {patrocinador}. Vacío = mensaje por defecto.')
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? $state : config('registro.default_whatsapp_template')),
            ]),
            Section::make('Publicación')->columnSpanFull()->schema([
                Toggle::make('is_published')->label('Publicado')
                    ->helperText('Solo puede haber un evento publicado por periodo de registro.')
                    ->rule(fn (Get $get, ?Event $record) => function ($attr, $value, $fail) use ($get, $record) {
                        if (! $value || ! $get('registration_opens_at') || ! $get('registration_closes_at')) {
                            return;
                        }

                        $overlap = Event::query()->where('is_published', true)
                            ->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))
                            ->where('registration_opens_at', '<=', $get('registration_closes_at'))
                            ->where('registration_closes_at', '>=', $get('registration_opens_at'))
                            ->exists();

                        if ($overlap) {
                            $fail('Ya hay un evento abierto en esas fechas');
                        }
                    }),
            ]),
        ]);
    }
}
