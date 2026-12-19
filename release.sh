#!/usr/bin/env bash
# Reads the current version and publishes it: commit, tag, push, GitHub release.
# This script does NOT change any file. Update the version everywhere first.
set -euo pipefail

SLUG="wp-plugin-health-check"
cd "$(dirname "$0")"

# Version from the plugin header.
VERSION="$(grep -m1 -E '^\s*\*\s*Version:' "$SLUG.php" | sed -E 's/.*Version:\s*//; s/\s+$//')"
[[ "$VERSION" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] || { echo "Invalid version in $SLUG.php: '$VERSION'" >&2; exit 1; }

# Consistency check.
fail=0
check() { # file, expected-pattern
	if ! grep -qE "$2" "$1"; then echo "Version mismatch in $1 (expected $VERSION)" >&2; fail=1; fi
}
check README.md    "^\*\*Version:\*\* $VERSION$"
check "$SLUG.md"   "^\*\*Version:\*\* $VERSION$"
for f in readme.txt readme-*.txt; do check "$f" "^Stable tag: $VERSION$"; check "$f" "^= $VERSION =$"; done
[ "$fail" -eq 0 ] || exit 1

TAG="v$VERSION"
git rev-parse "$TAG" >/dev/null 2>&1 && { echo "Tag $TAG already exists." >&2; exit 1; }

git add -A
git commit -m "Release $VERSION" || echo "Nothing to commit."
git tag "$TAG"

# Release ZIP from the tagged commit (export-ignore rules in .gitattributes apply;
# folder inside the ZIP without version number).
ZIP="$PWD/$SLUG-$VERSION.zip"
rm -f "$ZIP"
git archive --format=zip --prefix="$SLUG/" -o "$ZIP" "$TAG"

git push origin HEAD
git push origin "$TAG"

gh release create "$TAG" "$ZIP" --title "$VERSION" --generate-notes

# Keep the ZIP in the project folder (parent directory) for manual upload.
cp "$ZIP" "../$SLUG-$VERSION.zip"
rm -f "$ZIP"
echo "Released $TAG (ZIP also copied to project folder)"
