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
            [$name, $segments] = self::path(name: urldecode($parts[0]), depth: $depth, format: $format);
            $data = array_replace($data, [$name => self::nest(current: $data[$name] ?? null, segments: $segments, value: urldecode($parts[1] ?? ''), format: $format)]);
        }

        return $data;
    }

    /**
     * @return array{string, list<string>} the name, and one segment per bracket pair after it
     */
    private static function path(string $name, int $depth, string $format): array
    {
        if (preg_match(pattern: '/\A([^\[]+)((?:\[[^\[\]]*\])+)\z/', subject: $name, matches: $match) !== 1) {
            return [$name, []];
        }

        preg_match_all(pattern: '/\[([^\[\]]*)\]/', subject: $match[2], matches: $segments);
        $names = $segments[1];

        // The name is the first level, each bracket pair one more.
        return count($names) < $depth
            ? [$match[1], $names]
            : throw MalformedPayloadException::queryNestsTooDeep(format: $format, depth: $depth);
    }

    /**
     * Places the value under the segments inside what the name already
     * holds: an empty segment appends, a value in the way is replaced.
     *
     * @param list<string> $segments
     *
     * @return string|array<array-key, mixed>
     */
    private static function nest(mixed $current, array $segments, string $value, string $format): string|array
    {
        if ($segments === []) {
            return $value;
        }

        $last = array_pop($segments);
        /** @var list<array{array<array-key, mixed>, string}> $parents */
        $parents = [];
        $array = is_array($current) ? $current : [];

        // Descend once, retaining each unfinished parent instead of consuming
        // call frames and copying the remaining path at every level.
        foreach ($segments as $segment) {
            $parents[] = [$array, $segment];
            $array = self::nextBranch(array: $array, segment: $segment, format: $format);
        }

        $segment = $last;
        if ($segment === '') {
            self::assertAppendAllowed(array: $array, format: $format);
        }
        $nested = $value;
        while (true) {
            if ($segment === '') {
                $array[] = $nested;
                $nested = $array;
            } else {
                $nested = array_replace($array, [$segment => $nested]);
            }

            if ($parents === []) {
                return $nested;
            }

            [$array, $segment] = array_pop($parents);
        }
    }

    /** @param array<array-key, mixed> $array */
    private static function assertAppendAllowed(array $array, string $format): void
    {
        if (array_key_exists(PHP_INT_MAX, $array)) {
            throw MalformedPayloadException::queryAppendsPastTheLastKey($format);
        }
    }

    /**
     * @param array<array-key, mixed> $array
     * @return array<array-key, mixed>
     */
    private static function nextBranch(array $array, string $segment, string $format): array
    {
        if ($segment === '') {
            self::assertAppendAllowed(array: $array, format: $format);

            return [];
        }

        return self::arrayBranch($array[$segment] ?? null);
    }

    /** @return array<array-key, mixed> */
    private static function arrayBranch(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }
}
