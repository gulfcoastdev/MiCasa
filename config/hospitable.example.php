<?php
// Template for config/hospitable.php (the real file is gitignored).
// Copy this to config/hospitable.php and fill in your PAT.
define('HOSPITABLE_PAT', 'YOUR_PAT_HERE');
define('HOSPITABLE_BASE_URL', 'https://public.api.hospitable.com/v2');

// Local timezone of the properties. Drives "today" for the calendar window and
// for availability labels; without it PHP uses UTC and rolls over at 7pm local.
define('SITE_TIMEZONE', 'America/Chicago');

// Combined/parent listings that are NOT individual bookable units — excluded from address matching.
define('HOSPITABLE_BLOCKLIST', [
    'b1bbf936-7216-4802-8956-21facaf390a5', // Mega Rebecca (combined)
    'b6ef60e3-7a6d-4f66-95ac-e937c24bf1b7', // Pensacola Properties (combined)
]);

// Seconds to serve locally cached calendar data before refetching from Hospitable.
// Cache is only refreshed when older than this; keep it >= a few minutes to avoid
// hammering the API. 3600 = refresh at most once per hour per unit.
define('HOSPITABLE_CALENDAR_TTL', 3600);
