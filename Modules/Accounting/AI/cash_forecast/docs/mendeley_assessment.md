# MENDELEY DATASET ASSESSMENT

## 1. General Information

- Module: Accounting
- AI Task: ACC-AI-02 - Cash Flow Forecasting
- Business Flow: ACC-MF-07
- Responsible Member: TV5
- Assessment Date: 2026-12-24
- Assessment Stage: G0 - Dataset Feasibility Study
- Status: Technically assessed
- Standalone training suitability: NOT SATISFIED
- G0 approval: PENDING

## 2. Dataset Identification

Candidate dataset:

Atomic Common-Day Invoice Clearing:
Pseudonymized Invoice Records, 2012-2023.

Candidate source references:

- https://data.mendeley.com/datasets/28rbmvwsm9/1
- https://doi.org/10.17632/28rbmvwsm9.1

Source identity, documentation and license require
verification during GD2.4.

Local directory:

data/raw/mendeley/

File:

pseudonymized_atomic_invoice_records_2012_2024-02-08.csv

File size: 62,036,011 bytes.

SHA256:

e139b8dc75b7334d243874b6ebdaf1798c9969038b193f7eb4cd0e873bcc1a88

## 3. Dataset Inventory

| Metric | Result |
|---|---:|
| Total records | 751192 |
| Columns | 8 |
| Missing cells | 0 |
| Duplicate rows | 0 |
| Unique invoice codes | 751192 |
| Duplicate invoice codes | 0 |
| Unique debtors | 73900 |
| Unique creditors | 7658 |
| Codes appearing in both roles | 6206 |
| Same debtor and creditor per invoice | 0 |

The entire CSV file was successfully inspected.

## 4. Schema Assessment

| Source field | Description |
|---|---|
| invoice_code | Pseudonymized invoice identifier |
| debtor_code | Debtor identifier |
| creditor_code | Creditor identifier |
| amount_cents | Invoice amount in cents |
| issue_date | Invoice issue date |
| due_date | Invoice due date |
| issue_cohort | Invoice issue year |
| analysis_role | Dataset analysis role |

Currency and identifier semantics must be verified
against the source documentation.

## 5. Analysis Role Distribution

| Analysis role | Records |
|---|---:|
| issue_cohort | 749952 |
| terminal_bridge_only | 1240 |
| Total | 751192 |

The main feasibility analysis uses issue_cohort records.

The terminal_bridge_only records are retained in
the original dataset and assessed separately.

Their exact research purpose requires verification
against the original dataset documentation.

## 6. Yearly Distribution

| Year | Records |
|---|---:|
| 2012 | 339 |
| 2013 | 540 |
| 2014 | 666 |
| 2015 | 1069 |
| 2016 | 2078 |
| 2017 | 4004 |
| 2018 | 7798 |
| 2019 | 70155 |
| 2020 | 375386 |
| 2021 | 121844 |
| 2022 | 79471 |
| 2023 | 86602 |
| 2024 | 1240 |

The dataset is temporally imbalanced.

Approximately half of all records belong to 2020.

Temporal distribution must be considered during
future approved experimental design.

## 7. Monetary Quality

| Metric | Result |
|---|---:|
| Invalid or missing amounts | 0 |
| Negative amounts | 0 |
| Zero amounts | 0 |
| Minimum amount in cents | 1 |
| Median amount in cents | 127834 |
| Maximum amount in cents | 192102961000 |

Invoice amounts exhibit a strongly skewed distribution.

Large monetary values require investigation before
any approved transformation or outlier treatment.

Invoice amounts are not actual payment amounts.

## 8. Date Quality

Issue date range:

2012-01-05 to 2024-02-08.

Due date range:

2012-01-12 to 5656-03-08.

| Metric | Result |
|---|---:|
| Invalid issue dates | 0 |
| Invalid due dates | 0 |
| Negative payment terms | 0 |
| Zero-day payment terms | 71258 |
| Payment terms over 365 days | 4981 |
| Payment terms over 1825 days | 170 |
| Due year over 2100 | 10 |
| Due year over 2200 | 5 |
| Issue cohort year mismatch | 0 |
| Maximum payment term in days | 1328067 |

Date parsing was independently verified using
Python datetime.date to avoid dependence on
pandas timestamp resolution limits.

Syntactically valid dates may still be
economically unreasonable.

## 9. Extreme Due Date Assessment

| Issue date | Due date | Payment term days |
|---|---|---:|
| 2015-12-28 | 5015-12-28 | 1095727 |
| 2020-01-23 | 5656-03-08 | 1328067 |
| 2020-01-23 | 3838-03-08 | 664055 |
| 2021-11-29 | 2921-12-30 | 328749 |
| 2022-07-05 | 2922-08-04 | 328748 |

These five records require business validation.

The year 2200 threshold is a diagnostic threshold,
not an approved data exclusion rule.

No original records have been modified or removed.

## 10. AR and AP Interpretation

For a given invoice:

- The debtor represents the potential payable side.
- The creditor represents the potential receivable side.
- The invoice amount represents a monetary obligation.
- The due date represents a scheduled obligation date.

The same invoice may be viewed from both sides.

It must not be interpreted as two independent
observed cash-payment transactions.

The dataset does not provide actual settlement events.

Matching debtor and creditor codes across roles
requires confirmation of a shared identifier namespace.

## 11. Weekly Coverage

Weekly activity is calculated using invoice issue dates.

Weeks run from Monday to Sunday.

### 11.1. All Records

| Role | Entities | Calendar weeks >=104 | Observed weeks >=104 | Maximum observed weeks |
|---|---:|---:|---:|---:|
| AP | 73900 | 3694 | 175 | 335 |
| AR | 7658 | 1897 | 169 | 502 |

Codes appearing in both roles: 6206.

Codes with at least 104 observed weeks in
each role: 109.

### 11.2. Main Issue Cohort

| Role | Entities | Calendar weeks >=104 | Observed weeks >=104 | Maximum observed weeks |
|---|---:|---:|---:|---:|
| AP | 73893 | 3687 | 172 | 331 |
| AR | 7648 | 1886 | 168 | 500 |

### 11.3. AR/AP Overlap

| Metric | Result |
|---|---:|
| Main records | 749952 |
| Codes appearing in both roles | 6198 |
| Codes with 104 weeks in each role | 108 |
| Codes with 104 common observed weeks | 62 |
| Maximum common observed weeks | 269 |

The dataset demonstrates promising invoice
activity coverage.

However, these results do not establish
62 independent actual cash-flow series.

Observed weeks are not necessarily consecutive.

Selection using full-history coverage is exploratory
and must not be reused as a leakage-free training
selection rule without further validation.

## 12. Preliminary Target Schema Mapping

| Source field | Target field | Assessment |
|---|---|---|
| invoice_code | invoice_ref | Candidate mapping |
| debtor_code | entity_id | Conditional AP mapping |
| creditor_code | entity_id | Conditional AR mapping |
| amount_cents | invoice_amount | Convert from cents |
| issue_date | invoice_issue_date | Available |
| due_date | due_date | Available |
| debtor perspective | direction = payable | Candidate mapping |
| creditor perspective | direction = receivable | Candidate mapping |
| issue_date | created_at | Not equivalent |
| amount_cents | open_amount | Not equivalent |

Historical open balances cannot be inferred
from original invoice amounts alone.

## 13. ACC-AI-02 Requirement Assessment

| Requirement | Result |
|---|---|
| Invoice identifiers | AVAILABLE |
| AR invoice information | AVAILABLE |
| AP invoice information | AVAILABLE |
| Invoice amounts | AVAILABLE |
| Invoice issue dates | AVAILABLE |
| Invoice due dates | AVAILABLE |
| Currency field | NOT AVAILABLE |
| Actual payment dates | NOT AVAILABLE |
| Actual payment amounts | NOT AVAILABLE |
| Payment status | NOT AVAILABLE |
| Partial-payment events | NOT AVAILABLE |
| Historical open amounts | NOT ESTABLISHED |
| Actual cash inflows | NOT AVAILABLE |
| Actual cash outflows | NOT AVAILABLE |
| Opening cash balance | NOT AVAILABLE |
| Ending cash balance | NOT AVAILABLE |
| Record creation timestamps | NOT AVAILABLE |
| Invoice activity coverage | PROMISING |
| Independent cash-flow series | NOT ESTABLISHED |
| Complete forecasting targets | NOT SATISFIED |

## 14. Data Leakage Prevention

The following rules must be respected:

1. Do not use due dates as actual payment dates.
2. Do not use invoice amounts as actual cash flows.
3. Do not assume every issued invoice remains unpaid.
4. Do not infer historical open balances without
   settlement evidence.
5. Do not equate issue_date with created_at.
6. Do not use future invoice records as cutoff features.
7. Do not select final training entities using
   future test-period information.
8. Do not combine unrelated entities across datasets
   to manufacture complete cash-flow histories.
9. Do not use terminal bridge records in experiments
   without verifying their documented purpose.
10. Do not use simulated settlements as real
    observed cash-flow labels.

## 15. Limitations

- Actual settlement events are unavailable.
- Cash balances are unavailable.
- Historical outstanding amounts are unavailable.
- Partial-payment history is unavailable.
- Complete accounting-period information is unavailable.
- Invoice activity does not prove actual cash activity.
- Entity independence is not established.
- Extreme due dates require business validation.
- Monetary outliers require investigation.
- Temporal distribution is highly imbalanced.
- Source documentation and license remain unverified.
- Pseudonymized data requires privacy review.

## 16. Recommended Usage

Potential supplementary usage:

- AR/AP schema reference.
- Invoice due-date feature design.
- Scheduled obligation analysis.
- Invoice activity coverage analysis.
- Data quality scenario design.
- Integration test-case design.

Mendeley is not recommended as a standalone
training dataset for the complete ACC-AI-02 task.

Any experimental use requires source documentation,
license verification, privacy review and G0 approval.

## 17. Reproducibility

Inspection scripts:

- scripts/inspect_mendeley.py
- scripts/analyze_mendeley.py
- scripts/audit_mendeley.py

Execution commands:

    python scripts/inspect_mendeley.py
    python scripts/analyze_mendeley.py
    python scripts/audit_mendeley.py

Generated reports:

- docs/mendeley_inventory.csv
- docs/mendeley_missing_values.csv
- docs/mendeley_schema.csv
- docs/mendeley_role_distribution.csv
- docs/mendeley_year_distribution.csv
- docs/mendeley_amount_quality.csv
- docs/mendeley_date_quality.csv
- docs/mendeley_date_anomalies.csv
- docs/mendeley_payment_terms.csv
- docs/mendeley_entity_summary.csv
- docs/mendeley_weekly_coverage.csv
- docs/mendeley_dual_role_coverage.csv
- docs/mendeley_final_quality.csv
- docs/mendeley_extreme_dates.csv
- docs/mendeley_overlap_summary.csv

All 18 inspection scripts and generated reports
were verified as existing and non-empty.

Original source data was not modified.

## 18. Final Assessment

| Assessment category | Result |
|---|---|
| File readability | PASS |
| Structural inspection | PASS |
| Data quality inspection | PASS |
| Date anomaly inspection | PASS |
| Cohort consistency | PASS |
| AR/AP activity coverage | PROMISING |
| Actual cash-flow targets | NOT SATISFIED |
| Independent series requirement | NOT ESTABLISHED |
| Source and license verification | PENDING |
| Standalone training suitability | NOT SATISFIED |
| G0 approval | PENDING |

Conclusion:

Mendeley provides a substantial pseudonymized
invoice dataset with both debtor and creditor
perspectives and promising weekly invoice
activity coverage.

The main issue cohort contains 749952 records.
A total of 62 matching codes have at least
104 common observed AR/AP invoice weeks.

Nevertheless, actual settlement events, historical
open balances and cash balances are unavailable.

The dataset cannot independently support the
complete ACC-AI-02 cash-flow forecasting task.

It should be retained as a candidate supplementary
reference, subject to source verification,
license review, privacy review and G0 approval.

No model training has been performed using
this dataset.
