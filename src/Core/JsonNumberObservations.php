<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core;

use KaririCode\Serializer\Exception\MalformedPayloadException;
use KaririCode\Serializer\ValueObject\JsonNumberObservation;

/**
 * Owns the bounded path stack and observations of one reader traversal.
 *
 * Preconditions: one validated reader traversal and a positive budget.
 * Thread-safety: isolated per read; never shared with another reader.
 * Side effects: updates only the local stack and bounded observation list.
 * Example: $observations = new JsonNumberObservations(remaining: 1, format: 'json');
 * References: ADR-011 J-5 and J-8; SPEC-002 §5.1.
 *
 * @internal
 */
final class JsonNumberObservations
{
    /** @var list<string|int> */
    private array $path = [];

    /** @var list<JsonNumberObservation> */
    private array $numbers = [];

    public function __construct(
        private int $remaining,
        private readonly string $format,
    ) {}

    public function enter(string|int $segment): void
    {
        $this->path[] = $segment;
    }

    public function leave(): void
    {
        array_pop($this->path);
    }

    public function record(int $offset, string $lexeme): void
    {
        $cost = 1 + count($this->path);
        if ($cost > $this->remaining) {
            throw MalformedPayloadException::jsonObservationBudgetExceeded(format: $this->format);
        }

        $this->remaining -= $cost;
        $this->numbers[] = new JsonNumberObservation(path: $this->path, offset: $offset, lexeme: $lexeme);
    }

    /** @return list<JsonNumberObservation> */
    public function numbers(): array
    {
        return $this->numbers;
    }
}
