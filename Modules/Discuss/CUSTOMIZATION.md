# Khai báo custom Discuss — Tuần 1 (G0)

- **Trạng thái:** Bản nháp để nhóm thảo luận; chưa phải policy đã được duyệt.
- **Thời gian:** 21/12/2026–27/12/2026.
- **Phụ trách:** Nguyễn Minh Chung (Leader) điều phối G0/MF-05/tích hợp; Mai Nguyễn Nam Hải: DSC-MF-01/02 và DSC-AI-01; Phan Đình Phát: DSC-MF-03/04 và DSC-AI-02.
- **Truy vết:** DSC-FR-01..05, DSC-MF-01..05, DSC-AC-01..05, DSC-RQ-CORE-01..05, DSC-AI-01/02.
- **Căn cứ:** [REQUIREMENTS.md](REQUIREMENTS.md), mục 5–6 và 12.
- **Kế hoạch 5 tuần:** [roadmap-5-weeks.md](Docs/roadmap-5-weeks.md); đây là kế hoạch nhóm, chưa phải bằng chứng hoàn thành.

## Phạm vi tuần này

- Rà các quyết định G0 còn mở và ghi người xác nhận hoặc để `OPEN`.
- Chuẩn bị ERD và thiết kế màn hình/API/dữ liệu cho MF-01..05 theo mục 10; phần nhóm đề xuất phải truy vết và ghi rõ chưa được duyệt.
- Lập tiêu chí kiểm tra theo AC cho MF-01..05; chi tiết ở tài liệu MF, không tạo testcase task riêng.
- Lập kế hoạch nguồn/quyền/manifest/nhãn cho AI-01/02. Chưa thu thập hoặc đưa dữ liệu thật vào repo khi quyền chưa được xác nhận.
- Xác minh môi trường Docker theo README dự án; chỉ ghi kết quả nếu đã chạy thực tế.
- Tuần 1 chỉ phân tích và thiết kế; chưa tạo migration, chưa tuyên bố luồng nghiệp vụ hoặc model AI đã hoàn tất.

## Phân công và bằng chứng cần nộp

| Người phụ trách | Phạm vi | Bằng chứng cần nộp |
| --- | --- | --- |
| Nguyễn Minh Chung (Leader) | G0, DSC-MF-05, tích hợp và review | [APPROVAL.md](Docs/APPROVAL.md), ERD được nhóm review, kết quả Docker có thể tái hiện |
| Mai Nguyễn Nam Hải | DSC-MF-01/02; kế hoạch dữ liệu và đánh giá DSC-AI-01 | [MF01_CHANNELS.md](Docs/week1/MF01_CHANNELS.md), [MF02_MESSAGES.md](Docs/week1/MF02_MESSAGES.md), AI-01 plan có truy vết; nội dung được owner review |
| Phan Đình Phát | DSC-MF-03/04; kế hoạch dữ liệu và đánh giá DSC-AI-02 | [MF03_MF04.md](Docs/week1/MF03_MF04.md), AI-02 plan có truy vết; nội dung được owner review |

% tiến độ báo cáo là tỷ lệ đầu việc đã hoàn thành và có thể review trên tổng đầu việc đã giao; không phải tỷ lệ phân chia nhân lực. Chỉ tính bằng chứng đã có trên branch/PR hoặc kết quả chạy được.

## Điểm chưa được phép tự quyết

Các điểm G0 được nêu trong đặc tả được tổng hợp tại [APPROVAL.md](Docs/APPROVAL.md). Không thêm quyết định hoặc chi tiết API/schema ngoài nguồn; phần nhóm tự thiết kế phải đánh dấu là đề xuất và chờ review.

## Migration, route và kiểm thử

- Tuần 1 chỉ thiết kế; chưa thêm bảng nghiệp vụ.
- Nếu nhóm duyệt triển khai sau G0, migration/service/route đặt trong `Modules/Discuss/` theo hướng dẫn custom; provider phải nạp `Database/Migrations`.
- Kiểm tra ACL ở server trên từng kênh và tin nhắn; không dựa vào việc ẩn nút trên giao diện.
- Chưa chạy kiểm thử runtime trong thay đổi tài liệu này.
