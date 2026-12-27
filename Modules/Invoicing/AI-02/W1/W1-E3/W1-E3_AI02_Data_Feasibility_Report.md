# W1-E3 – ĐÁNH GIÁ KHẢ THI NGUỒN DỮ LIỆU

---

## 1. Kết luận điều hành

> **KẾT LUẬN: ĐẠT SƠ BỘ VỀ QUY MÔ DỮ LIỆU VÀ KHẢ NĂNG XÂY DỰNG BÀI TOÁN PHÂN LOẠI; CHƯA ĐẠT ĐẦY ĐỦ ĐIỀU KIỆN ĐÁNH GIÁ THEO THỜI GIAN.**

Kiểm tra trực tiếp tệp `dataset.csv` cho thấy dữ liệu có **50.000 dòng và 19 cột**. Trong đó, có **40.000 hóa đơn đã có `clear_date`** để xác định kết quả thanh toán và **10.000 hóa đơn chưa có `clear_date`**.

Theo quy tắc nhãn của W1-E1, 40.000 bản ghi có kết quả thanh toán được phân thành ba lớp:

- **Đúng hạn:** 23.236 mẫu.
- **Trễ:** 15.881 mẫu.
- **Rất trễ:** 883 mẫu.

Cả ba lớp đều vượt ngưỡng tối thiểu 100 mẫu trên toàn bộ tập dữ liệu có nhãn. Tuy nhiên, lớp **Rất trễ chiếm tỷ lệ nhỏ**, nên cần chú ý đến mất cân bằng lớp khi huấn luyện và đánh giá mô hình.

Vấn đề quan trọng được phát hiện khi đối chiếu dữ liệu theo thời gian: **Fold 3 chỉ có 22 mẫu Rất trễ**, thấp hơn ngưỡng tối thiểu 30 mẫu/lớp. Vì vậy, thiết kế rolling-origin validation hiện tại **chưa đáp ứng đầy đủ điều kiện đánh giá đã đặt ra**. Cần điều chỉnh khoảng thời gian validation hoặc thiết kế lại các fold, sau đó tính lại phân bố từng lớp. Không được giữ nguyên kết luận cũ rằng tất cả các fold và final holdout đều đạt yêu cầu.

Nhóm chỉ nên xác nhận dataset đạt cuối cùng sau khi:

1. Đối chiếu và cố định chính xác quy tắc tạo nhãn theo W1-E1.
2. Đối chiếu số lượng nhãn sau khi xử lý hóa đơn trùng lặp hoặc thiếu định danh.
3. Thiết kế lại hoặc điều chỉnh các khoảng thời gian validation để đáp ứng ngưỡng tối thiểu của từng lớp.
4. Xác minh và lưu bằng chứng giấy phép CC0 của đúng phiên bản dataset đã tải.
5. Kiểm tra leakage theo thời điểm dự đoán `T0`.
6. Xem xét các trường có khả năng chứa thông tin định danh và thực hiện giảm thiểu dữ liệu cá nhân.

**Giới hạn quan trọng:** Dataset là dữ liệu bảng, không có ảnh scan/PDF hóa đơn. Dataset này có thể hỗ trợ AI-02 dự đoán tình trạng thanh toán, nhưng không phù hợp để huấn luyện OCR hoặc trích xuất thông tin từ ảnh hóa đơn.

---

## 2. Thông tin nguồn dữ liệu và giấy phép

| Hạng mục | Thông tin |
|---|---|
| Tên dataset | Payment Date Dataset |
| Tác giả Kaggle | Rajat Tomar (`rajattomar132`) |
| Nguồn | [Kaggle – Payment Date Dataset](https://www.kaggle.com/datasets/rajattomar132/payment-date-dataset) |
| Giấy phép | CC0 – Public Domain (theo thông tin license nhóm cung cấp trên trang dataset) |
| Tệp đã kiểm tra | `archive (2).zip`, bên trong có `dataset.csv` |
| Dung lượng CSV | 6.932.606 bytes (~6,93 MB) |
| Định dạng | CSV – dữ liệu dạng bảng |
| Có ảnh hóa đơn? | Không thấy thư mục hoặc tệp ảnh hóa đơn trong ZIP đã kiểm tra |

### 2.1. Đánh giá giấy phép

Dataset được ghi nhận sử dụng giấy phép **CC0: Public Domain**. Đây là giấy phép/tuyên bố nhằm đưa tác phẩm vào phạm vi public domain hoặc từ bỏ quyền trong phạm vi pháp luật cho phép.

Để hoàn thiện bằng chứng nguồn dữ liệu, nhóm cần lưu:

- Ảnh chụp dataset card hiển thị tên dataset và tác giả.
- Ảnh chụp phần License hiển thị CC0.
- URL dataset và ngày tải.
- Tệp gốc đã tải để có thể tái lập kết quả kiểm tra.

Việc dataset có license CC0 không đồng nghĩa nhóm được bỏ qua các yêu cầu về bảo vệ dữ liệu cá nhân hoặc nghĩa vụ khác có liên quan.

---

## 3. Kiểm kê cấu trúc và chất lượng dữ liệu

### 3.1. Tổng quan

| Chỉ tiêu | Kết quả kiểm tra | Nhận xét |
|---|---:|---|
| Số dòng | 50.000 | Vượt ngưỡng 2.000 dòng về số bản ghi thô |
| Số cột | 19 | Có các trường ngày tháng và thông tin thanh toán |
| `invoice_id` duy nhất | 48.833 | Có 6 giá trị null; không thể mặc định 50.000 dòng là 50.000 hóa đơn độc lập |
| `doc_id` duy nhất | 48.839 | Có 1.161 dòng lặp theo `doc_id`; cần xác minh |
| `cust_number` | 1.099 khách hàng | Một khách hàng có thể xuất hiện trên nhiều hóa đơn |
| `clear_date` có dữ liệu | 40.000 | Có thể xác định kết quả thanh toán |
| `clear_date` thiếu | 10.000 | Chưa quan sát được kết quả thanh toán |
| `posting_date` | 2018-12-30 đến 2020-05-22 | Có trục thời gian để thiết kế backtest |
| `due_in_date` | 2018-12-24 đến 2020-07-10 | Có ngày đến hạn để xác định độ trễ |
| `area_business` thiếu | 50.000/50.000 | Không có giá trị phân biệt, không nên dùng làm feature |
| `invoice_id` thiếu | 6/50.000 (0,012%) | Cần xử lý theo quy tắc định danh đã thống nhất |

### 3.2. Các trường dữ liệu đáng chú ý

Một số trường quan trọng trong dataset:

- `business_code`
- `cust_number`
- `name_customer`
- `clear_date`
- `posting_date`
- `due_in_date`
- `total_open_amount`
- `cust_payment_terms`
- `invoice_id`
- `isOpen`
- `doc_id`
- Các trường ngày tạo/chứng từ khác

**Nhận xét:** Dataset có các trường ngày cần thiết để xây dựng nhãn tình trạng thanh toán. Tuy nhiên, cần xác minh ý nghĩa nghiệp vụ và thời điểm phát sinh của từng trường trước khi đưa vào tập feature.

---

## 4. Định nghĩa nhãn AI-02 theo W1-E1 và phân bố lớp

### 4.1. Quy tắc tạo nhãn

W1-E3 phải sử dụng thống nhất hệ thống nhãn đã xác định trong W1-E1:

- **Đúng hạn**
- **Trễ**
- **Rất trễ**

Không sử dụng hệ thống nhãn `Early / On-time / Late` trong báo cáo này vì không thống nhất với kế hoạch và định nghĩa bài toán tại W1-E1.

Việc tính toán dựa trên kết quả thanh toán thực tế, sử dụng chênh lệch giữa `clear_date` và `due_in_date`:

```python
days_late = (clear_date - due_in_date).days
```

Chỉ các hóa đơn có `clear_date` hợp lệ mới được xác định nhãn. Các điều kiện phân loại cụ thể phải tuân theo đúng ngưỡng ngày đã quy định tại W1-E1; không tự đặt hoặc thay đổi ngưỡng trong W1-E3.

> **Lưu ý:** Nếu W1-E1 được cập nhật, nhóm phải tính lại nhãn và toàn bộ thống kê liên quan trong W1-E3 để bảo đảm tính nhất quán giữa hai tài liệu.

### 4.2. Phân bố nhãn theo W1-E1

| Nhãn | Số lượng | Tỷ lệ trên 40.000 mẫu có nhãn |
|---|---:|---:|
| Đúng hạn | 23.236 | 58,09% |
| Trễ | 15.881 | 39,70% |
| Rất trễ | 883 | 2,21% |
| **Tổng có nhãn** | **40.000** | **100%** |
| Chưa quan sát kết quả (`clear_date` null) | 10.000 | Không gán nhãn |

**Nhận xét:**

- Lớp Đúng hạn chiếm tỷ lệ lớn nhất với 23.236 mẫu.
- Lớp Trễ có 15.881 mẫu.
- Lớp Rất trễ chỉ có 883 mẫu, tương đương 2,21% tổng số bản ghi có nhãn.
- Dữ liệu có dấu hiệu mất cân bằng lớp, đặc biệt giữa lớp Rất trễ và hai lớp còn lại.

### 4.3. Đánh giá điều kiện số lượng

| Yêu cầu nhóm | Kết quả | Đánh giá sơ bộ |
|---|---:|---|
| Tổng số đối tượng ≥ 2.000 | 40.000 mẫu có nhãn, trước khử trùng lặp cuối cùng | Đạt sơ bộ |
| Mỗi lớp ≥ 100 mẫu | Lớp ít nhất có 883 mẫu | Đạt theo nhãn W1-E1 |
| Không tự tạo nhãn cho dữ liệu thiếu kết quả | 10.000 mẫu chưa có `clear_date` được để riêng | Đáp ứng nguyên tắc |
| Phân bố lớp đủ cân bằng cho đánh giá theo thời gian | Lớp Rất trễ chỉ chiếm 2,21%; Fold 3 có 22 mẫu | Cần điều chỉnh |

**Kết luận:** Xét trên toàn bộ 40.000 bản ghi có nhãn và trước khi khử trùng lặp cuối cùng, cả ba lớp đều vượt ngưỡng tối thiểu 100 mẫu. Tuy nhiên, số lượng toàn cục không bảo đảm mỗi tập validation đều có đủ mẫu của từng lớp. Cần đánh giá riêng phân bố lớp ở từng fold.

---

## 5. Khả năng chia dữ liệu theo thời gian

Nhóm đề xuất chia dữ liệu theo `posting_date` tăng dần, không sử dụng random split.

### 5.1. Đánh giá thiết kế rolling-origin và final holdout

Thiết kế ban đầu gồm ba rolling-origin validation folds và một final holdout. Tuy nhiên, khi tính lại theo nhãn W1-E1, phát hiện **Fold 3 chỉ có 22 mẫu Rất trễ**.

| Giai đoạn | Thiết kế | Kết quả kiểm tra theo nhãn W1-E1 | Đánh giá |
|---|---|---|---|
| Rolling fold 1 | Giữ theo mốc thời gian đã thiết kế | Cần tính lại phân bố Đúng hạn / Trễ / Rất trễ | Chưa xác nhận |
| Rolling fold 2 | Giữ theo mốc thời gian đã thiết kế | Cần tính lại phân bố Đúng hạn / Trễ / Rất trễ | Chưa xác nhận |
| Rolling fold 3 | Giữ theo mốc thời gian đã thiết kế | Chỉ có 22 mẫu Rất trễ | Không đạt ngưỡng 30 mẫu/lớp |
| Final holdout | Giai đoạn kiểm thử cuối | Cần tính lại phân bố theo nhãn W1-E1 | Chưa xác nhận |

Các số liệu phân lớp theo hệ nhãn cũ `Early / On-time / Late` không được tiếp tục sử dụng để chứng minh điều kiện số mẫu của các fold theo W1-E1. Bảng phân bố fold và final holdout phải được tính lại từ dữ liệu gốc sau khi áp dụng đúng quy tắc nhãn.

### 5.2. Hướng xử lý Fold 3

Do Fold 3 chỉ có 22 mẫu Rất trễ, thấp hơn ngưỡng tối thiểu 30 mẫu/lớp, nhóm cần:

1. Kiểm tra lại mã tạo nhãn để bảo đảm đã áp dụng đúng W1-E1.
2. Tính lại phân bố ba lớp theo từng khoảng thời gian.
3. Xem xét mở rộng khoảng thời gian validation của Fold 3 hoặc điều chỉnh các mốc thời gian của rolling-origin folds.
4. Sau khi điều chỉnh, kiểm tra lại số lượng của cả ba lớp trong từng fold.
5. Chỉ chấp nhận thiết kế khi mỗi tập validation đáp ứng ngưỡng tối thiểu 30 mẫu cho từng lớp theo yêu cầu của nhóm.

Việc mở rộng hoặc thay đổi khoảng thời gian phải bảo đảm nguyên tắc thời gian: dữ liệu dùng để huấn luyện luôn nằm trước dữ liệu validation tương ứng. Không được chuyển ngẫu nhiên các mẫu Rất trễ từ giai đoạn khác sang Fold 3 chỉ để đạt ngưỡng.

Nếu không thể thiết kế ba folds thỏa điều kiện, nhóm cần báo cáo rõ giới hạn này và thống nhất lại phương án đánh giá; không được tuyên bố đạt khi số mẫu thực tế chưa đáp ứng.

### 5.3. Nguyên tắc sử dụng tập dữ liệu

- Ba validation folds được sử dụng để đánh giá và lựa chọn mô hình sau khi đã xác nhận đủ điều kiện số lượng từng lớp.
- Final holdout phải được giữ riêng, chưa sử dụng trong quá trình chọn feature, tuning hoặc lựa chọn mô hình.
- Chỉ mở final holdout một lần sau khi đã chốt pipeline và mô hình.
- Không sử dụng random split vì có thể làm dữ liệu tương lai xuất hiện trong train và dữ liệu quá khứ xuất hiện trong test.
- Không sử dụng các thống kê fold được tính theo nhãn cũ để thay thế cho thống kê theo W1-E1.

### 5.4. Kiểm soát leakage theo T0

`T0` là thời điểm hệ thống tạo dự đoán.

Mọi feature phải có sẵn tại hoặc trước `T0`.

Không được sử dụng:

- `clear_date` làm feature vì đây là thông tin tạo nhãn.
- Số ngày thực tế đến thanh toán.
- Trạng thái đóng hóa đơn phát sinh sau `T0`.
- Lịch sử khách hàng có chứa dữ liệu hóa đơn tương lai.
- Các trường chỉ được cập nhật sau thời điểm hệ thống tạo dự đoán.

Các feature lịch sử khách hàng phải được tính theo nguyên tắc point-in-time, chỉ dựa trên các giao dịch đã phát sinh trước `T0` của hóa đơn đang dự đoán.

---

## 6. Rủi ro trùng lặp, khách hàng và leakage

| Vấn đề | Rủi ro | Hướng xử lý |
|---|---|---|
| `invoice_id` thiếu hoặc trùng | Đếm sai số hóa đơn độc lập | Kiểm tra kết hợp `invoice_id`, `doc_id`, `business_code`, `cust_number` |
| `doc_id` có dòng lặp | Có thể là bản ghi trùng hoặc nhiều dòng hợp lệ | Kiểm tra nội dung các dòng trước khi loại |
| Một khách hàng có nhiều hóa đơn | Lịch sử khách hàng có thể gây leakage | Chỉ tính lịch sử trước T0 |
| Chia dữ liệu ngẫu nhiên | Dữ liệu tương lai lọt vào train | Chia theo thời gian |
| `clear_date` | Trực tiếp tiết lộ kết quả thanh toán | Chỉ dùng tạo target, loại khỏi feature |
| `isOpen` | Có thể phản ánh trạng thái sau T0 | Không dùng nếu chưa chứng minh có sẵn tại T0 |
| Các trường ngày tạo/chứng từ | Có thể phát sinh sau T0 hoặc mang ý nghĩa khác nhau | Xác minh nghiệp vụ và timestamp trước khi sử dụng |
| 10.000 dòng thiếu `clear_date` | Không biết kết quả thanh toán cuối cùng | Không tự gán nhãn Rất trễ; để riêng |
| Lớp Rất trễ có ít mẫu | Kết quả đánh giá có thể thiếu ổn định | Theo dõi phân bố lớp ở từng fold; không tạo mẫu test giả |

### 6.1. Lưu ý về khách hàng xuất hiện ở nhiều tập

Vì dataset có 1.099 khách hàng và nhiều hóa đơn trên mỗi khách hàng, cùng một khách hàng có thể xuất hiện trong train và test khi chia theo thời gian.

Điều này không nhất thiết là leakage nếu mục tiêu là dự đoán hóa đơn tương lai của khách hàng hiện hữu. Tuy nhiên, mọi feature lịch sử phải được tính đúng tại T0.

Nếu nhóm muốn đánh giá khả năng dự đoán cho khách hàng hoàn toàn mới, cần xây dựng thêm một kịch bản cold-start riêng.

---

## 7. PII, bảo mật và giới hạn sử dụng

Dataset có các trường như:

- `cust_number`
- `name_customer`
- Các mã nghiệp vụ liên quan đến khách hàng hoặc tổ chức

Các trường này có khả năng chứa thông tin định danh hoặc liên kết đến một đối tượng cụ thể.

Đề xuất xử lý:

1. Loại `name_customer` nếu không cần thiết cho mô hình.
2. Pseudonymize `cust_number` bằng mã thay thế.
3. Giới hạn quyền truy cập vào dữ liệu gốc.
4. Không công khai dữ liệu đã xử lý nếu chưa đánh giá quyền và điều kiện sử dụng.
5. Chỉ giữ lại các trường cần thiết cho AI-02.

Không thể kết luận dữ liệu đã được ẩn danh hoàn toàn chỉ dựa vào tên cột hoặc giấy phép CC0.

### 7.1. Giới hạn về hình ảnh hóa đơn

Dataset được kiểm tra là dữ liệu bảng CSV và không có ảnh scan/PDF hóa đơn.

| Nhu cầu | Mức độ phù hợp |
|---|---|
| Dự đoán tình trạng thanh toán hóa đơn | Phù hợp sơ bộ |
| Phân loại Đúng hạn / Trễ / Rất trễ | Phù hợp sơ bộ |
| OCR hóa đơn | Không phù hợp |
| Trích xuất ngày phát hành/ngày đến hạn từ ảnh | Không phù hợp |
| Kiểm tra chất lượng ảnh hóa đơn | Không phù hợp |

Nếu dự án có yêu cầu dữ liệu ảnh hóa đơn, nhóm cần tìm thêm một nguồn ảnh riêng có giấy phép rõ ràng. Không được xem dataset hiện tại là đã đáp ứng yêu cầu ảnh.

---

## 8. Bảng đánh giá khả thi tổng hợp

| Tiêu chí | Kết quả | Trạng thái |
|---|---|---|
| Nguồn và URL rõ ràng | Có trang Kaggle | Đạt sơ bộ |
| License/consent | CC0 theo thông tin nhóm cung cấp; cần lưu bằng chứng | Cần hoàn thiện bằng chứng |
| Tổng số mẫu ≥ 2.000 | 40.000 mẫu có nhãn trước khử trùng lặp cuối cùng | Đạt sơ bộ |
| Mỗi lớp ≥ 100 | Đúng hạn: 23.236; Trễ: 15.881; Rất trễ: 883 | Đạt sơ bộ |
| Test ≥ 30 mẫu/lớp | Fold 3 chỉ có 22 mẫu Rất trễ; final holdout chưa tính lại theo W1-E1 | Chưa đạt / cần tính lại |
| Ít nhất 3 rolling-origin folds | Có thiết kế ba folds nhưng Fold 3 chưa đủ mẫu Rất trễ | Cần điều chỉnh |
| Giữ final test chưa đụng | Có thiết kế holdout riêng | Cần thực hiện đúng quy trình |
| Kiểm tra trùng invoice | Có dấu hiệu thiếu/trùng ID | Cần xử lý |
| Kiểm tra leakage | Đã xác định các trường rủi ro | Cần kiểm tra trong pipeline |
| PII và ẩn danh | Có trường khách hàng | Cần xử lý |
| Ảnh hóa đơn | Dataset không có ảnh | Không đáp ứng nếu dự án yêu cầu ảnh |

---

## 9. Kết luận và quyết định đề xuất

Dataset **Payment Date Dataset** là nguồn dữ liệu ứng viên phù hợp sơ bộ cho AI-02 ở dạng dữ liệu bảng.

Kết quả kiểm tra cho thấy:

- Dataset có 50.000 dòng và 19 cột.
- Có 40.000 bản ghi đã có `clear_date`, có thể xác định nhãn theo chênh lệch giữa `clear_date` và `due_in_date`.
- Theo hệ thống nhãn W1-E1, dữ liệu có 23.236 mẫu Đúng hạn, 15.881 mẫu Trễ và 883 mẫu Rất trễ.
- Cả ba lớp đều vượt ngưỡng tối thiểu 100 mẫu trên toàn bộ dữ liệu có nhãn, trước khi hoàn tất khử trùng lặp.
- Lớp Rất trễ chỉ chiếm 2,21%, cho thấy dữ liệu mất cân bằng lớp.
- Fold 3 chỉ có 22 mẫu Rất trễ, thấp hơn ngưỡng tối thiểu 30 mẫu/lớp. Vì vậy, thiết kế validation hiện tại chưa đáp ứng đầy đủ yêu cầu.
- Final holdout cần được tính lại phân bố theo đúng nhãn W1-E1 trước khi xác nhận đạt.
- Dataset có thông tin license CC0 theo thông tin nhóm cung cấp, cần lưu bằng chứng tại thời điểm tải.
- Dataset không bao gồm ảnh hóa đơn.
- Cần xử lý trùng/thiếu định danh, PII và leakage trước khi huấn luyện.

**Quyết định đề xuất:** Chấp nhận dataset làm nguồn dữ liệu ứng viên cho AI-02 và tiếp tục bước kiểm tra/làm sạch dữ liệu. Chưa tuyên bố đạt cuối cùng hoặc bắt đầu huấn luyện chính thức cho đến khi hoàn tất các điều kiện còn lại, đặc biệt là xác nhận nhãn W1-E1, kiểm tra invoice độc lập sau khử trùng lặp và điều chỉnh thiết kế validation để mỗi fold có đủ số mẫu của từng lớp.

Không tạo dữ liệu test giả để bù số lượng thiếu. 10.000 hóa đơn chưa có `clear_date` không được tự động gán nhãn Trễ hoặc Rất trễ.

---

## 10. Nguồn tham khảo

1. Rajat Tomar. *Payment Date Dataset*. Kaggle.  
   https://www.kaggle.com/datasets/rajattomar132/payment-date-dataset

2. Creative Commons. *CC0 1.0 Universal – Public Domain Dedication*.  
   https://creativecommons.org/publicdomain/zero/1.0/

3. Kaggle. *Terms of Use*.  
   https://www.kaggle.com/terms

4. **W1-E1 – Định nghĩa bài toán AI-02 và quy tắc phân loại nhãn.** Tài liệu nội bộ của nhóm.  
   Sử dụng làm căn cứ xác định ba nhãn Đúng hạn / Trễ / Rất trễ và các ngưỡng ngày tương ứng.

---

## PHỤ LỤC – PHƯƠNG PHÁP KIỂM TRA DỮ LIỆU

Các bước kiểm tra đã thực hiện trên `dataset.csv`:

1. Đọc CSV bằng pandas.
2. Kiểm tra kích thước dữ liệu (`shape`), tên cột và kiểu dữ liệu.
3. Kiểm tra giá trị thiếu (`isna`) và số lượng giá trị duy nhất (`nunique`).
4. Kiểm tra phạm vi `posting_date`, `due_in_date`, `clear_date`.
5. Tính `days_late = clear_date - due_in_date` trên các dòng có `clear_date`.
6. Áp dụng quy tắc phân loại nhãn theo W1-E1.
7. Đếm số lượng từng nhãn trên toàn bộ dữ liệu có kết quả thanh toán.
8. Tổng hợp số lượng từng nhãn theo các khoảng thời gian `posting_date`.
9. Kiểm tra sơ bộ khả năng tạo rolling-origin folds và final holdout; phát hiện Fold 3 chỉ có 22 mẫu Rất trễ.
10. Xác định các trường có nguy cơ gây leakage và các trường có khả năng chứa thông tin định danh.

**Ghi chú về độ chính xác:** Các số liệu kiểm kê cấu trúc dữ liệu và số lượng nhãn toàn cục trong báo cáo là kết quả được cung cấp từ quá trình kiểm tra `dataset.csv`. Phân bố fold và final holdout theo nhãn W1-E1 cần được tính lại đầy đủ sau khi điều chỉnh thiết kế thời gian. Các kết quả phân lớp cũng cần được cập nhật sau khi nhóm thống nhất quy tắc khử trùng lặp cuối cùng.

**Nguồn số liệu cập nhật nhãn:** Người dùng cung cấp kết quả tính lại từ `dataset.csv`: Đúng hạn 23.236; Trễ 15.881; Rất trễ 883; Fold 3 có 22 mẫu Rất trễ.
