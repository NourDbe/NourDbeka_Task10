<?php

namespace Modules\Events\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Events\Models\Event;

class EventsController extends Controller
{
    public function index(Request $request)
    {
        $events = Event::query()
            ->with('organizer')
            ->where('status', 'published')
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
        return view('events::create');
    }

    public function store(Request $request) {}

    public function show($id)
    {
        return view('events::show');
    }

    public function edit($id)
    {
        return view('events::edit');
    }

    public function update(Request $request, $id) {}

    public function destroy($id) {}
}
