# W1-D4.2 – Database Design: `invoice_ai_extractions`

## 1. Mục đích

Bảng `invoice_ai_extractions` được thiết kế để lưu trữ các lần xử lý và kết quả trích xuất thông tin hóa đơn bằng AI.

Bảng phục vụ yêu cầu BIL-AI-01: trích xuất thông tin hóa đơn từ PDF hoặc hình ảnh, hỗ trợ nhiều mẫu hóa đơn và nhiều dòng hàng.

Các chức năng chính:

- Lưu thông tin mỗi lần chạy trích xuất AI.
- Liên kết kết quả với file hóa đơn gốc.
- Lưu dữ liệu header và danh sách line items dưới dạng JSON.
- Lưu độ tin cậy (confidence) của từng trường.
- Lưu vị trí dữ liệu trên tài liệu gốc (page, bounding box).
- Theo dõi trạng thái xử lý và kết quả xác nhận của người dùng.
- Hỗ trợ kiểm tra lại kết quả khi file nguồn hoặc phiên bản AI thay đổi.

**Nguyên tắc:** AI chỉ đưa ra kết quả đề xuất. Người dùng phải kiểm tra và xác nhận trước khi dữ liệu được áp dụng vào Vendor Bill.

## 2. Quan hệ với các bảng hiện có

Bảng `invoice_ai_extractions` dự kiến liên kết với:

- `invoice_attachments`: xác định file đầu vào của lần trích xuất.
- `users`: xác định người thực hiện xác nhận hoặc từ chối kết quả.

Quan hệ dự kiến:

- Một file đính kèm có thể có nhiều lần trích xuất AI.
- Một người dùng có thể xác nhận hoặc từ chối nhiều kết quả AI.

Không tạo thêm bảng nghiệp vụ Vendor Bill. Thành viên D chỉ liên kết với các bảng Vendor Bill hiện có do thành viên B quản lý, gồm `invoice_vendor_bills` và `invoice_vendor_bill_items`.

## 3. Thiết kế các trường dữ liệu

| STT | Tên trường | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|---|
| 1 | `id` | BIGINT UNSIGNED | PK | Mã lần trích xuất |
| 2 | `attachment_id` | BIGINT UNSIGNED | FK, NOT NULL | File đầu vào |
| 3 | `job_id` | UUID | NOT NULL | Mã công việc xử lý |
| 4 | `idempotency_key` | VARCHAR(100) | NOT NULL | Khóa chống xử lý trùng |
| 5 | `input_sha256` | CHAR(64) | NOT NULL | Hash file đầu vào |
| 6 | `source_version` | INT UNSIGNED | NOT NULL | Phiên bản nguồn |
| 7 | `schema_version` | VARCHAR(30) | NOT NULL | Phiên bản schema |
| 8 | `model_version` | VARCHAR(100) | NULL | Phiên bản model AI |
| 9 | `status` | VARCHAR(30) | NOT NULL | Trạng thái xử lý |
| 10 | `extracted_data` | JSON | NULL | Kết quả header và line items |
| 11 | `field_confidence` | JSON | NULL | Độ tin cậy từng trường |
| 12 | `field_evidence` | JSON | NULL | Vị trí trang và bbox |
| 13 | `warnings` | JSON | NULL | Cảnh báo kiểm tra dữ liệu |
| 14 | `abstained` | BOOLEAN | NOT NULL DEFAULT FALSE | AI từ chối đưa ra kết quả |
| 15 | `error_message` | TEXT | NULL | Thông tin lỗi xử lý |
| 16 | `reviewed_by` | BIGINT UNSIGNED | FK, NULL | Người xác nhận hoặc từ chối |
| 17 | `review_status` | VARCHAR(30) | NOT NULL DEFAULT 'pending' | Trạng thái đánh giá |
| 18 | `review_reason` | TEXT | NULL | Lý do từ chối hoặc chỉnh sửa |
| 19 | `reviewed_at` | TIMESTAMP | NULL | Thời điểm đánh giá |
| 20 | `created_at` | TIMESTAMP | NULL | Thời điểm tạo |
| 21 | `updated_at` | TIMESTAMP | NULL | Thời điểm cập nhật |

Lưu ý: kiểu dữ liệu `UUID` cần được ánh xạ phù hợp với MySQL 8.0, có thể sử dụng `CHAR(36)` hoặc `BINARY(16)` tùy quy ước dự án.

## 4. Giải thích thiết kế

### 4.1. Nhóm định danh và chống xử lý trùng

- `id`: khóa chính của lần trích xuất.
- `attachment_id`: liên kết đến file đầu vào.
- `job_id`: mã định danh công việc xử lý AI.
- `idempotency_key`: ngăn một yêu cầu được thực thi nhiều lần gây ra các kết quả nghiệp vụ trùng lặp.

Mỗi lần xử lý phải có định danh riêng. Khi retry, hệ thống phải kiểm tra khóa idempotency để tránh tạo tác động nghiệp vụ lặp lại.

### 4.2. Nhóm phiên bản và dữ liệu đầu vào

- `input_sha256`: xác định chính xác nội dung file được dùng để trích xuất.
- `source_version`: xác định phiên bản nguồn tại thời điểm xử lý.
- `schema_version`: xác định cấu trúc dữ liệu đầu ra.
- `model_version`: xác định phiên bản model được sử dụng.

Các trường này giúp truy vết kết quả và phát hiện kết quả cũ khi file nguồn hoặc model thay đổi.

### 4.3. Nhóm kết quả AI

`extracted_data` lưu dữ liệu AI đề xuất theo cấu trúc JSON.

Ví dụ:

```json
{
  "header": {
    "invoice_number": "INV-001",
    "invoice_date": "2026-12-20",
    "vendor_name": "ABC Company",
    "subtotal": 1000000,
    "tax_total": 100000,
    "total": 1100000
  },
  "line_items": [
    {
      "description": "Product A",
      "quantity": 2,
      "unit": "box",
      "unit_price": 500000,
      "line_total": 1000000
    }
  ]
}
```

Dữ liệu trên chỉ là ví dụ minh họa, không phải kết quả model thực tế.

### 4.4. Nhóm confidence và evidence

`field_confidence` lưu độ tin cậy của từng trường.

Ví dụ:

```json
{
  "invoice_number": 0.98,
  "invoice_date": 0.95,
  "vendor_name": 0.91,
  "total": 0.72
}
```

`field_evidence` lưu vị trí dữ liệu trên tài liệu gốc.

Ví dụ:

```json
{
  "invoice_number": {
    "page": 1,
    "bbox": [120, 80, 320, 110]
  },
  "total": {
    "page": 1,
    "bbox": [420, 650, 550, 680]
  }
}
```

BBox sử dụng quy ước tọa độ thống nhất, cần ghi rõ hệ tọa độ, đơn vị và cách chuẩn hóa trong tài liệu kỹ thuật.

### 4.5. Nhóm cảnh báo và từ chối

`warnings` lưu các cảnh báo như:

- Thiếu số hóa đơn.
- Không nhận diện được ngày hóa đơn.
- Tổng tiền không khớp với các dòng hàng.
- Confidence thấp.
- Không nhận diện được cấu trúc bảng.
- Có dữ liệu không đủ căn cứ để dự đoán.

`abstained` cho biết AI đã từ chối đưa ra kết quả đáng tin cậy.

AI không được tự suy đoán giá trị còn thiếu để làm cho hóa đơn có vẻ hợp lệ.

### 4.6. Nhóm đánh giá của người dùng

- `reviewed_by`: người thực hiện đánh giá.
- `review_status`: trạng thái đánh giá.
- `review_reason`: lý do từ chối hoặc chỉnh sửa.
- `reviewed_at`: thời điểm đánh giá.

Các trạng thái đánh giá đề xuất:

| Giá trị | Ý nghĩa |
|---|---|
| `pending` | Chưa được đánh giá |
| `accepted` | Người dùng chấp nhận đề xuất |
| `rejected` | Người dùng từ chối |
| `edited` | Người dùng đã chỉnh sửa trước khi chấp nhận |

Việc chấp nhận kết quả AI chỉ cho phép áp dụng dữ liệu vào bản nháp Vendor Bill sau khi hệ thống kiểm tra quyền, phiên bản nguồn và tính hợp lệ. Không tự động phát hành hóa đơn hoặc xác nhận khoản phải trả.

## 5. Trạng thái xử lý AI

Đề xuất các trạng thái:

| Giá trị | Ý nghĩa |
|---|---|
| `queued` | Đang chờ xử lý |
| `processing` | Đang xử lý |
| `completed` | Hoàn tất trích xuất |
| `failed` | Xử lý thất bại |
| `expired` | Kết quả hết hiệu lực |
| `abstained` | AI không đủ căn cứ để đưa ra kết quả |

`status` phản ánh quá trình xử lý AI, còn `review_status` phản ánh quá trình người dùng đánh giá. Hai trạng thái này độc lập với nhau.

## 6. Index và ràng buộc

| Loại | Cấu hình | Mục đích |
|---|---|---|
| PRIMARY KEY | `id` | Định danh bản ghi |
| FOREIGN KEY | `attachment_id` → `invoice_attachments.id` | Liên kết file |
| FOREIGN KEY | `reviewed_by` → `users.id` | Liên kết người đánh giá |
| UNIQUE | `job_id` | Không trùng mã công việc |
| UNIQUE | `idempotency_key` | Chống xử lý trùng |
| INDEX | `attachment_id` | Tra cứu theo file |
| INDEX | `status` | Lọc trạng thái xử lý |
| INDEX | `review_status` | Lọc trạng thái đánh giá |
| INDEX | `created_at` | Tra cứu theo thời gian |

Phạm vi UNIQUE của `idempotency_key` cần được thống nhất với cơ chế tạo job thực tế. Nếu khóa chỉ duy nhất trong một phạm vi cụ thể, phải thiết kế UNIQUE kết hợp thay vì UNIQUE toàn bảng.

## 7. Quy tắc nghiệp vụ

1. Chỉ xử lý file có trạng thái `available`.
2. Trước khi xử lý, kiểm tra quyền truy cập và phiên bản nguồn.
3. Mỗi yêu cầu xử lý phải có idempotency key.
4. Kết quả AI phải lưu kèm phiên bản model, schema và hash đầu vào.
5. Mỗi trường trích xuất cần có confidence và evidence khi có thể xác định.
6. Kết quả confidence thấp hoặc thiếu bằng chứng phải được đánh dấu để người dùng kiểm tra.
7. Không tự động ghi đè dữ liệu Vendor Bill bằng kết quả AI.
8. Khi file nguồn thay đổi, kết quả cũ phải hết hiệu lực.
9. Khi người dùng không có quyền hoặc nguồn đã thay đổi, không được áp dụng kết quả.
10. Khi chấp nhận, chỉ cập nhật bản nháp sau khi kiểm tra lại quyền, phiên bản và dữ liệu.
11. Retry phải tránh tạo tác động nghiệp vụ trùng lặp.
12. Lỗi model hoặc timeout không được làm gián đoạn chức năng tiếp nhận file hóa đơn.

## 8. Ví dụ dữ liệu

| id | attachment_id | status | review_status | abstained |
|---|---:|---|---|---|
| 1 | 10 | completed | pending | FALSE |
| 2 | 11 | completed | accepted | FALSE |
| 3 | 12 | abstained | pending | TRUE |
| 4 | 13 | failed | pending | FALSE |

Dữ liệu chỉ dùng để minh họa.

## 9. Những điểm cần xác nhận

Trước khi triển khai migration, cần xác nhận:

- Kiểu dữ liệu thực tế của `invoice_attachments.id`.
- Kiểu dữ liệu thực tế của `users.id`.
- Cách quản lý phiên bản nguồn.
- Cấu trúc JSON đầu ra thống nhất với schema W1-D2.
- Cơ chế sinh `job_id` và `idempotency_key`.
- Quy ước tọa độ bbox.
- Cơ chế hết hiệu lực khi file nguồn thay đổi.
- Cách lưu lịch sử chỉnh sửa và quyết định của người dùng.
- Chính sách xóa và lưu trữ kết quả AI.

## 10. Phạm vi phụ trách

Thành viên D phụ trách thiết kế bảng lưu kết quả trích xuất AI trong phạm vi BIL-AI-01.

Bảng này không thay thế `invoice_vendor_bills` hoặc `invoice_vendor_bill_items` do thành viên B quản lý.

Bảng chỉ lưu kết quả đề xuất, bằng chứng và lịch sử đánh giá; không tự quyết định nghiệp vụ đối chiếu PO/receipt hoặc phê duyệt thanh toán.

**Trạng thái tài liệu:** Draft – Chờ xác nhận tích hợp với thành viên B và Leader.

**Mã công việc:** W1-D4.2  
**Phân hệ:** ERP.Core / Invoicing  
**Thành viên:** D