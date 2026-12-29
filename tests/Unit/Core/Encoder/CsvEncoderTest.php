<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Unit\Core\Encoder;

use KaririCode\Serializer\Core\CsvReader;
use KaririCode\Serializer\Core\FormatContext;
use KaririCode\Serializer\Core\ScalarText;
use KaririCode\Serializer\Core\SerializerEngine;
use KaririCode\Serializer\Core\Encoder\CsvEncoder;
use KaririCode\Serializer\Exception\InvalidFormatException;
use KaririCode\Serializer\Exception\MalformedPayloadException;
use KaririCode\Serializer\Exception\UnencodableDataException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// ── Unit: CsvEncoderTest ─────────────────────────────────────────────
// CSV per RFC 4180, refused rather than padded, cut or cast.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(CsvEncoder::class)]
#[CoversClass(CsvReader::class)]
#[CoversClass(ScalarText::class)]
final class CsvEncoderTest extends TestCase
{
    /**
     * @return iterable<string, array{array<array-key, mixed>, array<string, mixed>, string}>
     */
    public static function written(): iterable
    {
        yield 'a header from the first record' => [[['id' => 1, 'name' => 'Ana'], ['id' => 2, 'name' => 'Bia']], [], "id,name\r\n1,Ana\r\n2,Bia\r\n"];
        yield 'keys in another order follow the header' => [[['id' => 1, 'name' => 'Ana'], ['name' => 'Bia', 'id' => 2]], [], "id,name\r\n1,Ana\r\n2,Bia\r\n"];
        yield 'quoted only where needed' => [[['a' => 'x, y', 'b' => 'say "hi"', 'c' => "1\n2", 'd' => "3\r4", 'e' => 'plain text']], [], "a,b,c,d,e\r\n\"x, y\",\"say \"\"hi\"\"\",\"1\n2\",\"3\r4\",plain text\r\n"];
        yield 'scalars as text' => [[['t' => true, 'f' => false, 'n' => null, 'i' => -5, 'x' => 2.0, 'r' => 0.1 + 0.2]], [], "t,f,n,i,x,r\r\ntrue,false,,-5,2.0,0.30000000000000004\r\n"];
        yield 'line feeds' => [[['a' => 1], ['a' => 2]], ['line_break' => "\n"], "a\n1\n2\n"];
        yield 'a byte order mark' => [[['a' => 'é']], ['bom' => true], "\u{FEFF}a\r\né\r\n"];
        yield 'without a header' => [[['x', 'y'], ['z', 'w']], ['header' => false], "x,y\r\nz,w\r\n"];
        yield 'maps without a header keep their values' => [[['a' => 1, 'b' => 2]], ['header' => false], "1,2\r\n"];
        yield 'another separator and enclosure' => [[['a' => "x;y", 'b' => "it's"]], ['separator' => ';', 'enclosure' => "'"], "a;b\r\n'x;y';'it''s'\r\n"];
        yield 'tabs' => [[['a' => 1, 'b' => 2]], ['separator' => "\t"], "a\tb\r\n1\t2\r\n"];
        yield 'nothing' => [[], [], ''];
        yield 'nothing, even with a byte order mark' => [[], ['bom' => true], ''];
        yield 'list keys as the header' => [[['x', 'y']], [], "0,1\r\nx,y\r\n"];
        yield 'formulas escaped' => [[['=a' => '=1+1', 'b' => '+1', 'c' => '-1', 'd' => '@x', 'e' => "\tx", 'f' => "\rx", 'g' => -1, 'h' => '', 'i' => "\0x"]], ['escape_formulas' => true], "'=a,b,c,d,e,f,g,h,i\r\n'=1+1,'+1,'-1,'@x,'\tx,\"'\rx\",-1,,'\0x\r\n"];
        yield 'an empty field alone in its record' => [[['a' => ''], ['a' => null], ['a' => 'x']], [], "a\r\n\"\"\r\n\"\"\r\nx\r\n"];
        yield 'an empty header name alone' => [[['' => 'x']], [], "\"\"\r\nx\r\n"];
        yield 'empty fields beside others stay unquoted' => [[['a' => '', 'b' => null]], [], "a,b\r\n,\r\n"];
        yield 'formulas kept unless asked' => [[['a' => '=1+1']], [], "a\r\n=1+1\r\n"];
    }

    /**
     * @param array<array-key, mixed> $data
     * @param array<string, mixed>    $parameters
     */
    #[Test]
    #[DataProvider('written')]
    public function recordsAreWrittenAsCsv(array $data, array $parameters, string $csv): void
    {
        self::assertSame($csv, self::engine()->serialize($data, 'csv', $parameters)->payload);
    }

    /**
     * @return iterable<string, array{array<array-key, mixed>, array<string, mixed>, string, string}>
     */
    public static function unencodable(): iterable
    {
        yield 'records keyed by name' => [['first' => ['a' => 1]], [], '', 'records keyed by name (CSV holds a list of records)'];
        yield 'a record that is not an array' => [[['a' => 1], 'x'], [], '1', 'a record that is not an array'];
        yield 'a first record that is not an array' => [['x'], [], '0', 'a record that is not an array'];
        yield 'a missing key' => [[['a' => 1, 'b' => 2], ['a' => 3, 'c' => 4]], [], '1.b', "a record without one of the first record's keys"];
        yield 'an extra key' => [[['a' => 1], ['a' => 2, 'b' => 3]], [], '1', 'a record with keys the first record does not have'];
        yield 'another width without a header' => [[['x', 'y'], ['z']], ['header' => false], '1', 'a record of another width than the first'];
        yield 'a nested array' => [[['a' => 1], ['a' => [2]]], [], '1.a', 'a nested array (CSV fields hold scalars)'];
        yield 'a nested array without a header' => [[[1, [2]]], ['header' => false], '0.1', 'a nested array (CSV fields hold scalars)'];
        yield 'a nested array in a map without a header' => [[['a' => 1, 'b' => [2]]], ['header' => false], '0.1', 'a nested array (CSV fields hold scalars)'];
    }

    /**
     * @param array<array-key, mixed> $data
     * @param array<string, mixed>    $parameters
     */
    #[Test]
    #[DataProvider('unencodable')]
    #[Group('fail-closed')]
    public function whatCsvCannotHoldIsRefused(array $data, array $parameters, string $path, string $what): void
    {
        $where = $path === '' ? 'the root' : '"' . $path . '"';
        $this->expectException(UnencodableDataException::class);
        $this->expectExceptionMessage("[SER_3521] The format \"csv\" cannot hold {$what} at {$where}.");

        self::engine()->serialize($data, 'csv', $parameters);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalidParameters(): iterable
    {
        yield 'a separator of two bytes' => [['separator' => ';;'], 'The parameter "separator" of the format "csv" must be one single-byte character other than a line break.'];
        yield 'an empty separator' => [['separator' => ''], 'The parameter "separator" of the format "csv" must be one single-byte character other than a line break.'];
        yield 'a line feed as separator' => [['separator' => "\n"], 'The parameter "separator" of the format "csv" must be one single-byte character other than a line break.'];
        yield 'a carriage return as enclosure' => [['enclosure' => "\r"], 'The parameter "enclosure" of the format "csv" must be one single-byte character other than a line break.'];
        yield 'a multibyte enclosure' => [['enclosure' => '“'], 'The parameter "enclosure" of the format "csv" must be one single-byte character other than a line break.'];
        yield 'the enclosure as separator' => [['separator' => '"'], 'The parameter "enclosure" of the format "csv" must be a character other than the separator.'];
        yield 'a separator that is not a string' => [['separator' => 44], 'The parameter "separator" of the format "csv" must be a string, int given.'];
        yield 'a header that is not a boolean' => [['header' => 'yes'], 'The parameter "header" of the format "csv" must be a boolean, string given.'];
    }

    /**
     * @param array<string, mixed> $parameters
     */
    #[Test]
    #[DataProvider('invalidParameters')]
    public function misconfiguredCsvThrowsOnBothSides(array $parameters, string $message): void
    {
        foreach ([static fn(SerializerEngine $engine): mixed => $engine->serialize([['a' => 1]], 'csv', $parameters), static fn(SerializerEngine $engine): mixed => $engine->deserialize("a\r\n1\r\n", 'csv', $parameters)] as $call) {
            try {
                $call(self::engine());
                self::fail('no exception');
            } catch (InvalidFormatException $error) {
                self::assertSame('[SER_3504] ' . $message, $error->getMessage());
            }
        }
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidLineBreaks(): iterable
    {
        yield 'a carriage return' => ["\r"];
        yield 'two line feeds' => ["\n\n"];
        yield 'not a string' => [true];
    }

    #[Test]
    #[DataProvider('invalidLineBreaks')]
    public function theLineBreakIsCrlfOrLf(mixed $lineBreak): void
    {
        $this->expectException(InvalidFormatException::class);
        $this->expectExceptionMessage('The parameter "line_break" of the format "csv" must be ');

        self::engine()->serialize([['a' => 1]], 'csv', ['line_break' => $lineBreak]);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>, array<array-key, mixed>}>
     */
    public static function read(): iterable
    {
        yield 'records under the header' => ["id,name\r\n1,Ana\r\n2,Bia\r\n", [], [['id' => '1', 'name' => 'Ana'], ['id' => '2', 'name' => 'Bia']]];
        yield 'quoted separators, enclosures and line breaks' => ["a,b,c\r\n\"x, y\",\"say \"\"hi\"\"\",\"1\r\n2\"\r\n", [], [['a' => 'x, y', 'b' => 'say "hi"', 'c' => "1\r\n2"]]];
        yield 'LF and CR line breaks' => ["a\n1\r2\n", [], [['a' => '1'], ['a' => '2']]];
        yield 'no final line break' => ["a,b\r\n1,2", [], [['a' => '1', 'b' => '2']]];
        yield 'blank lines skipped' => ["a\r\n\r\n1\r\n\n\n2\r\n", [], [['a' => '1'], ['a' => '2']]];
        yield 'a byte order mark dropped' => ["\u{FEFF}a\r\n1\r\n", [], [['a' => '1']]];
        yield 'a trailing separator is an empty field' => ["a,b\r\n1,", [], [['a' => '1', 'b' => '']]];
        yield 'empty fields' => ["a,b,c\r\n,,\r\n", [], [['a' => '', 'b' => '', 'c' => '']]];
        yield 'an enclosure inside an unquoted field' => ["a\r\nx\"y\r\n", [], [['a' => 'x"y']]];
        yield 'nothing' => ['', [], []];
        yield 'a header alone' => ["a,b\r\n", [], []];
        yield 'without a header' => ["x,y\r\nz\r\n", ['header' => false], [['x', 'y'], ['z']]];
        yield 'another separator and enclosure' => ["a;b\r\n'x;y';'it''s'\r\n", ['separator' => ';', 'enclosure' => "'"], [['a' => 'x;y', 'b' => "it's"]]];
        yield 'an empty quoted field' => ["a\r\n\"\"\r\n", [], [['a' => '']]];
        yield 'numeric names become integer keys' => ["1,b\r\nx,y\r\n", [], [[1 => 'x', 'b' => 'y']]];
    }

    /**
     * @param array<string, mixed>    $parameters
     * @param array<array-key, mixed> $data
     */
    #[Test]
    #[DataProvider('read')]
    public function csvIsReadAsRfc4180Records(string $csv, array $parameters, array $data): void
    {
        self::assertSame($data, self::engine()->deserialize($csv, 'csv', $parameters));
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>, string}>
     */
    public static function malformed(): iterable
    {
        yield 'an enclosure never closed' => ["a\r\n1\r\n\"x", [], 'in record 3, an enclosure is never closed'];
        yield 'text after a closing enclosure' => ["a,b\r\n\"x\"y,z\r\n", [], 'in record 2, a closing enclosure is followed by a character other than a separator or a line break'];
        yield 'a repeated name' => ["a,a\r\n1,2\r\n", [], 'the header repeats a name'];
        yield 'a wider record' => ["a,b\r\n1,2\r\n3,4,5\r\n", [], 'record 3 has 3 fields, the header 2'];
        yield 'a narrower record' => ["a,b\r\n1\r\n", [], 'record 2 has 1 fields, the header 2'];
        yield 'an enclosure never closed, without a header' => ["\"x\r\n", ['header' => false], 'in record 1, an enclosure is never closed'];
    }

    /**
     * @param array<string, mixed> $parameters
     */
    #[Test]
    #[DataProvider('malformed')]
    #[Group('fail-closed')]
    public function malformedCsvIsRefused(string $csv, array $parameters, string $reason): void
    {
        $this->expectException(MalformedPayloadException::class);
        $this->expectExceptionMessage("[SER_3522] The \"csv\" payload is malformed: {$reason}.");

        self::engine()->deserialize($csv, 'csv', $parameters);
    }

    #[Test]
    public function recordsReadBackAsTheyWereWritten(): void
    {
        $records = [['id' => '1', 'note' => "a, \"b\"\r\nc"], ['id' => '2', 'note' => '']];
        $engine = self::engine();

        foreach ([[], ['line_break' => "\n"], ['bom' => true], ['separator' => ';', 'enclosure' => "'"]] as $parameters) {
            self::assertSame($records, $engine->deserialize($engine->serialize($records, 'csv', $parameters)->payload, 'csv', $parameters));
        }
    }

    /**
     * @return iterable<string, array{list<array<array-key, string>>, array<string, mixed>}>
     */
    public static function emptyValuesInOneColumn(): iterable
    {
        yield 'under a header' => [[['a' => '1'], ['a' => ''], ['a' => '3']], []];
        yield 'without a header' => [[['1'], [''], ['3']], ['header' => false]];
        yield 'with another enclosure' => [[['a' => ''], ['a' => '2']], ['enclosure' => "'"]];
        yield 'with line feeds' => [[['a' => ''], ['a' => '2']], ['line_break' => "\n"]];
        yield 'with a byte order mark' => [[[''], ['2']], ['header' => false, 'bom' => true]];
        yield 'with formulas escaped' => [[['a' => ''], ['a' => '2']], ['escape_formulas' => true]];
        yield 'several records in a row, up to the last' => [[['a' => ''], ['a' => ''], ['a' => '']], []];
        yield 'under an empty header name' => [[['' => 'x'], ['' => '']], []];
    }

    // A blank line is skipped on reading, so an empty record has to be written as something else.
    /**
     * @param list<array<array-key, string>> $records
     * @param array<string, mixed>           $parameters
     */
    #[Test]
    #[DataProvider('emptyValuesInOneColumn')]
    public function aRecordWithOneEmptyFieldReadsBack(array $records, array $parameters): void
    {
        $engine = self::engine();

        self::assertSame($records, $engine->deserialize($engine->serialize($records, 'csv', $parameters)->payload, 'csv', $parameters));
    }

    #[Test]
    public function aNullAloneInItsRecordReadsBackAsAnEmptyString(): void
    {
        $engine = self::engine();

        self::assertSame([['a' => ''], ['a' => '1']], $engine->deserialize($engine->serialize([['a' => null], ['a' => 1]], 'csv')->payload, 'csv'));
    }

    #[Test]
    public function theEncoderIsUsableOnItsOwn(): void
    {
        $encoder = new CsvEncoder();
        $context = new FormatContext(format: 'csv');

        self::assertSame('csv', $encoder->format());
        self::assertSame("a\r\n1\r\n", $encoder->encode([['a' => 1]], $context));
        self::assertSame([['a' => '1']], $encoder->decode("a\r\n1\r\n", $context));
    }

    private static function engine(): SerializerEngine
    {
        return new SerializerEngine();
    }
}
