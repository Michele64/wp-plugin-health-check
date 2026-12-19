=== Vérification de l'état des plugins ===
Contributors: michelechesi
Tags: extensions, maintenance, sécurité, mises à jour
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.5.9
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Vérifie toutes les extensions installées par rapport à l'annuaire WordPress.org et signale celles qui sont fermées, orphelines ou non maintenues depuis longtemps.

== Description ==

À chaque vérification, Vérification de l'état des plugins analyse toutes les extensions installées et les compare à l'annuaire WordPress.org. Elle détecte :

* Les extensions retirées de l'annuaire (par exemple en raison de failles de sécurité ou de violations des règles)
* Les extensions n'ayant reçu aucune mise à jour depuis de nombreux mois
* Les extensions testées uniquement avec une version de WordPress nettement plus ancienne

Les résultats apparaissent directement dans une colonne supplémentaire de la liste standard des extensions, ainsi que sur une page de rapport dédiée sous **Outils → État des extensions**. Les seuils pour « À vérifier » et « Action requise » sont librement configurables. Après la configuration, l'extension vérifie d'elle-même : le premier passage démarre automatiquement, puis la vérification s'exécute en arrière-plan à l'intervalle choisi (quotidien, hebdomadaire ou mensuel). La notification par e-mail en cas d'action requise est activée par défaut et peut être ajustée ou désactivée dans les réglages.

**Remarque sur la valeur « Testé jusqu'à » :** cette valeur est renseignée par l'auteur de l'extension lui-même et n'est vérifiée par personne d'autre. Un constat basé sur cette valeur est donc un indice, pas une preuve — la date de la dernière mise à jour en dit généralement plus long sur l'état réel de maintenance.

== Installation ==

1. Télécharger le fichier ZIP actuel depuis le [dépôt GitHub](https://github.com/Michele64/wp-plugin-health-check/releases)
2. Le charger via **Extensions → Ajouter → Téléverser une extension**, ou le décompresser dans `wp-content/plugins/`
3. Activer l'extension

Les mises à jour sont récupérées automatiquement depuis le dépôt GitHub — aucun serveur de mise à jour séparé n'est nécessaire.

== Changelog ==

= 1.5.9 =
* Corrigé : les dates « Dernière mise à jour » dans la liste des extensions et le tableau de rapport utilisent désormais le fuseau horaire du site (wp_date() au lieu de date_i18n()).
* L'URL de la page d'administration utilise désormais le slug anglais (tools.php?page=wp-plugin-health-check au lieu de plugin-zustandspruefung).
* L'ancien Plugin Update Checker v5.7 inutilisé a été supprimé du dépôt (le plugin charge la v6.x depuis lib/).
* Commentaire de code traduit en anglais.

= 1.5.8 =
* Ajout de traductions : espagnol, portugais (Brésil), néerlandais, polonais, japonais et chinois (simplifié).

= 1.5.7 =
* L'anglais est désormais la langue source et le nom affiché est « Plugin Health Check » (allemand, danois, italien et français en traductions) ; le vérificateur de mises à jour passe en 6.x et la fenêtre « Voir les détails » se replie désormais aussi sur la même langue (p. ex. de_AT affiche le texte allemand).

= 1.5.6 =
* Le vérificateur de mises à jour n'est plus chargé que dans le backend, via cron et dans WP-CLI ; le frontend ne charge plus les fichiers de mise à jour à chaque requête.

= 1.5.5 =
* L'e-mail de notification signale désormais aussi un WordPress ou un PHP obsolète (état « Action requise » dans le tableau « Environnement »), pas seulement les extensions critiques. Comme pour les extensions, « uniquement pour les nouveaux constats » s'applique.

= 1.5.4 =
* La page du rapport affiche désormais WordPress et PHP dans un tableau « Environnement » avec version, version recommandée, état et constat (source : WordPress.org, comme Santé du site ; aucun hôte supplémentaire).

= 1.5.3 =
* La page du rapport affiche désormais la version de WordPress et de PHP du site à côté de l'heure de la dernière vérification.

= 1.5.2 =
* L'e-mail de notification indique désormais aussi la version de WordPress et de PHP du site.

= 1.5.1 =
* Le lien « Page d'accueil de l'extension » (liste des extensions et fenêtre de détails) pointe désormais vers le dépôt GitHub au lieu de chesi.net (en-tête « Plugin URI »).

= 1.5.0 =
* Les extensions sur GitHub sont désormais évaluées selon les mêmes critères que celles du répertoire WordPress.org : la date de la dernière release et « Tested up to » du readme.txt de la release remplacent les données du répertoire. Une extension GitHub entretenue apparaît donc comme « Maintenu », une extension non mise à jour depuis longtemps comme « À vérifier » ou « Action requise ». Cela vaut aussi pour État des extensions lui-même.
* La requête utilise le flux des releases et raw.githubusercontent.com et ne sollicite pas la limite stricte de l'API GitHub ; seuls les dépôts sans release recourent à l'API (avec le jeton, s'il est défini).
* Si GitHub est inaccessible, « Source de mise à jour propre » (info) s'affiche au lieu d'une alerte. Les extensions dont l'Update URI pointe vers un autre hôte ne sont toujours pas évaluées.
* Nouveaux textes traduits en anglais, danois, italien et français.

= 1.4.0 =
* Les extensions avec leur propre source de mise à jour sont désormais reconnues : si une extension indique dans l'en-tête « Update URI » un hôte autre que WordPress.org (p. ex. GitHub), elle apparaît comme « Source de mise à jour propre » au lieu de « Source externe » et n'est pas vérifiée par rapport au répertoire WordPress.org. Cela vaut aussi pour État des extensions lui-même (Update URI vers son dépôt GitHub).
* Évite les faux résultats si le répertoire contient par hasard une autre extension portant le même nom de dossier.
* Nouveaux textes traduits en anglais, danois, italien et français.

= 1.3.1 =
* Paquet de publication allégé : les fichiers de développement (script de version, README.md, documentation développeur, fichiers sources .po/.pot) ne font plus partie du téléchargement et n'atterrissent donc plus sur les sites. Aucune modification fonctionnelle.

= 1.3.0 =
* Heure de vérification configurable : heure du jour (par défaut 03:00, dans le fuseau horaire du site), plus le jour de la semaine pour « hebdomadaire » et le jour du mois (1–28) pour « mensuel ». Le planning est désormais une unique « prochaine date » recalculée après chaque passage au lieu d'un intervalle fixe, de sorte que l'heure, le jour de la semaine et le jour du mois sont respectés exactement (y compris lors des changements d'heure).
* Les installations existantes sont basculées vers la prochaine date selon les nouveaux réglages dès la première visite du tableau de bord (par défaut : lundi 03:00 pour « hebdomadaire »).
* Les heures (« Dernière vérification », « Prochain passage ») s'affichent désormais dans le fuseau horaire du site ; auparavant, elles pouvaient être décalées de la différence de fuseau.
* La prochaine date est planifiée avant le passage, de sorte que le planning est conservé même si un passage échoue ou est verrouillé.

= 1.2.1 =
* Compatibilité : « Tested up to » porté à WordPress 7.2 (7.2 est sortie le 8 décembre 2026). Aucune modification fonctionnelle.

= 1.2.0 =
* Vérification automatique : après la configuration, l'extension vérifie désormais d'elle-même. Le premier passage démarre automatiquement peu après l'activation, puis la vérification s'exécute à l'intervalle choisi (quotidien, hebdomadaire ou mensuel ; par défaut : hebdomadaire). La vérification automatique est désormais un réglage distinct et n'est plus liée à la notification par e-mail.
* Le rapport est désormais conservé de façon permanente au lieu d'expirer après une semaine — auparavant, avec une vérification mensuelle, le rapport était vide trois semaines sur quatre.
* Le planning se répare tout seul : si l'entrée cron manque ou ne correspond pas aux réglages, elle est recréée à la prochaine visite du tableau de bord (y compris après une mise à jour via le vérificateur de mises à jour, où l'extension n'est pas réactivée).
* E-mail : nouvelle option « N'envoyer un e-mail que si de nouveaux constats sont apparus » (par défaut : activée), afin que les vérifications quotidiennes ou hebdomadaires n'envoient pas chaque fois le même e-mail.
* La page de réglages affiche le dernier et le prochain passage automatique et avertit lorsque WP-Cron ne fonctionne pas de façon fiable.
* « Vérifier maintenant » affiche désormais une barre de progression (extension par extension) ; sans JavaScript, le formulaire habituel sert de solution de repli.
* Les vérifications se verrouillent mutuellement afin que le cron et un passage manuel ne vérifient jamais en même temps.
* Toutes les données enregistrées sont supprimées lors de la suppression de l'extension (uninstall.php).
* Traductions des nouveaux textes (en, da, it, fr) ajoutées ; les fichiers sources .po sont désormais fournis.
* bump-version.sh renseigne désormais aussi la version dans les fichiers readme-{locale}.txt.

= 1.1.14 =
* La fenêtre « Afficher les détails » (Description, Installation, Changelog, Avis de mise à jour) est désormais aussi localisée, au lieu d'afficher systématiquement le readme.txt allemand. Un fichier readme-{locale}.txt au même format est fourni pour chaque langue prise en charge et est utilisé automatiquement selon la langue du site. La courte description sous le nom de l'extension dans la liste des extensions est également traduite désormais.
* Ajout d'une section « Upgrade Notice » au readme (elle n'existait pas auparavant)

= 1.1.13 =
* Ajout des traductions danoise, italienne et française

= 1.1.12 =
* Ajout d'une traduction anglaise (en_US et en_GB). Auparavant, le dossier /languages ne contenait que le modèle .pot, aucun fichier .mo compilé — les textes source étant eux-mêmes en allemand, tout site non germanophone affichait le texte original allemand faute de traduction.

= 1.1.11 =
* Suite de la 1.1.10 : le retour en haut de page après « Vérifier maintenant » ne fonctionnait pas de façon fiable car il s'exécutait trop tôt, avant que le navigateur ne restaure plus tard sa propre position de défilement. Il est désormais également forcé lors de l'événement load et après un court délai ; l'URL de redirection est en outre unique à chaque vérification (horodatage au lieu d'une valeur fixe).

= 1.1.10 =
* Corrigé : après « Vérifier maintenant », la page se retrouvait à la dernière position de défilement visitée au lieu du rapport tout juste généré, car l'URL de redirection est identique à chaque vérification et le navigateur restaure alors sa position de défilement mémorisée pour celle-ci. Le défilement est désormais explicitement ramené en haut de la page.

= 1.1.9 =
* Corrigé : après l'enregistrement des réglages, la page sautait en haut au lieu de revenir à la section des réglages (la redirection n'avait pas d'ancre)

= 1.1.8 =
* La notification par e-mail prend désormais en charge plusieurs adresses destinataires séparées par des virgules. Chaque adresse est validée individuellement ; les adresses invalides sont rejetées à l'enregistrement et signalées par un avis.

= 1.1.7 =
* Correction d'un résultat erroné « Action requise » pour les extensions disposant de leur propre vérificateur de mises à jour (y compris cette extension elle-même, via GitHub) : la vérification « connue dans l'annuaire WordPress.org » ne cherchait auparavant qu'une entrée dans le transient update_plugins — or celui-ci est aussi alimenté par des vérificateurs tiers, pas seulement par WordPress.org. Le format d'id (« w.org/plugins/… »), propre aux seules entrées provenant réellement de wordpress.org, est désormais également vérifié.

= 1.1.6 =
* Ajout d'une authentification GitHub optionnelle pour le vérificateur de mises à jour (constante WPHC_GITHUB_TOKEN dans wp-config.php) afin d'éviter les erreurs 403 dues aux limites de fréquence de GitHub ou à la détection d'abus basée sur l'IP en hébergement mutualisé

= 1.1.5 =
* La notification par e-mail est désormais activée par défaut (auparavant : désactivée)
* Ajout d'un hook d'activation afin que le cron soit effectivement configuré selon la valeur par défaut lors d'une nouvelle installation

= 1.1.4 =
* Fréquence par défaut de la notification par e-mail modifiée en « mensuelle » (auparavant : « hebdomadaire »)

= 1.1.3 =
* Le numéro de version est désormais lu dynamiquement depuis l'en-tête de l'extension, au lieu d'être aussi codé en dur
* Mise à jour de « Testé jusqu'à » vers la version 7.1

= 1.1.2 =
* Première publication via le dépôt GitHub public avec mises à jour automatiques (Plugin Update Checker)
* Préparation au multilinguisme : tous les textes visibles sont traduisibles via le domaine de texte « wp-plugin-health-check »
* Ajout de README.md et readme.txt

Les notes de version antérieures (avant le passage à GitHub) ne sont plus documentées en détail. Les anciens commits sont consultables dans l'[historique des commits GitHub](https://github.com/Michele64/wp-plugin-health-check/commits/main).

== Upgrade Notice ==

= 1.3.0 =
La vérification automatique s'exécute désormais à une heure configurable (par défaut : le lundi à 03:00 pour « hebdomadaire »). La date est réinitialisée à la première visite du tableau de bord après la mise à jour ; réglable sous Outils → État des extensions → Réglages.

= 1.2.0 =
Après la configuration, l'extension vérifie désormais d'elle-même (par défaut : hebdomadaire, premier passage automatique). Les installations existantes conservent leur comportement antérieur : si la notification par e-mail était désactivée, la vérification automatique le reste aussi — elle s'active sous Outils → État des extensions → Réglages.

= 1.1.13 =
Ajoute les traductions danoise, italienne et française. Aucune action requise.

= 1.1.8 =
La notification par e-mail accepte désormais une liste d'adresses séparées par des virgules. Si vous n'utilisiez qu'une seule adresse, rien ne change pour vous.

= 1.1.6 =
Si la vérification des mises à jour affiche une erreur GitHub 403, vous pouvez désormais définir WPHC_GITHUB_TOKEN dans wp-config.php pour la résoudre — voir le README de l'extension pour plus de détails.
