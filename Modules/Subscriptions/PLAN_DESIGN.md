# Plan API & Schema Design

## 1. Tổng quan

### 1.1. Mục tiêu

Thiết kế database migration, validation và API quản lý gói dịch vụ (Plan) cho module Subscriptions (`SUB-MF-01`).

Thiết kế phải đáp ứng:

- Tính nhất quán dữ liệu và đồng bộ với bảng `sub_plan_versions` của Member 2, `sub_plan_approvals` của Member 3 và `sub_audits`.
- Khả năng mở rộng và tuân thủ policy G0 (tiền tệ `decimal(15,2)`, làm tròn `ROUND_HALF_UP`, bất biến lịch sử phiên bản).
- Tương thích Multi-DBMS (MySQL, PostgreSQL, SQL Server).
- Không sử dụng DB `ENUM`.
- Bắt buộc sử dụng tiền tố bảng `sub_`.
- API Contract rõ ràng, thống nhất với tài liệu yêu cầu (`POST /api/plans`, `GET /api/plans`, `GET /api/plans/{id}`).

### 1.2. Phạm vi

1. Thiết kế bảng `sub_plans`.
2. Thiết kế migration chuẩn Multi-DBMS.
3. Thiết kế validation (`StorePlanRequest`).
4. Thiết kế API tạo Plan (`POST /api/plans`).
5. Thiết kế API danh sách Plan (`GET /api/plans`).
6. Thiết kế API chi tiết Plan (`GET /api/plans/{id}`).
7. Xây dựng API Contract và quy tắc phân quyền (`subscriptions.plans.*`).

---

## 2. Database Design

### 2.1. Bảng `sub_plans`

Bảng `sub_plans` lưu thông tin định danh gốc của các gói dịch vụ. Giá, chu kỳ thanh toán, đơn vị tiền tệ, quyền lợi và thời gian hiệu lực được quản lý theo phiên bản tại `sub_plan_versions` và `sub_plan_entitlements` (tuân thủ nguyên tắc bất biến lịch sử).

| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| `id` | BIGINT | PK | Mã định danh Plan (tham chiếu bởi `sub_plan_versions.plan_id`) |
| `code` | VARCHAR(50) | UNIQUE, NOT NULL | Mã gói dịch vụ (chữ hoa, duy nhất) |
| `name` | VARCHAR(150) | NOT NULL | Tên gói dịch vụ |
| `description` | TEXT | NULL | Mô tả gói |
| `status` | VARCHAR(30) | NOT NULL, DEFAULT `'draft'` | Trạng thái tổng (`PlanStatus` PHP Enum) |
| `active_version_id` | BIGINT | NULL, INDEX | Phiên bản đang hiệu lực/công bố hiện tại (tham chiếu mềm hoặc FK sau khi tạo `sub_plan_versions`) |
| `revision` | INT UNSIGNED | NOT NULL, DEFAULT `1` | Số phiên bản bản ghi (hỗ trợ kiểm soát cập nhật đồng thời / optimistic locking) |
| `created_by` | BIGINT | NULL, INDEX | ID người tạo hồ sơ gói dịch vụ |
| `created_at` | TIMESTAMP | NULL | Thời điểm tạo |
| `updated_at` | TIMESTAMP | NULL | Thời điểm cập nhật |

**Nguyên tắc:**

- Sử dụng tiền tố `sub_` theo đúng quy chuẩn module Subscriptions.
- `id` sử dụng khóa chính dạng số nguyên lớn (`BIGINT`), đồng bộ với `$table->foreignId('plan_id')->constrained('sub_plans')` tại bảng `sub_plan_versions`.
- `code` là mã định danh nghiệp vụ và không được trùng (`sub_plans_code_unique`).
- `name` bắt buộc.
- `description` không bắt buộc.
- `status` lưu dưới dạng chuỗi (`VARCHAR(30)`), không sử dụng DB `ENUM`.
- `active_version_id` có thể `NULL` khi gói mới tạo (`draft`) chưa có phiên bản nào được công bố (`published`).
- `revision` mặc định là `1` và tăng lên khi cập nhật thông tin gói nháp hoặc chuyển trạng thái tổng.

### 2.2. Plan Status (PHP Enum)

Sử dụng PHP Enum để quản lý các trạng thái ở tầng ứng dụng, đồng bộ với vòng đời gói/phiên bản trong PDF.

```php
enum PlanStatus: string
{
    case Draft = 'draft';
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case Published = 'published';
    case Retired = 'retired';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Nháp',
            self::PendingApproval => 'Chờ phê duyệt',
            self::Approved => 'Đã phê duyệt',
            self::Published => 'Đã công bố',
            self::Retired => 'Ngừng bán',
            self::Rejected => 'Bị từ chối',
        };
    }
}
```

| Giá trị | Nhãn | Ý nghĩa |
|---|---|---|
| `draft` | Nháp | Plan/phiên bản đang được tạo hoặc chỉnh sửa nháp |
| `pending_approval` | Chờ phê duyệt | Đã trình duyệt, đang chờ người có quyền phê duyệt |
| `approved` | Đã phê duyệt | Đã được phê duyệt, chờ công bố |
| `published` | Đã công bố | Đang hiệu lực, cho phép sử dụng để tạo hợp đồng mới |
| `retired` | Ngừng bán | Không còn nhận đăng ký mới |
| `rejected` | Bị từ chối | Bị từ chối duyệt (luồng cho phép quay về `draft` để sửa lại) |

PHP Enum chỉ kiểm soát giá trị tại tầng ứng dụng. Database lưu bằng `VARCHAR(30)`, không sử dụng kiểu `ENUM` riêng của MySQL hoặc DBMS khác.

---

## 3. Multi-DBMS Design

### 3.1. Nguyên tắc

- Không sử dụng DB `ENUM`.
- Không sử dụng kiểu dữ liệu đặc thù của riêng một DBMS.
- Không sử dụng raw SQL đặc thù DBMS trong migration dùng chung.
- Sử dụng Laravel Schema Builder cho bảng, cột, khóa và index.
- Tên index và unique constraint ngắn gọn, dưới 64 ký tự.
- Sử dụng PHP Enum để quản lý các giá trị trạng thái.
- Kiểm thử migration và rollback trên từng DBMS mục tiêu.

### 3.2. Ánh xạ kiểu dữ liệu

| Laravel Schema Builder | MySQL | PostgreSQL | SQL Server |
|---|---|---|---|
| `$table->id()` | BIGINT UNSIGNED AUTO_INCREMENT | BIGINT GENERATED AS IDENTITY | BIGINT IDENTITY |
| `$table->string()` | VARCHAR | VARCHAR | NVARCHAR |
| `$table->text()` | TEXT | TEXT | NVARCHAR(MAX) |
| `$table->unsignedInteger()` | INT UNSIGNED | INTEGER | INT |
| `$table->unsignedBigInteger()` | BIGINT UNSIGNED | BIGINT | BIGINT |
| `$table->timestamps()` | TIMESTAMP/DATETIME | TIMESTAMP | DATETIME |
| `$table->foreignId()` | BIGINT UNSIGNED | BIGINT | BIGINT |

### 3.3. Các ràng buộc

| Ràng buộc | Tên / Thiết kế |
|---|---|
| Primary Key | `id` |
| Unique | `sub_plans_code_unique` trên cột `code` |
| Not Null | `code`, `name`, `status`, `revision` |
| Nullable | `description`, `active_version_id`, `created_by`, `created_at`, `updated_at` |
| Index | `sub_plans_status_idx` trên cột `status` |
| Index | `sub_plans_active_ver_idx` trên cột `active_version_id` |
| Index | `sub_plans_created_by_idx` trên cột `created_by` |

### 3.4. Migration đề xuất

Tên file: `create_sub_plans_table.php`

```php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sub_plans', function (Blueprint $table) {
            $table->id();

            $table->string('code', 50)
                ->unique('sub_plans_code_unique');

            $table->string('name', 150);

            $table->text('description')->nullable();

            $table->string('status', 30)
                ->default('draft');

            $table->unsignedBigInteger('active_version_id')->nullable();

            $table->unsignedInteger('revision')->default(1);

            $table->unsignedBigInteger('created_by')->nullable();

            $table->index('status', 'sub_plans_status_idx');
            $table->index('active_version_id', 'sub_plans_active_ver_idx');
            $table->index('created_by', 'sub_plans_created_by_idx');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sub_plans');
    }
};
```

> Lưu ý: Khóa ngoại từ `sub_plans.active_version_id` → `sub_plan_versions.id` (nếu áp dụng) nên đặt ở migration bổ sung sau khi bảng `sub_plan_versions` đã được tạo để tránh lỗi phụ thuộc vòng (circular FK dependency).

---

## 4. Validation Design

### 4.1. Quy tắc chuẩn hóa (`prepareForValidation`)

| Trường | Quy tắc |
|---|---|
| `code` | `trim` và chuyển chữ hoa (`strtoupper`) |
| `name` | `trim` khoảng trắng đầu và cuối |
| `description` | `trim`; chuỗi rỗng chuyển thành `null` |
| `status` | Không nhận khi tạo mới (hệ thống tự gán `draft`) |

### 4.2. Validation Rules

| Trường | Rule | Mô tả |
|---|---|---|
| `code` | `required`, `string`, `min:2`, `max:50`, `regex:/^[A-Z0-9][A-Z0-9_-]*$/` | Mã hợp lệ, không khoảng trắng |
| `name` | `required`, `string`, `min:2`, `max:150` | Tên gói dịch vụ bắt buộc |
| `description` | `nullable`, `string`, `max:2000` | Mô tả tùy chọn |

**Xử lý trùng `code`:**

- Kiểm tra trước trong `PlanService` để trả thông báo rõ ràng.
- Bọc thao tác insert trong `try/catch (QueryException $e)` để bắt lỗi vi phạm unique constraint (`sub_plans_code_unique`) khi có race condition, sau đó trả HTTP `409 Conflict` (`PLAN_CODE_CONFLICT`).

### 4.3. StorePlanRequest

```php
protected function prepareForValidation(): void
{
    if ($this->has('code') && is_string($this->input('code'))) {
        $this->merge([
            'code' => strtoupper(trim($this->input('code'))),
        ]);
    }

    if ($this->has('name') && is_string($this->input('name'))) {
        $this->merge([
            'name' => trim($this->input('name')),
        ]);
    }

    if ($this->has('description') && is_string($this->input('description'))) {
        $trimmed = trim($this->input('description'));
        $this->merge([
            'description' => $trimmed === '' ? null : $trimmed,
        ]);
    }
}

public function rules(): array
{
    return [
        'code' => [
            'required',
            'string',
            'min:2',
            'max:50',
            'regex:/^[A-Z0-9][A-Z0-9_-]*$/',
        ],
        'name' => [
            'required',
            'string',
            'min:2',
            'max:150',
        ],
        'description' => [
            'nullable',
            'string',
            'max:2000',
        ],
    ];
}
```

### 4.4. Dữ liệu không được phép truyền

Khi tạo Plan, client không được tự truyền (và `$request->validated()` sẽ loại bỏ):

- `id`
- `status`
- `active_version_id`
- `revision`
- `created_by`
- `created_at`
- `updated_at`

---

## 5. API Design

### 5.1. API Overview

Base URL: `/api`

Middleware áp dụng chung: `auth:sanctum`, `module.active:Subscriptions`.

| Method | Endpoint | Chức năng |
|---|---|---|
| POST | `/api/plans` | Tạo Plan |
| GET | `/api/plans` | Lấy danh sách Plan |
| GET | `/api/plans/{id}` | Lấy chi tiết Plan |

### 5.2. Headers

```http
Authorization: Bearer {token}
Accept: application/json
Content-Type: application/json
```

### 5.3. POST `/api/plans`

**Chức năng:** Tạo Plan mới ở trạng thái `draft`, tự động gán `created_by` từ user đang đăng nhập và `revision = 1`.

Request:

```json
{
    "code": "BASIC",
    "name": "Basic Plan",
    "description": "Goi dich vu co ban"
}
```

Response `201 Created`:

```json
{
    "data": {
        "id": 1,
        "code": "BASIC",
        "name": "Basic Plan",
        "description": "Goi dich vu co ban",
        "status": "draft",
        "active_version_id": null,
        "revision": 1,
        "created_by": 10,
        "created_at": "2026-12-24T10:00:00Z",
        "updated_at": "2026-12-24T10:00:00Z"
    }
}
```

### 5.4. GET `/api/plans`

**Chức năng:** Lấy danh sách Plan có phân trang, tìm kiếm và lọc.

Query Parameters:

| Parameter | Kiểu | Mô tả |
|---|---|---|
| `q` | string | Tìm theo mã (`code`) hoặc tên (`name`) |
| `status` | string | Lọc theo trạng thái (`PlanStatus`) |
| `sort` | string | Trường sắp xếp (`code`, `name`, `created_at`) |
| `direction` | string | `asc` hoặc `desc` |
| `per_page` | integer | Số bản ghi mỗi trang (1–100) |
| `page` | integer | Trang hiện tại (số nguyên dương) |

Response `200 OK`:

```json
{
    "data": [
        {
            "id": 1,
            "code": "BASIC",
            "name": "Basic Plan",
            "description": "Goi dich vu co ban",
            "status": "draft",
            "active_version_id": null,
            "revision": 1,
            "created_by": 10,
            "created_at": "2026-12-24T10:00:00Z",
            "updated_at": "2026-12-24T10:00:00Z"
        }
    ],
    "meta": {
        "current_page": 1,
        "per_page": 20,
        "total": 1,
        "last_page": 1
    }
}
```

### 5.5. GET `/api/plans/{id}`

**Chức năng:** Lấy thông tin chi tiết Plan theo `id`.

Response `200 OK`:

```json
{
    "data": {
        "id": 1,
        "code": "BASIC",
        "name": "Basic Plan",
        "description": "Goi dich vu co ban",
        "status": "draft",
        "active_version_id": null,
        "revision": 1,
        "created_by": 10,
        "created_at": "2026-12-24T10:00:00Z",
        "updated_at": "2026-12-24T10:00:00Z"
    }
}
```

**Quy tắc mã lỗi khi truy cập `{id}`:**

- Trả `403 Forbidden` khi user không có quyền truy cập module Subscriptions hoặc thiếu permission `subscriptions.plans.view`.
- Trả `404 Not Found` khi không tìm thấy bản ghi theo `id` (hoặc bản ghi nằm ngoài phạm vi đơn vị dữ liệu của user).

---

## 6. API Contract

### 6.1. Quy ước chung

| Thành phần | Quy ước |
|---|---|
| Data format | JSON |
| Encoding | UTF-8 |
| Authentication | Bearer Token (`auth:sanctum`) |
| Success response | Có trường `data` |
| List response | Có `data` và `meta` |
| Validation error | Có trường `message` và `errors` |
| HTTP Method | `POST`, `GET` |

### 6.2. HTTP Status Codes

| HTTP Status | Ý nghĩa | Trường hợp |
|---|---|---|
| 200 | OK | Lấy dữ liệu thành công |
| 201 | Created | Tạo Plan thành công |
| 401 | Unauthorized | Chưa xác thực |
| 403 | Forbidden | Thiếu quyền module hoặc permission hành động |
| 404 | Not Found | Không tìm thấy tài nguyên hoặc ngoài phạm vi đơn vị |
| 409 | Conflict | Trùng `code` gói dịch vụ (`PLAN_CODE_CONFLICT`) |
| 422 | Unprocessable Entity | Validation thất bại |
| 500 | Internal Server Error | Lỗi hệ thống |

### 6.3. Validation Error (`422`)

```json
{
    "message": "Dữ liệu không hợp lệ.",
    "errors": {
        "code": [
            "Mã gói dịch vụ là bắt buộc."
        ],
        "name": [
            "Tên gói dịch vụ là bắt buộc."
        ]
    }
}
```

### 6.4. Unauthorized (`401`)

```json
{
    "message": "Unauthenticated."
}
```

### 6.5. Forbidden (`403`)

```json
{
    "message": "Bạn không có quyền thực hiện thao tác này."
}
```

### 6.6. Not Found (`404`)

```json
{
    "message": "Không tìm thấy gói dịch vụ."
}
```

### 6.7. Conflict (`409`)

```json
{
    "message": "Mã gói dịch vụ đã tồn tại.",
    "code": "PLAN_CODE_CONFLICT"
}
```

---

## 7. Authorization

Phân quyền máy chủ theo chuẩn trong PDF (ngoài middleware `auth:sanctum` và `module.active:Subscriptions`):

| Permission | Phạm vi chức năng | Mã lỗi khi thiếu quyền |
|---|---|---|
| `subscriptions.plans.view` | Xem danh sách, chi tiết và lịch sử Plan | `403` (hoặc `404` nếu ngoài phạm vi đơn vị) |
| `subscriptions.plans.manage` | Tạo/sửa nháp, tạo phiên bản mới, trình duyệt (Nhân viên hợp đồng) | `403` |
| `subscriptions.plans.approve` | Phê duyệt, từ chối, công bố, ngừng bán (Người duyệt / Kế toán) | `403` |

Yêu cầu:

- Mọi thao tác phải kiểm tra quyền phía server bằng Policy/Permission.
- Với các hành động nhạy cảm (tạo, chuyển trạng thái, phê duyệt, công bố, ngừng bán), ghi nhận truy vết vào bảng `sub_audits` (ai, khi nào, trạng thái trước/sau, lý do).

---

## 8. Multi-DBMS Verification

- [x] Migration tạo bảng `sub_plans` thành công trên MySQL 8.0.46.
- [x] Primary Key hoạt động.
- [ ] Kiểm tra đồng bộ kiểu khóa ngoại cho `sub_plan_versions.plan_id` (chưa thực hiện).
- [x] UNIQUE constraint `sub_plans_code_unique` hoạt động.
- [x] Giá trị `status` lưu dạng chuỗi (`VARCHAR(30)`), không dùng DB `ENUM`.
- [x] Các index `sub_plans_status_idx`, `sub_plans_active_ver_idx`, `sub_plans_created_by_idx` hoạt động và tên dưới 64 ký tự.
- [x] Migration rollback thành công (cả hai migration).
- [x] Kiểm tra trên MySQL 8.0.46.
- [ ] Kiểm tra trên PostgreSQL.
- [ ] Kiểm tra trên SQL Server (nếu nằm trong phạm vi DBMS mục tiêu).
---

## 9. Acceptance Criteria

### Database
- [x] Có migration cho bảng `sub_plans` (đúng tiền tố `sub_`).
- [x] Có các trường `active_version_id`, `revision`, `created_by`.
- [x] Có Primary Key và UNIQUE constraint cho `code`.
- [x] Có Index dưới 64 ký tự.
- [x] Không sử dụng DB `ENUM`.
- [x] Có thiết kế kiểu dữ liệu Multi-DBMS.

### Validation
- [x] Kiểm tra trường bắt buộc, kiểu dữ liệu, độ dài và định dạng `code`.
- [x] Chuẩn hóa dữ liệu đầu vào trước khi validate (`prepareForValidation`).
- [x] Kiểm tra `code` trùng kèm xử lý `QueryException` (`409 Conflict`).

### API
- [x] `POST /api/plans`, `GET /api/plans`, `GET /api/plans/{id}`.
- [x] Có Request/Response Contract, HTTP Status Codes và Error Response.
- [x] Phân định rõ `401`, `403`, `404`, `409`, `422`.
- [x] Dùng đúng bộ permission `subscriptions.plans.*`.

### Testing
- [x] Migration & rollback test thực tế trên MySQL 8.0.46.
- [x] Validation cơ bản và xử lý mã `code` trùng (409 Conflict).
- [ ] Race-condition `code` test bằng các request đồng thời.
- [x] API & Authorization test các ca đã thực hiện.
- [ ] Multi-DBMS test trên PostgreSQL và SQL Server.
---

## 10. Implementation Status

| Hạng mục | Trạng thái |
|---|---|
| Database Design (`sub_plans`) | Hoàn tất |
| Migration Design | Hoàn tất |
| Multi-DBMS Design | Hoàn tất (chờ kiểm thử trên DBMS khác) |
| Validation Design | Hoàn tất |
| Plan API Design | Hoàn tất |
| API Contract | Hoàn tất |
| Authentication & Authorization Design | Hoàn tất |
| Migration UP/DOWN Test trên MySQL 8.0.46 | Hoàn tất |
| API & Authorization Test | Hoàn tất các ca đã xác định |
| Race-condition Test | Chưa thực hiện |
| PostgreSQL / SQL Server Test | Chưa thực hiện |