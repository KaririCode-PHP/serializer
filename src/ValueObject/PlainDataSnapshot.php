<?php

declare(strict_types=1);

namespace KaririCode\Serializer\ValueObject;

use KaririCode\Serializer\Core\PlainData;

/**
 * Holds one detached plain-data view of a serialization input or a
 * decoder output. The engine and its result share the validated snapshot
 * instead of traversing that input a second time.
 *
 * Preconditions: a writing snapshot must satisfy PlainData's finite-value
 * and depth rules. A decoded snapshot preserves the decoder's scalar
 * values (including a non-finite non-strict JSON number).
 * Thread-safety: immutable; arrays contain no caller-owned references or
 * objects.
 * Side effects: none.
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\ValueObject\PlainDataSnapshot;
 * $name = 'before';
 * $snapshot = PlainDataSnapshot::writing(['name' => &$name], 'json', 512);
 * $name = 'after';
 * assert($snapshot->data === ['name' => 'before']);
 * ```
 *
 * References: ADR-002; ADR-006; SPEC-001 §3 and §6.
 *
 * @api
 */
final readonly class PlainDataSnapshot
{
    /** @param array<array-key, mixed> $data */
    private function __construct(public array $data) {}

    /** @param array<array-key, mixed> $data */
    public static function writing(array $data, string $format, int $depth = 512): self
    {
        return new self(PlainData::of(data: $data, format: $format, depth: $depth));
    }

    /** @param array<array-key, mixed> $data */
    public static function decoded(array $data, string $format, int $depth = 512): self
    {
        return new self(PlainData::decoded(data: $data, format: $format, depth: $depth));
    }
}
