<?php

declare(strict_types=1);

namespace KaririCode\Serializer\ValueObject;

/**
 * Typed diagnostic fields of a payload that does not fit its target.
 *
 * Preconditions: fields are supplied by the exception named constructor.
 * Thread-safety: immutable.
 * Side effects: none.
 * Example: created by the owning exception only.
 * References: ADR-012; SPEC-001 §9.
 *
 * @internal
 */
final readonly class PayloadMismatchDetails
{
    public function __construct(
        public string $path,
        public string $property,
        public string $givenType,
    ) {}
}
