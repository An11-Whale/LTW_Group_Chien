# Discuss — Sprint 1 / Tuần 1 (G0)

- **Thời gian:** 2026-12-21 đến 2026-12-27.
- **Repo làm việc:** `https://github.com/chung1602/Lap-trinh-web-1287.git`.
- **Mục tiêu sprint:** chốt phạm vi/quyết định G0 và review thiết kế `DSC-MF-01/02`; chưa triển khai các luồng còn lại.
- **Nguồn task:** [week1-plan.csv](week1-plan.csv).
- **Thiết kế nền:** [G0 decisions](../../APPROVAL.md), [MF-01](../MF01_CHANNELS.md), [MF-02](../MF02_MESSAGES.md), [ERD](../../discuss_erd.puml).

## Task và tiêu chí Done

| Task | Owner | Task detail | Checklist để tính tiến độ |
| --- | --- | --- | --- |
| DSC-W1-T01 | Nguyễn Minh Chung (Leader) | [G0 và tích hợp](../tasks/DSC-W1-T01.md) | [ ] G0 decisions được nhóm xác nhận hoặc ghi rõ OPEN; [ ] ERD được review; [ ] Docker chạy và có bằng chứng; [ ] weekly report/commit được tổng hợp |
| DSC-W1-T02 | Nguyễn Mai Nam Hải | [Thiết kế DSC-MF-01](../tasks/DSC-W1-T02.md) | [ ] Channel/Member schema và API được review; [ ] ACL và policy còn mở được ghi rõ; [ ] test MF-01 được review; [ ] PR được mở và Leader review |
| DSC-W1-T03 | Phan Đình Phát | [Thiết kế DSC-MF-02](../tasks/DSC-W1-T03.md) | [ ] Message/Reply schema và API được review; [ ] idempotency/version được chốt; [ ] test MF-02 được review; [ ] PR được mở và Leader review |

Mỗi checklist item có trọng số bằng nhau trong task của owner. Tiến độ task = số item hoàn tất có bằng chứng / tổng số item. Ví dụ 2/4 item được review là 50%. Không tính bản nháp chưa được owner nhận/review là phần việc đã hoàn thành của owner.

## Definition of Done cho sprint

- Các quyết định chưa được duyệt vẫn `OPEN`, không tự coi là policy.
- Mỗi task có branch/PR và tài liệu/test evidence review được.
- Docker chỉ được ghi `Done` khi chạy được và lưu lệnh/kết quả.
- Tối Chủ nhật, Leader cập nhật [sprint report](../reports/sprint-report.md) và commit theo đúng mã lớp–ca được cấp.
- Không tính tính năng MF-03..07 hoặc AI là hoàn thành trong sprint này.

## Trạng thái ban đầu

Tất cả task bắt đầu `Planned / 0%`. Các tài liệu hiện có là bản nháp hỗ trợ nhóm; owner cập nhật checklist sau khi thực sự review, chỉnh sửa và gửi PR.
