<?php

declare(strict_types=1);

// Inert synthetic research fixture, NOT a measured or modeled declination.
// See docs/governance/model-admission-adr.md: no concrete geomagnetic model,
// owner or source is accepted yet. Verified by tools/verify_manifest.php.
return [
    'dataset_id' => 'example.authoritative.research-only.v1',
    'revision' => 'research-placeholder',
    'status' => 'research',
    'valid_from' => 2020.0,
    'valid_to' => 2030.0,
    'degrees_east' => 10.5,
    'uncertainty_degrees' => 0.25,
];
