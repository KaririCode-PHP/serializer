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
        /** @var list<array{array<array-key, mixed>, list<array-key>, int, array<array-key, mixed>, ?int, array-key}> $parents */
        $parents = [];
        self::assertLevel(format: $format, parents: $parents, key: null, depth: $depth);

        $keys = array_keys($data);
        $cursor = 0;
        $plain = [];
        /** @var array<int, true> $ids active SerializableData identities */
        $ids = [];

        while (true) {
            if ($cursor === count($keys)) {
                if ($parents === []) {
                    return $plain;
                }

                $completed = $plain;
                [$data, $keys, $cursor, $plain, $owner, $key] = array_pop($parents);
                self::releaseOwner(ids: $ids, owner: $owner);
                $plain[$key] = $completed;
                continue;
            }

            $key = $keys[$cursor++];
            /** @var mixed $item Psalm reports MixedAssignment for narrowed mixed values (E-077) */
            $item = $data[$key];
            if (is_float($item)) {
                self::checkFloat(value: $item, decoded: $decoded, format: $format, place: [$parents, $key]);
            }

            if ($item === null || is_scalar($item)) {
                $plain[$key] = $item;
                continue;
            }

            // No variable keeps the parents beside $parents: the next frame would then copy every one of them.
            $branch = is_array($item) ? [$item, null] : self::objectBranch(value: $item, format: $format, place: [$parents, $key], ids: $ids);
            if ($branch === null) {
                $plain[$key] = self::nonContainer(value: $item, format: $format, place: [$parents, $key]);
                continue;
            }

            self::assertLevel(format: $format, parents: $parents, key: $key, depth: $depth);

            // Each unfinished parent owns at most one active object identity.
            [$child, $owner] = $branch;
            $parents[] = [$data, $keys, $cursor, $plain, $owner, $key];
            $data = $child;
            $keys = array_keys($data);
            $cursor = 0;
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
        $at = new KeyPath($path);
        self::assertDepth(format: 'json', place: [new KeyPath(), $path], depth: $depth, level: 1);
        /** @var list<array{array<array-key, mixed>, list<array-key>, int, ?string}> $parents */
        $parents = [];
        $references = new ActiveArrayReferences();
        $keys = array_keys($data);
        $cursor = 0;

        while (true) {
            if ($cursor === count($keys)) {
                if ($parents === []) {
                    return null;
                }

                [$data, $keys, $cursor, $owner] = array_pop($parents);
                $references->release($owner);
                $at->leave();

                continue;
            }

            $key = $keys[$cursor++];
            if (self::invalidText($key) || self::invalidText($data[$key])) {
                return $at->to($key);
            }

            if (is_array($data[$key])) {
                self::assertDepth(format: 'json', place: [$at, $key], depth: $depth, level: count($parents) + 2);
                $owner = $references->claim(data: $data, key: $key, path: $at, format: 'json');
                $parents[] = [$data, $keys, $cursor, $owner];
                $data = $data[$key];
                $keys = array_keys($data);
                $cursor = 0;
                $at->enter($key);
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
     * The path of a value, from the keys of the unfinished parents and its own.
     *
     * @param array{list<array{array<array-key, mixed>, list<array-key>, int, array<array-key, mixed>, ?int, array-key}>, array-key} $place
     */
    private static function path(array $place): string
    {
        $path = '';
        foreach ($place[0] as $parent) {
            $path = self::join($path, $parent[5]);
        }

        return self::join($path, $place[1]);
    }

    /**
     * @param array{list<array{array<array-key, mixed>, list<array-key>, int, array<array-key, mixed>, ?int, array-key}>, array-key} $place the unfinished parents and the key of the value
     * @param array<int, true> $ids active SerializableData object identities
     * @return array{array<array-key, mixed>, ?int}|null
     */
    private static function objectBranch(mixed $value, string $format, array $place, array &$ids): ?array
    {
        if ($value instanceof BackedEnum || !$value instanceof SerializableData) {
            return null;
        }

        $id = spl_object_id($value);
        if (isset($ids[$id])) {
            throw UnencodableDataException::referenceCycle(format: $format, path: self::path($place));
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

    /** @param array{list<array{array<array-key, mixed>, list<array-key>, int, array<array-key, mixed>, ?int, array-key}>, array-key} $place the unfinished parents and the key of the value */
    private static function checkFloat(float $value, bool $decoded, string $format, array $place): void
    {
        if (!$decoded && !is_finite($value)) {
            throw UnencodableDataException::floatNotFinite(format: $format, path: self::path($place));
        }
    }

    /** @param list<array{array<array-key, mixed>, list<array-key>, int, array<array-key, mixed>, ?int, array-key}> $parents */
    private static function assertLevel(string $format, array $parents, int|string|null $key, int $depth): void
    {
        if (count($parents) + ($key === null ? 1 : 2) > $depth) {
            throw UnencodableDataException::nestsTooDeep(format: $format, path: self::path([$parents, $key ?? '']), depth: $depth);
        }
    }

    /** @param array{KeyPath, array-key} $place the path of the container and the key in it */
    private static function assertDepth(string $format, array $place, int $depth, int $level): void
    {
        if ($level > $depth) {
            throw UnencodableDataException::nestsTooDeep(format: $format, path: $place[0]->to($place[1]), depth: $depth);
        }
    }

    /** @param array{list<array{array<array-key, mixed>, list<array-key>, int, array<array-key, mixed>, ?int, array-key}>, array-key} $place the unfinished parents and the key of the value */
    private static function nonContainer(mixed $value, string $format, array $place): int|string
    {
        return match (true) {
            $value instanceof BackedEnum => $value->value,
            $value instanceof UnitEnum => throw UnencodableDataException::enumCaseWithoutValue(format: $format, path: self::path($place), enum: $value::class),
            is_object($value) => throw UnencodableDataException::objectNotPlain(format: $format, path: self::path($place), class: $value::class),
            default => throw UnencodableDataException::typeNotEncodable(format: $format, path: self::path($place), givenType: get_debug_type($value)),
        };
    }
}
