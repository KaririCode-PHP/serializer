<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Event;

use KaririCode\Serializer\Core\Result\SerializationResult;

// ── Event: SerializationCompletedEvent ───────────────────────────────
// Reports a finished call and how long it took.
// ─────────────────────────────────────────────────────────────────────

/**
 * Gives the observer the result of a call, its direction and its
 * duration in milliseconds, measured with the monotonic clock. The
 * result holds the data and the payload: log the format, the direction
 * and payloadSize(), not the result itself, where the data may not go.
 *
 * Preconditions: none.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     $observer = static function (object $event) use ($metrics): void {
 *         if ($event instanceof SerializationCompletedEvent) {
 *             $metrics->observe('serialization_ms', $event->durationMs);
 *         }
 *     };
 *
 * References: ADR-006; ARFA 1.3 P5.
 *
 * @api
 */
final readonly class SerializationCompletedEvent
{
    public function __construct(
        public SerializationResult $result,
        public Operation $operation,
        public float $durationMs,
    ) {}
}
