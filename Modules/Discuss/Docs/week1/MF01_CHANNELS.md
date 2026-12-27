# DSC-MF-01 — Tạo kênh và quản lý thành viên

**Loại tài liệu:** Phân tích yêu cầu và đầu việc thiết kế Tuần 1; chưa phải API/schema đã được duyệt.
**Phụ trách:** Nguyễn Mai Nam Hải.
**Truy vết:** DSC-FR-01, DSC-MF-01, DSC-AC-01, DSC-RQ-CORE-01.

## Yêu cầu có trong đặc tả

Nguồn: [REQUIREMENTS.md](../../REQUIREMENTS.md), mục 5, 6 và 12.

- Tác nhân chính là chủ kênh; tiền điều kiện là có quyền tạo kênh trong đơn vị.
- Luồng nêu việc nhập tên, mục đích, loại kênh; chọn thành viên; kiểm tra privacy/quyền mời; tạo kênh và ghi chủ; thông báo theo phạm vi.
- Người được mời không hợp lệ thì không được thêm.
- Đổi kênh riêng thành công khai cần quyền và ghi nhận quyết định.
- DSC-AC-01: người ngoài không mở được kênh riêng bằng đường dẫn trực tiếp.
- DSC-RQ-CORE-01 yêu cầu thiết kế channel, privacy, members và role changes; membership phải được kiểm tra ở server và thay đổi quyền phải được đồng bộ.
- Tình huống bổ sung ở RQ-CORE-01: người bị xóa khỏi kênh không đọc được thread summary hoặc attachment qua link cũ.

## Phần nhóm cần thiết kế và review

Mục 10 yêu cầu thiết kế màn hình, API và dữ liệu có truy vết FR/MF. Đặc tả không cung cấp sẵn tên bảng/cột, kiểu dữ liệu, route, HTTP method, request/response, hay mã lỗi. Nhóm tự lập bản thiết kế cho các phần này phải ghi rõ **“đề xuất của nhóm”**, kèm mã yêu cầu hỗ trợ và các câu hỏi chưa chốt; không ghi như quy định của thầy.

| Phần cần thiết kế | Căn cứ bắt buộc | Nội dung chưa được đặc tả |
| --- | --- | --- |
| Dữ liệu kênh/thành viên | Tên, loại, chủ, thành viên, mục đích; privacy và role changes (mục 4, RQ-CORE-01) | Tên bảng/cột, ID, kiểu dữ liệu, khóa/index |
| Luồng tạo/quản lý thành viên | DSC-MF-01, DSC-AC-01 | Route, method, payload, response và mã HTTP |
| Màn hình | Các bước trong DSC-MF-01 | Bố cục và thao tác giao diện cụ thể |
| Privacy/role | Mục 5, RQ-CORE-01 và các điểm G0 | Giá trị privacy, danh sách role và quyền chi tiết |

## Tiêu chí kiểm tra lấy từ yêu cầu

| ID | Căn cứ | Kết quả cần chứng minh |
| --- | --- | --- |
| MF01-T01 | DSC-AC-01 | Người ngoài không mở được kênh riêng bằng đường dẫn trực tiếp |
| MF01-T02 | DSC-MF-01, nhánh ngoại lệ | Người được mời không hợp lệ không được thêm |
| MF01-T03 | DSC-MF-01, nhánh ngoại lệ | Đổi private sang public chỉ khi có quyền và có ghi nhận quyết định |
| MF01-T04 | DSC-RQ-CORE-01 | Người bị xóa khỏi kênh không đọc thread summary/attachment qua link cũ |

Các tiêu chí là diễn giải kiểm tra từ yêu cầu, không quy định cách cài đặt hay mã HTTP. G0 chưa chốt phải tiếp tục để `OPEN`.
