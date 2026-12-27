# Khai báo custom CRM — Đợt Tuần 1 (Cổng G0: Kiến trúc lõi, ERD & Hợp đồng API)

- **Mã thay đổi / người phụ trách:** `CRM-W1-G0` / Thành viên 1 (Leader — Tech Lead, Core DB/ACL & `CRM-MF-05`)
- **FR, MF, AC liên quan:**
  - Tổng thể phân hệ: `CRM-FR-01..07`, `CRM-MF-01..07`, `CRM-RQ-CORE-01..05`, `CRM-AC-01..07`.
  - Trực tiếp triển khai đợt Tuần 1 (G0): khung `Modules/CRM`, lược đồ 9 bảng lõi, hợp đồng API chung & tài liệu chốt chính sách G0 làm nền cho cả 5 thành viên.
- **Phần mềm tham khảo, phiên bản, URL, mục/trang và hành vi được dẫn chứng:**
  - **Odoo 18 CRM** — *Create leads (from email or manually)* (`https://www.odoo.com/documentation/18.0/applications/sales/crm/acquire_leads/email_manual.html`): tiếp nhận lead có nguồn và thông tin liên hệ (`CRM-MF-01`).
  - **Odoo 18 CRM** — *Convert leads into opportunities* (`https://www.odoo.com/documentation/18.0/applications/sales/crm/acquire_leads/convert.html`): đánh giá lead và chuyển sang cơ hội gắn khách hàng hiện hữu hoặc mới (`CRM-MF-02`).
  - **Odoo 18 CRM** — *Assign leads with predictive lead scoring* (`https://www.odoo.com/documentation/18.0/applications/sales/crm/track_leads/lead_scoring.html`): giai đoạn pipeline & bài toán chấm xác suất chuyển đổi (`CRM-MF-03`, `CRM-AI-01` / `ODOO-LEAD`).
  - **Odoo 18 CRM** — *Utilize activities for sales teams* (`https://www.odoo.com/documentation/18.0/applications/sales/crm/optimize/utilize_activities.html`): lập lịch hoạt động chăm sóc và ghi kết quả (`CRM-MF-04`).
  - **Odoo 18 CRM** — *Create and send quotations* (`https://www.odoo.com/documentation/18.0/applications/sales/crm/acquire_leads/send_quotes.html`): bàn giao cơ hội sang báo giá Sales (`CRM-MF-05`).
  - **Microsoft Dynamics 365 Sales** — *Enable duplicate lead detection* (`https://learn.microsoft.com/en-us/dynamics365/sales/enable-duplicate-lead-detection`): phát hiện lead/khách trùng có sai khác thông tin (`CRM-AI-02` / `D365-DUP`).
- **Phần giữ nguyên từ nguồn / phần cần chủ nghiệp vụ (giảng viên) xác nhận ở G0:**
  - *Giữ nguyên từ nguồn & đặc tả ERP.Core:* phân tách 3 tác nhân (Nhân viên kinh doanh, Quản lý kinh doanh, Nhân viên chăm sóc), vòng đời hồ sơ cơ bản, bảo vệ server-side (`access CRM` + row-level owner/team), không thay đổi vùng mẫu `training_*` đang chạy tại `/modules/crm/examples`.
  - *5 điểm chính sách **CHƯA XÁC NHẬN** — cần chủ nghiệp vụ/giảng viên chốt trước khi hard-code nghiệp vụ sâu (Tuần 2–3):*
    1. **Tiêu chí Qualification (MF-02):** danh sách trường bắt buộc cụ thể (nhu cầu, ngân sách, thời điểm, người quyết định) để chuyển Lead từ `contacted` sang `qualified`.
    2. **Danh sách Stage & Lost Reason (MF-03):** tên và thứ tự chuẩn các giai đoạn (`discovery` → `proposal` → `negotiation` → `won` / `lost`), điều kiện chuyển bước, danh mục lý do thua và quyền/chính sách mở lại (`reopen`).
    3. **Cửa sổ quan sát chuyển đổi — Horizon (AI-01):** số ngày quan sát tối thiểu (đề xuất dự kiến 60 hoặc 90 ngày, cấu hình qua `crm_options.conversion_horizon_days`, **chưa chốt cứng**) để xác định nhãn `won`/`lost` và loại (censor) lead mở chưa đủ cửa sổ.
    4. **Quyền duyệt hợp nhất hồ sơ — Merge (MF-05 / AI-02):** xác định cấp duyệt bắt buộc (Quản lý kinh doanh duyệt toàn bộ hay cho phép Nhân viên kinh doanh duyệt trong cùng team khi không có giao dịch xung đột).
    5. **Quy tắc Consent (MF-01 / tích hợp EmailMarketing):** các trạng thái đồng ý liên hệ (`unknown`, `opt_in`, `opt_out`), bằng chứng nguồn consent và điều kiện xuất tệp sang EmailMarketing.
- **Phạm vi triển khai đợt này (Tuần 1 — G0); phần chưa triển khai:**
  - *Đã triển khai trong đợt Tuần 1:*
    - `Modules/CRM/CUSTOMIZATION.md` (hồ sơ khai báo & danh sách 5 điểm chốt G0).
    - `Modules/CRM/Config/options.php` (namespace cấu hình `crm_options`, chỉ đọc `env()` qua config) và khai báo biến mẫu an toàn trong `.env.example`.
    - `Modules/CRM/Providers/ModuleServiceProvider.php` (tự động được scanner lõi đăng ký; nạp `crm_options`, `Database/Migrations`, và `Resources/views` khi tồn tại; không ghi DB trong `boot()`).
    - `Modules/CRM/Database/Migrations/2026_12_22_010000_create_crm_core_tables.php` (9 bảng lõi khả chuyển MySQL / PostgreSQL / SQL Server, không dùng `ENUM`, có `down()` đầy đủ).
    - `Modules/CRM/docs/api_contract.md` (hợp đồng route/JSON cho 5 luồng nghiệp vụ + 2 service AI nội bộ).
  - *Chưa triển khai trong đợt này (kế hoạch Tuần 2–5):*
    - Controller, FormRequest, Policy, Service, View, Seeder và Feature Test cho `CRM-MF-01..05` (Tuần 2–3).
    - Dataset, script train/eval, checkpoint, 2 baseline, 2 ablation, inference container nội bộ và Queue Job cho `CRM-AI-01` & `CRM-AI-02` (Tuần 2–4).
    - Bằng chứng `SYS-04`, `SYS-05` (60 ca tích hợp AI) và cô lập mạng `LOCAL-03` (Tuần 4–5).
- **Route, method, tên route, request/response và lỗi:**
  - Giữ nguyên hoàn toàn các route thực hành hiện có trong `Modules/CRM/Routes/web.php` (`/modules/crm`, `/modules/crm/examples`).
  - Toàn bộ hợp đồng endpoint cho 7 luồng nghiệp vụ & AI được chốt chi tiết trong [docs/api_contract.md](docs/api_contract.md).
- **Vai trò, permission, phạm vi doanh nghiệp/bản ghi:**
  - Tác nhân: `Nhân viên kinh doanh`, `Quản lý kinh doanh`, `Nhân viên chăm sóc` (mọi endpoint bọc `auth`, `can:access CRM`, `module.active:CRM` cùng row-level policy theo `owner_id` / `team_code`).
  - Khi phân hệ CRM bị tắt ở runtime (`system_modules`), mọi truy cập mới phải bị chặn (404).
- **Bảng dữ liệu, khóa, trạng thái, unique/index, dữ liệu gốc thuộc module nào:**
  - Toàn bộ 9 bảng thuộc sở hữu của `Modules/CRM`, không sửa bảng lõi hay bảng `training_*`:
    1. `crm_customers`: hồ sơ khách hàng chuẩn (`customer_code` unique, `normalized_email`, `normalized_phone`, `consent_status`, `merged_into_customer_id`, `owner_id`, `team_code`, `version`).
    2. `crm_leads`: khách hàng tiềm năng (`lead_code` unique, `idempotency_key` unique, `source`, `source_external_id`, `status`, `duplicate_review_status`, `converted_customer_id`, `owner_id`, `team_code`, `version`).
    3. `crm_opportunities`: cơ hội bán hàng (`opportunity_code` unique, `idempotency_key` unique, `lead_id`, `customer_id`, `stage`, `expected_value`, `currency`, `outcome_reason`, `reopened_count`, `owner_id`, `team_code`, `version`).
    4. `crm_opportunity_stage_logs`: lịch sử chuyển giai đoạn & mở lại (`opportunity_id`, `from_stage`, `to_stage`, `from_version`, `to_version`, `evidence_reason`, `changed_by`, `changed_at`).
    5. `crm_activities`: hoạt động chăm sóc & nhắc việc (`customer_id`, `opportunity_id`, `lead_id`, `due_at`, `timezone`, `assignee_id`, `delegated_from_id`, `is_private`, `status`, `reminder_key` unique, `version`).
    6. `crm_sales_handoffs`: yêu cầu bàn giao báo giá sang Sales (`opportunity_id`, `customer_id`, `idempotency_key` unique, `payload_version`, `payload_snapshot`, `status` mặc định `pending`, `sales_quote_ref`).
    7. `crm_merge_proposals`: đề xuất & duyệt hợp nhất hồ sơ (`target_customer_id`, `duplicate_customer_id`, `idempotency_key` unique, `status`, `has_conflicting_transactions`, `preview_snapshot`, `reviewed_by`, `target_version_snapshot`, `duplicate_version_snapshot`).
    8. `crm_ai_predictions`: vòng đời dự đoán AI chuẩn `SYS-01` (`task_code`, `subject_type`, `subject_id`, `subject_version`, `idempotency_key` unique, `status`, `cutoff_at`, `input_snapshot`, `input_hash`, `model_version`, `checkpoint_sha256`, `output_payload`, `confidence`, `abstain_reason`, `decided_by`, `decision_reason`, `expired_reason`).
    9. `crm_audit_logs`: truy vết thao tác nhạy cảm (`entity_type`, `entity_id`, `action`, `actor_id`, `team_code`, `before_state`, `after_state`, `reason`, `request_id`, `created_at`).
- **Migration mới, chuyển đổi dữ liệu cũ, phục hồi và tương thích phiên bản:**
  - Migration: `Modules/CRM/Database/Migrations/2026_12_22_010000_create_crm_core_tables.php`.
  - Chỉ tạo mới bảng `crm_*`, không ảnh hưởng dữ liệu cũ hay bảng `training_*`.
  - Khả chuyển đa CSDL: chỉ dùng kiểu chuẩn (`string`, `text`, `decimal`, `unsignedInteger`, `boolean`, `json`, `timestamp`), không dùng `ENUM`, mọi khóa ngoại dùng `restrictOnDelete()` để tránh lỗi multiple cascade paths trên SQL Server, đặt tên rõ ràng cho mọi `unique`/`index`.
  - Phục hồi: hàm `down()` xóa đủ 9 bảng theo thứ tự ngược khóa ngoại.
- **Service, event/job, queue, timeout, retry, idempotency:**
  - Thiết kế cho Tuần 2–4: `IdempotencyService`, `AuditService`, `SalesHandoffService`, `MergeService`, `LeadScoringJob` (`CRM-AI-01`), `DuplicateDetectionJob` (`CRM-AI-02`) chạy trên queue riêng `crm-ai` với timeout/retry cấu hình trong `crm_options` và khóa `idempotency_key` cấp DB.
- **Config/env mới, giá trị mặc định; không ghi secret:**
  - File `Modules/CRM/Config/options.php` (`crm_options`):
    - `CRM_PAGE_SIZE=20`
    - `CRM_AI_SERVICE_URL=http://crm-ai:8090` (chỉ endpoint nội bộ Docker, không dùng API bên thứ ba)
    - `CRM_AI_TIMEOUT_SECONDS=30`
    - `CRM_AI_QUEUE=crm-ai`
    - `CRM_CONVERSION_HORIZON_DAYS=60` *(giá trị tạm chờ xác nhận G0)*
- **Module/API nội bộ phụ thuộc; hợp đồng tích hợp:**
  - `Sales`: bàn giao cơ hội qua `crm_sales_handoffs` (`payload_version`, `idempotency_key`); khi Sales tắt/lỗi giữ `pending`.
  - `EmailMarketing`: chỉ cung cấp danh sách khách `consent_status = opt_in` theo quyền.
  - `Helpdesk` / `Dashboard`: đọc chỉ số pipeline dự kiến theo quyền đội, không ghi nhận thành doanh thu đã ghi sổ.
- **Kiểm tra ánh xạ từng AC, dữ liệu kiểm tra và kết quả:**
  - Đợt Tuần 1 (G0): kiểm tra cú pháp PHP (`php -l`), tự nạp `ModuleServiceProvider` và chạy migration `up()`/`down()` sạch trên MySQL. Ma trận kiểm thử đầy đủ `CRM-AC-01..07` sẽ do TV5 cập nhật từ Tuần 1–4.
- **Cách triển khai, smoke test và khôi phục:**
  - Triển khai: `docker compose --profile mysql exec app php artisan migrate`
  - Smoke test: kiểm tra 9 bảng `crm_*` được tạo và `/modules/crm/examples` vẫn hoạt động bình thường.
  - Khôi phục: `docker compose --profile mysql exec app php artisan migrate:rollback --step=1`
- **Nếu có AI:**
  - Hai chức năng bắt buộc (đều ở trạng thái `not_implemented` trong Tuần 1, chỉ khóa hợp đồng G0):
    1. `CRM-AI-01` (`CRM-MF-06`): Chấm xác suất chuyển đổi lead theo snapshot (`cutoff_at`, ≥ 2.000 mẫu, 2 baseline Naive Bayes & Logistic Regression, classifier tabular+text + calibration, Macro-F1 ≥ 0.75, ECE ≤ 0.10).
    2. `CRM-AI-02` (`CRM-MF-07`): Phát hiện lead/khách trùng có sai khác thông tin (≥ 500 contexts, 2.000 candidates, 5.000 cặp, ≥ 30% hard negatives, 2 baseline Exact & Jaro-Winkler, blocking + Siamese/pair classifier + reranking, NDCG@5 ≥ 0.65, Recall@5 ≥ 0.80).
  - Môi trường chạy 100% nội bộ trong Docker (`http://crm-ai:8090`), chặn egress Internet (`LOCAL-01..03`).
- **Người review / Leader tích hợp / PR:**
  - Leader tích hợp: Thành viên 1 (nhánh `feat/crm-core-mf05`).
  - Trạng thái G0: Chờ rà soát cuối Tuần 1 (Chủ nhật `27/12/2026`).
