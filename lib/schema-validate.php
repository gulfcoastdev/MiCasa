<?php
// A small, dependency-free JSON Schema validator.
//
// This project has no composer and no vendor/, so pulling in a full draft
// 2020-12 implementation is not an option. What is implemented here is the
// subset actually used by schema/*.json:
//
//   $ref (local, "#/$defs/name" only)   type (single or list, incl. "null")
//   properties   required   additionalProperties (boolean form only)
//   items        minItems   maxItems
//   enum         const      pattern
//   minimum      maximum    minLength   maxLength
//
// Anything else in a schema is ignored rather than guessed at. If you reach for
// a keyword that is not in the list above, either add it here or express the
// constraint differently — silently unenforced rules are worse than none.
// Nullability is written as a type list ("type": ["integer", "null"]) rather
// than anyOf, which is why anyOf/oneOf are not needed.

// Validate $data against $schema. Returns a list of human-readable errors;
// an empty list means valid.
function schemaValidate($data, array $schema, string $path = '$', ?array $root = null): array {
    $root ??= $schema;

    if (isset($schema['$ref'])) {
        $resolved = schemaResolveRef($schema['$ref'], $root);
        if ($resolved === null) return ["$path: unresolvable \$ref {$schema['$ref']}"];
        return schemaValidate($data, $resolved, $path, $root);
    }

    $errors = [];

    if (isset($schema['type'])) {
        $types = (array) $schema['type'];
        if (!schemaMatchesAnyType($data, $types)) {
            return ["$path: expected " . implode('|', $types) . ', got ' . schemaTypeOf($data)];
        }
    }

    if (isset($schema['enum']) && !in_array($data, $schema['enum'], true)) {
        $errors[] = "$path: " . json_encode($data) . ' is not one of ' . json_encode($schema['enum']);
    }
    if (array_key_exists('const', $schema) && $data !== $schema['const']) {
        $errors[] = "$path: expected " . json_encode($schema['const']) . ', got ' . json_encode($data);
    }

    if (is_string($data)) {
        if (isset($schema['minLength']) && mb_strlen($data) < $schema['minLength']) {
            $errors[] = "$path: shorter than minLength {$schema['minLength']}";
        }
        if (isset($schema['maxLength']) && mb_strlen($data) > $schema['maxLength']) {
            $errors[] = "$path: longer than maxLength {$schema['maxLength']}";
        }
        if (isset($schema['pattern']) && !preg_match('/' . str_replace('/', '\/', $schema['pattern']) . '/u', $data)) {
            $errors[] = "$path: " . json_encode($data) . " does not match /{$schema['pattern']}/";
        }
    }

    // Guard against bool, which is numeric-ish in PHP but never a JSON number.
    if ((is_int($data) || is_float($data)) && !is_bool($data)) {
        if (isset($schema['minimum']) && $data < $schema['minimum']) {
            $errors[] = "$path: $data is below minimum {$schema['minimum']}";
        }
        if (isset($schema['maximum']) && $data > $schema['maximum']) {
            $errors[] = "$path: $data is above maximum {$schema['maximum']}";
        }
    }

    if (is_array($data) && schemaIsList($data)) {
        if (isset($schema['minItems']) && count($data) < $schema['minItems']) {
            $errors[] = "$path: has " . count($data) . " items, minItems is {$schema['minItems']}";
        }
        if (isset($schema['maxItems']) && count($data) > $schema['maxItems']) {
            $errors[] = "$path: has " . count($data) . " items, maxItems is {$schema['maxItems']}";
        }
        if (isset($schema['items'])) {
            foreach ($data as $i => $item) {
                // Braces are required: "$path[$i]" would be read as a string offset.
                $errors = array_merge($errors, schemaValidate($item, $schema['items'], "{$path}[{$i}]", $root));
            }
        }
    }

    if (is_array($data) && !schemaIsList($data)) {
        foreach ($schema['required'] ?? [] as $key) {
            if (!array_key_exists($key, $data)) $errors[] = "$path: missing required key \"$key\"";
        }
        foreach ($schema['properties'] ?? [] as $key => $sub) {
            if (array_key_exists($key, $data)) {
                $errors = array_merge($errors, schemaValidate($data[$key], $sub, "$path.$key", $root));
            }
        }
        if (($schema['additionalProperties'] ?? true) === false) {
            $known = array_keys($schema['properties'] ?? []);
            foreach (array_keys($data) as $key) {
                if (!in_array($key, $known, true)) $errors[] = "$path: unexpected key \"$key\"";
            }
        }
    }

    return $errors;
}

// Resolve a local "#/$defs/name" pointer. Remote refs are deliberately not
// supported — every schema here is self-contained.
function schemaResolveRef(string $ref, array $root): ?array {
    if (!str_starts_with($ref, '#/')) return null;
    $node = $root;
    foreach (explode('/', substr($ref, 2)) as $segment) {
        $segment = str_replace(['~1', '~0'], ['/', '~'], $segment);
        if (!is_array($node) || !array_key_exists($segment, $node)) return null;
        $node = $node[$segment];
    }
    return is_array($node) ? $node : null;
}

function schemaMatchesAnyType($data, array $types): bool {
    foreach ($types as $type) {
        $ok = match ($type) {
            'null'    => $data === null,
            'boolean' => is_bool($data),
            'integer' => is_int($data),
            // JSON has one number type; an integer is a valid number.
            'number'  => (is_int($data) || is_float($data)) && !is_bool($data),
            'string'  => is_string($data),
            'array'   => is_array($data) && schemaIsList($data),
            'object'  => is_array($data) && !schemaIsList($data),
            default   => false,
        };
        if ($ok) return true;
    }
    return false;
}

// json_decode(..., true) turns both arrays and objects into PHP arrays, so the
// only way back is key shape. An empty array is treated as a list, which is why
// empty JSON objects are not used anywhere in these schemas.
function schemaIsList(array $value): bool {
    return $value === [] || array_is_list($value);
}

function schemaTypeOf($data): string {
    if ($data === null)   return 'null';
    if (is_bool($data))   return 'boolean';
    if (is_int($data))    return 'integer';
    if (is_float($data))  return 'number';
    if (is_string($data)) return 'string';
    if (is_array($data))  return schemaIsList($data) ? 'array' : 'object';
    return gettype($data);
}
