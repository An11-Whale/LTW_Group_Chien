# Thiết kế Wireframe & Đối chiếu Dữ liệu Tuần 1 (G0) — CRM-MF-01, CRM-MF-02 & CRM-MF-06 (AI-01)

- **Phạm vi:** Thành viên 2 (Dev 1) — Nhánh `feat/crm-leads-mf01-mf02`
- **Truy vết yêu cầu:** `CRM-FR-01`, `CRM-FR-02`, `CRM-FR-06`, `CRM-RQ-CORE-01`, `CRM-RQ-CORE-02`, `CRM-AC-01`, `CRM-AC-02`, `CRM-AI-01`
- **Thời điểm chốt:** Tuần 1 (Gate G0: 21/12/2026 – 27/12/2026)

---

## 1. Sơ đồ Route khung & FormRequest Whitelist

Tất cả route được khai báo tách riêng tại `Modules/CRM/Routes/leads.php` (được `require` từ `Modules/CRM/Routes/web.php` để tránh xung đột merge với TV1 và TV3) và bọc middleware `['auth', 'can:access CRM']`.

| Luồng | Method & URI | Tên route | FormRequest Whitelist | Ghi chú kiểm soát G0 |
| --- | --- | --- | --- | --- |
| `CRM-MF-01` | `GET /modules/crm/leads` | `modules.crm.leads.index` | — | Lọc `Lead::visibleTo($user)` |
| `CRM-MF-01` | `POST /modules/crm/leads` | `modules.crm.leads.store` | `StoreLeadRequest` | Bắt buộc `idempotency_key` (UUID); chặn gán `status`/`version` từ client |
| `CRM-MF-01` | `POST /modules/crm/leads/import` | `modules.crm.leads.import` | `ImportLeadsRequest` | Trả danh sách dòng lỗi (`row`, `errors`), không tạo dữ liệu rác |
| `CRM-MF-02` | `GET /modules/crm/leads/{lead}` | `modules.crm.leads.show` | — | Kiểm tra quyền đọc theo `owner_id` / `team_code` (anti-IDOR) |
| `CRM-MF-02` | `POST /modules/crm/leads/{lead}/qualify` | `modules.crm.leads.qualify` | `QualifyLeadRequest` | Bắt buộc `version` + `disqualification_reason` khi loại; AI score không tự qualify |
| `CRM-MF-02` | `POST /modules/crm/leads/{lead}/convert` | `modules.crm.leads.convert` | `ConvertLeadRequest` | Bắt buộc `idempotency_key` + `version`; hỗ trợ khách cũ (`existing`) hoặc mới (`new`) |
| `CRM-MF-06` | `POST /modules/crm/leads/{lead}/ai-score` | `modules.crm.ai.score` | `RequestAiScoreRequest` | Gắn `subject_version` và `idempotency_key` |
| `CRM-MF-06` | `POST /modules/crm/ai-predictions/{prediction}/decide` | `modules.crm.ai.decide` | `DecideAiPredictionRequest` | Bắt buộc `decision` (`accepted`/`rejected`) và `decision_reason` |

---

## 2. Wireframe Màn hình

### 2.1. Màn hình `CRM-MF-01` — Tiếp nhận & Quản lý Lead (`leads/index.blade.php`)
- **Khối 1 — Tổng quan:** 4 thẻ chỉ số (`Tổng Lead`, `Mới tiếp nhận`, `Nghi trùng cần review`, `Qualified`).
- **Khối 2 — Form tiếp nhận đơn & Import CSV:**
  - Tiếp nhận đơn: nhập `name`, `company_name`, `email`/`phone` (`required_without`), `source`, `consent_status`, `team_code`, `first_contact_due_at`, `need_summary`, kèm `idempotency_key` ẩn.
  - Import CSV: chọn `source`, `team_code`, tải file `.csv/.txt` (tối đa 2MB) để kiểm tra từng dòng trước khi lưu.
- **Khối 3 — Danh sách Lead:** hiển thị `lead_code`, thông tin liên hệ, `source` + `consent_status`, `status`, `duplicate_review_status` (`clear` / `needs_review` / `reviewed`), `team_code` + `first_contact_due_at`, liên kết sang chi tiết `MF-02`.

### 2.2. Màn hình `CRM-MF-02` & `CRM-MF-06` — Chi tiết, Chuyển đổi & AI Scoring (`leads/show.blade.php`)
- **Header:** `name`, `lead_code`, `source`, `version`, badge `status`, `duplicate_review_status`, `completeness_score`.
- **Cảnh báo `CRM-RQ-CORE-02`:** liệt kê các trường bắt buộc còn thiếu (`missingQualificationFields()`), khẳng định điểm AI cao không tự động chuyển sang `qualified`.
- **Cột trái (MF-02):**
  1. **Đánh giá Lead (`qualify`):** chọn `qualified` hoặc `disqualified` (bắt buộc `disqualification_reason`).
  2. **Chuyển đổi Cơ hội (`convert`):** chọn `customer_mode` (`new` hoặc `existing` + `existing_customer_id`), `opportunity_title`, `expected_value`, `expected_close_date`, gửi kèm `idempotency_key` + `version`.
- **Cột phải (MF-06 / CRM-AI-01):**
  - Nút kích hoạt `Chấm xác suất chuyển đổi (AI-01)` gửi `idempotency_key` + `subject_version`.
  - Khung hiển thị `P(won)`, `confidence`, `cutoff_at`, `top_factors`, trạng thái `abstained` / `expired`.
  - Form lưu quyết định con người (`accepted` / `rejected` + `decision_reason`).
  - Khối xem trước JSON `toAi01Snapshot()` để đối chiếu trực tiếp với TV1 và TV4.

---

## 3. Đối chiếu Cột ERD (TV1) & Input Snapshot (TV4)

### 3.1. Đối chiếu bảng `crm_leads` (TV1) ↔ `Modules\CRM\Models\Lead`
| Cột `crm_leads` (TV1) | Kiểu dữ liệu | Thuộc tính / Xử lý tại `Lead.php` |
| --- | --- | --- |
| `lead_code`, `idempotency_key` | `string(50/100)` unique | `$fillable`; sinh tự động / từ UUID form |
| `source`, `source_external_id` | `string(80/120)` | `$fillable`; whitelist `Lead::SOURCES` |
| `name`, `company_name`, `address` | `string(200)` / `text` | `$fillable` |
| `email`, `normalized_email` | `string(255)` | `$fillable`; chuẩn hóa qua `Lead::normalizeEmail()` |
| `phone`, `normalized_phone` | `string(50/32)` | `$fillable`; chuẩn hóa qua `Lead::normalizePhone()` |
| `industry`, `need_type`, `need_summary` | `string(100)` / `text` | `$fillable` |
| `completeness_score` | `decimal(5,2)` | Tính bởi `Lead::computeCompletenessScore()` (không mass-assign) |
| `consent_status` | `string(30)` | `$fillable`; whitelist `Lead::CONSENT_STATUSES` |
| `status`, `duplicate_review_status` | `string(30)` | Chỉ cập nhật qua domain flow (không mass-assign) |
| `disqualification_reason` | `text` | Bắt buộc khi `decision = disqualified` |
| `owner_id`, `team_code`, `first_contact_due_at` | `foreignId` / `string(64)` / `timestamp` | `$fillable`; ACL lọc qua `scopeVisibleTo()` |
| `converted_customer_id`, `converted_at`, `version` | `foreignId` / `timestamp` / `unsignedInt` | Cập nhật qua optimistic locking khi convert |

### 3.2. Đối chiếu Input Snapshot `CRM-AI-01` (TV4) ↔ `Lead::toAi01Snapshot()`
Khớp 100% schema `lead` trong `Modules/CRM/docs/api_contract.md` mục 2.1:
- `lead_code`, `source`, `industry`, `need_type`, `need_summary`, `completeness_score`, `consent_status`
- `activity_count_before_cutoff` (truyền từ query hoạt động trước `cutoff_at`)
- `days_since_created` (tính từ `created_at` đến mốc hiện tại / `cutoff_at`)
- `same_customer_prior_opps` (truyền từ đếm cơ hội trước đó của cùng khách)
- **Cam kết chống leakage:** không đưa `status`, `converted_at`, `outcome_reason` hoặc trạng thái thắng/thua tương lai vào snapshot.
