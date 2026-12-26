# CUSTOMIZATION — SUB-PLAN / Member 1

- Người phụ trách: Member 1.
- Phạm vi đợt này: SUB-MF-01 — định danh Plan, migration, validation và API contract nền.
- Truy vết: SUB-FR-01, SUB-MF-01, SUB-AC-01; thiết kế kỹ thuật chi tiết tại \`Modules/Subscriptions/PLAN_DESIGN.md\`.
- Nguồn chuẩn: repository gốc \`An11-Whale/LTW_Group_Chien\`, nhánh \`feat/subscriptions-plan\`, các file \`Modules/Subscriptions/PLAN_DESIGN.md\`, \`Modules/Subscriptions/REQUIREMENTS.md\`, \`CUSTOMIZATION_GUIDE.md\`.
- Quy ước dữ liệu: bảng \`sub_plans\`; trạng thái \`draft\`, \`pending_approval\`, \`approved\`, \`published\`, \`retired\`, \`rejected\`; unique \`sub_plans_code_unique\); các index \`sub_plans_status_idx\`, \`sub_plans_active_ver_idx\`, \`sub_plans_created_by_idx\`; không dùng DB ENUM.
- Các trường nền: \`code\`, \`name\`, \`description\`, \`status\`, \`active_version_id\`, \`revision\`, \`created_by\`, \`created_at\`, \`updated_at\`.
- Route/API: \`POST /api/plans\`, \`GET /api/plans\`, \`GET /api/plans/{id}\`; middleware \`auth:sanctum\`, \`module.active:Subscriptions\`; quyền \`subscriptions.plans.manage\` và \`subscriptions.plans.view\`.
- Hành vi tạo mới: trạng thái mặc định \`draft\`, \`revision = 1\`, \`created_by\` lấy từ người dùng đã xác thực; không nhận status hoặc metadata hệ thống do client gửi; code được chuẩn hóa uppercase và phải duy nhất.
- Migration: migration mới đổi tên bảng \`plans\` thành \`sub_plans\` và bổ sung các trường/index, nhằm giữ dữ liệu đã tồn tại; migration dùng Laravel Schema Builder. Chưa tuyên bố đã kiểm thử trên mọi DBMS.
- Phân công liên module: \`sub_plan_versions\`, \`sub_plan_entitlements\`, \`sub_plan_approvals\`, \`sub_audits\` và các luồng tạo phiên bản/trình duyệt/phê duyệt/công bố được triển khai theo phần việc của Member 2, Member 3 và các thành viên liên quan. Member 1 chỉ cung cấp định danh Plan và trạng thái nền, không tự tạo thay các bảng/workflow thuộc thành viên khác.
- Kiểm tra: cần chạy PHP syntax, migration/rollback, validation, duplicate code/race condition, API/auth và kiểm tra DBMS sau khi đồng bộ code về máy.
- Git: chỉ commit trên fork cá nhân; không push/merge vào repository gốc. Leader là người tích hợp repo gốc.
