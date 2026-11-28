<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Support;

use KaririCode\Serializer\Attribute\Serialize;

// ── Support: Customer ────────────────────────────────────────────────
// A readonly DTO: wire names, groups, an enum, a nested DTO, a secret.
// ─────────────────────────────────────────────────────────────────────

final readonly class Customer
{
    /**
     * @param list<Address> $previous
     */
    public function __construct(
        #[Serialize]
        public string $name = '',
        #[Serialize(name: 'e-mail', groups: ['admin', 'contact'])]
        public string $email = '',
        #[Serialize]
        public Plan $plan = Plan::Free,
        #[Serialize]
        public Address $address = new Address(),
        #[Serialize(groups: ['create'])]
        public int $age = 0,
        #[Serialize]
        public array $previous = [],
        public string $passwordHash = 'never serialized',
    ) {}
}
