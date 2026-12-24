<?php

declare(strict_types=1);

// Verify the inert declination data table against its checked-in source
// manifest: schema, canonical SHA-256 digest, monotonic ranges, identity
// agreement, admission state and inert-data guarantee. Usage:
//   php tools/verify_manifest.php --manifest docs/source-manifest.json
//   php tools/verify_manifest.php --print-digest

/**
 * Report a fatal manifest or data problem.
 */
function fail(string $message): never
{
    fwrite(STDERR, "verify-manifest: {$message}\n");
    exit(1);
}

/**
 * Encode a value deterministically with associative keys sorted.
 *
 * @param mixed $value Decoded JSON value.
 * @return string Canonical compact JSON.
 */
function canonicalJson(mixed $value): string
{
    if (is_array($value)) {
        $isList = array_is_list($value);
        if (! $isList) {
            ksort($value, SORT_STRING);
        }
        foreach ($value as $key => $item) {
            $value[$key] = canonicalJson($item);
        }

        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
}

/**
 * Compute the canonical SHA-256 digest of an inert data array.
 *
 * @param array<mixed, mixed> $data Inert data array.
 * @return string Hex digest.
 */
function dataDigest(array $data): string
{
    return hash('sha256', canonicalJson($data));
}

/**
 * Assert that a PHP data file contains only a strict-types declaration and a
 * scalar/array literal return — no function calls, classes, I/O or side effects.
 *
 * @param string $path Data file path.
 * @return void Throws via fail() when executable code is present.
 */
function assertInertDataFile(string $path): void
{
    $code = file_get_contents($path);
    if ($code === false) {
        fail("cannot read data file {$path}.");
    }

    $body = preg_replace('/\A<\?php\s+declare\(strict_types=1\);/', '', $code, 1, $count);
    if ($count !== 1 || $body === null) {
        fail("data file {$path} must begin with <?php and declare(strict_types=1); only.");
    }

    $body = preg_replace('/\A(?:\s|\/\/[^\n]*\n|\/\*.*?\*\/)+/', '', $body, 1) ?? '';
    if (! str_starts_with($body, 'return [') || ! str_ends_with(rtrim($body), ';')) {
        fail("data file {$path} must return a plain array literal.");
    }

    $inner = substr(rtrim($body), strlen('return ['), -2);
    if (trim($inner) === '') {
        fail("data file {$path} has an empty literal.");
    }

    $allowed = [
        T_WHITESPACE,
        T_COMMENT,
        T_DOC_COMMENT,
        T_CONSTANT_ENCAPSED_STRING,
        T_LNUMBER,
        T_DNUMBER,
        T_DOUBLE_ARROW,
    ];

    $tokens = token_get_all('<?php ' . $inner);
    array_shift($tokens);

    foreach ($tokens as $token) {
        if (is_array($token)) {
            if (! in_array($token[0], $allowed, true)) {
                fail("data file {$path} contains executable token {$token[1]}.");
            }
            continue;
        }

        if (! in_array($token, ['[', ']', ',', '-'], true)) {
            fail("data file {$path} contains executable token {$token}.");
        }
    }
}

/**
 * Load and decode one manifest file.
 *
 * @param string $path Manifest path.
 * @return array<mixed, mixed> Decoded manifest object.
 */
function loadManifest(string $path): array
{
    $raw = file_get_contents($path);
    if ($raw === false) {
        fail("cannot read manifest {$path}.");
    }

    try {
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        fail("manifest {$path} is not valid JSON: {$e->getMessage()}.");
    }

    if (! is_array($decoded) || array_is_list($decoded)) {
        fail("manifest {$path} must be a JSON object.");
    }

    return $decoded;
}

/**
 * Assert that a manifest field is a non-blank string.
 *
 * @param array<mixed, mixed> $manifest Decoded manifest.
 * @param string $field Required field name.
 * @return string Validated value.
 */
function requireString(array $manifest, string $field): string
{
    $value = $manifest[$field] ?? null;
    if (! is_string($value) || trim($value) === '') {
        fail("manifest field {$field} must be a non-blank string.");
    }

    return $value;
}

/**
 * Assert that a manifest field is a valid YYYY-MM-DD date.
 *
 * @param array<mixed, mixed> $record Decoded JSON object.
 * @param string $field Required field name.
 * @return string Validated date.
 */
function requireDate(array $record, string $field): string
{
    $value = requireString($record, $field);
    if (preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $value) !== 1
        || checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4)) !== true) {
        fail("manifest field {$field} must be a valid YYYY-MM-DD date.");
    }

    return $value;
}

/**
 * Assert that a manifest field is a finite decimal-year number.
 *
 * @param array<mixed, mixed> $record Decoded JSON object.
 * @param string $field Required field name.
 * @return float Validated value.
 */
function requireFiniteNumber(array $record, string $field): float
{
    $value = $record[$field] ?? null;
    if (is_bool($value) || ! is_int($value) && ! is_float($value) || ! is_finite((float) $value)) {
        fail("manifest field {$field} must be a finite number.");
    }

    return (float) $value;
}

$root = dirname(__DIR__);
$rawArgv = $_SERVER['argv'] ?? [];
if (! is_array($rawArgv)) {
    fail('Invalid argv.');
}
$args = [];
foreach ($rawArgv as $index => $arg) {
    if (! is_int($index) || ! is_string($arg)) {
        fail('Invalid argv entry.');
    }
    if ($index > 0) {
        $args[] = $arg;
    }
}
$manifestPath = $root . '/docs/source-manifest.json';
$printDigest = false;

for ($i = 0, $count = count($args); $i < $count; $i++) {
    if ($args[$i] === '--print-digest') {
        $printDigest = true;
        continue;
    }
    if ($args[$i] === '--manifest') {
        $manifestPath = $args[++$i] ?? '';
        if ($manifestPath === '' || str_starts_with($manifestPath, '--')) {
            fail('--manifest needs a file path.');
        }
        continue;
    }
    fail("Unknown option: {$args[$i]}.");
}

if (! str_starts_with($manifestPath, '/')) {
    $manifestPath = getcwd() . '/' . $manifestPath;
}

$defaultDataPath = $root . '/src/Magnetic/Example/data/declination.php';
assertInertDataFile($defaultDataPath);
$data = require $defaultDataPath;
if (! is_array($data) || array_is_list($data)) {
    fail("data file {$defaultDataPath} must return an associative array.");
}

if ($printDigest) {
    echo dataDigest($data) . "\n";
    exit(0);
}

$manifest = loadManifest($manifestPath);
if (($manifest['manifest_version'] ?? null) !== '1.0') {
    fail('manifest_version must be "1.0".');
}

$status = requireString($manifest, 'status');
if (! in_array($status, ['research', 'admitted'], true)) {
    fail('status must be "research" or "admitted".');
}

$required = [
    'dataset_id', 'revision', 'source_url', 'access_date', 'version', 'license',
    'owner', 'valid_from', 'valid_to', 'sha256', 'previous_revision',
    'snapshot_id', 'effective_date', 'generator_pin', 'signed_release_ref',
    'data_file',
];
foreach ($required as $field) {
    if (! array_key_exists($field, $manifest)) {
        fail("manifest is missing required field {$field}.");
    }
}

$datasetId = requireString($manifest, 'dataset_id');
$revision = requireString($manifest, 'revision');
$expectedDigest = requireString($manifest, 'sha256');
if (preg_match('/\A[0-9a-f]{64}\z/', $expectedDigest) !== 1) {
    fail('sha256 must be 64 lowercase hexadecimal characters.');
}

$dataFile = requireString($manifest, 'data_file');
if ($dataFile !== 'src/Magnetic/Example/data/declination.php') {
    fail('data_file must point at the package inert data table.');
}

$from = requireFiniteNumber($manifest, 'valid_from');
$to = requireFiniteNumber($manifest, 'valid_to');
if ($from >= $to) {
    fail('valid_from must be strictly less than valid_to.');
}

$previous = $manifest['previous_revision'];
if ($previous !== null && (! is_string($previous) || trim($previous) === '' || $previous === $revision)) {
    fail('previous_revision must be null or a distinct non-blank revision id.');
}

$admissionFields = ['source_url', 'access_date', 'version', 'license', 'owner'];
$attestationFields = ['snapshot_id', 'effective_date', 'generator_pin', 'signed_release_ref'];
if ($status === 'research') {
    foreach ([...$admissionFields, ...$attestationFields] as $field) {
        if ($manifest[$field] !== null) {
            fail("research manifest field {$field} must remain null until the model admission ADR is accepted.");
        }
    }
    if ($datasetId !== 'example.authoritative.research-only.v1') {
        fail('research dataset_id must be the documented placeholder; no concrete model may be named.');
    }
} else {
    foreach ($admissionFields as $field) {
        requireString($manifest, $field);
    }
    foreach ($attestationFields as $field) {
        requireString($manifest, $field);
    }
    requireDate($manifest, 'access_date');
    requireDate($manifest, 'effective_date');
    if (! str_starts_with(requireString($manifest, 'source_url'), 'https://')) {
        fail('source_url must be an https:// primary source.');
    }
}

foreach (['dataset_id', 'revision', 'status'] as $field) {
    if (($data[$field] ?? null) !== $manifest[$field]) {
        fail("data {$field} does not match manifest {$field}.");
    }
}
if (requireFiniteNumber($data, 'valid_from') !== $from || requireFiniteNumber($data, 'valid_to') !== $to) {
    fail('data validity range does not match manifest range.');
}

$actualDigest = dataDigest($data);
if (! hash_equals($expectedDigest, $actualDigest)) {
    fail("digest mismatch: expected {$expectedDigest}, computed {$actualDigest}.");
}

echo "manifest OK ({$datasetId}, {$revision}, sha256={$actualDigest})\n";
exit(0);
