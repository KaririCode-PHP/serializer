<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Unit\Core;

use DateTimeImmutable;
use KaririCode\Serializer\Configuration\SerializerConfiguration;
use KaririCode\Serializer\Contract\Encoder;
use KaririCode\Serializer\Contract\SerializationContext;
use KaririCode\Serializer\Core\FormatContext;
use KaririCode\Serializer\Core\InMemoryEncoderRegistry;
use KaririCode\Serializer\Core\PlainData;
use KaririCode\Serializer\Core\SerializerEngine;
use KaririCode\Serializer\Event\Operation;
use KaririCode\Serializer\Event\SerializationCompletedEvent;
use KaririCode\Serializer\Event\SerializationStartedEvent;
use KaririCode\Serializer\Exception\InvalidFormatException;
use KaririCode\Serializer\Exception\UnknownFormatException;
use KaririCode\Serializer\Exception\UnencodableDataException;
use KaririCode\Serializer\Core\Result\SerializationResult;
use KaririCode\Serializer\Tests\Support\ArrayChain;
use KaririCode\Serializer\Tests\Support\Chain;
use KaririCode\Serializer\Tests\Support\Level;
use KaririCode\Serializer\Tests\Support\Money;
use KaririCode\Serializer\Tests\Support\Plan;
use KaririCode\Serializer\Tests\Support\Suit;
use KaririCode\Serializer\ValueObject\PlainDataSnapshot;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;

// ── Unit: SerializerEngineTest ───────────────────────────────────────
// Format resolution, plain data, parameters and events.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(SerializerEngine::class)]
#[CoversClass(PlainData::class)]
#[CoversClass(PlainDataSnapshot::class)]
#[CoversClass(FormatContext::class)]
#[CoversClass(SerializationResult::class)]
#[CoversClass(SerializerConfiguration::class)]
#[CoversClass(SerializationStartedEvent::class)]
#[CoversClass(SerializationCompletedEvent::class)]
#[CoversClass(Operation::class)]
final class SerializerEngineTest extends TestCase
{
    #[Test]
    public function theDefaultsAreTheFourFormatsAndJson(): void
    {
        $engine = new SerializerEngine();

        self::assertSame(['json', 'xml', 'csv', 'query_string'], $engine->registry->formats());
        self::assertSame('json', $engine->configuration->defaultFormat);
        self::assertFalse($engine->configuration->prettyPrint);
        self::assertSame('{"a":1}', $engine->serialize(['a' => 1])->payload);
        self::assertSame(['a' => 1, 'b' => [2, 3]], $engine->deserialize('{"a":1,"b":[2,3]}'));
    }

    #[Test]
    public function theConfiguredFormatAndPrettinessApply(): void
    {
        $engine = new SerializerEngine(configuration: new SerializerConfiguration(defaultFormat: 'xml', prettyPrint: true));

        self::assertSame("<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<root>\n  <a>1</a>\n</root>\n", $engine->serialize(['a' => 1])->payload);
        self::assertSame("<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<root><a>1</a></root>\n", $engine->serialize(['a' => 1], parameters: ['pretty' => false])->payload);
        self::assertSame(['a' => '1'], $engine->deserialize('<root><a>1</a></root>'));
        self::assertSame("{\n    \"a\": 1\n}", $engine->serialize(['a' => 1], 'json')->payload);
    }

    #[Test]
    public function aGivenRegistryIsUsed(): void
    {
        $registry = new InMemoryEncoderRegistry();
        $engine = new SerializerEngine(registry: $registry);

        self::assertSame($registry, $engine->registry);
        $this->expectException(UnknownFormatException::class);
        $this->expectExceptionMessage('[SER_3502] No encoder is registered for the format "json".');

        $engine->serialize(['a' => 1]);
    }

    #[Test]
    public function theResultHoldsTheDataThePayloadAndTheFormat(): void
    {
        $data = ['plan' => Plan::Pro, 'name' => 'Ana'];
        $result = (new SerializerEngine())->serialize($data, 'json');

        self::assertSame(['plan' => 'pro', 'name' => 'Ana'], $result->data);
        self::assertSame('{"plan":"pro","name":"Ana"}', $result->payload);
        self::assertSame('json', $result->format);
        self::assertSame(27, $result->payloadSize());
        self::assertSame(2, (new SerializationResult(data: [], payload: 'é', format: 'x'))->payloadSize());
    }

    #[Test]
    public function theResultSnapshotsAliasesAndObjectsBeforeTheStartedEvent(): void
    {
        $name = 'before';
        $chain = new Chain();
        $data = ['name' => &$name, 'plan' => Plan::Pro, 'object' => $chain];
        $events = [];
        $engine = new SerializerEngine(observer: static function (object $event) use (&$events, &$name, $chain): void {
            $events[] = $event;
            $name = 'after';
            $chain->name = 'changed';
        });

        $result = $engine->serialize($data, 'json');
        $expected = ['name' => 'before', 'plan' => 'pro', 'object' => ['next' => null, 'name' => 'link']];
        self::assertSame($expected, $result->data);
        self::assertSame('{"name":"before","plan":"pro","object":{"next":null,"name":"link"}}', $result->payload);
        self::assertInstanceOf(SerializationCompletedEvent::class, $events[1]);
        self::assertSame($result, $events[1]->result);
        $name = 'still later';
        $chain->name = 'still later';
        self::assertSame($expected, $result->data);
    }

    #[Test]
    public function directlyConstructedResultsSnapshotPlainData(): void
    {
        $name = 'first';
        $chain = new Chain();
        $result = new SerializationResult(data: ['name' => &$name, 'plan' => Plan::Pro, 'object' => $chain], payload: '{}', format: 'json');
        $name = 'second';
        $chain->name = 'changed';
        $copy = $result->data;
        $copy['name'] = 'modified copy';
        self::assertNotSame($copy, $result->data);
        self::assertSame(['name' => 'first', 'plan' => 'pro', 'object' => ['next' => null, 'name' => 'link']], $result->data);
    }

    #[Test]
    public function theDeserializationEventSnapshotsDecoderAliasesWithoutChangingTheReturnValue(): void
    {
        $original = 'first';
        $registry = new InMemoryEncoderRegistry();
        $registry->register(new readonly class (['name' => &$original]) implements Encoder {
            /** @param array<array-key, mixed> $data */
            public function __construct(private array $data) {}
            public function format(): string
            {
                return 'test';
            }
            public function encode(array $data, SerializationContext $context): string
            {
                return '';
            }
            public function decode(string $payload, SerializationContext $context): array
            {
                return $this->data;
            }
        });
        $events = [];
        $engine = new SerializerEngine(registry: $registry, observer: static function (object $event) use (&$events): void {
            $events[] = $event;
        });
        $decoded = $engine->deserialize('unused', 'test');
        $original = 'second';
        self::assertSame(['name' => 'second'], $decoded);
        self::assertInstanceOf(SerializationCompletedEvent::class, $events[1]);
        self::assertSame(['name' => 'first'], $events[1]->result->data);
    }

    #[Test]
    public function anObserverDoesNotChangeNonstrictJsonNumericDecoding(): void
    {
        $events = [];
        $engine = new SerializerEngine(observer: static function (object $event) use (&$events): void {
            $events[] = $event;
        });
        self::assertSame(['n' => INF], $engine->deserialize('{"n":1e400}', 'json'));
        self::assertInstanceOf(SerializationCompletedEvent::class, $events[1]);
        self::assertSame(['n' => INF], $events[1]->result->data);
    }

    #[Test]
    public function aDeserializationObserverAcceptsConfiguredDeepQueryData(): void
    {
        $events = [];
        $engine = new SerializerEngine(observer: static function (object $event) use (&$events): void {
            $events[] = $event;
        });
        $query = 'n' . str_repeat('[n]', 599) . '=leaf';
        $result = $engine->deserialize($query, 'query_string', ['depth' => 600]);
        self::assertInstanceOf(SerializationCompletedEvent::class, $events[1]);
        self::assertSame($result, $events[1]->result->data);
    }

    #[Test]
    public function anIrrelevantDepthParameterDoesNotChangeXmlObservations(): void
    {
        $events = [];
        $engine = new SerializerEngine(observer: static function (object $event) use (&$events): void {
            $events[] = $event;
        });
        self::assertSame(['a' => ['b' => 'v']], $engine->deserialize('<r><a><b>v</b></a></r>', 'xml', ['depth' => 1]));
        self::assertInstanceOf(SerializationCompletedEvent::class, $events[1]);
        self::assertSame(['a' => ['b' => 'v']], $events[1]->result->data);
    }

    #[Test]
    #[Group('fail-closed')]
    public function directResultConstructionRefusesNonFiniteWriteData(): void
    {
        $this->expectException(UnencodableDataException::class);
        new SerializationResult(data: ['n' => INF], payload: '{}', format: 'json');
    }

    /**
     * @return iterable<string, array{array<array-key, mixed>, string}>
     */
    public static function plainData(): iterable
    {
        yield 'backed enums as their values' => [['plan' => Plan::Pro, 'level' => Level::High, 'list' => [Plan::Free]], '{"plan":"pro","level":2,"list":["free"]}'];
        yield 'serializable data as its public properties' => [['price' => new Money(amount: 1250, currency: 'BRL')], '{"price":{"amount":1250,"currency":"BRL"}}'];
        yield 'serializable data nested in serializable data' => [['chain' => self::chain(cyclic: false)], '{"chain":{"next":{"next":null,"name":"second"},"name":"first"}}'];
        yield 'the same object twice, not in a cycle' => [['a' => $money = new Money(amount: 1, currency: 'X'), 'b' => $money], '{"a":{"amount":1,"currency":"X"},"b":{"amount":1,"currency":"X"}}'];
        yield 'scalars and null as they are' => [['s' => 'x', 'i' => 1, 'f' => 1.5, 'b' => true, 'n' => null], '{"s":"x","i":1,"f":1.5,"b":true,"n":null}'];
    }

    /**
     * @param array<array-key, mixed> $data
     */
    #[Test]
    #[DataProvider('plainData')]
    public function dataBecomesPlainDataBeforeTheEncoderSeesIt(array $data, string $json): void
    {
        self::assertSame($json, (new SerializerEngine())->serialize($data, 'json')->payload);
    }

    /**
     * @return iterable<string, array{array<array-key, mixed>, string}>
     */
    public static function notPlainData(): iterable
    {
        yield 'an object' => [['when' => new DateTimeImmutable('2026-11-28')], 'an object of class DateTimeImmutable (convert it to an array or implement SerializableData) at "when"'];
        yield 'a plain object' => [['o' => ['p' => new stdClass()]], 'an object of class stdClass (convert it to an array or implement SerializableData) at "o.p"'];
        yield 'a closure' => [['f' => static fn(): int => 1], 'an object of class Closure (convert it to an array or implement SerializableData) at "f"'];
        yield 'a pure enum case' => [['suit' => Suit::Hearts], 'a case of ' . Suit::class . ', which has no value at "suit"'];
        yield 'infinity' => [['x' => INF], 'a float that is not finite at "x"'];
        yield 'not a number' => [['list' => [1, NAN]], 'a float that is not finite at "list.1"'];
        yield 'a cycle' => [['chain' => self::chain(cyclic: true)], 'a reference cycle at "chain.next.next"'];
    }

    /**
     * @param array<array-key, mixed> $data
     */
    #[Test]
    #[DataProvider('notPlainData')]
    #[Group('fail-closed')]
    public function whatIsNotPlainDataIsRefusedWithItsPath(array $data, string $what): void
    {
        foreach (['json', 'xml', 'query_string'] as $format) {
            try {
                (new SerializerEngine())->serialize($data, $format);
                self::fail('no exception for ' . $format);
            } catch (UnencodableDataException $error) {
                self::assertSame("[SER_3521] The format \"{$format}\" cannot hold {$what}.", $error->getMessage());
            }
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function aResourceIsRefused(): void
    {
        $stream = fopen('php://memory', 'r');
        self::assertIsResource($stream);

        try {
            (new SerializerEngine())->serialize(['file' => $stream], 'json');
            self::fail('no exception');
        } catch (UnencodableDataException $error) {
            self::assertSame('[SER_3521] The format "json" cannot hold a resource (stream) at "file".', $error->getMessage());
        } finally {
            fclose($stream);
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function nestingIsBoundedByTheDepth(): void
    {
        $engine = new SerializerEngine();
        self::assertSame('{"a":{"b":[]}}', $engine->serialize(['a' => ['b' => []]], 'json', ['depth' => 3])->payload);
        self::assertSame('{"m":{"amount":1,"currency":"X"}}', $engine->serialize(['m' => new Money(amount: 1, currency: 'X')], 'json', ['depth' => 2])->payload);

        $this->expectException(UnencodableDataException::class);
        $this->expectExceptionMessage('[SER_3521] The format "csv" cannot hold nesting deeper than the depth limit (2) at "0.a".');

        $engine->serialize([['a' => ['b' => 1]]], 'csv', ['depth' => 2]);
    }

    #[Test]
    #[Group('fail-closed')]
    public function theDefaultDepthIs512Levels(): void
    {
        $engine = new SerializerEngine();
        self::assertSame(str_repeat('[', 512) . str_repeat(']', 512), $engine->serialize(self::nested(512), 'json')->payload);

        $this->expectException(UnencodableDataException::class);
        $this->expectExceptionMessage('cannot hold nesting deeper than the depth limit (512)');

        $engine->serialize(self::nested(513), 'json');
    }

    #[Test]
    public function deepSerializableDataPreservesPropertyOrderAndReleasesAncestorIdentity(): void
    {
        $leaf = new Chain();
        $leaf->name = 'tail';
        $chain = $leaf;
        for ($level = 1; $level < 511; ++$level) {
            $link = new Chain();
            $link->next = $chain;
            $chain = $link;
        }

        $data = PlainData::of(data: ['chain' => $chain, 'sameLeaf' => $leaf], format: 'json', depth: 512);
        /** @var mixed $node */
        $node = $data['chain'];
        for ($level = 1; $level < 511; ++$level) {
            self::assertIsArray($node);
            self::assertSame(['next', 'name'], array_keys($node));
            self::assertSame('link', $node['name']);
            $node = $node['next'];
        }
        self::assertSame(['next' => null, 'name' => 'tail'], $node);
        self::assertSame(['next' => null, 'name' => 'tail'], $data['sameLeaf']);
    }

    #[Test]
    public function configuredDeepPlainArraysRetainTheirExactLeaf(): void
    {
        $data = ['leaf' => Plan::Pro, -1 => 2, '01' => false];
        for ($level = 1; $level < 1024; ++$level) {
            $data = [0 => $data];
        }

        $plain = PlainData::of(data: $data, format: 'json', depth: 1024);
        for ($level = 1; $level < 1024; ++$level) {
            self::assertSame([0], array_keys($plain));
            self::assertIsArray($plain[0]);
            $plain = $plain[0];
        }
        self::assertSame(['leaf' => 'pro', -1 => 2, '01' => false], $plain);
    }

    #[Test]
    #[Group('fail-closed')]
    public function deepInvalidUtf8KeepsItsOriginalPathInTheEngine(): void
    {
        $data = ['bad' => "\xFF"];
        for ($level = 1; $level < 512; ++$level) {
            $data = [$data];
        }
        $path = str_repeat('0.', 511) . 'bad';
        self::assertSame('prefix.' . $path, PlainData::firstInvalidUtf8(data: $data, path: 'prefix'));

        try {
            (new SerializerEngine())->serialize($data, 'json');
            self::fail('Invalid UTF-8 was written.');
        } catch (UnencodableDataException $error) {
            self::assertSame($path, $error->path);
            self::assertInstanceOf(\JsonException::class, $error->getPrevious());
        }
    }

    #[Test]
    public function theFirstInvalidUtf8KeyFollowsInsertionOrder(): void
    {
        self::assertSame("first.\xFF", PlainData::firstInvalidUtf8(['first' => ["\xFF" => 'value'], 'later' => "\xFF"]));
        self::assertSame('z', PlainData::firstInvalidUtf8(['z' => "\xFF", 'a' => "\xFF"]));
        self::assertNull(PlainData::firstInvalidUtf8(['a' => ['é', '😀', null, 1]]));
    }

    #[Test]
    #[Group('fail-closed')]
    public function objectCycleIsRefusedBeforeTheSameBranchExceedsDepth(): void
    {
        $link = new Chain();
        $link->next = $link;

        try {
            PlainData::of(data: ['link' => $link], format: 'json', depth: 2);
            self::fail('A reference cycle was accepted.');
        } catch (UnencodableDataException $error) {
            self::assertSame('link.next', $error->path);
            self::assertStringContainsString('a reference cycle', $error->getMessage());
        }
    }

    #[Test]
    public function sharedObjectIdentityMayBeReusedAfterTraversingAnArray(): void
    {
        $leaf = new ArrayChain();
        $root = new ArrayChain();
        $root->children = [$leaf, [], $leaf];

        self::assertSame(
            ['root' => ['children' => [['children' => []], [], ['children' => []]]]],
            PlainData::of(data: ['root' => $root], format: 'json', depth: 5),
        );
    }

    #[Test]
    #[Group('fail-closed')]
    public function closingAnArrayDoesNotReleaseTheOwningObjectIdentity(): void
    {
        $root = new ArrayChain();
        $root->children = [[], $root];

        try {
            PlainData::of(data: ['root' => $root], format: 'json', depth: 4);
            self::fail('An object cycle through an array was accepted.');
        } catch (UnencodableDataException $error) {
            self::assertSame('root.children.1', $error->path);
            self::assertStringContainsString('a reference cycle', $error->getMessage());
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function anArrayReferenceCycleReportsTheForbiddenDepthPath(): void
    {
        $loop = [];
        $loop['self'] = &$loop;

        try {
            PlainData::of(data: $loop, format: 'json', depth: 4);
            self::fail('A cyclic array was accepted.');
        } catch (UnencodableDataException $error) {
            self::assertSame('self.self.self.self', $error->path);
            self::assertStringContainsString('nesting deeper than the depth limit (4)', $error->getMessage());
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function depthAndInsertionOrderKeepTheirFailurePrecedence(): void
    {
        foreach ([
            [['z' => INF, 'a' => new stdClass()], 512, 'z', 'a float that is not finite'],
            [['outer' => ['bad' => INF]], 1, 'outer', 'nesting deeper than the depth limit (1)'],
        ] as [$data, $depth, $path, $reason]) {
            try {
                PlainData::of(data: $data, format: 'json', depth: $depth);
                self::fail('Invalid plain data was accepted.');
            } catch (UnencodableDataException $error) {
                self::assertSame($path, $error->path);
                self::assertStringContainsString($reason, $error->getMessage());
            }
        }
    }

    #[Test]
    public function serializableDataCountsAsALevel(): void
    {
        $this->expectException(UnencodableDataException::class);
        $this->expectExceptionMessage('cannot hold nesting deeper than the depth limit (1) at "m"');

        (new SerializerEngine())->serialize(['m' => new Money(amount: 1, currency: 'X')], 'json', ['depth' => 1]);
    }

    #[Test]
    public function theDepthIsCheckedBeforeTheData(): void
    {
        $this->expectException(InvalidFormatException::class);
        $this->expectExceptionMessage('[SER_3504] The parameter "depth" of the format "xml" must be an integer from 1 to 2147483647.');

        (new SerializerEngine())->serialize([], 'xml', ['depth' => 0]);
    }

    #[Test]
    public function theObserverHearsBothEndsOfASerialization(): void
    {
        $events = [];
        $engine = new SerializerEngine(observer: static function (object $event) use (&$events): void {
            $events[] = $event;
        });
        $before = microtime(true);
        $result = $engine->serialize(['a' => 1], 'json');

        self::assertCount(2, $events);
        [$started, $completed] = $events;
        self::assertInstanceOf(SerializationStartedEvent::class, $started);
        self::assertSame('json', $started->format);
        self::assertSame(Operation::Serialize, $started->operation);
        self::assertGreaterThanOrEqual($before, $started->timestamp);
        self::assertLessThanOrEqual(microtime(true), $started->timestamp);
        self::assertInstanceOf(SerializationCompletedEvent::class, $completed);
        self::assertSame($result, $completed->result);
        self::assertSame(Operation::Serialize, $completed->operation);
        self::assertGreaterThanOrEqual(0.0, $completed->durationMs);
        self::assertLessThan(1000.0, $completed->durationMs);
    }

    #[Test]
    public function theObserverHearsBothEndsOfADeserialization(): void
    {
        $events = [];
        $engine = new SerializerEngine(observer: static function (object $event) use (&$events): void {
            $events[] = $event;
        });
        $data = $engine->deserialize("a\r\n1\r\n", 'csv');

        self::assertCount(2, $events);
        [$started, $completed] = $events;
        self::assertInstanceOf(SerializationStartedEvent::class, $started);
        self::assertSame(['csv', Operation::Deserialize], [$started->format, $started->operation]);
        self::assertInstanceOf(SerializationCompletedEvent::class, $completed);
        self::assertSame(Operation::Deserialize, $completed->operation);
        self::assertSame($data, $completed->result->data);
        self::assertSame("a\r\n1\r\n", $completed->result->payload);
        self::assertSame('csv', $completed->result->format);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aFormatThatIsNotRegisteredFailsBeforeAnyEvent(): void
    {
        $events = 0;
        $engine = new SerializerEngine(observer: static function () use (&$events): void {
            ++$events;
        });

        foreach ([static fn(): mixed => $engine->serialize([], 'yaml'), static fn(): mixed => $engine->deserialize('', 'yaml')] as $call) {
            try {
                $call();
                self::fail('no exception');
            } catch (UnknownFormatException $error) {
                self::assertSame('[SER_3502] No encoder is registered for the format "yaml".', $error->getMessage());
            }
        }

        self::assertSame(0, $events);
    }

    #[Test]
    #[Group('fail-closed')]
    public function dataThatIsNotPlainFailsBeforeAnyEvent(): void
    {
        $events = 0;
        $engine = new SerializerEngine(observer: static function () use (&$events): void {
            ++$events;
        });

        try {
            $engine->serialize(['x' => INF], 'json');
            self::fail('no exception');
        } catch (UnencodableDataException) {
            self::assertSame(0, $events);
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function aFailingEncoderEmitsNoCompletion(): void
    {
        $events = [];
        $engine = new SerializerEngine(observer: static function (object $event) use (&$events): void {
            $events[] = $event::class;
        });

        try {
            $engine->deserialize('{', 'json');
            self::fail('no exception');
        } catch (\Throwable) {
            self::assertSame([SerializationStartedEvent::class], $events);
        }
    }

    #[Test]
    public function pathsJoinKeysWithDots(): void
    {
        self::assertSame('a', PlainData::join('', 'a'));
        self::assertSame('0', PlainData::join('', 0));
        self::assertSame('a.b.3', PlainData::join('a.b', 3));
        self::assertNull(PlainData::firstInvalidUtf8(['a' => ['b' => 'é', 1 => [2.5, null]]]));
        self::assertSame('a.1', PlainData::firstInvalidUtf8(['a' => ['ok', "\xFF"]]));
    }

    #[Test]
    #[Group('fail-closed')]
    public function utf8DiagnosticRejectsReferenceCycleIndependentlyOfDepth(): void
    {
        $cycle = [];
        $cycle['self'] = &$cycle;

        try {
            PlainData::firstInvalidUtf8(data: $cycle, depth: 2_147_483_647);
            self::fail('A circular diagnostic input was accepted.');
        } catch (UnencodableDataException $error) {
            self::assertSame('self.self', $error->path);
            self::assertNull($error->depth);
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function utf8DiagnosticRejectsDepthBeforeDescending(): void
    {
        self::assertNull(PlainData::firstInvalidUtf8(data: ['a' => ['ok']], depth: 2));
        self::assertSame('a.0', PlainData::firstInvalidUtf8(data: ['a' => ["\xFF"]], depth: 2));

        try {
            PlainData::firstInvalidUtf8(data: ['a' => ['b' => []]], path: 'root', depth: 2);
            self::fail('The diagnostic exceeded its depth limit.');
        } catch (UnencodableDataException $error) {
            self::assertSame('root.a.b', $error->path);
            self::assertSame(2, $error->depth);
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function utf8DiagnosticUsesTheDefaultDepthAndCountsTheRoot(): void
    {
        self::assertNull(PlainData::firstInvalidUtf8(data: ['root' => 'valid'], depth: 1));
        self::assertSame('root', PlainData::firstInvalidUtf8(data: ['root' => "\xFF"], depth: 1));
        self::assertNull(PlainData::firstInvalidUtf8(self::nested(512)));
        self::assertNull(PlainData::firstInvalidUtf8(data: self::nested(513), depth: 513));

        try {
            PlainData::firstInvalidUtf8(self::nested(513));
            self::fail('The default diagnostic depth was not enforced.');
        } catch (UnencodableDataException $error) {
            self::assertSame(512, $error->depth);
        }

        try {
            PlainData::firstInvalidUtf8(data: [], depth: 0);
            self::fail('A zero diagnostic depth was accepted.');
        } catch (UnencodableDataException $error) {
            self::assertSame(0, $error->depth);
        }
    }

    #[Test]
    public function utf8DiagnosticPermitsReferenceReuseAcrossSiblings(): void
    {
        $shared = ['text' => 'valid'];
        $data = ['left' => &$shared, 'right' => &$shared, 'bad' => "\xFF"];

        self::assertSame('bad', PlainData::firstInvalidUtf8($data));
    }

    /**
     * @return array<array-key, mixed> arrays nested $levels deep, the root included
     */
    private static function nested(int $levels): array
    {
        $data = [];

        for ($level = 1; $level < $levels; ++$level) {
            $data = [$data];
        }

        return $data;
    }

    private static function chain(bool $cyclic): Chain
    {
        $first = new Chain();
        $first->name = 'first';
        $second = new Chain();
        $second->name = 'second';
        $first->next = $second;
        $second->next = $cyclic ? $first : null;

        return $first;
    }
}
