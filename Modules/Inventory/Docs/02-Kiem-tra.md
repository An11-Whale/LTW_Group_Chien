# Tuần 1 · Xem thiết kế và kiểm tra

| Nội dung | Cách kiểm tra | Kết quả của bản chuẩn bị |
|---|---|---|
| [Cơ sở dữ liệu](02-CSDL.md) | Đối chiếu mục 3 trong PDF và mã WHS | 24 bảng logic, chưa chạy migration |
| [Khung giao diện](Inventory.html) | Mở bằng trình duyệt sau khi tải về. Chọn kho, gõ mã, thử các mục bên trái | Đã kiểm tra logic JS với DOM giả lập. Chưa kiểm tra hiển thị trên trình duyệt thật |
| [Xử lý dữ liệu](../AI/data/README.md) | Chạy test_prepare.py và prepare.py | 3 kiểm thử Python đạt trên dữ liệu giả. Chưa có mô hình hoặc kết quả huấn luyện |
| Tích hợp ERP | Làm theo REPOSITORY_SETUP.md | Chờ chạy Docker và kiểm tra tài khoản trên máy nhóm |

## Kịch bản xem giao diện

1. Mở Inventory.html. Có 5 dòng, tổng 99 thực tế, 22 giữ, 4 khóa và 73 khả dụng.
2. Chọn Kho Bắc còn 39 khả dụng. Tìm KB-01 còn 7. Thử tìm mã không tồn tại để xem trạng thái trống.
3. Chuyển giữa các mục bên trái để xem mô tả luồng. Mỗi mục dùng chung bảng tham khảo. Đây là bản thiết kế khung điều hướng, tiêu đề, bộ lọc, số dư và chân trang. Chưa có các màn hình ghi phiếu.
4. Đợt tích hợp sau dùng layout và đăng nhập lõi, dữ liệu lấy qua truy vấn có kiểm tra quyền, không dùng dữ liệu giả HTML trong hệ thống thật.
