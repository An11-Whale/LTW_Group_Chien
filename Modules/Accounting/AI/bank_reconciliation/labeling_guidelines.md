# LABELING GUIDELINES – ACC-AI-01

**Tên chức năng:** Bank Reconciliation Ranking\
**Người phụ trách:** Thành viên 4\
**Phiên bản:** 0.2\
**Ngày lập:** 24/12/2026\
**Trạng thái:** Draft – Pending G0

## 1. Mục đích

Tài liệu này quy định cách xây dựng và kiểm tra nhãn dữ liệu cho chức năng xếp hạng phương án đối soát ngân hàng ACC-AI-01.

Việc gán nhãn được thực hiện dựa trên dữ liệu BenchRec và MoteML, tuân theo ACC-AI-01-RQ-01, RQ-03 và các quy định DATA-02, DATA-03, DATA-04 trong AI_REQUIREMENTS_STANDARD.md.

Mục tiêu là xác định nhóm bút toán đúng và các nhóm ứng viên sai trong từng context để phục vụ quá trình huấn luyện và đánh giá mô hình ranking.

## 2. Đơn vị gán nhãn

Một context gồm một dòng sao kê ngân hàng, thời điểm cutoff và danh sách bút toán còn mở tại thời điểm đối soát.

Mỗi context có thể chứa nhiều nhóm ứng viên. Một nhóm ứng viên có thể gồm một hoặc nhiều bút toán.

Nhãn được xác định trên từng cặp context và candidate group, không gán riêng từng hóa đơn nếu đáp án thực tế là một nhóm nhiều hóa đơn.

## 3. Quy định về nhãn

| Loại nhãn | Định nghĩa |
|---|---|
| Positive | Nhóm ứng viên đúng đã được xác minh |
| Negative | Nhóm ứng viên sai đã được xác minh |
| Hard negative | Nhóm sai nhưng có đặc điểm gần giống nhóm đúng |
| Unknown | Chưa đủ thông tin xác định đúng hoặc sai |
| No-match | Đã xác nhận không có nhóm đối soát đúng trong phạm vi xét |

Hard negative là một trường hợp của negative, còn no-match là trạng thái của toàn bộ context.

Các mẫu unknown được giữ lại để kiểm tra, không tự động chuyển thành negative hoặc sử dụng làm nhãn huấn luyện.

Schema nhãn dự kiến:

| Trường | Giá trị hoặc ý nghĩa |
|---|---|
| context_id | ID ngữ cảnh đối soát |
| candidate_group_id | ID nhóm ứng viên |
| ledger_ids | Danh sách bút toán trong nhóm |
| relevance_label | 1, 0 hoặc null |
| is_hard_negative | true/false |
| context_status | matched/no_match/unknown |
| label_source | Nguồn xác định nhãn |
| label_reason | Lý do gán nhãn |
| review_status | pending/verified/disputed |
| reviewer_id | Người kiểm tra |
| cutoff | Thời điểm chốt dữ liệu |
| label_version | Phiên bản nhãn |

Trong đó, relevance_label bằng 1 đối với nhóm đúng, bằng 0 đối với nhóm sai đã xác minh và null đối với nhóm chưa đủ căn cứ.

## 4. Quy tắc xác minh theo nguồn và loại nhãn

### 4.1. BenchRec

Ground truth dự kiến được xác định từ các trường matchId, A_allocation và targetAllocation.

Qua khảo sát, một số giá trị A_allocation xuất hiện ở nhiều giao dịch và targetAllocation có thể chứa danh sách nhiều giá trị. Vì vậy, không thể chỉ dựa vào việc hai trường có giá trị giống nhau để xác định nhóm đối soát đúng.

Trước khi gán nhãn cần xác minh ý nghĩa hai phía A/B, cách biểu diễn allocation và quan hệ giữa các giao dịch trong cùng nhóm matchId.

Những trường hợp thiếu allocation, thiếu một phía hoặc chưa xác định được nhóm giao dịch sẽ được đánh dấu unknown để kiểm tra thêm.

### 4.2. MoteML

Ground truth được xác định dựa trên payment_id và danh sách invoice_ids trong answer_key.csv.

Quá trình kiểm tra gồm:

- Liên kết khoản thanh toán với dòng sao kê và đáp án tương ứng.
- Tìm hóa đơn theo vendor và invoice_id trong cùng khu vực.
- Kiểm tra tổng số tiền, thời gian và trạng thái còn mở của nhóm hóa đơn.

Qua khảo sát ban đầu, có 2485/2486 nhóm khớp tổng số tiền. Một nhóm tại Baton Rouge thiếu hóa đơn nên được đề xuất đánh dấu INCOMPLETE_GROUND_TRUTH.

Các nhóm khớp tổng tiền vẫn cần kiểm tra điều kiện cutoff và trạng thái hóa đơn trước khi xác nhận nhãn chính thức.

Thông tin vendor và invoice_ids trong answer_key chỉ được dùng để xác định ground truth, không sử dụng làm đặc trưng đầu vào hoặc để đưa riêng đáp án đúng vào candidate pool.

### 4.3. Quy tắc xác minh Positive

Candidate chỉ được xác nhận Positive khi có bằng chứng
phù hợp với các điều kiện áp dụng:

- Đúng context giao dịch.
- Đúng ledger hoặc nhóm ledger.
- Đúng đối tượng nghiệp vụ khi có thông tin.
- Đúng tiền tệ.
- Đúng quy tắc số tiền và làm tròn.
- Đúng số dư mở và lịch sử phân bổ.
- Ledger tồn tại tại cutoff.
- Không sử dụng thông tin phát sinh sau cutoff.
- Không vi phạm điều kiện đối soát đã được phê duyệt.

Khớp số tiền đơn thuần không đủ để xác nhận Positive.

### 4.4. Quy tắc xác minh Negative

Candidate chỉ được xác nhận Negative khi có bằng chứng
cho thấy candidate không phải phương án đối soát hợp lệ.

Các lý do có thể bao gồm:

- Sai đối tượng.
- Sai tiền tệ.
- Sai số tiền theo quy tắc nghiệp vụ.
- Ledger không khả dụng tại cutoff.
- Ledger đã được phân bổ hết.
- Nhóm ledger không phù hợp.

Không sử dụng việc candidate khác tham chiếu lịch sử
làm bằng chứng duy nhất để xác nhận Negative.

Nếu có nhiều phương án hợp lệ hoặc không đủ bằng chứng,
giữ trạng thái chưa xác minh để người kiểm duyệt xử lý.

### 4.5. Quy tắc Hard Negative

Hard Negative phải là một Negative đã được xác minh
nhưng có đặc trưng dễ gây nhầm lẫn.

Ví dụ:

- Cùng số tiền nhưng khác đối tượng.
- Ngày giao dịch gần nhau và mô tả tương tự.
- Nhóm hóa đơn có tổng tiền gần bằng giao dịch.
- Cùng số tiền nhưng khác tiền tệ.
- Ledger có vẻ phù hợp nhưng không còn số dư mở.

Trong khảo sát V2, điều kiện sàng lọc candidate cần
xem xét Hard Negative gồm:

- Candidate không giao nhau với ledger tham chiếu.
- Tham chiếu lịch sử xuất hiện trong candidate pool.
- Chênh lệch số tiền bằng 0; hoặc
- Chênh lệch tương đối không quá 1% và chênh lệch
  ngày không quá 3 ngày.

Đây là quy tắc sàng lọc khảo sát, không phải tiêu chí
gán nhãn Hard Negative chính thức.

| Chỉ tiêu | Kết quả |
|---|---:|
| Negative Review Candidate | 25.117 |
| Hard Negative Review Candidate | 2.033 |
| Tổng Negative cần xem xét | 27.150 |
| Tỷ lệ Hard Negative cần xem xét | Khoảng 7,49% |
| Verified Negative | 0 |
| Verified Hard Negative | 0 |

Tỷ lệ Hard Negative chính thức được tính bằng:

verified_hard_negative / verified_negative

Khi chưa có Verified Negative, tỷ lệ này chưa xác định,
không được báo cáo thành 0% hoặc 7,49%.

### 4.6. Quy tắc No-match

No-match là trạng thái ở cấp context, không phải
một nhãn thay thế cho candidate thiếu thông tin.

Chỉ xác nhận No-match khi có đủ bằng chứng cho thấy
không tồn tại phương án đối soát hợp lệ trong phạm vi
snapshot và quy tắc nghiệp vụ được phê duyệt.

Không xác nhận No-match chỉ vì:

- targetAllocation bị thiếu.
- Không tìm thấy tham chiếu trong candidate pool.
- Thiếu một thành viên của nhóm hóa đơn.
- Candidate Generation không sinh được nhóm phù hợp.
- Chưa xác minh số dư mở hoặc cutoff.

BenchRec có 1.235 target chưa xác định.

MoteML có một tham chiếu không đầy đủ.

Số context No-match đã xác minh hiện tại bằng 0.

## 5. Cutoff và chống rò rỉ dữ liệu

Cutoff là thời điểm chốt dữ liệu phục vụ đối soát. Các bút toán ứng viên phải tồn tại tại thời điểm này và có số dư còn mở phù hợp.

Thông tin phân bổ hoặc trạng thái đóng phát sinh sau cutoff có thể được sử dụng để xác minh kết quả trong cửa sổ quan sát đã quy định, nhưng không được đưa vào feature của mô hình.

Trong bước khảo sát MoteML, ngày sao kê được sử dụng làm cutoff tạm thời. Horizon xác nhận nhãn và cửa sổ quan sát chính thức vẫn cần được thống nhất tại G0.

Các giao dịch hoặc nhóm đối soát liên quan phải được giữ trong cùng một split. Việc chia dữ liệu được thực hiện trước augmentation, oversampling và các bước học chuẩn hóa dữ liệu.

Không sử dụng nhãn do mô hình tự dự đoán làm ground truth độc lập.

## 6. Quy trình kiểm tra nhãn

Quá trình gán nhãn được thực hiện theo thứ tự kiểm tra dữ liệu nguồn, xác định nhóm ứng viên, đối chiếu đáp án, kiểm tra điều kiện nghiệp vụ và ghi nhận nhãn.

Những mẫu chưa đủ căn cứ được đưa vào danh sách cần review, kèm lý do và thông tin nguồn để có thể kiểm tra lại.

Đối với phần nhãn cần đánh giá chủ quan, tối thiểu 20% mẫu kiểm tra phải được hai người gán nhãn độc lập theo DATA-02.

Dự kiến thành viên phụ trách ACC-AI-01 thực hiện kiểm tra lần đầu, thành viên phụ trách ACC-MF-04 hoặc người được Leader phân công thực hiện kiểm tra độc lập.

Kết quả review cần ghi số mẫu đồng thuận, số mẫu bất đồng và tỷ lệ đồng thuận. Có thể sử dụng thêm Cohen's Kappa để đánh giá mức độ nhất quán giữa hai người gán nhãn.

Khi có bất đồng, hai người kiểm tra lại dữ liệu nguồn và quy tắc nghiệp vụ. Nếu vẫn chưa đủ căn cứ, mẫu được giữ ở trạng thái unknown hoặc disputed.

Tập test cuối phải có nhãn được xác nhận và không được sửa dựa trên kết quả dự đoán của mô hình.

## 7. Thống kê và tiêu chí hoàn thành

Sau khi xây dựng dataset, cần thống kê các thông tin sau:

| Nội dung | Yêu cầu |
|---|---|
| Contexts độc lập | Tối thiểu 500 |
| Candidate objects | Tối thiểu 2000 |
| Cặp có nhãn | Tối thiểu 5000 |
| Test contexts | Tối thiểu 100 |
| Hard negatives | Tối thiểu 30% tổng negatives |
| No-match và cold-start | Có dữ liệu phù hợp |
| Agreement | Có báo cáo đối với nhãn cần review độc lập |
| Leakage audit | Có kết quả kiểm tra |

Cần báo cáo thêm phân bố positive, negative, hard negative, unknown và no-match theo từng nguồn dữ liệu và từng split.

Mọi mẫu bị loại phải có lý do và giữ dữ liệu gốc để truy vết.

## 8. Kết quả kiểm tra nhãn dự thảo

### 8.1. Phân bố trạng thái nhãn dự thảo

| Trạng thái | Số lượng |
|---|---:|
| HISTORICAL_POSITIVE_CANDIDATE | 949 |
| NEGATIVE_REVIEW_CANDIDATE | 25.117 |
| HARD_NEGATIVE_REVIEW_CANDIDATE | 2.033 |
| UNKNOWN_REFERENCE_NOT_IN_POOL | 1.530 |
| UNKNOWN_PARTIAL_REFERENCE | 371 |
| Tổng | 30.000 |

#### HISTORICAL_POSITIVE_CANDIDATE

Candidate có tập ledger trùng với tham chiếu lịch sử
đã được phân giải trong quá trình khảo sát.

Không tự động xác nhận relevance_label = 1.

#### NEGATIVE_REVIEW_CANDIDATE

Candidate khác tham chiếu lịch sử trong context
đã tìm được tham chiếu trong candidate pool.

Cần kiểm tra các khả năng đối soát hợp lệ khác
trước khi xác nhận relevance_label = 0.

#### HARD_NEGATIVE_REVIEW_CANDIDATE

Candidate cần xem xét vì có đặc trưng gần với
giao dịch hoặc nhóm ledger tham chiếu.

Không tự động xác nhận là hard negative chính thức.

#### UNKNOWN_REFERENCE_NOT_IN_POOL

Tham chiếu lịch sử không xuất hiện trong candidate pool.

Không mặc định toàn bộ candidate của context là negative.

#### UNKNOWN_PARTIAL_REFERENCE

Candidate chỉ chứa một phần ledger thuộc tham chiếu
lịch sử hoặc có giao nhau nhưng không trùng hoàn toàn.

Cần xem xét tính đầy đủ của nhóm và các quy tắc phân bổ.

### 8.2. Các trường hợp khó cần kiểm duyệt

| Trường hợp | Bằng chứng khảo sát |
|---|---|
| Phí ngân hàng | Chưa xác minh |
| Cùng tiền, khác đối tượng | 416 candidate BenchRec cần xem xét; 235 nhóm MoteML |
| Gộp hóa đơn | 52 context BenchRec; 642 tham chiếu MoteML |
| Sai tiền tệ | Chưa xác minh |
| Thiếu ledger | Một tham chiếu MoteML không đầy đủ |
| Kết hợp điều kiện khó | 4.632 context BenchRec có nhiều điều kiện cần xem xét |

Các số liệu có đơn vị và phạm vi khác nhau,
không cộng trực tiếp để tính số Hard Negative.

Không tạo nhãn giả để đạt chỉ tiêu số lượng.

### 8.3. Trạng thái nghiệm thu nhãn

| Chỉ tiêu | Kết quả |
|---|---:|
| Candidate khảo sát | 30.000 |
| Verified Positive | 0 |
| Verified Negative | 0 |
| Verified Hard Negative | 0 |
| Tổng Verified Labeled Pairs | 0 |
| Verified No-match Context | 0 |

Chưa đạt yêu cầu tối thiểu 5.000 cặp có nhãn xác minh.

Chưa xác định được tỷ lệ Hard Negative chính thức.

Chưa thực hiện kiểm duyệt độc lập và đo độ đồng thuận
trên tập nhãn chính thức.

G0: PENDING.

G1: NOT_COMPLETED.
