<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core;

use KaririCode\Serializer\Exception\MalformedPayloadException;

// ── Core: QueryStringParser ──────────────────────────────────────────
// Reads a query string into nested arrays without parse_str()'s losses.
// ─────────────────────────────────────────────────────────────────────

/**
 * Splits a query string at '&', each pair at its first '=', decodes
 * both sides as application/x-www-form-urlencoded ('+' is a space), and
 * reads bracketed names as nesting the way PHP does ("a[b][]=1"). Unlike
 * parse_str(), it keeps dots and spaces in names instead of turning them
 * into underscores, drops no pair past max_input_vars, keeps a name with
 * unbalanced brackets as it is, and refuses a name nested deeper than
 * the limit instead of discarding it. A repeated name keeps the last
 * value, as in PHP.
 *
 * Preconditions: the query is the part after '?', without it.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Core\QueryStringParser;
 * assert(QueryStringParser::parse('user.name=Ana+Lima&tags[]=a&tags[]=b', 512, 'query_string')
 *     === ['user.name' => 'Ana Lima', 'tags' => ['a', 'b']]);
 * ```
 *
 * References: WHATWG URL Standard, application/x-www-form-urlencoded; ADR-008; SPEC-002 §4.
 *
 * @api
 */
final class QueryStringParser
{
    /**
     * @return array<array-key, mixed>
     */
    public static function parse(string $query, int $depth, string $format): array
    {
        $data = [];

        foreach (explode('&', $query) as $pair) {
            if ($pair === '') {
                continue;
            }

            $parts = explode(separator: '=', string: $pair, limit: 2);
            $path = self::path(name: urldecode($parts[0]), depth: $depth, format: $format);
            self::place(data: $data, path: $path, value: urldecode($parts[1] ?? ''), format: $format);
        }

        return $data;
    }

    /**
     * @return non-empty-list<string> the name, and one segment per bracket pair after it
     */
    private static function path(string $name, int $depth, string $format): array
    {
        $open = (int) strpos($name, '[');

        if ($open === 0 || !str_ends_with($name, ']')) {
            return [$name];
        }

        $inside = substr(string: $name, offset: $open + 1, length: -1);

        // A bracket left after the ones between two segments is unbalanced.
        if (strpbrk(str_replace(search: '][', replace: '', subject: $inside), '[]') !== false) {
            return [$name];
        }

        // The name is the first level, each bracket pair one more.
        return substr_count($inside, '][') + 1 < $depth
            ? [substr(string: $name, offset: 0, length: $open), ...explode('][', $inside)]
            : throw MalformedPayloadException::queryNestsTooDeep(format: $format, depth: $depth);
    }

    /**
     * Places the value under the segments inside what the name already
     * holds: an empty segment appends, a value in the way is replaced.
     * Each array on the way leaves its parent before it changes and goes
     * back afterwards. With a second owner PHP would copy it for each pair,
     * which costs the square of the number of pairs; a reference would
     * avoid that as well, but it would stay in the result.
     *
     * @param array<array-key, mixed> $data
     * @param non-empty-list<string>  $path
     */
    private static function place(array &$data, array $path, string $value, string $format): void
    {
        $key = array_shift($path);
        $place = $data;
        $data = [];
        /** @var list<array{array<array-key, mixed>, array-key}> $parents */
        $parents = [];

        foreach ($path as $segment) {
            /** @var mixed $child Psalm reports MixedAssignment for mixed values (E-077) */
            $child = $place[$key] ?? null;
            $place[$key] = null;
            $parents[] = [$place, $key];
            $place = is_array($child) ? $child : [];
            $child = null;
            $key = $segment;

            if ($segment === '') {
                self::assertAppendAllowed(array: $place, format: $format);
                $place[] = null;
                $key = array_key_last($place);
            }
        }

        $place[$key] = $value;

        while ($parents !== []) {
            [$parent, $key] = array_pop($parents);
            $parent[$key] = $place;
            $place = $parent;
        }

        $data = $place;
    }

    /** @param array<array-key, mixed> $array */
    private static function assertAppendAllowed(array $array, string $format): void
    {
        if (array_key_exists(PHP_INT_MAX, $array)) {
            throw MalformedPayloadException::queryAppendsPastTheLastKey($format);
        }
    }
}
