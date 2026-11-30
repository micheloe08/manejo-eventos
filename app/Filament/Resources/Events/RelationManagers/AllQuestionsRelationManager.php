<?php

namespace App\Filament\Resources\Events\RelationManagers;

use App\Filament\Resources\EventTypes\Schemas\EventTypeForm;
use App\Models\EventQuestion;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

class AllQuestionsRelationManager extends RelationManager
{
    protected static string $relationship = 'allQuestions';

    protected static ?string $title = 'Preguntas del formulario';

    protected static ?string $modelLabel = 'pregunta';

    public function form(Schema $schema): Schema
    {
        $fields = EventTypeForm::questionFields();
        $locked = fn (?EventQuestion $record) => $record !== null && self::hasAnswers($record);
        $fields[1] = $fields[1]->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule) => $rule->where('event_id', $this->getOwnerRecord()->id))
            ->disabled($locked)->helperText(fn (?EventQuestion $record) => $locked($record) ? 'Ya hay respuestas: la clave no se puede cambiar.' : null);
        $fields[2] = $fields[2]->disabled($locked);

        return $schema->columns(2)->components($fields);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('label')
            ->reorderable('sort')
            ->defaultSort('sort')
            ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('archived_at'))
            ->columns([
                TextColumn::make('label')->label('Pregunta'),
                TextColumn::make('type')->label('Tipo')->formatStateUsing(fn ($state) => $state->label()),
                IconColumn::make('required')->label('Obligatoria')->boolean(),
            ])
            ->headerActions([
                CreateAction::make()->mutateDataUsing(fn (array $data) => $data + ['sort' => ($this->getOwnerRecord()->allQuestions()->max('sort') ?? 0) + 1]),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('quitar')->label('Quitar')->color('danger')->icon('heroicon-o-trash')
                    ->requiresConfirmation()
                    ->modalDescription('Si ya hay respuestas, la pregunta se oculta del formulario pero sus respuestas se conservan en la exportación.')
                    ->action(fn (EventQuestion $record) => self::archiveOrDelete($record)),
            ]);
    }

    /** Borra la pregunta si nadie la ha respondido; si ya tiene respuestas, la archiva. */
    public static function archiveOrDelete(EventQuestion $question): void
    {
        self::hasAnswers($question) ? $question->update(['archived_at' => now()]) : $question->delete();
    }

    public static function hasAnswers(EventQuestion $question): bool
    {
        return $question->event->tickets()->whereNotNull("answers->{$question->key}")->exists();
    }
}
