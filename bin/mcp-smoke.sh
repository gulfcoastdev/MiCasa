#!/bin/sh
# Smoke-test the MCP server end to end over HTTP.
#
#   php -S localhost:8000 &          # in another shell
#   sh bin/mcp-smoke.sh              # defaults to http://localhost:8000/mcp.php
#   sh bin/mcp-smoke.sh https://www.micasa.rentals/mcp.php
#
# Walks the full client handshake (initialize -> initialized -> tools/list) and
# then exercises every tool, so a green run means a real MCP client will work.
# Exits non-zero on the first failure.

set -e

ENDPOINT="${1:-http://localhost:8000/mcp.php}"
PASS=0
FAIL=0

# rpc METHOD [PARAMS_JSON] -> raw JSON-RPC response on stdout.
# Params default to {} via a variable, not a ${2:-...} default — braces inside
# that expansion are not portable and silently produce invalid JSON.
rpc() {
  rpc_params="$2"
  [ -z "$rpc_params" ] && rpc_params='{}'
  curl -s --max-time 30 -X POST "$ENDPOINT" \
    -H 'Content-Type: application/json' \
    -H 'Accept: application/json, text/event-stream' \
    -H 'MCP-Protocol-Version: 2025-06-18' \
    -d "{\"jsonrpc\":\"2.0\",\"id\":1,\"method\":\"$1\",\"params\":$rpc_params}"
}

# check LABEL JSON PYTHON_EXPR — passes if the expression prints a truthy summary
check() {
  label="$1"; body="$2"; expr="$3"
  result=$(printf '%s' "$body" | python3 -c "
import sys, json
try:
    d = json.load(sys.stdin)
except Exception as e:
    print('NOT JSON: %s' % e); sys.exit(1)
if 'error' in d:
    print('JSON-RPC error %s: %s' % (d['error']['code'], d['error']['message'])); sys.exit(1)
r = d.get('result', {})
if r.get('isError'):
    print('tool error: %s' % r['content'][0]['text'][:80]); sys.exit(1)
# Tool results arrive as a JSON string inside content[0].text.
if 'content' in r:
    try: r = json.loads(r['content'][0]['text'])
    except Exception: r = r['content'][0]['text']
$expr
" 2>&1) && ok=1 || ok=0

  if [ "$ok" = 1 ]; then
    printf '  \033[32mok\033[0m   %-22s %s\n' "$label" "$result"
    PASS=$((PASS + 1))
  else
    printf '  \033[31mFAIL\033[0m %-22s %s\n' "$label" "$result"
    FAIL=$((FAIL + 1))
  fi
}

echo "MCP smoke test -> $ENDPOINT"
echo

# ── Handshake ────────────────────────────────────────────────────────────────
echo "handshake"
INIT=$(rpc initialize '{"protocolVersion":"2025-06-18","capabilities":{},"clientInfo":{"name":"smoke","version":"1"}}')
check "initialize" "$INIT" "print('%s, server %s v%s' % (r['protocolVersion'], r['serverInfo']['name'], r['serverInfo']['version']))"

# The initialized notification must be accepted with 202 and no body.
CODE=$(curl -s -o /dev/null -w '%{http_code}' -X POST "$ENDPOINT" \
  -H 'Content-Type: application/json' \
  -d '{"jsonrpc":"2.0","method":"notifications/initialized"}')
if [ "$CODE" = "202" ]; then
  printf '  \033[32mok\033[0m   %-22s 202 Accepted\n' "initialized"; PASS=$((PASS + 1))
else
  printf '  \033[31mFAIL\033[0m %-22s expected 202, got %s\n' "initialized" "$CODE"; FAIL=$((FAIL + 1))
fi

check "tools/list" "$(rpc tools/list)" "print('%d tools: %s' % (len(r['tools']), ', '.join(t['name'] for t in r['tools'])))"
check "resources/list" "$(rpc resources/list)" "print('%d resources' % len(r['resources']))"

# ── Tools ────────────────────────────────────────────────────────────────────
echo
echo "tools"
call() { rpc tools/call "{\"name\":\"$1\",\"arguments\":$2}"; }

check "list_properties" "$(call list_properties '{}')" \
  "print('%d properties, availability %s' % (r['count'], 'fresh' if not r['availability']['stale'] else 'STALE'))"

check "search_units" "$(call search_units '{"maxRent":2200}')" \
  "print('%d units <= \$2200, cheapest %s' % (r['totalMatch'], r['units'][0]['id'] if r['units'] else 'none'))"

check "get_unit" "$(call get_unit '{"unit":"rebecca-unit-a"}')" \
  "print('%s, %d bd, \$%d/mo, %s' % (r['name'], r['bedrooms'], r['rent']['amount'], r['availability']['label']))"

check "get_property" "$(call get_property '{"property":"gadsden-community"}')" \
  "print('%s, %d units' % (r['name'], r['unitCount']))"

check "check_availability" "$(call check_availability '{"unit":"rebecca-unit-a","startDate":"2026-09-01","endDate":"2026-09-30"}')" \
  "print('%d/%d days open in window' % (r.get('availableDays',0), r.get('daysInWindow',0)) if r.get('hasLiveCalendar') else 'no live calendar')"

check "get_move_in_costs" "$(call get_move_in_costs '{"unit":"rebecca-unit-a","adults":2}')" \
  "m=r['moveInCost']; print('total %s%s' % (('\$%d' % m['total']) if m['total'] is not None else 'not quotable', '' if m['complete'] else ' (undisclosed: %s)' % ', '.join(m['undisclosed'])))"

check "get_contact_info" "$(call get_contact_info '{}')" \
  "print(r['phone'])"

# ── Resources ────────────────────────────────────────────────────────────────
echo
echo "resources"
read_res() { rpc resources/read "{\"uri\":\"$1\"}"; }

check "micasa://catalog" "$(read_res 'micasa://catalog')" \
  "c=json.loads(r['contents'][0]['text']); print('schema v%s, %d properties' % (c['schemaVersion'], len(c['properties'])))"

check "schema/catalog" "$(read_res 'micasa://schema/catalog')" \
  "s=json.loads(r['contents'][0]['text']); print('%d bytes, %d defs' % (len(r['contents'][0]['text']), len(s['\$defs'])))"

# ── Error handling ───────────────────────────────────────────────────────────
echo
echo "error handling"

# An unknown unit must come back as a tool error inside a SUCCESSFUL response,
# not as a JSON-RPC failure — that is what lets the model correct itself.
BAD=$(call get_unit '{"unit":"no-such-unit"}')
if printf '%s' "$BAD" | python3 -c "
import sys, json; d = json.load(sys.stdin)
sys.exit(0 if d.get('result', {}).get('isError') and 'error' not in d else 1)"; then
  printf '  \033[32mok\033[0m   %-22s unknown unit -> isError, not a protocol failure\n' "tool error"; PASS=$((PASS + 1))
else
  printf '  \033[31mFAIL\033[0m %-22s expected isError:true in a successful response\n' "tool error"; FAIL=$((FAIL + 1))
fi

# An unknown method must be a real JSON-RPC error, code -32601.
if rpc no/such/method | python3 -c "
import sys, json; d = json.load(sys.stdin)
sys.exit(0 if d.get('error', {}).get('code') == -32601 else 1)"; then
  printf '  \033[32mok\033[0m   %-22s unknown method -> -32601\n' "method not found"; PASS=$((PASS + 1))
else
  printf '  \033[31mFAIL\033[0m %-22s expected -32601\n' "method not found"; FAIL=$((FAIL + 1))
fi

# A browser GET has no stream to attach to and must be refused.
CODE=$(curl -s -o /dev/null -w '%{http_code}' "$ENDPOINT")
if [ "$CODE" = "405" ]; then
  printf '  \033[32mok\033[0m   %-22s GET -> 405\n' "no SSE stream"; PASS=$((PASS + 1))
else
  printf '  \033[31mFAIL\033[0m %-22s expected 405, got %s\n' "no SSE stream" "$CODE"; FAIL=$((FAIL + 1))
fi

echo
echo "$PASS passed, $FAIL failed"
[ "$FAIL" -eq 0 ] || exit 1
