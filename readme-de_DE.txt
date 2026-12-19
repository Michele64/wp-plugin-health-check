=== Plugin-Zustandsprüfung ===
Contributors: michelechesi
Tags: plugins, wartung, sicherheit, updates
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.5.9
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Prüft alle installierten Plugins gegen das WordPress.org-Verzeichnis und meldet geschlossene, verwaiste oder lange nicht mehr gepflegte Plugins.

== Description ==

Die Plugin-Zustandsprüfung durchsucht bei jedem Prüflauf alle installierten Plugins und gleicht sie mit dem WordPress.org-Verzeichnis ab. Dabei werden erkannt:

* Plugins, die aus dem Verzeichnis entfernt wurden (z. B. wegen Sicherheitslücken oder Richtlinienverstößen)
* Plugins, die seit vielen Monaten kein Update mehr erhalten haben
* Plugins, die nur mit einer deutlich älteren WordPress-Version getestet wurden

Die Ergebnisse erscheinen direkt als zusätzliche Spalte in der normalen Plugin-Übersicht sowie auf einer eigenen Berichtsseite unter **Werkzeuge → Plugin-Zustand**. Die Schwellenwerte für "Prüfen" und "Handlungsbedarf" lassen sich frei einstellen. Nach der Einrichtung prüft das Plugin von selbst: Der erste Durchlauf startet automatisch, danach läuft die Prüfung im eingestellten Abstand (täglich, wöchentlich oder monatlich) im Hintergrund. Die E-Mail-Benachrichtigung bei Handlungsbedarf ist standardmäßig aktiv und lässt sich in den Einstellungen anpassen oder deaktivieren.

**Hinweis zum "Getestet bis"-Wert:** Dieser Wert wird vom jeweiligen Plugin-Autor selbst gepflegt und von niemandem überprüft. Ein Befund dazu ist ein Hinweis, kein Beweis — das Datum des letzten Updates sagt in der Regel mehr über den tatsächlichen Pflegezustand aus.

== Installation ==

1. Die aktuelle ZIP-Datei aus dem [GitHub-Repository](https://github.com/Michele64/wp-plugin-health-check/releases) herunterladen
2. Unter **Plugins → Installieren → Plugin hochladen** hochladen, oder in `wp-content/plugins/` entpacken
3. Plugin aktivieren

Updates werden automatisch über das GitHub-Repository bezogen, kein zusätzlicher Update-Server nötig.

== Changelog ==

= 1.5.9 =
* Behoben: „Zuletzt aktualisiert"-Datum in der Plugin-Liste und Berichtstabelle nutzt jetzt die Zeitzone der Website (wp_date() statt date_i18n()).
* Die Admin-Seiten-URL verwendet jetzt den englischen Slug (tools.php?page=wp-plugin-health-check statt plugin-zustandspruefung).
* Die ungenutzte alte Plugin Update Checker v5.7 wurde aus dem Repository entfernt (das Plugin lädt v6.x aus lib/).
* Code-Kommentar ins Englische übersetzt.

= 1.5.8 =
* Übersetzungen ergänzt: Spanisch, Portugiesisch (Brasilien), Niederländisch, Polnisch, Japanisch und Chinesisch (vereinfacht).

= 1.5.7 =
* Englisch ist jetzt die Quellsprache und der Anzeigename lautet „Plugin Health Check“ (Deutsch, Dänisch, Italienisch und Französisch als Übersetzungen; auf Deutsch weiterhin „Plugin-Zustandsprüfung“); der Update-Checker wurde auf 6.x aktualisiert, und das Popup „Details ansehen“ fällt jetzt auch auf dieselbe Sprache zurück (z. B. zeigt de_AT den deutschen Text).

= 1.5.6 =
* Der Update-Checker wird nur noch im Backend, bei Cron und in WP-CLI geladen; im Frontend entfallen damit die Updater-Dateien pro Aufruf.

= 1.5.5 =
* Die E-Mail-Benachrichtigung meldet jetzt auch ein veraltetes WordPress oder PHP (Zustand „Handlungsbedarf" in der Tabelle „Umgebung"), nicht nur kritische Plugins. Wie bei Plugins gilt „nur bei neuen Befunden".

= 1.5.4 =
* Die Berichtsseite zeigt WordPress und PHP jetzt als Tabelle „Umgebung" mit Version, empfohlener Version, Zustand und Befund (Quelle: WordPress.org, wie „Website-Zustand"; keine zusätzlichen Hosts).

= 1.5.3 =
* Die Berichtsseite zeigt neben dem Zeitpunkt der letzten Prüfung jetzt auch die WordPress- und PHP-Version der Website.

= 1.5.2 =
* Die E-Mail-Benachrichtigung nennt jetzt zusätzlich die WordPress- und die PHP-Version der Website.

= 1.5.1 =
* Der Link „Plugin-Homepage" (Plugin-Liste und Details-Fenster) zeigt jetzt auf das GitHub-Repository statt auf chesi.net (Header „Plugin URI").

= 1.5.0 =
* Plugins auf GitHub werden jetzt nach denselben Kriterien bewertet wie Plugins aus dem WordPress.org-Verzeichnis: Das Datum des letzten Releases und „Tested up to" aus der readme.txt des Releases ersetzen die Verzeichnisdaten. Ein aktuell gepflegtes GitHub-Plugin erscheint damit als „Gepflegt", ein lange nicht aktualisiertes als „Prüfen" bzw. „Handlungsbedarf". Das gilt auch für die Plugin-Zustandsprüfung selbst.
* Die Abfrage nutzt den Release-Feed und raw.githubusercontent.com und belastet das strenge Abfragelimit der GitHub-API nicht; nur bei Repositories ohne Release wird die API (mit Token, falls definiert) als Rückfall genutzt.
* Ist GitHub nicht erreichbar, erscheint „Eigener Update-Weg" (Info) statt eines Alarms. Plugins mit Update URI auf einen anderen Host werden weiterhin nicht bewertet.
* Neue Texte auf Englisch, Dänisch, Italienisch und Französisch übersetzt.

= 1.4.0 =
* Plugins mit eigenem Update-Weg werden jetzt erkannt: Gibt ein Plugin im Header „Update URI" einen anderen Host als WordPress.org an (z. B. GitHub), erscheint es als „Eigener Update-Weg" statt als „Externe Quelle" und wird nicht gegen das WordPress.org-Verzeichnis geprüft. Das gilt auch für die Plugin-Zustandsprüfung selbst (Update URI auf ihr GitHub-Repository).
* Verhindert Fehltreffer, falls im Verzeichnis zufällig ein anderes Plugin mit gleichem Ordnernamen existiert.
* Neue Texte auf Englisch, Dänisch, Italienisch und Französisch übersetzt.

= 1.3.1 =
* Release-Paket verschlankt: Entwicklungsdateien (Versionsskript, README.md, Entwicklerdoku, .po/.pot-Quelldateien) sind nicht mehr im Download enthalten und landen damit nicht mehr auf den Websites. Keine Funktionsänderung.

= 1.3.0 =
* Prüfzeitpunkt einstellbar: Uhrzeit (Standard 03:00 Uhr, in der Zeitzone der Website), bei „wöchentlich" zusätzlich der Wochentag, bei „monatlich" der Tag im Monat (1–28). Der Zeitplan besteht jetzt aus einem einzelnen „nächsten Termin", der nach jedem Lauf neu berechnet wird, statt aus einem festen Intervall — so bleiben Uhrzeit, Wochentag und Monatstag exakt erhalten (auch bei Sommer-/Winterzeit).
* Bestehende Installationen werden beim ersten Aufruf des Dashboards auf den nächsten Termin nach den neuen Einstellungen umgestellt (Standard: Montag 03:00 Uhr bei „wöchentlich").
* Zeitangaben („Letzte Prüfung", „Nächster Lauf") werden jetzt in der Zeitzone der Website angezeigt; bisher konnten sie um die Zeitzonenverschiebung falsch sein.
* Der nächste Termin wird vor dem Lauf eingeplant, der Zeitplan bleibt also auch erhalten, wenn ein Lauf scheitert oder gesperrt ist.

= 1.2.1 =
* Kompatibilität: „Tested up to" auf WordPress 7.2 angehoben (7.2 erschien am 8. Dezember 2026). Keine Funktionsänderung.

= 1.2.0 =
* Automatische Prüfung: Nach der Einrichtung prüft das Plugin jetzt selbstständig. Der erste Durchlauf startet kurz nach der Aktivierung von allein, danach läuft die Prüfung im eingestellten Abstand (täglich, wöchentlich oder monatlich; Standard: wöchentlich). Die automatische Prüfung ist jetzt eine eigene Einstellung und nicht mehr an die E-Mail-Benachrichtigung gekoppelt.
* Der Bericht wird jetzt dauerhaft gespeichert statt nach einer Woche zu verfallen — bisher war er bei monatlicher Prüfung in drei von vier Wochen leer.
* Der Zeitplan repariert sich selbst: Fehlt der Cron-Eintrag oder passt er nicht zu den Einstellungen, wird er beim nächsten Aufruf des Dashboards neu angelegt (auch nach einem Update über den Update-Checker, bei dem das Plugin nicht neu aktiviert wird).
* E-Mail: Neue Option „Nur mailen, wenn neue Befunde hinzugekommen sind" (Standard: an), damit tägliche oder wöchentliche Prüfungen nicht jedes Mal dieselbe Mail verschicken.
* Einstellungsseite zeigt letzten und nächsten automatischen Lauf und warnt, wenn WP-Cron nicht zuverlässig läuft.
* „Jetzt prüfen" zeigt jetzt eine Fortschrittsanzeige (Plugin für Plugin); ohne JavaScript bleibt das normale Formular als Rückfall.
* Prüfläufe sperren sich gegenseitig, damit Cron und manueller Lauf nicht gleichzeitig prüfen.
* Beim Löschen des Plugins werden alle gespeicherten Daten entfernt (uninstall.php).
* Übersetzungen für die neuen Texte (en, da, it, fr) ergänzt; die .po-Quelldateien liegen jetzt bei.
* bump-version.sh setzt die Version jetzt auch in den readme-{locale}.txt.

= 1.1.14 =
* Das "Details anzeigen"-Popup (Beschreibung, Installation, Changelog, Upgrade-Hinweise) wird jetzt ebenfalls lokalisiert, statt immer die deutsche readme.txt zu zeigen. Dafür liegt je unterstützter Sprache eine eigene readme-{locale}.txt im selben Format bei, die der Update-Checker automatisch passend zur Website-Sprache einliest. Außerdem wird jetzt auch die kurze Beschreibung unter dem Plugin-Namen in der Plugin-Liste übersetzt.
* Neue Sektion "Upgrade Notice" in der readme.txt ergänzt (gab es bisher gar nicht)

= 1.1.13 =
* Übersetzungen für Dänisch (da_DK), Italienisch (it_IT) und Französisch (fr_FR) ergänzt

= 1.1.12 =
* Englische Übersetzung ergänzt (en_US und en_GB). Bisher gab es im /languages-Ordner nur die .pot-Vorlage, keine kompilierte .mo-Datei — da die Quelltexte selbst auf Deutsch sind, zeigte jede nicht-deutsche Seite mangels Übersetzung die deutschen Originaltexte.

= 1.1.11 =
* Nachbesserung zu 1.1.10: Scroll-zu-oben nach "Jetzt prüfen" griff nicht zuverlässig, weil er zu früh (vor späterer Browser-eigener Wiederherstellung) ausgeführt wurde. Wird jetzt zusätzlich beim load-Event und mit kurzer Verzögerung erzwungen; die Redirect-URL ist außerdem pro Scan eindeutig (Zeitstempel statt fixem Wert).

= 1.1.10 =
* Bug behoben: Nach "Jetzt prüfen" landete die Seite an der zuletzt besuchten Scrollposition statt oben beim frischen Report, weil die Redirect-URL bei jedem Scan identisch ist und der Browser dafür seine gemerkte Scrollposition wiederherstellt. Scroll wird jetzt explizit auf den Seitenanfang gesetzt.

= 1.1.9 =
* Bug behoben: Nach dem Speichern der Einstellungen sprang die Seite an den Anfang statt zur Einstellungen-Sektion zurückzukehren (Redirect ohne Sprungmarke)

= 1.1.8 =
* E-Mail-Benachrichtigung unterstützt jetzt mehrere, kommagetrennte Empfängeradressen. Jede Adresse wird einzeln validiert; ungültige Adressen werden beim Speichern verworfen und als Hinweis angezeigt.

= 1.1.7 =
* Fehlerhafte "Handlungsbedarf"-Meldung für Plugins mit eigenem Update-Checker (z. B. dieses Plugin selbst über GitHub) behoben: Der Abgleich "im WordPress.org-Verzeichnis bekannt" prüfte bisher nur, ob überhaupt ein Eintrag im update_plugins-Transient existiert — der wird aber auch von Drittanbieter-Updatern befüllt, nicht nur von WordPress.org selbst. Jetzt wird zusätzlich das id-Format ("w.org/plugins/…") geprüft, das nur echte wordpress.org-Einträge tragen.

= 1.1.6 =
* Optionale GitHub-Authentifizierung für den Update-Checker ergänzt (Konstante WPHC_GITHUB_TOKEN in wp-config.php), um 403-Fehler durch GitHub-Rate-Limiting bzw. IP-basierte Abuse-Detection bei Shared Hosting zu vermeiden

= 1.1.5 =
* E-Mail-Benachrichtigung ist jetzt standardmäßig aktiviert (galt zuvor: deaktiviert)
* Aktivierungs-Hook ergänzt, damit der Cron bei einer frischen Installation auch tatsächlich passend zum Standard eingerichtet wird

= 1.1.4 =
* Standard für E-Mail-Benachrichtigungshäufigkeit auf "monatlich" geändert (galt zuvor: "wöchentlich")

= 1.1.3 =
* Versionsnummer wird jetzt dynamisch aus dem Plugin-Header gelesen, statt zusätzlich fest im Code zu stehen
* "Tested up to" auf 7.1 aktualisiert

= 1.1.2 =
* Erster Release über das öffentliche GitHub-Repo mit automatischen Updates (Plugin Update Checker)
* Mehrsprachigkeit vorbereitet: alle sichtbaren Texte über die Text Domain "wp-plugin-health-check" übersetzbar gemacht
* README.md und readme.txt ergänzt

Frühere Versionshinweise (vor dem Umzug auf GitHub) sind nicht mehr im Detail dokumentiert. Ältere Commits sind im [GitHub-Commit-Verlauf](https://github.com/Michele64/wp-plugin-health-check/commits/main) nachvollziehbar.

== Upgrade Notice ==

= 1.3.0 =
Die automatische Prüfung läuft jetzt zu einer einstellbaren Uhrzeit (Standard: montags 03:00 Uhr bei „wöchentlich"). Der Termin wird beim ersten Dashboard-Aufruf nach dem Update neu gesetzt; Anpassung unter Werkzeuge → Plugin-Zustand → Einstellungen.

= 1.2.0 =
Das Plugin prüft nach der Einrichtung jetzt selbstständig (Standard: wöchentlich, Erstlauf automatisch). Bestehende Installationen behalten ihr bisheriges Verhalten: war die E-Mail-Benachrichtigung aus, bleibt auch die automatische Prüfung aus — sie lässt sich unter Werkzeuge → Plugin-Zustand → Einstellungen aktivieren.

= 1.1.13 =
Ergänzt Übersetzungen für Dänisch, Italienisch und Französisch. Kein Handlungsbedarf.

= 1.1.8 =
Die E-Mail-Benachrichtigung akzeptiert jetzt eine kommagetrennte Liste von Adressen. Wer bisher nur eine einzelne Adresse genutzt hat, muss nichts ändern.

= 1.1.6 =
Zeigt der Update-Check einen GitHub-403-Fehler, kannst du jetzt WPHC_GITHUB_TOKEN in der wp-config.php setzen, um das zu beheben — Details siehe README des Plugins.
