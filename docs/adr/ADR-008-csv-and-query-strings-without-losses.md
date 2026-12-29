# ADR-008: CSV per RFC 4180 and Query Strings without parse_str()

## Status

Accepted — V2.0.0; amended 2026-12-28 for 5.1.0 (decisions 2 and 4)

## Date

2026-11-28

## Context

CSV and query strings are the formats where PHP's own functions lose
data quietly.

**CSV.** 1.1.0 split the payload at line breaks and parsed each line
with `str_getcsv()` and a backslash escape RFC 4180 does not have, so a
quoted line break broke the record; a record wider than the header made
`array_combine()` throw a `ValueError`, a narrower one was padded. The
tarball read with `fgetcsv()` (quoted line breaks kept) but cut wide
records and padded narrow ones. Writing used `fputcsv()`: nested arrays
became "Array" with a warning, `false` an empty field, floats were
rounded, records with other keys were written under the first record's
header, and lines ended in "\n". Nothing guarded against formula
injection when the file is opened in a spreadsheet.

**Query strings.** Reading used `parse_str()`, which turns dots and
spaces in names into underscores ("user.name" becomes "user_name"),
silently drops variables past `max_input_vars` and nesting past
`max_input_nesting_level`, and ignores names it cannot parse. Writing
used `http_build_query()`, which leaves out null values and empty
arrays and rounds floats.

### Prior Art

- RFC 4180; kariricode/transformer ADR-008 and its `CsvReader`.
- OWASP CSV Injection; OWASP ASVS 5.0 V1.2.10.
- WHATWG URL Standard, application/x-www-form-urlencoded; RFC 3986
  §2.1.

## Decision

1. **Reading CSV.** `Core\CsvReader` (the transformer's reader, with
   errors) reads RFC 4180 in one pass: quoted fields keep separators,
   line breaks and doubled enclosures; records end at CRLF, LF or CR;
   blank lines and a leading BOM are skipped. An enclosure never closed,
   or a character after a closing enclosure, throws
   `MalformedPayloadException` naming the record. With `header` (the
   default), repeated names and records of another width are malformed;
   a header alone gives an empty list.
2. **Writing CSV.** The data is a list of records. With a header, the
   first record's keys are the header and every record must have the
   same keys, written in the header's order; without, the first
   record's width. Fields hold scalars (`ScalarText`); a field is
   quoted only when it holds the separator, the enclosure or a line
   break, with the enclosure doubled; records end with CRLF unless
   `line_break` is "\n". `bom` writes a UTF-8 BOM; `escape_formulas`
   prefixes ' to string fields starting with =, +, -, @, tab, CR or NUL.
   Anything else is `UnencodableDataException` with the path.
3. **Separators.** `separator` and `enclosure` are different single
   bytes, neither a line break, checked on both sides.
4. **Reading query strings.** `Core\QueryStringParser` splits at `&`,
   each pair at its first `=`, decodes form-urlencoded (`+` is a space),
   and reads `name[a][]` as nesting the way PHP does; names keep dots
   and spaces, a name with unbalanced brackets stays a literal key,
   nothing is dropped, a name nested past `depth` (512 levels, the name
   included) is malformed, and appending past the largest integer key is
   malformed instead of a PHP `Error`. A repeated name keeps the last
   value, as in PHP.
5. **Writing query strings.** Pairs are built by the encoder, RFC 3986
   percent-encoding names and values, brackets as `%5B%5D`; scalars as
   `ScalarText` writes them (null as an empty value). An empty array, an
   empty key and a key holding a bracket — which would read back as
   nesting — are refused.

Amended 2026-12-28, decision 2: a field that is empty and alone in its
record, a header name included, is written as two enclosures. It was a
blank line before, which reading skips, so the record was lost.

Amended 2026-12-28, decision 4: the depth limit holds for every name. Up
to 5.0.0 a regular expression read the brackets. It gave up on a name
with tens of thousands of pairs, and the name became one flat key
instead of being refused. The brackets are now counted without it, so
such a name is refused, or nests when `depth` allows it. This is an
exception to the compatibility promise (KaririCode Specification 4.11.0
§32.3), because 5.1.0 refuses names that 5.0.0 read. It does not wait
for 6.0: decision 4 already set the limit, and the flat key was a wrong
result. The README names it under *Compatibility*.

## Consequences

### Positive

- Uploaded CSV with quoted line breaks reads correctly, and a ragged
  file is reported, not misaligned; exports are RFC 4180 and safe to
  open when asked.
- Query strings read back with the names they were written with.

### Negative

- **Breaking:** CSV output changes (CRLF, minimal quoting, `true` and
  `false`); records with other keys and nested arrays throw; query
  strings write booleans as `true` and `false`.
- Formula escaping changes the data, so it is off by default and does
  not unescape on reading.

## Alternatives Considered

- **Keep `fgetcsv()`:** it accepts text RFC 4180 does not (an enclosure
  in the middle of a quoted field) and reports nothing about where a
  file goes wrong.
- **Raise `max_input_vars` for `parse_str()`:** still mangles names and
  depends on php.ini.

## References

- RFC 4180; RFC 3986 §2.1; WHATWG URL Standard.
- OWASP CSV Injection; OWASP ASVS 5.0 V1.2.10.
- kariricode/transformer ADR-008.
- SPEC-002 §3, §4.
