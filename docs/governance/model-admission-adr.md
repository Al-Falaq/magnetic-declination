# ADR — Magnetic model admission (research, unfilled)

**Status:** research — **not accepted**. No concrete geomagnetic model, source,
coefficient set, epoch, owner or interpretation is admitted by this record.
Until all eight fields below are filled and reviewed, the package ships only
the synthetic `example.authoritative.research-only.v1` fixture behind
`AlFalaq\Magnetic\Example\ExampleDeclinationProvider`.

**Template source:** P3 §10 governance fields and P3 §11 supply-chain controls
of the frozen Release D design (`Al-Falaq/al-falaq`, `docs/design/2026-12-14-p3-ecosystem-delivery-and-adoption.md`).

## 1. Identifier

**Unfilled.** Reserved grammar: a versioned dataset/model identity owned by
this package, distinct from the core `CalculationSource` vocabulary and from
the Composer version. Every changed source, rule, range or epoch receives a new
immutable revision and names its `previous_revision`.

## 2. Source

**Unfilled.** Must cite primary or authority-published evidence with access
date, version, snapshot id and licence. No source URL, access date, version or
licence is claimed today; the corresponding `docs/source-manifest.json` fields
are `null` while `status` is `research`.

## 3. Interpretation

**Unfilled.** Must be a dated written interpretation, translated when the
primary source is not in the project's working languages, stating the sign
convention (east-positive degrees), reference frame, epoch handling and
uncertainty semantics.

## 4. Scope

**Unfilled.** Must state geographic coverage, effective-date span, declared
validity range and explicit non-scope (no core true-north Qibla bearing change,
no compass calibration, no `unavailable` success outcome).

## 5. Alternatives / dissent

**Unfilled.** Must name legitimate alternative models or authorities and treat
any disagreement as a documented policy fact, not a tolerance failure.

## 6. Vectors

**Unfilled.** Must pin before/after output comparisons with dated reference
vectors and fixture ids, and verify the canonical SHA-256 digest of the inert
data table via `php tools/verify_manifest.php --manifest docs/source-manifest.json`.

## 7. Reviewers

**Unfilled.** Must name an independent domain reviewer and the package
maintainer with their roles. No review has been accepted.

## 8. Migration

**Unfilled.** Must record the compatibility classification, changelog entry
and migration note under P2 §9.2, plus a signed/attested release reference
and rollback identity under P3 §11. This ADR alone never changes core code,
a warning code or a status meaning.
