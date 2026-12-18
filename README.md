# Lamma - Community Events Platform

A Laravel modular monolith for managing communities, events, registrations, waitlists and notifications.

## Technology
- PHP 8.3+
- Laravel 13
- MySQL
- Laravel Sanctum
- Blade
- Database Queue
- Predis (optional Redis client)

## Modules
- Communities: communities and memberships.
- Events: event creation, publication and management.
- Registrations: registration, cancellation, waitlist and check-in.
- Notifications: database notifications and queued listeners.

## Installation
1. Clone the repository.
2. Install dependencies: `composer install`
3. Copy `.env.example` to `.env`.
4. Configure MySQL in `.env`.
5. Run `php artisan key:generate`.
6. Run `php artisan migrate`.
7. Run `php artisan storage:link`.
8. Start the server: `php artisan serve`.

## Queue
The verified default queue driver is database.

Run:
`php artisan queue:work database --queue=notifications,default`

## Scheduler
Run:
`php artisan schedule:work`

Scheduled commands:
- `events:send-reminders`
- `events:complete-past`

## API v1
Base URL: `/api/v1`

### Communities
- GET `/communities`
- GET `/communities/{community}`

### Events
- GET `/events`
- GET `/events/{event}`
- POST `/events`
- PUT/PATCH `/events/{event}`
- DELETE `/events/{event}`

### Registrations
- GET `/my/registrations`
- POST `/events/{event}/registrations`
- DELETE `/registrations/{registration}`

### Notifications
- GET `/notifications`
- PATCH `/notifications/{notification}/read`
- DELETE `/notifications/{notification}`

Protected endpoints require a valid Sanctum bearer token. The current project does not expose a dedicated API token-issuance endpoint.

## Event filters
Example:
`/api/v1/events?city=Damascus&type=offline&date=2027-01-20`

## Tests
Run:
`php artisan test`

Latest verified result before documentation changes: 144 passed, 296 assertions.

## Redis and Horizon
Database queue is the verified default. Redis/Horizon are optional deployment enhancements requiring a compatible Redis service and PHP process-control extensions. They are not claimed as running in the current Windows environment.
