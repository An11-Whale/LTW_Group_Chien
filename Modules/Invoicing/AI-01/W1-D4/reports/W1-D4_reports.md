# W1-D4 REPORT – DATABASE DESIGN & WIREFRAME

**Dự án:** ERP.Core – Invoicing  
**Thành viên:** D  
**Mã công việc:** W1-D4  
**Giai đoạn:** Week 1 – Day 4  
**Trạng thái:** Đang hoàn thiện thiết kế

---

## 1. Mục tiêu công việc

W1-D4 tập trung thiết kế cơ sở dữ liệu và giao diện sơ bộ cho các chức năng thuộc phạm vi phụ trách của thành viên D trong phân hệ Invoicing.

Các mục tiêu chính:

- Phân tích ERD hiện tại của thành viên B để xác định các bảng có liên quan.
- Đề xuất cấu trúc lưu trữ file hóa đơn nhà cung cấp.
- Đề xuất cấu trúc lưu kết quả AI extraction.
- Xác định các mối quan hệ giữa bảng mới và bảng hiện có.
- Thiết kế wireframe cho Screen 04 – Vendor Bill Intake.
- Thiết kế wireframe cho Screen 07 – AI Review.

## 2. Phạm vi thực hiện

Thành viên D phụ trách các nội dung:

| Hạng mục | Mô tả |
|---|---|
| BIL-AI-01 | Thiết kế dữ liệu phục vụ trích xuất hóa đơn bằng AI |
| BIL-MF-03 | Phần tiếp nhận hóa đơn nhà cung cấp và quản lý file đính kèm |
| Screen 04 | Vendor Bill Intake |
| Screen 07 | AI Review |

Các thay đổi thiết kế được giới hạn trong phạm vi phân hệ Invoicing. Không tự ý sửa đổi ERD hoặc cấu trúc bảng thuộc phạm vi của thành viên B.

## 3. Phân tích ERD hiện tại

Đã nghiên cứu ERD do thành viên B cung cấp.

Các bảng nghiệp vụ hiện có liên quan đến phân hệ Invoicing bao gồm:

- `vendor_bills`
- `vendor_bill_items`
- `vendor_bill_matches`
- `invoices`
- `invoice_items`
- `invoice_taxes`
- `invoice_sources`
- `invoice_numbers`
- `invoice_approvals`
- `invoice_number_sequences`

Trong phạm vi W1-D4, thành viên D đề xuất bổ sung hai bảng:

1. `invoice_attachments`: Quản lý file đính kèm hóa đơn.
2. `invoice_ai_extractions`: Lưu kết quả trích xuất dữ liệu hóa đơn bằng AI.

Hai bảng này được thiết kế để hỗ trợ quy trình tiếp nhận chứng từ và xử lý AI mà không thay thế các bảng nghiệp vụ hiện có.

## 4. Thiết kế cơ sở dữ liệu

### 4.1. Bảng invoice_attachments

**Mục đích:**

Lưu trữ thông tin và quản lý các file đính kèm của hóa đơn nhà cung cấp.

**Các trường dữ liệu đề xuất:**

| Trường | Kiểu dữ liệu | Ý nghĩa |
|---|---|---|
| id | BIGINT UNSIGNED | Khóa chính |
| vendor_bill_id | BIGINT UNSIGNED | Tham chiếu Vendor Bill |
| original_filename | VARCHAR(255) | Tên file ban đầu |
| stored_filename | VARCHAR(255) | Tên file lưu trữ |
| disk | VARCHAR(50) | Storage disk |
| file_path | VARCHAR(500) | Đường dẫn file |
| mime_type | VARCHAR(100) | MIME type |
| file_extension | VARCHAR(20) | Phần mở rộng |
| size_bytes | BIGINT UNSIGNED | Dung lượng file |
| sha256 | CHAR(64) | Mã hash kiểm tra file |
| upload_status | VARCHAR(30) | Trạng thái tải file |
| uploaded_by | BIGINT UNSIGNED | Người tải file |
| created_at | TIMESTAMP | Thời điểm tạo |
| updated_at | TIMESTAMP | Thời điểm cập nhật |

**Các chức năng hỗ trợ:**

- Lưu thông tin file PDF hoặc hình ảnh hóa đơn.
- Theo dõi trạng thái tải file.
- Kiểm tra tính toàn vẹn file bằng SHA-256.
- Liên kết file với Vendor Bill.
- Lưu thông tin người tải file.

### 4.2. Bảng invoice_ai_extractions

**Mục đích:**

Lưu kết quả từng lần AI xử lý hóa đơn, hỗ trợ nhiều mẫu hóa đơn, nhiều dòng hàng hóa và quá trình kiểm tra kết quả bởi người dùng.

**Các trường dữ liệu đề xuất:**

| Trường | Kiểu dữ liệu | Ý nghĩa |
|---|---|---|
| id | BIGINT UNSIGNED | Khóa chính |
| attachment_id | BIGINT UNSIGNED | File được xử lý |
| job_id | UUID / CHAR(36) | Mã tác vụ AI |
| idempotency_key | VARCHAR(100) | Khóa chống xử lý trùng |
| input_sha256 | CHAR(64) | Hash đầu vào |
| source_version | INT UNSIGNED | Phiên bản nguồn |
| schema_version | VARCHAR(30) | Phiên bản schema |
| model_version | VARCHAR(100) | Phiên bản mô hình AI |
| status | VARCHAR(30) | Trạng thái extraction |
| extracted_data | JSON | Dữ liệu AI trích xuất |
| field_confidence | JSON | Độ tin cậy từng trường |
| field_evidence | JSON | Bằng chứng trích xuất |
| warnings | JSON | Cảnh báo |
| abstained | BOOLEAN | Trạng thái AI từ chối kết luận |
| error_message | TEXT | Thông tin lỗi |
| reviewed_by | BIGINT UNSIGNED NULL | Người kiểm tra |
| review_status | VARCHAR(30) | Trạng thái kiểm duyệt |
| review_reason | TEXT | Lý do chỉnh sửa/từ chối |
| reviewed_at | TIMESTAMP | Thời điểm kiểm tra |
| created_at | TIMESTAMP | Thời điểm tạo |
| updated_at | TIMESTAMP | Thời điểm cập nhật |

**Các chức năng hỗ trợ:**

- Lưu kết quả AI qua nhiều lần xử lý.
- Hỗ trợ dữ liệu hóa đơn nhiều dòng.
- Lưu độ tin cậy và bằng chứng trích xuất.
- Theo dõi lỗi và cảnh báo.
- Lưu trạng thái kiểm tra và người xác nhận.
- Hỗ trợ chỉnh sửa kết quả trước khi cập nhật dữ liệu nghiệp vụ.

### 4.3. Quan hệ giữa các bảng

Các quan hệ đề xuất:

| Bảng nguồn | Bảng đích | Quan hệ |
|---|---|---|
| vendor_bills | invoice_attachments | 1 – N |
| users | invoice_attachments | 1 – N |
| invoice_attachments | invoice_ai_extractions | 1 – N |
| users | invoice_ai_extractions | 1 – N, reviewed_by nullable |

Các quan hệ trên là đề xuất thiết kế, chưa được xem là cấu trúc chính thức cho đến khi thành viên B/Leader xác nhận.

## 5. Thiết kế giao diện

### 5.1. Screen 04 – Vendor Bill Intake

**Mục tiêu:** Tiếp nhận hóa đơn nhà cung cấp và quản lý file đính kèm.

Các khu vực giao diện:

- Thông tin nhà cung cấp.
- Thông tin hóa đơn.
- Khu vực tải file PDF hoặc hình ảnh.
- Danh sách file đính kèm.
- Trạng thái tải file.
- Nút Save Draft.
- Nút Submit for AI Processing.

**Luồng thao tác:**

1. Người dùng mở màn hình tiếp nhận hóa đơn.
2. Chọn nhà cung cấp và nhập thông tin hóa đơn.
3. Tải file chứng từ.
4. Hệ thống kiểm tra file.
5. Người dùng lưu bản nháp hoặc gửi xử lý AI.

**Tệp thiết kế:** `wireframes/screen_04_intake.png`

### 5.2. Screen 07 – AI Review

**Mục tiêu:** Cho phép người dùng kiểm tra kết quả AI extraction.

Các khu vực giao diện:

- Khu vực xem chứng từ gốc.
- Khu vực hiển thị thông tin hóa đơn AI trích xuất.
- Khu vực hiển thị danh sách dòng hàng hóa.
- Độ tin cậy từng trường.
- Bằng chứng trích xuất.
- Các thao tác Accept, Edit và Reject.

**Luồng thao tác:**

1. Người dùng mở kết quả AI.
2. Hệ thống hiển thị chứng từ gốc và dữ liệu trích xuất.
3. Người dùng đối chiếu thông tin.
4. Chỉnh sửa nếu phát hiện sai lệch.
5. Chấp nhận hoặc từ chối kết quả.
6. Hệ thống lưu trạng thái review.

**Tệp thiết kế:** `wireframes/screen_07_ai_review.png`

## 6. Các vấn đề cần xác nhận

Một số nội dung chưa được chốt chính thức:

| STT | Nội dung | Người cần xác nhận |
|---|---|---|
| 1 | `vendor_bill_id` có cho phép NULL khi upload trước khi tạo Vendor Bill không? | B/Leader |
| 2 | Chính sách ON DELETE của các FK | B/Leader |
| 3 | Kiểu lưu trữ UUID | Leader |
| 4 | Phạm vi uniqueness của `idempotency_key` | Leader |
| 5 | Cấu trúc JSON và quy ước bbox | Người phụ trách AI/Leader |
| 6 | Quy trình cập nhật Vendor Bill sau khi Accept AI | B/Leader |
| 7 | Quyền chỉnh sửa và xác nhận kết quả AI | Leader |

## 7. Kết quả và trạng thái

| STT | Hạng mục | Trạng thái |
|---|---|---|
| 1 | Khảo sát ERD của thành viên B | Đã thực hiện |
| 2 | Đề xuất bảng invoice_attachments | Đã có bản nháp |
| 3 | Đề xuất bảng invoice_ai_extractions | Đã có bản nháp |
| 4 | Xác định quan hệ B–D | Đã đề xuất, chờ xác nhận |
| 5 | ERD riêng thành viên D | Đang hoàn thiện |
| 6 | Wireframe Screen 04 | Chưa xác nhận hoàn thành |
| 7 | Wireframe Screen 07 | Chưa xác nhận hoàn thành |
| 8 | Hoàn thiện tài liệu W1-D4 | Đang thực hiện |

## 8. Kế hoạch tiếp theo

1. Hoàn thiện hai sơ đồ ERD riêng.
2. Đối chiếu quan hệ khóa ngoại với ERD của thành viên B.
3. Hoàn thiện wireframe Screen 04.
4. Hoàn thiện wireframe Screen 07.
5. Cập nhật các điểm cần xác nhận sau khi nhận phản hồi từ Leader.
6. Hoàn thiện tài liệu thiết kế và lưu bằng chứng vào thư mục W1-D4.
7. Tổng hợp kết quả để báo cáo tiến độ tuần 1.

## 9. Cấu trúc tài liệu bàn giao

```text
W1-D4/
├── database_design/
│   ├── invoice_attachments.md
│   ├── invoice_ai_extractions.md
│   ├── erd_invoice_attachments.png
│   ├── erd_invoice_ai_extractions.png
│ 
│
├── wireframes/
│   ├── screen_04_intake.png
│   ├── screen_07_ai_review.png
│   └── wireframe_notes.md
│
└── reports/
    └── W1-D4_report.md
```

---

**Kết luận:**

Trong W1-D4, thành viên D đã phân tích ERD hiện tại và đề xuất cấu trúc hai bảng phục vụ quản lý file đính kèm và lưu kết quả AI extraction. Đồng thời, phạm vi chức năng và luồng thao tác của hai màn hình Vendor Bill Intake và AI Review đã được xác định ở mức thiết kế sơ bộ.

Các nội dung còn lại cần được hoàn thiện và xác nhận với Leader trước khi chuyển sang giai đoạn triển khai.