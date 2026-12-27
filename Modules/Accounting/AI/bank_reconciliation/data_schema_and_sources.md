# DATA SCHEMA AND SOURCES – ACC-AI-01

**Tên chức năng:** Xếp hạng phương án đối soát ngân hàng (Bank Reconciliation Ranking)\
**Module:** Accounting\
**Người phụ trách:** Thành viên 4\
**Truy vết:** ACC-FR-06 → ACC-MF-06 → ACC-AC-06\
**Phiên bản:** 0.2\
**Ngày lập:** 24/12/2026\
**Trạng thái:** Pending G0

## 1. Mục tiêu và phạm vi

Chức năng ACC-AI-01 được xây dựng nhằm hỗ trợ kế toán tìm kiếm và xếp hạng các phương án đối soát giữa dòng sao kê ngân hàng và các bút toán còn mở trong hệ thống ERP.Core.

Dựa trên thông tin số tiền, ngày giao dịch, tiền tệ và diễn giải, mô hình sẽ đánh giá mức độ phù hợp của từng nhóm ứng viên, sau đó trả về tối đa ba phương án để kế toán xem xét.

Phạm vi thực hiện gồm:

- Đối soát một–một và một–nhiều có giới hạn.
- Xếp hạng ứng viên và giải thích kết quả dựa trên dữ liệu.
- Từ chối đề xuất khi không đủ thông tin hoặc không có phương án phù hợp.

Kết quả AI được tích hợp vào ACC-MF-04 dưới dạng đề nghị đối soát. Việc xác nhận và áp dụng kết quả vẫn do kế toán thực hiện sau khi kiểm tra số dư, tiền tệ, quyền và phiên bản dữ liệu.

Tài liệu được xây dựng dựa trên mục 13.1 trong `Modules/Accounting/REQUIREMENTS.md` và các quy định DATA-01 đến DATA-04 trong `AI_REQUIREMENTS_STANDARD.md`.

Tham khảo nghiệp vụ: Microsoft Dynamics 365 Business Central – Reconcile bank accounts with Copilot.

https://learn.microsoft.com/en-us/dynamics365/business-central/bank-reconciliation-with-copilot

## 2. Nguồn dữ liệu

Sau khi khảo sát các bộ dữ liệu liên quan đến bài toán đối soát ngân hàng, nhóm lựa chọn BenchRec làm nguồn chính và MoteML làm nguồn bổ sung.

### 2.1. BenchRec Real-world Cash Reconciliation Dataset

Nguồn: https://www.kaggle.com/datasets/benchmarkteam/benchrec-real-world-cash-reconciliation-dataset/data

Phiên bản: v1.0.

BenchRec cung cấp dữ liệu giao dịch đối soát thực tế đã được xử lý nhằm bảo mật thông tin. Dataset có các trường liên quan đến số tiền, ngày giao dịch, tiền tệ, diễn giải và thông tin phân bổ.

Các file được sử dụng để khảo sát:

- `BenchRec_cash_v1.0_train.csv`
- `BenchRec_cash_v1.0_eval.csv`
- `BenchRec_cash_v1.0_solution.csv`

Các file kết quả dự đoán có sẵn từ bên ngoài
không được sử dụng làm ground truth hoặc đầu
vào thực nghiệm.

BenchRec được chọn làm nguồn chính vì có số lượng giao dịch lớn và nhiều dạng nhóm đối soát khác nhau. Tuy nhiên, giấy phép sử dụng, ý nghĩa chính xác của hai phía A/B và cách biểu diễn allocation vẫn cần được xác minh trước khi huấn luyện.

#### 2.1.1. Giấy phép và quyền sử dụng dữ liệu BenchRec

| Thuộc tính | Nội dung |
|---|---|
| Tên bộ dữ liệu | BenchRec – Real-World Cash Reconciliation Dataset |
| Phiên bản | BenchRec Cash v1.0 |
| Nguồn phân phối | Kaggle – BenchmarkTeam |
| Giấy phép đang đối chiếu | Creative Commons Attribution 4.0 International (CC BY 4.0) |
| Đường dẫn giấy phép | https://creativecommons.org/licenses/by/4.0/ |
| Mục đích sử dụng | Nghiên cứu và thực nghiệm chức năng đối soát ngân hàng |
| Trạng thái xác minh | Chờ xác nhận giấy phép gắn trực tiếp với dataset |

Theo CC BY 4.0, người sử dụng được phép sao chép, chia sẻ, chuyển đổi và xây dựng sản phẩm dựa trên dữ liệu được cấp phép, với điều kiện ghi nhận nguồn, cung cấp đường dẫn giấy phép và ghi rõ những thay đổi đã thực hiện.

Trong phạm vi đồ án, dữ liệu được xử lý thông qua các bước:

- Khảo sát cấu trúc và chất lượng dữ liệu.
- Kiểm tra giá trị thiếu và dữ liệu trùng lặp.
- Làm sạch và chuẩn hóa dữ liệu.
- Phân tách giao dịch và dữ liệu tham chiếu.
- Phân tích thống kê và trực quan hóa.
- Phân loại trạng thái tham chiếu.
- Chuẩn bị phương án chia tập thực nghiệm.

Dữ liệu gốc được lưu riêng biệt với dữ liệu đã xử lý. Repository chỉ lưu mã nguồn xử lý, tài liệu kỹ thuật, manifest và báo cáo tổng hợp phù hợp với quyền sử dụng dữ liệu.

Việc sử dụng dataset chính thức cần được xác minh về quyền sử dụng, chất lượng dữ liệu và phê duyệt tại G0.

### 2.2. MoteML Match Payment Benchmark

Nguồn: https://huggingface.co/datasets/moteml/match-payment-bench

MoteML được xây dựng từ các sổ đăng ký thanh toán công khai của chính quyền Mỹ, gồm hai khu vực:

- Baton Rouge – Open Checkbook: https://data.brla.gov/d/7qhq-wwsg
- Urbana – Open Expenditures: https://illinois-edp.data.socrata.com/d/p34w-i7rn

Theo tài liệu SOURCE.txt, dữ liệu được lấy gần nhất vào ngày 08/12/2026. Nguồn dữ liệu gốc được công bố là Public Domain. Dataset trên Hugging Face khai báo giấy phép `public-domain-and-cc-by`, tuy nhiên phiên bản CC BY cụ thể cần được xác minh thêm.

Mỗi khu vực có các file sau:

| File | Nội dung |
|---|---|
| payments.csv | Thông tin thanh toán gốc |
| payments_bank.csv | Dòng sao kê được tái dựng |
| open_invoices.csv | Danh sách hóa đơn |
| answer_key.csv | Đáp án liên kết thanh toán với hóa đơn |
| SOURCE.txt | Thông tin nguồn dữ liệu |

MoteML được sử dụng để bổ sung thông tin nhà cung cấp, hóa đơn và các trường hợp một khoản thanh toán liên quan đến nhiều hóa đơn.

Dữ liệu thanh toán được lấy từ nguồn công khai thực tế, nhưng diễn giải sao kê và trạng thái hóa đơn mở được tái dựng. Vì vậy, không xem toàn bộ dataset là sao kê ngân hàng thực tế nguyên bản.

## 3. Kết quả khảo sát dữ liệu

### 3.1. BenchRec

Nhóm sử dụng Python và pandas để kiểm tra cấu trúc dữ liệu, giá trị thiếu, ID giao dịch và các nhóm đối soát.

| Nội dung | Train | Eval |
|---|---:|---:|
| Tổng số dòng | 149854 | 69171 |
| Giao dịch phía A | 80879 | 37123 |
| Giao dịch phía B | 68975 | 32048 |
| ID A trùng | 0 | 0 |
| ID B trùng | 0 | 0 |

Tổng số dòng giao dịch của hai tập là 219025. Qua kiểm tra ban đầu, không phát hiện ID giao dịch cùng phía bị trùng giữa Train và Eval.

Phân bố nhóm đối soát trong tập Train:

| Loại nhóm | Số lượng |
|---|---:|
| Một A – Một B | 47024 |
| Một A – Nhiều B | 334 |
| Nhiều A – Một B | 1164 |
| Nhiều A – Nhiều B | 3458 |
| Nhóm thiếu một phía | 4094 |
| Tổng | 56074 |

Kết quả kiểm tra nhãn allocation:

| Nội dung | Train | Eval |
|---|---:|---:|
| B có targetAllocation | 67740 | 31836 |
| B thiếu targetAllocation | 1235 | 212 |
| Allocation khớp chính xác với một A | 37678 | 15997 |
| Allocation khớp chính xác với nhiều A | 23384 | 14060 |
| Chưa khớp chính xác allocation | 6678 | 1779 |

Tập Eval có 32048 giao dịch B liên kết được với file Solution.

Qua khảo sát, nhóm nhận thấy `A_allocation` không phải khóa duy nhất và một số nhãn `targetAllocation` chứa nhiều giá trị. Do đó, cần xác minh thêm cách liên kết nhãn với từng giao dịch trước khi xây dựng ground truth.

Các nhóm thiếu một phía hoặc thiếu allocation không được mặc định là no-match. Việc không phát hiện ID trùng cũng chưa đủ để kết luận dữ liệu hoàn toàn không có leakage.

### 3.2. MoteML

| Nội dung | Baton Rouge | Urbana | Tổng |
|---|---:|---:|---:|
| Khoản thanh toán | 2116 | 370 | 2486 |
| Dòng sao kê | 2116 | 370 | 2486 |
| Bản ghi hóa đơn | 5165 | 555 | 5720 |
| Bản ghi đáp án | 2116 | 370 | 2486 |

Không phát hiện giá trị thiếu hoặc dòng trùng hoàn toàn trong tám file CSV đã khảo sát.

Phân bố số lượng hóa đơn trong từng nhóm đối soát:

| Loại nhóm | Baton Rouge | Urbana | Tổng |
|---|---:|---:|---:|
| Một hóa đơn | 1558 | 286 | 1844 |
| Hai đến năm hóa đơn | 410 | 76 | 486 |
| Từ sáu hóa đơn trở lên | 148 | 8 | 156 |

Dataset có 642 nhóm thanh toán nhiều hóa đơn, chiếm khoảng 25,82% tổng số khoản thanh toán. Nhóm lớn nhất có 106 hóa đơn.

Sau khi kiểm tra liên kết giữa khoản thanh toán, đáp án và hóa đơn, kết quả thu được như sau:

| Nội dung | Baton Rouge | Urbana |
|---|---:|---:|
| Nhóm khớp tổng tiền | 2115 | 370 |
| Nhóm lệch tổng tiền | 0 | 0 |
| Nhóm thiếu hóa đơn | 1 | 0 |
| Trùng khóa vendor + invoice_id | 0 | 0 |
| Phát hiện hóa đơn sau cutoff tạm thời | 0 | 0 |
| Sao kê lệch số tiền gốc | 0 | 0 |

Có 2485/2486 nhóm khớp tổng số tiền, tương đương khoảng 99,96%. Đây là kết quả kiểm tra tính nhất quán dữ liệu, không phải độ chính xác của mô hình AI.

Nhóm thiếu hóa đơn tại Baton Rouge được đề xuất đánh dấu `INCOMPLETE_GROUND_TRUTH` và tạm loại khỏi dữ liệu huấn luyện có giám sát.

Do `payment_id` có thể trùng giữa hai khu vực và `invoice_id` có thể trùng giữa các nhà cung cấp, khóa định danh dự kiến được xây dựng như sau:

- Payment: `source + region + payment_id`.
- Invoice: `source + region + vendor + invoice_id`.

ID gốc vẫn được giữ lại để truy vết.

### 3.3. Chương trình khảo sát

Sử dụng `scripts/inspect_datasets.py` và `scripts/validate_labels.py` với tham số `--data-root`. Xem README để tái lập.

## 4. Schema dữ liệu và ánh xạ ERP.Core

### 4.1. Ánh xạ dữ liệu

Hai nguồn dữ liệu sẽ được chuẩn hóa về cùng một schema logic để phục vụ bài toán ranking.

| Trường chuẩn hóa | BenchRec | MoteML |
|---|---|---|
| source_record_id | A_id/B_id | payment_id/invoice_id |
| transaction_date | valueDate | date |
| amount | amount | amount |
| currency | currencyCode | Chưa có trường riêng |
| description | transactionReferences | payee trong payments_bank |
| counterparty | Cần xác minh | vendor/payee |
| ledger_id | ID phía bút toán | invoice_id |
| ledger_date | valueDate | invoice_date |
| original_amount | amount | amount |
| open_amount | Cần xác minh | Cần tái dựng |
| prior_allocated_amount | Cần xác minh | Cần tái dựng |
| ground_truth_group | matchId/targetAllocation | invoice_ids |

Ánh xạ dự kiến Side A là sổ cái, Side B là ngân hàng theo tài liệu nhà phát hành; cần xác nhận trên Cash v1.0. Hóa đơn trong MoteML được sử dụng như ứng viên nghiệp vụ, không mặc định là bút toán ERP.Core đã ghi sổ.

Hai dataset được chuẩn hóa riêng, không ghép giao dịch BenchRec với hóa đơn MoteML để tạo đáp án.

### 4.2. Schema đầu vào

Thông tin context và dòng sao kê:

| Trường | Kiểu dữ liệu | Ý nghĩa |
|---|---|---|
| context_id | string | ID ngữ cảnh đối soát |
| source | string | Nguồn dữ liệu |
| source_version | string | Phiên bản nguồn |
| schema_version | string | Phiên bản schema |
| input_snapshot | string | Snapshot đầu vào |
| cutoff | datetime | Thời điểm chốt |
| statement_id | string | ID dòng sao kê |
| transaction_date | date | Ngày giao dịch |
| currency | string | Mã tiền tệ |
| amount | decimal | Số tiền có dấu |
| description | string | Diễn giải |

Thông tin bút toán ứng viên:

| Trường | Kiểu dữ liệu | Ý nghĩa |
|---|---|---|
| ledger_id | string | ID bút toán |
| ledger_date | date | Ngày bút toán |
| currency | string | Mã tiền tệ |
| original_amount | decimal | Số tiền ban đầu |
| open_amount | decimal | Số tiền còn mở |
| prior_allocated_amount | decimal | Số tiền đã phân bổ |
| counterparty | string/null | Đối tác |
| description | string/null | Diễn giải |
| source_version | string | Phiên bản bản ghi |

Thông tin nhóm ứng viên:

| Trường | Kiểu dữ liệu |
|---|---|
| candidate_group_id | string |
| context_id | string |
| ledger_ids | array[string] |
| allocation_amounts | array[decimal] |
| amount_difference | decimal |
| date_difference_days | number |
| text_similarity | number |
| currency_match | boolean/null |
| candidate_type | string |

`candidate_type` gồm `ONE_TO_ONE` và `ONE_TO_MANY`.

Các trường còn thiếu như tiền tệ, số dư mở hoặc thông tin phân bổ không được tự điền khi chưa có căn cứ. Trường hợp thiếu dữ liệu bắt buộc cần được đánh dấu unknown hoặc từ chối đề xuất.

### 4.3. Schema đầu ra

| Trường | Ý nghĩa |
|---|---|
| prediction_id | ID kết quả dự đoán |
| context_id | ID ngữ cảnh |
| input_snapshot | Snapshot đầu vào |
| cutoff | Thời điểm chốt |
| model_version | Phiên bản mô hình |
| source_version | Phiên bản nguồn |
| schema_version | Phiên bản schema |
| status | proposed/abstained/failed |
| candidates | Tối đa ba nhóm ứng viên |
| confidence | Mức chắc chắn nếu đã hiệu chuẩn |
| uncertainty | Thông tin không chắc chắn |
| abstain_reason | Lý do từ chối đề xuất |

Mỗi nhóm ứng viên trong output chứa `candidate_group_id`, `ledger_ids`, `allocation_amounts`, `score`, chênh lệch số tiền, chênh lệch ngày và lý do đề xuất.

Điểm ranking không mặc định là xác suất đúng. Kết quả chỉ được áp dụng sau khi validator kiểm tra số dư, tiền tệ, quyền, phiên bản dữ liệu và có xác nhận của kế toán.

Schema trên là thiết kế logic dự kiến, cần thống nhất với thành viên phụ trách ACC-MF-04 trước khi tích hợp.

## 5. Ground truth, cutoff và chất lượng dữ liệu

### 5.1. Quy tắc gán nhãn

Ground truth được xây dựng dựa trên các nhóm đối soát có đáp án từ nguồn dữ liệu và được xác minh lại trước khi sử dụng.

| Nhãn | Ý nghĩa |
|---|---|
| Positive | Nhóm ứng viên đúng đã xác minh |
| Negative | Nhóm ứng viên sai đã xác minh |
| Hard negative | Nhóm sai nhưng gần giống nhóm đúng |
| Unknown | Chưa đủ căn cứ xác định đúng hoặc sai |
| No-match | Đã xác nhận không có nhóm đúng trong phạm vi đối soát |

Không sử dụng kết quả dự đoán của mô hình làm ground truth độc lập. Các trường hợp thiếu nhãn hoặc thiếu hóa đơn không được tự động chuyển thành negative hoặc no-match.

Hướng dẫn gán nhãn, quy trình review và xử lý bất đồng sẽ được trình bày trong tài liệu labeling guidelines.

### 5.2. Cutoff và chống data leakage

Cutoff là thời điểm hệ thống chốt dữ liệu để thực hiện đối soát. Trong bước khảo sát MoteML, nhóm tạm sử dụng ngày sao kê để kiểm tra ngày hóa đơn.

Khi xây dựng dataset chính thức, chỉ sử dụng các bút toán đã tồn tại và thông tin phân bổ có trước cutoff. Hóa đơn có ngày trước cutoff vẫn cần kiểm tra trạng thái còn mở, tránh sử dụng lại hóa đơn đã thanh toán.

Các nguyên tắc chính:

- Không đưa matchId, targetAllocation hoặc invoice_ids của đáp án vào feature.
- Không sử dụng thông tin phát sinh sau cutoff hoặc thông tin không có tại thời điểm suy luận.
- Không chia cùng giao dịch, nhóm đối soát hoặc thực thể liên quan sang nhiều tập dữ liệu.

BenchRec Eval/Solution đã được sử dụng để khảo sát tính toàn vẹn dữ liệu. Việc lựa chọn tập test cuối độc lập cần được xác định trước khi huấn luyện.

Quy tắc cutoff, horizon xác nhận nhãn và cửa sổ quan sát vẫn đang chờ thống nhất tại G0.

## 6. Ngữ nghĩa dữ liệu và tham chiếu

### 6.1. Nguồn BenchRec

- Đơn vị phát hành: Operartis.
- Phiên bản khảo sát: Cash v1.0.
- Công bố tại ACM ICAIF 2023.
- Nguồn gốc: dữ liệu đối soát thực tế giữa sổ cái và ngân hàng, đã được làm xáo trộn để bảo mật thông tin.
- Vai trò trong đồ án: nguồn dữ liệu chính.

Nguồn tham khảo:

https://www.operartis.com/post/evaluating-machine-learning-matching-solutions-metrics-over-marketing

https://www.kaggle.com/datasets/benchmarkteam/benchrec-real-world-cash-reconciliation-dataset

Giấy phép CC BY 4.0 vẫn cần được xác nhận trực tiếp từ trang phát hành dataset.

Không đánh dấu license_verified là true khi chưa đủ bằng chứng.

### 6.2. Xác minh cấu trúc BenchRec

Tài liệu cấu trúc dữ liệu của Operartis:

https://www.operartis.com/reconciliation-data-schema-template

| Trường dữ liệu | Ý nghĩa nghiệp vụ |
|---|---|
| A_transactionType | Giao dịch nội bộ |
| B_transactionType | Giao dịch bên ngoài |
| A_id | Định danh giao dịch nội bộ |
| B_id | Định danh giao dịch bên ngoài |
| A_allocation | Đặc điểm nghiệp vụ xác định tính tương đương |
| targetAllocation | Allocation đích cần đối soát |
| matchId | Định danh liên kết đối soát |
| matchDate | Ngày thực hiện đối soát |
| matchRule | Quy tắc đối soát lịch sử |
| matchedBy | Người hoặc hệ thống thực hiện đối soát |
| A_importDate | Ngày nhập giao dịch nội bộ |
| B_importDate | Ngày nhập giao dịch bên ngoài |
| A_valueDate | Ngày giá trị của giao dịch nội bộ |
| B_valueDate | Ngày giá trị của giao dịch bên ngoài |

Đối với nghiệp vụ đối soát sổ cái và ngân hàng, Side A được ánh xạ dự kiến sang giao dịch sổ cái và Side B sang giao dịch ngân hàng.

Ánh xạ này có căn cứ từ tài liệu của nhà phát hành, nhưng vẫn cần đối chiếu với phiên bản Cash v1.0 và dữ liệu thực tế trước khi sử dụng chính thức.

### 6.3. Ngữ nghĩa allocation

Các giao dịch Side A có cùng allocation có thể tương đương về mặt nghiệp vụ.

Target chứa nhiều allocation được biểu diễn dưới dạng danh sách phân cách bằng dấu phẩy và nằm trong dấu ngoặc.

Kết quả khảo sát trước đó:

| Trạng thái | Số lượng |
|---|---:|
| EXACT_UNIQUE_REFERENCE | 37678 |
| AMBIGUOUS_REFERENCE | 23384 |
| POSSIBLE_GROUP_REFERENCE | 6678 |
| UNKNOWN_TARGET | 1235 |

Không tự động chọn một ledger ID khi nhiều giao dịch có cùng allocation.

Cần kiểm tra thành viên nhóm, số tiền, thời điểm dữ liệu có hiệu lực và tính đầy đủ của tham chiếu trước khi xác lập nhãn.

### 6.4. Nguồn MoteML

Nguồn phát hành:

https://huggingface.co/datasets/moteml/match-payment-bench

- Vai trò: nguồn dữ liệu bổ sung.
- Giấy phép khai báo: public-domain-and-cc-by.
- Dữ liệu thanh toán có nguồn gốc từ các cơ quan chính quyền địa phương tại Mỹ.
- Dòng sao kê và tập hóa đơn mở được tái dựng.
- Phiên bản giấy phép CC BY cụ thể chưa được xác minh.
- Không mặc định currency hoặc open_amount khi chưa đủ bằng chứng.

Nguồn dữ liệu Baton Rouge:

https://data.brla.gov/d/7qhq-wwsg

Nguồn dữ liệu Urbana:

https://illinois-edp.data.socrata.com/d/p34w-i7rn

## 7. Kết quả chuẩn bị dữ liệu tuần 1

### 7.1. Phân tích cấu trúc tham chiếu BenchRec

BenchRec được sử dụng làm nguồn khảo sát chính
cho bài toán xếp hạng ứng viên đối soát ngân hàng.

Kết quả phân tích tập Train:

| Chỉ tiêu | Số lượng |
|---|---:|
| Giao dịch phía A | 80.879 |
| Giao dịch phía B | 68.975 |
| Allocation phân biệt phía A | 54.810 |
| Target đơn | 61.062 |
| Target dạng nhóm | 6.678 |
| Target chưa xác định | 1.235 |
| Tham chiếu phân giải duy nhất toàn cục | 41.320 |
| Tham chiếu allocation còn mơ hồ | 26.420 |
| Tham chiếu phân giải theo nhóm lịch sử | 51.897 |

Target dạng danh sách được phân tích thành các thành viên
allocation riêng biệt. Không sử dụng toàn bộ chuỗi target
làm một định danh ledger duy nhất.

Việc phân giải tham chiếu theo nhóm lịch sử chỉ phục vụ
kiểm tra ground truth, không được đưa các trường kết quả
đối soát lịch sử vào đặc trưng đầu vào khi sinh candidate.

### 7.2. Kiểm tra quy tắc nghiệp vụ sơ bộ

Quy tắc dấu số tiền ban đầu được kiểm tra và phát hiện
không phù hợp với phần lớn tham chiếu BenchRec.

Sau khi khảo sát, quy tắc chênh lệch số tiền được điều chỉnh
theo giả thuyết thực nghiệm:

amount_difference = abs(bank_amount - ledger_total)

Đây là giả thuyết phù hợp hơn với dữ liệu quan sát,
chưa phải quy tắc nghiệp vụ đã được phê duyệt.

| Kết quả kiểm tra V2 | Số lượng |
|---|---:|
| Tham chiếu được kiểm tra | 51.897 |
| Vượt qua kiểm tra sơ bộ | 44.941 |
| Cần xem xét thêm | 6.956 |
| One-to-one vượt kiểm tra sơ bộ | 44.889 |
| One-to-many vượt kiểm tra sơ bộ | 52 |

Số dư mở, lịch sử phân bổ và cutoff nghiệp vụ vẫn
chưa được xác minh đầy đủ.

### 7.3. Chuẩn bị Context

Từ các tham chiếu vượt kiểm tra sơ bộ, chọn 1.000 context
để khảo sát khả năng sinh và xếp hạng ứng viên.

| Loại tham chiếu | Số context |
|---|---:|
| One-to-one | 948 |
| One-to-many | 52 |
| Tổng | 1.000 |

Random seed: 42.

Mẫu khảo sát được lựa chọn có điều kiện theo tham chiếu
lịch sử, bao gồm toàn bộ 52 trường hợp one-to-many
vượt kiểm tra sơ bộ.

Do đó, mẫu không đại diện cho phân bố giao dịch thực tế
và không được sử dụng làm tập kiểm thử độc lập cuối cùng.

### 7.4. Candidate Generation

Hai phiên bản sinh ứng viên được xây dựng để kiểm tra
tính khả thi của cấu trúc candidate group.

| Tham số | Giá trị |
|---|---|
| Khoảng thời gian tìm kiếm | 30 ngày |
| Candidate đơn tối đa | 20 |
| Candidate nhóm tối đa | 10 |
| Ledger tối đa trong một nhóm | 3 |
| Kích thước pool tạo nhóm | 20 |
| Kiểm tra tiền tệ | Có |
| Kiểm tra ngày và thời điểm import | Có |
| Số dư mở | Chưa xác minh |

V1 giới hạn thành viên nhóm theo dấu và độ lớn số tiền.

V2 cho phép thành viên khác dấu và thành viên có số tiền
lớn hơn giao dịch ngân hàng nhằm khảo sát các nhóm
có bù trừ số tiền.

Cả hai phiên bản không đọc file tham chiếu lịch sử
trong quá trình sinh candidate.

| Chỉ tiêu | V1 | V2 |
|---|---:|---:|
| Context | 1.000 | 1.000 |
| Candidate Objects | 29.990 | 30.000 |
| Candidate đơn | 20.000 | 20.000 |
| Candidate nhóm | 9.990 | 10.000 |
| Candidate khớp số tiền | 1.481 | 1.504 |
| Context có tham chiếu trong pool | 948 | 949 |
| Reference Coverage | 94,8% | 94,9% |
| One-to-one Coverage | 948/948 | 948/948 |
| One-to-many Coverage | 0/52 | 1/52 |

Kết quả V2 được giữ làm bằng chứng khảo sát mới nhất.
V1 được giữ để phục vụ đối chiếu và truy vết.

Coverage chỉ đo khả năng tìm thấy tham chiếu lịch sử
trong candidate pool, không phải độ chính xác mô hình.

Khả năng sinh nhóm one-to-many còn hạn chế.
Có 51/52 tham chiếu nhóm chưa xuất hiện trong pool V2.

### 7.5. Phân bố trạng thái nhãn dự thảo

| Trạng thái | Số candidate |
|---|---:|
| HISTORICAL_POSITIVE_CANDIDATE | 949 |
| NEGATIVE_REVIEW_CANDIDATE | 25.117 |
| HARD_NEGATIVE_REVIEW_CANDIDATE | 2.033 |
| UNKNOWN_REFERENCE_NOT_IN_POOL | 1.530 |
| UNKNOWN_PARTIAL_REFERENCE | 371 |
| Tổng | 30.000 |

Tỷ lệ hard negative cần xem xét trên tổng số negative
cần xem xét là khoảng 7,49%.

Đây không phải tỷ lệ hard negative đã xác minh.

| Nhãn chính thức | Số lượng |
|---|---:|
| Positive | 0 |
| Negative | 0 |
| Hard Negative | 0 |
| Tổng nhãn đã xác minh | 0 |

Không chuyển tự động trạng thái tham chiếu lịch sử
thành nhãn nghiệp vụ đã xác minh.

### 7.6. Vai trò bổ sung của MoteML

| Chỉ tiêu | Số lượng |
|---|---:|
| Payment Context | 2.486 |
| Ledger Invoice Rows | 5.720 |
| Tham chiếu đầy đủ | 2.485 |
| Tham chiếu không đầy đủ | 1 |
| Tham chiếu nhiều hóa đơn | 642 |
| Nhóm lớn hơn ba hóa đơn | 261 |
| Nhóm cùng số tiền có nhiều vendor | 235 |

MoteML cung cấp thêm bằng chứng cấu trúc cho bài toán
đối soát nhiều hóa đơn và phân biệt các đối tượng
có số tiền giống nhau.

Bank description và ngày giao dịch ngân hàng được
tái dựng từ dữ liệu thanh toán nguồn.

Tiền tệ, số dư mở và no-match chưa được xác minh.

Một tham chiếu không đầy đủ được loại khỏi bản chia
dữ liệu dự thảo, không được gán thành no-match.

### 7.7. Kiểm tra các trường hợp khó

| Trường hợp | Bằng chứng khảo sát | Trạng thái |
|---|---|---|
| Phí ngân hàng | Chưa xác định | NOT_VERIFIED |
| Cùng tiền, khác đối tượng | 416 candidate BenchRec; 235 nhóm MoteML | REVIEW_REQUIRED |
| Gộp hóa đơn | 52 context BenchRec; 642 tham chiếu MoteML | PRELIMINARY |
| Sai tiền tệ | Chưa có bằng chứng phù hợp | NOT_VERIFIED |
| Thiếu ledger | 1 tham chiếu MoteML không đầy đủ | INCOMPLETE_REFERENCE |
| No-match | 1.235 target BenchRec chưa xác định | UNKNOWN_TARGET |
| Kết hợp điều kiện khó | 4.632 context có nhiều điều kiện kiểm tra | REVIEW_REQUIRED |

Không đồng nhất target thiếu với no-match.
Không đồng nhất tham chiếu thiếu với nghiệp vụ thiếu ledger.
Không tạo dữ liệu tổng hợp để thay thế bằng chứng xác minh.

### 7.8. Group Split và kiểm tra Data Leakage

BenchRec sử dụng nhóm liên kết context dựa trên:

- Historical Match Group ID.
- Reference Ledger ID.
- Candidate Ledger ID.

Thuật toán Union-Find xác định 547 nhóm liên kết
trong 1.000 context khảo sát.

Nhóm lớn nhất có 19 context.

Có 2.692 candidate ledger được nhiều context sử dụng.
Khi xét đồng thời reference và candidate ledger,
có 2.704 ledger được nhiều context sử dụng.

Bản chia dự thảo giữ nguyên toàn bộ nhóm liên kết.

| Split | Context | Candidate | Component |
|---|---:|---:|---:|
| Draft Train | 700 | 21.000 | 384 |
| Draft Validation | 150 | 4.500 | 81 |
| Draft Test | 150 | 4.500 | 82 |
| Tổng | 1.000 | 30.000 | 547 |

Random seed: 42.

BenchRec vượt qua 21 phép kiểm tra trùng ID
giữa ba cặp tập dữ liệu.

MoteML được chia sơ bộ theo tên đối tượng chuẩn hóa,
kết hợp kiểm tra context và reference ledger.

| Split | Context |
|---|---:|
| Draft Train | 1.739 |
| Draft Validation | 373 |
| Draft Test | 373 |
| Tổng | 2.485 |

MoteML vượt qua 9 phép kiểm tra trùng ID.

Tổng cộng 30 phép kiểm tra đã ghi nhận không phát hiện
ID trùng giữa các tập trong phạm vi kiểm tra.

Các hạn chế còn lại:

- Chưa xác minh entity mapping đầy đủ cho BenchRec.
- Chưa xác minh các tên khác nhau của cùng một đối tượng.
- Chưa hoàn tất kiểm tra văn bản trùng hoặc gần trùng.
- MoteML chưa có candidate pool để kiểm tra candidate ledger.
- Chưa có tập kiểm thử độc lập chính thức.

### 7.9. Đối chiếu chỉ tiêu dữ liệu

| Yêu cầu | Ngưỡng | Kết quả | Trạng thái |
|---|---:|---:|---|
| Context | >=500 | 1.000 | DRAFT_COUNT_MET |
| Candidate Objects | >=2.000 | 30.000 | DRAFT_COUNT_MET |
| Verified Labeled Pairs | >=5.000 | 0 | NOT_MET |
| Official Test Context | >=100 | 0 | NOT_MET |
| Verified Hard Negative | >=30% | Chưa xác định | NOT_MEASURABLE |
| Group Split | Bắt buộc | Hai nguồn | DRAFT_COMPLETED |
| Leakage Audit | Bắt buộc | 30 phép kiểm tra | PARTIAL_CHECKS_PASSED |
| Hard Cases | Bắt buộc | Có ma trận bằng chứng | NOT_VERIFIED |
| No-match | Bắt buộc | 0 xác minh | NOT_VERIFIED |
| Source Rights | Bắt buộc | Đang xác minh | NOT_VERIFIED |

Dữ liệu tổng hợp nếu được phê duyệt chỉ bổ sung train, stress test và fixture theo DATA-01; không dùng test toàn dữ liệu tự sinh để tuyên bố đạt yêu cầu.

## 8. Manifest và điều kiện phê duyệt

Manifest 0.2: [manifest_bank_reconciliation.json](../data/manifest_bank_reconciliation.json), 81/81 checksum hợp lệ. Dữ liệu lưu ngoài repository. Quyền sử dụng hai nguồn chưa được xác minh đầy đủ; G0 PENDING, G1 NOT_COMPLETED. Không bắt đầu huấn luyện chính thức khi chưa đủ điều kiện.
