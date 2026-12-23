# Plan API & Schema Design

## 1. Tổng quan

### 1.1. Mục tiêu

Thiết kế database migration, validation và API quản lý gói dịch vụ (Plan) cho module Subscriptions (`SUB-MF-01`).

Thiết kế phải đáp ứng:

- Tính nhất quán dữ liệu và đồng bộ với bảng `plan_versions` của Member 2.
- Khả năng mở rộng và tuân thủ policy G0.
- Tương thích Multi-DBMS (MySQL, PostgreSQL, SQL Server).
- Không sử dụng DB `ENUM`.
- API Contract rõ ràng, thống nhất với tài liệu yêu cầu (`GET /api/plans/{id}`).

### 1.2. Phạm vi

1. Thiết kế bảng `plans`.
2. Thiết kế migration.
3. Thiết kế validation.
4. Thiết kế API tạo Plan (`POST /api/plans`).
5. Thiết kế API danh sách Plan (`GET /api/plans`).
6. Thiết kế API chi tiết Plan (`GET /api/plans/{id}`).
7. Xây dựng API Contract và quy tắc phân quyền.

---

## 2. Database Design

### 2.1. Bảng `plans`

Bảng `plans` lưu thông tin định danh cơ bản của các gói dịch vụ. Giá, chu kỳ thanh toán, đơn vị tiền tệ, quyền lợi và thời gian hiệu lực được quản lý theo phiên bản tại `plan_versions` và `plan_entitlements` (tuân thủ nguyên tắc bất biến lịch sử).

| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|
| id | BIGINT | PK | Mã định danh Plan (tham chiếu bởi `plan_versions.plan_id`) |
| code | VARCHAR(50) | UNIQUE, NOT NULL | Mã gói dịch vụ (chữ hoa, duy nhất) |
| name | VARCHAR(150) | NOT NULL | Tên gói dịch vụ |
| description | TEXT | NULL | Mô tả gói |
| status | VARCHAR(30) | NOT NULL, DEFAULT `'draft'` | Trạng thái Plan (`PlanStatus` PHP Enum) |
| created_at | TIMESTAMP | NULL | Thời điểm tạo |
| updated_at | TIMESTAMP | NULL | Thời điểm cập nhật |

**Nguyên tắc:**

- `id` sử dụng khóa chính dạng số nguyên lớn (`BIGINT`), đồng bộ với `$table->foreignId('plan_id')->constrained('plans')` tại bảng `plan_versions`.
- `code` là mã định danh nghiệp vụ và không được trùng (`plans_code_unique`).
- `name` bắt buộc.
- `description` không bắt buộc.
- `status` lưu dưới dạng chuỗi (`VARCHAR(30)`), không sử dụng DB `ENUM`.

### 2.2. Plan Status (PHP Enum)

Sử dụng PHP Enum để quản lý các trạng thái ở tầng ứng dụng.

```php
enum PlanStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Discontinued = 'discontinued';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Nháp',
            self::Active => 'Đang hoạt động',
            self::Discontinued => 'Ngừng bán',
        };
    }
}
```

| Giá trị | Nhãn | Ý nghĩa |
|---|---|---|
| `draft` | Nháp | Plan đang được tạo hoặc chưa có phiên bản công bố |
| `active` | Đang hoạt động | Plan đang được cung cấp (có phiên bản hợp lệ theo G0) |
| `discontinued` | Ngừng bán | Plan không còn được cung cấp mới |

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
| `$table->timestamps()` | TIMESTAMP/DATETIME | TIMESTAMP | DATETIME |
| `$table->foreignId()` | BIGINT UNSIGNED | BIGINT | BIGINT |

### 3.3. Các ràng buộc

| Ràng buộc | Tên / Thiết kế |
|---|---|
| Primary Key | `id` |
| Unique | `plans_code_unique` trên cột `code` |
| Not Null | `code`, `name`, `status` |
| Nullable | `description`, `created_at`, `updated_at` |
| Index | `plans_status_index` trên cột `status` |

### 3.4. Migration đề xuất

Tên file: `create_plans_table.php`

```php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();

            $table->string('code', 50)
                ->unique('plans_code_unique');

            $table->string('name', 150);

            $table->text('description')->nullable();

            $table->string('status', 30)
                ->default('draft');

            $table->index('status', 'plans_status_index');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
```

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
- Bọc thao tác insert trong `try/catch (QueryException $e)` để bắt lỗi vi phạm unique constraint (`plans_code_unique`) khi có race condition, sau đó trả HTTP `409 Conflict` (`PLAN_CODE_CONFLICT`).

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

**Chức năng:** Tạo Plan mới ở trạng thái `draft`.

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
        "created_at": "2026-12-24T10:00:00Z",
        "updated_at": "2026-12-24T10:00:00Z"
    }
}
```

**Quy tắc mã lỗi khi truy cập `{id}`:**

- Trả `403 Forbidden` khi user không có quyền truy cập module Subscriptions hoặc thiếu permission `plans.view`.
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

| Permission | Policy Method | Chức năng | Mã lỗi khi thiếu quyền |
|---|---|---|---|
| `plans.viewAny` | `viewAny` | Xem danh sách Plan | `403` |
| `plans.view` | `view` | Xem chi tiết Plan | `403` (hoặc `404` nếu ngoài phạm vi đơn vị) |
| `plans.create` | `create` | Tạo Plan | `403` |

Yêu cầu:

- Người dùng phải xác thực qua `auth:sanctum`.
- Module `Subscriptions` phải đang kích hoạt qua `module.active:Subscriptions`.
- Thao tác phải kiểm tra quyền phía server bằng Spatie Permission/Policy.

---

## 8. Multi-DBMS Verification

- [ ] Migration tạo bảng `plans` thành công.
- [ ] Primary Key hoạt động và đồng bộ kiểu khóa ngoại cho `plan_versions`.
- [ ] UNIQUE constraint `plans_code_unique` hoạt động.
- [ ] Giá trị `status` lưu dạng chuỗi (`VARCHAR(30)`), không dùng DB `ENUM`.
- [ ] Index `plans_status_index` hoạt động.
- [ ] Migration rollback thành công.
- [ ] Kiểm tra trên MySQL.
- [ ] Kiểm tra trên PostgreSQL.
- [ ] Kiểm tra trên SQL Server (nếu nằm trong phạm vi DBMS mục tiêu).

---

## 9. Acceptance Criteria

### Database
- [x] Có migration cho bảng `plans`.
- [x] Có Primary Key và UNIQUE constraint cho `code`.
- [x] Có Index `plans_status_index`.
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

### Testing
- [ ] Migration & rollback test thực tế.
- [ ] Validation & race-condition `code` test.
- [ ] API & Authorization test (`403` / `404`).
- [ ] Multi-DBMS test thực tế.

---

## 10. Implementation Status

| Hạng mục | Trạng thái |
|---|---|
| Database Design | Hoàn tất |
| Migration Design | Hoàn tất |
| Multi-DBMS Design | Hoàn tất (chờ kiểm thử thực tế) |
| Validation Design | Hoàn tất |
| Plan API Design | Hoàn tất |
| API Contract | Hoàn tất |
| Authentication & Authorization Design | Hoàn tất (chờ kiểm thử thực tế) |
| Migration / API / Multi-DBMS Test | Chưa thực hiện |