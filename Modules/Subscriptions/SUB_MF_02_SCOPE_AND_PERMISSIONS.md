# T01 — Kiểm tra SUB-MF-01, Chốt Scope SUB-MF-02 & Ma trận phân quyền

- **Phân hệ:** `Modules/Subscriptions` (Gói đăng ký)
- **Mã task:** T01
- **Tham chiếu yêu cầu:** `Modules/Subscriptions/REQUIREMENTS.md` (SUB-FR-02, SUB-MF-02, SUB-AC-02, SUB-RQ-CORE-02)

---

## 1. Kết quả kiểm tra hiện trạng SUB-MF-01 (Gói hiệu lực)

### 1.1. Về mã nguồn & cơ sở dữ liệu
`SUB-MF-01` (Thiết lập gói dịch vụ định kỳ) đã được triển khai trong `Modules/Subscriptions` gồm các bảng:
- `sub_plans` (trạng thái `PlanStatus`: `draft`, `active`, `retired`)
- `sub_plan_versions` (trạng thái `PlanVersionStatus`: `draft`, `pending_approval`, `approved`, `published`, `rejected`)
- `sub_plan_entitlements` (quyền lợi đi kèm phiên bản gói)
- `sub_plan_approvals` (lịch sử duyệt gói)

**Điều kiện một gói được xem là "có hiệu lực" để `SUB-MF-02` sử dụng:**
1. `sub_plans.status = 'active'` (*Đang bán*).
2. `sub_plans.active_version_id` khác `NULL` và trỏ đến một bản ghi `sub_plan_versions` có `status = 'published'`.
3. Ngày đăng ký nằm trong khoảng `effective_from` – `effective_to` (nếu có khai báo).

### 1.2. Về dữ liệu thực tế (Seeder)
- Trong `database/seeders/DatabaseSeeder.php` hiện mới seed `SystemModule` và `PlanPermissionSeeder` (danh sách quyền), **chưa có seeder tạo sẵn dữ liệu gói dịch vụ (`sub_plans`)**.
- **Hành động cần kiểm tra trên môi trường chạy (DB / UI):** Kiểm tra bảng `sub_plans` xem đã có bản ghi `status = 'active'` và `active_version_id` hợp lệ chưa. Nếu chưa có, cần thực hiện quy trình trên `SUB-MF-01` (Tạo gói → Tạo version → Gửi duyệt → Duyệt → Publish) hoặc bổ sung seeder gói mẫu để `SUB-MF-02` có dữ liệu đầu vào test.

---

## 2. Chốt Scope SUB-MF-02 — Ký và kích hoạt hợp đồng đăng ký

### 2.1. Trong phạm vi (In-Scope)
1. **Tạo hợp đồng đăng ký (`Draft`):**
   - Chọn khách hàng (đã xác minh) và gói dịch vụ **đang có hiệu lực** từ `SUB-MF-01` (`plan_id`, `plan_version_id`).
   - Chốt ngày bắt đầu (`start_date`), ngày kết thúc (`end_date`), chu kỳ thu phí (`billing_cycle`) và điều kiện đi kèm.
   - Lưu snapshot giá/chu kỳ/quyền lợi theo `plan_version_id` tại thời điểm lập hợp đồng (đảm bảo khi `SUB-MF-01` đổi giá về sau không làm sai lệch hợp đồng đã ký).
2. **Xác nhận / Ký hợp đồng (`Pending Confirmation` → `Confirmed`):**
   - Ghi nhận trạng thái khách hàng/nhân viên đã xác nhận hoặc ký hợp đồng và lưu căn cứ xác nhận.
   - Kiểm tra `revision` (optimistic locking) để tránh ghi đè khi thao tác đồng thời.
3. **Kiểm tra điều kiện & Kích hoạt hợp đồng (`Active`):**
   - Kiểm tra điều kiện kích hoạt bắt buộc (ví dụ: đã thanh toán khoản thu đầu hoặc có xác nhận thu/ủy quyền hợp lệ).
   - Nếu **chưa đạt điều kiện**: giữ trạng thái chờ kích hoạt (`pending_activation` / `confirmed`), **không cấp quyền lợi**.
   - Nếu **đạt điều kiện**: chuyển trạng thái hợp đồng sang `active`, cấp quyền lợi sử dụng và khởi tạo lịch kỳ thu phí ban đầu.
4. **Idempotency & Chống trùng lặp (`SUB-RQ-CORE-02`):**
   - Hỗ trợ `request_key` / `idempotency_key` khi tạo hợp đồng và khi nhận callback/lệnh kích hoạt.
   - Hai yêu cầu hoặc hai callback kích hoạt trùng giao dịch chỉ tạo **01 hợp đồng duy nhất** và **không nhân đôi quyền lợi**.
5. **Audit & Phân quyền phía Server:**
   - Mọi thao tác Tạo / Xác nhận / Kích hoạt phải kiểm tra quyền tại server (Policy / Middleware / Spatie Permission) và ghi log vào `sub_audits`.

### 2.2. Ngoài phạm vi (Out-of-Scope)
- Tạo, sửa, duyệt, công bố gói dịch vụ (thuộc `SUB-MF-01` — đã có).
- Lập hóa đơn định kỳ tự động & đối soát thu phí theo kỳ (thuộc `SUB-MF-03`).
- Đổi gói giữa kỳ, tính chênh lệch (proration), tạm dừng hợp đồng (thuộc `SUB-MF-04`).
- Gia hạn, hủy, kết thúc hợp đồng & tính churn (thuộc `SUB-MF-05`).
- Các luồng dự đoán/gợi ý AI (thuộc `SUB-MF-06`, `SUB-MF-07`).

---

## 3. Ma trận phân quyền SUB-MF-02 (Tạo / Xác nhận / Kích hoạt)

Dựa theo các tác nhân trong `Modules/Subscriptions/REQUIREMENTS.md` (Mục 3) và quy ước đặt tên quyền trong `SubscriptionsPermissionSeeder.php`:

### 3.1. Danh sách mã quyền đề xuất
- `access Subscriptions` *(quyền truy cập phân hệ — đã có)*
- `subscriptions.contracts.view` — Xem danh sách và chi tiết hợp đồng
- `subscriptions.contracts.create` — Tạo hợp đồng đăng ký (nháp)
- `subscriptions.contracts.confirm` — Xác nhận / ghi nhận ký hợp đồng
- `subscriptions.contracts.activate` — Kích hoạt hợp đồng và cấp quyền lợi

### 3.2. Bảng ma trận phân quyền theo vai trò

| Vai trò (Role) | Xem (`view`) | Tạo (`create`) | Xác nhận (`confirm`) | Kích hoạt (`activate`) | Phạm vi & Ghi chú nghiệp vụ |
| :--- | :---: | :---: | :---: | :---: | :--- |
| **Khách hàng** (`Customer`) | ✅ *(của mình)* | ✅ *(tự đăng ký)* | ✅ *(xác nhận/ký của mình)* | ❌ | Chỉ xem, tạo yêu cầu và xác nhận hợp đồng thuộc về chính mình; không được tự kích hoạt khi chưa kiểm tra khoản thu. |
| **Nhân viên hợp đồng** (`Contract Staff`) | ✅ | ✅ | ✅ *(ghi nhận hộ theo hồ sơ ký)* | ❌ | Tạo hợp đồng cho khách, kiểm tra thông tin và ghi nhận xác nhận; tách quyền kích hoạt để tránh tự tạo tự mở quyền. |
| **Người duyệt / Kế toán** (`Approver / Accountant`) | ✅ | ❌ | ✅ *(duyệt điều kiện)* | ✅ | Kiểm tra điều kiện kích hoạt (khoản thu đầu/ủy quyền) và bấm kích hoạt hợp đồng. |
| **Quản trị viên** (`Admin`) | ✅ | ✅ | ✅ | ✅ | Toàn quyền xử lý và khắc phục sự cố nghiệp vụ (vẫn ghi nhận đầy đủ vào `sub_audits`). |
| **Hệ thống / Webhook** (`System / Payment Callback`) | — | ❌ | ❌ | ✅ *(tự động có idempotency)* | Tự động kích hoạt khi nhận callback thanh toán thành công hợp lệ từ cổng thanh toán/module hóa đơn; bắt buộc kiểm tra chữ ký & `idempotency_key`. |

### 3.3. Nguyên tắc kiểm soát bắt buộc khi code
1. **Kiểm tra tại Server:** Mọi route web/API của `SUB-MF-02` đều phải check permission (`subscriptions.contracts.*`) + kiểm tra quyền sở hữu dữ liệu nếu là `Customer`.
2. **Tách biệt nhiệm vụ (Separation of Duties):** Nhân viên tạo hợp đồng không tự kích hoạt nếu chưa có xác nhận thanh toán/duyệt từ Kế toán hoặc callback hệ thống.
3. **Chặn theo trạng thái:** Chỉ cho phép `confirm` khi hợp đồng ở trạng thái `draft`/`pending`, và chỉ cho phép `activate` khi hợp đồng đã `confirmed` và đạt điều kiện kích hoạt.
