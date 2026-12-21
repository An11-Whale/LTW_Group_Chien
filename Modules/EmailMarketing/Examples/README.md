# EmailMarketing — Tính năng mẫu có chú thích

Mẫu kỹ thuật, không phải phân hệ đã hoàn thành. **Bắt buộc đọc** [yêu cầu EmailMarketing](../REQUIREMENTS.md), [hướng dẫn custom](../../../CUSTOMIZATION_GUIDE.md), [chuẩn AI](../../../AI_REQUIREMENTS_STANDARD.md) và [hướng dẫn chạy mẫu](../../../STUDENT_EXAMPLES.md).

## Tính năng đang chạy

1. Tạo/list bản nháp: **Lọc audience theo consent và suppression**, truy vết EMK-MF-01 / EMK-MF-03.
2. Sửa bản nháp bằng optimistic revision, lưu snapshot lịch sử chỉ đọc; request trùng dùng idempotency key; xem audit và phát hiện conflict.
3. Đưa kiểm tra đặc thù vào queue `examples`, theo dõi kết quả `passed` / `needs_attention` / `expired` / `failed`.

Mở `/modules/emailmarketing/examples` sau khi đăng nhập bằng tài khoản có `access EmailMarketing`. Chỉ đọc/sửa bản nháp của mình; không dùng Super Admin như cách né phân quyền.

## Đọc code theo thứ tự này

| Bước | File và ý nghĩa | Điều không được làm sai |
| --- | --- | --- |
| 1 | [Routes](../Routes/web.php): route group auth/can; scanner lõi bọc module.active/web. | Không để endpoint ghi dữ liệu nằm ngoài auth/can, không dùng body chọn module. |
| 2 | [Workflow.php](Workflow.php): `rules()` định nghĩa whitelist, `sample()` cho dữ liệu giả, `evaluate()` chứa logic của EMK-MF-01 / EMK-MF-03. | Không coi client gửi đúng schema là có quyền hoặc policy hợp lệ. |
| 3 | [Controller chung](../../../app/Training/Controller.php): HTTP validation, scope theo route, redirect và status response. | Không mass assign `$request->all()`, không serialize model/token nội bộ ra JSON. |
| 4 | [Drafts service](../../../app/Training/Drafts.php): row ACL, transaction, unique key, revision, audit và dispatch sau commit. | Check-before-insert không thay unique index; ghi lại bản cũ không được đè revision mới. |
| 5 | [CheckDraft job](../../../app/Training/CheckDraft.php): kiểm tra lại quyền/nguồn trước và sau tính, token/lease, lỗi và retry. | Queue là at-least-once; không tạo hiệu ứng thanh toán/kho/ghi sổ trong evaluator mẫu. |
| 6 | [Fixtures](fixtures.json): dữ kiện hợp lệ và ca cần kiểm tra; [bộ kiểm tra](../../../tests/Training/verify.php) thử luồng và các ranh giới. | Fixture nhỏ chỉ kiểm tra code, không được tính là dataset đủ train hoặc báo cáo accuracy. |

## Quy tắc riêng và giới hạn

Dữ liệu email .invalid giả lập, tuyệt đối không gửi mail thật. Production phải query consent phía server và kiểm tra lại suppression ngay lúc job gửi, không tin checkbox từ client.

Code đánh giá là validator/rule baseline, **không phải AI model**. `passed` chỉ là kết quả của quy tắc mẫu; không phải người có quyền đã duyệt, không phải model đã đạt AC, không phải chứng từ đã ghi sổ.

### Thử ca khó có chủ đích

- Dùng payload `valid` trong fixtures, lưu nháp rồi kiểm tra nền: không có issue.
- Thay bằng `needs_attention`, lưu thành revision mới rồi kiểm tra: phải có issue, xem comment tại nhánh tương ứng của `evaluate()`.
- Mở cùng record ở hai tab, sửa tab thứ nhất rồi gửi tab cũ: server trả 409, không ghi đè.
- Gửi lại cùng key và cùng nội dung: không tạo record/run/audit trùng; cùng key khác nội dung bị từ chối.
- Sửa sau khi queue: job cũ expired, không ghi kết quả như thuộc bản mới.
- Thu hồi `access EmailMarketing` hoặc tắt module trước khi worker chạy: không công bố kết quả.
- Đổi record ID sang người khác/module khác: không xem/sửa được, kể cả status polling.

## Phần sinh viên phải xây tiếp

Hai task riêng, chưa được implement trong mẫu validator:

- **EMK-AI-01:** Gợi ý khung giờ gửi từ lịch sử tương tác.
- **EMK-AI-02:** Soạn email cá nhân hóa có ràng buộc nguồn và consent.

[ai_contract.json](ai_contract.json) mô tả input/target/model/output và nguồn; đây là hợp đồng thiết kế, không phải registry runtime hoặc cờ chứng nhận huấn luyện. Làm theo RQ-AI trong yêu cầu: train/fine-tune tham số thật, checkpoint, baseline, ablation, holdout và metric. Không gọi API bên thứ ba khi xử lý qua Module AI; model nội bộ phải có allowlist/mạng và bằng chứng offline.

Để mở rộng thành nghiệp vụ thật: chuyển entity/migration/service vào module, query snapshot và ACL từ server, chốt policy chưa có căn cứ, thêm trạng thái/chứng từ/integration/rollback phù hợp. Không đổi tên bảng `training_*` để giả làm phân hệ hoàn chỉnh. Khi thêm migration module phải có provider `loadMigrationsFrom`; mẫu dùng migration lõi riêng cho runtime đào tạo.

**Git:** SV commit ở fork, mở PR có mã FR/MF/RQ, bằng chứng nguồn và test; chỉ Leader tích hợp repo gốc.
