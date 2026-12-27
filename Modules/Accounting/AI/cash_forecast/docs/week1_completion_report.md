# ACC-AI-02 - Bao cao tong ket tuan 1

Status: DRAFT_REVIEW_REQUIRED

## 1. Pham vi nhiem vu

TV5: Cash Forecast ACC-AI-02, ACC-MF-07 va tich hop MF-05. Pham vi bao cao gom khao sat, kiem tra du lieu va thiet ke tuan 1.

## 2. Moi truong phat trien

Python local va dependency consistency da duoc kiem tra. Unit test: 40 passed in 0.15s. Fresh environment reproduction chua thuc hien.

## 3. Khao sat dataset

Berka la nguon pilot co dieu kien. Barnet tham khao AP. Mendeley tham khao AR/AP. Khong ghep ba dataset. Chua co nguon du lieu duoc xac nhan dap ung day du yeu cau.

## 4. Chat luong du lieu

Berka da duoc kiem tra khoa, ngay, giao dich, gia tri thieu va tinh nhat quan. Bao cao chi tiet nam trong docs/. Day la bang chung audit da ghi nhan, khong phai ket qua chay lai toan bo pipeline.

## 5. Weekly cashflow

Selected accounts: 20. Weekly rows: 4814. Observed: 4006. Unobserved: 808. Cashflow equation checks: 4006. Missing money is not zero.

## 6. Balance reconstruction

So du tai dung chi co gia tri kiem tra noi bo co dieu kien. Chua xac minh opening balance doc lap va target ending balance.

## 7. Input and output contract

Input/output contract va custom validator da duoc thiet ke. Unit test local khong thay the ERP integration test. JSON syntax validation khong dong nghia full JSON Schema engine validation.

## 8. Feature engineering design

110 features; 35 AR/AP features; 0 approved features. Chua tao feature matrix.

## 9. Temporal split design

Ba validation folds va mot final test. Chronological expanding-window design. Final pilot coverage da duoc xem truoc; untouched holdout chua duoc xac minh.

## 10. Horizon feasibility

| Horizon | Conditional cashflow | Conditional joint |
|---|---:|---:|
| 4 weeks | 37 | 18 |
| 8 weeks | 5 | 1 |
| 12 weeks | 0 | 0 |

These are conditional window counts, not verified independent training samples.

## 11. Experiment design

5 methods; 60 combinations; 10 zero-target rows. LightGBM la ung vien, chua chon model cuoi.

## 12. Evaluation design

12 metrics; 12 slices; seeds 42, 102, 2026. Chua co WAPE, MASE hay Pinball Loss thuc te.

## 13. Hard cases and integration

6 hard-case designs; 20 empty error slots; 30 integration plans. Actual model errors and ERP tests executed: 0.

## 14. Local verification

Pre-report inventory: 201 files. Passed checks: 72. Failed checks: 0. Manual reviews: 4. Historical hashes: 40/40.

## 15. Remaining manual reviews

- Fresh environment reproduction: NOT_EXECUTED. pip check does not prove reproducible installation
- Privacy and secret review: MANUAL_REVIEW_REQUIRED. Ignore checks do not prove absence of sensitive content
- Dataset license evidence: APPROVAL_PENDING. Preliminary license review is not final approval
- Git synchronization and publication: DEFERRED_BY_USER. No fetch, stage, commit or push

## 16. Blocked controls

- R02 - Dataset license and privacy: Verify exact license and download provenance.
- R04 - 20 independent series: Verify independence and source semantics.
- R05 - 104 valid weekly observations: Verify approved usable history.
- R06 - Historical AR/AP: Obtain as-of invoice and settlement data.
- R07 - Currency verification: Confirm source currency.
- R08 - Opening and ending balance: Verify external balance and target truth.
- R09 - Point-in-time availability: Verify creation and posting timestamps.
- R14 - Untouched final holdout: Resolve previously inspected pilot holdout.
- R15 - Horizon target eligibility: Verify actual eligible samples.
- R17 - B1/B2 comparable eligibility: Verify both baselines on common samples.
- R24 - Real hard-case evidence: Obtain real samples for five hard-case groups.

## 17. Approvals and incomplete controls

- Dataset selection approval: Leader and lecturer decision.
- Joint uncertainty method: Approve valid quantile aggregation.
- Evaluation thresholds: Lock metrics and thresholds.
- Abstention thresholds: Lock history and missingness rules.
- Bootstrap and slice policy: Approve block and slice definitions.
- Formal G0 approval: Obtain recorded approval.
- Formal G1 approval: Obtain recorded approval.

- Feature implementation: Build approved feature pipeline.
- Official dataset manifest: Fill verified manifest fields.
- Reproducible data splits: Generate approved splits and hashes.

## 18. Publication status

G10.2 deferred by user. No staging, commit, push or remote synchronization performed by this script. All products remain local.

## 19. Gate status

G0=PENDING. G1=PENDING. Training authorization=FALSE. Official manifest not created. No actual model trained.

## 20. Week 1 conclusion

Week 1 design and local verification evidence have been consolidated. The report remains a draft pending human review and a recorded G0 decision. No claim of final acceptance is made.

