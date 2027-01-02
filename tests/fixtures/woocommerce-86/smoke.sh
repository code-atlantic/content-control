#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../../.."
fixture='tests/fixtures/woocommerce-86'
compose=(docker compose -p cc86-fixture -f "$fixture/compose.yml")
output=build/issue-86-smoke
mkdir -p "$output"
base=http://localhost:9316
curl -fsS -c "$output/cookies" "$base/wp-login.php" -o /dev/null
curl -fsS -L -b "$output/cookies" -c "$output/cookies" --data 'log=fixture-subscriber&pwd=fixture-only&wp-submit=Log+In&redirect_to=http%3A%2F%2Flocalhost%3A9316%2F&testcookie=1' "$base/wp-login.php" -o /dev/null
for theme in storefront twentytwentyfive; do
  "${compose[@]}" run --rm cli wp theme activate "$theme" >/dev/null
  curl -fsS "$base/product/fixture-restricted/" -o "$output/denied.html"
  python3 "$fixture/check-accessibility.py" "$output/denied.html" "$theme"
  grep -q CUSTOM_DENIAL_86 "$output/denied.html"
  if grep -Eq 'SECRET_LONG_86|SECRET_SUMMARY_86' "$output/denied.html"; then echo "$theme: restricted content leaked" >&2; exit 1; fi
  curl -fsS -b "$output/cookies" "$base/product/fixture-restricted/" -o "$output/allowed.html"
  grep -q SECRET_LONG_86 "$output/allowed.html"
  grep -q SECRET_SUMMARY_86 "$output/allowed.html"
  curl -fsS "$base/product/fixture-public/" -o "$output/public.html"
  grep -q PUBLIC_LONG_86 "$output/public.html"
  grep -q PUBLIC_SUMMARY_86 "$output/public.html"
  echo "$theme: denied, authorized and public responses passed"
done
