<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Unit\Core\Encoder;

use KaririCode\Serializer\Core\FormatContext;
use KaririCode\Serializer\Core\QueryStringParser;
use KaririCode\Serializer\Core\ScalarText;
use KaririCode\Serializer\Core\SerializerEngine;
use KaririCode\Serializer\Core\Encoder\QueryStringEncoder;
use KaririCode\Serializer\Exception\InvalidFormatException;
use KaririCode\Serializer\Exception\MalformedPayloadException;
use KaririCode\Serializer\Exception\UnencodableDataException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// ── Unit: QueryStringEncoderTest ─────────────────────────────────────
// Query strings written without drops and read without parse_str()'s losses.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(QueryStringEncoder::class)]
#[CoversClass(QueryStringParser::class)]
#[CoversClass(ScalarText::class)]
final class QueryStringEncoderTest extends TestCase
{
    /**
     * @return iterable<string, array{array<array-key, mixed>, string}>
     */
    public static function written(): iterable
    {
        yield 'fields' => [['q' => 'shoes', 'page' => 2], 'q=shoes&page=2'];
        yield 'scalars as text' => [['t' => true, 'f' => false, 'n' => null, 'x' => 2.0, 'r' => 0.1 + 0.2], 't=true&f=false&n=&x=2.0&r=0.30000000000000004'];
        yield 'percent-encoding per RFC 3986' => [['q' => 'a b+c&d=e/é~'], 'q=a%20b%2Bc%26d%3De%2F%C3%A9~'];
        yield 'keys encoded too' => [['a&b' => 1, 'c=d' => 2, 'e f' => 3], 'a%26b=1&c%3Dd=2&e%20f=3'];
        yield 'nested maps and lists' => [['f' => ['status' => 'open', 'tags' => ['a', 'b']]], 'f%5Bstatus%5D=open&f%5Btags%5D%5B0%5D=a&f%5Btags%5D%5B1%5D=b'];
        yield 'a list at the root' => [['x', 'y'], '0=x&1=y'];
        yield 'nothing' => [[], ''];
        yield 'dots kept' => [['user.name' => 'Ana'], 'user.name=Ana'];
    }

    /**
     * @param array<array-key, mixed> $data
     */
    #[Test]
    #[DataProvider('written')]
    public function dataIsWrittenAsAQueryString(array $data, string $query): void
    {
        self::assertSame($query, self::engine()->serialize($data, 'query_string')->payload);
    }

    /**
     * @return iterable<string, array{array<array-key, mixed>, string, string}>
     */
    public static function unencodable(): iterable
    {
        yield 'an empty nested array' => [['filters' => []], 'filters', 'an empty array (a query string cannot hold one)'];
        yield 'a deeper empty array' => [['f' => ['a' => 1, 'b' => []]], 'f.b', 'an empty array (a query string cannot hold one)'];
        yield 'an empty key' => [['' => 1], '', 'a key that is empty or holds a bracket (it would read back as nesting)'];
        yield 'an empty nested key' => [['f' => ['' => 1]], 'f.', 'a key that is empty or holds a bracket (it would read back as nesting)'];
        yield 'a bracket in a key' => [['a[b]' => 1], 'a[b]', 'a key that is empty or holds a bracket (it would read back as nesting)'];
        yield 'a closing bracket in a nested key' => [['a' => ['b]' => 1]], 'a.b]', 'a key that is empty or holds a bracket (it would read back as nesting)'];
    }

    /**
     * @param array<array-key, mixed> $data
     */
    #[Test]
    #[DataProvider('unencodable')]
    public function whatAQueryStringCannotHoldIsRefused(array $data, string $path, string $what): void
    {
        $where = $path === '' ? 'the root' : '"' . $path . '"';
        $this->expectException(UnencodableDataException::class);
        $this->expectExceptionMessage("[SER_3521] The format \"query_string\" cannot hold {$what} at {$where}.");

        self::engine()->serialize($data, 'query_string');
    }

    /**
     * @return iterable<string, array{string, array<array-key, mixed>}>
     */
    public static function read(): iterable
    {
        yield 'pairs' => ['q=shoes&page=2', ['q' => 'shoes', 'page' => '2']];
        yield 'plus and %20 are spaces' => ['q=a+b%20c', ['q' => 'a b c']];
        yield 'dots and spaces in names kept' => ['user.name=Ana&first+name=B', ['user.name' => 'Ana', 'first name' => 'B']];
        yield 'appended items' => ['tags[]=a&tags[]=b', ['tags' => ['a', 'b']]];
        yield 'encoded brackets nest' => ['f%5Bstatus%5D=open', ['f' => ['status' => 'open']]];
        yield 'deep nesting' => ['a[b][c][]=1&a[b][d]=2', ['a' => ['b' => ['c' => ['1'], 'd' => '2']]]];
        yield 'appended maps' => ['p[][n]=1&p[][n]=2', ['p' => [['n' => '1'], ['n' => '2']]]];
        yield 'the last of repeated names' => ['a=1&a=2', ['a' => '2']];
        yield 'an array replaces a value' => ['a=1&a[b]=2', ['a' => ['b' => '2']]];
        yield 'a value replaces an array' => ['a[b]=2&a=1', ['a' => '1']];
        yield 'a name without a value' => ['flag&x=', ['flag' => '', 'x' => '']];
        yield 'empty pairs skipped' => ['&a=1&&b=2&', ['a' => '1', 'b' => '2']];
        yield 'an equals sign in the value' => ['a=b=c', ['a' => 'b=c']];
        yield 'unbalanced brackets are part of the name' => ['a[b=1&c]d=2', ['a[b' => '1', 'c]d' => '2']];
        yield 'brackets first are part of the name' => ['[a]=1', ['[a]' => '1']];
        yield 'text after brackets is part of the name' => ['a[b]c=1', ['a[b]c' => '1']];
        yield 'numeric names become integer keys' => ['0=x&1=y&a[2]=z', [0 => 'x', 1 => 'y', 'a' => [2 => 'z']]];
        yield 'an empty name' => ['=x', ['' => 'x']];
        yield 'nothing' => ['', []];
        yield 'invalid percent sequences kept' => ['a=%zz%', ['a' => '%zz%']];
        yield 'a question mark is part of the first name' => ['?a=1', ['?a' => '1']];
    }

    /**
     * @param array<array-key, mixed> $data
     */
    #[Test]
    #[DataProvider('read')]
    public function queryStringsAreReadIntoArrays(string $query, array $data): void
    {
        self::assertSame($data, self::engine()->deserialize($query, 'query_string'));
    }

    #[Test]
    public function namesNestedPastTheDepthAreRefused(): void
    {
        $engine = self::engine();
        self::assertSame(['a' => ['b' => '1']], $engine->deserialize('a[b]=1', 'query_string', ['depth' => 2]));

        $this->expectException(MalformedPayloadException::class);
        $this->expectExceptionMessage('[SER_3522] The "query_string" payload is malformed: a name nests deeper than the depth limit (2).');

        $engine->deserialize('a[b][c]=1', 'query_string', ['depth' => 2]);
    }

    #[Test]
    public function aDepthOfOneAllowsNoBrackets(): void
    {
        $this->expectException(MalformedPayloadException::class);

        self::engine()->deserialize('a[]=1', 'query_string', ['depth' => 1]);
    }

    #[Test]
    public function appendingPastTheLargestIntegerKeyIsRefused(): void
    {
        $this->expectException(MalformedPayloadException::class);
        $this->expectExceptionMessage('[SER_3522] The "query_string" payload is malformed: a name appends past the largest integer key.');

        self::engine()->deserialize('a[' . PHP_INT_MAX . ']=1&a[]=2', 'query_string');
    }

    #[Test]
    public function theDepthIsAPositiveInteger(): void
    {
        $this->expectException(InvalidFormatException::class);

        self::engine()->deserialize('a=1', 'query_string', ['depth' => 0]);
    }

    #[Test]
    public function theDepthStopsAtPhpsLargest32BitInteger(): void
    {
        $engine = self::engine();
        self::assertSame(['a' => ['b' => '1']], $engine->deserialize('a[b]=1', 'query_string', ['depth' => 2_147_483_647]));

        $this->expectException(InvalidFormatException::class);
        $this->expectExceptionMessage('must be an integer from 1 to 2147483647, 2147483648 given.');

        $engine->deserialize('a=1', 'query_string', ['depth' => 2_147_483_648]);
    }

    #[Test]
    public function namesMayNest512LevelsByDefault(): void
    {
        $engine = self::engine();
        self::assertCount(1, $engine->deserialize('a' . str_repeat('[]', 511) . '=1', 'query_string'));

        $this->expectException(MalformedPayloadException::class);
        $this->expectExceptionMessage('a name nests deeper than the depth limit (512)');

        $engine->deserialize('a' . str_repeat('[]', 512) . '=1', 'query_string');
    }

    /**
     * @return iterable<string, array{array<array-key, mixed>}>
     */
    public static function roundTrips(): iterable
    {
        yield 'a search form' => [['q' => 'a b+c', 'filters' => ['status' => ['open', 'closed'], 'owner.name' => 'ana'], 'page' => '2']];
        yield 'unicode and symbols' => [['é ~' => '&=?#%']];
        yield 'integer keys' => [['ids' => [3 => 'x', 7 => 'y']]];
    }

    /**
     * @param array<array-key, mixed> $data
     */
    #[Test]
    #[DataProvider('roundTrips')]
    public function stringDataReadsBackAsItWasWritten(array $data): void
    {
        $engine = self::engine();

        self::assertSame($data, $engine->deserialize($engine->serialize($data, 'query_string')->payload, 'query_string'));
    }

    #[Test]
    public function theEncoderIsUsableOnItsOwn(): void
    {
        $encoder = new QueryStringEncoder();
        $context = new FormatContext(format: 'query_string');

        self::assertSame('query_string', $encoder->format());
        self::assertSame('a=1', $encoder->encode(['a' => 1], $context));
        self::assertSame(['a' => '1'], $encoder->decode('a=1', $context));
    }

    private static function engine(): SerializerEngine
    {
        return new SerializerEngine();
    }
}
