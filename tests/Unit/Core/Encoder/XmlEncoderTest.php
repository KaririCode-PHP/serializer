<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Unit\Core\Encoder;

use KaririCode\Serializer\Core\ActiveArrayReferences;
use KaririCode\Serializer\Core\FormatContext;
use KaririCode\Serializer\Core\ScalarText;
use KaririCode\Serializer\Core\SerializerEngine;
use KaririCode\Serializer\Core\XmlBuilder;
use KaririCode\Serializer\Core\XmlTree;
use KaririCode\Serializer\Core\Encoder\XmlEncoder;
use KaririCode\Serializer\Exception\InvalidFormatException;
use KaririCode\Serializer\Exception\MalformedPayloadException;
use KaririCode\Serializer\Exception\UnencodableDataException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// ── Unit: XmlEncoderTest ─────────────────────────────────────────────
// XML written from plain data and read back into the same shape.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(XmlEncoder::class)]
#[CoversClass(ActiveArrayReferences::class)]
#[CoversClass(XmlBuilder::class)]
#[CoversClass(XmlTree::class)]
#[CoversClass(ScalarText::class)]
final class XmlEncoderTest extends TestCase
{
    private const string DECLARATION = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";

    /**
     * @return iterable<string, array{array<array-key, mixed>, array<string, mixed>, string}>
     */
    public static function written(): iterable
    {
        yield 'fields as elements' => [['id' => 7, 'name' => 'Ana'], [], '<root><id>7</id><name>Ana</name></root>'];
        yield 'integer keys as items' => [['tags' => ['a', 'b']], [], '<root><tags><item>a</item><item>b</item></tags></root>'];
        yield 'a list at the root' => [[1, 2], [], '<root><item>1</item><item>2</item></root>'];
        yield 'nothing' => [[], [], '<root/>'];
        yield 'attributes and text' => [['@id' => 7, '#' => 'Ana', 'b' => 'x'], [], '<root id="7">Ana<b>x</b></root>'];
        yield 'scalars as text' => [['yes' => true, 'no' => false, 'none' => null, 'n' => -3, 'f' => 1.0, 'r' => 0.1 + 0.2], [], '<root><yes>true</yes><no>false</no><none/><n>-3</n><f>1.0</f><r>0.30000000000000004</r></root>'];
        yield 'markup escaped' => [['t' => 'a < b & c > "d"', '@q' => '"x" & <y>'], [], '<root q="&quot;x&quot; &amp; &lt;y&gt;"><t>a &lt; b &amp; c &gt; "d"</t></root>'];
        yield 'a named root' => [['a' => 1], ['root' => 'customer'], '<customer><a>1</a></customer>'];
        yield 'prefixed and accented names' => [['ns:item' => 1, 'ação' => 2], [], '<root><ns:item>1</ns:item><ação>2</ação></root>'];
        yield 'empty string' => [['a' => ''], [], '<root><a></a></root>'];
        yield 'null in an attribute or as text' => [['@id' => null, '#' => null], [], '<root id=""></root>'];
        yield 'an empty list nests nothing' => [['a' => []], [], '<root><a/></root>'];
        yield 'allowed control characters' => [['a' => "x\ty\nz\r"], [], "<root><a>x\ty\nz&#13;</a></root>"];
    }

    /**
     * @param array<array-key, mixed> $data
     * @param array<string, mixed>    $parameters
     */
    #[Test]
    #[DataProvider('written')]
    public function dataIsWrittenAsXml(array $data, array $parameters, string $xml): void
    {
        self::assertSame(self::DECLARATION . $xml . "\n", self::engine()->serialize($data, 'xml', $parameters)->payload);
    }

    #[Test]
    public function prettyOutputIsIndented(): void
    {
        $xml = self::engine()->serialize(['a' => ['b' => 1]], 'xml', ['pretty' => true])->payload;

        self::assertSame(self::DECLARATION . "<root>\n  <a>\n    <b>1</b>\n  </a>\n</root>\n", $xml);
    }

    /**
     * @return iterable<string, array{array<array-key, mixed>, string, string}>
     */
    public static function unencodable(): iterable
    {
        yield 'a space in a name' => [['first name' => 1], 'first name', 'a key that is not an XML name'];
        yield 'a name starting with a digit' => [['a' => ['1x' => 1]], 'a.1x', 'a key that is not an XML name'];
        yield 'an empty name' => [['' => 1], '', 'a key that is not an XML name'];
        yield 'a leading colon' => [[':a' => 1], ':a', 'a key that is not an XML name'];
        yield 'two colons' => [['a:b:c' => 1], 'a:b:c', 'a key that is not an XML name'];
        yield 'a name that is not UTF-8' => [["k\xFF" => 1], "k\u{FFFD}", 'a key that is not an XML name'];
        yield 'an empty attribute name' => [['@' => 1], '@', 'a key that is not an XML attribute name'];
        yield 'an attribute name with a space' => [['@a b' => 1], '@a b', 'a key that is not an XML attribute name'];
        yield 'a list in an attribute' => [['@a' => [1]], '@a', 'an array where an attribute or text needs a scalar'];
        yield 'a list as text' => [['x' => ['#' => [1]]], 'x.#', 'an array where an attribute or text needs a scalar'];
        yield 'a control character' => [['a' => "x\x01y"], 'a', 'text that is not UTF-8 or holds a character XML 1.0 does not allow'];
        yield 'text that is not UTF-8' => [['a' => "\xC3"], 'a', 'text that is not UTF-8 or holds a character XML 1.0 does not allow'];
        yield 'a non-character' => [['@a' => "\u{FFFF}"], '@a', 'text that is not UTF-8 or holds a character XML 1.0 does not allow'];
    }

    /**
     * @param array<array-key, mixed> $data
     */
    #[Test]
    #[DataProvider('unencodable')]
    #[Group('fail-closed')]
    public function whatXmlCannotHoldIsRefusedWithItsPath(array $data, string $path, string $what): void
    {
        $where = $path === '' ? 'the root' : json_encode($path, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $this->expectException(UnencodableDataException::class);
        $this->expectExceptionMessage("[SER_3521] The format \"xml\" cannot hold {$what} at {$where}.");

        self::engine()->serialize($data, 'xml');
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidRoots(): iterable
    {
        yield 'a space' => ['a b'];
        yield 'empty' => [''];
        yield 'not UTF-8' => ["\xFF"];
    }

    #[Test]
    #[DataProvider('invalidRoots')]
    public function theRootIsAnXmlName(string $root): void
    {
        $this->expectException(InvalidFormatException::class);
        $this->expectExceptionMessage('[SER_3504] The parameter "root" of the format "xml" must be an XML name.');

        self::engine()->serialize([], 'xml', ['root' => $root]);
    }

    /**
     * @return iterable<string, array{string, array<array-key, mixed>}>
     */
    public static function read(): iterable
    {
        yield 'text elements' => ['<r><id>7</id><name>Ana</name></r>', ['id' => '7', 'name' => 'Ana']];
        yield 'items as a list' => ['<r><tags><item>a</item><item>b</item></tags></r>', ['tags' => ['a', 'b']]];
        yield 'one item is a list of one' => ['<r><tags><item>a</item></tags></r>', ['tags' => ['a']]];
        yield 'a repeated name as a list' => ['<r><book>A</book><book>B</book><book>C</book></r>', ['book' => ['A', 'B', 'C']]];
        yield 'attributes with an @' => ['<r id="7" kind="x"><a href="/x">link</a></r>', ['@id' => '7', '@kind' => 'x', 'a' => ['@href' => '/x', '#' => 'link']]];
        yield 'attributes, then text, then elements' => ['<r id="7">Ana<b>x</b></r>', ['@id' => '7', '#' => 'Ana', 'b' => 'x']];
        yield 'text beside elements under #' => ['<r>Ana<b>x</b> Lima</r>', ['#' => 'Ana Lima', 'b' => 'x']];
        yield 'whitespace between elements is not text' => ["<r>\n  <a>1</a>\n  <b>2</b>\n</r>", ['a' => '1', 'b' => '2']];
        yield 'whitespace inside text is kept' => ['<r><a>  x  </a></r>', ['a' => '  x  ']];
        yield 'an empty element' => ['<r><a/><b></b></r>', ['a' => '', 'b' => '']];
        yield 'an empty root' => ['<r/>', []];
        yield 'a root with text only' => ['<r>hello</r>', ['#' => 'hello']];
        yield 'a root with whitespace only' => ["<r>\n</r>", ['#' => "\n"]];
        yield 'CDATA as text' => ['<r><a><![CDATA[x < y]]></a></r>', ['a' => 'x < y']];
        yield 'comments and instructions skipped' => ['<r><!-- c --><?pi x?><a>1</a></r>', ['a' => '1']];
        yield 'entities decoded' => ['<r><a>&lt;&amp;&#65;</a></r>', ['a' => '<&A']];
        yield 'items beside another name stay keyed' => ['<r><item>1</item><other>2</other></r>', ['item' => '1', 'other' => '2']];
        yield 'items with an attribute stay keyed' => ['<r n="1"><item>a</item></r>', ['@n' => '1', 'item' => 'a']];
        yield 'items beside text stay keyed' => ['<r>x<item>a</item></r>', ['#' => 'x', 'item' => 'a']];
        yield 'a repeated name of maps' => ['<r><p><n>1</n></p><p><n>2</n></p></r>', ['p' => [['n' => '1'], ['n' => '2']]]];
        yield 'a namespace declaration is not an attribute' => ['<r xmlns:x="urn:x"><x:a>1</x:a></r>', ['x:a' => '1']];
    }

    /**
     * @param array<array-key, mixed> $data
     */
    #[Test]
    #[DataProvider('read')]
    public function xmlIsReadIntoArrays(string $xml, array $data): void
    {
        self::assertSame($data, self::engine()->deserialize($xml, 'xml'));
    }

    /**
     * @return iterable<string, array{array<array-key, mixed>}>
     */
    public static function roundTrips(): iterable
    {
        yield 'fields, lists and attributes' => [['@id' => '7', 'name' => 'Ana', 'tags' => ['a', 'b'], 'address' => ['city' => 'Crato']]];
        yield 'text with markup' => [['note' => '<b>bold</b> & "q"']];
        yield 'a list of maps' => [['items' => [['sku' => 'A'], ['sku' => 'B']]]];
        yield 'text beside elements' => [['#' => 'x', 'a' => '1']];
    }

    /**
     * @param array<array-key, mixed> $data
     */
    #[Test]
    #[DataProvider('roundTrips')]
    public function stringDataReadsBackAsItWasWritten(array $data): void
    {
        $engine = self::engine();

        self::assertSame($data, $engine->deserialize($engine->serialize($data, 'xml')->payload, 'xml'));
        self::assertSame($data, $engine->deserialize($engine->serialize($data, 'xml', ['pretty' => true])->payload, 'xml'));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function malformed(): iterable
    {
        yield 'a document type' => ['<?xml version="1.0"?><!DOCTYPE r [<!ENTITY a "b">]><r>&a;</r>', 'it declares a document type, which is refused'];
        yield 'an external entity' => ['<!DOCTYPE r [<!ENTITY x SYSTEM "file:///etc/passwd">]><r>&x;</r>', 'it declares a document type, which is refused'];
        yield 'a document type that does not parse' => ['<!DOCTYPE r [<!ENTITY a "b"><r/>', 'it declares a document type, which is refused'];
        yield 'a document type in UTF-16' => [self::utf16('<?xml version="1.0" encoding="UTF-16"?><!DOCTYPE r [<!ENTITY a "b">]><r>&a;</r>'), 'it declares a document type, which is refused'];
        yield 'mismatched tags' => ["<r>\n<a></b>\n</r>", 'it is not well-formed (line 2)'];
        yield 'an undefined entity' => ['<r>&nope;</r>', 'it is not well-formed (line 1)'];
        yield 'text only' => ['hello', 'it is not well-formed (line 1)'];
        yield 'empty' => ['', 'it is empty'];
        yield 'two roots' => ['<a/><b/>', 'it is not well-formed (line 1)'];
    }

    #[Test]
    #[DataProvider('malformed')]
    #[Group('fail-closed')]
    public function malformedXmlIsRefused(string $xml, string $reason): void
    {
        $this->expectException(MalformedPayloadException::class);
        $this->expectExceptionMessage("[SER_3522] The \"xml\" payload is malformed: {$reason}.");

        self::engine()->deserialize($xml, 'xml');
    }

    #[Test]
    #[Group('fail-closed')]
    public function parserOptionsDisableExternalEntitiesWhereLibxmlSupportsIt(): void
    {
        $options = (new \ReflectionMethod(XmlEncoder::class, 'parserOptions'))->invoke(null);
        self::assertIsInt($options);
        self::assertSame(LIBXML_NONET, $options & LIBXML_NONET);
        self::assertSame(0, $options & (LIBXML_NOENT | LIBXML_DTDLOAD | LIBXML_DTDVALID));
        if (LIBXML_VERSION >= 21300) {
            self::assertTrue(defined('LIBXML_NO_XXE'));
            self::assertSame(LIBXML_NO_XXE, $options & LIBXML_NO_XXE);
        } else {
            self::assertSame(LIBXML_NONET, $options);
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function libxmlErrorStateIsRestoredAfterARead(): void
    {
        libxml_use_internal_errors(false);

        try {
            self::engine()->deserialize('<r><a></r>', 'xml');
            self::fail('no exception');
        } catch (MalformedPayloadException) {
            self::assertFalse(libxml_use_internal_errors());
            self::assertSame([], libxml_get_errors());
        }

        libxml_use_internal_errors(true);
        self::engine()->deserialize('<r/>', 'xml');
        self::assertTrue(libxml_use_internal_errors(false));
    }

    #[Test]
    public function errorsAlreadyInLibxmlsBufferNeitherConfuseNorSurviveARead(): void
    {
        libxml_use_internal_errors(true);
        (new \DOMDocument())->loadXML("<a>\n\n\n<b></a>");
        self::assertNotSame([], libxml_get_errors());

        try {
            self::engine()->deserialize('<r></x>', 'xml');
            self::fail('no exception');
        } catch (MalformedPayloadException $error) {
            self::assertStringContainsString('(line 1)', $error->getMessage());
            self::assertSame([], libxml_get_errors());
            self::assertTrue(libxml_use_internal_errors(false));
        }
    }

    #[Test]
    public function theEncoderIsUsableOnItsOwn(): void
    {
        $encoder = new XmlEncoder();
        $context = new FormatContext(format: 'xml');

        self::assertSame('xml', $encoder->format());
        self::assertSame(self::DECLARATION . "<root><a>1</a></root>\n", $encoder->encode(['a' => 1], $context));
        self::assertSame(['a' => '1'], $encoder->decode('<root><a>1</a></root>', $context));
    }

    #[Test]
    public function aSharedArrayReferenceIsNotACycle(): void
    {
        $shared = ['n' => 1];
        $data = ['a' => &$shared, 'b' => &$shared];
        self::assertSame(self::DECLARATION . "<root><a><n>1</n></a><b><n>1</n></b></root>\n", (new XmlEncoder())->encode($data, new FormatContext('xml')));
    }

    #[Test]
    #[Group('fail-closed')]
    public function directEncodingRefusesAnActiveReferenceCycle(): void
    {
        $data = [];
        $data['child'] = &$data;

        $this->expectException(UnencodableDataException::class);
        $this->expectExceptionMessage('reference cycle');
        (new XmlEncoder())->encode($data, new FormatContext('xml'));
    }

    #[Test]
    public function writingSupportsTheEngineDepthLimitWithoutPhpRecursion(): void
    {
        $data = ['n' => 'leaf'];
        for ($level = 1; $level < 512; ++$level) {
            $data = ['n' => $data];
        }

        self::assertSame(
            self::DECLARATION . '<root>' . str_repeat('<n>', 512) . 'leaf' . str_repeat('</n>', 512) . '</root>' . "\n",
            self::engine()->serialize($data, 'xml')->payload,
        );
    }

    #[Test]
    #[Group('fail-closed')]
    public function excessiveWriteDepthIsRefusedBeforeTheEncoder(): void
    {
        $data = ['n' => 'leaf'];
        for ($level = 1; $level <= 512; ++$level) {
            $data = ['n' => $data];
        }

        $this->expectException(UnencodableDataException::class);
        $this->expectExceptionMessage('deeper than the depth limit (512)');
        self::engine()->serialize($data, 'xml');
    }

    private static function utf16(string $xml): string
    {
        return "\xFF\xFE" . mb_convert_encoding($xml, 'UTF-16LE', 'UTF-8');
    }

    private static function engine(): SerializerEngine
    {
        return new SerializerEngine();
    }
}
