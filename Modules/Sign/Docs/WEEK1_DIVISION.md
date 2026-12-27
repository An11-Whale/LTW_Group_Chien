# Tổng hợp tiến độ & Phân chia nhiệm vụ — Phân hệ Sign (Nhóm 5 thành viên)

Phiên bản: `1.1` · Ngày cập nhật: `2026-12-27` · Điều phối: Thành viên 1 (Leader)

Tài liệu ghi nhận tiến độ thực tế đã tích hợp của cả 5 thành viên trên nhánh `feature/sign-core` (theo chuẩn [CUSTOMIZATION_GUIDE.md](../../../CUSTOMIZATION_GUIDE.md) và [AI_REQUIREMENTS_STANDARD.md](../../../AI_REQUIREMENTS_STANDARD.md)).

---

## 1. Bảng tiến độ tích hợp 5 thành viên (Hiện trạng thực tế)

| Thành viên | Phạm vi phụ trách | Thành phần đã nộp & tích hợp trong `Modules/Sign/` | Trạng thái |
| --- | --- | --- | --- |
| **TV1 (Leader)** | **Nền tảng G0 + SIG-MF-01 & SIG-MF-02** | `ModuleServiceProvider`, `SignRoleSeeder` (3 vai trò nền tảng), `SignPermissionSeeder`, `CORE_ERD.md`, `sign_erd.puml`, `CUSTOMIZATION.md` (v1.1 - lộ trình 5 tuần), `APPROVAL.md` (10 chính sách G0), `REPOSITORY_SETUP.md`, `API_CONTRACT.md`, `DATABASE_SCHEMA.md`, migration `2026_12_22_010000_create_sign_tables.php`, Models, Policy, Services, Controllers (`DocumentController`, `InvitationController`) và bộ test `verify_mf01.php`, `verify_mf02.php`, `verify_integration.php`. | **Hoàn thành (chờ chạy runtime Docker PHP 8.3)** |
| **TV2** | **SIG-MF-03** (Xem tài liệu, ký và từ chối) | Migration `2026_12_22_020000_create_sign_decisions_table.php`, `SignDecision`, `DecisionService`, `SignDecisionController`, `Resources/views/signing/view.blade.php` và 5 endpoint trong `Routes/api.php` & `Routes/web.php` (đã đồng bộ schema & tích hợp `WorkflowService::advance()`). | **Đã có code & view (chưa có test riêng MF-03)** |
| **TV3** | **SIG-MF-04 & SIG-MF-05** (Điều phối, hoàn tất, hết hạn, thu hồi, chứng cứ) | Migration `2026_12_22_030000_create_sign_workflow_tables.php`, `SignEvidence`, `CompleteSignDocument`, `WorkflowService`, `EvidenceService`, `SignWorkflowController`, 7 route trong `Routes/api.php` & `Routes/web.php` và test `Tests/verify_workflow.php` (đã đồng bộ schema & thu hồi token khi đóng hồ sơ). | **Đã có code, Job, Migration & test (`verify_workflow.php`)** |
| **TV4** | **SIG-AI-01** (Trích điều khoản & thông tin trước ký) | Khung `Modules/Sign/AI/Extraction/`, `dataset/manifest_template.json`, `preprocessing/split_dataset.py` (không kèm PDF/CSV thô). | **Mới khởi tạo khung G0 (còn thiếu protocol, labeling guide, dữ liệu, train/eval & API PHP)** |
| **TV5** | **SIG-AI-02** (Đối chiếu điều khoản với Playbook) | Bộ `Modules/Sign/AI/PlaybookReview/` (`AI_MODEL_CARD.md`, `experiment_protocol.md`, `dataset_manifest.json`, `split_hashes.json`, `samples_demo.jsonl`, `build_splits.py`, `validate_dataset.py`, `baselines.py`, `train.py`, `evaluate.py`, `error_analysis.py`, `inference.py`, `run_30_cases.py`, `report.json`, `results_30_cases.json`), `PlaybookReviewService`, `PlaybookReviewController`, `Resources/views/playbook-review/index.blade.php` (không kèm CSV/XLSX thô). | **Đã có pipeline Python demo + UI Web (cần nâng đủ 2.000 mẫu DATA-04 & nối DB/Queue API chuẩn)** |

---

## 2. Kiểm tra an toàn tích hợp

- **Phạm vi file:** `91/91` tệp thay đổi/tạo mới nằm gọn trong `Modules/Sign/`, `0` tệp ngoài phân hệ.
- **Xung đột đã xử lý:** Đồng nhất `ModuleServiceProvider`, `Routes/api.php`, `Routes/web.php`, migration `sign_decisions` & `sign_workflow_tables`, tên cột (`created_by`, `document_version`, `sequence`, `signing_status`, `checksum`), phân quyền `SignDocumentPolicy`, và thu hồi `sign_invitations` khi `reject`/`expire`/`revoke`.

---

## 3. Thông điệp Commit tổng hợp (theo chuẩn nhóm 5 thành viên)

```text
feat(sign): nộp tiến độ tích hợp phân hệ Ký tên (nhóm 5 thành viên - Cổng G0..G3)

- TV1 (Leader): ModuleServiceProvider, SignRoleSeeder (3 vai trò nền tảng), SignPermissionSeeder, CORE_ERD.md, sign_erd.puml, CUSTOMIZATION.md (v1.1 - lộ trình 5 tuần), APPROVAL.md (10 chính sách G0), REPOSITORY_SETUP.md, API_CONTRACT.md, DATABASE_SCHEMA.md và code/migration/test SIG-MF-01 & SIG-MF-02.
- TV2: Migration sign_decisions, SignDecision, DecisionService, SignDecisionController và view ký/từ chối cho SIG-MF-03 (Modules/Sign/).
- TV3: Migration workflow/evidences, SignEvidence, CompleteSignDocument, WorkflowService, EvidenceService, SignWorkflowController và verify_workflow.php cho SIG-MF-04 & SIG-MF-05 (Modules/Sign/).
- TV4: Khung thư mục, manifest_template.json và script split_dataset.py cho SIG-AI-01 (Modules/Sign/AI/Extraction/, không kèm PDF/CSV thô).
- TV5: Kế hoạch thực nghiệm, AI_MODEL_CARD.md, dataset_manifest.json, pipeline train/eval/baseline/ablation, run_30_cases.py, PlaybookReviewController/Service và UI cho SIG-AI-02 (Modules/Sign/AI/PlaybookReview/, không kèm CSV/XLSX thô).
- Kiểm tra an toàn: 91/91 tệp nằm gọn trong Modules/Sign/, 0 tệp ngoài phân hệ, 0 xung đột.
```
