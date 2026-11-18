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
        abort_unless(auth()->user()?->canAccessPanel(Filament::getPanel('admin')), 403);

        return TicketExport::stream($event);
    }
}
