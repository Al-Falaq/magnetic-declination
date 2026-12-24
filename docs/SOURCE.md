# Source manifest and inert data

This package ships **one synthetic research fixture**, not a geomagnetic model.
`src/Magnetic/Example/data/declination.php` returns a plain array literal with
no I/O, no function calls, no class declaration and no autoload side effect.
Its `degrees_east` (10.5°) and `uncertainty_degrees` (0.25°) are placeholder
values chosen to prove port plumbing; they are **not** a measured or modeled
declination and must never be used for real compass navigation.

`docs/source-manifest.json` records the identity, revision, admission state,
declared validity range, predecessor revision, P3 §11 attestation fields
(`snapshot_id`, `effective_date`, `generator_pin`, `signed_release_ref`) and
canonical SHA-256 digest of that inert array. The `source_url`, `access_date`,
`version`, `license`, `owner` and four attestation fields are deliberately
`null` while `status` is `research`: the
[model admission ADR](governance/model-admission-adr.md) has not accepted any
primary source or named owner. No concrete geomagnetic model, coefficient,
owner or epoch may be named until that ADR is accepted.

## Verification

From the package root:

```bash
php tools/verify_manifest.php --manifest docs/source-manifest.json
php tools/verify_manifest.php --print-digest
```

The verifier checks the manifest schema, canonical digest (recursively sorted
keys, `JSON_PRESERVE_ZERO_FRACTION`, lowercase hex SHA-256), strictly increasing
validity range, identity/range agreement between manifest and data, the
research admission state, and that the data file contains only a
`declare(strict_types=1);` line and an array literal `return`. A failed check
blocks the package release. `tools/verify_manifest.php` is package tooling and
may read files; nothing under `src/` performs I/O.

## Promoting a real model

A future revision must first satisfy the eight governance fields in
`docs/governance/model-admission-adr.md` with a primary source, a named
maintenance owner, an independent domain reviewer and dated vectors. A new
source, rule, range or revision is a **new immutable revision** that names its
`previous_revision` for rollback identity; never silently edit this fixture or
rewrite its digest.
