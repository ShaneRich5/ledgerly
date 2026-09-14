# Ledgerly

Ledgerly is a tool for small businesses — including non-brick-and-mortar ones like food trucks and pop-ups — to manage their business listing (name, description, hours, locations) in one place and sync it out to the external services customers actually check, like Google Maps/Business Profile, Facebook, Uber Eats, and Yelp.

The current priority feature is a visual page builder that lets business owners build their public listing page using [Puck](https://puckeditor.com), a drag-and-drop React page editor.

## Project board

MVP progress is tracked on the [Ledgerly MVP](https://github.com/users/ShaneRich5/projects/11) GitHub Project board.

## Tech stack

- **Backend:** Laravel 13 (PHP 8.4)
- **Frontend:** Inertia.js v3 + React 19
- **Styling/UI:** Tailwind CSS v4 + shadcn (Radix UI primitives)
- **Auth:** Laravel Fortify (login, registration, 2FA, passkeys)
- **Testing:** Pest
- **Database:** SQLite by default (database driver for cache/session/queue — no external services required)

## Quick start (without Docker)

Requires PHP 8.4+, Composer, and Node 22+ installed locally.

```bash
composer setup   # installs PHP + JS deps, copies .env, generates app key, migrates, builds assets
composer dev     # runs the app server, queue listener, and Vite dev server together
```

The app will be available at the URL printed by `php artisan serve` (default `http://127.0.0.1:8000`).

Other useful commands:

```bash
composer test      # lint check, static analysis, and the full test suite
composer lint       # fix code style with Pint
php artisan test --compact --filter=SomeTest   # run a narrow slice of tests
```

## Quick start (with Laravel Sail / Docker)

Requires Docker installed and running.

```bash
composer install                 # install PHP deps so Sail's vendor/bin/sail script exists
php artisan sail:install         # generates docker-compose.yml (choose the services you need)
./vendor/bin/sail up -d          # start the containers

./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail npm install
./vendor/bin/sail npm run dev    # or `sail npm run build` for a production build
```

The app will be available at `http://localhost` (or the port configured during `sail:install`).

Run tests and other Artisan/npm commands the same way, prefixed with `./vendor/bin/sail`, e.g. `./vendor/bin/sail artisan test`.
