# DATASET SELECTION PROPOSAL - OPTION B

## 1. General Information

- Module: Accounting
- AI Task: ACC-AI-02 - Cash Flow Forecasting
- Business Flow: ACC-MF-07
- Related Flow: ACC-MF-05
- Responsible Member: TV5
- Stage: G0 - Dataset Feasibility
- Preferred Proposal: Option B
- Proposal Status: SUBMITTED FOR REVIEW
- Dataset Approval: PENDING
- G0 Approval: PENDING

## 2. Proposed Data Strategy

Option B is proposed as the preferred
data strategy by TV5.

The proposed roles are:

- Berka: primary historical cash-flow candidate.
- Barnet: supplementary AP reference.
- Mendeley: supplementary AR/AP reference.

The datasets will remain separate.

No artificial cross-dataset entity linkage
will be constructed.

## 3. Primary Dataset - Berka

Dataset:

Czech Financial Dataset - PKDD'99.

Verified technical findings:

- Transaction records: 1056320.
- Bank accounts: 4500.
- Accounts with 104 calendar weeks: 3620.
- Accounts with 104 observed weeks: 2326.
- Maximum observed weeks: 264.
- Transaction date range: 1993-1998.

Proposed usage:

- Historical cash inflow forecasting.
- Historical cash outflow forecasting.
- Net cash-flow forecasting.
- Cash-balance forecasting.
- Weekly time-series construction.
- Historical feature engineering.
- Seasonal naive baseline.
- Quantile forecasting experiments.
- Direct net-flow ablation.

The bank account identifier is a candidate
forecasting-series proxy.

It is not automatically equivalent to an
independent corporate accounting entity.

## 4. Supplementary Dataset - Barnet

Dataset:

Financial Invoices Late Payments.

Publisher:

London Borough of Barnet.

Verified technical findings:

- Source files: 4.
- Total source rows: 2949.
- Modern-schema rows: 2443.
- Modern suppliers: 528.
- Modern business units: 1.

Proposed usage:

- AP invoice schema reference.
- Late-payment scenario design.
- Partial-payment scenario design.
- Payment-status validation.
- Integration test-case design.

Barnet will not be merged into Berka
training histories.

Any use remains subject to license scope,
privacy review and project approval.

## 5. Supplementary Dataset - Mendeley

Dataset:

Atomic Common-Day Invoice Clearing.

DOI:

10.17632/28rbmvwsm9.1

Verified technical findings:

- Total invoice records: 751192.
- Main issue cohort records: 749952.
- Main codes appearing in both roles: 6198.
- Codes with 104 weeks in each role: 108.
- Codes with 104 common observed weeks: 62.

Proposed usage:

- AR/AP invoice schema reference.
- Invoice due-date feature design.
- Scheduled obligation analysis.
- Invoice anomaly scenario design.
- Integration test-case design.

Mendeley does not provide actual cash
settlement events.

Invoice amounts and due dates must not
be treated as actual cash-flow labels.

Mendeley will not be merged into Berka
training histories.

## 6. Reasons for Selecting Option B

- Berka contains real historical transactions.
- Berka contains reported account balances.
- Berka demonstrates promising weekly coverage.
- Existing technical inspection can be reused.
- The project can investigate cash-flow forecasting
  without fabricating training labels.
- Barnet and Mendeley provide useful supplementary
  accounting-domain references.
- The approach separates real historical data
  from synthetic integration test fixtures.

Option B is a proposed strategy, not evidence
of full compliance with ACC-AI-02.

## 7. Proposed Forecasting Pipeline

1. Verify dataset provenance and usage rights.
2. Validate transaction classifications.
3. Inspect and clean historical transactions.
4. Validate account and currency semantics.
5. Reconcile reported account balances.
6. Construct weekly cash-flow histories.
7. Validate independent series coverage.
8. Select eligible entities without test leakage.
9. Construct cutoff-safe historical features.
10. Define chronological validation folds.
11. Reserve the final temporal test period.
12. Train the approved baseline and AI models.
13. Evaluate forecasting performance.
14. Integrate the approved model into ACC-MF-07.

Model training is conditional on required
G0 and G1 approvals.

## 8. Proposed Forecasting Targets

- Actual cash inflow.
- Actual cash outflow.
- Net cash flow.
- Ending cash balance.

Forecast horizons:

- 4 weeks.
- 8 weeks.
- 12 weeks.

Required quantiles:

- P10.
- P50.
- P90.

Balance targets require validated opening
balances and consistent cash-flow histories.

Quantile aggregation must be validated.

Corresponding inflow and outflow quantiles
must not be naively subtracted to claim
valid net-flow uncertainty intervals.

## 9. Proposed Model Candidate

LightGBM Quantile Regression is proposed
for consideration.

The model choice remains subject to the
approved experiment protocol.

Potential historical features:

- Lagged inflow and outflow.
- Rolling means.
- Rolling standard deviations.
- Rolling medians.
- Rolling minimum and maximum.
- Zero-activity ratios.
- Historical cash balances.
- Calendar features.

AR/AP features remain part of the official
requirements but are not established in
the Berka training dataset.

## 10. Experimental Feasibility

| Experiment | Assessment |
|---|---|
| B1 Seasonal Naive | Potentially feasible |
| B2 Due-Date Schedule | Blocked by missing linked AR/AP history |
| ABL1 Remove AR/AP | Complete comparison not established |
| ABL2 Direct Net Forecast | Potentially feasible |
| Quantile Forecasting | Potentially feasible |
| Ending Balance Forecast | Pending reconciliation |
| Three Rolling Folds | Pending validated dataset |
| Final Test Period | Pending validated dataset |
| 20 Independent Series | Not established |
| Full ACC-AI-02 Compliance | Not established |

B2 and ABL1 must not be silently removed.

Any change to the official experimental
requirements requires appropriate approval.

## 11. Temporal Evaluation

The proposed evaluation must retain:

- At least 104 weeks of required history.
- At least 20 independent eligible series.
- Three expanding-window validation folds.
- A final test period of at least 12 weeks.
- Chronological splitting.
- Cutoff-safe feature construction.
- Training-only preprocessing fitting.
- No future test information in entity selection.
- No labels crossing prohibited split boundaries.

The final split boundaries will be defined
after dataset eligibility is validated.

## 12. Critical Data Gaps

- Linked AR and AP invoice histories.
- Historical open invoice amounts.
- Actual invoice settlement events.
- Historical partial-payment events.
- Reliable historical creation timestamps.
- Accounting-period snapshot information.
- Verified independent accounting entities.
- Fully reconciled cash-balance histories.

These gaps must be resolved or formally
addressed before full experiment approval.

## 13. Legal and Privacy Conditions

Berka:

Original usage rights remain subject to
verification.

Barnet:

Published OGL v3.0 license requires
scope and privacy review.

Mendeley:

Published CC BY 4.0 license requires
review of underlying data-use conditions.

Raw source data must not be published
without appropriate authorization.

The current project policy keeps raw data,
processed records and data splits outside Git.

## 14. Risk Mitigation

| Risk | Mitigation |
|---|---|
| Missing AR/AP history | Seek linked data or approved experimental adjustment |
| Missing B2 inputs | Obtain explicit resolution before full evaluation |
| Missing ABL1 inputs | Preserve requirement and request approval |
| Balance inconsistencies | Perform transaction-level reconciliation |
| Insufficient independent series | Validate entity semantics and coverage |
| Data leakage | Apply chronological cutoff-safe rules |
| License uncertainty | Verify original usage terms |
| Privacy concerns | Exclude unnecessary identifiers |
| Unrelated data sources | Keep datasets separate |
| Synthetic label contamination | Separate fixtures from real training data |

## 15. Requested Leader Decision

TV5 requests approval to retain Option B
as the preferred dataset strategy.

The requested decision includes:

1. Berka as the primary feasibility candidate.
2. Barnet as a supplementary AP reference.
3. Mendeley as a supplementary AR/AP reference.
4. Permission to continue technical feasibility
   work without starting model training.
5. A resolution plan for missing B2 and ABL1 inputs.
6. Lecturer approval for deviations if required.

Approval of the proposed dataset roles
does not automatically authorize training
or waive mandatory experiment requirements.

## 16. Approval Record

| Item | Status |
|---|---|
| Preferred option selected by TV5 | Option B |
| Technical source survey | Completed |
| Preliminary schema mapping | Completed |
| Final legal clearance | Pending |
| Leader approval | Pending |
| Lecturer approval if required | Pending |
| G0 approval | Pending |
| G1 approval | Not started |
| Model training | Not started |

Approved dataset:

PENDING.

Approved scope:

PENDING.

Approved exceptions:

NONE RECORDED.

Approver:

PENDING.

Approval date:

PENDING.

Decision evidence:

PENDING.

## 17. Supporting Documents

- docs/berka_assessment.md
- docs/barnet_assessment.md
- docs/mendeley_assessment.md
- docs/dataset_candidates.md
- docs/dataset_license_review.md
- docs/dataset_comparison.md
- experiment_protocol.md
- data_schema_and_sources.md

## 18. Conclusion

Option B is the preferred proposal of TV5.

Berka is proposed as the primary candidate
for historical cash-flow forecasting.

Barnet and Mendeley are proposed as
separate supplementary accounting references.

The strategy retains the official forecasting
targets and acknowledges unresolved data gaps.

The complete B2 and ABL1 experiments
are not currently established.

Final training authorization requires
legal clearance, technical validation
and the required project approvals.

G0 status: PENDING.

No model training has been performed.
