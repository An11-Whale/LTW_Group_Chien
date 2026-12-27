# ACC-AI-02 Leakage Control Policy

## 1. Scope

Draft policy for design and pilot feasibility only.

## 2. Forecast Origin

Use the end of the last complete history week.
The first forecast target is week t+1.

## 3. Transaction Availability

Require posting_date <= cutoff_date and creation timestamp
<= cutoff timestamp, using an agreed timezone.
Transaction date alone is not historical availability proof.

## 4. Lag Alignment

Lag k uses calendar week t+1-k.
Do not shift over observed rows while skipping missing weeks.

## 5. Rolling Alignment

Use only calendar weeks ending at or before origin.
Keep the existing strict-window policy pending review.

## 6. Missingness

Missing monetary values remain NA.
Observed zero and missing observations are distinct.

## 7. Invoice Availability

Use immutable open-invoice snapshots known at cutoff.
Future due dates are allowed when already known at cutoff.
Future payments and later invoice revisions are prohibited.

## 8. Balance Availability

Do not repair historical balances using future transactions.
Internal reconstruction does not prove external cutoff balance.

## 9. Calendar Availability

Deterministic dates are permitted.
Holiday and ERP period metadata require applicable versions.

## 10. Candidate Selection

Keep the pre-cutoff selected accounts fixed.
Do not reselect accounts using validation or final test outcomes.

## 11. Preprocessing

Fit all learned preprocessing on training data only.
Apply frozen transformations to validation and test data.

## 12. Target Boundaries

Training target windows must end within training.
Validation and test target windows must remain within
their assigned evaluation period.

## 13. Final Test

Do not tune features, thresholds or hyperparameters on test.
Existing post-cutoff feasibility inspection must be disclosed.
The pilot final test is not a completely untouched holdout.

## 14. Source Isolation

Do not merge unrelated Berka, Barnet and Mendeley entities.
Do not create synthetic AR/AP to fill missing real data.

## 15. Approval

G0 and G1 remain pending.
No production leakage-free claim or training authorization.
