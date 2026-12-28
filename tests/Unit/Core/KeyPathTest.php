<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Unit\Core;

use KaririCode\Serializer\Core\CanonicalJson;
use KaririCode\Serializer\Core\Encoder\QueryStringEncoder;
use KaririCode\Serializer\Core\Encoder\XmlEncoder;
use KaririCode\Serializer\Core\FormatContext;
use KaririCode\Serializer\Core\KeyPath;
use KaririCode\Serializer\Core\PlainData;
use KaririCode\Serializer\Exception\UnencodableDataException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// ── Unit: KeyPathTest ────────────────────────────────────────────────
// A refusal names the keys that lead to the value, and no others.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(KeyPath::class)]
#[CoversClass(CanonicalJson::class)]
#[CoversClass(PlainData::class)]
#[CoversClass(QueryStringEncoder::class)]
#[CoversClass(XmlEncoder::class)]
final class KeyPathTest extends TestCase
{
    #[Test]
    public function aPathJoinsTheKeysEnteredAndTheLastOne(): void
    {
        $path = new KeyPath();
        self::assertSame('a', $path->to('a'));

        $path->enter('a');
        $path->enter(0);
        self::assertSame('a.0.b', $path->to('b'));

        $path->leave();
        self::assertSame('a.1', $path->to(1));
    }

    #[Test]
    public function aPathContinuesFromWhereTheTraversalStarts(): void
    {
        $path = new KeyPath('order.items');
        $path->enter(2);

        self::assertSame('order.items.2.price', $path->to('price'));
    }

    #[Test]
    public function anEmptyKeyAtTheRootAddsNoDotAsWhenPathsAreJoined(): void
    {
        $path = new KeyPath();
        $path->enter('');

        self::assertSame(PlainData::join(PlainData::join('', ''), 'a'), $path->to('a'));
    }

    /**
     * @return iterable<string, array{callable(array<array-key, mixed>): string, mixed}>
     */
    public static function writers(): iterable
    {
        yield 'plain data' => [static fn(array $data): string => serialize(PlainData::of(data: $data, format: 'json', depth: 9)), INF];
        yield 'canonical JSON' => [static fn(array $data): string => CanonicalJson::of($data), INF];
        yield 'XML' => [static fn(array $data): string => (new XmlEncoder())->encode($data, new FormatContext('xml')), "\x01"];
        yield 'query string' => [static fn(array $data): string => (new QueryStringEncoder())->encode($data, new FormatContext('query_string')), []];
    }

    /**
     * @param callable(array<array-key, mixed>): string $write
     */
    #[Test]
    #[DataProvider('writers')]
    #[Group('fail-closed')]
    public function aRefusalAfterACompletedContainerNamesOnlyItsOwnKeys(callable $write, mixed $refused): void
    {
        $this->expectException(UnencodableDataException::class);
        $this->expectExceptionMessageMatches('/ at "b\.d"\./');

        $write(['a' => ['c' => ['x' => 1], 'e' => 2], 'b' => ['c' => ['x' => 1], 'd' => $refused]]);
    }

    #[Test]
    public function invalidTextAfterACompletedContainerIsFoundAtItsOwnPath(): void
    {
        self::assertSame('p.b.d', PlainData::firstInvalidUtf8(['a' => ['c' => ['x' => 1]], 'b' => ['c' => [1], 'd' => "\xFF"]], 'p'));
    }
}
