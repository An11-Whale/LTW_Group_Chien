# Hợp đồng thiết kế DSC-MF-01 — Kênh và thành viên

**Trạng thái:** Đề xuất tuần 1, chờ G0; chưa phải API production.
**Phụ trách:** Nguyễn Mai Nam Hải.
**Truy vết:** DSC-FR-01, DSC-MF-01, DSC-AC-01, DSC-RQ-CORE-01.

## Đối tượng tối thiểu đề xuất

- **Channel:** `id`, `name`, `purpose`, `visibility`, `status`, `created_by`, timestamps.
- **Membership:** `channel_id`, `user_id`, `role`, `status`, `joined_at`, `removed_at`.
- `visibility`, role, quyền tạo kênh, lịch sử membership và chính sách archive phải được chốt trong [APPROVAL.md](../APPROVAL.md).

## API dự kiến

Prefix đề xuất: `/modules/discuss/channels`; route names và payload cuối cùng cần review cùng Leader.

| Method / path | Ý nghĩa | Điều kiện server |
| --- | --- | --- |
| `GET /modules/discuss/channels` | Liệt kê kênh hiện người dùng được phép thấy | Query theo membership/visibility đã duyệt; không lấy danh sách toàn cục rồi ẩn bằng UI |
| `POST /modules/discuss/channels` | Tạo kênh | Xác minh quyền tạo; actor hiện tại là creator; validate member IDs và quyền mời |
| `GET /modules/discuss/channels/{channel}` | Xem kênh | 404/403 theo policy đã chốt nếu actor không được truy cập |
| `POST /modules/discuss/channels/{channel}/members` | Thêm thành viên | Kiểm tra role được phép mời, user hợp lệ, chống thêm trùng |
| `DELETE /modules/discuss/channels/{channel}/members/{user}` | Thu hồi membership | Kiểm tra quyền quản lý; hiệu lực tức thời với request tiếp theo |

### Request minh họa

```json
{
  "name": "Kế hoạch dự án",
  "purpose": "Trao đổi nội bộ",
  "visibility": "private",
  "member_ids": [12, 18]
}
```

`visibility` chỉ là giá trị minh họa, không được dùng làm mặc định cho đến khi G0 chốt danh mục visibility. Server không nhận `created_by` hoặc quyền/role đặc biệt do client tự chọn.

### Quy tắc và lỗi cần thống nhất

- Validate tên/mục đích và giới hạn độ dài theo chuẩn chung của dự án.
- Không tiết lộ channel private qua show, list, nested resource hoặc ID đoán được.
- Không tin `member_ids` là bằng chứng người gọi có quyền mời.
- Đổi/gỡ membership phải làm mất quyền ở các request kế tiếp; cache nếu có phải invalidated.
- Lỗi dự kiến: `401` chưa đăng nhập, `403/404` không được phép theo policy, `422` dữ liệu sai, `409` conflict trạng thái.

## Test cases bắt buộc

| ID | Tình huống | Kết quả mong đợi |
| --- | --- | --- |
| MF01-T01 | Thành viên truy cập channel private được tham gia | Chỉ thấy trường được phép |
| MF01-T02 | Người ngoài truy cập URL/ID channel private | Bị từ chối; không rò nội dung |
| MF01-T03 | Thành viên bị gỡ quyền rồi gọi lại URL cũ | Request mới bị từ chối |
| MF01-T04 | Người không có quyền thêm thành viên | Không đổi membership |
| MF01-T05 | Thêm cùng user lặp lại | Kết quả idempotent hoặc conflict theo hợp đồng đã chốt; không tạo membership trùng |
| MF01-T06 | Client gửi `created_by`/role giả | Server bỏ qua hoặc validation reject; không nâng quyền |
| MF01-T07 | User được mời không hợp lệ | Không tạo membership một phần |
| MF01-T08 | Channel inactive/archived | Quyền đọc/ghi theo trạng thái đã chốt, không tự suy diễn |

**Nghiệm thu:** DSC-AC-01 phải chứng minh người ngoài không mở được channel private bằng đường dẫn trực tiếp.
