<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core;

use KaririCode\Serializer\Exception\UnencodableDataException;
use ReflectionReference;

/**
 * Rejects repeated array reference identities on the active traversal path
 * without rejecting a reference reused by a completed sibling.
 *
 * Preconditions: claim only a container entry before descending; release
 * its returned identity when the container has been visited.
 * Thread-safety: isolated per traversal.
 * Side effects: tracks only active reference identities.
 * Example: $references = new ActiveArrayReferences();
 * References: ADR-002; ADR-008; SPEC-001 §3.
 *
 * @internal
 */
final class ActiveArrayReferences
{
    /** @var array<string, true> */
    private array $active = [];

    /** @param array<array-key, mixed> $data */
    public function claim(array $data, int|string $key, KeyPath $path, string $format): ?string
    {
        $id = ReflectionReference::fromArrayElement($data, $key)?->getId();
        if ($id === null) {
            return null;
        }

        if (isset($this->active[$id])) {
            throw UnencodableDataException::referenceCycle(format: $format, path: $path->to($key));
        }

        $this->active[$id] = true;

        return $id;
    }

    public function release(?string $id): void
    {
        if ($id !== null) {
            unset($this->active[$id]);
        }
    }
}
