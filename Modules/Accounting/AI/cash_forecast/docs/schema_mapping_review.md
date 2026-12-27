# ACC-AI-02 Schema Mapping Review

## 1. General Information

- Project: ERP.Core
- Module: Accounting
- Owner: TV5
- Stage: Week 1 - G6.1
- Version: 0.1
- Date: 2026-12-25
- Dataset strategy: Option B
- Mapping status: DRAFT_REVIEW_REQUIRED

## 2. Objective

Review source data availability and traceability
against the ACC-AI-02 input and output requirements.

This document does not replace the official schema.

## 3. Official Documents

- experiment_protocol.md
- data_schema_and_sources.md
- Modules/Accounting/REQUIREMENTS.md
- AI_REQUIREMENTS_STANDARD.md

All four documents were read from the local checkout.

## 4. Functional Traceability

ACC-FR-07 -> ACC-MF-07 -> ACC-AC-07.

The forecast is integrated with ACC-MF-05 as a
scenario based on a versioned snapshot.

It must not create journal entries or modify
the accounting ledger automatically.

## 5. Dataset Strategy

Berka is the conditional cashflow pilot.

Barnet is a separate AP reference dataset.

Mendeley is a separate AR/AP reference dataset.

There is no verified cross-dataset entity linkage.

Do not fabricate a joined training dataset.

## 6. Actual Weekly Dataset Schema

G4 weekly rows: 4814.

G5 weekly balance rows: 4814.

The account-week keys match.

The processed schemas are internal pilot schemas,
not final ERP request or response contracts.

## 7. Input and Output Mapping Register

| Group | Field | Source | Status |
|---|---|---|---|
| INPUT | `request_id` | ERP | ERP_GENERATED |
| INPUT | `idempotency_key` | ERP | ERP_GENERATED |
| INPUT | `entity_id` | Berka | CONDITIONAL_PROXY |
| INPUT | `currency` | Berka | CONDITIONAL |
| INPUT | `cutoff_date` | Experiment design / ERP | DESIGN_ONLY |
| INPUT | `period_snapshot_version` | ERP | ERP_GENERATED |
| INPUT | `opening_cash_balance` | Berka / G5 | CONDITIONAL |
| INPUT | `horizons_weeks` | Experiment protocol | DESIGN_ONLY |
| INPUT | `weekly_history` | Berka / G4 | CONDITIONAL |
| INPUT | `weekly_history.week_start` | Berka / G4 | AVAILABLE_PILOT |
| INPUT | `weekly_history.inflow_actual` | Berka / G4 | CONDITIONAL |
| INPUT | `weekly_history.outflow_actual` | Berka / G4 | CONDITIONAL |
| INPUT | `weekly_history.is_holiday_week` | Business calendar | MISSING |
| INPUT | `weekly_history.is_period_change` | ERP | MISSING |
| INPUT | `open_invoices_as_of_cutoff` | Barnet / Mendeley | BLOCKED |
| INPUT | `open_invoices_as_of_cutoff.invoice_ref` | Barnet / Mendeley | CONDITIONAL_PROXY |
| INPUT | `open_invoices_as_of_cutoff.direction` | Barnet / Mendeley | CONDITIONAL_PROXY |
| INPUT | `open_invoices_as_of_cutoff.due_date` | Barnet / Mendeley | CONDITIONAL |
| INPUT | `open_invoices_as_of_cutoff.open_amount` | Barnet / Mendeley | BLOCKED |
| INPUT | `open_invoices_as_of_cutoff.is_partial_paid` | Barnet / Mendeley | BLOCKED |
| INPUT | `open_invoices_as_of_cutoff.created_at` | Barnet / Mendeley | BLOCKED |
| TARGET | `inflow_actual` | Berka / G4 | CONDITIONAL |
| TARGET | `outflow_actual` | Berka / G4 | CONDITIONAL |
| TARGET | `ending_balance` | Berka / G5 | BLOCKED |
| OUTPUT | `status` | proposed / abstained | DESIGN_ONLY |
| OUTPUT | `task_code` | ACC-AI-02 | DESIGN_ONLY |
| OUTPUT | `model_version` | Model registry | DESIGN_ONLY |
| OUTPUT | `checkpoint_sha256` | Artifact checksum | DESIGN_ONLY |
| OUTPUT | `schema_version` | Versioned contract | DESIGN_ONLY |
| OUTPUT | `cutoff_date` | Input snapshot | DESIGN_ONLY |
| OUTPUT | `entity_id` | Input snapshot | DESIGN_ONLY |
| OUTPUT | `currency` | Input snapshot | DESIGN_ONLY |
| OUTPUT | `abstain_reason` | Eligibility validator | DESIGN_ONLY |
| OUTPUT | `forecasts` | Model output | DESIGN_ONLY |
| OUTPUT | `forecasts.horizon_weeks` | Forecast contract | DESIGN_ONLY |
| OUTPUT | `forecasts.inflow.p10` | Future trained model | NOT_IMPLEMENTED |
| OUTPUT | `forecasts.inflow.p50` | Future trained model | NOT_IMPLEMENTED |
| OUTPUT | `forecasts.inflow.p90` | Future trained model | NOT_IMPLEMENTED |
| OUTPUT | `forecasts.outflow.p10` | Future trained model | NOT_IMPLEMENTED |
| OUTPUT | `forecasts.outflow.p50` | Future trained model | NOT_IMPLEMENTED |
| OUTPUT | `forecasts.outflow.p90` | Future trained model | NOT_IMPLEMENTED |
| OUTPUT | `forecasts.ending_balance.p10` | Future trained model | NOT_IMPLEMENTED |
| OUTPUT | `forecasts.ending_balance.p50` | Future trained model | NOT_IMPLEMENTED |
| OUTPUT | `forecasts.ending_balance.p90` | Future trained model | NOT_IMPLEMENTED |
| OUTPUT | `forecasts.planned_net_from_due_dates` | Historical AR/AP or ERP snapshot | BLOCKED |
| OUTPUT | `warnings` | Validation and inference service | DESIGN_ONLY |
| OUTPUT | `evidence_summary` | Input and model evidence | DESIGN_ONLY |
| OUTPUT | `evidence_summary.history_weeks_used` | Weekly history | DESIGN_ONLY |
| OUTPUT | `evidence_summary.open_ar_count` | Open receivable snapshot | DESIGN_ONLY |
| OUTPUT | `evidence_summary.open_ap_count` | Open payable snapshot | DESIGN_ONLY |
| OUTPUT | `evidence_summary.data_completeness_ratio` | Input validation | DESIGN_ONLY |
| REQUIREMENT_METADATA | `input_snapshot` | ACC-AI-02-RQ-04 | CONTRACT_REVIEW |
| REQUIREMENT_METADATA | `source_version` | ACC-AI-02-RQ-04 | CONTRACT_REVIEW |
| REQUIREMENT_METADATA | `uncertainty` | ACC-AI-02-RQ-04 | CONTRACT_REVIEW |
| REQUIREMENT_METADATA | `plan_actual_comparison` | ACC-AI-02-RQ-04 | CONTRACT_REVIEW |
| OFFICIAL_EXAMPLE_REVIEW | `forecasts.ending_balance` | Official JSON example | CONTRACT_REVIEW |
| OFFICIAL_EXAMPLE_REVIEW | `forecasts.inflow` | Official JSON example | CONTRACT_REVIEW |
| OFFICIAL_EXAMPLE_REVIEW | `forecasts.outflow` | Official JSON example | CONTRACT_REVIEW |

## 8. Mapping Status Distribution

| Status | Fields |
|---|---:|
| AVAILABLE_PILOT | 1 |
| BLOCKED | 6 |
| CONDITIONAL | 8 |
| CONDITIONAL_PROXY | 3 |
| CONTRACT_REVIEW | 7 |
| DESIGN_ONLY | 19 |
| ERP_GENERATED | 3 |
| MISSING | 2 |
| NOT_IMPLEMENTED | 9 |

Total mapping rows: 58.

AVAILABLE_PILOT does not imply production readiness.

## 9. Official JSON Example Review

Successfully parsed JSON blocks: 2.

Detected JSON field paths: 48.

Additional paths requiring review:
3.

- `forecasts.ending_balance`
- `forecasts.inflow`
- `forecasts.outflow`

Nonparseable examples and prose requirements
still require manual contract review.

Token detection is not semantic schema validation.

## 10. Entity and Currency

Berka account_id is an entity proxy.

Economic independence remains unverified.

Currency candidate is CZK.

Currency approval remains pending.

## 11. Cutoff and Historical Availability

Transaction dates are available.

Verified historical creation timestamps
are not established.

The selection cutoff must not be confused
with every future forecast origin.

## 12. Balance Target

Conditional weekly balance candidates:
3619.

Conditional cutoff accounts:
16/20.

Verified cutoff balances: 0.

The ending balance target remains mandatory
and unapproved.

## 13. Historical AR/AP Gap

Open invoice amounts, partial payment states,
creation timestamps and historical due-date
revisions cannot be fully established.

B2 and ABL1 remain blocked.

Do not substitute future settlement information
or treat due dates as actual payment dates.

## 14. Output and Quantile Semantics

The required horizons are 4, 8 and 12 weeks.

Quantile outputs must support p10, p50 and p90.

Marginal inflow and outflow quantiles cannot
simply be subtracted to establish the corresponding
ending balance quantiles.

Joint uncertainty and calibration require
an approved experimental design.

No model output has been generated.

## 15. Requirement Traceability Matrix

| Requirement | Status | Remaining gap |
|---|---|---|
| ACC-AI-02-RQ-01 | BLOCKED | AR/AP, verified balance, source rights and as-of availability |
| ACC-AI-02-RQ-02 | PLANNED | No training, objective results or checkpoint |
| ACC-AI-02-RQ-03 | BLOCKED | Independence and complete final test targets |
| ACC-AI-02-RQ-04 | DRAFT | Contract approval, quantile semantics and inference |
| ACC-AI-02-RQ-05 | PLANNED | Real or suitable benchmark cases not established |
| ACC-AI-02-RQ-06 | BLOCKED | B2 and ABL1 blocked by AR/AP |
| ACC-AI-02-RQ-07 | PLANNED | No metrics, CI, slices or calibration results |
| ACC-AI-02-RQ-08 | DRAFT | ACL, version, validator and human review implementation |
| ACC-AI-02-RQ-09 | PLANNED | Inference service, job lifecycle and registry |
| ACC-AI-02-RQ-10 | PLANNED | 30 integration tests, 20 model errors and gate evidence |
| ACC-FR-07 | DRAFT | Full implementation and approval |
| ACC-MF-07 | DRAFT | End-to-end integration |
| ACC-AC-07 | NOT_SATISFIED | All ten RQ and quantitative acceptance evidence |
| ACC-MF-05 | DEPENDENCY | Agree snapshot and review interface with team |

This is a progress and gap matrix,
not an acceptance test result.

## 16. Integration and Security Boundary

The ERP service must provide authorized,
versioned snapshots.

Request identity, idempotency, retry,
timeout and failure states must be implemented.

Results require ACL and version revalidation,
a validator and human review.

Model training and inference must run locally.

## 17. Next Actions

G6.2: finalize the proposed input contract,
field types, required fields and validation rules.

G6.3: finalize the proposed output contract,
abstention, evidence and integration agreement.

G7: feature engineering and leakage policy.

G8: temporal split and label eligibility.

G9: experiment protocol and G0 decision.

## 18. Final Status

G6.1 schema review execution: PASS.

Mapping approval: PENDING.

Official schema modified: FALSE.

Requirements fully satisfied: 0 in this review.

G0: PENDING.

G1: PENDING.

Training authorization: FALSE.
