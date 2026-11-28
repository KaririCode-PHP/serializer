<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Support;

use KaririCode\Serializer\Attribute\Serialize;

// ── Support: Address ─────────────────────────────────────────────────
// A nested DTO with its own #[Serialize] properties.
// ─────────────────────────────────────────────────────────────────────

final readonly class Address
{
    public function __construct(
        #[Serialize]
        public string $city = '',
        #[Serialize(name: 'zip_code')]
        public string $zip = '',
        #[Serialize(groups: ['admin'])]
        public string $note = '',
    ) {}
}
