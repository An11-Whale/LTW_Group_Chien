# Protocol thử nghiệm STD-AI-02 — G0

## 1. Trạng thái và mục tiêu

Đây là protocol G0 cho `STD-AI-02 / STD-MF-07`, không phải báo cáo huấn luyện hoặc bằng chứng đạt AC.

Mục tiêu: đề xuất giá trị typed cho trường schema đã duyệt từ ngữ cảnh hồ sơ có quyền. Đầu ra chỉ là proposal; người dùng quyết định accept/reject, không tự ghi dữ liệu gốc.

Các quyết định G0 còn chờ duyệt:

- backbone/revision/license/checksum;
- hardware thực tế;
- policy xử lý date/currency/source conflict;
- nguồn dữ liệu có quyền và quy trình gán nhãn.

Không train trên fixture G0; 15 mẫu hiện tại chỉ dùng để khóa format, quy tắc và hard-case coverage.

## 2. Phạm vi đầu vào

Mỗi prediction/request sử dụng một snapshot bất biến:

- `record_snapshot`: dữ liệu record nhìn thấy tại cutoff;
- `field_schema`: technical name, type, required, readonly và relation candidate pool;
- `authorized_context`: note/file text đã qua ACL;
- `source_refs`: nguồn có thể truy vết;
- `cutoff`: thời điểm dữ liệu dự đoán;
- `input_snapshot_hash`;
- `source_version`;
- `schema_version`;
- `model_version`.

Chỉ `authorized_context` được đưa vào model/runtime. Source hết quyền, không còn tồn tại hoặc đổi version phải làm kết quả stale/expired. Không dùng dữ kiện sau cutoff.

## 3. Đầu ra

Proposal typed có:

- `field_name`;
- `typed_value`;
- `span_refs` hoặc record-field provenance;
- `confidence`;
- `uncertainty/reason`;
- `status`: `proposed`, `abstained`, `failed`.

Quy tắc typed decoding:

- text/string: output text và span nguồn hợp lệ;
- integer/float/boolean/date/datetime: parse và validate theo field type;
- currency: amount và currency phải tách/ràng buộc; không convert khi chưa có policy duyệt;
- relation: ID chỉ lấy từ candidate pool của request.
- readonly/lookup không tồn tại: không proposed.
- thiếu căn cứ: abstain thay vì bịa absent.
- `absent` là nhãn ground truth cho trường không có evidence hợp lệ; không phải trạng thái mặc định.

## 4. Quy tắc gán nhãn

Ground truth do annotator xác nhận: `field`, `typed value`, `span` hoặc `absent`. Mỗi span ghi `source_id`, start/end và text.

Quy tắc:

1. Chỉ gán evidence trong cutoff và ACL cho phép.
2. `present`: có evidence đủ và giá trị typed hợp lệ.
3. `absent`: field mong đợi nhưng source có quyền không cung cấp giá trị hợp lệ.
4. `abstain/unknown`: evidence mơ hồ, thiếu thông tin bắt buộc hoặc policy chưa giải quyết.
5. Không suy nhãn từ nguồn trái quyền.
6. Hai source mâu thuẫn: chưa có rule precedence G0 được duyệt thì ground truth là abstain.
7. Không chọn currency khác khi field yêu cầu currency cụ thể trừ policy convert được duyệt.

Policy ngày:

- ngày tương đối hoặc thiếu năm/timezone không normalize thành exact date;
- ghi evidence nguyên văn và expected abstain nếu không xác định cutoff;
- DD/MM/YYYY hay MM/DD/YYYY không suy định dạng nếu schema/locale chưa chốt.

Cross-label: ít nhất 20% test/nhãn chủ quan do hai annotator độc lập; lưu agreement, disagreement và adjudication. Huy gán chéo ít nhất 20% dữ liệu KhieuKien theo phân công nhóm.

## 5. Dataset và split

Sàn nghiệp vụ:

- ít nhất 500 record/document độc lập;
- ít nhất 20 layout/schema/context variants;
- ít nhất 100 record test;
- ít nhất 5 variants chưa thấy trong train/validation.

Chia train/validation/test trước augmentation/OCR. Nhóm cùng profile/document/source gốc không được rời sang split khác. Dataset thật phải có manifest: chủ sở hữu/nguồn, license/consent, thời điểm thu thập, schema, checksum, phân bố nhãn, loại bỏ và split IDs. Lưu split hashes sau khi khóa.

Mặc định 70/15/15 nếu chưa có protocol thay thế được duyệt. Không tune checkpoint/ngưỡng bằng test. Không cộng dữ liệu dùng chung với task khác để che thiếu dữ liệu.

Tập G0: 15 fixture JSON. Chạy:

```powershell
python Modules\Studio\AI\ai02_field_extract\data\validate_g0_samples.py
```

Fixture không phải dataset đủ train/test.

G0 fixture phải được mô tả bằng `g0_manifest.json`; manifest này là hồ sơ artifact của fixture,
không phải dataset manifest G1.

## 6. Model và kiến trúc đề xuất

Ứng viên G0:

- backbone: `XLM-RoBERTa-base` (tên đề xuất, chưa khóa);
- encoder/schema-conditioned span head riêng cho AI02;
- typed decoder/validator deterministic;
- auxiliary head cho absent/abstain và relation candidate.

Backbone dùng chung với Duẫn chỉ được phép nếu license/checksum phù hợp và AI02 có target/loss/nhãn/evaluate riêng. Không coi hai endpoint của cùng task là hai chức năng.

Gate bắt buộc trước train:

- xác nhận revision/tag và license;
- tải artifact/checksum trong bước chuẩn bị có kiểm soát;
- artifact local cho runtime;
- Leader duyệt;
- ghi phần encoder freeze/trainable parameter count.

Nếu điều kiện trên chưa thỏa, G0 chưa khóa model.

Ví dụ objective/loss cần hiện thực ở G2:

- span/token extraction loss;
- typed value/format validity loss;
- absent/abstain loss;
- relation candidate validity loss.

Không dùng API hosted/fallback trong training/evaluation/inference/OCR/labeling.

## 7. Baseline

Cùng split, candidate pool, cutoff và budget tuning đã công bố:

1. **Regex/type coercion:** rule parse theo field type, date/currency/boolean/relation phù hợp policy đã duyệt.
2. **Base model chưa fine-tune:** cùng backbone/architecture; không task adapter được train; inference có schema/prompt hoặc frozen head đã khóa công bằng.

Không cho baseline hoặc model đề xuất nhìn test để tune.

## 8. Ablation

Hai ablation bắt buộc:

1. **Không schema/context conditioning:** bỏ field schema/context hoặc thay bằng text không điều kiện.
2. **Không auxiliary AI02 loss:** bỏ absent/abstain/relation hoặc typed auxiliary loss phù hợp.

Tùy kiểm tra đóng góp: frozen encoder thay fine-tuned encoder là ablation thứ ba nếu cần. Không gọi đổi seed là ablation.

Toàn bộ runs dùng seed/config/budget tương đương và cùng split.

## 9. Metric và gate G2

Metric chính:

- macro field/span F1 ≥0.85.

Metric phụ:

- field F1, span F1;
- exact typed value;
- absent precision/recall;
- abstain coverage/accuracy;
- relation candidate validity;
- format/currency/date validator pass.

CI 95% bootstrap theo unit độc lập; báo slice có số mẫu:

- type/date/currency/relation/text;
- unknown layout/schema/5 variants chưa thấy;
- ambiguous date/currency;
- missing lookup;
- readonly;
- source conflict/revoke ACL.

Model đề xuất phải cải thiện baseline mạnh nhất theo protocol đã khóa; không hạ threshold sau test. Nếu baseline gần trần, thay tiêu chí thay thế phải chốt G0.

## 10. Hard cases bắt buộc

Mỗi case phải có input, expected behavior và ground truth:

- ngày mơ hồ;
- currency khác;
- lookup không tồn tại;
- nguồn trái quyền;
- mâu thuẫn nguồn;
- readonly;
- ít nhất hai điều kiện khó xuất hiện cùng record.

Đây là contract G0, không chỉ mô tả trong báo cáo.

## 11. Dự toán máy và thời gian

Số liệu dưới đây là estimate trước khi Đức cung cấp/kiểm chứng hardware thực tế:

| Hạng mục | CPU-only dự kiến | GPU dự kiến |
|---|---|---|
| RAM | 16–32 GB | 32 GB |
| disk | 50–100 GB free | 50–100 GB free |
| GPU | không bắt buộc | 16 GB VRAM hướng tới |
| smoke/small run | 2–8 giờ, biến thiên lớn | 1–4 giờ |
| train/eval/ablation đầy đủ | 2–4 ngày wall-clock ước tính | 1–2 ngày wall-clock ước tính |

Estimate không dùng làm cam kết thời gian hoặc SLA. Trước G1 cần hardware thực tế:

- CPU/vCPU, RAM, disk;
- GPU model/VRAM hoặc xác nhận CPU-only;
- Docker Desktop resources;
- batch/epoch tối đa, ước lượng peak RAM/VRAM.

Thời gian công việc dự kiến:

- G0: 2–3 ngày sau khi policy/data feasibility rõ;
- gán 500 record: phụ thuộc tooling/nguồn và cần ước lượng lại;
- train/eval/baseline/ablation: 1–4 ngày máy tùy backbone/hardware;
- error analysis/report: 2–3 ngày.

Ghi wall-clock, seed, epoch, batch, peak RAM/VRAM và checkpoint size cho run thực.

## 12. Cổng G0

- [ ] Leader duyệt input/output/cutoff và hard cases.
- [ ] Quy tắc gán nhãn, absent/abstain và disagreement được duyệt.
- [ ] Nguồn dữ liệu/license/consent/data feasibility được xác nhận.
- [ ] Backbone ứng viên, revision/license/checksum và trainable scope đã khóa.
- [ ] Baseline và hai ablation đã khóa.
- [ ] Metric, slices, CI và threshold đã khóa.
- [ ] Hardware thực tế thay estimate.
- [ ] 10–20 fixture G0 đã validator pass.
- [ ] Protocol gửi Leader/Dức ghép `CUSTOMIZATION.md` theo phân công.

G0 chưa được tuyên bố hoàn tất nếu một trong các mục trên còn chờ xác nhận.

## 13. Bằng chứng local-only

Runtime train/evaluate/infer không dùng hosted API, cloud fallback, remote OCR/embedding/rerank hoặc remote judge.

Bằng chứng cần nộp:

- network/allowlist và deny-egress trace;
- danh sách local endpoint/service thực;
- model/artifact manifest và SHA256;
- license/model card/revision;
- dependency audit;
- log không chứa prompt/tài liệu/secret ngoài phạm vi.
