# Schema Mapping — CRM-AI-01 (Gate G0)

Nguồn đối chiếu:
- DB Migration: `Modules/CRM/Database/Migrations/2026_12_22_010000_create_crm_core_tables.php`
- Form Request: `Modules/CRM/Http/Requests/StoreLeadRequest.php`
- Contract: `Modules/CRM/Examples/ai_contract.json`

| Feature / Tín hiệu dự kiến | Cột ERD (`crm_*`) | Field Form (`StoreLeadRequest`) | Có tại `<= cutoff_at`? | PII? | Trạng thái | Ghi chú / Fallback |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `lead_source` | `crm_leads.source` | `source` | Có | Không | `OK` | Dùng cho baseline & slice đổi nguồn chiến dịch |
| `source_external_id` | `crm_leads.source_external_id` | `source_external_id` | Có | Không | `OK` | Dùng group/dedup, không đưa trực tiếp làm feature thô |
| `company_name` | `crm_leads.company_name` | `company_name` | Có | Thấp | `OK` | Nullable; đối chiếu `crm_customers.company_name` |
| `industry` | `crm_leads.industry` | `industry` | Có | Không | `OK` | Nullable; fallback `missing_at_cutoff` |
| `need_type` | `crm_leads.need_type` | `need_type` | Có | Không | `OK` | Nullable; phân loại nhu cầu |
| `need_summary` | `crm_leads.need_summary` | `need_summary` | Có | Có (nếu gõ SĐT/email) | `OK` | Mask PII trước khi lưu log/train; lọc `<= cutoff_at` |
| `completeness_score` | `crm_leads.completeness_score` | *(không nhập trực tiếp)* | Có | Không | `OK` | Tính lại snapshot tại `cutoff_at` |
| `consent_status` | `crm_leads.consent_status` | `consent_status` | Có | Không | `OK` | Kiểm tra đồng bộ `consent_updated_at` |
| `team_code` | `crm_leads.team_code` | `team_code` | Có | Không | `OK` | Phục vụ group/slice theo team |
| `owner_id` | `crm_leads.owner_id` | `owner_id` | Có | Không | `OK` | Nullable; có thể đổi theo thời gian |
| `first_contact_due_at` | `crm_leads.first_contact_due_at` | `first_contact_due_at` | Có | Không | `OK` | Tính delta thời gian so với `cutoff_at` |
| `email`, `phone`, `address`, `name` | `crm_leads.*` / `crm_customers.*` | `email`, `phone`, `address`, `name` | Có | Có (PII) | `DROP_LEAKAGE` | Loại khỏi feature AI; không commit PII |
| `status`, `converted_at`, `converted_customer_id` | `crm_leads.*` | *(không có)* | Dễ rò rỉ | Không | `DROP_LEAKAGE` | Chỉ dùng gán nhãn khi đủ `horizon` |
| `opportunity.stage`, `probability`, `closed_at` | `crm_opportunities.*` | *(không có)* | Dễ rò rỉ | Không | `DROP_LEAKAGE` | Trạng thái tương lai/sau chuyển đổi → cấm làm feature |
| `activity_count_cutoff`, `last_activity_delta` | `crm_activities` | *(không có)* | Cần xác nhận mốc | Không | `NEED_MIGRATION` | Cần chốt cột/index lọc sự kiện `<= cutoff_at` |
| `cutoff_at`, `input_snapshot`, `input_hash`, `confidence`, `abstain_reason` | `crm_ai_predictions.*` | *(không có)* | Snapshot suy luận | Không | `OK` | Đã có bảng lưu vết, `checkpoint_sha256`, `expired_reason` |

## Điểm cần TV1 & TV2 chốt
1. Quy tắc ánh xạ nhãn `won/lost` từ `crm_leads.status` / `crm_opportunities.stage` và độ dài `horizon`.
2. Mốc thời gian chuẩn trên `crm_activities` để lọc `<= cutoff_at`.
3. Xác nhận đọc file UTF-8 thống nhất trên terminal Windows/Docker (đã kiểm tra `StoreLeadRequest.php` và `ai_contract.json` là UTF-8 chuẩn).
