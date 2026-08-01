<?php
// Tests for fee resolution and move-in cost math (lib/rental-model.php).
//
//   php tests/fees-test.php
//
// This is the most consequential arithmetic on the site: it decides what a
// prospective tenant is told they must pay. Everything here runs against
// synthetic fixtures — no network, no cache, no real data — so the assertions
// stay true regardless of what the live figures happen to be.
//
// The rule these tests exist to protect: an undisclosed fee must never be
// rendered as $0, and a partial total must never be presented as a quote.

require_once __DIR__ . '/harness.php';
require_once __DIR__ . '/../lib/rental-model.php';

// ─── Fixtures ────────────────────────────────────────────────────────────────

function fee(?int $amount, string $basis = 'flat', string $dueAt = 'lease_signing', bool $refundable = false): array {
    return ['amount' => $amount, 'basis' => $basis, 'refundable' => $refundable,
            'dueAt' => $dueAt, 'notes' => null];
}

function property(array $fees = [], array $overrides = []): array {
    return array_merge([
        'id' => 'test-property',
        'fees' => array_merge([
            'currency'              => 'USD',
            'securityDeposit'       => fee(1000, 'flat', 'lease_signing', true),
            'cleaningFee'           => fee(250, 'flat', 'move_out'),
            'applicationFee'        => fee(50, 'per_adult', 'application'),
            'petFee'                => fee(300),
            'lastMonthRentRequired' => false,
        ], $fees),
        'utilityBundle' => ['price' => 400, 'utilitiesIncluded' => false, 'includes' => []],
    ], $overrides);
}

function unit(int $rent = 2000, array $overrides = []): array {
    return array_merge(['id' => 'test-unit', 'rent' => $rent], $overrides);
}

// ─── basis: flat ─────────────────────────────────────────────────────────────

$f = unitFees(property(), unit());
check('flat fee uses its stored amount', $f['securityDeposit']['amount'], 1000);
checkTrue('a fee with an amount is disclosed', $f['securityDeposit']['disclosed']);
check('flat fee has no per-adult rate', $f['securityDeposit']['perAdult'], null);

// ─── basis: per_adult ────────────────────────────────────────────────────────

$f = unitFees(property(), unit(), 1);
check('per-adult fee for one applicant', $f['applicationFee']['amount'], 50);

$f = unitFees(property(), unit(), 3);
check('per-adult fee multiplies by applicants', $f['applicationFee']['amount'], 150);
check('per-adult rate is reported separately', $f['applicationFee']['perAdult'], 50);

// ─── basis: one_month_rent ───────────────────────────────────────────────────

// The escape hatch: a deposit equal to one month's rent needs no stored figure,
// and resolves per unit. It must count as disclosed despite amount being null.
$p = property(['securityDeposit' => fee(null, 'one_month_rent', 'lease_signing', true)]);
$f = unitFees($p, unit(1750));
check('one_month_rent resolves from the unit rent', $f['securityDeposit']['amount'], 1750);
checkTrue('one_month_rent is disclosed without a stored amount', $f['securityDeposit']['disclosed']);

$f = unitFees($p, unit(2400));
check('one_month_rent tracks each unit separately', $f['securityDeposit']['amount'], 2400);

// A stored amount is ignored when the basis derives it — otherwise the two
// could disagree and nothing would say which wins.
$p = property(['securityDeposit' => fee(99, 'one_month_rent', 'lease_signing', true)]);
$f = unitFees($p, unit(1500));
check('one_month_rent ignores a stray stored amount', $f['securityDeposit']['amount'], 1500);

// ─── undisclosed vs zero ─────────────────────────────────────────────────────

// The distinction the whole design rests on.
$p = property(['securityDeposit' => fee(null)]);
$f = unitFees($p, unit());
check('an undisclosed fee has a null amount, not 0', $f['securityDeposit']['amount'], null);
checkFalse('an undisclosed fee is not disclosed', $f['securityDeposit']['disclosed']);

$p = property(['petFee' => fee(0)]);
$f = unitFees($p, unit());
check('a zero fee keeps its zero', $f['petFee']['amount'], 0);
checkTrue('a zero fee IS disclosed — it means "does not apply"', $f['petFee']['disclosed']);

// ─── allDisclosed ────────────────────────────────────────────────────────────

checkTrue('all figures present means allDisclosed', unitFees(property(), unit())['allDisclosed']);

$f = unitFees(property(['applicationFee' => fee(null, 'per_adult', 'application')]), unit());
checkFalse('one missing figure clears allDisclosed', $f['allDisclosed']);

// A pet fee is conditional, so not knowing it does not make a standard
// move-in quote incomplete.
$f = unitFees(property(['petFee' => fee(null)]), unit());
checkTrue('an undisclosed pet fee does not clear allDisclosed', $f['allDisclosed']);

// ─── unit-level override ─────────────────────────────────────────────────────

$u = unit(2000, ['fees' => ['cleaningFee' => fee(999, 'flat', 'move_out')]]);
$f = unitFees(property(), $u);
check('a unit override replaces that fee', $f['cleaningFee']['amount'], 999);
check('...and leaves the others inherited', $f['securityDeposit']['amount'], 1000);
check('...and leaves the application fee inherited', $f['applicationFee']['amount'], 50);

$u = unit(2000, ['fees' => ['lastMonthRentRequired' => true]]);
checkTrue('a unit can override lastMonthRentRequired', unitFees(property(), $u)['lastMonthRentRequired']);

// ─── move-in total ───────────────────────────────────────────────────────────

$m = unitMoveInCost(property(), unit(2000), 1);
// first month 2000 + deposit 1000 + application 50. Cleaning is due at move-out
// and the pet fee is conditional, so neither belongs in the total.
check('total sums only what is due at move-in', $m['total'], 3050);
checkTrue('a fully-figured quote is complete', $m['complete']);
check('nothing is listed as undisclosed', $m['undisclosed'], []);

$m = unitMoveInCost(property(), unit(2000), 2);
check('applicant count reaches the total', $m['total'], 3100);
check('applicant count is echoed back', $m['adults'], 2);

$m = unitMoveInCost(property(['lastMonthRentRequired' => true]), unit(2000));
check('last month rent is added when required', $m['total'], 5050);

// ─── bucketing by dueAt ──────────────────────────────────────────────────────

$m = unitMoveInCost(property(), unit(2000));
$keys = fn(array $lines) => array_column($lines, 'key');

check('due at move-in, in order', $keys($m['dueAtMoveIn']),
    ['firstMonthRent', 'securityDeposit', 'applicationFee']);
check('a move_out fee is deferred, not counted now', $keys($m['dueLater']), ['cleaningFee']);
check('the pet fee is conditional', $keys($m['conditional']), ['petFee']);

// dueAt genuinely drives the bucketing, rather than the key name.
$m = unitMoveInCost(property(['cleaningFee' => fee(250, 'flat', 'move_in')]), unit(2000));
checkTrue('a move_in cleaning fee counts toward the total', in_array('cleaningFee', $keys($m['dueAtMoveIn']), true));
check('...and raises it', $m['total'], 3300);

// ─── incomplete quotes ───────────────────────────────────────────────────────

// The most important assertion in this file. A partial sum reads as a complete
// quote and would understate what a tenant actually owes.
$m = unitMoveInCost(property(['securityDeposit' => fee(null)]), unit(2000));
check('an undisclosed component makes the total null', $m['total'], null);
checkFalse('...and the quote is not complete', $m['complete']);
check('...and the missing figure is named', $m['undisclosed'], ['securityDeposit']);

$m = unitMoveInCost(property([
    'securityDeposit' => fee(null),
    'applicationFee'  => fee(null, 'per_adult', 'application'),
]), unit(2000));
check('every missing figure is named', $m['undisclosed'], ['securityDeposit', 'applicationFee']);

// An undisclosed deferred or conditional fee does not block the move-in quote.
$m = unitMoveInCost(property(['cleaningFee' => fee(null, 'flat', 'move_out')]), unit(2000));
checkTrue('an undisclosed move_out fee leaves the quote complete', $m['complete']);
check('...and the total still adds up', $m['total'], 3050);

$m = unitMoveInCost(property(['petFee' => fee(null)]), unit(2000));
checkTrue('an undisclosed pet fee leaves the quote complete', $m['complete']);

// ─── utilities are recurring, not a move-in charge ───────────────────────────

$m = unitMoveInCost(property(), unit(2000));
check('the utility bundle is reported alongside', $m['monthlyOnTop']['utilityBundle'], 400);
check('...and is NOT inside the move-in total', $m['total'], 3050);

$p = property([], ['utilityBundle' => ['price' => 280, 'utilitiesIncluded' => true, 'includes' => []]]);
check('utilities already in rent add nothing on top', unitMoveInCost($p, unit(2000))['monthlyOnTop']['utilityBundle'], 0);

// ─── missing data degrades safely ────────────────────────────────────────────

// A property with no fees block at all must not fatal or invent numbers.
$bare = ['id' => 'bare', 'utilityBundle' => []];
$f = unitFees($bare, unit(1200));
check('a missing fees block yields a null amount', $f['securityDeposit']['amount'], null);
checkFalse('...which is not disclosed', $f['securityDeposit']['disclosed']);
checkFalse('...and clears allDisclosed', $f['allDisclosed']);
check('...and the move-in total is null', unitMoveInCost($bare, unit(1200))['total'], null);

// Every fee key is always present, so no consumer has to test for one.
foreach (RENTAL_FEE_KEYS as $key) {
    checkTrue("fee \"$key\" is always present", isset($f[$key]));
    checkTrue("fee \"$key\" always carries a label", is_string($f[$key]['label'] ?? null));
}

testReport('fees + move-in cost');
