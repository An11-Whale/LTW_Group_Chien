# Hợp đồng API & Dữ liệu JSON — Phân hệ CRM (Khóa Tuần 1 / Gate G0)

- **Phiên bản contract:** `1.0` (chốt khung giao tiếp song song giữa TV1, TV2, TV3, TV4, TV5)
- **Phạm vi:** 5 luồng nghiệp vụ (`CRM-MF-01..05`) + 2 dịch vụ AI nội bộ (`CRM-AI-01` / `CRM-AI-02`)
- **Middleware bắt buộc trên mọi endpoint Laravel CRM:** `web`, `module.active:CRM`, `auth`, `can:access CRM` + Row-level Policy theo `owner_id` / `team_code`.
- **Mã lỗi chuẩn toàn phân hệ:**
  - `403 Forbidden`: có quyền `access CRM` nhưng ngoài phạm vi `owner_id` / `team_code` hoặc không đủ vai trò duyệt.
  - `404 Not Found`: bản ghi không tồn tại, thuộc đơn vị khác (chống IDOR) hoặc phân hệ CRM đang bị tắt.
  - `409 Conflict`: xung đột phiên bản (`version` cũ khi cập nhật đồng thời), trùng `idempotency_key` với payload khác, hoặc hai người cùng chấp nhận 1 đề nghị AI.
  - `422 Unprocessable Entity`: thiếu trường bắt buộc, vi phạm điều kiện chuyển giai đoạn, hoặc dòng dữ liệu import sai.

---

## 1. Hợp đồng Endpoint Nghiệp vụ (Laravel `Modules/CRM`)

| Luồng | Method & URI | Tên route | Người phụ trách | Ghi chú ràng buộc bắt buộc |
| :--- | :--- | :--- | :---: | :--- |
| `CRM-MF-01` | `GET /modules/crm/leads` | `modules.crm.leads.index` | TV2 | Lọc theo quyền `owner_id` / `team_code` |
| `CRM-MF-01` | `POST /modules/crm/leads` | `modules.crm.leads.store` | TV2 | Bắt buộc `idempotency_key`; phát hiện email chung → `duplicate_review_status = needs_review` |
| `CRM-MF-01` | `POST /modules/crm/leads/import` | `modules.crm.leads.import` | TV2 | Trả danh sách dòng lỗi (`row`, `errors`) không tạo bản ghi rác |
| `CRM-MF-02` | `POST /modules/crm/leads/{lead}/qualify` | `modules.crm.leads.qualify` | TV2 | Kiểm tra đủ trường G0; lưu `disqualification_reason` nếu loại |
| `CRM-MF-02` | `POST /modules/crm/leads/{lead}/convert` | `modules.crm.leads.convert` | TV2 | Bắt buộc `idempotency_key` + `version`; liên kết `customer_id` có sẵn hoặc tạo mới; chống convert lặp |
| `CRM-MF-03` | `GET /modules/crm/opportunities` | `modules.crm.opportunities.index` | TV3 | Pipeline theo giai đoạn & tổng giá trị dự kiến (không phải doanh thu ghi sổ) |
| `CRM-MF-03` | `PATCH /modules/crm/opportunities/{opportunity}/stage` | `modules.crm.opportunities.stage` | TV3 | Bắt buộc gửi `version` (optimistic locking → `409` nếu lệch) và `evidence_reason` khi `won`/`lost` |
| `CRM-MF-03` | `POST /modules/crm/opportunities/{opportunity}/reopen` | `modules.crm.opportunities.reopen` | TV3 | Giữ lịch sử kết quả cũ trong `crm_opportunity_stage_logs`, tăng `reopened_count` |
| `CRM-MF-04` | `GET /modules/crm/activities` | `modules.crm.activities.index` | TV3 | Ẩn hoạt động `is_private = true` với người ngoài team |
| `CRM-MF-04` | `POST /modules/crm/activities` | `modules.crm.activities.store` | TV3 | Kiểm tra xung đột lịch của `assignee_id`; `reminder_key` chống tạo lặp |
| `CRM-MF-04` | `POST /modules/crm/activities/{activity}/complete` | `modules.crm.activities.complete` | TV3 | Bắt buộc `outcome`; không tự động hoàn thành khi quá giờ nhắc |
| `CRM-MF-04` | `POST /modules/crm/activities/{activity}/delegate` | `modules.crm.activities.delegate` | TV3 | Bắt buộc `delegation_reason` và `assignee_id` mới cùng phạm vi |
| `CRM-MF-05` | `POST /modules/crm/opportunities/{opportunity}/handoff-sales` | `modules.crm.opportunities.handoff` | TV1 | Bắt buộc `idempotency_key`; Sales tắt/lỗi giữ `status = pending` |
| `CRM-MF-05` | `POST /modules/crm/customers/merge-proposals` | `modules.crm.merges.store` | TV1 | Tạo bản `preview`, tính `has_conflicting_transactions` |
| `CRM-MF-05` | `POST /modules/crm/customers/merge-proposals/{proposal}/approve` | `modules.crm.merges.approve` | TV1 | Kiểm tra quyền duyệt + `target_version_snapshot` & `duplicate_version_snapshot`; giữ đủ tham chiếu |
| `CRM-MF-06` | `POST /modules/crm/leads/{lead}/ai-score` | `modules.crm.ai.score` | TV2 + TV4 | Tạo `crm_ai_predictions` (`requested` → `queued`), trả `prediction_id` |
| `CRM-MF-06/07` | `GET /modules/crm/ai-predictions/{prediction}` | `modules.crm.ai.show` | TV1 + TV4/5 | Polling trạng thái theo ACL; kiểm tra stale `subject_version` → `expired` |
| `CRM-MF-06/07` | `POST /modules/crm/ai-predictions/{prediction}/decide` | `modules.crm.ai.decide` | TV2/TV1 | `decision: accepted|rejected`, bắt buộc `decision_reason`, chống chấp nhận đồng thời (`409`) |
| `CRM-MF-07` | `POST /modules/crm/customers/{customer}/ai-duplicates` | `modules.crm.ai.duplicates` | TV1 + TV5 | Chỉ tìm ứng viên trong phạm vi quyền đọc của requester |

---

## 2. Hợp đồng Dịch vụ AI Nội bộ (`CRM_AI_SERVICE_URL = http://crm-ai:8090`)

> **Ràng buộc `LOCAL-01..03`:** Service AI chạy hoàn toàn trong mạng nội bộ Docker (`deny-egress` ra Internet), Laravel chỉ gọi đúng host/port trong allowlist cấu hình (`crm_options.ai_service_url`).

### 2.1. `CRM-AI-01` — Chấm xác suất chuyển đổi Lead (`POST /internal/v1/crm/lead-score`)

**Request JSON (từ Laravel Queue Worker sang AI Service):**
```json
{
  "request_id": "pred_01JCRM001",
  "schema_version": "1.0",
  "cutoff_at": "2026-12-22T10:00:00Z",
  "lead": {
    "lead_code": "LD-2026-0001",
    "source": "web_form",
    "industry": "manufacturing",
    "need_type": "erp_upgrade",
    "need_summary": "Can quan ly 30 nhan vien kinh doanh va theo doi bao gia",
    "completeness_score": 0.85,
    "consent_status": "opt_in",
    "activity_count_before_cutoff": 3,
    "days_since_created": 5,
    "same_customer_prior_opps": 0
  }
}
```

**Response JSON (từ AI Service trả về Laravel):**
```json
{
  "request_id": "pred_01JCRM001",
  "status": "proposed",
  "model_version": "crm-ai-01-v1.0.0",
  "checkpoint_sha256": "e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855",
  "schema_version": "1.0",
  "cutoff_at": "2026-12-22T10:00:00Z",
  "p_won": 0.7245,
  "confidence": 0.8100,
  "abstain_reason": null,
  "missing_fields_warning": [],
  "top_factors": [
    { "feature": "completeness_score", "direction": "positive", "weight": 0.24 },
    { "feature": "activity_count_before_cutoff", "direction": "positive", "weight": 0.19 },
    { "feature": "source=web_form", "direction": "positive", "weight": 0.11 }
  ]
}
```
*Nếu thiếu dữ kiện hoặc độ chắc chắn dưới ngưỡng đã khóa:* trả `"status": "abstained"`, `"p_won": null`, `"abstain_reason": "..."`.

---

### 2.2. `CRM-AI-02` — Phát hiện Lead/Khách trùng (`POST /internal/v1/crm/duplicate-detect`)

**Request JSON (chỉ gồm các candidate trong phạm vi quyền đọc đã lọc bởi Laravel):**
```json
{
  "request_id": "pred_01JCRM002",
  "schema_version": "1.0",
  "cutoff_at": "2026-12-22T10:00:00Z",
  "top_k": 5,
  "query_record": {
    "record_id": 105,
    "name": "Nguyen Van Minh",
    "company_name": "Cong ty TNHH ABC",
    "normalized_email": "minh.nv@abc.vn",
    "normalized_phone": "0901234567",
    "address": "123 Le Loi, Q1, TP HCM"
  },
  "candidates": [
    {
      "record_id": 42,
      "name": "Nguyễn Văn Minh",
      "company_name": "Công ty TNHH ABC (Chi nhánh HCM)",
      "normalized_email": "minh.nv@abc.vn",
      "normalized_phone": "0909888777",
      "address": "123 Đường Lê Lợi, Quận 1, HCM"
    }
  ]
}
```

**Response JSON (từ AI Service trả về Laravel):**
```json
{
  "request_id": "pred_01JCRM002",
  "status": "proposed",
  "model_version": "crm-ai-02-v1.0.0",
  "checkpoint_sha256": "8d969eef6ecad3c29a3a629280e686cf0c3f5d5a86aff3ca12020c923adc6c92",
  "schema_version": "1.0",
  "cutoff_at": "2026-12-22T10:00:00Z",
  "confidence": 0.8850,
  "abstain_reason": null,
  "matches": [
    {
      "candidate_record_id": 42,
      "score": 0.9120,
      "matched_fields": ["name_accent_insensitive", "normalized_email", "address_similar"],
      "differences": [
        { "field": "normalized_phone", "query_value": "0901234567", "candidate_value": "0909888777" },
        { "field": "company_name", "query_value": "Cong ty TNHH ABC", "candidate_value": "Công ty TNHH ABC (Chi nhánh HCM)" }
      ]
    }
  ]
}
```
*Nếu không có ứng viên đạt ngưỡng hoặc bằng chứng mơ hồ (ví dụ chỉ trùng tên công ty):* trả `"status": "abstained"` hoặc `"matches": []` kèm `"abstain_reason"`.
