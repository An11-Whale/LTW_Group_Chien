# ACC-AI-02 Feature Feasibility Report

## 1. Status

G7.1 and G7.2 design audit completed.
Feature approval remains pending.

## 2. Feature Inventory

110 unique features in 9 groups.
All features have a source mapping.

## 3. Pilot Inventory

Accounts: 20
Calendar weeks: 4814
Observed weeks: 4006
Unobserved weeks: 808
Flagged boundary weeks: 53

## 4. Lag Design

14 lag features use exact calendar offsets.

## 5. Rolling Design

48 rolling features use strict complete historical windows.
All 12 window monotonicity checks passed.

## 6. Missingness

Four proposed missingness features are registered.
Missing monetary observations are not converted to zero.

## 7. Balance

One cutoff balance feature remains conditional and unapproved.
No verified balance availability is claimed by this audit.

## 8. AR/AP Due Schedule

24 due schedule features are blocked.

## 9. AR/AP Aging

Six overdue aging features are blocked.

## 10. Payment Behavior

Five payment behavior features are blocked.

## 11. Calendar

Six deterministic calendar features are registered.
Holiday and ERP period features remain blocked.

## 12. Availability Measurement

The report counts historical source availability masks.
It does not compute or save feature values.
Calendar origins are diagnostic origins, not approved samples.
Boundary weeks are excluded from monetary availability masks.

## 13. Pre and Post Cutoff

Pre-cutoff origins: 3854
Post-cutoff origins: 960

Post-cutoff statistics are descriptive diagnostics only.
Do not use them to tune or select features.
The existing pilot cutoff is not an approved split.

## 14. Baseline Feasibility

B1 remains a potential design, not evaluated.
B2 remains blocked by historical AR/AP.

## 15. Ablation Feasibility

ABL1 remains blocked by the unavailable full AR/AP model.
ABL2 remains a potential design, not evaluated.

## 16. Leakage Boundary

All lag and rolling availability checks use weeks through origin.
Full source timestamp and point-in-time audits remain G7.3 work.
No fit, scaling, imputation or training is performed.

## 17. Outstanding Blockers

Historical AR/AP, verified cutoff balance, currency, license,
entity independence, historical availability and horizon coverage.

## 18. Conclusion

Design audit: PASS.
Feature design: DRAFT_REVIEW_REQUIRED.
G0: PENDING.
G1: PENDING.
Training authorization: FALSE.
