<div align="center">

# Fenster & Türen-Welt

**The website of [ft-welt.de](https://ft-welt.de) — windows, doors, planning and installation in Berlin.**

A lean Symfony application with file-based pages, a spam-hardened contact form and a TypeScript/Sass frontend.

[![PHP](https://img.shields.io/badge/PHP-%E2%89%A5%208.4-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Symfony](https://img.shields.io/badge/Symfony-8.0-000000?logo=symfony&logoColor=white)](https://symfony.com/)
[![Doctrine ORM](https://img.shields.io/badge/Doctrine%20ORM-3-FC6A31)](https://www.doctrine-project.org/)
[![TypeScript](https://img.shields.io/badge/TypeScript-5-3178C6?logo=typescript&logoColor=white)](https://www.typescriptlang.org/)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)](https://getbootstrap.com/)
[![Webpack Encore](https://img.shields.io/badge/Webpack%20Encore-5-8DD6F9?logo=webpack&logoColor=black)](https://symfony.com/doc/current/frontend.html)
[![PHPUnit](https://img.shields.io/badge/tests-PHPUnit%2012-3C9CD7)](https://phpunit.de/)
[![PHPStan](https://img.shields.io/badge/PHPStan-level%204-4F5B93)](https://phpstan.org/)
[![License: MIT](https://img.shields.io/badge/license-MIT-green)](license)

[Quick start](#-quick-start) · [Features](#-features) · [Contact form](#-contact-form--spam-protection) · [Console commands](#-console-commands) · [Deployment](#-deployment)

<img src="docs/screenshot-home.jpg" alt="Homepage of Fenster & Türen-Welt" width="820" />

</div>

---

## ✨ Features

- **File-based pages** — every page is a Twig template in `templates/pages/`; a Markdown file in `content/` works as a fallback. No CMS, no admin area.
- **One place for page metadata** — titles, descriptions, navigation order, canonical URLs and Open Graph data live in [`content/_pages.php`](content/_pages.php).
- **Contact form without CAPTCHA** — submitted as JSON, validated on the server, stored in the database and mailed to the owner (HTML and plain text).
- **Layered spam protection** — honeypot fields, a signed time check and an invisible proof-of-work. Suspicious messages are quarantined, never silently lost.
- **Console tools** — read delivered requests and the spam quarantine straight from the terminal.
- **Typed frontend** — TypeScript, Sass and Bootstrap 5, bundled with Webpack Encore; Stimulus and Turbo are available.
- **Quality gates** — PHPUnit, PHPStan, PHP-CS-Fixer, the TypeScript compiler, Stylelint, Prettier and Twig lint, bundled in a single [`pipeline.sh`](pipeline.sh).

## 🧱 Tech stack

| Layer    | Technology                                                                          |
| -------- | ----------------------------------------------------------------------------------- |
| Backend  | PHP ≥ 8.4, Symfony 8.0, Twig 3, Symfony Mailer, Symfony Lock                        |
| Data     | Doctrine ORM 3, DBAL 4, Doctrine Migrations — SQLite locally, MariaDB in production |
| Frontend | TypeScript 5, Sass, Bootstrap 5.3, Font Awesome 7, Stimulus 3, Turbo 8              |
| Build    | Webpack Encore 5, Yarn (classic lockfile)                                           |
| Quality  | PHPUnit 12, PHPStan 2 (level 4), PHP-CS-Fixer, ESLint, Stylelint, Prettier          |

## 🚀 Quick start

### Prerequisites

- PHP 8.4 or newer with `ctype`, `iconv` and `pdo_sqlite` (or `pdo_mysql`)
- [Composer](https://getcomposer.org/) 2
- Node.js 20 or newer and Yarn 1 (the lockfile is in the classic format)
- Optional: Docker with Compose v2 for MariaDB, Mailpit and the database tools

### Install and run

```bash
git clone git@github.com:net-idea/ft-welt.git
cd ft-welt

cp .env.dist .env          # then set APP_SECRET and the mail settings
composer install
yarn install
yarn dev                   # build assets once (use `yarn watch` while developing)

php bin/console doctrine:migrations:migrate
php -S 127.0.0.1:8000 -t public
```

Open <http://127.0.0.1:8000>. Out of the box the app uses a SQLite database in `var/`.

> [!IMPORTANT]
> The contact form sends real e-mails with whatever `MAILER_DSN` resolves to. For local work, point it at Mailpit (`smtp://localhost:1025`) or switch it off with `null://null`.

### Guided setup

[`develop.sh`](develop.sh) does the steps above for you and asks which environment you want:

```bash
./develop.sh        # add -d to run the Docker stack detached
```

| Choice | What it starts                                                                                |
| ------ | --------------------------------------------------------------------------------------------- |
| `1`    | Host PHP and Yarn, MariaDB in Docker, Encore dev server on port 8080, PHP server on port 8000 |
| `2`    | The full Docker Compose stack (see [Docker](#-docker))                                        |

## ⚙️ Configuration

All settings are environment variables. [`.env.dist`](.env.dist) is the committed template; `.env` and `.env.local` stay out of Git.

| Variable                                                                                                        | Purpose                                                        |
| --------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------- |
| `APP_ENV`, `APP_SECRET`                                                                                         | Symfony environment and secret (also signs the spam challenge) |
| `DATABASE_URL`                                                                                                  | Doctrine connection; defaults to SQLite in `var/`              |
| `DB`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`                                                 | Database parts used by the Docker stack                        |
| `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_ENCRYPTION`, `MAIL_USER`, `MAIL_PASSWORD`                        | SMTP parts, combined into `MAILER_DSN`                         |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`                                                                           | Sender of all outgoing mails                                   |
| `MAIL_TO_ADDRESS`, `MAIL_TO_NAME`                                                                               | Recipient of contact requests                                  |
| `LOCK_DSN`                                                                                                      | Symfony Lock store (`flock` by default)                        |
| `APP_NAME`, `NGINX_PORT`, `NODE_PORT`, `ADMINER_PORT`, `PHPMYADMIN_PORT`, `MAILER_SMTP_PORT`, `MAILER_WEB_PORT` | Container prefix and ports of the Docker stack                 |

## 📄 Pages and content

Routing is deliberately small: `/` and `/{slug}` are handled by [`ContentController`](src/Controller/ContentController.php), which looks for

1. `templates/pages/{slug}.html.twig`, then
2. `content/{slug}.md` (rendered with Parsedown),

and answers with a 404 otherwise. The contact page has its own controller.

To add a page, create the template and register it in [`content/_pages.php`](content/_pages.php):

```php
'referenzen' => [
    'title'       => 'Referenzen',
    'description' => 'Ausgewählte Projekte von Fenster & Türen-Welt.',
    'nav'         => true,
    'nav_label'   => 'Referenzen',
    'nav_order'   => 45,
    'canonical'   => '/referenzen',
    'robots'      => 'index,follow',
],
```

Entries with `nav => true` appear in the main navigation, sorted by `nav_order`.

## 📨 Contact form & spam protection

The form on `/kontakt` posts JSON to `POST /api/contact`. There is no CAPTCHA and no third-party service; visitors never see any of the checks.

```mermaid
flowchart TD
    A[Visitor opens /kontakt] --> B[Server renders the form<br/>with a signed challenge]
    B --> C[Browser solves the proof-of-work<br/>in the background]
    C --> D[POST /api/contact]
    D --> E{Session rate limit}
    E -- too many --> F[429]
    E -- ok --> G{Form valid?<br/>CSRF, fields}
    G -- no --> H[422 with field errors]
    G -- yes --> I{Honeypot empty and<br/>challenge solved?}
    I -- yes --> J[Stored and mailed to the owner]
    I -- no --> K[Stored in quarantine,<br/>no mail]
    J --> L[Success message]
    K --> L
```

| Layer         | How it works                                                                                                         |
| ------------- | -------------------------------------------------------------------------------------------------------------------- |
| Honeypot      | Two decoy fields that look like regular inputs in the markup and are hidden by the stylesheet only                   |
| Time check    | The challenge carries an HMAC-signed timestamp; submissions faster than 3 seconds or older than 24 hours are suspect |
| Proof-of-work | The browser finds a counter so that `sha256(challenge.counter)` starts with 14 zero bits; each challenge works once  |
| Rate limit    | Per session: one submission every 30 seconds, at most 10 per hour                                                    |
| Quarantine    | Suspected spam is stored with the failed checks and not mailed; the sender gets the regular success message          |

The reasons stored with a quarantined submission:

| Reason              | Meaning                                              |
| ------------------- | ---------------------------------------------------- |
| `honeypot`          | A decoy field was filled in                          |
| `too_fast`          | Sent less than 3 seconds after the form was rendered |
| `pow_missing`       | No proof-of-work solution (JavaScript did not run)   |
| `pow_invalid`       | Wrong proof-of-work solution                         |
| `challenge_missing` | The challenge field was not sent at all              |
| `challenge_invalid` | Malformed or tampered challenge                      |
| `challenge_expired` | Challenge older than 24 hours                        |
| `challenge_reused`  | Challenge was already used for another submission    |

The server side lives in [`FormChallengeService`](src/Service/FormChallengeService.php) and [`FormContactService`](src/Service/FormContactService.php), the browser side in [`proof-of-work.ts`](assets/scripts/proof-of-work.ts).

## 🖥 Console commands

```bash
# Requests that were delivered
php bin/console app:contact:list
php bin/console app:contact:list 42            # one request in full

# Suspected spam held back in quarantine
php bin/console app:contact:quarantine
php bin/console app:contact:quarantine 17      # one entry in full

# Both accept --limit (default 50)
php bin/console app:contact:list --limit=200
```

On the production server, add `--env=prod`.

## 🧪 Quality

```bash
./pipeline.sh              # everything below, in the order CI would run it
./phpunit.sh               # PHPUnit; arguments are passed through (--filter, a path)
./lint.sh                  # apply fixes where possible, verify the rest
./lint.sh --check          # verify only, no writes
```

`pipeline.sh` validates `composer.json`, installs dependencies, runs PHP-CS-Fixer, PHPStan, the TypeScript check, Stylelint, the production asset build, PHPUnit, Twig lint and Prettier.

Tests live in `tests/` and use a separate SQLite database (`var/data_test.db`) that is rebuilt for every test.

## 🗄 Database

Two tables hold the contact requests: `form_contact` and `form_submission_meta` (IP, user agent, time, host).

```bash
php bin/console doctrine:migrations:migrate     # apply migrations
php bin/console doctrine:migrations:status      # show what is pending
php bin/console doctrine:schema:validate        # compare mapping and database
```

Migrations use Doctrine's schema API instead of raw SQL, so the same file runs on SQLite and MariaDB.

## 📦 Deployment

Production runs on a Plesk server. A push to `main` reaches the server through Plesk's Git integration and a GitHub webhook, which then runs [`deploy.sh`](deploy.sh):

1. `composer install --no-dev --optimize-autoloader`
2. `yarn install`
3. `yarn build` (production assets)
4. `doctrine:migrations:migrate` (skipped when no migration exists)
5. `cache:clear` and `cache:warmup` for `prod`

```bash
./deploy.sh                          # regular deployment
SKIP_MIGRATIONS=true ./deploy.sh     # leave the database untouched
```

> [!WARNING]
> Every push to `main` goes live and runs pending migrations. Back up the database before deploying a schema change.

The document root is `public/`; [`public/.htaccess`](public/.htaccess) routes requests to the front controller on Apache. Sample virtual host files for Apache and nginx are in [`server/`](server).

## 🐳 Docker

The Compose setup is split into small files that [`docker-list.sh`](docker-list.sh) combines depending on `DB` (`mariadb` or `postgres`).

| Service            | Image                | Default port            |
| ------------------ | -------------------- | ----------------------- |
| `php`              | `php:8.4-fpm-alpine` | —                       |
| `nginx`            | `nginx:alpine`       | 8000                    |
| `node`             | `node:20-alpine`     | 8080                    |
| `mariadb`          | `mariadb:11.4.3`     | 3306                    |
| `mailer` (Mailpit) | `axllent/mailpit`    | 1025 (SMTP), 8025 (web) |
| `adminer`          | `adminer`            | 8091                    |
| `phpmyadmin`       | `arm64v8/phpmyadmin` | 8092                    |

```bash
./docker-start.sh       # start the stack
./docker-test.sh        # health check and endpoint overview
./docker-stop.sh        # stop it
./docker-delete.sh      # remove containers, networks, volumes and database files
```

> [!WARNING]
> The full stack does not build from a fresh clone yet: `docker-compose.yaml` mounts `docker/nginx/default.conf`, which is not in the repository, and the `Dockerfile` copies `webpack.config.js` while the file is named `webpack.config.cjs`. Until that is fixed, use the local setup from the quick start.

## 🧰 Scripts

| Script                                    | Purpose                                                        |
| ----------------------------------------- | -------------------------------------------------------------- |
| `develop.sh`                              | Guided development setup (local or Docker)                     |
| `deploy.sh`                               | Production deployment                                          |
| `pipeline.sh`                             | All quality checks in one run                                  |
| `lint.sh`, `php-cs-fixer.sh`              | Fix or check code style (`--check` to verify only)             |
| `phpunit.sh`                              | Run the test suite                                             |
| `clear-cache.sh`                          | Clear the `dev` and `test` caches                              |
| `php.sh`, `yarn.sh`                       | Run PHP or Yarn inside the Docker containers                   |
| `database.sh`                             | Start only the database container                              |
| `database-init.sh`, `database-migrate.sh` | Run migrations locally (`--local`) or in Docker                |
| `database-backup.sh`                      | Dump the Docker database, or restore one with `--restore FILE` |
| `optimize-images.sh`                      | Optimise images in `assets/images` and create WebP versions    |

## 📁 Project structure

```
├── assets/                 Frontend sources
│   ├── app.ts              Entry point
│   ├── scripts/            TypeScript modules (contact form, proof-of-work, navbar, …)
│   └── styles/             Sass partials
├── config/                 Symfony configuration
├── content/_pages.php      Page metadata and navigation
├── migrations/             Doctrine migrations
├── public/                 Web root (front controller, images, built assets)
├── server/                 Sample Apache and nginx virtual hosts
├── src/
│   ├── Command/            Console commands
│   ├── Controller/         Content and contact controllers
│   ├── Entity/             Doctrine entities
│   ├── Form/               Contact form type
│   ├── Repository/         Doctrine repositories
│   └── Service/            Contact form, spam challenge, mail and navigation
├── templates/
│   ├── pages/              One template per page
│   ├── partials/           Header, navigation, footer
│   └── email/              Mail templates (HTML and text)
└── tests/                  PHPUnit tests
```

## 🩺 Troubleshooting

<details>
<summary><b>Pages render without styles or scripts</b></summary>

The compiled assets in `public/build/` are missing. Run `yarn dev` (or `yarn build`).

</details>

<details>
<summary><b><code>yarn</code> complains that the package is not in the lockfile</b></summary>

`yarn.lock` is in the Yarn 1 format. Newer Yarn versions (2+, for example through Corepack) reject it. Use Yarn 1, or call Encore directly:

```bash
npx encore production --config webpack.config.cjs
```

</details>

<details>
<summary><b>Contact requests are mailed but not stored</b></summary>

The database tables are missing. Run `php bin/console doctrine:migrations:migrate`. Details are in `var/log/`.

</details>

<details>
<summary><b>A change to forms or configuration has no effect</b></summary>

Clear the caches with `./clear-cache.sh`.

</details>

## 📜 License

Released under the [MIT License](license). © 2025 Adam Ibrom

Built and maintained by [net-idea](https://github.com/net-idea) for [Fenster & Türen-Welt](https://ft-welt.de).
