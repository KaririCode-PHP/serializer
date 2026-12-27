# QD-V4100-COMPLIANCE: kariricode/serializer

## Measured 4.0.0 candidate (unreleased, 2026-12-26)

**Status: FAIL (admission incomplete).** The current measured runtime is
`cc92f09` (see the exact candidate section below). The major version and
removal of the exception migration allowances were approved by the maintainer.
ADR-012 assigns ten existing codes to ten final exception classes; the
subsequent ADR-003/004 refinement adds the distinct Runtime failure
SER_3524. The candidate is not yet a released artifact. The six-provider
scan is passing, but the [ASVS level 2 disposition](ASVS-V5-L2-DISPOSITION.md)
contains one unresolved maintenance control and the independent reviews remain open.

## Successive 4.0 engineering corrections (2026-12-27)

The independently fetched DevKit migration revision
`70908c9df5fa2c125953ad9981cb97529de5f42d` passed
[ordinary CI 52024484033](https://github.com/KaririCode-PHP/serializer/actions/runs/52024484033)
and [owner G6 52026464759](https://github.com/KaririCode-PHP/serializer/actions/runs/52026464759)
under verified DevKit 1.14.0. The latter's source archive SHA-256 is
`f78d16a73ae28dd38f74a1bc15bb73efb306c8f81f2e108540494fd93a2c828b`,
artifact 17942677173, canonical receipt SHA-256
`0d45d491d0f90983bec125be42ecf9faca3781ce48702a3db5cf310f5d276a56`;
all six providers completed with zero findings, 185 fail-closed tests /
481 assertions, and independent PHAR recomputation returned valid and pass.
The abandoned-package lock entry is gone, without other package upgrades.

The subsequent independent review reproduced legal-depth XML and query
writes failing with Xdebug's raw nesting Error. Corrected revision
`06c8659c546830d02a2cfc66015ee05630b200bd` replaces recursive write
traversals with unfinished-container stacks and shares active-array
reference tracking with UTF-8 diagnostics. Eight focused controls passed
(real PHP 8.4.29 / Xdebug 3.4.5, max nesting 512), including depth 512,
depth 513 rejection, direct cycle refusal and shared-reference reuse.
Independent native differential outputs and refusal diagnostics matched
for all 12,000 cases, SHA-256
`ad19aa6405f06fc0186a066ccd2d20d146aa9618a02881c4390f479ff751a045`.
The full Xdebug suite passed 785 tests / 32,229 assertions; 1,119/1,121
lines and 972/1,008 branches covered. The unchanged configured
instruction lane passed (OPcache +0.2661%, JIT -3.5342%, 1% tolerance).
Those results belong to that exact revision, not the later snapshot
refinement.

The maintainer subsequently approved normalizing result data to detached
plain data before observer dispatch (ADR-006, SPEC-001 §6). The candidate
adds a typed snapshot with one writing normalization, retaining direct
array-based result construction and preserving decoded values and event
identity. When no observer exists, the engine avoids unnecessary event
clock and result work. The initial typed implementation missed the
OPcache budget and was rejected; the optimized implementation passes
the unchanged formal lane in local trial. Exact final commit controls
and refreshed G6 remain mandatory. Human C1–C5/no-P0 acceptance remains
open.

## Earlier 4.0.0 candidate evidence

Measured local runtime revision:
`8049807e96ed79b28f8b3ded00442c6b71574979`, complete tree
`ea35a975d9691ffa228c0b015f855fe33d824a03`. The published predecessor
`37851188e8afb47cf13646fb518a740e539af979` passed its three CI jobs
([run 52001855688](https://github.com/KaririCode-PHP/serializer/actions/runs/52001855688)).
The current record will be checked on the new exact remote candidate,
including the documentation and policy changes; evidence for an older
revision does not establish its admission.

Target: signed Specification 4.10.0, ARFA 1.3 Core, ASVS 5.0 L2.
Toolchain: admitted DevKit 1.13.0, PHAR SHA-256
`5594bcd8dcb01f74155a41282680096c3c578caeeb72477f6441706279d9bbed`;
PHP 8.4.29. Lock digests are unchanged from the historical record below.

| §29.1 check | Command and threshold | Exact runtime result |
|---|---|---|
| Static analysis | `kcode quality`, PHPStan max, zero errors | PASS |
| Code style | `kcode quality`, @PER-CS3x0 | PASS |
| Complexity | `kcode complexity src tools/complexity-baseline.json`, §13 | PASS; 236 methods, zero breaches |
| Algorithmic cost | `kcode perf:audit`, zero findings | PASS; 52 files |
| Instruction counts | `kcode perf:cachegrind`, unchanged 1% tolerance | PASS; OPcache 157,414,411 (−1.37%); JIT 121,341,429 (−5.16%); PHP 8.4.29 / Valgrind 3.24.0 |
| All suites | `kcode quality`, `kcode test --path-coverage` | PASS; 762 tests / 31,623 assertions under real Xdebug |
| Coverage | §19.5, 90% domain / 80% overall | PASS; 1,043/1,045 lines (99.81%), 942/976 branches (96.52%) |
| Mutation | `kcode run infection`, MSI and covered MSI ≥80% | PASS; 1,724 generated, 1,667 direct kills, 36 escaped, 16 errors, 5 timeouts, 0 uncovered/skipped/ignored; MSI 97.91%, MCC 100%. Errors and timeouts remain distinct, not direct kills. |
| Conformance | `kcode quality`, §29.2 suite | PASS (executed suite); complete current-rule disposition pending |
| Type coverage | `kcode quality`, Psalm level 1 | PASS |
| Security | §24, all six applicable providers and evidence integrity | BLOCKED for this earlier revision pending exact G6; later candidates independently verified below |

The independent G6 pilot's [run 52002156136](https://github.com/KaririCode-PHP/serializer/actions/runs/52002156136)
verified the predecessor `37851188` and its archive SHA-256
`872f650a02296060dca1936934322b625909d9d42a163924748ca55ebe1b0628`.
All six providers completed with zero findings, 176 fail-closed tests
(442 assertions) passed, and the evidence verifier returned a valid passing
decision without reasons. Artifact digest
`80d2b272ccba5f7405834ae39741b2399d82a62d7317e0035e822f5ee3a23ea4`.
It is evidence for that predecessor only. The owner also approved internal
dependency remediation targets, documented in [SECURITY.md](../../SECURITY.md);
current candidate audit and deadline verification remain required.

Differential exception-context checks: 165 cases across 55 named constructors
preserved public field values, messages, enum codes and previous exceptions
between the two major-version candidates; matching JSON SHA-256
`d3944b653eb0348cc0e467075bb4d950a29dedd324f7e68a579aa538ff154b5a`.
Candidate-source substitution in the four AI consumers ran 2,293 tests
successfully on their then-current source; this is not Composer release
admission or a migration of their constraints.

Supplementary gates: Spec check 7 pass, one existing manifest-version
warning; docs examples 49 pass, two explicitly illustrative; automated
documentation and secret scan pass. The maintainer accepted the separately
measured CanonicalJson residual cost; the formal configured lane remains
mandatory and unchanged.

| Gate | Current disposition |
|---|---|
| G1 | BLOCKED: exact security evidence and final complete conformance verification pending |
| G2 | OPEN: human C1–C5 review, never inferred from automated results |
| G3 | OPEN: independent no-P0 manual review |
| G4 | PASS: declared levels; not a verification verdict |
| G5 | OPEN: complete rule and antipattern disposition pending |
| G6 | BLOCKED: current exact six-provider scan, ASVS disposition and dependency policy evidence pending |

### Subsequent exact verification and diagnostic availability

The mapped policy commit `079747b0374e6320cc4c0752e74c2ff5bac377a1`,
tree `f0451a262ae6cf342dd88801028a53754706e1ad`, passed all three jobs
in [CI 52003275106](https://github.com/KaririCode-PHP/serializer/actions/runs/52003275106)
and the independently pinned six-provider
[G6 52003362864](https://github.com/KaririCode-PHP/serializer/actions/runs/52003362864).
Source archive SHA-256
`56cafbc2cc9a6ebfcb87c2d24aeda6dd7d438ea2837fc02f54cd4fca222e5a1b`.
All six providers complete, zero findings; 176 fail-closed tests, 442
assertions; independent evidence verification passed with no reasons.
The evidence ZIP SHA-256 is
`bc37020546026b39954d2be78ec492ad475384cc57883f0bdd1c2033dd877b42`.
The subsequent availability review found a public UTF-8 diagnostic cycle
that could exhaust memory. It was reproduced in both the diagnostic
and direct JSON encoder before correction. Local runtime revision
`91afbb5a3cc2752b41db0c1d51590b92a0130d8b`, tree
`9b71371f30838f0509abaf6cca7a5e7692b3f92d`, refused both with peak
allocated memory 2 MiB in a subprocess limited to 16 MiB. The exact
runtime passed 767 Xdebug tests / 31,637 assertions, 99.81% lines
(1,057/1,059), 96.54% branches (949/983), MSI 97.81% (1,738 mutants,
1,678 directly killed, 38 escaped, 17 errors, 5 timeouts) and both
configured performance lanes (−1.37% OPcache, −5.17% JIT). A subsequent
native JSON error-code correction is under validation and must have its
own complete candidate evidence. Neither predecessor's results
establish that final revision's admission.

### Exact 4.0.0 runtime candidate after exception classification

The independently fetched runtime candidate
`cc92f092c1d98a7cddea5fae158710377ce4813c`, tree
`46ffda4ca5336b561a59d3aa6959f4742d38dafd`, adds the native JSON
error classification and the distinct Runtime failure SER_3524,
and corrects the compatible dependency minima. Source archive SHA-256:
`0a1e5532061d3ee8ba9a52f4d3011861f79db302fe2afa3a37c0d916f17cab4f`.
[CI 52008051754](https://github.com/KaririCode-PHP/serializer/actions/runs/52008051754)
passed all three jobs, including PHP 8.5 with lowest dependencies.
The exact lock SHA-256 values are:
runtime `7b154f96a1f8493e7f7634d52752fc914dff46d03f4752385a77c7b99c9f8e1c`,
DevKit `6864839e58dc4100bc8e7e9364cc06bbc9ec8084cb4f122c29950b420352fb0e`.

| Check | Command | Exact runtime result |
|---|---|---|
| Quality | `kcode quality` | PASS: all four tools, including conformance, static analysis and coding style |
| Complexity | `kcode complexity src tools/complexity-baseline.json` | PASS: 240 methods, zero accepted breaches |
| Algorithmic cost | `kcode perf:audit` | PASS: 53 files, zero findings |
| Instruction counts | `kcode perf:cachegrind` | PASS, unchanged 1% tolerance: OPcache 157,411,751 (−1.37%), JIT 121,337,431 (−5.17%) |
| Unit/integration/conformance | `kcode test --path-coverage` | PASS: 777 tests, 32,158 assertions |
| Xdebug coverage | PHP 8.4.29, Xdebug 3.4.5 | 1,077/1,079 lines (99.81%); 959/993 branches (96.58%); 457/1,191 paths (optional metric) |
| Mutation | `kcode run infection` | PASS: 1,759 generated, 1,700 direct kills, 37 escaped, 17 errors, 5 timeouts, MCC 100%, MSI and covered MSI 97.90% |
| Source documentation | `kcode docs:verify`, `docs:lint`, `docs:references`, `docs:examples:run` | PASS: 50 runnable examples passed, 2 illustrative not executed |
| Manifest | `kcode spec:check` | PASS: 7 passed, 1 existing declaration-version warning, 0 failed/incomplete |
| Security scanner | `kcode security:scan` under independently pinned owner policy | PASS: six complete reports, zero findings; independent verifier valid and passing |

The Xdebug instrumentation initially exhausted its default 128 MiB memory
budget. A scoped 2 GiB instrumentation-only limit allowed the unchanged
suite to complete; no production limits or gates changed. The mutation
report retained 16 mutant-induced memory exhaustion errors, one mutant
compile error, and five traversal-progress timeouts. These are not direct
kills; the conservative direct-kill ratio is 96.65%. The 37 surviving
mutants are not represented as eliminated.

The independently pinned [G6 run 52008198771](https://github.com/KaririCode-PHP/serializer/actions/runs/52008198771)
produced artifact 17935251722, ZIP SHA-256
`600702f3d3bbb464f1c8cc337faf9532fe6226088c36a0ebfa06fa460fc90cda`.
The ZIP digest, every entry listed in SHA256SUMS, the candidate archive
digest and the separately pinned owner configuration and policy were
verified locally, and the DevKit evidence decision was independently
recomputed with no reasons for rejection. The fail-closed suite passed
185 tests and 481 assertions. This establishes the automated scanner
decision for the exact runtime, not the complete ASVS level or the release
signature. Under §24.5 the current ASVS applicability and evidence review
now includes the dated dependency-remediation and availability review; the abandoned engineering dependency remains separately blocked. The maintainer independently reviewed the
incremental diff from `c989426` to `cc92f09` and verified syntax on
PHP 8.4.23 without finding a defect; this is not a replacement for
the full G2/G3 review.

Exact SBOM: 116 components (2 runtime, 114 toolchain), 217 dependency edges,
no unresolved requirements. The [ASVS level 2 disposition](ASVS-V5-L2-DISPOSITION.md)
records the component scope against all 253 level 1/2 requirements.

The documentation-only candidate
`41ecd540b573fcf8fc58f5dc14b2d4068e55f8fb`, tree
`2b3bc0041ea287fff327adabf50a0ce0d9e232a7`, passed all three
[CI jobs](https://github.com/KaririCode-PHP/serializer/actions/runs/52009255937).
The independently pinned [G6 run 52009331475](https://github.com/KaririCode-PHP/serializer/actions/runs/52009331475)
passed; artifact 17936275665, ZIP SHA-256
`3491658c801d7aacd171a386e3d2c502a2179d1ae8d6e5e277a0e2655287de5e`.
All entry hashes, source identity and independent evidence decision were
verified. The [current G5 engineering disposition](CONFORMANCE-V4100-DISPOSITION.md)
records the rule and antipattern review; independent acceptance is open.

The above is evidence for the exact runtime tree; any subsequent
documentation or source candidate requires verification of its own
identity and applicable controls. The overall admission verdict remains
incomplete until G1–G6 and signed-release requirements are established.

The following sections are **historical evidence for the earlier 3.4.0
candidate**, not the current 4.0.0 verdict. In particular, the former
CanonicalJson maintainer-decision blocker was resolved; its measured cost
remains recorded. No release, merge or tag is authorized by these records.

---

## Historical candidate evidence

**Status: FAIL (release admission incomplete).** This is a draft candidate
quality record, not a release certificate. The automated gate set required by
Specification 4.10.0 §29.3 is not wholly established. A passing individual
control is not an admission verdict.

**Date:** 2026-12-26. **Version:** Unreleased (proposed 3.4.0; previous released
version 3.3.0). **Candidate:** [PR #19](https://github.com/KaririCode-PHP/serializer/pull/19),
runtime revision `f0b52c4a70e268dd4303ade1c6ea1c61aa9e6858`, tree
`4d32a556207427cd60543eef6519e81c3a416979`. Local exact measurements
identified revision `b91d54bab29497493bdbd0e68a86ff203b2e71ef` with the
same complete Git tree; both local commits were independently mapped to
remote commits and checked by an independent fetch and zero source diff.
Local test results and remote CI are recorded separately. This record refers to the tested runtime revision, not to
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
| Instruction counts | `kcode perf:cachegrind` | Every configured lane within 1% (§13.4) | serializer-serialize OPcache: 157,411,755 vs 159,600,421 (−1.3713%); JIT: 121,337,420 vs 127,949,431 (−5.1677%); PHP 8.4.29, Valgrind 3.24.0 | PASS |
| Unit and integration suites | `kcode quality`, `kcode test --coverage` | Every suite passes; failOn* enabled | 746 tests, 28,251 assertions, all suites passed; same counts under authentic Xdebug develop, nesting limit 512 | PASS |
| Coverage | `kcode test --coverage` | §19.5 line and branch floors: 90% domain, 80% overall | Xdebug 982/982 lines and 911/940 branches (96.91% overall), Core 803/832 branches (96.51%), ValueObject 5/5; every other executable top-level scope 100% branch coverage | PASS |
| Mutation | `kcode run infection --threads=max --only-covering-test-cases --no-progress --show-mutations=0` | MSI ≥ 80% and covered-code MSI ≥ 80% (both configured in infection.json5) | 1,700 generated; 1,648 directly killed; 30 escaped; 17 errors; 5 timeouts; 0 skipped, ignored or uncovered; tool MSI and covered MSI 98.24%, MCC 100%; conservative direct-kill ratio 96.94%; exit 0 | PASS (configured score; anomalies disclosed) |
| Conformance | `kcode test` (includes conformance suite) | All §29.2 rules | Existing executable conformance suite passed with all suites; independent complete current-rule disposition remains open | PASS (executed suite only) |
| Type coverage | `kcode quality` | Psalm errorLevel 1, 0 errors, no baseline | Passed | PASS |
| Security | `composer security`; required `kcode security:scan` | §24.1 gate passed, all applicable providers | Both locked Composer audits completed without advisories; secret scan clean and self-test passed. Owner-approved policy applied; four of six providers completed with zero findings; two isolated Composer audits incomplete. Fail-closed suite: 168 tests, 422 assertions | BLOCKED |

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
--only-summary-for-coverage-text` completed with the same 746 tests and 28,251
assertions. Native Xdebug 3.4.5 develop/coverage mode, nesting limit 512,
PCOV disabled: 982/982 lines, 911/940 branches (96.91%) overall, 803/832
branches in Core (96.51%), and 5/5 in ValueObject. The remaining executable
top-level scopes each have 100% branch and line coverage; Contract has no
executable lines. The optional full path metric is 446/1,160 (38.45%),
not the branch metric required by §19.5. The first instrumented run
exhausted the 128 MiB local PHP memory limit; a scoped 1 GiB
instrumentation-only limit allowed the unchanged suite to finish (101.80 s on the prior candidate; 124.48 s on the current candidate).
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
A subsequent minimal cursor plus implicit list-index prototype, tested outside
the candidate in both native modes with the same canonical workload, reduced
full-process instructions by 3.4896% / 5.0798% in shallow/deep OPcache and
1.6151% in shallow JIT, but increased deep JIT cost by 3.5899%.
The identical output hashes do not offset this regression. The variant was
not incorporated. Its archive SHA-256 is
`c47b7c4e3ba5d170a570876a5046b681be1c5e60a11246875e16bca52b0d384d`.

The remaining CanonicalJson-only overhead is explicitly **OPEN** for the
maintainer's performance decision. It is not waived by the configured
lane passing, nor represented as a failure of the configured lane.

## Active object identity map and fail-closed evidence

The current PlainData traversal retains one invocation-local map of active
SerializableData identities, rather than copying the ancestor list at each
object. A frame releases only the identity it owns, not an array's enclosing
identity. Two regression tests distinguish permitted sibling reuse from an
object cycle through an intervening array. A deterministic differential run
over 1,500 object graphs and varying depth limits produced 422 identical
successful outcomes and 1,078 identical rejections (class, code, path and
message). Both output records have SHA-256
`6859cfd80620c887e73bdf850da6181b6fb616300fe5143bfb3312168014de9e`.

Supplemental native full-process Cachegrind comparisons, PCOV disabled and
identical serialized output hashes, show the following changes relative to
the prior active list. Both PHP modes are checked at runtime.

| Input | OPcache | JIT |
|---|---:|---:|
| Scalar array | +0.0048% | +0.0526% |
| 200 SerializableData objects | −27.3426% | −26.2053% |
| 500 SerializableData objects | −39.0831% | −35.8228% |

The formal signed-reference serializer lane remains unchanged and passed.
The `fail-closed` group executed 168 tests and 422 assertions, including
adversarial parser inputs, cycle/depth limits, disallowed DTO properties, and
failed operation isolation. SECURITY.md names the current target and maps
bounded numeric observation to its tests without claiming new admission.

The owner approved the six-provider G6 configuration, including OpenGrep
2.2.0 for both code and configuration rules. Owner policy SHA-256
`7ea49710bc6e7d638b83fec1c08efb065a69e2e5865c3d37f87d8bfd4528dbf2`;
owner configuration SHA-256
`48766d8a6796a905326e6defe75ecfed75582bb4ba5c8bc9681bfce82d70a642`.
The exact local candidate scan completed Gitleaks, Psalm taint and both
OpenGrep providers without findings. Both isolated Composer audits were
incomplete because the isolated processes could not resolve the package
repository hostname. G6 returned exit 2, evidence SHA-256
`0357a44b2b333463d60c7de2981785937a82b0a9c240c9ed6e3c3d541c3a83b3`.
The initial scan and cache rescan are retained: an ignored, generated
PHP CS Fixer cache triggered a Gitleaks finding of unknown severity; its
unchanged bytes were archived outside the project before the clean rescan.
No tracked source, policy, or scanner rule was altered. The ordinary
`composer security` invocation completed both audits with no advisories;
that is not a substitute for a complete isolated §24 run.

## Reproducible mutation anomaly disposition

The exact published runtime revision `f0b52c4a70e268dd4303ade1c6ea1c61aa9e6858`
was re-evaluated using admitted DevKit 1.13.0, PHP 8.4.29 and Infection
0.35.10, with unchanged source, lock, memory limit and thresholds.
The two commands differed only in concurrency:

- `kcode run infection --threads=max --only-covering-test-cases --no-progress --show-mutations=0 --log-verbosity=all` (8 threads);
- `kcode run infection --threads=1 --only-covering-test-cases --no-progress --show-mutations=0 --log-verbosity=all` (1 thread).

Both exited zero and produced identical IDs for all 30 escaped, 18 errored
and 5 timed-out mutants (1,647 directly killed of 1,700, tool MSI and
covered-code MSI 98.24%, MCC 100%, conservative direct-kill ratio 96.88%).
The earlier campaign had 17 errors and one additional direct kill.
The earlier default-verbosity log does not identify all errored mutants;
the two full-verbosity repetitions establish the reproducible breakdown
without retroactively relabelling the earlier result.

| Observed classification | Mutants | Disposition |
|---|---:|---|
| Mutation-only PHP memory exhaustion | 17 | Five AttributeSerializer identity/cycle mutations, nine CsvReader progress or record-boundary mutations, one PlainData cursor mutation, two StrictJsonReader cursor assignments. Both runs terminated with the PHP memory-limit fatal; no limit was raised. |
| Mutation-only PHP language fatal | 1 | CanonicalNumber concatenation mutation generated an unsupported unparenthesized conditional expression; PHP refused it. |
| Mutation-only process timeouts | 5 | CanonicalJson cursor increment removal, three CsvReader progress/boundary mutations, StrictJsonReader cursor decrement. All five IDs reproduced with one and eight workers. |
| Escaped | 30 | Unchanged; this disposition does not declare them equivalent or killed. |

The unmutated post-campaign control passed 746 tests and 28,251 assertions
with exit zero. The observed error and timeout outcomes remain recorded as
such; neither is reclassified as a direct test kill. Full paired logs,
per-mutant IDs and observations, exit codes and digest manifest are retained
in evidence archive SHA-256
`e6a603157536c6ea819ea19a0d7d700d6d9e21e3f6c3e6e33e78c7274729db30`.
This closes the identified anomaly investigation, not the independent
no-P0 review or unrelated admission gates.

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
  The branch-coverage record revision `c16aa786fc811f001f85e6109188147bfa72006d`
  passed all three jobs in [run 51989461074](https://github.com/KaririCode-PHP/serializer/actions/runs/51989461074).
  The current runtime revision passed all three jobs in
  [run 51991309306](https://github.com/KaririCode-PHP/serializer/actions/runs/51991309306).
  The identity-map documentation revision `6e90f2c00545e04210aeea28d4d74a46c41c0cf0` also passed all three jobs in
  [run 51992104551](https://github.com/KaririCode-PHP/serializer/actions/runs/51992104551).
- Current exact local candidate artifact SHA-256
  `0ed95dbb6deb7604fa603ad404028685f878b8016d4a7a91b324a3c338b32458`.
  The separate ordinary Composer security log SHA-256 is
  `61a5a5e08a4b36fe187fc37d5796d4f4a4cec6db3bf529ef05939a00528a9e52`.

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
| G6 | BLOCKED: §24 owner policy and fail-closed execution recorded; isolated Composer audits incomplete; complete applicable ASVS L2 disposition remains open |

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
