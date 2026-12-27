# Thiết kế Tuần 1: Quản lý phiên bản tài liệu (DOC-MF-03)

## 1. Khai báo truy vết và phạm vi
- **Phân hệ:** Quản lý tài liệu (`Modules/Documents`)
- **Mã truy vết:** `DOC-FR-03` → `DOC-MF-03` → `DOC-RQ-CORE-03` → `DOC-AC-03`
- **Tác nhân chính:** Người đóng góp, Chủ tài liệu (mọi thao tác kiểm tra quyền tại máy chủ)
- **Nguồn tham khảo:** Odoo 18 Documents (đối tượng/thao tác phiên bản) kết hợp hợp đồng kỹ thuật ERP.Core
- **Phạm vi Tuần 1:** Chốt thiết kế cơ sở dữ liệu, vòng đời trạng thái, khung màn hình và hợp đồng API cho quản lý phiên bản. Tích hợp phân hệ `AI / Knowledge` và `Sign` dừng ở điểm phát sự kiện (`PENDING`), chưa triển khai model AI (`DOC-MF-06/07`).

---

## 2. Thiết kế cơ sở dữ liệu (Khả chuyển MySQL / PostgreSQL / SQL Server)

> Không dùng kiểu `ENUM` hay cú pháp đặc thù của riêng một hệ quản trị cơ sở dữ liệu.

### 2.1. Bảng `doc_documents` (Hồ sơ tài liệu)
| Cột | Kiểu dữ liệu | Ràng buộc / Ghi chú |
| --- | --- | --- |
| `document_id` | `VARCHAR(36)` | Khóa chính (PK) |
| `folder_id` | `VARCHAR(36)` | NOT NULL, thư mục chứa |
| `title` | `VARCHAR(255)` | NOT NULL, tên tài liệu |
| `current_version_id` | `VARCHAR(36)` | Con trỏ tới phiên bản hiện hành (cập nhật nguyên tử) |
| `lock_version` | `INT` | NOT NULL, mặc định `1` — chống ghi đè khi 2 người cùng cập nhật |
| `status` | `VARCHAR(30)` | NOT NULL (`ACTIVE`, `ARCHIVED`, `TRASH`) |
| `updated_at` | `TIMESTAMP` | Thời điểm cập nhật gần nhất |

### 2.2. Bảng `doc_versions` (Lịch sử phiên bản bất biến)
| Cột | Kiểu dữ liệu | Ràng buộc / Ghi chú |
| --- | --- | --- |
| `version_id` | `VARCHAR(36)` | Khóa chính (PK) |
| `document_id` | `VARCHAR(36)` | FK → `doc_documents.document_id` |
| `version_number` | `INT` | `UNIQUE (document_id, version_number)` — số bản tăng dần không trùng |
| `private_storage_uri` | `VARCHAR(500)` | Đường dẫn file gốc lưu vùng riêng tư (không ghi đè) |
| `file_hash_sha256` | `CHAR(64)` | Checksum SHA-256 kiểm tra toàn vẹn |
| `mime_type` | `VARCHAR(100)` | Định dạng tệp |
| `file_size_bytes` | `BIGINT` | Dung lượng tệp |
| `change_reason` | `VARCHAR(500)` | NOT NULL — lý do thay đổi bắt buộc |
| `parse_status` | `VARCHAR(30)` | `RECEIVING`, `PROCESSING`, `READY`, `FAILED`, `HISTORICAL` |
| `markdown_content` | `TEXT` | Bản Markdown dẫn xuất đã sanitize HTML/script |
| `parser_warning` | `VARCHAR(500)` | Cảnh báo ít chữ / lỗi OCR nếu có |
| `metadata_json` | `TEXT` | Siêu dữ liệu dạng chuỗi JSON |
| `idempotency_key` | `VARCHAR(100)` | `UNIQUE (document_id, idempotency_key)` — chống trùng khi retry |
| `created_by` | `VARCHAR(36)` | Người tải lên |
| `created_at` | `TIMESTAMP` | Thời điểm tạo |

### 2.3. Bảng `doc_version_audit_logs` (Truy vết & đồng bộ liên phân hệ)
| Cột | Kiểu dữ liệu | Ràng buộc / Ghi chú |
| --- | --- | --- |
| `audit_id` | `VARCHAR(36)` | Khóa chính (PK) |
| `document_id` | `VARCHAR(36)` | FK → `doc_documents.document_id` |
| `from_version_id` | `VARCHAR(36)` | Phiên bản trước khi đổi |
| `to_version_id` | `VARCHAR(36)` | Phiên bản mới / được chọn |
| `action_type` | `VARCHAR(40)` | `UPLOAD_DRAFT`, `PUBLISH`, `SELECT_CURRENT`, `CONFLICT_REJECTED` |
| `actor_id` | `VARCHAR(36)` | Người thực hiện |
| `reason` | `VARCHAR(500)` | Lý do thao tác |
| `downstream_status` | `VARCHAR(30)` | `PENDING`, `NOTIFIED`, `FAILED` (gửi sang AI / Knowledge, Sign) |
| `created_at` | `TIMESTAMP` | Thời điểm ghi nhận |

---

## 3. Vòng đời phiên bản và nhánh ngoại lệ

```text
[Tải tệp + Lý do] ──> RECEIVING ──> PROCESSING ──┬──> READY ──(Công bố)──> CURRENT (bản hiện hành)
                                                 │                            │
                                                 └──> FAILED                  └──(Có bản mới công bố)──> HISTORICAL
                                                 (Giữ nguyên bản hiện hành)       (Giữ nguyên để trích dẫn cũ)
```

### Quy tắc xử lý ngoại lệ bắt buộc
1. **Bản mới bị lỗi (`FAILED`):** Giữ nguyên `current_version_id` hiện hành, không công bố nội dung hỏng.
2. **Hai người cùng cập nhật đồng thời:** Cấp 2 `version_number` không trùng; kiểm tra `lock_version` khi công bố, người sau nhận `409 Conflict` và phải đối chiếu thay vì ghi đè.
3. **Job parse bản cũ xong chậm hơn bản mới:** Chỉ cập nhật `parse_status` của đúng `version_id` đó, không tự đổi `current_version_id` quay ngược về bản cũ.
4. **Trích dẫn về bản cũ (`DOC-AC-03`):** Mọi trích dẫn gắn cố định theo `version_id` (không dùng link động `latest`) và kiểm tra ACL tại máy chủ trước khi trả file.
5. **Bản Markdown dẫn xuất:** Phải sanitize loại bỏ HTML/script độc hại trước khi hiển thị và luôn hiển thị cảnh báo đối chiếu file gốc.

---

## 4. Khung màn hình và hợp đồng API

### 4.1. Bố cục màn hình chính
```text
+-------------------------------------------------------------------------+
| [Tên tài liệu]  | Bản hiện hành: v2 (READY) | [ + Tải phiên bản mới ]   |
+-------------------------------------------------------------------------+
| [Banner cảnh báo (ẩn mặc định): Xung đột phiên bản / Lỗi xử lý file]    |
+------------------------------------+------------------------------------+
| 1. LỊCH SỬ PHIÊN BẢN               | 2. SO SÁNH PHIÊN BẢN               |
| - v3 [FAILED]     - Không công bố  | Chọn: [ v1 ▼ ] so với [ v2 ▼ ]     |
| - v2 [CURRENT]    - [Xem file gốc] | [Cảnh báo bản Markdown dẫn xuất]   |
| - v1 [HISTORICAL] - [Chọn công bố] | - Bảng chênh lệch Metadata         |
|                                    | - Chênh lệch nội dung (Trái | Phải)|
+------------------------------------+------------------------------------+
```

### 4.2. Danh sách API cốt lõi
| Method & Endpoint | Mục đích | Đầu vào chính | Phản hồi / Mã lỗi |
| --- | --- | --- | --- |
| `GET /api/documents/{docId}/versions` | Xem hồ sơ, `lock_version` và danh sách phiên bản | Quyền đọc | `200 OK`, `403` |
| `POST /api/documents/{docId}/versions` | Tải tệp bản mới kèm lý do | `file`, `change_reason`, `Idempotency-Key`, `expected_lock_version` | `201 Created`, `409 Conflict` |
| `GET /api/documents/{docId}/versions/compare` | So sánh metadata và Markdown dẫn xuất giữa 2 bản | `leftVersionId`, `rightVersionId` | `200 OK`, `403` |
| `POST /api/documents/{docId}/versions/{verId}/publish` | Công bố bản `READY` hoặc chọn lại bản lịch sử | `expected_lock_version`, `reason`, `Idempotency-Key` | `200 OK`, `400`, `409 Conflict` |
| `GET /api/documents/{docId}/versions/{verId}/source` | Tải/xem file gốc theo `version_id` cố định (`DOC-AC-03`) | Kiểm tra ACL tại server | `200 OK`, `403` |

---

## 5. Các điểm cần xác nhận trước khi code (Gate G0)
- [ ] Danh sách định dạng tệp được hỗ trợ so sánh nội dung và giới hạn dung lượng tải lên.
- [ ] Phân quyền chi tiết giữa vai trò chỉ được tải bản nháp (`Upload`) và vai trò được công bố bản hiện hành (`Publish`).
- [ ] Danh sách trường metadata cố định hiển thị ở bảng so sánh chênh lệch của Tuần 1.
- [ ] Cấu trúc payload sự kiện đổi phiên bản gửi sang phân hệ `AI / Knowledge` và `Sign`.