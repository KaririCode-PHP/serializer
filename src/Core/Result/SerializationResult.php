<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core\Result;

use KaririCode\Serializer\ValueObject\PlainDataSnapshot;

// ── Result: SerializationResult ──────────────────────────────────────
// The data and the payload of one call, with the format between them.
// ─────────────────────────────────────────────────────────────────────

/**
 * Pairs the data and the payload of a serialization or deserialization:
 * serialize() returns it with the detached normalized data it handed to
 * the encoder and the text it wrote; the completion event of deserialize()
 * carries it with the text read and a detached snapshot of decoded values.
 *
 * Preconditions: data is either validated PlainDataSnapshot or an input
 * array to be normalized under the writing depth and finite-value rules.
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
    /** @var array<array-key, mixed> */
    public array $data;

    /** @param array<array-key, mixed>|PlainDataSnapshot $data */
    public function __construct(
        array|PlainDataSnapshot $data,
        public string $payload,
        public string $format,
        int $depth = 512,
    ) {
        $this->data = ($data instanceof PlainDataSnapshot ? $data : PlainDataSnapshot::writing(data: $data, format: $format, depth: $depth))->data;
    }

    public function payloadSize(): int
    {
        return strlen($this->payload);
    }
}
