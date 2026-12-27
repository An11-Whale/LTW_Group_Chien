# ACC-AI-02 Data Cleaning Policy

## 1. General Information

- Project: ERP.Core
- Module: Accounting
- AI Task: ACC-AI-02 Cash Flow Forecasting
- Owner: TV5
- Version: 0.1
- Stage: Week 1 - G3.4
- Review date: 2026-12-25
- Status: DRAFT FOR REVIEW
- G0 approval: PENDING
- Training authorization: NOT AUTHORIZED

## 2. Purpose and Scope

This policy defines the proposed data cleaning,
validation and transformation rules for the
Berka financial dataset.

The policy supports preliminary feasibility
assessment under Dataset Selection Option B.

Berka is the primary candidate.
Barnet and Mendeley remain separate supplementary
reference datasets.

The three sources must not be merged into
artificial historical cash flow records.

## 3. Source Data Protection

- Raw source files are immutable.
- Never overwrite files under data/raw.
- Never manually edit original transaction values.
- Never remove records from raw files.
- Derived datasets must be stored separately.
- Raw and processed financial data must not be
  committed to Git without explicit authorization.
- Source provenance and licensing must be documented.
- Do not attempt to re-identify data subjects.

## 4. CSV and Schema Normalization

- Detect the CSV delimiter using expected schemas.
- Validate expected column counts and required fields.
- Read identifiers as strings.
- Trim leading and trailing whitespace.
- Normalize column names to lowercase.
- Preserve original identifiers.
- Convert empty strings to missing values where appropriate.
- Do not silently ignore malformed rows.
- Fail validation when required columns are absent.
- Use UTF-8 compatible file encoding.

## 5. Primary and Foreign Key Policy

The G3.2 integrity audit passed 16 of 16 checks.

- Primary keys must be present and unique.
- Foreign keys must reference valid parent records.
- Missing primary keys must not be fabricated.
- Duplicate identifiers must not be silently removed.
- Orphan references must be investigated.
- Unexpected integrity failures must stop the affected
  processing step.

## 6. Missing Value Policy

Mandatory transaction fields:

- trans_id
- account_id
- date
- type
- amount
- balance

Missing mandatory values require investigation.

Missing identifiers, dates and monetary targets
must not be replaced with arbitrary values.

Optional fields such as operation, k_symbol, bank
and account may contain missing values.

Optional missing values must be preserved or
represented using an explicit missing indicator
when justified.

Missing does not automatically mean zero.

## 7. Date and Temporal Policy

- Parse Berka dates using the YYMMDD format.
- Interpret the documented historical dates in the
  1900s for the selected source version.
- Convert valid dates to ISO YYYY-MM-DD format.
- Reject invalid calendar dates from derived processing.
- Investigate transactions before account opening.
- Preserve original date values for traceability.
- Do not invent intraday timestamps.
- Do not infer created_at from posting_date without
  documenting the limitation.

The audited transaction period is 1993-01-01
through 1998-12-31.

## 8. Transaction Amount Policy

- Convert valid amounts to numeric values.
- Preserve monetary precision.
- Prefer decimal or scaled integer arithmetic
  for financial reconciliation.
- Do not automatically replace invalid amounts with zero.
- Investigate negative transaction amounts if found.
- Preserve valid zero-amount transactions.

Observed zero-amount transactions:
14.

No zero-amount records are authorized for deletion
solely because their amount is zero.

## 9. Transaction Direction Policy

Provisional mapping:

| Source type | Direction |
|---|---|
| PRIJEM | INFLOW |
| VYDAJ | OUTFLOW |
| VYBER | OUTFLOW |

The mapping must be verified against source documentation.

Unknown transaction types must be investigated.

Do not infer transaction direction from amount sign
alone.

Do not assume account-level flows represent complete
corporate cash flows.

## 10. Outlier Policy

The preliminary audit uses the Interquartile Range
method for diagnostic purposes.

IQR = Q3 - Q1

Upper bound = Q3 + 1.5 * IQR

Lower bound = Q1 - 1.5 * IQR

Observed amount IQR upper bound:
16796.15.

Observed high-amount outliers:
120215.

Observed balance outliers:
34806.

Rules:

- Flag unusual values for review.
- Preserve valid large financial transactions.
- Do not automatically delete outliers.
- Do not automatically winsorize target values.
- Do not use full-dataset IQR thresholds as fitted
  training preprocessing parameters.
- Any later fitted thresholds must use training data only.
- Any transformation requires documented justification.

## 11. Cash Balance Policy

Observed negative balance rows:
2999.

Accounts with negative balances:
288.

- Negative balances may represent legitimate overdrafts.
- Do not replace negative balances with zero.
- Do not apply absolute value to balances.
- Do not treat numeric validity as reconciliation success.
- Validate opening and ending balances.
- Verify transaction direction and balance continuity.
- Mark unresolved balance sequences as unverified.
- Do not use unverified balances as confirmed targets.

Balance reconciliation remains a G5 requirement.

## 12. Duplicate Transaction Policy

Observed duplicate transaction identifiers:
0.

Rows with identical content excluding trans_id:
2.

Excess identical-content rows:
1.

Similar transaction rows:
2739.

- Preserve records with distinct transaction identifiers
  unless duplication is independently established.
- Similar amount, date and account do not prove duplication.
- Investigate identical-content records.
- Never apply blanket drop_duplicates to financial records.
- Any approved exclusion must be recorded with its reason.

No duplicate-content records are currently authorized
for deletion.

## 13. Same-Day Transaction Policy

Account-days containing multiple transactions:
220112.

Transactions on those account-days:
461664.

Maximum transactions per account-day:
7.

- Preserve all valid transactions.
- Do not invent transaction timestamps.
- Do not assume transaction identifiers establish
  chronological order.
- Do not assume source row order is authoritative.
- Investigate ordering using balance reconciliation.
- Mark ambiguous sequences explicitly.

## 14. Weekly Aggregation Policy

- Define weeks from Monday through Sunday.
- Aggregate validated inflow and outflow separately.
- Calculate net cash flow as inflow minus outflow.
- Preserve account-level separation.
- Identify incomplete first and last weeks.
- Distinguish confirmed no-transaction weeks from
  unknown or missing observation periods.
- Assign zero only when source coverage supports it.
- Do not forward-fill unverified cash balances.
- Reconcile aggregate totals against source transactions.

## 15. Data Leakage Prevention

- Features must use information available at cutoff.
- Actual future transactions are labels, not features.
- Do not select entities using final-test outcomes.
- Fit preprocessing only on training data.
- Apply fitted transformations to validation and test.
- Do not random-split chronological observations.
- Prevent labels from crossing split boundaries.
- Do not create fictional AR/AP records for Berka.

## 16. Audit Findings and Proposed Actions

Total transactions audited: 1056320.

| Check | Affected rows | Status |
|---|---:|---|
| zero_amounts | 14 | REVIEW |
| high_amount_outliers | 120215 | REVIEW |
| negative_balances | 2999 | REVIEW |
| balance_outliers | 34806 | REVIEW |
| identical_content_rows | 2 | REVIEW |
| similar_transaction_rows | 2739 | REVIEW |
| transactions_on_multi_transaction_days | 461664 | REVIEW |

All REVIEW findings are retained for investigation.

Review groups may overlap and must not be summed
as unique erroneous records.

## 17. Transformation and Audit Trail

Future processing must record:

- Source dataset and version.
- Input and output row counts.
- Transformation rules.
- Excluded record counts and reasons.
- Imputation counts and reasons.
- Source and derived file checksums.
- Processing script version.
- Applicable approval and review status.

The formal dataset manifest and final split checksums
are planned for G1.

## 18. Outstanding Requirements

- Confirm Berka source license and provenance.
- Verify transaction dictionary and currency.
- Verify account-level series independence.
- Investigate identical-content records.
- Reconcile balance sequences.
- Resolve missing AR/AP and created_at requirements.
- Assess B2 and ABL1 feasibility.
- Obtain required Leader or lecturer approval.

## 19. Final Policy Status

This document is a proposed cleaning policy.

No raw source data has been modified by this stage.

No transaction deletion or imputation is authorized
by this document alone.

The preliminary audit found no failures among the
defined BLOCKER checks.

This does not establish full dataset suitability.

G0 remains PENDING.

Official model training is NOT AUTHORIZED.