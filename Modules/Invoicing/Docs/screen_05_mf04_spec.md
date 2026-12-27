# Wireframe màn hình 05 & danh sách Route MF-04 

## Wireframe màn hình 05 (Thanh toán – Phân bổ – Công nợ – Lịch sử)
- **Header:** đơn vị tiền tệ, múi giờ hiển thị, bộ lọc ngày/trạng thái/mã tham chiếu.
- **Khối tổng quan:** tổng chứng từ, đã phân bổ, chưa phân bổ (tiền thừa).
- **Khối phân bổ:** chọn hóa đơn bán hoặc hóa đơn nhà cung cấp, số tiền phân bổ, nút xác nhận/hủy (bắt buộc nhập lý do khi hủy).
- **Bảng lịch sử:** mã tham chiếu, trạng thái, người thao tác, thời điểm.
- **Bằng chứng đính kèm:** chèn ảnh vẽ tay/Figma/Excalidraw (nếu có).

## Route MF-04
- `GET /modules/invoicing/payments` — màn hình 05 & danh sách.
- `POST /modules/invoicing/payments` — ghi nhận thanh toán (kèm khóa chống trùng theo mã tham chiếu).
- `POST /modules/invoicing/payments/{id}/allocations` — phân bổ cho hóa đơn bán / hóa đơn NCC.
- `POST /modules/invoicing/payments/allocations/{allocationId}/cancel` — hủy phân bổ (bắt buộc lý do).
- **Middleware / guard:** bọc `auth`, `module.active:Invoicing`, permission theo chuẩn module.
- **Mã lỗi:** `403` (thiếu quyền), `404` (tắt module / không tồn tại), `409` (trùng tham chiếu / xung đột revision), `422` (sai dữ liệu / thiếu lý do).