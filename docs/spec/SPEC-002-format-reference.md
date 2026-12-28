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
| `strict` | bool | false | on reading, refuses what PHP would change (§5) |

| Writing | Reading |
|---|---|
| maps as objects, lists as arrays, `[]` for an empty array | objects as maps, arrays as lists; integers past PHP's range as strings |
| a string or key that is not UTF-8: refused with its path by the default writing flags | a root that is not an object or an array: malformed |
| | a syntax error or nesting past `depth`: malformed; PHP's reason ("Syntax error", "Maximum stack depth exceeded") is in the previous exception, a `JsonException` |

Repeated keys keep the last value unless `strict` is set; `{}` and `[]` both
read as `[]`. Explicit native flag overrides can change the default
encoding semantics; strict reading validates the original input before
applying the native decoding flags.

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

libxml parses with LIBXML_NONET and, when available, LIBXML_NO_XXE;
DTD-loading and entity-substitution options remain disabled. Its
internal-errors setting is restored and its error buffer cleared around
each read. XML writing and query-string writing use unfinished-container
stacks rather than PHP recursion, retaining the engine's depth limit and
refusing active array reference cycles in direct encoder calls.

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
  separator, the enclosure, CR or LF, with the enclosure doubled, or
  when it is empty and alone in its record, a header name included. Such
  a record is two enclosures (`""`), because reading skips a blank line.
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

## 5. Strict JSON and Canonical Text

Not formats of the engine, which works on arrays: static functions over JSON
values (ADR-010). An object is a `ValueObject\JsonObject`, whose public
`$members` holds the values by name; an array is a list.

`Core\StrictJsonReader::read(string $json, int $depth = 512, string $format = 'json')`
returns a `JsonObject`, a list, a string, an int, a float, a bool or null. Any
value may be the root.

| Text | Read as |
|---|---|
| valid JSON (RFC 8259) in UTF-8 | its value, whole |
| an integer in PHP's range | an int; `-0` is 0 |
| a larger integer whose digits a float keeps (`100000000000000000000`) | that float |
| a number with a fraction or an exponent | the nearest float; `-0.0` stays minus zero |
| anything PHP does not parse, or nesting past `depth` | malformed, with PHP's reason in the previous exception |
| an object that repeats a name, compared after its escapes | malformed: "an object repeats a name (at byte N)" |
| any other integer (`12345678901234567890`); a number that would become INF; a number other than zero that would become 0 | malformed: "a number would change when PHP reads it (at byte N)" |

N counts from 0 and is also in `$offset`.

`Core\CanonicalJson::of($value, int $depth = 512)` returns the text that RFC 8785
gives a value:

| Value | Text |
|---|---|
| `JsonObject`, or an array that is not a list | an object, names sorted by their UTF-16 units at every level |
| a list, an empty array | an array, in its order |
| string | UTF-8 as it is; `"`, `\` and U+0000–U+001F escaped, the short escape where there is one, else `\u00xx` in lower case |
| int whose digits a double keeps: every one up to 2^53 either way, and some past it (9007199254740994) | decimal |
| finite float | as ECMAScript writes it: `1` for 1.0, `0` for −0.0, in full from 1e-6 to below 1e21, with an exponent outside (`1e+21`, `1e-7`) |
| bool, null | `true`, `false`, `null` |
| any other int (9007199254740993), INF, NAN, text that is not UTF-8, any other object or type, nesting past `depth` | refused (SER_3521) with its path, under the name `canonical_json` |

| ID | Invariant |
|---|---|
| J-1 | The reader accepts nothing that `json_decode()` refuses, and reads what it accepts to the same values. |
| J-2 | Two texts of one JSON value have one canonical text; `{}` and `[]` have different ones. |
| J-3 | A canonical text, whichever implementation of RFC 8785 wrote it, is read and written again as itself. |
| J-4 | No ini setting and no locale changes the text. |

### 5.1. Opt-in exact numeric observation

[ADR-011](../adr/ADR-011-opt-in-exact-json-number-observation.md) defines
the requirements for an optional strict reading operation. It is not an
available API in Serializer 3.3.0. J-1 through J-4 and all existing
signatures and canonical text remain unchanged.

| ID | Normative requirement for the opt-in operation |
|---|---|
| J-5 | Each numeric value in the validated document has one immutable source observation with the exact number bytes, zero-based byte offset and typed root-relative member path. |
| J-6 | The decoded value and all original strict-reader refusals are unchanged; the result is atomic and never returned for a failed read. |
| J-7 | Integer classification and comparisons against signed integer bounds use original lexemes exactly, without binary64 rounding or exponent-sized allocations. |
| J-8 | The operation requires explicit input-byte and aggregate observation-work budgets; over-budget inputs fail closed with no payload disclosure. |
| J-9 | Existing behavior, canonical digests, compatibility and instruction budgets are preserved and demonstrated by the governed quality and security gates. |

The aggregate observation-work budget counts one unit per numeric token
and one per segment of its path. No new runtime dependency or second
JSON grammar is permitted. Application-specific bounds, binary32
conversion and authorization are outside the Serializer contract. Test
obligations and negatives are specified in ADR-011. The implementation candidate exposes the additive signature
`Core\StrictJsonReader::readObserved(string $json, int $maxInputBytes, int $maxObservationWork, int $depth = 512): ValueObject\ObservedJson`.
`ObservedJson::$value` is the strict decoded value and `$numbers` is a list
of immutable `JsonNumberObservation` instances. Each exposes `path`,
`offset`, `lexeme`, `isInteger(): bool` and
`compareToInteger(int $bound): int` (-1, 0 or 1). Non-positive limits
are refused by the existing parameter-range factory (SER_3504).
Exceeded byte or work limits are refused by
`MalformedPayloadException::jsonInputLimitExceeded()` or
`jsonObservationBudgetExceeded()` (SER_3522).
This documents the implementation candidate; release admission requires
the applicable evidence on the exact candidate.
