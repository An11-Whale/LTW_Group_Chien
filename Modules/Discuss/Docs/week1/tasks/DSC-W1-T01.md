# DSC-W1-T01 — G0 và tích hợp tuần

- **Sprint:** 1 / 21–27/12/2026.
- **Owner:** Nguyễn Minh Chung (Leader).
- **Branch:** `docs/discuss-mf-week1`.
- **Liên quan:** G0, DSC-MF-05, tích hợp các thiết kế MF-01..04 và xác nhận quyền dữ liệu AI-01/02.
- **Status ban đầu:** Planned — 0%.

## Mục tiêu

Điều phối các quyết định G0 trước implementation; rà phạm vi và tiêu chí MF-05; review ERD/thiết kế của nhóm; xác minh môi trường Docker và tổng hợp báo cáo tuần. Các quyết định chưa được xác nhận phải giữ `OPEN`.

## Công việc

1. Cùng nhóm rà câu hỏi trong [APPROVAL.md](../../APPROVAL.md); ghi quyết định/người xác nhận hoặc để `OPEN`, bao gồm nguồn và quyền dữ liệu AI.
2. Review [ERD](../../discuss_erd.puml) và thiết kế MF-01..05; không tự chốt visibility, roles, retention, endpoint hay schema chưa có căn cứ.
3. Rà luồng MF-05 (search/history/archive) theo DSC-FR/MF/AC/RQ-CORE; xác định điểm còn thiếu mà không tự đặt policy.
4. Nếu Docker khả dụng, chạy hướng dẫn dự án và lưu command/kết quả trong daily/sprint report. Nếu không chạy được, ghi blocker thật.
5. Review PR/tài liệu của hai owner; cập nhật báo cáo Chủ nhật theo evidence đã nhận.

## Deliverables

- G0 decisions và trạng thái quyền dữ liệu AI được cập nhật.
- ERD/MF-05 và các thiết kế MF-01..04 có review/comment hoặc trạng thái cần sửa.
- Kết quả Docker được ghi trung thực; không có bằng chứng thì không đánh dấu `Done`.
- [Sprint report](../reports/sprint-report.md) được cập nhật trước khi gửi tiến độ.

## Tiêu chí hoàn thành

- [x] G0 decisions và quyền dữ liệu AI có người xác nhận hoặc ghi rõ `OPEN`; hiện các quyết định chưa được xác nhận nên vẫn `OPEN`.
- [x] ERD khái niệm và phạm vi MF-05 được review; ghi nhận kết quả ở [APPROVAL.md](../../APPROVAL.md), không trình bày đề xuất như yêu cầu nguồn.
- [x] Docker có kết quả thực tế: 7/7 services lên, `db_mysql` Healthy; ghi lệnh/kết quả ở [sprint report](../reports/sprint-report.md).
- [x] Sprint report phản ánh trạng thái PR/evidence và phần còn lại; các URL PR chưa được cung cấp được ghi rõ.

Tiến độ checklist task Tuần 1: 4/4 mục có evidence = 100%. Việc nộp báo cáo lên đúng branch/mã lớp theo hướng dẫn giảng viên được theo dõi riêng. Điều này không có nghĩa các policy G0 đã được duyệt hoặc các tính năng nghiệp vụ đã triển khai.
