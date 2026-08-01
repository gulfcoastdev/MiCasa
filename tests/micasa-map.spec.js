const { test, expect } = require('@playwright/test');

// Covers the Leaflet + CARTO property map (assets/scripts/property-map.js).
//
// Replaces an older suite that tested a Google Maps embed against a file://
// index.html — both of which are long gone.
//
// Counts are derived from window.miCasaMapData, the payload the page itself
// emitted, rather than hardcoded. That way adding a property or a landmark does
// not break the suite, while still asserting that everything in the payload
// actually reached the screen.

/** Wait for property-map.js to finish initializing. */
async function waitForMap(page) {
  await page.waitForSelector('#micasa-map.is-ready', { timeout: 15000 });
}

/** The data the server handed the page. */
function payload(page) {
  return page.evaluate(() => window.miCasaMapData);
}

/** Landmark ids the map should show before any legend interaction. */
function defaultOnLandmarkIds(data) {
  const on = new Set(data.categories.filter((c) => c.defaultOn).map((c) => c.id));
  return data.landmarks.filter((l) => on.has(l.category)).map((l) => l.id);
}

test.describe('Property map — home page', () => {
  test.beforeEach(async ({ page }) => {
    await page.goto('/index.php');
    await waitForMap(page);
  });

  test('renders a marker for every property in the payload', async ({ page }) => {
    const data = await payload(page);
    expect(data.properties.length).toBeGreaterThan(0);

    await expect(page.locator('.micasa-property-marker')).toHaveCount(data.properties.length);
  });

  test('shows exactly the landmarks whose category is on by default', async ({ page }) => {
    const data = await payload(page);
    const expected = defaultOnLandmarkIds(data);

    expect(expected.length).toBeGreaterThan(0);
    // Categories that are off by default must genuinely start hidden, or the
    // map is a wall of pins on first paint.
    expect(expected.length).toBeLessThan(data.landmarks.length);

    await expect(page.locator('.micasa-landmark-marker')).toHaveCount(expected.length);
  });

  test('enabling a hidden category adds its markers', async ({ page }) => {
    const data = await payload(page);
    const hidden = data.categories.find(
      (c) => !c.defaultOn && data.landmarks.some((l) => l.category === c.id)
    );
    test.skip(!hidden, 'every category is on by default');

    const before = await page.locator('.micasa-landmark-marker').count();
    const added = data.landmarks.filter((l) => l.category === hidden.id).length;

    await page
      .locator('.leaflet-control-layers label', { hasText: hidden.label })
      .locator('input[type="checkbox"]')
      .check();

    await expect(page.locator('.micasa-landmark-marker')).toHaveCount(before + added);
  });

  test('property popup shows the name and a link through to the property', async ({ page }) => {
    const data = await payload(page);
    const first = data.properties[0];

    await page.locator('.micasa-property-marker').first().click();

    const popup = page.locator('.micasa-popup');
    await expect(popup).toBeVisible();
    await expect(popup.locator('.micasa-popup__title')).toContainText(first.name);
    await expect(popup.locator('.micasa-popup__link')).toHaveAttribute('href', /./);
  });

  test('credits OpenStreetMap and CARTO', async ({ page }) => {
    // Attribution is a licence obligation for both, not decoration. If this
    // fails, the map is being used in breach of its terms.
    const attribution = page.locator('.leaflet-control-attribution');
    await expect(attribution).toContainText('OpenStreetMap');
    await expect(attribution).toContainText('CARTO');
  });

  test('is not in focus mode when no single property is being viewed', async ({ page }) => {
    await expect(page.locator('#micasa-map')).not.toHaveClass(/is-focus-mode/);
    await expect(page.locator('.micasa-property-marker.is-focus')).toHaveCount(0);
  });

  test('initializes without console errors', async ({ page }) => {
    const errors = [];
    page.on('console', (msg) => msg.type() === 'error' && errors.push(msg.text()));
    page.on('pageerror', (err) => errors.push(String(err)));

    await page.reload();
    await waitForMap(page);

    expect(errors).toEqual([]);
  });
});

test.describe('Property map — single-property focus mode', () => {
  test.beforeEach(async ({ page }) => {
    await page.goto('/listing.php?slug=pensacola-rebecca-street-one-bedroom');
    await waitForMap(page);
  });

  test('highlights exactly one property and dims the rest', async ({ page }) => {
    const data = await payload(page);
    expect(data.focusPropertyId).toBeTruthy();

    await expect(page.locator('#micasa-map')).toHaveClass(/is-focus-mode/);
    await expect(page.locator('.micasa-property-marker.is-focus')).toHaveCount(1);
    await expect(page.locator('.micasa-property-marker.is-dimmed')).toHaveCount(
      data.properties.length - 1
    );
  });

  test('desaturates the basemap so the focused pin is the only colour', async ({ page }) => {
    const filter = await page
      .locator('#micasa-map .leaflet-tile-pane')
      .evaluate((el) => getComputedStyle(el).filter);

    expect(filter).toContain('grayscale');
  });

  test('draws the one-mile reference ring', async ({ page }) => {
    await expect(page.locator('.micasa-focus-ring')).toHaveCount(1);
  });
});

test.describe('Nearby landmarks list', () => {
  test('is server-rendered, so it survives with JavaScript disabled', async ({ browser }) => {
    // The distances are a factual claim search and AI crawlers should see, and
    // property-detail.js replaces #property-detail-container wholesale — this
    // asserts the list lives outside it and does not depend on JS.
    const context = await browser.newContext({ javaScriptEnabled: false });
    const page = await context.newPage();
    await page.goto('http://localhost:8000/listing.php?slug=pensacola-rebecca-street-one-bedroom');

    const items = page.locator('.micasa-nearby__item');
    await expect(items.first()).toBeVisible();
    expect(await items.count()).toBeGreaterThan(0);

    await context.close();
  });

  test('labels distances as straight-line, never as drive time', async ({ page }) => {
    await page.goto('/listing.php?slug=pensacola-rebecca-street-one-bedroom');

    // "2.4 mi direct" — presenting a straight-line figure as a drive time would
    // understate how far away things really are.
    const distances = page.locator('.micasa-nearby__distance');
    const count = await distances.count();
    expect(count).toBeGreaterThan(0);

    for (let i = 0; i < count; i++) {
      await expect(distances.nth(i)).toContainText('direct');
    }

    await expect(page.locator('.micasa-nearby__note')).toContainText('straight-line');
  });

  test('flags approximate pins so a stand-in never reads as exact', async ({ page }) => {
    await page.goto('/listing.php?slug=pensacola-downtown-three-bedroom');

    const data = await payload(page);
    const approximate = data.landmarks.filter((l) => l.approximate);
    test.skip(approximate.length === 0, 'no approximate landmarks to check');

    // Any nearby row for an approximate landmark must carry the qualifier.
    const rows = page.locator('.micasa-nearby__item');
    for (let i = 0; i < (await rows.count()); i++) {
      const name = await rows.nth(i).locator('.micasa-nearby__name').innerText();
      if (approximate.some((l) => l.name === name)) {
        await expect(rows.nth(i).locator('.micasa-nearby__distance')).toContainText('approx.');
      }
    }
  });
});
