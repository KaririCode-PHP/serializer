<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Contract;

// ── Contract: Encoder ────────────────────────────────────────────────
// Writes plain data as one wire format and reads it back.
// ─────────────────────────────────────────────────────────────────────

/**
 * Converts between plain data and the text of one format, named by
 * format(): the engine resolves an encoder by that name and hands it the
 * data after checking it (null, booleans, integers, finite floats,
 * strings and arrays of those; objects already converted). An encoder
 * refuses what its format cannot hold with UnencodableDataException and a
 * payload that breaks its grammar with MalformedPayloadException; it
 * never writes or returns something else in their place.
 *
 * Preconditions: format() returns the same non-empty name on every call;
 * encode() receives data the engine checked; parameters are read through
 * the context's typed readers.
 *
 * Thread-safety: implementations keep no state between calls, so one
 * instance serves every request.
 *
 * Side effects: none; encode() and decode() are pure.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Contract\Encoder;
 * use KaririCode\Serializer\Core\Encoder\JsonEncoder;
 * use KaririCode\Serializer\Core\FormatContext;
 * $encoder = new JsonEncoder();
 * assert($encoder instanceof Encoder);
 * $context = new FormatContext('json');
 * assert($encoder->encode(['id' => 7], $context) === '{"id":7}');
 * assert($encoder->decode('{"id":7}', $context) === ['id' => 7]);
 * ```
 *
 * References: ADR-001; ADR-002; SPEC-001 §3.
 *
 * @api
 */
interface Encoder
{
    public function format(): string;

    /**
     * @param array<array-key, mixed> $data plain data, checked by the engine
     */
    public function encode(array $data, SerializationContext $context): string;

    /**
     * @return array<array-key, mixed>
     */
    public function decode(string $payload, SerializationContext $context): array;
}
