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
 *     PlainData::of(data: ['status' => Status::Active, 'total' => 9.5], format: 'json', depth: 512);
 *     // ['status' => 'active', 'total' => 9.5]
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
        return self::items(items: $data, walk: [$format, $depth, []], path: '', level: 1);
    }

    /**
     * Returns the path of the first string or key that is not valid UTF-8,
     * or null when every one is.
     *
     * @param array<array-key, mixed> $data
     */
    public static function firstInvalidUtf8(array $data, string $path = ''): ?string
    {
        /** @var mixed $item Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($data as $key => $item) {
            $at = self::join($path, $key);

            if (is_string($key) && !mb_check_encoding($key, 'UTF-8')) {
                return $at;
            }

            $found = match (true) {
                is_string($item) => mb_check_encoding($item, 'UTF-8') ? null : $at,
                is_array($item) => self::firstInvalidUtf8($item, $at),
                default => null,
            };

            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    public static function join(string $path, int|string $key): string
    {
        return $path === '' ? (string) $key : $path . '.' . $key;
    }

    /**
     * @param array<array-key, mixed>          $items
     * @param array{string, int, list<int>}    $walk  format, depth limit, ids of the objects on the path
     *
     * @return array<array-key, mixed>
     */
    private static function items(array $items, array $walk, string $path, int $level): array
    {
        if ($level > $walk[1]) {
            throw UnencodableDataException::nestsTooDeep(format: $walk[0], path: $path, depth: $walk[1]);
        }

        $plain = [];

        /** @var mixed $item Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($items as $key => $item) {
            $plain += [$key => self::value(value: $item, walk: $walk, path: self::join($path, $key), level: $level)];
        }

        return $plain;
    }

    /**
     * @param array{string, int, list<int>} $walk
     */
    private static function value(mixed $value, array $walk, string $path, int $level): mixed
    {
        if (is_float($value) && !is_finite($value)) {
            throw UnencodableDataException::floatNotFinite(format: $walk[0], path: $path);
        }

        return match (true) {
            $value === null, is_scalar($value) => $value,
            is_array($value) => self::items(items: $value, walk: $walk, path: $path, level: $level + 1),
            $value instanceof BackedEnum => $value->value,
            $value instanceof SerializableData => self::serializable(object: $value, walk: $walk, path: $path, level: $level),
            $value instanceof UnitEnum => throw UnencodableDataException::enumCaseWithoutValue(format: $walk[0], path: $path, enum: $value::class),
            is_object($value) => throw UnencodableDataException::objectNotPlain(format: $walk[0], path: $path, class: $value::class),
            default => throw UnencodableDataException::typeNotEncodable(format: $walk[0], path: $path, givenType: get_debug_type($value)),
        };
    }

    /**
     * @param array{string, int, list<int>} $walk
     *
     * @return array<array-key, mixed>
     */
    private static function serializable(SerializableData $object, array $walk, string $path, int $level): array
    {
        $id = spl_object_id($object);

        if (in_array(needle: $id, haystack: $walk[2], strict: true)) {
            throw UnencodableDataException::referenceCycle(format: $walk[0], path: $path);
        }

        return self::items(items: get_object_vars($object), walk: [$walk[0], $walk[1], [...$walk[2], $id]], path: $path, level: $level + 1);
    }

}
