<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Unit\Core;

use Closure;
use KaririCode\Serializer\Core\FormatContext;
use KaririCode\Serializer\Exception\InvalidFormatException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// ── Unit: FormatContextTest ──────────────────────────────────────────
// Parameters read with their types and ranges checked.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(FormatContext::class)]
final class FormatContextTest extends TestCase
{
    #[Test]
    public function theContextCarriesItsFormatAndParameters(): void
    {
        $context = new FormatContext(format: 'csv', parameters: ['separator' => ';', 'none' => null]);

        self::assertSame('csv', $context->format);
        self::assertSame(['separator' => ';', 'none' => null], $context->parameters);
        self::assertTrue($context->hasParameter('none'));
        self::assertFalse($context->hasParameter('missing'));
        self::assertNull($context->parameter('none', 'default'));
        self::assertSame('default', $context->parameter('missing', 'default'));
        self::assertNull($context->parameter('missing'));
        self::assertSame([], (new FormatContext(format: 'json'))->parameters);
    }

    #[Test]
    public function typedReadersReturnTheValueOrTheDefault(): void
    {
        $context = new FormatContext(format: 'x', parameters: ['s' => 'v', 'b' => false, 'i' => 7]);

        self::assertSame('v', $context->stringParameter('s', 'd'));
        self::assertSame('d', $context->stringParameter('missing', 'd'));
        self::assertFalse($context->boolParameter('b', true));
        self::assertTrue($context->boolParameter('missing', true));
        self::assertSame(7, $context->intParameter('i', 1));
        self::assertSame(1, $context->intParameter('missing', 1));
        self::assertSame(7, $context->intParameter(name: 'i', default: 1, minimum: 7, maximum: 7));
    }

    /**
     * @return iterable<string, array{Closure(FormatContext): mixed, string}>
     */
    public static function invalid(): iterable
    {
        yield 'a string that is not' => [static fn(FormatContext $c): mixed => $c->stringParameter('i', ''), 'The parameter "i" of the format "x" must be a string, int given.'];
        yield 'a boolean that is not' => [static fn(FormatContext $c): mixed => $c->boolParameter('s', true), 'The parameter "s" of the format "x" must be a boolean, string given.'];
        yield 'an integer that is not' => [static fn(FormatContext $c): mixed => $c->intParameter('f', 1), 'The parameter "f" of the format "x" must be an integer, float given.'];
        yield 'null where a string is needed' => [static fn(FormatContext $c): mixed => $c->stringParameter('n', ''), 'The parameter "n" of the format "x" must be a string, null given.'];
        yield 'below the minimum' => [static fn(FormatContext $c): mixed => $c->intParameter(name: 'i', default: 1, minimum: 8), 'The parameter "i" of the format "x" must be an integer from 8 to ' . PHP_INT_MAX . ', 7 given.'];
        yield 'above the maximum' => [static fn(FormatContext $c): mixed => $c->intParameter(name: 'i', default: 1, minimum: 0, maximum: 6), 'The parameter "i" of the format "x" must be an integer from 0 to 6, 7 given.'];
    }

    /**
     * @param Closure(FormatContext): mixed $read
     */
    #[Test]
    #[DataProvider('invalid')]
    public function aParameterOfTheWrongTypeOrRangeThrows(Closure $read, string $message): void
    {
        $this->expectException(InvalidFormatException::class);
        $this->expectExceptionMessage('[SER_3504] ' . $message);

        $read(new FormatContext(format: 'x', parameters: ['s' => 'v', 'i' => 7, 'f' => 1.5, 'n' => null]));
    }
}
