# Sign Module — API Contract (`/api/sign/v1`)

Phiên bản: `1.0` · Ngày lập: `2026-12-22` · Phụ trách chuẩn hóa: Thành viên 1 (Leader)

Tất cả thành viên (1, 2, 3, 4, 5) **bắt buộc tuân thủ** prefix, HTTP method, cấu trúc response và mã lỗi trong tài liệu này. Không tự ý thay đổi endpoint đã chốt.

---

## 1. Quy ước chung

- **Base URL / Prefix:** `/api/sign/v1`
- **Middleware bắt buộc:** `api`, `auth:sanctum`, `module.active:Sign`, `can:access Sign`
- **Headers chuẩn:**
  - `Authorization: Bearer <sanctum_token>` (hoặc phiên đăng nhập Sanctum hợp lệ)
  - `Accept: application/json`
  - `Idempotency-Key: <uuid>` (khuyến nghị cho các API tạo/phát hành: `POST /documents`, `POST /documents/{id}/publish`, `POST /documents/{id}/invitations`)
- **Format thời gian:** ISO-8601 theo timezone ứng dụng (`Asia/Ho_Chi_Minh`, ví dụ `2027-01-10T17:00:00+07:00`).

### 1.1. Cấu trúc Response JSON chuẩn

**Thành công:**
```json
{
  "success": true,
  "data": {},
  "message": "Human readable message"
}
```

**Thất bại:**
```json
{
  "success": false,
  "error": {
    "code": "VALIDATION_ERROR",
    "details": {}
  },
  "message": "Validation failed"
}
```

### 1.2. Bảng mã lỗi chuẩn hóa

| HTTP Status | `error.code` | Ý nghĩa |
| --- | --- | --- |
| `401` | `UNAUTHENTICATED` | Chưa đăng nhập hoặc token Sanctum không hợp lệ |
| `403` | `FORBIDDEN` | Không có quyền truy cập hồ sơ hoặc thao tác |
| `403` | `SIGNER_IDENTITY_MISMATCH` | Người dùng xác thực không phải người ký của lời mời / không thuộc hồ sơ |
| `404` | `NOT_FOUND` | Không tìm thấy hồ sơ / lời mời (hoặc module Sign đang bị tắt) |
| `409` | `DOCUMENT_LOCKED` | Hồ sơ đã phát hành, không được sửa tuyến hoặc thay file gốc |
| `409` | `INVALID_STATE_TRANSITION` | Trạng thái hồ sơ không hợp lệ cho thao tác hiện tại |
| `409` | `IDEMPOTENCY_CONFLICT` | Dùng lại `Idempotency-Key` với dữ liệu khác ban đầu |
| `409` | `OUT_OF_TURN` | Chưa đến lượt ký trong tuyến tuần tự |
| `409` | `FILE_INTEGRITY_MISMATCH` | Checksum file trên đĩa không khớp `checksum` đã khóa |
| `409` | `STALE_PREDICTION` | Phiên bản tài liệu, checksum, ACL tuyến ký (`route_version`) hoặc trạng thái hồ sơ đã thay đổi làm kết quả AI hết hiệu lực (`SYS-02`) |
| `409` | `DECISION_CONFLICT` | Xung đột đồng thời khi hai người dùng cùng chấp nhận/từ chối một đề xuất AI (`SYS-02`) |
| `409` | `AI_ABSTAINED` | Kết quả AI ở trạng thái `abstained` (thiếu căn cứ/độ tin cậy thấp), không được áp dụng tự động |
| `410` | `TOKEN_EXPIRED` | Token lời mời hoặc hồ sơ đã hết hạn |
| `410` | `TOKEN_REVOKED` | Token lời mời đã bị thu hồi hoặc vượt quá số lần thử |
| `422` | `VALIDATION_ERROR` | Dữ liệu đầu vào không hợp lệ / file sai định dạng / checksum client gửi không khớp |
| `422` | `INVALID_TOKEN` | Token xác minh không tồn tại hoặc sai định dạng |
| `503` | `MODEL_UNAVAILABLE` | Dịch vụ model AI nội bộ timeout/down (không được chặn luồng ký MF-01/MF-02/MF-03) |

---

## 2. Nhóm API MF-01 & MF-02 (Thành viên 1 — Triển khai)

### 2.1. `POST /api/sign/v1/documents` — Tạo hồ sơ ký (Draft)

- **Content-Type:** `multipart/form-data` (khuyến nghị bắt buộc khi upload file thật) hoặc `application/json` nếu upload qua multipart form chuẩn.
- **Quy tắc truyền file & checksum:**
  - Trường `file`: **bắt buộc** là file upload (`pdf`, `docx`, `png`, `jpg`; mặc định cấu hình tối đa `20480 KB`).
  - Server **tự tính** `checksum = hash_file('sha256', ...)`.
  - Client **không bắt buộc** gửi `checksum`. Nếu client có gửi kèm `checksum` mà khác với SHA-256 server tính được, server từ chối `422 VALIDATION_ERROR` (`CHECKSUM_MISMATCH`).
- **Payload (`multipart/form-data`):**
  - `file` (file, required): Tài liệu cần ký.
  - `source_module` (string, required, max 64): Tên phân hệ nguồn (vd `Contracts`, `Documents`, `Sales`).
  - `source_id` (integer, required, min 1): ID bản ghi nguồn.
  - `document_name` (string, required, max 255): Tên hồ sơ ký.
  - `document_version` (integer, optional, default `1`, min `1`): Phiên bản tài liệu.
  - `parent_document_id` (integer, optional): ID hồ sơ cũ nếu tạo phiên bản thay thế.
  - `route_type` (string, optional, default `sequential`): `sequential` | `parallel`.
  - `verification_method` (string, optional, default `token`): `token` | `token_otp` | `sanctum_token`.
  - `expires_at` (ISO-8601 datetime, optional, must be in future): Hạn ký.
  - `signers` (array hoặc JSON string, required, min 1):
    - `user_id` (integer, required, exists in `users.id`, không trùng lặp trong cùng hồ sơ)
    - `role` (string, required): `approver` | `signer` | `reviewer` | `witness`
    - `sequence` (integer, required, min 1): Thứ tự ký (với `sequential`, các `sequence` phải liên tục/không trùng theo cấu hình)
    - `verification_method` (string, optional)
    - `signature_positions` (array, optional): `[{"page": 1, "x": 100, "y": 200, "width": 160, "height": 50, "label": "Chữ ký", "required": true}]`
  - `idempotency_key` (string/uuid, optional nếu đã truyền qua header `Idempotency-Key`).

**Ví dụ Request (`multipart/form-data`):**
```text
POST /api/sign/v1/documents
Authorization: Bearer <token>
Idempotency-Key: 550e8400-e29b-41d4-a716-446655440000
Content-Type: multipart/form-data

source_module=Contracts
source_id=125
document_name=Hop_dong.pdf
document_version=1
route_type=sequential
verification_method=token
expires_at=2027-01-10T17:00:00+07:00
signers=[{"user_id":10,"role":"approver","sequence":1},{"user_id":20,"role":"signer","sequence":2}]
file=@Hop_dong.pdf
```

**Response (`201 Created`):**
```json
{
  "success": true,
  "data": {
    "document_id": 125,
    "status": "draft",
    "document_version": 1,
    "checksum": "e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855",
    "source_module": "Contracts",
    "source_id": 125,
    "document_name": "Hop_dong.pdf",
    "route_type": "sequential",
    "verification_method": "token",
    "expires_at": "2027-01-10T17:00:00+07:00",
    "signers": [
      {
        "signer_id": 1,
        "user_id": 10,
        "role": "approver",
        "sequence": 1,
        "signing_status": "pending",
        "verification_status": "unverified"
      },
      {
        "signer_id": 2,
        "user_id": 20,
        "role": "signer",
        "sequence": 2,
        "signing_status": "pending",
        "verification_status": "unverified"
      }
    ]
  },
  "message": "Document created"
}
```
*(Nếu replay đúng `Idempotency-Key` và cùng nội dung: trả `200 OK` cùng `document_id` đã tạo, không tạo bản ghi mới.)*

---

### 2.2. `GET /api/sign/v1/documents` — Danh sách hồ sơ theo quyền truy cập

- Chỉ trả hồ sơ mà user hiện tại là `created_by`, hoặc là `signer` trong `sign_signers`, hoặc `is_super_admin`.
- **Query params:** `status` (optional), `source_module` (optional), `per_page` (optional, default 15, max 100).

**Response (`200 OK`):**
```json
{
  "success": true,
  "data": {
    "items": [
      {
        "document_id": 125,
        "source_module": "Contracts",
        "source_id": 125,
        "document_name": "Hop_dong.pdf",
        "document_version": 1,
        "checksum": "...",
        "status": "draft",
        "route_type": "sequential",
        "expires_at": "2027-01-10T17:00:00+07:00",
        "created_by": 1,
        "created_at": "2026-12-22T11:30:00+07:00"
      }
    ],
    "pagination": {
      "current_page": 1,
      "per_page": 15,
      "total": 1,
      "last_page": 1
    }
  },
  "message": "Documents retrieved"
}
```

---

### 2.3. `GET /api/sign/v1/documents/{id}` — Chi tiết hồ sơ

- Kiểm tra ACL: chỉ `created_by`, người ký thuộc hồ sơ, hoặc Super Admin mới được xem; trái quyền trả `403 FORBIDDEN`.
- **Bảo mật:** Không trả `file_path` vật lý nội bộ hoặc `token_hash` ra response.

**Response (`200 OK`):**
```json
{
  "success": true,
  "data": {
    "document_id": 125,
    "source_module": "Contracts",
    "source_id": 125,
    "document_name": "Hop_dong.pdf",
    "original_filename": "Hop_dong.pdf",
    "mime_type": "application/pdf",
    "file_size": 102400,
    "checksum": "...",
    "document_version": 1,
    "route_version": 1,
    "snapshot_fingerprint": "sha256(document_id|document_version|route_version|checksum)",
    "status": "draft",
    "route_type": "sequential",
    "verification_method": "token",
    "published_at": null,
    "expires_at": "2027-01-10T17:00:00+07:00",
    "created_by": 1,
    "signers": [],
    "routes": []
  },
  "message": "Document retrieved"
}
```

---

### 2.4. `PUT /api/sign/v1/documents/{id}/route` — Cấu hình tuyến ký

- Chỉ `created_by` (hoặc Super Admin) và **chỉ khi hồ sơ ở trạng thái `draft`**. Nếu đã phát hành -> `409 DOCUMENT_LOCKED`.
- **Body (`application/json`):**
  - `route_type` (`sequential` | `parallel`, required)
  - `verification_method` (`token` | `token_otp` | `sanctum_token`, optional)
  - `expires_at` (ISO-8601 datetime in future, optional)
  - `signers` (array, required, min 1): gồm `user_id`, `role`, `sequence`, `verification_method`, `signature_positions`.

**Response (`200 OK`):**
```json
{
  "success": true,
  "data": {
    "document_id": 125,
    "status": "draft",
    "route_type": "parallel",
    "verification_method": "token",
    "expires_at": "2027-01-10T17:00:00+07:00",
    "signers": [],
    "routes": []
  },
  "message": "Signing route updated"
}
```

---

### 2.5. `POST /api/sign/v1/documents/{id}/publish` — Phát hành hồ sơ ký

- Chỉ `created_by` (hoặc Super Admin).
- Điều kiện: `status === 'draft'`, có ít nhất 1 signer, file tồn tại trên đĩa và SHA-256 thực tế khớp `checksum`, `expires_at` (nếu có) chưa quá hạn.
- Hiệu ứng:
  - Khóa hồ sơ (`locked_at = now()`, `published_at = now()`), chuyển `status = 'pending'`.
  - Với `sequential`: mở lượt có `sequence` nhỏ nhất (`signing_status = 'ready'`, `sign_routes.status = 'active'`).
  - Với `parallel`: mở toàn bộ người ký (`signing_status = 'ready'`, `sign_routes.status = 'active'`).
  - Ghi `sign_audit_logs` (`document.published`).

**Response (`200 OK`):**
```json
{
  "success": true,
  "data": {
    "document_id": 125,
    "status": "pending",
    "document_version": 1,
    "checksum": "...",
    "published_at": "2026-12-22T11:35:00+07:00",
    "signers": []
  },
  "message": "Document published"
}
```

---

### 2.6. `POST /api/sign/v1/documents/{id}/invitations` — Tạo và phát hành lời mời cho người ký

- Chỉ `created_by` (hoặc Super Admin), khi hồ sơ đang ở `pending` hoặc `in_progress` và chưa hết hạn.
- **Body (`application/json`):**
  - `signer_ids` (array of integer, optional): Danh sách `sign_signers.id` cần phát hành. Nếu bỏ trống, phát hành cho tất cả người ký chưa hoàn tất ký (`pending` / `ready`).
  - `expires_in_hours` (integer, optional, min 1, max 720, default `config('sign_options.invitation_ttl_hours', 72)`).
  - `expires_at` (ISO-8601 datetime, optional, không được vượt quá `document.expires_at` nếu hồ sơ có hạn).
  - `idempotency_key` (uuid, optional nếu dùng header `Idempotency-Key`).
- **Bảo mật:**
  - Nếu phát hành lại cho signer đã có invitation chưa dùng (`verified_at === null && revoked_at === null`), token cũ sẽ tự động bị vô hiệu hóa (`revoked_at = now()`, `revoked_reason = 'reissued'`).
  - Server sinh token ngẫu nhiên `bin2hex(random_bytes(32))`, chỉ lưu `hash('sha256', $token)` trong `sign_invitations.token_hash`.

**Response (`201 Created`, hoặc `200 OK` nếu replay cùng `Idempotency-Key` — khi replay sẽ trả `"replayed": true` và `"token": null` vì token thuần không được lưu trong DB):**
```json
{
  "success": true,
  "data": {
    "document_id": 125,
    "invitations": [
      {
        "invitation_id": 10,
        "signer_id": 1,
        "user_id": 10,
        "verification_method": "token",
        "expires_at": "2026-12-25T11:35:00+07:00",
        "token": "<plaintext_token_returned_once_for_delivery>",
        "replayed": false
      }
    ]
  },
  "message": "Invitations issued"
}
```

---

### 2.7. `POST /api/sign/v1/invitations/verify` — Xác minh token và người ký

- **Body (`application/json`):**
  - `token` (string, required)
  - `document_id` (integer, optional — nếu truyền phải khớp `invitation.document_id`)
- **Các bước kiểm tra ở server:**
  1. Hash `token` bằng SHA-256 và tìm trong `sign_invitations` (không khớp -> `422 INVALID_TOKEN`).
  2. Kiểm tra thu hồi (`revoked_at !== null` -> `410 TOKEN_REVOKED`) và số lần thử.
  3. Kiểm tra hạn dùng token (`expires_at <= now()`) và hạn hồ sơ -> `410 TOKEN_EXPIRED`.
  4. Kiểm tra người dùng đang xác thực (`$request->user()->id`) phải trùng với `signer.user_id` và thuộc hồ sơ (`403 SIGNER_IDENTITY_MISMATCH`).
  5. Kiểm tra trạng thái hồ sơ phải là `pending` hoặc `in_progress` (nếu `completed`/`rejected`/`revoked`/`expired` -> `409 INVALID_STATE_TRANSITION`).
  6. Kiểm tra toàn vẹn file gốc trên đĩa khớp `document.checksum` (`409 FILE_INTEGRITY_MISMATCH`).
  7. Kiểm tra đúng lượt ký (`sequential`: tất cả signer có `sequence < current.sequence` phải đã `signed`; nếu chưa -> `409 OUT_OF_TURN` với `can_sign: false`).
  8. Ghi nhận `verified_at`, cập nhật `verification_status = 'verified'`, `signing_status = 'ready'`, lưu `sign_audit_logs` (`invitation.verified`).

**Response (`200 OK`):**
```json
{
  "success": true,
  "data": {
    "document_id": 125,
    "signer_id": 20,
    "user_id": 20,
    "verification_status": "verified",
    "can_sign": true,
    "verified_at": "2026-12-22T11:40:00+07:00"
  },
  "message": "Verification successful"
}
```

---

## 3. Danh sách API của các thành viên khác (Đăng ký vào hợp đồng chung, KHÔNG tự code thay)

Tất cả endpoint dưới đây dùng chung prefix `/api/sign/v1` và cấu trúc response JSON chuẩn ở Mục 1.

### 3.1. Thành viên 2 — MF-03: Xem tài liệu, ký và từ chối
- `GET /api/sign/v1/signing/pending` — Danh sách hồ sơ đang chờ người dùng hiện tại ký (đúng lượt).
- `GET /api/sign/v1/documents/{id}/signing-view` — Lấy thông tin & stream xem tài liệu phục vụ ký (yêu cầu đã xác minh danh tính/đúng lượt, không lộ URL file thô).
- `POST /api/sign/v1/documents/{id}/sign` — Thực hiện quyết định ký (bắt buộc kiểm tra `verification_status === 'verified'`, đúng lượt, checksum còn nguyên vẹn, chống ký trùng).
- `POST /api/sign/v1/documents/{id}/reject` — Từ chối ký kèm lý do bắt buộc.
- `GET /api/sign/v1/documents/{id}/decisions` — Xem lịch sử quyết định ký/từ chối của hồ sơ theo quyền.

### 3.2. Thành viên 3 — MF-04 / MF-05: Điều phối, hoàn tất, hết hạn, thu hồi và chứng cứ
- `GET /api/sign/v1/documents/{id}/workflow` — Xem trạng thái tổng thể tuyến ký và từng bước.
- `POST /api/sign/v1/documents/{id}/workflow/advance` — Chuyển lượt ký tiếp theo sau khi có quyết định hợp lệ (idempotent).
- `POST /api/sign/v1/documents/{id}/complete` — Hoàn tất hồ sơ khi đủ toàn bộ lượt bắt buộc và tạo bộ chứng cứ/file kết quả.
- `POST /api/sign/v1/documents/{id}/expire` — Đánh dấu hồ sơ quá hạn và vô hiệu hóa lời mời chưa ký.
- `POST /api/sign/v1/documents/{id}/revoke` — Thu hồi hồ sơ kèm lý do, vô hiệu hóa toàn bộ token chưa sử dụng (xử lý nguyên tử tránh race với thao tác ký).
- `GET /api/sign/v1/documents/{id}/evidence` — Truy xuất bộ chứng cứ và audit trail theo quyền.
- `GET /api/sign/v1/documents/{id}/result` — Tải file kết quả hoàn tất và checksum đối chiếu.

### 3.3. Thành viên 4 — AI-01: Trích xuất điều khoản (`SIG-AI-01`, Model tự huấn luyện nội bộ)

Tuân thủ bắt buộc `AI_REQUIREMENTS_STANDARD.md` (`SYS-01..05`, `LOCAL-01..03`, `SIG-AI-01-RQ-01..10`):
- **Quyền & Snapshot (`SYS-02`):** Tạo/xem job phải qua `SignDocumentPolicy::requestAiAnalysis()` và `SignDocumentService::assertSnapshotValid()`. Nếu `document_version`, `checksum`, `route_version` (ACL) đổi hoặc hồ sơ bị `revoked`/`expired`, kết quả cũ tự chuyển `expired` và trả `409 STALE_PREDICTION`.
- **Vòng đời job (`SYS-01`):** `requested` → `queued` → `running` → `proposed` | `abstained` | `failed` → `accepted` | `rejected` | `expired`.
- **Ranh giới (`LOCAL-01..03` & `SYS-03`):** Chỉ gọi model server tự huấn luyện nội bộ (cấm API bên thứ ba); lỗi model (`503 MODEL_UNAVAILABLE`) không được làm gián đoạn MF-01/MF-02/MF-03; kết quả AI chỉ là đề nghị, không tự thay đổi `sign_documents.status`.

Các endpoint chuẩn (đều giữ prefix `/api/sign/v1`):
- `POST /api/sign/v1/ai/extraction/jobs`
  - **Header bắt buộc:** `Idempotency-Key: <uuid>` (replay cùng payload trả job cũ; khác payload trả `409 IDEMPOTENCY_CONFLICT`).
  - **Request JSON:** `{"document_id": 125, "document_version": 1, "schema_version": "1.0"}`
  - **Response (`202 Accepted`):**
    ```json
    {
      "success": true,
      "data": {
        "job_id": "9d8c7b6a-...",
        "document_id": 125,
        "document_version": 1,
        "route_version": 1,
        "document_checksum": "...",
        "input_snapshot_hash": "...",
        "cutoff_at": "2026-12-22T12:00:00+07:00",
        "model_version": "sig-ai01-v1",
        "checkpoint_sha256": "...",
        "schema_version": "1.0",
        "status": "queued"
      },
      "message": "Extraction job queued"
    }
    ```
- `GET /api/sign/v1/ai/extraction/jobs/{job_id}` — Theo dõi trạng thái (`requested`/`queued`/`running`/`proposed`/`abstained`/`failed`/`accepted`/`rejected`/`expired`), kèm `error_code` nếu failed.
- `GET /api/sign/v1/ai/extraction/jobs/{job_id}/result` — Trả kết quả sau khi kiểm tra lại quyền & `assertSnapshotValid()`:
  - **Response (`200 OK`):**
    ```json
    {
      "success": true,
      "data": {
        "job_id": "9d8c7b6a-...",
        "status": "proposed",
        "document_id": 125,
        "document_version": 1,
        "route_version": 1,
        "document_checksum": "...",
        "input_snapshot_hash": "...",
        "cutoff_at": "2026-12-22T12:00:00+07:00",
        "model_version": "sig-ai01-v1",
        "checkpoint_sha256": "...",
        "schema_version": "1.0",
        "abstained": false,
        "abstain_reason": null,
        "confidence": 0.91,
        "fields": [
          {
            "field_key": "effective_date",
            "value": "2027-01-01",
            "status": "present",
            "page": 1,
            "span": {"start": 120, "end": 135},
            "confidence": 0.93
          },
          {
            "field_key": "penalty_cap",
            "value": null,
            "status": "absent",
            "page": null,
            "span": null,
            "confidence": 0.88
          }
        ],
        "clauses": [],
        "warnings": []
      },
      "message": "Extraction result retrieved"
    }
    ```
  *(Khi triển khai `SYS-03`, Thành viên 4 bổ sung cơ chế người dùng `reviewAiProposal` chấp nhận/từ chối kèm `override_reason` và `Idempotency-Key` qua `POST /api/sign/v1/ai/extraction/jobs/{job_id}/decision` mà không thay đổi trạng thái hồ sơ ký.)*

### 3.4. Thành viên 5 — AI-02: Đối chiếu Playbook (`SIG-AI-02`, Model tự huấn luyện nội bộ)

Tuân thủ bắt buộc `AI_REQUIREMENTS_STANDARD.md` (`SYS-01..05`, `LOCAL-01..03`, `SIG-AI-02-RQ-01..10`):
- **Quyền & Snapshot (`SYS-02`):** Áp dụng `SignDocumentPolicy::requestAiAnalysis()` và `SignDocumentService::assertSnapshotValid()` ở lúc tạo job, trong worker và trước khi trả/áp kết quả.
- **Ranh giới (`LOCAL-01..03` & `SYS-03`):** Chỉ đánh dấu sai khác điều khoản so với playbook đã duyệt; không tự từ chối hợp đồng hay đưa tư vấn pháp lý; không gọi API AI bên thứ ba.

Các endpoint chuẩn (đều giữ prefix `/api/sign/v1`):
- `POST /api/sign/v1/ai/playbook-review/jobs`
  - **Header bắt buộc:** `Idempotency-Key: <uuid>`
  - **Request JSON:** `{"document_id": 125, "document_version": 1, "playbook_id": 3, "playbook_version": "2026.1"}`
  - **Response (`202 Accepted`):** Trả `job_id`, `status: "queued"`, `document_version`, `route_version`, `document_checksum`, `playbook_version`, `input_snapshot_hash`, `cutoff_at`, `model_version`, `checkpoint_sha256`, `schema_version`.
- `GET /api/sign/v1/ai/playbook-review/jobs/{job_id}` — Theo dõi trạng thái vòng đời `SYS-01`.
- `GET /api/sign/v1/ai/playbook-review/jobs/{job_id}/result` — Trả kết quả sau khi kiểm tra quyền & `assertSnapshotValid()`:
  - **Response (`200 OK`):**
    ```json
    {
      "success": true,
      "data": {
        "job_id": "4a1e2f30-...",
        "status": "proposed",
        "document_id": 125,
        "document_version": 1,
        "route_version": 1,
        "document_checksum": "...",
        "playbook_id": 3,
        "playbook_version": "2026.1",
        "input_snapshot_hash": "...",
        "cutoff_at": "2026-12-22T12:05:00+07:00",
        "model_version": "sig-ai02-v1",
        "checkpoint_sha256": "...",
        "abstained": false,
        "abstain_reason": null,
        "confidence": 0.86,
        "conditions": [
          {
            "condition_id": "PB-TERM-01",
            "label": "deviation",
            "source_clause": "Payment within 90 days...",
            "clause_span": {"page": 2, "start": 410, "end": 495},
            "playbook_span": {"section": "3.2", "start": 50, "end": 110},
            "confidence": 0.86,
            "rationale": "Playbook limits standard payment terms to 30 days."
          }
        ]
      },
      "message": "Playbook review result retrieved"
    }
    ```
  *(Khi triển khai `SYS-03`, Thành viên 5 bổ sung `POST /api/sign/v1/ai/playbook-review/jobs/{job_id}/decision` qua `SignDocumentPolicy::reviewAiProposal()` để ghi nhận `accepted`/`rejected` + `override_reason`.)*
