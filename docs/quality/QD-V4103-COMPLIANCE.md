# QD-V4103-COMPLIANCE: kariricode/serializer 4.0.0

## Measured runtime and release candidate

Date: 2026-12-27. Component version: 4.0.0. The measured runtime and
dependency graph are from revision
`698203efb6ddc435dce206dc4136f5cc745ec7c9`, tree
`962b0cb770f5dfb30675e972928b0b4b05a6d11a`, git-archive SHA-256
`f8c3d519301abea33049dd3b5438e1239715088e5e777f327b000e5f9917e698`.
[PR #19](https://github.com/KaririCode-PHP/serializer/pull/19) contains
the implementation. This record is evidence for that measured revision.
The release-metadata and documentation successor requires its own
applicable CI and independent security evidence before integration;
the signed tag and publication must subsequently be verified.

**Automated status of measured runtime: PASS.** All applicable §29.1
controls, G4, G5 and the exact six-provider G6 decision passed. The
maintainer accepted the independent content, no-P0 and conformance
dispositions on 2026-12-27 and explicitly accepted the documented
supplemental XML/query-string performance residual. Human criteria
were reviewed; no automated score is inferred.

### Standards and provenance

- Target [Specification v4.10.3](https://github.com/KaririCode-PHP/specification/releases/tag/v4.10.3),
  signed source `f59288c5ddefe818ded1db41fed4fe1a9058468b`,
  manifest SHA-256
  `d9fb2db748cc455d05be61d48bed7a82addecd26c23089d3988acf33e1bd293e`.
- ARFA 1.3 Core (level 1), ASVS 5.0 level 2. The declarations are not
  evidence about a consuming application or its deployment.
- Admitted [DevKit 1.14.0](https://github.com/KaririCode-PHP/devkit/releases/tag/v1.14.0),
  signed tag object `d5618dc57f7afdf3ea4bc3701dbd3c6c631fadd4`,
  source `8ab8b17bcc5dc1743bbe0b530f7453cef08c33a6`, PHAR SHA-256
  `02abb14ae870e1a0c11c337f031057e48ac8541bba5bc97f5600d2f0f260e86b`,
  verified build provenance.
- DevKit embeds Specification 4.10.1. An independently checked
  machine-manifest comparison against signed 4.10.3 found equality of
  all rule objects except E-100's closed Parser-only historical
  cognitive exception transport, which is inapplicable to Serializer.
  The version difference remains an explicit tooling warning until
  DevKit's pin is updated; no requirement or threshold is relaxed.
- Runtime lock SHA-256
  `02c62068b6d5aa003e22a695275bafed76bacbada265b309643407366d5c6292`
  and toolchain lock SHA-256
  `f7745a628f4ecd9cfe657805e48ca1a1aba21df67b9e12383229b831e694cbfb`
  at the measured runtime revision. Composer regenerates the content
  hash only for the current declaration and release metadata. No
  runtime or development package version or reference changes.

## Measured automated gates (§29.1)

| Check | Command and budget | Exact result |
|---|---|---|
| Static analysis | `composer phpstan`, level max, no baseline | PASS; zero errors |
| Code style | `composer cs-check`, @PER-CS3x0 | PASS; no files to fix |
| Complexity | `composer complexity`, §13 and E-099 reference 1.3.0 | PASS; 248 methods, zero accepted breaches |
| Algorithmic cost | `composer perf-audit`, §13.3 | PASS; 55 files, zero findings and exclusions |
| Instruction counts | `composer perf-cachegrind`, unchanged 1% tolerance, PHP 8.4.29 / Valgrind 3.24.0 | PASS; counts below |
| Unit, integration and conformance | `composer test`, all fail-on flags | PASS; PHP 8.4 792 tests / 32,310 assertions, PHP 8.5 lowest graph 792 / 32,432, native modern libxml 792 / 32,311 |
| Line/branch coverage | `kcode test --path-coverage`, Xdebug 3.4.5, PHP 8.4.29; ≥90% domain and ≥80% overall | PASS; 1,129/1,131 lines (99.82%), 993/1,029 branches (96.50%) overall. Core: 835/835 lines, 877/911 branches; Core with value objects: 845/847 lines, 887/923 branches. The two uncovered lines are diagnostic-holder constructors. |
| Mutation | `composer mutation`, ≥80% MSI and covered MSI | PASS; full remote 1,820 generated, 1,748 direct kills, 51 escapes, 17 errors, 4 timeouts, MSI 97.20%, MCC 100%. |
| Conformance | `composer test-conformance`, §29.2 | PASS; all rules exercised by the conformance suite and reviewed dispositions |
| Type coverage | `composer psalm`, errorLevel 1, no baseline | PASS; zero findings, documented existing tool-limit handling only |
| Security | `kcode security:scan`, `kcode secret:scan`, §24 | PASS; independent exact evidence below, all six providers complete, zero findings |
| Documentation | `kcode docs:verify`, `docs:lint`, `docs:references`, `docs:examples:run` | PASS; 51 executable examples, two explicitly illustrative |

The official unchanged configured workload is the
`serializer-serialize` instruction lane:

| Mode | Signed-reference Ir | Candidate Ir | Change | Result |
|---|---:|---:|---:|---|
| OPcache | 159,600,421 | 159,930,083 | +0.2066% | PASS |
| JIT | 127,949,431 | 123,557,431 | -3.4326% | PASS |

No GC runs were recorded in the measured steady passes. The initial
snapshot prototype exceeded the OPcache 1% tolerance and was rejected;
skipping unused clock/event/result work restored the unchanged lane.

Independent full-verbosity mutation (four workers) reproduced all
1,820 mutants, 1,747 direct kills, 51 escapes, 17 errors and 5 timeouts,
with the same MSI and MCC. Sixteen of the errors are mutation-only PHP
memory exhaustion, the remaining one a generated compile-syntax
failure. The timeouts remove or reverse traversal progress in
CanonicalJson, CsvReader or StrictJsonReader. The unmutated control
again passed 792 tests / 32,310 assertions after mutation. Errors,
timeouts and escapes are not represented as direct test kills.

### Supplemental changed-path diagnostics

These are separate from the unchanged mandatory lane. The former XML
and query writing traversal failed at valid depth 254–512 with raw
Xdebug nesting Error. Independent controls established depth 512
success, 513 refusal by the engine, cycle refusal in direct writing
and reuse of a completed reference by a sibling. All 12,000
independent native output/refusal cases matched the preceding source
bytes and diagnostics (SHA-256
`ad19aa6405f06fc0186a066ccd2d20d146aa9618a02881c4390f479ff751a045`).

Native PHP 8.4.29 / Valgrind 3.24.0 supplemental steady-pass instruction
comparison against recursive writer `70908c9`:

| Shape | OPcache change | JIT change |
|---|---:|---:|
| XML shallow | +11.66% | +10.41% |
| XML depth 512 | +21.48% | +21.85% |
| Query shallow | +2.96% | -1.58% |
| Query depth 512 | +16.05% | +20.56% |

The iterative path is required to preserve legal-depth behavior under
Xdebug. The maintainer accepted these documented residual costs on
2026-12-27; the earlier separate CanonicalJson supplemental disposition
remains documented in [QD-V4100-COMPLIANCE](QD-V4100-COMPLIANCE.md).
The formal tolerance and signed-reference workload are unchanged. The
costs are neither a normative waiver nor a claim of universal
performance improvement; retain separate optimization follow-up.

## Independently controlled security evidence

The independently pinned
[ecosystem owner G6 run 52112081411](https://github.com/KaririCode-PHP/devkit/actions/runs/52112081411),
Serializer job `161137274844`, completed successfully; the aggregate
pilot failed only for a separate Redis candidate. The selected Serializer
artifact [17977037324](https://github.com/KaririCode-PHP/devkit/actions/runs/52112081411/artifacts/17977037324)
has ZIP SHA-256
`e9ef77b928c1d69d2134e0a5f8e0bb5f7b12eb88c09aa78f56025237aa246b69`.
Owner revision `436c8ef5a44913debd2dbfc268f13c21a4e4b2e1`, candidate
manifest SHA-256
`3b5c9e91b0d5ef0c40b803949a73168b44d3c1e60be56438fe5249f59c214ba7`
expressly pins repository, PR, revision, tree, archive and config.

The approved unchanged configuration SHA-256 is
`6e011efb01895c46333cad840124ddb5e1cf04379b54b3f3c28ce5f37d9dea03`,
policy SHA-256
`7ea49710bc6e7d638b83fec1c08efb065a69e2e5865c3d37f87d8bfd4528dbf2`.
All six providers completed, zero findings, six SARIF runs with no
findings; all five exit receipts zero, 190 fail-closed tests and
490 assertions. Canonical evidence SHA-256
`3bc3db51321b24760612d46e8adb2a8f406d4ed1f37b3c93714dea7d342c446d`,
run ID `9b5492686c3826514975a24e72edacdf`. The downloaded ZIP and
internal checksums, candidate archive, both lock digests, policy and
configuration bytes were independently confirmed. Native recomputation
using the admitted DevKit PHAR yielded a byte-identical valid, passing
decision. Previous security evidence applies only to its old revision.

The exact CI SBOM artifact 17977410547 has SHA-256
`05f47faade21c02eea76e2a8c988d1c861c3c7bb80547fec6b57481078d497a9`:
115 components (2 runtime, 113 toolchain), 214 dependency edges,
zero unresolved requirements and no abandoned cognitive-complexity
package. Both locked dependency audits found no advisories.
See the [ASVS disposition](ASVS-V5-L2-DISPOSITION.md) for scope,
applicability and dependency maintenance.

## Readiness and independent disposition (§29.3)

| Gate | Measured result or reviewer disposition |
|---|---|
| G1 | PASS: every applicable automated §29.1 check on 698203e |
| G2 | Maintainer accepted C1–C5 content review on 2026-12-27; no numerical score assigned |
| G3 | Maintainer accepted independent no-P0 disposition on 2026-12-27, after depth and snapshot defects were corrected; no numerical score assigned |
| G4 | PASS: ARFA 1.3 Core and ASVS 5.0 L2 declared |
| G5 | PASS: executable rules and independently reviewed §18/§29.2 dispositions; maintainer accepted on 2026-12-27 |
| G6 | PASS for exact 698203e; separate approved owner run and independent recomputation above |

The scope and detailed [conformance disposition](CONFORMANCE-V4100-DISPOSITION.md)
and [ASVS disposition](ASVS-V5-L2-DISPOSITION.md) accompany this
record. A human content and no-P0 determination is not inferred from
green automated checks. No gate waiver was approved.

Reproduction: exact [ordinary CI 52111417138](https://github.com/KaririCode-PHP/serializer/actions/runs/52111417138);
admitted DevKit commands in `composer.json`, `devkit.php` and the
committed locks; supplemental diagnostics and Xdebug branch report
retained with the engineering evidence. Xdebug 3.4.5 path coverage
uses a scoped 2 GiB instrumented-process limit, with production
limits unchanged. The exact release metadata successor still needs
its own applicable checks and independent owner security run; then a
signed tag and successful release verification under §32.2.
