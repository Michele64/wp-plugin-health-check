=== Plugin Health Check ===
Contributors: michelechesi
Tags: plugins, maintenance, security, updates
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.5.9
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Sprawdza każdą zainstalowaną wtyczkę względem katalogu WordPress.org i oznacza wtyczki zamknięte, porzucone lub od dawna nieutrzymywane.

== Description ==

Przy każdym sprawdzeniu Plugin Health Check skanuje wszystkie zainstalowane wtyczki i porównuje je z katalogiem WordPress.org. Wykrywa:

* Wtyczki usunięte z katalogu (np. z powodu problemów z bezpieczeństwem lub naruszeń zasad)
* Wtyczki, które od wielu miesięcy nie otrzymały aktualizacji
* Wtyczki przetestowane tylko z wyraźnie starszą wersją WordPress

Wyniki pojawiają się bezpośrednio jako dodatkowa kolumna na zwykłej liście wtyczek oraz na osobnej stronie raportu w **Narzędzia → Plugin Health**. Progi dla „Do przeglądu” i „Wymagane działanie” można dowolnie ustawić. Po konfiguracji wtyczka sprawdza sama: pierwsze uruchomienie startuje automatycznie, a potem sprawdzanie działa w tle w wybranym interwale (codziennie, co tydzień lub co miesiąc). Powiadomienia e-mail o wymaganym działaniu są domyślnie włączone i można je dostosować lub wyłączyć w ustawieniach.

**Uwaga o wartości „Przetestowano do”:** wartość tę utrzymuje sam autor wtyczki i nikt inny jej nie sprawdza. Ustalenie oparte na niej jest wskazówką, nie dowodem – data ostatniej aktualizacji zwykle więcej mówi o tym, jak dobrze wtyczka jest utrzymywana.

== Installation ==

1. Pobierz aktualny plik ZIP z [repozytorium GitHub](https://github.com/Michele64/wp-plugin-health-check/releases)
2. Prześlij go w **Wtyczki → Dodaj nową → Wyślij wtyczkę na serwer** lub rozpakuj do `wp-content/plugins/`
3. Aktywuj wtyczkę

Aktualizacje są pobierane automatycznie z repozytorium GitHub – osobny serwer aktualizacji nie jest potrzebny.

== Changelog ==

= 1.5.9 =
* Naprawiono: daty „Ostatnia aktualizacja” na liście wtyczek i w tabeli raportu używają teraz strefy czasowej witryny (wp_date() zamiast date_i18n()).
* Adres URL strony administracyjnej używa teraz angielskiego sluga (tools.php?page=wp-plugin-health-check zamiast plugin-zustandspruefung).
* Usunięto nieużywany stary Plugin Update Checker v5.7 z repozytorium (wtyczka ładuje v6.x z lib/).
* Komentarz w kodzie przetłumaczono na angielski.

= 1.5.8 =
* Dodano tłumaczenia: hiszpański, portugalski (Brazylia), niderlandzki, polski, japoński i chiński (uproszczony).

= 1.5.7 =
* Angielski jest teraz językiem źródłowym, a wyświetlana nazwa to „Plugin Health Check” (niemiecki, duński, włoski i francuski jako tłumaczenia); moduł sprawdzania aktualizacji zaktualizowano do wersji 6.x, a okno „Szczegóły” korzysta teraz także z tego samego języka (np. de_AT pokazuje tekst niemiecki).

= 1.5.6 =
* Moduł sprawdzania aktualizacji jest teraz ładowany tylko w panelu, przy cronie i w WP-CLI; frontend nie ładuje już plików aktualizatora przy każdym żądaniu.

= 1.5.5 =
* E-mail z powiadomieniem zgłasza teraz także nieaktualny WordPress lub PHP (status „wymagane działanie” w tabeli „Środowisko”), nie tylko krytyczne wtyczki. Podobnie jak przy wtyczkach obowiązuje „tylko przy nowych ustaleniach”.

= 1.5.4 =
* Strona raportu pokazuje teraz WordPress i PHP jako tabelę „Środowisko” z wersją, wersją zalecaną, statusem i ustaleniem (źródło: WordPress.org, tak jak Kondycja witryny; bez dodatkowych hostów).

= 1.5.3 =
* Strona raportu pokazuje teraz wersję WordPress i PHP witryny obok czasu ostatniego sprawdzenia.

= 1.5.2 =
* E-mail z powiadomieniem zawiera teraz także wersję WordPress i PHP witryny.

= 1.5.1 =
* Link „Strona wtyczki” (lista wtyczek i okno szczegółów) wskazuje teraz repozytorium GitHub zamiast chesi.net (nagłówek „Plugin URI”).

Informacje o wcześniejszych wydaniach znajdziesz w [historii commitów na GitHubie](https://github.com/Michele64/wp-plugin-health-check/commits/main).
