# Tuần 1 — Thiết kế nền tảng TV2 (`ACC-MF-01` & `ACC-MF-02`)

## 1. Phạm vi & truy vết
- **`ACC-MF-01`** (`ACC-FR-01` / `ACC-AC-01` / `ACC-RQ-CORE-01`): Lập và duyệt bút toán thủ công (tham khảo Odoo 18 Accounting cheat sheet).
- **`ACC-MF-02`** (`ACC-FR-02` / `ACC-AC-02` / `ACC-RQ-CORE-02`): Ghi nhận công nợ phải thu/phải trả từ hóa đơn (tham khảo Odoo 18 Customer invoices).
- **Trạng thái:** Thiết kế nền tảng Tuần 1; triển khai Migration/Code ở Tuần 2–3 sau khi chốt G0.

## 2. Danh mục tài liệu
1. [01_database_design.md](01_database_design.md) — Đặc tả 4 bảng CSDL theo phong cách `CORE_ERD.md` của TV1 (`acc_journal_entries`, `acc_journal_lines`, `acc_invoice_postings`, `acc_open_items`).
2. [02_api_contract.md](02_api_contract.md) — Hợp đồng Route/API, phân quyền, validation, lỗi và tích hợp `Invoicing`/TV3.
3. [03_ui_sketch.md](03_ui_sketch.md) — Phác thảo giao diện `MF-01` và `MF-02`.

## 3. Các điểm `Pending G0` (chưa hard-code)
- Danh mục tài khoản TT200 mặc định trong `acc_accounts`.
- Quy tắc tách người lập – người duyệt (`approved_by != created_by`) và quyền duyệt bước `post` hóa đơn `MF-02`.
- Precision `decimal(18, 2)`, làm tròn `half-up`, `tolerance = 0.00`.
- Thuế suất GTGT mặc định (`10%`) và luồng hóa đơn điều chỉnh/hủy (Credit Note).
- Định dạng cấp số bút toán (`entry_number`) và xử lý ngoại tệ.
