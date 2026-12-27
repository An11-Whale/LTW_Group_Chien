# CUSTOMIZATION — SUB-PLAN

## 1. Thông tin phân công

| Thuộc tính | Nội dung |
|---|---|
| Mã công việc | \`SUB-PLAN\` |
| Module | Subscriptions |
| Phạm vi | Plan API & Schema Design (Member 1) |
| Đầu ra | Migration, Model, Repository, Service, Validation, API và API Contract |

## 2. Truy vết yêu cầu

- \`SUB-FR-01\`
- \`SUB-MF-01\`
- \`SUB-AC-01\`
- \`SUB-RQ-CORE-01\`

## 3. Database

Bảng hồ sơ gói gốc là \`sub_plans\`, bắt buộc dùng tiền tố \`sub_\` theo quy chuẩn dự án.

Các cột chính: \`id\`, \`code\`, \`name\`, \`description\`, \`status\`, \`active_version_id\`, \`revision\`, \`created_by\`, timestamps.

- \`code\` có unique constraint \`sub_plans_code_unique\`.
- \`status\` lưu bằng chuỗi; trạng thái được biểu diễn bằng PHP Enum \`PlanStatus\`.
- Không sử dụng DB ENUM.
- Migration sử dụng Laravel Schema Builder, không phụ thuộc SQL riêng của một DBMS.
- Giá, chu kỳ thanh toán và quyền lợi thuộc các bảng phiên bản/quyền lợi do thành viên phụ trách tương ứng quản lý.

## 4. API Contract

| Method | Endpoint | Chức năng |
|---|---|---|
| POST | \`/api/plans\` | Tạo Plan ở trạng thái \`draft\` |
| GET | \`/api/plans\` | Danh sách Plan, hỗ trợ tìm kiếm/lọc/phân trang |
| GET | \`/api/plans/{id}\` | Chi tiết Plan |

### Request tạo Plan

\`\`\`json
{
  "code": "BASIC",
  "name": "Basic Plan",
  "description": "Goi dich vu co ban"
}
\`\`\`

Các trường \`status\`, \`revision\`, \`created_by\`, ID và timestamps do hệ thống quản lý, không nhận từ client.

### Quy tắc phản hồi

| HTTP | Ý nghĩa |
|---|---|
| 200 | Truy xuất thành công |
| 201 | Tạo Plan thành công |
| 401 | Chưa xác thực |
| 403 | Đã xác thực nhưng thiếu quyền |
| 404 | Không tìm thấy Plan |
| 409 | Trùng mã Plan |
| 422 | Dữ liệu đầu vào không hợp lệ |

## 5. Authentication và Authorization

Các API được bảo vệ ở server bằng:

- \`auth:sanctum\`: yêu cầu người dùng đã xác thực.
- \`module.active:Subscriptions\`: yêu cầu module đang được bật.
- \`subscriptions.plans.view\`: xem danh sách và chi tiết.
- \`subscriptions.plans.manage\`: tạo Plan và quản lý bản nháp.
- \`subscriptions.plans.approve\`: dành cho các thao tác duyệt/công bố thuộc workflow.

Seeder quyền: \`database/seeders/PlanPermissionSeeder.php\`; được gọi từ \`DatabaseSeeder\`.

**Phạm vi đơn vị/hồ sơ:** codebase hiện tại chưa có mô hình đơn vị/hồ sơ hoặc khóa liên kết tương ứng trên \`sub_plans\`. Không tự suy diễn \`created_by\` thành quyền theo đơn vị vì hai khái niệm không tương đương. Cần Leader xác nhận mô hình đơn vị và quy tắc truy cập trước khi bổ sung query scope/policy. Hiện tại API áp dụng kiểm tra module và permission ở server.

## 6. Kiến trúc xử lý

\`\`\`text
PlanController
    -> StorePlanRequest / route authorization
    -> PlanService
    -> PlanRepository
    -> Plan model
    -> sub_plans
\`\`\`

- Controller nhận HTTP request và trả JSON.
- FormRequest chuẩn hóa và validate dữ liệu tạo.
- Service xử lý nghiệp vụ, mặc định trạng thái \`draft\`, phát hiện trùng mã.
- Repository thực hiện truy vấn và ghi dữ liệu.
- Database unique constraint bảo vệ trùng mã trong trường hợp đồng thời; lỗi unique được chuyển thành HTTP 409.

## 7. Acceptance checklist

- [x] Migration tạo hồ sơ gói với bảng \`sub_plans\`.
- [x] Không sử dụng DB ENUM.
- [x] Model \`Plan\` ánh xạ \`sub_plans\`.
- [x] Có \`PlanRepository\`, \`PlanService\`, \`PlanController\`.
- [x] Có FormRequest chuẩn hóa và validate \`code\`, \`name\`, \`description\`.
- [x] Có API POST tạo Plan.
- [x] Có API GET danh sách, tìm kiếm/lọc và phân trang.
- [x] Có API GET chi tiết.
- [x] Có middleware xác thực, trạng thái module và permission.
- [x] Có xử lý trùng mã HTTP 409.
- [ ] Chạy lại kiểm thử cú pháp PHP và API trên môi trường local sau commit sửa namespace.
- [ ] Chụp minh chứng user đã đăng nhập nhưng thiếu permission nhận HTTP 403.
- [ ] Xác nhận và triển khai phạm vi đơn vị/hồ sơ nếu Leader cung cấp mô hình dữ liệu.
- [ ] Kiểm thử migration/rollback trên các DBMS mục tiêu đã thống nhất.

## 8. Tài liệu liên quan

- \`PLAN_DESIGN.md\`: thiết kế schema, validation và API contract.
- \`TESTING.md\`: hướng dẫn kiểm thử API và phân quyền.
