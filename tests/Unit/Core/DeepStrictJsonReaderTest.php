<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Unit\Core;

use JsonException;
use KaririCode\Serializer\Core\StrictJsonReader;
use KaririCode\Serializer\Exception\MalformedPayloadException;
use KaririCode\Serializer\ValueObject\JsonObject;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DeepStrictJsonReaderTest extends TestCase
{
    /** @return iterable<string, array{int<1, 2147483647>}> */
    public static function depths(): iterable
    {
        yield 'default maximum' => [512];
        yield 'explicit larger depth' => [1024];
    }

    /** @param int<1, 2147483647> $depth */
    #[Test]
    #[DataProvider('depths')]
    public function readsDeepMixedContainersAndTheirSiblings(int $depth): void
    {
        [$json] = self::mixedDocument($depth);
        self::assertMixedValue(StrictJsonReader::read($json, $depth), $depth);
    }

    /** @param int<1, 2147483647> $depth */
    #[Test]
    #[DataProvider('depths')]
    public function observesDeepPathsAndResumesAtTheRoot(int $depth): void
    {
        [$json, $path] = self::mixedDocument($depth);
        // Deep number: depth+1 units. Root sibling: one path segment+one unit.
        $result = StrictJsonReader::readObserved(json: $json, maxInputBytes: strlen($json), maxObservationWork: $depth + 3, depth: $depth);
        self::assertMixedValue($result->value, $depth);
        self::assertCount(2, $result->numbers);

        $deep = $result->numbers[0];
        self::assertSame($path, $deep->path);
        self::assertSame('-0.0', $deep->lexeme);
        self::assertSame(strpos($json, '-0.0'), $deep->offset);
        self::assertTrue($deep->isInteger());
        self::assertSame(0, $deep->compareToInteger(0));

        $sibling = $result->numbers[1];
        self::assertSame(['tail'], $sibling->path);
        self::assertSame('7', $sibling->lexeme);
        self::assertSame(strrpos($json, '7'), $sibling->offset);
    }

    #[Test]
    public function quotedNumericAndEmptyNamesKeepOriginalTypedSegments(): void
    {
        $json = '{"0":[1,{"-1":2,"01":3,"":4}],"-1":5,"01":6,"":7}';
        $result = StrictJsonReader::readObserved($json, strlen($json), 100);
        $expected = [
            ['0', 0],
            ['0', 1, '-1'],
            ['0', 1, '01'],
            ['0', 1, ''],
            ['-1'],
            ['01'],
            [''],
        ];

        self::assertCount(count($expected), $result->numbers);
        self::assertInstanceOf(JsonObject::class, $result->value);
        self::assertSame([0, -1, '01', ''], array_keys($result->value->members));
        foreach ($expected as $index => $path) {
            $number = $result->numbers[$index];
            $lexeme = (string) ($index + 1);
            self::assertSame($path, $number->path);
            self::assertSame($lexeme, $number->lexeme);
            self::assertSame($lexeme, substr(string: $json, offset: $number->offset, length: strlen($lexeme)));
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function boundedObservationFailsAfterADeepSuccessfulNumberWhenSiblingExceedsWork(): void
    {
        [$json] = self::mixedDocument(512);
        $this->expectException(MalformedPayloadException::class);
        $this->expectExceptionMessage('payload exceeds the numerical observation work limit.');

        StrictJsonReader::readObserved(json: $json, maxInputBytes: strlen($json), maxObservationWork: 514);
    }

    /** @return iterable<string, array{string, ?int, string}> */
    public static function invalidDeepDocuments(): iterable
    {
        $objects = str_repeat('{"child":', 511);
        $objectEnds = str_repeat('}', 511);
        $arrays = str_repeat('[', 512);
        $arrayEnds = str_repeat(']', 512);
        yield 'decoded duplicate after null' => [$objects . '{"x":null,"\\u0078":1}' . $objectEnds, strlen($objects) + 10, 'repeats a name'];
        yield 'decoded numeric duplicate after null' => [$objects . '{"-1":null,"\\u002d1":2}' . $objectEnds, strlen($objects) + 11, 'repeats a name'];
        yield 'overflow at deepest array' => [$arrays . '1e400' . $arrayEnds, 512, 'number would change'];
        yield 'underflow at deepest array' => [$arrays . '1e-400' . $arrayEnds, 512, 'number would change'];
        yield 'malformed syntax preempts earlier duplicate' => [$objects . '{"x":1,"x":2,}' . $objectEnds, null, 'not valid JSON'];
        yield 'past default depth' => [$arrays . '[1]' . $arrayEnds, null, 'not valid JSON'];
    }

    #[Test]
    #[DataProvider('invalidDeepDocuments')]
    #[Group('fail-closed')]
    public function bothReadersKeepDeepRefusalsAndTheirOffsets(string $json, ?int $offset, string $reason): void
    {
        foreach ([false, true] as $observed) {
            try {
                if ($observed) {
                    StrictJsonReader::readObserved(json: $json, maxInputBytes: strlen($json), maxObservationWork: 2000);
                } else {
                    StrictJsonReader::read($json);
                }
                self::fail('A deep invalid input was accepted.');
            } catch (MalformedPayloadException $exception) {
                self::assertStringContainsString($reason, $exception->getMessage());
                self::assertSame($offset, $exception->offset);
                if (null === $offset) {
                    self::assertInstanceOf(JsonException::class, $exception->getPrevious());
                }
            }
        }
        self::assertSame([1], StrictJsonReader::read('[1]'));
        self::assertSame(['a'], StrictJsonReader::readObserved('{"a":1}', 7, 2)->numbers[0]->path);
    }

    /** @return array{string, list<string|int>} */
    private static function mixedDocument(int $depth): array
    {
        $prefix = [];
        $suffix = [];
        $path = [];
        for ($index = 0; $index < $depth; ++$index) {
            if (0 === $index % 2) {
                $prefix[] = '{"0":';
                $suffix[] = 0 === $index ? ',"tail":7}' : ',"after":null}';
                $path[] = '0';
            } else {
                $prefix[] = '[';
                $suffix[] = ',false]';
                $path[] = 0;
            }
        }

        return [implode($prefix) . '-0.0' . implode(array_reverse($suffix)), $path];
    }

    private static function assertMixedValue(mixed $value, int $depth): void
    {
        for ($index = 0; $index < $depth; ++$index) {
            $value = 0 === $index % 2 ? self::objectChild($value, $index) : self::arrayChild($value);
        }
        self::assertIsFloat($value);
        self::assertSame(-INF, fdiv(1.0, $value));
    }

    private static function objectChild(mixed $value, int $index): mixed
    {
        self::assertInstanceOf(JsonObject::class, $value);
        $sibling = 0 === $index ? 'tail' : 'after';
        self::assertSame([0, $sibling], array_keys($value->members));
        self::assertSame(0 === $index ? 7 : null, $value->members[$sibling]);

        return $value->members[0];
    }

    private static function arrayChild(mixed $value): mixed
    {
        self::assertIsArray($value);
        self::assertSame([0, 1], array_keys($value));
        self::assertFalse($value[1]);

        return $value[0];
    }
}
