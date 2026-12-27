# ACC-AI-02 Data Quality Report

## 1. General Information

- Project: ERP.Core
- Module: Accounting
- AI Task: ACC-AI-02 Cash Flow Forecasting
- Owner: TV5
- Version: 0.1
- Stage: Week 1 - G3.5
- Report date: 2026-12-25
- Dataset: Berka Financial Dataset
- Selection strategy: Option B
- Audit execution: COMPLETED
- Dataset quality status: REVIEW_REQUIRED
- G0 approval: PENDING

## 2. Executive Summary

The Berka dataset was evaluated through structural
integrity and advanced transaction quality audits.

The integrity audit passed all 16 defined checks.

The advanced quality audit evaluated 16 rules:

- Passed: 9
- Failed: 0
- Review: 7

No failure was detected among the defined BLOCKER rules.

However, seven REVIEW findings require assessment.

This report supports preliminary feasibility analysis.
It does not authorize official model training.

## 3. Dataset Overview

| Metric | Value |
|---|---|
| Source tables | 8 |
| Total source rows | 1079680 |
| Accounts | 4500 |
| Transactions | 1056320 |
| First account opening | 1993-01-01 |
| Last account opening | 1997-12-29 |
| First transaction date | 1993-01-01 |
| Last transaction date | 1998-12-31 |

The account identifier is a candidate series identifier.

Account-level independence and equivalence to business
entities have not yet been established.

## 4. Primary Key Integrity

| Table | Primary key | Rows | Missing | Duplicates | Status |
|---|---|---:|---:|---:|---|
| account | account_id | 4500 | 0 | 0 | PASS |
| card | card_id | 892 | 0 | 0 | PASS |
| client | client_id | 5369 | 0 | 0 | PASS |
| disp | disp_id | 5369 | 0 | 0 | PASS |
| district | a1 | 77 | 0 | 0 | PASS |
| loan | loan_id | 682 | 0 | 0 | PASS |
| order | order_id | 6471 | 0 | 0 | PASS |
| trans | trans_id | 1056320 | 0 | 0 | PASS |

Primary key checks passed: 8/8.

## 5. Foreign Key Integrity

| Child table | Foreign key | Parent table | Missing | Orphans | Status |
|---|---|---|---:|---:|---|
| trans | account_id | account | 0 | 0 | PASS |
| loan | account_id | account | 0 | 0 | PASS |
| order | account_id | account | 0 | 0 | PASS |
| disp | account_id | account | 0 | 0 | PASS |
| disp | client_id | client | 0 | 0 | PASS |
| card | disp_id | disp | 0 | 0 | PASS |
| account | district_id | district | 0 | 0 | PASS |
| client | district_id | district | 0 | 0 | PASS |

Foreign key checks passed: 8/8.

Overall integrity status: PASS.

## 6. Date Quality

| Metric | Value |
|---|---:|
| Invalid account dates | 0 |
| Invalid transaction dates | 0 |
| Missing valid opening dates | 0 |
| Transactions before account opening | 0 |
| Accounts affected by early transactions | 0 |

No date validity or account-opening consistency
failure was detected.

Intraday transaction timestamps remain unavailable
in the audited transaction schema.

## 7. Transaction Amount Statistics

| Metric | Value |
|---|---:|
| Valid amounts | 1056320 |
| Invalid amounts | 0 |
| Negative amounts | 0 |
| Zero amounts | 14 |
| Positive amounts | 1056306 |
| Minimum | 0.0 |
| Maximum | 87400.0 |
| Mean | 5924.145675836867 |
| Median | 2100.0 |
| Standard deviation | 9522.735373120253 |
| Q1 | 135.9 |
| Q3 | 6800.0 |
| P95 | 25700.0 |
| P99 | 45454.80999999994 |
| IQR | 6664.1 |
| IQR upper bound | 16796.15 |
| High-amount outliers | 120215 |

High-amount outliers represent 11.3805%
of transaction records.

Large financial transactions may be legitimate.
Automatic removal would distort observed cash flows.

Monetary values are reported in source units pending
currency verification.

## 8. Cash Balance Statistics

| Metric | Value |
|---|---:|
| Valid balances | 1056320 |
| Invalid balances | 0 |
| Negative balances | 2999 |
| Zero balances | 0 |
| Positive balances | 1053321 |
| Accounts with negative balance | 288 |
| Minimum balance | -41125.7 |
| Maximum balance | 209637.0 |
| Mean balance | 38518.33080316571 |
| Median balance | 33143.4 |
| P95 balance | 82672.82499999997 |
| P99 balance | 108334.70499999997 |
| IQR lower bound | -18399.1875 |
| IQR upper bound | 90405.3125 |
| Balance outliers | 34806 |

Negative balances represent 0.2839%
of transaction records.

Negative balances are not automatically invalid.

Numeric validity does not establish chronological
balance consistency.

Balance reconstruction and reconciliation remain
required in G5.

## 9. Same-Day Transaction Analysis

| Metric | Value |
|---|---:|
| Total account-days | 814768 |
| Single-transaction account-days | 594656 |
| Multiple-transaction account-days | 220112 |
| Transactions on multiple-transaction days | 461664 |
| Accounts with multiple transactions per day | 4438 |
| Maximum transactions per account-day | 7 |
| Account-days with 2 transactions | 200875 |
| Account-days with 3 transactions | 17481 |
| Account-days with at least 4 transactions | 1756 |

Transactions on multiple-transaction account-days
represent 43.7049% of all transactions.

Affected accounts represent 98.6222%
of all accounts.

The results demonstrate the importance of verifying
intraday transaction order before deriving closing
cash balances.

## 10. Transaction Type Distribution

| Transaction type | Provisional direction | Count | Percentage |
|---|---|---:|---:|
| PRIJEM | INFLOW | 405083 | 38.3485% |
| VYBER | OUTFLOW | 16666 | 1.5777% |
| VYDAJ | OUTFLOW | 634571 | 60.0737% |

The mapping covers all observed transaction types.

However, the source transaction dictionary and
currency semantics still require verification.

## 11. Duplicate Content Analysis

| Metric | Value |
|---|---:|
| Duplicate transaction identifiers | 0 |
| Identical-content affected rows | 2 |
| Identical-content excess rows | 1 |
| Similar transaction rows | 2739 |
| Accounts with identical content | 1 |

Distinct identifiers with similar content do not
necessarily represent duplicate financial events.

No record deletion has been approved.

## 12. Complete Quality Rule Results

| Quality check | Affected rows | Severity | Status |
|---|---:|---|---|
| invalid_account_dates | 0 | BLOCKER | PASS |
| invalid_transaction_dates | 0 | BLOCKER | PASS |
| missing_valid_opening_date | 0 | BLOCKER | PASS |
| transactions_before_account_opening | 0 | BLOCKER | PASS |
| invalid_amounts | 0 | BLOCKER | PASS |
| negative_amounts | 0 | BLOCKER | PASS |
| invalid_balances | 0 | BLOCKER | PASS |
| unknown_transaction_types | 0 | BLOCKER | PASS |
| duplicate_transaction_ids | 0 | BLOCKER | PASS |
| zero_amounts | 14 | REVIEW | REVIEW |
| high_amount_outliers | 120215 | REVIEW | REVIEW |
| negative_balances | 2999 | REVIEW | REVIEW |
| balance_outliers | 34806 | REVIEW | REVIEW |
| identical_content_rows | 2 | REVIEW | REVIEW |
| similar_transaction_rows | 2739 | REVIEW | REVIEW |
| transactions_on_multi_transaction_days | 461664 | REVIEW | REVIEW |

| Result | Count |
|---|---:|
| PASS | 9 |
| FAIL | 0 |
| REVIEW | 7 |
| Total | 16 |

Overall status: REVIEW_REQUIRED.

## 13. Review Findings and Impact

| Review finding | Affected rows | Percentage of transactions |
|---|---:|---:|
| zero_amounts | 14 | 0.0013% |
| high_amount_outliers | 120215 | 11.3805% |
| negative_balances | 2999 | 0.2839% |
| balance_outliers | 34806 | 3.295% |
| identical_content_rows | 2 | 0.0002% |
| similar_transaction_rows | 2739 | 0.2593% |
| transactions_on_multi_transaction_days | 461664 | 43.7049% |

The review categories may overlap.

The affected-row counts must not be summed as a
unique count of erroneous records.

Main potential impacts:

- Outlier removal may distort actual cash flow totals.
- Incorrect transaction ordering may produce invalid
  ending balance targets.
- Removing similar transactions may understate flows.
- Treating negative balances as zero may hide
  legitimate liquidity shortages.
- Treating missing observation periods as zero may
  introduce false historical information.

## 14. Proposed Data Cleaning Decisions

The detailed rules are documented in:

docs/data_cleaning_policy.md

Current proposed decisions:

| Finding | Proposed action |
|---|---|
| Zero amounts | Preserve and flag |
| Amount outliers | Preserve and review |
| Negative balances | Preserve and reconcile |
| Balance outliers | Preserve and investigate |
| Identical content | Investigate without deletion |
| Similar transactions | Preserve |
| Multiple transactions per day | Preserve and verify order |

No automatic outlier deletion or monetary imputation
is proposed.

## 15. Data Leakage and Reproducibility

- Use chronological splits.
- Restrict features to information available at cutoff.
- Fit preprocessing using training data only.
- Do not use full-history audit thresholds as
  fitted preprocessing parameters.
- Preserve source data and transformation records.
- Do not use final-test information to select series.
- Document missing created_at information.
- Prepare the formal manifest and split checksums in G1.

## 16. ACC-AI-02 Feasibility Assessment

| Requirement | Preliminary assessment |
|---|---|
| Historical transaction records | Available |
| Transaction identifiers | Available and audited |
| Inflow and outflow | Conditional on dictionary verification |
| Weekly cash flow | Requires G4 aggregation |
| Opening and ending balance | Requires G5 reconciliation |
| At least 20 independent series | Not yet verified |
| At least 104 weeks per series | Requires final eligibility assessment |
| Historical open AR/AP invoices | Not available in audited Berka data |
| Invoice due-date schedules | Not available in audited Berka data |
| Historical partial payment status | Not available |
| Created-at timestamps | Not established |
| Currency semantics | Pending verification |
| Period snapshot information | Requires system design |
| B1 seasonal naive | Potentially feasible |
| B2 due-date baseline | Insufficient data |
| ABL1 remove AR/AP features | Insufficient data for full comparison |
| ABL2 direct net forecast | Potentially feasible |
| Source license clearance | Pending |

The three candidate datasets must remain separate.

Barnet and Mendeley cannot be used to fabricate
historical AR/AP information for Berka accounts.

## 17. Outstanding Risks and Actions

| Risk | Proposed next action |
|---|---|
| Transaction dictionary not verified | Verify source documentation in G4 |
| Ambiguous balance ordering | Perform G5 reconciliation |
| Unknown observation gaps | Assess coverage in G4 |
| Entity independence not established | Evaluate eligible series |
| Identical transaction content | Investigate affected records |
| Missing AR/AP features | Seek approved resolution |
| Source licensing incomplete | Complete source clearance |
| B2 and ABL1 limitations | Review protocol with Leader |
| G0 pending | Obtain documented approval |

## 18. Data Preservation Status

| Metric | Value |
|---|---|
| Raw data modified | False |
| Records deleted | 0 |
| Records imputed | 0 |
| Transaction dictionary verified | False |
| Balance reconciliation completed | False |
| Training authorized | False |

The current stage documents findings only.

No production cleaning pipeline has been authorized
by this report.

## 19. Supporting Evidence

- scripts/validate_berka_integrity.py
- docs/berka_primary_key_report.csv
- docs/berka_foreign_key_report.csv
- docs/berka_integrity_report.csv
- scripts/audit_berka_quality.py
- docs/berka_date_quality.csv
- docs/berka_amount_statistics.csv
- docs/berka_balance_statistics.csv
- docs/berka_same_day_summary.csv
- docs/berka_transaction_type_summary.csv
- docs/berka_duplicate_content_summary.csv
- docs/berka_quality_report.csv
- docs/berka_advanced_quality_summary.csv
- docs/data_cleaning_policy.md

## 20. Final Assessment

Structural integrity: PASS.

Advanced quality audit: COMPLETED.

Defined BLOCKER failures: 0.

Review findings: 7.

Data quality status: REVIEW_REQUIRED.

Preliminary weekly aggregation may proceed after
G3 final verification and subject to unresolved
source-use restrictions.

Full dataset suitability is not yet established.

The Berka dataset remains a conditional primary
candidate under Option B.

G0 approval remains PENDING.

Official model training remains NOT AUTHORIZED.