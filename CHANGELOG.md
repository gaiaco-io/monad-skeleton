# Changelog

All notable changes to `monad/skeleton` are documented in this file. Format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/); this project adheres to
[Semantic Versioning](https://semver.org/).

## [Unreleased]

### Documentation
- **1.4.0's upgrade notes now say which of `MailConfigTest`'s new tests need `.env_example`.**
  The notes recommended the test file with `config/mail.php` and marked `.env_example` optional.
  But two of the new tests assert `.env_example`'s Mailpit defaults, so an app that took the file
  without the template failed both. That came to light upgrading four existing apps. The notes
  now name the two tests and the import they need, to be left out unless `.env_example` comes too.

## [1.4.2] - 2026-12-10

The skeleton moves to Clarity 1.18.0, whose `Utils\HMAC` refuses an empty key. 1.3.0's `AppSecret`
refused a blank `APP_SECRET` in projects created from it on; Clarity now refuses an empty signing
key in every application, whichever skeleton it came from. Only a comment changes in this
repository's code, so a patch.

### Documentation
- **`AppSecret`'s docblock no longer says Clarity's `HMAC::sign()` accepts an empty key.** From
  Clarity 1.18.0 it refuses one. The docblock now gives the reason `AppSecret` still checks: it
  fails first, at the middleware's construction, and names `APP_SECRET`.
- **The `monad/clarity` version this skeleton resolves to is now `1.18.0`** (was `1.17.0`).
  `HMAC::sign()` throws for an empty key, and `HMAC::verify()` returns `false` under one. A
  project from this skeleton never reaches either, because `AppSecret` refuses first with a
  message that names `APP_SECRET`. The suite is unchanged at 142 tests, including
  `AppSecretTest`'s check that a `Csrf` keyed with `''` answers 403. The constraint stays `^1.0`.

  Clarity's `ReleasePolicy.md` items 4, 8, 9 and 10, done from this side.
  - **Item 4:** a fresh `create-project` (skeleton `v1.4.1`) resolved Clarity `v1.18.0` from
    Packagist, at `50df710`, with `resources/` and `CLAUDE.md` absent from the installed package.
    On SQLite, `setup` created both tables, and after `migrate`, `mitosis health` passed every
    check with exit code 0. Served locally, `GET /` answered 200 with a CSRF token in the page.
    MySQL was not used.
  - **Item 8:** `CrossRepoContracts.md` and `RepoMap.md` are byte-identical between Clarity's
    `v1.18.0` and this repository, so neither mirror changed.
  - **Item 9:** the "resolves to" line above, and README's Status line.
  - **Item 10:** the section below.

### Upgrading an existing app
`composer update monad/clarity` brings Clarity 1.18.0.

One file an app owns changed, in a comment only:

- `app/Services/AppSecret.php` — **optional**. Its docblock no longer claims Clarity accepts an
  empty key.

```sh
git diff v1.4.1 v1.4.2 -- app/Services/AppSecret.php
```

If your app was created before 1.3.0, check that `APP_SECRET` reaches it before you update. Those
releases read it with `getenv()`, which sees nothing set only in `.env`, so the app may be signing
with an empty key although `.env` sets one. On Clarity 1.18.0 such an app fails every web request,
because `public/index.php` signs a CSRF token on each one. Copying 1.3.0's fix is **recommended**:

- `app/Services/Env.php` and `app/Services/AppSecret.php`, new in 1.3.0;
- `app/Middlewares/Csrf.php` and `app/Middlewares/Authentication.php`, which pass
  `AppSecret::value()` instead of `(string) getenv('APP_SECRET')`.

```sh
git diff v1.2.0 v1.3.0 -- app/Services/Env.php app/Services/AppSecret.php app/Middlewares/Csrf.php app/Middlewares/Authentication.php
```

1.3.0's entry below describes the rest of that release.

## [1.4.1] - 2026-12-10

How an existing app upgrades, written down. The README says what Composer updates and what it
never touches, and every release entry from 1.4.0 on ends with the files an existing app may want
to copy. The skeleton also moves to Clarity 1.17.0, which announces that Clarity 2.0's
`MailAdapters\Smtp` refuses unencrypted SMTP to a public host itself. Documentation only, so a
patch.

### Documentation
- **README explains how an existing app upgrades.** A new "Upgrading an existing app" section
  separates the two halves. Clarity updates with `composer update monad/clarity`, plus
  `migrate` and any re-runnable `*:install`. The skeleton's own files were copied once and are
  never changed by Composer, so a skeleton release is copied over by hand, file by file, when
  wanted.
- **Every release entry from 1.4.0 on ends with "Upgrading an existing app"**, listing each changed file
  an app owns as recommended or optional, with the `git diff` that shows it (Clarity's
  `ReleasePolicy.md`, "Skeleton releases"). The 1.4.0 entry below gains its section after the
  tag, the same way Clarity amends a released document in place. It also notes that Clarity
  2.0 will refuse unencrypted SMTP to a public host in `MailAdapters\Smtp` itself.
- **The `monad/clarity` version this skeleton resolves to is now `1.17.0`** (was `1.16.3`).
  1.17.0 changes nothing in Clarity's `src/`. It deprecates `SmtpEncryption::None` for a host
  that is not local, refused from Clarity 2.0.0, and the hosts it calls local are exactly those
  this skeleton's `config/mail.php` accepts. The constraint stays `^1.0`.

  Clarity's `ReleasePolicy.md` items 4, 8, 9 and 10, done from this side.
  - **Item 4:** a fresh `create-project` (skeleton `v1.4.0`) resolved Clarity `v1.17.0` from
    Packagist, at `6f1575c`, with `resources/` and `CLAUDE.md` absent from the installed package.
    On SQLite, `setup` created both tables, and after `migrate`, `mitosis health` passed every
    check with exit code 0. MySQL was not used.
  - **Item 8:** `CrossRepoContracts.md` and `RepoMap.md` are byte-identical between Clarity's
    `v1.17.0` and this repository, so neither mirror changed.
  - **Item 9:** the "resolves to" line above, and README's Status line.
  - **Item 10:** the section below.

### Upgrading an existing app
No file an app owns changed. `composer update monad/clarity` brings Clarity 1.17.0, with no change
of your own. If your app sends with `SMTP_ENCRYPTION=none`, check that `SMTP_HOST` is local before
Clarity 2.0; copying 1.4.0's `config/mail.php` check, below, finds out now.

## [1.4.0] - 2026-12-10

New projects test their mail locally. `.env_example` now delivers to
[Mailpit](https://mailpit.axllent.org), an inbox that runs on the developer's machine, so the
first `send()` lands somewhere visible with nothing to sign up for. Because that default sends
unencrypted, `config/mail.php` now refuses `SMTP_ENCRYPTION=none` for any host that is not
local. The skeleton also moves to Clarity 1.16.3.

This is a minor rather than a patch: a new project's default behaviour changes, and a
configuration that used to load, unencrypted SMTP to a public host, now fails. A project created
from an earlier release keeps its own `.env` and `config/mail.php`, so nothing changes for it
through Composer.

### Changed
- **New projects send mail to a local [Mailpit](https://mailpit.axllent.org) inbox.**
  `.env_example` now sets `SMTP_PORT=1025` and `SMTP_ENCRYPTION=none` (was `587` and
  `starttls`), so mail can be tested locally with nothing to sign up for. Before, a new project's
  first `send()` failed unless something was listening on 587 with TLS. The README's new
  "Testing mail locally" section shows how to start Mailpit and where to read the mail. The
  fallbacks in `config/mail.php` stay `587` and `starttls`. Existing applications are unaffected,
  because they own their `.env` and `config/mail.php`.

### Security
- **`config/mail.php` refuses `SMTP_ENCRYPTION=none` unless `SMTP_HOST` is local.** Local
  means:
  - an IPv4 address outside the global range (loopback, private, link-local);
  - an IPv6 address that is loopback, unique-local or link-local, with an IPv4-mapped address
    judged as its IPv4 address;
  - a name with no dot that starts with a letter, such as a Docker service called `mailpit`;
  - a name under `.localhost`, `.internal`, `.local` or `.home.arpa`.

  Anything else raises an `InvalidArgumentException` naming the host, the settings a real relay
  needs, and the private-IP route for an internal relay. That includes spellings that look local
  but reach a public address, such as `16843009`, `[::ffff:1.1.1.1]` and 6to4 or NAT64
  addresses. Now that the template's default is `none`, a development `.env` copied to a server
  would otherwise send mail, and any SMTP credentials, in the clear. The host is judged as
  written, not resolved, so a dotless name completed by a DNS search domain is not caught.

### Documentation
- **The `monad/clarity` version this skeleton resolves to is now `1.16.3`** (was `1.16.2`).
  1.16.3 lets `MailAdapters\Smtp` connect to a bare IPv6 host such as `::1`, which
  `config/mail.php` accepts as a local relay; before, every send to it failed as a lookup of an
  empty host name. The constraint stays `^1.0`.

  Clarity's `ReleasePolicy.md` items 4, 8 and 9, done from this side.
  - **Item 4:** a fresh `create-project` (skeleton `v1.3.0`) resolved Clarity `v1.16.3` from
    Packagist, at `99da0b2`, with `resources/` absent from the installed package. On SQLite,
    `setup` created both tables, and after `migrate`, `mitosis health` passed every check. MySQL
    was not used: no credentials for a local MySQL server were available.
  - **Item 8:** `CrossRepoContracts.md` and `RepoMap.md` are byte-identical between Clarity's
    `v1.16.3` and this repository, so neither mirror changed.
  - **Item 9:** the "resolves to" line above, and README's Status line.

### Upgrading an existing app
Clarity 1.16.3 arrives with `composer update monad/clarity`, with no change of your own. The
skeleton's files are yours, so copy what you want from this list:

- **`config/mail.php`: recommended.** Its new check refuses `SMTP_ENCRYPTION=none` unless
  `SMTP_HOST` is local, so a development `.env` copied to a server fails when mail is configured
  instead of sending mail and SMTP credentials in the clear. Copy the `$isLocalRelay` closure and
  the check inside `$smtp`. Before deploying, confirm production sets `SMTP_ENCRYPTION` to
  `starttls` or `implicit`, or points `SMTP_HOST` at a local or private relay; otherwise the
  check refuses to build the mailer, which is the check working. Clarity 2.0's
  `MailAdapters\Smtp` refuses the same hosts itself (Clarity's CHANGELOG, Deprecated), so copying
  this now gets the refusal before that upgrade forces it.
  `git diff v1.3.0 v1.4.0 -- config/mail.php`
- **`resources/tests/Config/MailConfigTest.php`: recommended, with `config/mail.php`.** 1.4.0
  adds tests of the check above: the hosts it must accept, the ones it must refuse, and what the
  refusal says. Two of the new tests read `.env_example` instead:
  `testTheEnvTemplateTurnsEncryptionOffSoTheGuardCoversIt` and
  `testTheEnvTemplatePointsAtMailpitAndPassesTheGuard`. They pass only with the Mailpit defaults
  below, so leave them out, along with the `use Dotenv\Dotenv;` import they alone need, unless
  you take `.env_example` too.
  `git diff v1.3.0 v1.4.0 -- resources/tests/Config/MailConfigTest.php`
- **`.env_example`: optional, development only.** Mailpit defaults (`SMTP_PORT=1025`,
  `SMTP_ENCRYPTION=none`). Never copy these into a production `.env`.
  `git diff v1.3.0 v1.4.0 -- .env_example`

## [1.3.0] - 2026-12-09

`.env` values now reach the code that reads them. `config/bootstrap.php` loads `.env` with
`createImmutable()`, which never calls `putenv()`, so every bare `getenv()` read in this
repository saw nothing that was set only in `.env`. The worst case was `APP_SECRET`: CSRF tokens
and session cookies were signed with an empty key. Application code now reads through the new
`App\Services\Env`, and `App\Services\AppSecret` refuses to run with a missing or blank secret.

This is a minor rather than a patch for two reasons. It adds two classes, and a project with no
usable `APP_SECRET` now fails every web request instead of issuing forgeable tokens. A project
created from an earlier release does not receive these changes through Composer. Its code is its
own, so the fixes below are applied to it by hand.

### Fixed
- **`.env_example` no longer points `SEO_DEFAULT_IMAGE` at an image the skeleton doesn't ship.**
  It set `/assets/img/og-default.png`, but `public/assets/img/` has never held that file. Until
  now this did nothing, because `MetaTag` never saw `.env` values. From Clarity 1.16.2, which
  reads them, every page without its own image would have sent a social-preview link that
  returns 404. The default is now empty, so no `og:image` tag is sent until the application
  sets its own. A new `EnvExampleTest` checks that any image path the template ships names a
  file under `public/`.

  Existing projects copied the old line into their `.env`. Add the image or empty the value
  there.

- **`APP_SECRET` from `.env` now reaches the CSRF and Authentication middlewares.** Both read
  it with `getenv('APP_SECRET')`, but `config/bootstrap.php` loads `.env` with
  `Dotenv::createImmutable()`, which fills `$_ENV`/`$_SERVER` and never calls `putenv()`. So
  when the secret lived only in `.env` (the normal setup, written by `scripts/setup-env.php`),
  `getenv()` returned `false`, the cast made it `''`, and every CSRF token and session cookie
  was signed with an empty HMAC key. The test suite hid this because its bootstrap sets the
  secret with `putenv()`.

  The new `App\Services\AppSecret::value()` reads `$_ENV`, then `$_SERVER`, then `getenv()`,
  the same order as `config/bootstrap.php`'s `$env` helper. It **throws a `RuntimeException`
  when the secret is missing or blank** instead of letting the middlewares sign with `''`.
  An application that was running with no usable `APP_SECRET` now fails every web request
  (`public/index.php` builds a `Csrf` to share its token with views), rather than quietly
  issuing forgeable tokens. CLI commands do not construct either middleware and are unaffected. Set
  `APP_SECRET` in `.env` to fix it. Existing sessions and CSRF tokens were signed with the
  empty key, so they stop validating once a real secret is in use, and users have to sign in
  again.

- **The rest of the `.env` keys read with a bare `getenv()` now take effect too.** The same
  `createImmutable()` gap meant these were silently ignored when set only in `.env`:
  - `CORS_ALLOWED_ORIGINS` (`App\Middlewares\CORS`): the allowlist was never applied, so CORS
    stayed allow-all (`*`). **An app that set an allowlist in `.env` will now block origins
    that are not on it.** That is what the setting always promised, but check the list before
    deploying.
  - `ENV_MODE` and `DB_DRIVER` (`App\Services\AppStatus`): the home page's status checks always
    reported "Production" and "mysql". `.env_example` ships `ENV_MODE=development`, so a fresh
    install showed the wrong mode.
  - `DOCS_URL` (`app/views/Layouts/main.php`): the layout always linked to the default
    documentation URL.
  - `CSS_DIR`, `JS_DIR`, `IMG_DIR`, `VIEW_DIR`, `CACHE_DIR`, `UPLOAD_DIR`, `ERROR_LOG_DIR` and
    `EVENT_LOG_DIR` (`config/dir.php`): the hard-coded defaults were always used. The values in
    `.env_example` match those defaults, so only an app that changed them in `.env` is affected.

  Application code now reads these through the new `App\Services\Env::get()`, which follows the
  same rules as the `$env` helper in `config/*.php` (`$_ENV`, then `$_SERVER`, then `getenv()`;
  unset or empty means the default; values are trimmed). `App\Services\AppSecret` uses it too.
  `config/dir.php` gets its own copy of that helper, like the other config files, and now
  defines `PATH` only if it is not already defined, the same guard `config/bootstrap.php` uses
  for `APP`.

### Changed
- **CI now tests PHP 8.4 and 8.5 as well as 8.2 and 8.3.** The supported floor is unchanged at
  `>=8.2`. This only adds coverage of the versions the skeleton is now developed and deployed
  on, and matches `monad/clarity`, whose CI gained the same two versions alongside 1.9.0.
  Workflow-only, so nothing reaches the Packagist dist.

### Documentation
- **The `monad/clarity` version this skeleton resolves to is now `1.16.2`** (was `1.16.1`).
  1.16.2 fixes `MetaTag`'s `SEO_*` defaults: it read them with `getenv()` alone, so values in
  this skeleton's `.env`, which `config/bootstrap.php` loads with `createImmutable()`, never
  reached it. It now reads `$_ENV`, then `$_SERVER`, then `getenv()`. The `.env_example`
  comment above the `SEO_*` keys now says so. The constraint stays `^1.0`.

  An application that set `SEO_*` values in `.env` will start sending them in its meta tags.
  Check `SEO_DEFAULT_IMAGE` in particular: until the fix above, `.env_example` set it to an
  image the skeleton never shipped.

  Clarity's `ReleasePolicy.md` items 4, 8 and 9, done from this side.
  - **Item 4:** a fresh `create-project` (skeleton `v1.2.0`) resolved Clarity `v1.16.2` from
    Packagist, at `4bfea03`. On SQLite, `setup` created both tables, and after `migrate`,
    `mitosis health` passed every check with exit code 0. MySQL was not used this time: no
    credentials for the local MySQL 8.4.13 server were available. With `SEO_LOCALE` and
    `SEO_DEFAULT_DESCRIPTION` set in that project's `.env`, `getenv()` returned `false` and
    `MetaTag::render()` still emitted both.
  - **Item 8:** `CrossRepoContracts.md` and `RepoMap.md` are byte-identical between Clarity's
    `v1.16.1` and `v1.16.2` and this repository, so neither mirror changed.
  - **Item 9:** the "resolves to" line above.

- **The `monad/clarity` version this skeleton resolves to is now `1.16.1`** (was `1.16.0`).
  1.16.1 is a test-only patch: a Clarity mail test that failed at random in CI now checks for a
  `Bcc:` header line instead of the letters `bcc`. Nothing in Clarity's `src/` changes, so an
  application gets the same code as 1.16.0. Nothing in this repository's code changes, and the
  constraint stays `^1.0`.

  Clarity's `ReleasePolicy.md` items 4, 8 and 9, done from this side.
  - **Item 4:** a fresh `create-project` resolved Clarity `v1.16.1` from Packagist, at
    `b49b744`. On MySQL 8.4.13, `setup` created both tables, and after `migrate`,
    `mitosis health` passed every check with exit code 0.
  - **Item 8:** `CrossRepoContracts.md` and `RepoMap.md` are byte-identical between Clarity's
    `v1.16.0` and `v1.16.1`, so neither mirror changed.
  - **Item 9:** the "resolves to" line above.

- **The `monad/clarity` version this skeleton resolves to is now `1.16.0`** (was `1.15.0`).
  1.16.0 adds `StripeSubscription::paymentMethodUpdateUrl()`, a Stripe Billing Portal link on
  which a payer changes the card their subscription is charged to. Nothing in this repository's
  code changes, and the constraint stays `^1.0`.

  Clarity's `ReleasePolicy.md` items 4, 8 and 9, done from this side.
  - **Item 4:** a fresh `create-project` resolved Clarity `v1.16.0` from Packagist, at
    `62f3722`. The installed dist has `paymentMethodUpdateUrl()` in `StripeSubscription.php`,
    and leaves out `resources/` and `CLAUDE.md`. On MySQL 8.4.13, `setup` created both tables,
    and after `migrate`, `mitosis health` passed every check with exit code 0.
  - **Item 8:** `RepoMap.md` and `CrossRepoContracts.md` are byte-identical to Clarity's
    `v1.16.0` copies, since 1.16.0 adds no file under `src/`, so neither changed.
  - **Item 9:** the "resolves to" line above.

- **The `monad/clarity` version this skeleton resolves to is now `1.15.0`** (was `1.14.1`).
  1.15.0 adds `Checkout\Subscriptions`, which `PaddleSubscription` and `StripeSubscription`
  both implement, so code typed `Checkout&Subscriptions` accepts either gateway's subscription
  adapter. Nothing in this repository's code changes, and the constraint stays `^1.0`.

  Clarity's `ReleasePolicy.md` items 4, 8 and 9, done from this side.
  - **Item 4:** a fresh `create-project` resolved Clarity `v1.15.0` from Packagist, at
    `09f299e`. The installed dist has `src/Services/Checkout/Subscriptions.php`, and leaves out
    `resources/` and `CLAUDE.md`. On MySQL 8.4.13, `setup` created both tables, and after
    `migrate`, `mitosis health` passed every check with exit code 0.
  - **Item 8:** **`RepoMap.md` was synced.** Clarity's `v1.15.0` copy lists the new
    `Subscriptions.php`, and this mirror now matches it byte for byte. `CrossRepoContracts.md`
    is byte-identical to Clarity's `v1.15.0` copy, so it did not change.
  - **Item 9:** the "resolves to" line above.

- **The `monad/clarity` version this skeleton resolves to is now `1.14.1`** (was `1.14.0`).
  1.14.1 is a patch: `php mitosis setup` skips each table that already exists, so running it
  again changes nothing, and a run that stopped halfway can be finished by running it again.
  Until 1.14.1 a second run failed on the existing `uq_sessions_digest` index. Nothing in this
  repository's code changes, and the constraint stays `^1.0`.

  Clarity's `ReleasePolicy.md` items 4, 8 and 9, done from this side.
  - **Item 4:** a fresh `create-project` resolved Clarity `v1.14.1` from Packagist, at
    `44739f0`. On MySQL 9.1.0, `setup` created both tables, and a second `setup` exited 0 with
    `Setup already complete`. Each table then had exactly its own indexes: `PRIMARY` and
    `idx_caches_expires_at` on `caches`, and `PRIMARY`, `uq_sessions_digest` and
    `idx_sessions_user_id` on `sessions`. After `migrate`, `mitosis health` passed every check
    with exit code 0.
  - **Item 8:** `CrossRepoContracts.md` and `RepoMap.md` are byte-identical between Clarity's
    `v1.14.0` and `v1.14.1`, so neither mirror changed.
  - **Item 9:** the "resolves to" line above.

- **The `monad/clarity` version this skeleton resolves to is now `1.14.0`** (was `1.12.2`;
  1.13.0 was never recorded here, so this entry covers both minors). 1.13.0 answers `HEAD` on
  every GET route and names the allowed methods in an `Allow` header on every 405. 1.14.0 lets
  a migration declare a bigger text column: `text('notes', size: TextSize::Medium)` creates a
  `MEDIUMTEXT` on MySQL. Nothing in this repository's code changes, and the constraint stays
  `^1.0`.

  Clarity's `ReleasePolicy.md` items 8 and 9, done from this side. **`RepoMap.md` was synced:**
  Clarity's `v1.14.0` copy lists the new `src/Services/Schema/TextSize.php`, and this mirror
  now matches it byte for byte. `CrossRepoContracts.md` is byte-identical to Clarity's
  `v1.14.0` copy, so it did not change. A fresh `create-project` resolved Clarity `v1.14.0`
  from Packagist; after `migrate`, `mitosis health` passed every check.

- **The `monad/clarity` version this skeleton resolves to is now `1.12.2`** (was `1.12.1`).
  1.12.2 is a patch: `Gemini::complete()` sends its API key in an `x-goog-api-key` header
  instead of a `?key=` query parameter, so the key no longer reaches access logs or anything
  that prints a request URI. Nothing in this repository's code changes, and the constraint
  stays `^1.0`.

  Clarity's `ReleasePolicy.md` items 8 and 9, done from this side: `RepoMap.md` and
  `CrossRepoContracts.md` are byte-identical to Clarity's `v1.12.2` copies, so neither changed.

- **The `monad/clarity` version this skeleton resolves to is now `1.12.1`** (was `1.12.0`).
  1.12.1 is a patch: malformed or oversized gateway data produces a `CheckoutException`
  everywhere in the Checkout adapters, never a PHP error or a wrong figure. Both Paddle webhook
  parsers are covered, and Stripe's 409 for a key still in use now says to retry with the same
  key. Nothing in this repository's code changes, and the constraint stays `^1.0`.

  Clarity's `ReleasePolicy.md` items 8 and 9, done from this side: `RepoMap.md` and
  `CrossRepoContracts.md` are byte-identical to Clarity's `v1.12.1` copies, so neither changed.

- **The `monad/clarity` version this skeleton resolves to is now `1.12.0`** (was `1.11.1`).
  1.12.0 adds `Checkout\IdempotencyKeyReusedException`. Stripe's refusal of a reused
  idempotency key is now typed, and thrown from every Stripe call that sends a key. It is a
  subclass of `CheckoutException`, so existing catches still catch it. Nothing in this
  repository's code changes, and the constraint stays `^1.0`.

  Clarity's `ReleasePolicy.md` items 8 and 9, done from this side. **`RepoMap.md` was synced:**
  the Clarity copy gained `IdempotencyKeyReusedException.php` under `Checkout/`, and the mirror
  now matches Clarity's `v1.12.0` copy byte for byte. `CrossRepoContracts.md` had not drifted
  and is unchanged.

- **The `monad/clarity` version this skeleton resolves to is now `1.11.1`** (was `1.11.0`).
  1.11.1 is a patch:
  - a signed but malformed webhook to `StripeCheckout` is refused as a `CheckoutException`
    instead of leaking a PHP error;
  - `PaddleSubscription` refuses a recurring amount too large to represent instead of
    misreporting it.

  Nothing in this repository's code changes, and the constraint stays `^1.0`. Clarity's
  `ReleasePolicy.md` items 8 and 9, done from this side: `RepoMap.md` and
  `CrossRepoContracts.md` are byte-identical to Clarity's `v1.11.1` copies, so neither changed.

- **The `monad/clarity` version this skeleton resolves to is now `1.11.0`** (was `1.10.0`).
  1.11.0 adds `StripeSubscription`, recurring billing through Stripe, and `SpeaksStripe`, the
  trait it shares with `StripeCheckout`. It is purely additive, nothing in this repository's
  code changes, and the constraint stays `^1.0`.

  Clarity's `ReleasePolicy.md` pre-tag items 8 and 9, done from this side. **`RepoMap.md` was
  synced:** the Clarity copy gained `SpeaksStripe.php` and `StripeSubscription.php` under
  `CheckoutAdapters/`, and the mirror now matches it byte for byte. `CrossRepoContracts.md` had
  not drifted and is unchanged.

- **The `monad/clarity` version this skeleton resolves to is now `1.10.0`** (was `1.9.1`).
  1.10.0 adds image input to `complete()`: a user message may carry an `images` key, and all
  four LLM adapters send the images in their provider's format. It is purely additive. A
  request without images is byte-for-byte unchanged, nothing in this repository changes, and
  the constraint stays `^1.0`.

  Clarity's `ReleasePolicy.md` pre-tag items 8 and 9, done from this side. **No mirror sync was
  needed:** `RepoMap.md` and `CrossRepoContracts.md` are byte-identical between the two
  repositories' `origin/main`, and 1.10.0 adds no files.

  **Item 4, verified against the published `v1.10.0` tag.** Packagist's Composer metadata still
  ends at `1.8.1`, so as for the three releases before it, the fresh `create-project` was
  pointed at the tag through a GitHub VCS repository rather than a path repository. It locked
  `monad/clarity v1.10.0` at `99c0ccd`. `setup`, `migrate`, `checkout:install` and
  `schedule:install` produced the expected nine tables, and `php mitosis health` was green on
  SQLite.

  The new path was then driven for real, from the installed package's own `vendor/`, using the
  checklist pattern Clarity's docs now show. Gemini was given a before and after image and a
  schema built from `['teacup_color', 'saucer_color']`. It reported the teacup changed from
  blue to red and the saucer unchanged, which matches the images.

- **The `monad/clarity` version this skeleton resolves to is now `1.9.1`** (was `1.9.0`). A
  patch that documents and pins a guarantee 1.9.0 already kept: `Gemini::generateImage()`
  returns only the images the model generated, never the reference images a request sent. No
  behaviour changes, nothing in this repository changes, and the constraint stays `^1.0`.

  Clarity's `ReleasePolicy.md` pre-tag items 8 and 9, done from this side. **No mirror sync was
  needed:** `RepoMap.md` and `CrossRepoContracts.md` are byte-identical between the two
  repositories' `origin/main`, and 1.9.1 adds no files.

  **Item 4, verified against the published `v1.9.1` tag.** Packagist's Composer metadata still
  ends at `1.8.1`, so as for 1.8.2 and 1.9.0 the fresh `create-project` was pointed at the tag
  through a GitHub VCS repository rather than a path repository. It locked
  `monad/clarity v1.9.1` at `97651ef`. `setup`, `migrate`, `checkout:install` and
  `schedule:install` produced the expected nine tables, and `php mitosis health` was green on
  SQLite.

  The guarantee 1.9.1 documents was then checked live, from the installed package's own
  `vendor/`. An edit of a teacup image on `gemini-nano-banana-2.1` returned exactly one image,
  and it was not the reference: Google sent only a `thought` and a `model_output` step, and the
  image showed the requested change.

- **The `monad/clarity` version this skeleton resolves to is now `1.9.0`** (was `1.8.2`), and
  `RepoMap.md`'s mirror is re-synced. 1.9.0 adds image generation for Google's Nano Banana
  models: `Gemini::generateImage()` and four value objects under `Services\LLM\`. It is purely
  additive, nothing in this repository changes, and the constraint stays `^1.0`.

  Clarity's `ReleasePolicy.md` pre-tag items 8 and 9, done from this side. **The mirror picks up
  exactly 1.9.0's drift:** the four new files (`GeneratedImage`, `ImageRequest`,
  `ImageResponse`, `ReferenceImage`) and annotations on `Gemini.php` and the live smoke
  script. `RepoMap.md` is now byte-identical to Clarity's `origin/main`, and
  `CrossRepoContracts.md` already was. The staleness skim holds: all 127 files under Clarity's
  `src/` (was 123) have an entry.

  **Item 4, verified against the published `v1.9.0` tag.** Packagist's Composer metadata was
  still ending at `1.8.1` more than an hour after `1.8.2` was tagged. So, as for 1.8.2, the
  fresh `create-project` was pointed at the tag through a GitHub VCS repository rather than a
  path repository, and it locked `monad/clarity v1.9.0` at `dd35ff2`. `setup`, `migrate`,
  `checkout:install` and `schedule:install` produced the expected nine tables, and
  `php mitosis health` was green on SQLite.

  The new code path was then driven for real, from the installed package's own `vendor/`:
  `generateImage()` returned a 1024×1024 `image/jpeg` from `gemini-nano-banana-2.1`, with
  `providerRequestId` null as documented, and `complete()` decoded a structured response
  whose schema carries `additionalProperties` (1.8.2's fix, included in 1.9.0). The MySQL half
  was not run, because 1.9.0 changes no database code.

- **The `monad/clarity` version this skeleton resolves to is now `1.8.2`** (was `1.8.1`). A
  patch with one fix: `LLMAdapters\Gemini` sends a structured-output schema as
  `responseJsonSchema`, so a schema containing `additionalProperties`, which OpenAI's strict
  mode requires, no longer gets HTTP 400 from Gemini. Nothing in this repository changes, and
  the constraint stays `^1.0`.

  Clarity's `ReleasePolicy.md` pre-tag items 8 and 9, done from this side. **No mirror sync was
  needed:** `RepoMap.md` and `CrossRepoContracts.md` are byte-identical between the two
  repositories' `origin/main`. 1.8.2 adds no files.

  **Item 4, verified against the published `v1.8.2` tag.** Packagist's web page and package
  API listed `v1.8.2` (dist `6ca5ed2`) within minutes of the tag, but its Composer metadata
  (`repo.packagist.org/p2`) had not been regenerated more than twenty minutes later and still
  ended at `1.8.1`. So a plain `create-project` resolved `1.8.1`. The fresh project was
  therefore pointed at the tag through a VCS repository on GitHub, not a path repository, and
  it locked `monad/clarity v1.8.2` at `6ca5ed2`, the same commit Packagist's dist names. `setup`,
  `migrate`, `checkout:install` and `schedule:install` produced the expected nine tables, and
  `php mitosis health` was green on SQLite.

  The changed code path was then driven for real, from the installed package's own `vendor/`:
  a Gemini structured-output call with `additionalProperties` returned a correctly decoded
  object on `gemini-3.5-flash-lite`. The first attempt failed in transport while Google was
  under load, and the retry succeeded. The MySQL half was not run, because 1.8.2 changes no
  database code.

- **The `monad/clarity` version this skeleton resolves to is now `1.8.1`** (was `1.8.0`). A
  patch with one fix: `Services\Migration` no longer declares a fresh anonymous class every time
  it loads a migration file, which made a process cycling `migrate` and `migrate:rollback` grow
  without bound. A one-shot CLI command was never meaningfully affected, and nothing in this
  repository changes. The constraint stays `^1.0`.

  Clarity's `ReleasePolicy.md` pre-tag items 8 and 9, done from this side. **No mirror sync was
  needed this time:** `RepoMap.md` and `CrossRepoContracts.md` are byte-identical between the two
  repositories' `origin/main`, and the staleness skim holds — 1.8.1 adds no files, so `src/` is
  still 123 files to 123 entries.

  **Verified against the published tag, not a path repository** (item 4): a fresh
  `composer create-project monad/skeleton` resolved `monad/clarity v1.8.1` from Packagist (dist
  `cf6645a`), and `setup`, `migrate`, `checkout:install` and `schedule:install` produced the
  expected nine tables with `php mitosis health` green on SQLite. The changed code path was then
  driven for real — `migrate:rollback` and a second `migrate` both succeeded, and health stayed
  green.

  **The MySQL half was then run too**, the first time since 1.7.1 recorded it: the same fresh
  project against MySQL 9.1.0, in a throwaway `monad_health_181` database. The same four commands
  produced the same nine tables, `php mitosis health` came back green, and `migrate:rollback`
  followed by `migrate` succeeded with health still green. The database was dropped afterwards.
  Item 4 is now fully verified on both backends for this release.

- **The `monad/clarity` version this skeleton resolves to is now `1.8.0`** (was `1.7.1`), and
  `RepoMap.md`'s mirror is re-synced. Clarity's `ReleasePolicy.md` pre-tag items 8 and 9, done
  from this side because Clarity is canonical for both documents. The constraint itself is
  unchanged at `^1.0`.

  The mirror picks up two things: Clarity's `LLMAdapters\AnthropicStructuredOutput`, which was
  the only byte-level drift, and **thirteen files that had never been in the tree at all** —
  found by item 8's other clause, the one asking for a skim for staleness rather than a byte
  comparison. Three whole directories were absent (`Services\LLM\`, `Services\Schema\`,
  `Middlewares\Authentication\`), along with the `Services\Mail` facade, two PSR exception
  classes and three `Console\` internals. Corrected canonically in Clarity (PR #18) and mirrored
  here; the tree now matches `src/` in both directions, 123 files to 123 entries.

  **Synced a second time**, for `resources/smoke/live-llm-smoke.php` and
  `ReleaseNotes_1.8.0.md`, which Clarity added to its own tree after the first sync. Two
  corrections landing in Clarity on the same day left the mirror stale twice in a row, and the
  second time was only caught because the comparison was finally made between what is on
  `origin/main` in each repository, rather than between local working trees. A working copy can
  be correct while the branch it came from is unmerged — which is exactly what had happened — so
  item 8 is a statement about the published documents, and checking anything else does not test
  it.

  Clarity 1.8.0 adds two optional constructor arguments to `LLMAdapters\Anthropic`
  (`structuredOutput`, `workspaceId`) and fixes `LLMAdapters\OpenAI`, which sent a parameter every
  current OpenAI model rejects and so could reach only legacy ones. Nothing in this repository
  calls the LLM service, so no application code changes.

  **Verified against the published tag, not a path repository** (item 4): a fresh
  `composer create-project monad/skeleton` resolved `monad/clarity v1.8.0` from Packagist, and
  `setup`, `migrate`, `checkout:install` and `schedule:install` produced the expected nine tables
  with `php mitosis health` green on SQLite. The MySQL half was **not** run — a server is
  reachable on this machine but its credentials were not available, so that half of the check
  1.7.1 recorded is outstanding (since closed against 1.8.1 — see the entry above). The dist
  archive was also confirmed to exclude `resources/`, `CLAUDE.md`, `.gitattributes` and
  `.gitignore` — the first time item 5 has been checked against a real published artifact rather
  than against the `.gitattributes` file alone.

## [1.2.0] - 2026-09-05

Checkout, wired. Clarity has shipped `Services\Checkout` since its own 1.2.0, but nothing in
this repository used it, so a project scaffolded from the skeleton had to write the gateway
callback endpoint itself before it could take a payment. It now ships one. `create-project`
also writes `.env` for the first time, rather than leaving it to a step in the README.

Additive throughout — new files, a new config, a new route, a new Composer script. Nothing
existing is narrowed or removed, and the `monad/clarity` constraint stays `^1.0`.

### Added
- **Checkout is wired.** `config/checkout.php` reads the credentials for the one gateway named
  in `CHECKOUT_GATEWAY` and builds its adapter, and `POST /webhooks/checkout`
  (`app/routes/api.php` → `App\Controllers\CheckoutCallbackController`) verifies the gateway's
  callbacks and applies them to `TransactionLedger`. Clarity has shipped `Services\Checkout`
  since 1.2.0; nothing in this repository used it, so a project scaffolded from the skeleton had
  to write the callback endpoint itself before it could take a payment.

  **The callback endpoint is the half that ships.** It is identical in every application, and
  without it a paid transaction sits at `Pending` in the ledger for ever — the redirect back from
  a checkout page reports where the customer went, not what the bank did. It answers 204 when the
  event applied or was a redelivery, 400 when the callback did not verify or was not a checkout
  event, and 404 when it named a transaction the ledger never opened, which asks the gateway to
  retry and is what resolves a race against the sale that records it.

  **Both Paddle event families are routed.** A notification destination delivers `transaction.*`
  and `subscription.*` to the same URL, and they belong to different ledgers — a subscription is
  born from a transaction (Clarity §2.3), so both streams arrive. With
  `CHECKOUT_GATEWAY=paddle_subscription` the endpoint routes on the event type's prefix, as
  Clarity's `parseSubscriptionCallback()` docblock prescribes, and joins the two references when
  the paying transaction carries the subscription it created. Routing reads `event_type` from an
  unverified body, which grants nothing: both parsers verify over the raw bytes as their first
  act, so a forged body has only chosen which door refuses it.

  **`createCheckout()` deliberately does not ship.** What is sold, at what price, with which
  success and cancel URLs is product behaviour, and §5.2 forbids inventing it. The README shows
  the call; the application makes it.

  **The endpoint carries no middleware, and each omission is load-bearing.** A gateway holds no
  CSRF token and no session, so `Csrf` and `Authentication` would reject every genuine callback;
  `Jsonify` would parse the body, and a signature is computed over the bytes as sent, so a body
  decoded and re-encoded fails verification even when genuine. The controller's docblock says so
  in full, because the missing CSRF is exactly what a future reader will try to "fix".

  **`CHECKOUT_GATEWAY` distinguishes `paddle_checkout` from `paddle_subscription`** rather than
  offering a single `paddle`. Paddle's `past_due` maps to Pending for a subscription and Failed
  for a one-time payment (Clarity `ReleaseNotes_1.4.0.md` §2.6), so the name decides what a live
  callback is taken to mean. An application selling both through one Paddle account needs two
  adapters and must route deliveries by event type; that is an application decision, and the
  config file says so rather than guessing.

  `config/checkout.php` follows `config/llm.php` in centralising credentials rather than
  `config/mail.php` in composing a service: there is no pool here to compose. It does construct
  the one adapter the callback endpoint cannot work without, and exposes `credentials` so a
  second adapter — an inline-priced subscription, whose billing cycle this file has no way to
  know — can be built at the call site without re-reading the environment behind its back.

  The four checkout tables still come from `php mitosis checkout:install`, not from `setup` or
  `DDL.sql`. Payments are opt-in and the tables are not a setup-owned compatibility surface
  (Clarity `CrossRepoContracts.md` §8), so this repository's §7 schema rules do not reach them.

- **`create-project` now writes `.env` itself**, from `.env_example` and with a freshly
  generated `APP_SECRET` — `scripts/setup-env.php`, wired to Composer's
  `post-create-project-cmd` and the counterpart to `scripts/copy-assets.js` on the npm side.
  Previously the README told the developer to `cp .env_example .env` by hand, so a new project's
  environment was only as complete as that step.

  **The secret is generated rather than left blank, and that is the reason this is a script
  rather than a one-line `copy()` in composer.json.** A blank `APP_SECRET` raises nothing:
  `App\Middlewares\Csrf` hands it to Clarity's `HMAC::sign()`, which signs perfectly happily
  with an empty key. Copying the template alone would have moved a fresh project from "will not
  run, no .env" to "runs, and issues CSRF and session tokens anyone can forge" — a failure
  indistinguishable from success, which is the worst kind for a scaffold to ship.

  It never overwrites an existing `.env`, writes the file `0600` because it holds credentials,
  and never fails the installation: a scaffold that aborts leaves a half-installed project, so
  it reports what did not happen and names the command to run by hand.

- **`.env_example` gains the checkout block** — `CHECKOUT_GATEWAY`, the Stripe and Paddle
  credential pairs, and Paddle's base URI, checkout-page, tax-category and catalogue-price keys.

### Changed
- **`config/mail.php` now builds a real mailer.** It previously defined a `MAILER` constant
  (`provider`/`api_key`/`sender_*`) that nothing read — Clarity had no Mail service when it was
  written, and `ReleaseNotes_1.6.0.md` §2.1 called the file exactly that, "a dangling
  `config/mail.php`". Clarity 1.6.0 shipped `Services\Mail`, so the file now returns one:
  a single adapter, or a `MailerPool` of several tried in priority order.

  **`MAIL_MAILERS` is the whole of the multi-mailer decision.** One name returns that adapter;
  a comma-separated list returns a pool in that order. There is no separate "enable failover"
  flag, because the object the file returns already says (Clarity §2.6) — and both shapes have
  the type `Services\Mail`, so application code is identical either way.

  This departs from `config/llm.php`, which centralises credentials and leaves construction to
  the call site, and the departure is the point rather than an oversight: llm.php's own
  docblock explains its shape by noting there is no single application-wide LLM instance to
  hand to a facade. A failover pool is precisely such an instance, and a composition has to be
  composed somewhere.

  Amazon SES is deliberately not built here — `MailAdapters\AmazonSes` takes an
  `Aws\SesV2Client`-shaped object rather than a credential, so it belongs wherever the AWS
  client is.

  Nothing referenced the old `MAILER` constant anywhere in this repository, so no application
  code changes behaviour. Projects already created from an earlier skeleton are unaffected;
  this changes what a *new* one is scaffolded with.

- **`.env_example`'s mailer block** replaces the four `MAILER_*` keys with `MAIL_MAILERS`,
  per-provider credentials, and the SMTP settings. Its comment previously read "Clarity ships
  no Mail service", which stopped being true at 1.6.0.

## [1.1.5] - 2026-08-31

Documentation and scaffolding for Clarity 1.5.0's Scheduler. No application code runs
differently, and the `monad/clarity` constraint stays `^1.0` — it resolves to
1.5.0, now that Clarity has tagged it, and `CrossRepoContracts.md` §1 states `^1.0` as the
contract, so narrowing it here would itself be a divergence from the canonical copy.

### Added
- `app/routes/cli.php` — previously an empty file, now carries a commented-out scaffold of
  the two things that belong in it: `Console::register()` for custom commands, and
  `Scheduler::job()` for scheduled work. Nothing is uncommented, deliberately: the console
  kernel loads this file before *every* `mitosis` dispatch and `Scheduler::job()` throws at
  registration, so a live example with any defect would break every command rather than
  just `schedule:run`. Without this a scaffolded application never mentions the Scheduler
  and nobody discovers it. `app/routes/api.php` is left empty as it was.
- `README.md` — a "Scheduled jobs" section: the single crontab line
  (`* * * * * cd /path/to/app && php mitosis schedule:run`), the install → register →
  crontab adoption order, and the fact that the line is safe on every node of a cluster
  because each due job is claimed cluster-wide before it runs. Documented without
  `> /dev/null 2>&1`: an uneventful tick prints nothing and exits 0, so silence is the
  healthy signal and the redirect would discard the failures along with the quiet. Also
  records that expressions are read on `.env`'s `TIMEZONE` — what `config/bootstrap.php`
  passes to `date_default_timezone_set()` — which is not necessarily the timezone the
  system cron itself runs in.
- `README.md` — `schedule:install` and `schedule:run` join the `mitosis` command reference,
  annotated with the version that introduces them, since `^1.0` also resolves to releases
  that do not have them. `schedule:list` joins them now that
  `src/Console/ScheduleList.php` exists in Clarity's tree — it was held back while it did
  not, because the `mitosis` reference is operating instructions and a developer copying a
  line from it must get a command that runs. It also earns a step in the adoption order:
  read-only and always exit 0, it is the safe way to confirm what the cluster thinks it is
  scheduled to do.

### Changed
- `resources/docs/CrossRepoContracts.md` and `resources/docs/RepoMap.md` — synced from the
  canonical copies in `monad/clarity` at 1.5.0, per `CrossRepoContracts.md` §10 and
  `ReleasePolicy.md` checklist item 8. Both were byte-identical to Clarity's beforehand, so
  nothing skeleton-specific was overwritten; the `CANONICAL COPY` header each carries is
  Clarity's own text, not mirror-specific framing. The substantive changes: §3's stable
  command list grows to nineteen with `schedule:install`, `schedule:list` and
  `schedule:run`, and gains a bullet recording that `schedule:run`'s name is load-bearing
  in a way the others' are not — it is written into a server's crontab and outlives any
  deploy, so renaming it would break applications silently rather than at the next
  `mitosis` invocation. `RepoMap.md` gains `Services/Scheduler.php`, the five-file
  `Services/Scheduler/` subtree, the three `Console/Schedule*.php` commands, and
  `ReleaseNotes_1.5.0.md`.

### Fixed
- `README.md`'s **Status** line said `1.1.1` and claimed `monad/clarity ^1.0` resolves to
  `1.0.1` — the skeleton three releases behind its own CHANGELOG, and Clarity four behind
  its latest tag. Now `1.1.4` and `1.5.0`, with each repository's `CHANGELOG.md` named as
  the authoritative record so a reader has a correct answer even when the line next lags.
  Clarity's `ReleasePolicy.md` publication checklist gains an item covering both READMEs;
  the line went stale because nothing on that checklist asked for it.
- `README.md` said Checkout creates "three checkout tables". It has created four since
  Clarity 1.4.0 added `checkout_subscriptions`; `CrossRepoContracts.md` §8 has named four
  since the 1.4.0 mirror sync.

## [1.1.4] - 2026-08-28

Documentation only — no application code changed, and the `monad/clarity` constraint stays
`^1.0`. Clarity 1.2.0 added Checkout, but the skeleton uses none of it, so pinning `^1.2`
would force an upgrade nothing here needs.

### Changed
- `README.md` — the `mitosis` command reference now lists `checkout:install`, added in
  Clarity 1.2.0. Annotated with the version that introduces it, since `^1.0` also resolves
  to releases that do not have the command, and noted that it is deliberately separate from
  `setup`: payments are opt-in, so an application that takes none never creates the three
  checkout tables.
- `resources/docs/CrossRepoContracts.md` and `resources/docs/RepoMap.md` — synced from the
  canonical copies in `monad/clarity` at 1.2.0, per `CrossRepoContracts.md` §10 and the
  equivalent procedure `RepoMap.md` states for itself. Clarity is canonical for both. The
  substantive changes there: the Checkout deferral is lifted, `checkout:install` joins the
  stable command names in §3, and §8 records that the setup-owned table set is *unchanged* —
  the checkout tables are deliberately not part of that compatibility surface. Both files
  were byte-identical to Clarity's at v1.1.0 beforehand, so nothing skeleton-specific was
  overwritten.

## [1.1.3] - 2026-08-22

### Removed
- `typescript`, `@types/jquery`, and `@types/node` `devDependencies` — dead weight.
  Nothing in the repo has ever had a `.ts`/`.tsx` file or a `tsconfig.json`, so nothing
  compiled against them or consumed the type declarations. Verified with a clean
  `rm -rf node_modules package-lock.json && npm install`: `npm ls typescript @types/node
  @types/jquery` now resolves to nothing, and the Tailwind/asset build is unaffected.

## [1.1.2] - 2026-08-22

### Fixed
- `npm install` printed an `npm warn allow-scripts` notice for `esbuild` and
  `@parcel/watcher` — a new default in npm 11.17 that blocks unapproved dependency install
  scripts. `esbuild` was an unused `devDependency`: nothing in the repo imported it, and
  `npm ls esbuild` showed no other package depending on it either, so it's removed outright
  rather than approved. `@parcel/watcher` is a genuine transitive dependency of
  `@tailwindcss/cli`, needed for `npm run watch:css`; its install script is now approved via
  an `allowScripts` entry in `package.json`, deliberately left unpinned. npm's default
  (`--allow-scripts-pin`) writes `pkg@version`, which goes stale — bringing the warning back
  — the moment `@parcel/watcher`'s lockfile-resolved version moves, since it sits under a
  caret range this project doesn't control. Verified with a clean `rm -rf node_modules
  package-lock.json && npm install`: zero allow-scripts warnings, `postinstall` still builds
  `public/assets/css/styles.css` and copies all vendored JS/font assets, and `npm run
  watch:css` still starts.

## [1.1.1] - 2026-08-10

### Documentation
- Re-synced `resources/docs/CrossRepoContracts.md` and `RepoMap.md` from Clarity's
  canonical copies. `CrossRepoContracts.md` §4 corrected a stale `app/middlewares/`
  (lowercase) to the actual, PSR-4-correct `app/Middlewares/` — the rest of that document,
  `RepoMap.md`'s own tree, and this repository itself already agreed on the capitalised
  form. `RepoMap.md`'s tree gained `public/assets/fonts/`, added by `1.1.0`'s landing-page
  redesign but not previously documented, and corrected `app/api` to `Api` — capitalised
  and commented (`namespace App\Api;` — PSR-4) to match its `Controllers`/`Models`/
  `Middlewares`/`Services` siblings. Renamed the stray, empty, git-untracked local
  `app/api` directory to `app/Api` to match; no `App\Api` classes exist yet. `RepoMap.md`'s
  Clarity tree also had `MetaTag.php` listed under `src/Services/`; corrected to
  `src/Middlewares/` — where it has actually lived since being relocated and renamed from
  `Services\SeoService`, per Clarity's own `API_Contracts.md` and `CHANGELOG.md`. Both
  files are byte-identical to Clarity's again.
- Audited the rest of `resources/docs/` — `API_Contracts.md`, `Architecture.md`, `DDL.sql`,
  `DeploymentTopology.md`, `DesignTokens.md`, `PermissionsMatrix.md`, `PRD.md`,
  `ReleasePolicy.md`, `TestingStrategy.md`, `UIUXRules.md` — the same way as Clarity's, with
  one adjustment: unlike Clarity's docs, these are largely generic starter templates for
  whatever application gets built from this skeleton, not records of the skeleton's own
  build, so most bracketed `[placeholder]` content is correctly unfilled scaffolding, not a
  bug to fix. Four things were real drift, not placeholders:
  - `DesignTokens.md` presented itself as the definitive "Source of Truth ... Claude must
    use these tokens instead of inventing" — but its colour palette (`--color-primary`,
    `--color-background`, generic slate/blue values), font stack (`[Font stack]`), radius,
    and spacing tokens matched nothing in the actual shipped
    `app/client/src/css/styles.css`, which defines a completely different, real token
    system (`--surface`/`--ink`/`--signal-ok`/etc., Fraunces/IBM Plex Sans/IBM Plex Mono)
    from the `1.1.0` landing-page redesign — this doc was simply never touched when that
    redesign shipped. Rewrote the colour and typography sections to the real values, and
    was honest that no custom radius/spacing/shadow tokens exist at all — those views use
    Tailwind's defaults directly.
  - `DDL.sql` describes itself as "Database Source of Truth" and says "Claude must not
    invent tables or columns not defined in this file" — but didn't document `users`, the
    one real table this skeleton actually ships
    (`database/migrations/20260101000000_create_users_table.php`). Added it, sourced
    directly from the migration's `Blueprint` definition rather than re-typed by hand.
  - `Architecture.md` §3's directory-structure example didn't match reality in either
    content or convention — `app/server/controllers/` nesting that has never existed,
    routes as subdirectories rather than the three real `.php` files, lowercase dirs where
    the real ones are capitalised for PSR-4. Replaced with the actual current tree
    (matching `RepoMap.md`, the canonical source for the full version of the same
    information).
  - `TestingStrategy.md` referenced `docs/DDL.sql` twice — there is no top-level `docs/`
    directory in this repository; every other document in this same folder correctly says
    `resources/docs/DDL.sql`. Fixed both instances.

## [1.1.0] - 2026-08-09

### Changed
- Redesigned the default application shell to match `monad.gaiaco.io`'s own design
  system (ported from the `www` repository's `app/client/src/css/styles.css`) instead of
  a generic Tailwind starter look. `app/client/src/css/styles.css` now defines the same
  color tokens (light by default, dark via `prefers-color-scheme` — see Simplified below),
  the same three self-hosted typefaces (Fraunces for headings, IBM Plex Sans for body, IBM
  Plex Mono for code — no font CDN request), and a Tailwind `@theme` bridge exposing them
  as `bg-surface`/`text-ink`/`border-border`/etc. utility classes. `package.json` gained
  `@fontsource/{fraunces,ibm-plex-mono,ibm-plex-sans}`; `scripts/copy-assets.js` copies
  the specific woff2 files used into `public/assets/fonts/`, mirroring the `www` repo's
  already-established pattern for this.

  Simplified from the marketing site's version in one respect: light-by-default with a
  `prefers-color-scheme` dark override, no manual light/dark/auto toggle. A toggle needs a
  cookie-backed preference service and a pre-paint script to avoid a flash of the wrong
  theme (see `www`'s `App\Services\Theme` and `Layouts/main.php` for that pattern); wiring
  it up is real, app-specific work this starting point deliberately leaves out
  ("necessitate only the necessary" — `CLAUDE.md`).

  `app/views/Layouts/main.php`'s header was rebuilt around this: a `monad` wordmark
  (previously `<monad />` in red, unrelated to the real site's branding), links to the
  `/users` example and to `DOCS_URL` (new `.env` key, defaults to this repo's GitHub page
  — the marketing site's real domain is not yet live; see Fixed), and a GitHub icon link.
  Also removed: a `<script src="/assets/js/jquery.min.js">` tag with nothing on the page
  that used it, and a mobile hamburger toggle wired to Preline JS that was never loaded on
  the page at all — dead weight and a non-functional control, not scaffolding. The new
  header has no JavaScript dependency; it's a plain responsive flex layout.

  `app/views/Home/index.php` no longer restates static "necessitate only the necessary"
  copy as the entire page. It now renders a live status panel — PHP version, environment
  mode, database connectivity and driver, migration status — sourced from a new
  `App\Services\AppStatus` (the same checks `Monad\Clarity\Console\Health` runs, reshaped
  for display) via a new `App\Controllers\HomeController`, replacing the inline closure
  route. A fresh install now answers "did this actually wire up?" by looking at the page.
  Below that, a "what to touch next" list points at `app/routes/web.php`, `CLAUDE.md`, and
  the example Users flow. `app/views/Users/index.php` and `Users/create.php` were restyled
  to the same tokens — both are one click from the redesigned home page, so leaving them
  on the old hardcoded slate/blue palette would have looked like two different, unfinished
  apps stitched together.

### Added
- `App\Services\PasswordPolicy` — a real, tested password validation service, demonstrating
  the case a Service class is for: logic with actual branches, not a pass-through
  `UserModel::create()` didn't need wrapping. Deliberately does not require forced
  complexity (a digit, a symbol, mixed case) — NIST 800-63B recommends against those rules,
  since they push users toward predictable substitutions without meaningfully raising
  guessing resistance. Instead: a minimum length (10), a maximum length (256, so a
  megabyte-sized "password" is rejected before it reaches Argon2id rather than burning CPU
  hashing it), a small illustrative common-password blocklist, and a check that the
  password isn't just the user's own email address. The blocklist is explicitly
  documented as a starting point, not a real breach corpus — a production app should
  check against something like the Have I Been Pwned Pwned Passwords range API instead.
- `App\Services\Registration` and `App\Services\RegistrationException` — orchestrates
  email format/uniqueness validation, `PasswordPolicy`, `UserModel::create()`, and
  dispatches `Monad\Clarity\Services\Event::USER_REGISTERED` (a constant that already
  existed in Clarity, reserved for exactly this) on success. Every violation is collected
  and thrown together in one `RegistrationException`, not the first one found — a form
  that reports one problem per resubmit is a worse experience than being told everything
  at once. `App\Controllers\UserController::store()` now delegates to this instead of
  inlining the checks; `app/views/Users/create.php` renders the resulting `list<string>`
  of errors instead of a single `?string`.

### Fixed
- `app/views/Errors/404.php` never set `$layout`, so `Route::fallback()`'s response — the
  actual 404 a visitor sees — rendered as a bare HTML fragment with no `<head>`, no
  stylesheet link, and therefore no styling whatsoever, regardless of what `.php`
  contained. `WebRoutesTest`'s `testUnknownRouteFallsBackToTheStyled404` only asserted the
  string `'404'` appeared in the body, which a plain-text fragment satisfies just as well
  as a styled page — so this was never caught. It now opts into `Layouts/main` like every
  other view.
- Investigated pointing "Documentation" at the real `monad.gaiaco.io` production domain
  (found in the `www` repository's own deployment docs). Not done: that repo's own deploy
  checklist (`DeployRunbook.md`) shows the site is not live yet, so hardcoding an unverified
  domain into a public starter kit risked a broken/parked-domain link for every
  `create-project` user. `DOCS_URL` is a new `.env` key instead, defaulting to this
  repository's GitHub page, so it can be pointed at the real site with no code change once
  one exists.

## [1.0.4] - 2026-08-09

### Fixed
- A new application rendered completely unstyled, and its every page requested a
  JavaScript file that returned 404. Found by actually opening the home page in a browser
  rather than asserting on the response body — the page returned `200 OK` with correct,
  complete markup the whole time, which is why the test suite and every `curl` check
  passed. Two separate causes, both in how built assets were handled:
  - `public/assets/css/styles.css` was committed to the repository and had last been
    written by `fd697cd`, the baseline commit of the pre-existing working tree. The layout
    that consumes it was rewritten afterwards, in `48934b8`, and the stylesheet was never
    rebuilt. Tailwind emits only the utility classes it finds while scanning templates, so
    the committed build contained none of the classes the rewritten views introduced —
    `bg-slate-700`, `max-w-340`, `hover:text-slate-300` and `bg-white/10` were all absent.
    The result was a valid, non-empty 45 KB stylesheet that simply did not style the
    markup it shipped alongside. Rebuilding produces a *smaller* file (32 KB): the old one
    was carrying utilities for markup that no longer exists while missing the ones in use.
  - `public/assets/js/` was never committed at all, while
    `app/views/Layouts/main.php` loads `/assets/js/jquery.min.js` on every page. That file
    is vendored from `node_modules` by `scripts/copy-assets.js`, so it existed only after
    an `npm install` that the README never asked anyone to run.

### Changed
- Built assets are no longer tracked in git. `public/assets/css/` and `public/assets/js/`
  are now ignored, and `public/assets/css/styles.css` has been removed from the index.
  Tracking one built file but not the other is what allowed the two failures above to
  differ in kind while sharing a root cause, and a committed build has no mechanism to
  notice that the templates it was generated from have changed. Sources remain tracked in
  `app/client/src/`; the artifacts are reproduced by `npm install`. `public/` now ships
  only `index.php`, `router.php`, `llms.txt` and `sitemap.xml`.
- `package-lock.json` is now committed, so the asset build is reproducible rather than
  resolving fresh dependency versions on every install.
- `/storage/database.sqlite` is now ignored. `config/database.php` defaults `DB_DATABASE`
  to that path when `DB_DRIVER=sqlite`, so anyone taking the documented SQLite option was
  left with an untracked database file in `git status`.

### Documentation
- `README.md`'s Installation section now includes `npm install`, without which no
  application renders correctly. Requirements previously described Node.js as being "for
  the Tailwind/asset build only — not required at runtime", which reads as optional; it is
  required once at install time, and the entry now says so. Added a short explanation of
  what `build:css` and `build:assets` each produce and why a stale stylesheet fails
  silently — the failure mode is an unstyled page, never an error — plus a pointer to
  `npm run build:css` / `watch:css` when adding classes a previous build never saw.

## [1.0.3] - 2026-08-09

### Documentation
- Followed `monad/clarity`'s retirement of the CalVer milestone naming convention in favour
  of semver. Releases were previously identified two ways at once — a semver package
  version and a parallel CalVer milestone name (`26.07`) used for release identity and
  document filenames — and the milestone name is now retired, anchored on the equivalence
  **`26.07` shipped as `monad/clarity 1.0.0`**. This repository's own version line is
  independent of Clarity's and is unaffected. The canonical policy lives in Clarity's
  `resources/docs/ReleasePolicy.md` § Release naming; this repository's `ReleasePolicy.md`
  is a different document (git, deployment and rollback rules) and carries no versioning
  content, so it needed no change.
- Updated the three references to Clarity's two renamed specification documents:
  `resources/docs/RepoMap.md`'s tree of the Clarity repository now lists
  `GapAnalysis_BuildPlan_1.0.0.md` and `ReleaseNotes_1.0.0.md`, and
  `resources/docs/CrossRepoContracts.md` §9 now cites `ReleaseNotes_1.0.0.md`.
- Re-synced `resources/docs/CrossRepoContracts.md` from Clarity's canonical copy, per that
  document's §10 and `ReleasePolicy.md` § Repository authority. The mirror had drifted by
  exactly one line (the specification filename above) and is now byte-identical, satisfying
  item 7 of Clarity's Packagist publication checklist.
- Historical prose is deliberately preserved rather than rewritten, matching the approach
  taken in Clarity: only references that would otherwise dangle were updated. The 1.0.0
  entry below still reads "Initial 26.07 release" and still describes Clarity's "finalized
  26.07 API", as written at the time.

## [1.0.2] - 2026-07-26

### Removed
- `public/.htaccess` — Apache-only config, unused with this project's documented Nginx
  topology. Inherited from the baseline pre-existing working tree; also carried a
  hardcoded `qsrbrands.com` CSP `img-src` entry left over from a prior project.

## [1.0.1] - 2026-07-24

### Fixed
- `composer.json` still shipped the local-dev-only `"repositories": [{"type": "path",
  "url": "../Clarity"}]` entry in the tagged v1.0.0 release — harmless for local
  development (where `../Clarity` exists as a sibling checkout) but fatal for a real
  `composer create-project monad/skeleton` from Packagist: Composer evaluates every
  listed repository regardless of whether it's actually needed to satisfy a constraint,
  and `../Clarity` doesn't exist relative to a freshly created project directory
  anywhere else. Caught by the first real `composer create-project` from Packagist
  (`PathRepository.php:163 — The 'url' supplied for the path (../Clarity) repository
  does not exist`). Removed entirely — now that both packages are on Packagist,
  `monad/clarity: ^1.0` resolves directly with no repository override needed.
- CI simplified to match: no longer checks out `gaia/monad-clarity` as a sibling
  directory or loosens `minimum-stability` for it — both were only ever a bridge for
  local/CI development before Packagist submission, and are obsolete now that a plain
  `composer install` resolves the real published package, exactly like any real
  consumer's install.

Verified against the actual Packagist packages, not local paths: a clean
`composer install` in a fresh checkout installs `monad/clarity (v1.0.0)` directly from
Packagist, and `php mitosis setup && php mitosis migrate && php mitosis health` all pass
against it (29 tests, 53 assertions, still green).

## [1.0.0] - 2026-07-24

Initial 26.07 release, following `monad/clarity 1.0.0`. `composer.json` pins
`monad/clarity: ^1.0`. CI's sibling Clarity checkout still resolves this via a CI-only,
uncommitted `minimum-stability: dev` override until Clarity is on Packagist with a real
stable release — see the comment in `.github/workflows/ci.yml`.

**Package renamed from `gaia/monad-skeleton` to `monad/skeleton`** (and its dependency
from `gaia/monad-clarity` to `monad/clarity`) before this tag was pushed — the `gaia`
vendor name was already claimed on Packagist. No functional change.

### Added
- GitHub Actions CI: checks out `monad/clarity` as a sibling directory (matching the
  local path repository, since Clarity isn't on Packagist yet), matrix over PHP 8.2/8.3,
  validate/install/lint/test.
- Automated test coverage: each of the 7 `App\Middlewares\*` stubs tested directly
  (`Csrf`'s adversarial cases — missing token, mismatched Origin — included, not just
  happy-path), plus a full route-level integration suite exercising the real
  `app/routes/web.php` through `Route::dispatch()` (Home, users listing/create, a
  CSRF-protected create-then-redirect round trip, rejected-without-token, duplicate-email
  validation, the 404 fallback).
- README, LICENSE (MIT, matching Clarity's).

### Changed
- Rewrote `app/`, `config/`, `public/`, `mitosis`, `composer.json` to match Clarity's
  finalized 26.07 API — the pre-existing code (`Gaia\Herodo\*` namespace, `CsrfService`,
  instance-based `Session`/`Request`, a hand-rolled autoloader) predated Clarity being an
  installable Composer package entirely. Thin entry points per `CrossRepoContracts.md` §2;
  `app/Middlewares/{Csrf,RateLimiter,CORS,Jsonify,Logger,Authentication,RBAC}` per §5;
  example `UserController`/`UserModel`/views rewritten against the current DB/View/
  Request/Response API, with a real `users` table migration backing
  `Authentication`/`RBAC`'s resolver closures.

### Fixed
- A latent PSR-4 case-sensitivity bug: `app/middlewares`, `app/controllers`, `app/models`
  were lowercase while their namespaces (`App\Middlewares`, `App\Controllers`,
  `App\Models`) are capitalised — worked by coincidence on this filesystem's
  case-insensitivity, would have broken autoloading on Linux/CI. Corrected to match.
- `Mediator::configure()` was only ever passed `debug:`, never a `Logger` instance —
  error handling worked but nothing was actually being logged.
- Scrubbed a real-looking `DB_PASSWORD` default from `.env_example`.
- The `mitosis` CLI stub itself still referenced `Gaia\Clarity\Services\Console` after
  the rename below — a critical miss, since that class no longer exists, and the
  mechanical rename script's file-extension globs never matched an extensionless file.
  Caught by a deliberate extension-agnostic sweep of the whole tree rather than trusting
  the `.php`/`.md`/`.json`/`.yml` glob alone.
