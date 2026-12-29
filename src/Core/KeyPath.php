<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core;

/**
 * Holds the keys that lead to the value a traversal is reading, and writes
 * them as one path only when a refusal names it. A written path copies every
 * key in it, so one path per value would cost the square of the data when a
 * long key holds many values.
 *
 * Preconditions: leave() is called once for each enter().
 * Thread-safety: isolated per traversal.
 * Side effects: enter() and leave() change only the keys held.
 * Example: $path = new KeyPath();
 * References: ADR-002; SPEC-001 §3.
 *
 * @internal
 */
final class KeyPath
{
    /** @var list<array-key> */
    private array $keys = [];

    /** @param string $start the path of the container that the traversal starts in; empty for the root */
    public function __construct(private readonly string $start = '') {}

    public function enter(int|string $key): void
    {
        $this->keys[] = $key;
    }

    public function leave(): void
    {
        array_pop($this->keys);
    }

    /** The path of a key inside the current container, joined as PlainData::join() does. */
    public function to(int|string $key): string
    {
        $path = $this->start;

        foreach ($this->keys as $parent) {
            $path .= $path === '' ? $parent : '.' . $parent;
        }

        return $path . ($path === '' ? $key : '.' . $key);
    }
}
