<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core\Encoder;

use JsonException;
use KaririCode\Serializer\Contract\Encoder;
use KaririCode\Serializer\Contract\SerializationContext;
use KaririCode\Serializer\Core\PlainData;
use KaririCode\Serializer\Core\StrictJsonReader;
use KaririCode\Serializer\Exception\InvalidFormatException;
use KaririCode\Serializer\Exception\MalformedPayloadException;
use KaririCode\Serializer\Exception\UnencodableDataException;

// ── Encoder: JsonEncoder ─────────────────────────────────────────────
// JSON per RFC 8259, without partial output or lost digits.
// ─────────────────────────────────────────────────────────────────────

/**
 * Writes plain data as JSON and reads JSON objects and arrays back into
 * arrays. Writing keeps Unicode and slashes unescaped and 1.0 as 1.0 by
 * default; 'pretty' indents. Reading turns integers beyond PHP's range
 * into strings instead of floats, so no digit is lost, and refuses a
 * root that is not an object or an array; with 'strict' it also refuses
 * an object that repeats a name and a number that PHP would change, and
 * reads the rest as it does without it. A string or key that is not
 * UTF-8 is refused with its path under the default writing flags.
 *
 * Preconditions: 'flags' (int) replaces the default flags of the
 * direction (JSON_THROW_ON_ERROR is always added; on writing,
 * JSON_PARTIAL_OUTPUT_ON_ERROR is refused); 'depth' is 1 to 2147483647,
 * 512 unless set.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Core\Encoder\JsonEncoder;
 * use KaririCode\Serializer\Core\FormatContext;
 * $encoder = new JsonEncoder();
 * $context = new FormatContext('json');
 * assert($encoder->encode(['name' => 'José', 'total' => 1.0], $context) === '{"name":"José","total":1.0}');
 * assert($encoder->decode('{"order":12345678901234567890}', $context) === ['order' => '12345678901234567890']);
 * ```
 *
 * References: RFC 8259; ADR-002; ADR-010; SPEC-002 §1.
 *
 * @api
 */
final readonly class JsonEncoder implements Encoder
{
    public const int ENCODE_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION;

    public const int DECODE_FLAGS = JSON_BIGINT_AS_STRING;

    #[\Override]
    public function format(): string
    {
        return 'json';
    }

    #[\Override]
    public function encode(array $data, SerializationContext $context): string
    {
        $flags = $context->intParameter('flags', self::ENCODE_FLAGS);

        if (($flags & JSON_PARTIAL_OUTPUT_ON_ERROR) !== 0) {
            throw InvalidFormatException::jsonFlagsPartialOutput($context->format);
        }

        if ($context->boolParameter('pretty', false)) {
            $flags |= JSON_PRETTY_PRINT;
        }

        try {
            return (string) json_encode(value: $data, flags: $flags | JSON_THROW_ON_ERROR, depth: self::depth($context));
        } catch (JsonException $error) {
            // The engine normally receives checked plain data. Public
            // encoder calls can also fail for reasons other than UTF-8.
            throw match ($error->getCode()) {
                JSON_ERROR_UTF8 => UnencodableDataException::jsonNotUtf8(format: $context->format, path: PlainData::firstInvalidUtf8(data: $data, depth: self::depth($context)) ?? '', previous: $error),
                JSON_ERROR_RECURSION => UnencodableDataException::referenceCycle(format: $context->format, path: '', previous: $error),
                JSON_ERROR_DEPTH => UnencodableDataException::nestsTooDeep(format: $context->format, path: '', depth: self::depth($context), previous: $error),
                default => UnencodableDataException::jsonEncodingFailed(format: $context->format, previous: $error),
            };
        }
    }

    #[\Override]
    public function decode(string $payload, SerializationContext $context): array
    {
        $flags = $context->intParameter('flags', self::DECODE_FLAGS);

        if ($context->boolParameter('strict', false)) {
            StrictJsonReader::read(json: $payload, depth: self::depth($context), format: $context->format);
        }

        try {
            /** @var mixed $data Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
            // json_decode() counts the values inside the deepest array as a
            // level of their own; 'depth' counts arrays, as json_encode() does.
            $data = json_decode(json: $payload, associative: true, depth: min(self::depth($context) + 1, 2_147_483_647), flags: $flags | JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            throw MalformedPayloadException::jsonNotParsable(format: $context->format, previous: $error);
        }

        return is_array($data) ? $data : throw MalformedPayloadException::jsonRootNotAContainer($context->format);
    }

    /**
     * @return int<1, 2147483647>
     */
    private static function depth(SerializationContext $context): int
    {
        /** @var int<1, 2147483647> */
        return $context->intParameter(name: 'depth', default: 512, minimum: 1, maximum: 2_147_483_647);
    }
}
