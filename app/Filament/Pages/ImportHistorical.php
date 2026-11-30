<?php

namespace App\Filament\Pages;

use App\Domain\Import\HistoricalImport;
use App\Domain\Import\ImportReport;
use App\Models\Event;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ImportHistorical extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static string|\UnitEnum|null $navigationGroup = 'Configuración';

    protected static ?string $title = 'Importar registros históricos';

    protected static ?string $navigationLabel = 'Importar históricos';

    protected string $view = 'filament.pages.import-historical';

    public ?array $data = [];

    public ?array $summary = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        $events = fn () => Event::orderByDesc('registration_opens_at')->pluck('name', 'id');

        return $schema->statePath('data')->columns(2)->components([
            FileUpload::make('file')->label('Archivo CSV de registros únicos')->required()
                ->disk('local')->directory('imports')->visibility('private')
                ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])
                ->maxSize(10240)->storeFiles(false)->columnSpanFull(),
            Select::make('evento1')->label('Evento para Origen = CSV (opcional)')->options($events),
            Select::make('evento2')->label('Evento para Origen = Excel (opcional)')->options($events),
        ]);
    }

    public function analyze(): void
    {
        $this->summary = null;

        try {
            $report = app(HistoricalImport::class)->analyze($this->storedPath());
        } catch (InvalidArgumentException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();

            return;
        }

        $this->summary = self::summarize($report);
    }

    /** Lo que la vista necesita del análisis (sin datos personales). */
    public static function summarize(ImportReport $report): array
    {
        return ['accepted' => $report->accepted, 'rejected' => $report->rejected, 'origins' => $report->origins];
    }

    public function import(): void
    {
        @set_time_limit(300);
        $importer = app(HistoricalImport::class);

        try {
            $report = $importer->commit(
                $importer->analyze($this->storedPath()),
                Event::find($this->data['evento1'] ?? null),
                Event::find($this->data['evento2'] ?? null),
            );
        } catch (InvalidArgumentException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();

            return;
        }

        $this->cleanup();
        $this->summary = null;
        $this->form->fill();

        Notification::make()
            ->title("Importación terminada: {$report->created} personas nuevas, {$report->updated} ya existían, {$report->repeated} filas repetidas en el archivo, ".count($report->rejected).' rechazadas.')
            ->success()->send();
    }

    /** Ruta local del archivo subido (temporal de Livewire o ya guardado). */
    private function storedPath(): string
    {
        $file = collect($this->data['file'] ?? [])->first();

        if ($file instanceof TemporaryUploadedFile) {
            return $file->getRealPath();
        }

        return Storage::disk('local')->path((string) $file);
    }

    private function cleanup(): void
    {
        $file = collect($this->data['file'] ?? [])->first();

        if ($file instanceof TemporaryUploadedFile) {
            $file->delete();
        } elseif (is_string($file)) {
            Storage::disk('local')->delete($file);
        }
    }
}
