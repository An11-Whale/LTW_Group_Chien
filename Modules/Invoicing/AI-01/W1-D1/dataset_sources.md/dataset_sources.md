
# W1-D1 – Khảo sát nguồn dữ liệu hóa đơn

## 1. Mục tiêu khảo sát

Khảo sát các nguồn dữ liệu hóa đơn và biên lai có khả năng phục vụ bài toán AI-01 – trích xuất thông tin hóa đơn từ nhiều mẫu, nhiều dòng sản phẩm.

Các tiêu chí đánh giá:

- **Nguồn và quyền sử dụng:** Nguồn công bố, tác giả, giấy phép hoặc điều kiện sử dụng.
- **Quy mô:** Số lượng ảnh/tài liệu, số lượng tài liệu có annotation và số lượng mẫu bố cục.
- **Ngôn ngữ:** Tiếng Việt, tiếng Anh hoặc đa ngôn ngữ.
- **Cấu trúc annotation:** Nội dung văn bản, nhãn thực thể, bounding box (bbox), polygon và tọa độ.
- **Mức độ đáp ứng AI-01:** Có nhãn thông tin đầu hóa đơn và nhãn chi tiết từng dòng sản phẩm hay không.
- **Dữ liệu cá nhân:** Có chứa thông tin định danh, thông tin liên hệ hoặc thông tin nhạy cảm hay không.

Theo yêu cầu AI-01, dữ liệu cần hỗ trợ gán nhãn các trường đầu hóa đơn như số hóa đơn, nhà cung cấp, ngày lập, thuế, tổng tiền; đồng thời phải có ground truth cho từng dòng sản phẩm, gồm mô tả sản phẩm, số lượng và đơn giá.

---

## 2. Nguồn dữ liệu FATURA2

- **Tên:** FATURA Dataset.
- **Nguồn chính thức:** https://zenodo.org/records/10371464
- **Tác giả:** Mahmoud Limam, Marwa Dhiaf, Yousri Kessentini.
- **Năm công bố:** 2023.
- **Giấy phép:** CC BY 4.0.
- **Ngôn ngữ:** Tiếng Anh.

### 2.1. Quy mô dữ liệu

Theo trang công bố của tác giả:

- 10.000 ảnh JPG nền trắng.
- 10.000 ảnh JPG nền màu, sử dụng cùng nội dung hóa đơn với bộ nền trắng.
- 50 template hóa đơn.
- 200 hóa đơn được tạo cho mỗi template.
- 24 lớp thông tin hóa đơn.
- Có ba định dạng annotation: Original Format, COCO-compatible Format và LayoutLM Hugging Face Format.

**Lưu ý:** Không tính 10.000 ảnh nền trắng và 10.000 ảnh nền màu thành 20.000 hóa đơn độc lập. Hai nhóm ảnh có cùng nội dung hóa đơn, khác nhau về nền hiển thị.

Tác giả cũng công bố hai chiến lược chia dữ liệu. Trong đó, chiến lược thứ hai chia các template thành nhóm huấn luyện và nhóm template dành cho validation/test, nhằm đánh giá khả năng tổng quát hóa trên bố cục chưa xuất hiện trong tập huấn luyện. Validation và test sử dụng cùng nhóm template nhưng gồm các ảnh khác nhau.

### 2.2. Cấu trúc annotation đã khảo sát

**a. Original Format**

Qua kiểm tra các file JSON, dữ liệu có các trường như:

- DATE
- NUMBER
- SELLER_NAME
- SELLER_ADDRESS
- BUYER
- TOTAL
- TAX
- SUB_TOTAL
- DISCOUNT
- PAYMENT_DETAILS
- TABLE
- OTHER

Một số trường có nội dung văn bản và tọa độ bounding box.

Cấu trúc trường không hoàn toàn giống nhau giữa các template. Ví dụ, có template sử dụng NUMBER, trong khi template khác có PO_NUMBER. Không nên mặc định hai trường này mang cùng ý nghĩa nghiệp vụ.

Đối với thông tin sản phẩm, dữ liệu có vùng TABLE. Tuy nhiên, trong các mẫu JSON đã kiểm tra, chưa xác minh được annotation riêng cho từng ô sản phẩm như tên sản phẩm, số lượng và đơn giá. Một số nội dung văn bản liên quan đến bảng có thể xuất hiện trong OTHER.

**b. LayoutLM Hugging Face Format**

Có các thành phần:

- words: danh sách từ được nhận diện.
- bboxes: tọa độ các vùng văn bản.
- ner_tags: nhãn nhận diện thực thể tương ứng.

Định dạng này phù hợp để khảo sát bài toán nhận diện thực thể trên tài liệu có kết hợp thông tin văn bản và vị trí.

**c. COCO-compatible Format**

Các file đã kiểm tra có những trường:

- image_id
- class_labels
- boxes
- orig_size

Trong đó, boxes lưu tọa độ các vùng được gán nhãn; class_labels lưu mã lớp tương ứng.

Chưa tìm thấy bảng ánh xạ trực tiếp giữa class ID và tên lớp trong các file COCO đã kiểm tra. Vì vậy, chưa tự suy đoán tên lớp dựa trên thứ tự danh sách lớp được công bố.

### 2.3. Khả năng đáp ứng AI-01

| Tiêu chí | Kết quả khảo sát |
|---|---|
| Ảnh hóa đơn | Có |
| Nhiều bố cục | Có, 50 template |
| Văn bản và bbox | Có |
| Nhãn thực thể | Có trong định dạng LayoutLM |
| Vùng bảng sản phẩm | Có vùng TABLE |
| Nhãn riêng từng ô sản phẩm | Chưa xác minh đầy đủ |
| Tên sản phẩm, số lượng, đơn giá từng dòng | Chưa xác minh đầy đủ |
| Dữ liệu tiếng Việt | Không, dữ liệu tiếng Anh |

FATURA2 có ưu điểm về quy mô và độ đa dạng bố cục. Tuy nhiên, cần kiểm tra sâu hơn annotation của bảng sản phẩm trước khi kết luận có thể sử dụng làm ground truth cho toàn bộ yêu cầu trích xuất nhiều dòng.

### 2.4. Giấy phép và dữ liệu cá nhân

- Trang công bố ghi nhận giấy phép CC BY 4.0.
- Theo mô tả nghiên cứu, dữ liệu được tạo từ các template hóa đơn và nội dung văn bản được tạo từ kho văn bản có sẵn.
- Các mẫu có trường thông tin dạng tên, địa chỉ, email và tài khoản ngân hàng.

Do đó, cần ghi nhận đây là dữ liệu tổng hợp theo mô tả của tác giả; không mặc định các thông tin hiển thị là dữ liệu cá nhân thật. Khi đưa vào dự án vẫn cần lưu nguồn và tuân thủ điều kiện ghi công của giấy phép.

### 2.5. Đánh giá sơ bộ

FATURA2 phù hợp để khảo sát và thử nghiệm nhận diện bố cục, trích xuất thông tin đầu hóa đơn và đánh giá khả năng tổng quát hóa trên nhiều template.

Tuy nhiên, chưa đủ bằng chứng để khẳng định bộ dữ liệu đáp ứng đầy đủ yêu cầu gán nhãn từng ô sản phẩm của AI-01.

**Trạng thái:** Nguồn tiềm năng, tiếp tục đánh giá; chưa chốt làm nguồn huấn luyện chính thức.

---

## 3. Nguồn dữ liệu UIT-MLReceipts

- **Tên:** UIT-MLReceipts – A Multilingual Benchmark for Detecting and Recognizing Key Information in Receipts.
- **Nguồn bài báo:** https://www.rev-jec.org/index.php/rev-jec/article/view/330
- **Nguồn dữ liệu được bài báo công bố:** http://tinyurl.com/uit-ml-receipts
- **Tác giả:** Khang Tan Tran Minh Nguyen.
- **Năm công bố:** 2024.
- **Ngôn ngữ:** Tiếng Việt và tiếng Anh.
- **Điều kiện sử dụng theo bài báo:** Nghiên cứu phi thương mại.

### 3.1. Quy mô dữ liệu

Theo bài báo:

- Tổng cộng 2.147 ảnh biên lai.
- Train: 1.000 ảnh.
- Validation: 358 ảnh.
- Test: 789 ảnh.
- Bốn nhóm thông tin chính:
  - SELLER: Tên người bán/cửa hàng.
  - ADDRESS: Địa chỉ cửa hàng.
  - TIMESTAMP: Thời gian in biên lai.
  - TOTAL_COST: Tổng số tiền khách hàng phải thanh toán.

Dữ liệu được thu thập từ nhiều loại địa điểm như nhà hàng, quán cà phê, nhà sách, cửa hàng tiện lợi và siêu thị tại Việt Nam. Ảnh có sự đa dạng về bố cục, phông chữ, góc chụp, độ sáng và chất lượng.

### 3.2. Kết quả kiểm tra phiên bản Kaggle đã tải

**Nguồn Kaggle:** https://www.kaggle.com/datasets/hpgiakhang1405/vietreceipt-ocr

Trong bộ dữ liệu đã tải, thư mục UIT-MLReceipts có:

- 2.147 file ảnh.
- Một file annotations.jsonl gồm 1.246 bản ghi.
- Phân chia trong file JSONL:
  - Train: 872 bản ghi.
  - Validation: 187 bản ghi.
  - Test: 187 bản ghi.
- Tổng cộng 51.211 OCR annotations.

Như vậy, số ảnh trong thư mục và số bản ghi annotation JSONL không trùng nhau. Phiên bản dữ liệu đã tải cần được xác minh thêm về phạm vi đóng gói, phiên bản annotation và mối liên hệ với bộ dữ liệu trong bài báo.

**Lưu ý:** Không được mặc định cả 2.147 ảnh đều có annotation trong JSONL hiện tại.

### 3.3. Cấu trúc annotation thực tế trong JSONL

Qua kiểm tra các bản ghi JSONL:

**Thông tin cấp ảnh:**
- id
- image
- width
- height
- split

**Thông tin cấp vùng OCR:**
- id
- polygon
- text
- legibility

Trong đó:

- polygon: tọa độ bốn đỉnh của vùng văn bản.
- text: nội dung văn bản được gán nhãn.
- legibility: mức độ dễ đọc của văn bản.

Các polygon được kiểm tra có thứ tự điểm: top-left → top-right → bottom-right → bottom-left.

Tọa độ polygon là tọa độ pixel tuyệt đối, dựa trên width và height của ảnh. Có thể chuyển sang tọa độ chuẩn hóa hoặc bounding box trong bước tiền xử lý. Tuy nhiên, nên giữ polygon gốc để không làm mất thông tin hình học của vùng văn bản.

### 3.4. Phân bố chất lượng văn bản

Kết quả thống kê trên 51.211 OCR annotations:

| Mức độ | Số lượng | Tỷ lệ |
|---|---:|---:|
| clear | 50.891 | 99,375% |
| unreadable | 166 | 0,324% |
| partial | 154 | 0,301% |
| **Tổng** | **51.211** | **100%** |

### 3.5. Đối chiếu annotation với yêu cầu AI-01

Bài báo UIT-MLReceipts mô tả bốn lớp thông tin SELLER, ADDRESS, TIMESTAMP và TOTAL_COST, có bounding box và nhãn phân loại.

Tuy nhiên, trong file JSONL của phiên bản Kaggle đã kiểm tra, không tìm thấy các nhãn semantic này ở cấp bản ghi hoặc cấp vùng OCR. Các vùng chỉ có polygon, text và legibility.

Do đó, cần phân biệt:

- **Theo bài báo:** Bộ dữ liệu có bốn nhóm nhãn thông tin quan trọng của biên lai.
- **Theo phiên bản JSONL đã kiểm tra:** Annotation hiện có là cấp OCR, chưa có nhãn semantic tương ứng trong cấu trúc file.
- **Đối với AI-01:** Chưa có ground truth cho các trường hóa đơn nhà cung cấp và từng dòng sản phẩm như mô tả, số lượng, đơn giá.

### 3.6. Giấy phép và dữ liệu cá nhân

Bài báo công bố dữ liệu phục vụ nghiên cứu phi thương mại. Phiên bản Kaggle là bản đóng gói lại, vì vậy cần tiếp tục xác minh điều khoản sử dụng và nguồn gốc dữ liệu trước khi sử dụng trong dự án.

Dữ liệu được thu thập từ biên lai thực tế nên có khả năng chứa tên cửa hàng, địa chỉ và thông tin giao dịch. Cần kiểm tra nội dung ảnh, đánh giá rủi ro dữ liệu cá nhân và thực hiện biện pháp bảo vệ phù hợp trước khi đưa vào môi trường huấn luyện hoặc kiểm thử.

### 3.7. Đánh giá sơ bộ

UIT-MLReceipts có giá trị bổ trợ cho OCR tiếng Việt và định vị vùng văn bản trên biên lai. Dữ liệu có ảnh thực tế với nhiều điều kiện chụp khác nhau, phù hợp để khảo sát khả năng nhận diện văn bản trong môi trường tiếng Việt.

Tuy nhiên, phiên bản JSONL đã kiểm tra chưa có nhãn semantic và chưa có ground truth chi tiết từng dòng sản phẩm. Sự khác biệt giữa số ảnh công bố và số bản ghi annotation cũng cần được xác minh.

**Trạng thái:** Nguồn bổ trợ tiềm năng cho OCR tiếng Việt; chưa đủ điều kiện làm nguồn huấn luyện chính cho toàn bộ AI-01.

---

## 4. Nguồn dữ liệu MC-OCR

- **Tên:** RIVF2021 MC-OCR Dataset.
- **Nguồn chính thức:** https://www.rivf2021-mc-ocr.vietnlp.com/dataset
- **Nguồn Kaggle đã tải:** https://www.kaggle.com/datasets/hpgiakhang1405/vietreceipt-ocr
- **Ngôn ngữ:** Tiếng Việt.
- **Mục đích công bố:** Nghiên cứu và cuộc thi nhận dạng văn bản trên biên lai.

### 4.1. Quy mô dữ liệu

Theo trang chính thức của MC-OCR:

- Có hơn 2.000 ảnh biên lai.
- Dữ liệu được đóng góp bởi hơn 50 người.
- Mỗi ảnh được người gán nhãn chú thích các dòng văn bản tương ứng.

Phiên bản Kaggle đã tải có thư mục mc_ocr với 1.284 ảnh theo kết quả kiểm tra trực tiếp.

**Lưu ý:** Số lượng 1.284 ảnh là số lượng trong bản Kaggle đã tải, không thay thế số liệu công bố của bộ dữ liệu chính thức. Cần xác minh xem đây là bản trích xuất, bản đóng gói lại hay một phiên bản có phạm vi dữ liệu khác.

### 4.2. Cấu trúc annotation

Theo tài liệu chính thức, dữ liệu huấn luyện có các trường:

- img_id
- anno_polygons
- anno_num
- anno_texts
- anno_labels
- anno_image_quality

Trong đó:

- anno_polygons: vùng tọa độ văn bản.
- anno_texts: nội dung văn bản tương ứng.
- anno_labels: nhãn phân loại.
- anno_image_quality: thông tin đánh giá chất lượng ảnh.

Dữ liệu kiểm thử có cấu trúc đơn giản hơn, gồm img_id, anno_texts và anno_image_quality.

Bộ dữ liệu có thể hỗ trợ nhận diện văn bản và một số thông tin quan trọng trên biên lai. Tuy nhiên, cần kiểm tra chính xác các nhãn và cấu trúc của phiên bản Kaggle trước khi kết luận có thể dùng cho từng trường dữ liệu của AI-01.

### 4.3. Điều kiện sử dụng

Theo trang dữ liệu chính thức:

- Dữ liệu thuộc VNDAG và được cung cấp cho mục đích nghiên cứu.
- Người dùng phải ký thỏa thuận sử dụng dữ liệu.
- Gửi thỏa thuận đến địa chỉ vndag@vietnlp.com để đăng ký trước khi sử dụng dữ liệu.

Vì vậy, không mặc định bản dữ liệu được tải từ Kaggle có thể được sử dụng tự do chỉ vì có thể tải xuống. Cần kiểm tra điều khoản của bản Kaggle và đối chiếu với điều kiện của nguồn gốc chính thức.

### 4.4. Khả năng đáp ứng AI-01

- Có dữ liệu biên lai tiếng Việt.
- Có annotation vùng văn bản và nội dung OCR.
- Có thể hỗ trợ khảo sát nhận diện văn bản tiếng Việt.
- Chưa xác minh được ground truth đầy đủ cho các trường hóa đơn nhà cung cấp.
- Chưa có bằng chứng xác nhận nhãn riêng cho tên sản phẩm, số lượng và đơn giá từng dòng trong phiên bản đã tải.

### 4.5. Đánh giá sơ bộ

MC-OCR có tiềm năng bổ trợ cho giai đoạn OCR tiếng Việt. Tuy nhiên, dữ liệu tập trung vào biên lai và nhận diện văn bản, không đồng nghĩa với việc đã có đầy đủ nhãn phục vụ trích xuất thông tin hóa đơn nhiều dòng.

Ngoài ra, điều kiện sử dụng dữ liệu chính thức yêu cầu đăng ký và ký thỏa thuận.

**Trạng thái:** Nguồn bổ trợ tiềm năng cho OCR; cần xác minh quyền sử dụng và annotation của phiên bản Kaggle trước khi đưa vào dự án.

---

## 5. Bảng tổng hợp so sánh các nguồn dữ liệu

| Tiêu chí | FATURA2 | UIT-MLReceipts | MC-OCR |
|---|---|---|---|
| Ngôn ngữ | Tiếng Anh | Việt - Anh | Tiếng Việt |
| Quy mô công bố | 10.000 hóa đơn, 50 template | 2.147 ảnh | Hơn 2.000 ảnh |
| Phiên bản đã tải/kiểm tra | FATURA2.zip | 2.147 ảnh, 1.246 bản ghi JSONL | 1.284 ảnh trong Kaggle |
| Annotation văn bản | Có | Có | Có |
| Bbox/polygon | Có bbox | Có polygon | Có polygon |
| Nhãn semantic | Có nhiều lớp | Bài báo công bố 4 lớp; JSONL Kaggle chưa thấy | Có nhãn theo tài liệu chính thức; cần kiểm tra bản tải |
| Nhãn từng ô sản phẩm | Chưa xác minh đầy đủ | Chưa có bằng chứng | Chưa có bằng chứng |
| Giấy phép/điều kiện | CC BY 4.0 | Nghiên cứu phi thương mại theo bài báo; bản Kaggle cần xác minh | Phải ký thỏa thuận với VNDAG theo nguồn chính thức |
| Vai trò tiềm năng | Bố cục và thông tin hóa đơn | OCR tiếng Việt, định vị vùng văn bản | OCR tiếng Việt, định vị vùng văn bản |

---

## 6. Đối chiếu với yêu cầu dữ liệu AI-01

AI-01 cần dữ liệu có khả năng hỗ trợ:

1. Trích xuất thông tin đầu hóa đơn: số hóa đơn, nhà cung cấp, ngày lập, thuế và tổng tiền.
2. Trích xuất từng dòng sản phẩm: mô tả, số lượng và đơn giá.
3. Có nhãn ground truth được con người gán, kèm tọa độ vùng dữ liệu.
4. Có nhiều bố cục hóa đơn và đủ số lượng tài liệu.
5. Có thể chia tập train, validation và test theo tài liệu gốc hoặc nhóm bố cục để tránh rò rỉ dữ liệu.
6. Có nguồn gốc, giấy phép và điều kiện sử dụng rõ ràng.

### 6.1. Những điểm đã đáp ứng một phần

- FATURA2 có 50 template, ảnh hóa đơn và annotation nhiều định dạng.
- UIT-MLReceipts có dữ liệu biên lai Việt Nam, văn bản OCR và tọa độ polygon.
- MC-OCR có dữ liệu biên lai Việt Nam và annotation vùng văn bản.

### 6.2. Những điểm còn thiếu

- Chưa có nguồn nào trong ba nguồn đã khảo sát được xác minh đầy đủ là có ground truth cho từng ô sản phẩm gồm mô tả, số lượng và đơn giá.
- Dữ liệu tiếng Việt hiện có chủ yếu là biên lai, chưa chắc tương đương hóa đơn nhà cung cấp nhiều dòng.
- Chưa xác minh đầy đủ quyền sử dụng của các bản Kaggle đã tải.
- Chưa xác định được số lượng tài liệu hợp lệ có đủ annotation cho toàn bộ trường AI-01.
- Chưa có căn cứ để khẳng định các nguồn hiện tại đáp ứng đầy đủ yêu cầu tối thiểu 500 tài liệu, 20 biến thể hợp lệ và 100 đối tượng test theo tiêu chí AI-01.

### 6.3. Kết luận về khả năng sử dụng

| Nguồn | Vai trò đề xuất | Có thể chốt làm dữ liệu huấn luyện AI-01? |
|---|---|---|
| FATURA2 | Khảo sát layout, nhận diện thực thể và thông tin đầu hóa đơn | Chưa |
| UIT-MLReceipts | Bổ trợ OCR và định vị văn bản tiếng Việt | Chưa |
| MC-OCR | Bổ trợ OCR tiếng Việt | Chưa |

Các nguồn trên có thể được tiếp tục đánh giá theo từng vai trò riêng biệt. Không nên gộp toàn bộ dữ liệu thành một tập huấn luyện duy nhất khi chúng khác nhau về ngôn ngữ, loại tài liệu, nhãn và điều kiện sử dụng.


**Kết luận W1-D1:** Đã khảo sát ba nguồn dữ liệu gồm FATURA2, UIT-MLReceipts và MC-OCR. FATURA2 có lợi thế về số lượng template và annotation hóa đơn; UIT-MLReceipts và MC-OCR có giá trị bổ trợ cho OCR tiếng Việt. Tuy nhiên, chưa có nguồn nào được xác minh đầy đủ là đáp ứng ground truth từng dòng sản phẩm của AI-01. Vì vậy, hiện tại chưa chốt nguồn huấn luyện chính thức và cần tiếp tục tìm kiếm dữ liệu phù hợp.

**Trạng thái AI-01: chưa đủ điều kiện huấn luyện.** Chưa chốt được nguồn dữ liệu đáp ứng yêu cầu tối thiểu 500 tài liệu, 20 biến thể và 100 mẫu test (trong đó 5 biến thể chưa thấy).

## 7. Tài liệu tham khảo

[1] Limam, M., Dhiaf, M., & Kessentini, Y. (2023). *FATURA: A Multi-Layout Invoice Image Dataset for Document Analysis and Understanding*. Zenodo. https://doi.org/10.5281/zenodo.10371464

[2] Creative Commons. (n.d.). *Attribution 4.0 International (CC BY 4.0)*. https://creativecommons.org/licenses/by/4.0/

[3] Nguyen, K. T. T. M. (2024). *UIT-MLReceipts: A Multilingual Benchmark for Detecting and Recognizing Key Information in Receipts*. REV Journal on Electronics and Communications, 14(1). https://doi.org/10.21553/rev-jec.330

[4] RIVF2021 MC-OCR. (n.d.). *Dataset*. https://www.rivf2021-mc-ocr.vietnlp.com/dataset

[5] hpgiakhang1405. (n.d.). *VietReceipt OCR* [Dataset]. Kaggle. https://www.kaggle.com/datasets/hpgiakhang1405/vietreceipt-ocr
