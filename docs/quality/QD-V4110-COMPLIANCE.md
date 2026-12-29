# QD-V4110-COMPLIANCE: kariricode/serializer

Quality record of version 5.1.0 against KaririCode Specification 4.11.0 (§29.4).
The gates ran on 2026-12-29 on revision [`6aefe3e80`](https://github.com/KaririCode-PHP/serializer/commit/6aefe3e80c54b3d178cd9b1dad83143c4c8b9e6c),
with PHP 8.4.29, the official KaririCode DevKit 1.15.0 (`kcode.phar`, SHA-256
`27d68088e0d467b7c1f2a3349dab10608198415d88ef086192c7b56169a1bc9a`) and the tools locked in `devkit.lock`.
The next commit adds these results and the day of the release, and changes nothing else.

- **Status: PASS** (G1, G4 and G5)

**Standards:** Specification 4.11.0; ARFA 1.3 level 1; ASVS 5.0 level 2 (`composer.json`, `extra.kariricode`).

G6, the security gate of §24, runs on the exact commit of the release, so its result cannot be
in this file: the GitHub release carries its evidence.

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Static analysis | `composer phpstan` | level max, no error, no baseline | no error | pass |
| Code style | `composer cs-check` | no file to fix (`@PER-CS3x0`) | 0 of 107 files | pass |
| Complexity | `composer complexity` | budgets of §13, cognitive complexity included | 254 methods within the budgets, 0 accepted | pass |
| Algorithmic cost | `composer perf-audit` | no finding outside the baseline (§13.3) | 56 files, 0 findings, 0 accepted | pass |
| Instruction counts | `composer perf-cachegrind` | each lane within 1% of its baseline (§13.4) | serializer-serialize: 154,536,193 opcache (-3.17%), 115,792,769 jit (-9.50%) instructions per steady pass | pass |
| Unit tests | `composer test` | every suite passes; no failure, warning, deprecation or risky test | 850 tests, 35,415 assertions | pass |
| Coverage | `kcode test --coverage` | §19.5: 90% of the domain, 80% overall | lines: 99.74% (1,152 of 1,155), domain 99.66% (868 of 871); branches: 98.99% (980 of 990), domain 98.87% (874 of 884); counted on a copy of `src/` in which the 39 unqualified calls of functions such as `substr()` have a leading backslash, because PHP 8.4 compiles each of them to two paths and the second one, a function of that name in the namespace, does not exist (a lower bound: 3 tests that Xdebug cannot follow in a useful time left out of the branch count) | pass |
| Mutation | `composer mutation` | MSI and covered-code MSI at least 80% (§19.4) | covered-code MSI 97%, 1,900 mutants, 54 not detected | pass |
| Conformance | `composer test-conformance` | the rules of §29.2 pass | 73 tests, 8,209 assertions, part of the suite above | pass |
| Type coverage | `composer psalm` | error level 1, no error, no baseline | no error | pass |
| Security | `composer security` | no advisory, no secret, the fail-closed suite passes (§24) | no advisory in the project and toolchain locks, 0 secrets, 196 fail-closed tests | pass |
| Specification | `kcode spec:check` | nothing failed | 8 checks passed, 0 warnings | pass |
| Examples (§17.3) | `kcode docs:examples:run` | every example that is not illustrative runs | 52 run, 2 illustrative | pass |

## Reproduction

[CI run 52507433493](https://github.com/KaririCode-PHP/serializer/actions/runs/52507433493) ran every check above except coverage and the instruction counts,
which CI does not repeat. Coverage ran on the same revision in a container without network, with PCOV for lines and Xdebug for branches, PHP 8.4.27: `kcode test --coverage`, and PHPUnit with `--path-coverage`. Xdebug 3.4.5 had one correction there, a bounds check that it lacks when a generator resumes and without which it can end the process.
The instruction counts ran in a container without network, with Valgrind 3.24.0 and PHP 8.4.29, the build of the baseline.

The same lanes in 5.0.0, counted with the same image:

| Lane | 5.0.0 | 5.1.0 | Change |
|---|---:|---:|---:|
| `serializer-serialize`, OPcache | 166,417,076 | 154,536,193 | −7.1% |
| `serializer-serialize`, JIT | 127,150,080 | 115,792,769 | −8.9% |

## Not automated

An independent reviewer decided these gates on 2026-12-29, on revision
`6aefe3e80c54b3d178cd9b1dad83143c4c8b9e6c`. The reviewer is an AI agent (Claude) that wrote
two corrections of the code, each with its test: the one that keeps references out of query data
(commit bc69e6e) and the one that builds the path of a backed enum only for a refusal (commit
c0ff62b). It also wrote the text on the supply chain in SECURITY.md (commit 7dcc6c8) and the wording
of the corrections it asked for, and none of the other changes. The coordinating agent read them
line by line before they were committed.

| Gate | Decision | What it rests on |
|---|---|---|
| G2, the content: C1–C5 of §17.1, the README rules of §17.2, and whether each document serves its kind (§17.6) | Accepted | Every document that changed since 5.0.0 was read against the code, and the corrections of this review are part of it. ADR-008, the README and the changelog now name both changed results and the one exception to the compatibility promise. |
| G3: a manual review for P0 issues | Accepted, no P0 | About two million random comparisons with 5.0.0, reading and writing in all four formats, and one million more with the final code of the traversal gave the same results and the same refusals, except the CSV record that the changelog names. 160,000 names or elements are read in 0.1 to 0.3 seconds, where 5.0.0 needed two seconds for 20,000 names. |
| G4: the declared levels have evidence | Accepted | composer.json, the README, SPEC-001 and SECURITY.md declare the same levels, and every test that the ASVS map names exists. The 196 fail-closed tests pass, and the new test of the reading cost fails on the code of 5.0.0 and passes on this version. |

The decision covers the commits after that revision as well: they add one correction of documents that the reviewer proposed and this record,
and change nothing else.

The review read the complete difference to 5.0.0 and tried it on PHP 8.4.21 with libxml 2.9.14, not with libxml 2.13; it did not repeat the full static analysis and the mutation run, because CI runs them. CI does not count instructions, so this record holds the table: the benchmark of serialize() needs fewer than in 5.0.0, with OPcache and with the JIT, and the review found the same on another PHP build. A long list that holds only floats takes about 10 to 30 % longer to write as JSON than in 5.0.0; ordinary data takes less time. The costs that still grow faster than the data come from libxml and from PHP's hash table: an application has to bound the size of a body and the number of names, as the README says.
