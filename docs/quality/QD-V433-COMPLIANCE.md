# QD-V433-COMPLIANCE: kariricode/serializer 2.0.0

- **Status: PASS** (automated gates)
- **Date:** 2026-12-06 (first recorded 2026-11-28)
- **Component:** kariricode/serializer 2.0.0; kariricode/contract ^2.12 (2.12.1 locked), kariricode/exception ^2.0.3 (2.0.3 locked); ext-dom, ext-libxml, ext-mbstring; kariricode/property-inspector ^3.0 suggested
- **Standards:** KaririCode Spec V4.3.3 §29 (gates) and §32 (supply chain); ARFA 1.3 level 1 (Structural); OWASP ASVS 5.0 level 2
- **Authors:** Walmir Silva <walmir.silva@kariricode.org>

Every automated gate of §29.1 passes, locally (§1) and in CI: run
[47659404937](https://github.com/KaririCode-PHP/serializer/actions/runs/47659404937)
passed the gates on PHP 8.4.28 and the suites on PHP 8.5.13 with the
lowest dependencies (kariricode/contract 2.12.0, kariricode/exception
2.0.2), at `a754ff0`, after the correction below; run
[46986219880](https://github.com/KaririCode-PHP/serializer/actions/runs/46986219880)
had passed them at `607ba4a`, with KaririCode Devkit 1.3.1 (run
46165592977 had confirmed them with 1.2.2). The status turns FAIL if a gate fails. PASS covers
the automated gates (G1, G4, G5, G6); G3 needs a second reviewer (§8).
No score is assigned (E-006). This is the first quality record of the
2.x line: measured with this release's configurations, the September
2026 tarball had 32 PHPStan errors at level max and 58 Psalm errors at
level 1, with no mutation testing.

Corrected on 2026-12-06, before the first tag of 2.0.0:
`AttributeSerializer::hydrate()` and `deserialize()` passed the target
through the inspector, which refuses an annotated property that is not
initialized, so a target without defaults (`#[Serialize] public int
$count;`) was refused with PI_2507 by kariricode/property-inspector
3.0.0; the suite's inspector read such a property as null and did not
show it. The target's declarations are now read from its class, with the
values of its initialized properties only (ADR-003, SPEC-001), the
suite's inspector refuses as the real one does, and the gates below were
measured again.

## 1. Gates (Spec V4.3.3 §29.1)

Measured locally on 2026-11-28 (§2), again on 2026-12-02 with
KaririCode Devkit 1.3.1 and Infection 0.35.10 (ADR-007, amended), and
again on 2026-12-06 after the correction. CI reported the same tests
(399, 3,233 assertions) and the same mutants (908: 879 killed, 2 timed
out, 17 errored, 10 escaped).

| Gate | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Tests | `composer test` | all pass, no warning, notice, deprecation or risky test | 399 tests: unit 366, integration 3 (a request body through a pipeline into a DTO, a DTO in every format and back, a spreadsheet export), conformance 30 | pass |
| Conformance | `composer test-conformance` | all pass | 30 tests: `ArfaConformanceTest` 27 (25 rules and 2 documentation checks, §3), `CodeBlockRegistryTest` 3 | pass |
| PHPStan | `composer phpstan` | level max on `src` and `tests`, strict and PHPUnit rules, cognitive complexity ≤ 15 | 0 errors | pass |
| Psalm | `composer psalm` | level 1 on `src`, no baseline | 0 errors; `#[\Override]` required; `NoInterfaceProperties` suppressed in `psalm.xml` (tool limitation, ADR-007) | pass |
| Coding standard | `composer cs-check` | PER-CS (E-045, E-046) | 0 of 71 files to fix | pass |
| Complexity | `composer complexity`, `composer phpstan` | cyclomatic ≤ 10, nesting ≤ 3, parameters ≤ 4 per method of `src`; cognitive ≤ 15 (§13) | 132 methods; no accepted breach (empty baseline) | pass |
| Mutation | `composer mutation` | MSI ≥ 80 and covered-code MSI ≥ 80 (§19.4) | 908 mutants: 879 killed, 2 timed out, 17 errored, 10 escaped; MSI 98.90 %, covered-code MSI 98.90 %; mutation code coverage 100 % (§7) | pass |
| Security | `composer security` | valid manifest and lock, no advisory, no secret | manifest and lock valid; no advisories in the runtime lock or in `.kcode/composer.lock`; secret scan 0 findings (self-test ok) | pass |

Line coverage of `src` by the unit and integration suites is 100 % (508
of 508 statements; PCOV, `phpunit --coverage-clover`); §29.1 sets no
coverage budget, mutation testing is the gate (§7).

`composer sbom` writes a CycloneDX 1.5 document with 2 runtime components
(kariricode/contract 2.12.1, kariricode/exception 2.0.2).

The README examples were run outside the repository: the quick start as
printed; attribute serialization and deserialization against
kariricode/property-inspector 3.0.0 (`ReflectionPropertyInspector`,
`ReflectionChangeApplier`, readonly DTOs with an enum and a nested DTO);
the pipelines against kariricode/processor-pipeline 2.0.0.
The behaviour the CHANGELOG lists as fixed was reproduced on 1.1.0 and
on the tarball before it was written down.

On 2026-12-06 hydration ran again against kariricode/property-inspector
3.0.0, with a target whose declared properties are not initialized: it
is hydrated where the payload has values, its other properties stay
uninitialized, and a nested DTO the target holds is still filled.

## 2. Environment and Metadata

| Item | Value |
|---|---|
| Runtime | PHP 8.4.28 CLI, PCOV, libxml 2.9.14 |
| Toolchain | KaririCode Devkit 1.3.1 with the root configs (ADR-007): PHPUnit 11.5.56, PHPStan 2.3.7 with phpstan-strict-rules 2.1.2 and phpstan-phpunit 2.1.4, Psalm 6.19.1, PHP-CS-Fixer 3.95.27, Infection 0.35.10, tomasvotruba/cognitive-complexity 1.2.0; `kcode complexity`, `kcode secret:scan` and `kcode sbom` from the devkit, no copies in `tools/` |
| Lock | `composer.lock` resolved from Packagist with a clean Composer home; no path repository |
| `extra.kariricode` (gate G4, errata E-044) | `arfa` 1.3 level 1, `asvs` 5.0 level 2, `spec` 4.3.3, `error-code-range` SER 3500–3599 |
| Error codes | `SerializerCode`, 10 codes in 3501–3560, prefix SER; the installed kariricode/exception 2.0.3, the lowest version allowed, lists the block as claimed, with its codes (§8) |

## 3. Conformance Rules (§29.2)

`tests/Conformance/ArfaConformanceTest.php`; all 27 pass.

| Rule | Reference |
|---|---|
| Every source file is strict and declares exactly one named type | §25, PSR-4 |
| Docblocks meet the five comment criteria (C1 summary; Preconditions, Thread-safety, Side effects, Example, References) | §17 |
| Section markers are 72 columns wide (sources and tests) | §25 |
| Concrete classes are final | §5 |
| Values (6 listed: the attribute, the settings, the format context, events and the result) are final readonly | §5.2 |
| Readonly classes declare no property hooks, nor `readonly` again inside | E-040 |
| Class constants are typed | §25 |
| Inheritance inside the package is at most two levels deep | §18 |
| No type keeps mutable static state | §5 |
| Names and methods avoid the forbidden patterns (Interface suffix, Manager/Helper/Util, toArray/fromArray/jsonSerialize, magic accessors) | §18, E-001 |
| Public methods are not bare getters (no parameter) or setters (one parameter) | §18 |
| Regular expressions anchor the end with `\z`, never `$` | §24 |
| Call sites with three or more arguments name them (the printf family and calls of a callable the application supplies are exempt) | §30 |
| Contracts are interfaces (3) | §5, §31 |
| Enums are pure unless an external contract reads the value (`SerializerCode`), with the justification written down; `Operation` is pure | E-003 |
| Every directory is a namespace segment | PSR-4 |
| Error codes are unique and inside the reserved block | §8 |
| Exceptions are built only by their named constructors; nothing throws an uncoded exception | §8 |
| Every concrete exception belongs to exactly one contract family, implements the package marker and extends a kariricode/exception base | §8.4 |
| `composer.json` declares the ARFA, ASVS and Spec versions and the code range; the runtime is PHP, its dom, libxml and mbstring extensions, kariricode/contract and kariricode/exception; property-inspector is suggested; no `require-dev` | §29.3 G4, E-044, §31 |
| kariricode/contract and kariricode/exception namespaces are imported only where they belong (`SerializableData` by `PlainData`, Inspection by the attribute classes and the provider, the Runtime family by `AttributeSerializer`, DI by the provider, Processor and Serializer by the integrations, the exception bases by `Exception\`) | §31 |
| The 4 encoders are final readonly and implement `Encoder` | §5.2, ADR-001 |
| `object` parameters only where the kariricode/contract Inspection ports have them and on the paths of `AttributeSerializer` that walk and copy DTOs | §30, ADR-003 |
| `composer.json` exposes the eight quality gates | §29.1 |
| Supply chain is pinned: lock committed, CI actions by commit SHA | §32 |

Two further tests check the documentation: 8 ADRs with the seven
canonical sections, this record's status line, the SECURITY.md sections
and the CHANGELOG headings; and that the README, SECURITY.md,
CONTRIBUTING.md, the ADRs, the SPECs, this record and the sources cite
Spec V4.3.3.

`CodeBlockRegistryTest` checks that `SerializerCode` is a valid code
table, that the installed CODE-BLOCKS.md leaves 3500–3599 and the prefix
SER to this package (and, where it lists the block, that the row
matches), and the documented sub-ranges.

## 4. Error Model (§8)

Every exception implements the marker `SerializerException`, which
declares `$errorCode` (ADR-004): `InvalidFormatException`
(Configuration; 3501–3504), `InvalidAttributeException` (Configuration;
3505), `UnencodableDataException` (Validation; 3521),
`MalformedPayloadException` (Protocol; 3522), `PayloadMismatchException`
(Validation; 3523), `ConfigurationException` (Configuration; 3540) and
`UnsupportedInputException` (Validation; 3560). `getCode()` is the
`SerializerCode` number; messages start with `[SER_<code>]`, quote
identifiers and paths, and never contain values or payload text.

## 5. Security Controls (ASVS 5.0, level 2 declared)

| Control | Test |
|---|---|
| XML without document types or network access (V1.5.1) | `XmlEncoderTest::malformedXmlIsRefused` |
| Decoders return arrays only; DTOs are copies of a target (V1.5.2) | the `read` cases of each encoder suite, `AttributeSerializerTest` |
| Declared properties only, per group, without coercion (V15.3.3) | `AttributeSerializerTest`, `PropertyTypeTest` |
| Plain data or a refusal (V2.2.1) | `SerializerEngineTest`, the `unencodable` cases of each encoder suite |
| CSV per RFC 4180 and formula escaping (V1.2.10) | `CsvEncoderTest`, `ApiRoundTripTest::anExportIsWrittenForSpreadsheetsAndReadBack` |
| Messages without values (V16.2.5) | `ExceptionsTest` |
| No shared state; libxml restored (V15.4) | `XmlEncoderTest` (the libxml tests), the conformance rule on static state |
| No secrets committed | `kcode secret:scan` and its self-test |

SECURITY.md keeps the threat model, the residual risks and the
supply-chain controls.

## 6. Judgment Calls

| Topic | Decision | Reason |
|---|---|---|
| Base | the tarball's code with a new suite written from 1.1.0's cases, as 2.0.0 | the tarball read CSV with quoted line breaks, parsed XML without network access and emitted its events; 1.1.0 had the larger suite; 1.1.0 is published, so the new line is a major |
| Objects in data | backed enums and `SerializableData` only; the rest refused | choosing date and string forms is kariricode/normalizer's job (ADR-002) |
| `#[Serialize]` | opt-in; `deserialize()` into a copy of a target, types checked | publishing or setting undeclared properties is the mass-assignment class of bug (ADR-003) |
| Coercion | none, except a backed enum from its case value | reflection writes in coercive mode, so "false" would become true (ADR-003) |
| XML | no document types; `@`, `#` and `<item>` both ways | XXE and entity expansion; data must read back as written (ADR-005) |
| CSV | an RFC 4180 reader of its own and a writer of its own | `fgetcsv()` accepts what RFC 4180 does not and `fputcsv()` quotes spaces and writes "Array" (ADR-008) |
| Query strings | a parser of its own | `parse_str()` mangles names and drops variables (ADR-008) |
| Booleans in text | `true` and `false` in XML, CSV and query strings | one rule for the three; `false` was an empty string or `0` |
| `depth` | arrays, the root being level 1, as `json_encode()` counts; `json_decode()` gets one more | one meaning for every format |
| Extensions | ext-dom, ext-libxml and ext-mbstring declared in `require` | the encoders use them; Composer checks the platform |
| Code block | 3500–3599 under SER, the lowest free block after TRF | registry rule 3 |
| Psalm | `NoInterfaceProperties` suppressed | Psalm 6.19 does not model PHP 8.4 interface properties; PHPStan and PHP check them (ADR-007) |
| PER-CS 3.1 | checked with `@PER-CS3.0` | PHP-CS-Fixer 3.95 implements 3.0 (E-046) |

## 7. Mutation Testing

Infection 0.35.10 with `infection.json5`: every default mutator on `src`,
the unit and integration suites, only the test cases that cover each
mutant, a 5 s time-out. Timed-out and errored mutants count as detected.

| Run | Since the previous run | Mutants | Escaped | MSI | Covered-code MSI |
|---|---|---|---|---|---|
| 1 | first measurement, after the rework | 898 | 30 | 96.66 % | 96.66 % |
| 2 | tests at the default `depth` of 512 and at both ends of its range for JSON and query strings, a multi-key deserialization in the engine suite, a malformed document type, errors already in libxml's buffer, a nested array in a map record without a header; the CSV message for a missing key names it by path; `ScalarText` without the null arm, which the cast covers; the query parser's segment list named; `XmlTree` tells lists by value, not by `isset()`; libxml's buffer cleared before parsing too | 897 | 10 | 98.89 % | 98.89 % |
| 3 | NUL among the characters `escape_formulas` escapes (ASVS 5.0 V1.2.10); documentation | 897 | 10 | 98.89 % | 98.89 % |
| 4 | toolchain: KaririCode Devkit 1.3.1, Infection 0.35.10 (more mutants end as errors, fewer as time-outs; the same 10 escape); no change to `src` | 897 | 10 | 98.89 % | 98.89 % |
| 5 | the target's declarations read from its class (`SerializedProperties::of()`); tests of a target with uninitialized properties, of a nested DTO the target does not hold yet, of the inspector's refusal on an object to serialize, of declarations read from the class | 908 | 10 | 98.90 % | 98.90 % |

Run 5 is this record's. The escaped mutants are equivalent:

| File | Escaped | Why equivalent |
|---|---|---|
| `Core/SerializerEngine.php` | 2 | the divisor that turns nanoseconds into milliseconds, 1,000,000, changed by one: the duration moves by one part per million |
| `Core/CsvReader.php` | 1 | the stop characters of `strcspn()` concatenated in the other order: a set of characters has no order |
| `Encoder/CsvEncoder.php` | 2 | the characters of `strpbrk()` concatenated in another order, for the same reason |
| `Core/PropertyType.php` | 1 | the `(string)` cast of `get_parent_class()`: a property typed `parent` exists only in a class that has one, so the call never returns false |
| `Encoder/JsonEncoder.php` | 1 | the cap of `json_decode()`'s depth, 2147483647, lowered by one: only a payload nested two billion levels deep tells them apart |
| `Encoder/XmlEncoder.php` | 3 | the `try`/`finally` around the parse unwrapped (nothing in it throws: libxml reports failures as false, and the empty payload that would raise a `ValueError` is refused first; the `finally` keeps libxml's state should a later PHP throw), and the line `0` written when a failed parse recorded no error, which libxml never does |

## 8. Open Items

| # | Item | Closes when |
|---|---|---|
| 1 | G3: independent review for P0 findings | a second reviewer signs off |
| 2 | Closed 2026-12-06: kariricode/exception 2.0.3 lists SER 3500–3599 as claimed, with its codes; `composer.json` requires ^2.0.3, the lock holds 2.0.3, and `CodeBlockRegistryTest` requires the claim (the runs cited above used 2.0.2) | closed |
| 3 | Release v2.0.0; Packagist is auto-updated and serves 1.1.0 until then | the maintainer tags the release |
| 4 | Escaped mutants (§7) | each is killed by a test or stays documented as equivalent |
