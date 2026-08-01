<?php
// Tests for the JSON Schema validator (lib/schema-validate.php).
//
//   php tests/schema-test.php
//
// A validator that never rejects anything is worse than none — it reports green
// while the data rots. Most of this file is therefore NEGATIVE cases: things
// that must fail. Pure, no I/O beyond reading the schema files.

require_once __DIR__ . '/harness.php';
require_once __DIR__ . '/../lib/schema-validate.php';

// Passes when the data validates clean.
function accepts(string $name, $data, array $schema): void {
    $errors = schemaValidate($data, $schema);
    if ($errors === []) { $GLOBALS['__passed']++; return; }
    fail($name, 'no errors', implode('; ', $errors));
}

// Passes when the data is rejected. The point of the suite.
function rejects(string $name, $data, array $schema): void {
    if (schemaValidate($data, $schema) !== []) { $GLOBALS['__passed']++; return; }
    fail($name, 'at least one error', 'accepted');
}

// ─── types ───────────────────────────────────────────────────────────────────

accepts('a string where a string is wanted', 'x', ['type' => 'string']);
rejects('a number where a string is wanted', 5, ['type' => 'string']);
rejects('null where a string is wanted', null, ['type' => 'string']);

accepts('an integer', 5, ['type' => 'integer']);
rejects('a float where an integer is wanted', 5.5, ['type' => 'integer']);
accepts('an integer is a valid number', 5, ['type' => 'number']);
accepts('a float is a valid number', 5.5, ['type' => 'number']);

// PHP booleans are numeric-ish; the validator must not let one pass as a number.
rejects('a boolean is not a number', true, ['type' => 'number']);
rejects('a boolean is not an integer', true, ['type' => 'integer']);
accepts('a boolean', false, ['type' => 'boolean']);

// Nullability is expressed as a type list, which is why the codebase needs no anyOf.
accepts('a value in a type list', 5, ['type' => ['integer', 'null']]);
accepts('null in a type list', null, ['type' => ['integer', 'null']]);
rejects('a type outside the list', 'x', ['type' => ['integer', 'null']]);

// json_decode gives arrays for both, so the distinction is by key shape.
accepts('a list is an array', [1, 2], ['type' => 'array']);
accepts('a map is an object', ['a' => 1], ['type' => 'object']);
rejects('a map is not an array', ['a' => 1], ['type' => 'array']);
rejects('a list is not an object', [1, 2], ['type' => 'object']);

// ─── objects ─────────────────────────────────────────────────────────────────

$person = [
    'type' => 'object',
    'additionalProperties' => false,
    'required' => ['name'],
    'properties' => ['name' => ['type' => 'string'], 'age' => ['type' => 'integer']],
];

accepts('a valid object', ['name' => 'A'], $person);
accepts('an optional property may be present', ['name' => 'A', 'age' => 3], $person);
rejects('a missing required property', ['age' => 3], $person);

// The rule that keeps every property on the same shape: a typo is a failure,
// not a field that silently does nothing.
rejects('an unexpected property', ['name' => 'A', 'colour' => 'red'], $person);
rejects('a required property of the wrong type', ['name' => 5], $person);

// A required key explicitly set to null still satisfies "required" — presence,
// not truthiness, is what is being asserted.
$nullable = [
    'type' => 'object', 'required' => ['note'],
    'properties' => ['note' => ['type' => ['string', 'null']]],
];
accepts('a required key present as null', ['note' => null], $nullable);
rejects('a required key omitted entirely', [], $nullable);

// ─── arrays ──────────────────────────────────────────────────────────────────

$list = ['type' => 'array', 'minItems' => 1, 'items' => ['type' => 'integer']];
accepts('a list of the right type', [1, 2], $list);
rejects('a list with a bad element', [1, 'x'], $list);
rejects('a list below minItems', [], $list);
rejects('a bad element deep in a list', [1, 2, 3, 4, null], $list);

// ─── constraints ─────────────────────────────────────────────────────────────

accepts('a value in the enum', 'a', ['enum' => ['a', 'b']]);
rejects('a value outside the enum', 'c', ['enum' => ['a', 'b']]);
// Strict comparison: "1" is not 1.
rejects('a string that looks like an enum number', '1', ['enum' => [1, 2]]);

accepts('a value at the minimum', 0, ['type' => 'integer', 'minimum' => 0]);
rejects('a value below the minimum', -1, ['type' => 'integer', 'minimum' => 0]);
rejects('a value above the maximum', 11, ['type' => 'integer', 'maximum' => 10]);

$date = ['type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$'];
accepts('an ISO date', '2026-08-15', $date);
rejects('a US-format date', '08/15/2026', $date);
rejects('a partial date', '2026-08', $date);

rejects('a string below minLength', '', ['type' => 'string', 'minLength' => 1]);

// ─── $ref ────────────────────────────────────────────────────────────────────

$withRef = [
    'type' => 'object',
    'properties' => ['child' => ['$ref' => '#/$defs/leaf']],
    '$defs' => ['leaf' => ['type' => 'integer']],
];
accepts('a resolved $ref', ['child' => 1], $withRef);
rejects('a $ref violation', ['child' => 'x'], $withRef);

// An unresolvable $ref must be an error, not a silent pass — otherwise a typo
// in a schema quietly disables validation for that whole subtree.
rejects('an unresolvable $ref', ['child' => 1], [
    'type' => 'object',
    'properties' => ['child' => ['$ref' => '#/$defs/missing']],
    '$defs' => ['leaf' => ['type' => 'integer']],
]);

// ─── error reporting ─────────────────────────────────────────────────────────

$errors = schemaValidate(
    ['items' => [['name' => 'ok'], ['name' => 5]]],
    ['type' => 'object', 'properties' => ['items' => [
        'type' => 'array',
        'items' => ['type' => 'object', 'properties' => ['name' => ['type' => 'string']]],
    ]]]
);
check('one error for one problem', count($errors), 1);
// Regression: "$path[$i]" in a double-quoted string indexes the string instead
// of appending, which silently mangled every array path in the output.
checkContains('the path points at the offending element', $errors[0], 'items[1].name');

// ─── the real schemas ────────────────────────────────────────────────────────

$root = __DIR__ . '/..';
foreach (['property-data', 'rental-catalog', 'landmarks'] as $name) {
    $schema = json_decode((string) file_get_contents("$root/schema/$name.schema.json"), true);
    checkTrue("schema/$name.schema.json parses", is_array($schema));
    checkTrue("schema/$name.schema.json declares a type", isset($schema['type']));
    // Without this, an unknown key would pass and the uniformity rule the
    // schemas exist to enforce would not actually be enforced.
    check("schema/$name.schema.json forbids unknown keys", $schema['additionalProperties'] ?? null, false);
}

// End to end: the live data validates, and breaking it is caught.
$data   = json_decode((string) file_get_contents("$root/assets/data/property-data.json"), true);
$schema = json_decode((string) file_get_contents("$root/schema/property-data.schema.json"), true);
accepts('the live property data validates', $data, $schema);

$broken = $data;
$broken['properties'][0]['units'][0]['rent'] = '1595';
rejects('a stringified rent is caught', $broken, $schema);

$broken = $data;
unset($broken['properties'][1]['fees']);
rejects('a missing fees block is caught', $broken, $schema);

$broken = $data;
$broken['properties'][0]['typo'] = true;
rejects('a stray key is caught', $broken, $schema);

$landmarks = json_decode((string) file_get_contents("$root/assets/data/landmarks.json"), true);
$lSchema   = json_decode((string) file_get_contents("$root/schema/landmarks.schema.json"), true);
accepts('the live landmark data validates', $landmarks, $lSchema);

$broken = $landmarks;
$broken['landmarks'][0]['coordinates']['latitude'] = 200.0;
rejects('an impossible latitude is caught', $broken, $lSchema);

testReport('schema validator');
