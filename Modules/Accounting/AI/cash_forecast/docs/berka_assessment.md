# BÁO CÁO ĐÁNH GIÁ DATASET BERKA

## 1. Thông tin chung

- Mã chức năng: ACC-AI-02
- Người phụ trách: Thành viên 5
- Giai đoạn: GĐ2.2 – Khảo sát nguồn dữ liệu
- Dataset: Czech Financial Dataset (Berka)
- Trạng thái: Candidate – Chưa phê duyệt G0
- Thư mục lưu trữ: `data/raw/berka/`
- Nguồn tải và giấy phép: Chờ xác minh tại GĐ2.4.

## 2. Kết quả khảo sát

Dataset gồm 8 bảng dữ liệu. Bảng giao dịch trans.csv có:

- Tổng số giao dịch: 1.056.320.
- Tổng số tài khoản: 4.500.
- Thời gian: 01/01/1993 – 31/12/1998.
- Số ID giao dịch trùng lặp: 0.
- Số ngày giao dịch không hợp lệ: 0.
- Số giao dịch có số tiền âm: 0.
- Giá trị giao dịch nhỏ nhất: 0.
- Giá trị giao dịch lớn nhất: 87.400.

## 3. Chất lượng dữ liệu

Sáu trường dữ liệu cốt lõi không có giá trị thiếu:

- trans_id
- account_id
- date
- type
- amount
- balance

Các trường có giá trị thiếu:

| Trường | Số ô thiếu | Tỷ lệ |
|---|---:|---:|
| operation | 183.114 | 17,3351% |
| k_symbol | 481.881 | 45,6188% |
| bank | 782.812 | 74,1075% |
| account | 760.931 | 72,0360% |

Chưa thực hiện loại bỏ hoặc thay thế dữ liệu thiếu.

## 4. Quy mô chuỗi thời gian

- Tài khoản có ít nhất 104 tuần lịch: 3.620.
- Tài khoản có ít nhất 104 tuần quan sát: 2.326.
- Số tuần lịch tối đa: 314.
- Số tuần quan sát tối đa: 264.

Dataset có tiềm năng đáp ứng quy mô tối thiểu 20 chuỗi × 104 tuần. Tuy nhiên, cần xác minh tính liên tục, chất lượng số dư và phương pháp xử lý tuần không có giao dịch.

## 5. Phương án ánh xạ sơ bộ

| Trường nguồn | Trường đích |
|---|---|
| account_id | entity_id |
| date | posting_date |
| amount và type | inflow_actual / outflow_actual |
| balance | cash_balance |

Phân loại giao dịch dự kiến:

- PRIJEM: dòng tiền thu.
- VYDAJ: dòng tiền chi.
- VYBER: dòng tiền chi do rút tiền.

Cần đối chiếu với tài liệu mô tả nguồn dữ liệu trước khi xác nhận phương án ánh xạ.

## 6. Hạn chế

Dataset không cung cấp đầy đủ:

- Hóa đơn phải thu AR.
- Hóa đơn phải trả AP.
- Ngày đến hạn hóa đơn.
- Số tiền hóa đơn còn phải thanh toán.
- Lịch sử thanh toán một phần.
- Thời điểm tạo dữ liệu created_at.
- Thông tin thay đổi kỳ kế toán.

Số dư giao dịch cần được kiểm định trước khi sử dụng làm số dư tại cutoff.

Giấy phép và nguồn tải chính thức chưa được xác minh.

Các hạn chế trên ảnh hưởng đến Baseline 2, Ablation 1 và khả năng tái tạo snapshot as-of của ACC-AI-02.

## 7. Kết luận

Berka là nguồn dữ liệu ứng viên có tiềm năng cho dự báo dòng tiền thu/chi theo chuỗi thời gian.

Tuy nhiên, chưa đủ căn cứ để lựa chọn Berka làm nguồn dữ liệu duy nhất cho ACC-AI-02.

Tiếp tục khảo sát các nguồn dữ liệu thay thế có thông tin AR/AP, ngày đến hạn và lịch sử thanh toán.

Không tự sinh dữ liệu hóa đơn để thay thế dữ liệu thực tế phục vụ đánh giá mô hình.

Trạng thái đề xuất: Candidate – Pending G0.

## 8. Minh chứng

- `scripts/inspect_berka.py`
- `scripts/analyze_berka_transactions.py`
- `docs/berka_inventory.csv`
- `docs/berka_missing_values.csv`
- `docs/berka_account_coverage.csv`