# Discuss — Sprint 1 / Tuần 1 (G0)

- **Thời gian:** 2026-12-21 đến 2026-12-27.
- **Repo làm việc:** `https://github.com/chung1602/Lap-trinh-web-1287.git`.
- **Mục tiêu sprint:** rà G0, chuẩn bị thiết kế có truy vết cho `DSC-MF-01..05`, và lập kế hoạch nguồn/quyền dữ liệu cho `DSC-AI-01/02`; chưa triển khai nghiệp vụ hoặc tuyên bố model hoàn tất.
- **Nguồn task:** [week1-plan.csv](week1-plan.csv).
- **Thiết kế nền:** [G0 decisions](../../APPROVAL.md), [MF-01](../MF01_CHANNELS.md), [MF-02](../MF02_MESSAGES.md), [MF-03/04](../MF03_MF04.md), [ERD](../../discuss_erd.puml).
- **Phân công 5 tuần:** [roadmap](../../roadmap-5-weeks.md).

## Task và tiêu chí Done

| Task | Owner | Task detail | Checklist để tính tiến độ |
| --- | --- | --- | --- |
| DSC-W1-T01 | Nguyễn Minh Chung (Leader) | [G0, DSC-MF-05 và tích hợp](../tasks/DSC-W1-T01.md) | [ ] G0 decisions/quyền dữ liệu AI được xác nhận hoặc ghi OPEN; [ ] ERD và MF-05 được review; [ ] Docker chạy và có bằng chứng hoặc blocker; [ ] weekly report/commit được tổng hợp |
| DSC-W1-T02 | Mai Nguyễn Nam Hải | [Thiết kế DSC-MF-01/02 và kế hoạch AI-01](../tasks/DSC-W1-T02.md) | [ ] Thiết kế MF-01/02 có truy vết DSC-FR/MF/RQ; [ ] điểm chưa đặc tả ghi TBD/đề xuất; [ ] kế hoạch nguồn/manifest/nhãn AI-01 và gate được ghi; [ ] PR được mở và Leader review |
| DSC-W1-T03 | Phan Đình Phát | [Thiết kế DSC-MF-03/04 và kế hoạch AI-02](../tasks/DSC-W1-T03.md) | [ ] Thiết kế MF-03/04 có truy vết DSC-FR/MF/RQ; [ ] điểm chưa đặc tả ghi TBD/đề xuất; [ ] kế hoạch nguồn/manifest/nhãn AI-02 và gate được ghi; [ ] PR được mở và Leader review |

Mỗi checklist item có trọng số bằng nhau trong task của owner. Tiến độ task = số item hoàn tất có bằng chứng / tổng số item. Ví dụ 2/4 item được review là 50%. Không tính bản nháp chưa được owner nhận/review là phần việc đã hoàn thành của owner.

## Definition of Done cho sprint

- Các quyết định chưa được duyệt vẫn `OPEN`, không tự coi là policy.
- Mỗi task có branch/PR và tài liệu/test evidence review được.
- Docker chỉ được ghi `Done` khi chạy được và lưu lệnh/kết quả.
- Tối Chủ nhật, Leader cập nhật [sprint report](../reports/sprint-report.md) và commit theo đúng mã lớp–ca được cấp.
- Tuần này chỉ phân tích/thiết kế MF-01..05 và chuẩn bị kế hoạch AI-01/02; không tính implementation hay huấn luyện model là hoàn thành.

## Trạng thái ban đầu

Tất cả task bắt đầu `Planned / 0%`. Các tài liệu hiện có là bản nháp hỗ trợ nhóm; owner cập nhật checklist sau khi thực sự review, chỉnh sửa và gửi PR.
