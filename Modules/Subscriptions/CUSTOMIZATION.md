# CUSTOMIZATION — SUB-PLAN / Member 1

- Người phụ trách: Member 1.
- Phạm vi đợt này: SUB-MF-01 — định danh Plan, migration, validation và API contract nền.
- Truy vết: SUB-FR-01, SUB-MF-01, SUB-AC-01; thiết kế kỹ thuật chi tiết tại `Modules/Subscriptions/PLAN_DESIGN.md`.
- Nguồn chuẩn: repository gốc `An11-Whale/LTW_Group_Chien`, nhánh `feat/subscriptions-plan`, các file `Modules/Subscriptions/PLAN_DESIGN.md`, `Modules/Subscriptions/REQUIREMENTS.md`, `CUSTOMIZATION_GUIDE.md`.
- Hành vi được dẫn chứng: Plan có định danh code/name/description/status; Plan có phiên bản riêng ở `plan_versions`; tạo mới mặc định `draft`; không nhận status do client gửi; code được chuẩn hóa uppercase và phải duy nhất.
- Quy ước dữ liệu theo PLAN_DESIGN: bảng `plans`; trạng thái `draft`, `active`, `discontinued`; unique `plans_code_unique`; index `plans_status_index`; không dùng DB ENUM.
- Route/API dự kiến: `POST /api/plans`, `GET /api/plans`, `GET /api/plans/{id}`; middleware `auth:sanctum`, `module.active:Subscriptions`; quyền `plans.create`, `plans.viewAny`, `plans.view`.
- Quyền: kiểm tra phía server bằng FormRequest/Policy; không tin status hoặc ID do client truyền.
- Migration: tạo bảng qua Laravel Schema Builder, tương thích MySQL/PostgreSQL/SQL Server; rollback chỉ drop bảng mới tạo. Chưa tuyên bố đã chạy kiểm thử đa DBMS.
- Kiểm tra: PHP syntax, request validation/normalization, duplicate code và race-condition handling; API/auth/migration runtime sẽ được kiểm thử trong bước tiếp theo.
- Giới hạn: chưa triển khai plan_versions, entitlements, approval, billing hoặc hai chức năng AI; không tự đặt policy nghiệp vụ chưa được G0 xác nhận.
- Git: chỉ commit trên fork cá nhân; không push/merge vào repository gốc. Leader là người tích hợp repo gốc.
