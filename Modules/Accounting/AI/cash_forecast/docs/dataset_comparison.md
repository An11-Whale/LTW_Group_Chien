# DATASET COMPARISON AND FIELD MAPPING

## 1. General Information

- Module: Accounting
- AI Task: ACC-AI-02
- Business Flow: ACC-MF-07
- Responsible Member: TV5
- Stage: G0 - Dataset Feasibility
- Status: Preliminary mapping
- Dataset selection: PENDING
- G0 approval: PENDING

## 2. Objectives

Compare the three surveyed datasets against
the cash-flow forecasting requirements.

Forecast horizons:

- 4 weeks
- 8 weeks
- 12 weeks

Required forecasting components:

- Actual cash inflows.
- Actual cash outflows.
- Ending cash balance.
- Historical cash-flow features.
- AR and AP due-date features.
- Cutoff-safe information.
- Uncertainty intervals.

## 3. Dataset Overview

| Metric | Berka | Barnet | Mendeley |
|---|---|---|---|
| Source files | 8 tables | 4 spreadsheets | 1 CSV |
| Main records | 1056320 transactions | 2949 source rows | 751192 invoices |
| Primary perspective | Bank accounts | Accounts payable | AR and AP invoices |
| Actual cash transactions | Available | Partial information | Unavailable |
| Reported balances | Available | Not established | Unavailable |
| Invoice due dates | Insufficient | Available | Available |
| License status | Pending | OGL v3 conditional | CC BY 4.0 conditional |

The datasets represent different populations,
periods and business processes.

No cross-dataset entity linkage is established.

## 4. Berka Field Mapping

| Source field | Candidate target | Transformation |
|---|---|---|
| account_id | entity_id | Account-level proxy |
| trans_id | transaction_id | Preserve identifier |
| date | posting_date | Parse source date |
| amount | transaction_amount | Validate numeric value |
| type | direction | Verify transaction dictionary |
| balance | cash_balance | Validate balance sequence |
| operation | transaction_operation | Optional category |
| k_symbol | transaction_category | Optional category |

Provisional transaction classification:

- PRIJEM: cash inflow.
- VYDAJ: cash outflow.
- VYBER: cash outflow.

The classification must be checked against
the official source documentation.

The account identifier is not automatically
equivalent to a corporate accounting entity.

Reported bank balances require reconciliation
before use as cash-balance labels.

## 5. Barnet Field Mapping

| Source field | Candidate target | Assessment |
|---|---|---|
| Invoice Number | invoice_ref | Available |
| Supplier Number | supplier_id | Available |
| Business Unit | entity_id | Conditional proxy |
| Invoice Amount | invoice_amount | Validate signs |
| Invoice Date | invoice_issue_date | Available |
| Invoice Creation Date | created_at | Conditional |
| Due Date (Last) | due_date | Latest reported value |
| Payment Date (Last) | last_payment_date | Incomplete settlement history |
| Total Paid | total_paid_reported | Cumulative reported value |
| Fully Paid | payment_status | Reported status |

The supplier is a counterparty and must not
automatically be treated as an independent
cash-flow forecasting entity.

The latest due date may differ from the
due date known at an earlier cutoff.

Invoice Amount minus Total Paid does not
establish historical open amounts at
arbitrary cutoff dates.

Negative invoice amounts require separate
credit-note and adjustment validation.

Legacy spreadsheet records require a
separate schema and aggregation policy.

## 6. Mendeley Field Mapping

| Source field | Candidate target | Assessment |
|---|---|---|
| invoice_code | invoice_ref | Available |
| debtor_code | entity_id | Conditional AP perspective |
| creditor_code | entity_id | Conditional AR perspective |
| amount_cents | invoice_amount | Convert cents to monetary units |
| issue_date | invoice_issue_date | Available |
| due_date | due_date | Available |
| issue_cohort | issue_year | Available |
| analysis_role | source_analysis_role | Preserve role |

The source documentation review identifies
EUR as the reported monetary unit.

The local CSV does not contain a currency
column. Currency metadata must be retained
with verified source evidence.

The debtor perspective represents a payable
obligation.

The creditor perspective represents a
receivable obligation.

Neither perspective establishes an actual
cash settlement event.

The issue_date field must not be treated
as an equivalent of created_at.

The original invoice amount must not be
treated as a historical open amount.

Cross-role identifier semantics and entity
independence require validation.

## 7. Mandatory Input Mapping

| Required input | Berka | Barnet | Mendeley |
|---|---|---|---|
| entity_id | Account proxy | Business unit proxy | Conditional entity code |
| currency | Verify metadata | Verify metadata | EUR source metadata |
| cutoff_date | Derived scenario | Derived scenario | Derived scenario |
| opening_cash_balance | Conditional balance | Unavailable | Unavailable |
| weekly_history | Candidate actual history | Incomplete | Invoice activity only |
| inflow_actual | Available at account level | Unavailable | Unavailable |
| outflow_actual | Available at account level | Partial information | Unavailable |
| open_invoices_as_of_cutoff | Unavailable | Not established | Not established |
| invoice_ref | Unavailable | Available | Available |
| direction | Cash direction | AP | AR or AP |
| due_date | Insufficient | Latest reported due date | Available |
| open_amount | Unavailable | Not established | Unavailable |
| is_partial_paid | Unavailable | Partial evidence | Unavailable |
| created_at | Unavailable | Partial evidence | Unavailable |
| is_holiday_week | External calendar required | External calendar required | External calendar required |
| is_period_change | Unavailable | Not established | Unavailable |
| period_snapshot_version | Application-generated | Application-generated | Application-generated |

Application-generated metadata is not a
substitute for missing historical evidence.

## 8. Forecast Target Assessment

### 8.1. Actual Cash Inflow

Berka provides candidate actual bank inflow
transactions.

Barnet and Mendeley do not provide complete
actual cash inflow histories.

### 8.2. Actual Cash Outflow

Berka provides candidate actual bank
outflow transactions.

Barnet provides incomplete payment evidence.

Mendeley provides scheduled obligations,
not actual outflow transactions.

### 8.3. Ending Cash Balance

Berka provides reported account balances.

Balance ordering and reconciliation remain
required before label construction.

Barnet and Mendeley do not provide verified
cash-balance histories.

### 8.4. Balance Construction

For a valid accounting scope:

Ending balance equals opening balance plus
cumulative actual inflows minus cumulative
actual outflows.

The formula requires consistent scope,
currency, transaction completeness and
validated opening balances.

Missing actual values must not be replaced
with invented transactions.

## 9. Historical Coverage

| Coverage metric | Result |
|---|---|
| Berka accounts with 104 calendar weeks | 3620 |
| Berka accounts with 104 observed weeks | 2326 |
| Barnet suppliers with 104 calendar weeks | 6 |
| Barnet suppliers with 104 observed weeks | 0 |
| Mendeley main codes with 104 weeks in each role | 108 |
| Mendeley main codes with 104 common observed weeks | 62 |

Calendar coverage is different from observed
activity coverage.

Observed activity weeks are not necessarily
consecutive.

Mendeley coverage represents invoice issuance,
not actual cash settlements.

None of these counts alone establishes
20 independent eligible cash-flow series.

Final entity selection must avoid using
future evaluation-period information.

## 10. Baseline Feasibility

### B1 - Seasonal Naive

Berka:

Potentially feasible after weekly aggregation,
missing-week validation and temporal splitting.

Barnet:

Insufficient complete cash-flow histories.

Mendeley:

Invoice activity is not an actual cash-flow
forecasting target.

### B2 - Due-Date Schedule

The complete baseline requires cutoff-safe
AR/AP open amounts, due dates and historical
collection or payment information.

Berka lacks the required invoice information.

Barnet contains partial AP information but
does not establish complete AR/AP histories.

Mendeley contains invoice obligations but
does not provide actual settlement history.

No candidate currently supports the complete
B2 baseline without unresolved assumptions.

## 11. Ablation Feasibility

ABL1:

Compare the full model against a model
without AR/AP features.

The full-model feature set is not currently
supported by a complete candidate dataset.

ABL2:

Compare direct net-flow forecasting against
separate inflow and outflow forecasting.

Berka may support a preliminary feasibility
study after data and license validation.

The full official experiment remains pending.

## 12. Missing Mandatory Information

- Complete linked actual cash-flow and invoice histories.
- Historical AR and AP open amounts.
- Actual settlement-event histories.
- Historical partial-payment information.
- Reliable cutoff-safe record timestamps.
- Verified cash balances.
- Verified independent accounting entities.
- Accounting-period metadata.
- Complete legal and privacy clearance.

## 13. Data Leakage Prevention

1. Use only information available at cutoff.
2. Do not use future payment events as features.
3. Do not use future invoice status snapshots.
4. Do not use due dates as actual payment labels.
5. Do not use invoice amounts as actual cash flows.
6. Do not equate invoice issue dates with creation timestamps.
7. Do not assume missing weeks contain zero cash activity.
8. Do not fit preprocessing on evaluation data.
9. Do not select final entities using future test data.
10. Do not merge unrelated source entities.
11. Do not fabricate missing mandatory labels.
12. Keep synthetic test fixtures separate from real datasets.

## 14. Preliminary Dataset Strategy

Berka:

Leading candidate for investigating historical
cash-flow and account-balance feasibility.

Barnet:

Supplementary AP schema and payment-scenario
reference.

Mendeley:

Supplementary AR/AP schema and scheduled
obligation reference.

The proposed roles do not authorize
cross-dataset merging or model training.

## 15. Approval Requirements

Before selecting a training dataset:

- Complete outstanding license verification.
- Complete privacy review.
- Verify transaction classification.
- Verify balance reconciliation.
- Validate currency and entity semantics.
- Resolve mandatory data gaps.
- Confirm independent series coverage.
- Confirm leakage-free temporal evaluation.
- Obtain Leader approval.
- Obtain any required approval for deviations.

## 16. Conclusion

All three datasets provide useful information
for different parts of the ACC-AI-02 task.

No candidate currently demonstrates complete
compliance with the required forecasting
inputs, targets and experimental design.

Berka is the leading historical cash-flow
candidate, subject to further validation.

Barnet and Mendeley remain supplementary
references and must not be treated as
complete cash-flow training datasets.

The final data strategy remains PENDING.

No model training has been performed.
