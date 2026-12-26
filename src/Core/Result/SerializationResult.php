<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core\Result;

// ── Result: SerializationResult ──────────────────────────────────────
// The data and the payload of one call, with the format between them.
// ─────────────────────────────────────────────────────────────────────

/**
 * Pairs the data and the payload of a serialization or deserialization:
 * serialize() returns it with the data it was given and the text it
 * wrote; the completion event of deserialize() carries it with the text
 * it read and the data it returned.
 *
 * Preconditions: built by the engine.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Core\SerializerEngine;
 * use KaririCode\Serializer\Core\Result\SerializationResult;
 * $result = (new SerializerEngine())->serialize(['id' => 7], 'json');
 * assert($result instanceof SerializationResult);
 * assert($result->payload === '{"id":7}' && $result->payloadSize() === 8);
 * ```
 *
 * References: ADR-002; SPEC-001 §6.
 *
 * @api
 */
final readonly class SerializationResult
{
    /**
     * @param array<array-key, mixed> $data
     */
    public function __construct(
        public array $data,
        public string $payload,
        public string $format,
    ) {}

    public function payloadSize(): int
    {
        return strlen($this->payload);
    }
}
