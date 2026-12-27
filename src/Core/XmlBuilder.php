<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core;

use DOMDocument;
use DOMElement;
use DOMException;
use KaririCode\Serializer\Exception\UnencodableDataException;

// ── Core: XmlBuilder ─────────────────────────────────────────────────
// Builds the elements, attributes and text of plain data in a document.
// ─────────────────────────────────────────────────────────────────────

/**
 * Appends plain data to an element: a string key becomes a child
 * element of that name, an integer key an <item> element, a key that
 * starts with '@' an attribute and the key '#' the element's own text;
 * arrays nest, scalars become text as ScalarText writes it, and null an
 * empty element. A key that is not an XML name, an array where an
 * attribute or text needs a scalar, and text that is not UTF-8 or holds
 * a character XML 1.0 forbids are refused with their path, instead of
 * producing a document that does not parse.
 *
 * Preconditions: the data is plain data (PlainData); text goes through
 * DOM text nodes, which escape markup. An active array reference cycle
 * is refused rather than followed indefinitely.
 *
 * Thread-safety: stateless.
 *
 * Side effects: appends nodes to the element it is given.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Core\XmlBuilder;
 * $document = new DOMDocument();
 * $root = $document->appendChild($document->createElement('root'));
 * XmlBuilder::fill($root, ['@id' => 7, 'tags' => ['a', 'b']], '', 'xml');
 * assert($document->saveXML($root) === '<root id="7"><tags><item>a</item><item>b</item></tags></root>');
 * ```
 *
 * References: XML 1.0 (Fifth Edition) §2.2 and §2.3; ADR-005; SPEC-002 §2.
 *
 * @api
 */
final class XmlBuilder
{
    /**
     * @param array<array-key, mixed> $data
     */
    public static function fill(DOMElement $element, array $data, string $path, string $format): void
    {
        /** @var list<array{DOMElement, array<array-key, mixed>, list<array-key>, int, string, ?string}> $parents */
        $parents = [];
        $references = new ActiveArrayReferences();
        $keys = array_keys($data);
        $cursor = 0;

        while (true) {
            if ($cursor === count($keys)) {
                if ($parents === []) {
                    return;
                }

                [$element, $data, $keys, $cursor, $path, $owner] = array_pop($parents);
                $references->release($owner);
                continue;
            }

            $key = $keys[$cursor++];
            $at = PlainData::join($path, $key);
            /** @var mixed $value Psalm reports MixedAssignment for narrowed mixed values (E-077) */
            $value = $data[$key];
            $child = self::write(element: $element, key: $key, value: $value, where: [$at, $format]);

            if ($child === null || !is_array($value)) {
                continue;
            }

            $owner = $references->claim(data: $data, key: $key, path: $at, format: $format);
            $parents[] = [$element, $data, $keys, $cursor, $path, $owner];
            $element = $child;
            $data = $value;
            $keys = array_keys($data);
            $cursor = 0;
            $path = $at;
        }
    }

    /** @param array{string, string} $where */
    private static function write(DOMElement $element, int|string $key, mixed $value, array $where): ?DOMElement
    {
        if ($key === '#') {
            $element->appendChild(self::document($element)->createTextNode(self::text(value: $value, path: $where[0], format: $where[1])));
        } elseif (is_string($key) && str_starts_with($key, '@')) {
            self::attribute(element: $element, name: substr($key, 1), value: $value, where: $where);
        } else {
            return self::child(element: $element, name: is_int($key) ? 'item' : $key, value: $value, where: $where);
        }

        return null;
    }

    /**
     * Creates an element of that name, or returns null when the name is
     * not an XML name: not UTF-8, a character the Name production
     * forbids, or a colon anywhere but once between two parts.
     */
    public static function element(DOMDocument $document, string $name): ?DOMElement
    {
        if (!mb_check_encoding($name, 'UTF-8') || preg_match('/\A[^:]+(?::[^:]+)?\z/', $name) !== 1) {
            return null;
        }

        try {
            return $document->createElement($name);
        } catch (DOMException) {
            return null;
        }
    }

    /**
     * @param array{string, string} $where the path and the format
     */
    private static function child(DOMElement $element, string $name, mixed $value, array $where): DOMElement
    {
        $child = self::element(self::document($element), $name)
            ?? throw UnencodableDataException::xmlKeyNotAName(format: $where[1], path: $where[0]);
        $element->appendChild($child);

        if (!is_array($value) && $value !== null) {
            $child->appendChild(self::document($element)->createTextNode(self::text(value: $value, path: $where[0], format: $where[1])));
        }

        return $child;
    }

    /**
     * @param array{string, string} $where the path and the format
     */
    private static function attribute(DOMElement $element, string $name, mixed $value, array $where): void
    {
        $text = self::text(value: $value, path: $where[0], format: $where[1]);

        if (self::element(self::document($element), $name) === null) {
            throw UnencodableDataException::xmlKeyNotAnAttributeName(format: $where[1], path: $where[0]);
        }

        $element->setAttribute($name, $text);
    }

    private static function text(mixed $value, string $path, string $format): string
    {
        if (!is_scalar($value) && $value !== null) {
            throw UnencodableDataException::xmlArrayWhereAScalarIsNeeded(format: $format, path: $path);
        }

        $text = ScalarText::of($value);

        return preg_match('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', $text) === 0
            ? $text
            : throw UnencodableDataException::xmlTextNotAllowed(format: $format, path: $path);
    }

    private static function document(DOMElement $element): DOMDocument
    {
        /** @var DOMDocument */
        return $element->ownerDocument;
    }
}
