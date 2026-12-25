#!/bin/sh
# Dev only: tools/shoot.sh <run-label> [ids]. A label starting with "compact" forces the phone tier.
# Needs the local Apache site and headless Firefox (snap). JOBS=2 splits the ids over two browsers: faster, but the
# GLB=name loads tools/shots/name.glb instead of the procedural model (single id).
# timings in *-stats.txt are then taken under load, so measure with JOBS=1.
set -eu
cd "$(dirname "$0")/.."
run=$1
ids=${2:-1,2,3,4,5,6,7,8,9,10,11,12,13,14,15,16,17,18,19,20,21,22}
jobs=${JOBS:-2}
mkdir -p tools/shots
all=$(echo "$ids" | tr ',' ' ')
for id in $all; do rm -f "tools/shots/$run-$id-stats.txt" "tools/shots/$run-$id-error.txt"; done
/opt/lampp/bin/php -S 127.0.0.1:8765 tools/shot_server.php >/dev/null 2>&1 &
pids=$!
profs=
trap 'kill $pids 2>/dev/null || true; wait $pids 2>/dev/null || true; for p in $profs; do rm -rf "$p"; done' EXIT # own PIDs only
trap 'exit 1' INT TERM # sh skips the EXIT trap on a signal (timeout, Ctrl-C) without this
j=0
while [ "$j" -lt "$jobs" ]; do
  part=$(echo "$all" | tr ' ' '\n' | awk -v n="$jobs" -v j="$j" '(NR - 1) % n == j' | paste -sd, -)
  j=$((j + 1))
  [ -n "$part" ] || continue
  prof=$(mktemp -d "$HOME/snap/firefox/common/m3dprof.XXXXXX") # fresh each run: no session restore
  profs="$profs $prof"
  firefox --headless --no-remote --profile "$prof" --window-size=1000,700 \
    "http://localhost/mantar_platformu/tools/morph3d_shots.php?ids=$part&run=$run${GLB:+&glb=$GLB}" >/dev/null 2>&1 &
  pids="$pids $!"
done
i=0
for id in $all; do
  # stats is written after all angles of a taxon
  while [ ! -f "tools/shots/$run-$id-stats.txt" ] && [ ! -f "tools/shots/$run-$id-error.txt" ]; do
    i=$((i + 1))
    [ $i -lt 600 ] || { echo "timeout at taxon $id"; exit 1; }
    sleep 0.2
  done
done
echo "$run: $(ls tools/shots | grep -c "^$run-.*png$") images"
ls tools/shots | grep "^$run-.*error" || true
