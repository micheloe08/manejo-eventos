<?php

namespace App\Filament\Resources\EventTypes\Schemas;

use App\Enums\DuplicateRule;
use App\Enums\QuestionType;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class EventTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Nombre')->required()
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($state, callable $set, $get) => $get('slug') ? null : $set('slug', Str::slug($state))),
            TextInput::make('slug')->label('Identificador')->required()->alphaDash()->unique(ignoreRecord: true),
            Select::make('default_duplicate_rule')->label('Regla de duplicado por defecto')->required()
                ->options(collect(DuplicateRule::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])),
            Repeater::make('default_questions')->label('Preguntas de la plantilla')->columnSpanFull()->columns(2)
                ->schema(self::templateQuestionFields())->reorderable()->collapsible()->defaultItems(0),
        ]);
    }

    /** En la plantilla, la clave no puede repetirse entre preguntas. */
    private static function templateQuestionFields(): array
    {
        $fields = self::questionFields();
        $fields[1] = $fields[1]->distinct()->validationMessages(['distinct' => 'Esta clave se repite en otra pregunta de la plantilla.']);

        return $fields;
    }

    /** Campos de una pregunta, compartidos con el editor de preguntas del evento. */
    public static function questionFields(): array
    {
        return [
            TextInput::make('label')->label('Pregunta')->required()->maxLength(150)
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($state, callable $set, $get) => $get('key') ? null : $set('key', Str::slug($state, '_'))),
            TextInput::make('key')->label('Clave interna')->required()->regex('/^[a-z0-9_]+$/')->maxLength(60),
            Select::make('type')->label('Tipo')->required()->live()
                ->options(collect(QuestionType::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])),
            Toggle::make('required')->label('Obligatoria')->inline(false),
            TagsInput::make('options')->label('Opciones')->columnSpanFull()
                ->visible(fn ($get) => in_array($get('type'), ['single_choice', 'multi_choice'], true))
                ->required(fn ($get) => in_array($get('type'), ['single_choice', 'multi_choice'], true)),
            TextInput::make('help_text')->label('Texto de ayuda')->maxLength(200)->columnSpanFull(),
        ];
    }
}
