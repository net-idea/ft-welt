<div align="center">

# Fenster & Türen-Welt

**The website of [ft-welt.de](https://ft-welt.de) — windows, doors, planning and installation in Berlin.**

A lean Symfony application with file-based pages, a spam-hardened contact form and a TypeScript/Sass frontend.

[![PHP](https://img.shields.io/badge/PHP-%E2%89%A5%208.4.1-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Symfony](https://img.shields.io/badge/Symfony-8.1-000000?logo=symfony&logoColor=white)](https://symfony.com/)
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

## AI project context

[`.ai/context.json`](.ai/context.json) contains the shared developer/AI project context and the reasons behind earlier decisions. It is documentation, not application or build configuration, and is not loaded automatically. Treat its dated findings as a snapshot; current code, configuration and lockfiles remain authoritative.

Optional machine-specific additions belong in `.ai/context.local.json`, which Git ignores. The portable [local example](.ai/context.local.example.json) documents its structure; use it to create a local file only if one does not already exist. Keep credentials, private keys and tokens out of all context files, including the ignored local file.

## 🧱 Tech stack

| Layer    | Technology                                                                          |
| -------- | ----------------------------------------------------------------------------------- |
| Backend  | PHP ≥ 8.4.1, Symfony 8.1, Twig 3, Symfony Mailer, Symfony Lock                      |
| Data     | Doctrine ORM 3, DBAL 4, Doctrine Migrations — SQLite locally, MariaDB in production |
| Frontend | TypeScript 5, Sass, Bootstrap 5.3, Font Awesome 7, Stimulus 3, Turbo 8              |
| Build    | Webpack Encore 5, Yarn Classic 1.22.22 (pinned)                                     |
| Quality  | PHPUnit 12, PHPStan 2 (level 4), PHP-CS-Fixer, ESLint, Stylelint, Prettier          |

## 🚀 Quick start

### Prerequisites

- PHP 8.4.1 or newer with `ctype`, `iconv` and `pdo_sqlite` (or `pdo_mysql`)
- [Composer](https://getcomposer.org/) 2
- Node.js 20 or newer and Yarn Classic 1.22.22 (pinned via `packageManager` in `package.json`)
- Optional: Docker with Compose v2 for MariaDB, Mailpit and the database tools

### Install and run

```bash
git clone git@github.com:net-idea/ft-welt.git
cd ft-welt

cp .env.dist .env          # then set APP_SECRET and the mail settings
composer install
yarn install --frozen-lockfile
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
2. `yarn install --frozen-lockfile`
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

This repository uses Yarn Classic 1.22.22, pinned in `package.json`, with the committed version-1 `yarn.lock`. Use that declared version through Corepack when available, or run it explicitly without a global Yarn installation:

```bash
npx --yes yarn@1.22.22 install --frozen-lockfile
npx --yes yarn@1.22.22 run build
```

Local Yarn Modern configuration/state (`.yarnrc.yml` and `.yarn/`, including `install-state.gz`) is ignored and is not required for this Classic setup. Do not commit an accidental conversion of `yarn.lock` to the modern format. CI and deployment use `--frozen-lockfile` so dependency installation cannot silently change the committed lockfile.

</details>

<details>
<summary><b>Contact requests are mailed but not stored</b></summary>

The database tables are missing. Run `php bin/console doctrine:migrations:migrate`. Details are in `var/log/`.

</details>

<details>
<summary><b>A change to forms or configuration has no effect</b></summary>

Clear the caches with `./clear-cache.sh`.

</details>

## Datenschutz- und Storage-Audit (13.12.2026)

### Ergebnis und Consent-Entscheidung

Nach Entfernung des alten Universal-Analytics-Blocks (`UA-40654592-1`, `analytics.js`) gibt es im Website-Code keine Analyse-/Marketingdienste, externen Skripte oder automatisch geladenen Drittanbieter-Embeds. Schriftarten, Icons, Bilder, CSS und JavaScript werden selbst gehostet. Deshalb wird bewusst **kein Consent-Layer** eingebaut: Es gibt keine optionalen Kategorien und keine zu speichernde Cookie-Einwilligungsentscheidung. Der Footer verlinkt stattdessen dauerhaft auf `/datenschutz#cookies-speicher`. Das Kontaktformular benötigt keine Einwilligungs-Checkbox: Anfragebearbeitung erfolgt nach Art. 6 Abs. 1 lit. b bzw. f DSGVO. Die lokale JavaScript-Kontaktverschleierung bleibt zum Spam-Schutz obligatorisch aktiv; erst sie erzeugt vollständige E-Mail-, Telefon- und WhatsApp-Links aus den kodierten Werten.

Prüfumfang: Templates einschließlich E-Mails, Frontend-Einstieg und sämtliche Skripte/Styles, Controller, Formulare, Services, Entities, Symfony-Konfiguration, öffentliche Assets einschließlich SVG/Manifest, Serverbeispiele sowie Build-/Deployment-Konfiguration. Installierte Browser-Bibliotheken und die tatsächlich erzeugten Produktionsbundles wurden zusätzlich nach Cookie-, Storage- und Netzwerkzugriffen durchsucht. Tests, Dokumentation und Paket-/Download-Adressen wurden von aktiven Besuchereinbindungen unterschieden. Geheimnisse wurden nicht in den Bericht übernommen.

Diese Prüfung beschreibt das Repository. Beim Hoster, Reverse Proxy, CDN, Mail- oder WhatsApp-Konto konfigurierte Dienste, reale Löschfristen und zusätzliche produktive Cookies müssen vom Betreiber bestätigt werden. Die markierten Textstellen sind vor Veröffentlichung zu bearbeiten; der Code allein belegt keine vollständige rechtliche Konformität.

### Sämtliche Cookie- und Speicherfundstellen

| Zugriff / Schlüssel                                                                                   | Fundstellen                                                                                                                                                                                                                                                                                                                                                                                        | Einordnung und Dauer                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        |
| ----------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `PHPSESSID`: setzen und bei Folgeanfragen lesen                                                       | [`config/packages/framework.yaml`](config/packages/framework.yaml), [`src/Controller/ContactController.php`](src/Controller/ContactController.php), [`src/Form/FormContactType.php`](src/Form/FormContactType.php), Symfony Session-/CSRF-Komponenten                                                                                                                                              | Technisch notwendige zufällige Sitzungskennung. Bereits das Rendern von `/kontakt` startet wegen des CSRF-Tokens eine Sitzung. `HttpOnly`, `SameSite=Lax`, `Secure` bei HTTPS, `cookie_lifetime: 0`; kein festes Browser-Ablaufdatum. Browser-Sitzungswiederherstellung kann den Cookie erhalten. Serverseitige Bereinigung ist beim Hoster zu prüfen. Normale Inhaltsseiten starten bei frischem Besuch keine Sitzung.                                                                                                                                                                                                     |
| CSRF-Token in der serverseitigen Sitzung (`_csrf/form_contact`, bei HTTPS `_csrf/https-form_contact`) | [`src/Form/FormContactType.php`](src/Form/FormContactType.php), [`templates/pages/kontakt.html.twig`](templates/pages/kontakt.html.twig), Symfony `CsrfTokenManager` / `SessionTokenStorage`                                                                                                                                                                                                       | Schutz des Kontaktformulars; Token im versteckten Formularfeld und in der Sitzung, kein separater Tracking-Cookie. Laufzeit an die Sitzung gebunden. `form_contact` gehört nicht zu den konfigurierten stateless Token-IDs.                                                                                                                                                                                                                                                                                                                                                                                                 |
| Sitzung starten; `cf_times` lesen/schreiben                                                           | [`src/Service/AbstractFormService.php`](src/Service/AbstractFormService.php): `assertSessionStarted`, `handleFormRequest`, `rateLimitCheck`, `rateLimitTick`, `rateLimitTickNow`; [`src/Service/FormContactService.php`](src/Service/FormContactService.php): `handleAjax`                                                                                                                         | Notwendige Missbrauchsbegrenzung: maximal eine Übermittlung je 30 Sekunden, zehn je Stunde. Alte Zeitpunkte werden bei der nächsten Auswertung ausgefiltert; das ist keine garantierte sofortige Löschung aus dem Session-Backend.                                                                                                                                                                                                                                                                                                                                                                                          |
| Sitzungsschlüssel `theme` lesen                                                                       | [`src/Service/MailManService.php`](src/Service/MailManService.php): `getEmailTheme`                                                                                                                                                                                                                                                                                                                | Bestehender serverseitiger Fallback für das E-Mail-Design. Im Website-Frontend wird kein Theme gespeichert oder übertragen; keine LocalStorage-Nutzung. Der Codekommentar über LocalStorage beschreibt keine implementierte Funktion. Keine zusätzliche Browser-Kennung.                                                                                                                                                                                                                                                                                                                                                    |
| Bedingte CSRF-Cookies `csrf-token_<Token>` bzw. `__Host-csrf-token_<Token>` setzen/löschen            | [`assets/controllers/csrf_protection_controller.js`](assets/controllers/csrf_protection_controller.js): `generateCsrfToken` (`document.cookie`), `removeCsrfToken` (`document.cookie`, `max-age=0`); `generateCsrfHeaders` liest lediglich Formularattribute                                                                                                                                       | Vorhandener Symfony-Helfer für stateless CSRF, kein Tracking. Cookie wäre `SameSite=Strict`, bei HTTPS `Secure`, ohne dauerhaftes Ablaufdatum; Löschung beim Turbo-Submit-Ende bzw. durch den Server. **Im aktuellen Encore-Einstieg nicht geladen**: [`assets/bootstrap.ts`](assets/bootstrap.ts) registriert nur TS/TSX; das Kontaktformular nutzt stateful CSRF und `data-turbo="false"`. [`assets/stimulus_bootstrap.js`](assets/stimulus_bootstrap.js) ist ein alternativer, aktuell nicht importierter Einstieg. Bei Änderung der Einstiegspunkte neu prüfen.                                                         |
| Bedingtes Lesen von `document.cookie` durch Turbo                                                     | `node_modules/@hotwired/turbo/dist/turbo.es2017-esm.js`: `getCookieValue`, `FormSubmission.prepareRequest`; enthalten im lokalen Vendor-Bundle                                                                                                                                                                                                                                                     | Ausschließlich CSRF-Funktion für unsichere HTTP-Methoden bei vorhandenem `meta[name="csrf-param"]`. Dieses Meta-Element existiert derzeit nicht; das eigene Formular sendet über `fetch`. Kein Cookie-Write durch Turbo.                                                                                                                                                                                                                                                                                                                                                                                                    |
| History API (`history.state`, `pushState`, `replaceState`) und flüchtiger Seitencache                 | Dieselbe lokal gebündelte Turbo-Datei: `History.start/update`, `getRestorationDataForIdentifier`, `updateRestorationData`, `PageView.snapshotCache`                                                                                                                                                                                                                                                | Technische Vor-/Zurück-Navigation. `turbo.restorationIdentifier` / `restorationIndex` im Browser-Verlauf; Scrollzustände und bis zu zehn Seiten-Snapshots im Arbeitsspeicher. Keine Analysekennung und keine Übermittlung an einen Tracking-Dienst. Browser-Verlauf kann gemäß Browser-Einstellungen wiederhergestellt werden.                                                                                                                                                                                                                                                                                              |
| Proof-of-work im Browser-Arbeitsspeicher                                                              | [`assets/scripts/contact-form.ts`](assets/scripts/contact-form.ts), [`assets/scripts/proof-of-work.ts`](assets/scripts/proof-of-work.ts)                                                                                                                                                                                                                                                           | Ein Promise und Formularfelder je Challenge; WebCrypto berechnet SHA-256 lokal. Kein Cookie oder Web Storage, keine externe CAPTCHA-/Fingerprinting-Anfrage.                                                                                                                                                                                                                                                                                                                                                                                                                                                                |
| Challenge-Marker `form_challenge_<salt>` im Servercache                                               | [`src/Service/FormChallengeService.php`](src/Service/FormChallengeService.php): `consume`                                                                                                                                                                                                                                                                                                          | Kein Browser-Speicher. Verhindert Wiederverwendung einer gelösten Aufgabe; TTL bis zum Challenge-Ablauf, maximal 24 Stunden plus 60 Sekunden.                                                                                                                                                                                                                                                                                                                                                                                                                                                                               |
| Formulardaten und Metadaten in Datenbank / E-Mail / Protokollen                                       | [`src/Service/FormContactService.php`](src/Service/FormContactService.php), [`src/Entity/FormContactEntity.php`](src/Entity/FormContactEntity.php), [`src/Entity/FormSubmissionMetaEntity.php`](src/Entity/FormSubmissionMetaEntity.php), [`src/Service/MailManService.php`](src/Service/MailManService.php), [`config/packages/monolog.yaml`](config/packages/monolog.yaml), [`server/`](server/) | Kein Browser-Speicher. Name, E-Mail, optionale Telefonnummer, Nachricht, Erstellungszeit und ggf. Spam-Status; zusätzlich IP, User-Agent, Zeitpunkt und Host. Reguläre Nachrichten werden gemailt, verdächtige nur gespeichert; Versand-/Fehlerlogs können personenbezogene Daten enthalten. Das frühere Consent-Datenbankfeld bleibt für historische Nachweise erhalten; neue Anfragen speichern dort false und setzen keine Einwilligung voraus. Eine automatische Löschroutine für Anfragen/Quarantäne ist nicht implementiert; Löschung nach Abschluss und Aufbewahrungspflichten sind organisatorisch sicherzustellen. |
| Normaler Browser-HTTP-Cache                                                                           | Lokale Ressourcen aus `/build/`, `/images/` und Server-Cache-Headern                                                                                                                                                                                                                                                                                                                               | Browserfunktion zur Auslieferung von Assets, kein selbst programmierter Tracking-Speicher.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                  |
| LocalStorage, SessionStorage, IndexedDB, Service Worker / Cache API, Tracking-Beacons                 | Gesamte eigene Frontend-/Backend-Suche und erzeugte Bundles                                                                                                                                                                                                                                                                                                                                        | Keine implementierten Zugriffe gefunden. [`assets/scripts/theme-toggle.ts`](assets/scripts/theme-toggle.ts) enthält lediglich einen Kommentar.                                                                                                                                                                                                                                                                                                                                                                                                                                                                              |

Historische `_ga`-/`_gid`-/`_gat`-Cookies können in bereits besuchten Browsern bis zu ihrer bisherigen Ablaufzeit vorhanden bleiben. Es wird kein Analytics-Code mehr geladen, der sie ausliest oder erneuert. Es wurde kein zusätzlicher Cookie-Lese-/Schreibcode allein zum Aufräumen eingeführt; bestehende Cookies lassen sich über die Browser-Einstellungen löschen.

### Externe Ressourcen, Links und lokale Assets

| Fundstelle                                                                                                                                                  | Ergebnis / Maßnahme                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                       |
| ----------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| [`templates/base.html.twig`](templates/base.html.twig), [`webpack.config.cjs`](webpack.config.cjs), `public/build/entrypoints.json`                         | Alter Analytics-Block entfernt. Encore liefert ausschließlich `/build/...`; Kommentar dokumentiert den bewussten Verzicht auf Tracking und Consent-Layer. Google-Site-Verification ist nur ein Meta-Tag und löst selbst keine Anfrage aus.                                                                                                                                                                                                                                                                                                                |
| [`assets/app.ts`](assets/app.ts), [`assets/styles/fonts.scss`](assets/styles/fonts.scss), `assets/fonts/`, lokal gebündeltes Font Awesome                   | Futura und Font Awesome samt Icons und Bootstrap werden lokal gebaut und ausgeliefert; kein Google Fonts, CDN oder Remote-Import. SCSS-Imports werden beim Build aufgelöst. Die ältere `assets/theme-v1.css` ist nicht im aktuellen Einstieg eingebunden und referenziert ebenfalls nur einen lokalen Pfad.                                                                                                                                                                                                                                               |
| `templates/pages/`, `templates/pages/partials/fenster_modals.html.twig`, `public/images/`, `public/og/`, `public/manifest.json`, `public/browserconfig.xml` | Lokale Bilder, Vorschaubilder und Icons. Keine externen Karten, Audio-/Video-Player, Iframes, Tracking-Pixel oder eingebetteten Widgets. SVG-Namensräume und Font-Namen sind keine Netzwerk-Einbindungen.                                                                                                                                                                                                                                                                                                                                                 |
| [`assets/scripts/contacts.ts`](assets/scripts/contacts.ts), `public/images/whatsapp.svg`                                                                    | WhatsApp nur als `https://wa.me/...`-Link mit lokalem Icon; kein SDK oder Vorladen. `noreferrer` ergänzt, damit der Klick keinen Referrer übermittelt. Verbindliche Kontaktdaten: WhatsApp `+49 1728 / 268640`, Telefon `+49 1575 / 5423430`, E-Mail `post@ft-welt.de`. Die Kontaktfelder in den Templates enthalten ausschließlich leere JavaScript-Ziele; die kodierten Werte werden lokal per JavaScript dekodiert, auch nach Turbo-Navigation. Der JavaScript-Spam-Schutz darf nicht durch Klartext-Links oder Noscript-Kontaktdaten umgangen werden. |
| [`assets/scripts/contact-form.ts`](assets/scripts/contact-form.ts), [`templates/pages/kontakt.html.twig`](templates/pages/kontakt.html.twig)                | Einziger eigener `fetch`: JSON-POST an das lokale `/api/contact`, erst beim Absenden. Keine Weiterleitung von Formularen an einen externen Browser-Endpunkt. Mail-Weiterleitung erfolgt serverseitig.                                                                                                                                                                                                                                                                                                                                                     |
| [`templates/pages/datenschutz.html.twig`](templates/pages/datenschutz.html.twig), Footer und E-Mail-Templates                                               | WhatsApp-Datenschutzrichtlinie als normaler externer Link; sonstige Website-/E-Mail-/Telefonlinks laden keine Dienste beim Seitenaufruf. Auskommentierte knplast-Links in `tueren.html.twig` werden nicht gerendert. README-Badges von shields.io gehören zur Repository-Dokumentation und nicht zur Website.                                                                                                                                                                                                                                             |
| [`importmap.php`](importmap.php), Composer/npm/Yarn, Docker-/Deployment-Skripte                                                                             | Paketquellen und Installationsdownloads betreffen Entwicklung/Deployment. Die Seite benutzt Encore, nicht `importmap()`; keine CDN-Auslieferung im Besucherkontext. Dev-Server/HMR auf Port 8080 gehört ausschließlich zur Entwicklung und muss aus der Produktion herausgehalten werden.                                                                                                                                                                                                                                                                 |

### Offene betriebliche Prüfpunkte

Verantwortlicher und Anbieter ist die FT-Welt UG (haftungsbeschränkt), Geschäftsbezeichnung Fenster & Türen-Welt (FT-Welt), vertreten durch den Geschäftsführer Bartlomiej Calka. Die Angaben sind zentral in `config/packages/twig.yaml` hinterlegt und werden in Impressum, Datenschutzerklärung und Footer verwendet. Amtsgericht Charlottenburg, HRB 164032 B und USt-IdNr. DE298999285 sind eingetragen; Bartlomiej Calka ist zudem als Verantwortlicher nach § 18 Abs. 2 MStV genannt. Website-Entwicklung: net-idea, Meßweg 7, 41542 Dormagen; Agentur-E-Mail, -Telefon und -Website werden wie die FT-Welt-Kontakte ausschließlich per JavaScript dekodiert. Öffentliche Namensplatzhalter gibt es nicht mehr. Lange Prüfhinweise werden nicht in den Seiten ausgegeben. Die folgenden noch offenen betrieblichen Prüfpunkte bleiben ausschließlich in dieser Repository-Dokumentation; ihre Entfernung aus dem HTML bestätigt nicht automatisch die tatsächliche Hosting-Konfiguration oder abgeschlossene Prüfungen. Datenschutzanfragen laufen direkt über den Verantwortlichen.

| Ort                      | Manuell zu prüfen / zu ergänzen                                                                                                                                                                                                                                                                                                                                                              |
| ------------------------ | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Datenschutz: Abschnitt 2 | Host Europe GmbH, Hansestraße 111, 51149 Köln, Deutschland ist eingetragen. Tatsächlichen tarifabhängigen Standort (Deutschland/Köln bzw. EU/EWR) und geltende AVV im Kundenportal prüfen. Reguläre Logfile-Löschfrist von wenigen bis maximal 14 Tagen mit der tatsächlichen Konfiguration abgleichen; weitere Dienste, Log-Felder, Backups und gegebenenfalls Drittlandtransfers ergänzen. |
| Datenschutz: Abschnitt 3 | Serverseitige Sitzungsdauer/Bereinigung; zusätzliche produktive Cookies des Hosters oder vorgeschalteter Dienste ausschließen oder ergänzen.                                                                                                                                                                                                                                                 |
| Datenschutz: Abschnitt 5 | SMTP-/E-Mail- und sonstige Kommunikationsanbieter, Empfänger/Standorte/AVV; Löschung abgeschlossener Anfragen in Datenbank und Postfach sicherstellen, Prüfintervalle und gesetzliche Aufbewahrungspflichten konkret festlegen.                                                                                                                                                              |
| Datenschutz: Abschnitt 6 | Tatsächliches WhatsApp-Produkt, Anbieter/Verträge und Rechtsgrundlage insbesondere sonstiger Anfragen, zusätzliche Dienstleister, Adressbuchsynchronisation und Löschverfahren; gültige Transfergarantien und gegebenenfalls gesonderte Einwilligung bestätigen. Die verbindliche WhatsApp-Nummer ist vollständig eingebunden.                                                               |
| Datenschutz: Abschnitt 7 | Konkrete Fristen und Verantwortliche für Datenbank, Postfächer, Quarantäne, Metadaten, Versand-/Fehlerlogs, WhatsApp und Backups; gesetzliche Aufbewahrungspflichten; weitere Empfänger/Auftragsverarbeiter/Drittlandtransfers.                                                                                                                                                              |

Die veralteten Impressums-Verweise wurden auf § 5 DDG und gegebenenfalls § 18 Abs. 2 MStV umgestellt. Die Datenschutzerklärung nennt Zwecke, Rechtsgrundlagen, Kontaktwege einschließlich WhatsApp/E-Mail, Speicherorte/-dauern, Widerruf, Rechte nach Art. 15–21 DSGVO und Beschwerde nach Art. 77 DSGVO. Ihr Datum ist fest und ändert sich nicht automatisch bei jedem Seitenabruf. Das Kontaktformular verspricht keine im Code nicht umgesetzte sofortige Löschung mehr.

### Geänderte Dateien

- `config/packages/twig.yaml`: finale zentrale Unternehmens- und Agentur-Stammdaten; elektronische Kontaktdaten bleiben kodiert im lokalen Skript.
- `content/_pages.php`: Metadaten der Rechtstexte mit UG-Firmierung und aktuellem DDG-Verweis.
- `templates/pages/agb.html.twig`: Vertragspartner auf die zentral hinterlegte UG-Firmierung umgestellt.
- `templates/base.html.twig`: zentrale Geschäftsbezeichnung/Website verwendet; Analytics entfernt (einschließlich der zuvor bereits lokal umgesetzten Entfernung), Entscheidung gegen Tracking/Consent-Layer im Code dokumentiert.
- `config/packages/framework.yaml`: Cookie-Name, Sitzungsdauer im Browser und HttpOnly ausdrücklich festgelegt.
- `assets/scripts/contacts.ts`: obligatorische JavaScript-Kontaktverschleierung für FT-Welt und net-idea erhalten, vollständige Werte und Linkziele bestätigt, Initialisierung bei DOM-Bereitschaft und nach Turbo-Navigation ohne doppelte Links/Icons; WhatsApp mit `noreferrer`.
- `templates/partials/footer.html.twig`: benannte Navigation und dauerhafter Link zu Cookie-/Speicherinformationen; bestehende JavaScript-Kontaktplatzhalter bleiben erhalten. Ohne JavaScript wird ein Aktivierungshinweis angezeigt, keine unverschleierten Kontaktdaten.
- `templates/pages/datenschutz.html.twig`: strukturierte Datenschutzerklärung nach Art. 13 DSGVO mit Host Europe, vollständigem dynamischem Kontaktblock, festem Stand-Datum 13.12.2026, regulärer Logfile-Löschfrist, WhatsApp/DPF/SCC, Speicherübersicht und Betroffenenrechten einschließlich Berliner Beschwerdebehörde; FT-Welt UG (haftungsbeschränkt) ist als Verantwortlicher genannt, vertreten durch Geschäftsführer Bartlomiej Calka; betriebliche Prüfpunkte stehen ausschließlich in dieser Dokumentation.
- `templates/pages/impressum.html.twig`: § 5 DDG und § 18 Abs. 2 MStV, vollständige dynamische Kontaktdaten, Bartlomiej Calka in Anbieterkennzeichnung und redaktioneller Verantwortlichkeit; weitere gegebenenfalls einschlägige Pflichtangaben sind ausschließlich hier als Prüfpunkte dokumentiert.
- `templates/pages/kontakt.html.twig`: Pflicht-Einwilligungsfeld entfernt; Information zur Anfragebearbeitung nach Art. 6 Abs. 1 lit. b/f DSGVO unter dem Formular, Direktlinks zur Datenschutzerklärung und vollständige dynamische Kontaktwege. Beide Honeypots bleiben erhalten und sind auch ohne CSS verborgen sowie von Tastatur, Screenreadern und Autofill ausgeschlossen.
- `tests/Controller/PrivacyTest.php`: Prüfungen zu allen öffentlichen Seiten, lokalen Ressourcen, Rechtslinks und Session-Cookies sowie vollständigen Kontakt-Platzhaltern ohne Klartextwerte; konsistente UG-Firmierung und Geschäftsführer, Handelsregister/USt-ID/VSBG/Agentur, fehlende Prüf-/Namensplatzhalter, Host Europe, Rechtsgrundlagen und fehlende Consent-Pflicht werden abgesichert.
- `src/Form/FormContactType.php`, `src/Entity/FormContactEntity.php`: Consent-Feld und Pflichtvalidierung entfernt; historische Datenbankwerte ohne Schemaänderung erhalten. Honeypot-Attribute ergänzt.
- `assets/styles/form.scss`: Dokumentation des zusätzlich im HTML abgesicherten Honeypot-Versteckens aktualisiert.
- `tests/Controller/ContactControllerTest.php`, `tests/Controller/ContactPageRenderTest.php`, `tests/Service/FormContactServiceTest.php`, `tests/Entity/FormContactEntityTest.php`, `tests/Integration/ContactFormIntegrationTest.php`: Anfragen ohne Consent erfolgreich, Validierungsfehler ohne Consent, Honeypots/Quarantäne/CSRF unverändert wirksam, kein erfundener Einwilligungsnachweis.
- `tests/Frontend/contacts.test.cjs`: echter Chrome-/Chromium-Test für vollständige dekodierte Kontakte an mehreren Stellen, Button-Erhaltung, Turbo-Navigation, Idempotenz und Referrer-Unterdrückung; eigenes temporäres Browserprofil.
- `readme.md`: vollständiger Audit, Prüfbefunde, offene Angaben und Wiederholungsanleitung.

Generierte Produktionsassets wurden über Encore neu gebaut; sie sind nicht versioniert und werden nicht manuell bearbeitet.

### Verifikation und spätere Dienste

Der Frontend-Test verwendet Chrome/Chromium, ohne ein vorhandenes Benutzerprofil zu öffnen. Falls kein Browser am Standardpfad gefunden wird, `FT_WELT_CHROME_BIN` setzen; andernfalls wird dieser Test explizit übersprungen. Die Prüfung erwartet die vollständigen FT-Welt-Werte `post@ft-welt.de`, `+49 1575 / 5423430` und `+49 1728 / 268640` sowie die Agenturwerte `mail@net-i.de`, `+49 (0)2133 / 22 55 868` und `net-i.de/impressum` nach JavaScript-Ausführung; der PHP-Test prüft, dass diese Werte im Roh-HTML fehlen.

Aktueller Prüfstand der Fortschreibung: 108 PHP-Tests mit 609 Assertions und ein zusätzlicher Chrome-Kontakttest erfolgreich (nicht übersprungen). Produktionsbuild, TypeScript, Twig-Syntax (18 Templates), YAML, Formatierung und Diff-Prüfung bestanden. Alle 40 Ressourcen-URLs im Produktions-CSS sind lokal und vorhanden; die gebauten Skripte enthalten keine Google-Tracking-Loader oder Web-Storage-Zugriffe.

[`tests/Controller/PrivacyTest.php`](tests/Controller/PrivacyTest.php) prüft alle acht öffentlichen Seiten einschließlich der Produktionszweige des Templates auf lokale Ressourcen und stets verfügbare Impressums-/Datenschutz-/Cookie-Informationslinks; außerdem Navigation der Datenschutzhinweise ohne JavaScript sowie Session-Cookie-Laufzeit, HttpOnly und SameSite. Im Testbetrieb heißt der Cookie wegen Symfonys Mock-Storage `MOCKSESSID`; der konfigurierte native Name `PHPSESSID` wird separat geprüft. `Secure=auto` wird im nativen HTTPS-Betrieb angewendet, nicht vom Mock-Storage; diese Konfiguration wird ebenfalls geprüft.

```bash
php vendor/bin/phpunit -c phpunit.dist.xml tests
node --test tests/Frontend/contacts.test.cjs
APP_ENV=prod APP_DEBUG=0 php bin/console lint:twig templates
APP_ENV=prod APP_DEBUG=0 php bin/console lint:yaml config/packages/framework.yaml
node_modules/.bin/tsc --noEmit
node_modules/.bin/encore production --config webpack.config.cjs
node_modules/.bin/prettier --config .prettierrc.json --check templates/base.html.twig templates/partials/footer.html.twig templates/pages/datenschutz.html.twig templates/pages/kontakt.html.twig templates/pages/impressum.html.twig assets/scripts/contacts.ts config/packages/framework.yaml
git diff --check
```

Zusätzlich wurden die Produktions-CSS-URLs und Skript-Bundles auf Fremdressourcen und Storage-Zugriffe kontrolliert. Das ersetzt keine abschließende Browser-Netzwerkprüfung des tatsächlich veröffentlichten Systems. Der frühere PHP-8.6-Abbruch beim Standard-HTTP-Start bzw. `composer install` (`StrictSessionHandler` / fehlendes `create_sid()`) wird durch die Aktualisierung auf Symfony 8.1.14 und Flex 2.12 behoben. Die Dependencies werden regulär über Composer aktualisiert; keine manuell geänderten Vendor-Dateien und keine unterdrückten Warnungen sind erforderlich. Symfony UX bleibt auf der kompatiblen 2.x-Reihe; Symfony AssetMapper 8.2 würde ein zusätzliches UX-3-Upgrade erfordern. Die privaten Command-Testhelfer heißen `runContactCommand`, um nicht mit Symfonys neuer statischer Testmethode `runCommand` zu kollidieren.

Wenn später Analyse, Marketing, externe Medien oder sonstige nicht notwendige Dienste hinzukommen, müssen sie zunächst vollständig deaktiviert bleiben. Vor **jeder** Initialisierung ist eine aktive, zweckbezogene Einwilligung nötig, einschließlich externer Script-/Iframe-/Pixel-Anfragen und etwaiger cookieloser Pings. Dann benötigt die Seite einen barrierearmen Consent-Layer mit gleichwertigen Erstebenen-Aktionen „Alle akzeptieren“, „Nur notwendige / Ablehnen“ und „Einstellungen“, standardmäßig `false` gesetzten optionalen Kategorien, versionierter Entscheidung mit Zeitstempel und dauerhaftem Footer-Link „Cookie-Einstellungen ändern“. Widerruf muss weitere Initialisierung/Übertragung stoppen und dienstbezogene Speicherzugriffe berücksichtigen. Neue Dienstleister und Fristen sind vorab in der Datenschutzerklärung zu ergänzen.

Zusätzlich geprüft: [Host-Europe-Logfiles für Webhosting](https://www.hosteurope.de/faq/webhosting/webhosting-logfiles/logfiles-einsehen-und-aendern/) und [cPanel-Logfiles](https://www.hosteurope.de/faq/cpanel-hosting/allgemeines-cpanel/cpanel-logfiles/) beschreiben eine 14-tägige Vorhaltung; Serverprodukte und Einstellungen können abweichen. Dies bestätigt weder den konkreten Tarif noch seinen Standort oder eine abgeschlossene AVV. Ein Zugang zum Kundenportal wurde nicht verwendet. [Kontakt der Berliner Aufsichtsbehörde](https://www.datenschutz-berlin.de/ueber-uns/kontakt) wurde für den ausgefüllten Beschwerdeabschnitt geprüft.

Rechtsquellen: [§ 25 TDDDG](https://www.gesetze-im-internet.de/ttdsg/__25.html), [Betroffenenrechte – LfD Niedersachsen](https://www.lfd.niedersachsen.de/dsgvo/betroffenenrechte/), [§ 5 DDG](https://www.gesetze-im-internet.de/ddg/__5.html), [§ 18 MStV – Landesrecht Berlin](https://gesetze.berlin.de/bsbe/?query=DOKNR%3Ajlr-NNLBE00004926NN00000000043&source=PermaLink), [WhatsApp-Datenschutzerklärung EWR](https://www.whatsapp.com/legal/privacy-policy-eea).

## 📜 License

Released under the [MIT License](license). © 2025 Adam Ibrom

Built and maintained by [net-idea](https://github.com/net-idea) for [Fenster & Türen-Welt](https://ft-welt.de).
