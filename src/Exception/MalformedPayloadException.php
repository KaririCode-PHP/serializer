<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Exception;

use KaririCode\Exception\ProtocolException as ProtocolBase;
use Throwable;

// ── Exception: MalformedPayloadException ─────────────────────────────
// A payload breaks the grammar of its format (code 3522).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports a payload that cannot be read as its format: JSON with a
 * syntax error or a root that is not an object or an array, XML that is
 * not well-formed or declares a document type, CSV with an unterminated
 * field, a repeated header name or a record of another width, a query
 * string key nested too deeply. The message names the rule and, where
 * known, the line or record; it never quotes the payload.
 *
 * Preconditions: built only through the named constructor.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     throw MalformedPayloadException::because(format: 'csv', reason: 'record 3 has 4 fields, the header 3');
 *
 * References: ADR-004; ADR-005; ADR-008; SPEC-002.
 *
 * @api
 */
final class MalformedPayloadException extends ProtocolBase implements SerializerException
{
    public static function because(string $format, string $reason, ?Throwable $previous = null): self
    {
        return new self(errorCode: SerializerCode::MalformedPayload, message: 'The ' . self::quote($format) . " payload is malformed: {$reason}.", previous: $previous);
    }
}
