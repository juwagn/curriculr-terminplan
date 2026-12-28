# SOP: Curriculr-Sync — Schuljahreswechsel und Ersteinrichtung

## Voraussetzungen

- WordPress-Plugin curriculr-terminplan ≥ v4.8.0 aktiv
- Curriculr Planner unter https://juwagn.github.io/curriculr-planner/ erreichbar
- WP Application Password für Planner-User generiert

## Neues Schuljahr einrichten

1. **WP-Admin → Terminplan → Einstellungen → Schuljahr-Profile**:
   Neues Schuljahr-Profil anlegen (z.B. `sj_2027_28`), iCal-URL zunächst leer lassen.

2. **WP-Admin → System-Tab → Profil-Zuordnung**:
   Schuljahr-Schlüssel `sj_2027_28` dem neuen Profil zuordnen. Speichern.

3. **Planner → Einstellungen → WordPress-Tab**:
   Schuljahr-Schlüssel auf `sj_2027_28` setzen. Verbindung prüfen.

4. **Planner → neues Schuljahr per Wizard anlegen** → Termine eingeben.

5. **Stage → Öffentlich schalten**: WP-Profil erhält automatisch die Feed-URL.

6. **IServ**: Neues Kalender-Abo mit der neuen Feed-URL anlegen.
   Die neue Feed-URL steht im Planner → Einstellungen → WordPress-Tab → Feed-URL.

7. **E2E-Test**: Einen Testtermin einfügen → WP-Anzeige + IServ prüfen → löschen.

## Neues Schuljahr sichtbar machen

Vom Planer angelegte Kalender beginnen als Entwurf und sind für Besucher nicht sichtbar.

1. **Als aktives Schuljahr setzen**: Der Kalender „Alle Termine“ erscheint auf der Website.
2. Gruppenkalender einzeln mit **Als beschlossen markieren** freigeben, wenn eine Seite sie über `schuljahr="…"` einbindet.
3. Soll ein weiteres Schuljahr wählbar sein: **Für den Umschalter freigeben**.

## Kalender-Links erneuern

Siehe [Kalender-Links erneuern](anleitung/kalender-links-erneuern.md). Danach alle Abos des Schuljahres neu einrichten, auch in IServ.

## Unterjährige Änderung

1. Termin im Planner ändern.
2. Automatischer debounced Sync (alle 2–5 s nach letzter Änderung, falls Stage = Öffentlich).
3. WP-Anzeige aktualisiert sich automatisch. IServ beim nächsten Pull-Intervall.

## Stage-Workflow

| Stage | Bedeutung | Wer sieht es |
|---|---|---|
| Entwurf | In WordPress gespeichert, nicht veröffentlicht | Alle mit Zugang zum Planer oder zum Link der Entwurf-Vorschau |
| Genehmigt („Intern“) | Intern abgestimmt, nicht veröffentlicht | wie Entwurf |
| Öffentlich | Dieser Stand erscheint auf der Website und in den Kalender-Abos | Alle |

- Website und Abos zeigen immer den zuletzt als „Öffentlich“ gesendeten Stand.
- Spätere Entwürfe ändern daran nichts. Sie erscheinen in der Entwurf-Vorschau.
- Einen Plan entfernen: **Einstellungen → Schul-Terminplan → Von der Website nehmen**.
- Der Planer bietet derzeit keinen Weg von „Öffentlich“ zurück zu „Entwurf“. Ein öffentlicher Plan wird mit jedem Senden veröffentlicht.

## Troubleshooting

**Änderungen erscheinen nicht auf der Website:**
- Prüfen: Welche Version steht beim Schuljahr unter „Website und Kalender-Abos“? Ist sie älter, den Plan im Planer **Öffentlich schalten**.

**Anzeige aktualisiert sich nicht nach „Öffentlich schalten":**
- WP-Admin → Terminplan → Synchronisierung → „Jetzt aktualisieren" für das betroffene Profil.
- Prüfen: WP-Admin → System → Profil-Zuordnung korrekt gesetzt?

**IServ zeigt keine neuen Termine:**
- IServ-Admin → Kalender → Abo manuell synchronisieren.
- Prüfen: Feed-URL im IServ-Abo identisch mit der Adresse unter **Einstellungen → Schul-Terminplan**? Nach dem Erneuern der Kalender-Links gilt die alte Adresse nicht mehr.

**Planner zeigt „Verbindungsfehler":**
- WP-Admin → Einstellungen → Permanentlinks → Speichern (erneuert REST-Routen).
- CORS: Erlaubte Planner-Adresse im System-Tab korrekt?
- Application Password nicht abgelaufen/widerrufen?
