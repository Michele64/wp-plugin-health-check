# Plugin-Zustandsprüfung (wp-plugin-health-check)

**Version:** 1.5.9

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

Nach jedem automatischen Lauf wird bei Plugins mit „Handlungsbedarf" gemailt. Mit **„Nur mailen, wenn neue Befunde hinzugekommen sind"** (Standard) geht die Mail nur raus, wenn mindestens ein kritisches Plugin neu dazugekommen ist (Merkliste im Zustand `pzp_state`). Ist nichts mehr kritisch, wird die Merkliste geleert. Seit 1.5.2 steht unter der Befundliste außerdem die Umgebung der Website (`WordPress x.y.z / PHP x.y.z`); die Mail-Zeile wird nicht übersetzt.

### Umgebung (ab 1.5.4)

Die Berichtsseite enthält über der Plugin-Tabelle die Tabelle „Umgebung" (WordPress, PHP) mit Version, Empfohlen, Zustand und Befund. Die Werte werden bei jedem Seitenaufruf live bewertet und nicht im Bericht gespeichert. Quellen wie bei „Website-Zustand": WordPress über den von WordPress selbst gepflegten Transient `update_core` (Hauptversion neuer = „Prüfen", Wartungs-/Sicherheitsupdate offen = „Handlungsbedarf"), PHP über `wp_check_php_version()` (api.wordpress.org; kein Sicherheitssupport oder unter WordPress-Minimum = „Handlungsbedarf", nur noch Sicherheitsupdates = „Prüfen"). Es gibt keine Verbindung zu zusätzlichen Hosts und keinen neuen Endpunkt.

Ab 1.5.5 zählen Zeilen mit „Handlungsbedarf" (WordPress/PHP) bei der E-Mail wie kritische Plugins: Sie stehen in der Mail, werden mit dem Schlüssel `env:wordpress` bzw. `env:php` in der Merkliste geführt (Option „nur bei neuen Befunden" gilt auch hier), und ohne kritische Plugins lautet der Betreff „WordPress/PHP braucht Aufmerksamkeit".

### WP-Cron-Hinweis

WP-Cron läuft nur bei Seitenaufrufen. Bei wenig Verkehr oder gesetztem `DISABLE_WP_CRON` einen System-Cron einrichten, der `wp-cron.php` regelmäßig aufruft, z. B.:

```
*/15 * * * * curl -s https://example.org/wp-cron.php?doing_wp_cron >/dev/null
```

Die Einstellungsseite warnt, wenn `DISABLE_WP_CRON` gesetzt oder der nächste Lauf mehr als einen Tag überfällig ist.

## Plugins mit eigenem Update-Weg (Header `Update URI`)

Zeigt `Update URI` auf einen anderen Host als wordpress.org, fragt `scan_item()` die WordPress.org-API nicht ab (ein Treffer mit gleichem Ordnernamen wäre ein anderes Plugin). WordPress selbst fragt für solche Plugins ab 5.8 ebenfalls nicht bei wordpress.org nach.

- **`github.com/<owner>/<repo>`:** `github_info()` liest den Zeitpunkt des letzten Releases aus `https://github.com/<owner>/<repo>/releases.atom` und `Tested up to` aus `raw.githubusercontent.com/<owner>/<repo>/<tag>/readme.txt`. Beide Quellen zählen nicht gegen das API-Limit (60/Stunde je IP ohne Token). Nur ohne Release wird `api.github.com/repos/<owner>/<repo>` (`pushed_at`) als Rückfall genutzt, mit `WPHC_GITHUB_TOKEN`, falls definiert. Danach bewertet `evaluate_age()` genau wie bei Verzeichnis-Plugins (`notice_months`, `stale_months`, „Getestet bis"). `source = github`, Anzeige „Gepflegt" / „Prüfen" / „Handlungsbedarf".
- **GitHub nicht erreichbar** (404, privat, Timeout): Stufe `info`, `source = custom`, Anzeige „Eigener Update-Weg" — kein Alarm.
- **Anderer Host:** Stufe `info`, `source = custom`, nicht bewertet.

Dieses Plugin trägt `Update URI: https://github.com/Michele64/wp-plugin-health-check` im Header und wird so nach denselben Kriterien bewertet wie jedes Verzeichnis-Plugin. Voraussetzung ist ein Release samt `readme.txt` mit `Tested up to` im Tag.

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
- `languages/` – `.pot`, `.po`, `.mo` für de_DE, da_DK, it_IT, fr_FR, es_ES, pt_BR, nl_NL, pl_PL, ja, zh_CN (Quellsprache der Texte ist Englisch)
- `readme.txt`, `readme-{locale}.txt` – Quelle für das „Details anzeigen"-Popup (lokalisiert)
- `lib/plugin-update-checker/` – Plugin Update Checker 6.x, Updates über GitHub-Releases (wird nur im Backend, bei Cron und in WP-CLI geladen, siehe `pzp_init_updater()`, Init-Priorität 20; Popup „Details ansehen“ zeigt die lokalisierte `readme-{locale}.txt` über `pzp_localize_plugin_info()`)
- `release.sh` – prüft, dass die Version überall gleich steht (ändert keine Dateien), committet, taggt, pusht und erstellt das GitHub-Release `v<Version>` mit ZIP-Asset (Ordner im ZIP ohne Versionsnummer)
- `.gitignore` – hält ZIPs, Editorreste und Zugangsdaten aus dem Repo
- `.gitattributes` – `export-ignore`: Doku, Skript und `.po`/`.pot` bleiben im Repo, kommen aber nicht ins Release-ZIP

## Neue Texte übersetzen

Quelltexte sind Englisch, Deutsch ist die Übersetzung `de_DE`. Neue Strings in der `.pot` ergänzen, in den `.po` übersetzen und zu `.mo` kompilieren (`msgfmt` oder `polib`).

## Versionsverlauf (Auszug)

- **1.5.9** – Bugfixes: `wp_date()` statt `date_i18n()` für Zeitzonen-korrekte Datumsanzeige, englischer SLUG für Admin-URL, entferntes veraltetes `vendor/`-Verzeichnis (PUC v5.7), englischer Code-Kommentar.
- **1.5.8** – Neu: Übersetzungen für Spanisch, Portugiesisch (Brasilien), Niederländisch, Polnisch, Japanisch und Chinesisch samt lokalisierten `readme-<locale>.txt`.
- **1.5.7** – Englisch als Quellsprache, Anzeigename „Plugin Health Check“, Update-Checker 6.x.
