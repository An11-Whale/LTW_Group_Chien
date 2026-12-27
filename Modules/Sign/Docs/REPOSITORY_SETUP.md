# REPOSITORY SETUP — Quy trình Git, Phân vùng thư mục & Kiểm tra an toàn

Phiên bản: `1.0` · Ngày lập: `2026-12-27` · Phụ trách: Thành viên 1 (Leader)

---

## 1. Quy ước nhánh & quyền ghi repository

- **Repository gốc:** `https://github.com/baopd6633-oss/Web.git` (chỉ Leader tích hợp/merge PR vào `main`).
- **Nhánh tích hợp Sign Core (Tuần 1 / G0–G3):** `feature/sign-core` (nhánh nền cho cả nhóm Sign trước khi PR vào `main`).
- **Nhánh thành viên:** Mỗi thành viên phát triển trên fork/nhánh riêng tách từ `feature/sign-core` (hoặc gửi code vào đúng thư mục quy định để Leader review và gộp):
  - TV1 (Leader): `feature/sign-core`
  - TV2 (MF-03): `feat/sign-mf03`
  - TV3 (MF-04/05): `feat/sign-mf04-05`
  - TV4 (AI-01): `feat/sign-ai01`
  - TV5 (AI-02): `feat/sign-ai02`
- **Quy tắc cấm tuyệt đối:**
  - Không commit trực tiếp vào `main`.
  - Không sửa file ngoài `Modules/Sign/` nếu chưa có phân tích ảnh hưởng và phê duyệt của Leader.
  - Không sửa migration đã chạy/đã chốt (`2026_12_22_010000_create_sign_tables.php`); phần mở rộng phải tạo migration mới.
  - Không commit `.env`, dữ liệu thật/PII khách hàng, file PDF/DOCX/CSV/XLSX thô dung lượng lớn hoặc file checkpoint/trọng số model vào Git (chỉ commit manifest + checksum + code + schema/script).

---

## 2. Phân vùng thư mục tránh xung đột giữa 5 thành viên

```text
Modules/Sign/
├── Docs/
│   ├── APPROVAL.md                  # TV1 (Leader) — 10 chính sách G0
│   ├── CORE_ERD.md                  # TV1 (Leader) — ERD tổng thể
│   ├── sign_erd.puml                # TV1 (Leader) — PlantUML ERD
│   ├── REPOSITORY_SETUP.md          # TV1 (Leader) — Tài liệu này
│   ├── WEEK1_DIVISION.md            # TV1 (Leader) — Phân công Tuần 1 (G0)
│   ├── mf03/                        # TV2 — Thiết kế CSDL, API & wireframe MF-03
│   └── mf04_05/                     # TV3 — Thiết kế CSDL, API, ERD & wireframe MF-04/05
├── AI/
│   ├── ai01/                        # TV4 — Protocol, labeling guide, manifest, scripts EDA/train/eval SIG-AI-01
│   └── ai02/                        # TV5 — Protocol, config schema, manifest, scripts EDA/train/eval SIG-AI-02
├── Database/
│   ├── Migrations/                  # Chung (mỗi TV tạo file migration riêng theo timestamp mới)
│   └── Seeders/                     # TV1 (SignPermissionSeeder, SignRoleSeeder)
├── Http/, Models/, Policies/, Services/, Support/, Tests/
└── Examples/                        # Vùng mẫu thực hành cũ (giữ nguyên, không sửa)
```

---

## 3. Lệnh kiểm tra an toàn trước khi nộp / PR

```bash
# 1. Đảm bảo toàn bộ file thay đổi nằm gọn trong Modules/Sign/ (0 tệp ngoài phân hệ)
git status --short
git diff --name-only origin/main...HEAD | grep -v '^Modules/Sign/'

# 2. Kiểm tra PHP syntax & migration & test trong Docker PHP 8.3
docker compose --profile mysql exec -T app php artisan migrate:status
docker compose --profile mysql exec -T app php artisan route:list --path=api/sign/v1
docker compose --profile mysql exec -T app php Modules/Sign/Tests/verify_mf01.php
docker compose --profile mysql exec -T app php Modules/Sign/Tests/verify_mf02.php
docker compose --profile mysql exec -T app php Modules/Sign/Tests/verify_integration.php
docker compose --profile mysql exec -T app php tests/Training/verify.php
```
