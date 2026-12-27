<?php

declare(strict_types=1);

namespace KaririCode\Serializer\ValueObject;

/**
 * Typed diagnostic fields of an invalid format parameter.
 *
 * Preconditions: fields are supplied by the exception named constructor.
 * Thread-safety: immutable.
 * Side effects: none.
 * Example: created by the owning exception only.
 * References: ADR-012; SPEC-001 §9.
 *
 * @internal
 */
final readonly class FormatParameterDetails
{
    public function __construct(
        public string $format,
        public string $parameter,
        public ?string $givenType = null,
        public ?int $minimum = null,
        public ?int $maximum = null,
    ) {}
}
