<?php

namespace Modules\Registrations\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event as EventFacade;
use Illuminate\Validation\ValidationException;
use Modules\Communities\Contracts\CommunityMembershipChecker;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Models\Event;
use Modules\Registrations\Enums\RegistrationStatus;
use Modules\Registrations\Events\RegistrationCancelled;
use Modules\Registrations\Events\RegistrationConfirmed;
use Modules\Registrations\Events\RegistrationWaitlisted;
use Modules\Registrations\Events\WaitlistPromoted;
use Modules\Registrations\Models\Registration;
use Illuminate\Support\Facades\Gate;

class RegistrationService
{
    public function __construct(
        private CommunityMembershipChecker $membershipChecker
    ) {}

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

            if ($event->is_private) {
                if (
                    ! $event->community_id ||
                    ! $this->membershipChecker->isApprovedMember(
                        $event->community_id,
                        $userId
                    )
                ) {
                    throw ValidationException::withMessages([
                        'event' => 'You must be an approved community member to register.',
                    ]);
                }
            }

            $registration = Registration::query()
                ->where('event_id', $event->id)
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

            $confirmedCount = Registration::query()
                ->where('event_id', $event->id)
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

        if ($registration->status === RegistrationStatus::CONFIRMED) {
            EventFacade::dispatch(new RegistrationConfirmed($registration));
        } else {
            EventFacade::dispatch(new RegistrationWaitlisted($registration));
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

                if (! in_array($registration->status, [
                    RegistrationStatus::CONFIRMED,
                    RegistrationStatus::WAITLISTED,
                ], true)) {
                    throw ValidationException::withMessages([
                        'registration' => 'This registration cannot be cancelled.',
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

                $wasConfirmed = $registration->status === RegistrationStatus::CONFIRMED;

                $registration->update([
                    'status' => RegistrationStatus::CANCELLED,
                ]);

                $next = null;

                if ($wasConfirmed) {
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
                }

                return [
                    $registration->fresh(),
                    $next?->fresh(),
                ];
            },
            3
        );

        EventFacade::dispatch(new RegistrationCancelled($cancelled));

        if ($promoted) {
            EventFacade::dispatch(new WaitlistPromoted($promoted));
        }

        return $cancelled;
    }
    public function attendees(Event $event, int $organizerId)
{
    abort_unless($event->organizer_id === $organizerId, 403);

    return Registration::query()
        ->with('user')
        ->where('event_id', $event->id)
        ->whereIn('status', [
            RegistrationStatus::CONFIRMED->value,
            RegistrationStatus::ATTENDED->value,
            RegistrationStatus::WAITLISTED->value,
        ])
        ->orderBy('created_at')
        ->orderBy('id')
        ->paginate(20);
}

public function checkIn(Registration $registration, int $organizerId): Registration
{
    return DB::transaction(function () use ($registration, $organizerId) {
        $locked = Registration::query()
            ->with('event')
            ->lockForUpdate()
            ->findOrFail($registration->id);

       Gate::authorize('checkIn', $locked);

        if ($locked->status !== RegistrationStatus::CONFIRMED) {
            throw ValidationException::withMessages([
                'registration' => 'Only confirmed registrations can be checked in.',
            ]);
        }

        if ($locked->checked_in_at !== null) {
            throw ValidationException::withMessages([
                'registration' => 'This attendee has already checked in.',
            ]);
        }

        $locked->update([
            'status' => RegistrationStatus::ATTENDED,
            'checked_in_at' => now(),
        ]);

        return $locked->fresh(['event', 'user']);
    }, 3);
}
}
