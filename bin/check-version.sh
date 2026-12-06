#!/bin/bash
# Checks the plugin header "Version:" and ICW_VERSION agree (and match $1, a tag version, when given).
set -e
cd "$(dirname "$0")/.."
F=intercardinal-websites/intercardinal-websites.php
HDR=$(grep -m1 -E '^\s*\*\s*Version:' "$F" | awk '{print $NF}')
CONST=$(grep -m1 "define('ICW_VERSION'" "$F" | sed -E "s/.*'([0-9][0-9.]*)'.*/\1/")
if [ "$HDR" != "$CONST" ]; then
  echo "Version mismatch: header $HDR, ICW_VERSION $CONST" >&2; exit 1
fi
if [ -n "$1" ] && [ "$1" != "$HDR" ]; then
  echo "Tag v$1 doesn't match the plugin version $HDR" >&2; exit 1
fi
echo "$HDR"
