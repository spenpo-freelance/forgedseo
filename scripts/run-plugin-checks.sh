#!/usr/bin/env bash
# PHP syntax lint + unit tests for forgedseo-core (no WordPress required).
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PLUGIN="$ROOT/src/wp-content/plugins/forgedseo-core"

if ! command -v php >/dev/null 2>&1; then
  echo "php is required" >&2
  exit 1
fi

echo "==> PHP $(php -r 'echo PHP_VERSION;')"
echo "==> Lint plugin PHP"

fail=0
while IFS= read -r -d '' file; do
  if ! php -l "$file" >/dev/null; then
    php -l "$file" || true
    fail=1
  fi
done < <(find "$PLUGIN" "$ROOT/scripts/playground" "$ROOT/tests" -type f -name '*.php' -print0)

if [[ "$fail" -ne 0 ]]; then
  echo "PHP lint failed" >&2
  exit 1
fi

echo "==> Unit tests"
php "$ROOT/tests/run.php"
echo "==> OK"
