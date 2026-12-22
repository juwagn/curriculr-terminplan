# IServ-SSO einrichten (Administrator)

Diese Anleitung verbindet den Curriculr-Planner über IServ-Single-Sign-On mit
dem WordPress-Plugin. Voraussetzung: Admin-Zugang zu IServ und zur
`wp-config.php` des WordPress-Servers.

## 1. IServ-Client anlegen

1. In IServ: **Verwaltung → System → Single-Sign-On → Hinzufügen**.
2. **Name:** z. B. `Curriculr-Planner`.
3. **Gruppen-/Rollenrechte:** nur die berechtigte(n) Gruppe(n) freigeben, z. B.
   `Schulleitung` (Gruppenfilter #1 am IServ).
4. **Scopes:** `openid`, `profile`, `iserv:groups`.
5. **Grant-Type:** Authorization Code.
6. **Redirect-URI:** exakt den Wert eintragen, den das Plugin im System-Tab unter
   „IServ-SSO" anzeigt (Form: `https://<wp-host>/wp-json/curriculr/v1/auth/callback`).
7. **Client-ID** und **Client-Secret** notieren.

## 2. wp-config.php befüllen

```php
define( 'CURRICULR_ISERV_BASE_URL',     'https://<schule>.iserv.de' ); // ohne /iserv
define( 'CURRICULR_ISERV_CLIENT_ID',    '<client-id>' );
define( 'CURRICULR_ISERV_CLIENT_SECRET','<client-secret>' );
define( 'CURRICULR_APP_TOKEN_KEY',      '<32+ zufällige Zeichen>' );
define( 'CURRICULR_SPA_URL',            'https://juwagn.github.io/curriculr-planner/' );
define( 'CURRICULR_ALLOWED_GROUPS',     'Schulleitung' ); // Komma-Liste
// optional: define( 'CURRICULR_APP_TOKEN_TTL', 1800 );
```

> `CURRICULR_APP_TOKEN_KEY` per `wp_generate_password()` o. ä. erzeugen; geheim halten.

## 3. Prüfen

1. WP-Admin → Plugin-Einstellungen → **System-Tab → IServ-SSO**: alle vier
   Konstanten müssen „gesetzt" zeigen, die Redirect-URI muss mit der in IServ
   registrierten übereinstimmen.
2. Test-Login mit einem Konto der freigegebenen Gruppe (ab M3 in der SPA verfügbar).
3. Konto **außerhalb** der Gruppe testen → muss abgewiesen werden (Gruppenfilter #2).

## Schnittstelle für Apps: Anmeldung mit dem Browser-Tab verbinden

Dieser Abschnitt richtet sich an Entwicklerinnen und Entwickler angebundener Apps.
Die Verbindung ist freiwillig. Apps ohne `challenge` und `verifier` melden sich
an wie bisher.

1. Die App erzeugt je Anmeldung einen `verifier`: 32 Zufallsbytes als base64url
   ohne `=`. Sie behält ihn im `sessionStorage` des Tabs.
2. Die App berechnet die `challenge`: SHA-256 über die ASCII-Zeichen des
   `verifier`, als base64url ohne `=`.
3. Die App öffnet `GET /wp-json/curriculr/v1/auth/login?app=<key>&challenge=<challenge>`.
4. Nach der Rückkehr liest die App den Einmal-Code aus `#auth=…`.
   Liegt im Tab kein `verifier`, sendet sie keine Anfrage an `/auth/token`.
   Sie verwirft den Code und startet die Anmeldung neu.
5. Die App sendet `POST /wp-json/curriculr/v1/auth/token` mit
   `{"exchange": "<code>", "verifier": "<verifier>"}` und löscht den `verifier`.

Beide Werte haben genau 43 Zeichen aus `A–Z`, `a–z`, `0–9`, `_` und `-`.
Der Einmal-Code gilt 60 Sekunden und für einen einzigen Versuch.

| Anfrage | Antwort |
|---|---|
| Login mit ungültiger oder leerer `challenge` | 400 `bad_challenge` |
| Login mit `challenge`, danach passender `verifier` | 200 mit `token` |
| Login mit `challenge`, danach `verifier` fehlt oder passt nicht | 401 `invalid_or_expired` |
| Login ohne `challenge`, danach kein `verifier` | 200 mit `token` |
| Login ohne `challenge`, danach mit `verifier` | 401 `invalid_or_expired` |

Nach einer Antwort 401 startet die App die Anmeldung neu, mit neuem `verifier`.
Sie wiederholt den Austausch nicht ohne `verifier`.

## Sicherheitshinweise

- Client-Secret und App-Token-Schlüssel nur in `wp-config.php`, nie in der DB,
  nie im Repository.
- Redirect-URI exakt registrieren (keine Wildcards).
- App-Token ist kurzlebig (Default 30 Min) und lebt im Browser nur im RAM.

Referenzen:
- IServ SSO (Verwaltung): https://doku.iserv.de/manage/system/sso/
- IServ OAuth/OpenID (Entwickler): https://doku.iserv.de/development/oauth/
