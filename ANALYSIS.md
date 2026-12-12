Lamma — System Analysis

1. Project Overview

Lamma is a community events platform built using Laravel and a Modular Monolith architecture.

The platform allows users to create communities, join communities, organize events, register for events, join waiting lists, and manage event attendance.

The application uses Laravel Blade for its web interface and provides a versioned REST API for mobile clients.

2. Architecture

Architecture Pattern

The project follows a Modular Monolith architecture.

Each module owns its business logic, models, services, routes, migrations, tests, and events.

Modules must not directly depend on the internal services or repositories of other modules.

Cross-module communication is handled through:

- Contracts and interfaces resolved through Laravel's Service Container.
- Domain events and listeners.

Module Dependency Map

Module| Responsibility| Dependencies
Communities| Communities and memberships| Shared contracts
Events| Event creation and management| Communities contracts
Registrations| RSVP, cancellation, waitlist, check-in| Events contracts
Notifications| Email and queued notifications| Domain events

Notifications must be independently configurable and completely disableable without breaking the other modules.

3. Permissions Matrix

Action| Guest| Member| Organizer| Admin
Browse public communities| Yes| Yes| Yes| Yes
View private communities| No| If approved member| Yes| Yes
Create community| No| Yes| Yes| Yes
Request membership| No| Yes| Yes| Yes
Manage community members| No| No| Own community| Yes
Create events| No| No| Authorized community| Yes
Edit events| No| No| Own events| Yes
Register for events| No| Yes| Yes| Yes
Cancel own registration| No| Yes| Yes| Yes
Check in attendees| No| No| Authorized organizer| Yes
Access organizer dashboard| No| No| Yes| Yes

All sensitive operations must be protected by policies and authorization checks.

4. Database Relationships (ERD)

Core Entities

- Users
- Communities
- Memberships
- Events
- Categories
- Registrations
- Media
- Comments
- Reports
- Audit Logs

Main Relationships

- A User can create many Communities.
- A Community has many Memberships.
- A User can belong to many Communities through Memberships.
- A Community has many Events.
- An Event belongs to one Community.
- An Event belongs to a Category.
- A User can have many Registrations.
- An Event can have many Registrations.
- Media, Comments, Reports, and Audit Logs use polymorphic relationships where appropriate.

Memberships are represented by a separate model rather than a simple pivot table because they contain role, status, approval information, and timestamps.

5. Business Rules

Communities and Memberships

- The community creator automatically becomes its organizer.
- A user can request membership in a community.
- Private communities require organizer approval.
- A user cannot create duplicate memberships in the same community.
- Membership lifecycle operations must be handled through MembershipService.

Events

- Events belong to communities.
- Organizers can manage events only within their authorized communities.
- Each event has a unique slug.
- Event status and event type are represented using PHP Enums.

Registrations

- Registration operations must run inside database transactions.
- Event rows must be locked using "lockForUpdate()" when checking and changing available capacity.
- A unique constraint prevents duplicate registrations.
- When an event is full, users are placed on a waiting list.
- Waiting-list order must be deterministic.
- Users can cancel their registration until three hours before the event.
- When a confirmed registration is cancelled, the first eligible waiting-list user is promoted automatically.
- Registration changes must generate audit logs.

Check-in

- Each confirmed registration receives a unique check-in code.
- Check-in operations require organizer authorization.
- A registration must not be checked in more than once.

6. Enums

The project uses PHP backed Enums to represent controlled domain states.

Planned Enums:

Enum| Values
MembershipRole| organizer, member
MembershipStatus| pending, approved, rejected, left, banned
EventStatus| draft, published, cancelled, completed
RegistrationStatus| confirmed, waitlisted, cancelled, checked_in, no_show
EventType| online, offline, hybrid

The event's full-capacity state is derived from available capacity rather than stored as an independent lifecycle status.

7. Security Decisions

- CSRF protection for web forms.
- Authentication and authorization for protected operations.
- Policies for organizer and membership permissions.
- Rate limiting for login and event registration.
- Image validation using actual image content and a maximum size of 2 MB.
- Randomized filenames for uploaded files.
- Mass-assignment protection through explicit validation and model fillable attributes.
- Security headers middleware.
- No raw rendering of untrusted user content.
- Database transactions and row locking to prevent overselling.

8. Background Processing

Redis and Laravel Horizon will be used for queued jobs.

Planned domain events:

- RegistrationConfirmed
- WaitlistPromoted
- EventCancelled

The Notifications module will listen to relevant events and dispatch notifications through queued listeners.

Scheduled commands:

- Send event reminders 24 hours before an event.
- Mark past events as completed.
- Mark eligible unattended registrations as no-show.

Scheduled tasks must prevent overlapping execution.

9. Caching and Performance

- Cache upcoming events.
- Cache community pages where appropriate.
- Invalidate relevant cache entries when associated data changes.
- Use Eloquent scopes for reusable query conditions.
- Use eager loading to prevent N+1 query problems.

10. Testing Strategy

Each module must include unit and feature tests.

Testing must cover:

- Business rules and service logic.
- Web routes and Blade pages.
- API endpoints and authorization.
- Registration capacity and waiting-list behavior.
- CSRF and validation behavior.
- Disabled Notifications module behavior.
- Blade components and custom directives.

Services should achieve at least 75% test coverage.

11. Implementation Status

This document describes the planned architecture and business rules. It will be updated as implementation progresses.

Area| Status
Laravel foundation| Completed
Modular architecture setup| Completed
Communities module foundation| In progress
Membership lifecycle services| In progress
Events module| Planned
Registrations module| Planned
Notifications module| Planned
Blade interface| Planned
API V1| Planned
Final testing and coverage| Planned

---

Document status: Initial draft — subject to updates during implementation.
