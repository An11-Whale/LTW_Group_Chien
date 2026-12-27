# 03. Phác thảo giao diện — TV2 (`ACC-MF-01`, `ACC-MF-02`)

> Ẩn/hiện nút chỉ hỗ trợ UX; mọi quyền đều kiểm tra lại ở máy chủ.

---

## 1. Màn hình Bút toán thủ công (`ACC-MF-01`)

### Danh sách (`/modules/accounting/journals`)
- **Bộ lọc:** Đơn vị (`entity_id`), Kỳ (`period_id`), Trạng thái (`draft`, `pending_approval`, `posted`, `rejected`), ô tìm kiếm số bút toán / chứng từ gốc.
- **Bảng hiển thị:** Số BT | Ngày | Chứng từ gốc | Tổng Nợ | Trạng thái | Thao tác (`Sửa`/`Gửi duyệt` cho Kế toán viên; `Duyệt`/`Từ chối`/`Điều chỉnh` cho Kế toán trưởng; chỉ `Xem` cho Kiểm soát viên).

### Form lập & duyệt (`/modules/accounting/journals/create`, `/journals/{id}`)
- **Header:** Đơn vị, Kỳ kế toán (hiển thị trạng thái Mở/Khóa), Ngày hạch toán, Tiền tệ, Chứng từ gốc, `version` ẩn để check xung đột.
- **Lưới dòng Nợ/Có:** Tài khoản (`is_postable`), Đối tượng, Nợ, Có, Diễn giải + nút `+ Thêm dòng`.
- **Thanh tổng hợp realtime:** `Tổng Nợ`, `Tổng Có`, `Chênh lệch` (nếu lệch > tolerance hiển thị cảnh báo đỏ và chặn gửi duyệt).
- **Khu vực hành động & Audit:** Nút `Lưu nháp` / `Gửi duyệt` / `Duyệt ghi sổ` / `Từ chối (nhập lý do)` + bảng lịch sử `acc_audit_logs`.

---

## 2. Màn hình Hóa đơn & Công nợ mở (`ACC-MF-02`)

### Hồ sơ hạch toán hóa đơn (`/modules/accounting/invoice-postings`)
- **Bộ lọc:** Loại (`ar_invoice`, `ap_bill`, `credit_note`), Trạng thái (`pending_mapping`, `ready_to_post`, `posted`).
- **Cảnh báo nghiệp vụ:** Hồ sơ `pending_mapping` hiển thị rõ tài khoản đang thiếu để kế toán chọn tay từ `acc_accounts`, kèm nút `Duyệt ghi sổ` khi đã đủ tài khoản.

### Sổ công nợ mở AR / AP (`/modules/accounting/open-items`)
- **Bộ lọc:** Loại (`payable` / `receivable`), Đối tượng, Trạng thái (`open`, `partially_paid`, `paid`), Hạn thanh toán.
- **Hiển thị:** Mã nợ (`OI-...`) | Hóa đơn nguồn | Số bút toán | Đối tượng | Nợ gốc | Còn lại | Hạn thanh toán | Link truy vết sang chi tiết bút toán nguồn.
