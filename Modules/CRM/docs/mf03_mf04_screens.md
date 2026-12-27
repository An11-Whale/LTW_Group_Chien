# Thiết kế Màn hình, State Machine & Đối chiếu Schema — CRM-MF-03 & CRM-MF-04 (Tuần 1 / G0)

- **Phụ trách:** Thành viên 3 (Dev 2 — Pipeline Cơ hội, Hoạt động Chăm sóc, Dashboard & Bảo mật)
- **Nhánh Git:** `feat/crm-pipeline-activities-mf03-mf04`
- **Truy vết yêu cầu:**
  - `CRM-MF-03`: `CRM-FR-03`, `CRM-RQ-CORE-03`, `CRM-AC-03`
  - `CRM-MF-04`: `CRM-FR-04`, `CRM-RQ-CORE-04`, `CRM-AC-04`

---

## 1. Mô tả Màn hình `CRM-MF-03` — Pipeline Cơ hội (Kanban & Bảng)

- **URL / Route:** `GET /modules/crm/opportunities` (`modules.crm.opportunities.index`), hỗ trợ `?view=kanban` (mặc định) và `?view=table`.
- **Middleware:** `web`, `module.active:CRM`, `auth`, `can:access CRM` + Row-level Policy theo `owner_id` / `team_code`.
- **Thành phần giao diện:**
  1. **Cảnh báo nghiệp vụ:** Khẳng định rõ giá trị Pipeline dự kiến **KHÔNG phải doanh thu đã ghi sổ** (`CRM-FR-03`).
  2. **3 thẻ KPI:** Số cơ hội đang mở, Tổng giá trị Pipeline dự kiến (`VND`), Tổng giá trị cơ hội Thắng (chờ bàn giao Sales `MF-05`).
  3. **Chế độ Kanban (5 cột):** `Khảo sát (discovery)` → `Đề xuất (proposal)` → `Đàm phán (negotiation)` → `Thắng (won)` / `Thua (lost)`. Mỗi thẻ hiển thị `opportunity_code`, `title`, `expected_value`, `probability%`, `expected_close_date`, `owner`, huy hiệu phiên bản `v{version}` và số lần mở lại (`reopened_count`).
  4. **Chế độ Bảng:** Hiển thị dạng danh sách đầy đủ cột để lọc/so sánh nhanh trên màn hình nhỏ.
- **Tương tác & API khung:**
  - **Chuyển giai đoạn (`PATCH /modules/crm/opportunities/{opportunity}/stage`):**
    - Bắt buộc gửi `version` để kiểm tra optimistic locking → trả **`409 Conflict`** nếu 2 người sửa đồng thời.
    - Chuyển sang `won` hoặc `lost` bắt buộc nhập `evidence_reason` (`422` nếu thiếu).
    - Ghi nhận append-only vào `crm_opportunity_stage_logs` (`from_stage`, `to_stage`, `from_version`, `to_version`, `expected_value_snapshot`, `evidence_reason`, `changed_by`, `changed_at`).
  - **Mở lại cơ hội (`POST /modules/crm/opportunities/{opportunity}/reopen`):**
    - Chỉ áp dụng cho cơ hội đang ở `won`/`lost`, bắt buộc gửi `version`, `target_stage` (thuộc nhóm mở) và `reason`.
    - Giữ nguyên kết quả cũ trong lịch sử `crm_opportunity_stage_logs`, tăng `reopened_count` và `version`.

---

## 2. Mô tả Màn hình `CRM-MF-04` — Lịch hoạt động chăm sóc

- **URL / Route:** `GET /modules/crm/activities` (`modules.crm.activities.index`), hỗ trợ lọc `?type=...&status=...`.
- **Middleware:** `web`, `module.active:CRM`, `auth`, `can:access CRM` + lọc quyền theo `team_code` (chặn tuyệt đối người ngoài đội đọc hoạt động hoặc ghi chú `is_private = true`).
- **Thành phần giao diện:**
  1. **Banner quy tắc `CRM-AC-04`:** Nhấn mạnh hoạt động quá giờ nhắc vẫn giữ trạng thái `scheduled` (kèm nhãn `Quá hạn nhắc`) và **không bao giờ tự động chuyển sang `completed`**.
  2. **3 thẻ thống kê:** Đang dự kiến, Quá hạn nhắc (chưa ghi kết quả), Đã hoàn thành.
  3. **Thanh lọc:** Lọc theo loại (`call`, `meeting`, `reminder`, `email`, `task`) và trạng thái (`scheduled`, `completed`, `cancelled`).
  4. **Bảng lịch chăm sóc:** Hiển thị loại, tiêu đề & cơ hội liên kết, `due_at` + `timezone` (mặc định `Asia/Ho_Chi_Minh`), phụ trách & dấu hiệu chuyển giao (`delegated_from_id`), nhãn riêng tư (`is_private`), trạng thái, `outcome` và `version`.
- **Tương tác & API khung:**
  - **Tạo hoạt động (`POST /modules/crm/activities`):** Kiểm tra xung đột lịch của `assignee_id`; tự sinh `reminder_key` (unique) để chống tạo task/nhắc việc lặp khi cron/scheduler chạy lại.
  - **Hoàn thành (`POST /modules/crm/activities/{activity}/complete`):** Bắt buộc `version` + `outcome` do con người nhập; từ chối mọi trigger tự động (`AUTO_COMPLETE_FORBIDDEN`).
  - **Chuyển giao (`POST /modules/crm/activities/{activity}/delegate`):** Bắt buộc `version`, `assignee_id` mới cùng phạm vi và `delegation_reason`.

---

## 3. State Machine (Không dùng ENUM MySQL)

Mọi trạng thái được lưu dưới dạng chuỗi `VARCHAR` chuẩn hóa để đảm bảo khả chuyển giữa MySQL, PostgreSQL và SQL Server.

### 3.1. `OpportunityStageMachine` (`Modules/CRM/Domain/OpportunityStageMachine.php`)

| Giai đoạn hiện tại | Giai đoạn cho phép chuyển trực tiếp | Ghi chú |
| :--- | :--- | :--- |
| `discovery` | `proposal`, `negotiation`, `lost` | Chuyển `lost` bắt buộc `evidence_reason` |
| `proposal` | `discovery`, `negotiation`, `won`, `lost` | Chuyển `won`/`lost` bắt buộc `evidence_reason` |
| `negotiation` | `proposal`, `won`, `lost` | Chuyển `won`/`lost` bắt buộc `evidence_reason` |
| `won` | *(không chuyển trực tiếp)* | Phải gọi `reopen` kèm `reason` về `discovery`/`proposal`/`negotiation` |
| `lost` | *(không chuyển trực tiếp)* | Phải gọi `reopen` kèm `reason` về `discovery`/`proposal`/`negotiation` |

### 3.2. `ActivityStatusMachine` (`Modules/CRM/Domain/ActivityStatusMachine.php`)

| Trạng thái hiện tại | Chuyển hợp lệ | Quy tắc bắt buộc |
| :--- | :--- | :--- |
| `scheduled` | `completed`, `cancelled` | `completed`: bắt buộc `outcome`, cấm tự động hoàn thành (`CRM-AC-04`). `cancelled`: bắt buộc lý do. |
| `completed` | *(kết thúc)* | Không chuyển trạng thái nữa |
| `cancelled` | *(kết thúc)* | Không chuyển trạng thái nữa |

---

## 4. Bảng đối chiếu Schema với TV1 & TV2 (Kiểm tra Chủ nhật)

Đối chiếu với migration `2026_12_22_010000_create_crm_core_tables.php` trên nhánh `origin/feat/crm-core-mf05` của TV1:

| Cột cần kiểm tra | Bảng trong migration TV1 | Trạng thái khớp | Ghi chú chốt ngày Chủ nhật |
| :--- | :--- | :---: | :--- |
| `version` | `crm_opportunities.version`, `crm_activities.version` (`unsignedInteger`, default `1`) | Khớp | Dùng cho optimistic locking (`409 Conflict`) ở cả MF-03 và MF-04 |
| `expected_close_date` | `crm_opportunities.expected_close_date` (`date`, nullable) | Khớp | Đã map cast `date` trong `Opportunity` |
| `timezone` | `crm_activities.timezone` (`string(64)`, default `Asia/Ho_Chi_Minh`) | Khớp | Đã map trong `Activity` & validate `timezone:all` |
| `lost_reason` | `crm_opportunities.outcome_reason` (`text`, nullable) + `crm_opportunity_stage_logs.evidence_reason` | **Cần xác nhận tên cột** | TV1 đặt tên `outcome_reason` (dùng chung căn cứ Thắng/Thua). Đề xuất thống nhất Chủ nhật: giữ `outcome_reason` để tránh sửa migration đã khóa hoặc bổ sung `lost_reason_code` nếu G0 chốt danh mục lý do thua chuẩn hóa. |
| `reminder_key` | `crm_activities.reminder_key` (`string(100)`, unique) | Khớp | Dùng `ActivityStatusMachine::buildReminderKey()` chống lặp cron |
| `is_private` | `crm_activities.is_private` (`boolean`, default `false`) | Khớp | Dùng để kiểm thử bảo mật chặn đọc ngoài team ở Tuần 4 |
