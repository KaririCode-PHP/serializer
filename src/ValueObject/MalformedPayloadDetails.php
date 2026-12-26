<?php

declare(strict_types=1);

namespace KaririCode\Serializer\ValueObject;

/**
 * Typed diagnostic fields of a malformed serialized payload.
 *
 * Preconditions: fields are supplied by the exception named constructor.
 * Thread-safety: immutable.
 * Side effects: none.
 * Example: created by the owning exception only.
 * References: ADR-012; SPEC-001 §9.
 *
 * @internal
 */
final readonly class MalformedPayloadDetails
{
    public function __construct(
        public string $format,
        public ?int $record = null,
        public ?int $fields = null,
        public ?int $headerFields = null,
        public ?int $payloadLine = null,
        public ?int $depth = null,
        public ?int $offset = null,
    ) {}
}
