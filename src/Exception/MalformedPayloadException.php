<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Exception;

use KaririCode\Exception\ErrorCode;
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
    public private(set) string $format = '';

    /** The CSV record (counting from 1, the header included where there is one) where the payload breaks. */
    public private(set) ?int $record = null;

    /** The number of fields of that record. */
    public private(set) ?int $fields = null;

    /** The number of fields of the header. */
    public private(set) ?int $headerFields = null;

    /** The XML line where the payload breaks. */
    public private(set) ?int $payloadLine = null;

    /** The nesting limit a query-string name goes past. */
    public private(set) ?int $depth = null;

    /** The byte of the JSON text, counting from 0, where the name or the number starts. */
    public private(set) ?int $offset = null;

    /**
     * @deprecated 3.1.0 Private in 4.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-009).
     */
    public function __construct(ErrorCode $errorCode, string $message, ?Throwable $previous = null)
    {
        parent::__construct(errorCode: $errorCode, message: $message, previous: $previous);
    }


    public static function queryNestsTooDeep(string $format, int $depth): self
    {
        $malformed = new self(errorCode: SerializerCode::MalformedPayload, message: 'The ' . self::quote($format) . " payload is malformed: a name nests deeper than the depth limit ({$depth}).");
        $malformed->format = $format;
        $malformed->depth = $depth;

        return $malformed;
    }

    public static function queryAppendsPastTheLastKey(string $format): self
    {
        $malformed = new self(errorCode: SerializerCode::MalformedPayload, message: 'The ' . self::quote($format) . ' payload is malformed: a name appends past the largest integer key.');
        $malformed->format = $format;

        return $malformed;
    }

    public static function csvEnclosureNeverClosed(string $format, int $record): self
    {
        $malformed = new self(errorCode: SerializerCode::MalformedPayload, message: 'The ' . self::quote($format) . " payload is malformed: in record {$record}, an enclosure is never closed.");
        $malformed->format = $format;
        $malformed->record = $record;

        return $malformed;
    }

    public static function csvEnclosureFollowedByText(string $format, int $record): self
    {
        $malformed = new self(errorCode: SerializerCode::MalformedPayload, message: 'The ' . self::quote($format) . " payload is malformed: in record {$record}, a closing enclosure is followed by a character other than a separator or a line break.");
        $malformed->format = $format;
        $malformed->record = $record;

        return $malformed;
    }

    public static function csvHeaderRepeatsAName(string $format): self
    {
        $malformed = new self(errorCode: SerializerCode::MalformedPayload, message: 'The ' . self::quote($format) . ' payload is malformed: the header repeats a name.');
        $malformed->format = $format;

        return $malformed;
    }

    public static function csvRecordWidthDiffers(string $format, int $record, int $fields, int $headerFields): self
    {
        $malformed = new self(errorCode: SerializerCode::MalformedPayload, message: 'The ' . self::quote($format) . " payload is malformed: record {$record} has {$fields} fields, the header {$headerFields}.");
        $malformed->format = $format;
        $malformed->record = $record;
        $malformed->fields = $fields;
        $malformed->headerFields = $headerFields;

        return $malformed;
    }

    public static function xmlDeclaresADocumentType(string $format): self
    {
        $malformed = new self(errorCode: SerializerCode::MalformedPayload, message: 'The ' . self::quote($format) . ' payload is malformed: it declares a document type, which is refused.');
        $malformed->format = $format;

        return $malformed;
    }

    public static function payloadEmpty(string $format): self
    {
        $malformed = new self(errorCode: SerializerCode::MalformedPayload, message: 'The ' . self::quote($format) . ' payload is malformed: it is empty.');
        $malformed->format = $format;

        return $malformed;
    }

    public static function xmlNotWellFormed(string $format, int $line): self
    {
        $malformed = new self(errorCode: SerializerCode::MalformedPayload, message: 'The ' . self::quote($format) . " payload is malformed: it is not well-formed (line {$line}).");
        $malformed->format = $format;
        $malformed->payloadLine = $line;

        return $malformed;
    }

    public static function jsonNotParsable(string $format, ?Throwable $previous = null): self
    {
        $malformed = new self(errorCode: SerializerCode::MalformedPayload, message: 'The ' . self::quote($format) . ' payload is malformed: it is not valid JSON (the previous exception says why).', previous: $previous);
        $malformed->format = $format;

        return $malformed;
    }

    public static function jsonRepeatsAName(string $format, int $offset): self
    {
        $malformed = new self(errorCode: SerializerCode::MalformedPayload, message: 'The ' . self::quote($format) . " payload is malformed: an object repeats a name (at byte {$offset}).");
        $malformed->format = $format;
        $malformed->offset = $offset;

        return $malformed;
    }

    public static function jsonInputLimitExceeded(string $format): self
    {
        $malformed = new self(errorCode: SerializerCode::MalformedPayload, message: 'The ' . self::quote($format) . ' payload exceeds the input byte limit.');
        $malformed->format = $format;

        return $malformed;
    }

    public static function jsonObservationBudgetExceeded(string $format): self
    {
        $malformed = new self(errorCode: SerializerCode::MalformedPayload, message: 'The ' . self::quote($format) . ' payload exceeds the numerical observation work limit.');
        $malformed->format = $format;

        return $malformed;
    }

    public static function jsonNumberWouldChange(string $format, int $offset): self
    {
        $malformed = new self(errorCode: SerializerCode::MalformedPayload, message: 'The ' . self::quote($format) . " payload is malformed: a number would change when PHP reads it (at byte {$offset}).");
        $malformed->format = $format;
        $malformed->offset = $offset;

        return $malformed;
    }

    public static function jsonRootNotAContainer(string $format): self
    {
        $malformed = new self(errorCode: SerializerCode::MalformedPayload, message: 'The ' . self::quote($format) . ' payload is malformed: the root is not an object or an array.');
        $malformed->format = $format;

        return $malformed;
    }

    /**
     * @deprecated 3.1.0 Removed in 4.0.0: use the named constructor of the rule, such as payloadEmpty(); a reason from a parser goes in the previous exception (E-047) (Specification 4.8.1 §8.4; ADR-009).
     */
    public static function because(string $format, string $reason, ?Throwable $previous = null): self
    {
        $malformed = new self(errorCode: SerializerCode::MalformedPayload, message: 'The ' . self::quote($format) . " payload is malformed: {$reason}.", previous: $previous);
        $malformed->format = $format;

        return $malformed;
    }
}
