<?php

namespace Modules\Events\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Models\Event;
use Modules\Events\Http\Requests\StoreEventRequest;
use Modules\Events\Http\Requests\UpdateEventRequest;

class EventsController extends Controller
{
    public function index(Request $request)
    {
        $events = Event::query()
            ->with('organizer')
            ->where('status', EventStatus::PUBLISHED)
            ->where('is_private', false)
            ->where('starts_at', '>=', now())
            ->when($request->filled('city'), function ($query) use ($request) {
                $query->where('city', 'like', '%' . $request->city . '%');
            })
            ->when($request->filled('type'), function ($query) use ($request) {
                $query->where('type', $request->type);
            })
            ->when($request->filled('date'), function ($query) use ($request) {
                $query->whereDate('starts_at', $request->date);
            })
            ->orderBy('starts_at')
            ->paginate(9)
            ->withQueryString();

        return view('events::index', compact('events'));
    }

    public function create()
    {
        Gate::authorize('create', Event::class);

        return view('events::create');
    }

    public function store(StoreEventRequest $request)
    {
        Gate::authorize('create', Event::class);

        $data = $request->validated();

        $coverImage = $request->file('cover_image')
            ?->store('events', 'public');

        unset($data['cover_image']);

        $event = Event::create([
            ...$data,
            'organizer_id' => $request->user()->id,
            'status' => EventStatus::DRAFT,
            'is_private' => $data['is_private'] ?? false,
            'cover_image' => $coverImage,
        ]);

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'تم إنشاء الفعالية كمسودة بنجاح.');
    }

    public function show(Event $event)
    {
        $isOrganizer = auth()->check()
            && $event->organizer_id === auth()->id();

        $isPublic = $event->status === EventStatus::PUBLISHED
            && ! $event->is_private;

        abort_unless($isPublic || $isOrganizer, 404);

        $event->load('organizer', 'community');

        return view('events::show', compact('event'));
    }

    public function edit(Event $event)
    {
        Gate::authorize('update', $event);

        return view('events::edit', compact('event'));
    }

    public function update(UpdateEventRequest $request, Event $event)
    {
        Gate::authorize('update', $event);

        $data = $request->validated();

        $oldCover = $event->cover_image;

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $request->file('cover_image')
                ->store('events', 'public');
        } else {
            unset($data['cover_image']);
        }

        $data['is_private'] = $data['is_private']
            ?? $event->is_private;

        $event->update($data);

        if (isset($data['cover_image']) && $oldCover) {
            Storage::disk('public')->delete($oldCover);
        }

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'تم تحديث الفعالية بنجاح.');
    }

    public function destroy(Event $event)
    {
        Gate::authorize('delete', $event);

        $coverImage = $event->cover_image;

        $event->delete();

        if ($coverImage) {
            Storage::disk('public')->delete($coverImage);
        }

        return redirect()
            ->route('events.index')
            ->with('success', 'تم حذف الفعالية بنجاح.');
    }
}
