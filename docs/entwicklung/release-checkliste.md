# Release-Checkliste

Ein automatischer Release-Ablauf (`release.yml`) ist nicht eingerichtet. Das Paket wird von Hand gebaut.

## Vorbereiten

- [ ] CI auf `main` ist grün.
- [ ] Neue Version festgelegt: Fehler behoben = PATCH, neue Funktion = MINOR, Bruch bei REST, Datenbank, Shortcode oder Einstellung = MAJOR.
- [ ] Version an allen fünf Stellen gesetzt (siehe `CLAUDE.md`, Abschnitt „Versioning“).
- [ ] Changelog aus Sicht der Nutzenden geschrieben. Bei MAJOR mit Abschnitt „Was Sie beim Update tun müssen“.
- [ ] Anleitungen in `docs/anleitung/` für neue sichtbare Funktionen ergänzt.
- [ ] Bei Datenbankänderung: Schema-Version erhöht, Änderung nur additiv.

## Prüfen

- [ ] ZIP gebaut (siehe `CLAUDE.md`, Abschnitt „Plugin ZIP Deployment“).
- [ ] ZIP in einer Testumgebung installiert; Plugin zeigt die neue Version.
- [ ] Terminplan, Kiosk und Anmeldung über IServ funktionieren.
- [ ] Bei Oberflächenänderungen: Desktop, Mobilgerät, Dunkelmodus und Druck angesehen.

## Veröffentlichen

Nur auf ausdrückliche Anweisung.

- [ ] Commit `chore: release vX.Y.Z` über einen Pull Request nach `main` gebracht.
- [ ] Tag `vX.Y.Z` gesetzt und gepusht.
- [ ] GitHub Release mit Changelog-Abschnitt und ZIP angelegt.
- [ ] Datensicherung in WordPress erstellt, dann ZIP hochgeladen.
