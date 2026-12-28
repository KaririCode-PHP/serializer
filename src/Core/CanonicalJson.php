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
        if (!is_array($value) && !$value instanceof JsonObject) {
            return self::scalar(value: $value, path: new KeyPath(), key: '');
        }

        return self::drain(depth: $depth, frame: self::frame(value: $value, depth: $depth, place: [new KeyPath(), ''], ancestors: 0));
    }

    /**
     * Keep the active container in locals. Only a descent suspends its
     * frame, and a closing container restores its parent. The saved ancestor
     * count still defines the depth checked by frame().
     *
     * @param array{array<array-key, mixed>, list<array-key>, int, bool, string} $frame
     */
    private static function drain(int $depth, array $frame): string
    {
        [$members, $names, $cursor, $object, $written] = $frame;
        $path = new KeyPath();
        /** @var list<array{array<array-key, mixed>, list<array-key>, int, bool}> $frames */
        $frames = [];
        while (true) {
            if ($cursor === count($names)) {
                $written .= $object ? '}' : ']';
                if ($frames === []) {
                    break;
                }
                [$members, $names, $cursor, $object] = array_pop($frames);
                $path->leave();
                continue;
            }

            $name = $names[$cursor++];
            if ($cursor !== 1) {
                $written .= ',';
            }
            if ($object) {
                $written .= self::text(text: (string) $name, path: $path, key: $name) . ':';
            }
            /** @var mixed $child Psalm reports MixedAssignment for mixed values even when narrowed next (E-077). */
            $child = $members[$name];
            switch (true) {
                case is_array($child):
                case $child instanceof JsonObject:
                    $frames[] = [$members, $names, $cursor, $object];
                    [$members, $names, $cursor, $object, $opening] = self::frame(value: $child, depth: $depth, place: [$path, $name], ancestors: count($frames));
                    $path->enter($name);
                    $written .= $opening;
                    break;
                default:
                    $written .= self::scalar(value: $child, path: $path, key: $name);
            }
        }

        return $written;
    }

    /**
     * @param JsonObject|array<array-key, mixed> $value
     * @param array{KeyPath, array-key}          $place the path of the container and the key in it
     *
     * @return array{array<array-key, mixed>, list<array-key>, int, bool, string}
     */
    private static function frame(JsonObject|array $value, int $depth, array $place, int $ancestors): array
    {
        if ($value instanceof JsonObject) {
            $members = $value->members;
            $object = true;
        } else {
            $members = $value;
            $object = !array_is_list($value);
        }

        if ($ancestors >= $depth) {
            throw UnencodableDataException::nestsTooDeep(format: self::FORMAT, path: $place[0]->to($place[1]), depth: $depth);
        }

        return [$members, $object ? self::sortedNames($members) : array_keys($members), 0, $object, $object ? '{' : '['];
    }

    private static function scalar(mixed $value, KeyPath $path, int|string $key): string
    {
        return match (true) {
            is_string($value) => self::text(text: $value, path: $path, key: $key),
            is_int($value) => self::integer(integer: $value, path: $path, key: $key),
            is_float($value) => is_finite($value) ? CanonicalNumber::of($value) : throw UnencodableDataException::floatNotFinite(format: self::FORMAT, path: $path->to($key)),
            is_bool($value) => $value ? 'true' : 'false',
            $value === null => 'null',
            default => throw UnencodableDataException::typeNotEncodable(format: self::FORMAT, path: $path->to($key), givenType: get_debug_type($value)),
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

    private static function text(string $text, KeyPath $path, int|string $key): string
    {
        try {
            return json_encode($text, JSON_THROW_ON_ERROR | JSON_UNESCAPED_LINE_TERMINATORS | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } catch (JsonException $error) {
            throw UnencodableDataException::jsonNotUtf8(format: self::FORMAT, path: $path->to($key), previous: $error);
        }
    }

    /**
     * Writes the integer when a double has the same digits, which is always so
     * up to 2^53. Past it, 9007199254740993 would become 9007199254740992 in a
     * reader that keeps doubles, and two integers would share one text.
     */
    private static function integer(int $integer, KeyPath $path, int|string $key): string
    {
        $text = (string) $integer;

        return CanonicalNumber::keeps($text)
            ? $text
            : throw UnencodableDataException::canonicalIntegerInexact(format: self::FORMAT, path: $path->to($key));
    }
}
