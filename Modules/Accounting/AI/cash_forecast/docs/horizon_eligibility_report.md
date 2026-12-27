# ACC-AI-02 Horizon Eligibility Audit

## 1. Scope

Conditional feasibility only. No training labels created.

## 2. Inventory

20 accounts, four folds, two roles, three horizons.
Account-fold-role-horizon rows: 480.

## 3. Boundary Policy

All target weeks must lie inside their assigned period.
Training targets must end by the fold training cutoff.

## 4. Evaluation Windows

1200 possible evaluation windows before quality filtering.

## 5. Cashflow Eligibility

Every target week must be observed and nonboundary.

## 6. Balance Eligibility

Use conditional internally reconstructed balances only.
Require continuous segments and matching balance links.

## 7. Forecast Origin

Joint windows require the immediately preceding
conditional balance and an exact cumulative equation.

## 8. Crosschecks

G4 evaluation comparisons: 240/240.
Prior final test aggregate comparisons: 3/3.

## 9. Boundary Audit

Target windows checked: 50088.
Boundary violations: 0.

## 10. Final Test Limitation

H4 cashflow: 37 windows across 11 accounts.
H8 cashflow: 5 windows across 2 accounts.
H12 cashflow: zero windows.
Conditional joint windows: H4=18, H8=1, H12=0.

## 11. Feature Eligibility

Feature values and historical availability remain unverified.
Calendar and target coverage do not establish trainability.

## 12. Determinism

Repeated calculation on the same inputs matched exactly.
Canonical result SHA256: 05dd9de186cf6ccb9eb961a95239e62772c6b6ea46c9210d9aa1e85e0a53faf7.

## 13. Test Exposure

Pilot test coverage was previously inspected.
No test-driven tuning or candidate reselection permitted.

## 14. Approval

Official split approval FALSE.
Verified target windows: zero.
G0 and G1 pending. Training authorization FALSE.
