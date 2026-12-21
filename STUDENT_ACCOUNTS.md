# Tài khoản sinh viên và dữ liệu chạy thử ERP.Core

Tạo ngày 16/12/2026: **48 tài khoản, 2 SV/module, 24 role**. Mỗi tài khoản có 3 bản nháp thuộc riêng mình; dữ liệu giả nằm trong `training_*`.

**Đăng nhập:** [localhost:8080/login](http://localhost:8080/login). Mật khẩu riêng được bàn giao trong [bảng riêng tư](storage/app/private/training-students/student_accounts.md) hoặc [CSV riêng tư](storage/app/private/training-students/student_accounts.csv). File mật khẩu đã nằm ngoài Git/build context và có quyền 0600; không copy nội dung vào tài liệu public.

| Module | SV 01 | SV 02 | Quyền duy nhất | Trang mẫu |
| --- | --- | --- | --- | --- |
| AI | sv.ai.01@erp.test | sv.ai.02@erp.test | access AI | [Mở mẫu](http://localhost:8080/modules/ai/examples) |
| Accounting | sv.accounting.01@erp.test | sv.accounting.02@erp.test | access Accounting | [Mở mẫu](http://localhost:8080/modules/accounting/examples) |
| CRM | sv.crm.01@erp.test | sv.crm.02@erp.test | access CRM | [Mở mẫu](http://localhost:8080/modules/crm/examples) |
| Dashboard | sv.dashboard.01@erp.test | sv.dashboard.02@erp.test | access Dashboard | [Mở mẫu](http://localhost:8080/modules/dashboard/examples) |
| Discuss | sv.discuss.01@erp.test | sv.discuss.02@erp.test | access Discuss | [Mở mẫu](http://localhost:8080/modules/discuss/examples) |
| Documents | sv.documents.01@erp.test | sv.documents.02@erp.test | access Documents | [Mở mẫu](http://localhost:8080/modules/documents/examples) |
| Ecommerce | sv.ecommerce.01@erp.test | sv.ecommerce.02@erp.test | access Ecommerce | [Mở mẫu](http://localhost:8080/modules/ecommerce/examples) |
| EmailMarketing | sv.emailmarketing.01@erp.test | sv.emailmarketing.02@erp.test | access EmailMarketing | [Mở mẫu](http://localhost:8080/modules/emailmarketing/examples) |
| Employees | sv.employees.01@erp.test | sv.employees.02@erp.test | access Employees | [Mở mẫu](http://localhost:8080/modules/employees/examples) |
| Helpdesk | sv.helpdesk.01@erp.test | sv.helpdesk.02@erp.test | access Helpdesk | [Mở mẫu](http://localhost:8080/modules/helpdesk/examples) |
| Inventory | sv.inventory.01@erp.test | sv.inventory.02@erp.test | access Inventory | [Mở mẫu](http://localhost:8080/modules/inventory/examples) |
| Invoicing | sv.invoicing.01@erp.test | sv.invoicing.02@erp.test | access Invoicing | [Mở mẫu](http://localhost:8080/modules/invoicing/examples) |
| Knowledge | sv.knowledge.01@erp.test | sv.knowledge.02@erp.test | access Knowledge | [Mở mẫu](http://localhost:8080/modules/knowledge/examples) |
| Manufacturing | sv.manufacturing.01@erp.test | sv.manufacturing.02@erp.test | access Manufacturing | [Mở mẫu](http://localhost:8080/modules/manufacturing/examples) |
| POS | sv.pos.01@erp.test | sv.pos.02@erp.test | access POS | [Mở mẫu](http://localhost:8080/modules/pos/examples) |
| Planning | sv.planning.01@erp.test | sv.planning.02@erp.test | access Planning | [Mở mẫu](http://localhost:8080/modules/planning/examples) |
| Project | sv.project.01@erp.test | sv.project.02@erp.test | access Project | [Mở mẫu](http://localhost:8080/modules/project/examples) |
| Purchase | sv.purchase.01@erp.test | sv.purchase.02@erp.test | access Purchase | [Mở mẫu](http://localhost:8080/modules/purchase/examples) |
| Sales | sv.sales.01@erp.test | sv.sales.02@erp.test | access Sales | [Mở mẫu](http://localhost:8080/modules/sales/examples) |
| Sign | sv.sign.01@erp.test | sv.sign.02@erp.test | access Sign | [Mở mẫu](http://localhost:8080/modules/sign/examples) |
| Studio | sv.studio.01@erp.test | sv.studio.02@erp.test | access Studio | [Mở mẫu](http://localhost:8080/modules/studio/examples) |
| Subscriptions | sv.subscriptions.01@erp.test | sv.subscriptions.02@erp.test | access Subscriptions | [Mở mẫu](http://localhost:8080/modules/subscriptions/examples) |
| Timesheets | sv.timesheets.01@erp.test | sv.timesheets.02@erp.test | access Timesheets | [Mở mẫu](http://localhost:8080/modules/timesheets/examples) |
| Website | sv.website.01@erp.test | sv.website.02@erp.test | access Website | [Mở mẫu](http://localhost:8080/modules/website/examples) |

## Dữ liệu đã chuẩn bị

- **Mẫu 01 — Hợp lệ:** kiểm tra hoàn tất với trạng thái passed.
- **Mẫu 02 — Cần xem lại:** dữ kiện vi phạm quy tắc, kết quả needs_attention có lý do.
- **Mẫu 03 — Lịch sử chỉnh sửa:** snapshot v1/v2, run cũ expired, run của bản sửa hợp lệ passed.

Tổng cộng 144 record, 192 snapshot và 192 run gốc: 96 passed, 48 needs_attention, 48 expired tại lúc tạo. SV sửa hoặc thêm bài thì thống kê có thể thay đổi. Đây không phải dataset để nghiệm thu AI.

## Quyền và chạy thử

Mỗi SV không có cờ Super Admin, không có direct permission và chỉ có role `demo.student.<Module>` với một quyền `access <Module>`. Launcher chỉ hiện module được cấp; admin/config và các module khác bị từ chối. Hai SV cùng module không đọc record, snapshot hoặc status của nhau.

Đăng nhập SV 01, mở ba bản nháp và xem kết quả; sửa một bản rồi chạy lại qua queue. Đăng xuất, dùng SV 02 để kiểm tra URL record của SV 01 trả 404. Với Module AI mở trực tiếp link `/modules/ai/examples` trong bảng để xem mẫu; kho RAG riêng vẫn cần nguồn có quyền.

## Lệnh tạo lại và xuất lại

```bash
docker compose --profile mysql exec -T app php artisan examples:seed-students --per-module=2
```

Lệnh chỉ chạy ở local/testing. Seed bình thường giữ password/name/bài đã sửa, không nhân đôi record/run và không tự bật module đang tắt. Registry `training_students` chỉ quản lý user demo do lệnh tạo; email/role trùng với user ngoài registry làm lệnh dừng trước khi sửa dữ liệu. Tăng `--per-module` để thêm ghế; giảm số không tự xóa tài khoản/bài đã có.

Muốn đổi mật khẩu demo do quản trị chủ động yêu cầu: thêm `--rotate-passwords`. Chỉ các ghế được xử lý được đổi password và hủy session; dữ liệu giữ nguyên. SV đã tự đổi password thì export bình thường ghi trạng thái đã đổi, không khôi phục password cũ.

Mật khẩu trong `users` được hash; secret bàn giao demo được mã hóa bằng APP_KEY ở registry để xuất lại vào thư mục private. Đây là cơ chế dành riêng cho tài khoản giả lập lớp học local, không phải pattern lưu mật khẩu user thật.

Bộ tài khoản này dành cho ERP.Core đang chạy cổng 8080. [Bộ Odoo](Odoo/README.md) là tài liệu riêng; nó chưa tạo database hoặc `res.users` trong Odoo.

[Hướng dẫn thực hành](STUDENT_EXAMPLES.md) · [Kiểm tra tài khoản](tests/Training/students.php)
