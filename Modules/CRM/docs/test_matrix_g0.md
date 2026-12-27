# Ma trận Kiểm thử Phân hệ CRM — Khung Gate G0 (`Test Matrix`)

- **Phiên bản:** `0.1 (Gate G0 — Tuần 1)`
- **Phạm vi truy vết:** `CRM-FR-01..07 → CRM-MF-01..07 → CRM-AC-01..07` + Yêu cầu bảo mật, đồng thời, vận hành (`SYS-01..05`) và cô lập mạng (`LOCAL-01..03`).
- **Trạng thái thực thi Tuần 1:** Khóa khung tiêu chí nghiệm thu & kiểm thử khung tuyến/CSDL; kiểm thử nghiệp vụ sâu và 60 ca tích hợp AI sẽ thực thi ở Tuần 2–4 (Gate G1–G3).

---

## 1. Ánh xạ Nghiệm thu 5 Luồng Nghiệp vụ Gốc (`CRM-MF-01..05`)

| Mã FR | Mã MF / RQ-CORE | Tiêu chí chấp nhận (`AC`) | Tình huống kiểm thử bắt buộc (Happy path + Ngoại lệ) | Phụ trách | Trạng thái |
| :--- | :--- | :--- | :--- | :---: | :---: |
| `CRM-FR-01` | `CRM-MF-01`<br>`CRM-RQ-CORE-01` | `CRM-AC-01`: Nhập lại cùng định danh nguồn không tạo lead trùng. | 1. Tạo lead đơn hợp lệ (có `idempotency_key`).<br>2. Gửi lại cùng `idempotency_key` + cùng payload → không tạo trùng; khác payload → `409`.<br>3. Import CSV có dòng lỗi → trả danh sách dòng cần sửa, không tạo dữ liệu rác.<br>4. Email dùng chung → đánh dấu `needs_review`, không tự gộp. | TV2 | G0 (Đã có khung route/FormRequest) |
| `CRM-FR-02` | `CRM-MF-02`<br>`CRM-RQ-CORE-02` | `CRM-AC-02`: Chuyển lead lặp không tạo nhiều khách hàng hay cơ hội ngoài ý muốn. | 1. Đánh giá lead đủ điều kiện và tạo cơ hội mới.<br>2. Khách đã tồn tại → liên kết `customer_id` hiện hữu.<br>3. Thiếu dữ kiện bắt buộc (dù điểm AI cao) → không tự `qualified`.<br>4. Double-click / retry convert → 1 cơ hội duy nhất. | TV2 | G0 (Đã có khung route/FormRequest) |
| `CRM-FR-03` | `CRM-MF-03`<br>`CRM-RQ-CORE-03` | `CRM-AC-03`: Lịch sử cho biết ai chuyển giai đoạn, khi nào và dựa trên căn cứ nào. | 1. Chuyển giai đoạn hợp lệ, lưu `crm_opportunity_stage_logs`.<br>2. Hai người sửa cùng cơ hội (version cũ) → `409 Conflict`, không ghi đè.<br>3. Thắng/Thua thiếu căn cứ → bị chặn `422`.<br>4. Mở lại (`reopen`) → giữ nguyên kết quả cũ & lý do; giá trị pipeline không ghi nhận là doanh thu. | TV3 | G0 (Đã có Model/State Machine/UI) |
| `CRM-FR-04` | `CRM-MF-04`<br>`CRM-RQ-CORE-04` | `CRM-AC-04`: Không đánh dấu hoàn thành chỉ vì đã đến lịch nhắc. | 1. Lập lịch gọi/họp gắn khách/cơ hội.<br>2. Quá giờ nhắc chưa ghi `outcome` → vẫn giữ `scheduled`, không tự `completed`.<br>3. Lịch xung đột giờ của `assignee_id` → cảnh báo.<br>4. Chuyển giao khi nghỉ → lưu `delegated_from_id` & `delegation_reason`.<br>5. Cron chạy lại cùng `reminder_key` → không tạo task lặp. | TV3 | G0 (Đã có Model/State Machine/UI) |
| `CRM-FR-05` | `CRM-MF-05`<br>`CRM-RQ-CORE-05` | `CRM-AC-05`: Gửi lại bàn giao không tạo báo giá hoặc khách hàng trùng. | 1. Tạo preview merge → chọn bản gốc có duyệt → giữ toàn bộ tham chiếu activity/quote.<br>2. Hồ sơ có giao dịch xung đột hoặc chỉ trùng tên công ty → chặn gộp tự động.<br>3. Bàn giao sang Sales khi Sales tắt/lỗi → giữ `status = pending`.<br>4. Gửi lại bàn giao cùng `idempotency_key` → không tạo báo giá trùng. | TV1 | G0 (Đã có ERD 9 bảng & API contract) |

---

## 2. Ánh xạ Kiểm thử Bảo mật, Phân quyền & Khả chuyển

| Nhóm kiểm thử | Kịch bản kiểm tra bắt buộc | Kết quả mong đợi | Trạng thái |
| :--- | :--- | :--- | :---: |
| Chưa đăng nhập (Guest) | Truy cập `/modules/crm/leads`, `/opportunities`, `/activities` | Chuyển hướng `/login` (`HTTP 302`) | ✅ Đã pass (Tuần 1) |
| Thiếu quyền `access CRM` | Tài khoản không có quyền gọi trực tiếp URL CRM | Từ chối `HTTP 403 Forbidden` | ✅ Đã pass (Tuần 1) |
| Chống IDOR / Quyền đội | User Team A mở ID hồ sơ / ghi chú `is_private` của Team B | Từ chối `403` / `404` ở tầng server | Kế hoạch Tuần 2–4 |
| Tắt phân hệ runtime | Tắt `CRM` trong `system_modules` rồi mở mọi route CRM | Bị chặn `HTTP 404` | Kế hoạch Tuần 2–4 |
| Khả chuyển đa CSDL | Chạy `migrate` & `migrate:rollback` (không dùng `ENUM`) | Pass MySQL (và kiểm tra tương thích PostgreSQL / SQL Server) | ✅ Pass MySQL (Tuần 1) |

---

## 3. Kế hoạch 60 Ca Kiểm thử Tích hợp AI (`SYS-05` — Gate G3)

### 3.1. `CRM-AI-01` (`CRM-FR-06` / `CRM-MF-06` / `CRM-AC-06` — Tối thiểu 30 ca, TV4 + TV2)
- **Happy path & Calibration (6 ca):** snapshot đầy đủ, trả `P(won)`, `confidence`, `top_factors`, `cutoff_at`.
- **Ca khó bắt buộc & kết hợp ≥ 2 ca khó (8 ca):** cold-start không lịch sử, đổi nguồn chiến dịch, lớp `won` hiếm, cùng khách có nhiều cơ hội (kết hợp ít nhất 2 điều kiện đồng thời).
- **Thiếu dữ liệu & Abstain (4 ca):** thiếu trường chính → trả `abstained` + `missing_fields_warning`, không tự đóng `lost`.
- **Quyền, Stale Snapshot & Đồng thời (6 ca):** không có quyền, thu hồi `access CRM` giữa lúc queued, sửa Lead sau khi chấm (`expired`), 2 người cùng bấm Accept (`409`), retry trùng `idempotency_key`.
- **Lỗi vận hành & Người dùng từ chối (6 ca):** AI service down / timeout / OOM → `failed` nhưng nghiệp vụ CRM gốc vẫn chạy bình thường; người dùng sửa/từ chối lưu lý do.

### 3.2. `CRM-AI-02` (`CRM-FR-07` / `CRM-MF-07` / `CRM-AC-07` — Tối thiểu 30 ca, TV5 + TV1)
- **Happy path Ranking & Preview Merge (6 ca):** trả Top-k nghi trùng, `matched_fields`, `differences`, chỉ xem trước không tự xóa.
- **Ca khó bắt buộc & kết hợp ≥ 2 ca khó (10 ca):** tên tiếng Việt có/không dấu, email dùng chung, đổi SĐT, hai người cùng tên, công ty con (và kết hợp ≥ 2 điều kiện như *tên không dấu + đổi SĐT*, *trùng tên + cùng công ty*).
- **No-match & Abstain (4 ca):** không có bản trùng hoặc bằng chứng mơ hồ → `abstained` / `matches = []`.
- **Quyền phạm vi đọc, Stale & Đồng thời (6 ca):** không trả hồ sơ ngoài phạm vi quyền đọc, đổi hồ sơ → `expired`, 2 người duyệt merge đồng thời (`409`), retry trùng key.
- **Lỗi vận hành & Từ chối (4 ca):** AI service down / timeout → vẫn thao tác tra cứu/merge thủ công bình thường; từ chối đề nghị có lưu lý do.

---

## 4. Kiểm thử Cô lập Mạng & Vận hành Thực (`SYS-04` & `LOCAL-03` — Gate G4)
- [ ] Chạy đủ 7 flows khi mạng Docker chặn Internet (`deny-egress`).
- [ ] Thử trỏ URL model sang endpoint ngoài / IP ngoài / redirect ngoài → bị chặn 100% trước khi gửi dữ liệu.
- [ ] Đo hiệu năng 1 & 5 job đồng thời (`p50`/`p95` queue wait & inference, RAM/CPU) và diễn tập rollback checkpoint.
- [ ] Kiểm tra log/metrics không chứa PII hay secret.
