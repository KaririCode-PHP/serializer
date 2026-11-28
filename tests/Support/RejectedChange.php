<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Support;

use KaririCode\Contract\Exception\Runtime;
use RuntimeException;

// ── Support: RejectedChange ──────────────────────────────────────────
// What ReflectionApplier throws when a property refuses a value.
// ─────────────────────────────────────────────────────────────────────

/**
 * Stands for kariricode/property-inspector's ChangeRejectedException: a
 * Runtime of the contract, with the Error of the write as previous.
 */
final class RejectedChange extends RuntimeException implements Runtime {}
