<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Support;

use KaririCode\Contract\Exception\Runtime;
use RuntimeException;

// ── Support: FailedInspection ────────────────────────────────────────
// What ReflectionInspector throws for an uninitialized annotated property.
// ─────────────────────────────────────────────────────────────────────

/**
 * Stands for kariricode/property-inspector's InspectionFailedException: a
 * Runtime of the contract.
 */
final class FailedInspection extends RuntimeException implements Runtime {}
