# T02 — Khảo sát cấu trúc tái sử dụng từ `SUB-MF-01` cho `SUB-MF-02`

- **Phân hệ:** `Subscriptions`
- **Sprint:** Sprint 2 — `SUB-MF-02` (Ký và kích hoạt hợp đồng đăng ký)
- **Mã công việc:** `T02` (Giai đoạn 1 & 2) · **Vai trò:** Member 3 — Database (Ngân)
- **Nguồn đối chiếu:** Nhánh `main` repo nhóm (`An11-Whale/LTW_Group_Chien`), `Modules/Subscriptions/`, [CUSTOMIZATION.md](CUSTOMIZATION.md), [REQUIREMENTS.md](REQUIREMENTS.md) và Bộ tài liệu tổng hợp (`LTW_taiLieuTongHop.pdf`).
- **Trạng thái:** Bản tổng hợp khảo sát hiện trạng; **chưa thiết kế bảng hợp đồng, chưa viết migration và chưa sửa code**.

### Quy ước nhãn trong tài liệu
- **`(Đã xác nhận)`**: Thông tin đối chiếu trực tiếp từ mã nguồn, migration, config hoặc tài liệu chính thức đã có trên `main`.
- **`(Đề xuất kỹ thuật)`**: Hướng tiếp cận kỹ thuật tham khảo cho `SUB-MF-02`, chưa phải thiết kế đã duyệt.
- **`(Chờ xác nhận)`**: Nội dung phụ thuộc quyết định nghiệp vụ của Leader (`T01`, `T04`) hoặc kiểm tra bổ sung.

---

## 1. Mục tiêu & Ràng buộc từ `SUB-MF-02` / `SUB-AC-02`

`(Đã xác nhận)` Theo `Modules/Subscriptions/REQUIREMENTS.md`:
- `SUB-MF-01` thiết lập và công bố gói dịch vụ có phiên bản, giá, chu kỳ và quyền lợi.
- `SUB-MF-02` yêu cầu **gói đang có hiệu lực** và **khách hàng đã xác minh**.
- Luồng chính `SUB-MF-02`: chọn gói & thông tin khách → chốt thời hạn, chu kỳ, điều kiện → ghi nhận xác nhận/ký → kiểm tra điều kiện kích hoạt (như khoản thu đầu) → kích hoạt quyền và lịch thu phí.
- Ngoại lệ: chưa đạt điều kiện kích hoạt thì giữ chờ; yêu cầu lặp trả về hợp đồng đã tạo.
- `SUB-AC-02`: **Không cấp quyền hoạt động** khi điều kiện kích hoạt bắt buộc chưa đạt.
- Không tự động trừ tiền khi chưa có cơ chế ủy quyền thanh toán được xác nhận riêng.

---

## 2. Hiện trạng dữ liệu & cấu trúc `SUB-MF-01`

### 2.1. Các bảng hiện có (`Modules/Subscriptions/Database/Migrations/`)

`(Đã xác nhận)` Từ 2 migration trên `main`:
- `2026_12_24_000001_create_sub_plan_tables.php`
- `2026_12_25_220315_add_approval_metadata_to_sub_plan_versions_table.php`

| Bảng | Model | Cột & kiểu dữ liệu chính | Ý nghĩa & Khả năng tái sử dụng cho `SUB-MF-02` |
| --- | --- | --- | --- |
| `sub_plans` | `Plan` | `id`, `code` (`string(60)`, uq `sub_plans_code_uq`), `name` (`string(150)`), `description`, `status` (`string(30)` — `PlanStatus`: `draft`/`active`/`retired`), `active_version_id`, `revision`, `request_key`, `created_by`, `updated_by`, `timestamps` | Nguồn nhận diện gói dịch vụ. Không chỉ kiểm tra `status = 'active'`, cần xét đồng thời `active_version_id` và hiệu lực phiên bản. |
| `sub_plan_versions` | `SubPlanVersion` | `id`, `plan_id` (FK → `sub_plans`), `version_no`, `status` (`string(30)` — `PlanVersionStatus`: `draft`/`pending_approval`/`approved`/`published`/`rejected`), `price` (`decimal(15,2)`), `currency` (`string(3)`), `billing_cycle` (`string(20)` — `BillingCycle`: `day`/`month`/`year`), `effective_from` (`date`), `effective_to` (`date`), `renewal_policy`, `pause_policy`, `revision`, `request_key`, `created_by`, `published_at`, `approved_by` (FK → `users.id`, `restrictOnDelete`), `approved_at` | Nguồn điều khoản gốc (`price`, `currency`, `billing_cycle`, `renewal_policy`, `pause_policy`). `(Đề xuất kỹ thuật)` Hợp đồng tham chiếu `plan_id`, `plan_version_id` và chụp (snapshot) điều khoản để bất biến khi gói đổi giá. |
| `sub_plan_entitlements` | `SubPlanEntitlement` | `id`, `plan_version_id` (FK → `sub_plan_versions`), `code` (`string(80)`), `name` (`string(150)`), `limit_value` (`string(100)`), `unit` (`string(40)`) | Nguồn quyền lợi của phiên bản gói. `(Đề xuất kỹ thuật)` Chụp quyền lợi tại thời điểm chốt hợp đồng nếu nghiệp vụ yêu cầu bảo toàn lịch sử. |
| `sub_plan_approvals` | `SubPlanApproval` | `id`, `plan_version_id`, `action`, `from_status`, `to_status`, `reason`, `idempotency_key` (uq `sub_pa_idem_uq`), `acted_by`, `acted_at` | Mẫu tách lịch sử hành động & `idempotency_key`. Không sao chép nguyên trạng luồng duyệt gói sang hợp đồng nếu `SUB-MF-02` không có bước duyệt tương ứng. |
| `sub_audits` | — | `id`, `entity_type` (`string(60)`), `entity_id` (`unsignedBigInteger`), `action` (`string(50)`), `before_state` (`json`), `after_state` (`json`), `reason`, `actor_id`, `created_at` | Mẫu lưu vết thay đổi dữ liệu. `(Chờ xác nhận)` Dùng chung `sub_audits` hay tách bảng `contract_audit_logs` cần Leader chốt. **Không** dùng audit thay cho bằng chứng khách hàng xác nhận/ký. |

### 2.2. Cấu hình & Quy ước kỹ thuật hiện có

`(Đã xác nhận)` Từ `Modules/Subscriptions/Config/options.php` và `CUSTOMIZATION.md`:
- `grace_days`: `7` · `max_pause_days`: `30`
- `default_currency`: `'VND'` · `allowed_currencies`: `['VND', 'USD']`
- `billing_cycles`: `['day', 'month', 'year']` · `page_size`: `20`
- **Quy chuẩn Multi-DBMS:** Không dùng `DB ENUM` (dùng `string` + PHP Enum); tên index/FK **dưới 64 ký tự**; tiền tệ `decimal(15,2)` + `ROUND_HALF_UP` (không dùng `float`).

---

## 3. Kiến trúc xử lý, Phân quyền & Định tuyến có thể tham khảo

1. **Phân lớp Controller – Service – Repository:** `(Đã xác nhận)` `SUB-MF-01` tách validation ở Form Request, điều phối nghiệp vụ/transaction ở Service (`PlanVersionService`, `PlanApprovalService`), và truy vấn/khóa dữ liệu ở Repository. `(Đề xuất kỹ thuật)` `SUB-MF-02` nên giữ cấu trúc phân lớp tương tự.
2. **State Machine:** `(Đã xác nhận)` `ApprovalStateMachine` kiểm soát chuyển trạng thái ở server, không tin `status` từ client. `(Đề xuất kỹ thuật)` Hợp đồng phải có State Machine riêng theo vòng đời `SUB-MF-02`, không dùng lại trạng thái của `PlanVersion`.
3. **Transaction, Row Lock, Revision & Idempotency:** `(Đã xác nhận)` `PlanApprovalService` dùng `DB::transaction()`, `lockForUpdate()`, kiểm tra `revision` (xung đột trả `409`), và `idempotency_key` (unique DB). `(Đề xuất kỹ thuật)` Áp dụng cơ chế này cho thao tác tạo/xác nhận/kích hoạt hợp đồng để chống trùng khi gửi lặp hoặc chạy đồng thời.
4. **Phân quyền 2 lớp:** `(Đã xác nhận)` `SubscriptionsPermissionSeeder` khai báo `access Subscriptions` + 3 quyền `subscriptions.plans.{view,manage,approve}`. `(Chờ xác nhận)` Quyền tạo/xác nhận/kích hoạt hợp đồng phải chờ ma trận phân quyền của Leader ở `T01`, không mặc định người quản lý gói được kích hoạt hợp đồng.
5. **Đăng ký route & Response:**
   - `(Đã xác nhận)` `ModuleServiceProvider` nạp `Routes/api.php` (middleware `api`, `module.active:Subscriptions`, prefix `api`); scanner lõi nạp `Routes/web.php` (middleware `web`, `module.active:Subscriptions`, bên trong có nhóm `modules/subscriptions/api/plans` và `ExampleRoutes::register('Subscriptions', 'subscriptions')`).
   - Response chuẩn bọc `{ "data": ... }`; lỗi thường gặp: `403` (thiếu quyền), `422` (validation), `409` (xung đột revision/trạng thái).

---

## 4. Khoảng trống & Sai khác đã phát hiện trên `main`

1. **Nguồn dữ liệu Khách hàng (`Customer`):** `(Đã xác nhận)` Trong phạm vi `Modules/Subscriptions/` chưa có bảng/model khách hàng; `sub_plan_versions.approved_by` đang FK tới `users.id` (chỉ chứng minh người duyệt thuộc `users`, không chứng minh `users` là khách hàng). Theo `CUSTOMIZATION.md` và `LTW_taiLieuTongHop.pdf`, dữ liệu gốc khách hàng thuộc CRM/Sales (`CRM` hiện chưa có migration).
2. **Điểm lệch tên bảng giữa tài liệu nhóm:** `(Đã xác nhận)` `CUSTOMIZATION.md` ghi bảng Sprint 2+ theo tiền tố `sub_` (`sub_subscriptions`, `sub_billing_periods`, `sub_plan_changes`), trong khi `LTW_Group_Chien1.pdf` (`T07`) ghi `contracts`, `contract_term_snapshots`, `contract_confirmations`, `contract_audit_logs`, `idempotency_keys`.
3. **Lỗi không nhất quán tại endpoint `Reject`:** `(Đã xác nhận)` `RejectPlanVersionRequest` validate key `revision`, nhưng `PlanApprovalController::reject()` lại đọc `$data['expected_revision']`. Ghi nhận để theo dõi và tránh lặp lại ở Sprint 2 (chưa sửa trong `T02`).
4. **Giới hạn kiểm thử hiện có:** `(Đã xác nhận)` Bộ kiểm thử `SUB-MF-01` tập trung vào luồng Submit/Approve/Publish bằng HTTP Kernel + SQLite in-memory; chưa thấy test HTTP cho `Reject` hoặc test đầy đủ các case chưa đăng nhập / tắt module (`404`).

---

## 5. Danh sách câu hỏi cần Leader chốt (`T01` / `T03` / `T04`) trước `T05` & `T07`

1. **Thống nhất tên bảng Sprint 2:** Dùng tiền tố `sub_` (`sub_contracts` / `sub_subscriptions`) hay tên trong `LTW_Group_Chien1.pdf` (`contracts`, `contract_term_snapshots`, ...)?
2. **Nguồn khách hàng & xác minh:** `customer_id` tham chiếu `users.id` hay bảng nào? Tiêu chí "khách đã xác minh" lưu ở đâu?
3. **Điều kiện chọn gói:** Gói hợp lệ cần kiểm tra những điều kiện nào, xử lý ra sao khi `effective_to` null?
4. **Snapshot điều khoản (`T05`):** Cần lưu chính xác những trường nào và tạo snapshot ở bước nào (tạo nháp, xác nhận hay kích hoạt)?
5. **Bằng chứng xác nhận/ký:** Lưu dưới dạng nào (mã xác nhận, thời điểm, người xác nhận, tài liệu/kênh)?
6. **Điều kiện kích hoạt & Khoản thu đầu:** Khi `Invoicing`/cổng thu chưa sẵn sàng, điều kiện kích hoạt kiểm tra gì và trạng thái chờ (`pending`) biểu diễn thế nào?
7. **Vòng đời & Phân quyền (`T01`, `T04`):** Các trạng thái hợp đồng, chuyển trạng thái hợp lệ và ma trận quyền Tạo / Xem / Xác nhận / Kích hoạt.
8. **Audit:** Dùng chung `sub_audits` hay tạo bảng `contract_audit_logs` riêng?
9. **Idempotency:** Khóa `Idempotency-Key` tạo ở client hay server, phạm vi unique theo `(user/contract/endpoint)` và payload trả về khi replay?

---

## Tài liệu đối chiếu
- `Modules/Subscriptions/REQUIREMENTS.md` & `Modules/Subscriptions/CUSTOMIZATION.md`
- `Modules/Subscriptions/Database/Migrations/2026_12_24_000001_create_sub_plan_tables.php`
- `Modules/Subscriptions/Database/Migrations/2026_12_25_220315_add_approval_metadata_to_sub_plan_versions_table.php`
- `Modules/Subscriptions/Config/options.php`, `Enums/`, `Models/`, `Services/`, `Repositories/`, `Http/`, `Routes/`, `Database/Seeders/`, `Tests/`
- `LTW_taiLieuTongHop.pdf` (`REQUIREMENTS.md`, `CUSTOMIZATION_GUIDE.md`, `IMPLEMENTATION_AUDIT.md`) & `LTW_Group_Chien1.pdf`
