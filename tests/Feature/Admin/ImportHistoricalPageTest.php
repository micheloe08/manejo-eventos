<?php

use App\Filament\Pages\ImportHistorical;
use App\Models\Event;
use App\Models\Person;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;

use function Pest\Livewire\livewire;

beforeEach(fn () => Filament::setCurrentPanel('admin'));

it('solo el administrador ve la importación', function () {
    $this->actingAs(User::factory()->create(['role' => 'operator']));
    $this->get('/'.config('registro.panel_path').'/import-historical')->assertForbidden();

    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $this->get('/'.config('registro.panel_path').'/import-historical')->assertOk();
});

it('analiza, muestra rechazos e importa al confirmar', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $e1 = Event::factory()->closed()->create();
    $file = UploadedFile::fake()->createWithContent('registros_unicos.csv', file_get_contents(base_path('tests/fixtures/historico_sintetico.csv')));

    $page = livewire(ImportHistorical::class)
        ->fillForm(['file' => $file, 'evento1' => $e1->id])
        ->call('analyze')
        ->assertSee('6 filas listas')
        ->assertSee('Celular inválido');

    expect(Person::count())->toBe(0);

    $page->call('import')->assertNotified();
    expect(Person::count())->toBe(6)->and($e1->tickets()->count())->toBe(3);
});
