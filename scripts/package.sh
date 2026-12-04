#!/usr/bin/env bash
# SPDX-License-Identifier: GPL-3.0-or-later
#
# Builds the Moodle installation packages:
#   dist/local_ckls.zip
#   dist/mod_ckls.zip
# Each archive holds a single top-level ckls/ directory with the plugin,
# its README.md and the repository LICENSE, then is validated.
#
# Usage: scripts/package.sh [plugin ...]   (default: local_ckls mod_ckls)
set -euo pipefail

root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
dist="$root/dist"
plugins=("$@")
[ ${#plugins[@]} -gt 0 ] || plugins=(local_ckls mod_ckls)

for cmd in zip unzip; do
    command -v "$cmd" >/dev/null || { echo "error: '$cmd' is required" >&2; exit 1; }
done

stage="$(mktemp -d)"
trap 'rm -rf "$stage"' EXIT
mkdir -p "$dist"

fail() { echo "error: $*" >&2; exit 1; }

build() {
    local component="$1"
    local type="${component%%_*}" name="${component#*_}"
    local src="$root/$type/$name"
    local zipfile="$dist/$component.zip"

    [ -f "$src/version.php" ] || fail "$src/version.php not found"

    rm -rf "${stage:?}/$component" "$zipfile"
    mkdir -p "$stage/$component"
    cp -R "$src" "$stage/$component/$name"
    cp "$root/LICENSE" "$stage/$component/$name/LICENSE"
    find "$stage/$component" \( -name '.DS_Store' -o -name '._*' -o -name '.git*' \
        -o -name 'node_modules' -o -name '*.zip' -o -name 'phpunit.xml' \) -prune -exec rm -rf {} +

    (cd "$stage/$component" && zip -qrX "$zipfile" "$name")
    validate "$component" "$zipfile" "$name"
}

validate() {
    local component="$1" zipfile="$2" name="$3"
    local listing versionphp release

    unzip -tq "$zipfile" >/dev/null || fail "$zipfile failed the integrity test"

    listing="$(unzip -Z1 "$zipfile")"
    versionphp="$(unzip -p "$zipfile" "$name/version.php")"

    local tops
    tops="$(cut -d/ -f1 <<<"$listing" | sort -u)"
    [ "$tops" = "$name" ] || fail "$zipfile must contain a single top-level '$name/' directory (found: $tops)"

    for required in version.php README.md LICENSE lang/en/; do
        grep -q "^$name/$required" <<<"$listing" || fail "$zipfile is missing $name/$required"
    done

    grep -Eq "^\\\$plugin->component[[:space:]]*=[[:space:]]*'$component';" <<<"$versionphp" \
        || fail "$name/version.php in $zipfile does not declare component '$component'"

    if [ -d "$root/${component%%_*}/$name/amd/src" ]; then
        local js module
        for js in "$root/${component%%_*}/$name"/amd/src/*.js; do
            module="$(basename "$js" .js)"
            grep -qx "$name/amd/build/$module.min.js" <<<"$listing" \
                || fail "$zipfile is missing compiled AMD module amd/build/$module.min.js"
        done
    fi

    release="$(sed -n "s/^\$plugin->release *= *'\(.*\)';.*/\1/p" <<<"$versionphp")"
    echo "ok  $(basename "$zipfile")  component=$component  release=$release  files=$(grep -vc '/$' <<<"$listing")"
}

for component in "${plugins[@]}"; do
    case "$component" in
        local_ckls|mod_ckls) build "$component" ;;
        *) fail "unknown plugin '$component'" ;;
    esac
done
