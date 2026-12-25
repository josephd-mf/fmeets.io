<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## User roles

Roles are stored on `users.role`, defaulting to `User`. Assign `Admin` manually
when required. Organisation memberships no longer have a role.

Run `php artisan migrate` to apply the change. The role migration resets all
existing users to `User` and discards the old pivot roles. Rolling it back copies
each user's current role to their memberships; it cannot recover the old values.

The users API includes `role` directly on each user and supports filtering with
`role=Admin` and sorting with `sort_by=role`.

The user and organisation APIs support creation, updates, and deletion. These
write endpoints currently have no authentication, authorization, or request
validation; do not expose them to untrusted clients until those are added.

`POST /api/v1/organisation-channels/redeem` accepts `code`, `platform`, and
`external_id`; the association ID is not needed. It returns the linked channel on success or
`false` for an invalid, used, or expired code. Association creation returns
the ID alongside the code. External IDs are globally unique across channels;
attempting to link an existing ID returns a validation error. Resolve any
duplicate external IDs before running the uniqueness migration.
This endpoint currently has no authentication or
platform identity verification; do not expose it to untrusted clients.

Event creation requires a `source`. For any source other than `web`, it also
requires an `external_id` matching a channel registered for that platform.
The organisation ID is inferred from that channel; if supplied,
it must match. Inactive channels and channels without a valid verification
timestamp are rejected with HTTP 401. Integration requests are not authenticated,
so clients can supply another channel's identifiers. Do not expose the endpoint
to untrusted clients.

Event updates and deletions require `source` and `external_id` for an active,
verified channel belonging to the event's organisation. Updates cannot move an
event to another organisation. These identifiers do not authenticate the
caller; do not expose these endpoints to untrusted clients.

`GET /api/v1/events/recent?external_id=...` returns up to five events for the
organisation linked to an active, verified channel, newest created first.
The external ID is matched across platforms. Each item contains `id`, `description`,
`event_start`, and `event_end`. Errors are JSON, including when the request
does not specify an `Accept` header.
The channel identifier does not authenticate the caller; do not expose this
endpoint to untrusted clients or rely on it to authorize event modifications.

`GET /api/v1/events/clash?date=2027-01-30` returns all events whose
`event_start` calendar date matches the supplied date, across organisations.
Dates such as `1/30/2027` and date-times are also accepted; the calendar date
is used as supplied, without timezone conversion. Event end dates are not
considered. For edits, pass `exclude_id` to omit the event being edited.
The response is an array of events ordered by start time and ID. This is an
advisory check: clients must offer the option to ignore a clash or change the
date; event creation and updates do not enforce it.

For `source: web`, event creation requires a logged-in Laravel web session and
sets `user_id` to the authenticated user, regardless of the submitted value.
The project does not yet provide a login route. Once a login flow is available,
the frontend must send session cookies and a CSRF token; configure
`SANCTUM_STATEFUL_DOMAINS` for the frontend's host and port.

### API documentation

The OpenAPI 3.1 specification is available at [`public/openapi.yaml`](public/openapi.yaml).
When the Laravel development server is running, Swagger UI is available at
`http://localhost:8000/swagger-ui.html`. It loads `openapi.yaml` relative to
the Swagger UI page, so it also works when the application is hosted in a subdirectory.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
