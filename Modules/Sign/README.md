# Sign Module — Hướng dẫn cài đặt, vận hành & tích hợp

Phân hệ **Sign** triển khai quy trình chuẩn bị hồ sơ ký (MF-01), phát hành lời mời & xác minh người ký (MF-02) và làm nền tảng API/Database thống nhất cho các thành viên 2, 3, 4, 5 trong dự án ERP.Core.

---

## 1. Cấu trúc thư mục `Modules/Sign/`

```text
Modules/Sign/
├── API_CONTRACT.md               # Hợp đồng API /api/sign/v1 cho cả 5 thành viên
├── CUSTOMIZATION.md              # Hồ sơ khai báo thay đổi theo CUSTOMIZATION_GUIDE
├── DATABASE_SCHEMA.md            # Thiết kế bảng và quan hệ khóa ngoại đa DBMS
├── README.md                     # Tài liệu này
├── REQUIREMENTS.md               # Bộ yêu cầu nghiệp vụ phân hệ Sign
├── Config/
│   ├── config.php                # Metadata launcher
│   └── options.php               # Cấu hình upload, TTL token, giới hạn thử sai
├── Database/
│   ├── Migrations/
│   │   └── 2026_12_22_010000_create_sign_tables.php
│   └── Seeders/
│       └── SignPermissionSeeder.php
├── Exceptions/
│   └── SignDomainException.php
├── Http/
│   ├── Controllers/
│   │   ├── DocumentController.php
│   │   └── InvitationController.php
│   ├── Middleware/
│   │   └── ForceJsonResponse.php
│   └── Requests/
│       ├── SignFormRequest.php
│       ├── IndexDocumentRequest.php
│       ├── StoreDocumentRequest.php
│       ├── UpdateRouteRequest.php
│       ├── PublishDocumentRequest.php
│       ├── StoreInvitationsRequest.php
│       └── VerifyInvitationRequest.php
├── Models/
│   ├── SignDocument.php
│   ├── Signer.php
│   ├── SignRoute.php
│   ├── SignInvitation.php
│   └── SignAuditLog.php
├── Policies/
│   └── SignDocumentPolicy.php
├── Providers/
│   └── ModuleServiceProvider.php
├── Routes/
│   ├── api.php                   # API /api/sign/v1/*
│   └── web.php                   # Route thực hành cũ (giữ nguyên)
├── Services/
│   ├── SignAuditService.php
│   ├── SignDocumentService.php
│   ├── SignFileStorageService.php
│   ├── SignInvitationService.php
│   └── SignRouteService.php
├── Support/
│   ├── ApiResponse.php
│   └── SignResourceFormatter.php
├── Examples/                     # Vùng thực hành cũ (giữ nguyên)
└── Tests/
    ├── SignTestHelper.php
    ├── verify_mf01.php
    ├── verify_mf02.php
    └── verify_integration.php
```

---

## 2. Hướng dẫn cài đặt và chạy (Docker / PHP 8.3+)

Yêu cầu môi trường: **PHP ^8.3**, **Laravel ^13.0**, Docker Compose (hoặc MySQL/PostgreSQL/SQL Server).

```bash
# 1. Khởi động container (từ thư mục gốc dự án)
docker compose --profile mysql up -d --build

# 2. Chạy migration (bao gồm Modules/Sign/Database/Migrations)
docker compose --profile mysql exec -T app php artisan migrate

# 3. Đảm bảo quyền 'access Sign' tồn tại (nếu chưa chạy DatabaseSeeder)
docker compose --profile mysql exec -T app php artisan db:seed --class='Modules\Sign\Database\Seeders\SignPermissionSeeder'

# 4. Cấp quyền access Sign cho user test đã tồn tại
docker compose --profile mysql exec -T app php artisan examples:grant <user_email> Sign

# 5. Xóa cache và kiểm tra route Sign
docker compose --profile mysql exec -T app php artisan optimize:clear
docker compose --profile mysql exec -T app php artisan route:list --path=api/sign/v1
```

---

## 3. Chạy kiểm thử

### 3.1. Danh sách kịch bản kiểm thử đã cài đặt (20/20 ca)

| Nhóm ca kiểm thử | Script |
| --- | --- |
| Ca #1–#9, #17, #18, #20 (MF-01: tạo draft, thiếu dữ liệu, sai file, không quyền, SHA-256 server-side, signer hợp lệ/không tồn tại, tuyến tuần tự/song song, ACL URL trực tiếp, idempotency, contract) | `Modules/Sign/Tests/verify_mf01.php` |
| Ca #10–#16, #18–#20 (MF-02: publish, cấp lời mời lưu hash token, verify hợp lệ, token hết hạn, token thu hồi, user ngoài hồ sơ, sai lượt ký, idempotency, sửa file sau publish, audit trail) | `Modules/Sign/Tests/verify_mf02.php` |
| Luồng tích hợp end-to-end MF-01 + MF-02, phiên bản thay thế, khóa brute-force, tương thích `Examples/Workflow` | `Modules/Sign/Tests/verify_integration.php` |

### 3.2. Lệnh chạy kiểm thử

```bash
docker compose --profile mysql exec -T app php Modules/Sign/Tests/verify_mf01.php
docker compose --profile mysql exec -T app php Modules/Sign/Tests/verify_mf02.php
docker compose --profile mysql exec -T app php Modules/Sign/Tests/verify_integration.php
docker compose --profile mysql exec -T app php tests/Training/verify.php
```

---

## 4. Hướng dẫn tích hợp cho Thành viên 2, 3, 4, 5

### 4.1. Quy tắc chung bắt buộc
1. **Giữ nguyên prefix & middleware:** Mọi endpoint mới thêm vào [Modules/Sign/Routes/api.php](Routes/api.php) (đã được `ModuleServiceProvider` bọc sẵn `/api/sign/v1`, `ForceJsonResponse`, `api`, `auth:sanctum`, `module.active:Sign`, `can:access Sign`).
2. **Response & Error thống nhất:** Luôn dùng `Modules\Sign\Support\ApiResponse` và ném `Modules\Sign\Exceptions\SignDomainException` theo mã lỗi trong [API_CONTRACT.md](API_CONTRACT.md). Kế thừa `Modules\Sign\Http\Requests\SignFormRequest` cho mọi FormRequest.
3. **Thứ tự khóa DB (`lockForUpdate`):** Luôn khóa theo thứ tự cha → con: `sign_documents` → `sign_signers` → `sign_routes` → `sign_invitations` để tránh deadlock.
4. **Không sửa migration cũ:** Tạo file migration mới trong `Modules/Sign/Database/Migrations/` với FK `restrictOnDelete()` và tên index ngắn (< 64 ký tự).
5. **Kiểm tra toàn vẹn file gốc:** Luôn gọi `SignFileStorageService::verifyIntegrity($document)` trước khi hiển thị/ký/hoàn tất/trích xuất AI.

### 4.2. Đầu việc cụ thể theo thành viên
- **Thành viên 2 (MF-03 — Xem & Ký/Từ chối):**
  - Bắt buộc kiểm tra `signer.verification_status === 'verified'` và `signer.signing_status === 'ready'` trước khi cho ký (`POST /documents/{id}/sign`) hoặc tải luồng xem (`GET /documents/{id}/signing-view`).
  - Không trả `file_path` ra JSON; stream file qua `SignFileStorageService::absolutePath($document->file_path)` kèm `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`.
- **Thành viên 3 (MF-04/MF-05 — Điều phối, Hoàn tất, Thu hồi, Chứng cứ):**
  - Khi `complete`, kiểm tra tất cả `signers` bắt buộc đã `signed` và cập nhật `sign_documents.status = 'completed'`.
  - Khi `revoke` hoặc `expire`, thực hiện nguyên tử trong `DB::transaction` với `lockForUpdate()`, cập nhật `sign_documents.status` và set `revoked_at` cho toàn bộ `sign_invitations` chưa dùng.
- **Thành viên 4 & 5 (AI-01 & AI-02):**
  - Bắt buộc gọi `SignDocumentPolicy::requestAiAnalysis($user, $document)` lúc tạo job, gọi `SignDocumentService::assertSnapshotValid($user, $docId, $docVersion, $checksum, $routeVersion)` cả trong worker lẫn trước khi trả kết quả, và dùng `SignDocumentPolicy::reviewAiProposal($user, $document)` khi người dùng chấp nhận/từ chối đề xuất (`SYS-02`, `SYS-03`).
  - Tuân thủ đầy đủ vòng đời `SYS-01`, lưu `input_snapshot_hash`, `model_version`, `checkpoint_sha256`, `schema_version`, `cutoff_at`, `confidence`, `abstained` theo `API_CONTRACT.md` và `DATABASE_SCHEMA.md`.
  - Tự huấn luyện/fine-tune model nội bộ (đạt G0–G4 theo `AI_REQUIREMENTS_STANDARD.md`), tuyệt đối không gọi API AI bên thứ ba (`LOCAL-01..03`), và không để lỗi model (`503 MODEL_UNAVAILABLE`) làm gián đoạn luồng ký MF-01/MF-02/MF-03.

---

## 5. Danh sách các vấn đề còn tồn tại (Open Issues)

1. **Chưa thực thi kiểm thử runtime trên máy cục bộ:** Máy phát triển hiện tại không có `vendor/`, không có Docker và PHP CLI cục bộ là `8.0.30` (yêu cầu dự án là PHP `^8.3`). Cần chạy toàn bộ `verify_mf01.php`, `verify_mf02.php`, `verify_integration.php` và `tests/Training/verify.php` trong container Docker PHP 8.3 trước khi merge vào `main`.
2. **Bảng `personal_access_tokens` của Sanctum:** `database/migrations/` lõi hiện chưa có migration tạo bảng `personal_access_tokens` (`laravel/sanctum` đã có trong `composer.json` và `User` dùng `HasApiTokens`). Nếu client gọi API bằng Bearer token thay vì session cookie, Leader cần xem xét publish migration Sanctum ở repo lõi.
3. **Tích hợp `Modules/Documents` thật:** Phân hệ `Documents` hiện mới có code mẫu `Examples/`, chưa có entity/API lưu trữ thật; vì vậy Sign đang lưu file riêng tư tại `storage/app/private/sign/documents/` và tham chiếu nguồn qua `source_module`, `source_id`, `document_version`.
4. **Phạm vi chưa triển khai:** MF-03 (Thành viên 2), MF-04/MF-05 (Thành viên 3), AI-01 (Thành viên 4), AI-02 (Thành viên 5) và UI Blade cho Sign nằm ngoài phạm vi MF-01/MF-02 đợt này.
