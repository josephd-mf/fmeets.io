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

All `/api/v1` routes require an OAuth access token or API key belonging to an
`Admin` user. Credentials grant full access across users and organisations;
there is no per-organisation isolation. The user and organisation write
endpoints do not yet have request validation.

### Website setup

The home page shows ongoing events and events starting in the next seven days.
Organisation search and those event details are public; only names, towns,
event details, and organisation addresses are exposed, not administrator emails.
Selecting an organisation filters the event list and map.

Set `GOOGLE_MAPS_BROWSER_KEY` to a Google Maps browser key with Maps JavaScript
API and Geocoding API enabled. Restrict the key to your site's HTTP referrers
and those APIs, and enable billing for the Google Cloud project. The browser
sends organisation addresses to Google to locate the event markers. If the
key is absent or the map fails, event details remain available below the map.

Configure `APP_URL` and a working mail transport before using the password reset
flow. The default `log` mailer writes reset links to application logs instead of
sending email; do not use it for production password resets.

### Registration and provider sign-in

Run `php artisan migrate` after installing the Composer dependencies. New users
can register with email and password or sign in with Google, Discord, or
Telegram. New accounts always have the `User` role. Email/password registration
requires an email verification link before the account is created. If a
provider does not supply a verified email (Telegram does not supply email),
the user must enter an address and verify it. Verification links expire after
one hour; configure `APP_URL` and an email transport before enabling signups.
Provider-only accounts can set a password through the password reset flow.

Existing accounts are never linked automatically by email. Sign in first and
use **Connected accounts** to link a provider. The provider can then sign in
to that same account without changing its role.

Configure each provider's client ID, secret and exact callback URI using the
variables in `.env.example`. Register `/auth/google/callback`,
`/auth/discord/callback`, and `/auth/telegram/callback` on their respective
provider consoles using the site's full HTTPS origin and any path prefix.
Google requires an OAuth web client and consent screen; Discord requires a
developer application; Telegram requires a bot and allowed callback URL set
in BotFather's Login Widget settings. Keep Telegram's signing algorithm RS256
or ES256. Use HTTPS and secure session cookies in production. Provider buttons
report a configuration error until their credentials are set.

### User dashboard

Run `php artisan migrate` to add organisation ownership and pending email
changes. Both User and Admin accounts can access the dashboard. Users may
manage their name, request a verified email change, change their password,
and create organisations. A change of email requires a signed link sent to
the new address, opened while signed in to the requesting account; the old
address remains active until verification. Provider-only users can sign out
and use password reset to set a password.

Only an organisation's creator can manage it, regardless of membership or
site role. Existing organisations are not automatically assigned an owner;
a trusted administrator must set `organisations.created_by` to the intended
user ID after verifying ownership. Creators can edit organisation details,
create events, and generate one-time association codes. Codes expire in 30
minutes and redemption still requires an admin API credential.
Creators can remove an organisation after a confirmation warning. This
permanently deletes its events, memberships, linked channels, and association
codes. Organisation deletion through the API also deletes its events.

The organisation page supplies an iframe showing its ongoing and upcoming
events publicly. It exposes the organisation name and event descriptions and
times, but not contact details. Event times use the application's configured
timezone. The host server's frame and Content Security Policy settings must
allow embedding on the intended external sites, and `APP_URL` must be the
public website URL.

### OAuth and API keys

Install dependencies with PHP's OpenSSL and sodium extensions enabled, then run
`php artisan migrate` and `php artisan passport:keys`. Protect the generated
`storage/oauth-*.key` files and keep them out of source control. Configure
HTTPS, `APP_DEBUG=false`, secure session cookies (`SESSION_SECURE_COOKIE=true`),
and trusted proxies as appropriate before deploying. CLI and web PHP must both
have the required extensions enabled.

Create the initial admin through a trusted server-side process by assigning
`users.role` to `Admin`; public registration cannot grant this role. Both `User` and
`Admin` accounts can sign in at `/login` and sign out from the home page.
Only admins can authorize OAuth clients or access the API. Register authorization-code clients
on the server with `php artisan passport:client`; use `--public` for public
clients, which must use PKCE. Use exact HTTPS redirect URIs, and keep client
secrets private. OAuth clients should use state and PKCE, and exchange the
authorization code at `/oauth/token`. Access tokens expire after one hour;
refresh tokens expire after 30 days. Revoke a compromised client and disable
its tokens with `php artisan oauth-client:revoke <client-id>`.

For server integrations, first create a personal-access client once with
`php artisan passport:client --personal --name="API keys" --provider=users`.
Run `php artisan api-key:create <admin-user-id> <key-name>` to issue a key.
The key is shown only once and expires after 90 days; store it in a secrets
manager, not source control, logs, or command-line arguments. Send it as
`Authorization: Bearer <key>`. Record the displayed token ID and revoke the key
with `php artisan api-key:revoke <token-id>`. Generate a replacement before
expiry. Demoting or deleting the owner immediately prevents API access.

`POST /api/v1/organisation-channels/redeem` accepts `code`, `platform`, and
`external_id`; the association ID is not needed. It returns the linked channel on success or
`false` for an invalid, used, or expired code. Association creation returns
the ID alongside the code. External IDs are globally unique across channels;
attempting to link an existing ID returns a validation error. Resolve any
duplicate external IDs before running the uniqueness migration.
This endpoint requires an admin credential but does not verify platform identity.

`POST /api/v1/organisation-channels/unlink` accepts an `external_id` and
removes the corresponding channel link, including inactive links. It returns
`204` on success or `404` if no exact, case-sensitive match exists. Existing
events and association codes are not deleted; a used code cannot be reused.
This endpoint also requires an admin credential, which grants access to all
channels; the external ID alone does not authenticate the caller.

Event creation requires a `source`. For any source other than `web`, it also
requires an `external_id` matching a channel registered for that platform.
The organisation ID is inferred from that channel; if supplied,
it must match. Inactive channels and channels without a valid verification
timestamp are rejected with HTTP 401. An admin credential grants access to all
channels; the channel identifier alone does not establish ownership.

Event updates and deletions require `source` and `external_id` for an active,
verified channel belonging to the event's organisation. Updates cannot move an
event to another organisation. These identifiers do not authenticate the
caller; these endpoints also require an admin credential.

`GET /api/v1/events?external_id=...` filters the paginated event list by the
organisation linked to an active, verified channel, matched across platforms.
An optional `organisation_id` must match that channel. Invalid or unknown
external IDs are rejected; the identifier does not authenticate the caller.
The endpoint also accepts `organisation_id` without an external ID.

`GET /api/v1/events/recent?external_id=...` returns up to five events for the
organisation linked to an active, verified channel, newest created first.
The external ID is matched across platforms. Each item contains `id`, `description`,
`event_start`, and `event_end`. Errors are JSON, including when the request
does not specify an `Accept` header.
The channel identifier does not authenticate the caller; an admin credential
is also required.

`GET /api/v1/events/clash?date=2027-01-30` returns all events whose
`event_start` calendar date matches the supplied date, across organisations.
Dates such as `1/30/2027` and date-times are also accepted; the calendar date
is used as supplied, without timezone conversion. Event end dates are not
considered. For edits, pass `exclude_id` to omit the event being edited.
The response is an array of events ordered by start time and ID. This is an
advisory check: clients must offer the option to ignore a clash or change the
date; event creation and updates do not enforce it.

For `source: web`, event creation sets `user_id` to the authenticated API
user, regardless of the submitted value. Existing clients must send a bearer
credential; a web session alone no longer authenticates API requests.

### API documentation

The OpenAPI 3.1 specification is available at [`public/openapi.yaml`](public/openapi.yaml).
When the Laravel development server is running, Swagger UI is available at
`http://localhost:8000/swagger-ui.html`. It loads `openapi.yaml` relative to
the Swagger UI page, so it also works when the application is hosted in a subdirectory.
Swagger UI loads JavaScript from a third-party CDN; do not enter production
credentials there unless the assets are hosted and trusted by your deployment.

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
