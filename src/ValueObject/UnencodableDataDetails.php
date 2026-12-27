<?php

declare(strict_types=1);

namespace KaririCode\Serializer\ValueObject;

/**
 * Typed diagnostic fields of data a format cannot encode.
 *
 * Preconditions: fields are supplied by the exception named constructor.
 * Thread-safety: immutable.
 * Side effects: none.
 * Example: created by the owning exception only.
 * References: ADR-012; SPEC-001 §9.
 *
 * @internal
 */
final readonly class UnencodableDataDetails
{
    public function __construct(
        public string $format,
        public string $path,
        public ?string $givenType = null,
        public ?int $depth = null,
    ) {}
}
