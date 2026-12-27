# BARNET DATASET ASSESSMENT

## 1. General Information

- Module: Accounting
- AI Task: ACC-AI-02 – Cash Flow Forecasting
- Business Flow: ACC-MF-07
- Responsible Member: TV5
- Dataset: Financial Invoices Late Payments
- Publisher: London Borough of Barnet
- Assessment Date: 2026-12-24
- Assessment Stage: G0 – Dataset Feasibility Study
- Status: Assessed – Not eligible as a standalone training dataset

## 2. Dataset Sources

- UK Government Data Portal:
  https://ckan.publishing.service.gov.uk/dataset/financial-invoices-late-payments

- Barnet Open Data Portal:
  https://open.barnet.gov.uk/dataset/financial-invoices-late-payments-2g58n

- Local directory: `data/raw/barnet/`
- File format: XLSX
- Number of files: 4
- License verification: Pending GĐ2.4

## 3. Dataset Inventory

| Period indicated by filename | Rows | Columns | Missing cells | Duplicate rows |
|---|---:|---:|---:|---:|
| 2023–2024 | 506 | 200 | 25,254 | 0 |
| April 2024 – May 2025 | 554 | 31 | 511 | 0 |
| June 2025 – November 2025 | 935 | 24 | 1,320 | 0 |
| December 2025 – May 2026 | 954 | 24 | 954 | 0 |
| Total | 2,949 | — | 28,039 | 0 |

All four Excel files were successfully inspected.

Duplicate-row counts were calculated separately for each source file.

## 4. Schema Assessment

The dataset contains two different schema groups.

### 4.1. Modern Schema

Three files contain 2,443 invoice records with 24 common columns.

Important fields include:

- Supplier Number
- Invoice Number
- Invoice Amount
- Total Paid
- Fully Paid
- Invoice Date
- Invoice Creation Date
- Due Date (Last)
- Payment Date (Last)
- Payment Status Flag
- Business Unit

### 4.2. Legacy Schema

The 2023–2024 file contains 506 rows and 200 columns.

Inspection identified:

- 329 distinct transaction references.
- 161 transaction references associated with multiple rows.
- Potential duplication of invoice-level monetary values across transaction detail rows.
- Date fields requiring explicit YYYYMMDD parsing.
- Special date values requiring further interpretation.

The legacy schema must not be directly concatenated with the modern schema without field mapping and transaction-grain verification.

## 5. Data Quality Assessment

Modern schema statistics:

| Metric | Result |
|---|---:|
| Total records | 2,443 |
| Unique suppliers | 528 |
| Unique business units | 1 |
| Duplicate supplier-invoice keys | 0 |
| Negative invoice amounts | 454 |
| Missing total paid | 77 |
| Missing last payment date | 77 |
| Positive partial-payment candidates | 2 |
| Fully paid records | 2,362 |
| Not fully paid records | 81 |

Negative invoice amounts require business interpretation before transformation.

Partial-payment candidates do not establish a complete historical payment-event sequence.

Missing payment amounts must not automatically be interpreted as zero.

## 6. Temporal Coverage

| Date field | Start date | End date | Calendar weeks | Observed weeks |
|---|---|---|---:|---:|
| Invoice Date | 2019-03-26 | 2026-05-29 | 375 | 143 |
| Invoice Creation Date | 2024-04-02 | 2026-05-30 | 113 | 108 |
| Due Date (Last) | 2019-03-26 | 2026-06-07 | 376 | 145 |
| Payment Date (Last) | 2024-05-03 | 2026-06-15 | 112 | 111 |

Weekly aggregation uses Monday-to-Sunday calendar weeks.

The observed date range does not establish complete cash-flow history.

## 7. Independent Series Coverage

ACC-AI-02 requires at least 20 independent series with a minimum history of 104 weeks.

Observed results for the modern schema:

- Unique business units: 1.
- Unique suppliers: 528.
- Suppliers with at least 104 calendar weeks: 6.
- Suppliers with at least 104 observed weeks: 0.
- Maximum observed weeks per supplier: 40.

Supplier-level coverage was evaluated using invoice creation dates for diagnostic purposes only.

Suppliers cannot automatically be treated as independent cash-flow entities.

Result: NOT SATISFIED.

## 8. Preliminary Target Schema Mapping

| Source field | Target field | Assessment |
|---|---|---|
| Invoice Number | invoice_ref | Candidate mapping |
| Business Unit | entity_id | Candidate mapping; independence not established |
| Invoice Creation Date | created_at | Candidate mapping |
| Due Date (Last) | due_date | Historical changes unavailable |
| Invoice Amount | invoice_amount | Available |
| Total Paid | paid_amount | Cumulative reported value |
| Invoice Amount minus Total Paid | open_amount | Conditional report-time calculation only |
| Fully Paid | payment_status | Available |
| Payment Date (Last) | last_payment_date | Available for some records |
| Supplier invoice context | direction = payable | Candidate mapping |

The mapping remains provisional pending business validation.

## 9. Limitations

1. Accounts receivable records are unavailable.
2. Complete actual cash inflows are unavailable.
3. Complete actual cash outflows are unavailable.
4. Opening and ending cash balances are not established.
5. Historical payment-event sequences are not established.
6. Historical open invoice balances cannot be reliably reconstructed for arbitrary cutoff dates.
7. Independent series coverage does not meet the minimum requirement.
8. The dataset concerns late-payment invoice reporting and may contain selection bias.
9. Negative invoice amounts require accounting interpretation.
10. The legacy and modern schemas require separate processing.
11. License and permitted usage require verification.
12. Supplier-identifying information requires privacy review.

## 10. Data Leakage Prevention

The following rules must be applied if Barnet is used in any future approved experiment:

- Do not use payment information recorded after the forecast cutoff as an input feature.
- Do not use the final reported Total Paid value to reconstruct historical open balances without payment-event evidence.
- Do not assume the latest due date was known at every historical cutoff.
- Do not treat invoice due dates as actual cash-payment dates.
- Do not replace unknown values with zero without documented justification.
- Do not combine unrelated entities from different datasets into artificial historical series.

## 11. Recommended Usage

Barnet may be considered for:

- Accounts payable schema reference.
- Invoice due-date feature design.
- Late-payment scenario analysis.
- Partial-payment scenario design.
- Negative invoice and credit-note scenario investigation.
- Integration test-case design.
- Data quality and accounting-grain analysis.

Barnet is not recommended as a standalone training dataset for the complete ACC-AI-02 forecasting task.

Any experimental use remains subject to license verification, privacy review and G0 approval.

## 12. Reproducibility

Inspection scripts:

- `scripts/inspect_barnet.py`
- `scripts/analyze_barnet.py`

Execution commands:

```powershell
python scripts/inspect_barnet.py
python scripts/analyze_barnet.py
```

Generated reports:

- `docs/barnet_inventory.csv`
- `docs/barnet_missing_values.csv`
- `docs/barnet_schema.csv`
- `docs/barnet_core_quality.csv`
- `docs/barnet_date_quality.csv`
- `docs/barnet_legacy_analysis.csv`
- `docs/barnet_weekly_coverage.csv`
- `docs/barnet_supplier_coverage_summary.csv`
- `docs/barnet_payment_summary.csv`

The scripts perform inspection and aggregate reporting without modifying the original source files.

## 13. Final Assessment

| Assessment category | Result |
|---|---|
| File readability | PASS |
| Structural inspection | PASS |
| Data quality inspection | PASS |
| Temporal coverage inspection | PASS |
| AP field availability | PARTIAL |
| AR field availability | NOT SATISFIED |
| Complete cash-flow targets | NOT SATISFIED |
| Independent series requirement | NOT SATISFIED |
| License verification | PENDING |
| Standalone training suitability | NOT SATISFIED |
| G0 approval | PENDING |

Conclusion:

Barnet provides useful real-world accounts payable invoice information. However, it does not independently satisfy the data requirements of ACC-AI-02.

The dataset should be retained as a candidate supplementary reference for accounting schema design and test-case development, subject to legal and privacy verification.

No model training has been performed using this dataset.