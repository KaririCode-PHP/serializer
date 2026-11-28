<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Support;

use KaririCode\Contract\SerializableData;

// ── Support: Money ───────────────────────────────────────────────────
// A SerializableData value: its public properties are its form.
// ─────────────────────────────────────────────────────────────────────

final readonly class Money implements SerializableData
{
    public function __construct(
        public int $amount,
        public string $currency,
        private string $note = 'not serialized',
    ) {}

    public function note(): string
    {
        return $this->note;
    }
}
