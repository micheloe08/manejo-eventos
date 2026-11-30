<?php

use App\Http\Controllers\Public\EventPageController;
use App\Http\Controllers\Public\LookupController;
use App\Http\Controllers\Public\RegisterController;
use App\Http\Controllers\Public\WhatsAppClickController;
use Illuminate\Support\Facades\Route;

// El panel de administración lo registra Filament en config('registro.panel_path').

Route::get('/', [EventPageController::class, 'home'])->name('home');
Route::get('/e/{event:slug}', [EventPageController::class, 'show'])->name('event.show');
Route::post('/e/{event:slug}/buscar', LookupController::class)->middleware('throttle:20,1')->name('event.lookup');
Route::post('/e/{event:slug}/registro', RegisterController::class)->middleware('throttle:10,1')->name('event.register');
Route::get('/e/{event:slug}/boleto/{ticket:uuid}', [EventPageController::class, 'confirmation'])->name('event.ticket');
Route::get('/aviso-de-privacidad', [EventPageController::class, 'privacy'])->name('privacy');
Route::post('/boleto/{ticket:uuid}/whatsapp', WhatsAppClickController::class)->middleware('throttle:30,1')->name('ticket.whatsapp');

Route::get('/'.config('registro.panel_path').'/exportar/{event:slug}', \App\Http\Controllers\TicketExportController::class)
    ->middleware(['auth', \App\Http\Middleware\NoIndex::class])
    ->name('panel.tickets.export');
