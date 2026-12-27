# W1-E4 – Khung Experiment Protocol (EXP-01)

---

## 1. Mục tiêu công việc

Xây dựng khung thực nghiệm EXP-01 cho chức năng AI-02, nhằm thống nhất cách đánh giá mô hình dự đoán trạng thái thanh toán hóa đơn.

Sản phẩm W1-E4 gồm:

1. Experiment Protocol (EXP-01).
2. Dataset Manifest Schema.
3. Thiết kế logic bảng `invoice_payment_predictions`.
4. Nội dung đề xuất cho Wireframe 08.
5. Danh sách nội dung cần Leader A và nhóm xác nhận tại G0.

---

# PHẦN I. EXPERIMENT PROTOCOL (EXP-01)

## 2. Research Question – Câu hỏi nghiên cứu

Tại thời điểm T0, mô hình có thể dự đoán trạng thái thanh toán của một hóa đơn thuộc một trong ba lớp sau hay không?

- `ON_TIME`: Thanh toán đúng hạn.
- `LATE`: Thanh toán trễ.
- `VERY_LATE`: Thanh toán rất trễ.

Mục tiêu là đánh giá khả năng dự đoán của mô hình dựa trên thông tin có sẵn tại thời điểm đưa ra dự đoán, không sử dụng thông tin phát sinh trong tương lai.

## 3. Unit, Target và Label

| Thành phần | Định nghĩa |
|---|---|
| Unit | Một `invoice_id` hoặc một khoản phải thu độc lập đã được xác minh là duy nhất. |
| Target | `payment_timing_class`. |
| Các lớp | `ON_TIME`, `LATE`, `VERY_LATE`. |
| Label rule | Theo tài liệu W1-E1 đã được Leader A phê duyệt. |
| `CENSORED` | Hóa đơn chưa đủ thông tin để xác định nhãn tại thời điểm đánh giá. |
| `EXCLUDED` | Hóa đơn không đáp ứng điều kiện đưa vào tập dữ liệu huấn luyện và kiểm thử. |

**Quy tắc:** `CENSORED` và `EXCLUDED` không phải là lớp dự đoán. Các trường hợp này không được đưa vào supervised train/test. Cần ghi rõ lý do loại hoặc kiểm duyệt trong báo cáo dữ liệu.

## 4. Prediction Time và Feature Cutoff

- **T0:** Thời điểm hệ thống phát sinh yêu cầu dự đoán.
- Chỉ sử dụng feature có `available_at <= T0`.
- Không sử dụng ngày thanh toán thực tế của hóa đơn đang dự đoán.
- Không sử dụng số ngày trễ thực tế của hóa đơn đang dự đoán.
- Không sử dụng trạng thái thanh toán được cập nhật sau T0.

Mục đích là ngăn chặn **data leakage**, bảo đảm mô hình chỉ sử dụng thông tin mà hệ thống thực sự biết tại thời điểm dự đoán.

## 5. Dataset và Data Split

### 5.1. Thông tin dataset

Các thông tin sau phải được ghi nhận trong dataset manifest:

- Dataset ID và version.
- Tên nguồn dữ liệu và URL.
- License hoặc cơ sở cho phép sử dụng dữ liệu.
- Thời điểm trích xuất.
- Tổng số bản ghi và số hóa đơn duy nhất.
- Phân bố số lượng từng lớp.
- Phiên bản feature schema.
- Các giới hạn và cảnh báo của dữ liệu.

### 5.2. Chiến lược chia dữ liệu

Sử dụng **Temporal Split** thay vì Random Split thông thường.

Yêu cầu:

- Có ít nhất 3 rolling-origin folds.
- Dữ liệu huấn luyện phải có thời gian trước dữ liệu validation/test tương ứng.
- Giữ một final test set riêng biệt, chưa được sử dụng để điều chỉnh mô hình.
- Tỷ lệ 70/15/15 chỉ là phương án tham khảo và chỉ áp dụng nếu vẫn bảo đảm thứ tự thời gian, số lượng mẫu và phân bố lớp.
- Kiểm tra duplicate `invoice_id` và customer overlap theo quy tắc nhóm thống nhất.
- Lưu `split_id` và `split_hash` để phục vụ tái lập thực nghiệm.

### 5.3. Kiểm tra điều kiện dữ liệu

Đối chiếu với yêu cầu dataset của nhóm:

- Tối thiểu 2.000 đối tượng.
- Tối thiểu 100 đối tượng cho mỗi lớp.
- Tối thiểu 30 đối tượng mỗi lớp trong final test.
- Có đủ dữ liệu thời gian để xây dựng ít nhất 3 rolling-origin folds.

Nếu không đạt, phải ghi rõ giới hạn và báo cáo Leader A trước khi tiến hành huấn luyện. Không được tự tạo thêm số liệu để làm dataset đạt yêu cầu.

**Lưu ý liên quan W1-E3:** Dataset Payment Date Dataset có phân bố nhãn theo W1-E1 là 23.236 `ON_TIME`, 15.881 `LATE` và 883 `VERY_LATE` trên 40.000 bản ghi có nhãn, theo kết quả tính lại được cung cấp. Tuy nhiên, Fold 3 trong thiết kế hiện tại chỉ có 22 mẫu `VERY_LATE`, thấp hơn yêu cầu 30 mẫu/lớp. Vì vậy, chưa được xác nhận thiết kế temporal split đạt điều kiện; cần điều chỉnh hoặc thiết kế lại các khoảng validation và tính lại phân bố trước khi huấn luyện chính thức. Final test cũng phải được kiểm tra riêng theo đúng nhãn W1-E1.

## 6. Baseline Models

Sử dụng hai mô hình cơ sở để làm mốc so sánh:

| Baseline | Mô tả | Mục đích |
|---|---|---|
| Majority-class baseline | Luôn dự đoán lớp xuất hiện nhiều nhất trong tập train. | Xác định mức hiệu quả tối thiểu. |
| Logistic Regression | Sử dụng các feature hợp lệ tại T0, bao gồm lịch sử thanh toán và lịch sử quá hạn nếu có. | Tạo mô hình phân loại cơ sở để so sánh với mô hình đề xuất. |

**Baseline mạnh nhất** được xác định là baseline có Macro-F1 cao nhất trong các baseline đã quy định, được đánh giá trên cùng split và cùng quy trình tính metric. Mức cải thiện của mô hình đề xuất được tính theo chênh lệch tuyệt đối Macro-F1, không phải tỷ lệ phần trăm tương đối.

## 7. Evaluation Metrics

| Metric | Mục đích | Vai trò trong acceptance |
|---|---|---|
| Macro-F1 | Đánh giá hiệu quả đồng đều giữa ba lớp. | Có ngưỡng bắt buộc. |
| Recall từng lớp | Đánh giá khả năng nhận diện `ON_TIME`, `LATE` và `VERY_LATE`. | Có ngưỡng bắt buộc cho từng lớp. |
| PR-AUC | Đánh giá khả năng phân biệt từng lớp theo One-vs-Rest. | Báo cáo, chưa đặt ngưỡng chấp nhận. |
| Brier Score | Đánh giá chất lượng xác suất dự đoán. | Báo cáo, chưa đặt ngưỡng chấp nhận. |
| ECE | Đánh giá mức độ calibration của xác suất. | Có ngưỡng bắt buộc. |
| 95% Bootstrap Confidence Interval | Thể hiện độ bất định của kết quả đánh giá. | Báo cáo kèm kết quả metric. |

PR-AUC phải nêu rõ cách tính trung bình giữa các lớp (ví dụ macro hoặc weighted). Brier Score và ECE cần ghi rõ phương pháp tính cho bài toán đa lớp và cách calibration được thực hiện. Phương pháp tính phải được cố định trước khi đánh giá final test.

### 7.1. Slice Evaluation

Đánh giá riêng hiệu suất trên các nhóm:

- Khách hàng mới hoặc ít lịch sử giao dịch.
- Khách hàng có lịch sử thanh toán dài.
- Nhóm hóa đơn hoặc khách hàng có dữ liệu thiếu.

Mục đích là phát hiện trường hợp mô hình hoạt động kém trên một nhóm cụ thể dù kết quả tổng thể có vẻ tốt.

## 8. Reproducibility – Khả năng tái lập

Để bảo đảm kết quả thực nghiệm có thể kiểm chứng:

- Sử dụng 3 giá trị random seed cố định, được ghi nhận trước khi huấn luyện.
- Lưu phiên bản source code.
- Lưu phiên bản thư viện và môi trường chạy.
- Lưu dataset version.
- Lưu split hash.
- Lưu cấu hình huấn luyện.
- Ghi nhận thời điểm thực hiện từng experiment.

Không thay đổi nhãn, feature, split hoặc ngưỡng đánh giá sau khi xem kết quả final test. Nếu phát hiện lỗi nghiêm trọng, phải ghi nhận sự việc và xin thống nhất quy trình đánh giá lại; không âm thầm điều chỉnh kết quả.

## 9. Acceptance Thresholds – Ngưỡng chấp nhận

<badge color="success">Đã có tiêu chí từ Project – Phần A</badge>

Các ngưỡng chấp nhận dưới đây được ghi nhận theo **Project – Phần A** và áp dụng thống nhất trong EXP-01. Đây không còn là các giá trị để nhóm tự lựa chọn sau khi xem kết quả final test.

| Chỉ tiêu | Ngưỡng chấp nhận | Cách hiểu |
|---|---:|---|
| Macro-F1 | **≥ 0,75** | Macro-F1 của mô hình trên tập đánh giá phải đạt ít nhất 0,75. |
| Recall `ON_TIME` | **≥ 0,60** | Recall của lớp `ON_TIME` phải đạt ít nhất 0,60. |
| Recall `LATE` | **≥ 0,60** | Recall của lớp `LATE` phải đạt ít nhất 0,60. |
| Recall `VERY_LATE` | **≥ 0,60** | Recall của lớp `VERY_LATE` phải đạt ít nhất 0,60. |
| ECE | **≤ 0,10** | Expected Calibration Error không vượt quá 0,10. |
| Macro-F1 so với baseline mạnh nhất | **Cao hơn ít nhất 0,05** | Macro-F1 của mô hình đề xuất phải cao hơn Macro-F1 của baseline mạnh nhất ít nhất 5 điểm phần trăm tuyệt đối. |

### 9.1. Quy tắc đánh giá điều kiện đạt

- Các điều kiện Macro-F1, Recall của cả ba lớp và ECE là các điều kiện bắt buộc; không dùng kết quả tốt ở metric này để bù cho metric không đạt ở metric khác.
- Mô hình chỉ được xem là đạt acceptance criteria khi đồng thời đáp ứng các ngưỡng bắt buộc nêu trên.
- Điều kiện cải thiện ít nhất 0,05 Macro-F1 được so sánh với baseline mạnh nhất trên cùng tập đánh giá, cùng split và cùng cách tính metric.
- PR-AUC và Brier Score vẫn phải được tính và báo cáo, nhưng **chưa có ngưỡng acceptance được cung cấp trong Project – Phần A**. Không tự suy diễn ngưỡng cho hai metric này.
- 95% Bootstrap Confidence Interval được báo cáo để thể hiện độ bất định; không tự đặt tiêu chí đạt/không đạt cho khoảng tin cậy nếu chưa có quyết định bổ sung.
- Các ngưỡng phải được cố định trước khi mở final test. Không điều chỉnh ngưỡng sau khi xem kết quả final test.

**Lưu ý về G0:** Các giá trị acceptance đã được ghi nhận từ Project – Phần A. Tại G0, Leader A và nhóm cần xác nhận việc áp dụng thống nhất các giá trị này cho EXP-01 và ghi nhận quyết định vào Decision Log; không để các ô ngưỡng ở trạng thái “Chưa xác định”.

## 10. Leakage và Data Quality Checks

| Kiểm tra | Nội dung |
|---|---|
| Feature availability | Tất cả feature phải có `available_at <= T0`. |
| Target leakage | Không có cột được suy ra trực tiếp từ target. |
| Future information | Không sử dụng thông tin thanh toán hoặc trạng thái phát sinh sau T0. |
| Duplicate | Kiểm tra hóa đơn bị trùng lặp. |
| Temporal leakage | Kiểm tra dữ liệu tương lai xuất hiện trong train hoặc feature. |
| Label distribution | Báo cáo phân bố ba lớp và các trường hợp censored/excluded. |
| Missingness | Thống kê tỷ lệ dữ liệu thiếu. |
| Customer overlap | Kiểm tra trùng khách hàng giữa các tập theo quy tắc chia dữ liệu đã thống nhất. |

## 11. Decision Log – Nhật ký phê duyệt

| Nội dung | Thông tin |
|---|---|
| G0 Approver | Chờ xác nhận |
| Approval Date | Chờ xác nhận |
| Label Rule Version | Theo W1-E1 đã duyệt |
| Dataset Version | Chờ xác nhận |
| Protocol Version | `EXP-01` |
| Protocol Commit | Chờ cập nhật Git |
| Acceptance Thresholds | Đã ghi nhận theo Project – Phần A: Macro-F1 ≥ 0,75; Recall từng lớp ≥ 0,60; ECE ≤ 0,10; Macro-F1 cao hơn baseline mạnh nhất ≥ 0,05 |
| PR-AUC / Brier Score thresholds | Chưa được quy định trong thông tin Project – Phần A hiện có; tiếp tục báo cáo, không tự đặt ngưỡng |

---

# PHẦN II. DATASET MANIFEST SCHEMA

## 12. Mục đích

Dataset Manifest là tệp mô tả nguồn gốc, phiên bản, cấu trúc và chất lượng của dataset được sử dụng trong thực nghiệm AI-02.

Mục đích:

- Theo dõi nguồn gốc dữ liệu.
- Kiểm tra license và quyền sử dụng.
- Quản lý phiên bản dataset.
- Kiểm soát quá trình chia dữ liệu.
- Hỗ trợ tái lập thực nghiệm.

## 13. Schema đề xuất

| Trường | Kiểu dữ liệu | Mô tả |
|---|---|---|
| `dataset_id` | string | Mã dataset duy nhất. |
| `dataset_version` | string | Phiên bản dataset. |
| `source_name` | string | Tên nguồn hoặc chủ sở hữu dữ liệu. |
| `source_uri` | string/null | URL hoặc vị trí nguồn dữ liệu, không chứa credential. |
| `license_or_consent` | string | Giấy phép hoặc cơ sở consent. |
| `extracted_at` | datetime/null | Thời điểm trích xuất dữ liệu. |
| `prediction_cutoff` | datetime/rule | Định nghĩa thời điểm T0. |
| `label_rule_version` | string | Phiên bản quy tắc nhãn W1-E1. |
| `row_count` | integer/null | Tổng số bản ghi. |
| `unique_invoice_count` | integer/null | Số `invoice_id` duy nhất. |
| `class_counts` | object | Số lượng từng lớp `ON_TIME`, `LATE`, `VERY_LATE`, cùng `CENSORED` nếu cần thống kê. |
| `split_strategy` | string | Chiến lược chia dữ liệu theo thời gian. |
| `folds` | array | Các mốc train/validation/test của từng fold. |
| `final_test_period` | string/null | Khoảng thời gian của final test. |
| `feature_schema_version` | string | Phiên bản cấu trúc feature. |
| `split_hash` | string/null | Hash của danh sách ID và split. |
| `checksum` | string/null | Checksum của file dữ liệu. |
| `pii_status` | string | Trạng thái dữ liệu cá nhân: `none`, `anonymized`, `restricted` hoặc trạng thái phù hợp khác. |
| `limitations` | array | Giới hạn, dữ liệu thiếu và cảnh báo. |

## 14. Quy tắc quản lý Manifest

- Mỗi phiên bản dataset phải có manifest tương ứng.
- Không ghi thông tin đăng nhập hoặc credential vào manifest.
- Khi dữ liệu thay đổi phải cập nhật `dataset_version`.
- Khi thay đổi cách chia dữ liệu phải cập nhật `split_hash`.
- Phải ghi nhận đầy đủ giấy phép sử dụng dữ liệu.
- Không đưa dữ liệu cá nhân không cần thiết vào manifest.
- Không điền số liệu chưa được thống kê hoặc xác minh; dùng `null`, mảng rỗng hoặc ghi chú trạng thái chờ cập nhật.
- `class_counts` phải sử dụng đúng ba nhãn theo W1-E1; không dùng lại hệ nhãn `Early / On-time / Late`.

## 15. Ví dụ `dataset_manifest.json`

Đây là ví dụ minh họa cấu trúc, không phải manifest đã xác minh. Cần thay các giá trị mẫu bằng thông tin thực tế của dataset đã được nhóm chốt.

```json
{
  "dataset_id": "AI02_DATASET_001",
  "dataset_version": "1.0",
  "source_name": "Payment Date Dataset",
  "source_uri": "https://www.kaggle.com/datasets/rajattomar132/payment-date-dataset",
  "license_or_consent": "CC0 - pending evidence verification",
  "extracted_at": null,
  "prediction_cutoff": "T0 - prediction request time",
  "label_rule_version": "W1-E1_v1",
  "row_count": 50000,
  "unique_invoice_count": null,
  "class_counts": {
    "ON_TIME": 23236,
    "LATE": 15881,
    "VERY_LATE": 883,
    "CENSORED": 10000
  },
  "split_strategy": "Temporal Rolling-Origin",
  "folds": [],
  "final_test_period": null,
  "feature_schema_version": "W1-E2_v1",
  "split_hash": null,
  "checksum": null,
  "pii_status": "pending_audit",
  "limitations": [
    "Class imbalance: VERY_LATE is the minority class.",
    "Fold 3 currently has only 22 VERY_LATE samples and requires split redesign.",
    "Counts are prior to final duplicate resolution."
  ]
}
```

**Lưu ý:** Số liệu `class_counts` ở ví dụ lấy từ kết quả tính lại được cung cấp cho W1-E3, trước khi hoàn tất khử trùng lặp. `unique_invoice_count`, `folds`, `final_test_period`, `split_hash` và `checksum` phải được cập nhật sau khi kiểm tra thực tế; không được coi các giá trị này là đã xác minh.

---

# PHẦN III. THIẾT KẾ LOGIC MIGRATION `invoice_payment_predictions`

## 16. Mục đích

Thiết kế bảng `invoice_payment_predictions` để lưu kết quả dự đoán của AI-02.

Bảng này phục vụ:

- Lưu xác suất dự đoán của ba lớp.
- Theo dõi phiên bản mô hình.
- Lưu lịch sử dự đoán theo hóa đơn.
- Hiển thị kết quả trên giao diện.
- Theo dõi trạng thái và lý do không thể dự đoán.

## 17. Thiết kế cột đề xuất

| Cột | Kiểu dữ liệu đề xuất | Mô tả |
|---|---|---|
| `id` | PK | Khóa chính. |
| `invoice_id` | FK | Tham chiếu hóa đơn. |
| `prediction_id` | UUID | Mã dự đoán duy nhất. |
| `model_version` | string | Phiên bản mô hình. |
| `dataset_version` | string | Phiên bản dataset. |
| `predicted_at` | datetime | Thời điểm thực hiện dự đoán. |
| `feature_as_of` | datetime | Thời điểm dữ liệu feature được chốt. |
| `probability_on_time` | decimal | Xác suất thanh toán đúng hạn. |
| `probability_late` | decimal | Xác suất thanh toán trễ. |
| `probability_very_late` | decimal | Xác suất thanh toán rất trễ. |
| `predicted_class` | string | Nhãn dự đoán. |
| `risk_group` | string | Nhóm rủi ro. |
| `explanation_summary` | text | Tóm tắt các yếu tố giải thích. |
| `status` | string | `active`, `expired` hoặc `overridden`. |
| `abstain_reason` | text/null | Lý do hệ thống không đưa ra dự đoán. |
| `created_at` | datetime | Thời điểm tạo bản ghi. |
| `updated_at` | datetime | Thời điểm cập nhật. |

## 18. Quy tắc thiết kế

- `prediction_id` phải duy nhất.
- Tổng ba xác suất phải xấp xỉ 1 đối với bản ghi có dự đoán.
- `predicted_class` chỉ nhận `ON_TIME`, `LATE` hoặc `VERY_LATE` khi có kết quả dự đoán.
- `status` phải tuân theo quy ước trạng thái của dự án.
- Có unique/idempotency key cho cùng `invoice_id` + `model_version` + `feature_as_of` theo quyết định kiến trúc.
- Đề xuất index cho `invoice_id`, `predicted_at` và `model_version`.
- Khóa ngoại và quy tắc cascade/restrict phải tuân theo cấu trúc DB hiện có.

---

# PHẦN IV. WIREFRAME 08 – AI-02 PREDICTION RESULT

## 19. Mục tiêu giao diện

Hiển thị kết quả dự đoán trạng thái thanh toán hóa đơn để người dùng tham khảo và hỗ trợ ra quyết định.

## 20. Các khu vực giao diện

| Khu vực | Thành phần hiển thị |
|---|---|
| Thông tin hóa đơn | Mã hóa đơn, khách hàng/mã khách hàng, ngày phát hành, ngày đến hạn, số tiền và dư nợ tại T0. |
| Kết quả AI | Ba xác suất `ON_TIME`, `LATE`, `VERY_LATE`; nhãn dự đoán; nhóm rủi ro; `model_version`; thời điểm dự đoán. |
| Giải thích | Các yếu tố ảnh hưởng chính, dữ liệu thiếu và cảnh báo khách hàng mới/ít lịch sử. |
| Trạng thái | `active` / `expired` / trạng thái không dự đoán (`abstain`); lý do không dự đoán được; thời điểm dữ liệu hết hiệu lực. |
| Kiểm soát người dùng | Chỉ xem và tham khảo; không tự ghi sổ, khóa khách hàng hoặc tự gửi nhắc nợ. |

## 21. Nguyên tắc thiết kế

- Trình bày kết quả dễ hiểu, trực quan.
- Phân biệt rõ xác suất dự đoán và kết quả thanh toán thực tế.
- Có cảnh báo khi dữ liệu đầu vào không đầy đủ.
- Hiển thị phiên bản mô hình để truy xuất.
- Không thể hiện dự đoán như một kết luận chắc chắn.
- Người dùng có quyền kiểm soát các hành động tiếp theo.
- Nếu mô hình abstain, giao diện phải hiển thị lý do và không trình bày xác suất như một kết quả hợp lệ.

---

# PHẦN V. KẾT QUẢ BÀN GIAO W1-E4

## 22. Danh sách sản phẩm bàn giao

| STT | Sản phẩm bàn giao | Trạng thái |
|---:|---|---|
| 1 | `experiment_protocol.md` – Khung EXP-01 | Đã soạn – cập nhật acceptance thresholds theo Project – Phần A |
| 2 | Dataset Manifest Schema | Đã đề xuất |
| 3 | Thiết kế logic `invoice_payment_predictions` | Đã thiết kế – chờ A review |
| 4 | Wireframe 08 – AI-02 Prediction Result | Đã đề xuất |
| 5 | Acceptance Thresholds | Đã ghi nhận theo Project – Phần A; chờ xác nhận áp dụng tại G0 |
| 6 | G0 Decision Log | Chờ xác nhận |

---

## Nguồn tham chiếu

1. **Project – Phần A:** Các tiêu chí acceptance cho AI-02: Macro-F1 ≥ 0,75; Recall từng lớp ≥ 0,60; ECE ≤ 0,10; kết quả Macro-F1 cao hơn baseline mạnh nhất ít nhất 5 điểm phần trăm.
2. **W1-E1:** Tài liệu định nghĩa bài toán và quy tắc nhãn `ON_TIME`, `LATE`, `VERY_LATE`.
3. **W1-E3:** Đánh giá khả thi nguồn dữ liệu Payment Date Dataset và các giới hạn của temporal split.
