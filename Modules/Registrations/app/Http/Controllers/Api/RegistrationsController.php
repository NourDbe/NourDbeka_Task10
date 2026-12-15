<?php

namespace Modules\Registrations\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Events\Models\Event;
use Modules\Registrations\Http\Requests\StoreRegistrationRequest;
use Modules\Registrations\Models\Registration;
use Modules\Registrations\Services\RegistrationService;
use Modules\Registrations\Transformers\RegistrationResource;

class RegistrationsController extends Controller
{
    public function __construct(
        private RegistrationService $registrationService
    ) {}

    public function index(Request $request)
    {
        $registrations = Registration::query()
            ->where('user_id', $request->user()->id)
            ->with('event')
            ->latest()
            ->paginate(10);

        return RegistrationResource::collection($registrations);
    }

    public function store(StoreRegistrationRequest $request, Event $event)
    {
        $registration = $this->registrationService->register(
            $event,
            $request->user()->id
        );

        return (new RegistrationResource($registration))
            ->response()
            ->setStatusCode(201);
    }

    public function destroy(Request $request, Registration $registration)
    {
        $registration = $this->registrationService->cancel(
            $registration,
            $request->user()->id
        );

        return new RegistrationResource($registration);
    }
}
