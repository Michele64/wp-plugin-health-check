=== Plugin-tilstandskontrol ===
Contributors: michelechesi
Tags: plugins, vedligeholdelse, sikkerhed, opdateringer
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.5.9
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Kontrollerer alle installerede plugins mod WordPress.org-kataloget og markerer lukkede, forældreløse eller længe uvedligeholdte plugins.

== Description ==

Ved hver kontrol gennemsøger Plugin-tilstandskontrol alle installerede plugins og sammenligner dem med WordPress.org-kataloget. Den registrerer:

* Plugins, der er blevet fjernet fra kataloget (f.eks. på grund af sikkerhedshuller eller overtrædelse af retningslinjer)
* Plugins, der ikke har fået en opdatering i mange måneder
* Plugins, der kun er testet mod en markant ældre WordPress-version

Resultaterne vises direkte som en ekstra kolonne i den almindelige plugin-oversigt samt på en separat rapportside under **Værktøjer → Plugin-tilstand**. Grænseværdierne for "Kontrollér" og "Handling nødvendig" kan indstilles frit. Efter opsætningen kontrollerer pluginet selv: Den første kørsel starter automatisk, derefter kører kontrollen i baggrunden med det valgte interval (dagligt, ugentligt eller månedligt). E-mailnotifikation ved handlingsbehov er som standard aktiveret og kan tilpasses eller deaktiveres i indstillingerne.

**Bemærkning om værdien „Testet op til":** Denne værdi vedligeholdes af den enkelte plugin-forfatter selv og kontrolleres ikke af nogen. Et fund herom er en indikation, ikke et bevis — datoen for sidste opdatering siger som regel mere om den faktiske vedligeholdelsestilstand.

== Installation ==

1. Download den aktuelle ZIP-fil fra [GitHub-repositoriet](https://github.com/Michele64/wp-plugin-health-check/releases)
2. Upload den under **Plugins → Tilføj nyt → Upload plugin**, eller udpak den i `wp-content/plugins/`
3. Aktivér pluginet

Opdateringer hentes automatisk via GitHub-repositoriet — ingen separat opdateringsserver nødvendig.

== Changelog ==

= 1.5.9 =
* Rettet: „Sidst opdateret“-datoer i pluginlisten og rapporttabellen bruger nu webstedets tidszone (wp_date() i stedet for date_i18n()).
* Admin-sidens URL bruger nu det engelske slug (tools.php?page=wp-plugin-health-check i stedet for plugin-zustandspruefung).
* Den ubrugte gamle Plugin Update Checker v5.7 er fjernet fra repositoryet (pluginet indlæser v6.x fra lib/).
* Kodekommentar oversat til engelsk.

= 1.5.8 =
* Tilføjet oversættelser: spansk, portugisisk (Brasilien), hollandsk, polsk, japansk og kinesisk (forenklet).

= 1.5.7 =
* Engelsk er nu kildesproget, og visningsnavnet er „Plugin Health Check“ (tysk, dansk, italiensk og fransk som oversættelser); opdateringskontrollen er opgraderet til 6.x, og „Se detaljer“-popup'en falder nu også tilbage til samme sprog (fx viser de_AT den tyske tekst).

= 1.5.6 =
* Opdateringskontrollen indlæses nu kun i backend, ved cron og i WP-CLI; frontend indlæser ikke længere opdateringsfilerne ved hver forespørgsel.

= 1.5.5 =
* E-mailnotifikationen rapporterer nu også forældet WordPress eller PHP (tilstanden "Handling påkrævet" i tabellen "Miljø"), ikke kun kritiske plugins. Som for plugins gælder "kun ved nye resultater".

= 1.5.4 =
* Rapportsiden viser nu WordPress og PHP som tabellen "Miljø" med version, anbefalet version, tilstand og resultat (kilde: WordPress.org, som Webstedets tilstand; ingen yderligere værter).

= 1.5.3 =
* Rapportsiden viser nu webstedets WordPress- og PHP-version ved siden af tidspunktet for den seneste kontrol.

= 1.5.2 =
* E-mailnotifikationen angiver nu også webstedets WordPress- og PHP-version.

= 1.5.1 =
* Linket "Plugin-hjemmeside" (pluginlisten og detaljevinduet) peger nu på GitHub-repositoriet i stedet for chesi.net (headeren "Plugin URI").

= 1.5.0 =
* Plugins på GitHub vurderes nu efter samme kriterier som plugins fra WordPress.org-kataloget: Datoen for seneste udgivelse og "Tested up to" fra udgivelsens readme.txt erstatter katalogdataene. Et aktuelt vedligeholdt GitHub-plugin vises dermed som "Vedligeholdt", et der ikke har været opdateret længe som "Kontrollér" eller "Handling nødvendig". Det gælder også selve Plugin-tilstand.
* Forespørgslen bruger udgivelses-feedet og raw.githubusercontent.com og belaster ikke GitHub-API'ets strenge grænse; kun repositories uden udgivelse bruger API'et som reserve (med token, hvis defineret).
* Kan GitHub ikke kontaktes, vises "Eget opdateringssted" (info) i stedet for en alarm. Plugins, hvis Update URI peger på en anden vært, vurderes stadig ikke.
* Nye tekster oversat til engelsk, dansk, italiensk og fransk.

= 1.4.0 =
* Plugins med eget opdateringssted genkendes nu: Angiver et plugin i headeren "Update URI" en anden vært end WordPress.org (f.eks. GitHub), vises det som "Eget opdateringssted" i stedet for "Ekstern kilde" og kontrolleres ikke mod WordPress.org-kataloget. Det gælder også selve Plugin-tilstand (Update URI peger på dets GitHub-repository).
* Forhindrer fejltræf, hvis kataloget tilfældigvis indeholder et andet plugin med samme mappenavn.
* Nye tekster oversat til engelsk, dansk, italiensk og fransk.

= 1.3.1 =
* Slankere udgivelsespakke: Udviklingsfiler (versionsscript, README.md, udviklerdokumentation, .po/.pot-kildefiler) er ikke længere en del af downloaden og havner dermed ikke længere på webstederne. Ingen funktionsændringer.

= 1.3.0 =
* Kontroltidspunkt kan indstilles: klokkeslæt (standard 03:00, i webstedets tidszone), ved "ugentligt" desuden ugedagen og ved "månedligt" dagen i måneden (1–28). Tidsplanen består nu af én "næste dato", der genberegnes efter hver kørsel i stedet for et fast interval, så klokkeslæt, ugedag og dag i måneden overholdes præcist (også ved skift mellem sommer- og vintertid).
* Eksisterende installationer omstilles ved det første besøg i dashboardet til den næste dato efter de nye indstillinger (standard: mandag 03:00 ved "ugentligt").
* Tidsangivelser ("Seneste kontrol", "Næste kørsel") vises nu i webstedets tidszone; tidligere kunne de være forskudt med tidszoneforskellen.
* Den næste dato planlægges før kørslen, så tidsplanen bevares, selv hvis en kørsel fejler eller er spærret.

= 1.2.1 =
* Kompatibilitet: "Tested up to" er hævet til WordPress 7.2 (7.2 udkom den 8. december 2026). Ingen funktionsændringer.

= 1.2.0 =
* Automatisk kontrol: Efter opsætningen kontrollerer pluginet nu selv. Den første kørsel starter af sig selv kort efter aktiveringen, derefter kører kontrollen med det valgte interval (dagligt, ugentligt eller månedligt; standard: ugentligt). Den automatiske kontrol er nu en separat indstilling og ikke længere knyttet til e-mailnotifikationen.
* Rapporten gemmes nu permanent i stedet for at udløbe efter en uge — tidligere var rapporten ved månedlig kontrol tom tre uger ud af fire.
* Tidsplanen reparerer sig selv: Mangler cron-posten, eller passer den ikke til indstillingerne, oprettes den igen ved næste besøg i dashboardet (også efter en opdatering via opdateringskontrollen, hvor pluginet ikke aktiveres igen).
* E-mail: Ny indstilling "Send kun e-mail, når der er kommet nye fund" (standard: til), så daglige eller ugentlige kontroller ikke sender den samme e-mail hver gang.
* Indstillingssiden viser seneste og næste automatiske kørsel og advarer, hvis WP-Cron ikke kører pålideligt.
* "Kontrollér nu" viser nu en statuslinje (plugin for plugin); uden JavaScript bruges den almindelige formular som reserve.
* Kontroller blokerer hinanden, så cron og en manuel kørsel aldrig kontrollerer samtidig.
* Alle gemte data fjernes, når pluginet slettes (uninstall.php).
* Oversættelser til de nye tekster (en, da, it, fr) tilføjet; .po-kildefilerne følger nu med.
* bump-version.sh sætter nu også versionen i readme-{locale}.txt-filerne.

= 1.1.14 =
* "Vis detaljer"-popuppen (beskrivelse, installation, changelog, opgraderingsbeskeder) lokaliseres nu også, i stedet for altid at vise den tyske readme.txt. Der medfølger en readme-{locale}.txt i samme format for hvert understøttet sprog, som automatisk hentes ud fra sidens sprog. Den korte beskrivelse under plugin-navnet i plugin-listen oversættes nu også.
* Tilføjet en "Upgrade Notice"-sektion til readme'en (fandtes ikke tidligere)

= 1.1.13 =
* Tilføjet oversættelser til dansk, italiensk og fransk

= 1.1.12 =
* Tilføjet engelsk oversættelse (en_US og en_GB). Tidligere indeholdt /languages-mappen kun .pot-skabelonen, ingen kompileret .mo-fil — da kildeteksterne selv er på tysk, viste enhver ikke-tysk side de tyske originaltekster i mangel af en oversættelse.

= 1.1.11 =
* Opfølgning på 1.1.10: Scroll-til-top efter "Kontrollér nu" virkede ikke pålideligt, fordi det blev udført for tidligt (før browserens egen senere gendannelse af rulleposition). Det tvinges nu også igennem ved load-event og med en kort forsinkelse; redirect-URL'en er desuden unik for hver kontrol (tidsstempel i stedet for en fast værdi).

= 1.1.10 =
* Rettet: Efter "Kontrollér nu" endte siden ved den sidst besøgte rulleposition i stedet for ved den friske rapport, fordi redirect-URL'en er identisk ved hver kontrol, og browseren derfor gendanner sin huskede rulleposition for den. Rullepositionen sættes nu eksplicit til toppen af siden.

= 1.1.9 =
* Rettet: Efter lagring af indstillinger sprang siden til toppen i stedet for at vende tilbage til indstillingssektionen (redirect manglede anker)

= 1.1.8 =
* E-mailnotifikation understøtter nu flere, kommaseparerede modtageradresser. Hver adresse valideres individuelt; ugyldige adresser forkastes ved lagring og markeres med en besked.

= 1.1.7 =
* Rettet en fejlagtig "Handling nødvendig"-status for plugins med egen opdateringskontrol (inklusive dette plugin selv, via GitHub): Tjekket "kendt i WordPress.org-kataloget" kiggede tidligere kun efter, om der overhovedet fandtes en post i update_plugins-transienten — men den udfyldes også af tredjeparts-opdateringsværktøjer, ikke kun af WordPress.org. Nu tjekkes desuden id-formatet ("w.org/plugins/…"), som kun rigtige wordpress.org-poster har.

= 1.1.6 =
* Tilføjet valgfri GitHub-godkendelse til opdateringskontrollen (konstanten WPHC_GITHUB_TOKEN i wp-config.php) for at undgå 403-fejl fra GitHub-rategrænser eller IP-baseret misbrugsdetektion ved shared hosting

= 1.1.5 =
* E-mailnotifikation er nu aktiveret som standard (tidligere: deaktiveret)
* Tilføjet en aktiveringshook, så cron rent faktisk sættes op til at matche standarden ved en frisk installation

= 1.1.4 =
* Ændret standardfrekvensen for e-mailnotifikation til "månedligt" (tidligere: "ugentligt")

= 1.1.3 =
* Versionsnummeret læses nu dynamisk fra plugin-headeren i stedet for også at stå fast i koden
* Opdateret "Testet op til" til 7.1

= 1.1.2 =
* Første udgivelse via det offentlige GitHub-repo med automatiske opdateringer (Plugin Update Checker)
* Forberedt til flere sprog: alle synlige tekster kan oversættes via tekstdomænet "wp-plugin-health-check"
* Tilføjet README.md og readme.txt

Tidligere versionsnoter (før flytningen til GitHub) er ikke dokumenteret i detaljer. Ældre commits kan findes i [GitHub-commit-historikken](https://github.com/Michele64/wp-plugin-health-check/commits/main).

== Upgrade Notice ==

= 1.3.0 =
Den automatiske kontrol kører nu på et indstilleligt tidspunkt (standard: mandage 03:00 ved "ugentligt"). Datoen nulstilles ved det første besøg i dashboardet efter opdateringen; kan justeres under Værktøjer → Plugin-tilstand → Indstillinger.

= 1.2.0 =
Efter opsætningen kontrollerer pluginet nu selv (standard: ugentligt, første kørsel automatisk). Eksisterende installationer beholder deres hidtidige adfærd: var e-mailnotifikationen slået fra, forbliver den automatiske kontrol også slået fra — den kan aktiveres under Værktøjer → Plugin-tilstand → Indstillinger.

= 1.1.13 =
Tilføjer dansk, italiensk og fransk oversættelse. Ingen handling nødvendig.

= 1.1.8 =
E-mailnotifikation accepterer nu en kommasepareret liste af adresser. Har du kun brugt én adresse, ændres der ikke noget for dig.

= 1.1.6 =
Viser opdateringskontrollen en GitHub 403-fejl, kan du nu sætte WPHC_GITHUB_TOKEN i wp-config.php for at løse det — se pluginets README for detaljer.
