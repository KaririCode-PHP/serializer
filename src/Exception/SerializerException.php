<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Exception;

use KaririCode\Exception\ErrorCode;
use Throwable;

// ── Exception: SerializerException ───────────────────────────────────
// Marks every exception kariricode/serializer throws.
// ─────────────────────────────────────────────────────────────────────

/**
 * Lets a caller catch whatever this package throws with one type, while
 * each concrete exception also belongs to one kariricode/contract family
 * (Configuration, Protocol, Runtime or Validation) through its kariricode/exception
 * base.
 *
 * Preconditions: none.
 *
 * Thread-safety: implementations are exceptions, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Core\SerializerEngine;
 * use KaririCode\Serializer\Exception\SerializerException;
 * use KaririCode\Serializer\Exception\SerializerCode;
 * try {
 *     (new SerializerEngine())->deserialize('{}', 'unknown');
 *     throw new LogicException('Expected rejection');
 * } catch (SerializerException $exception) {
 *     assert($exception->errorCode === SerializerCode::UnknownFormat);
 * }
 * ```
 *
 * References: ADR-004.
 *
 * @api
 */
interface SerializerException extends Throwable
{
    public ErrorCode $errorCode { get; }
}
