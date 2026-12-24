<?php

declare(strict_types=1);

namespace AlFalaq\Magnetic\Tests;

use AlFalaq\AlFalaq\Qibla\Contracts\ProvidesMagneticDeclination;
use AlFalaq\AlFalaq\Qibla\ValueObjects\MagneticDeclination;
use AlFalaq\AlFalaq\Qibla\ValueObjects\QiblaResult;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\Magnetic\Example\ExampleDeclinationProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DeclinationProviderTest extends TestCase
{
    /** @return array<string, mixed> Explicit inert fixture: valid 2020..2030, never 1900. */
    private static function fixtureData(): array
    {
        return [
            'valid_from' => 2020.0,
            'valid_to' => 2030.0,
            'degrees_east' => 10.5,
            'uncertainty_degrees' => 0.25,
        ];
    }

    public function testProviderImplementsTheCorePortWithCallerSuppliedData(): void
    {
        $provider = new ExampleDeclinationProvider(self::fixtureData());

        self::assertInstanceOf(ProvidesMagneticDeclination::class, $provider);

        $declination = $provider->at(Coordinates::fromDegrees(3.1390, 101.6869), 2026.5);

        self::assertInstanceOf(MagneticDeclination::class, $declination);
        // Assert the injected value survives: a provider returning 0.0 must fail.
        self::assertSame(10.5, $declination->degreesEast);
        self::assertSame(0.25, $declination->uncertaintyDegrees);
        self::assertSame('example.authoritative.research-only.v1', $declination->modelId);
        self::assertSame(2026.5, $declination->epoch);
        self::assertSame(2020.0, $declination->validFrom);
        self::assertSame(2030.0, $declination->validTo);
        self::assertSame([
            'degrees_east' => 10.5,
            'model_id' => 'example.authoritative.research-only.v1',
            'epoch' => 2026.5,
            'valid_from' => 2020.0,
            'valid_to' => 2030.0,
            'uncertainty_degrees' => 0.25,
        ], $declination->toArray());
    }

    public function testOutOfRangeEpochThrowsTypedException(): void
    {
        $this->expectException(ValidationException::class);

        (new ExampleDeclinationProvider(self::fixtureData()))->at(Coordinates::fromDegrees(3.1390, 101.6869), 1900.0);
    }

    public function testNonFiniteEpochThrowsTypedException(): void
    {
        $this->expectException(ValidationException::class);

        (new ExampleDeclinationProvider(self::fixtureData()))->at(Coordinates::fromDegrees(3.1390, 101.6869), INF);
    }

    /** @return array<string, array{0: array<string, mixed>}> */
    public static function invalidDataCases(): array
    {
        return [
            'missing key' => [['valid_from' => 2020.0]],
            'non-numeric' => [['valid_from' => 2020.0, 'valid_to' => 2030.0, 'degrees_east' => '10.5', 'uncertainty_degrees' => 0.25]],
            'bool rejected' => [['valid_from' => 2020.0, 'valid_to' => 2030.0, 'degrees_east' => true, 'uncertainty_degrees' => 0.25]],
            'non-finite' => [['valid_from' => 2020.0, 'valid_to' => INF, 'degrees_east' => 10.5, 'uncertainty_degrees' => 0.25]],
            'reversed range' => [['valid_from' => 2030.0, 'valid_to' => 2020.0, 'degrees_east' => 10.5, 'uncertainty_degrees' => 0.25]],
            'degrees out of range' => [['valid_from' => 2020.0, 'valid_to' => 2030.0, 'degrees_east' => 181.0, 'uncertainty_degrees' => 0.25]],
            'negative uncertainty' => [['valid_from' => 2020.0, 'valid_to' => 2030.0, 'degrees_east' => 10.5, 'uncertainty_degrees' => -0.1]],
        ];
    }

    /** @param array<string, mixed> $data */
    #[DataProvider('invalidDataCases')]
    public function testInvalidInertDataIsRejectedAtConstruction(array $data): void
    {
        $this->expectException(ValidationException::class);

        new ExampleDeclinationProvider($data);
    }

    public function testProviderFeedsTheCoreMagneticHeadingPath(): void
    {
        /** @var array<string, mixed> $data */
        $data = require dirname(__DIR__) . '/src/Magnetic/Example/data/declination.php';
        $provider = new ExampleDeclinationProvider($data);
        $declination = $provider->at(Coordinates::fromDegrees(3.1390, 101.6869), 2026.5);

        $result = new QiblaResult(290.0, 5214.0);
        $heading = $result->magneticHeadingWith($declination);

        self::assertSame(279.5, $heading->headingDegrees);
        self::assertSame(290.0, $result->direction);
        self::assertSame([
            'heading_degrees' => 279.5,
            'heading_reference' => 'magnetic',
            'derived_from' => 'qibla_true_north',
            'model_id' => 'example.authoritative.research-only.v1',
            'epoch' => 2026.5,
            'valid_range' => ['from' => 2020.0, 'to' => 2030.0],
            'uncertainty_degrees' => 0.25,
        ], $heading->toArray());
    }

    public function testInertFixtureMatchesDeclaredEpochRange(): void
    {
        /** @var array<string, mixed> $data */
        $data = require dirname(__DIR__) . '/src/Magnetic/Example/data/declination.php';
        $provider = new ExampleDeclinationProvider($data);
        $coordinates = Coordinates::fromDegrees(3.1390, 101.6869);

        self::assertSame(10.5, $provider->at($coordinates, 2020.0)->degreesEast);
        self::assertSame(10.5, $provider->at($coordinates, 2030.0)->degreesEast);
        self::assertSame('research', $data['status']);
    }
}
