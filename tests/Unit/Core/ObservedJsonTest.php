<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Unit\Core;

use KaririCode\Serializer\Core\CanonicalJson;
use KaririCode\Serializer\Core\StrictJsonReader;
use KaririCode\Serializer\Exception\InvalidFormatException;
use KaririCode\Serializer\Exception\MalformedPayloadException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ObservedJsonTest extends TestCase
{
    #[Test]
    public function observationsBindExactTokensToTypedPaths(): void
    {
        $input = '{"é":{"0":-0.0,"a~b/c":[1e2,{"\\u0000":-9.99e-2}]},"list":[0,true,null],"empty":{}}';
        $result = StrictJsonReader::readObserved($input, strlen($input), 100);
        self::assertEquals(StrictJsonReader::read($input), $result->value);
        self::assertSame(CanonicalJson::of(StrictJsonReader::read($input)), CanonicalJson::of($result->value));
        $expected = [
            [['é', '0'], '-0.0'],
            [['é', 'a~b/c', 0], '1e2'],
            [['é', 'a~b/c', 1, "\0"], '-9.99e-2'],
            [['list', 0], '0'],
        ];
        self::assertCount(count($expected), $result->numbers);
        foreach ($expected as $index => [$path, $token]) {
            $observation = $result->numbers[$index];
            self::assertSame($path, $observation->path);
            self::assertSame($token, $observation->lexeme);
            self::assertSame($token, substr($input, $observation->offset, strlen($token)));
        }
        self::assertSame(strpos($input, '-0.0'), $result->numbers[0]->offset);
        self::assertSame(strpos($input, '1e2'), $result->numbers[1]->offset);
        self::assertSame(strpos($input, '-9.99e-2'), $result->numbers[2]->offset);
    }

    /** @return iterable<string, array{string}> */
    public static function containerSpacing(): iterable
    {
        yield 'compact' => ['[0,{"a":-0.0},2]'];
        yield 'before commas' => ["[0 \t,{\"a\":-0.0}\r\n,2]"];
        yield 'after commas' => ["[0, \t{\"a\":-0.0},\r\n2]"];
        yield 'mixed whitespace' => ["\r\n [ 0 \t,\n{ \"a\" \r : \t-0.0 \n} , 2 ] "];
    }

    #[Test]
    #[DataProvider('containerSpacing')]
    public function spacingPreservesValuesAndExactObservationOffsets(string $input): void
    {
        $result = StrictJsonReader::readObserved($input, strlen($input), 7);
        self::assertSame('[0,{"a":0},2]', CanonicalJson::of($result->value));
        self::assertEquals(StrictJsonReader::read($input), $result->value);
        self::assertCount(3, $result->numbers);
        foreach ([[[0], '0'], [[1, 'a'], '-0.0'], [[2], '2']] as $index => [$path, $token]) {
            $observation = $result->numbers[$index];
            self::assertSame($path, $observation->path);
            self::assertSame($token, $observation->lexeme);
            self::assertSame(strpos($input, $token), $observation->offset);
        }
    }

    #[Test]
    public function rootAndNumberFreeDocumentsHaveCorrectWorkCount(): void
    {
        $root = StrictJsonReader::readObserved(' 1.0 ', 5, 1);
        self::assertSame(1.0, $root->value);
        self::assertSame([], $root->numbers[0]->path);
        self::assertSame(1, $root->numbers[0]->offset);
        self::assertSame([], StrictJsonReader::readObserved('{"x":[true,null,"1"]}', 21, 1)->numbers);
        $zero = StrictJsonReader::readObserved('-0.0', 4, 1);
        self::assertIsFloat($zero->value);
        self::assertSame(-INF, fdiv(1.0, $zero->value));
    }

    /** @return iterable<string, array{string, int, bool, int}> */
    public static function numbers(): iterable
    {
        yield 'rounded upper bound' => ['18014398509481984.1', 18014398509481984, false, 1];
        yield 'rounded lower bound' => ['-18014398509481984.1', -18014398509481984, false, -1];
        yield 'near index' => ['9007199254740991.1', 9007199254740991, false, 1];
        yield 'fraction below' => ['0.9999999999999999999', 1, false, -1];
        yield 'exponent equivalent' => ['10.000e-1', 1, true, 0];
        yield 'integer leading exponent zeros' => ['1e+0000000000000', 1, true, 0];
        yield 'same width larger' => ['9.1', 8, false, 1];
        yield 'same width smaller' => ['8.9', 9, false, -1];
        yield 'negative same width' => ['-8.9', -9, false, 1];
        yield 'zero equals zero' => ['-0', 0, true, 0];
        yield 'two digit exponent' => ['1e10', 10000000000, true, 0];
        yield 'negative two digit exponent' => ['10000000000e-10', 1, true, 0];
        yield 'long negative zero' => ['-0.000e-' . str_repeat('9', 10000), 0, true, 0];
        yield 'max' => ['9223372036854775807', PHP_INT_MAX, true, 0];
        yield 'min' => ['-9223372036854775808', PHP_INT_MIN, true, 0];
        yield 'max fractional' => ['9223372036854775807.01', PHP_INT_MAX, false, 1];
        yield 'min fractional' => ['-9223372036854775808.01', PHP_INT_MIN, false, -1];
        yield 'negative decimal equal' => ['-1.0000e2', -100, true, 0];
        yield 'negative decimal greater' => ['-0.99', -1, false, 1];
        yield 'large finite' => ['1e300', PHP_INT_MAX, true, 1];
        yield 'small finite' => ['1e-300', 0, false, 1];
    }

    #[Test]
    #[DataProvider('numbers')]
    public function comparesOriginalLexemes(string $token, int $bound, bool $isInteger, int $order): void
    {
        $numbers = StrictJsonReader::readObserved($token, strlen($token), 1)->numbers;
        self::assertCount(1, $numbers);
        $observation = $numbers[0];
        self::assertSame($isInteger, $observation->isInteger());
        self::assertSame($order, $observation->compareToInteger($bound));
    }

    /** @return iterable<string, array{string, int, int}> */
    public static function invalidReads(): iterable
    {
        yield 'byte limit' => ['[12]', 3, 100];
        yield 'wide work limit' => ['[' . str_repeat('0,', 99) . '0]', 201, 199];
        yield 'deep work limit' => [str_repeat('[', 50) . '1' . str_repeat(']', 50), 101, 50];
        yield 'work limit' => ['{"x":[1,2]}', 100, 5];
        yield 'duplicate name' => ['{"x":1,"\\u0078":2}', 100, 100];
        yield 'invalid token' => ['[1,01]', 100, 100];
        yield 'grammar validation is necessary' => ['[1,]', 100, 100];
        yield 'number overflow' => ['[1,1e400]', 100, 100];
        yield 'number underflow' => ['[1,1e-400]', 100, 100];
    }

    #[Test]
    #[DataProvider('invalidReads')]
    #[Group('fail-closed')]
    public function failsClosedWithoutReturningPartialObservations(string $input, int $bytes, int $work): void
    {
        $this->expectException(MalformedPayloadException::class);
        StrictJsonReader::readObserved($input, $bytes, $work);
    }

    #[Test]
    #[Group('fail-closed')]
    public function invalidByteBudgetIsAConfigurationError(): void
    {
        try {
            StrictJsonReader::readObserved('1', 0, 1);
            self::fail('Missing positive budget was accepted.');
        } catch (InvalidFormatException $exception) {
            self::assertSame(1, $exception->minimum);
            self::assertSame(PHP_INT_MAX, $exception->maximum);
            self::assertSame('maxInputBytes', $exception->parameter);
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function depthBoundaryMatchesLegacyDefault(): void
    {
        $valid = str_repeat('[', 512) . str_repeat(']', 512);
        self::assertSame([], StrictJsonReader::readObserved($valid, strlen($valid), 1)->numbers);
        $invalid = str_repeat('[', 513) . str_repeat(']', 513);
        $this->expectException(MalformedPayloadException::class);
        StrictJsonReader::readObserved($invalid, strlen($invalid), 1);
    }

    #[Test]
    #[Group('fail-closed')]
    public function genericBudgetErrorsDoNotExposeTheInput(): void
    {
        $input = '{"secret-field":3}';
        foreach ([
            [1, 100, '[SER_3522] The "json" payload exceeds the input byte limit.'],
            [100, 1, '[SER_3522] The "json" payload exceeds the numerical observation work limit.'],
        ] as [$bytes, $work, $message]) {
            try {
                StrictJsonReader::readObserved($input, $bytes, $work);
                self::fail('A budget failure was not enforced.');
            } catch (MalformedPayloadException $exception) {
                self::assertSame($message, $exception->getMessage());
                self::assertSame('json', $exception->format);
                self::assertNull($exception->offset);
                self::assertStringNotContainsString('secret-field', $exception->getMessage());
            }
        }
        self::assertSame(['secret-field'], StrictJsonReader::readObserved($input, strlen($input), 2)->numbers[0]->path);
    }

    #[Test]
    #[Group('fail-closed')]
    public function exactWorkBoundaryAndExplicitLimits(): void
    {
        self::assertCount(2, StrictJsonReader::readObserved('{"x":[1,2]}', 11, 6)->numbers);
        $this->expectException(InvalidFormatException::class);
        StrictJsonReader::readObserved('1', 1, 0);
    }
}
