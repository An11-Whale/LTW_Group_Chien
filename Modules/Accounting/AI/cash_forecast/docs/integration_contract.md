# ACC-AI-02 Integration Contract

## 1. Status

Week 1 design draft. Pending team and instructor review.

## 2. Traceability

ACC-FR-07 -> ACC-MF-07 -> ACC-AC-07.
Integration dependency: ACC-MF-05.

## 3. Snapshot Provider

Laravel creates an authorized immutable scenario snapshot.
Persist entity, currency, version, request ID, idempotency
key, source version and trusted cutoff timestamp.

## 4. Input Validation

Validate before enqueueing and again in the local service.
Verify posting date and creation time upstream.
Do not infer missing amounts or invoice state.

## 5. Queue and Idempotency

Bind idempotency keys to immutable request content.
Repeated identical requests reuse the existing job/result.
A reused key with different content must be rejected.
Retry limits and timeout policy require team agreement.

## 6. Local Inference

The service must run locally without third-party AI APIs.
No inference is implemented in this stage.

## 7. Output Validation

Check contract shape, horizon, quantile ordering,
request identity and actual checkpoint registry.
Reject invalid responses before persistence.

## 8. Authorization and Version Revalidation

Recheck ACL and snapshot version before showing,
accepting or rejecting a prediction.
A changed snapshot invalidates the stale result.
Expired is a proposed ERP lifecycle state, not a new
status inserted into the official AI output JSON.

## 9. Human Review

Authorized accounting reviewers accept or reject scenarios.
No automatic journal entry or ledger modification.

## 10. Failure Handling

Distinguish invalid input, insufficient data, timeout,
model unavailable, expired snapshot and unauthorized access.
Do not fabricate a fallback prediction.

## 11. Testing Scope

Contract unit tests use synthetic fixtures.
They do not count as the 30 real ERP integration tests,
20 actual model errors or the final real holdout evaluation.

## 12. Pending Decisions

Approve money precision, timezone policy, identifier types,
history eligibility, completeness denominator, lifecycle,
source version metadata and model registry verification.

G0: PENDING.
G1: PENDING.
Training authorization: FALSE.
