# Production readiness audit

Audited 21 December 2026 against `main` at `2007bbc`. The goal is launching Ledgerly with DevCore Studios' page as the first real customer.

Gaps are ranked:

- **Blocker:** fix before real customers use it.
- **Should:** fix soon after launch, or accept the risk on purpose.
- **Nice:** worth doing when there's time.

"Owner" means only the repo owner can do it, because it needs an account, a payment, DNS or a secret.

## Summary

| #   | Gap                                                                                     | Rank    | Who         | Status                        |
| --- | --------------------------------------------------------------------------------------- | ------- | ----------- | ----------------------------- |
| 1   | No transactional mail in production (`MAIL_MAILER=log`)                                 | Blocker | Owner       | Open                          |
| 2   | Hosting plan: Render free tier sleeps, and the plan differs from the Laravel Cloud plan | Blocker | Owner       | Open (decision)               |
| 3   | Public page props include phone and email even when no Contact block shows them (#21)   | Blocker | Code        | PR #77 (draft)                |
| 4   | No rate limits on the Puck AI proxy, registration, password reset links or public pages | Blocker | Code        | Fix PR (see below)            |
| 5   | No security headers (nosniff, frame, referrer, HSTS)                                    | Should  | Code        | Fix PR (see below)            |
| 6   | `npm audit`: 4 high, 3 moderate                                                         | Should  | Code        | Fix PR for the 4 high (below) |
| 7   | CI no longer runs on pull requests (#78)                                                | Should  | Owner       | Open (decision)               |
| 8   | No error monitoring                                                                     | Should  | Owner       | Open                          |
| 9   | Backups rely on Neon's restore window, which hasn't been checked                        | Should  | Owner       | Open                          |
| 10  | Email verification is switched on in Fortify but `User` doesn't implement it            | Should  | Code, owner | Open (needs #1 first)         |
| 11  | Business addresses can collide with app routes (#51)                                    | Should  | Code        | PR #76 (draft)                |
| 12  | Runtime PHP security release                                                            | Should  | Code        | PR #79 (draft)                |
| 13  | Dependabot npm PR #75 fails CI (Vite Plus core/CLI mismatch)                            | Should  | Code        | Open                          |
| 14  | CI tests on SQLite only, but production runs Postgres 18                                | Nice    | Code        | Open                          |
| 15  | Public page props expose internal IDs, timestamps and the editor URL                    | Nice    | Code        | Open                          |
| 16  | No Content-Security-Policy                                                              | Nice    | Code        | Open                          |
| 17  | `/up` doesn't check the database                                                        | Nice    | Code        | Open                          |

## What's already in good shape

- **Tests and static analysis.** `composer ci:check` runs `vp check`, `tsc`, Pint, Rector, PHPStan and the Pest suite. The last run on `main` passed (`2007bbc`, 16 Dec).
- **Authorization.** Every admin route is behind `auth` + `verified`. Nested resources use scoped bindings, and policies check named permissions. Policy and endpoint tests cover the owner/admin/editor rules.
- **Auth hardening.** Fortify throttles login (5/min per email+IP), two-factor (5/min) and passkeys (10/min). Password changes are throttled (6/min). Production passwords need 12+ characters, mixed case, numbers and symbols, and are checked against breach lists. `DB::prohibitDestructiveCommands()` is on in production.
- **Secrets.** I found no real credentials anywhere in the full history (67 commits on all branches). I grepped for cloud keys, tokens, private keys, connection strings with passwords, `APP_KEY` values and committed `.env` files. The only hits were placeholder examples like `sk_live_abc123` in the Boost skill docs. `.env` is git-ignored. `render.yaml` marks every secret `sync: false`, and `APP_KEY` comes from the deploy script, not the repo.
- **Config.** `render.yaml` sets `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true` and logs to stderr. Files go to a private R2 bucket because Render's disk is wiped on every deploy. Trusting every proxy (`trustProxies(at: '*')`) is safe only because Render's load balancer is the sole way in. Revisit that if the app ever runs somewhere else.
- **Puck AI key.** The key stays on the server behind an authenticated proxy, and `scripts` stays off in design mode so generated pages can't carry `<script>` tags.
- **CSRF and CORS.** Every state-changing route runs in the `web` group with CSRF protection. Nothing in the app is cross-origin, and there's no CORS config, so browsers block cross-site reads.
- **Migrations.** They run on container start (`RUN_MIGRATIONS=true`), which is fine while there's one instance. Set it to `false` and use a pre-deploy command before scaling out (see the Dockerfile comment).
- **Queues and scheduler.** `QUEUE_CONNECTION=sync`, and nothing is scheduled yet, so no worker or cron is needed. Revisit when the sync adapters (#24) or the form inbox (#47) land.

## Gaps in detail

### 1. Transactional mail (blocker, owner)

Production uses `MAIL_MAILER=log`, so password reset links only reach the server logs. A customer who forgets their password can't get back in, and email verification (#10) can't be switched on.

Owner:

1. Pick a provider. Laravel supports Postmark, Resend, SES and Mailgun out of the box.
2. Verify `devcorestudios.com` with SPF and DKIM records at Namecheap.
3. Add the provider key to Render as a secret. Then set `MAIL_MAILER`, `MAIL_FROM_ADDRESS` and `MAIL_FROM_NAME`.

Code (after that): add the provider's env vars to `render.yaml` and `.env.example`.

### 2. Hosting plan (blocker, owner decision)

The repo now deploys to Render (Docker + FrankenPHP), with Neon Postgres and Cloudflare R2 (`render.yaml`, `scripts/deploy-render.sh`, PRs #60/#61). The Codex Master Plan in Notion still says Laravel Cloud. Pick one and update the other.

If it stays on Render, `plan: free` sleeps after 15 idle minutes, and the first visitor waits about a minute while the container wakes and runs migrations. That isn't acceptable for a customer's public page. Move to the Starter plan, which is paid, so only the owner can do it. Once there's a pre-deploy command, set `RUN_MIGRATIONS=false`.

Also owner-only: the `ledgerly` CNAME at Namecheap, the Render custom domain and TLS, and the Neon, R2 and Puck Cloud accounts and keys.

### 3. Contact details on public pages (blocker, code: PR #77)

`Organization::toPageData()` sends `phone` and `email` to every public page, whether or not a Contact block shows them. Owners also can't edit them yet (#21). PR #77 fixes both: it only includes fields that a published Contact block turns on. Its CI passed on its last push (183 tests). The PR notes that a browser check of the mobile flow is still outstanding.

### 4. Rate limits (blocker, code: fixed in a PR)

- **`POST /api/puck/{path}`:** any signed-in user could stream unlimited agent turns on the owner's Puck Cloud bill. Registration is open, so that means anyone.
- **`POST /register` and `POST /forgot-password`:** these had no throttle. That allows scripted sign-ups, and once mail works (#1) it allows reset-email flooding.
- **Public pages (`/{organization}`, `/{organization}/{slug}`):** these are unauthenticated, and each one makes several Postgres queries. A crawler or a flood could use up the Neon free tier's compute.

The fix PR adds named limiters with tests for each.

### 5. Security headers (should, code: fixed in a PR)

Nothing set `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` or `Strict-Transport-Security`. The fix PR adds a small middleware with tests:

- **Frames:** pages may be framed by the same origin only, because the Puck editor previews pages in a same-origin iframe.
- **HSTS:** sent only on HTTPS requests in production.

### 6. Dependency vulnerabilities (should, code)

`composer audit`: _see "Local verification" below._

`npm audit` on `main`:

| Package                                 | Severity | Path                                           | Reaches the browser bundle?        | Fix                                |
| --------------------------------------- | -------- | ---------------------------------------------- | ---------------------------------- | ---------------------------------- |
| `zod` < 4.6.6                           | high     | `@puckeditor/plugin-ai` → `ai`, `@neon/*`      | Yes (AI plugin)                    | `npm audit fix` (lockfile only)    |
| `ws` 8.0–8.22.2                         | high     | `happy-dom`, `vite-plus`, `@laravel/multiplex` | No (build and dev tools)           | `npm audit fix`                    |
| `undici` 4–6.29                         | high     | build tooling                                  | No                                 | `npm audit fix`                    |
| `happy-dom` ≤ 21.0.3                    | high     | `@puckeditor/core` → `@tiptap/html`            | No (server-side HTML helper)       | `npm audit fix`                    |
| `uuid` < 11.1.1 (via `qler`, plugin-ai) | moderate | `@puckeditor/plugin-ai` → `qler`               | Yes, but only with a caller buffer | None without downgrading plugin-ai |

The production image ships no Node, so only `zod` and `uuid` reach users, and only in the signed-in editor. The fix PR applies the non-breaking `npm audit fix`. The `uuid` advisory is left for an upstream `@puckeditor/plugin-ai` release, because `npm audit fix --force` would downgrade the plugin to 0.0.1.

### 7. CI on pull requests (should, owner decision)

PR #78 limited the `tests` workflow to pushes to `main` and manual runs, to save Actions minutes. As a result, PRs (#79 and the Dependabot PRs among them) now merge without a check unless someone starts the workflow by hand. Cheaper options than dropping PR CI altogether:

- Run on `pull_request` with `paths-ignore` for docs.
- Cache Composer and npm downloads.
- Skip drafts (`if: github.event.pull_request.draft == false`).

### 8. Error monitoring (should, owner)

Errors only reach Render's log stream, and nobody gets alerted. Options are Sentry (free tier) or Laravel Nightwatch. Both need an account and a DSN or token, so the owner has to set them up. Once a DSN exists, wiring it in is a small code change.

### 9. Backups (should, owner)

Neon keeps history for point-in-time restore, and how far back depends on the plan. Confirm the window on the Ledgerly project, and do one test restore to a branch before launch. R2 has no versioning by default. Turn it on if uploaded images (#26) become customer data.

### 10. Email verification (should)

`config/fortify.php` turns on `Features::emailVerification()` and routes use the `verified` middleware. But `App\Models\User` doesn't implement `MustVerifyEmail` (the import is commented out), so nobody is ever asked to verify. That's the right call while mail is off (#1). Turn it on once mail works.

### 11–13. Open PRs

| PR  | What                                                    | State                | Blocking                                                                                     |
| --- | ------------------------------------------------------- | -------------------- | -------------------------------------------------------------------------------------------- |
| #79 | PHP 8.5.14 runtime (security release) with pinned image | Draft, mergeable     | No CI run (PR CI is off). Docker image build not verified.                                   |
| #77 | Contact details editing and public visibility (#21)     | Draft, CI passed     | Browser check of the synthetic mobile inquiry.                                               |
| #76 | Reserve platform routes as business addresses (#51)     | Draft, CI passed     | Ready for review as far as CI goes.                                                          |
| #75 | Dependabot npm group                                    | Open, **CI failing** | `vp` refuses mismatched `@voidzero-dev/vite-plus-core`. Needs the same alignment as #69/#72. |
| #74 | Dependabot composer group (Laravel 13.46, Fortify 1.45) | Open, CI passed      | None.                                                                                        |
| #73 | Dependabot `services/puck-ai` group                     | Open, CI passed      | None (that service isn't deployed).                                                          |

If #79 isn't merged soon, rebuild the current image anyway. `dunglas/frankenphp:1-php8.4-alpine` is a floating tag, so a rebuild picks up the patched PHP 8.4 release.

MVP issues still open that block launch: #21 (PR #77), #51 (PR #76) and #22 (opening hours past midnight, which matters for food trucks). #10 (Supabase) is superseded by the Neon + R2 setup and can be closed.

### 14–17. Nice to have

- **Postgres in CI (14).** Add a Postgres 18 service job, so SQLite doesn't hide differences like JSON columns, case sensitivity or `ILIKE`.
- **Public props (15).** Send only the fields the blocks render for places, hours and appearances, and send `editUrl` only to members.
- **CSP (16).** Start with `Content-Security-Policy-Report-Only` and watch what the Puck editor and Vite need before enforcing it.
- **Health check (17).** Have `/up` listen for `DiagnosingHealth` and ping the database. Mind Neon's cold starts so Render doesn't restart a healthy container.

## Local verification

_Filled in below by the fix PRs as they land._
