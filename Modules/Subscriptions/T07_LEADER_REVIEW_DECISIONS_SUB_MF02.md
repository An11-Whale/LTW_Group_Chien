# T07 — Decision Review Brief
## SUB-MF-02 | Các phương án cần Leader/Backend xem xét

- **Người đề xuất:** Member Database — Ngân
- **Trạng thái:** Proposed — Pending Leader/Backend review.
- **Tài liệu kỹ thuật đi kèm:** `T07_ERD_DATABASE_SPEC_SUB_MF02.md`.
- **Mục đích:** Xin review các lựa chọn ảnh hưởng đến cấu trúc dữ liệu; không phải biên bản quyết định đã duyệt.

## Các quyết định đề xuất

| # | Chủ đề | Phương án đề xuất | Căn cứ/lý do | Cần Leader/Backend xác nhận |
|---:|---|---|---|---|
| 1 | Tên bảng hồ sơ | Dùng `sub_subscriptions` làm tên vật lý; “contract” là thuật ngữ nghiệp vụ/API. | `CUSTOMIZATION.md` trên main đã định hướng `sub_subscriptions`; PDF nhóm p.13 yêu cầu prefix `sub_`, T07 p.16 gọi đối tượng nghiệp vụ là contracts. | Xác nhận tên vật lý và cách gọi thống nhất giữa DB/API/tài liệu. |
| 2 | Snapshot điều khoản | 1:1; `UNIQUE(subscription_id)`; không dùng `snapshot_no` trong MF-02. | T05 đặc tả một snapshot điều khoản ban đầu với `contract_id` UNIQUE; dùng `subscription_id` để khớp tên bảng vật lý. | Xác nhận MF-04 có cần mô hình lịch sử snapshot riêng hay không; không tự đổi MF-02 thành 1:N. |
| 3 | Confirmation/evidence | Dùng `sub_contract_confirmations` riêng; lưu sự kiện, chủ thể, thời điểm, phương thức và tham chiếu nguồn/bằng chứng; không lưu file/chữ ký thô tại đây. | PDF nhóm p.16 liệt kê bảng confirmation; PDF tổng hợp p.30–31 yêu cầu ghi nhận xác nhận/ký và kiểm tra điều kiện kích hoạt. | Chốt loại confirmation, actor mapping, `evidence_source`/`evidence_reference` và module sở hữu chứng từ. Xác nhận riêng bằng chứng thu đầu/ủy quyền có được ghi bằng cùng mô hình hay cần nguồn tham chiếu khác; không đồng nhất chữ ký với ủy quyền thanh toán. |
| 4 | Audit | Tái sử dụng `sub_audits`; không tạo bảng audit hợp đồng riêng. | PDF nhóm p.13 đã quy định `sub_audits`; migration MF-01 có bảng này với `entity_type`/`entity_id` là liên kết polymorphic logic. | Backend thống nhất `entity_type`, action và actor mapping. |
| 5 | Customer reference | Lưu `customer_id` như external reference; chưa tạo FK tới CRM/Sales hoặc `users`. | T02 chưa xác nhận đủ PK/schema contract CRM/Sales; không suy diễn `customer_id = users.id`. | CRM/Sales xác nhận kiểu ID và nguồn kiểm tra trạng thái verified. |
| 6 | Idempotency | Bảng riêng `sub_idempotency_keys`, UNIQUE `(operation, scope_type, scope_key, idempotency_key)` và `request_hash`. | SUB-RQ-CORE-02 yêu cầu activation idempotent; hướng dẫn kỹ thuật p.96 yêu cầu unique key và xử lý race. | T10/Backend chốt caller scope, key length, hash, replay/mismatch response và retention. |
| 7 | Lịch kỳ thu | Chỉ thể hiện quan hệ `sub_billing_periods` và unique `(subscription_id, billing_period_key)` ở mức tối thiểu; không đặc tả invoice/payment trong T07. | MF-02 có hậu điều kiện tạo lịch thu; `CUSTOMIZATION.md` định hướng bảng/key; MF-03 xử lý hóa đơn và thu theo kỳ. | MF-03 xác nhận key có phân biệt loại thu chưa, cùng boundary, amount/currency và trạng thái kỳ. |
| 8 | Thời hạn hợp đồng | Đề xuất `end_date NOT NULL` theo dữ liệu start/end của SUB-MF-02 và SUB-RQ-CORE-02. | Tài liệu tổng hợp p.28–29 mô tả hợp đồng có ngày bắt đầu/kết thúc; RQ-CORE-02 yêu cầu start/end. | Chủ nghiệp vụ xác nhận có ngoại lệ hợp đồng không thời hạn hay không; chỉ khi có mới chuyển nullable. |
| 9 | Field snapshot mở rộng | Chỉ giữ field cốt lõi theo T05; chưa đưa `plan_code`, `plan_name`, `version_no`, `renewal_policy`, `pause_policy` vào core. | T02_REUSE_NOTES có nhắc chụp policy; T05_REVIEW đánh dấu `renewal_policy`/`pause_policy` chờ xác nhận và metadata còn lại là đề xuất. | Leader/Backend xác nhận field nào thực sự là điều khoản phải bảo toàn/hiển thị; nếu lấy policy thì copy đúng kiểu nguồn (`text`, nullable). |
| 10 | FK delete policy và index phụ | Không cascade xóa dữ liệu hợp đồng/lịch sử đã phát sinh; chỉ thêm index phụ khi có query/workload. | Yêu cầu bảo toàn snapshot/evidence; tiêu chuẩn Multi-DBMS và giới hạn tên FK/index dưới 64 ký tự. | Leader/Backend/T13 chốt hành vi tương thích ba DBMS và index theo truy vấn thật. |

**Cách đọc trạng thái:** hiện trạng MF-01 được ghi tại mục 2.2 của file T07; các bảng/constraint MF-02 trong mục 3–4 của file đó là phương án đề xuất, chưa phải migration. Riêng `sub_billing_periods`, `CUSTOMIZATION.md` định hướng tên bảng và business key nhưng T07 không khẳng định bảng đã được migrate.

## Nội dung gửi Leader

> Em đã đối chiếu T07 với phân công và chuẩn kỹ thuật trong PDF nhóm, nghiệp vụ SUB-MF-02/MF-03 trong tài liệu tổng hợp, cùng naming/schema MF-01 trên main. Em đề xuất dùng `sub_subscriptions` làm bảng hồ sơ, snapshot điều khoản ban đầu 1:1 theo T05, tách confirmation khỏi audit, tái sử dụng `sub_audits`, và chỉ thể hiện `sub_billing_periods` ở mức quan hệ/unique key để không lấn sang MF-03. Các điểm phụ thuộc CRM, Backend và policy nghiệp vụ được tách thành câu hỏi review. Nhờ Leader/BE phản hồi các quyết định trong brief trước khi khóa thiết kế và chuyển sang T13.

**Lưu ý trạng thái:** Đây là đề xuất của Member Database, không phải biên bản Leader phê duyệt. Chưa có migration, thay đổi code hoặc thao tác Git nào được thực hiện khi soạn bản review này.
