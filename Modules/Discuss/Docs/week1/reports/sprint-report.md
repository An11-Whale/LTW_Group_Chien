# Sprint report — Discuss Sprint 1 / G0

- **Sprint:** 2026-12-21–2026-12-27.
- **Leader:** Nguyễn Minh Chung.
- **Tổng hợp lúc:** 2026-12-27 — cập nhật sau review của Leader.
- **Nguồn bảng:** [sprint-report.csv](sprint-report.csv).

## Tiến độ theo task

| Task | Owner | Trạng thái | Tiến độ | Evidence |
| --- | --- | --- | ---: | --- |
| DSC-W1-T01 | Nguyễn Minh Chung | Task review hoàn tất; báo cáo giảng viên chờ nộp | 100% | APPROVAL.md G0 review; ERD/MF-05 review; Docker 7/7 services up, `db_mysql` Healthy |
| DSC-W1-T02 | Mai Nguyễn Nam Hải | Task tài liệu hoàn tất; đã merge vào branch tích hợp | 100% | MF01_CHANNELS.md, MF02_MESSAGES.md, AI01_PLAN.md; branch `docs/discuss-mf01-mf02` @ `3d38adf`; merge commit `d43ddb6` |
| DSC-W1-T03 | Phan Đình Phát | Task tài liệu hoàn tất; PR #2 đã merge | 100% | MF03_MF04.md, AI02_PLAN.md; PR #2 merge commit `60bb956` |

Tiến độ tính theo checklist hoàn tất có evidence (4/4 tiêu chí cho mỗi task). 100% ở đây chỉ áp dụng cho deliverable Tuần 1 đã giao; **không** có nghĩa G0 được phê duyệt, tính năng nghiệp vụ đã triển khai, hoặc AI đã có dữ liệu/model.

## Tổng kết tuần

- Hoàn thành: các task phân tích/thiết kế/kế hoạch Tuần 1 theo checklist; rà và ghi các mục G0 chưa xác nhận là `OPEN`; review ERD khái niệm và phạm vi MF-05; xác nhận Docker Compose khởi động được.
- Chưa hoàn thành: nộp báo cáo theo branch/mã lớp được giảng viên chỉ định; xin xác nhận các policy G0 và quyền dữ liệu AI từ người có thẩm quyền.
- Test/Docker đã chạy và kết quả: `docker compose --profile mysql up -d --build`; `docker compose --profile mysql ps` — 7/7 services up, `db_mysql` Healthy; app tại cổng 8080, MySQL tại cổng 3307. Đây là kiểm tra khởi động môi trường, chưa phải test chức năng Discuss.
- Rủi ro/blocker: chưa có quyết định có thẩm quyền về privacy/history/retention/edit-recall/guest/action approval; chưa có xác nhận quyền sử dụng dữ liệu AI-01/02. Phần phụ thuộc các quyết định này chưa được tự chốt.
- Quyết định G0 còn mở: G0-01..07; trạng thái và căn cứ tại [APPROVAL.md](../../APPROVAL.md).
- Kế hoạch tuần 2: bắt đầu các phần triển khai không phụ thuộc policy đang mở; trước khi code phần bị ảnh hưởng, xin xác nhận tương ứng. Tiếp tục kiểm tra quyền/nguồn dữ liệu AI; nếu chưa được duyệt thì giữ blocked, không thu thập/train.
- Commit/PR gửi repo giảng viên, mã lớp–ca: Chưa tạo; cần xác nhận branch/mã lớp–ca nộp bài theo hướng dẫn của giảng viên.
