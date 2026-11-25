<?php
/**
 * Chrome origin trial tokens.
 *
 * An origin trial token turns an experimental browser feature on for ORDINARY
 * VISITORS, who have not enabled any flag. Without it, WebMCP only works for
 * someone who switched it on by hand in chrome://flags — i.e. nobody real.
 *
 * Include inside <head> on every page. A token is matched against the origin of
 * the page it appears on, so a page that omits it simply does not get the
 * feature; there is no error and nothing else breaks.
 *
 * These tokens are NOT secret. They are served in the HTML to every visitor and
 * are signed for one origin, so they belong in the repo — unlike the Hospitable
 * PAT, which lives in the gitignored config/ (also excluded from deploy, which
 * is why the token cannot live there: it has to reach the server).
 *
 * WHEN A TRIAL ENDS
 * Expired tokens are ignored, not fatal — the page keeps working and the feature
 * simply stops. assets/scripts/webmcp.js already feature-detects, which is the
 * graceful degradation the trial's terms require. Delete the entry when done.
 */

// [ token => human note ]. Kept as a list so a second feature, or a re-issued
// token during an overlap, can sit alongside without touching any page.
const ORIGIN_TRIAL_TOKENS = [
    // WebMCP — https://micasa.rentals with isSubdomain:true, so this one token
    // covers www.micasa.rentals as well. The apex and www BOTH serve the site
    // with no redirect between them, and every canonical URL is www, so a token
    // without subdomain matching would miss every page that actually gets
    // traffic. Expires 2027-03-30; trial runs to Chrome 156.
    'AoqN19Tmr4T5+AsKnbPPdc7pGtMXKDESPW0zOLmh0pMrUHx9Ej1qziHNCVIC8YeLsrzPwRF0H6dthx+vORxL6g8AAABheyJvcmlnaW4iOiJodHRwczovL21pY2FzYS5yZW50YWxzOjQ0MyIsImZlYXR1cmUiOiJXZWJNQ1AiLCJleHBpcnkiOjE4MDYzNjQ4MDAsImlzU3ViZG9tYWluIjp0cnVlfQ==' => 'WebMCP, expires 2027-03-30',
];

foreach (ORIGIN_TRIAL_TOKENS as $originTrialToken => $originTrialNote): ?>
    <?php // Attribute is http-equiv. The camelCase JSX spelling is inert in HTML. ?>
    <meta http-equiv="origin-trial" content="<?= htmlspecialchars($originTrialToken, ENT_QUOTES, 'UTF-8') ?>"><!-- <?= htmlspecialchars($originTrialNote, ENT_QUOTES, 'UTF-8') ?> -->
<?php endforeach; ?>
