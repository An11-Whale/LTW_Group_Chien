# Experiment Protocol — CRM-AI-01 (Lead Conversion Scoring)

- **Owner:** Thành viên 4 (AI Engineer 1)
- **Scope:** CRM-MF-06 / CRM-AI-01 (CRM-FR-06, CRM-AI-01-RQ-01..10, CRM-AC-06)
- **Branch:** `feat/crm-ai-01-scoring`
- **Task:** Chấm xác suất chuyển đổi Lead theo snapshot tại `cutoff_at` (kèm `confidence`, `top_factors`, cơ chế `abstain` và `expired`).

## 1. Anti-Leakage & Window Rule
- `cutoff_at`: mốc chốt đặc trưng; chỉ dùng dữ liệu/tương tác/trạng thái có thời điểm `<= cutoff_at`.
- `horizon`: cửa sổ quan sát chuyển đổi cố định sau `cutoff_at` (chờ TV1/TV2/Leader xác nhận mức chuẩn 30 hoặc 60 ngày ở G0).
- Nhãn mục tiêu: chỉ gán nhãn cho mẫu đã đủ `horizon`. Cấm dùng thông tin `won/lost`/đóng cơ hội sau `cutoff_at` làm feature và cấm gán lead đang mở chưa đủ cửa sổ là `lost`.

## 2. Split & Dataset Gate (DATA-04)
- Quy mô: `>= 2.000` đối tượng độc lập (`>= 100` positive tổng, `>= 30` positive test nếu lệch lớp).
- Chiến lược chia: chia theo thời gian (`Train -> Val -> Test`) kết hợp group theo đối tượng nguồn/tài khoản (`source_external_id` / `customer_id`).
- Artifact bắt buộc: `dataset_manifest`, `split_hashes`, `leakage_audit`.

## 3. Baselines & Self-Trained Model
- Cấm gọi API AI bên thứ ba (OpenAI/Gemini/cloud fallback) trong train, eval, inference; cấm rule `if-else` hoặc model tải nguyên trạng chưa học.
- 2 baseline bắt buộc: Naive Bayes kiểu Odoo + Logistic Regression.
- Model tự huấn luyện: kết hợp dữ liệu bảng + nội dung nhu cầu (`need_summary` đã mask PII), calibration xác suất + feature attribution.

## 4. Ablations, Seeds, Slices & Error Analysis
- `>= 2` ablation có lý do (ví dụ: bỏ nhánh văn bản nhu cầu; bỏ calibration / đổi xử lý mất cân bằng).
- Chạy `3 seeds`, tính bootstrap `CI 95%` (mở tập test cuối 1 lần ở G2).
- Slices khó: cold-start, đổi nguồn chiến dịch, ít won, nhiều cơ hội/khách.
- Phân tích `>= 20` lỗi thực.

## 5. Quality Gates
- `Macro-F1 >= 0.75`
- `recall` từng lớp `>= 0.60`
- `ECE <= 0.10`
- Vượt baseline mạnh nhất tối thiểu `+5` điểm phần trăm.
- Không commit trọng số lớn hay PII; lưu script tái lập, manifest và `SHA256`.
