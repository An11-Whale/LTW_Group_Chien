# CORE ERD — Phân hệ Sign (`Modules/Sign`)

Phiên bản: `1.0` · Ngày lập: `2026-12-27` · Phụ trách: Thành viên 1 (Leader)

Tài liệu mô tả mô hình dữ liệu tổng thể của toàn bộ 7 luồng nghiệp vụ và AI thuộc phân hệ **Sign** (`SIG-MF-01..07`), đồng bộ với [DATABASE_SCHEMA.md](../DATABASE_SCHEMA.md) và sơ đồ PlantUML [sign_erd.puml](sign_erd.puml).

---

## 1. Phân quyền sở hữu bảng theo thành viên (Không chồng chéo migration)

| Nhóm bảng | Phạm vi | Phụ trách | Trạng thái migration |
| --- | --- | --- | --- |
| `sign_documents`, `sign_signers`, `sign_routes`, `sign_invitations`, `sign_audit_logs` | MF-01, MF-02 + nền truy vết | **TV1 (Leader)** | Đã có (`2026_12_22_010000_create_sign_tables.php`) |
| `sign_decisions` | MF-03 (Ký / Từ chối) | **TV2** | Tạo migration riêng nối FK `sign_documents.id`, `sign_signers.id` |
| `sign_evidences` (+ các mốc thu hồi/hoàn tất nếu bổ sung) | MF-04, MF-05 (Hoàn tất / Thu hồi / Chứng cứ) | **TV3** | Tạo migration riêng nối FK `sign_documents.id` |
| `sign_ai_extraction_jobs` | AI-01 (`SIG-AI-01`) | **TV4** | Tạo migration riêng nối FK `sign_documents.id` |
| `sign_ai_playbooks`, `sign_ai_playbook_reviews` | AI-02 (`SIG-AI-02`) | **TV5** | Tạo migration riêng nối FK `sign_documents.id` |

---

## 2. Ranh giới dữ liệu dùng chung (Cross-Module Boundary)

- **`users` (Core):** Chủ thể khởi tạo, người ký, quản lý hồ sơ và người duyệt AI đều tham chiếu tới `users.id`; Sign không tạo bảng user riêng.
- **`Documents` / `Sales` / `Purchase` / `Employees`:** Tham chiếu lỏng qua cặp `source_module` + `source_id` + `document_version`. Tập tin gốc lưu tách biệt tại vùng private `storage/app/private/sign/documents/` kèm `checksum` SHA-256 tính ở server.
- **Cách ly AI với trạng thái chứng từ thật (`SYS-01`, `SYS-03`):** Các bảng `sign_ai_*` lưu bản chụp `document_version`, `route_version`, `document_checksum`, `input_snapshot_hash` và quyết định review của người dùng (`accepted`/`rejected`), **không bao giờ** ghi đè trực tiếp `sign_documents.status` hay `sign_signers.signing_status`.

---

## 3. Quy ước đa DBMS (MySQL 8 / PostgreSQL 15 / SQL Server 2022)

1. Không dùng `ENUM` ở tầng CSDL; dùng `string` + kiểm tra hợp lệ tại PHP `FormRequest` / `Service`.
2. Toàn bộ FK dùng `restrictOnDelete()` và tên constraint/index ngắn hơn 64 ký tự với tiền tố `sig_`.
3. Mọi cột `idempotency_key` nằm trong `UNIQUE` index đều là `NOT NULL` để tương thích SQL Server.
4. Thứ tự khóa giao dịch (`lockForUpdate`) thống nhất toàn nhóm: `sign_documents` → `sign_signers` → `sign_routes` → `sign_invitations` → bảng con (`sign_decisions` / `sign_evidences` / `sign_ai_*`).
