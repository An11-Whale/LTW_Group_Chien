# 09. Kịch bản kiểm thử dự kiến

Tất cả ca dưới đây ở trạng thái **chưa chạy**. Số liệu là dữ liệu minh họa thiết kế, không phải benchmark AI. Các ca phụ thuộc policy được ghi rõ.

| Mã | Căn cứ | Dữ liệu/thao tác | Kết quả mong đợi |
|---|---|---|---|
| TC03-01 | ACC-AC-03 | Dùng lại bằng chứng E1 cho cùng khoản nợ | Từ chối phân bổ lần hai |
| TC03-02 | ACC-RQ-CORE-03 | Nợ còn 100; hai yêu cầu đồng thời mỗi yêu cầu 100 | Chỉ một giao dịch thành công; tổng không vượt 100 |
| TC03-03 | ACC-MF-03 | Duyệt nhưng chưa có xác nhận ngân hàng | Chờ chi, chưa ghi nhận đã thanh toán |
| TC03-04 | ACC-MF-03 | Nợ 100, đề nghị 120 | Tách 20 trả trước theo policy; không phân bổ vượt 100 |
| TC03-05 | ACC-RQ-CORE-03 | Người không có quyền duyệt | Từ chối, không thay đổi trạng thái |
| TC03-06 | ACC-MF-03 | Bằng chứng chi hợp lệ | Lưu chứng cứ, bàn giao Invoicing phân bổ; gửi lại không phân bổ trùng |
| TC04-01 | ACC-MF-04 | Nhập lại dòng sao kê có cùng ID | Bỏ qua dòng đã ghi nhận |
| TC04-02 | ACC-RQ-CORE-04 | Khoản thu 100, hai hóa đơn 60 và 45, phí 5 | Đối chiếu 60+45−5=100 theo policy phí; số dư từng dòng đúng |
| TC04-03 | ACC-RQ-CORE-04 | Dòng còn 40, yêu cầu ghép 50 | Validator từ chối |
| TC04-04 | ACC-AI-01-RQ-08/09 | AI timeout hoặc không khả dụng | Vẫn ghép thủ công, không tự ghi sổ |
| TC04-05 | ACC-AI-01-RQ-08/09 | Bút toán hoặc quyền thay đổi sau khi tạo gợi ý | Gợi ý hết hiệu lực; không áp dụng |
| TC04-06 | ACC-RQ-CORE-04 | Lỗi khi lưu nhóm ghép nhiều dòng | Rollback toàn bộ, không ghi dở |
| TC04-07 | ACC-AC-04 | Sao kê 100, ghép 60 | Partially Matched; đã ghép 60 + chưa ghép 40 = 100 |
| TC04-08 | ACC-MF-04 | Hai bút toán cùng số tiền, khác đối tác | Hiển thị ứng viên, yêu cầu người dùng chọn |
| TC04-09 | ACC-AI-01-RQ-04/08 | AI trả nhóm có sai tiền tệ và cùng số tiền khác khách | Validator chặn sai tiền tệ; không tự xác nhận |
| TC04-10 | ACC-AI-01-RQ-04 | Chưa có bút toán phù hợp hoặc thiếu dữ liệu | no_match hoặc abstained; không tự ghép |
| TC04-11 | ACC-MF-04 | Chốt phiên còn dòng chưa ghép | Xuất danh sách tồn, phân biệt dòng đã ghép và chênh lệch; điều kiện chốt theo policy |
| TC04-12 | ACC-AI-01-RQ-04 | Phản hồi AI có hơn 3 nhóm hoặc thiếu phiên bản | Không áp dụng phản hồi sai schema |
| TC04-13 | ACC-AI-01-RQ-08 | Kế toán từ chối gợi ý | Lưu trạng thái đề nghị; chứng từ gốc không đổi |

