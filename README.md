# al-falaq/magnetic-declination

[![CI](https://github.com/Al-Falaq/magnetic-declination/actions/workflows/test.yml/badge.svg)](https://github.com/Al-Falaq/magnetic-declination/actions/workflows/test.yml)
[![Latest Version](https://img.shields.io/packagist/v/al-falaq/magnetic-declination.svg)](https://packagist.org/packages/al-falaq/magnetic-declination)
[![Total Downloads](https://img.shields.io/packagist/dt/al-falaq/magnetic-declination.svg)](https://packagist.org/packages/al-falaq/magnetic-declination)
[![PHP Version](https://img.shields.io/packagist/php-v/al-falaq/magnetic-declination.svg)](https://www.php.net/)
[![Status](https://img.shields.io/badge/status-research%20preview-orange.svg)](docs/governance/model-admission-adr.md)
[![License](https://img.shields.io/github/license/Al-Falaq/magnetic-declination.svg)](LICENSE)

Optional caller-supplied magnetic-declination adapter for
[`al-falaq/al-falaq`](https://github.com/Al-Falaq/al-falaq) Qibla compass
headings. Version `0.1.0`, namespace `AlFalaq\Magnetic\<Model>`, PHP 8.2+.

**No built-in magnetic model.** The core library declares the driven port
`AlFalaq\AlFalaq\Qibla\Contracts\ProvidesMagneticDeclination` and the
`MagneticDeclination` / `MagneticHeading` value objects, but ships no
geomagnetic model. This package implements that port over **inert,
caller-supplied/authoritative data** with a source manifest and SHA-256 digest.
It never computes geomagnetic coefficients, reads the clock, reads files at
runtime or accesses the network. The core has no runtime dependency on this
package; `AlFalaq\Magnetic\*` stays `reserved`/`external` in the core inventory
forever.

## Research status of the shipped example

`AlFalaq\Magnetic\Example\ExampleDeclinationProvider` returns one caller-supplied
constant east-positive declination for every coordinate inside its declared
decimal-year range. Its inert data fixture
(`src/Magnetic/Example/data/declination.php`) holds **synthetic research
placeholder values** (`10.5°` east, `0.25°` uncertainty, `2020.0..2030.0`), not
a measured or modeled declination. Do not use it for real compass navigation.

No concrete `<Model>` name, source, coefficients, owner, epoch or interpretation
may be accepted until the [model admission ADR](docs/governance/model-admission-adr.md)
is filled and reviewed. See [SOURCE.md](docs/SOURCE.md) for the manifest and
verification contract.

## Usage (plain `new`, caller-supplied data)

```php
<?php

declare(strict_types=1);

require 'vendor/autoload.php';

use AlFalaq\AlFalaq\Qibla\ValueObjects\QiblaResult;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\Magnetic\Example\ExampleDeclinationProvider;

// Caller-supplied inert data with declared validity and uncertainty.
$provider = new ExampleDeclinationProvider([
    'valid_from' => 2020.0,
    'valid_to' => 2030.0,
    'degrees_east' => 10.5,      // east-positive; synthetic placeholder
    'uncertainty_degrees' => 0.25,
]);

$declination = $provider->at(Coordinates::fromDegrees(3.1390, 101.6869), 2026.5);
$heading = (new QiblaResult(290.0, 5214.0))->magneticHeadingWith($declination);

echo $heading->toArray()['heading_reference']; // magnetic
echo $heading->headingDegrees;                  // 279.5
```

The returned `MagneticHeading` (`alfalaq.magnetic_heading` 1.0) is a **magnetic
compass heading derived from `qibla_true_north`** — never "the Qibla bearing".
`QiblaResult::direction` stays the immutable true-north geodetic answer. A
non-finite or out-of-range epoch throws `ValidationException`; `unavailable` is
not a successful outcome.

To load the shipped inert research fixture from a caller application instead of
injecting your own array:

```php
$data = require 'vendor/al-falaq/magnetic-declination/src/Magnetic/Example/data/declination.php';
$provider = new ExampleDeclinationProvider($data);
```

## Installation

Once `al-falaq/al-falaq` `0.8.0` is published, a normal checkout installs with:

```bash
composer require al-falaq/magnetic-declination:^0.1.0
```

The package requires `php >=8.2` and `al-falaq/al-falaq: ^0.8.0`; the core
`require` stays `php`-only. Development/CI resolves the sibling core checkout
via a CI-only path override pinned to `0.8.0` (`../al-falaq`), never committed
to this package's `composer.json`. The `0.1.0` tag is cut only after core
`v0.8.0` exists.

## Gates

```bash
composer validate --strict --no-check-publish
composer ci
php tools/verify_manifest.php --manifest docs/source-manifest.json
```

`composer ci` runs PER style, PHPStan max + strict rules, PHPUnit (including
the `src/` no-I/O and manifest checks) and the manifest verifier. See
[DESIGN.md](DESIGN.md) for boundaries and admission rules.
