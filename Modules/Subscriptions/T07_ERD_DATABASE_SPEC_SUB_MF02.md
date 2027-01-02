# T07 — ERD & Database Specification
## SUB-MF-02 | Ký và kích hoạt hợp đồng đăng ký

- **Phân hệ:** `Modules/Subscriptions`
- **Người phụ trách:** Member Database — Ngân
- **Trạng thái:** Đề xuất để Leader/Backend review; chưa phải schema được duyệt và chưa phải migration.
- **Đầu ra T07:** ERD, đặc tả các bảng thuộc phạm vi và thiết kế khóa/ràng buộc.
- **Nguồn ERD:** Mã Mermaid bên dưới; chỉnh sửa sơ đồ bằng cách cập nhật mã này.

## 1. ERD tổng thể

```mermaid
erDiagram
    %% MF-01: existing source tables from the current migration
    SUB_PLANS ||--o{ SUB_PLAN_VERSIONS : has_versions
    SUB_PLAN_VERSIONS ||--o{ SUB_PLAN_ENTITLEMENTS : has_entitlements

    %% MF-02: proposed contract/subscription tables and physical relations
    SUB_PLANS ||--o{ SUB_SUBSCRIPTIONS : selected_plan
    SUB_PLAN_VERSIONS ||--o{ SUB_SUBSCRIPTIONS : selected_version
    SUB_SUBSCRIPTIONS ||--|| SUB_CONTRACT_TERM_SNAPSHOTS : initial_terms
    SUB_PLAN_VERSIONS ||--o{ SUB_CONTRACT_TERM_SNAPSHOTS : snapshot_source
    SUB_SUBSCRIPTIONS ||--o{ SUB_CONTRACT_CONFIRMATIONS : confirmations
    SUB_SUBSCRIPTIONS ||--o{ SUB_IDEMPOTENCY_KEYS : idempotency_records

    %% Billing schedule relationship is shown as a boundary with MF-03
    SUB_SUBSCRIPTIONS ||--o{ SUB_BILLING_PERIODS : billing_schedule

    %% Shared MF-01 audit table; entity_type/entity_id is logical, not an FK
    SUB_PLANS {
        bigint id PK
        string code UK
        string name
        string status
        bigint active_version_id "Indexed in MF-01; not a physical FK"
    }
    SUB_PLAN_VERSIONS {
        bigint id PK
        bigint plan_id FK
        int version_no
        string status
        decimal price "Nullable in source schema for Draft"
        string currency
        string billing_cycle
    }
    SUB_PLAN_ENTITLEMENTS {
        bigint id PK
        bigint plan_version_id FK
        string code
        string name
        string limit_value "Nullable in source schema"
        string unit "Nullable in source schema"
    }
    SUB_SUBSCRIPTIONS {
        bigint id PK
        external_id customer_id "Type must match CRM/Sales; no FK yet"
        bigint plan_id FK
        bigint plan_version_id FK
        date start_date
        date end_date
        string status
        int revision
    }
    SUB_CONTRACT_TERM_SNAPSHOTS {
        bigint id PK
        bigint subscription_id FK, UK
        bigint plan_version_id FK
        decimal price
        string currency
        string billing_cycle
        json entitlements_snapshot
        timestamp captured_at
    }
    SUB_CONTRACT_CONFIRMATIONS {
        bigint id PK
        bigint subscription_id FK
        string confirmation_type
        string actor_type
        string actor_reference
        string confirmation_method
        timestamp confirmed_at
        string evidence_source
        string evidence_reference
    }
    SUB_IDEMPOTENCY_KEYS {
        bigint id PK
        string operation
        string scope_type
        string scope_key
        string idempotency_key
        string request_hash
        bigint subscription_id FK
        timestamp processed_at
    }
    SUB_BILLING_PERIODS {
        bigint id PK
        bigint subscription_id FK
        string billing_period_key
    }
    SUB_AUDITS {
        bigint id PK
        string entity_type
        bigint entity_id
        string action
        timestamp created_at
    }
```

**Cách đọc ERD:** `external_id` ở thuộc tính `customer_id` chỉ là nhãn biểu thị external reference chưa chốt kiểu DB; không dùng nó làm kiểu migration cho đến khi CRM/Sales xác nhận. Các đường nối liền biểu thị quan hệ FK vật lý đang có hoặc được đề xuất. `SUB_AUDITS` được đặt cạnh ERD để chỉ rõ bảng dùng chung; `entity_type` + `entity_id` là liên kết polymorphic logic, không phải FK tới từng bảng nghiệp vụ. `customer_id` là external reference; không vẽ FK sang CRM/Sales khi chưa xác nhận bảng đích và kiểu khóa. `SUB_BILLING_PERIODS` được thể hiện ở mức quan hệ/lịch thu tối thiểu theo định hướng trên `main`; phần đặc tả chi tiết kỳ thu thuộc MF-03.

## 2. Chuẩn kỹ thuật và bảng MF-01 tái sử dụng

### 2.1. Chuẩn áp dụng

Dùng Laravel Schema Builder và kiểu dữ liệu tương thích MySQL, PostgreSQL, SQL Server; không dùng DB `ENUM` (dùng `string` kết hợp PHP Enum); tiền dùng `decimal(15,2)`, không dùng `float`, làm tròn `ROUND_HALF_UP`; tên FK/index dưới 64 ký tự. Constraint và migration thực thi chỉ được chốt sau review và kiểm tra trên DBMS mục tiêu.

### 2.2. Bảng MF-01 hiện có

| Bảng | Field liên quan | Khóa/quan hệ hiện có trên `main` |
|---|---|---|
| `sub_plans` | `id`, `code`, `name`, `status`, `active_version_id` | PK `id`; UNIQUE `code`. `active_version_id` hiện có index, **không phải FK vật lý** trong migration MF-01. |
| `sub_plan_versions` | `id`, `plan_id`, `version_no`, `status`, `price`, `currency`, `billing_cycle`, `effective_from`, `effective_to`, `renewal_policy`, `pause_policy` | FK `plan_id` → `sub_plans.id`; UNIQUE `(plan_id, version_no)`. Migration hiện tại dùng `CASCADE` cho FK này. `price` nullable ở schema nguồn để Draft có thể tồn tại. |
| `sub_plan_entitlements` | `id`, `plan_version_id`, `code`, `name`, `limit_value`, `unit` | FK `plan_version_id` → `sub_plan_versions.id`; UNIQUE `(plan_version_id, code)`. Migration hiện tại dùng `CASCADE`; `limit_value` và `unit` nullable ở nguồn. |
| `sub_audits` | `id`, `entity_type`, `entity_id`, `action`, `before_state`, `after_state`, `reason`, `actor_id`, `created_at` | Bảng audit dùng chung. `entity_type` + `entity_id` là liên kết polymorphic logic, không có FK tới từng entity. |

`sub_plan_approvals` thuộc lịch sử trình duyệt/phê duyệt version của MF-01; không phải bảng con của hợp đồng MF-02 nên không vẽ quan hệ trực tiếp trong ERD này.

## 3. Đặc tả các bảng MF-02

### 3.1. `sub_subscriptions` — hồ sơ hợp đồng/đăng ký

| Cột | Kiểu đề xuất | Null/ràng buộc | Ý nghĩa |
|---|---|---|---|
| `id` | `bigIncrements` | PK, NOT NULL | Định danh hồ sơ. |
| `customer_id` | Theo kiểu PK CRM/Sales | NOT NULL | External reference; kiểu cột phải khớp nguồn sau khi CRM/Sales xác nhận. Không mặc định là `users.id`. |
| `plan_id` | `unsignedBigInteger` | FK, NOT NULL | → `sub_plans.id`. |
| `plan_version_id` | `unsignedBigInteger` | FK, NOT NULL | → `sub_plan_versions.id`; Service phải kiểm tra version thuộc đúng plan. |
| `start_date` | `date` | NOT NULL | Ngày bắt đầu hợp đồng. |
| `end_date` | `date` | NOT NULL theo đề xuất cơ sở | Tài liệu đầu vào SUB-MF-02 nêu start/end. Chỉ chuyển nullable nếu chủ nghiệp vụ xác nhận có hợp đồng không thời hạn. |
| `status` | `string(30)` | NOT NULL | String; tên trạng thái/transition do T08 và Leader thống nhất. Chưa khóa default ở T07. |
| `revision` | `unsignedInteger` | NOT NULL, default `1` | Revision khởi tạo; quy tắc cập nhật/xung đột thuộc T09/Backend. |
| `created_at`, `updated_at` | Laravel timestamps | Theo convention | Thời điểm tạo/cập nhật hồ sơ. |

### 3.2. `sub_contract_term_snapshots` — snapshot điều khoản ban đầu

| Cột | Kiểu đề xuất | Null/ràng buộc | Ý nghĩa |
|---|---|---|---|
| `id` | `bigIncrements` | PK, NOT NULL | Định danh snapshot. |
| `subscription_id` | `unsignedBigInteger` | FK, NOT NULL, UNIQUE | Mỗi subscription có một snapshot điều khoản ban đầu theo phương án 1:1. |
| `plan_version_id` | `unsignedBigInteger` | FK, NOT NULL | Version nguồn được chụp; giữ khóa truy vết theo T05. |
| `price` | `decimal(15,2)` | NOT NULL | Copy từ version nguồn; không tạo snapshot hợp lệ nếu giá nguồn còn NULL. |
| `currency` | `string(3)` | NOT NULL | Copy đúng currency từ version nguồn, không tự áp default riêng. |
| `billing_cycle` | `string(20)` | NOT NULL | Copy đúng chu kỳ từ version nguồn. |
| `entitlements_snapshot` | `json` | NOT NULL | Chụp đúng bốn field quyền lợi: `code`, `name`, `limit_value`, `unit`. Không có quyền lợi thì lưu `[]`. |
| `captured_at` | `timestamp` | NOT NULL | Thời điểm tạo snapshot. |
| `created_at` | Laravel timestamp | Theo convention | Thời điểm ghi bản ghi. |

**Ràng buộc đề xuất:** `UNIQUE(subscription_id)`, tạo quan hệ 1:1 với hồ sơ. T05 đặc tả snapshot điều khoản ban đầu theo `contract_id` UNIQUE; T07 dùng tên vật lý `subscription_id` để khớp bảng `sub_subscriptions` trên main. Bỏ `snapshot_no` khỏi phương án này. Nếu MF-04 cần lưu các lần thay đổi điều khoản, Leader/BE cần quyết định mô hình lịch sử riêng; không tự mở rộng quan hệ MF-02 thành 1:N.

**Quy tắc ánh xạ entitlement:** giữ nguyên giá trị và kiểu nguồn: `code` là string tối đa 80 ký tự; `name` tối đa 150 ký tự; `limit_value` là `string|null` tối đa 100 ký tự; `unit` là `string|null` tối đa 40 ký tự. Không ép `limit_value` thành số và không tự chuyển NULL thành giá trị khác. Không có quyền lợi thì lưu `[]`.

### 3.3. `sub_contract_confirmations` — bằng chứng xác nhận/ký

| Cột | Kiểu đề xuất | Null/ràng buộc | Ý nghĩa |
|---|---|---|---|
| `id` | `bigIncrements` | PK, NOT NULL | Định danh sự kiện xác nhận. |
| `subscription_id` | `unsignedBigInteger` | FK, NOT NULL | → `sub_subscriptions.id`. |
| `confirmation_type` | `string(30)` | NOT NULL | Loại sự kiện; danh mục giá trị chờ Leader/Backend thống nhất. |
| `actor_type` | `string(30)` | NOT NULL | Loại chủ thể thực hiện xác nhận. |
| `actor_reference` | `string(100)` | NOT NULL | Mã chủ thể tại nguồn identity; không FK khi chưa có mapping. Độ dài/format cần đối chiếu nguồn. |
| `confirmation_method` | `string(30)` | NULL | Phương thức/kênh xác nhận; danh mục giá trị chờ chốt. |
| `confirmed_at` | `timestamp` | NOT NULL | Thời điểm xác nhận thực tế. |
| `evidence_source` | `string(60)` | NULL | Nguồn lưu/ghi nhận bằng chứng; giá trị và độ dài cần Backend xác nhận. |
| `evidence_reference` | `string(100)` | NULL | Mã tham chiếu bằng chứng; không lưu file/chữ ký thô trong bảng này. |
| `created_at` | Laravel timestamp | Theo convention | Thời điểm ghi nhận vào hệ thống. |

Quan hệ 1:N là phương án để lưu các sự kiện xác nhận riêng biệt. Chưa đặt UNIQUE trên `subscription_id`, `confirmation_type` hoặc evidence reference khi chưa có quy tắc nghiệp vụ được duyệt. Nếu nguồn bằng chứng do Sign/Documents sở hữu, chỉ lưu external reference; chưa tạo FK liên phân hệ. **Không mặc định sự kiện ký hợp đồng đồng nghĩa với bằng chứng đã thu khoản đầu hoặc đã có ủy quyền thanh toán.** Leader/Backend cần xác nhận `confirmation_type` và mô hình evidence có bao gồm các căn cứ kích hoạt này hay cần tham chiếu một nguồn nghiệp vụ khác.

### 3.4. `sub_idempotency_keys` — chống xử lý trùng

| Cột | Kiểu đề xuất | Null/ràng buộc | Ý nghĩa |
|---|---|---|---|
| `id` | `bigIncrements` | PK, NOT NULL | Định danh record idempotency. |
| `operation` | `string(40)` | NOT NULL | Thao tác, ví dụ create/activate; mã chính thức do T10/Backend chốt. |
| `scope_type` | `string(30)` | NOT NULL | Loại caller scope do Backend xác định từ principal đã xác thực. |
| `scope_key` | `string(100)` | NOT NULL | Định danh caller trong scope; không tin giá trị scope tùy ý từ client. |
| `idempotency_key` | `string(100)` | NOT NULL | Key theo API Contract; độ dài cuối cùng do T10 chốt. |
| `request_hash` | `string(64)` | NOT NULL | Hash payload chuẩn hóa phía server; thuật toán/format do T10 chốt. |
| `subscription_id` | `unsignedBigInteger` | FK, NOT NULL | → `sub_subscriptions.id`, resource gắn với request đã được ghi nhận. |
| `processed_at` | `timestamp` | NOT NULL | Thời điểm xử lý được ghi nhận. |
| `created_at` | Laravel timestamp | Theo convention | Thời điểm tạo record. |

**UNIQUE đề xuất:** `(operation, scope_type, scope_key, idempotency_key)`. Với operation tạo mới, record idempotency được ghi sau khi đã có `subscription_id`, trong cùng transaction với hồ sơ; nếu transaction thất bại thì rollback cả hai. Quy tắc replay, mismatch hash, response và retention thuộc API Contract/T10 và Backend, không khóa trong T07.

## 4. Khóa và constraint chính

| Bảng | Loại | Cột/đích | Trạng thái |
|---|---|---|---|
| `sub_subscriptions` | FK | `plan_id` → `sub_plans.id` | Đề xuất cho MF-02. |
| `sub_subscriptions` | FK | `plan_version_id` → `sub_plan_versions.id` | Đề xuất cho MF-02; Service kiểm tra version thuộc `plan_id`. |
| `sub_contract_term_snapshots` | FK + UNIQUE | `subscription_id` → `sub_subscriptions.id` | Đề xuất; UNIQUE đơn để bảo đảm snapshot ban đầu 1:1. |
| `sub_contract_term_snapshots` | FK | `plan_version_id` → `sub_plan_versions.id` | Đề xuất; giữ truy vết version nguồn. |
| `sub_contract_confirmations` | FK | `subscription_id` → `sub_subscriptions.id` | Đề xuất. |
| `sub_idempotency_keys` | FK | `subscription_id` → `sub_subscriptions.id` | Đề xuất; record được ghi sau khi tạo resource trong cùng transaction. |
| `sub_idempotency_keys` | UNIQUE | `(operation, scope_type, scope_key, idempotency_key)` | Đề xuất; business key chống xử lý trùng. |
| `sub_billing_periods` | FK + UNIQUE | `subscription_id`; `(subscription_id, billing_period_key)` | Quy ước được `CUSTOMIZATION.md` định hướng; phần bảng/kỳ thu chi tiết cần MF-03 xác nhận. Không khẳng định đã có migration. |

**Delete policy đề xuất cho FK MF-02:** Không cascade xóa hợp đồng, snapshot, confirmation hoặc kỳ thu đã phát sinh. Dùng `RESTRICT`/`NO ACTION` theo cách triển khai tương thích driver và retention policy được duyệt. Đây là đề xuất cho quan hệ mới, không thay đổi mô tả FK MF-01 hiện hữu đang dùng `CASCADE`.

**Invariant cần kiểm tra ở Service:** Hai FK `plan_id` và `plan_version_id` chỉ xác nhận hai bản ghi đều tồn tại; chúng không tự bảo đảm version thuộc đúng plan. Backend phải xác minh `sub_plan_versions.plan_id` khớp `sub_subscriptions.plan_id` trong luồng tạo hợp đồng.

**Index phụ:** T07 không đề xuất hàng loạt index truy vấn khi chưa có query/workload cụ thể. T13/Backend cần rà soát index do FK/UNIQUE tạo ra và bổ sung index phụ khi có truy vấn thực tế chứng minh nhu cầu; tên index/FK dưới 64 ký tự.

## 5. Các điểm cần Leader/Backend xác nhận

1. **Tên bảng vật lý:** giữ `sub_subscriptions` theo `CUSTOMIZATION.md` trên main; “contract” là thuật ngữ nghiệp vụ/API.
2. **Customer:** kiểu PK của `customer_id`, nguồn kiểm tra verified và contract CRM/Sales.
3. **Thời hạn:** `end_date` đang đề xuất NOT NULL theo dữ liệu start/end của nghiệp vụ; chỉ đổi nullable nếu chủ nghiệp vụ xác nhận hỗ trợ hợp đồng không thời hạn.
4. **Confirmation/evidence:** danh mục `confirmation_type`, `actor_type`, `confirmation_method`; identity mapping; `evidence_source`/`evidence_reference` và nguồn sở hữu chứng từ.
5. **Snapshot mở rộng:** T02_REUSE_NOTES có đề cập chụp policy từ `sub_plan_versions`; T05_REVIEW lại đánh dấu `renewal_policy`/`pause_policy` là chờ xác nhận, còn `plan_code`, `plan_name`, `version_no` là metadata đề xuất. Bản hiện tại không đưa các field này vào core; Leader/Backend xác nhận field nào thực sự là điều khoản phải bảo toàn/hiển thị.
6. **Idempotency:** caller scope, độ dài key, thuật toán hash, replay/mismatch response và retention do T10/Backend chốt.
7. **Billing period:** xác định `billing_period_key` đã đại diện đủ một nghĩa vụ thu theo kỳ và loại thu chưa; không tự thêm `charge_type` khi MF-03 chưa chốt.
8. **Delete policy/index:** xác nhận hành vi FK và index cuối cùng tại T13 trên MySQL, PostgreSQL và SQL Server.

## 6. Căn cứ và ranh giới bàn giao

- **`LTW_Group_Chien1.pdf`:** p.13 (prefix `sub_`, Multi-DBMS, không DB ENUM, `sub_audits`, tiền); p.15–16 (đầu vào T05/T06, đầu ra T07 là ERD + spec bảng + constraint, Gate 3 trước T13); p.17–18 (validation khách/gói, snapshot, căn cứ kích hoạt, idempotency/audit và kiểm thử).
- **`LTW_taiLieuTongHop.pdf`:** p.28–33 (dữ liệu hợp đồng, luồng MF-02/MF-03, CRM/Sales và Invoicing); p.34–37 (policy chưa có căn cứ không được tự suy diễn, SUB-RQ-CORE-02/03); p.57–58 (Multi-DBMS/Schema Builder); p.96 (unique, transaction, audit, revision, lock và duplicate delivery).
- **Tài liệu/code trên main:** `Modules/Subscriptions/CUSTOMIZATION.md`, `REQUIREMENTS.md`, `T02_REUSE_NOTES.md`, `T05_TERM_SNAPSHOT_SPEC.md`, `T05_TERM_SNAPSHOT_SPEC_REVIEW.md` và migration MF-01.

**Ranh giới:** T07 bàn giao ERD, database specification và constraint design. State Machine thuộc T08; transaction/locking thuộc T09; API/idempotency contract thuộc T10; test case thuộc T12; migration/index/seeder thuộc T13; validation và xử lý nghiệp vụ thuộc T16. Chi tiết invoice, payment reconciliation, scheduler/retry thuộc MF-03; thay đổi gói/điều khoản sau ký thuộc MF-04. Các phần này không được xem là đã hoàn thành hoặc được duyệt chỉ vì được nhắc trong T07.
