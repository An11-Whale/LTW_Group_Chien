# ACC-AI-02 Balance Reconstruction and Audit

## 1. General Information

- Project: ERP.Core
- Module: Accounting
- Owner: TV5
- Stage: Week 1 - G5.1 and G5.2
- Version: 0.1
- Report date: 2026-12-25
- Dataset strategy: Option B
- G0 approval: PENDING
- Training authorization: NOT AUTHORIZED

## 2. Objective

Assess whether reported transaction balances can
support an internally consistent daily sequence.

This report does not approve the ending balance target.

## 3. Dataset Scope

| Metric | Value |
|---|---:|
| Selected accounts | 20 |
| Selected source transactions | 8835 |
| Balance scope transactions | 8812 |
| Transactions after pilot end excluded | 23 |
| Account-days | 6964 |
| Selection cutoff | 1998-01-25 |
| Pilot end | 1998-12-27 |

Transactions before the first complete aggregation
week are retained for balance reconstruction.

No transaction after the pilot end is used.

The balance scope therefore differs from G4.

## 4. Balance Equation

For each transaction:

balance_after = balance_before + signed_amount

PRIJEM is provisionally positive.
VYDAJ and VYBER are provisionally negative.

The final transaction dictionary remains pending.

## 5. Reconstruction Method

All possible transaction orders are examined for
daily groups containing up to eight transactions.

The search stops after two valid orders are found.

Transaction IDs are identifiers, not timestamps.

All monetary calculations use Decimal arithmetic.

## 6. Anchor and Inference Policy

A unique closing balance from the preceding
observed day may anchor the next observed day.

When no such anchor exists, a unique chain may
establish a new inferred segment.

An inferred opening is not an independently
verified opening balance.

Calendar gaps are recorded. They do not establish
that no omitted transactions occurred.

## 7. Reconstruction Status Distribution

| Status | Account-days | Transactions | Day percentage |
|---|---:|---:|---:|
| COMPLETE_ANCHORED_UNIQUE | 6250 | 7756 | 89.747272% |
| COMPLETE_INFERRED_UNIQUE | 367 | 396 | 5.26996% |
| AMBIGUOUS_ANCHORED | 0 | 0 | 0.0% |
| AMBIGUOUS_INFERRED | 0 | 0 | 0.0% |
| ANCHOR_MISMATCH | 339 | 640 | 4.867892% |
| NO_COMPLETE_CHAIN | 8 | 20 | 0.114877% |
| SEARCH_LIMIT | 0 | 0 | 0.0% |

## 8. Independent Audit Method

The audit uses an adjacency-based chain search
rather than the original permutation search.

It independently checks source transaction values,
chain classifications, sequence positions, daily
equations and cross-day links.

## 9. Independent Audit Results

| Check | Passed |
|---|---:|
| Source transaction checks | 8812 |
| Daily classification checks | 6964 |
| Account audits | 20/20 |
| Weekly cash flow checks | 4814/4814 |
| Daily balance equations | 6617 |
| Within-day links | 1535 |
| Cross-day anchor links | 6250 |

## 10. Unique Reconstruction Coverage

| Metric | Result |
|---|---:|
| Unique days | 6617 |
| Anchored unique days | 6250 |
| Inferred unique days | 367 |
| Unique day coverage | 95.017231% |
| Unique transactions | 8152 |
| Unique transaction coverage | 92.510213% |

These percentages measure internal reconstruction,
not independently verified bank balances.

## 11. Unresolved Cases

| Status | Period | Account-days | Transactions |
|---|---|---:|---:|
| ANCHOR_MISMATCH | POST_CUTOFF | 65 | 125 |
| ANCHOR_MISMATCH | PRE_CUTOFF | 274 | 515 |
| NO_COMPLETE_CHAIN | PRE_CUTOFF | 8 | 20 |

Unresolved days: 347.

Unresolved transactions: 660.

## 12. Failure Interpretation

Anchor mismatches indicate disagreement with the
preceding reconstructed closing balance.

Ambiguity indicates multiple internally consistent
transaction orders.

No complete chain indicates that the available
records cannot form a complete daily sequence.

These categories do not establish the root cause.

## 13. Missing and Ambiguous Balances

Unresolved daily opening and closing balances
remain missing.

No transaction is deleted or corrected.

No artificial sequence or balance is generated.

An unresolved day interrupts balance propagation.

## 14. Weekly Cash Flow Consistency

G4 weekly keys verified: 4814/4814.

G4 scoped transactions: 8793.

Additional balance-only boundary transactions:
19.

The G4 dataset is not overwritten.

## 15. Limitations and Leakage

- No verified transaction timestamps within a day.
- No independent external opening balance.
- No proof of complete activity during calendar gaps.
- Currency and transaction dictionary remain pending.
- Post-cutoff results must not drive account reselection.
- Reconstructed features require separate as-of review.
- The ending balance target remains unapproved.

## 16. Final Decision

G5.1 reconstruction execution: PASS.

G5.2 independent audit execution: PASS.

Balance quality: REVIEW_REQUIRED.

Full balance reconciliation is not established.

Ending balance target approval: PENDING.

G0 approval: PENDING.

G1 approval: PENDING.

Training authorization: NOT AUTHORIZED.

Next: G5.3 Balance Target Feasibility.
