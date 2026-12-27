# DSC-AI-01 — Kế hoạch dữ liệu và đánh giá: tóm tắt luồng thảo luận có trích dẫn

**Phụ trách:** Mai Nguyễn Nam Hải. **Trạng thái:** đề xuất chờ Leader review. **Chưa** thu thập dữ liệu, chưa train, chưa có kết quả đo.
**Truy vết:** DSC-FR-06, DSC-MF-06, DSC-AC-06, DSC-AI-01-RQ-01..10; [chuẩn AI](../../../../AI_REQUIREMENTS_STANDARD.md) DATA-01..04, EXP-01..04, SYS-01..05, LOCAL-01..03.

## 1. Bài toán (RQ-01, RQ-04)

- **Đơn vị mẫu:** một luồng thảo luận tại một `cutoff`.
- **Input:** `message_id`, mã người nói đã ẩn danh, thời điểm, `reply_to_id`, nội dung; tệp chỉ khi được phép dùng.
- **Output:** các ý tóm tắt, mỗi ý kèm `message_ids`; phần chưa thống nhất; `cutoff`; `input_snapshot`; `model_version`; phiên bản nguồn/schema; mức không chắc chắn; hoặc `abstained` kèm lý do.

```json
{"sample_id":"", "thread_id":"", "cutoff":"", "messages":[{"id":"m1","speaker":"U1","time":"","reply_to":null,"text":""}],
 "target":{"bullets":[{"type":"decision|opinion|open_issue","text":"","message_ids":["m1"]}], "answerable":true, "missing_reason":null},
 "tags":["negation","revised_decision"], "annotator":"", "reviewer":""}
```

## 2. Nguồn và quyền (DATA-01)

| Ưu tiên | Nguồn dự kiến | Quyền/điều kiện | Trạng thái |
| --- | --- | --- | --- |
| 1 | Luồng thảo luận thật của nhóm/lớp bằng tiếng Việt, người tham gia đồng ý bằng văn bản, đã ẩn danh | Phiếu đồng ý nêu mục đích, thời hạn lưu, quyền rút | `OPEN` (G0-07), chưa xin |
| 2 | [AMI Corpus](https://groups.inf.ed.ac.uk/ami/corpus/overview.shtml): họp tiếng Anh, có tóm tắt trừu tượng liên kết câu nguồn | CC BY, phải ghi công | Giấy phép đã tra trên trang gốc. Khác ngôn ngữ và là họp nói, cần mapping sang luồng chat |
| Không dùng | [SAMSum](https://arxiv.org/pdf/1911.12237) | CC BY-NC-ND 4.0, cấm phái sinh nên không phù hợp để gán thêm nhãn trích dẫn/dịch | Loại |

- Rủi ro lớn nhất: chưa có nguồn nào đã xác nhận đạt đủ số mẫu tiếng Việt. Nếu tại G1 không đủ thì ghi **blocked**, không sinh dữ liệu để lấp số.
- Dữ liệu tổng hợp (nếu có) chỉ vào train/stress test, không vào test.
- Dữ liệu thật và bảng ánh xạ ẩn danh lưu ngoài Git; không gửi ra dịch vụ ngoài để gán nhãn, dịch hay train.

## 3. Manifest

`dataset_id, version, source, owner, license_or_consent, collected_at, time_range, language, unit, schema_version, sha256, n_raw, n_clean, n_excluded (kèm lý do), label_distribution, tag_distribution, split_ids_sha256, access_list, retention_until`

## 4. Gán nhãn và review (DATA-02, RQ-03)

1. Đọc cả luồng đến `cutoff`, không dùng tin sau đó.
2. Mỗi ý là một khẳng định kiểm chứng được và có ít nhất một `message_id`; không có nguồn thì không ghi.
3. Quyết định bị sửa: lấy quyết định mới nhất trước `cutoff`, dẫn tin sửa.
4. Nói đùa không tính là quyết định; phủ định phải giữ nguyên nghĩa; câu hỏi chưa được trả lời là `open_issue`.
5. Tin đã xóa/thu hồi bị loại khỏi input và không được trích.
6. Thiếu hoặc mâu thuẫn nguồn: `answerable=false` hoặc cảnh báo, nêu lý do.
7. Người gán khác người review. **Ít nhất 20% mẫu test** được hai người gán độc lập; báo agreement và cách xử lý bất đồng. Cần tối thiểu 2 người nên Hải cần thành viên khác hỗ trợ.

## 5. Quy mô và chia tập (RQ-03, DATA-03, DATA-04)

- Sàn: 500 cặp đã review, ≥100 input test độc lập, ≥20% test thiếu/mâu thuẫn nguồn.
- 500 mẫu chia 70/15/15 chỉ có 75 mẫu test, **không đạt sàn 100**. Đề xuất thu khoảng **700 cặp → 490 train / 105 validation / 105 test**: ≥21 mẫu test thiếu/mâu thuẫn, ≥21 mẫu test gán hai người. Phương án dự phòng 500 mẫu (340/60/100) phải ghi vào protocol và được duyệt trước train.
- Nhóm theo luồng/cuộc họp gốc: mọi biến thể, bản dịch của một nguồn ở cùng tập. Chia trước augmentation.
- Test khóa checksum, chỉ mở sau khi khóa cấu hình.

**Sáu nhóm ca khó (RQ-05):** nói đùa; phủ định; sửa quyết định sau đó; tin đã xóa; trộn nhiều chủ đề; thành viên mất quyền. Mỗi nhóm có mẫu và kết quả mong đợi; có ca kết hợp ít nhất hai nhóm.

## 6. Model, baseline, ablation (RQ-02, RQ-06)

- **Đề xuất chính:** fine-tune [`VietAI/vit5-base`](https://huggingface.co/VietAI/vit5-base/tree/main) (MIT), input gắn `message_id` và người nói, chunk theo ranh giới tin/reply rồi gộp.
- **Phương án thay thế:** LoRA trên [Qwen2.5-1.5B-Instruct](https://www.huggingface.co/Qwen/Qwen2.5-1.5B-Instruct/blob/main/README.md?code=true) (Apache-2.0). Chọn một sau khi biết phần cứng (G0).
- **Baseline:** B1 extractive lấy tin đầu/tin cuối; B2 model nền chưa fine-tune. Cùng split và input.
- **Ablation:** A1 bỏ người nói và `reply_to`; A2 cắt cụt thay vì chunk; A3 bỏ mẫu `answerable=false` khi train.
- Ba seed; lưu code, loss, config, seed, checksum, checkpoint/adapter. Trọng số tải ở bước chuẩn bị, lúc chạy chặn Internet.

## 7. Đánh giá (RQ-07; nhóm Grounded generation)

| Chỉ số | Ngưỡng theo chuẩn AI |
| --- | --- |
| Factual claim trong output được chấp nhận có nguồn hỗ trợ | ≥ 95% |
| Ca thiếu nguồn được từ chối/cảnh báo đúng | ≥ 90% |
| Input answerable cho output đủ ý theo rubric | ≥ 80% |
| So với baseline mạnh nhất | cải thiện ≥ 5 điểm phần trăm trên metric chính |

- Metric chính (đề xuất): tỷ lệ mẫu test đạt đồng thời đúng nguồn và đủ ý theo rubric người chấm; phụ: precision/recall `message_ids`, tỷ lệ output bị chặn, ROUGE chỉ để tham khảo. Người chấm không biết output của model nào; không dùng model ngoài làm judge.
- Báo cáo theo slice ca khó, CI 95% bootstrap theo luồng, ≥20 lỗi có phân tích.

## 8. Tích hợp (RQ-08..10, làm sau G2)

- Trạng thái `requested → queued → running → proposed/abstained/failed → accepted/rejected/expired`; job trên queue nội bộ, có idempotency key, timeout, retry.
- Kiểm tra quyền lúc tạo, lúc chạy và trước khi trả/chấp nhận; sửa/thu hồi tin hoặc mất quyền → `expired`.
- ≥30 ca tích hợp gồm happy path, thiếu dữ liệu, ngoài phân bố, mâu thuẫn, abstain, không quyền, nguồn đổi version, retry trùng, model lỗi, người dùng từ chối.
- Phụ thuộc: DSC-MF-02 (tin, version, reply) và DSC-MF-05 (nơi kích hoạt, Leader phụ trách).

## 9. Cổng và việc còn mở

| Cổng | Điều kiện | Trạng thái |
| --- | --- | --- |
| G0 | Quyền nguồn, ngôn ngữ, metric/ngưỡng, phần cứng được duyệt | `OPEN` |
| G1 | Dataset, hướng dẫn nhãn, manifest, split, leakage audit, agreement | Chưa bắt đầu |
| G2 | Checkpoint, baseline, ablation, CI, phân tích lỗi | Chưa bắt đầu |

Cần Leader/chủ nhiệm quyết định: (1) được thu thập luồng thảo luận nào và mẫu phiếu đồng ý; (2) có chấp nhận AMI tiếng Anh làm dữ liệu bổ sung và vai trò của nó; (3) phần cứng và ngân sách train; (4) ai là người gán/review thứ hai.
