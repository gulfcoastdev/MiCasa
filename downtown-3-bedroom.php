<?php
// Google Ads sitelink: 3-bedroom furnished homes at 1918 W Gadsden St.
//
// Named for the location and size rather than the building type: "duplex" is
// not what anyone searches for, and it undersells a 3-bed 2-bath home.
//
// Palmera is also a downtown 3-bedroom. It gets its own branded route
// (/palmera → palmera.php) because it has its own landing page, so the two do
// not collide — but keep that in mind before adding a third downtown route.
require_once __DIR__ . '/lib/ad-route.php';
adRouteToProperty('pensacola-downtown-three-bedroom');
