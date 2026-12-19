#!/bin/sh
# Dev only: tools/shoot.sh <run-label> [ids]. A label starting with "compact" forces the phone tier. Needs the local Apache site and headless Firefox (snap).
set -eu
cd "$(dirname "$0")/.."
run=$1
ids=${2:-3,4,5,11,17,10,12}
prof=$(mktemp -d "$HOME/snap/firefox/common/m3dprof.XXXXXX") # fresh each run: no session restore
mkdir -p tools/shots
rm -f "tools/shots/$run-0-done.txt"
/opt/lampp/bin/php -S 127.0.0.1:8765 tools/shot_server.php >/dev/null 2>&1 &
srv=$!
firefox --headless --no-remote --profile "$prof" --window-size=1000,700 \
  "http://localhost/mantar_platformu/tools/morph3d_shots.php?ids=$ids&run=$run" >/dev/null 2>&1 &
ff=$!
trap 'kill $ff $srv 2>/dev/null || true; pkill -f "$prof" || true; rm -rf "$prof"' EXIT
i=0
while [ ! -f "tools/shots/$run-0-done.txt" ]; do
  i=$((i + 1))
  [ $i -lt 150 ] || { echo "timeout"; exit 1; }
  sleep 1
done
ls tools/shots | grep -c "^$run-"
