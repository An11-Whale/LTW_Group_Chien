# Bộ yêu cầu phân hệ Thương mại điện tử (Ecommerce)

> **BẮT BUỘC ĐỌC TRƯỚC KHI LÀM:** [Hướng dẫn kỹ thuật custom ERP.Core](../../CUSTOMIZATION_GUIDE.md). Phải khai báo thay đổi, nguồn nghiệp vụ và mã FR/MF/AC trước khi code. Thành viên commit trên fork; **chỉ Leader được ghi/tích hợp vào repo gốc**.

> **Bắt buộc bổ sung:** [Chuẩn AI tự build model](../../AI_REQUIREMENTS_STANDARD.md), [nguồn phần mềm](../../REFERENCE_SOURCES.md) và [hiện trạng triển khai](../../IMPLEMENTATION_AUDIT.md). CRUD hoặc hai nút gọi model tải sẵn không đạt nghiệm thu.

> **Đọc code mẫu trước khi sửa:** [Hướng dẫn thực hành 24 module](../../STUDENT_EXAMPLES.md) và [chú thích riêng của phân hệ](Examples/README.md).

- Phiên bản tài liệu: 2.0, rà soát ngày 15/12/2026 (bản đầu 14/12/2026).
- Trạng thái: Dự thảo yêu cầu nghiệp vụ; dùng để thống nhất phạm vi và thiết kế, không xác nhận tính năng đã triển khai.
- Mã yêu cầu: ECM; nơi lưu: Modules/Ecommerce/REQUIREMENTS.md.

## 1. Mục tiêu và phạm vi

Cung cấp luồng mua trực tuyến từ xem hàng tới thanh toán, theo dõi giao hàng và yêu cầu trả/hoàn; đồng bộ với đơn bán và kho.

Năm luồng ở mục 6 và hai luồng AI ở mục 13 là phạm vi chức năng bắt buộc; mục 12 làm rõ hợp đồng dữ liệu và độ khó của từng luồng gốc. Dữ liệu nghiệp vụ thuộc doanh nghiệp/đơn vị được cấp quyền; mã định danh phải truy vết được về hồ sơ nguồn.

## 2. Căn cứ và truy vết nguồn

- Đặc tả ERP.Core, mục 4: xác định phân hệ và phạm vi nghiệp vụ; mục 5–7: module, phân quyền, dữ liệu và triển khai.
- Phiếu Phieu_SP27SE047.docx, mục 3.2(c), 3.2(d), 3.2(f): tham khảo cách tách tác nhân, yêu cầu chức năng, phi chức năng, tính nhất quán và đầu ra.
- Phiếu đăng ký mô tả Cronks; không coi nghiệp vụ game/IoT hoặc stack trong phiếu là yêu cầu ERP. Phạm vi ERP được đối chiếu thêm phần mềm chính thức tại mục 11/13. Quy tắc doanh nghiệp chưa có căn cứ phải chốt ở G0, không được tự hiện thực như nghiệp vụ mặc định.
- Xem [nguồn, quy ước và mục lục chung](../../REQUIREMENTS.md).

## 3. Tác nhân và phân quyền

| Tác nhân | Quyền và phạm vi |
| --- | --- |
| Khách mua | Duyệt hàng và quản lý đơn thuộc mình. |
| Nhân viên vận hành | Quản lý hàng công bố và theo dõi thực hiện. |
| Quản lý | Duyệt ngoại lệ giá, trả và hoàn tiền. |

Mọi thao tác được kiểm tra quyền tại máy chủ, kể cả mở trực tiếp đường dẫn, tải file, xuất báo cáo và tác vụ nền. Tắt phân hệ phải chặn truy cập mới; tác vụ đang xử lý phải có trạng thái truy vết.

## 4. Dữ liệu và vòng đời nghiệp vụ

| Hồ sơ/dữ liệu | Thông tin tối thiểu | Trạng thái hoặc vòng đời |
| --- | --- | --- |
| Sản phẩm công bố | Mã hàng, nội dung, ảnh, giá tham chiếu, trạng thái bán | Nháp → Công bố → Ẩn/Ngừng bán |
| Giỏ/Đơn trực tuyến | Khách, dòng hàng, địa chỉ, giá chụp, tham chiếu thanh toán | Giỏ → Chờ xác nhận/Thanh toán → Đã xác nhận → Đang giao → Hoàn tất |
| Yêu cầu trả/hoàn | Đơn gốc, phần yêu cầu, lý do, kết quả | Tiếp nhận → Duyệt → Nhận lại/Hoàn → Đóng |

Các nhánh hủy, từ chối hoặc điều chỉnh phải giữ lý do và liên kết bản gốc. Chuyển trạng thái đã xác nhận cần kiểm tra phiên bản hồ sơ để tránh ghi đè thay đổi đồng thời.

## 5. Yêu cầu chức năng và quy tắc

| Mã | Yêu cầu | Luồng truy vết |
| --- | --- | --- |
| ECM-FR-01 | Hệ thống phải hỗ trợ công bố và tìm sản phẩm trực tuyến. Khách chỉ thấy thông tin được công bố. | ECM-MF-01 |
| ECM-FR-02 | Hệ thống phải hỗ trợ tạo giỏ và kiểm tra điều kiện mua. Giỏ phản ánh lựa chọn nhưng chưa khẳng định giao dịch thành công. | ECM-MF-02 |
| ECM-FR-03 | Hệ thống phải hỗ trợ đặt hàng và thanh toán trực tuyến. Đơn có trạng thái thanh toán và giữ hàng rõ ràng. | ECM-MF-03 |
| ECM-FR-04 | Hệ thống phải hỗ trợ theo dõi đơn và giao nhận. Trạng thái đơn phản ánh kết quả thực hiện có nguồn. | ECM-MF-04 |
| ECM-FR-05 | Hệ thống phải hỗ trợ tiếp nhận trả hàng và hoàn tiền. Yêu cầu có kết quả hàng và tiền riêng biệt. | ECM-MF-05 |
| ECM-FR-06 | Hệ thống phải hỗ trợ tìm sản phẩm theo ý nghĩa và điều kiện mua bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | ECM-MF-06 |
| ECM-FR-07 | Hệ thống phải hỗ trợ gợi ý sản phẩm cá nhân hóa theo phiên/khách bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | ECM-MF-07 |

1. Giá, phí và khả dụng phải kiểm tra lại khi đặt hàng; giỏ không bảo đảm giữ hàng vô thời hạn.
2. Khách chỉ xem đơn của mình; đường dẫn tra đơn phải có cơ chế xác thực phù hợp.
3. Kết quả thanh toán và kho được xác nhận theo tham chiếu chống trùng.

## 6. Main flows

### ECM-MF-01 — Công bố và tìm sản phẩm trực tuyến

- **Tác nhân chính:** Vận hành, Khách mua.
- **Kích hoạt:** Vận hành mở bán hoặc khách tìm hàng.
- **Tiền điều kiện:** Có hàng và dữ liệu được phép công bố.
- **Yêu cầu liên quan:** ECM-FR-01.

**Luồng chính**

1. Chọn sản phẩm và nội dung công bố.
2. Kiểm tra giá, hình ảnh và điều kiện bán.
3. Duyệt công bố theo quyền.
4. Khách tìm/lọc và xem chi tiết.
5. Hiển thị khả dụng cùng thời điểm cập nhật.

**Hậu điều kiện:** Khách chỉ thấy thông tin được công bố.

**Nhánh thay thế và ngoại lệ**

- Thiếu giá hợp lệ: không cho đặt.
- Tồn chưa xác nhận: hiển thị trạng thái rõ ràng.

**Tiêu chí chấp nhận ECM-AC-01:** Sản phẩm ẩn không thể đặt bằng URL trực tiếp.

### ECM-MF-02 — Tạo giỏ và kiểm tra điều kiện mua

- **Tác nhân chính:** Khách mua.
- **Kích hoạt:** Khách thêm hàng vào giỏ.
- **Tiền điều kiện:** Có sản phẩm đang bán.
- **Yêu cầu liên quan:** ECM-FR-02.

**Luồng chính**

1. Chọn hàng, biến thể và số lượng.
2. Ghi giỏ gắn người hoặc phiên mua.
3. Kiểm tra giới hạn và ưu đãi.
4. Tính tổng tạm tính cùng phí dự kiến.
5. Cho khách rà soát trước đặt hàng.

**Hậu điều kiện:** Giỏ phản ánh lựa chọn nhưng chưa khẳng định giao dịch thành công.

**Nhánh thay thế và ngoại lệ**

- Giá thay đổi: hiển thị để khách chấp nhận lại.
- Hết hàng: yêu cầu điều chỉnh giỏ.

**Tiêu chí chấp nhận ECM-AC-02:** Số tiền phía trình duyệt bị sửa không trở thành giá được xác nhận.

### ECM-MF-03 — Đặt hàng và thanh toán trực tuyến

- **Tác nhân chính:** Khách mua, Hệ thống.
- **Kích hoạt:** Khách xác nhận mua.
- **Tiền điều kiện:** Giỏ hợp lệ và đủ thông tin giao nhận.
- **Yêu cầu liên quan:** ECM-FR-03.

**Luồng chính**

1. Rà soát địa chỉ và điều kiện thanh toán.
2. Kiểm tra lại giá và đặt giữ hàng.
3. Tạo đơn và yêu cầu thanh toán duy nhất.
4. Xác minh kết quả thanh toán với bên cung cấp.
5. Xác nhận đơn, chuyển xử lý và gửi biên nhận.

**Hậu điều kiện:** Đơn có trạng thái thanh toán và giữ hàng rõ ràng.

**Nhánh thay thế và ngoại lệ**

- Mất kết nối: tra lại giao dịch cũ.
- Thất bại được xác nhận: giải phóng giữ hàng theo chính sách.

**Tiêu chí chấp nhận ECM-AC-03:** Callback lặp không tạo hai đơn, hai khoản thu hoặc hai lần giữ hàng.

### ECM-MF-04 — Theo dõi đơn và giao nhận

- **Tác nhân chính:** Khách mua, Vận hành.
- **Kích hoạt:** Đơn bắt đầu thực hiện hoặc khách tra cứu.
- **Tiền điều kiện:** Có đơn được xác nhận.
- **Yêu cầu liên quan:** ECM-FR-04.

**Luồng chính**

1. Vận hành kiểm tra phần cần giao.
2. Nhận trạng thái xuất từ kho.
3. Cập nhật mã giao nhận đã xác minh.
4. Khách xem tiến độ và phần giao từng đợt.
5. Ghi nhận hoàn tất hoặc vấn đề giao hàng.

**Hậu điều kiện:** Trạng thái đơn phản ánh kết quả thực hiện có nguồn.

**Nhánh thay thế và ngoại lệ**

- Giao thất bại: giữ việc cần xử lý.
- Trạng thái vận chuyển đến muộn: không lùi sai trạng thái đã xác nhận.

**Tiêu chí chấp nhận ECM-AC-04:** Khách không tra được đơn của người khác bằng thay mã đơn.

### ECM-MF-05 — Tiếp nhận trả hàng và hoàn tiền

- **Tác nhân chính:** Khách mua, Vận hành, Quản lý.
- **Kích hoạt:** Khách gửi yêu cầu trả/hoàn.
- **Tiền điều kiện:** Đơn có phần đủ điều kiện trả.
- **Yêu cầu liên quan:** ECM-FR-05.

**Luồng chính**

1. Chọn dòng hàng, lượng và lý do.
2. Kiểm tra hạn, phần đã trả và điều kiện.
3. Duyệt phương án nhận lại và hoàn.
4. Đối chiếu kết quả nhận hàng/kiểm tra.
5. Ghi hoàn tiền và cập nhật chứng từ liên quan.

**Hậu điều kiện:** Yêu cầu có kết quả hàng và tiền riêng biệt.

**Nhánh thay thế và ngoại lệ**

- Không đủ điều kiện: trả lý do.
- Bên thanh toán chưa xác nhận hoàn: giữ chờ hoàn.

**Tiêu chí chấp nhận ECM-AC-05:** Không hoàn vượt số tiền hoặc số lượng còn đủ điều kiện của đơn.

## 7. Tích hợp liên phân hệ

| Phân hệ liên quan | Hợp đồng nghiệp vụ và trách nhiệm dữ liệu |
| --- | --- |
| Website | Dùng trang nội dung và cấu hình giao diện. |
| Sales / Inventory | Tạo đơn nguồn trực tuyến và xác nhận giữ/xuất hàng. |
| Invoicing / Accounting | Nhận xác nhận thu và lập chứng từ theo đơn. |

Trao đổi giữa các phân hệ phải có mã hồ sơ nguồn, mã yêu cầu/sự kiện và phiên bản dữ liệu. Bên nhận phải chống xử lý trùng; kết quả chưa xác nhận từ hệ thống ngoài không được tự xem là thành công. Khi phân hệ phụ thuộc bị tắt hoặc lỗi, hiển thị lý do và giữ hồ sơ ở trạng thái có thể đối soát.

## 8. Yêu cầu phi chức năng và nghiệm thu

- **Bảo mật:** HTTPS/TLS khi triển khai; không đưa mật khẩu, token hoặc khóa tích hợp vào giao diện hay bản xuất. Kiểm tra từ chối truy cập trái quyền cả qua URL trực tiếp.
- **Toàn vẹn:** việc gửi lại cùng mã yêu cầu không được tạo thêm hiệu ứng nghiệp vụ. Kiểm thử hai người xử lý cùng hồ sơ và tình huống lỗi giữa các bước.
- **Hiệu năng đề xuất:** ít nhất 90% API thông thường hoàn tất trong 5 giây với 100 người dùng đồng thời trên cấu hình và bộ dữ liệu được chốt. Đây là mục tiêu tham khảo từ phiếu đăng ký, chưa phải kết quả đo hoặc SLA đã cam kết.
- **Tác vụ dài:** nhập/xuất hàng loạt, tạo báo cáo và xử lý AI phải chạy nền khi vượt thời gian phản hồi thông thường; người dùng theo dõi được chờ/đang chạy/hoàn tất/thất bại và mã tác vụ.
- **Truy vết:** lưu người thao tác, thời điểm, trạng thái trước/sau và lý do thay đổi đối với các hành động nhạy cảm. Đây là yêu cầu đề xuất cho ERP; phiếu tham khảo chỉ nêu audit ở mức tùy chọn.
- **Khả chuyển:** nghiệp vụ và lược đồ không phụ thuộc kiểu ENUM hoặc câu SQL riêng của một hệ quản trị; bộ kiểm tra tương thích phải bao phủ MySQL, PostgreSQL và SQL Server theo đặc tả lõi.
- **Dễ sử dụng:** hiển thị đơn vị, múi giờ, điều kiện lọc và trạng thái rõ ràng; thông báo lỗi phải chỉ ra hành động tiếp theo.

**Kiểm tra riêng của phân hệ**

- Kiểm thử hai khách mua lượng tồn cuối và callback thanh toán không đúng chữ ký.
- Dữ liệu địa chỉ/liên hệ không lộ qua tìm kiếm công khai hoặc nhật ký.

## 9. Giả định, giới hạn và điểm cần chốt

- Cần chốt bán cho khách vãng lai hay bắt buộc tài khoản, phí giao và chính sách trả.
- Các cổng thanh toán và vận chuyển được hỗ trợ cần chọn cụ thể.
- Các ngưỡng, biểu mẫu, chính sách và phân quyền chi tiết cần chủ nghiệp vụ phê duyệt trước khi triển khai hoặc nghiệm thu.
- Các yêu cầu cần đối chiếu quy định chuyên ngành hoặc nhà cung cấp phải được xác nhận riêng; tài liệu này không xác nhận tuân thủ pháp lý hay chứng nhận tích hợp.

## 10. Điều kiện hoàn thành bộ yêu cầu

- Chủ nghiệp vụ duyệt 7 main flow (5 nghiệp vụ và 2 AI), các nhánh lỗi và các mã ECM-AC tương ứng.
- Thiết kế màn hình, API và dữ liệu phải truy vết về mã FR/MF; các trường hợp chưa hỗ trợ được ghi nhận rõ.
- Nghiệm thu phải có dữ liệu mẫu, kết quả mong đợi, bằng chứng phân quyền, chống trùng và xử lý lỗi; mô tả yêu cầu không thay thế bằng chứng kiểm thử.

<!-- ERP_AI_AUDIT_V2 -->

## 11. Phần mềm tham khảo, phạm vi và hiện trạng

**Phạm vi phải triển khai:** 5 luồng nghiệp vụ gốc với hợp đồng RQ-CORE ở mục 12 và đúng 2 chức năng AI tự build model ở mục 13; phải chạy end-to-end trên dữ liệu/nguồn có quyền, không chỉ CRUD. Các policy chưa chốt không được tự đặt để lấp chỗ trống.

**Hiện trạng 15/12/2026:** đã có [tính năng mẫu có chú thích](Examples/README.md), [workflow](Examples/Workflow.php), bản nháp có revision/ACL/audit và kiểm tra qua queue tại `/modules/ecommerce/examples`. Đây là vùng đào tạo `training_*`, chưa phải triển khai đủ 5 luồng nghiệp vụ thật hoặc hai model tự huấn luyện. Tài liệu yêu cầu không phải biên bản nghiệm thu.

| Yêu cầu / luồng nền | Phần mềm và dẫn chứng cụ thể | Cách sử dụng và giới hạn |
| --- | --- | --- |
| ECM-FR-01 / ECM-MF-01 | [Odoo 18: Products](https://www.odoo.com/documentation/18.0/applications/websites/ecommerce/products.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-01 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| ECM-FR-02 / ECM-MF-02 | [Odoo 18: Ordering and checkout](https://www.odoo.com/documentation/18.0/applications/websites/ecommerce/checkout.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-02 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| ECM-FR-03 / ECM-MF-03 | [Odoo 18: Payment providers](https://www.odoo.com/documentation/18.0/applications/websites/ecommerce/payments.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-03 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| ECM-FR-04 / ECM-MF-04 | [Odoo 18: Order handling](https://www.odoo.com/documentation/18.0/applications/websites/ecommerce/order_handling.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-04 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| ECM-FR-05 / ECM-MF-05 | [Odoo 18: Returns and refunds](https://www.odoo.com/documentation/18.0/applications/sales/sales/products_prices/returns.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-05 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |

**Các điểm phải có xác nhận G0:** Quyền sở hữu order, payment integration/callback, tồn đặt giữ, hoàn hàng/phí và consent personalization. Không tuyên bố đã hỗ trợ mọi cổng thanh toán.

Nguồn/cảnh báo vòng đời được quản lý tại [REFERENCE_SOURCES.md](../../REFERENCE_SOURCES.md). Các nguồn chỉ là mục lục không được dùng làm bằng chứng cho approval, công thức hoặc chính sách chi tiết. Với phần chuyển thể từ phần mềm khác, chỉ kế thừa hành vi đã nêu, không tuyên bố target giống toàn bộ sản phẩm.

## 12. RQ nghiệp vụ làm rõ độ sâu triển khai

Mỗi dòng là hợp đồng bổ sung bắt buộc cho MF tương ứng. Dữ liệu/khóa/version phải có trong thiết kế; mẫu số dưới đây là dữ liệu kiểm tra, không phải định mức doanh nghiệp. Áp dụng transaction, idempotency, ACL và audit theo hướng dẫn custom.

| Mã RQ / main flow | Input và đối tượng cần thiết kế | Ràng buộc và logic phải hiện thực | Tình huống nghiệm thu bổ sung |
| --- | --- | --- | --- |
| ECM-RQ-CORE-01 / ECM-MF-01 | Catalog publication, variant, price, locale và availability. | Search/filter chỉ trên dữ liệu công bố có quyền; giá hiển thị có mốc. | Trang nháp và item thu hồi không xuất hiện qua search/recommendation hoặc cache. |
| ECM-RQ-CORE-02 / ECM-MF-02 | Cart/session, SKU, quantity, quote price và expiry. | Revalidate tồn/giá/khuyến mại khi checkout; không tin dữ liệu client. | Giá/tồn đổi sau thêm giỏ phải yêu cầu xác nhận phần thay đổi, không charge giá khác âm thầm. |
| ECM-RQ-CORE-03 / ECM-MF-03 | Checkout ID, reservation, payment provider reference và callback. | Idempotent order/payment, callback xác minh chữ ký khi có tích hợp thật. | Callback đến trước redirect hoặc gửi lặp vẫn chỉ tạo một order/charge. |
| ECM-RQ-CORE-04 / ECM-MF-04 | Customer order, fulfillment, tracking và quyền chủ đơn. | Tách paid/fulfilled/delivered; không lộ order khách khác bằng đổi ID. | Khách A thay URL order của B bị từ chối; giao một phần hiển thị lượng còn lại. |
| ECM-RQ-CORE-05 / ECM-MF-05 | Return request, original line, eligibility và refund status. | Return approval không đồng nghĩa refund đã hoàn tất; giới hạn theo phần thực nhận. | Hoàn tiền timeout phải giữ pending để đối soát, không tự gọi lại gây hoàn hai lần. |

Không đạt nếu chỉ có tạo/sửa/xóa bảng: phải trình diễn từng điều kiện trên, cập nhật trạng thái và tích hợp với hồ sơ nguồn thực; chỗ tích hợp chưa có phải ghi pending và không tự đánh dấu thành công bằng mock. Mock chỉ dùng ở kiểm thử hợp đồng, không dùng để tuyên bố end-to-end hoàn tất.

## 13. Hai chức năng AI bắt buộc do sinh viên tự build model

Áp dụng toàn bộ [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md): tự huấn luyện/fine-tune tham số, có checkpoint, hai baseline, hai ablation, data split chống leakage, metric/slices/CI, 30 ca tích hợp cho mỗi chức năng và vận hành nội bộ. Các ngưỡng là yêu cầu đề bài chưa có kết quả đo; chỉ được điều chỉnh qua G0 trước train.

### 13.1. ECM-AI-01 — Tìm sản phẩm theo ý nghĩa và điều kiện mua

- **Yêu cầu chức năng:** ECM-FR-06; main flow ECM-MF-06; nghiệm thu ECM-AC-06.
- **Phần mềm và dẫn chứng:** [OPENSEARCH: OpenSearch, tài liệu latest kiểm tra 15/12/2026 — AI search](https://docs.opensearch.org/latest/search-plugins/neural-search/).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| ECM-AI-01-RQ-01 — Dữ liệu và nhãn | **Input:** Query Việt/Anh, tiêu đề/mô tả/thuộc tính sản phẩm công bố; filter giá/tồn/quyền từ nghiệp vụ. **Target/ground truth:** Query–product relevance 0/1/2 do người đánh giá; có truy vấn không có kết quả. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| ECM-AI-01-RQ-02 — Model phải tự học | Fine-tune bi-encoder tương phản hoặc sparse encoder trên hard negatives; kết hợp lexical và learned retrieval. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| ECM-AI-01-RQ-03 — Quy mô và split | Sàn: 500 contexts, 2.000 candidates, 5.000 cặp có nhãn, 100 contexts test và ≥30% hard negatives. Group split theo nguồn query/context và thực thể; recommendation dùng chronological holdout theo user/session; không để cùng giao dịch/tài liệu/paraphrase xuất hiện ở hai tập. Đánh giá thêm cold-start/no-match; công bố candidate pool. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| ECM-AI-01-RQ-04 — Output và giải thích | Top-k sản phẩm cùng reason/score; facet lọc chính xác và trạng thái không có kết quả. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| ECM-AI-01-RQ-05 — Độ khó bắt buộc | Sai chính tả; tên gọi vùng miền; điều kiện giá; SKU gần giống nhưng sai thông số; sản phẩm chưa công bố. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| ECM-AI-01-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: BM25 và frozen embedding model. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| ECM-AI-01-RQ-07 — Chất lượng định lượng | Nhóm metric **Ranking / semantic search**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| ECM-AI-01-RQ-08 — Gắn vào nghiệp vụ | ECM-MF-01: chỉ tìm trong catalog được công bố; filter nghiệp vụ không được model bỏ qua. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| ECM-AI-01-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| ECM-AI-01-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ ECM-FR-06 → ECM-MF-06 → ECM-AC-06 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### ECM-MF-06 — Tìm sản phẩm theo ý nghĩa và điều kiện mua

- **Tác nhân chính:** Khách mua có consent và quản trị catalog trong phạm vi được phân quyền; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại ECM-MF-01; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** ECM-FR-06, toàn bộ ECM-AI-01-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Query Việt/Anh, tiêu đề/mô tả/thuộc tính sản phẩm công bố.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Query–product relevance 0/1/2 do người đánh giá; có truy vấn không có kết quả.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Fine-tune bi-encoder tương phản hoặc sparse encoder trên hard negatives; kết hợp lexical và learned retrieval.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Top-k sản phẩm cùng reason/score; facet lọc chính xác và trạng thái không có kết quả; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: ECM-MF-01: chỉ tìm trong catalog được công bố; filter nghiệp vụ không được model bỏ qua.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Sai chính tả; tên gọi vùng miền; điều kiện giá; SKU gần giống nhưng sai thông số; sản phẩm chưa công bố; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận ECM-AC-06:** đáp ứng mười RQ của ECM-AI-01, ngưỡng nhóm Ranking / semantic search đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.

### 13.2. ECM-AI-02 — Gợi ý sản phẩm cá nhân hóa theo phiên/khách

- **Yêu cầu chức năng:** ECM-FR-07; main flow ECM-MF-07; nghiệm thu ECM-AC-07.
- **Phần mềm và dẫn chứng:** [D365-RECO: Microsoft Dynamics 365 Commerce — Enable personalized recommendations](https://learn.microsoft.com/en-us/dynamics365/commerce/personalized-recommendations).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| ECM-AI-02-RQ-01 — Dữ liệu và nhãn | **Input:** Tương tác đã consent: xem/thêm giỏ/mua trước cutoff, thuộc tính sản phẩm và ngữ cảnh phiên. **Target/ground truth:** Tương tác/mua trong cửa sổ kế tiếp; loại bot và tín hiệu đã xảy ra sau ngày chấm. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| ECM-AI-02-RQ-02 — Model phải tự học | Huấn luyện user–item/sequence recommender, implicit-feedback objective và nhánh cold-start. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| ECM-AI-02-RQ-03 — Quy mô và split | Sàn: 500 contexts, 2.000 candidates, 5.000 cặp có nhãn, 100 contexts test và ≥30% hard negatives. Group split theo nguồn query/context và thực thể; recommendation dùng chronological holdout theo user/session; không để cùng giao dịch/tài liệu/paraphrase xuất hiện ở hai tập. Đánh giá thêm cold-start/no-match; công bố candidate pool. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| ECM-AI-02-RQ-04 — Output và giải thích | Top-10 theo khách có consent; guest nhận model theo phiên/nội dung và nhãn lý do. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| ECM-AI-02-RQ-05 — Độ khó bắt buộc | Khách mới; item mới; opt-out; chủ yếu negative implicit; sản phẩm không còn bán. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| ECM-AI-02-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Popularity theo category và item-item collaborative filtering. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| ECM-AI-02-RQ-07 — Chất lượng định lượng | Nhóm metric **Ranking / semantic search**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| ECM-AI-02-RQ-08 — Gắn vào nghiệp vụ | ECM-MF-01/02: chỉ gợi ý; không tự tăng giá, thêm giỏ hoặc tiếp tục dùng lịch sử khi opt-out. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| ECM-AI-02-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| ECM-AI-02-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ ECM-FR-07 → ECM-MF-07 → ECM-AC-07 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### ECM-MF-07 — Gợi ý sản phẩm cá nhân hóa theo phiên/khách

- **Tác nhân chính:** Khách mua có consent và quản trị catalog trong phạm vi được phân quyền; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại ECM-MF-01/02; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** ECM-FR-07, toàn bộ ECM-AI-02-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Tương tác đã consent: xem/thêm giỏ/mua trước cutoff, thuộc tính sản phẩm và ngữ cảnh phiên.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Tương tác/mua trong cửa sổ kế tiếp; loại bot và tín hiệu đã xảy ra sau ngày chấm.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Huấn luyện user–item/sequence recommender, implicit-feedback objective và nhánh cold-start.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Top-10 theo khách có consent; guest nhận model theo phiên/nội dung và nhãn lý do; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: ECM-MF-01/02: chỉ gợi ý; không tự tăng giá, thêm giỏ hoặc tiếp tục dùng lịch sử khi opt-out.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Khách mới; item mới; opt-out; chủ yếu negative implicit; sản phẩm không còn bán; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận ECM-AC-07:** đáp ứng mười RQ của ECM-AI-02, ngưỡng nhóm Ranking / semantic search đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.
