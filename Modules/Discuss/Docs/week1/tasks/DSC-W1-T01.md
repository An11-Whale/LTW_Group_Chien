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

- [ ] G0 decisions và quyền dữ liệu AI có người xác nhận hoặc ghi rõ `OPEN`.
- [ ] ERD và phạm vi MF-05 được review; không trình bày đề xuất như yêu cầu nguồn.
- [ ] Docker có kết quả tái hiện được hoặc blocker được ghi rõ.
- [ ] Sprint report phản ánh đúng PR, evidence và việc còn lại.

Tiến độ lấy số checklist hoàn tất có bằng chứng chia cho 4; mỗi mục bằng 25%. Không tính việc điều phối chưa có record/evidence.
