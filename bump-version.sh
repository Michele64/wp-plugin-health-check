#!/bin/bash
# bump-version.sh — Skriptversion 1.1.0
#
# Setzt die Versionsnummer in Plugin-Header, readme.txt und allen
# readme-{locale}.txt und kann danach direkt committen, pushen und
# (optional) das GitHub-Release erstellen.
#
# Nutzung:  ./bump-version.sh <version> [Optionen]
#   z.B.    ./bump-version.sh 1.3.1
#
# Optionen:
#   --yes       Commit und Push ohne Rückfrage ausführen
#   --release   zusätzlich das GitHub-Release v<version> erstellen (ohne Rückfrage)
#   --no-git    nur die Versionsnummern setzen, nichts committen
#
# Ohne Optionen wird nach dem Setzen der Version nachgefragt.

set -euo pipefail

NEW=""
ASSUME_YES=0
DO_RELEASE=0
NO_GIT=0

for arg in "$@"; do
	case "$arg" in
		--yes)     ASSUME_YES=1 ;;
		--release) DO_RELEASE=1 ;;
		--no-git)  NO_GIT=1 ;;
		-*)        echo "Unbekannte Option: $arg"; exit 1 ;;
		*)         NEW="$arg" ;;
	esac
done

if [ -z "$NEW" ]; then
	echo "Nutzung: $0 <neue-version> [--yes] [--release] [--no-git]   (z.B. $0 1.3.1)"
	exit 1
fi

DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PHP_FILE="$DIR/wp-plugin-health-check.php"
README_FILE="$DIR/readme.txt"

confirm() {
	# $1 = Frage; mit --yes automatisch ja
	[ "$ASSUME_YES" -eq 1 ] && return 0
	local reply
	read -p "$1 (y/n) " -n 1 -r reply
	echo
	[[ "$reply" =~ ^[Yy]$ ]]
}

if [[ ! "$NEW" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
	echo "Warnung: '$NEW' sieht nicht nach major.minor.patch aus (z.B. 1.1.3)."
	read -p "Trotzdem fortfahren? (y/n) " -n 1 -r REPLY
	echo
	[[ "$REPLY" =~ ^[Yy]$ ]] || exit 1
fi

sed -i "s/^ \* Version:.*/ * Version:           $NEW/" "$PHP_FILE"
sed -i "s/^Stable tag:.*/Stable tag: $NEW/" "$README_FILE"
# Lokalisierte readme-{locale}.txt tragen ebenfalls einen Stable tag.
for f in "$DIR"/readme-*.txt; do
	[ -e "$f" ] && sed -i "s/^Stable tag:.*/Stable tag: $NEW/" "$f"
done

echo "Version auf $NEW gesetzt in:"
echo "  - $(basename "$PHP_FILE")"
echo "  - $(basename "$README_FILE") und readme-*.txt"
echo

if ! grep -q "^= $NEW =" "$README_FILE"; then
	echo "Hinweis: In readme.txt fehlt noch ein Changelog-Eintrag '= $NEW ='."
	echo
fi

if [ "$NO_GIT" -eq 1 ]; then
	echo "Übersprungen (--no-git). Manuell: git add . && git commit -m \"Version $NEW\" && git push"
	exit 0
fi

# --- Git ---------------------------------------------------------------
cd "$DIR"

if ! git rev-parse --is-inside-work-tree >/dev/null 2>&1; then
	echo "Kein Git-Repository in $DIR — Version wurde gesetzt, Git übersprungen."
	exit 0
fi

if [ "$(git rev-parse --show-toplevel)" != "$DIR" ]; then
	echo "Achtung: $DIR liegt in einem übergeordneten Git-Repository ($(git rev-parse --show-toplevel))."
	echo "Jedes Plugin braucht ein eigenes 'git init'. Git übersprungen."
	exit 1
fi

BRANCH="$(git rev-parse --abbrev-ref HEAD)"
echo "Branch: $BRANCH"
echo "Geänderte Dateien:"
git status --short
echo

if ! confirm "Alles committen (Nachricht \"Version $NEW\") und nach origin/$BRANCH pushen?"; then
	echo "Abgebrochen. Manuell: git add . && git commit -m \"Version $NEW\" && git push"
	exit 0
fi

echo "[1/3] git add ."
git add .

echo "[2/3] git commit"
if git diff --cached --quiet; then
	echo "  Nichts zu committen (Version war bereits gesetzt)."
else
	git commit -q -m "Version $NEW"
fi

echo "[3/3] git push"
git push -u origin "$BRANCH"
echo "Gepusht."
echo

# --- Release -----------------------------------------------------------
TAG="v$NEW"

if [ "$DO_RELEASE" -eq 0 ]; then
	if command -v gh >/dev/null 2>&1 && gh auth status >/dev/null 2>&1; then
		read -p "GitHub-Release $TAG jetzt erstellen? (y/n) " -n 1 -r REPLY
		echo
		[[ "$REPLY" =~ ^[Yy]$ ]] && DO_RELEASE=1
	else
		echo "Release $TAG noch auf GitHub erstellen (Releases → Draft a new release)."
		echo "Per Kommandozeile geht es nach 'gh auth login' mit: $0 $NEW --release"
	fi
fi

if [ "$DO_RELEASE" -eq 1 ]; then
	if ! command -v gh >/dev/null 2>&1 || ! gh auth status >/dev/null 2>&1; then
		echo "gh ist nicht installiert oder nicht angemeldet (gh auth login). Release bitte manuell erstellen."
		exit 1
	fi
	if gh release view "$TAG" >/dev/null 2>&1; then
		echo "Release $TAG existiert bereits — nichts getan."
		exit 0
	fi
	# Release-Text aus dem Changelog in readme.txt übernehmen
	NOTES="$(awk -v v="= $NEW =" '$0==v{f=1;next} /^= /{if(f)exit} /^== /{if(f)exit} f' "$README_FILE")"
	if [ -n "$NOTES" ]; then
		gh release create "$TAG" --title "$NEW" --notes "$NOTES"
	else
		gh release create "$TAG" --title "$NEW" --generate-notes
	fi
	echo "Release $TAG erstellt."
fi
