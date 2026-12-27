# DSC-W1-T02 — Thiết kế DSC-MF-01/02 và kế hoạch DSC-AI-01

- **Sprint:** 1 / 21–27/12/2026.
- **Owner:** Mai Nguyễn Nam Hải.
- **Branch:** `docs/discuss-mf01-mf02`.
- **Liên quan:** DSC-FR/MF/AC/RQ-CORE-01/02 và DSC-AI-01.
- **Status ban đầu:** Planned — 0%.

## Mục tiêu

Chuẩn bị phân tích và thiết kế có truy vết cho MF-01/02; đồng thời lập kế hoạch nguồn/quyền/manifest/nhãn cho AI-01. Tuần này chưa triển khai nghiệp vụ, chưa tuyên bố đã có dữ liệu hoặc model được huấn luyện.

## Công việc

1. Rà [MF-01](../MF01_CHANNELS.md) và [MF-02](../MF02_MESSAGES.md) theo nguồn requirement/AC/RQ-CORE.
2. Chuẩn bị thiết kế màn hình/API/dữ liệu theo mục 10; mỗi phần phải truy vết. Route, payload, response, HTTP code, role, privacy hay schema không có trong nguồn phải ghi là câu hỏi/đề xuất/TBD.
3. Lập kế hoạch AI-01 theo requirement: nguồn dữ liệu dự kiến, quyền/điều kiện sử dụng, manifest, tiêu chí review cặp, split chống leakage, baseline và kế hoạch đánh giá. Chỉ thu thập/đưa dữ liệu vào pipeline sau khi quyền được xác nhận.
4. Rà các policy chưa chốt theo [APPROVAL.md](../../APPROVAL.md); giữ test criteria trong tài liệu MF, không tạo testcase task riêng.
5. Mở PR, gắn mã DSC-FR/MF/RQ/AC và cập nhật evidence/status trong sprint report.

## Deliverables

- Phân tích MF-01/02 được owner rà soát và truy vết.
- Thiết kế của nhóm được phân biệt khỏi yêu cầu nguồn; chỗ chưa đặc tả được ghi rõ.
- AI-01 có kế hoạch nguồn/quyền/manifest/nhãn/evaluation, không giả định đã đủ dữ liệu.
- PR có thể review và có liên kết evidence.

## Tiêu chí hoàn thành

- [x] MF-01/02 được đối chiếu với DSC-FR/MF/AC/RQ-CORE tương ứng.
- [x] Bản thiết kế nhóm có truy vết; nội dung chưa đặc tả được ghi `TBD`/đề xuất.
- [x] AI-01 có kế hoạch nguồn, quyền, manifest, nhãn, split và đánh giá; trạng thái quyền được ghi trung thực.
- [x] PR được mở, Leader review và thay đổi đã tích hợp tại merge commit `d43ddb6`.

Tiến độ task Tuần 1: 4/4 tiêu chí có evidence = 100%. Đây chỉ là deliverable phân tích/thiết kế/kế hoạch; quyền dữ liệu AI-01 còn `OPEN`, nên chưa có dữ liệu hoặc model được huấn luyện. Không tạo testcase task riêng.
