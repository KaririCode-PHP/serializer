# SPEC-002: KaririCode\Serializer 2.0 — Format Reference

- **Version:** 2.0.0
- **Formats:** 4, all registered by `InMemoryEncoderRegistry::withDefaults()`

Every encoder receives plain data (SPEC-001 §3), refuses what its
format cannot hold with `UnencodableDataException` (SER_3521) and the
path, refuses a payload that breaks its grammar with
`MalformedPayloadException` (SER_3522), and reads its parameters
through the typed readers, so a wrong type or value throws
`InvalidFormatException` (SER_3504). The text formats write scalars
with `Core\ScalarText`:

| Value | Text |
|---|---|
| null | empty |
| true, false | `true`, `false` |
| int | decimal |
| float | the shortest form that reads back as the same float, `.0` when integral (`1.0`, `0.30000000000000004`, `1.0E+25`) |
| string | unchanged |

## 1. JSON

Format `json`, RFC 8259.

| Parameter | Type | Default | Effect |
|---|---|---|---|
| `pretty` | bool | false | adds JSON_PRETTY_PRINT on writing |
| `flags` | int | writing: JSON_UNESCAPED_UNICODE \| JSON_UNESCAPED_SLASHES \| JSON_PRESERVE_ZERO_FRACTION; reading: JSON_BIGINT_AS_STRING | replaces the default flags; JSON_THROW_ON_ERROR is always added; JSON_PARTIAL_OUTPUT_ON_ERROR is refused on writing |
| `depth` | int 1–2147483647 | 512 | arrays nested, the root being level 1, on both sides |

| Writing | Reading |
|---|---|
| maps as objects, lists as arrays, `[]` for an empty array | objects as maps, arrays as lists; integers past PHP's range as strings |
| a string or key that is not UTF-8: refused with its path | a root that is not an object or an array: malformed |
| | a syntax error or nesting past `depth`: malformed; PHP's reason ("Syntax error", "Maximum stack depth exceeded") is in the previous exception, a `JsonException` |

Repeated keys keep the last value; `{}` and `[]` both read as `[]`.

## 2. XML

Format `xml`, XML 1.0 in UTF-8 (ADR-005).

| Parameter | Type | Default | Effect |
|---|---|---|---|
| `root` | string, an XML name | `root` | the document element on writing |
| `pretty` | bool | false | indents on writing |

| Key | Written as | Read from |
|---|---|---|
| a string | a child element of that name | a child element |
| an integer | an `<item>` element | `<item>` siblings, when they are an element's only children: a list |
| `@name` | an attribute | an attribute |
| `#` | the element's own text | text beside child elements or attributes, when not whitespace only |

Writing: arrays nest, scalars become text, null an empty element. A key
that is not an XML name (not UTF-8, a character the Name production
forbids, empty, a colon anywhere but once between two parts), an array
in an attribute or as `#`, and text that is not UTF-8 or holds a
character outside XML 1.0's Char (U+0009, U+000A, U+000D, U+0020–U+D7FF,
U+E000–U+FFFD, U+10000–U+10FFFF) are refused. Output starts with
`<?xml version="1.0" encoding="UTF-8"?>`.

Reading: an element with neither attributes nor child elements is its
text; otherwise a map of `@` attributes, then `#`, then children by
name, a repeated name becoming a list. Values are strings. A root with
text only reads as `['#' => text]`, an empty root as `[]`. Comments,
processing instructions and namespace declarations are skipped; CDATA
is text.

| Malformed payload | Reason |
|---|---|
| any document type declaration, in any encoding | "it declares a document type, which is refused" |
| not well-formed (mismatched tags, undefined entities, two roots, text only) | "it is not well-formed (line N)" |
| empty | "it is empty" |

libxml parses with LIBXML_NONET only; its internal-errors setting is
restored and its error buffer cleared around each read.

## 3. CSV

Format `csv`, RFC 4180 (ADR-008).

| Parameter | Type | Default | Effect |
|---|---|---|---|
| `separator` | one byte, not a line break | `,` | both sides |
| `enclosure` | one byte, not a line break, not the separator | `"` | both sides |
| `header` | bool | true | the first record names the fields |
| `line_break` | "\r\n" or "\n" | "\r\n" | ends each record on writing |
| `escape_formulas` | bool | false | prefixes `'` to string fields starting with `=`, `+`, `-`, `@`, tab, CR or NUL, on writing |
| `bom` | bool | false | writes a UTF-8 BOM first |

Writing takes a list of records:

- With `header`, the first record's keys are the header; every record
  must have the same keys (in any order), written in the header's order.
- Without, every record must have the first one's width; keys are
  ignored.
- Fields hold scalars; a field is quoted only when it holds the
  separator, the enclosure, CR or LF, with the enclosure doubled.
- An empty list writes an empty string, with no BOM.

| Refused (SER_3521) | Path |
|---|---|
| records keyed by name (not a list) | the root |
| a record that is not an array | its index |
| a record without one of the first record's keys | index.key |
| a record with keys the first record does not have | its index |
| a record of another width than the first (no header) | its index |
| a nested array in a field | index.key |

Reading: records end at CRLF, LF or CR; quoted fields keep separators,
line breaks and doubled enclosures; blank lines and a leading BOM are
skipped; a trailing separator adds an empty field. With `header`,
records become maps from the header's names (numeric names become
integer keys, as PHP arrays do); a header alone gives `[]`. Without,
records are lists and may differ in width.

| Malformed payload | Reason |
|---|---|
| an enclosure never closed | "in record N, an enclosure is never closed" |
| a character after a closing enclosure other than a separator or a line break | "in record N, a closing enclosure is followed by …" |
| repeated header names | "the header repeats a name" |
| a record of another width than the header | "record N has X fields, the header Y" |

## 4. Query String

Format `query_string`, application/x-www-form-urlencoded (ADR-008).

| Parameter | Type | Default | Effect |
|---|---|---|---|
| `depth` | int 1–2147483647 | 512 | levels a name may nest on reading, the name being level 1 |

Writing: pairs `name=value` joined by `&`, names and values
percent-encoded per RFC 3986 (`~` stays, space is `%20`); nesting by
brackets, encoded as `%5B` and `%5D` (`f%5Btags%5D%5B0%5D=a`).

| Refused (SER_3521) | Why |
|---|---|
| an empty nested array | a query string cannot hold one |
| an empty key, or a key holding `[` or `]` | it would read back as nesting |

Reading (`Core\QueryStringParser`): pairs split at `&` (empty ones
skipped), each at its first `=` (a pair without one has an empty
value), both sides decoded with `+` as a space; `name[a][b]` nests,
`name[]` appends. Names keep dots and spaces; a name whose brackets do
not form `base[…]…[…]` exactly is a literal key; a repeated name keeps
the last value, and a value and an array at one name replace each other
in order. Values are strings; numeric names become integer keys.

| Malformed payload | Reason |
|---|---|
| a name nested past `depth` | "a name nests deeper than the depth limit (N)" |
| `name[]` after the largest integer key | "a name appends past the largest integer key" |
