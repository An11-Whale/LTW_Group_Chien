# DSC-MF-02 — Gửi tin nhắn và trả lời theo luồng

**Loại tài liệu:** Phân tích yêu cầu và đầu việc thiết kế Tuần 1; chưa phải API/schema đã được duyệt.
**Phụ trách:** Mai Nguyễn Nam Hải.
**Truy vết:** DSC-FR-02, DSC-MF-02, DSC-AC-02, DSC-RQ-CORE-02.

## Yêu cầu có trong đặc tả

Nguồn: [REQUIREMENTS.md](../../REQUIREMENTS.md), mục 4, 5, 6, 9 và 12.

- Tin nhắn có tác giả, nội dung, thời điểm, luồng trả lời và phiên bản (mục 4).
- Người dùng nhập tin hoặc chọn luồng trả lời; gửi kèm mã yêu cầu; lưu xác nhận và cung cấp cho thành viên có quyền (DSC-MF-02).
- Khi mất mạng, giữ trạng thái chưa xác nhận; gửi lại cùng mã thì trả tin đã nhận (DSC-MF-02).
- DSC-AC-02: một lần gửi không xuất hiện thành nhiều tin sau khi mạng phục hồi.
- DSC-RQ-CORE-02 nêu Message ID, thread/reply ID, text, timestamp và edit version; yêu cầu chống gửi lặp, kiểm tra quyền edit/delete, history theo policy được duyệt.
- Mục 4 yêu cầu kiểm tra version khi chuyển trạng thái đã xác nhận để tránh ghi đè đồng thời.
- Policy lịch sử khi sửa/thu hồi và retention cần được chốt theo mục 9.

## Phần nhóm cần thiết kế và review

Mục 10 yêu cầu thiết kế màn hình, API và dữ liệu có truy vết FR/MF. Đặc tả không quy định route, HTTP method, header cụ thể, cấu trúc request/response, mã lỗi, tên bảng/cột hay kiểu dữ liệu. Nếu nhóm đề xuất các chi tiết đó, phải ghi **“đề xuất của nhóm”**, dẫn nguồn yêu cầu và chờ review; không ghi như chuẩn do thầy cung cấp.

| Phần cần thiết kế | Căn cứ bắt buộc | Nội dung chưa được đặc tả |
| --- | --- | --- |
| Dữ liệu tin nhắn | Message ID, thread/reply ID, text, timestamp, edit version (RQ-CORE-02) | Tên bảng/cột, kiểu dữ liệu và cấu trúc lưu trữ |
| Gửi/trả lời | DSC-MF-02; tin có tác giả, thời điểm và luồng liên quan | Route, method, payload/response và cách biểu diễn mã yêu cầu |
| Sửa/thu hồi/lịch sử | RQ-CORE-02; policy được duyệt | Quyền cụ thể, thời hạn sửa/thu hồi và retention |
| Màn hình | Các bước trong DSC-MF-02 | Bố cục và thao tác giao diện cụ thể |

## Tiêu chí kiểm tra lấy từ yêu cầu

| ID | Căn cứ | Kết quả cần chứng minh |
| --- | --- | --- |
| MF02-T01 | DSC-AC-02 | Retry sau mất mạng không tạo nhiều tin |
| MF02-T02 | DSC-MF-02, nhánh ngoại lệ | Gửi lại cùng mã yêu cầu trả tin đã nhận |
| MF02-T03 | DSC-FR-02, mục 4 | Tin có tác giả, nội dung, thời điểm và quan hệ luồng trả lời |
| MF02-T04 | DSC-RQ-CORE-02 | Quyền edit/delete được kiểm tra và history tuân theo policy đã duyệt |
| MF02-T05 | Mục 4, quy tắc version | Thay đổi đồng thời không ghi đè version đã xác nhận |

Các tiêu chí là diễn giải kiểm tra từ yêu cầu; không quy định route, cấu trúc response hay mã HTTP. G0 chưa chốt phải tiếp tục để `OPEN`.
