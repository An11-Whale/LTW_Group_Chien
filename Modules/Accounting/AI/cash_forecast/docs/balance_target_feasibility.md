# ACC-AI-02 Balance Target Feasibility

## 1. General Information

- Project: ERP.Core
- Module: Accounting
- Owner: TV5
- Stage: Week 1 - G5.3
- Version: 0.1
- Date: 2026-12-25
- Dataset strategy: Option B
- G0: PENDING
- G1: PENDING
- Training authorization: FALSE

## 2. Objective

Assess the feasibility of using reconstructed
Berka balances for cutoff features and future
weekly ending balance targets.

The official ending balance requirement is retained.

## 3. Previous Audit Evidence

- Selected accounts: 20.
- Balance scope transactions: 8812.
- Account-days: 6964.
- Unique reconstructed days: 6617.
- Unresolved days: 347.
- Unique transactions: 8152.
- Unresolved transactions: 660.
- Independent audit execution: PASS.
- Balance quality: REVIEW_REQUIRED.

## 4. Weekly Dataset Scope

- Weekly rows: 4814.
- Observed weeks: 4006.
- Unobserved weeks: 808.
- G4 scoped transactions: 8793.

The original G4 dataset remains unchanged.

## 5. Weekly Balance Candidate Policy

Use the first observed reconstructed opening
and last observed reconstructed closing balance
only when all observed daily chains are unique,
internally connected and in the same segment.

Check the exact weekly balance equation.

Boundary weeks are excluded from conditional
target eligibility.

## 6. Weekly Balance Status Distribution

| Status | Weeks | Percentage |
|---|---:|---:|
| BOUNDARY_WEEK | 40 | 0.83091% |
| CONDITIONAL_INTERNAL_BALANCE | 3619 | 75.176568% |
| UNOBSERVED | 808 | 16.784379% |
| UNRESOLVED_DAILY_CHAIN | 347 | 7.208143% |

Status categories are mutually exclusive.

## 7. Conditional Weekly Balance Coverage

Conditional balance weeks: 3619.

Percentage of calendar weeks:
75.176568%.

Percentage of observed weeks:
90.339491%.

These are internally reconstructed candidates,
not independently verified calendar-end balances.

## 8. Missing and Boundary Policy

Unobserved weeks have no monetary balance candidate.

Unresolved daily chains are not repaired.

No forward-fill, backward-fill or zero imputation
is applied to missing balances.

Boundary-week candidates are not eligible for
the conditional horizon evaluation.

## 9. Cutoff Balance Assessment

Selection cutoff: 1998-01-25.

Accounts checked: 20.

Conditional cutoff accounts: 16.

Accounts with an observed transaction on cutoff day:
4.

Verified cutoff balances: 0.

A last observed transaction balance does not prove
the actual balance at the calendar cutoff.

## 10. Provisional Evaluation Periods

Three consecutive 12-week validation periods
and one 12-week final test period are reserved.

Final test: 1998-10-05
through 1998-12-27.

These periods are feasibility windows only.
Official rolling-origin splits remain pending G8.

## 11. Horizon Eligibility

Each horizon must contain consecutive calendar
weeks with observed nonboundary cash flow.

Conditional balance windows also require valid
internal balance candidates in every target week.

Joint windows additionally require an immediately
preceding eligible origin balance, continuous
balance links and an exact cumulative equation.

This is a conservative feasibility screen,
not a final instructor-approved target policy.

## 12. Final Test Horizon Coverage

| Horizon | Cashflow accounts | Balance accounts | Joint accounts | Joint windows | Verified windows |
|---:|---:|---:|---:|---:|---:|
| 4 | 11/20 | 7/20 | 6/20 | 18 | 0 |
| 8 | 2/20 | 2/20 | 1/20 | 1 | 0 |
| 12 | 0/20 | 0/20 | 0/20 | 0 | 0 |

No account is reselected based on these results.

## 13. Ground Truth and Leakage Limitations

Transaction dates are available, but verified
creation timestamps are not.

The reported balances do not establish external
opening balances or complete calendar-day coverage.

Conditional candidates must not be presented
as independently verified ground truth.

No future balance enters an earlier origin.

## 14. Dataset and Baseline Limitations

Historical open AR/AP snapshots remain unavailable.

B2 and ABL1 remain blocked by missing AR/AP.

Currency, source license, independence and
point-in-time availability remain unverified.

The three datasets must not be artificially joined.

## 15. Decision and Escalation

Balance target status: CONDITIONAL_INTERNAL_ONLY.

Ending balance target approval: FALSE.

Official dataset requirements satisfied: FALSE.

Present the missing target coverage and AR/AP
limitations to the Leader and instructor.

Do not remove the ending balance requirement,
change the selected accounts, or lower the
official acceptance thresholds without approval.

## 16. Final Status

G5.3 feasibility audit execution: PASS.

G5 balance reconstruction and feasibility work:
COMPLETED FOR REVIEW.

Full balance reconciliation: NOT ESTABLISHED.

G0: PENDING.

G1: PENDING.

Training authorization: FALSE.
