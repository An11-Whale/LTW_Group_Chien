# AI02_Feature_Cutoff.md

# W1-E2 – Danh sách Feature và Cutoff cho AI-02

| Thông tin | Nội dung |
|---|---|
| Phân hệ | Invoicing |
| Chức năng | AI-02 – Dự đoán thời điểm thanh toán hóa đơn |
| Mã công việc | W1-E2 |
| Người thực hiện | Thành viên E |
| Trạng thái | Đề xuất – chờ Leader xác nhận |
| Phiên bản | 1.0 |

> **Phạm vi tài liệu:** Đây là danh sách feature đề xuất ở mức logic. Tên bảng/cột và khả năng truy xuất dữ liệu phải được đối chiếu với schema thực tế của Invoicing trước khi triển khai. Không xem tên trường gợi ý trong tài liệu này là tên cột đã tồn tại trong database.

---

## 1. Cutoff là gì?

**Cutoff (As-of)** là mốc thời gian giới hạn dữ liệu mà mô hình được phép sử dụng khi tạo dự đoán. Mục đích là bảo đảm mô hình chỉ nhìn thấy thông tin đã thực sự có tại thời điểm dự đoán, tránh Data Leakage (rò rỉ dữ liệu).

### 1.1. Đề xuất cutoff

`T0 = thời điểm hệ thống phát sinh yêu cầu tạo dự đoán`

Quy tắc:

- Chỉ sử dụng dữ liệu có thời điểm sẵn có (`available_at`) nhỏ hơn hoặc bằng T0.
- Không sử dụng dữ liệu được tạo, cập nhật hoặc chỉ biết sau T0.
- Mỗi bản ghi dự đoán cần lưu `predicted_at` và `feature_as_of` để truy vết.
- Nếu hệ thống tạo dự đoán ngay khi hóa đơn được ghi nhận hợp lệ, T0 là thời điểm hóa đơn được ghi nhận hợp lệ.
- Nếu dự đoán được tạo ở một thời điểm khác, ví dụ trước ngày đến hạn, T0 là thời điểm yêu cầu dự đoán đó được tạo; không mặc định T0 luôn bằng ngày phát hành hóa đơn.

### 1.2. Ví dụ

Hệ thống tạo dự đoán cho hóa đơn INV001 lúc 10:00 ngày 10/01/2026:

| Dữ liệu | Thời điểm có sẵn | Được dùng? | Lý do |
|---|---|---|---|
| Số tiền hóa đơn đã ghi nhận | 09:00 10/01/2026 | Có | Có trước T0 |
| Điều khoản thanh toán đã lưu | 09:00 10/01/2026 | Có | Có trước T0 |
| Lịch sử thanh toán của hóa đơn cũ đã hoàn tất | 09/01/2026 | Có | Đã có trước T0 |
| Khách hàng thanh toán INV001 | 25/01/2026 | Không | Phát sinh sau T0 |
| Trạng thái INV001 được cập nhật thành Paid | 25/01/2026 | Không | Phát sinh sau T0 |

---

## 2. Danh sách Feature đề xuất

Các feature được chia thành 4 nhóm: thông tin hóa đơn, thông tin khách hàng, lịch sử thanh toán và tình trạng công nợ tại T0.

| Nhóm | Feature đề xuất | Kiểu dữ liệu | Ý nghĩa / cách tính | Nguồn dữ liệu dự kiến |
|---|---|---|---|---|
| Hóa đơn | `invoice_amount` | DECIMAL | Tổng số tiền phải thu của hóa đơn, theo giá trị có hiệu lực tại T0 | Invoice / hóa đơn |
| Hóa đơn | `invoice_issue_date` | DATE hoặc DATETIME | Ngày phát hành hóa đơn | Invoice |
| Hóa đơn | `due_date` | DATE hoặc DATETIME | Ngày đến hạn thanh toán được ghi nhận tại T0 | Invoice / điều khoản thanh toán |
| Hóa đơn | `payment_term_days` | INT | Số ngày từ ngày phát hành đến ngày đến hạn; tính từ các giá trị hợp lệ tại T0 | Invoice: issue date, due date |
| Khách hàng | `customer_id` | STRING / UUID / BIGINT | Mã định danh khách hàng; chỉ dùng như khóa liên kết hoặc mã hóa phù hợp, không mặc định đưa ID thô vào mô hình | Customer, Invoice |
| Khách hàng | `customer_tenure_days` | INT | Số ngày từ ngày bắt đầu quan hệ/ghi nhận khách hàng đến T0 | Customer: created_at hoặc ngày giao dịch đầu tiên |
| Lịch sử | `historical_invoice_count` | INT | Số hóa đơn trước T0 của khách hàng | Invoice history |
| Lịch sử | `historical_late_count` | INT | Số hóa đơn trước đó đã được xác định nhãn Late/Very late và đã đủ thời gian quan sát trước T0 | Invoice history + payment history + nhãn đã chốt |
| Lịch sử | `historical_on_time_rate` | FLOAT / DECIMAL | Tỷ lệ hóa đơn đúng hạn trong các hóa đơn lịch sử đã đủ nhãn trước T0 | Invoice history + nhãn đã chốt |
| Lịch sử | `historical_avg_delay_days` | FLOAT / DECIMAL | Số ngày trễ trung bình của các hóa đơn lịch sử đã tất toán trước T0; chỉ tính các hóa đơn có dữ liệu hợp lệ | Payment history |
| Công nợ | `outstanding_balance_at_T0` | DECIMAL | Số dư còn phải thu của khách hàng/hóa đơn tại T0, được tái dựng từ giao dịch có sẵn đến T0 | Ledger / payment allocation snapshot |
| Hành vi | `customer_invoice_frequency` | FLOAT / DECIMAL | Tần suất phát sinh hóa đơn của khách hàng trong cửa sổ lịch sử được thống nhất (ví dụ 90 hoặc 180 ngày trước T0) | Invoice history |
| Hợp đồng | `payment_method_known_at_T0` | STRING / CATEGORY | Phương thức thanh toán đã biết tại T0 theo hợp đồng/hồ sơ; không dùng phương thức chỉ được biết sau khi thanh toán | Customer / contract |

**Lưu ý về feature lịch sử:**

- Chỉ tổng hợp hóa đơn có thời điểm phát sinh trước T0.
- Với `historical_late_count`, `historical_on_time_rate` và `historical_avg_delay_days`, chỉ dùng hóa đơn lịch sử đã có nhãn cuối cùng trước T0; không dùng hóa đơn còn bị censor tại T0.
- Cần thống nhất cửa sổ lịch sử (toàn bộ lịch sử, 90 ngày hay 180 ngày) trước khi triển khai.
- `customer_id` có thể cần được loại khỏi tập feature huấn luyện hoặc mã hóa phù hợp để tránh mô hình học thuộc khách hàng; việc giữ hay loại cần được kiểm chứng trong experiment.
- Nếu dữ liệu nguồn không có trường cần thiết, đánh dấu feature là unavailable; không tự tạo giá trị giả.

---

## 3. Kiểu dữ liệu và quy tắc xử lý

| Kiểu dữ liệu | Feature tiêu biểu | Quy tắc đề xuất |
|---|---|---|
| DATE / DATETIME | `invoice_issue_date`, `due_date` | Chuẩn hóa định dạng và múi giờ; giữ đúng giá trị đã biết tại T0 |
| INT | `payment_term_days`, `customer_tenure_days`, `historical_invoice_count`, `historical_late_count` | Không cho phép giá trị âm nếu nghiệp vụ không cho phép; kiểm tra null |
| DECIMAL | `invoice_amount`, `outstanding_balance_at_T0` | Giữ độ chính xác tiền tệ; không dùng số tiền được điều chỉnh sau T0 |
| FLOAT / DECIMAL | `historical_on_time_rate`, `historical_avg_delay_days`, `customer_invoice_frequency` | Xác định mẫu số/cửa sổ tính; tránh chia cho 0; xử lý thiếu dữ liệu rõ ràng |
| STRING / CATEGORY | `customer_id`, `payment_method_known_at_T0` | Chuẩn hóa danh mục; cân nhắc mã hóa hoặc loại ID thô |

---

## 4. Nguồn dữ liệu dự kiến

| Nhóm nguồn | Dữ liệu cần lấy | Điều kiện sử dụng |
|---|---|---|
| Invoice / hóa đơn | Mã hóa đơn, số tiền, ngày phát hành, ngày đến hạn, khách hàng liên quan | Lấy phiên bản có hiệu lực và đã tồn tại tại T0 |
| Customer / khách hàng | Mã khách hàng, ngày tạo hoặc ngày bắt đầu quan hệ | Chỉ dùng thông tin đã tồn tại tại T0 |
| Payment / giao dịch thanh toán | Giao dịch, phân bổ thanh toán, số dư công nợ | Chỉ lấy giao dịch có thời điểm ghi nhận không muộn hơn T0 |
| Ledger / công nợ | Số dư phải thu tại T0 | Phải tái dựng được số dư theo lịch sử giao dịch đến T0, không dùng số dư hiện tại để thay thế |
| Contract / hồ sơ thanh toán | Điều khoản, phương thức thanh toán đã biết | Chỉ dùng thông tin đã có hiệu lực và được ghi nhận tại T0 |

**Chưa xác nhận schema:** Các tên nguồn như Invoice, Customer, Payment, Ledger, Contract là tên nhóm nghiệp vụ dự kiến. Cần đối chiếu với tên bảng, tên cột, quan hệ khóa ngoại và timestamp thực tế trong database/repository. Không tự tạo hoặc sửa schema ngoài phạm vi được giao.

---

## 5. Thời điểm dữ liệu được phép sử dụng

Quy tắc chung:

`available_at(feature_value) <= T0`

Trong đó `available_at` là thời điểm giá trị thực sự có sẵn cho hệ thống, không nhất thiết trùng với ngày nghiệp vụ mà giá trị mô tả.

| Feature / nhóm dữ liệu | Thời điểm được phép sử dụng |
|---|---|
| Số tiền hóa đơn | Phiên bản số tiền đã được ghi nhận hợp lệ không muộn hơn T0 |
| Ngày phát hành, ngày đến hạn | Giá trị đã lưu và có hiệu lực tại T0 |
| Điều khoản thanh toán | Điều khoản đã được xác lập trước hoặc tại T0 |
| Thông tin khách hàng | Phiên bản hồ sơ đã có trước hoặc tại T0 |
| Lịch sử hóa đơn | Hóa đơn có thời điểm tạo trước T0 |
| Lịch sử trễ/đúng hạn | Chỉ các hóa đơn quá khứ đã đủ thời gian quan sát và đã có nhãn cuối cùng trước T0 |
| Dư nợ tại T0 | Tái dựng từ các giao dịch đã ghi nhận đến T0 |
| Phương thức thanh toán dự kiến/đã biết | Chỉ thông tin đã có trong hồ sơ/hợp đồng trước hoặc tại T0 |

Đối với dữ liệu có thể bị cập nhật (ví dụ ngày đến hạn, số tiền, hồ sơ khách hàng), cần có lịch sử phiên bản hoặc timestamp để khôi phục đúng giá trị tại T0. Nếu chỉ có giá trị hiện tại mà không có lịch sử thay đổi, không thể khẳng định giá trị đó phản ánh đúng trạng thái tại T0; cần ghi nhận giới hạn dữ liệu và báo Leader.

---

## 6. Những Feature bị cấm và lý do loại bỏ

| Feature / dữ liệu bị cấm | Lý do cấm |
|---|---|
| `actual_payment_date` của hóa đơn đang dự đoán | Đây là kết quả xảy ra sau T0; tiết lộ trực tiếp thời điểm thanh toán |
| `actual_payment_delay_days` / số ngày trễ thực tế của hóa đơn đang dự đoán | Được tính từ ngày thanh toán thực tế và ngày đến hạn; gần như chính là thông tin mục tiêu |
| Trạng thái `Paid`, `Overdue`, `Late` được cập nhật sau T0 | Chứa thông tin tương lai, làm mô hình biết trước kết quả |
| `actual_payment_amount` phát sinh sau T0 | Giao dịch tương lai chưa tồn tại tại thời điểm dự đoán |
| `days_overdue_current` tính bằng ngày hiện tại của lần trích xuất dữ liệu thay vì T0 | Có thể dùng thông tin sau thời điểm dự đoán; không tái hiện đúng bối cảnh T0 |
| Số dư công nợ hiện tại nếu được trích xuất sau T0 | Có thể đã bị thay đổi bởi các khoản thanh toán/điều chỉnh sau T0 |
| Lịch sử thanh toán của chính hóa đơn đang dự đoán phát sinh sau T0 | Là dữ liệu tương lai của đối tượng dự đoán |
| Nhãn `ON_TIME`, `LATE`, `VERY_LATE` của chính hóa đơn đang dự đoán | Đây là target, không phải feature |
| Trường ghi chú/lý do thu hồi nợ chỉ được nhập sau khi hóa đơn trễ hoặc đã thanh toán | Chỉ xuất hiện sau sự kiện cần dự đoán |
| Bất kỳ trường nào được tính từ target hoặc dữ liệu tương lai | Gây Data Leakage và làm kết quả đánh giá không phản ánh khả năng dự đoán thực tế |

### Ví dụ Data Leakage

- T0: 10/01/2026.
- Hóa đơn được thanh toán thực tế: 25/01/2026.
- Nếu dùng `actual_payment_date = 25/01/2026` hoặc `actual_payment_delay_days` làm feature, mô hình đã được cung cấp thông tin chỉ xuất hiện sau T0.
- Đây là Data Leakage. Hai trường này chỉ được dùng để xác định nhãn sau khi kết thúc quan sát, không được dùng làm đầu vào dự đoán cho chính hóa đơn đó.

---

## 7. Kiểm soát Data Leakage khi tạo dataset

1. Mỗi dòng dataset tương ứng một hóa đơn tại một thời điểm dự đoán T0.
2. Lưu `invoice_id`, `predicted_at` và `feature_as_of` để truy vết.
3. Mỗi feature cần xác định nguồn, kiểu dữ liệu và `available_at`.
4. Khi join bảng, không lấy bản ghi có timestamp sau T0.
5. Với dữ liệu lịch sử, loại hóa đơn hiện tại khỏi phép tổng hợp.
6. Không dùng nhãn của hóa đơn chưa đủ thời gian quan sát tại T0 để tạo feature lịch sử.
7. Chia train/validation/test theo thời gian; không random split làm lẫn thông tin tương lai vào quá khứ.
8. Kiểm tra thủ công một số invoice ở các mốc T0 khác nhau để bảo đảm có thể tái dựng đúng dữ liệu tại thời điểm dự đoán.

---

## 8. Những vấn đề cần Leader xác nhận

| STT | Nội dung cần xác nhận | Đề xuất / câu hỏi |
|---:|---|---|
| 1 | Thời điểm dự đoán | Chốt T0 là thời điểm hệ thống phát sinh yêu cầu dự đoán; nếu chạy lúc phát hành hóa đơn thì dùng thời điểm hóa đơn được ghi nhận hợp lệ. |
| 2 | Cửa sổ lịch sử khách hàng | Dùng toàn bộ lịch sử hay giới hạn 90/180 ngày trước T0? |
| 3 | Điều kiện tính lịch sử trễ | Chỉ tính hóa đơn quá khứ đã đủ quan sát và có nhãn cuối cùng trước T0. |
| 4 | Số dư công nợ | Có nguồn ledger/snapshot để tái dựng `outstanding_balance_at_T0` không? |
| 5 | Customer ID | Giữ làm khóa liên kết, mã hóa hay loại khỏi feature huấn luyện? |
| 6 | Schema thực tế | Xác nhận bảng/cột/timestamp thực tế tương ứng với Invoice, Customer, Payment, Ledger và Contract. |
| 7 | Dữ liệu cập nhật | Có lưu lịch sử thay đổi để khôi phục đúng giá trị tại T0 không? Nếu không, feature nào phải loại hoặc ghi giới hạn? |
| 8 | Quy tắc ngày và múi giờ | Thống nhất timezone, cách xử lý timestamp và dữ liệu chỉ có DATE. |

---

## 9. Kết luận và đề nghị

Thành viên E đề xuất:

- **Cutoff:** `T0 = thời điểm hệ thống phát sinh yêu cầu dự đoán`.
- **Điều kiện dữ liệu:** Chỉ sử dụng feature có `available_at <= T0`.
- **Feature:** Thông tin hóa đơn, khách hàng, lịch sử thanh toán quá khứ đã đủ nhãn và công nợ có thể tái dựng tại T0.
- **Dữ liệu bị cấm:** Ngày thanh toán thực tế, số ngày trễ thực tế, trạng thái thanh toán cập nhật sau T0, nhãn của hóa đơn đang dự đoán và mọi dữ liệu tương lai.
- **Đối chiếu schema:** Cần kiểm tra database/repository để xác nhận tên bảng/cột thực tế trước khi viết code tạo dataset.

**Đề nghị Leader xem xét và xác nhận các nội dung tại mục 8 trước khi khóa danh sách feature/cutoff trong experiment protocol (EXP-01).**

---

*Tài liệu này là đề xuất W1-E2 ở mức logic; danh sách feature và tên nguồn dữ liệu chưa được xem là schema triển khai chính thức cho đến khi đối chiếu repository và được Leader xác nhận.*
