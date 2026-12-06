#!/bin/bash
# Builds intercardinal-websites.zip (top folder intercardinal-websites/, which WordPress needs to update in place).
set -e
cd "$(dirname "$0")/.."
./bin/check-version.sh >/dev/null
rm -f intercardinal-websites.zip
python3 - <<'PY'
import os, zipfile
with zipfile.ZipFile('intercardinal-websites.zip', 'w', zipfile.ZIP_DEFLATED) as z:
    for root, dirs, files in os.walk('intercardinal-websites'):
        dirs.sort()
        for f in sorted(files):
            if f != '.DS_Store':
                z.write(os.path.join(root, f))
PY
echo "built intercardinal-websites.zip ($(./bin/check-version.sh))"
