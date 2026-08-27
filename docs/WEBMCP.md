# WebMCP — tools for a browser AI agent

The site publishes its catalog as callable tools to an AI agent running **in the
visitor's browser**. Same idea as the MCP server in `docs/MCP.md`, different
transport: no HTTP endpoint, no server round trip to a tool host. The page hands
the agent a set of functions.

## Verified against Chrome 152 (2026-08-27)

Tested on the live site. **All 10 tools registered and executed successfully.**
Two things diverge from the spec text, both discovered the hard way — recorded
here so nobody rediscovers them:

### 1. `navigator.modelContext` is GONE, not merely deprecated

Chrome deprecated it in 150. By **152 it is `undefined`**:

```js
typeof document.modelContext    // "object"
typeof navigator.modelContext   // "undefined"
```

Binding both surfaces was not belt-and-braces — a `navigator`-only implementation
is dead on a current Chrome. Keep the `document` branch first.

### 2. `executeTool()` takes a JSON STRING, not an object

The IDL in the draft says:

```webidl
Promise<DOMString> executeTool(RegisteredTool tool, optional object inputObject = {}, ...);
```

Chrome 152 does not behave that way. An object throws, and the second argument is
**required** despite being marked optional:

```js
await ctx.executeTool(tool, {})                    // FAIL "Failed to parse input arguments"
await ctx.executeTool(tool, null)                  // FAIL "Failed to parse input arguments"
await ctx.executeTool(tool)                        // FAIL "2 arguments required, but only 1 present"
await ctx.executeTool('get_contact_info', {})      // FAIL "value is not of type 'RegisteredTool'"
await ctx.executeTool(tool, JSON.stringify(args))  // ✅ works
```

The tool handle must come from `await ctx.getTools()` — a name string is rejected.

**This affects callers, not this implementation.** An agent goes through the
browser's own harness, which does the encoding; it only bites when driving
`executeTool` by hand from the console or a test. The failure message
(`Failed to parse input arguments`) points at the tool's `inputSchema`, which is
misleading — the schema is fine, the *argument encoding* is wrong. Schemaless
tools fail identically, which is the quickest way to confirm it is not your schema.

### What was actually exercised

| Check | Result |
|---|---|
| Registration | 10/10, no rejections, clean console |
| Read tools | all returned real payloads |
| `search_units {bedrooms:1, maxRent:1700}` | 4 units, all 1bd, $1550–1595, filters echoed |
| Unknown id | `unit_not_found` **with all 12 valid ids**, so an agent self-corrects |
| `get_page_context` | resolved the on-screen unit correctly |
| `navigate_to_unit` | navigated, re-registered on the new page, context followed |
| Freshness | `meta.availability` rode along (`stale: false`) |

## Status: early, and the API moved

WebMCP is a **W3C Community Group draft**, not a standard and not on the standards
track. Two consequences worth knowing before relying on it:

- The spec puts the API on **`document.modelContext`**. Chrome shipped it on
  `navigator.modelContext` first and **deprecated that in Chrome 150**, while the
  origin trial still serves it.
- Almost no browser has it today.

`assets/scripts/webmcp.js` therefore binds to **whichever surface exists**,
preferring the spec'd one, and is a **no-op** where neither does. Nothing on the
page depends on it, and the script is `defer`red, so this costs visitors nothing.

## Files

| File | Role |
|---|---|
| `assets/scripts/webmcp.js` | The tool definitions and their `execute` handlers |
| `components/webmcp.php` | Stamps page context and loads the script |
| `tests/webmcp-test.php` | Descriptor validity + every called endpoint exists |

Include it once per page, before `</body>`:

```php
$webmcpUnitId     = 'rebecca-unit-a';   // optional, on a unit page
$webmcpPropertyId = 'rebecca-street';   // optional, on a property page
include __DIR__ . '/components/webmcp.php';
```

## The tools

The eight from the MCP server, plus two that only a browser can answer.

| Tool | Calls | Notes |
|---|---|---|
| `search_units` | `/api/v1/units` | bedrooms, budget, occupancy, move-in date |
| `get_unit` | `/api/v1/units` | one unit with property context |
| `list_properties` | `/api/v1/properties` | |
| `get_property` | `/api/v1/properties` | |
| `check_availability` | `/api/v1/availability` | |
| `get_move_in_costs` | `/api/v1/move-in-costs` | |
| `get_included_items` | `/api/v1/move-in-ready` | |
| `get_contact_info` | `/api/v1/contact` | |
| `get_page_context` | — | **browser only**: what the visitor is looking at |
| `navigate_to_unit` | `/api/v1/units` | **browser only**, and it *acts* |

### Why they call the REST API

Every tool fetches `/api/v1/...` rather than filtering `window.propertyData` in
the browser. The filtering, fee resolution and availability rules live in
`lib/rental-model.php` and are covered by the test suite; a second copy in JS
would be a second set of answers to the same questions, drifting apart on the
first change. The cost is a same-origin request the browser already caches.

### `get_page_context` is the one that earns its keep

The HTTP MCP server cannot know what page someone has open. When a visitor says
"this unit" or "is *this* one available", an agent without page context is
guessing. That tool answers it, and its description tells the agent to call it
first.

### `navigate_to_unit` is not read-only

Every other tool carries `annotations.readOnlyHint: true`, so an agent may call
it freely — they read public marketing data and nothing books, writes, or takes
personal details. `navigate_to_unit` moves the visitor, so it is declared
`readOnlyHint: false` and its description says it changes what the visitor sees.
Marking it read-only would let an agent redirect someone mid-sentence.

It resolves the destination through the API instead of building a path, because
the readable URL is derived server-side — a guessed path would 301 at best.

## The two answers that must never be wrong

Same rules as `docs/API.md`, restated in the **tool descriptions** because an
agent may act on the description alone:

1. **An undisclosed fee is not $0.** `disclosed: false` means no published
   amount — "contact us". `total` is null whenever any component is undisclosed,
   because a partial sum reads as a complete quote.
2. **`hasLiveCalendar: false` is not "booked".** It means the unit has no booking
   calendar at all, so a null date is *unknown*.

## Testing

```
php tests/webmcp-test.php
```

Asserts the descriptors satisfy the spec's constraints (name charset and length,
non-empty description, an `inputSchema`) and — the one that actually rots — that
**every endpoint a tool calls still exists in `apiEndpoints()`**. A tool pointing
at a renamed path fails only in someone's browser, where nobody is watching.

`execute()` behaviour needs a real WebMCP browser and is **not** covered.
