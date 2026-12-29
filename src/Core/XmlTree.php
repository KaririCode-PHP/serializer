<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core;

use DOMElement;
use DOMText;

// ── Core: XmlTree ────────────────────────────────────────────────────
// Reads an element's attributes, children and text into plain data.
// ─────────────────────────────────────────────────────────────────────

/**
 * Turns an element into what XmlBuilder writes, so XML read back has
 * the shape it was written with: an element with neither attributes nor
 * child elements is its text; otherwise a map of '@'-prefixed
 * attributes, then its text under '#' when it holds more than
 * whitespace, then child elements by name (a name that repeats becomes a
 * list). An element whose children are all <item> elements is the list
 * of their values. Values are strings: XML has no other type. Comments,
 * processing instructions and namespace declarations are skipped.
 *
 * Preconditions: the element comes from a parsed document without a
 * document type.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Core\XmlTree;
 * $document = new DOMDocument();
 * $document->loadXML('<root id="7"><tags><item>a</item></tags></root>');
 * assert(XmlTree::value($document->documentElement) === ['@id' => '7', 'tags' => ['a']]);
 * ```
 *
 * References: ADR-005; SPEC-002 §2.
 *
 * @api
 */
final class XmlTree
{
    /**
     * @return string|array<array-key, mixed>
     */
    public static function value(DOMElement $element): string|array
    {
        $attributes = [];
        $children = [];
        $text = '';

        foreach ($element->attributes as $attribute) {
            $attributes['@' . $attribute->nodeName] = $attribute->value;
        }

        foreach ($element->childNodes as $node) {
            if ($node instanceof DOMElement) {
                $children[] = [$node->nodeName, self::value($node)];
            } elseif ($node instanceof DOMText) {
                $text .= $node->data;
            }
        }

        return $attributes === [] && $children === [] ? $text : self::map(attributes: $attributes, children: $children, text: $text);
    }

    /**
     * @param array<string, string>                                 $attributes
     * @param list<array{string, string|array<array-key, mixed>}>     $children
     *
     * @return array<array-key, mixed>
     */
    private static function map(array $attributes, array $children, string $text): array
    {
        $names = array_column($children, 0);

        if ($attributes === [] && trim($text) === '' && array_unique($names) === ['item']) {
            return array_column($children, 1);
        }

        $map = trim($text) === '' ? $attributes : $attributes + ['#' => $text];
        $values = [];

        foreach ($children as [$name, $value]) {
            $values[$name][] = $value;
        }

        foreach ($values as $name => $repeated) {
            $map[$name] = count($repeated) === 1 ? $repeated[0] : $repeated;
        }

        return $map;
    }
}
