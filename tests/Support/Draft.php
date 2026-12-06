<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Support;

use KaririCode\Serializer\Attribute\Serialize;

// ── Support: Draft ───────────────────────────────────────────────────
// A target whose typed properties are not initialized.
// ─────────────────────────────────────────────────────────────────────

final class Draft
{
    #[Serialize]
    public static string $kind = 'draft';

    #[Serialize]
    public int $count;

    #[Serialize(name: 'heading')]
    public string $title;

    #[Serialize]
    public Address $address;

    #[Serialize(groups: ['admin'])]
    public string $note;

    public int $views;
}
