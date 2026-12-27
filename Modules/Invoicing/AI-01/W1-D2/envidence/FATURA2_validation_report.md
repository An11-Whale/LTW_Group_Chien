# FATURA2 – Báo cáo kiểm tra mẫu W1-D2

## 1. Phạm vi
Mẫu được kiểm tra là `Template1_Instance0` của FATURA2, dựa trên nội dung Original JSON và COCO-compatible JSON do thành viên cung cấp trong cuộc trao đổi. Kích thước ảnh chuẩn được dùng cho mẫu này là **595 × 841 px**.

## 2. Kết quả kiểm tra cấu trúc
- COCO annotation có 19 `class_labels` và 19 `boxes`.
- `orig_size = [841, 595]` được hiểu là `[height, width]`.
- Các bbox COCO có dạng normalized center-x, center-y, width, height; cần chuyển đổi sang bbox pixel `xyxy` với gốc tọa độ góc trên-trái trước khi dùng trong schema AI-01.
- Đối chiếu vị trí bbox với Original JSON cho thấy có thể ghép một số class ID với vùng/field tương ứng theo vị trí. Đây là đối chiếu không gian trên mẫu, không thay thế mapping class chính thức.
- Class ID 13 xuất hiện nhiều lần và không thể gán một ý nghĩa duy nhất từ thông tin hiện có.

## 3. Kết quả về bảng sản phẩm
Original JSON có vùng `TABLE` tổng thể và nội dung OCR sản phẩm trong `OTHER`, nhưng không có bbox riêng cho từng ô mô tả, số lượng và giá. Vì vậy, không thể xem annotation gốc là ground truth cấp dòng sản phẩm.

Một bản gán nhãn thủ công bổ sung cho 5 dòng đã được tạo riêng trong `FATURA2_manual_line_items_draft.json`. Bản này được gắn cờ `uncertain=true`; bbox là ước lượng, chưa được xác minh bằng công cụ gán nhãn chuyên dụng.

## 4. Các điểm cần kiểm tra / bất thường
1. Email người bán có khác biệt giữa nội dung OCR tổng hợp trong `OTHER` (`melvind0@example.net`) và field `SELLER_EMAIL` (`melvin40@example.net`).
2. Thông tin địa chỉ người bán/người mua có dấu hiệu cần đối chiếu lại.
3. `DATE` hiển thị 20-Mar-2008 trong khi `DUE_DATE` hiển thị 16-Oct-2016; giữ nguyên dữ liệu nguồn, không tự sửa.
4. Phép tính `725.30 - 13.42 + 28.18 = 740.06`, không bằng `TOTAL` được gán là `734.33`. Đây là sai khác cần ghi nhận, không tự điều chỉnh tổng tiền.
5. Các giá ở cột `PRICE` trong bản gán nhãn thủ công hiển thị ký hiệu `$`, trong khi SUB_TOTAL/TAX/TOTAL hiển thị EUR. Không tự đổi tiền tệ.
6. Chưa đủ căn cứ xác định cột `PRICE` là đơn giá hay thành tiền của từng dòng; giữ tên `price`, không đổi thành `unit_price`.

## 5. Kết luận
- FATURA2 có ích để thử nghiệm nhận diện vùng/header và kiểm tra chuyển đổi bbox.
- Với mẫu này, annotation nguồn chưa cung cấp ground truth đầy đủ cho từng cell của từng dòng sản phẩm.
- Bản gán nhãn thủ công 5 dòng chỉ là bản dự thảo hỗ trợ kiểm thử schema, không được coi là ground truth đã xác minh.
- Không dùng mẫu này để tuyên bố dữ liệu đã đáp ứng yêu cầu huấn luyện AI-01.

## 6. Việc cần làm tiếp
- Đối chiếu lại từng bbox bằng công cụ gán nhãn chuyên dụng trên ảnh 595 × 841.
- Xác nhận schema cuối cùng cho `price` với Leader/nhóm; không tự suy diễn thành `unit_price`.
- Lưu riêng annotation nguồn và annotation thủ công bổ sung, kèm provenance và trạng thái QA.
