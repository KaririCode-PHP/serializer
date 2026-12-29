<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Conformance;

use Closure;
use KaririCode\Serializer\Core\AttributeSerializer;
use KaririCode\Serializer\Core\CanonicalJson;
use KaririCode\Serializer\Core\PlainData;
use KaririCode\Serializer\Core\SerializerEngine;
use KaririCode\Serializer\Tests\Support\Node;
use KaririCode\Serializer\Tests\Support\Plan;
use KaririCode\Serializer\Tests\Support\ReflectionApplier;
use KaririCode\Serializer\Tests\Support\ReflectionInspector;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Reading and writing cost in line with the data (SECURITY.md, Availability
 * boundary): a payload from anyone must not hold a worker for the square of
 * its size. Each case compares the processor time of two sizes on the same
 * machine, so its speed does not count. Eight times the data costs about 8
 * times the work when it is linear and about 64 times when it is quadratic;
 * the limit is 24, and each size keeps its best of five runs. The mutation
 * suites do not include this directory, so no mutant waits for these runs.
 */
#[CoversNothing]
final class CostGrowthTest extends TestCase
{
    private const int SMALL = 2_000;

    private const int GROWTH = 8;

    private const float LIMIT = 24.0;

    private const int RUNS = 5;

    /**
     * @return iterable<string, array{Closure(int): string, string, array<string, mixed>}>
     */
    public static function payloads(): iterable
    {
        yield 'query string, distinct names' => [static fn(int $size): string => implode('&', array_map(static fn(int $i): string => "n{$i}=", range(1, $size))), 'query_string', []];
        yield 'query string, appended values' => [static fn(int $size): string => str_repeat('a[]=&', $size), 'query_string', []];
        yield 'query string, values appended deeper' => [static fn(int $size): string => str_repeat('a[b][][c]=&', $size), 'query_string', []];
        yield 'query string, names inside one name' => [static fn(int $size): string => implode('&', array_map(static fn(int $i): string => "a[b][n{$i}]=", range(1, $size))), 'query_string', []];
        yield 'XML, one repeated element' => [static fn(int $size): string => '<r>' . str_repeat('<a/>', $size) . '</r>', 'xml', []];
        yield 'XML, two repeated elements' => [static fn(int $size): string => '<r>' . str_repeat('<a><c/><c/></a><b/>', $size) . '</r>', 'xml', []];
        yield 'XML, items' => [static fn(int $size): string => '<r>' . str_repeat('<item/>', $size) . '</r>', 'xml', []];
        yield 'XML, distinct elements' => [static fn(int $size): string => '<r>' . implode('', array_map(static fn(int $i): string => "<n{$i}/>", range(1, $size))) . '</r>', 'xml', []];
        yield 'JSON, lists' => [static fn(int $size): string => '[' . str_repeat('[1],', $size) . '1]', 'json', []];
        yield 'strict JSON, lists' => [static fn(int $size): string => '[' . str_repeat('[1],', $size) . '1]', 'json', ['strict' => true]];
        yield 'strict JSON, distinct names' => [static fn(int $size): string => '{' . implode(',', array_map(static fn(int $i): string => "\"n\\n{$i}\":1", range(1, $size))) . '}', 'json', ['strict' => true]];
        yield 'JSON, lists under a long name' => [static fn(int $size): string => '{"' . self::longName($size) . '":[' . str_repeat('[],', $size) . '1]}', 'json', []];
        yield 'CSV, records' => [static fn(int $size): string => "a,b\n" . str_repeat("1,\"x\"\"y\"\n", $size), 'csv', []];
        yield 'CSV, fields' => [static fn(int $size): string => implode(',', range(1, $size)) . "\n" . implode(',', range(1, $size)), 'csv', []];
        yield 'CSV, doubled enclosures' => [static fn(int $size): string => "a\n\"" . str_repeat('""', $size) . '"', 'csv', []];
    }

    /**
     * @param Closure(int): string $payload
     * @param array<string, mixed> $parameters
     */
    #[Test]
    #[DataProvider('payloads')]
    public function readingGrowsInLineWithThePayload(Closure $payload, string $format, array $parameters): void
    {
        // The observer makes the engine copy what it read, which is part of the cost.
        $engine = new SerializerEngine(observer: static function (object $event): void {});

        self::assertGrowsInLine($payload, static fn(string $text): array => $engine->deserialize($text, $format, $parameters));
    }

    /**
     * @return iterable<string, array{Closure(int): array<array-key, mixed>, string}>
     */
    public static function data(): iterable
    {
        $list = static fn(int $size): array => array_fill(0, $size, ['a' => 1, 'b' => 2]);
        $nested = static fn(int $size): array => array_fill(0, $size, ['a' => [1]]);
        $named = static fn(int $size): array => [self::longName($size) => array_fill(0, $size, 1)];
        $namedLists = static fn(int $size): array => [self::longName($size) => array_fill(0, $size, [1])];

        yield 'JSON, nested lists' => [$nested, 'json'];
        yield 'JSON, lists under a long name' => [$namedLists, 'json'];
        yield 'JSON, enums under a long name' => [static fn(int $size): array => [self::longName($size) => array_fill(0, $size, Plan::Free)], 'json'];
        yield 'XML, nested lists' => [$nested, 'xml'];
        yield 'XML, values under a long name' => [$named, 'xml'];
        yield 'XML, distinct names' => [static fn(int $size): array => array_fill_keys(array_map(static fn(int $i): string => "n{$i}", range(1, $size)), 1), 'xml'];
        yield 'CSV, records' => [$list, 'csv'];
        yield 'CSV, records with a long name' => [static fn(int $size): array => array_fill(0, $size, [self::longName($size) => 1]), 'csv'];
        yield 'CSV, fields' => [static fn(int $size): array => [array_fill(0, $size, 1)], 'csv'];
        yield 'query string, nested lists' => [$nested, 'query_string'];
        yield 'query string, values' => [static fn(int $size): array => array_fill(0, $size, 1), 'query_string'];
    }

    /**
     * @param Closure(int): array<array-key, mixed> $data
     */
    #[Test]
    #[DataProvider('data')]
    public function writingGrowsInLineWithTheData(Closure $data, string $format): void
    {
        $engine = new SerializerEngine();

        self::assertGrowsInLine($data, static fn(array $values): string => $engine->serialize($values, $format)->payload);
    }

    #[Test]
    public function theCanonicalTextGrowsInLineWithTheData(): void
    {
        self::assertGrowsInLine(
            static fn(int $size): array => [self::longName($size) => array_fill(0, $size, 1)],
            static fn(array $data): string => CanonicalJson::of($data),
        );
    }

    #[Test]
    public function writingAnObjectGrowsInLineWithItsData(): void
    {
        $serializer = new AttributeSerializer(engine: new SerializerEngine(), inspector: new ReflectionInspector(), applier: new ReflectionApplier());

        self::assertGrowsInLine(
            static function (int $size): Node {
                $node = new Node();
                $node->children = [[self::longName($size) => array_fill(0, $size, 1)]];

                return $node;
            },
            static fn(Node $node): string => $serializer->serialize($node, 'json')->payload,
        );
    }

    #[Test]
    public function lookingForInvalidTextGrowsInLineWithTheData(): void
    {
        self::assertGrowsInLine(
            static fn(int $size): array => [self::longName($size) => array_fill(0, $size, 1)],
            static fn(array $data): ?string => PlainData::firstInvalidUtf8($data),
        );
    }

    /** A name so long that copying it once for each member shows as quadratic work. */
    private static function longName(int $size): string
    {
        return str_repeat('k', 32 * $size);
    }

    /**
     * @template T
     *
     * @param Closure(int): T   $input
     * @param Closure(T): mixed $work
     */
    private static function assertGrowsInLine(Closure $input, Closure $work): void
    {
        $small = self::cost($input(self::SMALL), $work);
        $large = self::cost($input(self::SMALL * self::GROWTH), $work);

        self::assertLessThan(self::LIMIT, $large / $small, sprintf('%d times the input cost %.1f times the work.', self::GROWTH, $large / $small));
    }

    /**
     * @template T
     *
     * @param T                 $input
     * @param Closure(T): mixed $work
     *
     * @return float the processor time of the best run, in microseconds
     */
    private static function cost(mixed $input, Closure $work): float
    {
        $best = INF;

        for ($run = 0; $run < self::RUNS; ++$run) {
            $before = self::processorTime();
            $work($input);
            $best = min($best, self::processorTime() - $before);
        }

        return max($best, 1.0);
    }

    /** Time this process has used, so that waiting for other processes does not count. */
    private static function processorTime(): float
    {
        $usage = getrusage();
        self::assertIsArray($usage);
        $time = 0.0;

        foreach (['ru_utime.tv_sec' => 1e6, 'ru_stime.tv_sec' => 1e6, 'ru_utime.tv_usec' => 1.0, 'ru_stime.tv_usec' => 1.0] as $field => $microseconds) {
            $value = $usage[$field] ?? null;
            self::assertIsInt($value);
            $time += $value * $microseconds;
        }

        return $time;
    }
}
