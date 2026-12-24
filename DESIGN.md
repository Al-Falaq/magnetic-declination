# Design — al-falaq/magnetic-declination

## Boundary

| Concern | Owner |
|---|---|
| Core driven port `ProvidesMagneticDeclination` and VOs `MagneticDeclination`, `MagneticHeading` | `al-falaq/al-falaq`, `AlFalaq\AlFalaq\Qibla\*` |
| True-north `QiblaResult::direction` and `magneticHeading()` arithmetic | `al-falaq/al-falaq` (unchanged) |
| Optional declination adapters and inert data | This package, `AlFalaq\Magnetic\<Model>` |
| Source manifest, SHA-256 digest, model-admission ADR, CI | This package |

The core never depends on this package. `AlFalaq\Magnetic\*` remains
`reserved`/`external` in the core public API inventory, so a missing optional
package never fails `composer api-inventory:check` or `composer ci`. This
package does not edit core `src/`, does not add warning codes or status
meanings, and does not introduce a new schema id.

## Port conformance

`ExampleDeclinationProvider` is `final` and implements the PR 4 contract
exactly:

```php
public function at(Coordinates $coordinates, float $decimalYear): MagneticDeclination
```

The constructor takes one explicit inert data array; there is no default
source, no env lookup, no file read, no clock read and no network access in
`src/`. `tests/NoIoTest.php` gates `src/` against I/O, network and clock calls
(including `new DateTimeImmutable` / `new DateTime`, `hrtime`, `microtime`,
`curl_*`, `stream_*`, `getenv`, superglobals and the `require`/`include`
families) and carries a seeded-violation probe so the gate cannot pass
vacuously.

Because the example returns one constant declination for every coordinate inside
its declared range, `$coordinates` is accepted to satisfy the interface and is
not used in the arithmetic. This is documented rather than disguised as a
location-aware model. A future admitted `<Model>` may implement spatial
variation only from data accepted by the model-admission ADR.

## Inert data and supply chain

`src/Magnetic/Example/data/declination.php` is a plain PHP array literal under
`declare(strict_types=1);` with no function calls, class declarations, I/O or
autoload side effect. `docs/source-manifest.json` pins its identity, revision,
declared validity range, predecessor revision (`null` for the first revision),
P3 §11 attestation fields (`snapshot_id`, `effective_date`, `generator_pin`,
`signed_release_ref`) and canonical SHA-256 digest. `tools/verify_manifest.php`
verifies the schema, canonical digest, monotonic ranges, identity/range
agreement, the research admission state, required attestation on admitted
revisions and the inert-data token rule. The canonical digest sorts
associative keys recursively and encodes with
`JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE`.

No concrete geomagnetic model, coefficients, owner, epoch or source URL is
named while `status` is `research`: those five admission fields are `null` and
`docs/governance/model-admission-adr.md` records all eight P3 §10 governance
fields as unfilled. Promoting a real model requires an accepted ADR with a
primary source, named maintainer, independent domain reviewer and dated
vectors, followed by a new immutable manifest revision naming its
`previous_revision`.

## Versioning and installability

The package's first documented version is `0.1.0`, carried by its README,
manifest revision lineage and eventual `v0.1.0` tag. `composer.json` omits a
`version` field because `composer validate --strict` rejects it for a
VCS-published package; the tag defines the Composer version. `require` is
`php >=8.2` plus `al-falaq/al-falaq: ^0.8.0`. The `0.1.0` tag is cut only after
core `v0.8.0` exists, so a normal checkout with no path repository is
installable against the released core. Until then, CI checks out the sibling
core at `../al-falaq` and adds a CI-only path repository override pinning it to
`0.8.0`; that override is never committed to `composer.json` and never modifies
core `composer.json`.

## CI

`.github/workflows/test.yml` runs on ubuntu with PHP 8.2/8.3/8.4, pinned
action SHAs, `composer validate --strict`, PER style, PHPStan max + strict
rules, PHPUnit, manifest verification, `composer audit`, and an assertion that
the core runtime `require` stays `php`-only. No second tag-triggered workflow
is present; tagging and release remain separate decisions.
