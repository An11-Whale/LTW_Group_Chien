# KẾ HOẠCH THỰC NGHIỆM (EXPERIMENT PROTOCOL) – ACC-AI-01

**Mã chức năng:** ACC-AI-01\
**Tên bài toán:** Xếp hạng phương án đối soát ngân hàng (Bank Reconciliation Ranking)\
**Truy vết:** ACC-FR-06 → ACC-MF-06 → ACC-AC-06\
**Luồng tích hợp:** ACC-MF-04\
**Người phụ trách:** Thành viên 4\
**Phiên bản:** 0.2\
**Ngày lập:** 24/12/2026\
**Trạng thái:** Pending G0

## 1. Câu hỏi nghiệp vụ và phạm vi áp dụng

Bài toán đặt ra là tại thời điểm đối soát, dựa trên thông tin của một dòng sao kê ngân hàng và danh sách bút toán còn mở, mô hình có thể tìm kiếm và xếp hạng các nhóm bút toán phù hợp hay không.

Mô hình cần hỗ trợ đối soát một–một và một–nhiều có giới hạn, đưa ra tối đa ba nhóm ứng viên kèm điểm xếp hạng và lý do đề xuất. Nếu dữ liệu không đầy đủ hoặc không có phương án phù hợp, hệ thống trả về trạng thái `abstained`.

Phương pháp thực hiện được xây dựng theo ACC-AI-01-RQ-01 đến RQ-10 trong `Modules/Accounting/REQUIREMENTS.md` và các quy định trong `AI_REQUIREMENTS_STANDARD.md`.

Tham khảo nghiệp vụ: Microsoft Dynamics 365 Business Central – Reconcile bank accounts with Copilot.

https://learn.microsoft.com/en-us/dynamics365/business-central/bank-reconciliation-with-copilot

Kết quả AI chỉ được sử dụng để hỗ trợ kế toán trong ACC-MF-04, không tự ghi sổ, tự thanh toán hoặc thay đổi chứng từ gốc. Việc áp dụng kết quả phải qua validator số dư, tiền tệ, quyền, phiên bản dữ liệu và xác nhận của kế toán.

## 2. Đơn vị dự đoán, target và cutoff

Đơn vị dự đoán là một context gồm dòng sao kê ngân hàng, snapshot các bút toán còn mở và thông tin phân bổ trước thời điểm đối soát.

Mỗi context có một tập nhóm ứng viên. Mô hình thực hiện xếp hạng các nhóm này dựa trên mức độ phù hợp với dòng sao kê.

Ground truth là nhóm bút toán đúng được xác minh từ dữ liệu nguồn và review theo hướng dẫn gán nhãn.

Các nhãn sử dụng gồm:

- Positive: nhóm ứng viên đúng đã xác minh.
- Negative và hard negative: nhóm sai đã xác minh, trong đó hard negative có đặc điểm gần giống nhóm đúng.
- Unknown: chưa đủ căn cứ xác định nhãn.
- No-match: đã xác nhận không có nhóm đối soát đúng trong phạm vi xét.

Cutoff là thời điểm hệ thống chốt snapshot để tạo đề nghị đối soát. Mọi đặc trưng đầu vào chỉ được tính từ dữ liệu đã tồn tại tại thời điểm này.

Không sử dụng bút toán tạo sau cutoff, thông tin phân bổ phát sinh sau cutoff hoặc các trường chứa đáp án làm đầu vào mô hình.

Trong bước khảo sát MoteML, ngày sao kê được sử dụng làm cutoff tạm thời. Quy tắc cutoff chính thức, horizon xác nhận nhãn và cửa sổ quan sát sẽ được thống nhất sau khi xác minh đầy đủ ngữ nghĩa thời gian của hai nguồn.

## 3. Đặc trưng đầu vào và sinh ứng viên

### 3.1. Đặc trưng đầu vào

Mô hình dự kiến sử dụng bốn nhóm đặc trưng chính:

| Nhóm đặc trưng | Nội dung |
|---|---|
| Số tiền | Số tiền giao dịch, tổng tiền ứng viên, chênh lệch tuyệt đối và tương đối, số dư còn mở |
| Thời gian | Ngày giao dịch, ngày bút toán, khoảng cách ngày, tuổi bút toán tại cutoff |
| Văn bản | Diễn giải sao kê, diễn giải bút toán, thông tin đối tác, độ tương đồng văn bản |
| Nghiệp vụ | Tiền tệ, chiều thu/chi, số lượng bút toán, số tiền đã phân bổ, trạng thái còn mở |

Các phép tính liên quan đến tiền sử dụng Decimal hoặc đơn vị tiền nhỏ nhất phù hợp để tránh sai số khi kiểm tra nghiệp vụ.

Những trường chứa thông tin đáp án như `matchId`, `targetAllocation` và `invoice_ids` không được sử dụng làm feature. Thông tin vendor trong answer_key cũng không được sử dụng để thu hẹp candidate pool theo đáp án.

### 3.2. Sinh nhóm ứng viên

Candidate generation được thực hiện trước khi xếp hạng. Các ứng viên được tạo từ những bút toán có đủ điều kiện tại cutoff.

Phương án dự kiến:

- Tạo nhóm một–một từ từng bút toán phù hợp.
- Tạo nhóm một–nhiều từ các bút toán có khả năng kết hợp.
- Thu hẹp không gian tìm kiếm dựa trên số tiền, ngày, diễn giải và điều kiện nghiệp vụ.

Số lượng ứng viên tối đa, giới hạn số bút toán trong nhóm và cửa sổ ngày sẽ được xác định trên dữ liệu phát triển, sau đó khóa trước khi đánh giá test cuối.

MoteML có nhóm thanh toán gồm tới 106 hóa đơn. Những nhóm vượt giới hạn tìm kiếm phải được thống kê riêng, không tự loại bỏ để làm tăng kết quả đánh giá.

Không sử dụng ground truth để đưa riêng nhóm đúng vào candidate pool khi đánh giá. Cần báo cáo tỷ lệ tìm được nhóm đúng ở bước candidate generation.

## 4. Quy mô dữ liệu và chiến lược chia tập

### 4.1. Nguồn dữ liệu

BenchRec được sử dụng làm nguồn chính với 219025 dòng giao dịch và 56074 nhóm matchId trong tập Train.

MoteML được sử dụng làm nguồn bổ sung với 2486 khoản thanh toán, 5720 bản ghi hóa đơn và 2485 nhóm khớp tổng tiền trong phép kiểm tra hiện tại.

Chi tiết nguồn, giấy phép và kết quả khảo sát được trình bày trong `data_schema_and_sources.md`. Các số liệu trên chưa phải số mẫu huấn luyện hợp lệ cuối cùng.

### 4.2. Quy mô tối thiểu

| Tiêu chí | Yêu cầu |
|---|---:|
| Contexts độc lập | ≥ 500 |
| Candidate objects | ≥ 2000 |
| Cặp có nhãn | ≥ 5000 |
| Test contexts | ≥ 100 |
| Hard negatives trên tổng negatives | ≥ 30% |

Ngoài quy mô trên, dataset phải có các trường hợp no-match, cold-start và candidate pool phù hợp với nghiệp vụ.

### 4.3. Chiến lược chia tập

Tỷ lệ chia tập dự kiến là 70% train, 15% validation và 15% test.

Nhóm sử dụng group split theo context, nguồn dữ liệu và thực thể liên quan để tránh cùng một giao dịch hoặc nhóm đối soát xuất hiện trong nhiều tập.

Tỷ lệ chia chỉ được áp dụng nếu tập test có ít nhất 100 contexts độc lập. Nếu số mẫu sau làm sạch không đủ, cần điều chỉnh tỷ lệ và được phê duyệt trước khi huấn luyện.

Các nguyên tắc chống data leakage:

- Chia tập trước augmentation, oversampling và các bước học chuẩn hóa dữ liệu.
- Chỉ fit scaler, vocabulary và các thành phần học từ dữ liệu trên train.
- Không sử dụng tập test để lựa chọn checkpoint, siêu tham số hoặc ngưỡng abstain.

BenchRec Eval/Solution đã được sử dụng để khảo sát cấu trúc và tính toàn vẹn nhãn, vì vậy không xem đây là tập dữ liệu hoàn toàn chưa từng được kiểm tra. Tập test cuối độc lập cần được xác định và ghi rõ trong manifest.

Bằng chứng G1 gồm dataset đã chuẩn hóa, hướng dẫn gán nhãn, manifest/checksum, split IDs, split hashes, phân bố nhãn, leakage audit và agreement đối với phần nhãn cần review độc lập.

### 4.4. Kết quả khảo sát tuần 1

#### Kết quả khảo sát Candidate Generation

Mẫu khảo sát BenchRec gồm 1.000 context, được lựa chọn
có điều kiện dựa trên tham chiếu lịch sử.

| Thông số | V1 | V2 |
|---|---:|---:|
| Context | 1.000 | 1.000 |
| Candidate Objects | 29.990 | 30.000 |
| Reference Coverage | 94,8% | 94,9% |
| One-to-one Coverage | 100% | 100% |
| One-to-many Coverage | 0/52 | 1/52 |
| Reference Hit@3 khảo sát | 93,9% | 94,0% |
| Reference Hit@5 khảo sát | 94,2% | 94,3% |
| MRR khảo sát | 0,930179 | 0,930513 |

Các chỉ số trên được tính bằng thứ tự ứng viên heuristic
và tham chiếu lịch sử trên cùng mẫu phát triển.

Không sử dụng các chỉ số này để tuyên bố đạt ngưỡng
nghiệm thu mô hình hoặc baseline chính thức.

V2 được giữ làm cấu hình khảo sát hiện tại.

#### Hạn chế của candidate pool

Candidate Generation hiện tại sử dụng:

- Khoảng thời gian tìm kiếm 30 ngày.
- Tối đa 20 candidate đơn.
- Tối đa 10 candidate nhóm.
- Pool tạo nhóm gồm tối đa 20 ledger.
- Nhóm gồm hai hoặc ba ledger.
- Kiểm tra tiền tệ và thời điểm giao dịch.
- Kiểm tra thời điểm import theo cutoff dự thảo.

V2 cho phép nhóm có thành viên khác dấu và thành viên
có số tiền lớn hơn số tiền giao dịch ngân hàng.

Vẫn còn 51/52 tham chiếu one-to-many không xuất hiện
trong candidate pool V2.

MoteML có 261 nhóm tham chiếu chứa hơn ba hóa đơn.

Giới hạn kích thước nhóm hiện tại chưa bao phủ đầy đủ
các cấu trúc đối soát nhiều hóa đơn quan sát được.

Số dư mở và lịch sử phân bổ chưa được xác minh.

Không sử dụng candidate pool V2 như bộ dữ liệu
đã hoàn tất nghiệm thu nghiệp vụ.

#### Phân chia dữ liệu dự thảo

##### 1. BenchRec

Đơn vị phân chia là nhóm context liên kết qua:

- Historical Match Group ID.
- Reference Ledger ID.
- Candidate Ledger ID.

Sử dụng Union-Find để xác định 547 nhóm liên kết.

Random seed: 42.

| Split | Context | Candidate | Component |
|---|---:|---:|---:|
| Draft Train | 700 | 21.000 | 384 |
| Draft Validation | 150 | 4.500 | 81 |
| Draft Test | 150 | 4.500 | 82 |

Tổng cộng 21 phép kiểm tra trùng ID đều đạt.

##### 2. MoteML

Phân chia sơ bộ theo tên đối tượng đã chuẩn hóa.

| Split | Context |
|---|---:|
| Draft Train | 1.739 |
| Draft Validation | 373 |
| Draft Test | 373 |

Tổng cộng 9 phép kiểm tra trùng ID đều đạt.

Một context có tham chiếu không đầy đủ được loại khỏi
bản chia dự thảo.

##### 3. Quy tắc sử dụng split

Toàn bộ 1.000 context BenchRec đã được sử dụng trong
quá trình khảo sát và điều chỉnh Candidate Generation.

Không được sử dụng bất kỳ phần nào của mẫu này
làm tập kiểm thử độc lập cuối cùng.

Bản chia MoteML cũng chỉ là bản dự thảo.

Chưa xác minh đầy đủ entity alias, văn bản gần trùng
và các nguy cơ leakage ngoài phạm vi kiểm tra ID.

Chưa có official test split.

## 5. Hai mô hình đối chứng (Baselines – EXP-02)

### 5.1. Baseline 1 – Exact amount/date + fuzzy text

Mã: `B1_ExactAmountDateFuzzy`.

Baseline này sử dụng các quy tắc đối soát dựa trên số tiền, khoảng cách ngày và độ tương đồng diễn giải.

Những ứng viên có số tiền phù hợp được ưu tiên, sau đó xét thêm ngày giao dịch và thông tin văn bản để phân biệt các trường hợp gần giống nhau.

Điều kiện số dư và tiền tệ được kiểm tra độc lập. Các trọng số và ngưỡng của baseline sẽ được xác định trên dữ liệu phát triển và khóa trước test.

### 5.2. Baseline 2 – Linear Ranker

Mã: `B2_LinearRanker`.

Sử dụng mô hình tuyến tính để học trọng số của các đặc trưng số tiền, ngày, văn bản và nghiệp vụ.

Hàm tính điểm:

`score(q, c) = wᵀx(q, c) + b`

Trong đó q là context, c là nhóm ứng viên, x là vector đặc trưng và w, b là các tham số được học từ tập train.

Có thể huấn luyện bằng pairwise logistic loss trên hiệu đặc trưng giữa ứng viên đúng và ứng viên sai.

Hai baseline và mô hình đề xuất sử dụng cùng split, candidate pool, thông tin tại cutoff, ground truth và cách tính metric. Ngân sách tuning cần được công bố để đảm bảo so sánh công bằng.

Baseline mạnh nhất được lựa chọn theo NDCG@5 trên validation và khóa trước khi đánh giá test.

## 6. Mô hình đề xuất

### 6.1. Kiến trúc mô hình

Mô hình dự kiến sử dụng Pairwise Neural Ranker, mã `M1_PairwiseNeuralRanker`.

Các đặc trưng số tiền, ngày và nghiệp vụ được kết hợp với vector biểu diễn văn bản từ encoder diễn giải. Sau đó, mạng MLP thực hiện tính điểm cho từng nhóm ứng viên.

Thành phần chính của mô hình gồm:

- Numeric branch xử lý đặc trưng số và nghiệp vụ.
- Text encoder xử lý diễn giải giao dịch.
- Feature fusion và MLP scoring head để tính điểm ranking.

Encoder và mô hình được vận hành nội bộ. Kiến trúc encoder cụ thể sẽ được lựa chọn dựa trên dữ liệu và khả năng phần cứng tại G0.

Mô hình phải có tham số được học từ dữ liệu, checkpoint thay đổi sau huấn luyện, train code, cấu hình và artifact checksum.

### 6.2. Hàm mất mát

Sử dụng Pairwise Logistic Ranking Loss:

`L = log(1 + exp(-(s_pos - s_neg)))`

Trong đó `s_pos` là điểm của nhóm ứng viên đúng và `s_neg` là điểm của nhóm ứng viên sai trong cùng context.

Mục tiêu của quá trình huấn luyện là giúp nhóm ứng viên đúng có điểm cao hơn nhóm sai. Các mẫu unknown không được sử dụng làm negative khi chưa xác minh.

### 6.3. Cấu hình thực nghiệm dự kiến

| Tham số | Giá trị dự kiến |
|---|---|
| Random seeds | 42, 102, 2026 |
| Learning rate | 0.0001, 0.0003, 0.001 |
| Hidden dimension | 64, 128 |
| Dropout | 0.1, 0.2 |
| Batch size | 32, 64 |
| Epoch tối đa | 30 |
| Early stopping | NDCG@5 trên validation |

Các tham số trên là cấu hình đề xuất ban đầu. Ngân sách tuning và cấu hình chính thức sẽ được chốt sau khi kiểm tra phần cứng.

Kết quả cần được báo cáo trên cả ba seed để đánh giá độ ổn định của mô hình.

### 6.4. Hard negatives và abstain

Hard negatives được lựa chọn từ những nhóm sai đã xác minh nhưng có số tiền, ngày giao dịch hoặc diễn giải gần giống nhóm đúng.

Các trường hợp sai tiền tệ hoặc vượt số dư phải được validator chặn. Cần phân biệt ứng viên sai dùng cho stress test với candidate pool hợp lệ dùng để đánh giá ranking.

Mô hình trả về `abstained` khi thiếu dữ liệu bắt buộc, không có ứng viên đủ điều kiện, không đủ căn cứ phân biệt ứng viên hoặc không đạt ngưỡng đã khóa.

Ranking score không mặc định là xác suất đúng. Ngưỡng abstain và phương pháp hiệu chuẩn confidence sẽ được xác định trên validation trước khi mở test.

## 7. Ablation Study (EXP-03)

Thực hiện hai thử nghiệm lược bỏ để đánh giá đóng góp của từng thành phần.

**ABL-01 – Loại bỏ đặc trưng văn bản:** Bỏ text encoder và đặc trưng tương đồng diễn giải, chỉ giữ số tiền, ngày và thông tin nghiệp vụ. Thử nghiệm nhằm đánh giá vai trò của văn bản trong việc phân biệt các giao dịch có số tiền gần giống nhau.

**ABL-02 – Loại bỏ hard negative sampling:** Thay chiến lược ưu tiên hard negatives bằng lấy mẫu negative thông thường đã xác minh. Thử nghiệm nhằm đánh giá ảnh hưởng của hard negatives đến chất lượng ranking.

Cả hai thử nghiệm sử dụng cùng split, candidate pool đánh giá và phương pháp tính metric với mô hình đầy đủ.

## 8. Chỉ số đánh giá và các ca khó

### 8.1. Chỉ số đánh giá

| Chỉ số | Mục tiêu |
|---|---|
| NDCG@5 | ≥ 0.65 |
| Recall@5 | ≥ 0.80 |
| Cải thiện NDCG@5 so với baseline mạnh nhất | ≥ 0.05 tuyệt đối |
| MRR | Báo cáo |
| Recall@3 | Báo cáo |
| No-match precision/recall | Báo cáo |
| Candidate generation recall | Báo cáo |
| Coverage, calibration và tỷ lệ abstained | Báo cáo |

NDCG@5 được đề xuất làm metric chính vì bài toán cần đánh giá cả khả năng tìm được nhóm đúng và vị trí của nhóm đó trong danh sách xếp hạng.

Các ngưỡng trên được lấy từ yêu cầu đề bài và chưa phải kết quả thực nghiệm.

Cần phân biệt kết quả ranking trên candidate pool với kết quả end-to-end. Trường hợp có đáp án đúng nhưng candidate generation không tìm được phải được ghi nhận là lỗi end-to-end.

Các context no-match được đánh giá riêng theo định nghĩa đã khóa, không tự gán giá trị NDCG hoặc MRR tùy ý.

Báo cáo CI 95% bằng bootstrap theo context độc lập hoặc nhóm thực thể phù hợp, đồng thời báo cáo khoảng tin cậy của chênh lệch so với baseline và kết quả của ba seed.

Kết quả được phân tích riêng theo nguồn dữ liệu, đối soát một–một, một–nhiều, kích thước nhóm, cold-start, no-match và các ca khó. Mỗi nhóm đánh giá cần ghi rõ số lượng mẫu.

### 8.2. Các ca khó bắt buộc

| Mã | Ca khó | Kết quả mong đợi |
|---|---|---|
| HC-01 | Phí ngân hàng | Nhận diện chênh lệch và cảnh báo hoặc đề xuất theo policy |
| HC-02 | Cùng số tiền khác khách hàng | Không ghép nhầm chỉ vì cùng số tiền |
| HC-03 | Gộp nhiều hóa đơn | Đề xuất đúng nhóm hoặc từ chối khi thiếu căn cứ |
| HC-04 | Sai tiền tệ | Không cho phép áp dụng nhóm sai tiền tệ |
| HC-05 | Chưa có bút toán | Trả no-match/abstained phù hợp, không tạo bút toán giả |

Ngoài các trường hợp riêng lẻ, dự kiến kiểm tra thêm hai tình huống kết hợp:

- Cùng số tiền khác đối tác và sai tiền tệ.
- Gộp nhiều hóa đơn và phát sinh phí ngân hàng.

Hiện tại MoteML đã có dữ liệu hỗ trợ trường hợp gộp nhiều hóa đơn. Những ca khó còn lại cần được xác minh thêm trên hai nguồn dữ liệu.

Các trường hợp trên mới là kế hoạch kiểm thử, chưa phải kết quả đã thực hiện.

### 8.3. Phân tích lỗi và kiểm thử tích hợp

Sau khi đánh giá mô hình, cần phân tích ít nhất 20 lỗi thực tế. Mỗi lỗi ghi context ID, candidate pool, ground truth, kết quả dự đoán, vị trí nhóm đúng, nguyên nhân giả thuyết, phạm vi ảnh hưởng và hướng xử lý.

Thực hiện ít nhất 30 ca kiểm thử tích hợp theo SYS-05, bao gồm luồng thành công, thiếu dữ liệu, cold-start, no-match, score thấp, sai quyền, thay đổi snapshot, retry trùng, model down/timeout/OOM và người dùng chấp nhận hoặc từ chối.

Cần kiểm tra thêm trường hợp hai người thao tác đồng thời, đảm bảo không áp dụng một kết quả đối soát nhiều lần.

### 8.4. Phạm vi đánh giá

Phân biệt Candidate Coverage với Ranking Quality; ghi rõ pool đầy đủ hay lấy mẫu, quy tắc tính metric cho context thiếu tham chiếu. Không loại ca khó để tăng metric.

## 9. Môi trường thực nghiệm và chạy nội bộ

Môi trường khảo sát hiện tại sử dụng Windows, VS Code, Git, PowerShell và Python 3.13.5. Các thư viện đã sử dụng gồm pandas và numpy.

Virtual environment được tạo riêng bên ngoài repository. Môi trường huấn luyện chính thức sẽ được xác nhận sau khi kiểm tra khả năng tương thích của thư viện và Docker.

| Nội dung | Cấu hình |
|---|---|
| CPU | Chờ xác nhận |
| RAM | Chờ xác nhận |
| GPU/VRAM | Chờ xác nhận |
| Thời gian tối đa mỗi lần train | Chờ chốt G0 |
| Ngân sách tuning | Chờ chốt G0 |
| Latency inference mục tiêu | Chờ chốt G0 |

Toàn bộ quá trình train, inference, embedding và evaluation được thực hiện trên hạ tầng do nhóm vận hành. Không sử dụng các dịch vụ hoặc API mô hình bên thứ ba để thay thế phần học của mô hình, kể cả fallback và model judge.

Khi tích hợp, mô hình được gọi qua service nội bộ và Laravel Queue theo kiến trúc chung của nhóm. Prediction job cần có idempotency, retry, timeout, failed state và model registry kèm version/checksum.

Cần đo thời gian chờ queue và inference p50/p95, RAM/VRAM/CPU, throughput và kích thước mô hình. Khi nguồn dữ liệu hoặc quyền thay đổi, kết quả cũ phải hết hiệu lực. Khi model gặp lỗi, luồng đối soát nghiệp vụ gốc vẫn phải hoạt động.

Việc chạy nội bộ sẽ được kiểm chứng khi nghiệm thu bằng cấu hình mạng và bằng chứng không gọi API bên ngoài.

## 10. Phê duyệt G0

Qua khảo sát, BenchRec và MoteML có khả năng hỗ trợ bài toán đối soát ngân hàng nhưng vẫn còn một số vấn đề cần hoàn thiện trước khi huấn luyện:

- Xác minh giấy phép, ngữ nghĩa nhãn, no-match và cold-start.
- Chốt cutoff, horizon, trạng thái bút toán mở và các ca khó bắt buộc.
- Chốt candidate pool, quy mô dữ liệu, phần cứng và ngân sách thực nghiệm.
- Thống nhất schema tích hợp với ACC-MF-04 và hoàn thiện bằng chứng G1.

Nếu không đủ dữ liệu hợp pháp và phù hợp, nhóm sẽ dừng tại G0 để báo cáo Leader hoặc giảng viên. Không sử dụng tập test toàn dữ liệu tự sinh để thay thế dữ liệu nghiệp vụ và không tự hạ ngưỡng nghiệm thu sau khi mở test.

| Cổng đánh giá | Trạng thái |
|---|---|
| G0 – Chốt bài toán | Pending |
| G1 – Dữ liệu | Chưa hoàn thành |
| G2 – Model | Chưa thực hiện |
| G3 – Tích hợp | Chưa thực hiện |
| G4 – Nghiệm thu | Chưa thực hiện |

**Người lập:** Thành viên 4.\
**Ngày lập:** 24/12/2026.\
**Người review:** Leader Accounting.\
**Người phê duyệt:** Chưa xác nhận.\
**Trạng thái:** Pending G0 Approval.
