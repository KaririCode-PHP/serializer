# ADR-009: Specification 4.8.1: One Rule per Named Constructor, Typed Failure Data, a Serialize Lane

## Status

Accepted — V3.1.0; amends ADR-004 (codes and families stay as it set them)

## Date

2026-12-17

## Context

KaririCode Specification 4.8.1 gives a failure class its shape (§8.4,
E-073, E-074): one named constructor per rule, none taking a part of its
text from its caller; what a handler needs in typed properties; a private
constructor, or, where a class inherited the public constructor of its
`kariricode/exception` base, one declared `@deprecated <version> Private in
<next major>` in the next minor release (`kariricode/exception` ADR-006);
the exception built at the line that finds the fault, never by a helper
that returns it; and a message that never repeats a rejected value or a
foreign message (E-047). An inline override of an analyser names the tool
limitation beside it (E-077), and a component on the request path declares
instruction lanes that read what they produce (§13.4, E-078, E-094).

3.0.0 had three named constructors that took a text:
`MalformedPayloadException::because($format, $reason)`, called for eleven
rules, one of which passed `json_decode()`'s own message;
`UnencodableDataException::cannotHold($format, $path, $what)`, for
nineteen, one of which named the pure enum case it met; and
`InvalidFormatException::invalidParameter($format, $parameter, $expected,
$given)`, for nine, two of which put the rejected value in `$given`: an
integer out of its range and the length of a CSV character.
`FormatContext::invalid()` and `CsvReader::malformed()` built exceptions
that their callers threw, so the exceptions reported the helpers' lines.
The seven classes inherited the public constructor of their base, and none
carried typed data. Of twenty-one inline overrides, one gave a reason that
named no tool limitation, the others none, and four changed nothing. Writing and reading payloads, which an application does on
the requests it serves, had no lane.

## Decision

1. **One rule per named constructor.** `InvalidFormatException` gains
   `parameterNotAString()`, `parameterNotABoolean()`,
   `parameterNotAnInteger()`, `parameterOutOfRange()`,
   `csvCharacterInvalid()`, `enclosureSameAsSeparator()`,
   `lineBreakInvalid()`, `xmlRootNotAName()` and
   `jsonFlagsPartialOutput()`; `MalformedPayloadException` gains
   `queryNestsTooDeep()`, `queryAppendsPastTheLastKey()`,
   `csvEnclosureNeverClosed()`, `csvEnclosureFollowedByText()`,
   `csvHeaderRepeatsAName()`, `csvRecordWidthDiffers()`,
   `xmlDeclaresADocumentType()`, `payloadEmpty()`, `xmlNotWellFormed()`,
   `jsonNotParsable()` and `jsonRootNotAContainer()`;
   `UnencodableDataException` gains `queryKeyAmbiguous()`,
   `queryEmptyArray()`, `xmlKeyNotAName()`, `xmlKeyNotAnAttributeName()`,
   `xmlArrayWhereAScalarIsNeeded()`, `xmlTextNotAllowed()`,
   `nestsTooDeep()`, `floatNotFinite()`, `enumCaseWithoutValue()`,
   `objectNotPlain()`, `typeNotEncodable()`, `referenceCycle()`,
   `csvRecordsKeyedByName()`, `csvRecordNotAnArray()`,
   `csvRecordOfAnotherWidth()`, `csvRecordMissesAKey()`,
   `csvRecordHasOtherKeys()`, `csvNestedArray()` and `jsonNotUtf8()`.
   Every call site throws them; `FormatContext::invalid()`,
   `CsvReader::malformed()` and `PlainData::describe()` go, so each
   exception reports the line that found the fault (E-074). The three
   constructors that take a text are deprecated until 4.0.0 and keep their
   3.0.0 behaviour.
2. **No rejected value or foreign message in a message (E-047).** A
   parameter's message names the format, the parameter and what it must be
   (a range keeps its bounds), and for a wrong type the type given, but no
   longer the rejected integer or the length of a CSV character. A JSON
   payload that does not parse says so; `json_decode()`'s own reason
   ("Syntax error", "Maximum stack depth exceeded") stays in the previous
   exception, a `JsonException`, as it already was. A pure enum case is
   named by its enum, not by the case. Positions in a payload (a CSV
   record, an XML line, a field count) and the configured limits stay.
3. **Typed failure data**, `public private(set)`, set after `new self`:
   `InvalidFormatException::$format`, `$parameter`, `$givenType`,
   `$minimum`, `$maximum`; `MalformedPayloadException::$format`, `$record`,
   `$fields`, `$headerFields`, `$payloadLine` (`$line` belongs to
   `Exception`), `$depth`; `UnencodableDataException::$format`, `$path`,
   `$givenType`, `$depth`; `PayloadMismatchException::$path`, `$property`,
   `$givenType`; `InvalidAttributeException::$class`, `$name`;
   `ConfigurationException::$serviceId`, `$resolvedType`;
   `UnsupportedInputException::$givenType`.
4. **Constructors.** The seven classes declare the constructor they
   inherited, with `@deprecated 3.1.0 Private in 4.0.0`.
5. **Inline overrides.** Removing all twenty-one was tried, together and one
   by one: four change nothing and go (`@var mixed $group` of `Serialize`, the
   third `@var mixed $value` of `FormatContext`, `@var DOMAttr $attribute`
   and `@var DOMNode $node` of `XmlTree`, whose imports go with them); each
   of the other seventeen still hides a Psalm or PHPStan error and names the
   limitation: `MixedAssignment` for any mixed value, even one narrowed next
   (fifteen); a value, which neither analyser narrows from the flag kept for
   its key in another array; and a scalar of plain data, which neither can
   tell from a mixed parameter.
6. **A serialize lane.** `serializer-serialize` writes the README's order
   1,000 times per pass as JSON and its items as CSV, and reads the JSON
   back; it reads every result, disables the cycle collector and fails when
   the count of items read back differs from the expected one. Instructions
   per steady pass on PHP 8.4.28, `tools/quality/devkit-instructions.json`:

   | Mode | 3.1.0 (baseline) | 3.0.0, same lane |
   |---|---|---|
   | opcache | 168,308,198 | 168,306,886 |
   | jit | 133,778,683 | 133,792,907 |

   The runs set `opcache.file_update_protection=0` through
   `PHP_INI_SCAN_DIR`: with its default of 2 seconds, Devkit 1.9.0 can count
   about 240,000 more instructions in the first lane of a run.
7. **What waits for 4.0.0.** A class for each failure (`ExceptionShapeTest`
   lists `InvalidFormatException`, which carries four codes), the private
   constructors and the removal of the deprecated named constructors.

## Consequences

- A handler reads the format, the parameter and its bounds, the path, the
  record or line of a payload and the type given from typed properties;
  messages are not part of the compatibility promise (§32.3).
- A 3.0 caller of `new` on the seven classes and of the deprecated named
  constructors keeps working until 4.0.0.
- `composer perf-cachegrind` gates the cost of writing and reading a
  payload, where Valgrind is installed.

## Alternatives Considered

1. **One constructor per exception that takes the rule from an enum** —
   rejected: one constructor would state many rules, and §8.4 asks for one
   rule each.
2. **Keep the helpers that build the exception** — rejected: the exception
   would report the helper's line (E-074), and §8.4 allows no method
   outside an exception that returns one.
3. **Keep `json_decode()`'s reason in the message** — rejected: it is a
   foreign message (E-047); it stays one call away, in the previous
   exception.
4. **Private constructors in 3.1.0** — rejected: `new` on the seven classes
   would break inside 3.x (§32.3).

## References

- KaririCode Specification 4.8.1 §8.4, §13.3, §13.4, §29.2, §32.3; errata
  E-047, E-073, E-074, E-077, E-078, E-094
- `kariricode/exception` SPEC-001 §2.3 and §4; its ADR-006
- ADR-004, ADR-007, ADR-008
