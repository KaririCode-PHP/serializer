<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Support;

use KaririCode\Serializer\Attribute\Serialize;

// ── Support: Versioned ───────────────────────────────────────────────
// One wire name per version, told apart by groups.
// ─────────────────────────────────────────────────────────────────────

final readonly class Versioned
{
    public function __construct(
        #[Serialize(name: 'price', groups: ['v1'])]
        public int $cents = 1250,
        #[Serialize(name: 'price', groups: ['v2'])]
        public string $formatted = 'R$ 12,50',
    ) {}
}
