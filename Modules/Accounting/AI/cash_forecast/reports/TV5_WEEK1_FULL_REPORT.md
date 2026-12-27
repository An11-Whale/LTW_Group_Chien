# BÁO CÁO TỔNG KẾT CHI TIẾT CÔNG VIỆC TUẦN 1

## THÔNG TIN CHUNG

| Nội dung | Thông tin |
|---|---|
| Đồ án | Lập trình Web - ERP.Core |
| Phân hệ | Accounting - Kế toán |
| Thành viên | TV5 |
| Vai trò | Kỹ sư trí tuệ nhân tạo 2 |
| Mã nhiệm vụ | ACC-AI-02 |
| Chức năng | Dự báo dòng tiền - Cash Forecast |
| Luồng nghiệp vụ | ACC-MF-07 |
| Luồng tích hợp | MF-05 |
| Repository | Khanhlinhnguyen10/LTW |
| Branch | feat/accounting-ACC-AI-02-cash-forecast-tv5 |
| Phạm vi | Tổng kết công việc tuần 1 |
| Trạng thái | PASS_WITH_REVIEW |

## MỤC TIÊU VÀ PHẠM VI

Báo cáo tổng hợp toàn bộ công việc đã thực hiện từ GĐ1 đến GĐ10
đối với nhiệm vụ xây dựng chức năng dự báo dòng tiền.

Nội dung bao gồm môi trường phát triển, khảo sát nguồn dữ liệu,
kiểm tra chất lượng, xây dựng dữ liệu pilot, tái dựng số dư,
thiết kế hợp đồng dữ liệu, thiết kế đặc trưng, chia tập theo thời gian,
thiết kế thực nghiệm và tổng kiểm tra sản phẩm.

Các kết quả được phân biệt rõ thành:

- Kết quả kiểm tra kỹ thuật đã thực hiện.
- Kết quả khảo sát dữ liệu có điều kiện.
- Sản phẩm thiết kế chưa triển khai chính thức.
- Nội dung đang chờ phê duyệt.
- Hạn chế chưa được giải quyết.

Báo cáo không xác nhận mô hình đã được huấn luyện hoặc
chức năng dự báo đã được tích hợp hoàn chỉnh vào ERP.

---

## GĐ1. CHUẨN BỊ MÔI TRƯỜNG VÀ CẤU TRÚC DỰ ÁN

### 1.1. Mục tiêu

Thiết lập môi trường phát triển riêng cho TV5,
bảo đảm công việc không làm ảnh hưởng đến mã nguồn chính thức
và các thành viên khác trong nhóm.

### 1.2. Kiểm tra công cụ

Đã kiểm tra Git, Visual Studio Code, Python và pip.

Phiên bản Python ghi nhận trong quá trình thực hiện là 3.13.12.

Đã xác định thư mục triển khai chính xác:

    Modules/Accounting/AI/cash_forecast/

Đã sử dụng branch riêng:

    feat/accounting-ACC-AI-02-cash-forecast-tv5

### 1.3. Thiết lập môi trường Python

- Tạo môi trường ảo bằng venv.
- Cài đặt thư viện phục vụ khảo sát dữ liệu.
- Kiểm tra khả năng import thư viện.
- Kiểm tra dependency bằng pip check.
- Tạo requirements.txt.
- Thiết lập mã hóa UTF-8.

Các thư viện đã được sử dụng hoặc chuẩn bị gồm pandas,
NumPy, matplotlib, scikit-learn, joblib, pytest và openpyxl.

Danh sách phiên bản được lưu trong requirements.txt
và môi trường Python local.

### 1.4. Cấu trúc thư mục

    cash_forecast/
    |-- configs/
    |-- data/
    |   |-- raw/
    |   |-- processed/
    |   |-- splits/
    |-- scripts/
    |-- src/
    |-- tests/
    |-- artifacts/
    |-- reports/
    |-- docs/
    |-- .gitignore
    |-- requirements.txt

### 1.5. Bảo vệ dữ liệu

Đã thiết lập quy tắc ignore cho:

- Dữ liệu thô.
- Dữ liệu đã xử lý.
- Dữ liệu chia tập.
- Môi trường ảo.
- File mô hình và artifacts.
- File cache.
- File backup và file tạm.
- Các file cấu hình bí mật phổ biến.

Việc có quy tắc ignore không thay thế quá trình
rà soát thủ công thông tin nhạy cảm trước khi công bố.

### 1.6. Sản phẩm

- .gitignore
- requirements.txt
- Môi trường Python local.
- Cấu trúc thư mục dự án.

### 1.7. Kết quả và hạn chế

Môi trường local đã thực thi được các script kiểm tra dữ liệu
và bộ unit test.

Chưa kiểm chứng việc tái tạo toàn bộ môi trường trên máy độc lập.
Chưa xác minh đầy đủ quan hệ fork và đồng bộ remote.
Việc tạo file giữ thư mục rỗng và công bố mã nguồn đang được hoãn.

---

## GĐ2. KHẢO SÁT VÀ ĐỀ XUẤT DATASET

### 2.1. Mục tiêu

Tìm nguồn dữ liệu phù hợp với bài toán dự báo dòng tiền,
bao gồm dòng tiền vào, dòng tiền ra, số dư và công nợ AR/AP.

Đánh giá chất lượng, phạm vi thời gian, tính độc lập của chuỗi,
khả năng sử dụng theo thời điểm và quyền sử dụng dữ liệu.

### 2.2. Khảo sát Berka

Berka là bộ dữ liệu giao dịch tài chính phục vụ nghiên cứu.

| Chỉ tiêu | Kết quả khảo sát |
|---|---:|
| Số bảng dữ liệu | 8 |
| Số tài khoản | 4.500 |
| Số giao dịch | 1.056.320 |
| Tài khoản có ít nhất 104 tuần theo lịch | 3.620 |
| Tài khoản có ít nhất 104 tuần quan sát | 2.326 |
| Thời gian giao dịch | 1993-1998 |

Ưu điểm:

- Có lịch sử giao dịch.
- Có ngày giao dịch và số tiền.
- Có thông tin số dư.
- Có thể xây dựng chuỗi dòng tiền theo tuần.

Hạn chế:

- Chưa xác minh tài khoản là doanh nghiệp độc lập.
- Thiếu lịch sử hóa đơn AR/AP tại từng cutoff.
- Chưa xác minh đầy đủ giấy phép của bản dữ liệu local.
- Chưa xác minh đầy đủ đơn vị tiền tệ.
- Thiếu bằng chứng point-in-time.
- Số dư cần kiểm tra tính liên tục và thứ tự giao dịch.

### 2.3. Khảo sát Barnet

Barnet được sử dụng làm nguồn tham khảo nghiệp vụ AP.

| Chỉ tiêu | Kết quả |
|---|---:|
| File Excel | 4 |
| Tổng số dòng | 2.949 |
| Dữ liệu cấu trúc hiện đại | 2.443 |
| Dữ liệu cấu trúc cũ | 506 |
| Nhà cung cấp trong phần hiện đại | 528 |
| Dòng có số tiền âm | 77 |
| Dòng thiếu Total Paid | 77 |

Đã khảo sát thông tin hóa đơn, hạn thanh toán,
trạng thái thanh toán và chất lượng dữ liệu.

Nguồn này không cung cấp đầy đủ dòng tiền, số dư
và chuỗi độc lập đáp ứng toàn bộ yêu cầu.

### 2.4. Khảo sát Mendeley

Mendeley được khảo sát làm nguồn tham khảo AR/AP.

| Chỉ tiêu | Kết quả |
|---|---:|
| Tổng số dòng | 751.192 |
| Dòng thuộc tập chính | 749.952 |
| Mã xuất hiện ở cả hai phía | 6.198 |
| Mã đạt ít nhất 104 tuần ở mỗi phía | 108 |
| Mã đạt ít nhất 104 tuần chung | 62 |

Dữ liệu hóa đơn không đồng nghĩa dữ liệu dòng tiền thực tế.

Nguồn này thiếu thông tin thanh toán thực tế,
lịch sử thanh toán một phần, số dư tiền mặt
và trạng thái công nợ đầy đủ tại cutoff.

### 2.5. So sánh ba nguồn

| Tiêu chí | Berka | Barnet | Mendeley |
|---|---|---|---|
| Giao dịch dòng tiền | Có | Hạn chế | Không đầy đủ |
| Tham khảo AP | Hạn chế | Có | Có |
| Tham khảo AR | Hạn chế | Không đầy đủ | Có |
| Số dư | Có điều kiện | Không đầy đủ | Không đầy đủ |
| Point-in-time | Chưa xác minh | Chưa xác minh | Chưa xác minh |
| Đáp ứng toàn bộ yêu cầu | Chưa | Chưa | Chưa |

### 2.6. Rà soát giấy phép

Đã lập hồ sơ rà soát sơ bộ:

- Berka: quyền sử dụng bản local chưa được xác minh đầy đủ.
- Barnet: khảo sát điều kiện Open Government Licence.
- Mendeley: khảo sát CC BY 4.0 và điều kiện sử dụng liên quan.

Các kết quả trên chưa phải quyết định phê duyệt cuối cùng.

### 2.7. Phương án B được lựa chọn để đề xuất

- Berka làm nguồn khảo sát khả thi có điều kiện.
- Barnet làm nguồn tham khảo AP.
- Mendeley làm nguồn tham khảo AR/AP.
- Không ghép trực tiếp ba dataset.
- Không tạo dữ liệu công nợ giả để bù dữ liệu thiếu.
- Không huấn luyện chính thức khi chưa được phê duyệt.

### 2.8. Sản phẩm

- docs/berka_assessment.md
- docs/barnet_assessment.md
- docs/mendeley_assessment.md
- docs/dataset_license_review.md
- docs/dataset_comparison.md
- docs/dataset_selection_proposal.md

### 2.9. Kết luận

Đã hoàn thành khảo sát và đề xuất phương án dataset.

Chưa có nguồn nào được xác nhận đáp ứng toàn bộ yêu cầu.
Quyết định dataset chính thức vẫn đang chờ phê duyệt.

---

## GĐ3. KIỂM TRA CHẤT LƯỢNG DỮ LIỆU BERKA

### 3.1. Mục tiêu

Kiểm tra cấu trúc, khóa dữ liệu, thời gian,
giá trị tiền và các bất thường trước khi xây dựng dữ liệu tuần.

### 3.2. Kiểm kê dữ liệu

- Kiểm tra 8 bảng dữ liệu.
- Thống kê số lượng bản ghi.
- Kiểm tra tên cột và kiểu dữ liệu.
- Thống kê giá trị thiếu.
- Kiểm tra phạm vi ngày giao dịch.
- Phân tích lịch sử của từng tài khoản.

### 3.3. Kiểm tra tính toàn vẹn

- Kiểm tra khóa chính của 8 bảng.
- Kiểm tra 8 quan hệ khóa ngoại.
- Kiểm tra mã giao dịch trùng.
- Kiểm tra giao dịch thiếu tài khoản tương ứng.
- Kiểm tra giao dịch trước ngày mở tài khoản.
- Kiểm tra định dạng ngày và giá trị số.

### 3.4. Kết quả kiểm tra bất thường

| Chỉ tiêu | Kết quả |
|---|---:|
| Ngày giao dịch không hợp lệ | 0 |
| Giao dịch trước ngày mở tài khoản | 0 |
| Mã giao dịch trùng lặp | 0 |
| Giao dịch có số tiền bằng 0 | 14 |
| Giao dịch có số tiền âm | 0 |
| Số dư âm | 2.999 |
| Số tiền được gắn cờ ngoại lệ | 120.215 |
| Số dư được gắn cờ ngoại lệ | 34.806 |
| Giao dịch có nội dung giống hệt được ghi nhận | 2 |
| Giao dịch có nội dung tương tự được ghi nhận | 2.739 |

Ngoại lệ thống kê không mặc nhiên là dữ liệu sai.

### 3.5. Chính sách làm sạch

- Giữ nguyên dữ liệu thô.
- Không tự động xóa ngoại lệ.
- Không thay số dư âm bằng 0.
- Không xóa giao dịch chỉ vì nội dung tương tự.
- Không coi giá trị thiếu là 0.
- Ghi nhận quyết định xử lý và lý do.
- Không sử dụng thông tin tương lai để làm sạch quá khứ.

### 3.6. Kết quả kiểm tra nâng cao

| Trạng thái | Số tiêu chí |
|---|---:|
| PASS | 9 |
| REVIEW | 7 |
| FAIL | 0 |
| Tổng cộng | 16 |

Các kiểm tra khóa chính và khóa ngoại đạt yêu cầu local.

### 3.7. Sản phẩm

- scripts/inspect_berka.py
- scripts/analyze_berka_transactions.py
- scripts/audit_berka_quality.py
- scripts/validate_berka_integrity.py
- docs/berka_inventory.csv
- docs/berka_primary_key_report.csv
- docs/data_cleaning_policy.md
- docs/data_quality_report.md

### 3.8. Kết luận

Hoàn thành khảo sát chất lượng dữ liệu trong phạm vi pilot.
Không đồng nghĩa dữ liệu đã được phê duyệt để huấn luyện.

---

## GĐ4. XÂY DỰNG DỮ LIỆU DÒNG TIỀN THEO TUẦN

### 4.1. Mục tiêu

Chuyển dữ liệu giao dịch thành chuỗi dòng tiền theo tuần,
phục vụ khảo sát horizon 4, 8 và 12 tuần.

### 4.2. Xác minh ý nghĩa giao dịch

| Loại giao dịch | Ý nghĩa trong pilot |
|---|---|
| PRIJEM | Dòng tiền vào |
| VYDAJ | Dòng tiền ra |
| VYBER | Dòng tiền ra |

Đã đối chiếu loại giao dịch với thông tin nghiệp vụ liên quan.

### 4.3. Chính sách tổng hợp

- Tuần bắt đầu từ thứ Hai.
- Tổng hợp theo tài khoản và tuần.
- Tạo lịch tuần liên tục.
- Phân biệt tuần quan sát và không quan sát.
- Không tự động điền 0 cho tuần thiếu.
- Đánh dấu tuần biên cần thận trọng.

Công thức:

    Net Cashflow = Inflow - Outflow

### 4.4. Lựa chọn chuỗi tài khoản

Mốc lựa chọn: 25/01/1998.

Mốc kết thúc pilot: 27/12/1998.

Tiêu chí:

- Tối thiểu 104 tuần theo lịch.
- Tối thiểu 104 tuần quan sát.
- Tỷ lệ bao phủ tối thiểu 80%.
- Có thông tin chủ tài khoản phù hợp.
- Hạn chế khách hàng liên kết trùng giữa các tài khoản.
- Không sử dụng giao dịch sau mốc lựa chọn để xếp hạng.

Kết quả:

| Chỉ tiêu | Số lượng |
|---|---:|
| Tài khoản đạt điều kiện lịch sử ban đầu | 1.652 |
| Tài khoản vượt qua bộ lọc đầy đủ | 85 |
| Tài khoản được chọn | 20 |

Các tài khoản là chuỗi đại diện có điều kiện,
chưa được xác minh là doanh nghiệp độc lập.

### 4.5. Kết quả xây dựng dữ liệu tuần

| Chỉ tiêu | Kết quả |
|---|---:|
| Tài khoản pilot | 20 |
| Giao dịch của tài khoản được chọn | 8.835 |
| Giao dịch thuộc phạm vi dòng tiền | 8.793 |
| Giao dịch ngoài phạm vi | 42 |
| Dòng dữ liệu tuần | 4.814 |
| Tuần quan sát | 4.006 |
| Tuần không quan sát | 808 |
| Tỷ lệ quan sát | 83,215621% |

### 4.6. Đối soát dòng tiền

| Chỉ tiêu | Giá trị |
|---|---:|
| Tổng dòng tiền vào | 36.588.310,00 |
| Tổng dòng tiền ra | 35.550.578,60 |
| Tổng dòng tiền thuần | 1.037.731,40 |
| Sai lệch đối soát | 0 |

Đơn vị tiền tệ chưa được xác minh chính thức.

Đã kiểm tra phương trình dòng tiền trên 4.006 tuần quan sát,
không phát hiện sai lệch trong phạm vi kiểm tra.

### 4.7. Khả năng đánh giá cuối kỳ

| Horizon | Cửa sổ dòng tiền | Cửa sổ kết hợp số dư |
|---|---:|---:|
| 4 tuần | 37 | 18 |
| 8 tuần | 5 | 1 |
| 12 tuần | 0 | 0 |

Các cửa sổ trên chỉ đáp ứng điều kiện khảo sát pilot,
không phải mẫu huấn luyện chính thức đã được xác minh.

### 4.8. Sản phẩm

- scripts/verify_berka_semantics.py
- scripts/select_candidate_accounts.py
- scripts/build_weekly_cashflow.py
- scripts/audit_weekly_cashflow.py
- docs/weekly_aggregation_policy.md
- docs/series_selection_policy.md
- docs/candidate_accounts.csv
- docs/weekly_cashflow_reconciliation_summary.csv
- docs/weekly_cashflow_feasibility.md
- data/processed/weekly_cashflow_candidates.csv

### 4.9. Kết luận

Hoàn thành xây dựng và đối soát dữ liệu dòng tiền tuần.

Horizon 12 tuần chưa có cửa sổ đánh giá cuối kỳ đầy đủ
theo các điều kiện hiện tại.

---

## GĐ5. TÁI DỰNG VÀ KIỂM TRA SỐ DƯ

### 5.1. Mục tiêu

Khảo sát khả năng xác định số dư đầu kỳ và cuối kỳ,
phục vụ thiết kế chức năng dự báo dòng tiền.

### 5.2. Phương pháp

- Nhóm giao dịch theo tài khoản và ngày.
- Phân tích thứ tự giao dịch trong cùng ngày.
- Kiểm tra quan hệ giữa giao dịch và số dư.
- Sử dụng điểm neo số dư khi đủ điều kiện.
- Phân biệt chuỗi tái dựng được và chưa giải quyết được.
- Không sửa số dư gốc.
- Không tạo số dư giả.

### 5.3. Kết quả tái dựng theo ngày

| Chỉ tiêu | Kết quả |
|---|---:|
| Giao dịch thuộc phạm vi tái dựng | 8.812 |
| Nhóm tài khoản-ngày | 6.964 |
| Nhóm tái dựng duy nhất | 6.617 |
| Nhóm có điểm neo | 6.250 |
| Nhóm suy luận được | 367 |
| Nhóm chưa giải quyết được | 347 |
| Tỷ lệ nhóm tái dựng duy nhất | 95,017231% |

Phạm vi tái dựng số dư khác phạm vi tổng hợp dòng tiền
do có thêm giao dịch phục vụ kiểm tra biên.

### 5.4. Kết quả theo tuần

| Chỉ tiêu | Kết quả |
|---|---:|
| Dòng dữ liệu số dư tuần | 4.814 |
| Tuần có số dư đạt điều kiện nội bộ | 3.619 |
| Tỷ lệ trên tổng lịch tuần | 75,176568% |
| Tài khoản có số dư cutoff đạt điều kiện nội bộ | 16/20 |
| Số dư được xác minh độc lập | 0 |

### 5.5. Công thức nghiệp vụ

    Ending Balance = Opening Balance + Cumulative Net Cashflow

Công thức yêu cầu số dư đầu kỳ và dòng tiền
được xác định đúng phạm vi và thời điểm.

Không được tùy ý cộng hoặc trừ các phân vị biên
để khẳng định phân vị của số dư cuối kỳ.

### 5.6. Sản phẩm

- scripts/reconstruct_balance_sequence_v2.py
- scripts/audit_balance_sequence_v2.py
- scripts/audit_balance_target_feasibility.py
- docs/balance_reconstruction_summary.csv
- docs/balance_audit_summary.csv
- docs/balance_reconstruction_report.md
- docs/balance_target_feasibility.md
- data/processed/weekly_balance_candidates.csv

### 5.7. Kết luận

Đã xây dựng phương pháp tái dựng số dư phục vụ khảo sát.

Số dư chỉ được xác nhận có điều kiện nội bộ,
chưa được xác minh độc lập để sử dụng chính thức.

---

## GĐ6. THIẾT KẾ HỢP ĐỒNG DỮ LIỆU VÀ TÍCH HỢP

### 6.1. Mục tiêu

Xác định cấu trúc dữ liệu đầu vào, đầu ra
và nguyên tắc tích hợp ACC-AI-02 vào Accounting.

### 6.2. Đối chiếu tài liệu yêu cầu

Đã tham chiếu:

- AI_REQUIREMENTS_STANDARD.md
- Modules/Accounting/REQUIREMENTS.md
- experiment_protocol.md
- data_schema_and_sources.md

Đã xây dựng 58 bản ghi ánh xạ trường dữ liệu
và bảng truy vết yêu cầu.

### 6.3. Thiết kế input contract

Các trường và nhóm dữ liệu chính:

- request_id.
- idempotency_key.
- entity_id.
- currency.
- cutoff_date.
- period_snapshot_version.
- opening_cash_balance.
- horizons_weeks.
- weekly_history.
- open_invoices_as_of_cutoff.

Lịch sử tuần bao gồm dòng tiền vào, dòng tiền ra
và thông tin lịch liên quan.

Thông tin hóa đơn bao gồm mã hóa đơn, chiều công nợ,
ngày đến hạn, số tiền còn mở, thanh toán một phần
và thời điểm tạo hóa đơn.

### 6.4. Thiết kế output contract

Hai trạng thái:

- proposed: đề xuất kết quả dự báo.
- abstained: từ chối dự báo.

Thông tin đầu ra gồm:

- Mã nhiệm vụ.
- Phiên bản mô hình.
- SHA256 checkpoint.
- Phiên bản schema.
- Đơn vị kế toán.
- Đơn vị tiền tệ.
- Cutoff.
- Dự báo inflow, outflow và ending balance.
- Phân vị p10, p50, p90.
- Cảnh báo và lý do từ chối.
- Thông tin minh chứng.

### 6.5. Xây dựng validator

Đã kiểm tra:

- Trường bắt buộc.
- Kiểu dữ liệu.
- Số tiền hữu hạn.
- Dòng tiền vào và ra không âm.
- Ngày và thứ tự thời gian.
- Tuần bị thiếu.
- Lịch sử quá ngắn.
- Hóa đơn tạo sau cutoff.
- Trùng mã hóa đơn.
- Thứ tự phân vị.
- Tính nhất quán giữa request và response.

### 6.6. Kiểm thử local

Đã xây dựng fixture cho:

- Forecast request.
- Forecast proposed.
- Forecast abstained.

Kết quả kiểm thử đã ghi nhận: 40/40 unit test PASS.

Fixture không phải kết quả mô hình thực tế.

### 6.7. Nguyên tắc tích hợp

- Sử dụng snapshot có phiên bản.
- Kiểm tra quyền truy cập.
- Bảo đảm idempotency.
- Không tự động tạo bút toán.
- Không tự động sửa sổ cái.
- Kết quả cần được con người xem xét.
- Không sử dụng API AI bên ngoài làm fallback.

### 6.8. Sản phẩm

- configs/input_contract.schema.json
- configs/output_contract.schema.json
- src/contract_validator.py
- tests/test_contract_validator.py
- docs/schema_field_mapping.csv
- docs/requirement_traceability.csv
- docs/input_contract.md
- docs/output_contract.md
- docs/integration_contract.md
- docs/contract_validation_summary.csv

### 6.9. Kết luận

Hoàn thành thiết kế hợp đồng dữ liệu và custom validator.

Chưa xác minh đầy đủ bằng JSON Schema engine.
Chưa triển khai hoặc kiểm thử tích hợp ERP thực tế.

---

## GĐ7. THIẾT KẾ FEATURE ENGINEERING VÀ KIỂM SOÁT LEAKAGE

### 7.1. Mục tiêu

Thiết kế đặc trưng phục vụ dự báo dòng tiền
và kiểm soát việc sử dụng dữ liệu tương lai.

### 7.2. Danh mục đặc trưng

| Nhóm | Số lượng |
|---|---:|
| Lag features | 14 |
| Rolling statistics | 48 |
| Missingness features | 4 |
| Balance feature | 1 |
| AR/AP due features | 24 |
| AR/AP aging features | 6 |
| AR/AP behavior features | 5 |
| Calendar features | 6 |
| External calendar features | 2 |
| Tổng cộng | 110 |

### 7.3. Lag features

Thiết kế độ trễ 1, 2, 4, 8, 13, 26 và 52 tuần
cho dòng tiền vào và dòng tiền ra.

Quy ước hiện tại sử dụng tuần hoàn thành gần nhất
làm lag 1 trong thiết kế pilot.

Cần thống nhất ký hiệu thời gian với protocol chính thức.

### 7.4. Rolling features

Thiết kế cửa sổ 4, 8, 13 và 26 tuần.

Các thống kê:

- Trung bình.
- Độ lệch chuẩn.
- Trung vị.
- Giá trị nhỏ nhất.
- Giá trị lớn nhất.
- Tỷ lệ giá trị bằng 0.

Chỉ tính trên cửa sổ đáp ứng điều kiện quan sát của thiết kế.
Không tự động thay giá trị thiếu bằng 0.

### 7.5. Đặc trưng công nợ

Thiết kế 35 đặc trưng AR/AP:

- Công nợ đến hạn theo từng tuần.
- Công nợ quá hạn theo nhóm tuổi nợ.
- Tỷ lệ thu hồi.
- Tỷ lệ thanh toán đúng hạn.
- Tỷ lệ thanh toán một phần.

Thiếu lịch sử AR/AP as-of để xác minh khả năng sử dụng.

### 7.6. Đặc trưng lịch

Thiết kế thông tin tuần, tháng, quý,
cuối tháng, cuối quý, cuối năm,
ngày lễ và thay đổi kỳ kế toán.

Thông tin ngày lễ và kỳ kế toán cần nguồn phù hợp.

### 7.7. Kiểm tra khả năng sử dụng

| Chỉ tiêu | Kết quả |
|---|---:|
| Đặc trưng thiết kế | 110 |
| Đặc trưng pilot có điều kiện | 66 |
| Đặc trưng lịch xác định được | 6 |
| Đặc trưng số dư chưa phê duyệt | 1 |
| Đặc trưng bị chặn | 37 |
| Đặc trưng được phê duyệt | 0 |

Đã khảo sát 4.814 thời điểm dự báo tiềm năng.

Rolling 4 tuần có 2.071 thời điểm đáp ứng điều kiện tương ứng.
Rolling 8 tuần có 1.104 thời điểm.
Rolling 13 tuần có 453 thời điểm.
Rolling 26 tuần có 50 thời điểm.

Các số liệu chưa xét toàn bộ điều kiện huấn luyện.

### 7.8. Kiểm soát data leakage

Đã thiết kế 15 tiêu chí kiểm soát.

Các nguyên tắc:

- Không sử dụng giao dịch tương lai.
- Không lựa chọn tài khoản bằng dữ liệu sau cutoff.
- Chỉ fit tiền xử lý trên tập train.
- Kiểm soát created_at và posting_date.
- Chỉ sử dụng công nợ tồn tại tại cutoff.
- Không ghép dataset chưa xác minh quan hệ.
- Không điều chỉnh mô hình bằng final test.

Kết quả kiểm tra thiết kế không phát hiện
vi phạm ngày nguồn tương lai trong phạm vi đã khảo sát.

### 7.9. Sản phẩm

- configs/feature_spec.json
- scripts/build_feature_design.py
- scripts/audit_feature_design.py
- scripts/audit_leakage_design.py
- docs/feature_registry.csv
- docs/feature_availability_report.csv
- docs/time_series_feature_design.md
- docs/ar_ap_feature_design.md
- docs/calendar_feature_design.md
- docs/leakage_control_policy.md
- docs/leakage_audit_report.md

### 7.10. Kết luận

Hoàn thành thiết kế đặc trưng và kiểm tra khả thi.

Chưa tạo feature matrix chính thức.
Chưa có đặc trưng được phê duyệt để huấn luyện.

---

## GĐ8. THIẾT KẾ CHIA TẬP THEO THỜI GIAN

### 8.1. Mục tiêu

Thiết kế temporal split phù hợp bài toán chuỗi thời gian,
kiểm tra ranh giới horizon và khả năng tái lập.

### 8.2. Phương pháp

Sử dụng expanding-window validation:

- Train mở rộng theo thời gian.
- Validation nằm sau train.
- Không chia ngẫu nhiên.
- Ba validation folds.
- Một final test.
- Mỗi giai đoạn đánh giá kéo dài 12 tuần.

### 8.3. Lịch chia tập pilot

| Tập | Train kết thúc | Đánh giá bắt đầu | Đánh giá kết thúc |
|---|---|---|---|
| Fold 1 | 25/01/1998 | 26/01/1998 | 19/04/1998 |
| Fold 2 | 19/04/1998 | 20/04/1998 | 12/07/1998 |
| Fold 3 | 12/07/1998 | 13/07/1998 | 04/10/1998 |
| Final test | 04/10/1998 | 05/10/1998 | 27/12/1998 |

Lịch trên chưa được phê duyệt chính thức.

### 8.4. Kiểm tra ranh giới

- Toàn bộ cửa sổ mục tiêu nằm trong phạm vi tương ứng.
- Không để mục tiêu train vượt ranh giới train.
- Không coi tuần thiếu là tuần có dòng tiền bằng 0.
- Kiểm tra số dư đầu kỳ.
- Kiểm tra tính liên tục của chuỗi số dư.

### 8.5. Cửa sổ dòng tiền theo fold

| Tập đánh giá | H4 | H8 | H12 |
|---|---:|---:|---:|
| Fold 1 | 69 | 20 | 3 |
| Fold 2 | 25 | 4 | 0 |
| Fold 3 | 40 | 11 | 1 |
| Final test | 37 | 5 | 0 |

### 8.6. Cửa sổ kết hợp dòng tiền và số dư

| Tập đánh giá | H4 | H8 | H12 |
|---|---:|---:|---:|
| Fold 1 | 34 | 7 | 1 |
| Fold 2 | 13 | 2 | 0 |
| Fold 3 | 16 | 1 | 0 |
| Final test | 18 | 1 | 0 |

### 8.7. Kết quả kiểm tra horizon

- 480 bản ghi kiểm tra chi tiết.
- 24 bản ghi tổng hợp.
- 50.088 cửa sổ mục tiêu được khảo sát.
- Không phát hiện vi phạm ranh giới trong phép kiểm tra.
- 0 mẫu được xác minh đủ điều kiện huấn luyện chính thức.

Các cửa sổ có thể chồng lấn hoặc lặp lại giữa các fold.
Không được coi là các mẫu độc lập.

### 8.8. Khả năng tái lập

Đã xây dựng danh sách 40 file minh chứng có SHA256.

Lần kiểm tra lịch sử GĐ10 xác nhận 40/40 mã băm khớp.

Đã kiểm tra khả năng tái lập thiết kế trên máy local.
Chưa kiểm chứng trên môi trường độc lập.

Final test pilot đã được khảo sát độ bao phủ,
nên chưa thể xác nhận là untouched holdout chính thức.

### 8.9. Sản phẩm

- configs/temporal_split_spec.json
- configs/split_reproducibility_spec.json
- scripts/build_temporal_split_design.py
- scripts/audit_horizon_eligibility.py
- scripts/build_split_reproducibility.py
- docs/temporal_split_calendar.csv
- docs/horizon_eligibility_by_fold.csv
- docs/horizon_eligibility_summary.csv
- docs/horizon_eligibility_report.md
- docs/split_reproducibility_hashes.csv
- docs/split_reproducibility_report.md

### 8.10. Kết luận

Hoàn thành thiết kế chia tập và kiểm tra khả thi.
Chưa tạo bộ train, validation và test chính thức.

---

## GĐ9. THIẾT KẾ THỰC NGHIỆM VÀ ĐÁNH GIÁ

### 9.1. Mục tiêu

Thiết kế phương pháp dự báo, baseline, ablation,
chỉ số đánh giá, hard cases và kiểm thử tích hợp.

### 9.2. Mục tiêu dự báo

- Inflow: dòng tiền vào.
- Outflow: dòng tiền ra.
- Net Cashflow: dòng tiền thuần.
- Ending Balance: số dư cuối kỳ.

Thiết kế dự báo từng tuần từ 1 đến 12.
Tổng hợp báo cáo tại horizon 4, 8 và 12 tuần.

Ba phân vị: p10, p50 và p90.

### 9.3. Mô hình ứng viên

LightGBM Quantile Regression là ứng viên ưu tiên.

PyTorch Multi-Horizon Quantile Forecaster
là phương án thay thế được xem xét.

Chưa lựa chọn mô hình cuối cùng.
Chưa huấn luyện mô hình.

### 9.4. Baseline B1

B1_SeasonalNaive:

- Dự báo dựa trên lịch sử theo chu kỳ.
- Ưu tiên chu kỳ 52 tuần.
- Xem xét chu kỳ 4 tuần khi lịch sử ngắn.
- Không sử dụng dữ liệu tương lai.
- Phương pháp khoảng dự báo cần thống nhất.

### 9.5. Baseline B2

B2_DueDateSchedule:

- Sử dụng công nợ theo ngày đến hạn.
- Sử dụng tỷ lệ thu hồi lịch sử.
- Xem xét khoản chi định kỳ trong 4 tuần gần nhất.
- Kiểm soát dữ liệu công nợ tại cutoff.
- Tránh tính trùng dòng tiền.

B2 hiện bị chặn do thiếu lịch sử AR/AP.

### 9.6. Ablation ABL-01

Loại bỏ 35 đặc trưng AR/AP.

Thiết kế hiện còn 75 đặc trưng sau khi loại bỏ AR/AP.

Cần rà soát lại phạm vi đặc trưng còn giữ,
đặc biệt nhóm lịch và số dư,
để phù hợp yêu cầu chỉ sử dụng lịch sử dòng tiền.

### 9.7. Ablation ABL-02

Thiết kế dự báo trực tiếp Net Cashflow.

So sánh với phương án dự báo riêng Inflow và Outflow.

Chưa thực hiện hai ablation.

### 9.8. Không gian siêu tham số

Đã thiết kế không gian khảo sát:

- learning_rate.
- num_leaves.
- max_depth.
- min_child_samples.
- n_estimators.
- reg_alpha.
- reg_lambda.

Ba seed đề xuất: 42, 102 và 2026.

Chưa tối ưu siêu tham số.
Chưa xác định bộ tham số tốt nhất.

### 9.9. Ma trận thực nghiệm

| Chỉ tiêu | Kết quả |
|---|---:|
| Phương pháp thực nghiệm | 5 |
| Baseline | 2 |
| Mô hình chính | 1 |
| Ablation | 2 |
| Cấu hình fold | 4 |
| Horizon | 3 |
| Tổ hợp thực nghiệm | 60 |
| Tổ hợp không có cửa sổ mục tiêu | 10 |
| Thực nghiệm được cấp phép | 0 |
| Thực nghiệm đã thực hiện | 0 |

### 9.10. Chỉ số đánh giá

| Chỉ số | Mục đích |
|---|---|
| WAPE | Sai số tuyệt đối có trọng số |
| MASE | Sai số tuyệt đối chuẩn hóa theo sai số naive |
| Relative Improvement | Mức cải thiện tương đối |
| Pinball P10 | Sai số phân vị p10 |
| Pinball P50 | Sai số phân vị p50 |
| Pinball P90 | Sai số phân vị p90 |
| Interval Coverage | Độ bao phủ khoảng dự báo |
| Interval Width | Độ rộng khoảng dự báo |
| Bootstrap CI95 | Khoảng tin cậy 95% |
| Abstention Rate | Tỷ lệ từ chối dự báo |
| Quantile Crossing Rate | Tỷ lệ phân vị giao nhau |
| Evaluation Coverage | Độ bao phủ dữ liệu đánh giá |

Tiêu chí thiết kế:

- Cải thiện sai số tối thiểu 10% so với baseline tốt nhất phù hợp.
- Khoảng dự báo danh nghĩa 80%.
- Độ bao phủ thực tế mục tiêu từ 70% đến 90%.
- Khoảng tin cậy 95% bằng block bootstrap.
- Kiểm soát thứ tự phân vị.

Đây là tiêu chí đánh giá, không phải kết quả đã đạt được.

### 9.11. Lát cắt đánh giá

Đã thiết kế 12 lát cắt:

- Horizon 4, 8 và 12 tuần.
- Toàn bộ tập đánh giá.
- Chuỗi ổn định.
- Chuỗi biến động cao.
- Chuỗi có lịch sử ngắn.

Ngưỡng phân nhóm và quy tắc tổng hợp metric
chưa được phê duyệt.

### 9.12. Chính sách abstention

Xem xét từ chối dự báo khi:

- Lịch sử quá ngắn.
- Lịch sử không đầy đủ.
- Thiếu đặc trưng bắt buộc.
- Snapshot chưa được xác minh.
- Đơn vị tiền tệ không phù hợp.
- Số dư đầu kỳ chưa được xác minh.
- Kết quả dự báo không hợp lệ.

Ngưỡng lịch sử 12 tuần là đề xuất thiết kế.

### 9.13. Hard cases

| Mã | Tình huống |
|---|---|
| HC01 | Thanh toán một phần |
| HC02 | Ngày lễ hoặc Tết |
| HC03 | Giao dịch đột biến |
| HC04 | Chuỗi có lịch sử ngắn |
| HC05 | Ranh giới kỳ kế toán |
| HC06 | Kết hợp thanh toán một phần và ngày lễ |

Đã thiết kế 5 nhóm chính và 1 tình huống kết hợp.

Hard case thực tế được xác minh: 0.

### 9.14. Phân tích lỗi

Đã tạo 20 vị trí ghi nhận:

- Mã mẫu.
- Giá trị thực tế.
- Giá trị dự báo.
- Sai số.
- Giả thuyết nguyên nhân.
- Ảnh hưởng nghiệp vụ.
- Hướng xử lý.

Số lỗi mô hình thực tế đã phân tích: 0.

### 9.15. Kiểm thử tích hợp

Đã thiết kế 30 kịch bản thuộc 10 nhóm:

- Request.
- Abstention.
- Output.
- Human review.
- Phân quyền.
- Snapshot.
- Retry.
- Lỗi hệ thống.
- Offline.
- An toàn kế toán.

Số ca kiểm thử ERP thực tế đã chạy: 0.

### 9.16. Giới hạn tài nguyên

- Ưu tiên CPU.
- Mục tiêu train mỗi fold dưới 5 phút.
- Mục tiêu suy luận mỗi kịch bản dưới 2 giây.
- Xem xét Laravel Queue.
- Không sử dụng API AI bên ngoài.

Chưa đo runtime.
Chưa xác minh thực thi offline bằng network trace.

### 9.17. Manifest

Đã tạo template gồm 15 trường:

- dataset_name.
- source_url.
- license.
- collected_at.
- time_range_start.
- time_range_end.
- num_series.
- min_weeks_per_series.
- raw_row_count.
- clean_row_count.
- dropped_row_count.
- drop_reasons.
- rolling_folds.
- final_test_range.
- files_sha256.

Chưa tạo manifest chính thức.
Chưa có giá trị manifest được xác minh.

### 9.18. Sản phẩm

- configs/experiment_design.json
- configs/model_search_space.json
- configs/baseline_ablation_spec.json
- configs/evaluation_spec.json
- configs/abstention_policy.json
- configs/runtime_budget.json
- configs/manifest_cash_forecast.template.json
- docs/model_experiment_design.md
- docs/baseline_design.md
- docs/ablation_design.md
- docs/experiment_matrix.csv
- docs/experiment_feasibility_report.csv
- docs/evaluation_plan.md
- docs/metric_registry.csv
- docs/hard_case_test_plan.md
- docs/error_analysis_template.csv
- docs/integration_test_plan.csv
- docs/g0_g1_readiness_report.md

### 9.19. Kết luận

Hoàn thành thiết kế thực nghiệm và đánh giá.

Chưa huấn luyện, chưa tính metric thực tế,
chưa chạy ablation và chưa kiểm thử tích hợp ERP.

---

## GĐ10. TỔNG KIỂM TRA VÀ HOÀN THIỆN BÁO CÁO

### 10.1. Kết quả tổng kiểm tra đã thực hiện

Bảng sau phản ánh lần kiểm tra GĐ10.1 trước đây,
không phải một lần chạy lại toàn bộ kiểm thử hiện tại.

| Nội dung | Kết quả lịch sử |
|---|---:|
| File điều kiện đầu vào | 72/72 |
| File được kiểm kê | 201 |
| File Python kiểm tra cú pháp | 33/33 |
| File JSON kiểm tra cú pháp | 15/15 |
| File CSV kiểm tra cấu trúc | 92/92 |
| Dòng CSV được kiểm tra | 11.796 |
| Kiểm tra số lượng bản ghi | 21/21 |
| Unit test | 40/40 |
| Phương trình dòng tiền | 4.006/4.006 |
| SHA256 lịch sử | 40/40 |
| File cũ được bảo vệ | 198/198 |
| Tổng tiêu chí | 76 |
| PASS | 72 |
| REVIEW | 4 |
| FAIL | 0 |

Trạng thái lần kiểm tra: PASS_WITH_REVIEW.

### 10.2. Quản lý phiên bản

Việc đồng bộ và công bố mã nguồn đang được hoãn
theo quyết định của TV5.

Không thực hiện stage, commit, push hoặc đồng bộ remote
trong quá trình tạo báo cáo này.

### 10.3. Tổng hợp sản phẩm GĐ10

Lần tạo hồ sơ trước đây đã sinh 13 sản phẩm.

Hai tài liệu phụ trợ đã được người thực hiện loại bỏ
khỏi phạm vi hồ sơ hiện tại.

Báo cáo này không yêu cầu khôi phục hai tài liệu đó.

11 sản phẩm GĐ10 được giữ lại:

| File | Nội dung |
|---|---|
| scripts/verify_week1_deliverables.py | Kiểm tra sản phẩm |
| scripts/build_week1_report.py | Tạo hồ sơ |
| scripts/audit_week1_completion.py | Kiểm tra hồ sơ |
| docs/week1_file_inventory.csv | Kiểm kê file |
| docs/week1_verification_checklist.csv | Checklist kiểm tra |
| docs/week1_verification_summary.csv | Tổng hợp kết quả |
| docs/week1_deliverables.csv | Danh mục sản phẩm |
| docs/week1_blockers.csv | Vấn đề tồn đọng |
| docs/week1_completion_report.md | Báo cáo kỹ thuật |
| docs/g0_review_request.md | Hồ sơ xin duyệt G0 |
| reports/TV5_week1_report.md | Báo cáo Leader |

Báo cáo tổng hợp này là sản phẩm bổ sung thứ 12
trong nhóm hồ sơ GĐ10 được giữ lại.

Các file kiểm kê và kết quả kiểm tra lịch sử được giữ nguyên.
Chúng có thể còn ghi nhận các sản phẩm đã được loại bỏ.

### 10.4. Rà soát nội dung báo cáo

Đã chuẩn hóa các nội dung:

- Mã nhiệm vụ và luồng nghiệp vụ.
- Phạm vi dữ liệu pilot.
- Tính độc lập của chuỗi tài khoản.
- Trạng thái số dư tái dựng.
- Trạng thái đặc trưng.
- Trạng thái mẫu huấn luyện.
- Trạng thái thực nghiệm.
- Phân biệt unit test và integration test.
- Phân biệt metric thiết kế và metric thực tế.
- Phân biệt manifest template và manifest chính thức.
- Trạng thái G0 và G1.
- Các hạn chế chưa giải quyết.

Số liệu chính được đối chiếu với các CSV local hiện có.

Số liệu lịch sử chi tiết được tổng hợp từ kết quả
đã ghi nhận trong quá trình thực hiện GĐ1-GĐ10.

Việc đọc và xác nhận thủ công toàn bộ nội dung
của người thực hiện vẫn đang chờ hoàn tất.

### 10.5. Hoàn thiện tiếng Việt

Báo cáo sử dụng tiếng Việt có dấu và mã hóa UTF-8.

Thuật ngữ tiếng Anh được giữ lại khi cần thống nhất
với mã nguồn và tài liệu kỹ thuật.

### 10.6. Kiểm tra hiện tại

| Nội dung | Kết quả |
|---|---:|
| File minh chứng bắt buộc | 84 |
| Sản phẩm GĐ10 cũ còn giữ lại | 11/11 |
| Tài liệu phụ trợ loại khỏi phạm vi | 2 |
| Trường tổng hợp GĐ10 lịch sử đối chiếu được | 11 |
| Trường lịch sử cần rà soát ánh xạ | 0 |
| File hiện có đưa vào phạm vi bảo vệ | 209 |

Lần tạo báo cáo này không chạy lại toàn bộ unit test,
không tạo lại dữ liệu pilot và không cập nhật kiểm kê lịch sử.

### 10.7. Nội dung còn cần rà soát

- Tái tạo môi trường độc lập.
- Kiểm tra thông tin nhạy cảm.
- Xác minh giấy phép dataset.
- Xác nhận nội dung báo cáo.
- Quyết định G0 và G1.
- Đồng bộ và công bố mã nguồn đang hoãn.

### 10.8. Kết luận

Đã hoàn thành tổng kiểm tra tự động trước đây
và tổng hợp nội dung báo cáo chi tiết bằng tiếng Việt.

Trạng thái: PASS_WITH_REVIEW.

---

## TỔNG HỢP KẾT QUẢ TUẦN 1

### A. Kết quả định lượng

| Nội dung | Kết quả |
|---|---:|
| Dataset khảo sát | 3 |
| Bảng Berka | 8 |
| Giao dịch Berka | 1.056.320 |
| Tài khoản pilot | 20 |
| Dòng dữ liệu tuần | 4.814 |
| Tuần quan sát | 4.006 |
| Tuần không quan sát | 808 |
| Tuần số dư có điều kiện | 3.619 |
| Bản ghi ánh xạ schema | 58 |
| Unit test đã PASS | 40 |
| Đặc trưng thiết kế | 110 |
| Đặc trưng AR/AP | 35 |
| Tiêu chí leakage | 15 |
| Validation folds | 3 |
| Final test pilot | 1 |
| Phương pháp thực nghiệm | 5 |
| Tổ hợp thực nghiệm | 60 |
| Chỉ số đánh giá | 12 |
| Lát cắt đánh giá | 12 |
| Seed đề xuất | 3 |
| Hard-case designs | 6 |
| Vị trí phân tích lỗi | 20 |
| Kịch bản tích hợp | 30 |
| Trường manifest template | 15 |

### B. Trạng thái từng giai đoạn

| Giai đoạn | Trạng thái |
|---|---|
| GĐ1 | Hoàn thành phần local, còn rà soát |
| GĐ2 | Hoàn thành khảo sát, chờ phê duyệt |
| GĐ3 | Hoàn thành kiểm tra pilot |
| GĐ4 | Hoàn thành xây dựng dữ liệu pilot |
| GĐ5 | Hoàn thành khảo sát số dư có điều kiện |
| GĐ6 | Hoàn thành thiết kế và unit test |
| GĐ7 | Hoàn thành thiết kế đặc trưng |
| GĐ8 | Hoàn thành thiết kế chia tập |
| GĐ9 | Hoàn thành thiết kế thực nghiệm |
| GĐ10.1 | PASS_WITH_REVIEW |
| GĐ10.2 | Chủ động hoãn |
| GĐ10.3 | Đã tổng hợp báo cáo, chờ xác nhận |

### C. Trạng thái readiness

| Trạng thái | Số lượng |
|---|---:|
| Hoàn thành thiết kế | 6 |
| Bị chặn | 11 |
| Chờ phê duyệt | 7 |
| Chờ triển khai | 3 |
| Tổng cộng | 27 |

Có 21 tiêu chí chưa hoàn thành đầy đủ.

Chi tiết được lưu trong docs/week1_blockers.csv
và docs/g0_g1_readiness_checklist.csv.

### D. Hạn chế quan trọng

1. Chưa xác minh đầy đủ quyền sử dụng dataset.
2. Chưa xác minh 20 doanh nghiệp độc lập.
3. Chưa xác minh đơn vị tiền tệ.
4. Thiếu lịch sử AR/AP tại cutoff.
5. Thiếu bằng chứng point-in-time.
6. Số dư chưa được xác minh độc lập.
7. Horizon 12 tuần thiếu cửa sổ đánh giá.
8. Final test chưa được xác nhận là untouched holdout.
9. Chưa có feature matrix được phê duyệt.
10. Chưa có bộ dữ liệu chính thức được phê duyệt.
11. Chưa huấn luyện mô hình.
12. Chưa tính metric thực tế.
13. Chưa kiểm thử tích hợp ERP.
14. Chưa đo runtime và xác minh offline.
15. Chưa hoàn thành rà soát thông tin nhạy cảm.
16. Chưa có quyết định G0 và G1.

### E. Trạng thái phê duyệt

| Nội dung | Trạng thái |
|---|---|
| G0 | PENDING |
| G1 | PENDING |
| Mẫu huấn luyện được xác minh | 0 |
| Feature được phê duyệt | 0 |
| Official manifest | FALSE |
| Model trained | FALSE |
| Metrics computed | FALSE |
| Bootstrap executed | FALSE |
| Runtime measured | FALSE |
| Offline execution verified | FALSE |
| Thực nghiệm đã thực hiện | 0 |
| Hard case thực tế đã xác minh | 0 |
| Lỗi mô hình thực tế đã phân tích | 0 |
| Kiểm thử tích hợp đã thực hiện | 0 |
| Training authorization | FALSE |

---

## TÀI LIỆU YÊU CẦU VÀ NGUỒN THAM KHẢO

Tài liệu dự án:

- AI_REQUIREMENTS_STANDARD.md
- Modules/Accounting/REQUIREMENTS.md
- Modules/Accounting/AI/cash_forecast/experiment_protocol.md
- Modules/Accounting/AI/cash_forecast/data_schema_and_sources.md

Nguồn dataset đã khảo sát:

- Berka Financial Dataset:
  https://relational.fel.cvut.cz/dataset/Financial

- Barnet Financial Invoices and Late Payments:
  https://open.barnet.gov.uk/dataset/financial-invoices-late-payments-2g58n

- Mendeley Dataset:
  https://data.mendeley.com/datasets/28rbmvwsm9/1

Các liên kết được ghi nhận từ hồ sơ khảo sát.
Không mặc định các liên kết là bằng chứng đầy đủ
về giấy phép của bản dữ liệu local.

---

## PHỤ LỤC. DANH SÁCH MINH CHỨNG HIỆN CÓ

Danh sách dưới đây được tạo từ các file thực sự tồn tại
và không rỗng tại thời điểm xây dựng báo cáo.

| STT | File minh chứng | Dung lượng byte |
|---:|---|---:|
| 1 | ../../../../AI_REQUIREMENTS_STANDARD.md | 23217 |
| 2 | ../../REQUIREMENTS.md | 37929 |
| 3 | .gitignore | 706 |
| 4 | configs/abstention_policy.json | 982 |
| 5 | configs/baseline_ablation_spec.json | 3018 |
| 6 | configs/evaluation_spec.json | 1863 |
| 7 | configs/experiment_design.json | 4113 |
| 8 | configs/feature_spec.json | 1319 |
| 9 | configs/input_contract.schema.json | 2978 |
| 10 | configs/manifest_cash_forecast.template.json | 670 |
| 11 | configs/model_search_space.json | 1146 |
| 12 | configs/output_contract.schema.json | 6119 |
| 13 | configs/runtime_budget.json | 792 |
| 14 | configs/temporal_split_spec.json | 2694 |
| 15 | data/processed/weekly_balance_candidates.csv | 897465 |
| 16 | data/processed/weekly_cashflow_candidates.csv | 427856 |
| 17 | data_schema_and_sources.md | 6491 |
| 18 | docs/ablation_design.md | 1398 |
| 19 | docs/ar_ap_feature_design.md | 1818 |
| 20 | docs/balance_audit_summary.csv | 919 |
| 21 | docs/balance_reconstruction_report.md | 4983 |
| 22 | docs/balance_reconstruction_summary.csv | 356 |
| 23 | docs/balance_target_feasibility.md | 4773 |
| 24 | docs/barnet_assessment.md | 8431 |
| 25 | docs/baseline_design.md | 1387 |
| 26 | docs/berka_assessment.md | 3712 |
| 27 | docs/berka_inventory.csv | 721 |
| 28 | docs/berka_primary_key_report.csv | 392 |
| 29 | docs/berka_transaction_semantics.md | 5325 |
| 30 | docs/calendar_feature_design.md | 1014 |
| 31 | docs/candidate_accounts.csv | 3548 |
| 32 | docs/contract_validation_summary.csv | 1312 |
| 33 | docs/data_cleaning_policy.md | 9010 |
| 34 | docs/data_quality_report.md | 12151 |
| 35 | docs/dataset_comparison.md | 11131 |
| 36 | docs/dataset_license_review.md | 10838 |
| 37 | docs/dataset_selection_proposal.md | 9902 |
| 38 | docs/error_analysis_template.csv | 1246 |
| 39 | docs/evaluation_plan.md | 2083 |
| 40 | docs/evaluation_readiness_summary.csv | 891 |
| 41 | docs/experiment_design_summary.csv | 1102 |
| 42 | docs/experiment_matrix.csv | 7865 |
| 43 | docs/feature_availability_report.csv | 12959 |
| 44 | docs/feature_registry.csv | 26209 |
| 45 | docs/g0_g1_readiness_checklist.csv | 2592 |
| 46 | docs/g0_g1_readiness_report.md | 1603 |
| 47 | docs/g0_review_request.md | 2162 |
| 48 | docs/hard_case_test_plan.md | 1071 |
| 49 | docs/horizon_eligibility_report.md | 1732 |
| 50 | docs/horizon_eligibility_summary.csv | 1823 |
| 51 | docs/input_contract.md | 3604 |
| 52 | docs/integration_contract.md | 2160 |
| 53 | docs/integration_test_plan.csv | 3775 |
| 54 | docs/leakage_audit_report.md | 1184 |
| 55 | docs/leakage_control_policy.md | 2140 |
| 56 | docs/mendeley_assessment.md | 11542 |
| 57 | docs/model_experiment_design.md | 1836 |
| 58 | docs/output_contract.md | 3563 |
| 59 | docs/requirement_traceability.csv | 2109 |
| 60 | docs/schema_field_mapping.csv | 10243 |
| 61 | docs/series_selection_policy.md | 5888 |
| 62 | docs/split_reproducibility_hashes.csv | 5537 |
| 63 | docs/split_reproducibility_report.md | 1395 |
| 64 | docs/temporal_split_calendar.csv | 590 |
| 65 | docs/temporal_split_design.md | 1854 |
| 66 | docs/time_series_feature_design.md | 1772 |
| 67 | docs/week1_blockers.csv | 1918 |
| 68 | docs/week1_completion_report.md | 4908 |
| 69 | docs/week1_deliverables.csv | 26639 |
| 70 | docs/week1_file_inventory.csv | 25776 |
| 71 | docs/week1_verification_checklist.csv | 5343 |
| 72 | docs/week1_verification_summary.csv | 855 |
| 73 | docs/weekly_aggregation_policy.md | 6072 |
| 74 | docs/weekly_cashflow_build_summary.csv | 1097 |
| 75 | docs/weekly_cashflow_feasibility.md | 6642 |
| 76 | docs/weekly_cashflow_reconciliation_summary.csv | 586 |
| 77 | experiment_protocol.md | 11178 |
| 78 | reports/TV5_week1_report.md | 1135 |
| 79 | requirements.txt | 116 |
| 80 | scripts/audit_week1_completion.py | 8861 |
| 81 | scripts/build_week1_report.py | 22954 |
| 82 | scripts/verify_week1_deliverables.py | 21853 |
| 83 | src/contract_validator.py | 13561 |
| 84 | tests/test_contract_validator.py | 8976 |

---

## KẾT LUẬN CHUNG

Trong tuần 1, TV5 đã xây dựng nền tảng kỹ thuật
phục vụ chức năng dự báo dòng tiền ACC-AI-02.

Đã thực hiện khảo sát ba nguồn dữ liệu,
kiểm tra chất lượng Berka, xây dựng dòng tiền theo tuần,
khảo sát số dư, thiết kế hợp đồng dữ liệu,
thiết kế đặc trưng, chia tập theo thời gian,
thiết kế thực nghiệm và tổng kiểm tra sản phẩm.

Kết quả kiểm tra local cho thấy các sản phẩm
trong phạm vi đã kiểm tra có tính nhất quán
với hồ sơ thiết kế và dữ liệu pilot.

Các vấn đề về giấy phép, chuỗi độc lập,
lịch sử công nợ, số dư, point-in-time và horizon
vẫn cần được giải quyết và phê duyệt.

Báo cáo không xác nhận mô hình đã đạt yêu cầu độ chính xác
hoặc đã được tích hợp thành công vào ERP.

Trạng thái cuối cùng: PASS_WITH_REVIEW.

Người thực hiện: TV5.

Xác nhận nội dung báo cáo: PENDING.

Quyết định G0: PENDING.

Quyết định G1: PENDING.

Training authorization: FALSE.
