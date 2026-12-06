<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Conformance;

use KaririCode\Exception\ErrorCodeTable;
use KaririCode\Serializer\Exception\SerializerCode;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * SerializerCode against the ecosystem registry of record, CODE-BLOCKS.md of
 * kariricode/exception, read from the installed package (ADR-004).
 */
#[CoversNothing]
final class CodeBlockRegistryTest extends TestCase
{
    private const string REGISTRY = __DIR__ . '/../../vendor/kariricode/exception/CODE-BLOCKS.md';

    private const int FIRST = 3500;

    private const int LAST = 3599;

    #[Test]
    public function serializerCodeIsAValidCodeTable(): void
    {
        $table = new ErrorCodeTable(SerializerCode::class);

        self::assertSame('SER', $table->prefix);
        self::assertSame([self::FIRST, self::LAST], [$table->block->first, $table->block->last]);
    }

    /**
     * The registry lists the block and the prefix as this package's claim,
     * from kariricode/exception 2.0.3 on, and no other row overlaps them.
     */
    #[Test]
    public function theRegistryLeavesTheBlockToThisPackage(): void
    {
        $registry = file(self::REGISTRY, FILE_IGNORE_NEW_LINES);
        self::assertIsArray($registry);
        $rows = 0;
        $claims = 0;

        foreach ($registry as $line) {
            if (preg_match('/\A\| (\d{4})–(\d{4}) \| ([A-Z0-9—]+) \| ([^|]+?) \| (released|claimed|proposed|reserved) \|/u', $line, $row) !== 1) {
                continue;
            }

            ++$rows;
            $overlaps = (int) $row[1] <= self::LAST && (int) $row[2] >= self::FIRST;
            $ours = $row[4] === 'kariricode/serializer';

            if ($ours) {
                self::assertSame([(string) self::FIRST, (string) self::LAST, 'SER'], [$row[1], $row[2], $row[3]], $line);
                self::assertContains($row[5], ['claimed', 'released'], $line);
                ++$claims;
            }

            self::assertFalse($overlaps && !$ours, 'block taken by ' . $row[4]);
            self::assertFalse(!$ours && $row[3] === 'SER', 'prefix SER taken by ' . $row[4]);
        }

        self::assertGreaterThan(30, $rows, 'the registry table was read');
        self::assertSame(1, $claims, 'the registry lists the block for kariricode/serializer');
    }

    #[Test]
    public function codesFollowTheDocumentedLayout(): void
    {
        $ranges = [
            'the registry, parameters and attributes' => [3500, 3519],
            'data and payloads' => [3520, 3539],
            'bindings' => [3540, 3549],
            'integrations' => [3560, 3569],
        ];

        foreach (SerializerCode::cases() as $case) {
            $inRange = array_filter($ranges, static fn(array $range): bool => $case->value >= $range[0] && $case->value <= $range[1]);
            self::assertCount(1, $inRange, $case->name . ' sits in a documented range');
        }
    }
}
