# W1-D4.1 – Database Design: `invoice_attachments`

## 1. Mục đích

Bảng `invoice_attachments` được thiết kế để quản lý các tệp đính kèm của hóa đơn nhà cung cấp (Vendor Bill).

Bảng này thuộc phạm vi công việc của thành viên D, tích hợp với bảng `invoice_vendor_bills` do thành viên B phụ trách.

Các chức năng chính:

- Lưu thông tin file hóa đơn được tải lên.
- Liên kết file với Vendor Bill tương ứng.
- Quản lý thông tin lưu trữ và metadata của file.
- Kiểm tra tính toàn vẹn của file.
- Cung cấp file đầu vào cho quy trình trích xuất AI.
- Theo dõi người tải lên và trạng thái tải file.

**Nguyên tắc:** File gốc phải được bảo toàn. Kết quả OCR và AI được lưu riêng, không ghi đè nội dung file ban đầu.

## 2. Quan hệ với các bảng hiện có

Bảng `invoice_attachments` liên kết với:

- `invoice_vendor_bills`: xác định hóa đơn nhà cung cấp mà file thuộc về.
- `users`: xác định người tải file lên.

Quan hệ dự kiến:

- Một `invoice_vendor_bill` có thể có nhiều `invoice_attachments`.
- Một `user` có thể tải lên nhiều `invoice_attachments`.

Sơ đồ:

```text
users
  |
  | 1 - N
  |
invoice_attachments
  |
  | N - 1
  |
invoice_vendor_bills
```

## 3. Thiết kế các trường dữ liệu

| STT | Tên trường | Kiểu dữ liệu | Ràng buộc | Mô tả |
|---|---|---|---|---|
| 1 | `id` | BIGINT UNSIGNED | PK | Mã định danh file |
| 2 | `vendor_bill_id` | BIGINT UNSIGNED | FK, NOT NULL | Liên kết Vendor Bill |
| 3 | `original_filename` | VARCHAR(255) | NOT NULL | Tên file ban đầu |
| 4 | `stored_filename` | VARCHAR(255) | NOT NULL | Tên file lưu trên hệ thống |
| 5 | `disk` | VARCHAR(50) | NOT NULL | Storage disk sử dụng |
| 6 | `file_path` | VARCHAR(500) | NOT NULL | Đường dẫn lưu file |
| 7 | `mime_type` | VARCHAR(100) | NOT NULL | Loại MIME của file |
| 8 | `file_extension` | VARCHAR(20) | NOT NULL | Phần mở rộng file |
| 9 | `size_bytes` | BIGINT UNSIGNED | NOT NULL | Dung lượng file tính bằng byte |
| 10 | `sha256` | CHAR(64) | NOT NULL | Mã hash kiểm tra toàn vẹn |
| 11 | `upload_status` | VARCHAR(30) | NOT NULL | Trạng thái tải file |
| 12 | `uploaded_by` | BIGINT UNSIGNED | FK, NOT NULL | Người tải file lên |
| 13 | `created_at` | TIMESTAMP | NULL | Thời điểm tạo bản ghi |
| 14 | `updated_at` | TIMESTAMP | NULL | Thời điểm cập nhật |

## 4. Giải thích thiết kế

### 4.1. Nhóm khóa và liên kết

- `id`: khóa chính, định danh duy nhất mỗi file.
- `vendor_bill_id`: khóa ngoại liên kết với `invoice_vendor_bills.id`.
- `uploaded_by`: khóa ngoại liên kết với `users.id`.

Việc liên kết trực tiếp với `invoice_vendor_bills` giúp hệ thống truy xuất file theo từng hóa đơn nhà cung cấp.

### 4.2. Nhóm thông tin file

- `original_filename`: giữ lại tên file người dùng tải lên để hiển thị.
- `stored_filename`: sử dụng tên lưu trữ riêng để tránh trùng tên và hạn chế phụ thuộc tên file do người dùng cung cấp.
- `disk`: xác định vùng lưu trữ, ví dụ private local storage.
- `file_path`: lưu đường dẫn tương đối đến file.
- `mime_type`: xác định định dạng nội dung file.
- `file_extension`: lưu phần mở rộng như pdf, png, jpg.
- `size_bytes`: hỗ trợ kiểm tra dung lượng file.

### 4.3. Kiểm tra tính toàn vẹn

`sha256` lưu giá trị SHA-256 của file.

Mục đích:

- Kiểm tra file có bị thay đổi sau khi tải lên hay không.
- Phát hiện file có nội dung giống nhau.
- Hỗ trợ kiểm tra dữ liệu đầu vào của quy trình AI.

Không đặt UNIQUE toàn cục trên `sha256`, vì một file có thể được đính kèm trong nhiều nghiệp vụ khác nhau.

### 4.4. Trạng thái tải file

Đề xuất sử dụng các giá trị:

| Giá trị | Ý nghĩa |
|---|---|
| `uploading` | File đang được tải lên |
| `available` | File đã lưu thành công |
| `failed` | Quá trình tải file thất bại |
| `quarantined` | File bị cách ly để kiểm tra |

Chỉ file có trạng thái `available` mới được phép chuyển sang quy trình trích xuất AI.

## 5. Index và khóa ngoại

Đề xuất:

| Loại | Cấu hình | Mục đích |
|---|---|---|
| PRIMARY KEY | `id` | Định danh file |
| FOREIGN KEY | `vendor_bill_id` → `invoice_vendor_bills.id` | Liên kết hóa đơn |
| FOREIGN KEY | `uploaded_by` → `users.id` | Liên kết người tải |
| INDEX | `vendor_bill_id` | Tìm file theo hóa đơn |
| INDEX | `sha256` | Tra cứu hash |
| INDEX | `uploaded_by` | Tra cứu theo người tải |
| INDEX | `upload_status` | Lọc trạng thái file |

Chính sách xóa khóa ngoại cần được thống nhất với thành viên B và Leader. Không tự động xóa file chứng từ khi Vendor Bill bị xóa.

## 6. Quy tắc nghiệp vụ

1. Chỉ người dùng có quyền mới được tải file lên Vendor Bill.
2. Hệ thống phải kiểm tra định dạng và dung lượng file.
3. File phải được lưu trong vùng lưu trữ phù hợp, không cho phép truy cập công khai tùy tiện.
4. Tên file lưu trữ phải được tạo an toàn, không sử dụng trực tiếp đường dẫn do người dùng nhập.
5. Tính SHA-256 sau khi nhận file để kiểm tra tính toàn vẹn.
6. File lỗi hoặc bị cách ly không được đưa vào quy trình AI.
7. Không ghi đè file gốc bằng kết quả OCR hoặc AI.
8. Không xóa file chứng từ chỉ vì người dùng từ chối kết quả AI.

## 7. Ví dụ dữ liệu

| id | vendor_bill_id | original_filename | file_extension | size_bytes | upload_status |
|---|---:|---|---|---:|---|
| 1 | 105 | hoa_don_001.pdf | pdf | 245760 | available |
| 2 | 105 | hoa_don_scan.png | png | 512000 | available |
| 3 | 106 | hoa_don_002.pdf | pdf | 180000 | failed |

Đây là dữ liệu minh họa cho mục đích thiết kế, không phải dữ liệu thực tế của hệ thống.

## 8. Những điểm cần xác nhận

Trước khi triển khai migration, cần xác nhận:

- Kiểu dữ liệu thực tế của `invoice_vendor_bills.id`.
- Kiểu dữ liệu thực tế của `users.id`.
- Vendor Bill có được tạo trước khi tải file hay không.
- Chính sách lưu trữ file của dự án.
- Chính sách xóa và lưu trữ chứng từ.
- Giới hạn dung lượng và định dạng file.
- Tên bảng và quan hệ đã được Leader phê duyệt.

## 9. Phạm vi phụ trách

Thành viên D phụ trách thiết kế và triển khai phần quản lý file đính kèm trong phạm vi được giao.

Thành viên B tiếp tục quản lý nghiệp vụ Vendor Bill, dòng hàng và đối chiếu PO/receipt.

Bảng này không thay thế hoặc tạo thêm bảng nghiệp vụ hóa đơn nhà cung cấp.

**Trạng thái tài liệu:** Draft – Chờ xác nhận tích hợp với thành viên B và Leader.

**Mã công việc:** W1-D4.1  
**Phân hệ:** ERP.Core / Invoicing  
**Thành viên:** D