<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core\Encoder;

use KaririCode\Serializer\Contract\Encoder;
use KaririCode\Serializer\Contract\SerializationContext;
use KaririCode\Serializer\Core\PlainData;
use KaririCode\Serializer\Core\QueryStringParser;
use KaririCode\Serializer\Core\ScalarText;
use KaririCode\Serializer\Exception\UnencodableDataException;

// ── Encoder: QueryStringEncoder ──────────────────────────────────────
// application/x-www-form-urlencoded, nested the way PHP reads it.
// ─────────────────────────────────────────────────────────────────────

/**
 * Writes plain data as a query string, nesting with brackets
 * ("tags%5B0%5D=a") and percent-encoding per RFC 3986, and reads query
 * strings back with QueryStringParser. Scalars are written as the other
 * text formats write them (null as an empty value, booleans as true and
 * false), and nothing is dropped: http_build_query() would leave out
 * null values and empty arrays, so an empty nested array is refused, as
 * is a key that is empty or holds a bracket, which would read back as
 * nesting. Every value reads back as a string.
 *
 * Preconditions: 'depth' (512 unless set) bounds the nesting of names on
 * reading.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Core\Encoder\QueryStringEncoder;
 * use KaririCode\Serializer\Core\FormatContext;
 * $encoder = new QueryStringEncoder();
 * $context = new FormatContext('query_string');
 * assert($encoder->encode(['q' => 'a b', 'page' => 2], $context) === 'q=a%20b&page=2');
 * ```
 *
 * References: RFC 3986 §2.1; WHATWG URL Standard; ADR-008; SPEC-002 §4.
 *
 * @api
 */
final readonly class QueryStringEncoder implements Encoder
{
    #[\Override]
    public function format(): string
    {
        return 'query_string';
    }

    #[\Override]
    public function encode(array $data, SerializationContext $context): string
    {
        return implode('&', self::pairs(data: $data, name: '', path: '', format: $context->format));
    }

    #[\Override]
    public function decode(string $payload, SerializationContext $context): array
    {
        return QueryStringParser::parse(query: $payload, depth: $context->intParameter(name: 'depth', default: 512, minimum: 1, maximum: 2_147_483_647), format: $context->format);
    }

    /**
     * @param array<array-key, mixed> $data
     *
     * @return list<string>
     */
    private static function pairs(array $data, string $name, string $path, string $format): array
    {
        $pairs = [];

        /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($data as $key => $value) {
            $at = PlainData::join($path, $key);

            if (is_string($key) && ($key === '' || strpbrk($key, '[]') !== false)) {
                throw UnencodableDataException::queryKeyAmbiguous(format: $format, path: $at);
            }

            $full = $name === '' ? rawurlencode((string) $key) : $name . '%5B' . rawurlencode((string) $key) . '%5D';
            array_push($pairs, ...self::pair(name: $full, value: $value, path: $at, format: $format));
        }

        return $pairs;
    }

    /**
     * @return list<string>
     */
    private static function pair(string $name, mixed $value, string $path, string $format): array
    {
        if (!is_array($value)) {
            /** @var bool|int|float|string|null $value plain data that is not an array is a scalar or null, which the analysers cannot tell from a mixed parameter (E-077) */
            return [$name . '=' . rawurlencode(ScalarText::of($value))];
        }

        return $value !== []
            ? self::pairs(data: $value, name: $name, path: $path, format: $format)
            : throw UnencodableDataException::queryEmptyArray(format: $format, path: $path);
    }
}
