<?php

namespace App\Filament\Widgets\Concerns;

use App\Models\Event;

trait SelectedEvent
{
    protected function selectedEvent(): ?Event
    {
        $id = $this->pageFilters['event_id'] ?? null;

        return $id ? Event::find($id) : Event::current();
    }
}
