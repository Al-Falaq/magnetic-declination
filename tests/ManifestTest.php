<?php

declare(strict_types=1);

namespace AlFalaq\Magnetic\Tests;

use PHPUnit\Framework\TestCase;

final class ManifestTest extends TestCase
{
    public function testDigestMismatchFails(): void
    {
        $output = [];
        $exitCode = 0;
        exec('php tools/verify_manifest.php --manifest tests/fixtures/bad-digest.json 2>&1', $output, $exitCode);

        self::assertNotSame(0, $exitCode);
        self::assertStringContainsString('digest', implode("\n", $output));
    }

    public function testManifestFieldsAreRequired(): void
    {
        $manifest = (string) file_get_contents(__DIR__ . '/../docs/source-manifest.json');

        foreach ([
            'dataset_id', 'revision', 'source_url', 'access_date', 'version', 'license', 'owner',
            'valid_from', 'valid_to', 'sha256', 'previous_revision',
            'snapshot_id', 'effective_date', 'generator_pin', 'signed_release_ref',
        ] as $field) {
            self::assertStringContainsString('"' . $field . '"', $manifest);
        }
    }

    public function testCanonicalManifestVerifies(): void
    {
        $output = [];
        $exitCode = 0;
        exec('php tools/verify_manifest.php --manifest docs/source-manifest.json 2>&1', $output, $exitCode);

        self::assertSame(0, $exitCode, implode("\n", $output));
        self::assertStringContainsString('OK', implode("\n", $output));
    }

    public function testResearchManifestDoesNotClaimAConcreteModelOrOwner(): void
    {
        $raw = (string) file_get_contents(__DIR__ . '/../docs/source-manifest.json');
        self::assertMatchesRegularExpression('/"sha256": "[0-9a-f]{64}"/', $raw);

        /** @var array<string, mixed> $manifest */
        $manifest = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('research', $manifest['status']);
        self::assertSame('example.authoritative.research-only.v1', $manifest['dataset_id']);
        foreach ([
            'source_url', 'access_date', 'version', 'license', 'owner',
            'snapshot_id', 'effective_date', 'generator_pin', 'signed_release_ref',
        ] as $field) {
            self::assertNull($manifest[$field], sprintf('%s must remain unfilled until the admission ADR is accepted.', $field));
        }
        self::assertNull($manifest['previous_revision']);
        self::assertLessThan($manifest['valid_to'], $manifest['valid_from']);
    }

    public function testAdmittedManifestWithoutAttestationFails(): void
    {
        /** @var array<string, mixed> $manifest */
        $manifest = json_decode((string) file_get_contents(__DIR__ . '/../docs/source-manifest.json'), true, 512, JSON_THROW_ON_ERROR);
        $manifest['status'] = 'admitted';
        $manifest['source_url'] = 'https://example.invalid/primary-source';
        $manifest['access_date'] = '2026-12-24';
        $manifest['version'] = '1';
        $manifest['license'] = 'CC-BY-4.0';
        $manifest['owner'] = 'research-owner';

        $path = tempnam(sys_get_temp_dir(), 'alfalaq-manifest-');
        self::assertIsString($path);
        file_put_contents($path, json_encode($manifest, JSON_THROW_ON_ERROR));

        try {
            $output = [];
            $exitCode = 0;
            exec('php tools/verify_manifest.php --manifest ' . escapeshellarg($path) . ' 2>&1', $output, $exitCode);

            self::assertNotSame(0, $exitCode);
            self::assertStringContainsString('snapshot_id', implode("\n", $output));
        } finally {
            unlink($path);
        }
    }

    public function testModelAdmissionAdrKeepsEightGovernanceFieldsUnfilled(): void
    {
        $adr = (string) file_get_contents(__DIR__ . '/../docs/governance/model-admission-adr.md');

        foreach (['Identifier', 'Source', 'Interpretation', 'Scope', 'Alternatives / dissent', 'Vectors', 'Reviewers', 'Migration'] as $field) {
            self::assertStringContainsString($field, $adr);
        }
        self::assertStringContainsString('research', strtolower($adr));
        self::assertDoesNotMatchRegularExpression('/\b(?:WMM|IGRF|NOAA|British Geological Survey)\b/i', $adr);
    }
}
