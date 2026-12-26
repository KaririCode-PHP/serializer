<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core;

use JsonException;
use KaririCode\Serializer\Exception\UnencodableDataException;
use KaririCode\Serializer\ValueObject\JsonObject;

// ── Core: CanonicalJson ──────────────────────────────────────────────
// The one text RFC 8785 gives a JSON value.
// ─────────────────────────────────────────────────────────────────────

/**
 * Writes a JSON value the one way RFC 8785 allows, so a digest or a
 * signature of it can be computed again by any other implementation:
 * names sorted by their UTF-16 units, no white space, the shortest
 * escapes, numbers as ECMAScript writes them. A JsonObject and a map are
 * written as an object, a list and an empty array as an array. What has
 * no such text is refused with the path to it: an integer whose digits a
 * double does not keep, since RFC 8785 makes every number a double, INF
 * and NAN, text that is not UTF-8, and any object other than JsonObject.
 *
 * Preconditions: $depth, from 1 to 2147483647, counts objects and
 * arrays, the root being level 1; pass what StrictJsonReader returned to
 * keep {} apart from [].
 *
 * Thread-safety: stateless.
 *
 * Side effects: none; throws UnencodableDataException.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Core\CanonicalJson;
 * use KaririCode\Serializer\ValueObject\JsonObject;
 * assert(CanonicalJson::of(['b' => 1.0, 'a' => new JsonObject()]) === '{"a":{},"b":1}');
 * ```
 *
 * References: RFC 8785 §3.2 and appendix D; RFC 7493 §2.2; ADR-010;
 * SPEC-002 §5.
 *
 * @api
 */
final class CanonicalJson
{
    /** How the failures name this text; the engine has no format under this name (ADR-010). */
    private const string FORMAT = 'canonical_json';

    /**
     * @param JsonObject|array<array-key, mixed>|string|int|float|bool|null $value
     * @param int<1, 2147483647>                                            $depth
     */
    public static function of(JsonObject|array|string|int|float|bool|null $value, int $depth = 512): string
    {
        /** @var list<array{array<array-key, mixed>, list<array-key>, int, string, bool}> $frames */
        $frames = [];
        $written = self::append(value: $value, depth: $depth, path: '', frames: $frames);

        // Visit one child at a time in canonical order. Unfinished containers
        // retain the original path and next key without recursive call frames.
        while ($frames !== []) {
            [$members, $names, $cursor, $path, $object] = array_pop($frames);
            if ($cursor === count($names)) {
                $written .= $object ? '}' : ']';
                continue;
            }

            $name = $names[$cursor];
            $frames[] = [$members, $names, $cursor + 1, $path, $object];
            $at = PlainData::join($path, $name);
            if ($cursor !== 0) {
                $written .= ',';
            }
            if ($object) {
                $written .= self::text((string) $name, $at) . ':';
            }

            $written .= self::append(value: $members[$name], depth: $depth, path: $at, frames: $frames);
        }

        return $written;
    }

    /**
     * @param list<array{array<array-key, mixed>, list<array-key>, int, string, bool}> $frames
     */
    private static function append(mixed $value, int $depth, string $path, array &$frames): string
    {
        if ($value instanceof JsonObject) {
            $members = $value->members;
            $object = true;
        } elseif (is_array($value)) {
            $members = $value;
            $object = !array_is_list($value);
        } else {
            return self::scalar($value, $path);
        }

        if (count($frames) >= $depth) {
            throw UnencodableDataException::nestsTooDeep(format: self::FORMAT, path: $path, depth: $depth);
        }

        $frames[] = [$members, $object ? self::sortedNames($members) : array_keys($members), 0, $path, $object];

        return $object ? '{' : '[';
    }

    private static function scalar(mixed $value, string $path): string
    {
        return match (true) {
            is_string($value) => self::text($value, $path),
            is_int($value) => self::integer($value, $path),
            is_float($value) => is_finite($value) ? CanonicalNumber::of($value) : throw UnencodableDataException::floatNotFinite(format: self::FORMAT, path: $path),
            is_bool($value) => $value ? 'true' : 'false',
            $value === null => 'null',
            default => throw UnencodableDataException::typeNotEncodable(format: self::FORMAT, path: $path, givenType: get_debug_type($value)),
        };
    }

    /**
     * The names in the order of their UTF-16 units, which differs from the
     * order of their UTF-8 bytes past U+FFFF (RFC 8785 §3.2.3).
     *
     * @param array<array-key, mixed> $members
     *
     * @return list<array-key>
     */
    private static function sortedNames(array $members): array
    {
        $units = [];

        foreach (array_keys($members) as $name) {
            $units[$name] = mb_convert_encoding(string: (string) $name, to_encoding: 'UTF-16BE', from_encoding: 'UTF-8');
        }

        asort($units, SORT_STRING);

        return array_keys($units);
    }

    private static function text(string $text, string $path): string
    {
        try {
            return json_encode($text, JSON_THROW_ON_ERROR | JSON_UNESCAPED_LINE_TERMINATORS | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } catch (JsonException $error) {
            throw UnencodableDataException::jsonNotUtf8(format: self::FORMAT, path: $path, previous: $error);
        }
    }

    /**
     * Writes the integer when a double has the same digits, which is always so
     * up to 2^53. Past it, 9007199254740993 would become 9007199254740992 in a
     * reader that keeps doubles, and two integers would share one text.
     */
    private static function integer(int $integer, string $path): string
    {
        $text = (string) $integer;

        return CanonicalNumber::keeps($text)
            ? $text
            : throw UnencodableDataException::canonicalIntegerInexact(format: self::FORMAT, path: $path);
    }
}
