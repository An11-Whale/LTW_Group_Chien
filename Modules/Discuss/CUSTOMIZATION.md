# Khai báo custom Discuss — Tuần 1 (G0)

- **Trạng thái:** Bản nháp để nhóm thảo luận; chưa phải policy đã được duyệt.
- **Thời gian:** 21/12/2026–27/12/2026.
- **Phụ trách:** Nguyễn Minh Chung (Leader) điều phối; Nguyễn Mai Nam Hải: DSC-MF-01; Phan Đình Phát: DSC-MF-02.
- **Truy vết:** DSC-FR-01/02, DSC-MF-01/02, DSC-AC-01/02, DSC-RQ-CORE-01/02.
- **Căn cứ:** [REQUIREMENTS.md](REQUIREMENTS.md), mục 5–6 và 12.

## Phạm vi tuần này

- Chốt các quyết định G0 còn mở và ghi người xác nhận.
- Thiết kế ERD và hợp đồng HTTP cho kênh/thành viên và tin nhắn/trả lời.
- Lập test matrix cho ACL, gửi trùng, reply sai kênh và conflict phiên bản.
- Xác minh môi trường Docker theo README dự án; chỉ ghi kết quả nếu đã chạy thực tế.
- Chưa triển khai MF-03..07; chưa tạo migration hoặc tuyên bố các model AI đã được huấn luyện.

## Phân công và bằng chứng cần nộp

| Người phụ trách            | Phạm vi                                                      | Bằng chứng hoàn thành                                                                 |
| -------------------------- | ------------------------------------------------------------ | ------------------------------------------------------------------------------------- |
| Nguyễn Minh Chung (Leader) | G0, quyết định nghiệp vụ, tích hợp ERD, môi trường và review | [APPROVAL.md](Docs/APPROVAL.md), ERD được nhóm review, kết quả Docker có thể tái hiện |
| Nguyễn Mai Nam Hải         | DSC-MF-01 — kênh và thành viên                               | [MF01_CHANNELS.md](Docs/week1/MF01_CHANNELS.md), API/data contract và ca kiểm thử    |
| Phan Đình Phát             | DSC-MF-02 — tin nhắn và trả lời                              | [MF02_MESSAGES.md](Docs/week1/MF02_MESSAGES.md), API/data contract và ca kiểm thử   |

% tiến độ báo cáo là tỷ lệ đầu việc đã hoàn thành và có thể review trên tổng đầu việc đã giao; không phải tỷ lệ phân chia nhân lực. Chỉ tính bằng chứng đã có trên branch/PR hoặc kết quả chạy được.

## Điểm chưa được phép tự quyết

Privacy/visibility của kênh, ai được tạo hoặc mời thành viên, quyền sửa/thu hồi tin, retention/history, và cách mở lại kênh lưu trữ đều cần nhóm/chủ nghiệp vụ xác nhận tại [APPROVAL.md](Docs/APPROVAL.md). Mọi mặc định trong ERD/API dưới đây là đề xuất kỹ thuật để review, không phải policy đã duyệt.

## Migration, route và kiểm thử

- Tuần 1 chỉ thiết kế; chưa thêm bảng nghiệp vụ.
- Nếu nhóm duyệt triển khai sau G0, migration/service/route đặt trong `Modules/Discuss/` theo hướng dẫn custom; provider phải nạp `Database/Migrations`.
- Kiểm tra ACL ở server trên từng kênh và tin nhắn; không dựa vào việc ẩn nút trên giao diện.
- Chưa chạy kiểm thử runtime trong thay đổi tài liệu này.
