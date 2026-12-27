# Hợp đồng thiết kế DSC-MF-02 — Tin nhắn và trả lời

**Trạng thái:** Đề xuất tuần 1, chờ G0; chưa phải API production.
**Phụ trách:** Phan Đình Phát.
**Truy vết:** DSC-FR-02, DSC-MF-02, DSC-AC-02, DSC-RQ-CORE-02.

## Đối tượng tối thiểu đề xuất

- **Message:** `id`, `channel_id`, `sender_id`, nullable `reply_to_id`, `client_request_id`, `request_hash`, `body`, `edit_version`, timestamps.
- Hành vi edit/retract, snapshot lịch sử và retention chỉ triển khai sau khi policy được duyệt tại [APPROVAL.md](../APPROVAL.md).
- Mọi ID người gửi lấy từ authenticated actor; không nhận `sender_id` làm quyền từ client.

## API dự kiến

| Method / path | Ý nghĩa | Điều kiện server |
| --- | --- | --- |
| `GET /modules/discuss/channels/{channel}/messages` | Đọc tin theo phạm vi được phép | Xác minh membership/visibility hiện tại trước khi query |
| `POST /modules/discuss/channels/{channel}/messages` | Gửi tin hoặc reply | Channel cho phép gửi; actor có quyền; reply parent thuộc cùng channel |
| `PATCH /modules/discuss/messages/{message}` | Sửa tin nếu policy cho phép | Kiểm tra quyền sửa và `expected_version`; ghi lịch sử nếu policy yêu cầu |
| `DELETE /modules/discuss/messages/{message}` | Thu hồi tin nếu policy cho phép | Kiểm tra quyền; giữ dấu vết theo policy, không hard-delete mặc định |

### Gửi tin và idempotency

```http
POST /modules/discuss/channels/{channel}/messages
Idempotency-Key: <client-generated-uuid>
Content-Type: application/json
```

```json
{
  "body": "Cập nhật tiến độ",
  "reply_to_id": null
}
```

- Ràng buộc unique được lưu ở database trên actor + idempotency key; check-before-insert không đủ chống race.
- Cùng key + cùng request signature trả lại message đã tạo, không sinh message thứ hai.
- Cùng key + payload khác trả `409 Conflict`.
- Tạo message và ghi nhận idempotency phải an toàn khi request retry hoặc chạy đồng thời.
- Reply phải thuộc đúng channel; không cho reply vào tin nhắn thuộc channel khác hoặc record không được actor đọc.

### Sửa/thu hồi và lỗi

- Sửa cần `expected_version`; mismatch trả `409`, không ghi đè phiên bản mới.
- Ai được sửa/thu hồi, có thời hạn hay không và cách hiển thị nội dung thu hồi là quyết định G0.
- Lỗi dự kiến: `401` chưa đăng nhập, `403/404` không có quyền, `422` payload sai, `409` idempotency/version conflict, `410` nếu policy chọn trạng thái hết hiệu lực.

## Test cases bắt buộc

| ID | Tình huống | Kết quả mong đợi |
| --- | --- | --- |
| MF02-T01 | Thành viên gửi tin vào channel đang hoạt động | Có đúng một tin, actor/time do server ghi |
| MF02-T02 | Retry cùng key và cùng payload sau mất response | Trả lại cùng message ID, không tạo bản sao |
| MF02-T03 | Dùng lại key với payload khác | `409`; không tạo thêm tin |
| MF02-T04 | Reply đến parent trong cùng channel | Lưu đúng quan hệ reply |
| MF02-T05 | Reply đến parent channel khác | Từ chối; không rò nội dung parent |
| MF02-T06 | Người ngoài hoặc thành viên đã bị gỡ gửi tin | Bị từ chối |
| MF02-T07 | Channel archived/inactive | Không nhận tin mới theo DSC-AC-05 sau khi policy được chốt |
| MF02-T08 | Hai tab sửa cùng version | Bản gửi sau nhận `409`; không ghi đè |
| MF02-T09 | Client giả `sender_id` hoặc version không hợp lệ | Không thể mạo danh hoặc bỏ qua optimistic lock |

**Nghiệm thu:** DSC-AC-02 phải chứng minh gửi lại cùng request không tạo nhiều tin.
