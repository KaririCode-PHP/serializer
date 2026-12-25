<?php

declare(strict_types=1);

namespace KaririCode\Serializer\ValueObject;

/**
 * A decoded strict JSON value coupled to all original numeric observations.
 * Immutable; emitted only after the complete document succeeds (ADR-011).
 *
 * Preconditions: a successful, bounded strict read.
 * Thread-safety: immutable value and observation list.
 * Side effects: none.
 * Example: \KaririCode\Serializer\Core\StrictJsonReader::readObserved('1', 1, 1)->value; // 1
 * References: ADR-011 J-6 and J-8; SPEC-002 §5.1.
 *
 * @api
 */
final readonly class ObservedJson
{
    /**
     * @internal Created only by the validated strict reader.
     *
     * @param JsonObject|list<mixed>|string|int|float|bool|null $value
     * @param list<JsonNumberObservation> $numbers
     */
    public function __construct(
        public JsonObject|array|string|int|float|bool|null $value,
        public array $numbers,
    ) {}
}
