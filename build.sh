#!/usr/bin/env bash
# Membuat paket instalasi: dist/edunusa-lms-v<versi>.zip
set -euo pipefail
cd "$(dirname "$0")"

VERSION=$(grep -oP "APP_VERSION', '\K[^']+" app/bootstrap.php)
NAME="edunusa-lms-v${VERSION}"
OUT="dist/${NAME}.zip"
STAGE=$(mktemp -d)
trap 'rm -rf "$STAGE"' EXIT

mkdir -p dist
rsync -a ./ "$STAGE/$NAME/" \
  --exclude '.git/' --exclude '.gitignore' --exclude 'dist/' --exclude 'build.sh' \
  --exclude 'config/config.php' --exclude 'storage/installed.lock' \
  --exclude 'storage/uploads/*' --exclude 'storage/logs/*' \
  --exclude 'storage/sessions/*' --exclude 'storage/cache/*' \
  --exclude 'uploads/avatars/*' --exclude 'uploads/covers/*' --exclude 'uploads/branding/*' \
  --include '.gitkeep'

# Pastikan folder runtime tetap ada (beserta .gitkeep)
for d in storage/uploads storage/logs storage/sessions storage/cache uploads/avatars uploads/covers uploads/branding; do
  mkdir -p "$STAGE/$NAME/$d"; touch "$STAGE/$NAME/$d/.gitkeep"
done

find "$STAGE/$NAME" -type d -exec chmod 755 {} +
find "$STAGE/$NAME" -type f -exec chmod 644 {} +

rm -f "$OUT"
# Isi zip langsung di root (tanpa folder induk) agar bisa diekstrak ke wwwroot situs
(cd "$STAGE/$NAME" && zip -qr -X "$OLDPWD/$OUT" .)
echo "Paket dibuat: $OUT ($(du -h "$OUT" | cut -f1))"
