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
 * ```php
 * use KaririCode\Serializer\Core\SerializerEngine;
 * use KaririCode\Serializer\Event\SerializationCompletedEvent;
 * $events = [];
 * $engine = new SerializerEngine(observer: static function (object $event) use (&$events): void { $events[] = $event; });
 * $engine->serialize(['id' => 7], 'json');
 * assert($events[1] instanceof SerializationCompletedEvent);
 * assert($events[1]->result->payload === '{"id":7}' && $events[1]->durationMs >= 0);
 * ```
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
