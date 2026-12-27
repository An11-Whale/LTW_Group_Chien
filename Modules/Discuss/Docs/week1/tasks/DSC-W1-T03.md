# DSC-W1-T03 — Thiết kế DSC-MF-03/04 và kế hoạch DSC-AI-02

- **Sprint:** 1 / 21–27/12/2026.
- **Owner:** Phan Đình Phát.
- **Branch:** `docs/discuss-mf03-mf04`.
- **Liên quan:** DSC-FR/MF/AC/RQ-CORE-03/04 và DSC-AI-02.
- **Status ban đầu:** Planned — 0%.

## Mục tiêu

Chuẩn bị phân tích và thiết kế có truy vết cho MF-03/04; đồng thời lập kế hoạch nguồn/quyền/manifest/nhãn cho AI-02. Tuần này chưa triển khai nghiệp vụ, chưa tuyên bố đã có dữ liệu hoặc model được huấn luyện.

## Công việc

1. Rà [MF-03/04](../MF03_MF04.md) theo nguồn requirement/AC/RQ-CORE.
2. Chuẩn bị thiết kế màn hình/API/dữ liệu theo mục 10; mỗi phần phải truy vết. Quyền file, recipient, route, payload, response, HTTP code và schema không có trong nguồn phải ghi là câu hỏi/đề xuất/TBD.
3. Lập kế hoạch AI-02 theo requirement: nguồn dữ liệu dự kiến, quyền/điều kiện sử dụng, manifest, tiêu chí review action instance, split chống leakage, baseline và kế hoạch đánh giá. Chỉ thu thập/đưa dữ liệu vào pipeline sau khi quyền được xác nhận.
4. Rà các policy chưa chốt theo [APPROVAL.md](../../APPROVAL.md); giữ test criteria trong tài liệu MF, không tạo testcase task riêng.
5. Mở PR, gắn mã DSC-FR/MF/RQ/AC và cập nhật evidence/status trong sprint report.

## Deliverables

- Phân tích MF-03/04 được owner rà soát và truy vết.
- Thiết kế của nhóm được phân biệt khỏi yêu cầu nguồn; chỗ chưa đặc tả được ghi rõ.
- AI-02 có kế hoạch nguồn/quyền/manifest/nhãn/evaluation, không giả định đã đủ dữ liệu.
- PR có thể review và có liên kết evidence.

## Tiêu chí hoàn thành

- [x] MF-03/04 được đối chiếu với DSC-FR/MF/AC/RQ-CORE tương ứng.
- [x] Bản thiết kế nhóm có truy vết; nội dung chưa đặc tả được ghi `TBD`/đề xuất.
- [x] AI-02 có kế hoạch nguồn, quyền, manifest, nhãn, split và đánh giá; trạng thái quyền được ghi trung thực.
- [x] PR được mở và Leader review; PR #2 đã merge tại commit `60bb956`.

Tiến độ task Tuần 1: 4/4 tiêu chí có evidence = 100%. Đây chỉ là deliverable phân tích/thiết kế/kế hoạch; quyền dữ liệu AI-02 còn `OPEN`, nên chưa có dữ liệu hoặc model được huấn luyện. Không tạo testcase task riêng.
