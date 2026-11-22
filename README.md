# Ledgerly

Ledgerly helps small businesses keep their listing in one place: name, description, contact details, locations, hours and dated appearances. That includes businesses without a storefront, like food trucks and pop-ups. Owners use that data to build a public page with a drag-and-drop editor, and Ledgerly hosts the page at `/{business-slug}`.

Next on the roadmap is syncing listings out to the services customers actually check, such as Google Business Profile, Facebook, Uber Eats and Yelp. None of those integrations exist yet.

MVP progress is tracked on the [Ledgerly MVP](https://github.com/users/ShaneRich5/projects/11) GitHub Project board.

## What it does today

- **Accounts:** registration, login, email verification, password reset, two-factor auth and passkeys (Laravel Fortify). Profile, security and appearance settings.
- **Businesses (organizations):** a user can belong to several and switch between them. Each one has a name, a unique slug, a description, a phone number, an email address and a list of links.
- **Team and roles:** members are an **Owner**, an **Admin** or an **Editor**. Each role grants named permissions (`App\Enums\Permission`), and policies check those permissions rather than role names.
    - Owner: full control, including deleting the business and making other people owners.
    - Admin: edits everything and manages admins and editors, but not owners.
    - Editor: edits details, locations, hours and pages.
    - An owner can never be demoted or removed by anyone except themselves.
- **Locations (places):** each location is `physical`, `online` or `popup`, with an address, coordinates, timezone and notes. One location can be marked primary.
- **Opening hours:** weekly hours for each location, one row per day of the week. A day can be marked closed and can have a note.
- **Appearances:** one-off dated events, such as a festival this weekend or a market next week. An appearance can be linked to a saved location or just name its own spot.
- **Page builder:** each business can have several pages, built with [Puck](https://puckeditor.com).
    - Pages have a draft and a published version, and you can publish and unpublish them.
    - One page is the home page, served at `/{slug}`. The others are served at `/{slug}/{page-slug}`.
    - The built-in blocks are Heading, Text, Opening hours, Locations, Upcoming appearances and Contact. The data blocks read live from the business's records, so owners never retype their hours or address.
- **AI page generation:** the Puck AI plugin can draft pages. Its requests go through a Laravel proxy so the Puck Cloud API key stays on the server.

## Tech stack

- **Backend:** Laravel 13 on PHP 8.4
- **Frontend:** Inertia.js v3, React 19 (with the React Compiler) and TypeScript. Builds use Vite+ (`vp`).
- **Routing helpers:** Laravel Wayfinder, which generates typed TypeScript functions for routes and controller actions (`@/routes`, `@/actions`).
- **UI:** Tailwind CSS v4, shadcn components on Radix UI primitives, and lucide icons
- **Page editor:** `@puckeditor/core` and `@puckeditor/plugin-ai`
- **Auth:** Laravel Fortify and `@laravel/passkeys`
- **Quality:** Pest, Larastan (PHPStan), Rector and Pint. On the frontend, `vp check` and `tsc`.
- **Database:** SQLite by default. Cache, sessions and the queue also run on the database driver, so local development needs no external services.

## Architecture

```
Browser (React + Inertia)
   │  Inertia page visits / form posts
   ▼
Laravel ──────────────────────────────────────────────────────────┐
   ├─ routes/web.php            home, dashboard, public pages     │
   ├─ routes/organizations.php  business admin (auth + verified)  │
   ├─ routes/settings.php       profile / security / appearance   │
   ├─ Controllers → Form Requests (validation) → Policies (authz) │
   ├─ Eloquent models (ULID keys)                                 │
   └─ PuckAiProxyController  ──── streams ───► Puck Cloud API     │
   ▼                                                              │
SQLite (app data + cache + sessions + jobs) ◄─────────────────────┘
```

- **Server-driven SPA.** Controllers return `Inertia::render('page/name', props)`, and React pages live in [resources/js/pages](resources/js/pages). There is no separate JSON API, apart from the Puck AI proxy.
- **Authorization.** [OrganizationPolicy](app/Policies/OrganizationPolicy.php) and [MembershipPolicy](app/Policies/MembershipPolicy.php) resolve the current user's `Membership` on the organization and check one of its permissions. Nested resources (places, hours, appearances, members, pages) use scoped route bindings, so a record can only be reached through the organization it belongs to.
- **Public pages.** [PublicPageController](app/Http/Controllers/PublicPageController.php) renders a page's `published_content` together with `Organization::toPageData()`, which supplies the live hours, locations and appearances. The routes are catch-alls (`/{organization}` and `/{organization}/{slug}`), registered last so they never shadow an application route.
- **Puck AI.**
    - By default, the editor's AI plugin posts to `/api/puck/*` on the app's own origin. [PuckAiProxyController](app/Http/Controllers/PuckAiProxyController.php) adds the API key and the business context, then streams Puck Cloud's response back to the browser.
    - Script generation is turned off, because generated `<script>` tags would run on the public pages customers see.
    - The optional Node/Hono service in [services/puck-ai](services/puck-ai) does the same job and is only needed for custom agent tools. To use it, point `VITE_PUCK_AI_HOST` at the service.
- **Frontend structure.**
    - Pages: [resources/js/pages](resources/js/pages)
    - Shared components and shadcn UI: [resources/js/components](resources/js/components)
    - Layouts: [resources/js/layouts](resources/js/layouts)
    - Puck block definitions: [resources/js/lib/page-blocks.tsx](resources/js/lib/page-blocks.tsx)

## Database schema

All application tables use ULID primary keys. Deleting an organization deletes its places, hours, appearances, memberships and pages along with it.

```
users ─┬─< memberships >─── organizations ─┬─< places ───< opening_hours
       │      (role)                       │      ▲
       └─< passkeys                        ├─< appearances (place_id nullable)
                                           └─< webpages
```

| Table           | Purpose                            | Notable columns                                                                                                                                         |
| --------------- | ---------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `users`         | Accounts                           | `email` (unique), two-factor columns                                                                                                                    |
| `passkeys`      | WebAuthn credentials for each user | `credential_id` (unique), `credential` (json), `last_used_at`                                                                                           |
| `organizations` | A business                         | `slug` (unique, used as the route key), `description`, `phone`, `email`, `links` (json list of `{label, url}`)                                          |
| `memberships`   | Links a user to an organization    | `role`: `owner`, `admin` or `editor`. Unique on (`user_id`, `organization_id`)                                                                          |
| `places`        | A location                         | `type`: `physical`, `online` or `popup`. Address fields, `latitude`/`longitude`, `timezone`, `notes`, `is_primary`                                      |
| `opening_hours` | Weekly hours for a place           | `day_of_week` (0 = Sunday), `opens_at`, `closes_at`, `is_closed`, `note`                                                                                |
| `appearances`   | A one-off dated event              | `starts_at`, `ends_at`, `location_name`, and an optional `place_id` (set to null if that place is deleted). Indexed on (`organization_id`, `starts_at`) |
| `webpages`      | A public page                      | `slug` (unique per organization), `title`, `is_home`, `draft_content` / `published_content` (Puck JSON), `published_at`                                 |

"One primary place" and "one home page" are enforced in the controllers, not by database constraints.

The rest are Laravel framework tables: `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches` and `failed_jobs`.

## Getting started

Requires PHP 8.4+, Composer and Node 22+.

```bash
composer setup              # install PHP + JS deps, copy .env, generate key, migrate, build assets
php artisan db:seed         # optional: sample businesses and users
composer dev                # app server, queue listener and Vite, all together
```

The app runs at the URL that `php artisan serve` prints (by default `http://127.0.0.1:8000`).

The seeder creates `test@example.com` (password `password`), who owns two sample businesses:

- **Red Truck Coffee:** a pop-up with an online location, plus an admin and an editor
- **Blue Door Bakery:** a storefront with regular hours

It also creates a third business that belongs to another user, which is useful for checking that businesses stay private to their members.

### AI page generation (optional)

Set `PUCK_API_KEY` in `.env` to a Puck Cloud key. The key stays on the server, so never copy it into a `VITE_` variable. `PUCK_AI_CONTEXT` optionally overrides the business context the agent receives.

To use the Node service instead of the Laravel proxy:

```bash
cd services/puck-ai
npm install
npm run dev
```

The service needs its own `.env` with `PUCK_API_KEY` set. Then set `VITE_PUCK_AI_HOST=http://localhost:8788/api/puck/chat` in the app's `.env`.

### With Laravel Sail (Docker)

```bash
composer install
php artisan sail:install         # generates docker-compose.yml
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail npm install
./vendor/bin/sail npm run dev
```

## Common commands

```bash
composer test           # Pint check, Rector dry run, PHPStan, then the full Pest suite
composer ci:check       # frontend checks (vp check, tsc), then composer test (what CI runs)
composer lint           # fix PHP code style with Pint
composer refactor       # apply Rector changes
npm run check:fix       # fix frontend lint/format issues
php artisan test --compact --filter=SomeTest   # run a narrow slice of tests
```

CI ([.github/workflows/tests.yml](.github/workflows/tests.yml)) runs `composer setup`, then `composer ci:check`, on every pull request and on every push to `main`.
