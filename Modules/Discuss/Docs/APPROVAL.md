# Discuss — G0 và điểm cần xác nhận

**Trạng thái:** Bản tổng hợp yêu cầu; các câu trả lời chưa được chủ nghiệp vụ xác nhận đều là `OPEN`. Không điền giả định thay cho quyết định.

**Nguồn chuẩn:** [REQUIREMENTS.md](../REQUIREMENTS.md), nhất là mục 6, 9, 10, 12 và 13.

## Các điểm G0 cần xác nhận và nhóm tracking

| ID | Điểm cần xác nhận | Căn cứ trong yêu cầu | Trạng thái / người xác nhận |
| --- | --- | --- | --- |
| G0-01 | Privacy của kênh và quyền truy cập chi tiết | Mục 5, DSC-MF-01, DSC-RQ-CORE-01; mục 11 yêu cầu xác nhận privacy | OPEN |
| G0-02 | Chính sách lịch sử khi thêm/rời kênh và retention | Mục 9; mục 11 yêu cầu xác nhận retention | OPEN |
| G0-03 | Quyền sửa/thu hồi tin và thời hạn lưu | Mục 5, DSC-RQ-CORE-02; mục 9 và 11 | OPEN |
| G0-04 | External guest | Mục 11, các điểm cần xác nhận G0 | OPEN |
| G0-05 | Chuyển action draft thành task và người xác nhận | Mục 11, DSC-RQ-CORE-04, DSC-AI-02-RQ-08 | OPEN |
| G0-06 | Chi tiết phân quyền, biểu mẫu và policy chưa được đặc tả | Mục 9: cần chủ nghiệp vụ phê duyệt trước triển khai/nghiệm thu | OPEN |
| G0-07 (theo dõi nhóm) | Nguồn dữ liệu, quyền sử dụng và phạm vi lưu/đưa dữ liệu vào pipeline AI-01/02 | DSC-AI-01/02-RQ-01/03/09; mục 9–11. Nhóm gom các yêu cầu này thành một dòng theo dõi, không phải mã G0 nguyên văn trong đặc tả. | OPEN |

G0-01..06 tổng hợp các điểm cần xác nhận được nêu trong đặc tả; G0-07 là dòng tracking do nhóm thêm để theo dõi điều kiện nguồn/quyền AI. Không thêm giá trị privacy, role, thời hạn, route hay mã lỗi vào cột quyết định nếu chưa có xác nhận.

## Phạm vi báo cáo Tuần 1 (21–27/12/2026)

- Rà yêu cầu và truy vết DSC-MF-01..05 tới FR, AC và RQ-CORE; rà kế hoạch dữ liệu/quyền AI-01/02.
- Chuẩn bị bản nháp ERD, thiết kế màn hình/API/dữ liệu theo mục 10; mọi chi tiết do nhóm đề xuất phải ghi rõ là đề xuất và có căn cứ.
- Lập tiêu chí kiểm tra từ AC/RQ; không tự thêm policy nghiệp vụ.
- Ghi trạng thái Docker chỉ khi có kết quả chạy thực tế.

## Cổng review

- [x] G0-01..07 được xác nhận hoặc vẫn được ghi rõ `OPEN`. Hiện chưa có bằng chứng xác nhận policy; các mục vẫn `OPEN`, vì vậy G0 chưa được thông qua để triển khai phần phụ thuộc.
- [x] Mỗi phần thiết kế được truy vết tới yêu cầu; điểm đặc tả không nêu được đánh dấu `TBD` hoặc “đề xuất của nhóm”.
- [x] ERD/API không trình bày tên cột, route, payload, response hay mã HTTP do người viết tự suy ra như yêu cầu của thầy. ERD là khái niệm; route/schema trong MF là đề xuất của nhóm.
- [x] Mỗi AC liên quan có tiêu chí kiểm tra và bằng chứng dự kiến trong tài liệu MF/AI đã review.
- [x] Báo cáo tuần ghi đúng PR, người phụ trách, phần hoàn thành và phần còn lại; URL PR chưa có thì ghi rõ chưa lưu.

### Kết quả rà soát Leader — 27/12/2026

- **G0:** G0-01..07 đã được rà và ghi trạng thái. Privacy, lịch sử/retention, sửa/thu hồi, guest, người duyệt action, policy chi tiết và quyền dữ liệu AI đều chưa có xác nhận được cung cấp; giữ `OPEN`. Đây là hoàn tất việc rà soát/tài liệu, **không đồng nghĩa G0 đã được duyệt**.
- **ERD:** review bản khái niệm DSC-MF-01..05; đã ghi rõ truy vết MF-05/RQ-CORE-05 về phạm vi tìm kiếm, quyền hiện tại và trạng thái lưu trữ. Không chốt schema vật lý.
- **MF-05:** DSC-AC-05 yêu cầu kênh lưu trữ không nhận tin mới trừ khi được mở lại theo quyền. RQ-CORE-05 còn yêu cầu search theo quyền thành viên, cutoff/provenance cho summary, và không làm mất retention/history khi archive. Search ngoài quyền phải trả rỗng; nội dung đã xóa/thu hồi không được trích summary. Cách triển khai cụ thể vẫn thuộc thiết kế sau G0.
- **Docker:** Compose đã chạy 7/7 service; `db_mysql` Healthy; app cổng 8080, MySQL cổng 3307. Đây là kiểm tra môi trường, không phải kiểm thử chức năng Discuss.

## Báo cáo tiến độ tối Chủ nhật

| Người | Đầu việc | Evidence (PR/file/kết quả) | Cơ sở tiến độ |
| --- | --- | --- | --- |
| Nguyễn Minh Chung (Leader) | G0 review, ERD/MF-05, Docker, tổng hợp | APPROVAL.md; discuss_erd.puml; DSC-W1-T01; Docker Compose 7/7 | Checklist task 4/4; báo cáo giảng viên còn chờ nộp; G0 business decisions vẫn OPEN |
| Mai Nguyễn Nam Hải | DSC-MF-01/02, AI-01 planning | MF01_CHANNELS.md; MF02_MESSAGES.md; AI01_PLAN.md; branch `docs/discuss-mf01-mf02` @ `3d38adf`; merged vào `docs/discuss-mf-week1` tại `d43ddb6` | Checklist task 4/4; quyền dữ liệu AI-01 vẫn OPEN |
| Phan Đình Phát | DSC-MF-03/04, AI-02 planning | MF03_MF04.md; AI02_PLAN.md; PR #2 merge commit `60bb956` | Checklist task 4/4; quyền dữ liệu AI-02 vẫn OPEN |

Tiến độ được ghi theo checklist và evidence trong [sprint report](week1/reports/sprint-report.md). Không coi dữ liệu/model AI hoặc các policy G0 đang `OPEN` là đã hoàn thành.
