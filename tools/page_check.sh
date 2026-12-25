#!/bin/sh
# Dev only: tools/page_check.sh [ids]. Needs the local Apache site and headless Firefox (snap).
set -eu
cd "$(dirname "$0")/.."
ids=${1:-1,2,3,4,5,6,7,8,9,10,11,12,13,14,15,16,17,18,19,20,21,22}
mkdir -p tools/shots
for id in $(echo "$ids" | tr ',' ' '); do rm -f "tools/shots/page-$id-stats.txt"; done
/opt/lampp/bin/php -S 127.0.0.1:8765 tools/shot_server.php >/dev/null 2>&1 &
pids=$!
prof=$(mktemp -d "$HOME/snap/firefox/common/m3dprof.XXXXXX")
trap 'kill $pids 2>/dev/null || true; wait $pids 2>/dev/null || true; rm -rf "$prof"' EXIT # own PIDs only
trap 'exit 1' INT TERM # sh skips the EXIT trap on a signal (timeout, Ctrl-C) without this
firefox --headless --no-remote --profile "$prof" --window-size=1200,900 \
  "http://localhost/mantar_platformu/tools/page_check.php?ids=$ids&run=page" >/dev/null 2>&1 &
pids="$pids $!"
for id in $(echo "$ids" | tr ',' ' '); do
  i=0
  while [ ! -f "tools/shots/page-$id-stats.txt" ]; do
    i=$((i + 1))
    [ $i -lt 450 ] || { echo "timeout at taxon $id"; exit 1; }
    sleep 0.2
  done
  printf '%s ' "$id"; cat "tools/shots/page-$id-stats.txt"; echo
done
