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
        /** @var mixed $item */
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
            throw UnencodableDataException::cannotHold(format: $walk[0], path: $path, what: "nesting deeper than the depth limit ({$walk[1]})");
        }

        $plain = [];

        /** @var mixed $item */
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
            throw UnencodableDataException::cannotHold(format: $walk[0], path: $path, what: 'a float that is not finite');
        }

        return match (true) {
            $value === null, is_scalar($value) => $value,
            is_array($value) => self::items(items: $value, walk: $walk, path: $path, level: $level + 1),
            $value instanceof BackedEnum => $value->value,
            $value instanceof SerializableData => self::serializable(object: $value, walk: $walk, path: $path, level: $level),
            default => throw UnencodableDataException::cannotHold(format: $walk[0], path: $path, what: self::describe($value)),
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
            throw UnencodableDataException::cannotHold(format: $walk[0], path: $path, what: 'a reference cycle');
        }

        return self::items(items: get_object_vars($object), walk: [$walk[0], $walk[1], [...$walk[2], $id]], path: $path, level: $level + 1);
    }

    private static function describe(mixed $value): string
    {
        return match (true) {
            $value instanceof UnitEnum => 'the case ' . $value::class . '::' . $value->name . ', which has no value',
            is_object($value) => 'an object of class ' . $value::class . ' (convert it to an array or implement SerializableData)',
            default => 'a ' . get_debug_type($value),
        };
    }
}
