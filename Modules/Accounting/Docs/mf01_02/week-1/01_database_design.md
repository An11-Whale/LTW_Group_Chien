# 01. Thiết kế dữ liệu — TV2 (`ACC-MF-01`, `ACC-MF-02`)

- **Phạm vi sở hữu:** 04 bảng `acc_journal_entries`, `acc_journal_lines`, `acc_invoice_postings`, `acc_open_items` (đồng bộ với `Modules/Accounting/Docs/CORE_ERD.md`).
- **Bảng tham chiếu (TV1):** `acc_entities`, `acc_accounts`, `acc_periods`, `acc_audit_logs`, `users`.
- **Điểm nối TV3:** `acc_payment_request_allocations.payable_reference_id` tham chiếu `acc_open_items.id`.
- **Nguyên tắc chung:** Tiền tố `acc_`; không dùng `ENUM` ở DB (dùng `string(30)`); tiền tệ `decimal(18, 2)` làm tròn `half-up`, `tolerance = 0.00` (`Pending G0`); có `version` (optimistic locking) và `idempotency_key` (`unique`); tương thích MySQL / PostgreSQL / SQL Server.

---

## 1. `acc_journal_entries` (Bút toán sổ cái — `ACC-MF-01` / `ACC-RQ-CORE-01`)
- **Mục đích:** Lưu thông tin đầu phiếu bút toán thủ công và bút toán hạch toán từ hóa đơn, quản lý vòng đời `draft` → `pending_approval` → `posted` (hoặc `rejected` / `cancelled`).
- **Trường chính:** `id`, `entity_id` (FK → `acc_entities`), `period_id` (FK → `acc_periods`), `entry_number` (nullable khi nháp, cấp trong transaction khi `posted`), `posting_date`, `currency` (mặc định `VND`), `status`, `source_module`, `source_id`, `source_version`, `reversal_of_id` (nullable FK tự trỏ bản gốc khi lập bút toán điều chỉnh/đảo), `description`, `reject_reason`, `idempotency_key`, `version`, `created_by` (FK → `users`), `approved_by` (nullable FK → `users`), `approved_at`, `timestamps`.
- **Ràng buộc:** `unique(idempotency_key)`, `unique(entity_id, entry_number)`, `index(entity_id, period_id, status)`, `index(entity_id, source_module, source_id, source_version)`. Không sửa hoặc xóa cứng khi `status = posted`; tách người lập–duyệt (`approved_by != created_by`) ghi nhận `Pending G0`.

## 2. `acc_journal_lines` (Dòng Nợ/Có của bút toán — `ACC-MF-01`)
- **Mục đích:** Lưu chi tiết các dòng hạch toán Nợ/Có thuộc một bút toán.
- **Trường chính:** `id`, `journal_entry_id` (FK → `acc_journal_entries`), `line_no`, `account_id` (FK → `acc_accounts`, chỉ nhận tài khoản `is_postable = true`), `partner_ref` (mã khách hàng/nhà cung cấp), `debit_amount` (`decimal(18, 2)`), `credit_amount` (`decimal(18, 2)`), `description`, `timestamps`.
- **Ràng buộc:** `debit_amount >= 0`, `credit_amount >= 0`; mỗi dòng chỉ dương ở 1 vế; tổng Nợ bằng tổng Có theo `tolerance` đã duyệt; `index(journal_entry_id, line_no)`, `index(account_id)`, `index(partner_ref)`.

## 3. `acc_invoice_postings` (Hồ sơ tiếp nhận & hạch toán hóa đơn — `ACC-MF-02` / `ACC-RQ-CORE-02`)
- **Mục đích:** Tiếp nhận yêu cầu hạch toán hóa đơn từ phân hệ `Invoicing`, quản lý ánh xạ tài khoản (`pending_mapping` → `ready_to_post` → `posted` / `rejected`) và trạng thái trả mã hạch toán về `Invoicing`.
- **Trường chính:** `id`, `entity_id` (FK → `acc_entities`), `period_id` (FK → `acc_periods`), `source_module` (mặc định `Invoicing`), `source_id` (Invoice ID), `source_version`, `origin_order_ref` (tham chiếu đơn `Purchase`/`Sales`), `invoice_type` (`ar_invoice`, `ap_bill`, `credit_note`), `partner_ref`, `invoice_date`, `due_date`, `currency`, `subtotal_amount`, `tax_amount`, `total_amount` (đều `decimal(18, 2)`), `control_account_id` (nullable FK → `acc_accounts`), `counterpart_account_id` (nullable FK → `acc_accounts`), `tax_account_id` (nullable FK → `acc_accounts`), `journal_entry_id` (nullable FK → `acc_journal_entries`), `status`, `callback_status` (`pending`, `synced`, `failed`), `idempotency_key`, `version`, `created_by` (FK → `users`), `timestamps`.
- **Ràng buộc:** `unique(entity_id, source_module, source_id, source_version)` (chống trùng khi hóa đơn gửi lại 2–3 lần), `unique(idempotency_key)`, `index(entity_id, status)`. Thiếu tài khoản giữ `pending_mapping`, không tự suy đoán; kiểm tra `subtotal_amount + tax_amount = total_amount`.

## 4. `acc_open_items` (Công nợ phải thu / phải trả còn mở — `ACC-MF-02`)
- **Mục đích:** Theo dõi khoản công nợ phải thu (`receivable`) và phải trả (`payable`) phát sinh từ hóa đơn đã ghi sổ; làm dữ liệu đầu vào cho TV3 (`MF-03` phân bổ chi trả, `MF-04` đối soát), TV4 (`AI-01`) và TV5 (`AI-02`).
- **Trường chính:** `id`, `entity_id` (FK → `acc_entities`), `invoice_posting_id` (FK → `acc_invoice_postings`), `journal_entry_id` (FK → `acc_journal_entries`), `item_type` (`receivable`, `payable`), `partner_ref`, `currency`, `original_amount` (`decimal(18, 2)`), `remaining_amount` (`decimal(18, 2)`), `due_date`, `status` (`open`, `partially_paid`, `paid`, `cancelled`), `version` (optimistic locking chống phân bổ vượt dư nợ), `timestamps`.
- **Ràng buộc:** `unique(invoice_posting_id)` (1 hóa đơn chỉ sinh đúng 1 khoản công nợ), `original_amount > 0`, `0 <= remaining_amount <= original_amount`, `index(entity_id, item_type, status, due_date)`, `index(entity_id, partner_ref, status)`.
