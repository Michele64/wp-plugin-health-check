# Plugin-Zustandsprüfung (wp-plugin-health-check)

Aktuelle Version: **1.2.0** (Schema `major.minor.patch`; Versionsnummer steht im Plugin-Header und wird per `./bump-version.sh <x.y.z>` in `readme.txt` und alle `readme-{locale}.txt` übernommen).

## Zweck

Prüft alle installierten Plugins gegen das WordPress.org-Verzeichnis und meldet geschlossene/verwaiste Plugins, lange nicht gepflegte Plugins und Plugins, die nur mit einer älteren WordPress-Version getestet wurden.

## Ablauf der automatischen Prüfung (ab 1.2.0)

| Zeitpunkt | Was passiert |
|---|---|
| Aktivierung | `ensure_schedule()` plant den wiederkehrenden Cron (`pzp_weekly_scan`, Intervall laut Einstellung) und einen einmaligen Erstlauf (`pzp_initial_scan`, +1 Minute). |
| Cron-Lauf | `run_cron_scan()` → `scan('auto')` → Bericht speichern → `maybe_notify()`. |
| Jeder Admin-Aufruf | `maybe_upgrade()` übernimmt Altdaten (einmal je Version) und ruft `ensure_schedule()` auf: fehlenden/falschen Cron neu planen, Erstlauf planen falls noch nie geprüft, bei ausgeschalteter Auto-Prüfung alles abräumen. Das deckt auch Updates über den Update-Checker ab, bei denen der Aktivierungs-Hook nicht läuft. |
| Frequenzwechsel | Nächster Lauf = Zeitpunkt des letzten Berichts + Intervall (mindestens 5 Minuten ab jetzt), damit nicht sofort doppelt geprüft wird. |
| Deaktivierung | Cron-Einträge, Zwischenstände, Sperre und Bericht werden entfernt. |
| Löschen | `uninstall.php` entfernt zusätzlich Einstellungen und Zustand. |

Ein Sperr-Transient (`pzp_scan_lock`, 10 Minuten) verhindert, dass Cron und ein vollständiger manueller Lauf gleichzeitig prüfen.

### E-Mail

Nach jedem automatischen Lauf wird bei Plugins mit „Handlungsbedarf" gemailt. Mit **„Nur mailen, wenn neue Befunde hinzugekommen sind"** (Standard) geht die Mail nur raus, wenn mindestens ein kritisches Plugin neu dazugekommen ist (Merkliste im Zustand `pzp_state`). Ist nichts mehr kritisch, wird die Merkliste geleert.

### WP-Cron-Hinweis

WP-Cron läuft nur bei Seitenaufrufen. Bei wenig Verkehr oder gesetztem `DISABLE_WP_CRON` einen System-Cron einrichten, der `wp-cron.php` regelmäßig aufruft, z. B.:

```
*/15 * * * * curl -s https://example.org/wp-cron.php?doing_wp_cron >/dev/null
```

Die Einstellungsseite warnt, wenn `DISABLE_WP_CRON` gesetzt oder der nächste Lauf mehr als einen Tag überfällig ist.

## „Jetzt prüfen" mit Fortschrittsanzeige

Per JavaScript wird Plugin für Plugin über `admin-ajax.php` geprüft (`pzp_scan_start` → `pzp_scan_step` je Plugin → `pzp_scan_finish`). Zwischenergebnisse liegen im Transient `pzp_scan_partial`. Ohne JavaScript greift das normale Formular (`scan('manual')`).

## Einstellungen (Option `pzp_settings`)

| Schlüssel | Standard | Bedeutung |
|---|---|---|
| `notice_months` | 12 | Ab so vielen Monaten ohne Update: „Prüfen" |
| `stale_months` | 24 | Ab so vielen Monaten ohne Update: „Handlungsbedarf" |
| `auto_scan` | 1 | Automatische Prüfung an/aus |
| `scan_frequency` | `weekly` | `daily`, `weekly`, `monthly` |
| `email_notify` | 1 | Mail bei Handlungsbedarf |
| `email_only_new` | 1 | Nur bei neuen Befunden mailen |
| `email_to` | Admin-E-Mail | Kommagetrennte Empfänger |

Weitere gespeicherte Daten: `pzp_report_data` (letzter Bericht, kein Autoload), `pzp_state` (Version, letzter Auto-Lauf, gemeldete Plugins).

**Migration von < 1.2.0:** Dort hing die automatische Prüfung am E-Mail-Haken. `auto_scan` wird daher aus `email_notify` und `scan_frequency` aus `email_frequency` abgeleitet; der Bericht wandert vom Transient `pzp_report` in die Option.

## Optionales GitHub-Token

Gegen 403-Fehler des Update-Checkers (Rate-Limit bei Shared-Hosting-IPs) in der `wp-config.php`:

```php
define( 'WPHC_GITHUB_TOKEN', 'github_pat_...' );
```

## Dateien

- `wp-plugin-health-check.php` – gesamte Plugin-Logik
- `uninstall.php` – Aufräumen beim Löschen
- `languages/` – `.pot`, `.po`, `.mo` für en_US, en_GB, da_DK, it_IT, fr_FR
- `readme.txt`, `readme-{locale}.txt` – Quelle für das „Details anzeigen"-Popup (lokalisiert)
- `vendor/plugin-update-checker/` – Updates über GitHub
- `bump-version.sh` – Version in Header und allen readmes setzen

## Neue Texte übersetzen

Quelltexte sind deutsch. Neue Strings in der `.pot` ergänzen, in den `.po` übersetzen und zu `.mo` kompilieren (`msgfmt` oder `polib`).
