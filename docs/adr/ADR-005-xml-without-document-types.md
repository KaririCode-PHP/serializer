# ADR-005: XML without Document Types; Attributes as @, Text as #, Lists as Items

## Status

Accepted — V2.0.0

## Date

2026-11-28

## Context

XML is the format partners send and expect, and the one with the most
ways to go wrong:

- **Entities.** A document type declaration can define external
  entities (file and network reads, XXE) and nested entities that
  expand without bound. 1.1.0 parsed with `new SimpleXMLElement()` and
  `LIBXML_NOCDATA`; the tarball added `LIBXML_NONET`. Neither refused a
  document type.
- **Shape.** Writing turned integer keys into `<item>` elements, but
  reading kept them as an `item` key holding a list, so `['tags' =>
  ['a', 'b']]` came back as `['tags' => ['item' => ['a', 'b']]]`.
  Attributes were dropped on reading and could not be written.
- **Text.** `SimpleXMLElement::addChild()` needed `htmlspecialchars()`
  for `&`, which returned an empty string for text that was not UTF-8;
  a control character made `asXML()` drop the text with a warning; a
  key that was not an XML name produced warnings and a document with no
  root element.
- **Errors.** Messages came from libxml, which quotes the payload.

### Prior Art

- OWASP XML External Entity Prevention Cheat Sheet: disallow DTDs
  entirely where possible; OWASP ASVS 5.0 V1.5.1.
- Symfony XmlEncoder: `@` for attributes, `#` for text.
- XML 1.0 (Fifth Edition) §2.2 (Char) and §2.3 (Name).

## Decision

1. **No document types.** `decode()` refuses a payload containing
   `<!DOCTYPE` before parsing, and a parsed document whose `doctype` is
   set (a declaration in another encoding, such as UTF-16), with
   `MalformedPayloadException`. libxml parses with `LIBXML_NONET` only —
   never `LIBXML_NOENT`, `LIBXML_DTDLOAD` or `LIBXML_PARSEHUGE`.
2. **Errors without text.** libxml's internal-errors setting is saved,
   its buffer cleared before and after the parse, and the setting
   restored; a document that is not well-formed is reported with the
   line of the first error.
3. **One shape both ways** (`Core\XmlBuilder`, `Core\XmlTree`): a string
   key is a child element, an integer key an `<item>` element, a key
   starting with `@` an attribute, the key `#` the element's own text.
   Reading gives an element without attributes or children as its text;
   otherwise attributes, then `#` (when there is more than whitespace),
   then children by name, a repeated name becoming a list; an element
   whose children are all `<item>` is the list of their values.
4. **Valid documents or a refusal.** Elements are built with DOM, text
   through text nodes (which escape markup). A key that is not an XML
   name (a character the Name production forbids, an empty name, a colon
   anywhere but once between two parts), an array where an attribute or
   text needs a scalar, and text that is not UTF-8 or holds a character
   outside XML 1.0's Char throw `UnencodableDataException` with the
   path.
5. The root element is `root` unless `root` names another; values read
   back as strings.

## Consequences

### Positive

- No XXE or entity expansion through this package, whatever libxml's
  defaults are.
- Data written as XML reads back with the same keys, lists and
  attributes.

### Negative

- **Breaking:** documents with a document type are refused, including
  harmless ones; `<item>` siblings and attributes read differently.
- A map with the single key `item` reads back as a list; namespace
  declarations are not read; mixed content keeps its text under `#`,
  joined.

## Alternatives Considered

- **Parse DTDs without loading entities:** relies on libxml's defaults
  and limits staying safe; refusing costs nothing for data exchange.
- **Repeated elements for lists** (`<tags>a</tags><tags>b</tags>`): a
  one-item list would read back as a scalar; `<item>` keeps lists of one
  apart.

## References

- XML 1.0 (Fifth Edition) §2.2, §2.3, §2.8.
- OWASP XML External Entity Prevention Cheat Sheet; OWASP ASVS 5.0
  V1.5.1.
- SPEC-002 §2.
