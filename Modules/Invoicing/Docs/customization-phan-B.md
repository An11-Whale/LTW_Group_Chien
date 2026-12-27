# Phần B: MF-01, MF-02 (gửi A đưa vào CUSTOMIZATION.md)

Người phụ trách: Trần Huỳnh Gia An. FR/AC: BIL-FR-01, BIL-FR-02, BIL-AC-01, BIL-AC-02.
Tên trạng thái, route, quyền dưới đây là đề xuất, chờ A duyệt.

## 1. Trạng thái hóa đơn (W1-B2)

| Mã | Hiển thị |
| --- | --- |
| draft | Nháp |
| pending_approval | Chờ duyệt |
| pending_issue | Chưa xác nhận phát hành (dịch vụ ngoài lỗi) |
| issued | Đã phát hành |
| partially_paid | Thanh toán một phần |
| paid | Đã thanh toán |
| cancelled | Đã hủy |

| Từ | Thao tác | Đến | Điều kiện | Ai |
| --- | --- | --- | --- | --- |
| draft | Gửi duyệt | pending_approval | Đủ trường bắt buộc | Nhân viên hóa đơn |
| pending_approval | Phát hành | issued | Đủ quyền, trong hạn mức, đúng version; cấp số | Người duyệt |
| pending_approval | Phát hành (dịch vụ ngoài lỗi) | pending_issue | Chờ đối soát | Hệ thống |
| pending_issue | Xác nhận lại | issued | Có xác nhận; không cấp số thứ hai | Người duyệt |
| pending_approval | Từ chối | draft | Bắt buộc lý do | Người duyệt |
| draft, pending_approval | Hủy | cancelled | Bắt buộc lý do; trả lại số lượng đã giữ ở nguồn | Người có quyền |
| issued, partially_paid | Phân bổ thanh toán | partially_paid, paid | Thuộc MF-04 (C) | |

- Hóa đơn đã phát hành không sửa trực tiếp, không chuyển thẳng sang cancelled; điều chỉnh qua MF-05 (A).
- Mỗi lần đổi trạng thái: kiểm tra version, ghi invoice_approvals.

### Trạng thái hóa đơn nhà cung cấp (BIL-FR-03, BIL-MF-03)

| Mã | Hiển thị |
| --- | --- |
| draft | Nháp |
| matching | Đang đối chiếu |
| pending_approval | Chờ duyệt |
| confirmed | Đã xác nhận nghĩa vụ phải trả |

| Từ | Thao tác | Đến | Điều kiện |
| --- | --- | --- | --- |
| draft | Đối chiếu | matching | Có số, ngày, nhà cung cấp, đơn mua liên kết; không trùng nhà cung cấp + số hóa đơn |
| matching | Trình duyệt chênh lệch | pending_approval | Chênh lệch giá hoặc số lượng vượt ngưỡng |
| matching | Xác nhận | confirmed | Chênh lệch trong ngưỡng |
| pending_approval | Duyệt | confirmed | Người có quyền duyệt; ghi approved_by, approved_at |

- Thiếu hàng nhận: treo phần chưa đủ điều kiện (cột held_quantity).
- Xác nhận xong thì gửi hạch toán (cột posting_status, accounting_ref).
- Ngưỡng chênh lệch và đường từ chối: chưa xác nhận.

## 2. Route, request, response, lỗi (W1-B4)

Tiền tố: /modules/invoicing. Tên route: invoicing.<tên>.

| Method | Route | Tên | Request | Thành công | Lỗi |
| --- | --- | --- | --- | --- | --- |
| GET | /dashboard | dashboard | from, to | Trang 01 | 403 |
| GET | /invoices | invoices.index | status, q, from, to, page | Danh sách | 403, 422 |
| GET | /invoices/create | invoices.create | source_type, source_code | Form chọn nguồn | 403, 404 |
| POST | /invoices | invoices.store | idempotency_key, partner_name, partner_tax_code, due_date, lines[source_id, quantity] | Chuyển tới chi tiết; gửi lại cùng khóa trả hóa đơn cũ | 403, 422 |
| GET | /invoices/{invoice} | invoices.show | | Chi tiết | 403, 404 |
| PUT | /invoices/{invoice} | invoices.update | version, các trường và dòng | Lưu nháp | 403, 409, 422 |
| POST | /invoices/{invoice}/submit | invoices.submit | version | pending_approval | 403, 409, 422 |
| POST | /invoices/{invoice}/issue | invoices.issue | version | issued + số; gửi lại trả đúng số đã cấp | 403, 409, 422 |
| POST | /invoices/{invoice}/reject | invoices.reject | version, reason | draft | 403, 409, 422 |
| POST | /invoices/{invoice}/cancel | invoices.cancel | version, reason | cancelled | 403, 409, 422 |

Lỗi (thông báo phải kèm hành động tiếp theo):
- 403: không có quyền. "Liên hệ quản trị để được cấp quyền."
- 404: không tìm thấy hoặc module đã tắt.
- 409: hồ sơ đã đổi hoặc sai trạng thái. "Tải lại trang rồi thao tác lại."
- 422: thiếu trường (chỉ rõ trường) hoặc số lượng vượt phần còn được lập. "Nhập tối đa {còn lại}."

Máy chủ tự tính tổng tiền và thuế, không nhận từ trình duyệt.

## 3. Quyền (đề xuất cho seeder của A)

invoicing.view, invoicing.create, invoicing.issue (duyệt và phát hành), invoicing.cancel.

## 4. Chưa xác nhận (chờ G0)

Thuế, làm tròn, lập theo đặt hàng hay giao hàng, quy tắc đánh số, hạn mức duyệt, dịch vụ hóa đơn điện tử.
