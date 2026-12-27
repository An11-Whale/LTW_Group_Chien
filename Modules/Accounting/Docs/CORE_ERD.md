# THIẾT KẾ ERD VÀ DỮ LIỆU LÕI DÙNG CHUNG – PHÂN HỆ ACCOUNTING

- **Phiên bản:** 0.1 (Tuần 1 – Chốt nền tảng & G0)
- **Người phụ trách:** Thành viên 1 (Leader)
- **Phạm vi:** Các thực thể dữ liệu lõi dùng chung cho toàn phân hệ Accounting (`ACC-MF-01` đến `ACC-MF-07`)
- **Trạng thái:** Dự thảo thiết kế – Các chính sách kế toán chi tiết giữ `Pending G0`

---

## 1. Nguyên tắc thiết kế cơ sở dữ liệu (Bắt buộc cho 5 thành viên)

1. **Tiền tố bảng thống nhất:** Toàn bộ bảng nghiệp vụ thật của phân hệ dùng tiền tố `acc_` (tuyệt đối không dùng bảng `training_*`).
2. **Khả chuyển đa hệ quản trị (MySQL / PostgreSQL / SQL Server):**
   - Không dùng kiểu `ENUM` ở tầng DB → dùng `string(30)` kết hợp hằng số/Enum ở PHP.
   - Tên index và khóa ngoại tường minh, ngắn gọn (`< 64` ký tự).
   - Dùng Laravel Schema Builder & Eloquent, không dùng Raw SQL đặc thù một DBMS.
3. **Tiền tệ chính xác:** Tuyệt đối không dùng `float`/`double`. Thống nhất dùng `decimal(18, 2)` với làm tròn `half-up` và `tolerance = 0.00` (đồng bộ với `APPROVAL.md` và `App\Training\FixedPoint`, chờ xác nhận G0).
4. **Kiểm soát đồng thời & chống trùng lặp:**
   - Các bảng chứng từ có trạng thái phải có cột `version` (`unsignedInteger`, mặc định `1`) cho optimistic locking.
   - Các thao tác ghi nhận từ nguồn ngoài hoặc gửi duyệt phải có `idempotency_key` kèm `unique` index.
5. **Bất biến & truy vết:** Không xóa cứng (`DELETE`) bút toán đã ghi sổ hoặc kỳ đã khóa; mọi thay đổi nhạy cảm ghi nhận vào `acc_audit_logs`.

---

## 2. Sơ đồ ERD dữ liệu lõi và điểm nối các luồng

```mermaid
erDiagram
    acc_entities ||--o{ acc_accounts : "sở hữu"
    acc_entities ||--o{ acc_periods : "quản lý"
    acc_entities ||--o{ acc_journal_entries : "phát sinh"
    acc_periods ||--o{ acc_journal_entries : "thuộc kỳ"
    acc_journal_entries ||--|{ acc_journal_lines : "gồm các dòng Nợ/Có"
    acc_accounts ||--o{ acc_journal_lines : "hạch toán vào"
    acc_entities ||--o{ acc_audit_logs : "truy vết"
    acc_periods ||--o{ acc_period_snapshots : "chụp số liệu khi khóa"
    acc_entities ||--o{ acc_ai_predictions : "chạy dự đoán AI"

    acc_entities {
        bigint id PK
        string code UK
        string name
        string base_currency
        string timezone
        boolean is_active
        timestamp created_at
    }

    acc_accounts {
        bigint id PK
        bigint entity_id FK
        string code
        string name
        string account_type
        bigint parent_id FK
        boolean is_postable
        boolean is_active
    }

    acc_periods {
        bigint id PK
        bigint entity_id FK
        string code
        date start_date
        date end_date
        string status
        unsignedInt version
        bigint closed_by FK
        timestamp closed_at
    }

    acc_journal_entries {
        bigint id PK
        bigint entity_id FK
        bigint period_id FK
        string entry_number
        date posting_date
        string currency
        string status
        string source_module
        string source_id
        unsignedInt source_version
        string idempotency_key
        unsignedInt version
        bigint created_by FK
        bigint approved_by FK
    }

    acc_journal_lines {
        bigint id PK
        bigint journal_entry_id FK
        bigint account_id FK
        string partner_ref
        decimal debit_amount
        decimal credit_amount
        string description
    }

    acc_period_snapshots {
        bigint id PK
        bigint period_id FK
        unsignedInt snapshot_version
        json summary_payload
        string checksum_sha256
        bigint created_by FK
        timestamp created_at
    }

    acc_audit_logs {
        bigint id PK
        bigint entity_id FK
        string auditable_type
        bigint auditable_id
        string action
        json before_state
        json after_state
        string reason
        bigint actor_id FK
        timestamp created_at
    }

    acc_ai_predictions {
        bigint id PK
        bigint entity_id FK
        string task_code
        string status
        string idempotency_key UK
        string model_version
        string checkpoint_sha256
        date cutoff_date
        json input_snapshot
        json output_payload
        bigint requested_by FK
        bigint reviewed_by FK
    }
```

---

## 3. Đặc tả 04 bảng lõi do Thành viên 1 sở hữu

### 3.1. `acc_entities` (Đơn vị kế toán)
- **Mục đích:** Phân tách phạm vi dữ liệu và quyền truy cập theo từng đơn vị kế toán.
- **Trường chính:** `id`, `code` (unique), `name`, `base_currency` (ví dụ `VND`, `USD` – chốt G0), `timezone` (mặc định `Asia/Ho_Chi_Minh`), `is_active`, `timestamps`.

### 3.2. `acc_accounts` (Danh mục tài khoản kế toán)
- **Mục đích:** Lưu sơ đồ tài khoản (Chart of Accounts) theo đơn vị.
- **Trường chính:** `id`, `entity_id` (FK), `code`, `name`, `account_type` (`asset`, `liability`, `equity`, `revenue`, `expense`), `parent_id` (nullable FK), `is_postable` (chỉ tài khoản lá được hạch toán), `is_active`.
- **Ràng buộc:** `unique(entity_id, code)`. Danh mục tài khoản chuẩn cụ thể ghi nhận `Pending G0`.

### 3.3. `acc_periods` (Kỳ kế toán)
- **Mục đích:** Quản lý vòng đời kỳ (`open` → `reconciling` → `closed`) phục vụ `ACC-MF-01..05` và làm mốc `cutoff` cho `ACC-AI-02`.
- **Trường chính:** `id`, `entity_id` (FK), `code` (ví dụ `2026-12`), `start_date`, `end_date`, `status`, `version` (optimistic locking chống ghi sổ lọt vào lúc đang khóa kỳ), `closed_by`, `closed_at`, `reopen_reason`.
- **Ràng buộc:** `unique(entity_id, code)`, kiểm tra không chồng lấn ngày trong cùng `entity_id`.

### 3.4. `acc_audit_logs` (Nhật ký kiểm toán)
- **Mục đích:** Lưu lịch sử chỉ-thêm (append-only) cho mọi thao tác nhạy cảm: duyệt/ghi sổ bút toán, tạo bút toán điều chỉnh, duyệt chi, chốt đối soát, khóa/mở lại kỳ, chấp nhận/từ chối đề nghị AI.
- **Trường chính:** `id`, `entity_id`, `auditable_type`, `auditable_id`, `action`, `before_state` (JSON), `after_state` (JSON), `reason`, `actor_id`, `created_at`.

---

## 4. Ranh giới sở hữu bảng giữa 05 thành viên

| Thành viên | Bảng sở hữu (viết migration ở Tuần 2) | Bảng chỉ được tham chiếu (không tự sửa schema) |
|---|---|---|
| **TV1 (Leader)** | `acc_entities`, `acc_accounts`, `acc_periods`, `acc_period_snapshots`, `acc_audit_logs`, `acc_ai_predictions` | `users`, `roles`, `permissions` (lõi ERP.Core) |
| **TV2 (`MF-01`, `MF-02`)** | `acc_journal_entries`, `acc_journal_lines`, `acc_invoice_postings`, `acc_open_items` (công nợ) | `acc_entities`, `acc_accounts`, `acc_periods`, `acc_audit_logs` |
| **TV3 (`MF-03`, `MF-04`)** | `acc_payment_requests`, `acc_payment_allocations`, `acc_bank_statements`, `acc_bank_statement_lines`, `acc_reconciliations` | `acc_entities`, `acc_journal_entries`, `acc_open_items`, `acc_audit_logs` |
| **TV4 (`AI-01` / `MF-06`)** | Schema bảng dữ liệu huấn luyện/suy luận & hàng đợi riêng cho `ACC-AI-01` (ghi kết quả vào `acc_ai_predictions`) | `acc_bank_statement_lines`, `acc_journal_entries`, `acc_open_items` |
| **TV5 (`AI-02` / `MF-07`)** | Schema chuỗi thu/chi tuần, kịch bản dự báo `acc_cash_forecast_scenarios` (ghi kết quả vào `acc_ai_predictions`) | `acc_entities`, `acc_periods`, `acc_period_snapshots`, `acc_open_items` |

---

## 5. Danh sách điểm phụ thuộc G0 trước khi viết Migration (Tuần 2)

- [ ] Chốt chuẩn hệ thống tài khoản (TT200 / TT133 / IFRS hay danh mục nội bộ).
- [ ] Xác nhận độ chính xác tiền tệ đề xuất `decimal(18, 2)`, làm tròn `half-up` và `tolerance = 0.00`.
- [ ] Chốt cấu trúc phân quyền theo đơn vị (`entity_id`) cho từng vai trò (`Kế toán viên`, `Kế toán trưởng`, `Kiểm soát viên`, `Người duyệt chi`).
