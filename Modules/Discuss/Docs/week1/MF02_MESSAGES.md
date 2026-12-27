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

## Đề xuất thiết kế của nhóm (chờ Leader review)

Toàn bộ mục này là **đề xuất của nhóm** theo mục 10, không phải quy định có sẵn trong đặc tả. Chỗ phụ thuộc G0 ghi `TBD`.

### Màn hình

| Mã | Màn hình | Nội dung và thao tác | Truy vết |
| --- | --- | --- | --- |
| S05 | Hội thoại kênh | Danh sách tin theo thời gian (hiện múi giờ), ô soạn tin; trạng thái `đang gửi`, `chưa xác nhận` (kèm nút gửi lại), `đã gửi` | MF-02, AC-02 |
| S06 | Luồng trả lời | Tin gốc và các trả lời | FR-02 |
| S07 | Sửa / thu hồi | Chỉ hiện khi được phép; đánh dấu "đã sửa"/"đã thu hồi" | RQ-CORE-02 |

### Dữ liệu

| Bảng | Cột chính | Ràng buộc / index |
| --- | --- | --- |
| `discuss_messages` | `id`, `channel_id`, `sender_id`, `thread_root_id` (null), `reply_to_id` (null), `body` (text), `request_key` (36), `request_hash` (64), `version` (uint, mặc định 1), `edited_at`, `recalled_at` (null), timestamps | unique `(sender_id, request_key)`; index `(channel_id, id)`, `(thread_root_id, id)` |
| `discuss_message_revisions` | `id`, `message_id`, `version`, `body`, `actor_id`, `action` (20: `edit`/`recall`), `created_at` | unique `(message_id, version)` |

- Thu hồi không xóa dòng (mục 5, quy tắc 2). Ai được xem bản cũ và giữ bao lâu: `TBD` (G0-02, G0-03).
- Trạng thái "đã nhận → đã gửi" (mục 4): `chưa xác nhận` chỉ tồn tại ở client; dòng đã commit là đã nhận. Trạng thái "đã đọc" dùng `last_read_message_id`; có hiển thị cho người khác hay không: `TBD` (MF-02 bước 5 yêu cầu theo chính sách).

### API

Cùng tiền tố và middleware với [MF-01](MF01_CHANNELS.md); mọi route kiểm tra thành viên trước khi xử lý.

| Method, path | Request | Thành công | Lỗi dự kiến | Truy vết |
| --- | --- | --- | --- | --- |
| `GET /channels/{id}/messages?before=&limit=` | — | 200, phân trang theo `id` | 404 | FR-02 |
| `GET /messages/{id}/thread` | — | 200 | 404 | FR-02 |
| `POST /channels/{id}/messages` | `request_key` (UUID), `body`, `reply_to_id?` | 201 tin mới; 200 tin đã nhận khi gửi lại | 403, 404, 409, 422 | MF-02 |
| `PATCH /messages/{id}` | `body`, `version` | 200 | 403, 404, 409, 422 | RQ-CORE-02 |
| `POST /messages/{id}/recall` | `version` | 200 | 403, 404, 409 | RQ-CORE-02 |
| `PUT /channels/{id}/read` | `message_id` | 204 | 404, 422 | MF-02 bước 5 |

### Chống gửi lặp

1. Client sinh `request_key` một lần cho mỗi lần soạn–gửi và giữ nguyên khi thử lại (kể cả sau khi tải lại trang).
2. Server kiểm tra quyền hiện tại, rồi tìm `(sender_id, request_key)`.
3. Đã có và `request_hash` (từ `channel_id`, `reply_to_id`, `body`) trùng → 200, trả tin cũ. Khác hash → 409.
4. Chưa có → insert trong transaction. Nếu hai request đồng thời vi phạm unique, request thua đọc lại và trả tin đã tạo.
5. Người đã bị xóa khỏi kênh gửi lại cùng mã → 404, không trả nội dung cũ.

### Quy tắc khác

- `reply_to_id` phải thuộc cùng kênh; `thread_root_id` do server suy ra, không nhận từ client.
- Kênh `archived` không nhận tin mới (AC-05, giao diện với MF-05). Khi gửi phải khóa/kiểm tra trạng thái kênh trong cùng transaction.
- Sửa/thu hồi: `version` cũ → 409. Đề xuất chỉ tác giả được sửa; quyền thu hồi của chủ kênh và thời hạn: `TBD` (G0-03).
- Giới hạn độ dài và nội dung được phép (MF-02 bước 2): `TBD`.
- Sau khi sửa/thu hồi, phát sự kiện có `message_id`, `version` để MF-04, MF-05 và AI-01 đánh dấu kết quả cũ hết hiệu lực.
- Nội dung tin được escape khi hiển thị; không render HTML do người dùng nhập.

### Ma trận truy vết và kiểm tra

| Tiêu chí | Thiết kế đáp ứng | Cách kiểm tra |
| --- | --- | --- |
| MF02-T01 | Unique `(sender_id, request_key)` | Bỏ response đầu, gửi lại → đúng 1 dòng; thử 2 request đồng thời |
| MF02-T02 | Chống gửi lặp bước 3 | Gửi lại cùng mã → 200 cùng `id`; đổi `body` → 409 |
| MF02-T03 | `discuss_messages` | Trả lời một tin → đủ tác giả, nội dung, thời điểm, `thread_root_id` |
| MF02-T04 | `PATCH`, `recall`, revisions | Người khác sửa → 403; sửa hợp lệ → có revision |
| MF02-T05 | `version` | Hai tab cùng sửa một version → tab sau nhận 409 |
