<?php
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Events\RelationManagers\AllQuestionsRelationManager;
use App\Models\Event;
use App\Models\User;
use function Pest\Livewire\livewire;

it('renderiza la tabla de preguntas', function () {
    Filament\Facades\Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->create());
    $e = Event::factory()->create();
    $e->allQuestions()->create(['key' => 'a', 'label' => 'A', 'type' => 'short_text', 'sort' => 1]);
    livewire(AllQuestionsRelationManager::class, ['ownerRecord' => $e, 'pageClass' => EditEvent::class])->assertOk()->assertSee('A');
});
