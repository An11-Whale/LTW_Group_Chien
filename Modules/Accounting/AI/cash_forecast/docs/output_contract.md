# ACC-AI-02 Output Contract

## 1. Status

Week 1 - G6.3. Draft pending approval.

## 2. Official Reference

data_schema_and_sources.md, section 3.
Output payload is intended for acc_ai_predictions.

## 3. Output Field Register

| Field | Type | Required in draft |
|---|---|---|
| `status` | enum | Yes |
| `task_code` | constant | Yes |
| `model_version` | nullable | Yes |
| `checkpoint_sha256` | nullable | Yes |
| `schema_version` | constant | Yes |
| `cutoff_date` | string | Yes |
| `entity_id` | integer | Yes |
| `currency` | string | Yes |
| `abstain_reason` | nullable | Yes |
| `forecasts` | array | Yes |
| `forecasts[].horizon_weeks` | enum | Yes |
| `forecasts[].inflow` | object | Yes |
| `forecasts[].inflow.p10` | string | Yes |
| `forecasts[].inflow.p50` | string | Yes |
| `forecasts[].inflow.p90` | string | Yes |
| `forecasts[].outflow` | object | Yes |
| `forecasts[].outflow.p10` | string | Yes |
| `forecasts[].outflow.p50` | string | Yes |
| `forecasts[].outflow.p90` | string | Yes |
| `forecasts[].ending_balance` | object | Yes |
| `forecasts[].ending_balance.p10` | string | Yes |
| `forecasts[].ending_balance.p50` | string | Yes |
| `forecasts[].ending_balance.p90` | string | Yes |
| `forecasts[].planned_net_from_due_dates` | string | Yes |
| `warnings` | array | Yes |
| `evidence_summary` | object | Yes |
| `evidence_summary.history_weeks_used` | integer | Yes |
| `evidence_summary.open_ar_count` | integer | Yes |
| `evidence_summary.open_ap_count` | integer | Yes |
| `evidence_summary.data_completeness_ratio` | number | Yes |

## 4. Proposed Status

A proposed response contains H4, H8 and H12.
All forecast monetary values use decimal strings.
abstain_reason is null.

## 5. Abstained Status

An abstained response contains no forecasts.
abstain_reason must be nonempty.
Model metadata may be null when no model was used.
These nullability rules are proposed, not approved.

## 6. Quantile Objects

inflow, outflow and ending_balance are official objects.
Each contains p10, p50 and p90.
The validator rejects crossing quantiles.
Negative ending balances are allowed.

## 7. Horizon Semantics

The proposed API reports cumulative inflow and outflow
over the next 4, 8 and 12 weeks.
Weekly training targets remain separate.
Cumulative nonnegative flow quantiles must not decrease
with horizon. This is a proposed consistency rule.

## 8. Ending Balance Uncertainty

Ending balance must be derived from a coherent joint
cashflow distribution and a verified origin balance.
Subtracting corresponding marginal quantiles does not
establish the quantiles of net cashflow or ending balance.
The aggregation and calibration method remains pending G0.

## 9. Model Metadata

model_version and checkpoint_sha256 identify an artifact.
The local validator checks checksum syntax only.
Production must verify the actual registered checkpoint.
The all-zero fixture checksum is not a real artifact hash.

## 10. Evidence and Warnings

Evidence contains history count, AR/AP counts and
a completeness ratio between zero and one.
The final ratio denominator requires approval.
Request identity fields must match the original request.

## 11. Planned Net Cashflow

planned_net_from_due_dates requires a verified due schedule.
Missing historical AR/AP cannot be replaced with zero.
The fixture value is synthetic and does not implement B2.

## 12. Verification Boundary

No trained model, prediction quality, calibrated interval,
production response or integration acceptance is claimed.
The examples are synthetic contract fixtures only.
