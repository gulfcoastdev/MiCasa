#!/bin/sh
# Run every test in the project.
#
#   sh bin/test.sh              # everything available
#   sh bin/test.sh --fast       # skip anything needing a server or the network
#
# Each stage prints one line and the script exits non-zero if any stage fails,
# so this is the single command to run before deploying.
#
# Stages that need something absent (a web server, Node for Playwright) are
# reported as SKIP with the reason. A skip is never counted as a pass — a
# silently-skipped suite is how a broken test stays green for months.

set -u
cd "$(dirname "$0")/.."

# node comes from fnm, which is activated in ~/.zshrc — and that is read only by
# interactive shells. Without this, running the suite from a script, an editor or
# CI finds no node and skips the JS stages, which looks identical to passing.
if ! command -v node >/dev/null 2>&1 && command -v fnm >/dev/null 2>&1; then
  eval "$(fnm env)" 2>/dev/null || true
fi

FAST=0
[ "${1:-}" = "--fast" ] && FAST=1

PASS=0; FAIL=0; SKIP=0
FAILED_STAGES=""

green() { printf '\033[32m%s\033[0m' "$1"; }
red()   { printf '\033[31m%s\033[0m' "$1"; }
grey()  { printf '\033[90m%s\033[0m' "$1"; }

# run LABEL COMMAND... — prints the command's own summary line on success,
# its full output on failure.
run() {
  label="$1"; shift
  output=$("$@" 2>&1)
  if [ $? -eq 0 ]; then
    printf '  %s %s\n' "$(green ' ok ')" "$(printf '%s' "$output" | tail -1)"
    PASS=$((PASS + 1))
  else
    printf '  %s %s\n' "$(red 'FAIL')" "$label"
    printf '%s\n' "$output" | sed 's/^/       /'
    FAIL=$((FAIL + 1))
    FAILED_STAGES="$FAILED_STAGES\n    - $label"
  fi
}

skip() {
  printf '  %s %-28s %s\n' "$(grey 'skip')" "$1" "$(grey "$2")"
  SKIP=$((SKIP + 1))
}

echo
echo "Data contracts"
run "validate-data"      php bin/validate-data.php

echo
echo "Unit tests (pure, no network)"
run "availability"       php tests/availability-test.php
run "fees"               php tests/fees-test.php
run "ical"               php tests/ical-test.php
run "landmarks"          php tests/landmarks-test.php
run "schema"             php tests/schema-test.php
run "unit page"          php tests/unit-page-test.php
run "unit card CTA"      php tests/unit-card-test.php
run "ad routes"          php tests/ad-routes-test.php
run "seo routes"         php tests/seo-routes-test.php
run "audience pages"     php tests/audience-pages-test.php
run "webmcp"             php tests/webmcp-test.php
run "deploy excludes"    php tests/deploy-test.php
run "admin"              php tests/admin-test.php

# The client-side helpers, actually executed. The PHP suites above check that the
# renderers call them; only a JS runtime catches a helper and its callers
# disagreeing about the shape of a result — which is how "$NaN/mo" once reached
# the home page. Plain node, no npm install needed.
if command -v node >/dev/null 2>&1; then
  run "unit card JS"     node tests/unit-card-js-test.mjs
else
  skip "unit card JS" "Node not installed — see PROJECT_STRUCTURE.md"
fi

echo
echo "Integration"
# Drives the real endpoint files through php-cgi, so it needs no web server but
# does need php-cgi on PATH. It fails rather than skips without it — the whole
# public API surface would otherwise go untested and still print green.
if command -v php-cgi >/dev/null 2>&1; then
  run "public API"       php tests/api-test.php
else
  skip "public API" "php-cgi not on PATH — the REST endpoints went untested"
fi

if [ "$FAST" -eq 1 ]; then
  skip "mcp tools" "--fast"
else
  # Reads the catalog, so it may refresh the Hospitable cache on a cold run.
  run "mcp tools"        php tests/mcp-test.php
fi

# The MCP smoke test drives the real HTTP endpoint, so it needs the site served.
if [ "$FAST" -eq 1 ]; then
  skip "mcp endpoint" "--fast"
elif curl -sfo /dev/null --max-time 3 http://localhost:8000/index.php 2>/dev/null; then
  run "mcp endpoint"     sh bin/mcp-smoke.sh
else
  skip "mcp endpoint" "no server on :8000 — run: php -S localhost:8000"
fi

echo
echo "Browser tests"
if [ "$FAST" -eq 1 ]; then
  skip "playwright" "--fast"
elif ! command -v npx >/dev/null 2>&1; then
  skip "playwright" "node not on PATH — see PROJECT_STRUCTURE.md"
elif [ ! -d node_modules ]; then
  skip "playwright" "run: npm install && npx playwright install"
else
  run "playwright"       npx playwright test --reporter=line
fi

echo
if [ "$FAIL" -gt 0 ]; then
  printf '%s  %d passed, %d failed, %d skipped\n' "$(red 'FAILED')" "$PASS" "$FAIL" "$SKIP"
  printf 'failing stages:%b\n' "$FAILED_STAGES"
  exit 1
fi

printf '%s  %d stages passed' "$(green 'PASSED')" "$PASS"
[ "$SKIP" -gt 0 ] && printf ', %d skipped' "$SKIP"
printf '\n'
