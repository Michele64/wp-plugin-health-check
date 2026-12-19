=== Controllo stato plugin ===
Contributors: michelechesi
Tags: plugin, manutenzione, sicurezza, aggiornamenti
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.5.9
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Verifica tutti i plugin installati rispetto alla directory di WordPress.org e segnala i plugin chiusi, orfani o non aggiornati da tempo.

== Description ==

Ad ogni controllo, Controllo stato plugin analizza tutti i plugin installati e li confronta con la directory di WordPress.org. Vengono rilevati:

* Plugin rimossi dalla directory (ad esempio per problemi di sicurezza o violazioni delle linee guida)
* Plugin che non ricevono un aggiornamento da molti mesi
* Plugin testati solo con una versione di WordPress notevolmente più vecchia

I risultati compaiono direttamente come colonna aggiuntiva nell'elenco standard dei plugin, oltre che in una pagina di report dedicata sotto **Strumenti → Stato plugin**. Le soglie per "Verificare" e "Azione necessaria" sono liberamente configurabili. Dopo la configurazione il plugin verifica da solo: la prima verifica parte automaticamente, poi viene eseguita in background all'intervallo scelto (giornaliero, settimanale o mensile). La notifica via email in caso di azione necessaria è attiva per impostazione predefinita e può essere personalizzata o disattivata nelle impostazioni.

**Nota sul valore «Testato fino a»:** questo valore è mantenuto dall'autore stesso del plugin e non è verificato da nessun altro. Un rilievo basato su di esso è un indizio, non una prova — la data dell'ultimo aggiornamento dice in genere di più sul reale stato di manutenzione.

== Installation ==

1. Scaricare il file ZIP attuale dal [repository GitHub](https://github.com/Michele64/wp-plugin-health-check/releases)
2. Caricarlo da **Plugin → Aggiungi nuovo → Carica plugin**, oppure estrarlo in `wp-content/plugins/`
3. Attivare il plugin

Gli aggiornamenti vengono recuperati automaticamente dal repository GitHub — non è necessario alcun server di aggiornamento separato.

== Changelog ==

= 1.5.9 =
* Corretto: le date «Ultimo aggiornamento» nell'elenco dei plugin e nella tabella del report ora utilizzano il fuso orario del sito (wp_date() invece di date_i18n()).
* L'URL della pagina di amministrazione ora utilizza lo slug inglese (tools.php?page=wp-plugin-health-check invece di plugin-zustandspruefung).
* Il vecchio Plugin Update Checker v5.7 inutilizzato è stato rimosso dal repository (il plugin carica la v6.x da lib/).
* Commento del codice tradotto in inglese.

= 1.5.8 =
* Aggiunte traduzioni: spagnolo, portoghese (Brasile), olandese, polacco, giapponese e cinese (semplificato).

= 1.5.7 =
* L'inglese è ora la lingua di origine e il nome visualizzato è «Plugin Health Check» (tedesco, danese, italiano e francese come traduzioni); l'update checker è passato alla 6.x e il popup «Visualizza dettagli» ora ripiega anche sulla stessa lingua (ad es. de_AT mostra il testo tedesco).

= 1.5.6 =
* Il controllo degli aggiornamenti viene ora caricato solo nel backend, nel cron e in WP-CLI; il frontend non carica più i file dell'updater a ogni richiesta.

= 1.5.5 =
* L'e-mail di notifica segnala ora anche WordPress o PHP obsoleti (stato «Azione necessaria» nella tabella «Ambiente»), non solo i plugin critici. Come per i plugin vale «solo per nuovi riscontri».

= 1.5.4 =
* La pagina del rapporto mostra ora WordPress e PHP in una tabella «Ambiente» con versione, versione consigliata, stato e riscontro (fonte: WordPress.org, come Salute del sito; nessun host aggiuntivo).

= 1.5.3 =
* La pagina del rapporto mostra ora la versione di WordPress e di PHP del sito accanto all'ora dell'ultimo controllo.

= 1.5.2 =
* L'e-mail di notifica indica ora anche la versione di WordPress e di PHP del sito.

= 1.5.1 =
* Il link "Home page del plugin" (elenco plugin e finestra dei dettagli) ora punta al repository GitHub invece di chesi.net (header "Plugin URI").

= 1.5.0 =
* I plugin su GitHub vengono ora valutati con gli stessi criteri dei plugin della directory di WordPress.org: la data dell'ultima release e "Tested up to" dal readme.txt della release sostituiscono i dati della directory. Un plugin GitHub aggiornato di recente appare quindi come "Mantenuto", uno non aggiornato da tempo come "Verificare" o "Azione necessaria". Vale anche per Stato plugin stesso.
* La richiesta usa il feed delle release e raw.githubusercontent.com e non pesa sul rigido limite dell'API di GitHub; solo i repository senza release ricorrono all'API (con il token, se definito).
* Se GitHub non è raggiungibile, appare "Fonte di aggiornamento propria" (info) invece di un allarme. I plugin con Update URI verso un altro host continuano a non essere valutati.
* Nuovi testi tradotti in inglese, danese, italiano e francese.

= 1.4.0 =
* I plugin con una propria fonte di aggiornamento vengono ora riconosciuti: se un plugin indica nell'header "Update URI" un host diverso da WordPress.org (ad es. GitHub), viene mostrato come "Fonte di aggiornamento propria" invece di "Fonte esterna" e non viene verificato rispetto alla directory di WordPress.org. Vale anche per Stato plugin stesso (Update URI verso il suo repository GitHub).
* Evita falsi riscontri se nella directory esiste per caso un altro plugin con lo stesso nome di cartella.
* Nuovi testi tradotti in inglese, danese, italiano e francese.

= 1.3.1 =
* Pacchetto di rilascio più snello: i file di sviluppo (script di versione, README.md, documentazione per sviluppatori, file sorgente .po/.pot) non fanno più parte del download e quindi non finiscono più sui siti. Nessuna modifica funzionale.

= 1.3.0 =
* Orario della verifica configurabile: ora del giorno (predefinita 03:00, nel fuso orario del sito), con in più il giorno della settimana per "settimanale" e il giorno del mese (1–28) per "mensile". La pianificazione è ora un'unica "prossima data" ricalcolata dopo ogni esecuzione invece di un intervallo fisso, così orario, giorno della settimana e giorno del mese vengono rispettati esattamente (anche con il cambio ora legale/solare).
* Le installazioni esistenti vengono portate alla prossima data secondo le nuove impostazioni alla prima visita della bacheca (predefinito: lunedì 03:00 per "settimanale").
* Gli orari ("Ultima verifica", "Prossima esecuzione") sono ora mostrati nel fuso orario del sito; prima potevano risultare sfalsati della differenza di fuso.
* La prossima data viene pianificata prima dell'esecuzione, così la pianificazione resta valida anche se un'esecuzione fallisce o è bloccata.

= 1.2.1 =
* Compatibilità: "Tested up to" portato a WordPress 7.2 (7.2 è stato rilasciato l'8 dicembre 2026). Nessuna modifica funzionale.

= 1.2.0 =
* Verifica automatica: dopo la configurazione il plugin verifica da solo. La prima verifica parte automaticamente poco dopo l'attivazione, poi la verifica viene eseguita all'intervallo scelto (giornaliero, settimanale o mensile; predefinito: settimanale). La verifica automatica è ora un'impostazione a sé e non è più legata alla notifica via e-mail.
* Il report viene ora salvato in modo permanente invece di scadere dopo una settimana — in precedenza, con una verifica mensile, il report risultava vuoto per tre settimane su quattro.
* La pianificazione si ripara da sola: se la voce cron manca o non corrisponde alle impostazioni, viene ricreata alla visita successiva della bacheca (anche dopo un aggiornamento tramite l'update checker, in cui il plugin non viene riattivato).
* E-mail: nuova opzione "Invia l'e-mail solo se ci sono nuovi riscontri" (predefinita: attiva), così le verifiche giornaliere o settimanali non inviano ogni volta la stessa e-mail.
* La pagina delle impostazioni mostra l'ultima e la prossima esecuzione automatica e avvisa se WP-Cron non funziona in modo affidabile.
* "Controlla ora" mostra ora una barra di avanzamento (plugin per plugin); senza JavaScript resta il normale modulo come alternativa.
* Le verifiche si bloccano a vicenda, in modo che cron ed esecuzione manuale non verifichino mai contemporaneamente.
* Alla cancellazione del plugin vengono rimossi tutti i dati salvati (uninstall.php).
* Aggiunte le traduzioni per i nuovi testi (en, da, it, fr); i file sorgente .po sono ora inclusi.
* bump-version.sh imposta ora la versione anche nei file readme-{locale}.txt.

= 1.1.14 =
* Il popup "Visualizza dettagli" (Descrizione, Installazione, Changelog, Avviso di aggiornamento) viene ora localizzato, invece di mostrare sempre il readme.txt tedesco. Per ogni lingua supportata è incluso un readme-{locale}.txt nello stesso formato, letto automaticamente in base alla lingua del sito. Anche la breve descrizione sotto il nome del plugin nell'elenco plugin viene ora tradotta.
* Aggiunta una sezione "Upgrade Notice" al readme (prima non esisteva)

= 1.1.13 =
* Aggiunte le traduzioni in danese, italiano e francese

= 1.1.12 =
* Aggiunta la traduzione inglese (en_US e en_GB). In precedenza la cartella /languages conteneva solo il modello .pot, senza alcun file .mo compilato — poiché i testi sorgente sono in tedesco, qualsiasi sito non tedesco mostrava il testo originale tedesco per mancanza di una traduzione.

= 1.1.11 =
* Seguito della 1.1.10: lo scorrimento verso l'alto dopo "Controlla ora" non funzionava in modo affidabile perché veniva eseguito troppo presto, prima del successivo ripristino della posizione di scorrimento da parte del browser. Ora viene forzato anche all'evento load e dopo un breve ritardo; l'URL di reindirizzamento è inoltre univoco per ogni controllo (timestamp anziché un valore fisso).

= 1.1.10 =
* Corretto: dopo "Controlla ora" la pagina si posizionava sull'ultima posizione di scorrimento visitata invece che sul report appena generato, perché l'URL di reindirizzamento è identico ad ogni controllo e il browser ripristina per essa la posizione di scorrimento memorizzata. Ora lo scorrimento viene riportato esplicitamente in cima alla pagina.

= 1.1.9 =
* Corretto: dopo il salvataggio delle impostazioni la pagina saltava in cima invece di tornare alla sezione impostazioni (al reindirizzamento mancava l'ancora)

= 1.1.8 =
* La notifica via email supporta ora più indirizzi destinatari separati da virgola. Ogni indirizzo viene validato singolarmente; gli indirizzi non validi vengono scartati al salvataggio e segnalati con un avviso.

= 1.1.7 =
* Corretto un esito errato "Azione necessaria" per i plugin dotati di un proprio controllo aggiornamenti (incluso questo stesso plugin, tramite GitHub): il controllo "conosciuto nella directory di WordPress.org" verificava in precedenza solo la presenza di una voce nel transient update_plugins — che però viene popolato anche da sistemi di aggiornamento di terze parti, non solo da WordPress.org. Ora viene verificato anche il formato dell'id ("w.org/plugins/…"), presente solo nelle voci realmente provenienti da wordpress.org.

= 1.1.6 =
* Aggiunta l'autenticazione GitHub opzionale per il controllo aggiornamenti (costante WPHC_GITHUB_TOKEN in wp-config.php) per evitare errori 403 dovuti ai limiti di frequenza di GitHub o al rilevamento di abusi basato su IP negli hosting condivisi

= 1.1.5 =
* La notifica via email è ora attiva per impostazione predefinita (in precedenza: disattivata)
* Aggiunto un hook di attivazione affinché il cron venga effettivamente configurato in linea con il valore predefinito su una nuova installazione

= 1.1.4 =
* Modificata la frequenza predefinita della notifica via email a "mensile" (in precedenza: "settimanale")

= 1.1.3 =
* Il numero di versione viene ora letto dinamicamente dall'intestazione del plugin, invece di essere anche codificato fisso
* Aggiornato "Testato fino a" alla versione 7.1

= 1.1.2 =
* Prima release tramite il repository GitHub pubblico con aggiornamenti automatici (Plugin Update Checker)
* Predisposizione multilingua: tutti i testi visibili sono traducibili tramite il text domain "wp-plugin-health-check"
* Aggiunti README.md e readme.txt

Le note di rilascio precedenti (prima del passaggio a GitHub) non sono documentate in dettaglio. I commit più vecchi si trovano nella [cronologia dei commit su GitHub](https://github.com/Michele64/wp-plugin-health-check/commits/main).

== Upgrade Notice ==

= 1.3.0 =
La verifica automatica viene ora eseguita a un orario configurabile (predefinito: lunedì alle 03:00 per "settimanale"). La data viene reimpostata alla prima visita della bacheca dopo l'aggiornamento; si può regolare in Strumenti → Stato plugin → Impostazioni.

= 1.2.0 =
Dopo la configurazione il plugin verifica ora da solo (predefinito: settimanale, prima verifica automatica). Le installazioni esistenti mantengono il comportamento precedente: se la notifica via e-mail era disattivata, resta disattivata anche la verifica automatica — si attiva in Strumenti → Stato plugin → Impostazioni.

= 1.1.13 =
Aggiunge le traduzioni in danese, italiano e francese. Nessuna azione necessaria.

= 1.1.8 =
La notifica via email accetta ora un elenco di indirizzi separati da virgola. Se avete sempre usato un solo indirizzo, per voi non cambia nulla.

= 1.1.6 =
Se il controllo aggiornamenti mostra un errore GitHub 403, ora è possibile impostare WPHC_GITHUB_TOKEN in wp-config.php per risolverlo — vedere il README del plugin per i dettagli.
