# 02. Hợp đồng API & Tích hợp — TV2 (`ACC-MF-01`, `ACC-MF-02`)

Mọi route bọc middleware `auth`, `module.active:Accounting`, `can:access Accounting` và kiểm tra quyền tại server theo `entity_id`.

---

## 1. Routes & phân quyền

### `ACC-MF-01` — Bút toán thủ công
- `GET /modules/accounting/journals` — Danh sách bút toán (3 vai trò, lọc theo `entity_id`).
- `POST /modules/accounting/journals` — Tạo nháp `draft` (`Kế toán viên`, bắt buộc `idempotency_key`).
- `GET /modules/accounting/journals/{id}` — Chi tiết bút toán + dòng Nợ/Có + `acc_audit_logs`.
- `PUT /modules/accounting/journals/{id}` — Sửa nháp (`Kế toán viên`, bắt buộc `version`, chặn nếu `status != draft`).
- `POST /modules/accounting/journals/{id}/submit` — Gửi duyệt `pending_approval` (check cân đối `|Nợ - Có| <= tolerance`, kỳ `open`, tài khoản `is_postable`).
- `POST /modules/accounting/journals/{id}/approve` — Duyệt ghi sổ `posted` (`Kế toán trưởng`, `approved_by != created_by`, trong `DB::transaction` check lại `version` + kỳ `open`, cấp `entry_number`, ghi `acc_audit_logs`).
- `POST /modules/accounting/journals/{id}/reject` — Từ chối (`Kế toán trưởng`, bắt buộc `version` + `reason`).
- `POST /modules/accounting/journals/{id}/adjust` — Lập bút toán điều chỉnh/đảo (`reversal_of_id`) cho bút toán đã `posted` (cấm sửa/xóa bản gốc).

### `ACC-MF-02` — Ghi nhận công nợ từ hóa đơn
- `GET /modules/accounting/invoice-postings` — Danh sách hồ sơ hạch toán hóa đơn.
- `POST /modules/accounting/invoice-postings` — Tiếp nhận hóa đơn từ `Invoicing` (check trùng theo `entity_id + source_module + source_id + source_version`; gửi lại trả `200 OK` kèm kết quả cũ; thiếu tài khoản lưu `pending_mapping`, không tự suy đoán).
- `PUT /modules/accounting/invoice-postings/{id}/mapping` — Gán sơ đồ tài khoản cho hồ sơ `pending_mapping` (bắt buộc `version`).
- `POST /modules/accounting/invoice-postings/{id}/post` — Duyệt hạch toán trong `DB::transaction`: tạo `acc_journal_entries` (`posted`) + `acc_open_items`, cập nhật `status = posted`, ghi `acc_audit_logs` và trả `journal_entry_number` về `Invoicing` (nếu `Invoicing` lỗi giữ `callback_status = pending`).
- `GET /modules/accounting/open-items` & `GET /modules/accounting/open-items/{id}` — Tra cứu công nợ mở AR/AP.

---

## 2. Payload mẫu

### Tạo bút toán (`POST /modules/accounting/journals`)
```json
{
  "entity_id": 1,
  "period_id": 12,
  "posting_date": "2026-12-20",
  "currency": "VND",
  "source_id": "DOC-2026-001",
  "idempotency_key": "je-20261220-001",
  "lines": [
    { "account_id": 10, "partner_ref": "SUP-001", "debit_amount": "1500000.00", "credit_amount": "0.00" },
    { "account_id": 1,  "partner_ref": "SUP-001", "debit_amount": "0.00", "credit_amount": "1500000.00" }
  ]
}
```

### Tiếp nhận hóa đơn (`POST /modules/accounting/invoice-postings`)
```json
{
  "entity_id": 1,
  "period_id": 12,
  "source_module": "Invoicing",
  "source_id": "INV-2026-0045",
  "source_version": 1,
  "origin_order_ref": "PO-2026-0018",
  "invoice_type": "ap_bill",
  "partner_ref": "SUP-009",
  "invoice_date": "2026-12-18",
  "due_date": "2027-01-17",
  "currency": "VND",
  "subtotal_amount": "10000000.00",
  "tax_amount": "1000000.00",
  "total_amount": "11000000.00",
  "idempotency_key": "inv-INV-2026-0045-v1"
}
```

---

## 3. Mã lỗi chuẩn
- `403`: Sai vai trò (`Kiểm soát viên` không được ghi), sai `entity_id`, hoặc người lập tự duyệt.
- `404`: Module bị tắt hoặc không tìm thấy bản ghi trong đơn vị được cấp quyền.
- `409`: `VERSION_CONFLICT` (đụng optimistic locking), `PERIOD_CLOSED_OR_LOCKED`, `IDEMPOTENCY_PAYLOAD_MISMATCH`, hoặc sửa hóa đơn đã ghi sổ không qua điều chỉnh.
- `422`: `UNBALANCED_JOURNAL` (lệch Nợ/Có vượt tolerance), `ACCOUNT_NOT_POSTABLE`, `AMOUNT_TAX_MISMATCH`, `MISSING_ACCOUNT_MAPPING`.

---

## 4. Điểm tích hợp
- **Invoicing:** Nhận `source_id`/`source_version` chống trùng; trả `journal_entry_number` (không dùng mock đánh dấu thành công).
- **TV3 (`MF-03`, `MF-04`):** `acc_payment_request_allocations.payable_reference_id` trỏ `acc_open_items.id`; cập nhật `remaining_amount` và `status` phải qua transaction + kiểm tra `version`.
