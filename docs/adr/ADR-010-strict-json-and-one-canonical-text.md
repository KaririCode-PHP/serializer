# ADR-010: Strict JSON, and One Canonical Text per JSON Value

## Status

Accepted — for the next minor release

## Date

2026-12-22

## Context

Two readers of one JSON text can see two values. `json_decode()` keeps the
last of two equal names, and RFC 8259 §4 leaves the behaviour of every
reader open. It also turns an integer past 64 bits into a float, `1e400`
into INF and `1e-400` into 0, with no error. The `json` format inherits the
first: repeated keys keep the last value (SPEC-002 §1).

The AI packages of the ecosystem bind an approval, an authorization and an
idempotency key to the digest of a request (`kariricode/ai-platform`
ADR-002). That needs a text with one meaning, and a value with one text: the
same bytes whatever the order of the names, the white space or the escapes,
in any language. RFC 8785, an informational RFC, defines that text over
I-JSON (RFC 7493), which has no repeated names.

Two facts of PHP get in the way:

- An array cannot tell `{}` from `[]`, or `{"0":"a"}` from `["a"]`. ADR-002
  accepted that for the formats. A digest cannot accept it: two different
  requests would share one.
- `json_encode()` writes floats under the ini setting `serialize_precision`,
  and in PHP's form (`1.0e+25`) instead of ECMAScript's (`1e+25`).

### Prior Art

- The reference implementations of RFC 8785 and their vectors
  (cyberphone/json-canonicalization).
- ADR-002: data is written and read whole, or refused.

## Decision

1. **`Core\StrictJsonReader::read()`** reads one text or refuses it.
   `json_validate()` settles the grammar, the encoding and the depth, so the
   reader accepts nothing that PHP refuses. A walk over the valid text then
   builds the value, and refuses a repeated name, compared after its escapes
   are read, and a number that is not the one written: an integer whose digits
   neither an int nor a float keeps, or a number that would become INF or 0. A
   fraction is read to the nearest float, which RFC 8259 §6 expects of any
   reader. The rules are `MalformedPayloadException::jsonRepeatsAName()` and
   `jsonNumberWouldChange()`, with the byte in `$offset`. The message does not
   quote the name, which is payload text (E-047).
2. **`ValueObject\JsonObject`** is what the reader returns for an object. An
   array comes back as a list.
3. **`Core\CanonicalJson::of()`** writes a value as RFC 8785 says. It takes
   what the reader returned, or null, scalars, arrays and `JsonObject` that the
   application built. It refuses, with the path, an integer whose digits a
   double does not keep (`UnencodableDataException::canonicalIntegerInexact()`),
   such as 9007199254740993, INF and NAN, text that is not UTF-8 and any other
   object. `Core\CanonicalNumber`, internal, takes the shortest digits of a
   float from `sprintf('%.*H', -1, …)`, which no ini setting changes. The text
   is part of the compatibility promise, unlike the other serialized formats
   (Specification §32.3): RFC 8785 fixes it, and stored digests depend on it.
4. **`strict`** is a boolean parameter of the `json` format on reading, false
   unless set. It runs the reader before `json_decode()`, so what it accepts is
   read into the same arrays as without it.
5. **The engine gets no canonical format.** It takes and returns arrays, which
   lose the difference that point 2 keeps, so its digest would not match the
   one of another implementation.
6. **Hashing stays with the caller:** `hash('sha256', CanonicalJson::of($value))`.

The decision was checked on 2026-12-22 with PHP 8.4.28, against sources
outside this repository:

| Source | Result |
|---|---|
| Vectors of the RFC 8785 reference, at `32a4819` | 6 of 6 |
| First 100,000,000 numbers of its generator (`testdata/README.md`) | the SHA-256 it publishes |
| JSONTestSuite at `1ef36fa`, 318 texts | nothing accepted that PHP refuses, and the same values; of the 95 texts a parser must accept, the two that repeat a name are refused on purpose |
| 1,000,000 random integers of up to 41 digits, against Python's `repr(float(n))` | the same ones kept |
| About 3,000,000 random floats of every exponent | each text reads back as the same float, with the same text |

The suites of this package keep the samples of RFC 8785 appendix B, a round
trip over random floats and random spellings of random values.

## Consequences

### Positive

- A digest taken here can be computed again in any language that has RFC 8785,
  and the canonical text another implementation wrote is read and written here
  as itself.
- An empty object can be written: `CanonicalJson::of(new JsonObject())` is `{}`.
- Nothing changes for a caller that does not ask for it.

### Negative

- Strict reading costs about seven times `json_decode()`: 0.76 ms against
  0.10 ms for 16 KB of the README's order (median of 9 runs, PHP 8.4.28 with
  OPcache and no JIT, Xeon at 2.30 GHz). With the engine the text is read
  twice. The canonical text of the same 16 KB takes 0.88 ms, against 0.04 ms
  for `json_encode()`.
- `1` and `1.0` have one canonical text: for RFC 8785 every number is a double.
- Past 2^53 an integer is taken or refused by its digits: 9007199254740994 has
  a canonical text and 9007199254740993 has none. Identifiers of that size
  belong in strings.
- `json` stays lax unless `strict` is set. Making it the default would break
  callers inside 3.x, so that choice waits for 4.0.0.
- `AttributeSerializer::deserialize()` takes no parameters. To hydrate from
  strict JSON, read it with the engine and call `hydrate()`.

## Alternatives Considered

- **A grammar of our own:** `json_validate()` already decides it, and a second
  grammar could accept what PHP refuses.
- **`stdClass` for objects:** it is mutable, and `json_decode()` cannot build one
  for a name that starts with NUL.
- **A `canonical_json` format in the engine:** see point 5.
- **Big integers as strings when strict, as the `json` format reads them:** the
  type of a value would depend on its size.
- **Rounding an integer that a double does not keep, as ECMAScript does:** two
  identifiers would share one text. RFC 8785 appendix D sends such numbers as
  strings.
- **Refusing every integer past 2^53 − 1:** `1152921504606847000`, the text of the
  double 2^60, is one of them, so a text that a conforming implementation wrote
  could not be read and written again.
- **Enums and `SerializableData` in `CanonicalJson`:** what a digest covers is
  better written out by the caller. They can be added later without a break.

## References

- RFC 8259 §4 and §6; RFC 7493 §2.2 and §2.3; RFC 8785 §3.1, §3.2 and
  appendices B and D; ECMA-262, Number::toString.
- [cyberphone/json-canonicalization](https://github.com/cyberphone/json-canonicalization/tree/32a48195b9b20fe67b1795e39e4509f14d860b45)
  and [nst/JSONTestSuite](https://github.com/nst/JSONTestSuite/tree/1ef36fa01286573e846ac449e8683f8833c5b26a).
- [`kariricode/ai-platform` ADR-002](https://github.com/KaririCode-PHP/ai-platform/blob/33be3f74826ca816ccfee004d788216a37194ad2/docs/adr/ADR-002-shared-mechanism-owners.md).
- ADR-002; ADR-009; SPEC-002 §1 and §5; OWASP ASVS 5.0 V1.5.3.
