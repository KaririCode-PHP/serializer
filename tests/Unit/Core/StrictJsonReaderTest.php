<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Unit\Core;

use JsonException;
use KaririCode\Serializer\Core\StrictJsonReader;
use KaririCode\Serializer\Exception\MalformedPayloadException;
use KaririCode\Serializer\ValueObject\JsonObject;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// ── Unit: StrictJsonReaderTest ───────────────────────────────────────
// JSON read whole, or refused where PHP would change it in silence.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(StrictJsonReader::class)]
#[CoversClass(JsonObject::class)]
final class StrictJsonReaderTest extends TestCase
{
    /**
     * @return iterable<string, array{string, mixed}>
     */
    public static function read(): iterable
    {
        yield 'an object' => ['{"id":7,"name":"Ana"}', new JsonObject(['id' => 7, 'name' => 'Ana'])];
        yield 'an empty object' => ['{}', new JsonObject()];
        yield 'an empty array' => ['[]', []];
        yield 'an object that looks like a list' => ['{"0":"a","1":"b"}', new JsonObject(['a', 'b'])];
        yield 'an array' => ['["a","b"]', ['a', 'b']];
        yield 'nesting' => ['{"a":[{"b":{}},[]],"c":null}', new JsonObject(['a' => [new JsonObject(['b' => new JsonObject()]), []], 'c' => null])];
        yield 'white space of every kind' => [" \t\r\n{ \"a\" : [ 1 , 2 ] , \"b\" : { } }\r\n\t ", new JsonObject(['a' => [1, 2], 'b' => new JsonObject()])];
        yield 'white space inside empty containers' => ["[ {\n} , [\t] ]", [new JsonObject(), []]];
        yield 'the literals' => ['[true,false,null,true]', [true, false, null, true]];
        yield 'each literal before a bracket' => ['[[true],[false],[null]]', [[true], [false], [null]]];
        yield 'a string at the root' => ['"é"', 'é'];
        yield 'a number at the root' => ['42', 42];
        yield 'a literal at the root' => ['false', false];
        yield 'an empty string' => ['[""]', ['']];
        yield 'every escape' => ['"\\"\\\\\\/\\b\\f\\n\\r\\t\\u00e9\\ud83d\\ude00"', "\"\\/\x08\x0C\n\r\té😀"];
        yield 'a string that ends in an escaped backslash' => ['["a\\\\","b"]', ['a\\', 'b']];
        yield 'brackets, commas and colons in a string' => ['{"a":"]},:{["}', new JsonObject(['a' => ']},:{['])];
        yield 'an escaped quote in a name' => ['{"a\\"b":1}', new JsonObject(['a"b' => 1])];
        yield 'an empty name' => ['{"":1}', new JsonObject(['' => 1])];
        yield 'a name that starts with NUL' => ['{"\\u0000a":1}', new JsonObject(["\0a" => 1])];
        yield 'names that differ in case' => ['{"a":1,"A":2}', new JsonObject(['a' => 1, 'A' => 2])];
        yield 'names that differ in leading zeros' => ['{"1":1,"01":2}', new JsonObject([1 => 1, '01' => 2])];
        yield 'one name in two objects' => ['[{"a":1},{"a":2}]', [new JsonObject(['a' => 1]), new JsonObject(['a' => 2])]];
        yield 'a name repeated further down' => ['{"a":{"a":1}}', new JsonObject(['a' => new JsonObject(['a' => 1])])];
        yield 'the integers at the ends of PHP\'s range' => ['[9223372036854775807,-9223372036854775808]', [PHP_INT_MAX, PHP_INT_MIN]];
        yield 'zeros' => ['[0,-0,0.0,-0.0]', [0, 0, 0.0, -0.0]];
        yield 'zeros with an exponent' => ['[0e5,0.00E-9,-0e999999]', [0.0, 0.0, -0.0]];
        yield 'floats' => ['[1.0,-1.5e3,1E5,0.1]', [1.0, -1500.0, 100000.0, 0.1]];
        yield 'the floats at the ends of the range' => ['[1.7976931348623157e308,5e-324]', [PHP_FLOAT_MAX, 5e-324]];
        yield 'an integer of twenty digits written as a float' => ['12345678901234567890.0', 1.2345678901234567E+19];
        yield 'integers past PHP\'s range whose digits a float keeps' => ['[100000000000000000000,-10000000000000000000,295147905179352830000]', [1e20, -1e19, 2.0 ** 68]];
        yield 'integers that a float writes with an exponent' => ['[1000000000000000000000,-1250000000000000000000000]', [1e21, -1.25e24]];
        yield 'a fraction of more digits than a float has' => ['0.1234567890123456789', 0.12345678901234568];
    }

    #[Test]
    #[DataProvider('read')]
    public function jsonIsReadWithObjectsAndArraysApart(string $json, mixed $value): void
    {
        self::assertSame(var_export($value, true), var_export(StrictJsonReader::read($json), true));
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function repeated(): iterable
    {
        yield 'at the root' => ['{"a":1,"a":2}', 7];
        yield 'with the same value' => ['{"a":1,"a":1}', 7];
        yield 'further apart, after white space' => ["{\"a\":1,\"b\":2,\n  \"a\":3}", 16];
        yield 'nested in an object' => ['{"x":{"b":1,"b":2}}', 12];
        yield 'nested in an array' => ['[0,{"b":1,"b":2}]', 10];
        yield 'spelled with an escape' => ['{"a":1,"\\u0061":2}', 7];
        yield 'both spelled with escapes' => ['{"\\u0061":1,"\\u0061":2}', 12];
        yield 'made of digits' => ['{"10":1,"10":2}', 8];
        yield 'empty' => ['{"":1,"":2}', 6];
        yield 'whose first value is null' => ['{"a":null,"a":1}', 10];
    }

    #[Test]
    #[DataProvider('repeated')]
    #[Group('fail-closed')]
    public function anObjectThatRepeatsANameIsRefused(string $json, int $offset): void
    {
        try {
            StrictJsonReader::read($json);
            self::fail('A repeated name was accepted.');
        } catch (MalformedPayloadException $malformed) {
            self::assertSame("[SER_3522] The \"json\" payload is malformed: an object repeats a name (at byte {$offset}).", $malformed->getMessage());
            self::assertSame($offset, $malformed->offset);
            self::assertSame('"', $json[$offset]);
        }
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function changed(): iterable
    {
        yield 'an integer one past the largest' => ['9223372036854775808', 0];
        yield 'an integer one past the smallest' => ['[-9223372036854775809]', 1];
        yield 'an integer of many digits' => ['{"id": 12345678901234567890}', 7];
        yield 'an integer of more digits than a float has' => ['[' . str_repeat('9', 400) . ']', 1];
        yield 'an integer of 22 digits that a float rounds' => ['1000000000000000000001', 0];
        yield 'the exact value of a float that is written with other digits' => ['[295147905179352825856]', 1];
        yield 'a float past the largest' => ['[1,1e400]', 3];
        yield 'a negative float past the largest' => ['[-1e400]', 1];
        yield 'a float that would become zero' => ['[1e-400]', 1];
        yield 'a long fraction that would become zero' => ['[0, -0.0010E-400 ]', 4];
    }

    #[Test]
    #[DataProvider('changed')]
    #[Group('fail-closed')]
    public function aNumberThatWouldChangeIsRefused(string $json, int $offset): void
    {
        try {
            StrictJsonReader::read($json);
            self::fail('A number was changed.');
        } catch (MalformedPayloadException $malformed) {
            self::assertSame("[SER_3522] The \"json\" payload is malformed: a number would change when PHP reads it (at byte {$offset}).", $malformed->getMessage());
            self::assertSame($offset, $malformed->offset);
        }
    }

    /**
     * @return iterable<string, array{string, non-empty-string}>
     */
    public static function invalid(): iterable
    {
        yield 'an empty text' => ['', 'Syntax error'];
        yield 'an object left open' => ['{"a":1', 'Syntax error'];
        yield 'a trailing comma' => ['[1,]', 'Syntax error'];
        yield 'two values' => ['{} {}', 'Syntax error'];
        yield 'a comment' => ['[1/* one */]', 'Syntax error'];
        yield 'a leading zero' => ['[01]', 'Syntax error'];
        yield 'NaN' => ['[NaN]', 'Syntax error'];
        yield 'a literal in upper case' => ['[TRUE]', 'Syntax error'];
        yield 'a byte order mark' => ["\u{FEFF}{}", 'Syntax error'];
        yield 'a line break in a string' => ["[\"a\nb\"]", 'Control character error, possibly incorrectly encoded'];
        yield 'a surrogate on its own' => ['["\\ud800"]', 'Single unpaired UTF-16 surrogate in unicode escape'];
        yield 'bytes that are not UTF-8' => ["[\"\xC3\x28\"]", 'Malformed UTF-8 characters, possibly incorrectly encoded'];
        yield 'nesting past the depth' => ['[[[1]]]', 'Maximum stack depth exceeded'];
    }

    /**
     * @param non-empty-string $reason
     */
    #[Test]
    #[DataProvider('invalid')]
    #[Group('fail-closed')]
    public function textThatIsNotJsonIsRefusedWithTheParsersReason(string $json, string $reason): void
    {
        try {
            StrictJsonReader::read(json: $json, depth: 2);
            self::fail('Text that is not JSON was accepted.');
        } catch (MalformedPayloadException $malformed) {
            self::assertSame('[SER_3522] The "json" payload is malformed: it is not valid JSON (the previous exception says why).', $malformed->getMessage());
            $previous = $malformed->getPrevious();
            self::assertInstanceOf(JsonException::class, $previous);
            self::assertStringStartsWith($reason, $previous->getMessage());
            self::assertNotSame(JSON_ERROR_NONE, $previous->getCode());
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function theDepthCountsObjectsAndArraysFromTheRoot(): void
    {
        self::assertSame([[1]], StrictJsonReader::read(json: '[[1]]', depth: 2));
        self::assertSame([1], StrictJsonReader::read(json: '[1]', depth: 2_147_483_647));
        self::assertCount(1, (array) StrictJsonReader::read(str_repeat('[', 512) . str_repeat(']', 512)));

        $this->expectException(MalformedPayloadException::class);
        StrictJsonReader::read(str_repeat('[', 513) . str_repeat(']', 513));
    }

    #[Test]
    public function theFormatNamesThePayloadInTheMessage(): void
    {
        $this->expectException(MalformedPayloadException::class);
        $this->expectExceptionMessage('The "json-rpc" payload is malformed');

        StrictJsonReader::read(json: '{"a":1,"a":2}', format: 'json-rpc');
    }

    #[Test]
    #[Group('fail-closed')]
    public function aFailedReadLeavesNothingBehind(): void
    {
        try {
            StrictJsonReader::read('{"a":1,"a":2}');
            self::fail('A repeated name was accepted.');
        } catch (MalformedPayloadException) {
            self::assertEquals(new JsonObject(['a' => 1]), StrictJsonReader::read('{"a":1}'));
        }
    }
}
