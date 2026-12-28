# AGENTS.md

This file provides guidance to Codex (Codex.ai/code) when working with code in this repository.

---

## Core Principles

- **Simplicity First**: Make every change as simple as possible. Impact minimal code.
- **Root Causes**: Fix the cause of a problem, not its symptom.
- **Minimal Impact**: Changes should only touch what's necessary. Avoid introducing bugs.

---

## Workflow Orchestration

### 1. Subagents
- Subagents cost time and tokens: each one rebuilds context and reports back. Use them only for large, independent pieces, such as a wide multi-file investigation
- Do work that takes a handful of tool calls yourself, including checking your own changes
- Brief a subagent fully the first time, and don't redo its work

### 2. Lessons
- When a user correction will matter in later sessions, add the rule and its reason to `tasks/lessons.md`. Leave out one-off slips

### 3. Verification Before Done
- Before reporting a change as done, run `php -l` on the changed PHP files and the matching tests in `tests/curriculr/`, and report the results

### 4. Autonomous Bug Fixing
- When given a bug report: just fix it. Don't ask for hand-holding
- Point at logs, errors, failing tests - then resolve them
- Zero context switching required from the user
- Go fix failing CI tests without being told how

---

## Task Management

1. **Plan**: For larger changes, write a plan to `docs/plans/JJJJ-MM-TT-<thema>.md`; track open items in `tasks/todo.md`
2. **Check In**: Ask before merging to `main`, tagging or publishing a release, deploying to WordPress, deleting data, or changing the database schema. Start everything else without asking
3. **Track Progress**: Mark items complete as you go
4. **Explain Changes**: High-level summary at each step
5. **Document Results**: Add review section to `tasks/todo.md`

---

## Projektstruktur

- `plugin/gsh-terminplan.php` – Hauptdatei (Admin-UI, Shortcode, iCal, Inline-JS und -CSS); lädt `curriculr-auth.php`, `curriculr-guard.php`, `curriculr-data-layer.php` (darin `curriculr-feed-links.php` und `curriculr-publishing.php`) und `curriculr-year-calendar.php`
- `plugin/assets/css/gsh-terminplan.css` – Stylesheet für alles neue CSS (nie neues Inline-CSS in PHP)
- `Backup/` – ältere Versionen (nicht anfassen)
- `konverter/` – standalone HTML-Tool (unabhängig vom Plugin)
- `prompts/` – Implementierungs-Prompts für Features
- `tasks/todo.md` – aktuelle Aufgabenliste (wird von Codex verwaltet)
- `tasks/lessons.md` – gelernte Lektionen (wird von Codex nach Korrekturen aktualisiert)

---

## Kein Build-System

Kein npm, kein Composer, keine Kompilierung. Änderungen direkt in den Quelldateien vornehmen und in WordPress hochladen.

## PHP-Syntaxprüfung

Nach jeder PHP-Änderung ausführen:
```bash
for f in plugin/*.php; do php -l "$f"; done
```
Kein Deployment ohne sauberes `No syntax errors detected`.

---

## Versioning – alle fünf Stellen müssen immer synchron sein

1. Plugin-Header: `Version: X.Y.Z`
2. `define('GSH_TP_VERSION', 'X.Y.Z')`
3. `gsh_tp_changelog()` – neuen Eintrag oben einfügen
4. Changelog im Plugin-Header-Kommentar
5. `CHANGELOG.md`: `## [Unreleased]` → `## [X.Y.Z] – JJJJ-MM-TT`, darüber ein neuer leerer Abschnitt `## [Unreleased]`

Bump-Regel: Bugfix → patch, neues Feature → minor, Breaking Change → major.

---

## CSS-Regel (strikt)

Alles CSS ausschließlich in `plugin/assets/css/gsh-terminplan.css`. Niemals CSS in PHP-Heredocs oder Inline-Strings.

---

## Architektur (`gsh-terminplan.php`)

| Sektion | Bereich | Schlüsselfunktionen |
|---------|---------|---------------------|
| 0 | Profil-Hilfsfunktionen | `gsh_tp_get_profiles`, `gsh_tp_active_profile_id`, `gsh_tp_maybe_migrate` |
| 1 | Admin-UI + Tab-System | `gsh_tp_settings_page`, `gsh_tp_render_profile_tab`, `gsh_tp_render_kategorien_tab`, `gsh_tp_render_system_tab` |
| 2 | iCal-Abruf/Cache | `gsh_tp_fetch_ical($pid)`, `gsh_tp_fetch_sync($pid)`, `gsh_tp_do_refresh($pid)` |
| 3 | Schulwochen/Quartale | `gsh_tp_quartale($pid)`, `gsh_tp_current_q($pid)` |
| 5 | Shortcode | `gsh_tp_shortcode` – Attribut `schuljahr=`, URL-Param `?sj=` |
| 9 | Deaktivierung/Deinstallation | Profil-aware Cleanup |

---

## Datenmodell

- Quelle ist `gsh_tp_schoolyears` (serialisiertes Array, autoload=true, max. 5 Schuljahre). Pro Schuljahr: `key`, `is_active`, `created`, `shared` (`cache_duration`, `quartal_grenzen`, `schuljahr_start`) und `calendars[]` (`group`, `label`, `ical_url`, `is_draft`, `managed`, `orphaned`)
- `gsh_tp_get_profiles()` leitet daraus die flachen Profile ab (`id`, `label`, `ical_url`, …). `gsh_tp_profiles` ist nur noch Rückfall für Installationen vor der Migration
- Cache-Keys pro Profil: `gsh_tp_ical_{pid}`, `gsh_tp_backup_{pid}`, `gsh_tp_fresh_{pid}` (Transient), `gsh_tp_sync_{pid}`, `gsh_tp_snap_{pid}` (Transient), `gsh_tp_chg_{pid}` (Transient)

---

## Kategorien

- `GSH_TP_DEFAULT_CATEGORIES` – 7 Standardkategorien, jede mit `id`, `label`, `color`, `slug`, `keywords[]`
- `id` ist immutabel (Anker für Keyword-Matching)
- `slug` wird aus `label` generiert (Umlaut-Normalisierung: ä→ae etc.) – CSS-Klasse + Filter-Key
- Keyword-Matching: `gsh_tp_assign_categories_to_event()` liest `$cat['keywords']` – kein hardcodierter `match()`-Block

---

## Farb-Logik

- `gsh_tp_contrast_color($hex)` – WCAG-2.1-Luminanz (Schwellwert 0.179), gibt `#000000` oder `#ffffff` zurück
- `gsh_tp_color_derive($hex)` – erzeugt Pastel-`$bg` (12 % Original + 88 % Weiß), dann `$tx = gsh_tp_contrast_color($bg)`
- Reihenfolge im PHP: `gsh_tp_contrast_color` muss **vor** `gsh_tp_color_derive` stehen

---

## Icon-System

`gsh_tp_icon($name, $size)` – SVG-Pfade in `$paths`-Array. Gibt `''` zurück für unbekannte Namen → immer prüfen, ob ein neuer Icon-Name im Array registriert ist.

---

## Bereiche, die nicht verändert werden sollen

- iCal-Parser: `gsh_tp_parse_events`, `gsh_tp_parse_event`
- Date-Index: `gsh_tp_build_date_index`, `gsh_tp_day_events`
- Tabellen-Rendering
- PDF-Export
- Change-Notification-System
- Hauptfunktionen `gsh_tp_js()` und `gsh_tp_css()` (strukturell)

---

## Sprache

- Code-Bezeichner: Englisch
- Neue Code-Kommentare: Englisch (vorhandene deutsche Kommentare bleiben)
- WordPress Coding Standards