#!/bin/sh
# Developer machine only: tools/glb_optimize.sh input.glb output.glb
# meshopt geometry + WebP textures. Join, flatten, instance, palette and simplify stay off: they merge or rename the
# "part:<id>" nodes the viewer selects by (or change the anatomy).
set -eu
[ $# -eq 2 ] || { echo "usage: $0 input.glb output.glb" >&2; exit 1; }
in=$(realpath "$1")
out=$(realpath -m "$2")
work=$(mktemp -d) # private and empty: npx would run a matching package found in the current directory
trap 'rm -rf "$work"' EXIT
cd "$work"
npx --yes @gltf-transform/cli@4.5.1 optimize "$in" "$out" --compress meshopt --texture-compress webp \
  --join false --flatten false --instance false --palette false --simplify false
