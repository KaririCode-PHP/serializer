# QD-V4100-COMPLIANCE: kariricode/serializer

**Status: FAIL (release admission incomplete).** This is a draft candidate
quality record, not a release certificate. The automated gate set required by
Specification 4.10.0 §29.3 is not wholly established. A passing individual
control is not an admission verdict.

**Date:** 2026-12-26. **Version:** Unreleased (proposed 3.4.0; previous released
version 3.3.0). **Candidate:** [PR #19](https://github.com/KaririCode-PHP/serializer/pull/19),
runtime revision `a326a4c97cbbc0c4e36d747b0116a38184bae139`, tree
`05e68e10e77fb913d2e9db3ecccb5f42284b9e45`. Local exact measurements
identified revision `232f89af05a23bbd7ae98d52ebd7e432868f7871` with the
same complete Git tree and parent. Publication verified that tree without
a source difference. Neither commit's local results establish that a remote
CI run passed. This record refers to the tested runtime revision, not to
its own subsequent documentation commit.

**Standards:** Verification target [Specification 4.10.0](https://github.com/KaririCode-PHP/specification/tree/2e04f0f1a913da6c5cb54253953eaa80fae3eb3e),
ARFA 1.3 Core (level 1), OWASP ASVS 5.0 level 2.
The existing manifest still declares Specification 4.8.1, ARFA 1.3 level 1
and ASVS 5.0 level 2; those declarations are not a new verification verdict.
The admitted DevKit 1.13.0 checks its embedded 4.10.0 reference (labelled
release-candidate in its output).

## Gates (§29.1)

Local PHP 8.4.29, locked tools and dependencies; see Reproduction. The
following results concern the exact tested runtime tree.

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Static analysis | `kcode quality` | PHPStan max, 0 errors, no baseline | Passed | PASS |
| Code style | `kcode quality` | @PER-CS3x0, 0 files to fix | Passed | PASS |
| Complexity | `kcode complexity src tools/complexity-baseline.json` | §13 budgets, cognitive-complexity rule | 228 methods, 0 accepted breaches | PASS |
| Algorithmic cost | `kcode perf:audit` | 0 findings outside baseline | 45 files, 0 findings | PASS |
| Instruction counts | `kcode perf:cachegrind` | Every configured lane within 1% (§13.4) | serializer-serialize OPcache: 156,781,083 vs 159,600,421 (−1.7665%); JIT: 121,272,431 vs 127,949,431 (−5.2185%); PHP 8.4.29, Valgrind 3.24.0 | PASS |
| Unit and integration suites | `kcode quality`, `kcode test --coverage` | Every suite passes; failOn* enabled | 744 tests, 28,246 assertions, all suites passed; same counts under authentic Xdebug develop, nesting limit 512 | PASS |
| Coverage | `kcode test --coverage` | §19.5 line and branch floors: 90% domain, 80% overall | PCOV 978/978 lines; Xdebug 978/978 lines and 909/938 branches (96.91% overall), Core 801/830 branches (96.51%), ValueObject 5/5; every other executable top-level scope 100% branch coverage | PASS |
| Mutation | `kcode run infection --threads=2 --only-covering-test-cases --no-progress --show-mutations=0` | MSI ≥ 80% and covered-code MSI ≥ 80% (both configured in infection.json5) | 1,702 generated; 1,651 directly killed; 29 escaped; 17 errors; 5 timeouts; 0 skipped, ignored or uncovered; tool MSI and covered MSI 98.3%, MCC 100%; conservative direct-kill ratio 97.00%; exit 0 | PASS (configured score; anomalies disclosed) |
| Conformance | `kcode test` (includes conformance suite) | All §29.2 rules | Existing executable conformance suite passed with all suites; independent complete current-rule disposition remains open | PASS (executed suite only) |
| Type coverage | `kcode quality` | Psalm errorLevel 1, 0 errors, no baseline | Passed | PASS |
| Security | `composer security`; required `kcode security:scan` | §24.1 gate passed, all applicable providers | Both locked Composer audits completed without advisories; secret scan clean and self-test passed. Owner-approved policy and complete G6 provider evidence not established | BLOCKED |

Supplementary configuration and documentation checks:

| Check | Command | Measured | Result |
|---|---|---|---|
| Manifest and root configuration | `kcode spec:check` | 7 passed, 1 warning (4.8.1 declaration versus embedded 4.10.0), 0 failed, 0 incomplete | PASS |
| Documentation | `kcode docs:verify`, `kcode docs:lint`, `kcode docs:references` | Exit 0 each | PASS (automated scope only) |
| Examples | `kcode docs:examples:run` | 4 passed, 0 failed, 2 explicitly illustrative not run | PASS |
| SBOM | `kcode sbom sbom.cdx.json` | 116 components, 217 dependency edges, 0 unresolved requirements | PASS (generation, not signed artifact admission) |

PHPStan and Psalm have no baseline, and the complexity baseline is empty.
The existing `NoInterfaceProperties` Psalm handler documents its PHP 8.4
interface-property limitation in `psalm.xml`; no new suppression or
exclusion was introduced. The configured mutation thresholds are unchanged.
Errors and timeouts are disclosed separately from direct kills; their
individual review remains open.

The full Xdebug coverage command `kcode test --coverage --path-coverage
--coverage-xml <artifact-directory> --coverage-text=<summary>
--only-summary-for-coverage-text` completed with the same 744 tests and 28,246
assertions. Native Xdebug 3.4.5 develop/coverage mode, nesting limit 512,
PCOV disabled: 978/978 lines, 909/938 branches (96.91%) overall, 801/830
branches in Core (96.51%), and 5/5 in ValueObject. The remaining executable
top-level scopes each have 100% branch and line coverage; Contract has no
executable lines. The optional full path metric is 446/1,159 (38.48%),
not the branch metric required by §19.5. The first instrumented run
exhausted the 128 MiB local PHP memory limit; a scoped 1 GiB
instrumentation-only limit allowed the unchanged suite to finish (101.80 s).
No runtime source, repository configuration, normative coverage floor or
production memory limit was changed.

Initial local quality and dependency-audit invocations failed owing to
runner configuration. The subsequent serial Psalm run using the CI
environment and an isolated cache and the audit retry completed successfully;
the passing outcomes correspond to the same source and lock state. No
gate threshold, code or configuration was weakened.

## Supplemental performance evidence (not the §13.4 lane)

The configured serializer-serialize lane passed. Its baseline was regenerated
only from the signed released 3.3.0 source
`0e0b60c4c934fe565af17bbe3b0ccec122b3ac6b`, using the same PHP 8.4.29 and
Valgrind 3.24.0, after maintainer authorization. Workload, lock, modes and 1%
tolerance remained unchanged. This was not a baseline derived from the
changed implementation.

The separate CanonicalJson-only pair against the pre-correction source
`3bda5b491754b44ccc7290c2097e9e3bd2f53f0d` still measures material overhead.
Both implementations emitted identical expected canonical bytes. The
iterative CanonicalJson source is the same in the current candidate as
in `8c076e5c8a9a6cda0c3c5cb64f199b2eb6979a26`.

| Direct Cachegrind lane (prior paired diagnostic) | Recursive | Iterative | Change |
|---|---:|---:|---:|
| Shallow OPcache (1,000 calls) | 91,935,728 | 129,001,066 | +40.3166% |
| Shallow JIT | 72,072,207 | 96,051,207 | +33.2708% |
| Depth 512 OPcache (20 calls) | 115,277,944 | 159,820,892 | +38.6396% |
| Depth 512 JIT | 93,924,344 | 120,676,598 | +28.4828% |

Independent native Callgrind profiling on PHP 8.4.29, OPcache enabled,
JIT disabled, Valgrind 3.24.0, with the same canonical workload and source
pair, includes process startup. Full instructions were 138,365,400 vs
175,458,612 (shallow) and 162,539,904 vs 207,250,346 (deep).
UTF-16 conversion was unchanged (9,217,152 and 8,018,072 inclusive
instructions respectively). Sorting and native JSON encoding costs were
unchanged or nearly unchanged. Native array insertion rose from 818,883
to 5,758,883 (shallow), and 1,328,745 to 9,317,538 (deep); array destruction,
array key enumeration and new array-pop operations also increased.
These inclusive native costs overlap and cannot be added or assigned
exactly to PHP private methods.

A separate isolated full-process Cachegrind reproduction measured +26.7590%
and +27.4097% in OPcache, +25.6364% and +18.4246% in JIT (shallow/deep).
Its startup and autoload path differed from the prior diagnostic. It is
not a recalibration or replacement for the earlier paired evidence.

The data supports investigating frame construction and interpreter cost,
not changing UTF-16 ordering or escaping. Parallel stacks are not a verified
optimization, and the tested top-frame cursor prototype was rejected.
The remaining CanonicalJson-only overhead is explicitly **OPEN** for the
maintainer's performance decision. It is not waived by the configured
lane passing, nor represented as a failure of the configured lane.

## Reproduction and provenance

- Admitted [DevKit 1.13.0](https://github.com/KaririCode-PHP/devkit/releases/tag/v1.13.0),
  source `bc3bd674e5ec4aa685ead489cbe4174bf8d12015`; PHAR SHA-256
  `5594bcd8dcb01f74155a41282680096c3c578caeeb72477f6441706279d9bbed`;
  signature/provenance bundle SHA-256
  `4ee022d1959399a0f6d206849b8ce113d790d77498372920b8a5a97d7d5b1c4e`.
- Runtime `composer.lock` SHA-256
  `3f812bd20432c0b259e1fa1b1de4aaff8ecc6dbb5ca558d93a4408509ac281f1`;
  `devkit.lock` SHA-256
  `6864839e58dc4100bc8e7e9364cc06bbc9ec8084cb4f122c29950b420352fb0e`.
- Local evidence run `local-20261226T181000Z` and exact mutation archive;
  raw development evidence archive SHA-256
  `4dc4e06f30f3461388d265ecca67965a5895411ca4df1ef25ea1035a637a614b`.
  Supplemental Callgrind and Cachegrind archive SHA-256
  `cbd21e86c4181bbbada66d5a3382592c9e7507c7bc730e9613bcd8b878c44af9`.
  Xdebug branch and line evidence (including both local attempts, original
  report and scope-level breakdown) archive SHA-256
  `0d0222bbab6ca74b7c04998db6a9b800bc2dfeb4e99ba13a1643bdcbb7fd9875`.
  These are retained diagnostic artifacts, not an attestation or release
  signature.
- [Runtime CI run 51987904831](https://github.com/KaririCode-PHP/serializer/actions/runs/51987904831)
  for the published runtime candidate completed successfully: PHP 8.4 Gates,
  PHP 8.5 lowest-dependency tests and Dependency review all passed. This is
  evidence for the runtime revision, not this subsequent documentation
  candidate. The first documentation-only revision `a361bf6813ca40c802c73d714d47aca378a84b04`
  also passed all three jobs in [run 51988616439](https://github.com/KaririCode-PHP/serializer/actions/runs/51988616439).
  The subsequent branch-coverage record revision requires its own CI.

Re-run the listed DevKit commands using the admitted artifact and locked
dependencies; for native local runs use the supported `--no-docker` mode.
The configured performance lane's workload and baseline are in
`tools/quality/`. The CI verifies the installer and provisions the pinned
DevKit, runs the compatibility matrix and uploads an SBOM; it does not by
itself establish full admission.

## Production-readiness gates (§29.3) and open items

| Gate | Disposition |
|---|---|
| G1 | BLOCKED: full G6 evidence missing; line and branch coverage floors passed |
| G2 | OPEN: automated documents and examples pass; human C1–C5 content review is not scored |
| G3 | OPEN: independent no-P0 review is not automated or scored |
| G4 | PASS: both levels declared, spec:check accepts them; not a proof of their current verification |
| G5 | OPEN: executable conformance suite passes; complete current-rule and antipattern disposition not established |
| G6 | BLOCKED: §24 security verdict, owner-approved policy, current ASVS L2 control and fail-closed evidence not wholly established |

The historical [QD-V480-COMPLIANCE](QD-V480-COMPLIANCE.md) record remains evidence
for its own released revision only. The existing [security policy](../../SECURITY.md)
contains the threat model and ASVS mapping; it is not a substitute for current
candidate evidence.

Remaining before leaving draft: successful exact documentation-candidate CI,
independent G2/G3/current conformance review, G6/ASVS
evidence, review of mutation errors/timeouts and a maintainer decision on
the supplemental CanonicalJson cost. Before release, obtain successful
candidate admission and attested evidence, then a signed tag and verified
publication provenance (§32.2). No merge, tag, release or declaration
change is authorized by this record.
