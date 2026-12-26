<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Unit\Core\Encoder;

use JsonException;
use KaririCode\Serializer\Core\FormatContext;
use KaririCode\Serializer\Core\PlainData;
use KaririCode\Serializer\Core\SerializerEngine;
use KaririCode\Serializer\Core\Encoder\JsonEncoder;
use KaririCode\Serializer\Exception\InvalidFormatException;
use KaririCode\Serializer\Exception\MalformedPayloadException;
use KaririCode\Serializer\Exception\UnencodableDataException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// ── Unit: JsonEncoderTest ────────────────────────────────────────────
// JSON written and read without partial output or lost digits.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(JsonEncoder::class)]
#[CoversClass(PlainData::class)]
final class JsonEncoderTest extends TestCase
{
    #[Test]
    #[Group('fail-closed')]
    public function directEncoderCannotExhaustMemoryWhileDiagnosingAReferenceCycle(): void
    {
        $cycle = [];
        $cycle['self'] = &$cycle;

        try {
            (new JsonEncoder())->encode($cycle, new FormatContext(format: 'json', parameters: ['depth' => 2_147_483_647]));
            self::fail('The direct encoder accepted a reference cycle.');
        } catch (UnencodableDataException $error) {
            self::assertSame('', $error->path);
            self::assertNull($error->depth);
            self::assertSame(JSON_ERROR_RECURSION, $error->getPrevious()?->getCode());
            self::assertStringContainsString('reference cycle', $error->getMessage());
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function nativeJsonDepthFailureIsNotClassifiedAsUtf8(): void
    {
        try {
            (new JsonEncoder())->encode(['a' => ['b']], new FormatContext(format: 'json', parameters: ['depth' => 1]));
            self::fail('The direct encoder accepted excess depth.');
        } catch (UnencodableDataException $error) {
            self::assertSame('', $error->path);
            self::assertSame(1, $error->depth);
            self::assertSame(JSON_ERROR_DEPTH, $error->getPrevious()?->getCode());
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function otherNativeJsonFailureIsNotClassifiedAsUtf8(): void
    {
        try {
            (new JsonEncoder())->encode(['number' => INF], new FormatContext('json'));
            self::fail('The direct encoder accepted a non-finite number.');
        } catch (UnencodableDataException $error) {
            self::assertSame('', $error->path);
            self::assertSame(JSON_ERROR_INF_OR_NAN, $error->getPrevious()?->getCode());
            self::assertStringContainsString('cannot encode the supplied data as JSON', $error->getMessage());
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function nativeUtf8FailureKeepsTheSpecificPathAndCause(): void
    {
        try {
            (new JsonEncoder())->encode(['a' => ["\xFF"]], new FormatContext(format: 'json', parameters: ['depth' => 2]));
            self::fail('The direct encoder accepted invalid UTF-8.');
        } catch (UnencodableDataException $error) {
            self::assertSame('a.0', $error->path);
            self::assertSame(JSON_ERROR_UTF8, $error->getPrevious()?->getCode());
        }
    }

    /**
     * @return iterable<string, array{array<array-key, mixed>, array<string, mixed>, string}>
     */
    public static function written(): iterable
    {
        yield 'unicode and slashes unescaped' => [['name' => 'José', 'url' => 'a/b'], [], '{"name":"José","url":"a/b"}'];
        yield 'integral floats keep .0' => [['total' => 1.0, 'ratio' => 0.1 + 0.2], [], '{"total":1.0,"ratio":0.30000000000000004}'];
        yield 'a list is an array' => [[1, 'two', null, true], [], '[1,"two",null,true]'];
        yield 'empty data is an empty array' => [[], [], '[]'];
        yield 'nested maps and lists' => [['user' => ['tags' => ['a', 'b']]], [], '{"user":{"tags":["a","b"]}}'];
        yield 'pretty' => [['a' => [1]], ['pretty' => true], "{\n    \"a\": [\n        1\n    ]\n}"];
        yield 'flags replace the defaults' => [['name' => 'José', 'url' => 'a/b', 'total' => 1.0], ['flags' => 0], '{"name":"Jos\u00e9","url":"a\/b","total":1}'];
        yield 'pretty adds to the flags given' => [['a' => 'é'], ['flags' => JSON_UNESCAPED_UNICODE, 'pretty' => true], "{\n    \"a\": \"é\"\n}"];
        yield 'depth that fits' => [['a' => ['b' => 1]], ['depth' => 2], '{"a":{"b":1}}'];
    }

    /**
     * @param array<array-key, mixed> $data
     * @param array<string, mixed>    $parameters
     */
    #[Test]
    #[DataProvider('written')]
    public function dataIsWrittenAsJson(array $data, array $parameters, string $json): void
    {
        self::assertSame($json, self::engine()->serialize($data, 'json', $parameters)->payload);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>, array<array-key, mixed>}>
     */
    public static function read(): iterable
    {
        yield 'an object' => ['{"id":7,"name":"Ana"}', [], ['id' => 7, 'name' => 'Ana']];
        yield 'an array' => ['[1,"a",null]', [], [1, 'a', null]];
        yield 'big integers keep their digits' => ['{"order":12345678901234567890}', [], ['order' => '12345678901234567890']];
        yield 'flags replace the defaults' => ['{"order":12345678901234567890}', ['flags' => 0], ['order' => 1.2345678901234567E+19]];
        yield 'an empty object' => ['{}', [], []];
        yield 'the last of repeated keys' => ['{"a":1,"a":2}', [], ['a' => 2]];
        yield 'depth that fits' => ['{"a":{"b":1}}', ['depth' => 2], ['a' => ['b' => 1]]];
    }

    /**
     * @param array<string, mixed>    $parameters
     * @param array<array-key, mixed> $data
     */
    #[Test]
    #[DataProvider('read')]
    public function jsonIsReadIntoArrays(string $json, array $parameters, array $data): void
    {
        self::assertSame($data, self::engine()->deserialize($json, 'json', $parameters));
    }

    /**
     * @return iterable<string, array{string, string, string|null}>
     */
    public static function malformed(): iterable
    {
        $unparsable = 'it is not valid JSON (the previous exception says why)';

        yield 'a syntax error' => ['{"a":', $unparsable, 'Syntax error'];
        yield 'an empty payload' => ['', $unparsable, 'Syntax error'];
        yield 'a number at the root' => ['42', 'the root is not an object or an array', null];
        yield 'a string at the root' => ['"x"', 'the root is not an object or an array', null];
        yield 'null at the root' => ['null', 'the root is not an object or an array', null];
        yield 'nesting past the depth' => ['[[[1]]]', $unparsable, 'Maximum stack depth exceeded'];
    }

    /**
     * The parser's own words stay in the previous exception, out of the message (E-047).
     */
    #[Test]
    #[DataProvider('malformed')]
    #[Group('fail-closed')]
    public function malformedJsonIsRefused(string $json, string $reason, ?string $parser): void
    {
        try {
            self::engine()->deserialize($json, 'json', ['depth' => 2]);
            self::fail('A malformed payload was accepted.');
        } catch (MalformedPayloadException $malformed) {
            self::assertSame("[SER_3522] The \"json\" payload is malformed: {$reason}.", $malformed->getMessage());
            self::assertSame($parser, $malformed->getPrevious()?->getMessage());
        }
    }

    #[Test]
    public function aSyntaxErrorKeepsTheJsonExceptionAsPrevious(): void
    {
        try {
            self::engine()->deserialize('{', 'json');
            self::fail('no exception');
        } catch (MalformedPayloadException $error) {
            self::assertInstanceOf(JsonException::class, $error->getPrevious());
        }
    }

    /**
     * @return iterable<string, array{array<array-key, mixed>, string}>
     */
    public static function notUtf8(): iterable
    {
        yield 'a value' => [['user' => ['name' => "Jos\xE9"]], 'user.name'];
        yield 'a key' => [['ok' => 'yes', "k\xFF" => 1], "k\u{FFFD}"];
        yield 'a list item' => [['tags' => ['a', "\xC3"]], 'tags.1'];
    }

    /**
     * @param array<array-key, mixed> $data
     */
    #[Test]
    #[DataProvider('notUtf8')]
    #[Group('fail-closed')]
    public function textThatIsNotUtf8IsRefusedWithItsPath(array $data, string $path): void
    {
        try {
            self::engine()->serialize($data, 'json');
            self::fail('no exception');
        } catch (UnencodableDataException $error) {
            self::assertStringContainsString('cannot hold a string or key that is not UTF-8 at ', $error->getMessage());
            self::assertStringContainsString(json_encode($path, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $error->getMessage());
            self::assertInstanceOf(JsonException::class, $error->getPrevious());
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function partialOutputIsRefused(): void
    {
        $this->expectException(InvalidFormatException::class);
        $this->expectExceptionMessage('[SER_3504] The parameter "flags" of the format "json" must be flags without JSON_PARTIAL_OUTPUT_ON_ERROR.');

        self::engine()->serialize(['a' => 1], 'json', ['flags' => JSON_PARTIAL_OUTPUT_ON_ERROR | JSON_UNESCAPED_UNICODE]);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidDepths(): iterable
    {
        yield 'zero' => [0];
        yield 'negative' => [-1];
        yield 'past PHP\'s limit' => [2_147_483_648];
        yield 'a string' => ['512'];
    }

    #[Test]
    #[DataProvider('invalidDepths')]
    public function theDepthIsWithinPhpsRange(mixed $depth): void
    {
        $this->expectException(InvalidFormatException::class);
        $this->expectExceptionMessage('The parameter "depth" of the format "json" must be an integer');

        self::engine()->deserialize('{}', 'json', ['depth' => $depth]);
    }

    #[Test]
    public function readingAllows512LevelsByDefault(): void
    {
        $engine = self::engine();
        self::assertCount(1, $engine->deserialize(str_repeat('[', 512) . str_repeat(']', 512), 'json'));

        try {
            $engine->deserialize(str_repeat('[', 513) . str_repeat(']', 513), 'json');
            self::fail('JSON nested past 512 levels was read.');
        } catch (MalformedPayloadException $malformed) {
            self::assertSame('Maximum stack depth exceeded', $malformed->getPrevious()?->getMessage());
        }
    }

    #[Test]
    public function theDepthTakesItsWholeRange(): void
    {
        $engine = self::engine();

        self::assertSame([1], $engine->deserialize('[1]', 'json', ['depth' => 1]));
        self::assertSame([[1]], $engine->deserialize('[[1]]', 'json', ['depth' => 2_147_483_647]));
        self::assertSame('[[1]]', $engine->serialize([[1]], 'json', ['depth' => 2_147_483_647])->payload);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function refusedWhenStrict(): iterable
    {
        yield 'a repeated name' => ['{"a":1,"a":2}', 'an object repeats a name (at byte 7)'];
        yield 'an integer past PHP\'s range' => ['{"order":12345678901234567890}', 'a number would change when PHP reads it (at byte 9)'];
        yield 'a syntax error' => ['{"a":', 'it is not valid JSON (the previous exception says why)'];
        yield 'a scalar at the root' => ['42', 'the root is not an object or an array'];
        yield 'nesting past the depth' => ['[[[1]]]', 'it is not valid JSON (the previous exception says why)'];
    }

    #[Test]
    #[DataProvider('refusedWhenStrict')]
    #[Group('fail-closed')]
    public function strictReadingRefusesWhatPhpWouldChange(string $json, string $rule): void
    {
        $this->expectException(MalformedPayloadException::class);
        $this->expectExceptionMessage("[SER_3522] The \"json\" payload is malformed: {$rule}.");

        self::engine()->deserialize($json, 'json', ['strict' => true, 'depth' => 2]);
    }

    #[Test]
    public function strictReadingReturnsTheSameArrays(): void
    {
        $json = '{"id":7,"tags":["a","b"],"total":1.0,"empty":{},"none":null}';

        self::assertSame(self::engine()->deserialize($json, 'json'), self::engine()->deserialize($json, 'json', ['strict' => true]));
        self::assertSame(['a' => 2], self::engine()->deserialize('{"a":1,"a":2}', 'json', ['strict' => false]));
    }

    #[Test]
    #[Group('fail-closed')]
    public function strictIsABoolean(): void
    {
        $this->expectException(InvalidFormatException::class);
        $this->expectExceptionMessage('[SER_3504] The parameter "strict" of the format "json" must be a boolean, int given.');

        self::engine()->deserialize('{}', 'json', ['strict' => 1]);
    }

    #[Test]
    public function theEncoderIsUsableOnItsOwn(): void
    {
        $encoder = new JsonEncoder();
        $context = new FormatContext(format: 'json');

        self::assertSame('json', $encoder->format());
        self::assertSame('{"a":[1,2]}', $encoder->encode(['a' => [1, 2]], $context));
        self::assertSame(['a' => [1, 2]], $encoder->decode('{"a":[1,2]}', $context));
        self::assertSame('{"a":"é/"}', $encoder->encode(['a' => 'é/'], new FormatContext(format: 'json', parameters: ['flags' => JsonEncoder::ENCODE_FLAGS])));
        self::assertSame(['n' => '12345678901234567890'], $encoder->decode('{"n":12345678901234567890}', new FormatContext(format: 'json', parameters: ['flags' => JsonEncoder::DECODE_FLAGS])));
    }

    #[Test]
    #[Group('fail-closed')]
    public function theDepthLimitAppliesOnWritingToo(): void
    {
        $this->expectException(UnencodableDataException::class);
        $this->expectExceptionMessage('[SER_3521] The format "json" cannot hold nesting deeper than the depth limit (1) at "a".');

        self::engine()->serialize(['a' => ['b' => 1]], 'json', ['depth' => 1]);
    }

    private static function engine(): SerializerEngine
    {
        return new SerializerEngine();
    }
}
