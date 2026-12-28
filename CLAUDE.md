# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Commands

```bash
# Syntax-check after every PHP change (mandatory before deploy)
for f in plugin/*.php; do php -l "$f"; done

# Run individual test files
php tests/curriculr/test-auth.php
php tests/curriculr/test-auth-binding.php
php tests/curriculr/test-guard.php
php tests/curriculr/test-apps.php
php tests/curriculr/test-ics.php
php tests/curriculr/test-stage.php
php tests/curriculr/test-revisions.php
php tests/curriculr/test-envelope.php
php tests/curriculr/test-integration-stubbed.php
php tests/curriculr/test-version.php

# Activate commit template (run once per clone)
git config commit.template .gitmessage
```

No build system. No Composer. No npm. Edit files, `php -l`, test, ZIP + upload.

## Plugin ZIP Deployment

ZIPs are built from `curriculr-terminplan/plugin/` and placed at the workspace root.  

To build a new ZIP (PHP files at root + assets/ subdir):
```bash
cd curriculr-terminplan/plugin
VER=$(grep "define.*GSH_TP_VERSION" gsh-terminplan.php | grep -oE "[0-9]+\.[0-9]+\.[0-9]+" | head -1)
zip ../../curriculr-terminplan-$VER.zip *.php   # alle PHP-Dateien (neue Dateien fehlen nie im ZIP)
zip -r ../../curriculr-terminplan-$VER.zip assets/
```
ZIP contents: 9 PHP files at root (`*.php`, incl. `curriculr-feed-links.php`, `curriculr-publishing.php`, `curriculr-year-calendar.php`, `page-terminplan-entwurf.php` + `page-terminplan-kiosk.php` page templates, loaded from the plugin dir) + `assets/css/design-tokens.css` + `assets/css/gsh-terminplan.css` + `assets/css/curriculr-tokens.css` (Kopie aus curriculr-design, nicht ändern) + `assets/fonts/` + `assets/js/` + `assets/licenses/` + `assets/img/` (Logos nach Paketnamen: `curriculr-icon.svg`, `curriculr-logo-auf-hell.svg`, `curriculr-logo-auf-dunkel.svg`).

## Plugin File Architecture

```
plugin/
  gsh-terminplan.php          # Main plugin entry — iCal fetch/cache, admin UI,
                              #   shortcode renderer, profiles, quartals, CSS/JS
  curriculr-auth.php          # IServ OIDC flow: /auth/login, /auth/callback, /auth/logout,
                              #   POST /auth/token (app-token exchange + issuance)
  curriculr-guard.php         # Bearer app-token validation; permission_callback
                              #   for all curriculr/v1 routes
  curriculr-data-layer.php    # REST curriculr/v1: doc GET/PUT, revisions, ICS feed,
                              #   DB install/migrate, snapshot, stage management
  curriculr-feed-links.php    # Feed keys (full/group), renewal, public visibility rules,
                              #   one-time update steps; loaded by curriculr-data-layer.php
  curriculr-publishing.php    # Published state (public_json), draft preview, withdrawal,
                              #   DB step to version 5; loaded by curriculr-data-layer.php
  curriculr-year-calendar.php # Year calendar (loaded last)
  page-terminplan-entwurf.php # Page template: draft view
  page-terminplan-kiosk.php   # Page template: kiosk view
```

Load order enforced by `require_once` sequence in `gsh-terminplan.php`:  
`curriculr-auth.php` → `curriculr-guard.php` → `curriculr-data-layer.php` → `curriculr-year-calendar.php`

## REST API (`curriculr/v1`)

Alle Routen außer `/auth/*` und den Token-Feeds; `/health` verlangt ebenfalls Bearer app-token (validated by `gsh_tp_curriculr_guard_perm()`):

| Method | Route | Handler |
|--------|-------|---------|
| GET | `/health` | `gsh_tp_curriculr_rest_health` |
| GET | `/docs` | `gsh_tp_curriculr_rest_doc_list` |
| GET | `/doc/{sj}` | `gsh_tp_curriculr_rest_get` |
| PUT | `/doc/{sj}` | `gsh_tp_curriculr_rest_put` |
| GET | `/doc/{sj}/revisions` | `gsh_tp_curriculr_rest_revisions_list` |
| GET | `/doc/{sj}/revisions/{id}` | `gsh_tp_curriculr_rest_revisions_get` |
| GET | `/feed/{sj}/{token}.ics` | `gsh_tp_curriculr_rest_feed` (token-auth, public) |
| GET | `/feed/{sj}/{token}/{group}.ics` | `gsh_tp_curriculr_rest_feed_group` (token-auth, public, group-filtered) |
| POST | `/profile-map` | `gsh_tp_curriculr_rest_profile_map_put` (Bearer-auth) |
| POST | `/auth/token` | (curriculr-auth) app-token exchange |

**Login für mehrere Apps (ab 4.42.0):** `gsh_tp_curriculr_apps()` liefert die App-Registry: `terminplan` (aus `CURRICULR_SPA_URL`/`CURRICULR_ALLOWED_GROUPS`, nicht überschreibbar) plus Einträge anderer Plugins über den Filter `curriculr_apps` (`'<key>' => array( 'url' => 'https://…/', 'groups' => 'GruppeA, GruppeB' )`). `GET /auth/login?app=<key>` wählt die App (ohne `app` = `terminplan`, unbekannt = 400); Token-`aud` und -Gruppen kommen aus dieser App, Rücksprung an ihre URL. Routen anderer Apps prüfen mit `gsh_tp_curriculr_guard_for_app( $req, '<key>' )` (401 falsches/abgelaufenes Token oder fremde `aud`, 403 keine Gruppe der App). `gsh_tp_curriculr_guard_perm()` bleibt für Terminplan-Routen (nur `aud` = Terminplan-URL). CORS: `gsh_tp_curriculr_cors_origin()` spiegelt nur Origins registrierter Apps (inkl. Planer), sonst gilt die gespeicherte bzw. aus `CURRICULR_SPA_URL` abgeleitete Origin. Der Filter läuft mit Priorität 20 nach WordPress-Core und überschreibt dessen Header (Authentifizierung läuft ausschließlich über Bearer-Token, nicht über Cookies).

**Feed-Schlüssel (ab 5.0.0):** `feed_token` ist der Schlüssel des Gesamtkalenders. Gruppen-Links tragen `curriculr_tp_group_feed_key()` (HMAC aus Gesamtschlüssel und normalisiertem Gruppennamen); die Gruppen-Route nimmt nur diesen an. `curriculr_tp_renew_feed_key()` ersetzt den Schlüssel eines Schuljahres und aktualisiert alle gespeicherten Adressen. `gsh_tp_curriculr_repo_put()` schreibt einen vorhandenen Schlüssel nie zurück.

**Sichtbarkeit (ab 5.0.0):** `?sj=` öffnet nur Kalender, für die `curriculr_tp_is_listed()` gilt (aktiv oder `in_switcher`, kein Entwurf). Öffentliche Ansichten bestimmen ihr Standard-Schuljahr mit `curriculr_tp_default_profile_id()`, nicht mit `gsh_tp_active_profile_id()`.

**Veröffentlichter Stand (ab 5.1.0):** `json` ist der neueste Stand, `public_json` der zuletzt als `oeffentlich` gesendete. Website, ICS-Cache, Kategorien und Feeds lesen nur `curriculr_tp_public_doc()`; Planer (GET/PUT) und Entwurf-Vorschau lesen `json`. `genehmigt` ist eine interne Stufe ohne Wirkung nach außen. Zurückstufen lässt den veröffentlichten Stand stehen, entfernen kann ihn nur `curriculr_tp_withdraw()` im Backend (erhöht `version`, damit ein offener Planer 409 erhält). Ohne veröffentlichten Stand liefern die Feeds einen leeren Kalender. Vorschau und öffentliche Ansicht nicht auf derselben Seite einbinden: Die Tabellen-Ausgabe merkt sich Kategorien je Seitenaufruf.

**Conflict detection:** PUT compares `baseVersion` in request envelope with current `version` in DB. Mismatch → 409 with `authorName`/`savedAt` from revisions table.

## Database

Two custom tables (created by `gsh_tp_curriculr_install()`, called on `register_activation_hook`):

- `wp_curriculr_docs` — one row per school year: `schoolyear` (primary key), `json`, `version`, `stage`, `updated_at`, `updated_by`, `feed_token`, `public_json`, `public_version` (0 = nichts veröffentlicht), `public_at`
- `wp_curriculr_doc_revisions` — append-only log: `id`, `schoolyear`, `version`, `json`, `created_at`, `author_sub`, `author_name`. Pruned to 50 per school year by `gsh_tp_curriculr_prune_revisions()`.

DB schema version is stored in the option `gsh_tp_curriculr_db_version` (currently 5, constant `CURRICULR_TP_DB_VERSION`). `curriculr_tp_ensure_schema()` runs the update step on `init`. The next schema change needs its own check there: `curriculr_tp_has_public_columns()` compares against 5, not against the newest version. `dbDelta()` handles additive migrations — never drop columns.

## Versioning (5 places must stay in sync)

Ausnahme von `.claude/rules/curriculr/40-release.md`: `scripts/bump-version` gibt es in diesem Repo nicht. Die Version wird deshalb hier von Hand an allen fünf Stellen gesetzt. Maßgeblich ist der Plugin-Kopf.

In `plugin/gsh-terminplan.php`:
1. Plugin header comment: `* Version: X.Y.Z`
2. `define('GSH_TP_VERSION', 'X.Y.Z')`
3. `gsh_tp_changelog()` — prepend a new entry
4. Changelog block in the header comment

In `CHANGELOG.md`:

5. `## [Unreleased]` → `## [X.Y.Z] – JJJJ-MM-TT`, with a new empty `## [Unreleased]` above it

Check before committing that the new version appears in all five places:
```bash
grep -nF "X.Y.Z" plugin/gsh-terminplan.php CHANGELOG.md
```

`.github/workflows/release.yml` gibt es ebenfalls nicht: Das Paket wird von Hand gebaut, Ablauf in `docs/entwicklung/release-checkliste.md`. Den Workflow nur auf ausdrücklichen Auftrag anlegen.

Bump rule: bugfix → patch, new feature → minor, breaking REST/DB change → major.

### Changelog Tags

| Tag | Wann verwenden |
|-----|----------------|
| `NEU` | Neues user-sichtbares Feature |
| `FIX` | Bugfix |
| `SECURITY` | Sicherheitsrelevante Änderung |
| `UX` | UX/Layout-Verbesserung ohne neues Feature |
| `DESIGN` | Rein visuelle Änderung (Farben, Spacing) |
| `INFRA` | Intern/Tooling, kein user-sichtbarer Effekt |
| `DOCS` | Neue oder geänderte Anleitung |

Only insert tags that apply to the release — omit unused ones.

## CSS Rule

New CSS goes in `plugin/assets/css/gsh-terminplan.css`. `gsh_tp_css()` still returns an inline `<style>` block for the shortcode; leave its structure alone (see below).  
Never put CSS in PHP heredocs, `wp_add_inline_style()`, or echo strings.

Die Familienregeln in `.claude/rules/curriculr/` nennen Dateien unter `design/`. In diesem Repo liegen die Tokens in `plugin/assets/css/curriculr-tokens.css`, die Schriften in `plugin/assets/fonts/` und die Logos in `plugin/assets/img/`. `curriculr-ui.css` und `curriculr-print.css` liegen nur für die Website in `website/assets/design/`; das Plugin bindet sie nicht ein. `design/check-contrast.mjs` und `design/demo/` gibt es hier nicht.

## Sections of `gsh-terminplan.php` Not to Touch

- `gsh_tp_parse_events` / `gsh_tp_parse_event` (iCal parser)
- `gsh_tp_build_date_index` / `gsh_tp_day_events`
- Table rendering, PDF export, change-notification system
- Structural shape of `gsh_tp_js()` and `gsh_tp_css()`

## Test Framework

Dependency-free (`tests/curriculr/assert.php`). Tests define WP stubs inline and call plugin functions directly. Exit code 1 = failure. Tests that exercise auth/guard require constants (client-id, secret, token key) defined at the top of each file — check fixtures before adding tests.

## wp-config.php Constants Required for SSO

```php
define('CURRICULR_ISERV_BASE_URL',      'https://schule.iserv.de');
define('CURRICULR_ISERV_CLIENT_ID',     '...');
define('CURRICULR_ISERV_CLIENT_SECRET', '...');
define('CURRICULR_APP_TOKEN_KEY',       '...'); // 32-byte hex
define('CURRICULR_SPA_URL',             'https://juwagn.github.io/curriculr-planner/');
define('CURRICULR_ALLOWED_GROUPS',      'Schulleitung');
```

Weitere Apps bringen ihre Konstanten selbst mit, z. B. das Begleit-Plugin „Curricu:lr Klausurplan": `CURRICULR_KLAUSURPLAN_SPA_URL` und `CURRICULR_KLAUSURPLAN_GROUPS`.

These are never echoed, never committed. Tests mock them with `define()` at the top.

## Language

- Identifiers and new code comments: English (existing German comments stay). WP admin UI strings: German
- WordPress Coding Standards for PHP style
