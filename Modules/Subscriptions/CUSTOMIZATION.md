# Khai báo custom Subscriptions

- Mã thay đổi / người phụ trách: SUB-G0-01 / Leader & Nhóm Subscriptions (5 TV)
- FR, MF, AC liên quan:
  - Cụm 1: SUB-FR-01, SUB-FR-02 | SUB-MF-01, SUB-MF-02 | SUB-AC-01, SUB-AC-02
  - Cụm 2: SUB-FR-03, SUB-FR-04, SUB-FR-05 | SUB-MF-03, SUB-MF-04, SUB-MF-05 | SUB-AC-03, SUB-AC-04, SUB-AC-05
  - AI: SUB-FR-06, SUB-FR-07 | SUB-MF-06, SUB-MF-07 | SUB-AC-06, SUB-AC-07
- Phần mềm tham khảo, phiên bản, URL, mục/trang và hành vi được dẫn chứng:
  - Odoo 18 Subscriptions: https://www.odoo.com/documentation/18.0/applications/sales/subscriptions.html
  - Odoo 18 Scheduled actions: https://www.odoo.com/documentation/18.0/applications/sales/subscriptions/scheduled_actions.html
  - Odoo 18 Upselling: https://www.odoo.com/documentation/18.0/applications/sales/subscriptions/upselling.html
  - Odoo 18 Renewals: https://www.odoo.com/documentation/18.0/applications/sales/subscriptions/renewals.html
  - D365 Customer Insights Churn: https://learn.microsoft.com/en-us/dynamics365/customer-insights/data/sample-guide-predict-subscription-churn
  - D365 Commerce Recommendations: https://learn.microsoft.com/en-us/dynamics365/commerce/personalized-recommendations
- Phần giữ nguyên từ nguồn / phần cần chủ nghiệp vụ xác nhận (Đã chốt G0 bởi Leader):
  - Grace window: 7 ngày sau hạn thanh toán (vẫn giữ quyền trong 7 ngày; quá 7 ngày chuyển Hết hạn và thu hồi quyền).
  - Proration giữa kỳ: tính theo số ngày thực tế còn lại `(Giá mới - Giá cũ) * (Ngày còn lại / Tổng ngày kỳ)`, làm tròn `decimal(15,2)` (`ROUND_HALF_UP`); ngày hồi tố tạo phiếu điều chỉnh riêng, không sửa hóa đơn đã chốt.
  - Tạm dừng vs Churn: tạm dừng tối đa 30 ngày/lần không thu phí và không tính churn; chỉ tính churn khi Hủy hoặc Hết hạn quá grace window; thanh toán trễ trong grace window rồi gia hạn không tính churn.
  - Consent usage: dùng cờ `usage_tracking_consent = true` mới đưa vào dữ liệu AI.
  - Eligibility: gói đích đang Hiệu lực, cùng tiền tệ, không có hóa đơn quá hạn chưa thanh toán.
- Phạm vi triển khai đợt này; phần chưa triển khai:
  - Đợt 1: Cụm 1 (SUB-MF-01, SUB-MF-02) + khung Migration + chuẩn bị G1 AI.
  - Đợt 2: Cụm 2 (SUB-MF-03..05) + huấn luyện & tích hợp SUB-AI-01/02.
  - Chưa triển khai: cổng thanh toán tự động bên ngoài (giữ trạng thái pending đối soát).
- Route, method, tên route, request/response và lỗi:
  - Prefix `/modules/subscriptions/*`, middleware `web`, `module.active:Subscriptions`, `auth`, `can:access Subscriptions`.
  - Trả 403 khi thiếu quyền/sai chủ sở hữu, 404 khi tắt module, 409 khi xung đột revision, 422 khi sai validation/idempotency.
- Vai trò, permission, phạm vi doanh nghiệp/bản ghi:
  - `access Subscriptions` + kiểm tra quyền cấp bản ghi tại server (Nhân viên hợp đồng, Khách hàng, Người duyệt/Kế toán).
- Bảng dữ liệu, khóa, trạng thái, unique/index, dữ liệu gốc thuộc module nào:
  - `sub_plans`, `sub_plan_versions`, `sub_subscriptions`, `sub_billing_periods` (unique `subscription_id, billing_period_key`), `sub_plan_changes`, `sub_audits`.
  - Khách hàng tham chiếu từ CRM/Sales; hóa đơn đối soát với Invoicing.
- Migration mới, chuyển đổi dữ liệu cũ, phục hồi và tương thích phiên bản:
  - Đặt trong `Modules/Subscriptions/Database/Migrations/`, tương thích MySQL/PostgreSQL/SQL Server (không dùng ENUM).
- Service, event/job, queue, timeout, retry, idempotency:
  - Queue bất đồng bộ với `afterCommit()`, idempotency key, lưu trạng thái lỗi để retry.
- Config/env mới, giá trị mặc định; không ghi secret:
  - `Modules/Subscriptions/Config/options.php` (`grace_days = 7`, `max_pause_days = 30`).
- Module/API nội bộ phụ thuộc; hợp đồng tích hợp:
  - CRM/Sales, Invoicing, AI (chạy nội bộ Docker, cấm gọi API ngoài).
- Kiểm tra ánh xạ từng AC, dữ liệu kiểm tra và kết quả:
  - Test matrix ánh xạ SUB-AC-01..07 + test 403, 409, 404, idempotency, 30 ca tích hợp/task AI.
- Cách triển khai, smoke test và khôi phục:
  - `php artisan migrate`, `modules:list`, `route:list --path=modules/subscriptions`, `queue:restart`.
- Nếu có AI:
  - SUB-AI-01 (Classification: Macro-F1 >= 0.75, ECE <= 0.10; baseline Logistic Regression & RFM) & SUB-AI-02 (Ranking: NDCG@5 >= 0.65, Recall@5 >= 0.80; baseline Rule threshold & Popularity). Chạy 100% nội bộ Docker, có manifest/checksum và kiểm tra chặn egress.
- Người review / Leader tích hợp / PR: Leader team (squash merge PR từ fork).

## Kết quả triển khai – Member 3: Backend Approval

### 1. Phạm vi thực hiện

- Mã nghiệp vụ liên quan: `SUB-FR-01`, `SUB-MF-01`, `SUB-AC-01`.
- Người phụ trách: Member 3 – Subscriptions Backend Approval.
- Mục tiêu: Hoàn thiện quy trình trình duyệt, phê duyệt và công bố theo từng phiên bản gói (`sub_plan_versions`); kiểm tra quyền duyệt phía server và bảo đảm toàn vẹn trạng thái/lịch sử.
- Các hành động đã triển khai: Submit, Approve, Reject, Revise, Publish và Retire.

### 2. Thành phần triển khai

| Thành phần | File |
|---|---|
| Controller | `PlanApprovalController.php` |
| Service | `PlanApprovalService.php` |
| Repository | `PlanApprovalRepository.php` |
| State Machine | `ApprovalStateMachine.php` |
| Trạng thái | `PlanVersionStatus.php` |
| Hành động | `ApprovalAction.php` |
| Model lịch sử | `SubPlanApproval.php` |
| Routes | `Routes/web.php` |

### 3. Trạng thái và quy tắc chuyển đổi

Trạng thái phiên bản được lưu bằng chuỗi và kiểm soát ở tầng ứng dụng bằng PHP Enum:

`draft → pending_approval → approved → published → retired`

Nhánh từ chối và chỉnh sửa:

`pending_approval → rejected → draft`

Không sử dụng `submitted` làm giá trị trạng thái trong database và không dùng database ENUM.

Các chuyển trạng thái không hợp lệ bị chặn, gồm Approve trực tiếp từ Draft, Publish khi chưa Approved, Retire phiên bản chưa Published và Revise khi phiên bản chưa Rejected.

### 4. Route và phân quyền

Các endpoint sử dụng prefix:

`/modules/subscriptions/plans/{plan}/versions/{version}/`

| Method | Action | Permission |
|---|---|---|
| POST | `submit` | `subscriptions.plans.manage` |
| POST | `approve` | `subscriptions.plans.approve` |
| POST | `reject` | `subscriptions.plans.approve` |
| POST | `revise` | `subscriptions.plans.manage` |
| POST | `publish` | `subscriptions.plans.approve` |
| POST | `retire` | `subscriptions.plans.approve` |

Các route được bảo vệ bởi middleware `web`, `module.active:Subscriptions`, `auth`, `can:access Subscriptions` và permission nghiệp vụ tương ứng.

Phân biệt hai lớp quyền:
- `access Subscriptions`: quyền truy cập phân hệ.
- `subscriptions.plans.manage` và `subscriptions.plans.approve`: quyền thực hiện nghiệp vụ.

Quyền được kiểm tra tại server; không sử dụng việc ẩn/hiện nút trên giao diện làm cơ chế bảo mật.

### 5. Dữ liệu và Migration

**Migration A – bảng lịch sử Approval**

File: `2026_12_24_193141_create_sub_plan_approvals_table.php`.

Tạo bảng `sub_plan_approvals`, lưu:
- `plan_version_id`: phiên bản gói liên quan.
- `action`: hành động được thực hiện.
- `from_status`, `to_status`: trạng thái trước và sau hành động.
- `actor_id`: người thực hiện.
- `idempotency_key`: khóa chống xử lý trùng, có unique constraint.
- `reason`: lý do hoặc ghi chú.
- `created_at`: thời điểm ghi lịch sử.

**Migration B – thông tin người duyệt trên phiên bản**

File: `2026_12_25_220315_add_approval_metadata_to_sub_plan_versions_table.php`.

Đề xuất bổ sung:
- `approved_by`: tài khoản thực hiện phê duyệt.
- `approved_at`: thời điểm phê duyệt.

Migration B được đưa vào PR để Leader review. Do cấu trúc `sub_plan_versions` thuộc phần Version Management của Member 2, đề nghị Member 2 và Leader quyết định giữ migration bổ sung riêng hay gộp hai trường vào migration tạo bảng phiên bản.

Cần xác nhận bảng tài khoản/kiểu khóa thực tế được dùng cho các khóa ngoại trước khi tích hợp migration vào schema chung.

### 6. Transaction và toàn vẹn dữ liệu

Service thực hiện:
- Dùng database transaction khi cập nhật trạng thái phiên bản và tạo lịch sử Approval.
- Khóa Plan và Version trong quá trình xử lý.
- Kiểm tra phiên bản thuộc đúng gói.
- Kiểm tra revision để phát hiện cập nhật cũ.
- Kiểm tra idempotency key để ngăn xử lý trùng.
- Ghi `approved_by`, `approved_at` khi Approve.
- Cập nhật `active_version_id` khi Publish.
- Rollback thay đổi trạng thái nếu ghi lịch sử thất bại.

Trước khi Submit, kiểm tra các trường bắt buộc gồm `price`, `currency`, `billing_cycle`, `effective_from`; nếu có `effective_to`, phải bảo đảm thời điểm kết thúc sau thời điểm bắt đầu.

Các lỗi nghiệp vụ được xử lý bằng mã phản hồi phù hợp, gồm 403 khi thiếu quyền, 404 khi không tìm thấy hoặc sai quan hệ tài nguyên, 409 khi xung đột trạng thái/revision/idempotency và 422 khi validation không hợp lệ.

### 7. Kết quả tự kiểm thử Member 3

| Bộ kiểm thử | Kết quả |
|---|---:|
| Approval State Machine | 11/11 PASS |
| Approval Service + Repository | 15/15 PASS |
| HTTP Authorization | 43/43 PASS |
| Approval routes | 6/6 route được xác nhận |
| Example routes | 8/8 route được xác nhận |

Các tình huống đã kiểm tra:
- Submit hợp lệ và Submit thiếu giá.
- Người chỉ có `access Subscriptions` nhưng không có quyền Approve bị từ chối HTTP 403; dữ liệu và lịch sử không thay đổi.
- Người có quyền Approve thực hiện thành công; lưu đúng người duyệt, thời điểm duyệt và lịch sử.
- Publish hợp lệ; Publish trước Approve bị chặn HTTP 409.
- Idempotency, xung đột revision và phiên bản không thuộc đúng Plan.
- Rollback khi không tạo được bản ghi lịch sử.
- Submit hợp lệ chuyển Draft sang Pending Approval; Submit thiếu giá trả HTTP 422 và không thay đổi dữ liệu.

Các bộ test Approval sử dụng SQLite in-memory và Laravel HTTP Kernel. Kết quả này chưa thay thế kiểm thử tích hợp MySQL hoặc end-to-end trên hệ thống chung.

### 8. Kiểm tra Training và giới hạn tích hợp

Training verifier đã ghi nhận PASS cho 24/24 module mẫu, bao gồm Subscriptions, đối với các nhóm kiểm tra domain, version, queue, ACL và routes.

Tuy nhiên, toàn bộ Training verifier chưa hoàn tất. Assertion cuối kiểm tra trang `/modules/ai` trả HTTP 200 nhưng nhận HTTP 500. Log xác định nguyên nhân là database thiếu bảng `erp_core.ai_collections`, phát sinh trong `Modules/AI/Http/Controllers/CollectionController.php`. Đây là vấn đề schema của phân hệ AI, không thuộc phạm vi Member 3.

Các nội dung cần phối hợp:
- Migration B cần Member 2/Leader rà soát và thống nhất với schema Version Management.
- Điều kiện gói/phiên bản hết hiệu lực không nhận đăng ký mới cần được kiểm thử tích hợp với luồng đăng ký.
- Chưa thực hiện kiểm thử end-to-end trên hệ thống đã tích hợp tất cả nhánh.

### 9. Trạng thái bàn giao Member 3

Member 3 đã hoàn thành phần lõi Approval Workflow và các bộ tự kiểm thử thuộc phạm vi phụ trách.

Migration A là migration lịch sử Approval do Member 3 phụ trách. Migration B được đưa vào PR để Leader review và phối hợp Member 2 xác định cách tích hợp vào schema `sub_plan_versions`.

Code, migration và kết quả kiểm thử được đưa lên fork để mở PR về repo gốc. Leader thực hiện review, thống nhất các phần phụ thuộc và quyết định tích hợp vào nhánh chung.
