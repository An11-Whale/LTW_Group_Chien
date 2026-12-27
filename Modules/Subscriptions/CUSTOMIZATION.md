git status# CUSTOMIZATION — SUB-PLAN

## SUB-PLAN — Plan API & Schema Design

### 1. Thông tin phân công

| Thuộc tính | Nội dung |
|---|---|
| Mã công việc | `SUB-PLAN` |
| Module | Subscriptions |
| Phạm vi | Plan API & Schema Design (Member 1) |
| Đầu ra | Migration, Validation, API Plan và API Contract |

### 2. Truy vết yêu cầu

- `SUB-FR-01`
- `SUB-MF-01`
- `SUB-AC-01`
- `SUB-RQ-CORE-01`

### 3. Mục tiêu

Thiết kế cấu trúc dữ liệu và API quản lý gói dịch vụ (Plan), bảo đảm khả năng mở rộng, tính nhất quán dữ liệu, tuân thủ policy G0 và khả năng tương thích với nhiều hệ quản trị cơ sở dữ liệu (Multi-DBMS).

### 4. Phạm vi thực hiện

**4.1. Database Migration**

Thiết kế migration cho bảng `plans`, bao gồm:

- Primary Key (`id` dùng kiểu `BIGINT` tương thích khóa ngoại `plan_versions.plan_id`).
- Các trường thông tin Plan (`code`, `name`, `description`).
- Trạng thái Plan (`status`).
- Unique Constraint và Index ngắn hơn 64 ký tự (`plans_code_unique`, `plans_status_index`).
- Khả năng tương thích Multi-DBMS.

**Yêu cầu bắt buộc:**

- Không sử dụng DB `ENUM`.
- Trạng thái lưu bằng kiểu `VARCHAR(30)` / `STRING`.
- Giá trị trạng thái được kiểm soát bằng PHP Enum (`PlanStatus`) hoặc validation ở tầng ứng dụng.
- Không sử dụng SQL đặc thù của một DBMS nếu chưa có phương án tương thích cho các DBMS mục tiêu.

**4.2. Validation**

Thiết kế validation cho dữ liệu Plan:

- Kiểm tra trường bắt buộc.
- Kiểm tra kiểu dữ liệu và độ dài.
- Chuẩn hóa dữ liệu đầu vào trước khi validate (`code` trim + uppercase, `name` trim, `description` rỗng chuyển thành `null`).
- Kiểm tra định dạng mã Plan.
- Kiểm tra trạng thái hợp lệ (chỉ áp dụng khi đọc/lọc; tạo mới luôn mặc định `draft`).
- Kiểm tra dữ liệu trùng lặp ở cả tầng Service và tầng Database (`UNIQUE`).
- Không cho phép client tự truyền các trường do hệ thống quản lý (`id`, `status`, `created_at`, `updated_at`).

**4.3. Plan API**

Thiết kế API quản lý Plan (thống nhất tham số route `{id}` theo tài liệu yêu cầu):

| Method | Endpoint | Chức năng |
|---|---|---|
| POST | `/api/plans` | Tạo Plan |
| GET | `/api/plans` | Lấy danh sách Plan |
| GET | `/api/plans/{id}` | Xem chi tiết Plan |

**4.4. API Contract**

Mỗi API phải xác định rõ:

- Endpoint và HTTP Method.
- Authentication (`auth:sanctum`) và Authorization (`module.active:Subscriptions` + Spatie Permission/Policy).
- Request Header.
- Request Parameters.
- Request Body.
- Validation Rules.
- Response Structure.
- HTTP Status Codes (phân biệt rõ `403` cho thiếu quyền module/hành động và `404` cho không tìm thấy/ngoài phạm vi bản ghi).
- Error Response.

### 5. Nguyên tắc thiết kế

1. Sử dụng Laravel Migration và Schema Builder.
2. Không sử dụng DB `ENUM`.
3. Sử dụng kiểu dữ liệu phổ biến, hỗ trợ các DBMS mục tiêu (MySQL, PostgreSQL, SQL Server).
4. Không phụ thuộc vào SQL đặc thù của một DBMS nếu chưa có phương án thay thế.
5. Các ràng buộc dữ liệu quan trọng phải được bảo vệ ở tầng database (bắt `QueryException` để trả `409 Conflict` khi race condition).
6. API sử dụng JSON làm định dạng trao đổi dữ liệu.
7. Validation và API Contract phải thống nhất với cấu trúc database và các bảng liên quan (`plan_versions`, `plan_entitlements`, `plan_approvals`).
8. Tuân thủ các policy G0 đã chốt trước khi triển khai code.

### 6. Đầu ra

| STT | Đầu ra | Nội dung |
|---|---|---|
| 1 | Plan Migration Design | Cấu trúc bảng `plans`, PK, Index, Unique Constraint |
| 2 | Multi-DBMS Design | Kiểu dữ liệu và phương án tương thích DBMS |
| 3 | Validation Design | Quy tắc chuẩn hóa và kiểm tra dữ liệu Plan |
| 4 | Plan API Design | Thiết kế các API Plan |
| 5 | API Contract | Request, Response, Status Code và Error Response |

### 7. Acceptance Criteria

- [x] Có thiết kế migration cho bảng `plans`.
- [x] Migration không sử dụng DB `ENUM`.
- [x] Kiểu dữ liệu được lựa chọn phù hợp với Multi-DBMS.
- [x] Các khóa và ràng buộc dữ liệu được xác định rõ.
- [x] Có validation đầy đủ cho dữ liệu Plan.
- [x] Có API tạo Plan (`POST /api/plans`).
- [x] Có API lấy danh sách Plan (`GET /api/plans`).
- [x] Có API xem chi tiết Plan (`GET /api/plans/{id}`).
- [x] Có API Contract cho từng API.
- [x] Request và Response có cấu trúc thống nhất.
- [x] Có quy định HTTP Status Code và Error Response.
- [ ] Thiết kế được kiểm tra thực tế trên các DBMS mục tiêu đã thống nhất (MySQL, PostgreSQL, SQL Server).

### 8. Trạng thái

**Phạm vi:** `SUB-PLAN` — Plan API & Schema Design 
**Trạng thái:** Đã hoàn thiện thiết kế, sẵn sàng triển khai code nhánh `feat/subscriptions-plan`.