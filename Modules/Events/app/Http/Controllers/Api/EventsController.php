<?php

namespace Modules\Events\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Http\Requests\StoreEventRequest;
use Modules\Events\Http\Requests\UpdateEventRequest;
use Modules\Events\Models\Event;
use Modules\Events\Transformers\EventResource;

class EventsController extends Controller
{
    public function index(Request $request)
    {
        $events = Event::query()
            ->where('status', EventStatus::PUBLISHED)
            ->where('is_private', false)
            ->where('starts_at', '>=', now())
            ->when($request->filled('city'), fn ($q) =>
                $q->where('city', $request->city)
            )
            ->when($request->filled('type'), fn ($q) =>
                $q->where('type', $request->type)
            )
            ->when($request->filled('date'), fn ($q) =>
                $q->whereDate('starts_at', $request->date)
            )
            ->with('organizer')
            ->orderBy('starts_at')
            ->paginate(10);

        return EventResource::collection($events);
    }

    public function show(Event $event)
    {
        abort_unless(
            $event->status === EventStatus::PUBLISHED &&
            !$event->is_private &&
            $event->starts_at >= now(),
            404
        );

        $event->load('organizer');

        return new EventResource($event);
    }

    public function store(StoreEventRequest $request)
    {
        Gate::authorize('create', Event::class);

        $event = Event::create([
            ...$request->validated(),
            'organizer_id' => $request->user()->id,
            'status' => EventStatus::DRAFT,
        ]);

        return (new EventResource($event))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateEventRequest $request, Event $event)
    {
        Gate::authorize('update', $event);

        $event->update($request->validated());

        return new EventResource($event->fresh()->load('organizer'));
    }

    public function destroy(Event $event)
    {
        Gate::authorize('delete', $event);

        $event->delete();

        return response()->json([
            'message' => 'Event deleted successfully.',
        ]);
    }
}
