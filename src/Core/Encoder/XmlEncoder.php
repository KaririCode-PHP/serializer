<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core\Encoder;

use DOMDocument;
use KaririCode\Serializer\Contract\Encoder;
use KaririCode\Serializer\Contract\SerializationContext;
use KaririCode\Serializer\Core\XmlBuilder;
use KaririCode\Serializer\Core\XmlTree;
use KaririCode\Serializer\Exception\InvalidFormatException;
use KaririCode\Serializer\Exception\MalformedPayloadException;

// ── Encoder: XmlEncoder ──────────────────────────────────────────────
// XML 1.0 in UTF-8, read without document types or network access.
// ─────────────────────────────────────────────────────────────────────

/**
 * Writes plain data as an XML document under a root element and reads
 * documents back into the same shape (XmlBuilder and XmlTree): string
 * keys are elements, integer keys <item> elements, '@' keys attributes
 * and '#' an element's text. Reading refuses any document type
 * declaration, so neither external entities (XXE) nor entity expansion
 * can happen, never touches the network, and reports a document that is
 * not well-formed with the line of the first error, never with its
 * text. Values read back as strings.
 *
 * Preconditions: 'root' (an XML name, 'root' unless set) names the
 * document element on writing; 'pretty' indents.
 *
 * Thread-safety: stateless; around each read, libxml's internal-errors
 * setting is saved and restored and its error buffer cleared.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     $engine->serialize(['@id' => 7, 'name' => 'Ana', 'tags' => ['a', 'b']], 'xml')->payload;
 *     // <?xml version="1.0" encoding="UTF-8"?>
 *     // <root id="7"><name>Ana</name><tags><item>a</item><item>b</item></tags></root>
 *
 * References: XML 1.0 (Fifth Edition); OWASP XML External Entity Prevention Cheat Sheet; ADR-005; SPEC-002 §2.
 *
 * @api
 */
final readonly class XmlEncoder implements Encoder
{
    #[\Override]
    public function format(): string
    {
        return 'xml';
    }

    #[\Override]
    public function encode(array $data, SerializationContext $context): string
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        $document->formatOutput = $context->boolParameter('pretty', false);
        $root = XmlBuilder::element($document, $context->stringParameter('root', 'root'))
            ?? throw InvalidFormatException::invalidParameter(format: $context->format, parameter: 'root', expected: 'an XML name', given: 'another string');
        $document->appendChild($root);
        XmlBuilder::fill(element: $root, data: $data, path: '', format: $context->format);

        return (string) $document->saveXML();
    }

    #[\Override]
    public function decode(string $payload, SerializationContext $context): array
    {
        if (str_contains($payload, '<!DOCTYPE')) {
            throw MalformedPayloadException::because(format: $context->format, reason: 'it declares a document type, which is refused');
        }

        $document = self::parse(payload: $payload, format: $context->format);

        if ($document->doctype !== null || $document->documentElement === null) {
            throw MalformedPayloadException::because(format: $context->format, reason: 'it declares a document type, which is refused');
        }

        $value = XmlTree::value($document->documentElement);

        return is_array($value) ? $value : ($value === '' ? [] : ['#' => $value]);
    }

    private static function parse(string $payload, string $format): DOMDocument
    {
        if ($payload === '') {
            throw MalformedPayloadException::because(format: $format, reason: 'it is empty');
        }

        $document = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();

        try {
            $loaded = $document->loadXML($payload, LIBXML_NONET);
            $error = libxml_get_errors()[0] ?? null;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        return $loaded
            ? $document
            : throw MalformedPayloadException::because(format: $format, reason: 'it is not well-formed (line ' . ($error->line ?? 0) . ')');
    }
}
