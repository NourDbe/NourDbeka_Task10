<?php

namespace Modules\Events\Observers;

use Modules\Events\Models\EventObserver;

class EventObserverObserver
{
    /**
     * Handle the EventObserver "created" event.
     */
    public function created(EventObserver $eventobserver): void {}

    /**
     * Handle the EventObserver "updated" event.
     */
    public function updated(EventObserver $eventobserver): void {}

    /**
     * Handle the EventObserver "deleted" event.
     */
    public function deleted(EventObserver $eventobserver): void {}

    /**
     * Handle the EventObserver "restored" event.
     */
    public function restored(EventObserver $eventobserver): void {}

    /**
     * Handle the EventObserver "force deleted" event.
     */
    public function forceDeleted(EventObserver $eventobserver): void {}
}
