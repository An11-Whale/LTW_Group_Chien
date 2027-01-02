# T05 — Rà soát và đặc tả Field Snapshot điều khoản (`SUB-MF-02`)

- **Phân hệ:** `Modules/Subscriptions`
- **Sprint:** Sprint 2 — `SUB-MF-02` (Ký và kích hoạt hợp đồng đăng ký)
- **Mã công việc:** `T05` (Giai đoạn 2 — phần DB) · **Vai trò:** Member 3 — Database (Ngân)
- **Đầu vào đối chiếu:**
  - `T01`: [SUB_MF_02_SCOPE_AND_PERMISSIONS.md](SUB_MF_02_SCOPE_AND_PERMISSIONS.md)
  - `T02`: [T02_REUSE_NOTES.md](T02_REUSE_NOTES.md)
  - `T04`: [SUB_MF_02_BR_AND_ACTIVITY_DIAGRAM.md](SUB_MF_02_BR_AND_ACTIVITY_DIAGRAM.md) (`BR-01` .. `BR-06`)
  - Schema `SUB-MF-01`: `2026_12_24_000001_create_sub_plan_tables.php`, `BillingCycle.php`, `Config/options.php`
- **Trạng thái:** **Bản đề xuất hoàn chỉnh (Proposal-first)** — đã hoàn thiện phương án kỹ thuật có căn cứ để làm đầu vào cho `T07` và trình Leader review/duyệt.

---

## 1. Phạm vi & Căn cứ nghiệp vụ

### 1.1. Phạm vi `T05`
`T05` chỉ đặc tả dữ liệu **bản chụp điều khoản gói** áp dụng cho hợp đồng. Không thay thế thiết kế các bảng khác của `SUB-MF-02` (`contracts`/`sub_contracts`, `contract_confirmations`, `contract_audit_logs`/`sub_audits`, `idempotency_keys`, lịch kỳ thu phí).

### 1.2. Căn cứ nghiệp vụ đã xác nhận
1. `SUB-MF-02` & `SUB-AC-02`: cần gói hiệu lực và khách đã xác minh; chưa đạt điều kiện kích hoạt thì không cấp quyền hoạt động.
2. `SUB-RQ-CORE-02`: đầu vào gồm Customer, Plan Version, `start`/`end` và điều kiện chấp thuận; kích hoạt idempotent.
3. `T04` / `BR-02`: khi tạo hợp đồng (`Draft`), lưu snapshot **giá, chu kỳ (`billing_cycle`) và quyền lợi (`entitlements`)** theo đúng `plan_version_id`; đổi giá ở version sau không ảnh hưởng hợp đồng đã lập.
4. `T01` / Scope: ghi nhận `start_date`, `end_date`, chu kỳ và điều kiện đi kèm khi tạo hợp đồng.

---

## 2. Đối chiếu Schema nguồn `SUB-MF-01` trên `main`

| Bảng nguồn | Field thực tế | Kiểu / Ràng buộc thực tế | Lưu ý khi chụp Snapshot |
| :--- | :--- | :--- | :--- |
| `sub_plans` | `id`, `code`, `name` | `id`; `code` `string(60)` unique; `name` `string(150)` | `code`/`name` có thể chụp để giữ tên gói lịch sử (không bắt buộc trong `BR-02`). |
| `sub_plan_versions` | `id`, `plan_id`, `version_no`, `status` | `plan_id` FK → `sub_plans`; `version_no` `unsignedInteger`; `status` `string(30)` | `plan_version_id` là khóa truy vết phiên bản nguồn bắt buộc. |
| `sub_plan_versions` | `price` | `decimal(15,2)`, **nullable** trong DB nguồn | Bản nháp cho phép `NULL`, nhưng snapshot hợp đồng lập từ version `published` (`BR-01`) phải có `price` **NOT NULL**. |
| `sub_plan_versions` | `currency` | `string(3)`, default `'VND'` | Copy đúng `currency` của version (`VND`, `USD`), không tự áp default độc lập. |
| `sub_plan_versions` | `billing_cycle` | `string(20)`, default `'month'` | Copy giá trị thực tế (`day`, `month`, `year` — PHP Enum `BillingCycle`, không dùng `DB ENUM`). |
| `sub_plan_versions` | `effective_from`, `effective_to` | `date`, nullable | Là khoảng hiệu lực của *phiên bản gói* (dùng check `BR-01`), **không** phải thời hạn hợp đồng (`start_date`/`end_date`). |
| `sub_plan_versions` | `renewal_policy`, `pause_policy` | `text`, nullable | Có thể là "điều kiện đi kèm" (`T01`); đưa vào snapshot hay không cần Leader/BE chốt. |
| `sub_plan_entitlements` | `code`, `name`, `limit_value`, `unit` | `code` `string(80)`; `name` `string(150)`; `limit_value` `string(100)` nullable; `unit` `string(40)` nullable | 4 field ánh xạ vào snapshot quyền lợi; giữ `limit_value` kiểu `string`, không ép sang số. |

---

## 3. Đề xuất cấu trúc bảng Snapshot điều khoản

### 3.1. Tên bảng
- **Tên tạm đề xuất:** `sub_contract_term_snapshots` (tuân thủ quy tắc tiền tố `sub_` của phân hệ).
- **Phương án đề xuất tại T07:** Dùng tiền tố `sub_` theo chuẩn kỹ thuật và định hướng `CUSTOMIZATION.md`; chờ Leader xác nhận tên vật lý.

### 3.2. Danh sách Field

| STT | Tên field | Kiểu dữ liệu (Multi-DBMS) | Null? | Phân loại | Nguồn / Quy tắc |
| :---: | :--- | :--- | :---: | :--- | :--- |
| 1 | `id` | `bigIncrements` | Không | Cốt lõi | PK của snapshot. |
| 2 | `subscription_id` | `unsignedBigInteger` | Không | Cốt lõi | Tên cột vật lý đề xuất; FK → `sub_subscriptions.id`; `UNIQUE` đảm bảo mỗi subscription có tối đa 1 snapshot điều khoản ban đầu (1–1). `contract_id` trong bản mô tả nghiệp vụ trước đây được ánh xạ sang cột này. |
| 3 | `plan_version_id` | `unsignedBigInteger` | Không | Cốt lõi | FK → `sub_plan_versions.id`; định danh version nguồn đã chụp. |
| 4 | `price` | `decimal(15,2)` | Không | Cốt lõi | Copy từ `sub_plan_versions.price`; không dùng `float`; từ chối nếu giá nguồn `NULL`. |
| 5 | `currency` | `string(3)` | Không | Cốt lõi | Copy nguyên giá trị từ version nguồn. |
| 6 | `billing_cycle` | `string(20)` | Không | Cốt lõi | Copy từ version nguồn (`day`, `month`, `year`). |
| 7 | `entitlements_snapshot` | `json` | Không | Cốt lõi | Mảng JSON chụp từ `sub_plan_entitlements`; không có quyền lợi thì lưu `[]`, không lưu `NULL`. |
| 8 | `captured_at` | `timestamp` | Không | Đề xuất kỹ thuật | Thời điểm hệ thống tạo snapshot (thống nhất múi giờ/UTC với BE). |
| 9 | `plan_id` | `unsignedBigInteger` | — | Chờ xác nhận | Có thể suy ra từ `plan_version_id`; chỉ thêm nếu cần truy vấn trực tiếp. |
| 10 | `plan_code` | `string(60)` | — | Đề xuất | Copy từ `sub_plans.code` để giữ mã gói lịch sử. |
| 11 | `plan_name` | `string(150)` | — | Đề xuất | Copy từ `sub_plans.name` để giữ tên gói lịch sử. |
| 12 | `version_no` | `unsignedInteger` | — | Đề xuất | Copy từ `sub_plan_versions.version_no` để hiển thị lịch sử thuận tiện. |
| 13 | `renewal_policy` | `text` | Có | Chờ xác nhận | Copy từ `sub_plan_versions.renewal_policy` nếu Leader/BE chốt bảo toàn điều kiện này. |
| 14 | `pause_policy` | `text` | Có | Chờ xác nhận | Copy từ `sub_plan_versions.pause_policy` nếu Leader/BE chốt bảo toàn điều kiện này. |

**Các field KHÔNG đưa vào bảng snapshot cốt lõi:**
- `start_date`, `end_date`: thời hạn hợp đồng, đặt ở bảng hợp đồng (`contracts`/`sub_contracts`).
- `effective_from`, `effective_to`: hiệu lực của `plan_version` (`BR-01`), không đặt trùng/lẫn với thời hạn hợp đồng.
- `customer_id`, thông tin xác nhận/ký, khoản thu đầu: lưu ở bảng hợp đồng / xác nhận / đối soát thu.
- `snapshot_hash`: chưa có trong `BR-01..BR-06` hay `SUB-RQ-CORE-02`, không tự thêm nếu chưa được Leader/BE yêu cầu.

---

## 4. Cấu trúc JSON của `entitlements_snapshot`

```json
[
  {
    "code": "max_users",
    "name": "Số người dùng tối đa",
    "limit_value": "20",
    "unit": "user"
  }
]
```
- Map đúng 4 cột `code` (`max 80`), `name` (`max 150`), `limit_value` (`string|null`, `max 100`), `unit` (`string|null`, `max 40`); danh sách rỗng lưu `[]`.

---

## 5. Ràng buộc Khóa & Chỉ mục (Multi-DBMS < 64 ký tự)

- `UNIQUE` trên `subscription_id`: `sub_cts_subscription_uq`
- `FOREIGN KEY` trên `subscription_id` → `sub_subscriptions.id`: `sub_cts_subscription_fk`
- `FOREIGN KEY` trên `plan_version_id` → `sub_plan_versions.id`: `sub_cts_plan_ver_fk`
- `INDEX` trên `plan_version_id`: `sub_cts_plan_ver_idx` (nếu DB chưa tự tạo index cho FK)
- **Nguyên tắc xóa:** **Không** dùng `cascadeOnDelete` từ `sub_plan_versions` sang snapshot để tránh mất điều khoản lịch sử khi xóa gói/version; đề xuất `RESTRICT / NO ACTION`.

---

## 6. Thời điểm tạo, Bất biến & Quyết định đề xuất trình Leader duyệt

1. **Tạo cùng `Draft`:** Tạo hợp đồng `Draft` và snapshot trong cùng `DB::transaction()`, đọc giá/chu kỳ/quyền lợi trực tiếp từ DB qua `plan_version_id` (không tin payload từ client).
2. **Các phương án đề xuất tại `T07` (chưa được duyệt):**
   - **Tên bảng:** Đề xuất `sub_contract_term_snapshots`, dùng tiền tố `sub_` theo chuẩn kỹ thuật và định hướng trên main.
   - **Trường snapshot:** T05 xác định các trường cốt lõi gồm `plan_version_id`, `price`, `currency`, `billing_cycle`, `entitlements_snapshot`, `captured_at`. Các metadata `plan_id`, `plan_code`, `plan_name`, `version_no` và policy `renewal_policy`, `pause_policy` là phương án mở rộng, chưa đưa vào cấu trúc cốt lõi của T07.
   - **Mốc bất biến:** Đề xuất bảo toàn snapshot sau khi hợp đồng được xác nhận; trạng thái và thời điểm khóa cụ thể cần thống nhất với T08/Backend.
   - **Khách hàng:** Lưu `customer_id` theo kiểu PK do CRM/Sales xác nhận; chưa mặc định `unsignedBigInteger`, chưa đặt FK cứng khi chưa xác định bảng đích và kiểu khóa.
