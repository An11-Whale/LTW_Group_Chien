# CUSTOMIZATION — SUB-PLAN / Member 1

## 1. Thông tin phân công

- Module: Subscriptions.
- Công việc: SUB-PLAN — Plan API & Schema Design.
- Người phụ trách: Member 1.
- Phạm vi: định danh Plan, database migration, validation, Plan Model, Plan Service và API cơ bản.
- Tài liệu thiết kế: `Modules/Subscriptions/PLAN_DESIGN.md`.

## 2. Truy vết yêu cầu

- `SUB-FR-01`
- `SUB-MF-01`
- `SUB-AC-01`

## 3. Database Schema

Bảng chính: `sub_plans`.

Các trường:
- `id`: khóa chính.
- `code`: mã Plan, duy nhất.
- `name`: tên gói dịch vụ.
- `description`: mô tả.
- `status`: trạng thái Plan.
- `active_version_id`: ID phiên bản đang hiệu lực hoặc công bố.
- `revision`: số lần chỉnh sửa, mặc định là 1.
- `created_by`: ID người tạo.
- `created_at`, `updated_at`: thời gian tạo và cập nhật.

Các trạng thái được quản lý bằng PHP Enum `PlanStatus`:
- `draft`
- `pending_approval`
- `approved`
- `published`
- `retired`
- `rejected`

Database lưu trạng thái bằng `VARCHAR(30)`, không sử dụng DB ENUM.

Các ràng buộc và index:
- Unique: `sub_plans_code_unique`.
- Index: `sub_plans_status_idx`.
- Index: `sub_plans_active_ver_idx`.
- Index: `sub_plans_created_by_idx`.

## 4. API Contract

Các endpoint do Member 1 phụ trách:

| Method | Endpoint | Chức năng |
|---|---|---|
| POST | `/api/plans` | Tạo Plan mới |
| GET | `/api/plans` | Lấy danh sách Plan |
| GET | `/api/plans/{id}` | Lấy chi tiết Plan |

Các API được bảo vệ bằng:
- Middleware `auth:sanctum`.
- Middleware `module.active:Subscriptions`.
- Quyền `subscriptions.plans.manage` cho thao tác tạo.
- Quyền `subscriptions.plans.view` cho thao tác xem.

## 5. Quy tắc xử lý

Khi tạo Plan:
- `code` được trim và chuyển thành chữ hoa.
- `name` được trim.
- `description` rỗng được chuẩn hóa thành `null`.
- Trạng thái mặc định là `draft`.
- `revision` mặc định là `1`.
- `created_by` lấy từ người dùng đã xác thực.
- Client không được tự quyết định các trường hệ thống như `id`, `status`, `revision`, `created_by`.

Mã Plan phải duy nhất. Service xử lý trường hợp trùng mã và database bảo vệ bằng unique constraint.

## 6. Phạm vi phối hợp giữa các thành viên

Member 1 phụ trách định danh Plan, schema nền, validation và API cơ bản.

Các phần việc sau không thuộc phạm vi triển khai của Member 1:
- `sub_plan_versions`.
- `sub_plan_entitlements`.
- `sub_plan_approvals`.
- `sub_audits`.
- Quy trình tạo phiên bản, trình duyệt, phê duyệt và công bố hoàn chỉnh.

Các phần việc trên được phối hợp với Member 2, Member 3 và các thành viên liên quan.

## 7. Kiểm tra

Các nội dung đã thực hiện kiểm tra:
- PHP syntax cho các file triển khai chính.
- Migration và cấu trúc bảng `sub_plans`.
- Đăng ký route và middleware.
- API POST tạo Plan.
- API GET danh sách và chi tiết Plan.
- Xác thực Sanctum và phân quyền.

Việc kiểm thử toàn diện trên mọi DBMS và toàn bộ workflow liên module không được xem là đã hoàn tất trong phạm vi Member 1.

## 8. Git và tích hợp

- Phát triển trên fork cá nhân.
- Làm việc trên nhánh `feat/subscriptions-plan`.
- Gửi Pull Request để leader xem xét và tích hợp.
- Không tự ý merge vào nhánh chính của repository gốc.