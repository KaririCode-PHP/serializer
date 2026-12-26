<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core;

use KaririCode\Serializer\ValueObject\JsonObject;

/**
 * One unfinished container of a validated strict JSON traversal.
 * Owns completed children and the decoded name of an object member whose
 * value is pending; its original string name is kept apart from PHP keys.
 *
 * Preconditions: a validated object or array; an object selects a unique
 * member before appending its value. Only the reader uses this frame.
 * Thread-safety: isolated to a single traversal, never shared.
 * Side effects: updates only the pending name and completed children.
 * Example: a new JsonContainerFrame(']') completes to an empty list.
 * References: SPEC-002 §5, ADR-010 and ADR-011 J-5 and J-6.
 *
 * @internal
 */
final class JsonContainerFrame
{
    /** @var array<array-key, mixed> */
    private array $members = [];

    private ?string $member = null;

    /** @param '}'|']' $closingBracket */
    public function __construct(public readonly string $closingBracket) {}

    public function beginMember(string $name): bool
    {
        if (array_key_exists($name, $this->members)) {
            return false;
        }

        $this->member = $name;

        return true;
    }

    public function segment(): string|int
    {
        return $this->member ?? count($this->members);
    }

    /** @param JsonObject|list<mixed>|string|int|float|bool|null $value */
    public function append(JsonObject|array|string|int|float|bool|null $value): void
    {
        if (null === $this->member) {
            $this->members[] = $value;

            return;
        }

        $this->members[$this->member] = $value;
        $this->member = null;
    }

    /** @return JsonObject|list<mixed> */
    public function complete(): JsonObject|array
    {
        return '}' === $this->closingBracket ? new JsonObject($this->members) : array_values($this->members);
    }
}
