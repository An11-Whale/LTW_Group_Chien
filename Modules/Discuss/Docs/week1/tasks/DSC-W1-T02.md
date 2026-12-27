# DSC-W1-T02 — Thiết kế DSC-MF-01

- **Sprint:** 1 / 21–27/12/2026.
- **Owner:** Nguyễn Mai Nam Hải.
- **Branch:** `docs/discuss-mf01`.
- **Liên quan:** DSC-FR-01, DSC-MF-01, DSC-AC-01, DSC-RQ-CORE-01.
- **Status ban đầu:** Planned — 0%.

## Mục tiêu

Hoàn thiện đề xuất thiết kế kênh và thành viên để nhóm review trước khi bắt đầu code.

## Công việc

1. Review và chỉnh [MF01_CHANNELS.md](../MF01_CHANNELS.md): Channel/Member, API, validation và server-side ACL.
2. Đối chiếu quyền tạo kênh, visibility, mời/gỡ thành viên với G0; policy chưa duyệt phải để `OPEN`.
3. Review ERD, unique/invariant và các AC/test criteria đã có trong MF01; không tạo bản testcase task trùng lặp.
4. Push branch và mở PR vào repo nhóm; cập nhật evidence/status trong sprint report.

## Deliverables

- MF01 contract được owner hoàn thiện và có thể review.
- Các điểm policy chưa chốt được ghi rõ, không tự đặt hành vi.
- PR có mã DSC-FR/MF/RQ/AC và liên kết evidence.

## Tiêu chí hoàn thành

- [ ] Channel/Member data model và API được owner review.
- [ ] ACL và policy còn mở được ghi rõ.
- [ ] DSC-AC-01 và test criteria trong MF01 được đối chiếu.
- [ ] PR được mở và Leader review.

Tiến độ lấy số checklist hoàn tất có bằng chứng chia cho 4; mỗi mục bằng 25%. Chi tiết test criteria giữ trong MF01, không tạo testcase task riêng.
