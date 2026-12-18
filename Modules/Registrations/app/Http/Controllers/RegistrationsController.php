<?php

namespace Modules\Registrations\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Events\Models\Event;
use Modules\Registrations\Models\Registration;
use Modules\Registrations\Services\RegistrationService;

class RegistrationsController extends Controller
{
    public function __construct(
        private RegistrationService $registrationService
    ) {}

    public function index(Request $request)
    {
        $registrations = Registration::query()
            ->with('event')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return view('registrations::index', compact('registrations'));
    }

    public function attendees(Event $event, Request $request)
    {
        $attendees = $this->registrationService->attendees(
            $event,
            $request->user()->id
        );

        return view('registrations::attendees', compact('event', 'attendees'));
    }

    public function checkIn(Registration $registration, Request $request)
    {
        $this->registrationService->checkIn(
            $registration,
            $request->user()->id
        );

        return back()->with('success', 'تم تسجيل الحضور بنجاح.');
    }
}
