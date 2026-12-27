# ACC-AI-02 Temporal Split Design

## 1. Status

Provisional design for G8.1. No official split created.

## 2. Strategy

Three expanding-window validation folds and one final test.
No random splitting.

## 3. Selection Cutoff

1998-01-25. Keep the existing 20 selected accounts fixed.

## 4. Reference T

T is the last pre-test week end: 1998-10-04.

## 5. Fold 1

Train through 1998-01-25.
Validation: 1998-01-26 to 1998-04-19.

## 6. Fold 2

Train through 1998-04-19.
Validation: 1998-04-20 to 1998-07-12.

## 7. Fold 3

Train through 1998-07-12.
Validation: 1998-07-13 to 1998-10-04.

## 8. Final Test

Provisional final fit history through 1998-10-04.
Test: 1998-10-05 to 1998-12-27.
Final fit is not authorized at this stage.

## 9. Calendar History

Audit calendar and observed weeks separately.
Calendar length alone does not establish usable samples.

## 10. Target Boundaries

Training labels must end within training.
Evaluation target windows must remain within their period.
G8.2 will audit horizon-specific eligibility.

## 11. Historical Context

Evaluation features may use eligible history before evaluation.
Rolling-origin updates require a fixed evaluation policy.
No future actuals may enter a feature.

## 12. Final Test Isolation

Post-cutoff feasibility summaries have already been inspected.
No tuning or candidate reselection from test statistics.
Untouched holdout status cannot be claimed.

## 13. Existing Horizon Limitations

Prior G4/G5 reports show limited H4 and H8 coverage
and no complete H12 test windows under the current policy.
Calendar completeness is not target completeness.

## 14. Reproducibility

Retain calendar boundaries, account IDs and source hashes.
Official split artifacts and manifest belong to later G1 work.

## 15. Approval

G0 and G1 pending.
No split approval, training labels or model training.
