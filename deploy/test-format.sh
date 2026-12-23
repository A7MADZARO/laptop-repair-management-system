#!/usr/bin/env bash
# Disposable Git history, using the project's pinned binaries. Never push the fixture.
set -euo pipefail
root=$PWD
scratch=$(mktemp -d)
trap 'rm -rf "$scratch"' EXIT
cd "$scratch"
git init -q -b fixture
git -c user.name=fixture -c user.email=fixture@example.test commit --allow-empty -qm base
base=$(git rev-parse HEAD)
git switch -qc negative
mkdir -p frontend/src backend/tests
ln -s "$root/node_modules" node_modules
ln -s "$root/backend/vendor" backend/vendor
printf '%s\n' 'export const View=()=> <div>ok</div>' > frontend/src/Bad.jsx
printf '%s\n' '<?php' 'function example(){return 1;}' > backend/tests/Bad.php
git add frontend/src backend/tests
git -c user.name=fixture -c user.email=fixture@example.test commit -qm malformed
if python3 "$root/deploy/check-format.py" "$base" > result; then
  echo 'Malformed sources passed' >&2
  exit 1
fi
grep -F 'Bad.php: format with' result
grep -F 'Bad.jsx: format with' result
echo 'Negative format checks passed on isolated branch'
