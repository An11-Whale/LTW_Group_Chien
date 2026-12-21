# ERP Core

**Trước khi phát triển:** đọc [Hướng dẫn kỹ thuật custom ERP.Core](CUSTOMIZATION_GUIDE.md). Thành viên làm trên fork; chỉ Leader được ghi và tích hợp vào repo gốc.

Bộ yêu cầu nghiệp vụ cho 24 phân hệ, gồm 168 main flow (120 nghiệp vụ + 48 AI tự build model): [mục lục yêu cầu ERP](REQUIREMENTS.md). Mỗi phân hệ lưu một file REQUIREMENTS.md riêng trong Modules.

**Bắt buộc khi làm phân hệ:** [chuẩn AI tự build model](AI_REQUIREMENTS_STANDARD.md), [dẫn chứng phần mềm](REFERENCE_SOURCES.md), [hiện trạng triển khai](IMPLEMENTATION_AUDIT.md). Mỗi phân hệ có 7 luồng, 2 task AI với huấn luyện/đánh giá riêng.

**Đã có [Tính năng mẫu 24 module](STUDENT_EXAMPLES.md):** tạo/sửa bản nháp có revision, kiểm tra nghiệp vụ qua queue `examples`, kết quả và audit. Mỗi `Modules/<Code>/Examples/` có workflow với comment, README, fixtures và hợp đồng hai task AI chưa huấn luyện.

Đã có [48 tài khoản sinh viên và dữ liệu chạy thử](STUDENT_ACCOUNTS.md), phân quyền theo module. Nhóm custom Odoo đọc [bộ tài liệu Odoo riêng](Odoo/README.md).

Module AI đã có quản lý tài liệu, phiên bản, quyền đọc, đồ thị tri thức và hỏi đáp Qwen 2.5 có trích dẫn. Xem [hướng dẫn Module AI](Modules/AI/README.md) để sử dụng, vận hành và kiểm tra.

Laravel 13 modular ERP starter. The first implementation includes a searchable app launcher, 24 discoverable module skeletons, a Super Admin module configuration page, database-backed module settings, multi-driver database configuration, and Docker Compose services. The local Compose setup serves Laravel directly so it does not need separate Nginx or Redis images from Docker Hub.

## Start locally with Docker

1. Copy `.env.example` to `.env`.
2. Start the MySQL profile: `docker compose --profile mysql up -d --build` (or `docker compose --profile mysql up -d` after the app image has been built).
3. Generate an app key: `docker compose --profile mysql exec app php artisan key:generate`.
4. Reload the key from `env_file`: `docker compose --profile mysql up -d --no-build --force-recreate app worker`, then `docker compose --profile mysql exec app php artisan config:clear`.
5. Create the schema and initial module settings: `docker compose --profile mysql exec app php artisan migrate --seed`.
6. Create the first Super Admin: `docker compose --profile mysql exec app php artisan erp:make-super-admin admin@example.com`.
7. Open `http://localhost:8080`.

Select another database profile and change `DB_CONNECTION`, host and port in `.env` before starting it: `pgsql` with `--profile pgsql`, or `sqlsrv` with `--profile sqlsrv`. SQL Server uses the PHP `pdo_sqlsrv` and `sqlsrv` extensions in the app image.

The 23 modules outside AI now open commented training examples with drafts, version checks, isolated validation jobs and audit. Full business workflows and student-trained AI tasks remain implementation requirements. Module-specific migrations and seeders belong under each module's `Database/` directory.

## Module metadata

Each `Modules/<Name>/Config/config.php` declares the default label, icon, color, enabled state, order, group and route. `modules:list` prints the discovered modules. The Super Admin page stores runtime overrides in `system_modules`; module routes check the stored enabled state on every request.
