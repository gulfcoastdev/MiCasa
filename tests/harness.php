<?php
// Minimal assertion harness shared by the PHP test files.
//
// There is no composer in this project, so no PHPUnit. This is the small amount
// of scaffolding the tests actually need: strict comparison, a float comparison
// with tolerance, an exception check, and a report that sets the exit code.
//
// Every test file ends with testReport(). Run them individually with
// `php tests/<name>-test.php`, or all of them with `sh bin/test.sh`.

$GLOBALS['__passed'] = 0;
$GLOBALS['__failed'] = [];

function fail(string $name, string $expected, string $actual): void {
    $GLOBALS['__failed'][] = sprintf(
        "  %s\n    expected: %s\n    actual:   %s",
        $name, $expected, $actual
    );
}

// Strict identity. Use this by default — it catches "0" vs 0 and null vs false,
// which is exactly the class of bug the fee code has to get right.
function check(string $name, $actual, $expected): void {
    if ($actual === $expected) { $GLOBALS['__passed']++; return; }
    fail($name, var_export($expected, true), var_export($actual, true));
}

function checkTrue(string $name, $actual): void {
    check($name, $actual, true);
}

function checkFalse(string $name, $actual): void {
    check($name, $actual, false);
}

// Floats never compare exactly — distances especially.
function checkNear(string $name, $actual, float $expected, float $tolerance = 0.05): void {
    if (is_numeric($actual) && abs((float) $actual - $expected) <= $tolerance) {
        $GLOBALS['__passed']++;
        return;
    }
    fail($name, "$expected (±$tolerance)", var_export($actual, true));
}

// Asserts the callable throws $class. Used for the argument-validation paths,
// where throwing IS the contract.
function checkThrows(string $name, callable $fn, string $class = 'Throwable'): void {
    try {
        $fn();
    } catch (Throwable $e) {
        if ($e instanceof $class) { $GLOBALS['__passed']++; return; }
        fail($name, "throws $class", 'threw ' . get_class($e) . ': ' . $e->getMessage());
        return;
    }
    fail($name, "throws $class", 'returned without throwing');
}

function checkContains(string $name, $haystack, string $needle): void {
    if (is_string($haystack) && str_contains($haystack, $needle)) {
        $GLOBALS['__passed']++;
        return;
    }
    fail($name, "string containing \"$needle\"", var_export($haystack, true));
}

// Renders unit.php for a given unit id and returns the HTML. Lives here because
// more than one suite asserts against the real page rather than a fixture.
//
// Enters by ?path=, the readable URL, because ?unit= now means "reached by the
// legacy URL" and answers with a 301 — and seoRedirect() calls exit(), which
// in an in-process include kills the whole suite. That failure is silent: the
// run ends early with status 0 and prints no assertions, which reads as a pass.
//
// An identifier that resolves to no unit is passed through untouched, so the
// not-found and escaping cases still reach the 404 branch.
function renderUnitPage(string $identifier): string {
    require_once __DIR__ . '/../lib/seo-route.php';

    $_GET = ['path' => seoUnitPathForId($identifier) ?? $identifier];
    $_SERVER['REQUEST_METHOD'] = 'GET';

    ob_start();
    include __DIR__ . '/../unit.php';
    return (string) ob_get_clean();
}

// Prints the result and exits with the process status. Non-zero on any failure
// so bin/test.sh and CI can gate on it.
function testReport(string $suite): void {
    $passed = $GLOBALS['__passed'];
    $failed = $GLOBALS['__failed'];

    if ($failed) {
        printf("FAIL %s — %d of %d failed\n\n", $suite, count($failed), $passed + count($failed));
        echo implode("\n\n", $failed) . "\n";
        exit(1);
    }
    printf("ok   %-28s %d assertions\n", $suite, $passed);
    exit(0);
}
