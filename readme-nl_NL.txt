=== Plugin Health Check ===
Contributors: michelechesi
Tags: plugins, maintenance, security, updates
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.5.9
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Controleert elke geïnstalleerde plugin aan de hand van de WordPress.org-directory en markeert gesloten, verlaten of al lang niet meer onderhouden plugins.

== Description ==

Bij elke controle scant Plugin Health Check alle geïnstalleerde plugins en vergelijkt ze met de WordPress.org-directory. Het detecteert:

* Plugins die uit de directory zijn verwijderd (bijv. wegens beveiligingsproblemen of beleidsovertredingen)
* Plugins die al vele maanden geen update hebben gekregen
* Plugins die alleen zijn getest met een duidelijk oudere WordPress-versie

De resultaten verschijnen direct als extra kolom in de gewone pluginlijst en op een eigen rapportpagina onder **Extra → Plugin Health**. De drempels voor “Beoordelen” en “Actie vereist” zijn vrij in te stellen. Na de installatie controleert de plugin zelf: de eerste run start automatisch, daarna draait de controle op de achtergrond met het gekozen interval (dagelijks, wekelijks of maandelijks). E-mailmeldingen wanneer actie vereist is, staan standaard aan en kunnen in de instellingen worden aangepast of uitgezet.

**Een opmerking over de waarde “Getest tot”:** deze waarde wordt door de pluginauteur zelf bijgehouden en door niemand anders gecontroleerd. Een bevinding die hierop is gebaseerd, is een aanwijzing, geen bewijs – de datum van de laatste update zegt meestal meer over hoe goed een plugin wordt onderhouden.

== Installation ==

1. Download de actuele ZIP uit de [GitHub-repository](https://github.com/Michele64/wp-plugin-health-check/releases)
2. Upload hem via **Plugins → Nieuwe plugin → Plugin uploaden** of pak hem uit in `wp-content/plugins/`
3. Activeer de plugin

Updates worden automatisch uit de GitHub-repository opgehaald – een aparte updateserver is niet nodig.

== Changelog ==

= 1.5.9 =
* Opgelost: datums «Laatst bijgewerkt» in de pluginlijst en rapporttabel gebruiken nu de tijdzone van de site (wp_date() in plaats van date_i18n()).
* De URL van de beheerderspagina gebruikt nu de Engelse slug (tools.php?page=wp-plugin-health-check in plaats van plugin-zustandspruefung).
* De ongebruikte oude Plugin Update Checker v5.7 is uit de repository verwijderd (de plugin laadt v6.x uit lib/).
* Codecommentaar vertaald naar het Engels.

= 1.5.8 =
* Vertalingen toegevoegd voor Spaans, Portugees (Brazilië), Nederlands, Pools, Japans en Chinees (vereenvoudigd).

= 1.5.7 =
* Engels is nu de brontaal en de weergavenaam is “Plugin Health Check” (Duits, Deens, Italiaans en Frans als vertalingen); de update-checker is geüpgraded naar 6.x en de popup “Details bekijken” valt nu ook terug op dezelfde taal (bijv. de_AT toont de Duitse tekst).

= 1.5.6 =
* De update-checker wordt nu alleen nog geladen in de backend, bij cron en in WP-CLI; de frontend laadt de updaterbestanden niet meer bij elk verzoek.

= 1.5.5 =
* De e-mailmelding meldt nu ook verouderde WordPress- of PHP-versies (status “actie vereist” in de tabel “Omgeving”), niet alleen kritieke plugins. Net als bij plugins geldt “alleen bij nieuwe bevindingen”.

= 1.5.4 =
* De rapportpagina toont WordPress en PHP nu als tabel “Omgeving” met versie, aanbevolen versie, status en bevinding (bron: WordPress.org, hetzelfde als Sitegezondheid; geen extra hosts).

= 1.5.3 =
* De rapportpagina toont nu de WordPress- en PHP-versie van de site naast het tijdstip van de laatste controle.

= 1.5.2 =
* De e-mailmelding bevat nu ook de WordPress- en PHP-versie van de site.

= 1.5.1 =
* De link “Plugin-homepage” (pluginlijst en detailvenster) verwijst nu naar de GitHub-repository in plaats van naar chesi.net (header “Plugin URI”).

Eerdere releasenotities staan in de [commitgeschiedenis op GitHub](https://github.com/Michele64/wp-plugin-health-check/commits/main).
