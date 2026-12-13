# Plugin-Zustandsprüfung (wp-plugin-health-check)

**Version:** 1.4.0

Versionierung nach Schema `major.minor.patch`. Die Version wird beim Entwickeln von Hand an allen Stellen eingetragen: Plugin-Header, `Stable tag` in `readme.txt` und allen `readme-{locale}.txt` sowie die Zeile `**Version:**` in `README.md` und in dieser Datei. `./release.sh` liest sie nur, prüft die Übereinstimmung und veröffentlicht.

## Zweck

Prüft alle installierten Plugins gegen das WordPress.org-Verzeichnis und meldet geschlossene/verwaiste Plugins, lange nicht gepflegte Plugins und Plugins, die nur mit einer älteren WordPress-Version getestet wurden.

## Ablauf der automatischen Prüfung (ab 1.2.0)

| Zeitpunkt | Was passiert |
|---|---|
| Aktivierung | `ensure_schedule()` plant den nächsten Termin (`pzp_weekly_scan`, einmaliges Ereignis) und einen einmaligen Erstlauf (`pzp_initial_scan`, +1 Minute). |
| Cron-Lauf | `run_cron_scan()` plant zuerst den übernächsten Termin (`schedule_next()`), dann `scan('auto')` → Bericht speichern → `maybe_notify()`. |
| Jeder Admin-Aufruf | `maybe_upgrade()` übernimmt Altdaten (einmal je Version) und ruft `ensure_schedule()` auf: fehlenden, veralteten (Einstellung geändert) oder alten wiederkehrenden Cron (< 1.3.0) neu als einmaligen Termin planen, Erstlauf planen falls noch nie geprüft, bei ausgeschalteter Auto-Prüfung alles abräumen. Das deckt auch Updates über den Update-Checker ab, bei denen der Aktivierungs-Hook nicht läuft. |
| Einstellung geändert | Die Signatur aus Intervall/Uhrzeit/Wochentag/Monatstag (`schedule_sig` im Zustand) weicht ab → nächster Termin wird neu berechnet (`next_run()`, in der Zeitzone der Website, strikt nach „jetzt"). |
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

## Plugins mit eigenem Update-Weg

Hat ein Plugin im Header `Update URI` einen anderen Host als wordpress.org (z. B. `https://github.com/Michele64/<repo>`), setzt `scan_item()` `source = custom`, Stufe `info` und fragt die WordPress.org-API gar nicht erst ab. Angezeigt wird „Eigener Update-Weg" statt „Externe Quelle". WordPress selbst fragt für solche Plugins ebenfalls nicht bei wordpress.org nach (ab 5.8). Dieses Plugin trägt deshalb selbst `Update URI: https://github.com/Michele64/wp-plugin-health-check` im Header.

## „Jetzt prüfen" mit Fortschrittsanzeige

Per JavaScript wird Plugin für Plugin über `admin-ajax.php` geprüft (`pzp_scan_start` → `pzp_scan_step` je Plugin → `pzp_scan_finish`). Zwischenergebnisse liegen im Transient `pzp_scan_partial`. Ohne JavaScript greift das normale Formular (`scan('manual')`).

## Einstellungen (Option `pzp_settings`)

| Schlüssel | Standard | Bedeutung |
|---|---|---|
| `notice_months` | 12 | Ab so vielen Monaten ohne Update: „Prüfen" |
| `stale_months` | 24 | Ab so vielen Monaten ohne Update: „Handlungsbedarf" |
| `auto_scan` | 1 | Automatische Prüfung an/aus |
| `scan_frequency` | `weekly` | `daily`, `weekly`, `monthly` |
| `scan_time` | `03:00` | Uhrzeit (HH:MM, Zeitzone der Website) |
| `scan_weekday` | 1 | Wochentag bei `weekly` (1 = Montag … 7 = Sonntag) |
| `scan_monthday` | 1 | Tag im Monat bei `monthly` (1–28, damit der Termin in jedem Monat existiert) |
| `email_notify` | 1 | Mail bei Handlungsbedarf |
| `email_only_new` | 1 | Nur bei neuen Befunden mailen |
| `email_to` | Admin-E-Mail | Kommagetrennte Empfänger |

Weitere gespeicherte Daten: `pzp_report_data` (letzter Bericht, kein Autoload), `pzp_state` (Version, letzter Auto-Lauf, gemeldete Plugins, Zeitplan-Signatur).

Die Uhrzeit ist der früheste Startzeitpunkt: WP-Cron startet die Prüfung beim ersten Seitenaufruf danach (oder per System-Cron). Zeitangaben werden mit `wp_date()` in der Zeitzone der Website angezeigt (`date_i18n()` würde echte Zeitstempel um den Zeitzonen-Offset verschieben).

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
- `release.sh` – prüft, dass die Version überall gleich steht (ändert keine Dateien), committet, pusht und erstellt das Release `v<Version>` mit Changelog-Text (`--yes`, `--release`, `--check`)
- `.gitignore` – hält ZIPs, Editorreste und Zugangsdaten aus dem Repo
- `.gitattributes` – `export-ignore`: Doku, Skript und `.po`/`.pot` bleiben im Repo, kommen aber nicht ins Release-ZIP

## Neue Texte übersetzen

Quelltexte sind deutsch. Neue Strings in der `.pot` ergänzen, in den `.po` übersetzen und zu `.mo` kompilieren (`msgfmt` oder `polib`).
