# Giữ hàng, xuất kho và nguồn dữ liệu dự báo

**WHS-FR-02 / WHS-MF-02 / WHS-AC-02 / WHS-RQ-CORE-02.** Nhân viên gửi yêu cầu từ đơn còn hiệu lực. Máy chủ xác minh quyền, tổ chức, kho, phiên bản đơn, SKU, vị trí, lô, đơn vị và lượng dương. Từ chối khi nguồn không xác thực. Thủ kho kiểm tra khả dụng, đặt giữ, chọn lô và xác nhận thực xuất. Gửi kết quả kèm mã nguồn cho Sales/POS/Ecommerce.

Ví dụ có 12, đang giữ 3, cách ly 2. Khả dụng 7. Giữ thêm 5 còn 2 khả dụng. Xuất 4 từ lần giữ mới thì thực tế còn 8, đang giữ 4, cách ly 2, khả dụng vẫn 2. Giải phóng 1 chưa giao thì khả dụng lên 3. Chỉ hủy phần chưa xuất. Đối soát phần giao thiếu, không tự giao bù.

| Tình huống | Cách xử lý dự kiến |
|---|---|
| Hai yêu cầu tới đồng thời | Khóa dòng số dư, đọc lại version và khả dụng trong transaction. Giới hạn theo lượng còn được phép giữ. |
| Không đủ hàng | Trả số có thể đáp ứng. Chính sách giữ một phần cần duyệt trước khi áp dụng. |
| Gửi trùng, sai phiên bản hoặc lỗi ghi sổ | Unique theo tổ chức và mã yêu cầu. Trùng nội dung trả kết quả cũ. Khác nội dung hoặc version cũ báo conflict. Lỗi giữa chừng rollback cả phiếu và sổ. |

## WHS-FR-06 / WHS-MF-06 / WHS-AC-06 · WHS-AI-01

Khảo sát [Online Retail II, D. Chen, UCI](https://doi.org/10.24432/C5CG6D) cho bước thử tổng hợp lượng bán. Nguồn có mã mặt hàng, số lượng, ngày hóa đơn và chỉ dấu hủy. Quốc gia khách hàng không đại diện cho kho. Thiếu lịch hết hàng và mã kho thực, không coi hóa đơn hủy là hàng đã trả. Chưa tải vào dự án. Cần xuất có quyền từ hệ thống bán hàng và sổ kho để nối SKU–kho–tuần, khuyến mại biết tại cutoff và hàng trả tách riêng.

Nhãn là nhu cầu tương lai, không gán tuần hết hàng thành nhu cầu bằng 0. Dự kiến 20 chuỗi × ít nhất 104 tuần, ba lần đánh giá cuốn chiếu theo thời gian, giữ ít nhất 12 tuần cuối để test. Chốt split trước khi học chuẩn hóa. Dự báo phân vị p10/p50/p90 theo 4, 8, 12 tuần. So seasonal naive, Croston/SBA và hồi quy trễ. Đo WAPE/MASE, pinball và độ phủ theo nhóm bán chậm, nhanh, mới. Theo chuẩn §5, mục tiêu giảm lỗi tương đối ít nhất 10% so với seasonal naive, độ phủ mục tiêu 70–90%. Chưa đo. Người có quyền quyết định đề xuất, không tự tăng tồn.
