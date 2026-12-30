# QD-V4120-COMPLIANCE: kariricode/serializer

Quality record of version 5.2.0 against KaririCode Specification 4.12.0 (§29.4).
The gates ran on 2026-12-30 on revision [`1e8720149`](https://github.com/KaririCode-PHP/serializer/commit/1e8720149ca988df703c8fa1b40645329137eaef),
with PHP 8.4.29, the official KaririCode DevKit 1.15.0 (`kcode.phar`, SHA-256
`27d68088e0d467b7c1f2a3349dab10608198415d88ef086192c7b56169a1bc9a`) and the tools locked in `devkit.lock`.
The commits after it add these results and corrections of documents, and change nothing else.

- **Status: PASS** (G1, G4 and G5)

**Standards:** Specification 4.12.0; ARFA 1.3 level 1; ASVS 5.0 level 2 (`composer.json`, `extra.kariricode`).

G6, the security gate of §24, is decided from the receipt of the exact commit of the release (§24.7), so its
result cannot be in this file: the GitHub release publishes the receipt and the SHA-256 of its `SHA256SUMS`.

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Static analysis | `composer phpstan` | level max, no error, no baseline | no error | pass |
| Code style | `composer cs-check` | no file to fix (`@PER-CS3x0`) | 0 of 107 files | pass |
| Complexity | `composer complexity` | budgets of §13, cognitive complexity included | 254 methods within the budgets, 0 accepted | pass |
| Algorithmic cost | `composer perf-audit` | no finding outside the baseline (§13.3) | 56 files, 0 findings, 0 accepted | pass |
| Instruction counts | `composer perf-cachegrind` | each lane within 1% of its baseline (§13.4) | serializer-serialize: 154,534,861 opcache (-3.17%), 115,741,649 jit (-9.54%) instructions per steady pass | pass |
| Unit tests | `composer test` | every suite passes; no failure, warning, deprecation or risky test | 850 tests, 35,417 assertions | pass |
| Coverage | `kcode test --coverage` | §19.5: 90% of the domain, 80% overall | lines: 99.74% (1,152 of 1,155), domain 99.66% (868 of 871); branches: 98.99% (980 of 990), domain 98.87% (874 of 884); counted on a copy of `src/` in which the 39 unqualified calls of functions such as `substr()` have a leading backslash, because PHP 8.4 compiles each of them to two paths and the second one, a function of that name in the namespace, does not exist (a lower bound: 3 tests that Xdebug cannot follow in a useful time left out of the branch count) | pass |
| Mutation | `composer mutation` | MSI and covered-code MSI at least 80% (§19.4) | covered-code MSI 97%, 1,900 mutants, 54 not detected | pass |
| Conformance | `composer test-conformance` | the rules of §29.2 pass | 73 tests, 8,211 assertions, part of the suite above | pass |
| Type coverage | `composer psalm` | error level 1, no error, no baseline | no error | pass |
| Security | `composer security` | no advisory, no secret, the fail-closed suite passes (§24) | no advisory in the project and toolchain locks, 0 secrets, 196 fail-closed tests | pass |
| Specification | `kcode spec:check` | nothing failed | 7 checks passed, 1 warning | pass |
| Examples (§17.3) | `kcode docs:examples:run` | every example that is not illustrative runs | 52 run, 2 illustrative | pass |

The one warning of `kcode spec:check` says that DevKit 1.15.0 checks against Specification 4.11.0. Neither 4.11.1 nor
4.12.0 changed a check of that command.

## Reproduction

[CI run 52819762583](https://github.com/KaririCode-PHP/serializer/actions/runs/52819762583) ran every check above except coverage and the instruction counts,
which CI does not repeat. Coverage ran on the same revision in a container without network, with PCOV for lines and Xdebug for branches, PHP 8.4.27: `kcode test --coverage`, and PHPUnit with `--path-coverage`. Xdebug 3.4.5 had one correction there, a bounds check that it lacks when a generator resumes and without which it can end the process.
The instruction counts ran in a container without network, with Valgrind 3.24.0 and PHP 8.4.29, the build of the baseline.

## Not automated

An independent reviewer decided these gates on 2026-12-30, on revision
`1e8720149ca988df703c8fa1b40645329137eaef`. The reviewer is an AI agent (Claude) that wrote
none of the changes, apart from the wording of the corrections it asked for. Another such agent had
reviewed the library in depth before.

| Gate | Decision | What it rests on |
|---|---|---|
| G2, the content: C1–C5 of §17.1, the README rules of §17.2, and whether each document serves its kind (§17.6) | Accepted | Every changed sentence was compared with the code, the lock, the workflow, the tags of Contract and Exception and the text of Specification 4.12.0, together with the unchanged text around it; 124 local links and the documentation checks of DevKit show no error, and 52 examples run (2 are illustrative). Accepted with seven small corrections of texts; none of them is about behavior. |
| G3: a manual review for P0 issues | Accepted, no P0 | Independent judges (Python, Node, PHP itself and models written from the documentation) agreed with the readers on 640,000 JSON texts, 300,000 CSV texts and query strings and 144,000 property assignments, and on 60,000 XML documents except for 89 that break only the namespace rules; none of 187 hostile XML documents was accepted or opened a file (PHP 8.4.21, libxml 2.9.14). No P0: no data loss, no control bypassed, no wrong result, and no crash or endless loop within the default limits. |
| G4: the declared levels have evidence | Accepted | `composer.json`, README, SECURITY.md and SPEC-001 declare the same levels, and every test that the ASVS map names exists. For V1.2.10, V1.5.1, V1.5.3 and V15.3.3, eleven changes that break the control in a copy of the code each made the named tests fail. |

The decision covers the commits after that revision as well: they add 7 corrections of documents in the reviewer's own words and this record,
and change nothing else.

`src/` uses nine types of Contract, and they have the same code in 2.16.0 and 3.0.0. The reviewer ran the suites, apart from
`CostGrowthTest`, on four pairs of Contract and Exception, from 2.16.0 with 3.0.1 to 3.0.0 with 3.1.0: 821 tests passed on each.
In an offline resolution, `composer update` takes Contract 3.0 only where nothing else in the project asks for 2.x. This review did
not cover PHP 8.5 and libxml 2.13 or later, which CI runs, and took the full suites, both analysers, the coverage, the mutation
score and the instruction counts from the runs named above.
