# API Contract — Subscriptions Sprint 1 (`SUB-MF-01`)

- **Vị trí khai báo route:** `Modules/Subscriptions/Routes/web.php`
- **Prefix:** `/modules/subscriptions/api/plans`
- **Middleware bắt buộc:** `web`, `module.active:Subscriptions`, `auth`, `can:access Subscriptions`
- **Bảo vệ route mẫu:** **Giữ nguyên** `ExampleRoutes::register('Subscriptions', 'subscriptions')` để không hỏng `/modules/subscriptions/examples`.
- **Phân quyền chi tiết (kiểm tra phía server):**
  - `subscriptions.plans.view`: xem danh sách, chi tiết, lịch sử.
  - `subscriptions.plans.manage`: tạo/sửa nháp, tạo phiên bản mới, trình duyệt.
  - `subscriptions.plans.approve`: phê duyệt, từ chối, công bố, ngừng bán.

## 1. Danh sách Endpoint

| Method | URL | Quyền | Phụ trách | Mã trả về |
| --- | --- | --- | --- | --- |
| `GET` | `/modules/subscriptions/api/plans` | `view` | M1 | `200`, `403`, `404` |
| `POST` | `/modules/subscriptions/api/plans` | `manage` | M1 | `201`, `200` (replay), `403`, `422` |
| `GET` | `/modules/subscriptions/api/plans/{plan}` | `view` | M1 | `200`, `403`, `404` |
| `PATCH` | `/modules/subscriptions/api/plans/{plan}` | `manage` | M1 | `200`, `403`, `404`, `409`, `422` |
| `POST` | `/modules/subscriptions/api/plans/{plan}/retire` | `approve` | M1/M3 | `200`, `403`, `404`, `409` |
| `GET` | `/modules/subscriptions/api/plans/{plan}/versions` | `view` | M2 | `200`, `403`, `404` |
| `POST` | `/modules/subscriptions/api/plans/{plan}/versions` | `manage` | M2 | `201`, `200` (replay), `403`, `409`, `422` |
| `PATCH` | `/modules/subscriptions/api/plans/{plan}/versions/{version}` | `manage` | M2 | `200`, `403`, `404`, `409`, `422` |
| `POST` | `/modules/subscriptions/api/plans/{plan}/versions/{version}/submit` | `manage` | M3 | `200`, `403`, `409`, `422` |
| `POST` | `/modules/subscriptions/api/plans/{plan}/versions/{version}/approve` | `approve` | M3 | `200`, `403`, `409` |
| `POST` | `/modules/subscriptions/api/plans/{plan}/versions/{version}/reject` | `approve` | M3 | `200`, `403`, `409`, `422` |
| `POST` | `/modules/subscriptions/api/plans/{plan}/versions/{version}/publish` | `approve` | M3 | `200`, `403`, `409` |

## 2. JSON mẫu — Request & Response

### 2.1. Tạo gói (`POST /modules/subscriptions/api/plans`)
**Request:**
```json
{
  "code": "PRO-MONTH",
  "name": "Gói Pro Hàng Tháng",
  "description": "Dành cho doanh nghiệp nhỏ",
  "request_key": "8f14e45f-ea9a-4c3b-9b2a-1d2e3f4a5b6c"
}
```
**Response (`201 Created`):**
```json
{
  "data": {
    "id": 1,
    "code": "PRO-MONTH",
    "name": "Gói Pro Hàng Tháng",
    "description": "Dành cho doanh nghiệp nhỏ",
    "status": "draft",
    "active_version_id": null,
    "revision": 1
  }
}
```

### 2.2. Tạo phiên bản + quyền lợi (`POST /modules/subscriptions/api/plans/{plan}/versions`)
**Request:**
```json
{
  "price": "299000.00",
  "currency": "VND",
  "billing_cycle": "month",
  "effective_from": "2027-01-01",
  "effective_to": null,
  "renewal_policy": "Tự gia hạn theo thỏa thuận",
  "pause_policy": "Tối đa 30 ngày/lần",
  "request_key": "a2b3c4d5-1111-2222-3333-444455556666",
  "entitlements": [
    { "code": "max_users", "name": "Số người dùng", "limit_value": "20", "unit": "user" },
    { "code": "storage_gb", "name": "Dung lượng lưu trữ", "limit_value": "100", "unit": "GB" }
  ]
}
```
**Response (`201 Created`):**
```json
{
  "data": {
    "id": 10,
    "plan_id": 1,
    "version_no": 1,
    "status": "draft",
    "price": "299000.00",
    "currency": "VND",
    "billing_cycle": "month",
    "effective_from": "2027-01-01",
    "effective_to": null,
    "revision": 1,
    "published_at": null,
    "entitlements": [
      { "code": "max_users", "name": "Số người dùng", "limit_value": "20", "unit": "user" },
      { "code": "storage_gb", "name": "Dung lượng lưu trữ", "limit_value": "100", "unit": "GB" }
    ]
  }
}
```

### 2.3. Chuyển trạng thái (`submit` / `approve` / `reject` / `publish`)
**Request:**
```json
{
  "expected_revision": 1,
  "idempotency_key": "c1d2e3f4-7777-8888-9999-000011112222",
  "reason": "Bắt buộc nhập khi reject, optional với hành động khác"
}
```
**Response (`200 OK`):**
```json
{
  "data": {
    "id": 10,
    "plan_id": 1,
    "version_no": 1,
    "status": "published",
    "revision": 4,
    "published_at": "2026-12-25T10:00:00+07:00"
  }
}
```

## 3. Format lỗi chuẩn

```json
{
  "message": "Phiên bản đã thay đổi bởi người dùng khác. Vui lòng tải lại.",
  "error_code": "REVISION_CONFLICT",
  "errors": {}
}
```

| HTTP | `error_code` | Ý nghĩa |
| --- | --- | --- |
| `403` | `FORBIDDEN` | Thiếu quyền hoặc nhân viên tự duyệt |
| `404` | `NOT_FOUND` | Tắt module hoặc không tìm thấy bản ghi |
| `409` | `REVISION_CONFLICT` / `VERSION_IMMUTABLE` / `INVALID_STATE_TRANSITION` | Xung đột 2 tab, sửa bản đã khóa hoặc nhảy trạng thái |
| `422` | `VALIDATION_ERROR` / `MISSING_BILLING_TERMS` | Dữ liệu sai, thiếu `reason` khi reject hoặc thiếu `price`/`billing_cycle`/`effective_from` khi submit |
## SUB-MF-02 — Ký và kích hoạt hợp đồng đăng ký

Prefix: `/modules/subscriptions/api/contracts` (middleware: `web`, `module.active:Subscriptions`, `auth`, `can:access Subscriptions`)

1. **Danh sách / Chi tiết hợp đồng**
   - `GET /modules/subscriptions/api/contracts` (quyền: `subscriptions.contracts.view`)
   - `GET /modules/subscriptions/api/contracts/{id}` (quyền: `subscriptions.contracts.view`)

2. **Tạo hợp đồng nháp (BR-01, BR-02, BR-05)**
   - `POST /modules/subscriptions/api/contracts` (quyền: `subscriptions.contracts.create`)
   - Request JSON: `{ "customer_id": 1, "plan_id": 1, "start_date": "2027-01-05", "end_date": "2028-01-05", "request_key": "uuid-..." }`
   - Lưu ý: Trùng `request_key` trả về `200` với hợp đồng đã tạo; gói chưa `active`/`published` trả `422`.

3. **Xác nhận / Ký hợp đồng (BR-03, BR-06)**
   - `POST /modules/subscriptions/api/contracts/{id}/confirm` (quyền: `subscriptions.contracts.confirm`)
   - Request JSON: `{ "revision": 1, "confirmation_note": "Khách đã ký xác nhận" }`
   - Lưu ý: Lệch `revision` hoặc sai trạng thái trả `409 Conflict`.

4. **Xác nhận thu đầu & Kích hoạt (BR-04, BR-05, BR-06)**
   - `POST /modules/subscriptions/api/contracts/{id}/activate` (quyền: `subscriptions.contracts.activate`)
   - Request JSON: `{ "revision": 2, "first_payment_verified": true, "idempotency_key": "pay-uuid-..." }`
   - Lưu ý:
     - `first_payment_verified = false`: chuyển `pending_activation`, **không cấp quyền lợi**.
     - `first_payment_verified = true`: chuyển `active`, cấp `sub_subscription_entitlements` + tạo `sub_billing_periods` kỳ đầu.
     - Trùng `idempotency_key`: trả `200` với hợp đồng hiện có, **không nhân đôi quyền lợi**.