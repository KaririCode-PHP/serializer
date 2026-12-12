<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Exception;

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
 *     throw UnencodableDataException::cannotHold(format: 'csv', path: 'orders.0.items', what: 'a nested array');
 *
 * References: ADR-002; ADR-004; SPEC-002.
 *
 * @api
 */
final class UnencodableDataException extends ValidationBase implements SerializerException
{
    public static function cannotHold(string $format, string $path, string $what, ?Throwable $previous = null): self
    {
        $where = $path === '' ? 'the root' : self::quote($path);

        return new self(errorCode: SerializerCode::UnencodableData, message: 'The format ' . self::quote($format) . " cannot hold {$what} at {$where}.", previous: $previous);
    }
}
