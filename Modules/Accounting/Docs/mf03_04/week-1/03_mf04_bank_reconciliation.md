# 03. Phân tích nghiệp vụ ACC-MF-04 – Đối soát sao kê ngân hàng

## 1. Mục đích
Hỗ trợ kế toán nhập dữ liệu sao kê ngân hàng, đối chiếu từng giao dịch với bút toán sổ cái, xác định giao dịch đã khớp/chưa khớp/khớp một phần và lưu kết quả xử lý.

## 2. Phạm vi chức năng
- Tải lên và đọc file sao kê theo định dạng được hệ thống hỗ trợ.
- Kiểm tra dữ liệu bắt buộc và dòng giao dịch trùng khi tải lại.
- Tạo phiên đối soát theo tài khoản và khoảng thời gian.
- Tìm kiếm và ghép giao dịch ngân hàng với bút toán sổ cái.
- Hỗ trợ ghép một-một, một phần và ghép nhóm theo quy tắc nghiệp vụ.
- Ghi nhận phí ngân hàng/chênh lệch theo quy trình được phê duyệt.
- Hiển thị gợi ý AI-01 Top 3 nếu dịch vụ AI sẵn sàng.
- Cho phép người dùng xác nhận, từ chối hoặc điều chỉnh ghép.
- Theo dõi lịch sử đối soát.

## 3. Tác nhân

| Tác nhân | Trách nhiệm |
|---|---|
| Kế toán viên/người đối soát | Tải sao kê, kiểm tra giao dịch, thực hiện ghép |
| Người có quyền xác nhận | Xác nhận hoặc điều chỉnh kết quả theo phân quyền |
| Hệ thống | Kiểm tra dữ liệu, trùng lặp, tính tổng và lưu lịch sử |
| AI-01 | Xếp hạng các ứng viên ghép; không tự xác nhận |

## 4. Luồng nghiệp vụ chính
1. Người dùng chọn tài khoản ngân hàng và tải file sao kê.
2. Hệ thống kiểm tra định dạng, dữ liệu bắt buộc và nhận diện các dòng đã nhập trước đó.
3. Các dòng hợp lệ được ghi nhận trong phiên đối soát; dòng lỗi/trùng được thông báo riêng.
4. Hệ thống tìm các bút toán sổ cái có khả năng tương ứng dựa trên dữ liệu như số tiền, tiền tệ, ngày, mã tham chiếu và nội dung.
5. Người dùng xem danh sách giao dịch chưa ghép và các ứng viên phù hợp.
6. Nếu AI-01 khả dụng, hệ thống hiển thị tối đa ba gợi ý kèm điểm tin cậy và lý do.
7. Người dùng chọn ứng viên, nhập số tiền ghép (nếu ghép một phần/ghép nhóm), rồi xác nhận.
8. Hệ thống kiểm tra lại số tiền, tiền tệ, trạng thái bút toán, kỳ kế toán và khả năng ghép trùng trước khi lưu.
9. Hệ thống cập nhật trạng thái giao dịch và tổng hợp kết quả đối soát.
10. Người dùng phân loại chênh lệch, chốt kết quả theo policy và xuất danh sách tồn; lưu lịch sử.

## 5. Quy tắc nghiệp vụ

| Mã | Quy tắc |
|---|---|
| MF04-BR-01 | Tải lại cùng dữ liệu sao kê không được tạo giao dịch trùng. |
| MF04-BR-02 | Nhận diện trùng cần dựa trên mã giao dịch ngân hàng nếu có; trường hợp không có mã phải dùng tổ hợp thuộc tính và quy tắc được nhóm thống nhất. |
| MF04-BR-03 | Chỉ ghép các giao dịch có tiền tệ tương thích; không tự quy đổi tiền tệ khi chưa có quy tắc tỷ giá được phê duyệt. |
| MF04-BR-04 | Hệ thống phải kiểm tra độc lập số tiền trước khi xác nhận ghép; không dựa duy nhất vào AI. |
| MF04-BR-05 | Không cho phép phân bổ vượt số tiền còn chưa ghép của giao dịch ngân hàng hoặc số dư còn có thể ghép của bút toán. |
| MF04-BR-06 | Phải hỗ trợ giao dịch chưa ghép, ghép một phần và ghép nhóm theo phạm vi nghiệp vụ. |
| MF04-BR-07 | Tổng số tiền đã ghép cộng tổng số tiền chưa ghép phải bằng tổng số tiền sao kê trong cùng phạm vi đối soát. |
| MF04-BR-08 | Mỗi thao tác ghép/hủy ghép phải lưu người thực hiện, thời điểm và lý do phù hợp. |
| MF04-BR-09 | AI chỉ gợi ý; người dùng có thẩm quyền xác nhận. Khi AI lỗi, đối soát thủ công vẫn hoạt động. |
| MF04-BR-10 | Kỳ đã khóa không nhận giao dịch mới thuộc kỳ đó; xử lý chênh lệch phải tuân thủ quy trình kế toán. |

## 6. Trạng thái đề xuất

| Trạng thái | Ý nghĩa |
|---|---|
| Unmatched | Chưa ghép với bút toán |
| Partially Matched | Đã ghép một phần |
| Matched | Đã ghép đủ theo quy tắc |
| Exception | Có sai lệch/lỗi cần xử lý |
| Excluded | Được loại khỏi phạm vi đối soát theo quyền và lý do |

Trạng thái phiên đối soát có thể gồm Draft, In Progress, Completed. Cần xác nhận cách nhóm muốn phân biệt trạng thái phiên và trạng thái từng giao dịch.

## 7. Dữ liệu đầu vào và đầu ra

**Đầu vào**
- Thông tin tài khoản ngân hàng.
- File sao kê và khoảng thời gian.
- Mã giao dịch, ngày giao dịch, số tiền, tiền tệ, chiều thu/chi.
- Nội dung, mã tham chiếu, thông tin đối tác nếu có.
- Các bút toán sổ cái đủ điều kiện đối chiếu.

**Đầu ra**
- Danh sách dòng sao kê hợp lệ, trùng hoặc lỗi.
- Trạng thái đối soát của từng giao dịch.
- Liên kết giao dịch ngân hàng – bút toán và số tiền đã ghép.
- Số tiền còn chưa ghép và chênh lệch.
- Gợi ý AI-01 (nếu có).
- Báo cáo tổng hợp và lịch sử thao tác.

## 8. Tiêu chí nghiệm thu ở mức nghiệp vụ
- Tải lại dữ liệu không làm phát sinh dòng giao dịch trùng.
- Người dùng xem được giao dịch chưa ghép, ghép một phần và đã ghép.
- Hệ thống ngăn ghép vượt số tiền còn lại.
- Có thể lưu quan hệ ghép một-một và ghép nhóm theo phạm vi được duyệt.
- Tổng đã ghép + chưa ghép được kiểm tra và cân bằng với tổng sao kê.
- AI không tự thực hiện ghép.
- Khi AI không hoạt động, người dùng vẫn có thể đối soát thủ công.
- Có thể truy vết người thao tác và lịch sử thay đổi.
