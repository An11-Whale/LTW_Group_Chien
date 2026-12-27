# ACC-AI-02 Weekly Aggregation Policy

## 1. General Information

- Project: ERP.Core
- Module: Accounting
- AI Task: ACC-AI-02 Cash Flow Forecasting
- Owner: TV5
- Stage: Week 1 - G4.3
- Version: 0.1
- Dataset strategy: Option B
- Policy approval: PENDING
- G0 approval: PENDING
- Training authorization: NOT AUTHORIZED

## 2. Objective

Transform transaction-level Berka records into
account-level weekly cash flow observations.

This policy supports preliminary feasibility analysis.
It does not authorize official model training.

## 3. Input Data

| Source | Required fields |
|---|---|
| account.csv | account_id, date |
| trans.csv | trans_id, account_id, date, type, amount, balance |
| disp.csv | disp_id, account_id, client_id, type |

Source integrity checks passed 16/16.

Advanced quality status remains REVIEW_REQUIRED.

## 4. Date Normalization

Parse source dates using the YYMMDD format.

The historical dataset uses years in the 1900s.

Reject invalid dates during processing.

Do not silently replace invalid dates.

## 5. Weekly Calendar

- Week starts on Monday.
- Week ends on Sunday.
- week_start identifies the Monday of each week.
- week_end equals week_start plus six days.
- A complete calendar week contains seven days.
- No transactions after a cutoff may enter its features.

A complete calendar week does not automatically imply
complete source observation.

## 6. Transaction Direction

| Type | Provisional direction |
|---|---|
| PRIJEM | INFLOW |
| VYDAJ | OUTFLOW |
| VYBER | OUTFLOW |

The G4.2 cross-check found zero unmapped types,
zero unconfirmed VYBER operations and zero
recognized direction conflicts.

The mapping is supported for preliminary review.

Final dictionary approval remains PENDING.

## 7. Aggregation Formula

For each account and week:

- inflow_actual = sum of INFLOW amounts.
- outflow_actual = sum of OUTFLOW amounts.
- net_cashflow = inflow_actual - outflow_actual.
- transaction_count = number of source transactions.
- inflow_count = number of INFLOW transactions.
- outflow_count = number of OUTFLOW transactions.

Outflow is stored as a nonnegative magnitude.

Monetary aggregation should use exact decimal
arithmetic or verified integer monetary units.

Do not silently round source monetary precision.

## 8. Proposed Weekly Output Schema

| Field | Description |
|---|---|
| account_id | Source account identifier |
| week_start | Monday date |
| week_end | Sunday date |
| inflow_actual | Observed inflow total |
| outflow_actual | Observed outflow total |
| net_cashflow | Observed inflow minus outflow |
| transaction_count | Number of observed transactions |
| inflow_count | Number of inflow transactions |
| outflow_count | Number of outflow transactions |
| has_transaction | Whether records exist |
| observation_status | Observation classification |
| is_boundary_week | Potentially incomplete boundary |
| currency_candidate | CZK candidate |
| currency_verified | False until verified |

The unique key is account_id and week_start.

The schema is a preliminary internal dataset schema,
not the final ACC-AI-02 API contract.

## 9. Missing Weeks and Zero Values

Use a weekly calendar within the eligible account
observation interval.

A week containing records is OBSERVED.

A week without records is UNOBSERVED.

For UNOBSERVED weeks:

- transaction_count is zero observed records.
- has_transaction is False.
- Monetary target fields remain missing.

Do not assume that missing records imply zero cash flow.

For OBSERVED weeks, an absent transaction direction
may have a zero observed sum.

This does not establish complete real-world observation.

## 10. Boundary Weeks

Mark weeks intersecting account opening dates or
dataset observation boundaries.

Also flag first and last observed account weeks
when account observation completeness is uncertain.

Do not automatically use partial weeks as
complete training targets.

## 11. Duplicate Handling

Do not delete transactions solely because they
share identical business attributes.

The source transaction identifier remains the
primary identity reference.

Any exclusion requires a documented reason.

## 12. Outlier and Negative Balance Handling

Retain valid large transaction amounts.

Retain valid zero-amount transactions.

Do not cap or winsorize monetary targets.

Negative balances are not automatically errors.

Any learned preprocessing must be fitted only
on the training partition.

## 13. Balance Handling

Do not treat the last transaction ID as proof
of the final intraday balance.

Do not derive verified opening or ending balances
before G5 balance reconciliation.

The balance target remains part of the official
ACC-AI-02 requirements.

## 14. Currency Handling

Currency candidate: CZK.

Currency verification: PENDING.

Preserve source monetary units.

Do not perform exchange-rate conversion.

## 15. Leakage Prevention

Use only transactions available by the relevant cutoff.

Do not use future account coverage for entity selection.

Do not use future actual cash flows as input features.

Do not fit preprocessing on validation or test data.

The source lacks verified transaction creation timestamps.

Full point-in-time availability remains unverified.

## 16. Reconciliation Requirements

For every selected account:

- Weekly observed transaction counts must reconcile.
- Weekly inflow totals must reconcile.
- Weekly outflow totals must reconcile.
- Weekly net totals must reconcile.
- Account-week keys must be unique.
- Missing and zero observations must remain distinct.

Reconciliation must use the same source date scope
and explicitly document any excluded boundary rows.

## 17. Output and Data Protection

Planned processed output:

data/processed/weekly_cashflow_candidates.csv

Do not modify source CSV files.

Do not commit raw or processed financial data.

The output is a feasibility pilot only.

## 18. Final Status

Weekly aggregation policy: DRAFT COMPLETED.

Policy approval: PENDING.

Source license clearance: PENDING.

G0 approval: PENDING.

Official model training: NOT AUTHORIZED.