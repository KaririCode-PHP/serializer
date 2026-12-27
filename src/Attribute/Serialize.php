<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Attribute;

use Attribute;
use KaririCode\Serializer\Exception\InvalidAttributeException;

// ── Attribute: Serialize ─────────────────────────────────────────────
// Opts a property into serialization, under a wire name and groups.
// ─────────────────────────────────────────────────────────────────────

/**
 * Marks a property AttributeSerializer writes and reads; properties
 * without it are never serialized and never set from a payload, so a new
 * property stays private until someone opts it in. 'name' is the key in
 * the payload (the property name unless set); 'groups' limits the
 * property to the calls that ask for one of them, while a property
 * without groups belongs to every call.
 *
 * Preconditions: name, when given, is a non-empty string; groups is a
 * list of non-empty strings. Either mistake throws
 * InvalidAttributeException when the attribute is read.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Attribute\Serialize;
 * final class CustomerExample {
 *     #[Serialize(name: 'e-mail', groups: ['admin'])]
 *     public string $email = 'ana@example.test';
 * }
 * $attribute = (new ReflectionProperty(CustomerExample::class, 'email'))
 *     ->getAttributes(Serialize::class)[0]->newInstance();
 * assert($attribute->name === 'e-mail' && $attribute->groups === ['admin']);
 * ```
 *
 * References: ADR-003; SPEC-001 §7.
 *
 * @api
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Serialize
{
    /** @var list<string> */
    public array $groups;

    /**
     * @param array<array-key, mixed> $groups
     */
    public function __construct(
        public ?string $name = null,
        array $groups = [],
    ) {
        if ($name === '') {
            throw InvalidAttributeException::emptyName();
        }

        $list = [];

        foreach ($groups as $key => $group) {
            if ($key !== count($list) || !is_string($group) || $group === '') {
                throw InvalidAttributeException::invalidGroups();
            }

            $list[] = $group;
        }

        $this->groups = $list;
    }
}
