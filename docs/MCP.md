# MCP server

`mcp.php` serves the Mi Casa rental catalog over the
[Model Context Protocol](https://modelcontextprotocol.io), so an AI assistant can
answer questions about properties, units, pricing, fees, and live availability
directly instead of scraping the site.

**Endpoint:** `https://www.micasa.rentals/mcp.php`
**Transport:** Streamable HTTP — JSON-RPC 2.0 over `POST`, single JSON response.

## Connecting

Claude Code:

```
claude mcp add --transport http micasa https://www.micasa.rentals/mcp.php
```

Anything that reads an `mcpServers` config block:

```json
{
  "mcpServers": {
    "micasa": {
      "type": "http",
      "url": "https://www.micasa.rentals/mcp.php"
    }
  }
}
```

Locally, point it at wherever you are serving the site
(`php -S localhost:8000 bin/router.php` → `http://localhost:8000/mcp.php`).

## Tools

| Tool | Use it for |
|---|---|
| `search_units` | The main entry point. Filter by bedrooms, budget, move-in date, occupancy, pets, utilities. Returns units cheapest first. |
| `get_unit` | Everything about one unit, plus its property context, address, amenities, and reviews. |
| `list_properties` | Orientation — every property with unit counts, rent range, and location. |
| `get_property` | One property in full, with all its units and guest reviews. |
| `check_availability` | Day-by-day calendar for a unit over a date range. |
| `get_move_in_costs` | Itemized move-in cost, split by when each amount is actually due. |
| `get_included_items` | The full move-in-ready inventory — cookware, dishware, cutlery, linens, towels and starter supplies. Answers "what comes with it" and "what do I need to buy". |
| `get_contact_info` | Phone, email, and booking links. |

Every tool answers from `lib/rental-model.php`, so an MCP client and the website
see identical numbers.

## Resources

| URI | Contents |
|---|---|
| `micasa://catalog` | The whole catalog in canonical form. |
| `micasa://schema/catalog` | JSON Schema for that shape — the contract every tool result honors. |
| `micasa://schema/source` | JSON Schema for the authoring file. |
| `micasa://move-in-ready` | The included inventory, grouped by room. |
| `micasa://contact` | Contact details. |

## Design notes

**Stateless.** No `Mcp-Session-Id` is issued and nothing is stored between
requests, so a client can reconnect at any time and lose nothing.

**No SSE stream.** The server never initiates messages, so `GET` returns `405`
with `Allow: POST, OPTIONS`. This is the spec's answer for a server with no
server-initiated stream to attach to.

**Unauthenticated, read-only.** Everything served here is the same public
marketing data already on the website and in `llms.txt`. There is no tool that
writes, books, or accepts personal details. If a tool that does any of those is
ever added, this endpoint needs authentication first — that is the line to watch.

**Tool errors vs protocol errors.** A bad unit id comes back as a *successful*
JSON-RPC response carrying `isError: true` and a message naming the valid ids, so
the model can correct itself. Only malformed JSON-RPC produces a JSON-RPC error.

**Undisclosed fees.** Fee amounts that have not been published come back as
`amount: null, disclosed: false`, and `moveInCost.total` is `null` whenever any
component is missing. The server's `instructions` tell the model to report these
as "contact us" rather than as `$0` or a partial total. See
[DATA-SCHEMA.md](DATA-SCHEMA.md#fees).

**Availability freshness.** Every response carries an `availability` block with
`refreshedAt`, `ageSeconds`, and `stale`, so the model can qualify how current
its answer is. `availability.live: false` on a unit means there is no booking
calendar at all — a null date there is *unknown*, not *fully booked*.

## Testing

### Smoke test (preferred)

Walks the full client handshake and exercises every tool, resource, and error
path — 16 checks, non-zero exit on the first failure:

```sh
php -S localhost:8000 bin/router.php &
sh bin/mcp-smoke.sh                                  # defaults to localhost:8000
sh bin/mcp-smoke.sh https://www.micasa.rentals/mcp.php
```

Re-run it after changing fee figures or adding a tool.

### With a real client

```sh
claude mcp add --transport http micasa-local http://localhost:8000/mcp.php
claude mcp list          # should report micasa-local ✔ Connected
claude mcp remove micasa-local
```

Then ask it something the tools can answer — "what 3-bedroom units are under
$2200 and what would it cost to move in?" — and confirm it calls `search_units`
and `get_move_in_costs` rather than guessing.

### Without a web server

`php-cgi` drives the real request path, including `php://input`:

```sh
printf '%s' '{"jsonrpc":"2.0","id":1,"method":"tools/list"}' > /tmp/req.json
REDIRECT_STATUS=1 SCRIPT_FILENAME=mcp.php REQUEST_METHOD=POST \
  CONTENT_TYPE=application/json CONTENT_LENGTH=$(wc -c < /tmp/req.json) \
  php-cgi -f mcp.php < /tmp/req.json
```

## Adding a tool

1. Add the definition to `mcpToolDefinitions()` in `lib/mcp-tools.php`. Write the
   description prescriptively — say *when* to call it, not just what it does.
2. Add a `case` to `mcpCallTool()`. Throw `McpToolError` for caller mistakes.
3. Answer from `lib/rental-model.php`. Do not re-read `property-data.json` and
   re-derive values; that is how an MCP client and the website drift apart.

`mcp.php` needs no changes — it only knows the wire protocol.

## See also

- `docs/WEBMCP.md` — the same catalog exposed to an AI agent running in the visitor's browser (`document.modelContext`), rather than over HTTP.
