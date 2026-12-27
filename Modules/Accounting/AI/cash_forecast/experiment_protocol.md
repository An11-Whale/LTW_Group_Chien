# KẾ HOẠCH THỰC NGHIỆM (EXPERIMENT PROTOCOL) – ACC-AI-02

- **Mã chức năng:** `ACC-AI-02` · **Truy vết:** `ACC-FR-07` → `ACC-MF-07` → `ACC-AC-07`
- **Tên bài toán:** Dự báo dòng tiền theo đơn vị và kịch bản (Cash Flow Forecasting)
- **Người phụ trách:** Thành viên 5 (kiêm Leader nhóm Accounting)
- **Phiên bản:** 0.1 (Khóa thiết kế trước khi huấn luyện – Cổng G0)
- **Ngày lập:** 23/12/2026
- **Trạng thái:** Chờ Leader/Giảng viên duyệt G0 (không chỉnh sửa ngưỡng sau khi mở tập test)

---

## 1. Câu hỏi nghiệp vụ và ranh giới áp dụng

- **Câu hỏi nghiệp vụ:** Tại thời điểm chốt `cutoff_date` của một đơn vị kế toán (`entity_id`), tổng dòng tiền **thu vào (`inflow`)**, **chi ra (`outflow`)** và **số dư tiền mặt (`ending_balance`)** cho các chân trời **4 tuần, 8 tuần và 12 tuần tới** là bao nhiêu, kèm dải bất định **p10 / p50 / p90**?
- **Phần mềm tham khảo:** Microsoft Dynamics 365 Finance – [D365-CASH: Cash flow forecasting](https://learn.microsoft.com/en-us/dynamics365/finance/finance-insights/cash-flow-forecast-intro).
- **Ranh giới an toàn nghiệp vụ (`ACC-AI-02-RQ-08`):** Kết quả dự báo chỉ chạy trên snapshot kịch bản gắn vào `ACC-MF-05`; **tuyệt đối không tự tạo bút toán, không tự sửa sổ kế toán** và phải có kế toán trưởng xem xét/chấp nhận hoặc từ chối.

---

## 2. Đơn vị dự đoán, Target và Cutoff (Chống rò rỉ tương lai)

- **Đơn vị mẫu:** `(entity_id, cutoff_week, horizon_h)` với `h ∈ {1..12}` tuần (tổng hợp báo cáo tại các mốc **4 tuần, 8 tuần, 12 tuần**).
- **Biến mục tiêu (Target / Ground truth):**
  - `y_inflow(t + h)`: Tổng dòng tiền thu thực tế trong tuần `t + h`.
  - `y_outflow(t + h)`: Tổng dòng tiền chi thực tế trong tuần `t + h`.
  - `y_net(t + h) = y_inflow(t + h) - y_outflow(t + h)` và số dư cuối tuần `balance(t + h) = balance(t + h - 1) + y_net(t + h)` (đối chiếu từ dự báo thu và chi riêng biệt, **không** dự báo thẳng số dư bỏ qua thu/chi).
- **Quy tắc `as-of` chống rò rỉ (`DATA-03`):**
  - Mọi đặc trưng đầu vào tại tuần chốt `t` chỉ được tính từ dữ liệu có `created_at <= cutoff_timestamp(t)` và `posting_date <= cutoff_date(t)`.
  - **Cấm tuyệt đối:** Hóa đơn phát hành sau ngày `t`, khoản thanh toán thực nhận sau ngày `t`, hoặc ghi chú đóng kỳ sau ngày `t` không được xuất hiện trong vector đặc trưng tại `t`.
  - Mọi bước chuẩn hóa (scaler/encoder) chỉ được `fit` trên tập `train` của từng fold.

---

## 3. Nhóm đặc trưng đầu vào (As-of Features)

1. **Đặc trưng chuỗi thời gian quá khứ (chỉ dùng ≤ `t`):**
   - Lags thu/chi tuần `t-1, t-2, t-4, t-8, t-13, t-26, t-52`.
   - Thống kê trượt (rolling mean, std, median, min, max, tỷ lệ tuần = 0) trên cửa sổ 4, 8, 13, 26 tuần.
   - Số dư tiền mặt tại ngày chốt `t`.
2. **Biến ngoại sinh kế toán (chỉ lấy hóa đơn đã mở tại `t`):**
   - Tổng giá trị hóa đơn phải thu (`AR`) đến hạn trong tuần `t + h`, tổng `AR` quá hạn (1–30 ngày, 31–60 ngày, >60 ngày) tại `t`.
   - Tổng giá trị hóa đơn phải trả (`AP`) đến hạn trong tuần `t + h`, tổng `AP` quá hạn tại `t`.
   - Tỷ lệ thu hồi đúng hạn và tỷ lệ khách trả một phần lịch sử của đơn vị tính đến `t`.
3. **Biến lịch và bối cảnh:**
   - Tuần trong năm (`week_of_year`), tháng, quý, cờ tuần cuối tháng/cuối quý (chu kỳ trả lương, nộp thuế), cờ tuần có ngày nghỉ lễ, cờ sự kiện đổi kỳ kế toán.

---

## 4. Quy mô dữ liệu sàn và Chiến lược chia tập (`DATA-03`, `DATA-04`)

- **Quy mô sàn bắt buộc (hoàn thiện ở Tuần 2 – Cổng G1):**
  - Tối thiểu **20 chuỗi độc lập** (tương ứng ≥ 20 đơn vị/tài khoản dòng tiền) × **≥ 104 mốc tuần** (~2 năm / 2 mùa vụ đầy đủ).
  - Tập kiểm tra cuối cùng (`final holdout test`): **≥ 12 mốc tuần cuối cùng** hoàn toàn chưa đụng đến trong quá trình chọn siêu tham số.
- **Chiến lược xác thực:** **3 rolling-origin folds** theo đúng thứ tự thời gian (tuyệt đối không random split):
  - `Fold 1`: Train `[1 .. T-36]` → Val `[T-35 .. T-24]` (12 tuần)
  - `Fold 2`: Train `[1 .. T-24]` → Val `[T-23 .. T-12]` (12 tuần)
  - `Fold 3`: Train `[1 .. T-12]` → Val `[T-11 .. T]` (12 tuần validation cuối trước khi mở `Final Test`)
  - *Lưu ý:* Tập `Final Test` (12 mốc cuối cùng của toàn chuỗi) chỉ mở **đúng 1 lần** sau khi khóa cấu hình và siêu tham số từ 3 rolling folds.
- **Ràng buộc G0:** Nếu không tìm được nguồn dữ liệu thật/công khai hợp pháp đạt quy mô sàn, nhóm dừng tại G0 và báo cáo giảng viên để xin văn bản chốt phương án; không dùng tập test tự sinh theo đúng công thức mô hình đang học.

---

## 5. Hai mô hình đối chứng (Baselines – `EXP-02`)

Cả hai baseline chạy trên cùng 3 rolling folds, cùng tập `Final Test` và cùng thông tin tại `cutoff`:

1. **Baseline 1 – Seasonal Naive (`B1_SeasonalNaive`):**
   - Dự báo `inflow(t + h) = inflow(t + h - 52)` (hoặc chu kỳ 4 tuần nếu chuỗi ngắn hơn 52 tuần); tương tự cho `outflow`.
   - Khoảng tin cậy `p10 / p90` ước lượng từ phân vị phần dư lịch sử trên tập train.
2. **Baseline 2 – Kế hoạch thu/chi theo ngày đến hạn (`B2_DueDateSchedule`):**
   - Dự báo thu tuần `t + h` bằng tổng hóa đơn `AR` đến hạn tại tuần `t + h` nhân tỷ lệ thu hồi trung bình quá khứ; dự báo chi bằng tổng hóa đơn `AP` đến hạn cộng chi phí định kỳ trung bình 4 tuần gần nhất.

---

## 6. Mô hình đề xuất do sinh viên tự huấn luyện (`ACC-AI-02-RQ-02`)

- **Kiến trúc:** Mô hình học có giám sát đa chuỗi có biến ngoại sinh với **hàm mất mát phân vị (Quantile Loss / Pinball Loss)** cho 3 mức `q ∈ {0.10, 0.50, 0.90}`:
  - Huấn luyện riêng hai nhóm mô hình cho **`inflow`** và **`outflow`** (mô hình LightGBM Quantile Regression hoặc PyTorch Multi-Horizon Quantile Forecaster tự viết pipeline train/eval/infer hoàn toàn bằng mã nguồn của nhóm), sau đó tổng hợp đối chiếu ra **`net_cash`** và **`ending_balance`** kèm ràng buộc không cắt nhau giữa phân vị (`p10 ≤ p50 ≤ p90`).
- **Hạt giống ngẫu nhiên (3 seeds):** `42`, `102`, `2026`.
- **Không gian tinh chỉnh siêu tham số (chỉ tune trên 3 rolling folds):** `learning_rate`, `num_leaves` / `max_depth`, `min_child_samples`, `reg_alpha`, `reg_lambda`, cửa sổ lag tối ưu.
- **Trạng thái `abstained`:** Khi chuỗi thiếu lịch sử nghiêm trọng (ví dụ `< 12` tuần dữ liệu) hoặc tỷ lệ thiếu dữ liệu đầu vào vượt ngưỡng chốt, hệ thống trả trạng thái `abstained` kèm lý do rõ ràng, không bịa dự báo.

---

## 7. Kế hoạch thử nghiệm lược bỏ (Ablation Study – `EXP-03`)

Thực hiện tối thiểu **02 ablation có lý do rõ ràng** trên cùng 3 rolling folds:

1. **Ablation 1 (`ABL-01` – Bỏ biến ngoại sinh kế toán):** Loại bỏ toàn bộ đặc trưng hóa đơn mở (`AR/AP` đến hạn, quá hạn, tỷ lệ trả một phần), chỉ giữ chuỗi lịch sử thu/chi thuần túy → đo mức suy giảm WAPE/MASE để chứng minh giá trị của biến ngoại sinh.
2. **Ablation 2 (`ABL-02` – Bỏ tách dòng thu/chi riêng biệt):** Dự báo trực tiếp dòng tiền ròng (`net_cash`) bằng một mô hình duy nhất thay vì dự báo riêng `inflow` và `outflow` rồi đối chiếu số dư → so sánh sai số và độ phủ khoảng tin cậy 80%.

---

## 8. Chỉ số đánh giá, Ngưỡng nghiệm thu và Ca khó (`EXP-04`, `ACC-AI-02-RQ-05/07`)

### 8.1. Chỉ số và ngưỡng đề bài ban đầu (chốt tại G0)
- **Metric chính:** **WAPE** (và **MASE** làm chỉ số thay thế khi tổng thực tế của một nhóm/tuần bằng 0) tổng hợp trên 3 rolling folds và `Final Test`.
  - **Ngưỡng bắt buộc:** Sai số giảm tương đối **≥ 10%** so với **baseline mạnh nhất đã chốt** (`min(B1, B2)`).
- **Metric phụ:**
  - **Pinball loss** cho `p10`, `p50`, `p90`.
  - **Độ phủ khoảng tin cậy 80% (`p10 – p90`):** mục tiêu nằm trong khoảng **70% – 90%**.
  - **Khoảng tin cậy 95% (CI 95%):** tính bằng block bootstrap theo chuỗi/thời gian trên 3 seeds.
- **Báo cáo phân lát (Slices):** Báo cáo riêng theo từng chân trời (`4 tuần`, `8 tuần`, `12 tuần`) và theo từng nhóm chuỗi (chuỗi ổn định, chuỗi biến động cao, chuỗi thiếu lịch sử).

### 8.2. Năm nhóm ca khó bắt buộc phải có dữ liệu kiểm thử
1. Khách hàng thanh toán một phần (partial payment).
2. Tuần rơi vào kỳ nghỉ lễ / Tết.
3. Khoản thu hoặc chi đột biến lớn, không lặp lại.
4. Đơn vị mới / thiếu lịch sử quan sát.
5. Thay đổi ranh giới kỳ kế toán.
*(Phải có ca kiểm thử kết hợp ít nhất **2 điều kiện khó cùng lúc**.)*

### 8.3. Phân tích lỗi và kiểm thử tích hợp
- Phân tích chi tiết tối thiểu **20 lỗi thực tế** của mô hình (ID mẫu, giá trị dự báo, thực tế, giả thuyết nguyên nhân, phạm vi ảnh hưởng, hướng xử lý).
- Thực hiện tối thiểu **30 ca kiểm thử tích hợp** (`SYS-05`) trên hệ thống ERP.Core thật (chấp nhận/từ chối, `abstained`, trái quyền, đổi snapshot làm `expired`, retry trùng, model down/timeout).

---

## 9. Ngân sách phần cứng, thời gian và cam kết chạy nội bộ (`LOCAL-01..03`)

- **Môi trường huấn luyện & suy luận:** Máy cục bộ / container Docker CPU (Python 3.11+, không yêu cầu GPU bắt buộc; thời gian train mỗi fold mục tiêu `< 5 phút`, inference mỗi kịch bản mục tiêu `< 2 giây` qua Laravel Queue).
- **Cam kết nội bộ 100%:** Tuyệt đối không gọi OpenAI, Gemini hay bất kỳ API suy luận/dự báo bên thứ ba nào ở mọi nhánh (train, evaluate, infer, fallback). Nghiệm thu chạy khi **ngắt hoàn toàn Internet** có network trace & deny logs.

---

## 10. Phê duyệt Cổng G0

- Người lập (Thành viên 5 / Leader): ________________________ Ngày: 23/12/2026
- Người duyệt (Giảng viên / Chủ nghiệp vụ): ________________________ Trạng thái: `Pending G0`
