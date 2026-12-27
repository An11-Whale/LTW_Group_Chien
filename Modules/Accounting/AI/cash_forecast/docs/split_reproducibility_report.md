# ACC-AI-02 Split Reproducibility Design

## 1. Scope

Local design replay only.

## 2. Repository

Branch: feat/accounting-ACC-AI-02-cash-forecast-tv5
HEAD: 6bb64856e5b02d94b6c1678a24fb4228210d0272
HEAD does not include uncommitted working-tree changes.

## 3. Environment

Python: 3.13.12
Platform: Windows
Fresh environment reproduction is not verified.

## 4. Candidate Accounts

Fixed 20 accounts, ordered numerically.
No candidate reselection.

## 5. Temporal Configuration

Retain the four existing fold boundaries.
No random split.

## 6. Hash Inventory

Files recorded: 40.
SHA256 rechecks passed: 40.

## 7. Deterministic Replay

Detail rows reproduced: 480.
Summary rows reproduced: 24.
Canonical digest matched.

## 8. Preprocessing

Fit learned transforms on train only.
No preprocessing has been fitted.

## 9. Proposed Model Seeds

42, 102, 2026.
No model training performed.

## 10. Official Manifest

Reserved for G1:
Modules/Accounting/AI/data/manifest_cash_forecast.json

Do not substitute this hash inventory for the official manifest.

## 11. Remaining Verification

Fresh environment installation.
Independent-machine replay.
License clearance and independent-series verification.
Point-in-time availability and official split approval.

## 12. Conclusion

Local design replay PASS.
Production reproducibility not verified.
G0 and G1 pending.
Training authorization FALSE.
