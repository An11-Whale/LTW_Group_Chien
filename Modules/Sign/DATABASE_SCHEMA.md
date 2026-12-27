# Sign Module — Database Schema (`Modules/Sign`)

Phiên bản: `1.0` · Ngày lập: `2026-12-22` · Phụ trách: Thành viên 1 (Leader)

Tài liệu này thống nhất cấu trúc cơ sở dữ liệu cho phân hệ **Sign** để toàn bộ thành viên 1, 2, 3, 4, 5 tích hợp đồng bộ trên 3 hệ quản trị CSDL của ERP.Core (`mysql`, `pgsql`, `sqlsrv`).

---

## 1. Quy ước đa DBMS & tương thích hệ thống hiện tại

1. **Không xung đột bảng hiện có:** Toàn bộ bảng dùng tiền tố `sign_`, tách biệt hoàn toàn với `users`, `system_modules`, `permissions`, `training_*` và `ai_*`.
2. **Không dùng `ENUM` ở tầng DB:** Dùng `string` kết hợp kiểm tra hợp lệ trong PHP Request/Service để tương thích 100% giữa MySQL, PostgreSQL và SQL Server.
3. **Tên Index / Foreign Key ngắn gọn (< 64 ký tự):** Đều đặt tên tường minh với tiền tố `sig_`.
4. **Hành vi xóa khóa ngoại (`restrictOnDelete`):** Giống chuẩn `Modules/AI`, dùng `restrictOnDelete()` (hoặc `nullOnDelete()` khi cần) để tránh lỗi multiple cascade paths trên SQL Server và không làm mất dấu vết chứng từ.
5. **Tương thích cột `idempotency_key` trên SQL Server:** Cột `idempotency_key` trong unique composite index là `NOT NULL` (server tự sinh UUID nếu client không gửi header `Idempotency-Key`), tránh lỗi unique index cho nhiều giá trị `NULL` trên SQL Server.

---

## 2. Sơ đồ quan hệ tổng thể (ERD)

```mermaid
erDiagram
    users ||--o{ sign_documents : "created_by"
    sign_documents ||--o{ sign_documents : "parent_document_id"
    sign_documents ||--o{ sign_signers : "document_id"
    users ||--o{ sign_signers : "user_id"
    sign_documents ||--o{ sign_routes : "document_id"
    sign_signers ||--o| sign_routes : "signer_id"
    sign_documents ||--o{ sign_invitations : "document_id"
    sign_signers ||--o{ sign_invitations : "signer_id"
    users ||--o{ sign_invitations : "issued_by"
    sign_documents ||--o{ sign_audit_logs : "document_id"
    sign_signers ||--o{ sign_audit_logs : "signer_id"
    sign_invitations ||--o{ sign_audit_logs : "invitation_id"
```

---

## 3. Chi tiết các bảng (Phạm vi MF-01 & MF-02)

### 3.1. `sign_documents` (Hồ sơ ký)

Lưu metadata tài liệu nguồn, đường dẫn lưu trữ riêng tư, checksum SHA-256 do server tính, phiên bản, cấu hình tuyến ký và vòng đời hồ sơ.

| Cột | Kiểu Schema Builder | Ràng buộc / Mặc định | Mô tả |
| --- | --- | --- | --- |
| `id` | `id()` | PK | Khóa chính hồ sơ ký |
| `source_module` | `string('source_module', 64)` | NOT NULL | Tên phân hệ nguồn (vd: `Contracts`, `Documents`, `Sales`) |
| `source_id` | `unsignedBigInteger('source_id')` | NOT NULL | ID bản ghi nguồn ở module tương ứng |
| `document_name` | `string('document_name', 255)` | NOT NULL | Tên hiển thị hồ sơ |
| `original_filename` | `string('original_filename', 255)` | NOT NULL | Tên file gốc khi upload |
| `mime_type` | `string('mime_type', 120)` | NULLABLE | MIME type thực tế do server xác định |
| `file_size` | `unsignedBigInteger('file_size')` | DEFAULT `0` | Kích thước file (bytes) |
| `file_path` | `string('file_path', 500)` | NOT NULL | Đường dẫn lưu trữ private (`storage/app/private/sign/...`), không public |
| `checksum` | `string('checksum', 64)` | NOT NULL | SHA-256 hex (64 ký tự) do server tự tính từ file |
| `document_version` | `unsignedInteger('document_version')` | DEFAULT `1` | Phiên bản tài liệu (tăng khi tạo hồ sơ/bản mới) |
| `route_version` | `unsignedInteger('route_version')` | DEFAULT `1` | Phiên bản tuyến ký/ACL; tự tăng mỗi lần `PUT /route` để vô hiệu hóa gợi ý AI cũ (`SYS-02`) |
| `parent_document_id` | `foreignId('parent_document_id')` | NULLABLE, FK -> `sign_documents.id` (`restrictOnDelete`) | Hồ sơ gốc nếu tạo phiên bản thay thế sau phát hành |
| `status` | `string('status', 32)` | DEFAULT `'draft'` | `draft`, `pending`, `in_progress`, `completed`, `rejected`, `expired`, `revoked` |
| `route_type` | `string('route_type', 24)` | DEFAULT `'sequential'` | `sequential` (tuần tự) hoặc `parallel` (song song) |
| `verification_method` | `string('verification_method', 32)` | DEFAULT `'token'` | Phương thức xác minh: `token`, `token_otp`, `sanctum_token` |
| `idempotency_key` | `string('idempotency_key', 64)` | NOT NULL | Khóa chống tạo trùng request |
| `request_hash` | `string('request_hash', 64)` | NOT NULL | SHA-256 payload tạo ban đầu để phát hiện reuse key khác nội dung |
| `published_at` | `timestamp('published_at')` | NULLABLE | Thời điểm phát hành hồ sơ |
| `expires_at` | `timestamp('expires_at')` | NULLABLE | Thời hạn ký của hồ sơ |
| `locked_at` | `timestamp('locked_at')` | NULLABLE | Thời điểm khóa file gốc (set khi phát hành) |
| `created_by` | `foreignId('created_by')` | FK -> `users.id` (`restrictOnDelete`) | Người khởi tạo hồ sơ |
| `created_at`, `updated_at` | `timestamps()` | | Thời điểm tạo / cập nhật |

**Indexes & Unique:**
- `sig_doc_creator_idem_uq`: `UNIQUE (created_by, idempotency_key)`
- `sig_doc_source_ver_idx`: `INDEX (source_module, source_id, document_version)`
- `sig_doc_status_exp_idx`: `INDEX (status, expires_at)`

---

### 3.2. `sign_signers` (Người ký trong hồ sơ)

| Cột | Kiểu Schema Builder | Ràng buộc / Mặc định | Mô tả |
| --- | --- | --- | --- |
| `id` | `id()` | PK | Khóa chính người ký (`signer_id`) |
| `document_id` | `foreignId('document_id')` | FK -> `sign_documents.id` (`restrictOnDelete`) | Hồ sơ ký |
| `user_id` | `foreignId('user_id')` | FK -> `users.id` (`restrictOnDelete`) | Tài khoản người ký trong `users` |
| `role` | `string('role', 32)` | DEFAULT `'signer'` | `approver`, `signer`, `reviewer`, `witness` |
| `sequence` | `unsignedInteger('sequence')` | DEFAULT `1` | Thứ tự ký (>= 1) |
| `signing_status` | `string('signing_status', 32)` | DEFAULT `'pending'` | `pending`, `ready`, `signed`, `rejected`, `cancelled` |
| `verification_method` | `string('verification_method', 32)` | NULLABLE | Ghi đè phương thức xác minh hoặc kế thừa từ `sign_documents` |
| `verification_status` | `string('verification_status', 32)` | DEFAULT `'unverified'` | `unverified`, `verified`, `failed` |
| `signature_positions` | `json('signature_positions')` | NULLABLE | Danh sách vị trí ký (`page`, `x`, `y`, `width`, `height`, `label`, `required`) |
| `verified_at` | `timestamp('verified_at')` | NULLABLE | Thời điểm xác minh thành công gần nhất |
| `signed_at` | `timestamp('signed_at')` | NULLABLE | Thời điểm hoàn tất ký/từ chối (do MF-03 cập nhật) |
| `created_at`, `updated_at` | `timestamps()` | | Thời điểm tạo / cập nhật |

**Indexes & Unique:**
- `sig_signer_doc_user_uq`: `UNIQUE (document_id, user_id)` — Không cho phép gán trùng một user nhiều lần trên cùng hồ sơ.
- `sig_signer_doc_seq_idx`: `INDEX (document_id, sequence)`

---

### 3.3. `sign_routes` (Cấu hình tuyến ký)

Lưu trạng thái từng bước trong tuyến ký để hỗ trợ cả MF-01/MF-02 và điều phối của Thành viên 3 (MF-04/MF-05).

| Cột | Kiểu Schema Builder | Ràng buộc / Mặc định | Mô tả |
| --- | --- | --- | --- |
| `id` | `id()` | PK | Khóa chính |
| `document_id` | `foreignId('document_id')` | FK -> `sign_documents.id` (`restrictOnDelete`) | Hồ sơ ký |
| `route_type` | `string('route_type', 24)` | DEFAULT `'sequential'` | `sequential` hoặc `parallel` |
| `sequence` | `unsignedInteger('sequence')` | NOT NULL | Thứ tự bước ký |
| `signer_id` | `foreignId('signer_id')` | FK -> `sign_signers.id` (`restrictOnDelete`) | Người ký ở bước này |
| `status` | `string('status', 32)` | DEFAULT `'pending'` | `pending`, `active`, `completed`, `skipped`, `cancelled` |
| `activated_at` | `timestamp('activated_at')` | NULLABLE | Thời điểm bước ký được mở lượt |
| `completed_at` | `timestamp('completed_at')` | NULLABLE | Thời điểm bước ký hoàn tất |
| `created_at`, `updated_at` | `timestamps()` | | |

**Indexes & Unique:**
- `sig_route_doc_signer_uq`: `UNIQUE (document_id, signer_id)`
- `sig_route_doc_seq_idx`: `INDEX (document_id, sequence, status)`

---

### 3.4. `sign_invitations` (Lời mời & token xác minh)

Token xác minh **chỉ lưu dạng SHA-256 hash (`token_hash`)**, tuyệt đối không lưu token thuần.

| Cột | Kiểu Schema Builder | Ràng buộc / Mặc định | Mô tả |
| --- | --- | --- | --- |
| `id` | `id()` | PK | Khóa chính lời mời |
| `document_id` | `foreignId('document_id')` | FK -> `sign_documents.id` (`restrictOnDelete`) | Hồ sơ ký |
| `signer_id` | `foreignId('signer_id')` | FK -> `sign_signers.id` (`restrictOnDelete`) | Người ký nhận lời mời |
| `token_hash` | `string('token_hash', 64)` | NOT NULL | SHA-256 hash của token ngẫu nhiên 64 ký tự hex |
| `verification_method` | `string('verification_method', 32)` | DEFAULT `'token'` | Phương thức xác minh áp dụng cho lời mời |
| `failed_attempts` | `unsignedSmallInteger('failed_attempts')` | DEFAULT `0` | Số lần xác minh thất bại |
| `max_attempts` | `unsignedSmallInteger('max_attempts')` | DEFAULT `5` | Giới hạn số lần thử trước khi vô hiệu hóa |
| `expires_at` | `timestamp('expires_at')` | NOT NULL | Hạn sử dụng token |
| `verified_at` | `timestamp('verified_at')` | NULLABLE | Thời điểm xác minh thành công |
| `revoked_at` | `timestamp('revoked_at')` | NULLABLE | Thời điểm thu hồi / cấp lại token mới |
| `revoked_reason` | `string('revoked_reason', 255)` | NULLABLE | Lý do thu hồi (vd: `reissued`, `document_revoked`, `max_attempts_exceeded`) |
| `issued_by` | `foreignId('issued_by')` | FK -> `users.id` (`restrictOnDelete`) | Người phát hành lời mời |
| `idempotency_key` | `string('idempotency_key', 64)` | NOT NULL | Chống phát hành trùng khi retry |
| `created_at`, `updated_at` | `timestamps()` | | |

**Indexes & Unique:**
- `sig_inv_token_uq`: `UNIQUE (token_hash)`
- `sig_inv_signer_idem_uq`: `UNIQUE (signer_id, idempotency_key)`
- `sig_inv_doc_signer_idx`: `INDEX (document_id, signer_id, revoked_at)`

---

### 3.5. `sign_audit_logs` (Lịch sử phát hành, xác minh & kiểm toán)

| Cột | Kiểu Schema Builder | Ràng buộc / Mặc định | Mô tả |
| --- | --- | --- | --- |
| `id` | `id()` | PK | Khóa chính |
| `document_id` | `foreignId('document_id')` | FK -> `sign_documents.id` (`restrictOnDelete`) | Hồ sơ ký |
| `signer_id` | `foreignId('signer_id')` | NULLABLE, FK -> `sign_signers.id` (`restrictOnDelete`) | Người ký liên quan (nếu có) |
| `invitation_id` | `foreignId('invitation_id')` | NULLABLE, FK -> `sign_invitations.id` (`restrictOnDelete`) | Lời mời liên quan (nếu có) |
| `actor_id` | `foreignId('actor_id')` | NULLABLE, FK -> `users.id` (`restrictOnDelete`) | Người thực hiện thao tác |
| `event` | `string('event', 64)` | NOT NULL | `document.created`, `route.updated`, `document.published`, `invitation.issued`, `invitation.revoked`, `invitation.verified`, `invitation.verify_failed`, `document.integrity_failed` |
| `from_status` | `string('from_status', 32)` | NULLABLE | Trạng thái trước |
| `to_status` | `string('to_status', 32)` | NULLABLE | Trạng thái sau |
| `document_checksum` | `string('document_checksum', 64)` | NULLABLE | Checksum tại thời điểm ghi nhận |
| `metadata` | `json('metadata')` | NULLABLE | Thông tin bổ sung (không chứa token thuần/secret) |
| `ip_address` | `string('ip_address', 45)` | NULLABLE | IP client |
| `user_agent` | `string('user_agent', 255)` | NULLABLE | User-Agent rút gọn |
| `created_at` | `timestamp('created_at')` | NOT NULL | Thời điểm sự kiện |

**Index:**
- `sig_audit_doc_evt_idx`: `INDEX (document_id, event, created_at)`

---

## 4. Điểm mở rộng cho Thành viên 2, 3, 4, 5 (Không tạo sẵn bảng ngoài phạm vi)

Thành viên 2, 3, 4, 5 tạo migration bổ sung riêng trong `Modules/Sign/Database/Migrations/` liên kết FK tới `sign_documents.id` và `sign_signers.id`:
- **Thành viên 2 (MF-03):** Bảng quyết định ký `sign_decisions` (`document_id`, `signer_id`, `decision`, `reason`, `signed_fields`, `document_checksum`, `decided_at`, unique `(document_id, signer_id)`).
- **Thành viên 3 (MF-04/MF-05):** Bảng chứng cứ/kết quả `sign_evidences` hoặc cột `result_file_path`, `result_checksum`, `completed_at`, `revoked_at`, `revoke_reason` trên `sign_documents`.
- **Thành viên 4 (AI-01 — `SIG-AI-01` theo `SYS-01..04`):**
  - Bảng `sign_ai_extraction_jobs`:
    - Khóa/snapshot nguồn: `id` (`uuid` hoặc `id`), `document_id` (`FK -> sign_documents.id`), `document_version`, `document_checksum`, `route_version`, `input_snapshot_hash` (`string(64)`), `cutoff_at` (`timestamp`), `requested_by` (`FK -> users.id`), `idempotency_key` (`unique(requested_by, idempotency_key)`).
    - Truy vết model nội bộ: `model_name`, `model_version`, `checkpoint_sha256`, `tokenizer_version`, `schema_version`, `service_endpoint` (chỉ nhận nội bộ theo `LOCAL-01..02`).
    - Vòng đời `SYS-01`: `status` (`requested`, `queued`, `running`, `proposed`, `abstained`, `failed`, `accepted`, `rejected`, `expired`), `confidence`, `uncertainty`, `abstain_reason`, `error_code`, `result_json` (`fields[]`, `clauses[]`, `warnings[]` kèm `page`, `span`, `confidence`, `absent`), `reviewed_by` (`FK -> users.id` nullable), `reviewed_at`, `review_decision`, `override_reason`.
- **Thành viên 5 (AI-02 — `SIG-AI-02` theo `SYS-01..04`):**
  - Bảng `sign_ai_playbooks`: `id`, `name`, `contract_type`, `version`, `conditions_json`, `is_active`, `approved_by`, `approved_at`.
  - Bảng `sign_ai_playbook_reviews`:
    - Khóa/snapshot nguồn: `id`, `document_id` (`FK -> sign_documents.id`), `playbook_id` (`FK -> sign_ai_playbooks.id`), `playbook_version`, `document_version`, `document_checksum`, `route_version`, `input_snapshot_hash` (`string(64)`), `cutoff_at`, `requested_by` (`FK -> users.id`), `idempotency_key` (`unique(requested_by, idempotency_key)`).
    - Truy vết model nội bộ: `model_name`, `model_version`, `checkpoint_sha256`, `tokenizer_version`, `schema_version`.
    - Vòng đời `SYS-01`: `status` (`requested`, `queued`, `running`, `proposed`, `abstained`, `failed`, `accepted`, `rejected`, `expired`), `confidence`, `uncertainty`, `abstain_reason`, `error_code`, `findings_json` (`conditions[]` gồm `compliant`/`deviation`/`missing`/`insufficient-context`, `source_clause`, `clause_span`, `playbook_span`, `confidence`, `rationale`), `reviewed_by`, `reviewed_at`, `review_decision`, `override_reason`.
- **Nguyên tắc bắt buộc cho AI-01 & AI-02:** Bảng AI chỉ đọc `sign_documents`/`sign_signers` qua `SignDocumentService::assertSnapshotValid()` và `SignDocumentPolicy`; **tuyệt đối không tự cập nhật** `sign_documents.status`, `sign_signers.signing_status` hay `sign_routes.status` (`SYS-01`/`SYS-03`).
