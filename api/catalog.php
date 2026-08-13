<?php
// GET /api/v1/catalog  —  the entire canonical catalog in one response.
//
// Every property, every unit, every resolved price, plus contact details and the
// move-in-ready inventory. This is the same structure the MCP server exposes as
// micasa://catalog and the same one lib/rental-model.php serves to the website,
// so a consumer of this endpoint sees exactly what a visitor to the site does.
//
// Conforms to schema/rental-catalog.schema.json under the `data` key.

require_once __DIR__ . '/../lib/api.php';

apiBegin();

// availability already travels inside the catalog itself, so the envelope does
// not repeat it — the catalog's own block is the authoritative one here.
apiSend('catalog', rentalCatalog(), false);
