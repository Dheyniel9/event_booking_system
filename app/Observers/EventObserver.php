<?php

namespace App\Observers;

use App\Models\Event;
use Illuminate\Support\Facades\Cache;

class EventObserver
{
    public function created(Event $event): void
    {
        $this->clearEventsCache();
    }

    public function updated(Event $event): void
    {
        $this->clearEventsCache();
    }

    public function deleted(Event $event): void
    {
        $this->clearEventsCache();
    }

    private function clearEventsCache(): void
    {
        Cache::tags(['events'])->flush();
    }
}
