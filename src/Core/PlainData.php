<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core;

use BackedEnum;
use KaririCode\Contract\SerializableData;
use KaririCode\Serializer\Exception\UnencodableDataException;
use UnitEnum;

// ── Core: PlainData ──────────────────────────────────────────────────
// Turns the data to serialize into values every format can write.
// ─────────────────────────────────────────────────────────────────────

/**
 * Walks the data before an encoder sees it and leaves only plain data:
 * null, booleans, integers, finite floats, strings and arrays of those.
 * A backed enum becomes its value and a kariricode/contract
 * SerializableData object the map of its public properties; anything
 * else that a format would drop, cast or write differently from the next
 * format (other objects, pure enum cases, resources, INF and NAN,
 * nesting past the depth limit, a reference cycle) is refused with the
 * path of keys to it. firstInvalidUtf8() finds the path of a string or
 * key that is not UTF-8, for the formats that need text.
 *
 * Preconditions: $depth is at least 1; the root array is level 1.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none; throws UnencodableDataException.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Core\PlainData;
 * enum ExampleStatus: string { case Active = 'active'; }
 * $plain = PlainData::of(['status' => ExampleStatus::Active, 'total' => 9.5], 'json', 512);
 * assert($plain === ['status' => 'active', 'total' => 9.5]);
 * ```
 *
 * References: ADR-002; kariricode/contract SerializableData (errata E-001); SPEC-001 §3.
 *
 * @api
 */
final class PlainData
{
    /**
     * @param array<array-key, mixed> $data
     *
     * @return array<array-key, mixed>
     */
    public static function of(array $data, string $format, int $depth): array
    {
        return self::normalize(data: $data, format: $format, depth: $depth, decoded: false);
    }

    /**
     * Copies a decoder's result without changing its scalar values. In
     * particular, a non-strict JSON decoder can return a non-finite float.
     * This is a read snapshot, never the checked input to an encoder.
     *
     * @param array<array-key, mixed> $data
     * @return array<array-key, mixed>
     */
    public static function decoded(array $data, string $format, int $depth): array
    {
        return self::normalize(data: $data, format: $format, depth: $depth, decoded: true);
    }

    /**
     * @param array<array-key, mixed> $data
     * @return array<array-key, mixed>
     */
    private static function normalize(array $data, string $format, int $depth, bool $decoded): array
    {
        self::assertDepth(format: $format, path: '', depth: $depth, level: 1);

        /** @var list<array{array<array-key, mixed>, list<array-key>, int, string, array<array-key, mixed>, ?int, array-key}> $parents */
        $parents = [];
        $keys = array_keys($data);
        $cursor = 0;
        $path = '';
        $plain = [];
        /** @var array<int, true> $ids active SerializableData identities */
        $ids = [];

        while (true) {
            if ($cursor === count($keys)) {
                if ($parents === []) {
                    return $plain;
                }

                $completed = $plain;
                [$data, $keys, $cursor, $path, $plain, $owner, $key] = array_pop($parents);
                self::releaseOwner(ids: $ids, owner: $owner);
                $plain[$key] = $completed;
                continue;
            }

            $key = $keys[$cursor++];
            /** @var mixed $item Psalm reports MixedAssignment for narrowed mixed values (E-077) */
            $item = $data[$key];
            if ($item === null || is_scalar($item)) {
                if (is_float($item) && !is_finite($item) && !$decoded) {
                    throw UnencodableDataException::floatNotFinite(format: $format, path: self::join($path, $key));
                }

                $plain[$key] = $item;
                continue;
            }

            $at = self::join($path, $key);
            $branch = self::branch(value: $item, format: $format, path: $at, ids: $ids);
            if ($branch === null) {
                $plain[$key] = self::nonContainer(value: $item, format: $format, path: $at);
                continue;
            }

            self::assertDepth(format: $format, path: $at, depth: $depth, level: count($parents) + 2);

            // Each unfinished parent owns at most one active object identity.
            [$child, $owner] = $branch;
            $parents[] = [$data, $keys, $cursor, $path, $plain, $owner, $key];
            $data = $child;
            $keys = array_keys($data);
            $cursor = 0;
            $path = $at;
            $plain = [];
        }
    }

    /**
     * Returns the path of the first string or key that is not valid UTF-8,
     * or null when every one is. Refuses a reference cycle or nesting past
     * the configured depth (root at level one), even when called directly.
     * @param array<array-key, mixed> $data
     */
    public static function firstInvalidUtf8(array $data, string $path = '', int $depth = 512): ?string
    {
        self::assertDepth(format: 'json', path: $path, depth: $depth, level: 1);
        /** @var list<array{array<array-key, mixed>, list<array-key>, int, string, ?string}> $parents */
        $parents = [];
        $references = new ActiveArrayReferences();
        $keys = array_keys($data);
        $cursor = 0;

        while (true) {
            if ($cursor === count($keys)) {
                if ($parents === []) {
                    return null;
                }

                [$data, $keys, $cursor, $path, $owner] = array_pop($parents);
                $references->release($owner);

                continue;
            }

            $key = $keys[$cursor++];
            $at = self::join($path, $key);
            if (self::invalidText($key) || self::invalidText($data[$key])) {
                return $at;
            }

            if (is_array($data[$key])) {
                self::assertDepth(format: 'json', path: $at, depth: $depth, level: count($parents) + 2);
                $owner = $references->claim(data: $data, key: $key, path: $at, format: 'json');
                $parents[] = [$data, $keys, $cursor, $path, $owner];
                $data = $data[$key];
                $keys = array_keys($data);
                $cursor = 0;
                $path = $at;
            }
        }
    }

    private static function invalidText(mixed $value): bool
    {
        return is_string($value) && !mb_check_encoding($value, 'UTF-8');
    }

    public static function join(string $path, int|string $key): string
    {
        return $path === '' ? (string) $key : $path . '.' . $key;
    }

    /**
     * @param array<int, true> $ids active SerializableData object identities
     * @return array{array<array-key, mixed>, ?int}|null
     */
    private static function branch(mixed $value, string $format, string $path, array &$ids): ?array
    {
        if (is_array($value)) {
            return [$value, null];
        }

        if ($value instanceof BackedEnum || !$value instanceof SerializableData) {
            return null;
        }

        $id = spl_object_id($value);
        if (isset($ids[$id])) {
            throw UnencodableDataException::referenceCycle(format: $format, path: $path);
        }

        $ids[$id] = true;

        return [get_object_vars($value), $id];
    }

    /** @param array<int, true> $ids */
    private static function releaseOwner(array &$ids, ?int $owner): void
    {
        if ($owner !== null) {
            unset($ids[$owner]);
        }
    }

    private static function assertDepth(string $format, string $path, int $depth, int $level): void
    {
        if ($level > $depth) {
            throw UnencodableDataException::nestsTooDeep(format: $format, path: $path, depth: $depth);
        }
    }

    private static function nonContainer(mixed $value, string $format, string $path): int|string
    {
        return match (true) {
            $value instanceof BackedEnum => $value->value,
            $value instanceof UnitEnum => throw UnencodableDataException::enumCaseWithoutValue(format: $format, path: $path, enum: $value::class),
            is_object($value) => throw UnencodableDataException::objectNotPlain(format: $format, path: $path, class: $value::class),
            default => throw UnencodableDataException::typeNotEncodable(format: $format, path: $path, givenType: get_debug_type($value)),
        };
    }
}
