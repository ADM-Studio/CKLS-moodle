#!/usr/bin/env bash
# Builds the release ZIPs in dist/:
#   local_ckls.zip   Moodle Marketplace upload (single ckls/ folder), via scripts/package.sh
#   mod_ckls.zip     Moodle Marketplace upload (single ckls/ folder), via scripts/package.sh
#   capabl-ckls-bundle-<release>.zip  Both plugins laid out as local/ckls and mod/ckls,
#                                      to unzip into the Moodle root (website download)
set -euo pipefail

root="$(cd "$(dirname "$0")/.." && pwd)"
dist="$root/dist"
release="$(sed -n "s/^\$plugin->release *= *'\(.*\)';/\1/p" "$root/local/ckls/version.php")"
excludes=(-x '*.DS_Store' -x '*/node_modules/*' -x '*/.git*')

rm -rf "$dist" && mkdir -p "$dist"

"$root/scripts/package.sh"
(cd "$root" && zip -qr "$dist/capabl-ckls-bundle-$release.zip" local/ckls mod/ckls README.md LICENSE "${excludes[@]}")

ls -lh "$dist"
