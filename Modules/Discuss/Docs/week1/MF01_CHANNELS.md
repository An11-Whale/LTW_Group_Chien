# DSC-MF-01 — Tạo kênh và quản lý thành viên

**Loại tài liệu:** Phân tích yêu cầu và đầu việc thiết kế Tuần 1; chưa phải API/schema đã được duyệt.
**Phụ trách:** Mai Nguyễn Nam Hải.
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

## Đề xuất thiết kế của nhóm (chờ Leader review)

Toàn bộ mục này là **đề xuất của nhóm** theo mục 10, không phải quy định có sẵn trong đặc tả. Chỗ phụ thuộc G0 ghi `TBD`.

### Màn hình

| Mã | Màn hình | Nội dung và thao tác | Truy vết |
| --- | --- | --- | --- |
| S01 | Danh sách kênh | Chỉ hiện kênh người dùng đang là thành viên (việc liệt kê kênh công khai: `TBD`, G0-01); nút tạo kênh | DSC-FR-01, AC-01 |
| S02 | Tạo kênh | Nhập tên, mục đích, loại; chọn thành viên; báo rõ người không hợp lệ | MF-01 bước 1–4 |
| S03 | Thành viên kênh | Xem, thêm, xóa thành viên; đổi vai trò | MF-01, RQ-CORE-01 |
| S04 | Đổi phạm vi riêng tư | Nhập lý do, xác nhận trước khi đổi private sang public | MF-01 ngoại lệ 2 |

### Dữ liệu

Tiền tố `discuss_`; dùng `string` thay `ENUM` (mục 8, khả chuyển). Khóa ngoại dùng `noActionOnDelete()`, không xóa dây chuyền để giữ lịch sử.

| Bảng | Cột chính | Ràng buộc / index |
| --- | --- | --- |
| `discuss_channels` | `id`, `name` (150), `purpose` (text), `type` (30), `privacy` (20), `owner_id` → `users`, `status` (20: `active`/`archived`), `version` (uint), timestamps | index `(owner_id)`, `(status, privacy)` |
| `discuss_channel_members` | `id`, `channel_id`, `user_id`, `role` (20), `joined_at`, `removed_at` (null), `last_read_message_id` (null), timestamps | unique `(channel_id, user_id)`; index `(user_id, removed_at)` |
| `discuss_channel_events` | `id`, `channel_id`, `actor_id`, `target_user_id` (null), `action` (40), `before` (json), `after` (json), `reason` (null), `created_at` | chỉ thêm, không sửa; index `(channel_id, id)` |

- Người bị xóa: ghi `removed_at`, không xóa dòng. Thêm lại thì cập nhật dòng cũ; lịch sử nằm ở `discuss_channel_events`. Thành viên thêm lại có đọc được tin trong khoảng vắng mặt hay không: `TBD` (G0-02).
- Giá trị `type`, `privacy`: `TBD` (G0-01). `role` đề xuất `owner`, `member` theo bảng tác nhân (mục 3); quyền chi tiết của điều phối: `TBD`.
- "Quyền tạo kênh trong đơn vị": lõi hiện có `access Discuss` nhưng bảng `users` chưa có khái niệm đơn vị. Permission tạo kênh và phạm vi đơn vị: `TBD`.

### API

Route đặt trong `Modules/Discuss/Routes/web.php`, middleware `auth`, `can:access Discuss` (scanner đã bọc `web`, `module.active:Discuss`). Tiền tố `/modules/discuss`.

| Method, path | Request | Thành công | Lỗi dự kiến | Truy vết |
| --- | --- | --- | --- | --- |
| `GET /channels` | — | 200, kênh đang tham gia | — | FR-01 |
| `POST /channels` | `name`, `purpose`, `type`, `privacy`, `member_ids[]` | 201, `id`, `version` | 403, 422 | MF-01 |
| `GET /channels/{id}` | — | 200 | 404 | AC-01 |
| `POST /channels/{id}/members` | `user_id`, `role` | 201 | 403, 404, 422 | MF-01 |
| `PATCH /channels/{id}/members/{userId}` | `role`, `version` | 200 | 403, 404, 409 | RQ-CORE-01 |
| `DELETE /channels/{id}/members/{userId}` | `version` | 204 | 403, 404, 409 | RQ-CORE-01 |
| `PATCH /channels/{id}/privacy` | `privacy`, `reason`, `version` | 200 | 403, 404, 409, 422 | MF-01 ngoại lệ 2 |

### Quy tắc xử lý

1. Người ngoài truy cập kênh riêng nhận **404** để không lộ sự tồn tại của kênh. 403 chỉ dùng cho thành viên thiếu quyền thao tác.
2. `owner_id` lấy từ người đăng nhập, không nhận từ client.
3. Người được mời hợp lệ (đề xuất): tài khoản tồn tại và có `access Discuss`. Nếu `member_ids` có người không hợp lệ thì trả 422 kèm danh sách, không tạo kênh một phần.
4. Tạo kênh, thêm chủ, thêm thành viên và ghi event trong một `DB::transaction()`; thông báo gửi sau commit (giao diện với MF-04).
5. Đổi thành viên/privacy: khóa dòng kênh, so `version`, tăng `version`.
6. Mọi nơi đọc nội dung kênh (tin, file, tóm tắt, tìm kiếm, job) gọi chung một service kiểm tra thành viên đang hiệu lực tại thời điểm đọc; không cache quyền qua request (RQ-CORE-01).

**Rủi ro cần Leader chốt:** `AppServiceProvider` có `Gate::before` cho Super Admin qua mọi Gate/Policy. Nếu kiểm tra thành viên viết bằng Policy, Super Admin không thuộc kênh vẫn đọc được kênh riêng. Đề xuất: quyền đọc nội dung kiểm tra bằng service riêng, không đi qua Gate; việc xử lý sự cố của quản trị (mục 3) dùng quyền riêng có audit. Trạng thái: `OPEN`.

### Ma trận truy vết và kiểm tra

| Tiêu chí | Thiết kế đáp ứng | Cách kiểm tra |
| --- | --- | --- |
| MF01-T01 | Quy tắc 1, 6 | User B gọi `GET /channels/{id}` kênh riêng của A → 404; lặp lại với Super Admin theo quyết định ở trên |
| MF01-T02 | Quy tắc 3 | Tạo kênh có một ID không hợp lệ → 422, không phát sinh dòng nào |
| MF01-T03 | `PATCH .../privacy`, events | Người không có quyền → 403; chủ kênh đổi có lý do → có event `before`/`after` |
| MF01-T04 | `removed_at`, quy tắc 6 | Xóa B rồi B mở lại link cũ → 404 (attachment/summary phối hợp MF-03, MF-06) |
