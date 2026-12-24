<?php

declare(strict_types=1);

namespace AlFalaq\Magnetic\Example;

use AlFalaq\AlFalaq\Qibla\Contracts\ProvidesMagneticDeclination;
use AlFalaq\AlFalaq\Qibla\ValueObjects\MagneticDeclination;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

/**
 * Research/example adapter over one caller-supplied constant declination.
 *
 * This is not a geomagnetic model. The same east-positive degrees are returned
 * for every coordinate inside the declared validity range; coordinates are
 * accepted to satisfy the core port and are never used to compute a value. The
 * placeholder model id stays in place until this package's model-admission ADR
 * accepts a primary source and a named owner. No file, clock or network I/O
 * occurs here: the caller injects the inert data array explicitly.
 */
final readonly class ExampleDeclinationProvider implements ProvidesMagneticDeclination
{
    /** Placeholder model identity; no concrete geomagnetic model is claimed. */
    public const MODEL_ID = 'example.authoritative.research-only.v1';

    private float $validFrom;
    private float $validTo;
    private float $degreesEast;
    private float $uncertaintyDegrees;

    /**
     * Bind one validated, inert caller-supplied data array.
     *
     * @param array<string, mixed> $data Inert research data with finite valid_from, valid_to, degrees_east and uncertainty_degrees.
     * @throws ValidationException When required keys are absent or out of bounds.
     */
    public function __construct(array $data)
    {
        $this->validFrom = self::requireFiniteNumber($data, 'valid_from');
        $this->validTo = self::requireFiniteNumber($data, 'valid_to');
        $this->degreesEast = self::requireFiniteNumber($data, 'degrees_east');
        $this->uncertaintyDegrees = self::requireFiniteNumber($data, 'uncertainty_degrees');

        if ($this->validFrom > $this->validTo) {
            throw new ValidationException('Inert data valid_from must be <= valid_to.');
        }

        if ($this->degreesEast < -180.0 || $this->degreesEast > 180.0) {
            throw new ValidationException('Inert data degrees_east must be in [-180, 180].');
        }

        if ($this->uncertaintyDegrees < 0.0) {
            throw new ValidationException('Inert data uncertainty_degrees must be >= 0.');
        }
    }

    /**
     * Return the caller-supplied declination when the decimal-year epoch is covered.
     *
     * @param Coordinates $coordinates Location accepted by the core port; unused by this constant example.
     * @param float $decimalYear Caller-supplied decimal year.
     * @return MagneticDeclination Declination carrying the placeholder model identity and declared facts.
     * @throws ValidationException When the epoch is non-finite or outside the declared range.
     */
    public function at(Coordinates $coordinates, float $decimalYear): MagneticDeclination
    {
        if (! is_finite($decimalYear)) {
            throw new ValidationException('Declination epoch must be finite.');
        }

        if ($decimalYear < $this->validFrom || $decimalYear > $this->validTo) {
            throw new ValidationException(sprintf(
                'Declination epoch %.6f lies outside declared range [%.6f, %.6f].',
                $decimalYear,
                $this->validFrom,
                $this->validTo,
            ));
        }

        return new MagneticDeclination(
            $this->degreesEast,
            self::MODEL_ID,
            $decimalYear,
            $this->validFrom,
            $this->validTo,
            $this->uncertaintyDegrees,
        );
    }

    /**
     * Read one required finite numeric key from inert data.
     *
     * @param array<string, mixed> $data Caller-supplied inert data.
     * @param string $key Required key name.
     * @return float Validated finite number.
     * @throws ValidationException When the key is absent or non-finite.
     */
    private static function requireFiniteNumber(array $data, string $key): float
    {
        $value = $data[$key] ?? null;
        if (is_bool($value) || ! is_int($value) && ! is_float($value) || ! is_finite((float) $value)) {
            throw new ValidationException(sprintf('Inert data key "%s" must be a finite number.', $key));
        }

        return (float) $value;
    }
}
