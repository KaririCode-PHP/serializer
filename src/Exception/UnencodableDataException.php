<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Exception;

use KaririCode\Serializer\ValueObject\UnencodableDataDetails;
use KaririCode\Exception\ValidationException as ValidationBase;
use Throwable;

// ── Exception: UnencodableDataException ──────────────────────────────
// The data holds something the format cannot write (code 3521).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports data a format cannot hold without losing part of it: an object
 * that is not plain data, a float that is not finite, a string that is
 * not UTF-8 where the format needs text, a nested array in a CSV field, an
 * empty array in a query string. The serializer refuses instead of
 * writing something else; correcting the data succeeds. The message
 * names the path of keys to the value and what it is, never the value.
 *
 * Preconditions: built only through the named constructor; $path joins
 * keys with dots, '' for the root.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Exception\UnencodableDataException;
 * use KaririCode\Serializer\Exception\SerializerCode;
 * $exception = UnencodableDataException::nestsTooDeep('json', 'items', 512);
 * assert($exception->errorCode === SerializerCode::UnencodableData);
 * ```
 *
 * References: ADR-002; ADR-004; ADR-010; SPEC-002.
 *
 * @api
 */
final class UnencodableDataException extends ValidationBase implements SerializerException
{
    /** The format that cannot hold the data. */
    public readonly string $format;

    /** The path of the data, empty for the root. */
    public readonly string $path;

    /** The debug type of the value the format cannot hold, where its type is the reason. */
    public readonly ?string $givenType;

    /** The nesting limit the data goes past. */
    public readonly ?int $depth;

    private function __construct(string $message, UnencodableDataDetails $details, ?Throwable $previous = null)
    {
        parent::__construct(errorCode: SerializerCode::UnencodableData, message: $message, previous: $previous);
        $this->format = $details->format;
        $this->path = $details->path;
        $this->givenType = $details->givenType;
        $this->depth = $details->depth;
    }

    private static function where(string $path): string
    {
        return $path === '' ? 'the root' : self::quote($path);
    }

    public static function queryKeyAmbiguous(string $format, string $path): self
    {
        return new self(
            message: 'The format ' . self::quote($format) . ' cannot hold ' . 'a key that is empty or holds a bracket (it would read back as nesting) at ' . self::where($path) . '.',
            details: new UnencodableDataDetails(format: $format, path: $path),
        );
    }

    public static function queryEmptyArray(string $format, string $path): self
    {
        return new self(
            message: 'The format ' . self::quote($format) . ' cannot hold ' . 'an empty array (a query string cannot hold one) at ' . self::where($path) . '.',
            details: new UnencodableDataDetails(format: $format, path: $path),
        );
    }

    public static function xmlKeyNotAName(string $format, string $path): self
    {
        return new self(
            message: 'The format ' . self::quote($format) . ' cannot hold ' . 'a key that is not an XML name at ' . self::where($path) . '.',
            details: new UnencodableDataDetails(format: $format, path: $path),
        );
    }

    public static function xmlKeyNotAnAttributeName(string $format, string $path): self
    {
        return new self(
            message: 'The format ' . self::quote($format) . ' cannot hold ' . 'a key that is not an XML attribute name at ' . self::where($path) . '.',
            details: new UnencodableDataDetails(format: $format, path: $path),
        );
    }

    public static function xmlArrayWhereAScalarIsNeeded(string $format, string $path): self
    {
        return new self(
            message: 'The format ' . self::quote($format) . ' cannot hold ' . 'an array where an attribute or text needs a scalar at ' . self::where($path) . '.',
            details: new UnencodableDataDetails(format: $format, path: $path),
        );
    }

    public static function xmlTextNotAllowed(string $format, string $path): self
    {
        return new self(
            message: 'The format ' . self::quote($format) . ' cannot hold ' . 'text that is not UTF-8 or holds a character XML 1.0 does not allow at ' . self::where($path) . '.',
            details: new UnencodableDataDetails(format: $format, path: $path),
        );
    }

    public static function nestsTooDeep(string $format, string $path, int $depth, ?Throwable $previous = null): self
    {
        return new self(
            message: 'The format ' . self::quote($format) . ' cannot hold ' . "nesting deeper than the depth limit ({$depth}) at " . self::where($path) . '.',
            details: new UnencodableDataDetails(format: $format, path: $path, depth: $depth),
            previous: $previous,
        );
    }

    public static function floatNotFinite(string $format, string $path): self
    {
        return new self(
            message: 'The format ' . self::quote($format) . ' cannot hold ' . 'a float that is not finite at ' . self::where($path) . '.',
            details: new UnencodableDataDetails(format: $format, path: $path),
        );
    }

    public static function enumCaseWithoutValue(string $format, string $path, string $enum): self
    {
        return new self(
            message: 'The format ' . self::quote($format) . ' cannot hold ' . "a case of {$enum}, which has no value at " . self::where($path) . '.',
            details: new UnencodableDataDetails(format: $format, path: $path, givenType: $enum),
        );
    }

    public static function objectNotPlain(string $format, string $path, string $class): self
    {
        return new self(
            message: 'The format ' . self::quote($format) . ' cannot hold ' . "an object of class {$class} (convert it to an array or implement SerializableData) at " . self::where($path) . '.',
            details: new UnencodableDataDetails(format: $format, path: $path, givenType: $class),
        );
    }

    public static function typeNotEncodable(string $format, string $path, string $givenType): self
    {
        return new self(
            message: 'The format ' . self::quote($format) . ' cannot hold ' . "a {$givenType} at " . self::where($path) . '.',
            details: new UnencodableDataDetails(format: $format, path: $path, givenType: $givenType),
        );
    }

    public static function referenceCycle(string $format, string $path, ?Throwable $previous = null): self
    {
        return new self(
            message: 'The format ' . self::quote($format) . ' cannot hold ' . 'a reference cycle at ' . self::where($path) . '.',
            details: new UnencodableDataDetails(format: $format, path: $path),
            previous: $previous,
        );
    }

    public static function csvRecordsKeyedByName(string $format, string $path): self
    {
        return new self(
            message: 'The format ' . self::quote($format) . ' cannot hold ' . 'records keyed by name (CSV holds a list of records) at ' . self::where($path) . '.',
            details: new UnencodableDataDetails(format: $format, path: $path),
        );
    }

    public static function csvRecordNotAnArray(string $format, string $path): self
    {
        return new self(
            message: 'The format ' . self::quote($format) . ' cannot hold ' . 'a record that is not an array at ' . self::where($path) . '.',
            details: new UnencodableDataDetails(format: $format, path: $path),
        );
    }

    public static function csvRecordOfAnotherWidth(string $format, string $path): self
    {
        return new self(
            message: 'The format ' . self::quote($format) . ' cannot hold ' . 'a record of another width than the first at ' . self::where($path) . '.',
            details: new UnencodableDataDetails(format: $format, path: $path),
        );
    }

    public static function csvRecordMissesAKey(string $format, string $path): self
    {
        return new self(
            message: 'The format ' . self::quote($format) . ' cannot hold ' . 'a record without one of the first record\'s keys at ' . self::where($path) . '.',
            details: new UnencodableDataDetails(format: $format, path: $path),
        );
    }

    public static function csvRecordHasOtherKeys(string $format, string $path): self
    {
        return new self(
            message: 'The format ' . self::quote($format) . ' cannot hold ' . 'a record with keys the first record does not have at ' . self::where($path) . '.',
            details: new UnencodableDataDetails(format: $format, path: $path),
        );
    }

    public static function csvNestedArray(string $format, string $path): self
    {
        return new self(
            message: 'The format ' . self::quote($format) . ' cannot hold ' . 'a nested array (CSV fields hold scalars) at ' . self::where($path) . '.',
            details: new UnencodableDataDetails(format: $format, path: $path),
        );
    }

    public static function jsonNotUtf8(string $format, string $path, ?Throwable $previous = null): self
    {
        return new self(
            message: 'The format ' . self::quote($format) . ' cannot hold ' . 'a string or key that is not UTF-8 at ' . self::where($path) . '.',
            details: new UnencodableDataDetails(format: $format, path: $path),
            previous: $previous,
        );
    }

    public static function jsonEncodingFailed(string $format, ?Throwable $previous = null): self
    {
        return new self(
            message: 'The format ' . self::quote($format) . ' cannot encode the supplied data as JSON.',
            details: new UnencodableDataDetails(format: $format, path: ''),
            previous: $previous,
        );
    }

    public static function canonicalIntegerInexact(string $format, string $path): self
    {
        return new self(
            message: 'The format ' . self::quote($format) . ' cannot hold ' . 'an integer whose digits a double does not keep (write it as a string) at ' . self::where($path) . '.',
            details: new UnencodableDataDetails(format: $format, path: $path),
        );
    }
}
