# Specification 4.10.0 conformance disposition

Scope: runtime source at `cc92f092c1d98a7cddea5fae158710377ce4813c`,
with documentation-only successor
`41ecd540b573fcf8fc58f5dc14b2d4068e55f8fb`. Source, lock and test
files are unchanged between the two. This is an engineering review,
not an independent reviewer sign-off or release certificate.

The signed Specification 4.10.0, ARFA 1.3 Core, DevKit 1.13.0 and
[exact runtime QD](QD-V4100-COMPLIANCE.md) are the normative and
measured references. All listed executable conformance tests ran under
DevKit quality on the runtime and documentation candidates.

## Section 29.2 rules

| Requirement | Evidence and disposition |
|---|---|
| Domain objects do not expose serialization, reconstruction or mutation methods | PASS: `ArfaConformanceTest::namesAndMethodsAvoidTheForbiddenPatterns`, `publicMethodsAreNotAccessors`. The library operates on plain format data or a caller-supplied target, not domain-entity repositories; `AttributeSerializerTest` verifies copy semantics. |
| Capability interface names and no Manager/Helper/Util | PASS: `namesAndMethodsAvoidTheForbiddenPatterns`, `contractsAreInterfaces`. |
| Readonly hooks and backed value state | PASS: `readonlyClassesDeclareNoPropertyHooksPerErrataE040`, `valuesAreFinalReadonly`, `ExceptionShapeTest::eachFactoryInitializesImmutableDiagnosticProperties`. |
| Names do not contradict declarations | PASS: `ExceptionShapeTest::namesDoNotContradictTheirDeclarations`, accessor checks. |
| Test names and attributes | PASS: `TestNamesTest::everyTestCarriesTheAttributeAndNoPrefix`. |
| No state-intercepting magic methods | PASS: forbidden-method conformance check; ordinary constructors initialize typed state. |
| No exception for expected domain outcome | NOT_APPLICABLE to domain decisions: no payment, authorization or workflow outcome is modelled. Grammar and structural input rejection are the explicit Serializer contract (SPEC-001, SPEC-002), not a business-decision Result. |
| Concrete exception family, finality, private constructor, one code, fixed texts and call site | PASS: `ExceptionShapeTest` and `CodeBlockRegistryTest` cover the exact candidate's eleven exception classes and codes. |
| Dependency failure family | PASS for reviewed execution boundary: `AttributeSerializerTest::anApplierFailureIsNotAClientFault` checks `Category::of()`, original cause, target isolation and sanitized message. Native JSON grammar errors remain input faults; direct native encode failures are classified by native code before diagnostics. |
| No fail-open catch | PASS for exercised paths: 185 fail-closed tests / 481 assertions under independently verified G6. Source catches in JSON reading/writing, XML construction and property application either reject or preserve the appropriate cause; no fallback accepts rejected input. |
| No mutable static/global state | PASS: `noTypeKeepsMutableStaticState`; `XmlEncoderTest` restores the native libxml error flag and clears its buffer. |
| No primitive obsession | PASS for reviewed boundary: array/string/mixed values represent PHP serialization formats, not domain identities. `SerializationContext`, `SerializationResult`, numeric observations and exception diagnostics express semantic state, and object parameters are restricted by `objectParametersAreTheInspectionPortsAcceptedDeviation`. |
| Inheritance depth and complexity | PASS: `inheritanceInsideThePackageIsAtMostTwoLevelsDeep`, 240 methods and zero accepted complexity breaches, zero algorithmic findings. The admitted DevKit cognitive-complexity dependency is under maintenance review in DevKit issue 115; no threshold was reduced. |
| Cross-package connascence limited to Name/Type | PASS for reviewed imports and declared contracts: `ecosystemPackagesAreImportedOnlyWhereTheyBelong`, `stableTypesExposeOnlyStableOrNativeTypes`, contract and minimum dependency CI. External behavior is exercised by the native contract ports, not by assumptions about dependency internals. |
| Public API tiers and references | PASS: `eachPublishedTypeDeclaresExactlyOneCompatibilityTier`, `stableTypesExposeOnlyStableOrNativeTypes`, documentation reference verification. |

## Section 18 antipatterns

The automated checks above cover domain serialization methods,
magic accessors, mismatched names, hook restrictions, capability names,
deep inheritance, dependency failure taxonomy, exception factories,
mutable static state and fail-open behavior. In addition:

| Antipattern | Engineering disposition |
|---|---|
| Separate Factory wrapping construction | No such package type; composition occurs through the service provider and explicit registry. |
| Anemic entity | No domain entities; immutable value/result/diagnostic objects are appropriate library roles. |
| Magic numbers and string flags | Format names, grammar tokens and protocol-specific numeric bounds are literal boundary data. Stable codes are backed enum cases and configured parameters use typed readers; algorithmic limit tests exercise exact boundaries. |
| Suppression hiding analysis findings | Psalm's existing `NoInterfaceProperties` handler explicitly documents the PHP 8.4 tool limitation; native PHP and PHPStan verify the interface properties. No new suppression, baseline or exclusion was added. |
| Hardcoded secrets | Exact candidate secret scan and independent G6 passed with no findings. |
| Arrays as domain return types | Serialized and parsed plain data are the format boundary. Semantic results and observations use typed immutable objects; the library does not return domain aggregate state. |
| God object inferred from line count | Responsibilities are separated among encoders, grammar readers, plain-data conversion, attributed-object traversal, property inspection/application ports and registry. Formal per-method budgets pass; line count alone is not a conformance metric. |

## Subsequent independent engineering review (2026-12-27)

The exact `70908c9` candidate ordinary CI and owner G6 pilot both passed.
The new admitted toolchain retains the 1.3.0 cognitive-complexity
reference and removes the abandoned package; the historical toolchain
maintenance finding no longer applies to its lock.

An independent code inspection found stale registry exception,
property-inspector compatibility and XML parser descriptions and
reproduced legal-depth XML and query-string writes raising Xdebug's
raw nesting Error. The bounded-stack corrections and targeted regression
tests are included in this candidate; any subsequent revision still needs
its own evidence. Automated documentation tools complement, but do not
replace, a maintainer content review. This is independent engineering
evidence, not an assertion of human G2 or G3 acceptance.

## Independent review still required

G2: C1–C5 marker tests and documentation tools verify structural
presence, 50 runnable examples and references. The content criteria
(role, prerequisites/thread-safety, side effects, example and normative
references) still need an independent human review; they are not
automated scores.

G3: the maintainer reviewed the incremental SER_3524 diff and performed
a syntax check, with no reported defect. Earlier independent reviews
covered the iterative reader, canonical output, plain data and query
string traversal. These incremental reviews do not establish the
whole-candidate no-P0 verdict.

G5: the rule-by-rule engineering disposition above is submitted for
independent acceptance. Known open supply-chain and applicability issues
remain in the ASVS record. None of these statements authorizes release.


## 4.0.0 maintainer disposition (2026-12-27)

On exact measured runtime `698203e`, the signed Specification 4.10.3
applicable rule inventory was compared with the admitted DevKit 1.14.0
embedded 4.10.1 rules: the only difference was the Parser-specific
closed E-100 historical transport. No new Serializer exception is
introduced. The current 248-method complexity reports zero accepted
breaches and the 55-file algorithmic audit reports zero findings.
Current conformance, documentation, immutable snapshot and legal-depth
fail-closed suites all passed, with full local review and independent
G6 evidence in [QD-V4103-COMPLIANCE](QD-V4103-COMPLIANCE.md).
The maintainer accepted G2 content criteria, the no-P0 G3 disposition,
and the independently reviewed G5 rule/applicability dispositions.
This is a human review disposition, not an automated score. A changed
candidate must still undergo exact applicable verification.
