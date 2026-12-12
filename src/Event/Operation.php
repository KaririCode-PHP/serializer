<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Event;

// ── Event: Operation ─────────────────────────────────────────────────
// Which direction an event's call went: data to payload or back.
// ─────────────────────────────────────────────────────────────────────

/**
 * Tells an observer whether the call behind an event wrote a payload
 * (Serialize) or read one (Deserialize), so one listener can measure
 * both directions apart.
 *
 * Preconditions: none.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     if ($event->operation === Operation::Deserialize) { $metrics->increment('payloads_read'); }
 *
 * References: ADR-006; ARFA 1.3 P5 and E-003 (pure: nothing reads a backing value).
 *
 * @api
 */
enum Operation
{
    case Serialize;
    case Deserialize;
}
