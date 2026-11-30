<?php

namespace App\Http\Controllers;

use App\Domain\Registration\TicketExport;
use App\Models\Event;
use Filament\Facades\Filament;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TicketExportController extends Controller
{
    public function __invoke(Event $event): BinaryFileResponse
    {
        // Solo el administrador descarga los datos personales completos.
        abort_unless(auth()->user()?->canAccessPanel(Filament::getPanel('admin')) && auth()->user()->isAdmin(), 403);

        return TicketExport::stream($event);
    }
}
