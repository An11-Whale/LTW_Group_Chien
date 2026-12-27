# ACC-AI-02 Time Series Feature Design

## 1. Status

G7.1 draft design. G0 and G1 remain pending.

## 2. Forecast Origin

Origin t is the end of the last complete history week.
The first forecast target is week t+1.

## 3. Lag Features

Lag k uses calendar week t+1-k.
Use lags 1, 2, 4, 8, 13, 26 and 52.
Do not shift across observed rows while skipping missing weeks.

## 4. Rolling Windows

Use 4, 8, 13 and 26 calendar weeks ending at t.
Compute separately for inflow and outflow.

## 5. Rolling Statistics

Mean, population standard deviation, median, min, max,
and observed zero ratio.
Population standard deviation is a proposed design choice.

## 6. Missingness

Unobserved monetary values remain NA.
A missing week is not an observed zero.
Strict complete rolling windows are proposed for the pilot.
Missingness ratios are additional proposed diagnostics.

## 7. Boundary Weeks

Exclude flagged boundary weeks from pilot feature availability.
This conservative rule requires review at G0 and G8.

## 8. Balance Feature

A verified opening cash balance at cutoff is required.
A reconstructed balance is only a conditional candidate.
No future transaction may repair an earlier cutoff balance.

## 9. Point-in-Time Availability

Transaction dates alone do not prove historical availability.
Posting date and creation timestamp must be verified upstream.

## 10. Monetary Precision

Retain source precision and decimal semantics.
Model numeric conversion policy requires later approval.

## 11. Training Boundary

No feature matrix, imputation, scaling, fitting or training
is performed in this design stage.

## 12. Pending Decisions

Approve lag convention, rolling completeness, standard deviation,
boundary policy, currency, balance and historical availability.
