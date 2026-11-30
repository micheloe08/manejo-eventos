<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\Response;

class WhatsAppClickController extends Controller
{
    public function __invoke(Ticket $ticket): Response
    {
        Ticket::whereKey($ticket->id)->whereNull('whatsapp_clicked_at')->update(['whatsapp_clicked_at' => now()]);

        return response()->noContent();
    }
}
