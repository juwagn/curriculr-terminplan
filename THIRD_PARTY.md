# Fremde Bestandteile

Curricu:lr Terminplan steht unter GPL 2 oder später. Diese Bestandteile haben eigene Lizenzen:

| Bestandteil | Verwendung | Lizenz | Lizenztext |
|---|---|---|---|
| [Inter](https://github.com/rsms/inter) (Paket `@fontsource/inter`) | Schrift in `plugin/assets/fonts/` und `website/assets/fonts/` | SIL Open Font License 1.1 | `plugin/assets/licenses/inter-OFL-1.1.txt`, `website/assets/fonts/inter-OFL-1.1.txt` |
| [Lucide](https://lucide.dev) 0.395 | Symbole in `gsh_tp_icon()` | ISC, Teile aus Feather unter MIT | `plugin/assets/licenses/lucide-ISC.txt` |

## Zur Laufzeit nachgeladen

Der Konverter (`konverter/Terminplan_Konverter.html` und die Fassung unter `website/downloads/`) enthält diese Bestandteile nicht, sondern lädt sie beim Öffnen aus dem Internet:

| Bestandteil | Quelle | Lizenz |
|---|---|---|
| [SheetJS](https://sheetjs.com) 0.18.5 | `cdnjs.cloudflare.com` | Apache 2.0 |
| Schriften über Google Fonts | `fonts.googleapis.com` | SIL Open Font License 1.1 |
