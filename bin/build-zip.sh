#!/usr/bin/env bash
# Builds the installable zip in ./dist. Usage: bin/build-zip.sh
set -euo pipefail
cd "$(dirname "$0")/.."
SLUG="nsol-seo-solution"
VERSION="$(sed -n 's/^ \* Version: *//p' "$SLUG.php" | tr -d '[:space:]')"
STAGE="$(mktemp -d)"
mkdir -p dist "$STAGE/$SLUG"
rsync -a --exclude='.*' --exclude=dist --exclude=tests --exclude=bin --exclude=node_modules --exclude=vendor --exclude='*.zip' --exclude='*.log' ./ "$STAGE/$SLUG/"
rm -f "dist/$SLUG-$VERSION.zip"
( cd "$STAGE" && zip -qrX - "$SLUG" ) > "dist/$SLUG-$VERSION.zip"
rm -rf "$STAGE"
echo "Built dist/$SLUG-$VERSION.zip"
