# Fremde Bestandteile

Curricu:lr Terminplan steht unter GPL 2 oder später. Diese Bestandteile haben eigene Lizenzen:

| Bestandteil | Verwendung | Lizenz | Lizenztext |
|---|---|---|---|
| [Inter](https://github.com/rsms/inter) (Paket `@fontsource/inter`) | Schrift in `plugin/assets/fonts/`, `website/assets/fonts/` und im Konverter | SIL Open Font License 1.1 | `plugin/assets/licenses/inter-OFL-1.1.txt`, `website/assets/fonts/inter-OFL-1.1.txt` |
| [Lucide](https://lucide.dev) 0.395 | Symbole in `gsh_tp_icon()` | ISC, Teile aus Feather unter MIT | `plugin/assets/licenses/lucide-ISC.txt` |
| [SheetJS](https://sheetjs.com) 0.20.3 | Excel-Import und -Export im Konverter (`konverter/` und `website/downloads/`) | Apache 2.0 | im Konverter enthalten (`third-party-licenses`) |

SheetJS ist unverändert von `https://cdn.sheetjs.com/xlsx-0.20.3/` übernommen. Das npm-Paket `xlsx` endet bei 0.18.5 und enthält bekannte Sicherheitslücken.
