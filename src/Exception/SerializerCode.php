<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Exception;

use KaririCode\Exception\CodeBlock;
use KaririCode\Exception\ErrorCode;

// ── Exception: SerializerCode ────────────────────────────────────────
// Every code this package throws, inside block SER 3500–3599.
// ─────────────────────────────────────────────────────────────────────

/**
 * Names each failure the package can throw, inside the block
 * kariricode/exception's CODE-BLOCKS.md records for kariricode/serializer:
 * 3500–3519 the registry, parameters and attributes, 3520–3539 data and
 * payloads, 3540–3549 container bindings, 3560–3569 the integrations.
 *
 * ARFA 1.3 E-003: backed because getCode() reads the integer through
 * kariricode/exception's ErrorCode; every other enum of the package is
 * pure.
 *
 * Preconditions: none; the cases are constants.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Exception\SerializerCode;
 * assert(SerializerCode::UnknownFormat->value === 3502);
 * assert(SerializerCode::prefix() === 'SER');
 * ```
 *
 * References: ADR-004; kariricode/exception CODE-BLOCKS.md.
 *
 * @api
 */
enum SerializerCode: int implements ErrorCode
{
    case DuplicateFormat = 3501;
    case UnknownFormat = 3502;
    case InvalidFormatName = 3503;
    case InvalidParameter = 3504;
    case InvalidAttribute = 3505;
    case UnencodableData = 3521;
    case MalformedPayload = 3522;
    case PayloadMismatch = 3523;
    case PropertyApplicationFailure = 3524;
    case InvalidBinding = 3540;
    case UnsupportedInput = 3560;

    #[\Override]
    public static function prefix(): string
    {
        return 'SER';
    }

    #[\Override]
    public static function block(): CodeBlock
    {
        return new CodeBlock(3500, 3599);
    }
}
