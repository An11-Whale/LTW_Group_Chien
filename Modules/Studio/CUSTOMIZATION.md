# Khai báo custom Studio

> Bản nháp G0. Các mục ghi **(đề xuất)** hoặc **(chờ xác nhận)** chưa được thầy duyệt.

- **Mã thay đổi / người phụ trách:** STD-G0. Phan Văn Huỳnh Đức (nhóm trưởng, MF-05); Đỗ Trung Kiên (MF-01, MF-02); Trường Huy (MF-03, MF-04); Lê Duẫn (MF-06); Khiếu Hữu Trung Kiên (MF-07).
- **FR, MF, AC liên quan:** STD-FR-01..07, STD-MF-01..07, STD-AC-01..07.
- **Phần mềm tham khảo:** Odoo 18 Studio, “Models, modules, and apps”: https://www.odoo.com/documentation/18.0/applications/studio/models_modules_apps.html. Các nguồn cho MF-01..04, 06, 07: xem REQUIREMENTS.md mục 11 và 13.
- **Phần giữ nguyên từ nguồn / cần xác nhận:** Export/import của Odoo không chứng minh được khôi phục khi đang chạy mà không mất dữ liệu. Cách rollback ở MF-05 là phần mở rộng của nhóm **(chờ xác nhận)**.
- **Phạm vi đợt này:** Chốt thiết kế. Chưa hiện thực luồng nghiệp vụ nào.

## Thiết kế từng chức năng (đề xuất, người phụ trách xác nhận)

Đường dẫn đều nằm dưới `/modules/studio`. Mọi trang yêu cầu đăng nhập, quyền `access Studio` và kiểm tra quyền ở máy chủ.

### MF-01: Đề xuất trường (Đỗ Kiên)
- **Trang/route:** GET, POST `/fields`: tên trường, nhãn, kiểu, bắt buộc, mặc định, placeholder, mô tả, quyền xem/sửa, Lưu nháp.
- **Kiểu trường:** Text, Textarea, Number, Email, Password, Date, DateTime, Boolean, Select, Radio, Checkbox, File, Image, URL. **(Cần chốt:** whitelist cuối cùng; Password, File, Image có rủi ro bảo mật; Number cần tách integer/decimal.)
- **Dữ liệu:** `studio_field_definitions` (object_type, field_key, label, field_type, is_required, default_value, options, view_roles, edit_roles; unique object_type + field_key); `studio_field_values` (object_type, record_id, field_key, value; unique object_type + record_id + field_key). **(Cần chốt:** trạng thái nháp của định nghĩa trường.)
- **Kiểm tra (AC-01, đề xuất bổ sung):** trùng mã, kiểu lạ, đè trường hệ thống, thiếu phương án cho dữ liệu cũ, không quyền.
- **Ca test (Kiên):** trùng field_key; không quyền sửa kể cả gọi trực tiếp; không quyền xem thì không trả dữ liệu; đổi thứ tự/nhóm; ẩn trường; giá trị mặc định; lưu nháp không đổi bản đã xuất bản; chặn tên hệ thống (id, owner_id); điều kiện ẩn/hiện đúng/sai.

### MF-02: Bố cục và xem trước (Đỗ Kiên)
- **Màn hình:** thêm nhóm/trường, đổi thứ tự bằng ↑ ↓, hiện/ẩn trường, Lưu nháp, Xuất bản (qua bước duyệt MF-04); xem trước theo vai trò.
- **Dữ liệu:** `studio_form_layouts` (object_type, layout_definition JSON, status draft/published).
- **Route (đề xuất):** GET, POST `/layouts`; GET `/layouts/{layout}/preview`.
- **Điều kiện ẩn/hiện:** theo giá trị trường (vd: chỉ hiện Ghi chú khi Trạng thái = Giao hàng), vẫn phải có quyền xem.
- **Kiểm tra (AC-02, đề xuất):** vai trò hạn chế không thấy dữ liệu bảo vệ; điều kiện trỏ tới trường đã xóa; trường ẩn nhưng bắt buộc.

#### Sơ đồ (Đỗ Kiên)
![Sơ đồ database](docs/database.png)
![Phác thảo giao diện](docs/wireframe.png)

### MF-03: Quy tắc và tuyến duyệt (Huy)
- **Trang/route:** GET, POST `/rules`; POST `/rules/{rule}/simulate` (route là đề xuất). Dựng quy tắc bằng form, JSON chỉ đọc.
- **Toán tử (allowlist):** eq, neq, gt, gte, lt, lte, between, contains, starts_with, in, not_in, is_empty, is_not_empty; nhóm AND/OR tối đa 2 tầng. Rỗng: null, chuỗi trắng, `[]`; số 0 và false không rỗng.
- **Hành động:** require_field, set_readonly, require_approval. Vừa bắt buộc vừa chỉ đọc cùng một trường thì 422.
- **Kiểm tra (AC-03):** cấm eval/PHP/SQL; sai kiểu 422; chặn vòng lặp tuyến duyệt bằng thuật toán Kahn (+DFS để chỉ ra đường vòng), khi lưu và khi công bố.
- **Mô phỏng:** ca hợp lệ/ca lỗi, chạy trong bộ nhớ, không ghi database.

### MF-04: Duyệt và công bố (Huy)
- **Trang/route:** GET `/publish/{version}`; POST `/publish/{version}` (route là đề xuất).
- **Trình tự:** xem khác biệt (trường, bố cục, quy tắc) → chạy thử trên dữ liệu cũ (chỉ đọc) → chọn backfill → duyệt hoặc từ chối kèm lý do.
- **Backfill:** dùng giá trị mặc định, giá trị riêng cho đợt này, hoặc chặn công bố. Chạy qua queue sau khi commit, chỉ điền ô trống.
- **Công bố (AC-04):** một transaction; 403 không quyền, 409 bản đã đổi, 422 sai dữ liệu; `idempotency_key` chống gửi lặp; ghi audit log.
- **Thời điểm hiệu lực (đề xuất):** người duyệt chọn “áp dụng ngay” hoặc hẹn giờ; lưu `effective_at`. Đến giờ hẹn thì kiểm tra lại quyền, phiên bản và dữ liệu trước khi áp dụng.
- **Phương án khôi phục (đề xuất):** trước khi duyệt phải có phiên bản trước để quay về (trừ bản đầu tiên) và ghi lý do, cách khôi phục qua MF-05.
- **Backfill lỗi (đề xuất):** tự chuyển bản đang dùng về bản trước, ghi audit log, không xóa dữ liệu; cho sửa rồi công bố lại.
- **Thông báo (đề xuất):** sau khi công bố hoặc lỗi, báo trên web cho người thiết kế và người dùng biểu mẫu.
- **Module bị tắt:** không công bố, không tự bật module; job hẹn giờ chuyển sang trạng thái “Lỗi” kèm lý do.

### MF-05: Khôi phục hoặc ngừng cấu hình (Đức, đề xuất)

- Khôi phục v1 tạo ra phiên bản mới (ví dụ v3) có nội dung giống v1; không sửa, không xóa v1 và v2.
- “Ngừng hiển thị” chỉ ẩn trường; giá trị đã lưu được giữ nguyên.
- Nếu BackfillJob của bản đang dùng còn chạy thì chặn khôi phục (409).
- Trước khi áp dụng: kiểm tra trường/quy tắc còn phụ thuộc và dữ liệu phát sinh sau công bố. Nếu không tương thích thì chặn và yêu cầu kế hoạch chuyển đổi.
- Bắt buộc nhập lý do; ghi nhật ký người làm, thời điểm, trước/sau.

#### Route

| Method | Đường dẫn | Tên route | Việc làm |
|---|---|---|---|
| GET | /modules/studio/versions | modules.studio.versions.index | Xem lịch sử |
| GET | /modules/studio/versions/{version} | modules.studio.versions.show | Xem và so sánh |
| POST | /modules/studio/versions/{version}/rollback | modules.studio.versions.rollback | Khôi phục |
| POST | /modules/studio/versions/{version}/retire | modules.studio.versions.retire | Ngừng dùng |

- **Request:** `reason`, `expected_version`, `idempotency_key`.
- **Lỗi:** 403 không quyền; 404 không tìm thấy hoặc module tắt; 409 phiên bản đã thay đổi hoặc còn phụ thuộc; 422 thiếu/sai dữ liệu.
- **Quyền (đề xuất):** `access Studio` để xem; thêm quyền riêng `studio.rollback` để khôi phục/ngừng. Kiểm tra ở máy chủ, theo phạm vi bản ghi.

#### Dữ liệu và migration (đề xuất)

- `studio_versions`: id, entity_type, version_number, is_active, snapshot (JSON), status, reason, source_version_id, created_by, effective_at. Unique (entity_type, version_number).
- `studio_audit_logs`: id, actor_id, action, version_id, before, after, created_at.
- Chỉ thêm bảng mới, không sửa bảng lõi. Dùng `string` + PHP Enum, không dùng ENUM. Phạm vi doanh nghiệp/đơn vị **(chờ xác nhận)**.

#### Xử lý và cấu hình

- `RollbackService` chạy trong `DB::transaction()`, có khóa phiên bản và idempotency. Đợt này MF-05 chưa cần queue.
- Không thêm biến env hoặc secret.
- Phụ thuộc: MF-04 (công bố phiên bản), phân quyền lõi.

#### Kiểm tra, triển khai, khôi phục

- STD-AC-05: khôi phục xong, giá trị trường đã lưu vẫn còn.
- Thử thêm: không quyền, hai người khôi phục cùng lúc, gửi lặp, còn phụ thuộc, tắt module. **Kết quả: chưa chạy.**
- Triển khai: sao lưu, migrate, smoke test. Lỗi thì quay lại code trước; không mặc định rollback migration.

### MF-06: AI 1, mô tả tiếng Việt thành schema/DSL (Duẫn)
- **Trang/route:** GET, POST `/ai-schema`; người dùng chấp nhận/từ chối bản nháp.
- **Dữ liệu:** ít nhất 500 cặp tự soạn và review, ít nhất 100 cặp test, chia theo nhóm.
- **Model:** fine-tune/LoRA, chạy nội bộ, chạy nền qua queue; model cụ thể **(chờ chốt)**.
- **Đánh giá:** baseline rule/template và model nền; 2 ablation; parse/type-check ≥98%, F1 ≥0.85, chặn 100% đầu vào nguy hiểm.

### MF-07: AI 2, gợi ý giá trị trường (Khiếu Kiên)
- **Trang/route:** GET, POST `/ai-extract`; chấp nhận/từ chối từng giá trị, kèm trích nguồn và độ chắc chắn.
- **Dữ liệu:** ít nhất 500 record có đánh dấu đoạn nguồn hoặc `absent`, ít nhất 100 đối tượng test.
- **Model:** bộ trích xuất fine-tune riêng, chạy nội bộ; model cụ thể **(chờ chốt)**.
- **Đánh giá:** baseline regex và model nền; 2 ablation; field/span F1 ≥0.85.

## Review

- **Người review / tích hợp:** Phan Văn Huỳnh Đức. **PR:** (điền sau).
