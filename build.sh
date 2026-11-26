#!/usr/bin/env bash
# Gera o zip de instalação, com a pasta savitri-leads/ na raiz.
set -euo pipefail

cd "$(dirname "$0")"
root="$PWD"
out="$(cd ../.. && pwd)/artifacts/savitri-leads.zip"
stage="$(mktemp -d)"
trap 'rm -rf "$stage"' EXIT

mkdir -p "$stage/savitri-leads"
cp -r "$root"/savitri-leads.php "$root"/readme.txt "$root"/README.md \
      "$root"/includes "$root"/assets "$root"/landing "$stage/savitri-leads/"

rm -f "$out"
( cd "$stage" && zip -qr "$out" savitri-leads -x "*.DS_Store" )

echo "gerado: $out"
unzip -l "$out" | tail -2
