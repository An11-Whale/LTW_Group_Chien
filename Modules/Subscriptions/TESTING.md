# Plan API — Test Guide

Tài liệu này ghi lại các bước kiểm thử thủ công cho Member 1. Chỉ đánh dấu ca kiểm thử là PASS sau khi chạy thực tế và lưu ảnh kết quả.

## 1. Kiểm tra route

~~~powershell
docker compose --profile mysql exec -T app php artisan route:list --path=api/plans
~~~

Kỳ vọng có POST api/plans, GET api/plans và GET api/plans/{id}.

## 2. Tạo token cho user không có quyền

Mở Tinker:

~~~powershell
docker compose --profile mysql exec app php artisan tinker
~~~

Chạy trong Tinker:

~~~php
$user = \App\Models\User::create([
    'name' => 'Plan 403 Test',
    'email' => 'plan-403-test@example.test',
    'password' => \Illuminate\Support\Facades\Hash::make('Temporary-Test-Password-123!'),
]);

$token = $user->createToken('plan-403-test')->plainTextToken;
$token;
~~~

Không gán role hoặc permission subscriptions.plans.* cho user này. Sao chép token để dùng ở bước tiếp theo.

## 3. Xác nhận HTTP 403

Trong PowerShell, thay <TOKEN> bằng token vừa tạo:

~~~powershell
$headers = @{ Authorization = "Bearer <TOKEN>"; Accept = "application/json" }
$body = @{ code = "PLAN-403-TEST"; name = "Plan without permission" } | ConvertTo-Json

try {
    Invoke-WebRequest -Uri "http://localhost:8080/api/plans" -Method POST -Headers $headers -ContentType "application/json" -Body $body
} catch {
    [int]$_.Exception.Response.StatusCode
    $_.ErrorDetails.Message
}
~~~

Kết quả mong đợi: HTTP 403. Chụp ảnh request, token đã che và status/response 403. Không đưa token thật vào ảnh hoặc commit.

Lặp lại với GET:

~~~powershell
try {
    Invoke-WebRequest -Uri "http://localhost:8080/api/plans" -Method GET -Headers $headers
} catch {
    [int]$_.Exception.Response.StatusCode
    $_.ErrorDetails.Message
}
~~~

Kết quả mong đợi: HTTP 403.

## 4. Các ca kiểm thử API

| Ca | Request | Kết quả mong đợi |
|---|---|---|
| Chưa đăng nhập | POST/GET không có Bearer token | 401 |
| Thiếu quyền tạo | POST với token hợp lệ nhưng không có subscriptions.plans.manage | 403 |
| Thiếu quyền xem | GET với token hợp lệ nhưng không có subscriptions.plans.view | 403 |
| Tạo hợp lệ | POST với user có subscriptions.plans.manage | 201 |
| Thiếu tên hoặc mã | POST dữ liệu thiếu trường bắt buộc | 422 |
| Trùng mã | POST mã đã tồn tại | 409 |
| Danh sách | GET với user có subscriptions.plans.view | 200 |
| Chi tiết | GET /api/plans/{id} với user có quyền xem | 200 |
| ID không tồn tại | GET ID không có trong DB | 404 |

## 5. Dọn user kiểm thử

Sau khi hoàn tất, vào Tinker và chạy:

~~~php
$user = \App\Models\User::where('email', 'plan-403-test@example.test')->first();

if ($user) {
    $user->tokens()->delete();
    $user->delete();
}
~~~

## 6. Phạm vi hồ sơ/đơn vị

Repository hiện chưa thể hiện mô hình đơn vị/hồ sơ hoặc cột liên kết đơn vị trên sub_plans. Không dùng created_by thay cho unit_id và không tự giới hạn Plan theo người tạo. Cần Leader cung cấp tên model, khóa liên kết và quy tắc xem chéo đơn vị trước khi triển khai Policy/Query Scope.

## 7. Kết quả kiểm thử thực tế

Ngày kiểm thử: 27/12/2026.

### 7.1. Môi trường

| Thành phần | Giá trị |
|---|---|
| DBMS | MySQL |
| Phiên bản | 8.0.46 |
| Database kiểm thử | `subscriptions_migration_test` |
| Database chính | `erp_core` (không sử dụng để rollback) |

### 7.2. Migration và rollback

| Kiểm thử | Kết quả |
|---|---|
| Tạo bảng `plans` | PASS |
| Đổi tên `plans` thành `sub_plans` | PASS |
| Bổ sung `active_version_id` | PASS |
| Bổ sung `revision` | PASS |
| Bổ sung `created_by` | PASS |
| UNIQUE `sub_plans_code_unique` | PASS |
| Các index bổ sung | PASS |
| Kiểu `status` là VARCHAR(30) | PASS |
| Rollback migration đổi tên và mở rộng schema | PASS |
| Rollback migration tạo bảng ban đầu | PASS |

Kết quả: 2/2 migration UP và 2/2 migration DOWN thành công.

Sau rollback cuối cùng, database kiểm thử chỉ còn bảng `migrations`; bảng `plans` đã được xóa.

### 7.3. API và Authorization

| HTTP Status | Nội dung kiểm thử | Kết quả |
|---|---|---|
| 401 | Request không có Bearer token | PASS |
| 403 | User có quyền truy cập module nhưng thiếu quyền Plan | PASS |
| 200 | User có quyền xem danh sách Plan | PASS |
| 201 | User có quyền tạo Plan | PASS |
| 422 | Thiếu trường bắt buộc | PASS |
| 409 | Tạo Plan với code đã tồn tại | PASS |
| 404 | Truy vấn Plan ID không tồn tại | PASS* |

Ghi chú: API chi tiết với ID hợp lệ đã trả về 200 trong lần kiểm thử trước khi bổ sung middleware truy cập module. Nên chạy lại GET chi tiết và GET ID không tồn tại sau thay đổi middleware để xác nhận lần cuối.

### 7.4. Các kiểm thử còn lại

- [ ] Race-condition: gửi đồng thời nhiều request tạo Plan có cùng code.
- [ ] PostgreSQL migration và rollback.
- [ ] SQL Server migration và rollback (nếu thuộc phạm vi).
- [ ] Kiểm thử quy tắc truy cập theo đơn vị/hồ sơ sau khi Leader cung cấp mô hình và quy tắc nghiệp vụ.

### 7.5. Kết luận

Migration và rollback của Plan đã được kiểm thử thành công trên MySQL 8.0.46 bằng database riêng `subscriptions_migration_test`.

Các ca API và phân quyền cơ bản đã được thực hiện với kết quả như bảng trên.

Chưa kết luận tương thích thực tế với PostgreSQL hoặc SQL Server. Các kiểm thử race-condition và phạm vi đơn vị/hồ sơ vẫn đang chờ thực hiện hoặc xác nhận.