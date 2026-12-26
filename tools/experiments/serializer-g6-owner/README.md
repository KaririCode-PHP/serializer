# Independent Serializer G6 pilot (owner-controlled, unadmitted)

This disposable verification branch is not the candidate, and must not be
merged into its source. The scanned source is Serializer PR #19 at the
independently fetched commit `f1d4057e67a25386323df1d1a42c88e08c11c4b6`, tree
`fd7a30b1c1b4cac12ffeff321ab94e453d2a7cb9`. Its Git archive SHA-256 is
`69a31c6f5f100f7ae6edee1ce983442c30327c32f17be986908e0d4112b744d1`.
No arbitrary ref, repository or user-provided shell command is accepted.

The owner approved the exact configuration digest
`6e011efb01895c46333cad840124ddb5e1cf04379b54b3f3c28ce5f37d9dea03`
and retained policy digest
`7ea49710bc6e7d638b83fec1c08efb065a69e2e5865c3d37f87d8bfd4528dbf2`.
This relocates only the absolute executable paths to a newly created,
owner-only directory outside the source checkout. All six required
providers, tool versions, executable digests, output bounds, timeouts
and blocking severity are unchanged. No fallback, findings suppression,
provider substitution, or incomplete-result override is permitted.

The independent CI source installs the admitted DevKit using the
existing exact pinned installer, verifies external scanner pins and
OpenGrep signature, installs Psalm from a separate lock, then checks out
the exact candidate and runs DevKit G6. It uses read-only contents
permission and no publication/attestation authority. The temporary
read-only API token is limited to the DevKit installer step; no candidate
autoloader is invoked in that step.

The scan produces canonical JSON, SARIF, separate exit codes, version
and lock receipts. A separate verifier calls the actual admitted PHAR's
SecurityEvidence::verify API, recomputing the policy decision using
independently supplied source identity and the digest captured in the
runner's scan output. The generated run identity is read only after
binding evidence to that independent digest. A valid incomplete result
is not a pass. This recomputation is not an attestation.

Local controls successfully verified an existing incomplete scan
(exit 1), rejected its wrong revision (exit 2), and rejected its wrong
receipt digest (exit 2). These are verifier tests, not a successful
six-provider scan. Full G6, ASVS disposition, and component admission
remain distinct. Do not merge or tag the candidate on the basis of this
pilot alone.
