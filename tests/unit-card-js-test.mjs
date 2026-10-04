// Executes the shared unit-card helpers against the real property data.
//
//   node tests/unit-card-js-test.mjs
//
// The PHP suites check structure — that the renderers call the helper and do not
// phrase things themselves. They cannot catch what actually shipped broken: the
// featured card read `util.price`, the helper did not return a `price`, and the
// card rendered "$NaN/mo" on the home page. Nothing was misspelled and nothing
// threw; the two sides simply disagreed about the shape of an object.
//
// So this suite does the two things only a JS runtime can:
//   1. runs the helpers over every real property and rejects NaN/undefined
//   2. checks every property each consumer reads off the result actually exists
//
// No npm dependencies — plain node, so it runs anywhere node does.

import { readFileSync } from 'node:fs';
import { createContext, runInContext } from 'node:vm';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const read = (p) => readFileSync(join(root, p), 'utf8');

let passed = 0;
const failures = [];
const check = (name, ok, detail = '') => {
  if (ok) { passed++; return; }
  failures.push(detail ? `  ${name}\n    ${detail}` : `  ${name}`);
};

// ─── load the component the way a browser does ───────────────────────────────

// formatters.js first, exactly as index.php and listing.php order them, so the
// helper resolves the real window.formatCurrency rather than its fallback.
const sandbox = { window: {}, console };
createContext(sandbox);
runInContext(read('assets/scripts/utils/formatters.js'), sandbox);
runInContext(read('assets/scripts/components/unit-card.js'), sandbox);

const { utilityInfo, utilityNote } = sandbox.window.MiCasaUnitCard;
check('the component exports utilityInfo', typeof utilityInfo === 'function');
check('the component exports utilityNote', typeof utilityNote === 'function');

// ─── every property, through the real helper ─────────────────────────────────

const data = JSON.parse(read('assets/data/property-data.json'));

// A rendered string carrying "NaN" or "undefined" is the exact failure that
// shipped. Assert on the output text, not on the inputs.
const isClean = (s) => typeof s === 'string' && s.length > 0
  && !/NaN|undefined|null/.test(s);

for (const property of data.properties) {
  const id = property.id;
  const info = utilityInfo(property);

  check(`"${id}" states how utilities are billed`, info !== null);
  if (!info) continue;

  check(`"${id}" renders a clean short form`, isClean(info.short), info.short);
  check(`"${id}" renders a clean full form`, isClean(info.full), info.full);
  check(`"${id}" full form agrees with short`, info.full.startsWith(info.short));

  if (info.included) {
    check(`"${id}" says the rent covers them`, /included in rent/.test(info.short), info.short);
    continue;
  }

  // The whole point: the price has to survive into the sentence people read.
  check(`"${id}" says they are not included`, /not included/.test(info.short), info.short);
  check(`"${id}" names the extra cost`, /\$[\d,]+/.test(info.short), info.short);
  check(`"${id}" exposes the raw price`, Number.isFinite(info.price), String(info.price));
  check(`"${id}" groups thousands`,
    info.short.includes('$' + property.utilityBundle.price.toLocaleString('en-US')), info.short);

  // Both card variants, since each page seats the note differently.
  for (const variant of [undefined, 'inline']) {
    const html = utilityNote(property, variant);
    check(`"${id}" note (${variant || 'default'}) is clean`, isClean(html), html);
    check(`"${id}" note (${variant || 'default'}) carries the price`, /\$[\d,]+/.test(html), html);
  }
  check(`"${id}" inline variant is marked for the card body`,
    utilityNote(property, 'inline').includes('unit-utilities--inline'));
}

// A property with nothing disclosed must yield nothing, not a half-sentence.
check('an undisclosed bundle renders nothing',
  utilityInfo({ utilityBundle: { price: 0, includes: [] } }) === null);
check('a missing bundle renders nothing', utilityInfo({}) === null);
check('...and the note is an empty string', utilityNote({}) === '');

// ─── consumers cannot read a key the helper does not return ──────────────────

// This is the check that would have caught the "$NaN/mo" card. For each renderer,
// find what it assigned the helper's result to, then confirm every property it
// reads off that variable is one the helper actually returns.
const returned = new Set(Object.keys(utilityInfo(data.properties[0])));

// main-page.js dropped out when the featured card moved to PHP — it no longer
// calls utilityInfo() at all, so there is nothing here to keep honest. Same for
// pages/palmera.js since its unit cards became the server-rendered unit rows.
for (const file of ['assets/scripts/property-detail.js',
                    'assets/scripts/components/unit-card.js']) {
  const src = read(file);
  const vars = [...src.matchAll(/(?:const|let|var)\s+(\w+)\s*=[^;]*?utilityInfo\(/g)].map((m) => m[1]);
  check(`${file} calls the helper`, vars.length > 0);

  for (const v of vars) {
    for (const m of src.matchAll(new RegExp(`\\b${v}\\.(\\w+)`, 'g'))) {
      check(`${file} reads a real key: ${v}.${m[1]}`, returned.has(m[1]),
        `helper returns: ${[...returned].join(', ')}`);
    }
  }
}

// ─── report ──────────────────────────────────────────────────────────────────

if (failures.length) {
  console.log(`FAIL unit card JS — ${failures.length} of ${passed + failures.length} failed\n`);
  console.log(failures.join('\n\n'));
  process.exit(1);
}
console.log(`ok   ${'unit card JS'.padEnd(28)} ${passed} assertions`);
