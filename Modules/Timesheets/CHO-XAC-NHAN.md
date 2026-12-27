# Timesheets — Những điểm cần xác nhận với thầy

**Nhóm 4 người, W4 ngày 24/12/2026.** Đối chiếu câu trả lời phỏng vấn với [đề phân hệ](REQUIREMENTS.md). Câu hỏi bên dưới chỉ làm rõ các nội dung đã có trong đề hoặc trong phiếu. Những quyết định của nhóm là phương án trình thầy.

## Ba câu nên hỏi trước

1. **Làm thêm giờ, C4.** Thầy cho nhóm ghi nhận thời gian thực tế, tính tổng theo ngày và kiểm tra trùng giờ được không ạ? Nhóm chưa được cung cấp ngưỡng xác định làm thêm hoặc cách xử lý khi vượt ngưỡng. Phần này nhóm được tự đề xuất hay có quy định chung của lớp cần áp dụng?
2. **Tích hợp, C17–18.** Mỗi nhóm phát triển trên repo riêng từ cùng source. Thầy cho nhóm biết cách lấy nhân viên, dự án, công việc, lịch và cách chuyển giờ cho Invoicing được không ạ? Khi phân hệ kia chưa sẵn sàng, thầy muốn nhóm chứng minh phần tích hợp ở mức nào?
3. **Tiêu chí AI, C20.** Nhóm chọn triển khai cả MF-06 và MF-07 để hướng tới 9–10 điểm. Trên lớp nhóm ghi nhận AI là phần cộng điểm, còn mục 11 và 13 của đề ghi bắt buộc. Thầy xác nhận giúp nhóm cách chấm và các tiêu chí AI áp dụng cho lớp được không ạ?

## Các điểm cần chốt trước khi viết quy tắc tương ứng

| Căn cứ | Điều nhóm đã chọn | Điều cần thầy xác nhận |
| --- | --- | --- |
| C1, C13, C29a và MF-04/05 | Có ba vai trò chính là nhân viên, quản lý dự án và người tổng hợp. | Quyền điều chỉnh, chốt kỳ, lập hóa đơn được gán bổ sung cho ai? Tác nhân nào thuộc phân hệ khác? |
| C5, câu bổ sung sau C5, C30 | Nhập tay theo phút nguyên, nhỏ nhất 1 phút. | Timer có giây lẻ thì quy đổi thế nào? Ví dụ 10 phút 40 giây được ghi bao nhiêu phút? |
| C6–8 và TSH-RQ-CORE-02 | Dừng Timer hiện tại mới được bắt đầu Timer khác. Dừng xong phải xác nhận. Một ca 22h–2h có một bản ghi gốc, hai dòng ngày khi tính giờ. | Thầy đồng ý cách hiểu một lần chạy tạo đúng một bản ghi gốc dù có hai phần theo ngày không? |
| C9–12, C27–29 và TSH-RQ-CORE-03 | Nộp tuần, một cấp duyệt. Cấp trên duyệt giờ của quản lý. Người thay thế phải có quyền. Được thu hồi trước duyệt. Chỉ gửi lại dòng bị từ chối, giữ nguyên dòng đã duyệt. | Thầy xác nhận cách duyệt theo từng dòng và giữ hiệu lực các dòng không thay đổi được không? |
| C13–14, C29 và TSH-RQ-CORE-04 | Chốt thủ công trong phạm vi quyền. Không mở lại kỳ. Nhân viên gửi phiếu điều chỉnh có lý do, quản lý xem xét. Nếu đã lập hóa đơn, chuyển yêu cầu cho Invoicing. | Khi giờ đã lên hóa đơn, phân hệ nào xác nhận kết quả và nhóm cần lưu tham chiếu gì để đối soát? |
| C15–16 và TSH-RQ-CORE-05 | Chỉ bàn giao giờ đã duyệt, đủ điều kiện. Giữ phiên bản đơn giá đã dùng. | Đơn giá lấy từ đâu và ai hoặc cấu hình nào quyết định giờ được tính phí? |
| C19, C22, C31a–b | Nguồn dữ liệu của hai mô hình và danh sách nội dung cấm đều chưa chốt. | Thầy có nguồn được phép dùng cho lịch sử task và các cặp ghi chú – mô tả đã duyệt không? Nếu nhóm tự tìm, ai duyệt nhãn và quy định nội dung không được đưa vào mô tả cho khách? |
| Ghi chú lớp, mục 8 đề phân hệ và mục 7 hướng dẫn custom | Lớp dùng MySQL. Nhóm dùng migration và provider riêng của module. | Khi thêm bảng, cần khai báo trong file Config nào, theo mẫu nào? Phần nghiệm thu lớp chỉ chạy MySQL hay vẫn yêu cầu kiểm thử đa hệ như tài liệu chung? |

## Ghi lại kết luận

Sau khi thầy trả lời, ghi ngày, câu liên quan, quyết định và căn cứ vào mục 4 của [CUSTOMIZATION.md](CUSTOMIZATION.md). Cập nhật [ERD.md](ERD.md) nếu thay đổi quan hệ dữ liệu. Chỉ đưa quy tắc đã xác nhận vào phần ràng buộc của nhóm.

**Có thể làm ngay.** Xác định trường dữ liệu, kiểm tra quyền, giữ mốc Timer gốc, thiết kế tổng phút, lịch sử và ca kiểm thử. Chưa gán mặc định 8 giờ/ngày, cách làm tròn giây, đơn giá hay quyền lập hóa đơn. Không dùng dữ liệu giả để công bố đạt nghiệm thu.
