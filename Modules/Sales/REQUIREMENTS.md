# Bộ yêu cầu phân hệ Bán hàng (Sales)

> **BẮT BUỘC ĐỌC TRƯỚC KHI LÀM:** [Hướng dẫn kỹ thuật custom ERP.Core](../../CUSTOMIZATION_GUIDE.md). Phải khai báo thay đổi, nguồn nghiệp vụ và mã FR/MF/AC trước khi code. Thành viên commit trên fork; **chỉ Leader được ghi/tích hợp vào repo gốc**.

> **Bắt buộc bổ sung:** [Chuẩn AI tự build model](../../AI_REQUIREMENTS_STANDARD.md), [nguồn phần mềm](../../REFERENCE_SOURCES.md) và [hiện trạng triển khai](../../IMPLEMENTATION_AUDIT.md). CRUD hoặc hai nút gọi model tải sẵn không đạt nghiệm thu.

> **Đọc code mẫu trước khi sửa:** [Hướng dẫn thực hành 24 module](../../STUDENT_EXAMPLES.md) và [chú thích riêng của phân hệ](Examples/README.md).

- Phiên bản tài liệu: 2.0, rà soát ngày 15/12/2026 (bản đầu 14/12/2026).
- Trạng thái: Dự thảo yêu cầu nghiệp vụ; dùng để thống nhất phạm vi và thiết kế, không xác nhận tính năng đã triển khai.
- Mã yêu cầu: SAL; nơi lưu: Modules/Sales/REQUIREMENTS.md.

## 1. Mục tiêu và phạm vi

Quản lý báo giá đến đơn bán, giao hàng và theo dõi thực hiện; quản trị giá và chiết khấu theo chính sách doanh nghiệp.

Năm luồng ở mục 6 và hai luồng AI ở mục 13 là phạm vi chức năng bắt buộc; mục 12 làm rõ hợp đồng dữ liệu và độ khó của từng luồng gốc. Dữ liệu nghiệp vụ thuộc doanh nghiệp/đơn vị được cấp quyền; mã định danh phải truy vết được về hồ sơ nguồn.

## 2. Căn cứ và truy vết nguồn

- Đặc tả ERP.Core, mục 4: xác định phân hệ và phạm vi nghiệp vụ; mục 5–7: module, phân quyền, dữ liệu và triển khai.
- Phiếu Phieu_SP27SE047.docx, mục 3.2(c), 3.2(d), 3.2(f): tham khảo cách tách tác nhân, yêu cầu chức năng, phi chức năng, tính nhất quán và đầu ra.
- Phiếu đăng ký mô tả Cronks; không coi nghiệp vụ game/IoT hoặc stack trong phiếu là yêu cầu ERP. Phạm vi ERP được đối chiếu thêm phần mềm chính thức tại mục 11/13. Quy tắc doanh nghiệp chưa có căn cứ phải chốt ở G0, không được tự hiện thực như nghiệp vụ mặc định.
- Xem [nguồn, quy ước và mục lục chung](../../REQUIREMENTS.md).

## 3. Tác nhân và phân quyền

| Tác nhân | Quyền và phạm vi |
| --- | --- |
| Nhân viên bán hàng | Soạn báo giá, theo dõi đơn trong phạm vi phụ trách. |
| Quản lý kinh doanh | Duyệt giá/chiết khấu và ngoại lệ. |
| Khách hàng | Xác nhận báo giá và theo dõi đơn của mình. |

Mọi thao tác được kiểm tra quyền tại máy chủ, kể cả mở trực tiếp đường dẫn, tải file, xuất báo cáo và tác vụ nền. Tắt phân hệ phải chặn truy cập mới; tác vụ đang xử lý phải có trạng thái truy vết.

## 4. Dữ liệu và vòng đời nghiệp vụ

| Hồ sơ/dữ liệu | Thông tin tối thiểu | Trạng thái hoặc vòng đời |
| --- | --- | --- |
| Báo giá | Khách hàng, phiên bản, dòng hàng, giá, hiệu lực | Nháp → Chờ duyệt → Đã gửi → Chấp nhận/Từ chối/Hết hạn |
| Đơn bán | Dòng hàng, lịch giao, đặt giữ, phần đã giao/đã xuất hóa đơn | Nháp → Xác nhận → Thực hiện → Hoàn tất; Hủy theo điều kiện |
| Chính sách giá | Bảng giá, chiết khấu, điều kiện, hiệu lực | Nháp → Có hiệu lực → Hết hiệu lực |

Các nhánh hủy, từ chối hoặc điều chỉnh phải giữ lý do và liên kết bản gốc. Chuyển trạng thái đã xác nhận cần kiểm tra phiên bản hồ sơ để tránh ghi đè thay đổi đồng thời.

## 5. Yêu cầu chức năng và quy tắc

| Mã | Yêu cầu | Luồng truy vết |
| --- | --- | --- |
| SAL-FR-01 | Hệ thống phải hỗ trợ lập và duyệt báo giá. Báo giá có phiên bản và điều kiện thương mại rõ ràng. | SAL-MF-01 |
| SAL-FR-02 | Hệ thống phải hỗ trợ chuyển báo giá được chấp nhận thành đơn bán. Đơn bán liên kết báo giá, ghi rõ phần đã giữ và còn thiếu. | SAL-MF-02 |
| SAL-FR-03 | Hệ thống phải hỗ trợ điều phối giao hàng từng phần. Tổng đã giao và còn chờ giao được truy vết theo đợt. | SAL-MF-03 |
| SAL-FR-04 | Hệ thống phải hỗ trợ bàn giao lập hóa đơn và theo dõi hoàn tất. Đơn hiển thị đầy đủ giao hàng, hóa đơn và thanh toán. | SAL-MF-04 |
| SAL-FR-05 | Hệ thống phải hỗ trợ thay đổi hoặc hủy đơn sau xác nhận. Phần chưa thực hiện được đổi/hủy có kiểm soát. | SAL-MF-05 |
| SAL-FR-06 | Hệ thống phải hỗ trợ dự báo doanh thu theo pipeline và kỳ bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | SAL-MF-06 |
| SAL-FR-07 | Hệ thống phải hỗ trợ gợi ý bán kèm theo ngữ cảnh báo giá bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | SAL-MF-07 |

1. Giá và chiết khấu được chụp lại trên phiên bản báo giá/đơn; thay bảng giá không đổi hồ sơ đã xác nhận.
2. Số lượng khả dụng và đặt giữ do Inventory xác nhận; Sales không tự sửa tồn kho.
3. Chỉ bàn giao hóa đơn cho phần đủ điều kiện; hủy phải giải phóng đặt giữ còn lại.

## 6. Main flows

### SAL-MF-01 — Lập và duyệt báo giá

- **Tác nhân chính:** Nhân viên bán hàng, Quản lý.
- **Kích hoạt:** Khách hàng yêu cầu báo giá.
- **Tiền điều kiện:** Có khách hàng và danh mục giá hợp lệ.
- **Yêu cầu liên quan:** SAL-FR-01.

**Luồng chính**

1. Chọn khách hàng và nhu cầu mua.
2. Thêm hàng, số lượng và thời hạn báo giá.
3. Áp bảng giá và kiểm tra chiết khấu.
4. Trình duyệt phần vượt quyền.
5. Chốt phiên bản và gửi theo kênh được phép.

**Hậu điều kiện:** Báo giá có phiên bản và điều kiện thương mại rõ ràng.

**Nhánh thay thế và ngoại lệ**

- Giá chưa có hiệu lực: yêu cầu chọn lại.
- Vượt chiết khấu: không tự bỏ qua duyệt.

**Tiêu chí chấp nhận SAL-AC-01:** Báo giá vượt quyền chỉ được gửi khi có phê duyệt hợp lệ.

### SAL-MF-02 — Chuyển báo giá được chấp nhận thành đơn bán

- **Tác nhân chính:** Nhân viên bán hàng.
- **Kích hoạt:** Nhận xác nhận đặt hàng.
- **Tiền điều kiện:** Báo giá còn hiệu lực và được khách hàng chấp nhận.
- **Yêu cầu liên quan:** SAL-FR-02.

**Luồng chính**

1. Mở đúng phiên bản khách hàng chấp nhận.
2. Kiểm tra giao nhận, thanh toán và hạn mức nếu áp dụng.
3. Tạo đơn từ các dòng đã chốt.
4. Yêu cầu Inventory xác nhận đặt giữ.
5. Xác nhận đơn và thông báo kế hoạch thực hiện.

**Hậu điều kiện:** Đơn bán liên kết báo giá, ghi rõ phần đã giữ và còn thiếu.

**Nhánh thay thế và ngoại lệ**

- Thiếu hàng: đề xuất giao từng phần hoặc chờ.
- Gửi lại xác nhận: trả đơn đã tạo.

**Tiêu chí chấp nhận SAL-AC-02:** Một xác nhận báo giá không tạo nhiều đơn trùng.

### SAL-MF-03 — Điều phối giao hàng từng phần

- **Tác nhân chính:** Nhân viên bán hàng, Kho.
- **Kích hoạt:** Đến đợt giao hàng.
- **Tiền điều kiện:** Đơn xác nhận còn phần chưa giao.
- **Yêu cầu liên quan:** SAL-FR-03.

**Luồng chính**

1. Chọn đơn và đợt giao.
2. Đối chiếu số lượng được giữ và khả dụng.
3. Gửi yêu cầu xuất/giao tới Inventory.
4. Nhận xác nhận số lượng giao thực tế.
5. Cập nhật phần còn lại và thông báo khách hàng.

**Hậu điều kiện:** Tổng đã giao và còn chờ giao được truy vết theo đợt.

**Nhánh thay thế và ngoại lệ**

- Kho từ chối xuất: giữ đợt giao chờ xử lý.
- Giao thiếu: không tự đánh dấu hoàn tất toàn đơn.

**Tiêu chí chấp nhận SAL-AC-03:** Giao một phần không làm mất phần hàng còn phải giao.

### SAL-MF-04 — Bàn giao lập hóa đơn và theo dõi hoàn tất

- **Tác nhân chính:** Nhân viên bán hàng.
- **Kích hoạt:** Đến mốc xuất hóa đơn hoặc thu tiền.
- **Tiền điều kiện:** Có phần đủ điều kiện theo hợp đồng.
- **Yêu cầu liên quan:** SAL-FR-04.

**Luồng chính**

1. Chọn đơn và phần được lập hóa đơn.
2. Đối chiếu hóa đơn đã lập trước.
3. Gửi yêu cầu sang Invoicing.
4. Nhận số hóa đơn và trạng thái thanh toán.
5. Đóng đơn khi các nghĩa vụ đã được đáp ứng.

**Hậu điều kiện:** Đơn hiển thị đầy đủ giao hàng, hóa đơn và thanh toán.

**Nhánh thay thế và ngoại lệ**

- Hóa đơn lỗi: hiện lý do và cho thử lại cùng tham chiếu.
- Còn nghĩa vụ: không đóng đơn sớm.

**Tiêu chí chấp nhận SAL-AC-04:** Tổng hóa đơn không vượt phần đủ điều kiện của đơn.

### SAL-MF-05 — Thay đổi hoặc hủy đơn sau xác nhận

- **Tác nhân chính:** Nhân viên bán hàng, Quản lý.
- **Kích hoạt:** Khách hàng yêu cầu đổi/hủy.
- **Tiền điều kiện:** Có đơn và căn cứ yêu cầu thay đổi.
- **Yêu cầu liên quan:** SAL-FR-05.

**Luồng chính**

1. Chọn các dòng và lý do thay đổi.
2. Kiểm tra phần đã giao, lập hóa đơn và thu tiền.
3. Tính ảnh hưởng đến giao hàng và công nợ.
4. Xin duyệt thay đổi và phối hợp phân hệ liên quan.
5. Lưu phiên bản thay đổi, giải phóng giữ hàng còn lại.

**Hậu điều kiện:** Phần chưa thực hiện được đổi/hủy có kiểm soát.

**Nhánh thay thế và ngoại lệ**

- Đã giao/đã lập hóa đơn: dùng trả hàng hoặc điều chỉnh.
- Giải phóng giữ hàng lỗi: giữ trạng thái cần đối soát.

**Tiêu chí chấp nhận SAL-AC-05:** Hủy không làm biến mất chứng từ đã phát sinh hoặc tạo tồn kho ảo.

## 7. Tích hợp liên phân hệ

| Phân hệ liên quan | Hợp đồng nghiệp vụ và trách nhiệm dữ liệu |
| --- | --- |
| CRM | Nhận khách hàng và cơ hội thắng, trả tình trạng báo giá/đơn. |
| Inventory | Yêu cầu đặt giữ, xuất kho và nhận trạng thái giao. |
| Invoicing | Chuyển phần đủ điều kiện lập hóa đơn, nhận tình trạng công nợ. |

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

- Kiểm thử hai đơn tranh cùng lượng tồn khả dụng.
- Đối soát số đặt, giữ, giao, hủy và xuất hóa đơn theo từng dòng.

## 9. Giả định, giới hạn và điểm cần chốt

- Doanh nghiệp chốt quy tắc tín dụng, chiết khấu và thời điểm lập hóa đơn.
- Tối ưu tuyến giao hàng và hợp đồng vận chuyển ngoài phạm vi đầu tiên.
- Các ngưỡng, biểu mẫu, chính sách và phân quyền chi tiết cần chủ nghiệp vụ phê duyệt trước khi triển khai hoặc nghiệm thu.
- Các yêu cầu cần đối chiếu quy định chuyên ngành hoặc nhà cung cấp phải được xác nhận riêng; tài liệu này không xác nhận tuân thủ pháp lý hay chứng nhận tích hợp.

## 10. Điều kiện hoàn thành bộ yêu cầu

- Chủ nghiệp vụ duyệt 7 main flow (5 nghiệp vụ và 2 AI), các nhánh lỗi và các mã SAL-AC tương ứng.
- Thiết kế màn hình, API và dữ liệu phải truy vết về mã FR/MF; các trường hợp chưa hỗ trợ được ghi nhận rõ.
- Nghiệm thu phải có dữ liệu mẫu, kết quả mong đợi, bằng chứng phân quyền, chống trùng và xử lý lỗi; mô tả yêu cầu không thay thế bằng chứng kiểm thử.

<!-- ERP_AI_AUDIT_V2 -->

## 11. Phần mềm tham khảo, phạm vi và hiện trạng

**Phạm vi phải triển khai:** 5 luồng nghiệp vụ gốc với hợp đồng RQ-CORE ở mục 12 và đúng 2 chức năng AI tự build model ở mục 13; phải chạy end-to-end trên dữ liệu/nguồn có quyền, không chỉ CRUD. Các policy chưa chốt không được tự đặt để lấp chỗ trống.

**Hiện trạng 15/12/2026:** đã có [tính năng mẫu có chú thích](Examples/README.md), [workflow](Examples/Workflow.php), bản nháp có revision/ACL/audit và kiểm tra qua queue tại `/modules/sales/examples`. Đây là vùng đào tạo `training_*`, chưa phải triển khai đủ 5 luồng nghiệp vụ thật hoặc hai model tự huấn luyện. Tài liệu yêu cầu không phải biên bản nghiệm thu.

| Yêu cầu / luồng nền | Phần mềm và dẫn chứng cụ thể | Cách sử dụng và giới hạn |
| --- | --- | --- |
| SAL-FR-01 / SAL-MF-01 | [Odoo 18: Create quotations](https://www.odoo.com/documentation/18.0/applications/sales/sales/sales_quotations/create_quotations.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-01 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| SAL-FR-02 / SAL-MF-02 | [Odoo 18: Online signatures for order confirmations](https://www.odoo.com/documentation/18.0/applications/sales/sales/sales_quotations/get_signature_to_validate.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-02 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| SAL-FR-03 / SAL-MF-03 | [Odoo 18: One-step receipt and delivery](https://www.odoo.com/documentation/18.0/applications/inventory_and_mrp/inventory/shipping_receiving/daily_operations/receipts_delivery_one_step.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-03 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| SAL-FR-04 / SAL-MF-04 | [Odoo 18: Invoicing policies](https://www.odoo.com/documentation/18.0/applications/sales/sales/invoicing/invoicing_policy.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-04 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| SAL-FR-05 / SAL-MF-05 | [Odoo 18: Returns and refunds](https://www.odoo.com/documentation/18.0/applications/sales/sales/products_prices/returns.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-05 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |

**Các điểm phải có xác nhận G0:** Tuyến duyệt chiết khấu, xác nhận báo giá/version, hủy phần chưa giao so với return, ghi nhận doanh thu và currency. Nguồn tạo báo giá không tự chứng minh một quy trình duyệt nhiều cấp.

Nguồn/cảnh báo vòng đời được quản lý tại [REFERENCE_SOURCES.md](../../REFERENCE_SOURCES.md). Các nguồn chỉ là mục lục không được dùng làm bằng chứng cho approval, công thức hoặc chính sách chi tiết. Với phần chuyển thể từ phần mềm khác, chỉ kế thừa hành vi đã nêu, không tuyên bố target giống toàn bộ sản phẩm.

## 12. RQ nghiệp vụ làm rõ độ sâu triển khai

Mỗi dòng là hợp đồng bổ sung bắt buộc cho MF tương ứng. Dữ liệu/khóa/version phải có trong thiết kế; mẫu số dưới đây là dữ liệu kiểm tra, không phải định mức doanh nghiệp. Áp dụng transaction, idempotency, ACL và audit theo hướng dẫn custom.

| Mã RQ / main flow | Input và đối tượng cần thiết kế | Ràng buộc và logic phải hiện thực | Tình huống nghiệm thu bổ sung |
| --- | --- | --- | --- |
| SAL-RQ-CORE-01 / SAL-MF-01 | Quote version, customer, line quantity, UoM, price list và validity. | Snapshot giá/chiết khấu; policy duyệt mức giảm do chủ nghiệp vụ xác nhận. | Thay bảng giá không đổi quote đã gửi; sửa quote phải tạo version và vô hiệu chấp thuận cũ theo policy. |
| SAL-RQ-CORE-02 / SAL-MF-02 | Quote được chấp thuận, bằng chứng chấp thuận, dòng đủ điều kiện. | Confirm nguyên tử và idempotent; không xác nhận khi version đã thay. | Hai request confirm cùng quote chỉ có một order; chấp thuận version cũ phải bị chặn. |
| SAL-RQ-CORE-03 / SAL-MF-03 | Order line, reserved/delivered quantity, kho và lịch giao. | Tồn kho thuộc Inventory; hỗ trợ partial/backorder, không trừ tồn hai lần. | Giữ 6 giao 4 rồi 2: delivered=6, không vượt ordered; retry shipment event không nhân đôi. |
| SAL-RQ-CORE-04 / SAL-MF-04 | Order, deliveries, invoices và phần còn đủ điều kiện lập. | Ranh giới Sales–Invoicing–Accounting rõ; không lấy paid từ giả định giao hàng. | Đã giao nhưng chưa invoice/paid phải hiện tách biệt; invoice lỗi không đánh dấu order đã thu. |
| SAL-RQ-CORE-05 / SAL-MF-05 | Phần chưa thực hiện, phần đã giao/invoice, reason và approval. | Hủy phần chưa thực hiện khác return/credit note cho phần đã thực hiện. | Order 10 đã giao 4: hủy 6 không xóa lịch sử 4; phần đã invoice đi theo chứng từ điều chỉnh. |

Không đạt nếu chỉ có tạo/sửa/xóa bảng: phải trình diễn từng điều kiện trên, cập nhật trạng thái và tích hợp với hồ sơ nguồn thực; chỗ tích hợp chưa có phải ghi pending và không tự đánh dấu thành công bằng mock. Mock chỉ dùng ở kiểm thử hợp đồng, không dùng để tuyên bố end-to-end hoàn tất.

## 13. Hai chức năng AI bắt buộc do sinh viên tự build model

Áp dụng toàn bộ [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md): tự huấn luyện/fine-tune tham số, có checkpoint, hai baseline, hai ablation, data split chống leakage, metric/slices/CI, 30 ca tích hợp cho mỗi chức năng và vận hành nội bộ. Các ngưỡng là yêu cầu đề bài chưa có kết quả đo; chỉ được điều chỉnh qua G0 trước train.

### 13.1. SAL-AI-01 — Dự báo doanh thu theo pipeline và kỳ

- **Yêu cầu chức năng:** SAL-FR-06; main flow SAL-MF-06; nghiệm thu SAL-AC-06.
- **Phần mềm và dẫn chứng:** [D365-SALES-FORECAST: Microsoft Dynamics 365 Sales — Enable premium forecasting](https://learn.microsoft.com/en-gb/dynamics365/sales/configure-premium-forecasting).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| SAL-AI-01-RQ-01 — Dữ liệu và nhãn | **Input:** Đơn bán đã xác nhận, doanh thu lịch sử và pipeline snapshot theo team/sản phẩm tại ngày chốt. **Target/ground truth:** Doanh thu ghi nhận theo chính sách nguồn đã chốt cho các kỳ tương lai; không lẫn giá trị báo giá với hóa đơn đã thu. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| SAL-AI-01-RQ-02 — Model phải tự học | Huấn luyện forecaster có biến pipeline và phân cấp team–sản phẩm; reconciliation giữ nhất quán tổng/cấp con. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| SAL-AI-01-RQ-03 — Quy mô và split | Sàn: 20 chuỗi × 104 mốc tuần hoặc tương đương hai mùa; ba rolling folds và ≥12 mốc test cuối. As-of feature snapshot; ba rolling-origin folds và tập test cuối, không random split; normalize/fit trên train, đo từng horizon và từng nhóm chuỗi. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| SAL-AI-01-RQ-04 — Output và giải thích | 4/8/12 tuần, khoảng dự báo, phân rã và phiên bản chính sách ghi nhận. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| SAL-AI-01-RQ-05 — Độ khó bắt buộc | Đơn giao từng phần; hủy sau xác nhận; đổi tỷ giá; chu kỳ bán dài; team mới. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| SAL-AI-01-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Seasonal naive và weighted pipeline theo tỷ lệ cố định. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| SAL-AI-01-RQ-07 — Chất lượng định lượng | Nhóm metric **Forecast**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| SAL-AI-01-RQ-08 — Gắn vào nghiệp vụ | SAL-MF-04: báo cáo dự kiến, không tự xác nhận đơn hoặc tạo doanh thu kế toán. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| SAL-AI-01-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| SAL-AI-01-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ SAL-FR-06 → SAL-MF-06 → SAL-AC-06 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### SAL-MF-06 — Dự báo doanh thu theo pipeline và kỳ

- **Tác nhân chính:** Nhân viên bán hàng và quản lý kinh doanh; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại SAL-MF-04; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** SAL-FR-06, toàn bộ SAL-AI-01-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Đơn bán đã xác nhận, doanh thu lịch sử và pipeline snapshot theo team/sản phẩm tại ngày chốt.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Doanh thu ghi nhận theo chính sách nguồn đã chốt cho các kỳ tương lai; không lẫn giá trị báo giá với hóa đơn đã thu.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Huấn luyện forecaster có biến pipeline và phân cấp team–sản phẩm; reconciliation giữ nhất quán tổng/cấp con.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm 4/8/12 tuần, khoảng dự báo, phân rã và phiên bản chính sách ghi nhận; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: SAL-MF-04: báo cáo dự kiến, không tự xác nhận đơn hoặc tạo doanh thu kế toán.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Đơn giao từng phần; hủy sau xác nhận; đổi tỷ giá; chu kỳ bán dài; team mới; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận SAL-AC-06:** đáp ứng mười RQ của SAL-AI-01, ngưỡng nhóm Forecast đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.

### 13.2. SAL-AI-02 — Gợi ý bán kèm theo ngữ cảnh báo giá

- **Yêu cầu chức năng:** SAL-FR-07; main flow SAL-MF-07; nghiệm thu SAL-AC-07.
- **Phần mềm và dẫn chứng:** [D365-RECO: Microsoft Dynamics 365 Commerce — Enable personalized recommendations](https://learn.microsoft.com/en-us/dynamics365/commerce/personalized-recommendations); [D365-POS: Microsoft Dynamics 365 Commerce — Add product recommendations on POS](https://learn.microsoft.com/en-us/dynamics365/commerce/product).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| SAL-AI-02-RQ-01 — Dữ liệu và nhãn | **Input:** Dòng báo giá, lịch sử mua trước đó, thuộc tính sản phẩm; giá/khả dụng lấy từ dịch vụ nghiệp vụ tại lúc hiển thị. **Target/ground truth:** Mặt hàng được thêm/chấp nhận sau đề nghị trong dữ liệu train; tập test giữ lịch sử tương tác trước cutoff. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| SAL-AI-02-RQ-02 — Model phải tự học | Huấn luyện basket/context encoder và candidate ranker bằng negative sampling có hard negatives; có nhánh cold-start dùng nội dung. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| SAL-AI-02-RQ-03 — Quy mô và split | Sàn: 500 contexts, 2.000 candidates, 5.000 cặp có nhãn, 100 contexts test và ≥30% hard negatives. Group split theo nguồn query/context và thực thể; recommendation dùng chronological holdout theo user/session; không để cùng giao dịch/tài liệu/paraphrase xuất hiện ở hai tập. Đánh giá thêm cold-start/no-match; công bố candidate pool. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| SAL-AI-02-RQ-04 — Output và giải thích | Top-5 sản phẩm, lý do bổ sung, availability timestamp và confidence. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| SAL-AI-02-RQ-05 — Độ khó bắt buộc | Sản phẩm ngừng bán; combo không tương thích; hàng đã có trong báo giá; khách chưa có lịch sử. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| SAL-AI-02-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Popularity và item-item co-occurrence/association rules. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| SAL-AI-02-RQ-07 — Chất lượng định lượng | Nhóm metric **Ranking / semantic search**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| SAL-AI-02-RQ-08 — Gắn vào nghiệp vụ | SAL-MF-01: chỉ chèn dòng khi người bán chọn; tính giá/chiết khấu do Sales, không do model. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| SAL-AI-02-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| SAL-AI-02-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ SAL-FR-07 → SAL-MF-07 → SAL-AC-07 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### SAL-MF-07 — Gợi ý bán kèm theo ngữ cảnh báo giá

- **Tác nhân chính:** Nhân viên bán hàng và quản lý kinh doanh; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại SAL-MF-01; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** SAL-FR-07, toàn bộ SAL-AI-02-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Dòng báo giá, lịch sử mua trước đó, thuộc tính sản phẩm.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Mặt hàng được thêm/chấp nhận sau đề nghị trong dữ liệu train; tập test giữ lịch sử tương tác trước cutoff.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Huấn luyện basket/context encoder và candidate ranker bằng negative sampling có hard negatives; có nhánh cold-start dùng nội dung.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Top-5 sản phẩm, lý do bổ sung, availability timestamp và confidence; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: SAL-MF-01: chỉ chèn dòng khi người bán chọn; tính giá/chiết khấu do Sales, không do model.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Sản phẩm ngừng bán; combo không tương thích; hàng đã có trong báo giá; khách chưa có lịch sử; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận SAL-AC-07:** đáp ứng mười RQ của SAL-AI-02, ngưỡng nhóm Ranking / semantic search đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.
