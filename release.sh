#!/bin/bash
# release.sh — Skriptversion 1.0.0
#
# Veröffentlicht den aktuellen Stand auf GitHub: Version prüfen, committen,
# pushen und (optional) das GitHub-Release v<version> erstellen.
#
# Das Skript ÄNDERT KEINE DATEIEN. Die Version wird beim Entwickeln in alle
# Dateien geschrieben; hier wird sie nur gelesen und auf Übereinstimmung geprüft.
#
# Quelle der Version: die feste Zeile   **Version:** x.y.z   in README.md
# Gegengeprüft werden:
#   - <projekt>.md              (gleiche feste Zeile)
#   - Plugin-Header             (" * Version: x.y.z" in der Haupt-PHP-Datei)
#   - readme.txt, readme-*.txt  ("Stable tag: x.y.z")
#
# Nutzung:  ./release.sh [Optionen]     (im Projektordner ausführen)
#
# Optionen:
#   --yes       Commit und Push ohne Rückfrage ausführen
#   --release   zusätzlich das GitHub-Release v<version> erstellen (ohne Rückfrage)
#   --check     nur Version lesen und prüfen, nichts committen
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
		-h|--help) sed -n '2,24p' "$0"; exit 0 ;;
		*)         echo "Unbekannte Option: $arg  (Hilfe: $0 --help)"; exit 1 ;;
	esac
done

DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$DIR"

confirm() {
	# $1 = Frage; mit --yes automatisch ja
	[ "$ASSUME_YES" -eq 1 ] && return 0
	local reply
	read -p "$1 (y/n) " -n 1 -r reply
	echo
	[[ "$reply" =~ ^[Yy]$ ]]
}

# Liest die Version aus der festen Zeile "**Version:** x.y.z" einer .md-Datei.
md_version() {
	sed -n -E 's/^\*\*Version:\*\*[[:space:]]*([0-9]+\.[0-9]+\.[0-9]+).*/\1/p' "$1" | head -n 1
}

# --- 1. Projekt erkennen ----------------------------------------------
# Haupt-PHP-Datei = die *.php im Hauptordner mit "Plugin Name:" im Header.
PHP_FILE=""
for f in "$DIR"/*.php; do
	[ -e "$f" ] || continue
	if head -n 30 "$f" | grep -q "Plugin Name:"; then
		PHP_FILE="$f"
		break
	fi
done
SLUG=""
[ -n "$PHP_FILE" ] && SLUG="$(basename "$PHP_FILE" .php)"
[ -z "$SLUG" ] && SLUG="$(basename "$DIR")"
PROJECT_MD="$DIR/$SLUG.md"
README_MD="$DIR/README.md"
README_TXT="$DIR/readme.txt"

echo "[1/5] Version lesen und prüfen ($SLUG)"

if [ ! -f "$README_MD" ]; then
	echo "Fehler: README.md fehlt."
	exit 1
fi

VERSION="$(md_version "$README_MD")"
if [ -z "$VERSION" ]; then
	echo "Fehler: In README.md fehlt die Zeile  **Version:** x.y.z"
	exit 1
fi

# --- 2. Abgleich -------------------------------------------------------
ERRORS=0
check() {
	# $1 = Datei (Anzeigename), $2 = gefundene Version
	if [ -z "$2" ]; then
		echo "  ✗ $1: keine Version gefunden"
		ERRORS=$((ERRORS + 1))
	elif [ "$2" != "$VERSION" ]; then
		echo "  ✗ $1: $2 (erwartet $VERSION)"
		ERRORS=$((ERRORS + 1))
	else
		echo "  ✓ $1: $2"
	fi
}

check "README.md" "$VERSION"

if [ -f "$PROJECT_MD" ]; then
	check "$(basename "$PROJECT_MD")" "$(md_version "$PROJECT_MD")"
else
	echo "  ✗ $(basename "$PROJECT_MD") fehlt"
	ERRORS=$((ERRORS + 1))
fi

if [ -n "$PHP_FILE" ]; then
	PHP_VERSION="$(sed -n -E 's/^[[:space:]]*\*?[[:space:]]*Version:[[:space:]]*([^[:space:]]+).*/\1/p' "$PHP_FILE" | head -n 1)"
	check "$(basename "$PHP_FILE") (Header)" "$PHP_VERSION"
fi

for f in "$README_TXT" "$DIR"/readme-*.txt; do
	[ -e "$f" ] || continue
	check "$(basename "$f")" "$(sed -n -E 's/^Stable tag:[[:space:]]*([^[:space:]]+).*/\1/p' "$f" | head -n 1)"
done

if [ "$ERRORS" -gt 0 ]; then
	echo
	echo "Abbruch: Die Version stimmt nicht überall überein. Es wurde nichts geändert."
	exit 1
fi

if [ -f "$README_TXT" ] && ! grep -q "^= $VERSION =" "$README_TXT"; then
	echo
	echo "Hinweis: In readme.txt fehlt ein Changelog-Eintrag '= $VERSION ='."
fi

echo
echo "Version $VERSION ist überall identisch."

if [ "$CHECK_ONLY" -eq 1 ]; then
	exit 0
fi

# --- 3. Git ------------------------------------------------------------
if ! git rev-parse --is-inside-work-tree >/dev/null 2>&1; then
	echo "Kein Git-Repository in $DIR. Zuerst 'git init' und Remote einrichten."
	exit 1
fi

if [ "$(git rev-parse --show-toplevel)" != "$DIR" ]; then
	echo "Achtung: $DIR liegt in einem übergeordneten Git-Repository ($(git rev-parse --show-toplevel))."
	echo "Jedes Projekt braucht ein eigenes 'git init'."
	exit 1
fi

BRANCH="$(git symbolic-ref --short HEAD)"
echo
echo "Branch: $BRANCH"
echo "Geänderte Dateien:"
git status --short
echo

if ! confirm "Alles committen (Nachricht \"Version $VERSION\") und nach origin/$BRANCH pushen?"; then
	echo "Abgebrochen. Manuell: git add . && git commit -m \"Version $VERSION\" && git push"
	exit 0
fi

echo "[2/5] git add ."
git add .

echo "[3/5] git commit"
if git diff --cached --quiet; then
	echo "  Nichts zu committen (Stand ist bereits eingecheckt)."
else
	git commit -q -m "Version $VERSION"
fi

echo "[4/5] git push"
git push -u origin "$BRANCH"
echo "Gepusht."
echo

# --- 4. Release --------------------------------------------------------
TAG="v$VERSION"
echo "[5/5] GitHub-Release $TAG"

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
	NOTES=""
	if [ -f "$README_TXT" ]; then
		NOTES="$(awk -v v="= $VERSION =" '$0==v{f=1;next} /^= /{if(f)exit} /^== /{if(f)exit} f' "$README_TXT")"
	fi
	if [ -n "$NOTES" ]; then
		gh release create "$TAG" --title "$VERSION" --notes "$NOTES"
	else
		gh release create "$TAG" --title "$VERSION" --generate-notes
	fi
	echo "Release $TAG erstellt."
fi
