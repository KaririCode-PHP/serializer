# QD — Serializer 5.0.0 / Specification 4.11.0

Measured revision: `cd8b5f4feba71eab1840de0085120f0c575e8ea8`. Date: 2026-12-28.
The dependency requirement is breaking: the maintained Exception 3.0.1
distribution replaces the end-of-life 2.x line. No runtime source, formal
performance reference, or gate threshold changed from signed Serializer 4.0.1.

## Source and authority

- Git tree `30f7e1cd56086dcf80be738bdf598fded462da38`; Git archive SHA-256
  `668ca5ef16da35f41e6e13a33be933b20ef592aef75c3516b35193c4ff288769`.
- Specification v4.11.0, source `21e853c`; ARFA 1.3 level 1, ASVS 5.0 level 2;
  E-101 (§17.2 and §33).
- DevKit 1.15.0, signed tag object `b42aa0a6d4c0429d345df3a497f85e1094d6f927`,
  source `7b680c97de93e75e11bd508d26d97157c7c1d4cc`, PHAR SHA-256
  `27d68088e0d467b7c1f2a3349dab10608198415d88ef086192c7b56169a1bc9a`.
  Signed tag, bundle and build provenance verified.
- Composer lock SHA-256
  `d9f616809fdbb37aa485158515430a68f998f3b7c3274f4bacdf7caed033726f`;
  Contract 2.17.2 and Exception 3.0.1. DevKit lock SHA-256
  `f7745a628f4ecd9cfe657805e48ca1a1aba21df67b9e12383229b831e694cbfb`.
- [Historical dependency experiments](EXCEPTION-3-COMPATIBILITY.md) and
  [4.0.1 measured performance record](QD-V4103-PATCH-4101.md).

## §29.1 automated controls

The exact [hosted CI run 52385782476](https://github.com/KaririCode-PHP/serializer/actions/runs/52385782476)
passed all three jobs (PHP 8.4 gates, PHP 8.5 minimum dependencies and
dependency review). Local runs used PHP 8.4.29, Xdebug 3.4.5 and Valgrind
3.24.0 through the verified DevKit against the identical tree.

| Check and command | Budget | Measured result |
| --- | --- | --- |
| `composer phpstan` | Level max, zero errors | PASS; zero findings |
| `composer cs-check` | @PER-CS3x0, zero fixes | PASS |
| `composer complexity` and PHPStan cognitive rule | Cyclomatic ≤10, nesting ≤3, parameters ≤4, cognitive ≤15 | PASS; 249 methods, zero breaches |
| `composer perf-audit` | Zero new or stale findings | PASS; 55 files, zero findings |
| `composer perf-cachegrind` | Each lane within original 1% tolerance | PASS; see instruction counts below |
| `composer test` | No test failures, errors, warnings, notices, deprecations or risky tests | PASS; 798 tests, 32,392 assertions; PHP 8.5 pair also passed (798 tests, 32,393 assertions) |
| `kcode test --path-coverage` | ≥90% domain and ≥80% overall line/branch coverage | PASS; 1,143/1,145 lines (99.83%), 1,008/1,044 branches (96.55%); Core + ValueObject: 859/859 lines, 902/936 branches (96.37%) |
| `composer mutation` | MSI and covered-code MSI ≥80% | PASS; both 97.17%; 1,837 generated, 1,764 direct kills, 52 escapes, 17 errors, four timeouts; mutation coverage 100%; direct kills 96.03% |
| `composer test-conformance` | All applicable rules pass | PASS; 44 tests, 5,220 assertions |
| `composer psalm` | Error level 1, zero errors | PASS; no findings. Local single-threaded invocation due to unavailable IPC; no scope changed |
| `kcode security:scan`, secret scan and self-test, fail-closed group | §24 decision passed | PASS on the measured revision; independent receipt below |

The original instruction lanes are reproduced without recalibration. Both
runs have zero GC runs; timing and path coverage (469/1,253 paths, 37.43%)
are informational rather than alternative thresholds.

| PHP 8.4.29 / Valgrind 3.24.0 mode | Reference Ir | Measured Ir | Change |
| --- | ---: | ---: | ---: |
| OPcache | 159,600,421 | 159,930,083 | +0.2066% |
| JIT | 127,949,431 | 123,557,422 | −3.4326% |

Documentation verification, lint, references and 52 executable examples
(two illustrative) passed. Specification check: 8/8 without warning.
Strict Composer validation and both dependency audits passed. The generated
local CycloneDX SBOM resolves 115 components and 214 relationships with zero
unresolved requirements. [Hosted SBOM artifact](https://github.com/KaririCode-PHP/serializer/actions/runs/52385782476/artifacts/18087612477):
SHA-256 `2a93af40b3719361c77f36673b80b965307463552eb11e5e24ac2194bebb6ebb`.

## Independent G6 evidence

The owner-controlled [DevKit run 52394181698](https://github.com/KaririCode-PHP/devkit/actions/runs/52394181698/job/162066164943)
scanned exactly the measured, clean Serializer revision. Owner revision
`d65afda933f5d97b9cbc7127c3a08eba36039fa7`, manifest SHA-256
`f1b37673a1a11081e636813f8ac03c5c00797c4e3795dc9f2c5e80610a273ea4`.
Configuration digest
`6e011efb01895c46333cad840124ddb5e1cf04379b54b3f3c28ce5f37d9dea03`
and policy digest
`7ea49710bc6e7d638b83fec1c08efb065a69e2e5865c3d37f87d8bfd4528dbf2`
are unchanged. Medium-or-higher and unknown-severity findings block.

All six providers completed, with zero findings and zero blocking findings:
Composer Audit 2.11.4 (application and toolchain), Gitleaks 8.30.1,
OpenGrep 2.2.0 (source and configuration), Psalm Taint 6.19.1.
Secret scan, self-test and 191 fail-closed tests / 492 assertions passed.
[Receipt artifact 18090633068](https://github.com/KaririCode-PHP/devkit/actions/runs/52394181698/artifacts/18090633068)
SHA-256 `0b91c3904fc85b4dc16698bc4471f36a941cc92ca9bbd6759289cebfd9768085`.
The downloaded ZIP, internal SHA256SUMS, source and lock digests and
evidence SHA-256 `8f596e00f49e1a35c33f58fc6fd88b4a140c89df522986557bb55c73c7be95c7`
were independently verified. Recomputed by the verified DevKit 1.15.0
evidence verifier: valid, passed, no reasons.

## Review and admission

Automated gates for the measured revision: G1 PASS, G4 PASS, G5 PASS,
G6 PASS. The independent engineering review (AI-assisted, distinct reviewer,
2026-12-28) examined the measured revision, the signed 4.0.1 runtime, the
actual dependency changes and existing §18 dispositions. No new prohibited
antipattern was identified; §18 and §29.2 are unchanged between Specification
4.10.3 and 4.11.0. All nine imported Contract definitions are byte-identical
between 2.16.0 and 2.17.2; the seven relevant Exception definitions have
identical executable PHP token sequences between 2.1.10 and 3.0.1.
The Serializer code allocation is unchanged.

### Not automated

- **G2:** Accepted by the independent engineering reviewer on 2026-12-28,
  reviewed local revision `db2fb850db4bf2c8a319725a5f335ac9c0a6f163`,
  identical remote tree at `25dcee5e1b946d37c7467fac2c425c6277e46235`
  (tree `8535e445a58491893e396e049d948f65add20eaa`). All 46 public API
  type docblocks contain C2–C5 labels and PHP examples. E-101 capability
  presentation, use cases, boundaries and document organization were reviewed.
  The observer lifecycle claim and runnable example, supported-version table
  and historical compatibility note were corrected and reviewed again.
  The changed class docblock does not change executable PHP tokens.
  The documentation checks and 52 executable examples were rerun successfully
  on that content; two illustrative examples remain explicitly identified.
- **G3:** On 2026-12-28 the independent engineering reviewer found no P0
  in the dependency-migration scope at measured revision
  `cd8b5f4feba71eab1840de0085120f0c575e8ea8` and confirmed that the
  documentation successor did not affect that disposition. This is a
  scoped engineering review, not a human review or a new whole-system
  certification.

The recording commit follows the reviewed revision as required by §29.4.
The maintainer's promotion decision, exact final-candidate automated
verification and signed publication remain separate from these recorded
measurements. No gate or threshold is relaxed.
