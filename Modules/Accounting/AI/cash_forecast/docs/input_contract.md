# ACC-AI-02 Input Contract

## 1. Status

Week 1 - G6.2. Draft pending G0 and integration approval.

## 2. Official Reference

data_schema_and_sources.md, section 2.
The original JSON field names are preserved.

## 3. Input Field Register

| Field | Type | Required in draft |
|---|---|---|
| `request_id` | string | Yes |
| `idempotency_key` | string | Yes |
| `entity_id` | integer | Yes |
| `currency` | string | Yes |
| `cutoff_date` | string | Yes |
| `period_snapshot_version` | integer | Yes |
| `opening_cash_balance` | string | Yes |
| `horizons_weeks` | constant | Yes |
| `weekly_history` | array | Yes |
| `weekly_history[].week_start` | string | Yes |
| `weekly_history[].inflow_actual` | string | Yes |
| `weekly_history[].outflow_actual` | string | Yes |
| `weekly_history[].is_holiday_week` | boolean | Yes |
| `weekly_history[].is_period_change` | boolean | Yes |
| `open_invoices_as_of_cutoff` | array | Yes |
| `open_invoices_as_of_cutoff[].invoice_ref` | string | Yes |
| `open_invoices_as_of_cutoff[].direction` | enum | Yes |
| `open_invoices_as_of_cutoff[].due_date` | string | Yes |
| `open_invoices_as_of_cutoff[].open_amount` | string | Yes |
| `open_invoices_as_of_cutoff[].is_partial_paid` | boolean | Yes |
| `open_invoices_as_of_cutoff[].created_at` | string | Yes |

## 4. Request Identity

request_id and idempotency_key must be nonempty.
Production uniqueness and retry behavior require ERP persistence.

## 5. Entity and Currency

entity_id and snapshot version are positive integers.
Currency uses a three-uppercase-letter format.
Format validation does not establish source currency,
ISO membership, authorization or economic independence.

## 6. Monetary Values

Money uses finite decimal strings.
Inflow and outflow are nonnegative.
Open invoice amounts must be positive.
Opening balance may be negative.
Currency precision and maximum amounts require agreement.

## 7. Calendar and Cutoff

History uses Monday through Sunday calendar weeks.
Only completed weeks at or before cutoff are accepted.
The trusted cutoff timestamp is supplied by ERP job context,
not added to the official request JSON.
Historical posting and creation timestamps must be checked
upstream before aggregation.

## 8. Weekly History

History must be ordered and contain unique week keys.
Missing weeks must not be silently converted to zero.
Explicit zero is permitted only for verified observed zero.
A stale or discontinuous history is provisionally ineligible.

## 9. Open AR/AP

Direction is receivable or payable.
Invoice creation timestamps must include timezone and
must not exceed the trusted cutoff timestamp.
Future due dates and overdue invoices are both allowed.
Historical outstanding amount and settlement state
must be established by the ERP snapshot provider.
An empty invoice array does not prove that AR/AP is zero.

## 10. Eligibility and Abstention

The fixture policy uses 12 weeks as a provisional minimum.
Short history returns insufficient_history.
Gaps or stale history return incomplete_history.
The final threshold and completeness denominator
remain pending G0.
Structural invalidity is a ContractError, not a forecast.

## 11. Dataset Limitations

Berka lacks verified historical availability and linked AR/AP.
The balance target and source currency remain unapproved.
No cross-dataset entity linkage is fabricated.

## 12. Verification Boundary

The local validator checks shape and selected business rules.
It cannot establish ACL, source truth, snapshot completeness,
actual invoice state or production currency policy.
No training or inference is performed.
