# DATASET CANDIDATES - ACC-AI-02

## 1. General Information

- Module: Accounting
- AI Task: ACC-AI-02 - Cash Flow Forecasting
- Business Flow: ACC-MF-07
- Responsible Member: TV5
- Stage: G0 - Dataset Feasibility Study
- Assessment Date: 2026-12-24
- Status: Technical survey completed
- Dataset approval: PENDING

## 2. Survey Objectives

Identify real-world datasets that may support
cash-flow forecasting for horizons of 4, 8 and
12 weeks.

The complete forecasting task requires:

- Historical actual cash inflows.
- Historical actual cash outflows.
- Opening and ending cash balances.
- Accounts receivable and payable information.
- Invoice due dates.
- Outstanding invoice amounts as of cutoff.
- Historical partial-payment information.
- Cutoff-safe record timestamps.
- Currency and accounting-period information.
- At least 20 independent series.
- At least 104 weeks of history per series.
- Verifiable source and permitted usage.
- Leakage-free temporal evaluation.

## 3. Candidate 01 - Berka

Dataset: Czech Financial Dataset (Berka).

Local directory:

data/raw/berka/

Detailed assessment:

docs/berka_assessment.md

### Verified technical findings

- Eight source tables.
- Transaction records: 1056320.
- Unique bank accounts: 4500.
- Duplicate transaction identifiers: 0.
- Transaction date range: 1993-01-01 to 1998-12-31.
- Accounts with at least 104 calendar weeks: 3620.
- Accounts with at least 104 observed weeks: 2326.
- Maximum observed weeks: 264.

### Strengths

- Real historical bank transaction records.
- Transaction dates and amounts.
- Transaction direction information.
- Reported account balances.
- Promising historical coverage.

### Limitations

- Bank accounts are not necessarily independent
  corporate accounting entities.
- Complete AR and AP invoice histories are absent.
- Invoice due-date schedules are unavailable.
- Historical open invoice amounts are unavailable.
- Partial-payment events cannot be reliably identified.
- Record creation timestamps are unavailable.
- Transaction ordering and balance reconciliation
  require further verification.
- License and permitted usage remain pending.

### Proposed role

Primary candidate for investigating historical
cash-flow and account-balance forecasting.

Not approved as a complete standalone training
dataset for ACC-AI-02.

## 4. Candidate 02 - Barnet

Dataset: Financial Invoices Late Payments.

Publisher: London Borough of Barnet.

Candidate source references:

https://ckan.publishing.service.gov.uk/dataset/financial-invoices-late-payments

https://open.barnet.gov.uk/dataset/financial-invoices-late-payments-2g58n

Local directory:

data/raw/barnet/

Detailed assessment:

docs/barnet_assessment.md

### Verified technical findings

- Four Excel source files.
- Total source rows: 2949.
- Modern schema rows: 2443.
- Legacy schema rows: 506.
- Modern unique suppliers: 528.
- Modern unique business units: 1.
- Duplicate modern supplier-invoice keys: 0.
- Negative invoice amounts: 454.
- Missing total paid values: 77.
- Missing last payment dates: 77.
- Positive partial-payment candidates: 2.
- Fully paid records: 2362.
- Not fully paid records: 81.
- Legacy distinct transaction references: 329.
- Legacy multi-line transaction references: 161.
- Suppliers with 104 calendar weeks: 6.
- Suppliers with 104 observed weeks: 0.

### Strengths

- Real-world accounts payable invoice information.
- Invoice creation dates.
- Invoice due dates.
- Reported cumulative payment amounts.
- Last payment dates.
- Payment status information.

### Limitations

- Accounts receivable records are absent.
- Complete actual cash inflows are unavailable.
- Complete actual cash outflows are unavailable.
- Cash balances are not established.
- Historical settlement events are incomplete.
- Historical open invoice amounts cannot be
  reliably reconstructed at arbitrary cutoffs.
- Independent series coverage is insufficient.
- Legacy and modern schemas differ.
- Late-payment reporting may introduce selection bias.
- License and privacy review remain pending.

### Proposed role

Supplementary reference for AP schema design,
late-payment scenarios, partial-payment scenarios
and integration testing.

Not suitable as a complete standalone training
dataset for ACC-AI-02.

## 5. Candidate 03 - Mendeley

Dataset candidate:

Atomic Common-Day Invoice Clearing:
Pseudonymized Invoice Records, 2012-2023.

Candidate source references:

https://data.mendeley.com/datasets/28rbmvwsm9/1

https://doi.org/10.17632/28rbmvwsm9.1

Source identity and documentation require
verification during GD2.4.

Local directory:

data/raw/mendeley/

Detailed assessment:

docs/mendeley_assessment.md

### Verified technical findings

- Total records: 751192.
- Columns: 8.
- Missing cells: 0.
- Duplicate rows: 0.
- Duplicate invoice identifiers: 0.
- Main issue cohort records: 749952.
- Terminal bridge records: 1240.
- Unique debtors: 73900.
- Unique creditors: 7658.
- Codes appearing in both roles: 6206.
- Main cohort codes in both roles: 6198.
- Main cohort codes with at least 104 observed
  weeks in each role: 108.
- Main cohort codes with at least 104 common
  observed AR/AP weeks: 62.
- Maximum common observed weeks: 269.
- Invalid date formats: 0.
- Cohort year mismatches: 0.
- Due dates after year 2200: 5.

### Strengths

- Large invoice dataset.
- Debtor and creditor perspectives.
- Invoice issue dates.
- Invoice due dates.
- Invoice amounts.
- Promising weekly invoice activity coverage.

### Limitations

- Actual settlement events are unavailable.
- Actual cash inflows and outflows are unavailable.
- Cash balances are unavailable.
- Historical outstanding amounts are unavailable.
- Partial-payment history is unavailable.
- Record creation timestamps are unavailable.
- Currency and identifier semantics require verification.
- Invoice activity does not establish actual
  cash-flow activity.
- Entity independence is not established.
- Extreme dates and monetary values require review.
- Temporal distribution is imbalanced.
- License and privacy review remain pending.

### Proposed role

Supplementary reference for AR/AP schema design,
scheduled invoice obligations, due-date features
and integration test scenarios.

Not suitable as a complete standalone training
dataset for ACC-AI-02.

## 6. Preliminary Comparison

| Requirement | Berka | Barnet | Mendeley |
|---|---|---|---|
| Historical actual inflows | Available at bank-account level | Unavailable | Unavailable |
| Historical actual outflows | Available at bank-account level | Partial payment information | Unavailable |
| Reported account balances | Available | Not established | Unavailable |
| AR invoice records | Unavailable | Unavailable | Available |
| AP invoice records | Unavailable | Available | Available |
| Invoice due dates | Insufficient | Available | Available |
| Actual settlement events | Bank transactions only | Incomplete | Unavailable |
| Historical open invoice amounts | Unavailable | Not established | Unavailable |
| Partial-payment events | Not established | Partial evidence | Unavailable |
| Cutoff-safe timestamps | Insufficient | Partial | Insufficient |
| 20 independent cash-flow series | Not established | Not satisfied | Not established |
| 104-week activity coverage | Promising | Insufficient | Promising for invoices |
| Complete forecasting targets | Not established | Not satisfied | Not satisfied |
| License verification | Pending | Pending | Pending |
| Standalone training approval | Pending | Not recommended | Not recommended |

## 7. Candidate Selection Principles

- Do not fabricate missing training labels.
- Do not treat invoice due dates as actual
  payment dates.
- Do not treat invoice amounts as observed
  cash flows.
- Do not infer outstanding balances without
  historical settlement evidence.
- Do not combine unrelated entities from
  different datasets into artificial histories.
- Do not interpret missing observations as zero
  without supporting evidence.
- Do not use synthetic fixtures as real
  training or evaluation records.
- Do not use future information in feature
  generation or final entity selection.

## 8. Preliminary Recommendation

Berka:

Investigate as the leading candidate for historical
cash-flow and account-balance feasibility.

Barnet:

Retain as a supplementary AP and payment-scenario
reference.

Mendeley:

Retain as a supplementary AR/AP and scheduled
obligation reference.

These proposed roles do not authorize dataset
merging or model training.

None of the three datasets has independently
demonstrated compliance with all ACC-AI-02
data requirements.

## 9. Outstanding Verification Tasks

- Verify original dataset publishers and sources.
- Verify dataset versions and documentation.
- Verify licenses and training permissions.
- Verify redistribution restrictions.
- Review privacy and pseudonymization requirements.
- Complete detailed target-schema mapping.
- Evaluate missing mandatory data fields.
- Determine whether additional real data is needed.
- Obtain Leader approval for the final data strategy.
- Obtain any required approval for scope deviations.

## 10. Supporting Documents

- docs/berka_assessment.md
- docs/barnet_assessment.md
- docs/mendeley_assessment.md
- experiment_protocol.md
- data_schema_and_sources.md

## 11. Final Status

Technical candidate survey: COMPLETED.

Legal and source verification: PENDING.

Detailed schema mapping: PENDING.

Final dataset selection: PENDING.

G0 approval: PENDING.

No model training has been performed.

No unrelated source datasets have been merged.
