# Kiểm kê, duyệt điều chỉnh và nguồn dữ liệu bất thường

**WHS-FR-04 / WHS-MF-04 / WHS-AC-04 / WHS-RQ-CORE-04.** Thủ kho chọn kho, vị trí, SKU, lô và chốt thời điểm. Lưu số sổ bất biến cùng ID giao dịch cuối. Ghi thời điểm đếm từng dòng. Tổng hợp biến động đã xác nhận sau mốc chụp tới lúc đếm để quy về cùng thời điểm. Chênh lệch = thực đếm − (số chụp + biến động hợp lệ trong khoảng). Giao dịch ghi muộn hoặc lệch thời điểm vật lý phải đối soát trước khi duyệt.

1. Đếm lại khi vượt ngưỡng cần duyệt. Lưu từng lần đếm và lý do. Không thay số sổ.
2. Quản lý xem hồ sơ gốc, số lượng đề nghị, lịch sử và lý do. Từ chối thì ghi lý do, chưa sinh biến động.
3. Khi duyệt kiểm tra quyền, version và khóa, ghi phiếu điều chỉnh và sổ một lần. Nếu có giao dịch mới sau đếm, chỉ áp chênh lệch đã xác minh vào tồn hiện tại. Gửi lại không tạo phiếu thứ hai.

Ví dụ chụp 20, xuất 3 trước đếm, đếm 16, sau đếm nhập 5. Chênh lệch −1. Trước duyệt có 22, sau điều chỉnh còn 21. Nếu đặt tồn trực tiếp thành 16 sẽ mất 5 hàng vừa nhập. Quy tắc cutoff và ngưỡng đếm lại chờ G0.

## WHS-FR-07 / WHS-MF-07 / WHS-AC-07 · WHS-AI-02

Khảo sát [Warehouse Item Picking Optimization trên Zenodo](https://zenodo.org/records/14211836). Dữ liệu đơn, sản phẩm và địa chỉ lấy hàng giúp tham khảo cấu trúc kho, chưa có bằng chứng đủ nhãn bất thường kiểm kê. Không dùng làm tập nghiệm thu. Ưu tiên xin sổ biến động và biên bản xác minh đã loại thông tin cá nhân, có mã sự kiện, SKU–kho–ngày, loại, lượng, lý do và mốc ghi nhận.

Nhãn dương cần sự kiện được xác minh. Nhãn âm cần đối soát bình thường. Còn lại là unknown. Tách dữ liệu chèn lỗi, không dùng tên nhân viên làm nhãn hay đặc trưng. Tối thiểu 20 chuỗi × 180 mốc, 100 sự kiện xác minh và ít nhất 30 sự kiện test. Chia theo thời gian và nhóm chuỗi. Khóa quy tắc ghép sự kiện, chọn ngưỡng trên validation. So rolling MAD/z-score và Isolation Forest. Mục tiêu recall ≥ 0,75, precision ≥ 0,60 và tối đa 1 báo giả/chuỗi/30 mốc. Chưa đo. Kết quả chỉ mở yêu cầu đối soát có nguồn và mức chắc chắn.
