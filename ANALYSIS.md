# Lamma - System Analysis

## 1. Overview
Lamma is a Laravel modular monolith for community and event management, providing a Blade web interface and a versioned REST API.

## 2. Architecture

| Module | Responsibility |
|---|---|
| Communities | Communities and memberships |
| Events | Event creation, publishing and management |
| Registrations | Registration, cancellation, waitlist and check-in |
| Notifications | Database notifications and event listeners |

Shared Laravel infrastructure includes authentication, policies, middleware, audit logs and scheduled commands.

## 3. API
All API endpoints use the `/api/v1` prefix.

- Communities: public listing and details.
- Events: public listing/details; authenticated create, update and delete.
- Registrations: authenticated own registrations, register and cancel.
- Notifications: authenticated listing, mark-as-read and delete.

Sanctum protects authenticated API routes.

## 4. Business Rules
- Public event listings show published, non-private upcoming events.
- New events created through the API are assigned to the authenticated organizer and start as DRAFT.
- Registration operations use database transactions and row locking.
- Event capacity is checked before confirming registration.
- Full events place new registrations on a waitlist.
- Duplicate registrations are prevented.
- Cancellation follows the configured three-hour deadline.
- Cancelling a confirmed registration promotes the next eligible waitlisted user.
- Registration status changes are recorded in polymorphic audit logs.
- Organizer permissions protect event management and attendee operations.

## 5. Security
- CSRF protection for web requests.
- Sanctum authentication for protected API endpoints.
- Login and event-registration rate limiting.
- Cover image validation with a 2 MB maximum.
- Randomized uploaded filenames.
- Model mass-assignment protection.
- Security headers middleware.
- Policy and authorization checks.

## 6. Background Processing
The verified queue driver is database.

Scheduled commands:
- `events:send-reminders`: processes reminders approximately 24 hours before events.
- `events:complete-past`: completes past published events and marks confirmed unattended registrations as no-show.

Both scheduled commands use `withoutOverlapping`.

Redis and Horizon remain optional deployment enhancements.

## 7. Testing
Latest verified full test suite:
- 144 passed
- 296 assertions

Run with `php artisan test`.

## 8. Implementation Status
The four core modules, web/API flows, registration lifecycle, notifications, audit logging, security middleware, scheduled commands and automated tests are implemented.

Redis/Horizon deployment depends on the target environment.
