# BÁO CÁO TIẾN ĐỘ TUẦN 1 – THÀNH VIÊN 4

## ACC-AI-01 – BANK RECONCILIATION RANKING

| Thông tin | Nội dung |
|---|---|
| Đồ án | ERP.Core |
| Module | Accounting |
| Thành viên | Thành viên 4 |
| Mã chức năng | ACC-AI-01 |
| Main Flow | ACC-MF-06 |
| Truy vết | ACC-FR-06 → ACC-MF-06 → ACC-AC-06 |
| Phiên bản | 1.1 |
| Ngày lập | 25/12/2026 |
| Trạng thái | Draft – Pending G0 |

## 1. Mục tiêu và phạm vi

Nhiệm vụ của thành viên 4 là chuẩn bị dữ liệu
cho chức năng xếp hạng phương án đối soát ngân hàng.

Chức năng hướng đến việc tìm kiếm và xếp hạng
các nhóm ứng viên phù hợp với dòng sao kê,
hỗ trợ kế toán xem xét phương án đối soát.

Trong tuần 1, công việc tập trung vào khảo sát,
làm sạch, chuẩn hóa dữ liệu, xây dựng hướng dẫn
gán nhãn, phân tích tính khả thi, chuẩn bị phương án
chia tập và quản lý tính toàn vẹn của dữ liệu.

Chưa thực hiện huấn luyện mô hình hoặc tích hợp
chức năng vào ERP.Core.

## 2. Thiết lập môi trường làm việc

Các công việc đã thực hiện:

- Fork repository của nhóm.
- Clone repository về máy cá nhân.
- Tạo nhánh phát triển riêng.
- Thiết lập môi trường Python ảo.
- Cài đặt các thư viện xử lý dữ liệu.
- Tổ chức thư mục chương trình và tài liệu.

| Thành phần | Thông tin |
|---|---|
| Hệ điều hành | Windows |
| Python | 3.13.5 |
| Pandas | 3.1.2 |
| Thư viện bổ sung | NumPy, Matplotlib |
| Công cụ | Visual Studio Code |
| Quản lý mã nguồn | Git và GitHub |
| Nhánh phát triển | feat/accounting-ACC-AI-01-bank-reconciliation |

## 3. Khảo sát nguồn dữ liệu

### 3.1. BenchRec

BenchRec được lựa chọn làm nguồn chính do có
quy mô lớn và nhiều dạng nhóm đối soát.

Nguồn:

https://www.kaggle.com/datasets/benchmarkteam/benchrec-real-world-cash-reconciliation-dataset

Phiên bản: Cash v1.0.

| Nội dung | Train | Eval |
|---|---:|---:|
| Tổng số dòng | 149854 | 69171 |
| Side A | 80879 | 37123 |
| Side B | 68975 | 32048 |

Tập Train có 56074 nhóm matchId.

Giấy phép CC BY 4.0 đang được đối chiếu.
Quyền sử dụng gắn trực tiếp với dataset vẫn
cần được xác minh đầy đủ.

### 3.2. MoteML

MoteML được lựa chọn làm nguồn bổ sung để khảo sát
thông tin hóa đơn, nhà cung cấp và đối soát một–nhiều.

Nguồn:

https://huggingface.co/datasets/moteml/match-payment-bench

| Nội dung | Baton Rouge | Urbana | Tổng |
|---|---:|---:|---:|
| Khoản thanh toán | 2116 | 370 | 2486 |
| Dòng sao kê tái dựng | 2116 | 370 | 2486 |
| Bản ghi hóa đơn | 5165 | 555 | 5720 |
| Bản ghi đáp án | 2116 | 370 | 2486 |

Nguồn thanh toán được lấy từ dữ liệu công khai
của chính quyền địa phương tại Mỹ.

Dòng sao kê và trạng thái hóa đơn mở được tái dựng,
không phải toàn bộ dữ liệu ngân hàng nguyên bản.

Giấy phép khai báo là public-domain-and-cc-by.
Phiên bản và phạm vi giấy phép cần xác minh thêm.

Hai nguồn được xử lý riêng biệt, không ghép
giao dịch của nguồn này với đáp án của nguồn khác.

## 4. Data Cleaning

Các bước làm sạch gồm:

- Kiểm tra giá trị thiếu.
- Kiểm tra dòng trùng lặp.
- Kiểm tra khóa định danh.
- Kiểm tra định dạng ngày và số tiền.
- Kiểm tra mã tiền tệ.
- Đánh dấu bản ghi cần xem xét.

| Chỉ tiêu | BenchRec | MoteML |
|---|---:|---:|
| Số dòng ban đầu | 251073 | 13178 |
| Số dòng sau xử lý | 251073 | 13178 |
| Số dòng cần xem xét | 212 | 0 |
| Số dòng bị loại | 0 | 0 |

Dữ liệu gốc được lưu riêng biệt và không ghi đè.

Không tự động điền các giá trị nghiệp vụ còn thiếu
khi chưa có căn cứ xác minh.

Kết quả kiểm tra định dạng không đồng nghĩa
dữ liệu đã hợp lệ hoàn toàn về nghiệp vụ kế toán.

## 5. Phân tích khám phá dữ liệu (EDA)

### 5.1. Phân bố số tiền giao dịch

![Transaction amount distribution](figures/01_amount_distribution.png)

Tập Train của BenchRec gồm 149.854 bản ghi, trong đó Side A có 80.879 bản ghi và Side B có 68.975 bản ghi.

| Thống kê | Giá trị ghi nhận |
|---|---:|
| Q1 | 108.932,25 |
| Median | 1.194.100,00 |
| Q3 | 29.668.400,00 |

Do số tiền có phạm vi biến động lớn, phép biến đổi log10(1 + absolute amount) được sử dụng để trực quan hóa phân bố.

Hai phía giao dịch có hình dạng phân bố tương đối tương đồng. Một vùng tập trung lớn xuất hiện gần khoảng log từ 7,5 đến 7,9. Nguyên nhân của hiện tượng này cần được kiểm tra thêm thông qua tần suất giá trị lặp lại và tài liệu mô tả dữ liệu nguồn.

Kết quả cho thấy số tiền là một đặc trưng cần khảo sát, nhưng không nên sử dụng làm điều kiện duy nhất để xác định giao dịch đối soát. Đơn vị và phương pháp biến đổi số tiền của dữ liệu nguồn vẫn cần được xác minh.

### 5.2. Độ bao phủ tiền tệ

Toàn bộ 149.854 bản ghi trong tập Train của BenchRec có mã tiền tệ USD.

Dữ liệu hiện tại có độ bao phủ một loại tiền tệ, do đó chưa đủ cơ sở để đánh giá khả năng xử lý các trường hợp đối soát sai loại tiền hoặc giao dịch đa tiền tệ.

Mã tiền tệ vẫn cần được duy trì trong schema và sử dụng trong bước kiểm tra tính hợp lệ của ứng viên đối soát.

### 5.3. Cấu trúc nhóm đối soát

![Recorded matching groups](figures/03_matching_group_types.png)

Từ trường matchId, xác định được 56.074 nhóm giao dịch đã được ghi nhận trong tập Train.

| Cấu trúc | Số nhóm | Tỷ lệ |
|---|---:|---:|
| One A – One B | 47.024 | 83,86% |
| One A – Many B | 334 | 0,60% |
| Many A – One B | 1.164 | 2,08% |
| Many A – Many B | 3.458 | 6,17% |
| Incomplete group | 4.094 | 7,30% |

Nhóm một–một chiếm phần lớn dữ liệu. Tuy nhiên, sự xuất hiện của các nhóm nhiều giao dịch cho thấy cần xem xét khả năng xây dựng ứng viên theo nhóm thay vì chỉ ghép từng giao dịch riêng lẻ.

Các nhóm không đầy đủ và nhóm nhiều–nhiều cần được đánh giá riêng trước khi đưa vào phạm vi thực nghiệm. Cấu trúc nhóm ghi nhận chưa đồng nghĩa với ground truth đã được xác minh.

### 5.4. Mức độ đầy đủ của target

Trong 68.975 bản ghi Side B thuộc tập Train, có 67.740 bản ghi chứa targetAllocation và 1.235 bản ghi chưa có target.

Tỷ lệ target hiện diện đạt 98,21%. Tuy nhiên, đây chỉ là tỷ lệ đầy đủ của trường dữ liệu, không phản ánh độ chính xác của nhãn.

Các bản ghi thiếu target được giữ lại để xem xét, không tự động gán thành nhãn âm hoặc trường hợp không có giao dịch phù hợp.

### 5.5. Quy mô nhóm hóa đơn

![Recorded invoice groups](figures/05_invoice_group_size.png)

MoteML cung cấp thông tin tham chiếu cho 2.486 khoản thanh toán thuộc hai khu vực Baton Rouge và Urbana.

| Số hóa đơn được ghi nhận | Số khoản thanh toán | Tỷ lệ |
|---|---:|---:|
| 1 hóa đơn | 1.844 | 74,18% |
| 2–5 hóa đơn | 486 | 19,55% |
| Từ 6 hóa đơn trở lên | 156 | 6,28% |
| Không có ID tham chiếu | 0 | 0,00% |

Có tổng cộng 642 khoản thanh toán liên quan đến nhiều hóa đơn, chiếm khoảng 25,82%.

Tỷ lệ thanh toán nhiều hóa đơn tại Baton Rouge là 26,4%, trong khi Urbana là 22,7%. Nhóm lớn nhất được ghi nhận tại Baton Rouge gồm 106 hóa đơn và tại Urbana gồm 13 hóa đơn.

Kết quả này hỗ trợ việc khảo sát trường hợp đối soát một–nhiều. Tuy nhiên, các nhóm có kích thước lớn cũng đặt ra vấn đề về số lượng tổ hợp ứng viên và chi phí tính toán.

Trong bước kiểm tra tham chiếu trước đó, một nhóm tại Baton Rouge được phát hiện thiếu hóa đơn tương ứng. Vì vậy, việc có đầy đủ ID trong answer key không đảm bảo toàn bộ nhóm hóa đơn đã hợp lệ.

### 5.6. Chênh lệch ngày ghi nhận

| Chênh lệch ngày | Số khoản thanh toán | Tỷ lệ |
|---|---:|---:|
| 0 ngày | 631 | 25,38% |
| 1 ngày | 654 | 26,31% |
| 2 ngày | 591 | 23,77% |
| 3 ngày | 610 | 24,54% |

Chênh lệch ngày trung bình khoảng 1,47 ngày.

Kết quả hỗ trợ việc khảo sát đặc trưng chênh lệch ngày trong quá trình xếp hạng ứng viên đối soát.

Do ngày ghi nhận ngân hàng trong benchmark được tái dựng, phân bố này không đại diện cho thời gian xử lý thực tế của ngân hàng và không được sử dụng trực tiếp để thiết lập quy tắc nghiệp vụ cho hệ thống.

### 5.7. Định hướng sử dụng kết quả phân tích

| Phát hiện | Định hướng xử lý |
|---|---|
| Số tiền có phạm vi biến động lớn | Khảo sát đặc trưng chênh lệch và phương pháp chuẩn hóa |
| Dữ liệu BenchRec Train chỉ có USD | Duy trì kiểm tra tính tương thích tiền tệ |
| Nhóm đối soát một–một chiếm ưu thế | Xây dựng ứng viên một–một |
| Có các nhóm thanh toán nhiều hóa đơn | Khảo sát ứng viên một–nhiều |
| Một số target chưa đầy đủ | Duy trì trạng thái unknown và xác minh nhãn |
| Có chênh lệch ngày ghi nhận | Khảo sát đặc trưng chênh lệch ngày |
| Có nhóm đối soát phức tạp | Xác định phạm vi và giới hạn nhóm ứng viên |

Các định hướng trên là đề xuất phục vụ thiết kế thực nghiệm, chưa phải quy tắc nghiệp vụ đã được phê duyệt.

## 6. Data Transformation và ETL

### 6.1. BenchRec

| Bảng sau chuẩn hóa | Số dòng |
|---|---:|
| Side A | 80879 |
| Side B | 68975 |
| Bảng tham chiếu | 149854 |

Các trường liên quan đến kết quả đối soát
được tách khỏi bảng giao dịch.

Kết quả kiểm tra:

- Side A thiếu transaction attributes tại 3 dòng.
- Side B thiếu transaction attributes tại 11689 dòng.
- Side B thiếu target tại 1235 dòng.
- Không phát hiện trường bắt buộc bị thiếu
  trong hai bảng giao dịch đã chuẩn hóa.

| Phía | Debit | Credit |
|---|---|---|
| Side A | Âm | Dương |
| Side B | Dương | Âm |

Hai phía có quy ước dấu khác nhau.
Vai trò nghiệp vụ chính xác vẫn cần xác minh.

### 6.2. MoteML

| Bảng sau chuẩn hóa | Số dòng |
|---|---:|
| bank_transactions | 2486 |
| ledger_invoices | 5720 |
| payment_references | 2486 |
| matching_references | 2486 |

Khóa định danh được xây dựng từ nguồn,
khu vực và khóa nghiệp vụ tương ứng.

Các trường currency và open_amount chưa được
xác minh nên giữ ở trạng thái chưa xác định.

Không mặc định số dư mở bằng số tiền hóa đơn.

## 7. Ground Truth và kiểm tra nghiệp vụ

![Phân bố tham chiếu](figures/07_reference_distribution.png)

BenchRec: 37.678 tham chiếu khớp duy nhất, 23.384 mơ hồ, 6.678 dạng nhóm tiềm năng, 1.235 chưa xác định (kiểm tra khớp chuỗi ban đầu). MoteML: 2.485/2.486 nhóm đủ tham chiếu và nhất quán tổng tiền; một nhóm thiếu hóa đơn, không phải no-match.

### 7.1. Phân giải tham chiếu và kiểm tra nghiệp vụ

| Chỉ tiêu BenchRec | Số lượng |
|---|---:|
| Target đơn | 61.062 |
| Target dạng nhóm | 6.678 |
| Target chưa xác định | 1.235 |
| Tham chiếu phân giải duy nhất toàn cục | 41.320 |
| Allocation còn mơ hồ | 26.420 |
| Tham chiếu phân giải theo nhóm lịch sử | 51.897 |
| Vượt qua kiểm tra nghiệp vụ sơ bộ V2 | 44.941 |
| Cần xem xét thêm | 6.956 |

Quy tắc dấu số tiền ban đầu không phù hợp với
phần lớn dữ liệu quan sát.

Sau khi chẩn đoán, sử dụng giả thuyết thực nghiệm:

amount_difference = abs(bank_amount - ledger_total)

Quy tắc này chưa được phê duyệt chính thức.

Số dư mở, lịch sử phân bổ và cutoff nghiệp vụ
vẫn cần xác minh.

## 8. Candidate Generation

Mẫu khảo sát gồm 948 context one-to-one và
52 context one-to-many.

Mẫu được lựa chọn có điều kiện theo tham chiếu lịch sử,
không phải mẫu kiểm thử độc lập.

| Chỉ tiêu | V1 | V2 |
|---|---:|---:|
| Context | 1.000 | 1.000 |
| Candidate Objects | 29.990 | 30.000 |
| Candidate đơn | 20.000 | 20.000 |
| Candidate nhóm | 9.990 | 10.000 |
| Reference Coverage | 94,8% | 94,9% |
| One-to-one Coverage | 100% | 100% |
| One-to-many Coverage | 0/52 | 1/52 |
| Reference Hit@3 | 93,9% | 94,0% |
| Reference Hit@5 | 94,2% | 94,3% |
| MRR khảo sát | 0,930179 | 0,930513 |

![Candidate Generation Comparison](figures/09_candidate_generation_comparison.png)

**Nhận xét:**

V2 cho phép thành viên nhóm khác dấu và có số tiền
lớn hơn giao dịch ngân hàng.

Reference Coverage tăng từ 94,8% lên 94,9%,
tương đương tăng 0,1 điểm phần trăm.

Khả năng sinh candidate one-to-many vẫn còn hạn chế,
chỉ tìm được 1 trong 52 tham chiếu nhóm.

Kết quả không phải độ chính xác mô hình,
không phải kết quả baseline chính thức.

## 9. Phân bố nhãn dự thảo

| Trạng thái | Số lượng |
|---|---:|
| Historical Positive Candidate | 949 |
| Negative Review Candidate | 25.117 |
| Hard Negative Review Candidate | 2.033 |
| Unknown Reference Not In Pool | 1.530 |
| Unknown Partial Reference | 371 |
| Tổng | 30.000 |

![Draft Label Distribution](figures/10_draft_label_distribution.png)

Tỷ lệ Hard Negative cần xem xét là khoảng 7,49%
trên tổng số Negative cần xem xét.

Cách tính:

2.033 / (25.117 + 2.033) x 100 = 7,49%.

Chưa có Positive, Negative hoặc Hard Negative
được xác minh nghiệp vụ.

Tổng Verified Labeled Pairs hiện tại bằng 0.

Không sử dụng trạng thái tham chiếu dự thảo để
thay thế nhãn chính thức.

## 10. Hard Cases và No-match

| Trường hợp | Bằng chứng | Trạng thái |
|---|---|---|
| Phí ngân hàng | Chưa xác định | NOT_VERIFIED |
| Cùng tiền, khác đối tượng | 416 candidate BenchRec; 235 nhóm MoteML | REVIEW_REQUIRED |
| Gộp hóa đơn | 52 context BenchRec; 642 tham chiếu MoteML | PRELIMINARY |
| Sai tiền tệ | Chưa có bằng chứng phù hợp | NOT_VERIFIED |
| Thiếu ledger | Một tham chiếu MoteML không đầy đủ | INCOMPLETE_REFERENCE |
| No-match | 1.235 target BenchRec chưa xác định | UNKNOWN_TARGET |
| Kết hợp điều kiện khó | 4.632 context cần xem xét nhiều điều kiện | REVIEW_REQUIRED |

Không đồng nhất dữ liệu thiếu với No-match.

Các trường hợp cùng số tiền mới là bằng chứng
cần kiểm tra, chưa phải Hard Negative đã xác minh.

Số No-match Context đã xác minh bằng 0.

## 11. Group Split và Data Leakage

### BenchRec

Phân chia theo nhóm liên kết context và ledger,
sử dụng Union-Find.

Tổng số nhóm liên kết: 547.

| Split | Context | Candidate | Component |
|---|---:|---:|---:|
| Draft Train | 700 | 21.000 | 384 |
| Draft Validation | 150 | 4.500 | 81 |
| Draft Test | 150 | 4.500 | 82 |
| Tổng | 1.000 | 30.000 | 547 |

### MoteML

Phân chia sơ bộ theo tên đối tượng chuẩn hóa.

| Split | Context |
|---|---:|
| Draft Train | 1.739 |
| Draft Validation | 373 |
| Draft Test | 373 |
| Tổng | 2.485 |

![Draft Group Split Distribution](figures/11_draft_group_split_distribution.png)

| Kiểm tra | Số phép kiểm tra | Overlap |
|---|---:|---:|
| BenchRec | 21 | 0 |
| MoteML | 9 | 0 |
| Tổng | 30 | 0 |

Random seed: 42.

Chưa xác minh đầy đủ entity alias, văn bản gần trùng,
số dư mở và các nguy cơ leakage ngoài phạm vi
kiểm tra ID.

MoteML chưa có candidate pool chính thức nên
chưa thể kiểm tra candidate ledger leakage đầy đủ.

Không sử dụng các bản chia dự thảo làm tập
kiểm thử độc lập cuối cùng.

## 12. Dataset Manifest và SHA256

Manifest hiện tại:

[Dataset Manifest 0.2](../../data/manifest_bank_reconciliation.json)

| Chỉ tiêu | Kết quả |
|---|---:|
| Manifest Version | 0.2 |
| Schema Version | 0.1 |
| BenchRec Files | 43 |
| MoteML Files | 32 |
| Assessment Files | 6 |
| Tổng file bằng chứng | 81 |
| Đường dẫn riêng biệt | 81 |
| Checksum hợp lệ | 81/81 |
| Checksum Failures | 0 |

Dữ liệu nguồn, dữ liệu trung gian, candidate pool,
nhãn dự thảo và split ID được lưu ngoài repository.

Manifest ghi nhận đường dẫn tương đối, kích thước,
mã băm và thông tin truy vết dữ liệu.

Checksum hợp lệ không thay thế xác minh giấy phép
hoặc kiểm duyệt nghiệp vụ.

## 13. Đối chiếu chỉ tiêu nghiệm thu

| Chỉ tiêu | Yêu cầu | Kết quả | Trạng thái |
|---|---:|---:|---|
| Context | >=500 | 1.000 khảo sát | DRAFT_COUNT_MET |
| Candidate | >=2.000 | 30.000 khảo sát | DRAFT_COUNT_MET |
| Verified Labeled Pairs | >=5.000 | 0 | NOT_MET |
| Official Test Context | >=100 | 0 | NOT_MET |
| Verified Hard Negative | >=30% | Chưa xác định | NOT_MEASURABLE |
| Group Split | Bắt buộc | Hai bản dự thảo | DRAFT_COMPLETED |
| Leakage Audit | Bắt buộc | 30 phép kiểm tra | PARTIAL_CHECKS_PASSED |
| Hard Cases | Bắt buộc | Có ma trận bằng chứng | NOT_VERIFIED |
| No-match | Bắt buộc | 0 xác minh | NOT_VERIFIED |
| Source Rights | Bắt buộc | Đang xác minh | NOT_VERIFIED |
| Manifest | Bắt buộc | 81 checksum hợp lệ | UPDATED |

![Dataset Requirement Readiness](figures/12_dataset_requirement_readiness.png)

Chưa đủ điều kiện xác nhận dataset đạt toàn bộ
yêu cầu nghiệm thu.

## 14. Hồ sơ bàn giao và kiểm thử mã nguồn

31 chương trình được tổ chức thành 14 file, giữ 31 mục CLI. Kiểm tra cú pháp và CLI: 14/14; đối chiếu 67 CSV/JSON đầu ra: 67/67 SHA256 trùng khớp, bao gồm 18 file Cleaning/ETL. Không cộng hai số này. Giữ 8 biểu đồ chính, lưu 4 biểu đồ phụ ngoài repository; số liệu EDA vẫn được trình bày ở mục 5. Manifest không thay đổi.

Hồ sơ gồm 14 Python, 8 PNG, 5 Markdown (bao gồm README), 1 .gitignore và 1 manifest: tổng 29 file dự kiến. Xem [README](../README.md) để chạy lại.

## 15. Hạn chế và nội dung cần Leader xác nhận

- Quyền sử dụng cụ thể của hai nguồn dữ liệu.
- Ngữ nghĩa nghiệp vụ và quy tắc dấu số tiền.
- Số dư mở và lịch sử phân bổ.
- Cutoff chính thức.
- Khả năng sinh nhóm đối soát nhiều ledger.
- Quy trình kiểm duyệt nhãn và người kiểm duyệt.
- Nhãn No-match và Hard Negative.
- Entity mapping và kiểm tra văn bản gần trùng.
- Tập kiểm thử độc lập chính thức.
- Cấu hình thực nghiệm và điều kiện nghiệm thu.

## 16. Kết luận tuần 1

TV4 đã thực hiện khảo sát nguồn dữ liệu, Data Cleaning,
EDA, ETL, phân giải tham chiếu, kiểm tra nghiệp vụ,
Candidate Generation, Label Audit, Group Split,
Data Leakage Audit và Dataset Manifest.

Kết quả khảo sát BenchRec gồm 1.000 context và
30.000 candidate.

MoteML cung cấp 2.485 context đủ tham chiếu để
đưa vào bản chia dữ liệu dự thảo.

Tổng cộng 30 phép kiểm tra trùng ID đã ghi nhận
không phát hiện overlap trong phạm vi kiểm tra.

Manifest 0.2 ghi nhận 81 file bằng chứng,
toàn bộ checksum đều hợp lệ.

Chưa có nhãn nghiệp vụ đã xác minh và chưa có
tập kiểm thử độc lập chính thức.

Trạng thái cuối tuần:

- G0: PENDING.
- G1: NOT_COMPLETED.
- Requirements Satisfied: False.
- Model Training Performed: False.
- Official Baseline Performed: False.
- Integration Performed: False.

Hồ sơ được chuẩn bị để Leader xem xét và xác nhận
các điều kiện cần thiết trước khi thực nghiệm chính thức.
