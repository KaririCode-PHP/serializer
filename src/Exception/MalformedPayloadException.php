<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Exception;

use KaririCode\Serializer\ValueObject\MalformedPayloadDetails;
use KaririCode\Exception\ProtocolException as ProtocolBase;
use Throwable;

// ── Exception: MalformedPayloadException ─────────────────────────────
// A payload breaks the grammar of its format (code 3522).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports a payload that cannot be read as its format: JSON with a
 * syntax error or a root that is not an object or an array, JSON read
 * strictly that repeats a name or holds a number PHP would change, XML
 * that is not well-formed or declares a document type, CSV with an
 * unterminated field, a repeated header name or a record of another
 * width, a query string key nested too deeply. The message names the
 * rule and, where known, the line, record or byte; it never quotes the
 * payload.
 *
 * Preconditions: built only through the named constructor.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Exception\MalformedPayloadException;
 * use KaririCode\Serializer\Exception\SerializerCode;
 * $exception = MalformedPayloadException::csvRecordWidthDiffers('csv', 3, 4, 3);
 * assert($exception->errorCode === SerializerCode::MalformedPayload);
 * ```
 *
 * References: ADR-004; ADR-005; ADR-008; ADR-010; SPEC-002.
 *
 * @api
 */
final class MalformedPayloadException extends ProtocolBase implements SerializerException
{
    /** The format of the payload. */
    public readonly string $format;

    /** The CSV record (counting from 1, the header included where there is one) where the payload breaks. */
    public readonly ?int $record;

    /** The number of fields of that record. */
    public readonly ?int $fields;

    /** The number of fields of the header. */
    public readonly ?int $headerFields;

    /** The XML line where the payload breaks. */
    public readonly ?int $payloadLine;

    /** The nesting limit a query-string name goes past. */
    public readonly ?int $depth;

    /** The byte of the JSON text, counting from 0, where the name or the number starts. */
    public readonly ?int $offset;

    private function __construct(string $message, MalformedPayloadDetails $details, ?Throwable $previous = null)
    {
        parent::__construct(errorCode: SerializerCode::MalformedPayload, message: $message, previous: $previous);
        $this->format = $details->format;
        $this->record = $details->record;
        $this->fields = $details->fields;
        $this->headerFields = $details->headerFields;
        $this->payloadLine = $details->payloadLine;
        $this->depth = $details->depth;
        $this->offset = $details->offset;
    }

    public static function queryNestsTooDeep(string $format, int $depth): self
    {
        return new self(
            message: 'The ' . self::quote($format) . " payload is malformed: a name nests deeper than the depth limit ({$depth}).",
            details: new MalformedPayloadDetails(format: $format, depth: $depth),
        );
    }

    public static function queryAppendsPastTheLastKey(string $format): self
    {
        return new self(
            message: 'The ' . self::quote($format) . ' payload is malformed: a name appends past the largest integer key.',
            details: new MalformedPayloadDetails(format: $format),
        );
    }

    public static function csvEnclosureNeverClosed(string $format, int $record): self
    {
        return new self(
            message: 'The ' . self::quote($format) . " payload is malformed: in record {$record}, an enclosure is never closed.",
            details: new MalformedPayloadDetails(format: $format, record: $record),
        );
    }

    public static function csvEnclosureFollowedByText(string $format, int $record): self
    {
        return new self(
            message: 'The ' . self::quote($format) . " payload is malformed: in record {$record}, a closing enclosure is followed by a character other than a separator or a line break.",
            details: new MalformedPayloadDetails(format: $format, record: $record),
        );
    }

    public static function csvHeaderRepeatsAName(string $format): self
    {
        return new self(
            message: 'The ' . self::quote($format) . ' payload is malformed: the header repeats a name.',
            details: new MalformedPayloadDetails(format: $format),
        );
    }

    public static function csvRecordWidthDiffers(string $format, int $record, int $fields, int $headerFields): self
    {
        return new self(
            message: 'The ' . self::quote($format) . " payload is malformed: record {$record} has {$fields} fields, the header {$headerFields}.",
            details: new MalformedPayloadDetails(format: $format, record: $record, fields: $fields, headerFields: $headerFields),
        );
    }

    public static function xmlDeclaresADocumentType(string $format): self
    {
        return new self(
            message: 'The ' . self::quote($format) . ' payload is malformed: it declares a document type, which is refused.',
            details: new MalformedPayloadDetails(format: $format),
        );
    }

    public static function payloadEmpty(string $format): self
    {
        return new self(
            message: 'The ' . self::quote($format) . ' payload is malformed: it is empty.',
            details: new MalformedPayloadDetails(format: $format),
        );
    }

    public static function xmlNotWellFormed(string $format, int $line): self
    {
        return new self(
            message: 'The ' . self::quote($format) . " payload is malformed: it is not well-formed (line {$line}).",
            details: new MalformedPayloadDetails(format: $format, payloadLine: $line),
        );
    }

    public static function jsonNotParsable(string $format, ?Throwable $previous = null): self
    {
        return new self(
            message: 'The ' . self::quote($format) . ' payload is malformed: it is not valid JSON (the previous exception says why).',
            details: new MalformedPayloadDetails(format: $format),
            previous: $previous,
        );
    }

    public static function jsonRepeatsAName(string $format, int $offset): self
    {
        return new self(
            message: 'The ' . self::quote($format) . " payload is malformed: an object repeats a name (at byte {$offset}).",
            details: new MalformedPayloadDetails(format: $format, offset: $offset),
        );
    }

    public static function jsonInputLimitExceeded(string $format): self
    {
        return new self(
            message: 'The ' . self::quote($format) . ' payload exceeds the input byte limit.',
            details: new MalformedPayloadDetails(format: $format),
        );
    }

    public static function jsonObservationBudgetExceeded(string $format): self
    {
        return new self(
            message: 'The ' . self::quote($format) . ' payload exceeds the numerical observation work limit.',
            details: new MalformedPayloadDetails(format: $format),
        );
    }

    public static function jsonNumberWouldChange(string $format, int $offset): self
    {
        return new self(
            message: 'The ' . self::quote($format) . " payload is malformed: a number would change when PHP reads it (at byte {$offset}).",
            details: new MalformedPayloadDetails(format: $format, offset: $offset),
        );
    }

    public static function jsonRootNotAContainer(string $format): self
    {
        return new self(
            message: 'The ' . self::quote($format) . ' payload is malformed: the root is not an object or an array.',
            details: new MalformedPayloadDetails(format: $format),
        );
    }
}
