#!/usr/bin/env bash
# Checks that the version numbers match, then packages the plugin.
set -euo pipefail
cd "$(dirname "$0")/.."

SLUG=unhurried-updates
VERSION=$(sed -nE 's/^ \* Version: +([^ ]+)$/\1/p' "$SLUG.php")
STABLE=$(sed -nE 's/^Stable tag: +([^ ]+)$/\1/p' pluginreadme.md)

if ! [[ $VERSION =~ ^[0-9]+\.[0-9]+\.[0-9]+(-[0-9A-Za-z.]+)?$ ]]; then
    echo "Invalid version in $SLUG.php: '$VERSION'" >&2
    exit 1
fi
if [[ $VERSION != *-* ]]; then
    if [[ $VERSION != "$STABLE" ]]; then
        echo "Version $VERSION does not match the stable tag $STABLE in pluginreadme.md" >&2
        exit 1
    fi
    if ! grep -qxF "### $VERSION" pluginreadme.md; then
        echo "pluginreadme.md has no changelog entry for $VERSION" >&2
        exit 1
    fi
fi

rm -rf build "$SLUG-$VERSION.zip"
mkdir -p "build/$SLUG"
cp "$SLUG.php" uninstall.php LICENSE "build/$SLUG/"
cp pluginreadme.md "build/$SLUG/readme.txt"
(cd build && zip -qrX "../$SLUG-$VERSION.zip" "$SLUG")
echo "Created $SLUG-$VERSION.zip"

if [[ -n ${GITHUB_OUTPUT:-} ]]; then
    echo "version=$VERSION" >> "$GITHUB_OUTPUT"
fi
