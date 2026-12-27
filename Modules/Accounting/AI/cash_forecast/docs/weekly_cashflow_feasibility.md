# ACC-AI-02 Weekly Cash Flow Feasibility Report

## 1. General Information

- Project: ERP.Core
- Module: Accounting
- AI task: ACC-AI-02
- Owner: TV5
- Stage: Week 1 - G4.7 and G4.8
- Version: 0.1
- Dataset strategy: Option B
- Report date: 2026-12-25
- G0 approval: PENDING
- Training authorization: NOT AUTHORIZED

## 2. Objective

Independently verify the weekly cash flow pilot
and assess its suitability for subsequent research.

This report does not approve an official dataset.

## 3. Dataset Scope

| Metric | Value |
|---|---:|
| Source accounts | 4500 |
| Source transactions | 1056320 |
| Selected accounts | 20 |
| Selected transactions | 8835 |
| Transactions in scope | 8793 |
| Excluded boundary transactions | 42 |
| Selection cutoff | 1998-01-25 |
| Pilot end | 1998-12-27 |

The selected accounts remain unchanged.

## 4. Independent Reconciliation Method

The audit uses Python standard-library CSV,
datetime and Decimal processing.

It does not import the original weekly builder.

Source transactions are aggregated independently
by account and Monday-start calendar week.

Every saved weekly record is checked individually.

## 5. Account-Level Reconciliation

| Metric | Result |
|---|---:|
| Passed accounts | 20/20 |
| Failed accounts | 0 |
| Verified weekly keys | 4814 |
| Weekly value mismatches | 0 |

Every selected account passed exact reconciliation.

## 6. Monetary Reconciliation

| Metric | Total | Difference |
|---|---:|---:|
| Inflow | 36588310.00 | 0 |
| Outflow | 35550578.60 | 0 |
| Net cash flow | 1037731.40 | 0 |

Source monetary units are preserved.

Currency candidate: CZK.

Currency verification remains PENDING.

## 7. Weekly Observation Coverage

| Metric | Value |
|---|---:|
| Calendar rows | 4814 |
| Observed rows | 4006 |
| Unobserved rows | 808 |
| Overall coverage | 83.215621% |
| Boundary weeks flagged | 53 |

Observation coverage does not establish complete
real-world transaction capture.

## 8. Pre-Cutoff and Post-Cutoff Coverage

| Period | Calendar rows | Observed rows | Coverage |
|---|---:|---:|---:|
| Before or at cutoff | 3854 | 3263 | 84.665283% |
| After cutoff | 960 | 743 | 77.395833% |

Post-cutoff coverage is diagnostic only.

Accounts must not be reselected based on these results.

## 9. Missing and Zero Observations

Unobserved weekly monetary targets remain missing.

Observed zero monetary values are retained.

No monetary imputation was performed.

The source does not establish whether all
unobserved weeks represent true zero activity.

## 10. Boundary Handling

Known partial calendar weeks are excluded from
the aggregation scope and counted separately.

Excluded source transactions:
42.

Excluded transaction amount:
82116.80.

The raw records remain unchanged.

Potential observation boundary weeks are flagged.

## 11. Horizon Feasibility Method

Diagnostic target windows contain 4, 8 or 12
consecutive calendar weeks within one period.

A complete window requires observed monetary
targets in every week and no flagged boundary week.

These windows assess target availability only.

They do not establish valid forecast origins,
feature availability or approved model splits.

## 12. Horizon Coverage Results

| Period | Horizon | Possible windows | Complete windows | Accounts with complete window |
|---|---:|---:|---:|---:|
| PRE_CUTOFF | 4 | 3794 | 1822 | 20/20 |
| PRE_CUTOFF | 8 | 3714 | 971 | 20/20 |
| PRE_CUTOFF | 12 | 3634 | 477 | 20/20 |
| VALIDATION_1_PROVISIONAL | 4 | 180 | 69 | 15/20 |
| VALIDATION_1_PROVISIONAL | 8 | 100 | 20 | 8/20 |
| VALIDATION_1_PROVISIONAL | 12 | 20 | 3 | 3/20 |
| VALIDATION_2_PROVISIONAL | 4 | 180 | 25 | 9/20 |
| VALIDATION_2_PROVISIONAL | 8 | 100 | 4 | 3/20 |
| VALIDATION_2_PROVISIONAL | 12 | 20 | 0 | 0/20 |
| VALIDATION_3_PROVISIONAL | 4 | 180 | 40 | 12/20 |
| VALIDATION_3_PROVISIONAL | 8 | 100 | 11 | 3/20 |
| VALIDATION_3_PROVISIONAL | 12 | 20 | 1 | 1/20 |
| FINAL_TEST_PROVISIONAL | 4 | 180 | 37 | 11/20 |
| FINAL_TEST_PROVISIONAL | 8 | 100 | 5 | 2/20 |
| FINAL_TEST_PROVISIONAL | 12 | 20 | 0 | 0/20 |

A zero complete-window count is a data limitation,
not a reason to invent targets or change accounts.

The provisional final test contains 12 calendar weeks.
Its last calendar week is flagged as a boundary under
the current pilot policy. Therefore, the strict H12
complete-window criterion cannot be satisfied.

This is a limitation of the current diagnostic design,
not proof that all Berka H12 forecasts are infeasible.

## 13. Target Feasibility

| Target | Status |
|---|---|
| Weekly inflow | Available for observed weeks |
| Weekly outflow | Available for observed weeks |
| Weekly net cash flow | Available for observed weeks |
| Ending cash balance | Pending G5 reconciliation |

The official ending balance target is retained.

## 14. Baseline and Ablation Feasibility

| Experiment | Status |
|---|---|
| B1 Seasonal naive | Potential, not evaluated |
| B2 Due-date schedule | Blocked by historical AR/AP gaps |
| ABL1 Remove AR/AP | Blocked by historical AR/AP gaps |
| ABL2 Direct net prediction | Potential, not evaluated |

Barnet and Mendeley remain separate references.

No artificial entity-level merge is authorized.

## 15. Leakage and Independence

Selection uses pre-cutoff transaction history.

Static client relationships have been screened.

Historical relationship availability and economic
independence remain unverified.

Verified creation timestamps are unavailable.

Final point-in-time feature eligibility is pending.

## 16. Outstanding Requirements

- Final transaction dictionary approval.
- Currency verification.
- Source license clearance.
- Independent entity verification.
- G5 balance reconstruction and reconciliation.
- Historical AR/AP availability.
- G8 rolling fold and final test approval.
- G0 and G1 approval.

## 17. Data Protection and Evidence

Protected files verified unchanged:
10/10.

The check includes eight raw Berka CSV files,
the selected account inventory and weekly dataset.

SHA256 hashes were compared before and after auditing.

No model training was executed.

Supporting files:

- weekly_cashflow_reconciliation.csv
- weekly_cashflow_reconciliation_summary.csv
- weekly_cashflow_horizon_coverage.csv
- weekly_cashflow_feasibility_summary.csv

Review derived account-level reports before sharing.

## 18. Final Decision

Independent reconciliation: PASS.

Weekly pilot construction: COMPLETED.

Dataset feasibility: CONDITIONAL_PILOT_ONLY.

Official dataset requirements satisfied: FALSE.

G0 approval: PENDING.

G1 approval: PENDING.

Training authorization: NOT AUTHORIZED.

Next stage: G5 Balance Reconstruction and Audit.
