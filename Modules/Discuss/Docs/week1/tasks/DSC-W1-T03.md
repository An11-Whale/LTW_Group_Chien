# DSC-W1-T03 — Thiết kế DSC-MF-02

- **Sprint:** 1 / 21–27/12/2026.
- **Owner:** Phan Đình Phát.
- **Branch:** `docs/discuss-mf02`.
- **Liên quan:** DSC-FR-02, DSC-MF-02, DSC-AC-02, DSC-RQ-CORE-02.
- **Status ban đầu:** Planned — 0%.

## Mục tiêu

Hoàn thiện đề xuất thiết kế gửi tin và reply an toàn khi retry hoặc có cập nhật đồng thời.

## Công việc

1. Review và chỉnh [MF02_MESSAGES.md](../MF02_MESSAGES.md): Message/Reply, payload, response và server-side ACL.
2. Chốt đề xuất idempotency key + request signature, reply cùng channel và optimistic version; policy edit/retract chưa duyệt phải để `OPEN`.
3. Đối chiếu DSC-AC-02 và test criteria đã có trong MF02; không tạo bản testcase task trùng lặp.
4. Push branch và mở PR vào repo nhóm; cập nhật evidence/status trong sprint report.

## Deliverables

- MF02 contract được owner hoàn thiện và có thể review.
- Các invariant và policy còn mở được ghi rõ.
- PR có mã DSC-FR/MF/RQ/AC và liên kết evidence.

## Tiêu chí hoàn thành

- [ ] Message/Reply data model và API được owner review.
- [ ] Idempotency, same-channel reply và version conflict được mô tả.
- [ ] DSC-AC-02 và test criteria trong MF02 được đối chiếu.
- [ ] PR được mở và Leader review.

Tiến độ lấy số checklist hoàn tất có bằng chứng chia cho 4; mỗi mục bằng 25%. Chi tiết test criteria giữ trong MF02, không tạo testcase task riêng.
