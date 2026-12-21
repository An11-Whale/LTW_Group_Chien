# ERP.Core — Chuẩn yêu cầu và nghiệm thu AI do sinh viên tự xây dựng

Phiên bản 2.0 · Rà soát 15/12/2026 · **Bắt buộc**, cùng [hướng dẫn custom](CUSTOMIZATION_GUIDE.md) và [bộ yêu cầu chung](REQUIREMENTS.md).

## 1. Phạm vi và cách đọc RQ

Mỗi trong 24 phân hệ có đúng hai chức năng AI bắt buộc, được đặc tả tại mục 13 của file REQUIREMENTS.md riêng: tổng cộng 48 chức năng. Mỗi chức năng có nguồn phần mềm, dữ liệu, nhãn, thành phần phải học, baseline, luồng và tiêu chí nghiệm thu riêng. Không phải mọi chức năng cần một LLM hoặc một chatbot.

RQ ở đây là **requirement**: yêu cầu phải kiểm chứng được, không phải đề tài nghiên cứu chỉ mô tả ý tưởng. FR/MF/AC giữ vai trò truy vết chức năng/luồng/nghiệm thu. Các RQ-CORE làm rõ độ sâu của 5 luồng gốc; AI-01/02 tương ứng FR-06/07 và MF-06/07.

Nguồn thương mại chứng minh **hành vi có thật**. Kiến trúc model, dữ liệu tối thiểu và ngưỡng trong tài liệu này là **tiêu chuẩn bài tập do ERP.Core đặt ra**, không phải thuật toán bí mật, kết quả đo hay SLA do vendor công bố. Nguồn mô tả rule/optimization được đánh dấu rõ khi target mở rộng bằng model học; không gọi một rule engine là ML.

Hồ sơ hiện trạng nằm tại [rà soát triển khai](IMPLEMENTATION_AUDIT.md). Việc cập nhật tài liệu không đồng nghĩa đã xây dựng, huấn luyện hoặc triển khai 48 model.

## 2. Thế nào là tự build model?

Sinh viên phải thực hiện đầy đủ:

1. Định nghĩa input/output, đơn vị dự đoán, thời điểm dự đoán và nhãn có nguồn.
2. Viết pipeline xử lý dữ liệu, feature/tokenization, tách dữ liệu, train, validation, inference và evaluate có thể chạy lại bằng lệnh.
3. Huấn luyện từ đầu **hoặc fine-tune tham số** của model nền có giấy phép phù hợp. Với model nền phải công bố backbone, phiên bản, phần đóng băng/phần học, số tham số học và checkpoint/adapter thực sự thay đổi.
4. Giải thích được objective/loss, feature, negative sampling, calibration/uncertainty và lỗi của model trong bài toán của mình.
5. So sánh baseline và mô hình đề xuất công bằng; có ablation chứng minh phần tự xây có tác dụng.
6. Đóng gói suy luận nội bộ và tích hợp nghiệp vụ thực, có quyền, queue, version, phản hồi người dùng và xử lý lỗi.

Không đạt nếu chỉ: gọi API; tải model rồi chạy nguyên trạng; đổi prompt; tạo vector từ embedding đóng băng; ghép RAG có sẵn; regex/if-else; tính trung bình; một notebook fit model trên vài chục dòng; giao diện chatbot; hoặc dùng output ghi cứng. Các thành phần đó được dùng làm baseline/validator, không được tính là model tự build.

Có thể dùng thư viện huấn luyện. “Tự build” không yêu cầu viết lại tensor library, nhưng sinh viên phải làm chủ quy trình học và phần đóng góp. Cùng backbone được dùng lại; hai chức năng phải có target/loss/nhãn/đánh giá riêng và tham số học có thể truy vết. Không tách hai endpoint của cùng một task thành hai chức năng.

## 3. Hồ sơ dữ liệu và nhãn bắt buộc

### DATA-01 — Nguồn và quyền

Mỗi dataset có manifest: nguồn/URL hoặc chủ sở hữu, giấy phép/consent, thời điểm thu thập, khoảng thời gian, đơn vị mẫu, schema, phiên bản, checksum, số mẫu gốc/sau làm sạch, phân bố nhãn và phần bị loại. Không đưa PII/tài liệu khách hàng lên repo hoặc dịch vụ ngoài để gán nhãn/huấn luyện.

Dataset công khai phải khớp task và có mapping sang thực thể ERP được giải thích. Dữ liệu tổng hợp chỉ bổ sung train, stress test và fixture; **không được dùng tập test toàn dữ liệu tự sinh theo chính rule mà model đang học** để tuyên bố đạt nghiệp vụ. Nếu không có dữ liệu thật/benchmark hợp pháp đáp ứng bài toán, ghi “chưa đủ điều kiện huấn luyện”, không thay bằng Iris/Titanic hoặc dữ liệu ngẫu nhiên rồi nghiệm thu.

### DATA-02 — Nhãn và thời điểm

Ghi hướng dẫn nhãn, định nghĩa positive/negative/unknown, horizon và cửa sổ đủ quan sát. Với churn, trễ hạn, trễ tiến độ: không biến hồ sơ còn mở thành negative chỉ vì chưa thấy kết quả. Với ranking: “không click” không mặc định “không liên quan”.

Với nhãn chủ quan như relevance, tóm tắt, clause/policy: tối thiểu 20% mẫu kiểm tra có hai người gán độc lập; báo cáo agreement, xử lý bất đồng và giữ tập test do người đánh giá xác nhận. Nhãn do model sinh chưa được con người kiểm tra không phải ground truth độc lập.

### DATA-03 — Chống rò rỉ

- Chia train/validation/test trước augmentation, oversampling và học normalizer/vocabulary.
- Train 70%, validation 15%, test 15% là mặc định cho dữ liệu độc lập; nhóm cùng khách/tài liệu/thread/lô phải ở một split. Tỷ lệ khác phải được ghi trong protocol trước train.
- Bài toán thời gian dùng split theo thời gian và ít nhất ba rolling-origin folds; giữ test cuối cùng chưa đụng đến. Không shuffle dòng để đưa tương lai vào quá khứ.
- Mọi feature có cutoff/as-of; kết quả thanh toán, ngày nhận hàng, trạng thái đóng hoặc note nhập sau cutoff không được làm input dự đoán trước đó.
- Bản PDF khác tên nhưng cùng hash, ảnh cùng sản phẩm, bản dịch/paraphrase cùng nguồn không được chia sang cả train và test.
- Không tune ngưỡng, chọn checkpoint hoặc sửa prompt bằng kết quả test. Chỉ mở test cuối khi cấu hình đã khóa.

### DATA-04 — Quy mô sàn và ca khó

Các số sau là **mức sàn thiết kế đề bài**, không phải dữ liệu đã có, mức đảm bảo đủ học hoặc yêu cầu vendor. Đạt số lượng vẫn phải đạt tính đại diện và chất lượng nhãn. Nhóm chưa đủ dữ liệu phải xử lý tính khả thi trước khi nhận nghiệm thu; mọi ngoại lệ phải được Leader/chủ nhiệm chốt bằng văn bản **trước train**, không tự hạ ngưỡng sau khi xem test.

| Nhóm task | Quy mô sàn cho mỗi chức năng | Tách và ca khó bắt buộc |
| --- | --- | --- |
| Phân loại | 2.000 đối tượng độc lập; với đa lớp: ít nhất 100 đối tượng mỗi lớp nghiệp vụ và 30 mỗi lớp trong test. Với nhị phân hiếm: ít nhất 100 positive tổng, 30 positive test. | Có unknown/OOD khi task cần; test gồm nhóm mới, nhãn hiếm, dữ liệu thiếu và thay đổi phân bố. |
| Ranking / semantic search | 500 query/context độc lập, ít nhất 100 query test; ít nhất 2.000 candidate objects và 5.000 cặp có nhãn. Catalog nhỏ tự nhiên phải xin ngoại lệ trước train, giữ độ khó ứng viên. | Ít nhất 30% negative là hard negatives; query test có tập candidate thực tế được mô tả, không chỉ 1 positive + 1 negative ngẫu nhiên. Có no-match và cold-start. |
| Forecast | 20 chuỗi có ít nhất 104 mốc tuần hoặc độ phủ tương đương hai mùa; test cuối ít nhất 12 mốc. | Ba rolling folds; báo cáo từng horizon và slow/fast/new series, missing khác zero. |
| Hồi quy duration/delay | 2.000 công việc/PO lines đã đủ kết quả, ít nhất 20 nhóm supplier/task/operation phù hợp. | Holdout thời gian và nhóm mới; phân biệt censored/partial/changed scope. |
| Extraction / schema | 500 tài liệu/record độc lập, ít nhất 20 layout/schema/context variants; ít nhất 100 đối tượng test, trong đó 5 biến thể chưa thấy. | Thiếu trường, phủ định, mâu thuẫn, nhiều dòng/trang, đối tượng gần tên; số trường đúng không thay cho số tài liệu độc lập. |
| Sinh nội dung có nguồn | 500 cặp input–output đã review, ít nhất 100 input test độc lập; mỗi factual claim có span/record nguồn. | Ít nhất 20% test thiếu/mâu thuẫn nguồn hoặc có dữ kiện dễ bịa; có đoạn dài và dữ liệu riêng không được tiết lộ. |
| Vision | 1.000 ảnh từ ít nhất 200 sản phẩm/lô độc lập, ba loại lỗi + đạt; tối thiểu 30 sản phẩm/lô test mỗi lớp. | Chia theo sản phẩm/lô trước augment; thay ánh sáng, góc chụp, camera/loại sản phẩm phù hợp. |
| Anomaly | 20 chuỗi có 180 mốc trở lên, 100 sự kiện bất thường đã xác minh, 30 sự kiện test. | Báo cáo event-level và false alarms; lỗi được chèn tổng hợp báo cáo riêng, không thay bất thường đã xác minh. |
| Action extraction | 500 thread, ít nhất 1.000 action instances gán nhãn; ít nhất 100 thread test. | Có thread không có task, việc bị hủy/đổi owner/deadline và ngày tương đối theo timezone. |

Nếu cùng dataset phục vụ hai chức năng, mỗi chức năng vẫn phải có nhãn, split, baseline và báo cáo task riêng; công bố phần dữ liệu dùng chung, không cộng trùng để che thiếu mẫu.

## 4. Protocol thực nghiệm bắt buộc

### EXP-01 — Khóa thiết kế trước chạy

Nộp `experiment_protocol.md`: câu hỏi nghiệp vụ, target, feature/cutoff, data/split hashes, metric chính/phụ, baseline, phương pháp đề xuất, không gian tuning, ngân sách phần cứng/thời gian, ba seed khi có ngẫu nhiên, ngưỡng triển khai và người review.

### EXP-02 — Baseline công bằng

Mỗi chức năng có tối thiểu hai baseline: một cách cơ sở/rule phù hợp nghiệp vụ và một model thống kê/model nền chưa fine-tune. Dùng cùng split, candidate pool, feature nhìn được tại thời điểm dự đoán và ngân sách tuning được công bố. Không cho model đề xuất thấy dữ liệu nhiều hơn hoặc dùng dịch vụ ngoài trong khi baseline bị giới hạn.

### EXP-03 — Ablation và kiểm tra phần đóng góp

Ít nhất hai ablation có lý do: bỏ feature ngữ cảnh/thời gian, bỏ hard negatives, bỏ calibration, đóng băng encoder, bỏ adapter hoặc bỏ learned score. Không chỉ đổi seed rồi gọi là ablation. Với hai chức năng dùng chung backbone, tắt riêng phần học của mỗi task để chứng minh đóng góp.

### EXP-04 — Báo cáo đủ để đánh giá

Nộp metric overall và theo từng slice khó, confusion matrix/error distribution phù hợp, calibration/coverage khi có score, số mẫu mỗi slice, CI 95% bằng bootstrap theo đơn vị độc lập hoặc block/time series, ba seed khi có ngẫu nhiên. Với tập nhỏ hoặc CI chồng nhau, không tuyên bố chắc chắn model tốt hơn.

Lập danh sách ít nhất 20 lỗi thực của mỗi chức năng: input ID, dự đoán, ground truth, nguyên nhân giả thuyết, phạm vi ảnh hưởng và xử lý. Giữ riêng phần lỗi dùng để phát triển với test cuối; không sửa test để đạt.

## 5. Chất lượng tối thiểu và cách chốt ngưỡng

Đây là **ngưỡng đề bài ban đầu**, chưa có kết quả đo. Nhóm phải xác nhận tính khả thi với dữ liệu/hardware ở bước G0. Được thay ngưỡng bằng protocol có lý do và phê duyệt trước train; không tự hạ sau khi thất bại.

| Task | Chỉ số bắt buộc và ngưỡng ban đầu |
| --- | --- |
| Classification | Macro-F1 ≥ 0,75; recall từng lớp nghiệp vụ ≥ 0,60; báo cáo PR-AUC cho lớp hiếm, Brier/ECE và coverage khi abstain. ECE với binning đã chốt ≤ 0,10 khi công bố xác suất. |
| Ranking/search | NDCG@5 ≥ 0,65, Recall@5 ≥ 0,80 trên candidate pool được chốt; báo cáo MRR và no-match precision/recall. Kết quả full-catalog và sampled-candidate phải phân biệt. |
| Forecast | WAPE hoặc MASE trên ba rolling folds; lỗi gộp giảm tương đối ≥ 10% so với seasonal-naive, không giảm giả bằng chỉ chọn chuỗi dễ. Pinball loss và độ phủ interval 80% phải báo cáo; mục tiêu coverage 70–90%. WAPE không xác định khi tổng actual bằng 0: dùng MASE/MAE theo protocol. |
| Regression | MAE giảm tương đối ≥ 10% so với baseline median/linear tốt nhất đã chốt; báo cáo P90 absolute error và quantile pinball/coverage. |
| Extraction | Macro field/span F1 ≥ 0,85; bảng nhiều dòng: cell F1 ≥ 0,75 và row alignment accuracy phải báo cáo. Kiểm tra định dạng, currency, tổng tiền là validator độc lập. |
| Structured schema | JSON/DSL parse và type-check thành công ≥ 98%; field/relation/task semantic F1 ≥ 0,85. Dữ liệu nguy hiểm qua compiler phải bị từ chối 100% trên bộ ca bảo mật bắt buộc. |
| Grounded generation | Ít nhất 95% factual claims của output được chấp nhận có nguồn hỗ trợ; tối thiểu 90% các trường hợp thiếu nguồn phải từ chối/cảnh báo đúng. Báo cáo độ đầy đủ ý và tỷ lệ output bị chặn; không đạt bằng cách từ chối mọi input. Ít nhất 80% input answerable trong bộ test chuẩn phải tạo output đủ ý theo rubric đã khóa. |
| Vision | Macro-F1 ≥ 0,80; recall từng lỗi quan trọng ≥ 0,85. Nếu detection/segmentation, báo cáo mAP/IoU và ngưỡng ứng với recall; không thay bằng accuracy trên tập đa số đạt. |
| Anomaly | Event recall ≥ 0,75 và precision ≥ 0,60 tại cùng ngưỡng; tối đa 1 false alert/chuỗi/30 mốc, đánh giá riêng theo chế độ mùa vụ. Chốt cách ghép event trước evaluate. |
| Action extraction | Action span F1 ≥ 0,80; owner và due-date exact match ≥ 0,80 trên action có trường; false task trên no-action threads ≤ 5%. |

Mô hình đề xuất phải cải thiện metric chính so với **baseline mạnh nhất đã chốt**: tối thiểu 5 điểm phần trăm với metric 0–1; các task lỗi/forecast/regression dùng giảm tương đối 10% nêu trên. Generation dùng rubric groundedness/completeness và so sánh với model nền; không chỉ BLEU/ROUGE. Báo cáo CI của chênh lệch và trade-off; không dùng một chỉ số trung bình để che slice quan trọng bị hỏng.

Nếu baseline đã gần trần hoặc mục tiêu không phù hợp task, chốt tiêu chí thay thế từ G0, ví dụ giữ chất lượng nhưng giảm latency/memory ≥ 20% và không vi phạm guardrail. Không tự kết luận đạt chỉ vì gọi một model lớn hơn.

## 6. Nghiệm thu tích hợp và độ khó bắt buộc

### SYS-01 — Vòng đời dự đoán

`requested → queued → running → proposed / abstained / failed → accepted / rejected / expired`. Lưu input_snapshot/hash, model/checkpoint/tokenizer/schema version, requester, quyền, cutoff, output, nguồn, confidence và thời gian. Trạng thái đề xuất không thay trạng thái chứng từ gốc.

### SYS-02 — Quyền và đồng thời

Kiểm tra quyền lúc tạo job, khi chạy và trước khi trả/áp kết quả. ACL/phiên bản nguồn thay đổi làm kết quả hết hiệu lực; không chỉ ẩn nút. Kiểm tra IDOR, khách/đơn vị khác, cache/export, nguồn bị thu hồi, hai người chấp nhận cùng kết quả và retry sau timeout. Dùng idempotency key và transaction phù hợp.

### SYS-03 — Giải thích và người duyệt

UI phải hiển thị dữ liệu gốc và phần đề nghị, nguồn, confidence/uncertainty có hiệu chuẩn phù hợp, thông tin thiếu và nút chấp nhận/từ chối. Giữ lý do override; không tự biến feature attribution/tương quan thành nguyên nhân. AI không tự ghi sổ, trả tiền, ký hợp đồng, đổi quyền, phạt nhân viên hoặc công bố tài liệu.

### SYS-04 — Vận hành thực

Đóng gói train/inference tách biệt; model registry có version và checksum; tác vụ dài chạy queue có timeout, failed state, retry chống trùng. Đo p50/p95 queue wait và inference riêng, RAM/VRAM/CPU, kích thước model và throughput trên cấu hình ghi rõ. Chốt budget từ G0, không áp 5 giây cho mọi lượt Qwen sinh dài.

Kiểm tra tối thiểu: 1 và 5 job đồng thời, model down/timeout, worker restart giữa chừng, OOM có kiểm soát và rollback checkpoint. Thanh toán/bán hàng nghiệp vụ không được ngừng chỉ vì gợi ý AI bị lỗi. Có phát hiện data drift cơ bản và quy trình retrain/rollback do Leader quyết định.

### SYS-05 — Bộ tình huống chống làm bài quá cơ bản

Mỗi chức năng có ít nhất 30 ca kiểm tra nghiệp vụ tích hợp, gồm đủ: happy path, thiếu dữ liệu, OOD/cold-start, mâu thuẫn, score thấp/abstain, không có quyền, nguồn đổi version, retry trùng, lỗi model và người dùng từ chối. Hai ca khó riêng trong mô tả chức năng phải có test data và kết quả mong đợi, không chỉ ghi trong báo cáo.

Năm luồng gốc của mỗi phân hệ phải hiện thực các hợp đồng RQ-CORE tại mục 12: chứng từ/version thực, trạng thái hợp lệ, ràng buộc dữ liệu, tranh chấp đồng thời, tích hợp qua nguồn và đối soát. CRUD vài bảng cộng hai nút AI không đạt phân hệ.

## 7. Module AI tuyệt đối không gọi API bên thứ ba

### LOCAL-01 — Ranh giới

Tất cả model suy luận, embedding, rerank, OCR, verifier, gán nhãn bằng model, huấn luyện và đánh giá của Module AI phải do nhóm vận hành trên máy/Docker/hạ tầng nội bộ được xác định. Cấm hosted APIs, proxy đến vendor, cloud fallback, remote model judge, telemetry gửi prompt/tài liệu và tool/web search từ luồng xử lý Module AI.

HTTP giữa Laravel–Ollama–Qdrant–model server do nhóm tự vận hành là giao tiếp nội bộ được phép. “Không có API key” hoặc IP private không chứng minh endpoint thuộc nhóm. Registry phải ghi service, chủ vận hành, image/model checksum và mạng cho phép.

Chuẩn này áp dụng local inference cho cả 48 chức năng; Module AI có bộ kiểm tra cấm API ngoài riêng. Thư viện/bộ trọng số có thể được tải ở **bước chuẩn bị có kiểm soát**, có license/checksum; runtime không được âm thầm tải model/dependency hay gọi dịch vụ ngoài.

### LOCAL-02 — Thực thi kỹ thuật phải có

- Allowlist đích HTTP theo service/port nội bộ, validate cả URL/redirect; không chấp nhận URL tùy ý qua màn hình settings.
- Runtime network deny-egress ra Internet; chặn cả DNS/IPv4/IPv6/proxy ngoài, vẫn cho phép luồng nội bộ đã khai báo. Container train/evaluate cũng không được dùng API ngoài để thay bài học.
- Tắt cloud mode/telemetry và mọi remote-code/plugin không được review. `OLLAMA_NO_CLOUD` là một lớp cấu hình, không thay firewall/allowlist.
- Không gửi nội dung tài liệu ra ngoài qua ảnh Markdown, link preview, remote OCR hoặc callback. Tài liệu và prompt là dữ liệu không tin cậy, không phải lệnh được phép thực thi.

### LOCAL-03 — Bằng chứng nghiệm thu bắt buộc

1. Khởi động runtime với Internet bị chặn, model/artifacts đã chuẩn bị; chạy parse–index–retrieve–rerank–Qwen 2.5–verify–mở trích dẫn.
2. Thử cấu hình endpoint vendor, domain giả, IP ngoài và redirect nội bộ→ngoài: đều bị chặn trước khi gửi dữ liệu.
3. Chạy cả nhánh timeout/retry/error: không phát sinh cloud fallback.
4. Nộp cấu hình network/allowlist, danh sách endpoint thực, dependency audit và network trace/deny logs cho toàn bộ kịch bản; HTTP fake trong unit test không đủ.
5. Kiểm tra nội dung log/metrics không chứa prompt/tài liệu/secret ngoài phạm vi cho phép.

Hiện code có URL model cấu hình được và chưa có bằng chứng runtime deny-egress; vì vậy đây là yêu cầu cần hiện thực, không phải trạng thái đã đạt. Xem [audit](IMPLEMENTATION_AUDIT.md).

## 8. Bộ bàn giao và các cổng đánh giá

| Cổng | Bằng chứng bắt buộc | Không được vượt cổng nếu thiếu |
| --- | --- | --- |
| G0 — Chốt bài toán | FR/MF/RQ, nguồn cụ thể, chính sách chưa chốt, data feasibility, protocol, ngưỡng/hardware được Leader/chủ nhiệm duyệt. | Không tự tạo nghiệp vụ hoặc nhận bài không có dữ liệu. |
| G1 — Dữ liệu | Dataset/labeling guide, manifest/checksum, split IDs, leakage audit, phân bố và agreement. | Không train rồi mới chia test hoặc gán lại nhãn theo dự đoán. |
| G2 — Model | Code train/infer/eval, checkpoints, configs, seeds, baselines, hai ablation, kết quả và CI/slice/error analysis. | Chỉ model tải sẵn, prompt hoặc notebook demo không đạt. |
| G3 — Tích hợp | Migration/API/UI/queue, 30 ca mỗi chức năng, quyền/version/idempotency, model down và vận hành. | Chỉ báo cáo accuracy hoặc screenshot không đạt. |
| G4 — Nghiệm thu | Demo end-to-end 7 flows, tái lập từ checkout sạch, rollback, local-only network evidence; Leader tích hợp repo gốc. | Thiếu một trong hai chức năng hoặc cấm API ngoài không đạt thì phân hệ chưa hoàn thành. |

Mỗi phân hệ bàn giao tối thiểu: `CUSTOMIZATION.md`, `AI_MODEL_CARD.md` cho hai task, `experiment_protocol.md`, schema/manifest dataset, script chuẩn bị/train/evaluate/serve, artifact manifest/checksums, báo cáo metric/slices/CI/ablation/lỗi, API contract, test matrix và runbook Docker. Tên file triển khai có thể khác nếu có mapping rõ; không commit dữ liệu riêng hoặc trọng số lớn vào Git.

Tái lập bằng lệnh trên môi trường đã mô tả, từ input snapshot đến output; notebook chỉ là tài liệu phụ. Sinh viên phải giải thích được từng bước và huấn luyện lại phần học của chính mình; Leader kiểm tra PR theo [mẫu](.github/PULL_REQUEST_TEMPLATE.md).
