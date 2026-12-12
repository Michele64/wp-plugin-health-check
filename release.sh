#!/bin/bash
# release.sh — Skriptversion 2.0.0
#
# Veröffentlicht die aktuelle Plugin-Version: prüft, dass die Version überall
# gleich eingetragen ist, committet, pusht und erstellt auf Wunsch das
# GitHub-Release v<version>.
#
# Das Skript ÄNDERT KEINE DATEIEN. Die Version wird beim Entwickeln in alle
# Dateien eingetragen; das Skript liest sie nur aus dem Plugin-Header und
# vergleicht sie mit:
#   - readme.txt und readme-*.txt   (Stable tag)
#   - README.md                     (Zeile **Version:** x.y.z)
#   - wp-plugin-health-check.md     (Zeile **Version:** x.y.z)
#
# Nutzung:  ./release.sh [Optionen]
#   --yes       Commit und Push ohne Rückfrage ausführen
#   --release   zusätzlich das GitHub-Release erstellen (ohne Rückfrage)
#   --check     nur die Versionen prüfen, nichts committen
#
# Ohne Optionen wird vor Commit/Push und vor dem Release nachgefragt.

set -euo pipefail

ASSUME_YES=0
DO_RELEASE=0
CHECK_ONLY=0

for arg in "$@"; do
	case "$arg" in
		--yes)     ASSUME_YES=1 ;;
		--release) DO_RELEASE=1 ;;
		--check)   CHECK_ONLY=1 ;;
		*)         echo "Unbekannte Option: $arg"; echo "Nutzung: $0 [--yes] [--release] [--check]"; exit 1 ;;
	esac
done

DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PHP_FILE="$DIR/wp-plugin-health-check.php"
README_FILE="$DIR/readme.txt"
DOC_FILES=("$DIR/README.md" "$DIR/wp-plugin-health-check.md")

confirm() {
	[ "$ASSUME_YES" -eq 1 ] && return 0
	local reply
	read -p "$1 (y/n) " -n 1 -r reply
	echo
	[[ "$reply" =~ ^[Yy]$ ]]
}

# --- Version lesen und abgleichen ------------------------------------------
VERSION="$(sed -n 's/^ \* Version:[[:space:]]*//p' "$PHP_FILE" | head -1 | tr -d '[:space:]')"

if [ -z "$VERSION" ]; then
	echo "Fehler: Keine Version im Plugin-Header von $(basename "$PHP_FILE") gefunden."
	exit 1
fi

if [[ ! "$VERSION" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
	echo "Fehler: '$VERSION' ist nicht im Schema major.minor.patch."
	exit 1
fi

echo "Version laut Plugin-Header: $VERSION"
echo

ERRORS=0
WARNINGS=0

for f in "$README_FILE" "$DIR"/readme-*.txt; do
	[ -e "$f" ] || continue
	found="$(sed -n 's/^Stable tag:[[:space:]]*//p' "$f" | head -1 | tr -d '[:space:]')"
	if [ "$found" != "$VERSION" ]; then
		echo "  ✗ $(basename "$f"): Stable tag ist '${found:-fehlt}', erwartet $VERSION"
		ERRORS=$((ERRORS + 1))
	fi
	if ! grep -q "^= $VERSION =" "$f"; then
		if [ "$f" = "$README_FILE" ]; then
			echo "  ✗ $(basename "$f"): Changelog-Eintrag '= $VERSION =' fehlt"
			ERRORS=$((ERRORS + 1))
		else
			echo "  ! $(basename "$f"): Changelog-Eintrag '= $VERSION =' fehlt (Warnung)"
			WARNINGS=$((WARNINGS + 1))
		fi
	fi
done

for f in "${DOC_FILES[@]}"; do
	if [ ! -e "$f" ]; then
		echo "  ✗ $(basename "$f"): Datei fehlt"
		ERRORS=$((ERRORS + 1))
		continue
	fi
	found="$(sed -n 's/^\*\*Version:\*\*[[:space:]]*//p' "$f" | head -1 | tr -d '[:space:]')"
	if [ "$found" != "$VERSION" ]; then
		echo "  ✗ $(basename "$f"): Zeile **Version:** ist '${found:-fehlt}', erwartet $VERSION"
		ERRORS=$((ERRORS + 1))
	fi
done

if [ "$ERRORS" -gt 0 ]; then
	echo
	echo "$ERRORS Fehler — Version bitte überall angleichen und erneut starten."
	exit 1
fi

echo "  ✓ Version $VERSION steht überall gleich"
[ "$WARNINGS" -gt 0 ] && echo "  ($WARNINGS Warnung(en) oben)"
echo

if [ "$CHECK_ONLY" -eq 1 ]; then
	exit 0
fi

# --- Git ---------------------------------------------------------------------
cd "$DIR"

if ! git rev-parse --is-inside-work-tree >/dev/null 2>&1; then
	echo "Kein Git-Repository in $DIR — abgebrochen."
	exit 1
fi

if [ "$(git rev-parse --show-toplevel)" != "$DIR" ]; then
	echo "Achtung: $DIR liegt in einem übergeordneten Git-Repository ($(git rev-parse --show-toplevel))."
	echo "Jedes Plugin braucht ein eigenes 'git init'. Abgebrochen."
	exit 1
fi

BRANCH="$(git rev-parse --abbrev-ref HEAD)"
echo "Branch: $BRANCH"
echo "Geänderte Dateien:"
git status --short
echo

if ! confirm "Alles committen (Nachricht \"Version $VERSION\") und nach origin/$BRANCH pushen?"; then
	echo "Abgebrochen. Manuell: git add . && git commit -m \"Version $VERSION\" && git push"
	exit 0
fi

echo "[1/3] git add ."
git add .

echo "[2/3] git commit"
if git diff --cached --quiet; then
	echo "  Nichts zu committen."
else
	git commit -q -m "Version $VERSION"
fi

echo "[3/3] git push"
git push -u origin "$BRANCH"
echo "Gepusht."
echo

# --- Release -------------------------------------------------------------------
TAG="v$VERSION"

if [ "$DO_RELEASE" -eq 0 ]; then
	if command -v gh >/dev/null 2>&1 && gh auth status >/dev/null 2>&1; then
		read -p "GitHub-Release $TAG jetzt erstellen? (y/n) " -n 1 -r REPLY
		echo
		[[ "$REPLY" =~ ^[Yy]$ ]] && DO_RELEASE=1
	else
		echo "Release $TAG noch auf GitHub erstellen (Releases → Draft a new release)."
		echo "Per Kommandozeile geht es nach 'gh auth login' mit: $0 --release"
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
	NOTES="$(awk -v v="= $VERSION =" '$0==v{f=1;next} /^= /{if(f)exit} /^== /{if(f)exit} f' "$README_FILE")"
	if [ -n "$NOTES" ]; then
		gh release create "$TAG" --title "$VERSION" --notes "$NOTES"
	else
		gh release create "$TAG" --title "$VERSION" --generate-notes
	fi
	echo "Release $TAG erstellt."
fi
