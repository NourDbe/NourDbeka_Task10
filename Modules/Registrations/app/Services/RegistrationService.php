<?php

namespace Modules\Registrations\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event as EventFacade;
use Illuminate\Validation\ValidationException;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Models\Event;
use Modules\Registrations\Enums\RegistrationStatus;
use Modules\Registrations\Events\RegistrationCancelled;
use Modules\Registrations\Events\RegistrationConfirmed;
use Modules\Registrations\Events\RegistrationWaitlisted;
use Modules\Registrations\Events\WaitlistPromoted;
use Modules\Registrations\Models\Registration;

class RegistrationService
{
    public function register(Event $event, int $userId): Registration
    {
        $registration = DB::transaction(function () use ($event, $userId) {
            $event = Event::query()
                ->lockForUpdate()
                ->findOrFail($event->id);

            if (
                $event->status !== EventStatus::PUBLISHED ||
                $event->starts_at->isPast()
            ) {
                throw ValidationException::withMessages([
                    'event' => 'This event is not available for registration.',
                ]);
            }

            if (
                $event->registration_deadline &&
                now()->greaterThan($event->registration_deadline)
            ) {
                throw ValidationException::withMessages([
                    'event' => 'Registration deadline has passed.',
                ]);
            }

            $registration = Registration::where('event_id', $event->id)
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if (
                $registration &&
                $registration->status !== RegistrationStatus::CANCELLED
            ) {
                throw ValidationException::withMessages([
                    'registration' => 'You are already registered.',
                ]);
            }

            $confirmedCount = Registration::where('event_id', $event->id)
                ->where('status', RegistrationStatus::CONFIRMED->value)
                ->count();

            $status = (
                $event->capacity === null ||
                $confirmedCount < $event->capacity
            )
                ? RegistrationStatus::CONFIRMED
                : RegistrationStatus::WAITLISTED;

            if ($registration) {
                $registration->update([
                    'status' => $status,
                    'checked_in_at' => null,
                    'check_in_token' => null,
                ]);

                return $registration->fresh();
            }

            return Registration::create([
                'event_id' => $event->id,
                'user_id' => $userId,
                'status' => $status,
            ]);
        }, 3);

        // The transaction has committed successfully before dispatching.
        if ($registration->status === RegistrationStatus::CONFIRMED) {
            EventFacade::dispatch(
                new RegistrationConfirmed($registration)
            );
        } else {
            EventFacade::dispatch(
                new RegistrationWaitlisted($registration)
            );
        }

        return $registration;
    }

    public function cancel(
        Registration $registration,
        int $userId
    ): Registration {
        [$cancelled, $promoted] = DB::transaction(
            function () use ($registration, $userId) {
                $event = Event::query()
                    ->lockForUpdate()
                    ->findOrFail($registration->event_id);

                $registration = Registration::query()
                    ->lockForUpdate()
                    ->findOrFail($registration->id);

                if ($registration->user_id !== $userId) {
                    abort(403);
                }

                if (
                    $registration->status !== RegistrationStatus::CONFIRMED
                ) {
                    throw ValidationException::withMessages([
                        'registration' => 'Only confirmed registrations can be cancelled.',
                    ]);
                }

                if (
                    now()->greaterThanOrEqualTo(
                        $event->starts_at->copy()->subHours(3)
                    )
                ) {
                    throw ValidationException::withMessages([
                        'registration' => 'Cancellation is allowed until 3 hours before the event.',
                    ]);
                }

                $registration->update([
                    'status' => RegistrationStatus::CANCELLED,
                ]);

                $next = Registration::query()
                    ->where('event_id', $event->id)
                    ->where('status', RegistrationStatus::WAITLISTED->value)
                    ->orderBy('created_at')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->first();

                if ($next) {
                    $next->update([
                        'status' => RegistrationStatus::CONFIRMED,
                    ]);
                }

                return [
                    $registration->fresh(),
                    $next?->fresh(),
                ];
            },
            3
        );

        // Both events are dispatched only after the transaction commits.
        EventFacade::dispatch(
            new RegistrationCancelled($cancelled)
        );

        if ($promoted) {
            EventFacade::dispatch(
                new WaitlistPromoted($promoted)
            );
        }

        return $cancelled;
    }
}
