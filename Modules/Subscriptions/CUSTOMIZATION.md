# Khai báo custom Subscriptions

## Phần PlanVersion (cập nhật sau khi Leader chốt một phần)

- Mã thay đổi / người phụ trách: SUB-PLANVERSION / Dung
- FR, MF, AC liên quan: SUB-FR-01, SUB-MF-01, SUB-AC-01, SUB-RQ-CORE-01
- Phần mềm tham khảo: Odoo 18 Subscriptions
  https://www.odoo.com/documentation/18.0/applications/sales/subscriptions.html
  (chỉ tham khảo đối tượng/thao tác; quy tắc khóa phiên bản lấy từ SUB-RQ-CORE-01)
- Phạm vi đợt này: tạo phiên bản, sửa bản nháp, xem lịch sử, khóa phiên bản đã công bố
- Chưa làm: duyệt/công bố (thành viên phụ trách approval), giao diện, audit log đầy đủ

### Route (đặt ở web.php, tạm chốt)

| Method | URL                                                        | Kết quả / lỗi                |
| ------ | ---------------------------------------------------------- | ---------------------------- |
| GET    | /modules/subscriptions/api/plans/{plan}/versions           | 200                          |
| POST   | /modules/subscriptions/api/plans/{plan}/versions           | 201, 200 (gửi lặp), 409, 422 |
| PATCH  | /modules/subscriptions/api/plans/{plan}/versions/{version} | 200, 404, 409, 422           |

### Quyền

- Middleware auth và can:access Subscriptions; module tắt thì trả 404.

### Dữ liệu

- subscriptions_plan_versions: unique (plan_id, version), unique (plan_id, request_key)
- subscriptions_plan_entitlements: unique (plan_version_id, code)
- Phụ thuộc: bảng subscriptions_plans, Model Plan (Member 1)
- Giá: tối đa 2 số lẻ, quá thì báo lỗi, không tự làm tròn
- Chu kỳ: day, month, year (nhóm chọn thêm day, khác Odoo 18)
- Trạng thái dùng cột string + PHP Enum, không dùng DB ENUM

### Migration và phục hồi

- Thêm 2 bảng mới, không sửa bảng cũ. down() xóa 2 bảng.

### Đồng thời và chống trùng

- Transaction + lockForUpdate khi cấp số version; request_key chống tạo trùng.
- Không có queue, job, config/env mới.

### Kiểm tra dự kiến (chưa chạy)

- Thiếu giá vẫn lưu draft; gửi lặp chỉ tạo một phiên bản.
- Sửa phiên bản đã công bố bị 409; đổi giá tạo version mới, bản cũ giữ nguyên.
- Không có quyền bị 403.

### Đã chốt

- Trạng thái phiên bản: draft, pending_approval, approved, published, rejected
- "Ngừng bán" đặt ở gói, không ở phiên bản
- Phiên bản bị từ chối: tạo phiên bản mới, không sửa bản cũ
- Bảng subscriptions_plans, Model Plan
- Chu kỳ: day, month, year
- API đặt ở web.php (tạm chốt)
- Loại tiền: VND
- Giá lưu decimal(15,2); tính proration làm tròn ROUND_HALF_UP
- Grace window 7 ngày; tạm dừng tối đa 30 ngày/lần
- Gói đích khi nâng/hạ: đang hiệu lực, cùng tiền tệ, không nợ quá hạn, đúng phân khúc

### Chờ Leader chốt (G0)

- Điều kiện gia hạn, giới hạn sử dụng, chính sách tạm dừng, quy tắc hiệu lực
- Có lọc theo doanh nghiệp/đơn vị không