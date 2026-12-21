# Bộ yêu cầu phân hệ Hóa đơn (Invoicing)

> **BẮT BUỘC ĐỌC TRƯỚC KHI LÀM:** [Hướng dẫn kỹ thuật custom ERP.Core](../../CUSTOMIZATION_GUIDE.md). Phải khai báo thay đổi, nguồn nghiệp vụ và mã FR/MF/AC trước khi code. Thành viên commit trên fork; **chỉ Leader được ghi/tích hợp vào repo gốc**.

> **Bắt buộc bổ sung:** [Chuẩn AI tự build model](../../AI_REQUIREMENTS_STANDARD.md), [nguồn phần mềm](../../REFERENCE_SOURCES.md) và [hiện trạng triển khai](../../IMPLEMENTATION_AUDIT.md). CRUD hoặc hai nút gọi model tải sẵn không đạt nghiệm thu.

> **Đọc code mẫu trước khi sửa:** [Hướng dẫn thực hành 24 module](../../STUDENT_EXAMPLES.md) và [chú thích riêng của phân hệ](Examples/README.md).

- Phiên bản tài liệu: 2.0, rà soát ngày 15/12/2026 (bản đầu 14/12/2026).
- Trạng thái: Dự thảo yêu cầu nghiệp vụ; dùng để thống nhất phạm vi và thiết kế, không xác nhận tính năng đã triển khai.
- Mã yêu cầu: BIL; nơi lưu: Modules/Invoicing/REQUIREMENTS.md.

## 1. Mục tiêu và phạm vi

Quản lý hóa đơn bán hàng, hóa đơn nhà cung cấp, phân bổ thanh toán và điều chỉnh. Phân biệt trạng thái hóa đơn với trạng thái hạch toán và giao dịch thanh toán.

Năm luồng ở mục 6 và hai luồng AI ở mục 13 là phạm vi chức năng bắt buộc; mục 12 làm rõ hợp đồng dữ liệu và độ khó của từng luồng gốc. Dữ liệu nghiệp vụ thuộc doanh nghiệp/đơn vị được cấp quyền; mã định danh phải truy vết được về hồ sơ nguồn.

## 2. Căn cứ và truy vết nguồn

- Đặc tả ERP.Core, mục 4: xác định phân hệ và phạm vi nghiệp vụ; mục 5–7: module, phân quyền, dữ liệu và triển khai.
- Phiếu Phieu_SP27SE047.docx, mục 3.2(c), 3.2(d), 3.2(f): tham khảo cách tách tác nhân, yêu cầu chức năng, phi chức năng, tính nhất quán và đầu ra.
- Phiếu đăng ký mô tả Cronks; không coi nghiệp vụ game/IoT hoặc stack trong phiếu là yêu cầu ERP. Phạm vi ERP được đối chiếu thêm phần mềm chính thức tại mục 11/13. Quy tắc doanh nghiệp chưa có căn cứ phải chốt ở G0, không được tự hiện thực như nghiệp vụ mặc định.
- Xem [nguồn, quy ước và mục lục chung](../../REQUIREMENTS.md).

## 3. Tác nhân và phân quyền

| Tác nhân | Quyền và phạm vi |
| --- | --- |
| Nhân viên hóa đơn | Soạn hóa đơn và ghi nhận chứng từ thanh toán. |
| Người duyệt | Phát hành/duyệt điều chỉnh theo quyền. |
| Khách hàng/Nhà cung cấp | Nhận và đối chiếu chứng từ thuộc mình. |

Mọi thao tác được kiểm tra quyền tại máy chủ, kể cả mở trực tiếp đường dẫn, tải file, xuất báo cáo và tác vụ nền. Tắt phân hệ phải chặn truy cập mới; tác vụ đang xử lý phải có trạng thái truy vết.

## 4. Dữ liệu và vòng đời nghiệp vụ

| Hồ sơ/dữ liệu | Thông tin tối thiểu | Trạng thái hoặc vòng đời |
| --- | --- | --- |
| Hóa đơn | Số, bên giao dịch, dòng hàng, thuế, hạn trả, đơn nguồn | Nháp → Chờ duyệt → Phát hành → Thanh toán một phần → Đã thanh toán |
| Phân bổ thanh toán | Chứng từ thu/chi, hóa đơn, số tiền, tiền tệ | Chờ xác nhận → Đã phân bổ hoặc Hủy có lý do |
| Hồ sơ điều chỉnh | Hóa đơn gốc, dòng điều chỉnh, lý do | Nháp → Duyệt → Áp dụng |

Các nhánh hủy, từ chối hoặc điều chỉnh phải giữ lý do và liên kết bản gốc. Chuyển trạng thái đã xác nhận cần kiểm tra phiên bản hồ sơ để tránh ghi đè thay đổi đồng thời.

## 5. Yêu cầu chức năng và quy tắc

| Mã | Yêu cầu | Luồng truy vết |
| --- | --- | --- |
| BIL-FR-01 | Hệ thống phải hỗ trợ lập hóa đơn từ giao dịch nguồn. Hóa đơn nháp liên kết đầy đủ nguồn phát sinh. | BIL-MF-01 |
| BIL-FR-02 | Hệ thống phải hỗ trợ duyệt và phát hành hóa đơn. Hóa đơn phát hành được bảo vệ khỏi sửa trực tiếp. | BIL-MF-02 |
| BIL-FR-03 | Hệ thống phải hỗ trợ nhập và đối chiếu hóa đơn nhà cung cấp. Hóa đơn nhà cung cấp có kết quả đối chiếu. | BIL-MF-03 |
| BIL-FR-04 | Hệ thống phải hỗ trợ ghi nhận và phân bổ thanh toán. Số đã thanh toán và số còn nợ đối chiếu được. | BIL-MF-04 |
| BIL-FR-05 | Hệ thống phải hỗ trợ điều chỉnh hoặc hủy hóa đơn theo quy trình. Lịch sử hóa đơn gốc được giữ, số dư phản ánh điều chỉnh. | BIL-MF-05 |
| BIL-FR-06 | Hệ thống phải hỗ trợ trích xuất hóa đơn nhiều mẫu và nhiều dòng bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | BIL-MF-06 |
| BIL-FR-07 | Hệ thống phải hỗ trợ dự đoán chậm thanh toán theo hóa đơn bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | BIL-MF-07 |

1. Không phát hành trùng số trong cùng phạm vi đánh số đã cấu hình.
2. Tổng tiền và thuế được tính phía máy chủ; không tin giá trị tổng do trình duyệt gửi.
3. Chỉ ghi nhận thanh toán thành công khi có bằng chứng xác nhận; không sửa trực tiếp hóa đơn đã phát hành.

## 6. Main flows

### BIL-MF-01 — Lập hóa đơn từ giao dịch nguồn

- **Tác nhân chính:** Nhân viên hóa đơn.
- **Kích hoạt:** Người dùng yêu cầu lập hóa đơn.
- **Tiền điều kiện:** Có đơn hoặc kỳ thu phí đủ điều kiện.
- **Yêu cầu liên quan:** BIL-FR-01.

**Luồng chính**

1. Chọn đơn và số lượng được lập hóa đơn.
2. Lấy thông tin bên mua/bán và điều kiện thanh toán.
3. Kiểm tra dòng đã lập hóa đơn trước đó.
4. Tính tổng tiền, thuế và hạn thanh toán.
5. Lưu hóa đơn nháp để duyệt.

**Hậu điều kiện:** Hóa đơn nháp liên kết đầy đủ nguồn phát sinh.

**Nhánh thay thế và ngoại lệ**

- Đơn đã lập đủ: không tạo thêm phần trùng.
- Thiếu thông tin bắt buộc: giữ nháp và chỉ rõ trường thiếu.

**Tiêu chí chấp nhận BIL-AC-01:** Hai người lập từ cùng nguồn không tạo phần số lượng bị lập hóa đơn trùng.

### BIL-MF-02 — Duyệt và phát hành hóa đơn

- **Tác nhân chính:** Người duyệt.
- **Kích hoạt:** Có yêu cầu phát hành.
- **Tiền điều kiện:** Hóa đơn nháp đầy đủ dữ liệu.
- **Yêu cầu liên quan:** BIL-FR-02.

**Luồng chính**

1. Mở hóa đơn cùng chứng từ đối chiếu.
2. Kiểm tra quyền duyệt và hạn mức.
3. Xác nhận thông tin tổng và thuế.
4. Cấp số hóa đơn theo quy tắc đã chốt.
5. Phát hành và chuyển yêu cầu hạch toán.

**Hậu điều kiện:** Hóa đơn phát hành được bảo vệ khỏi sửa trực tiếp.

**Nhánh thay thế và ngoại lệ**

- Dịch vụ hóa đơn ngoài lỗi: giữ trạng thái chưa xác nhận phát hành.
- Số hóa đơn bị tranh chấp: thử cấp lại an toàn.

**Tiêu chí chấp nhận BIL-AC-02:** Gửi lại yêu cầu phát hành chỉ trả một số hóa đơn hợp lệ.

### BIL-MF-03 — Nhập và đối chiếu hóa đơn nhà cung cấp

- **Tác nhân chính:** Nhân viên công nợ.
- **Kích hoạt:** Nhận hóa đơn nhà cung cấp.
- **Tiền điều kiện:** Có nhà cung cấp và chứng từ mua/nhận.
- **Yêu cầu liên quan:** BIL-FR-03.

**Luồng chính**

1. Nhập số hóa đơn, ngày và nhà cung cấp.
2. Đính kèm file và liên kết đơn mua.
3. So sánh giá, số lượng với đơn và phiếu nhận.
4. Trình duyệt chênh lệch vượt ngưỡng.
5. Xác nhận nghĩa vụ phải trả và gửi hạch toán.

**Hậu điều kiện:** Hóa đơn nhà cung cấp có kết quả đối chiếu.

**Nhánh thay thế và ngoại lệ**

- Trùng số với cùng nhà cung cấp: yêu cầu kiểm tra.
- Thiếu hàng nhận: treo phần chưa đủ điều kiện.

**Tiêu chí chấp nhận BIL-AC-03:** Chênh lệch vượt ngưỡng không tự động chuyển thành khoản phải trả đã duyệt.

### BIL-MF-04 — Ghi nhận và phân bổ thanh toán

- **Tác nhân chính:** Nhân viên hóa đơn.
- **Kích hoạt:** Nhận xác nhận thanh toán.
- **Tiền điều kiện:** Có hóa đơn phát hành và bằng chứng thu/chi.
- **Yêu cầu liên quan:** BIL-FR-04.

**Luồng chính**

1. Chọn chứng từ thanh toán.
2. Kiểm tra tham chiếu và số tiền chưa phân bổ.
3. Chọn hóa đơn và phần tiền phân bổ.
4. Xác nhận phân bổ theo quyền.
5. Cập nhật dư nợ và trạng thái hóa đơn.

**Hậu điều kiện:** Số đã thanh toán và số còn nợ đối chiếu được.

**Nhánh thay thế và ngoại lệ**

- Thông báo thanh toán lặp: không phân bổ lại.
- Tiền thừa: giữ số chưa phân bổ hoặc khoản trả trước.

**Tiêu chí chấp nhận BIL-AC-04:** Thanh toán một phần chỉ giảm đúng phần dư nợ tương ứng.

### BIL-MF-05 — Điều chỉnh hoặc hủy hóa đơn theo quy trình

- **Tác nhân chính:** Người lập, Người duyệt.
- **Kích hoạt:** Có sai sót hoặc yêu cầu hoàn/giảm.
- **Tiền điều kiện:** Hóa đơn gốc đã xác định và còn đủ quyền xử lý.
- **Yêu cầu liên quan:** BIL-FR-05.

**Luồng chính**

1. Chọn hóa đơn gốc và lý do.
2. Lập hồ sơ điều chỉnh cho dòng bị ảnh hưởng.
3. Kiểm tra thanh toán, giao hàng và bút toán liên quan.
4. Duyệt phương án điều chỉnh/hủy.
5. Ghi nhận chứng từ mới và đồng bộ công nợ.

**Hậu điều kiện:** Lịch sử hóa đơn gốc được giữ, số dư phản ánh điều chỉnh.

**Nhánh thay thế và ngoại lệ**

- Hồ sơ đang đối soát: giữ chờ xử lý.
- Nhà cung cấp tích hợp chưa xác nhận: không coi đã hủy.

**Tiêu chí chấp nhận BIL-AC-05:** Xem được chuỗi hóa đơn gốc–điều chỉnh và tổng ảnh hưởng công nợ.

## 7. Tích hợp liên phân hệ

| Phân hệ liên quan | Hợp đồng nghiệp vụ và trách nhiệm dữ liệu |
| --- | --- |
| Sales / Purchase / Subscriptions | Nhận dòng hàng và lịch nghĩa vụ, giữ tham chiếu hồ sơ nguồn. |
| Accounting | Gửi yêu cầu hạch toán, nhận mã kết quả hoặc lỗi cần xử lý. |
| Inventory | Đối chiếu giao/nhận khi chính sách yêu cầu hóa đơn theo số lượng thực tế. |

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

- Kiểm thử tiền lẻ, làm tròn và thanh toán nhiều lần.
- Kiểm thử callback đến muộn hoặc gửi lại sau điều chỉnh hóa đơn.

## 9. Giả định, giới hạn và điểm cần chốt

- Quy tắc đánh số, thuế và chính sách điều chỉnh phải được chốt theo doanh nghiệp.
- Hóa đơn điện tử có giá trị chuyên ngành phụ thuộc nhà cung cấp và thủ tục được xác nhận riêng.
- Các ngưỡng, biểu mẫu, chính sách và phân quyền chi tiết cần chủ nghiệp vụ phê duyệt trước khi triển khai hoặc nghiệm thu.
- Các yêu cầu cần đối chiếu quy định chuyên ngành hoặc nhà cung cấp phải được xác nhận riêng; tài liệu này không xác nhận tuân thủ pháp lý hay chứng nhận tích hợp.

## 10. Điều kiện hoàn thành bộ yêu cầu

- Chủ nghiệp vụ duyệt 7 main flow (5 nghiệp vụ và 2 AI), các nhánh lỗi và các mã BIL-AC tương ứng.
- Thiết kế màn hình, API và dữ liệu phải truy vết về mã FR/MF; các trường hợp chưa hỗ trợ được ghi nhận rõ.
- Nghiệm thu phải có dữ liệu mẫu, kết quả mong đợi, bằng chứng phân quyền, chống trùng và xử lý lỗi; mô tả yêu cầu không thay thế bằng chứng kiểm thử.

<!-- ERP_AI_AUDIT_V2 -->

## 11. Phần mềm tham khảo, phạm vi và hiện trạng

**Phạm vi phải triển khai:** 5 luồng nghiệp vụ gốc với hợp đồng RQ-CORE ở mục 12 và đúng 2 chức năng AI tự build model ở mục 13; phải chạy end-to-end trên dữ liệu/nguồn có quyền, không chỉ CRUD. Các policy chưa chốt không được tự đặt để lấp chỗ trống.

**Hiện trạng 15/12/2026:** đã có [tính năng mẫu có chú thích](Examples/README.md), [workflow](Examples/Workflow.php), bản nháp có revision/ACL/audit và kiểm tra qua queue tại `/modules/invoicing/examples`. Đây là vùng đào tạo `training_*`, chưa phải triển khai đủ 5 luồng nghiệp vụ thật hoặc hai model tự huấn luyện. Tài liệu yêu cầu không phải biên bản nghiệm thu.

| Yêu cầu / luồng nền | Phần mềm và dẫn chứng cụ thể | Cách sử dụng và giới hạn |
| --- | --- | --- |
| BIL-FR-01 / BIL-MF-01 | [Odoo 18: Invoicing policies](https://www.odoo.com/documentation/18.0/applications/sales/sales/invoicing/invoicing_policy.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-01 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| BIL-FR-02 / BIL-MF-02 | [Odoo 18: Customer invoices](https://www.odoo.com/documentation/18.0/applications/finance/accounting/customer_invoices.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-02 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| BIL-FR-03 / BIL-MF-03 | [Odoo 18: Document digitization](https://www.odoo.com/documentation/18.0/applications/finance/accounting/vendor_bills/invoice_digitization.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-03 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| BIL-FR-04 / BIL-MF-04 | [Odoo 18: Payments](https://www.odoo.com/documentation/18.0/applications/finance/accounting/payments.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-04 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| BIL-FR-05 / BIL-MF-05 | [Odoo 18: Credit notes and refunds](https://www.odoo.com/documentation/18.0/applications/finance/accounting/customer_invoices/credit_notes.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-05 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |

**Các điểm phải có xác nhận G0:** Thuế, cách làm tròn, policy ordered/delivered, điều kiện phát hành/điều chỉnh, tích hợp hóa đơn điện tử và định nghĩa các bucket chậm trả. Không tuyên bố tuân thủ pháp luật từ một trang tính năng.

Nguồn/cảnh báo vòng đời được quản lý tại [REFERENCE_SOURCES.md](../../REFERENCE_SOURCES.md). Các nguồn chỉ là mục lục không được dùng làm bằng chứng cho approval, công thức hoặc chính sách chi tiết. Với phần chuyển thể từ phần mềm khác, chỉ kế thừa hành vi đã nêu, không tuyên bố target giống toàn bộ sản phẩm.

## 12. RQ nghiệp vụ làm rõ độ sâu triển khai

Mỗi dòng là hợp đồng bổ sung bắt buộc cho MF tương ứng. Dữ liệu/khóa/version phải có trong thiết kế; mẫu số dưới đây là dữ liệu kiểm tra, không phải định mức doanh nghiệp. Áp dụng transaction, idempotency, ACL và audit theo hướng dẫn custom.

| Mã RQ / main flow | Input và đối tượng cần thiết kế | Ràng buộc và logic phải hiện thực | Tình huống nghiệm thu bổ sung |
| --- | --- | --- | --- |
| BIL-RQ-CORE-01 / BIL-MF-01 | Source order/receipt, dòng hàng, phần đã lập hóa đơn, currency. | Chỉ lập phần đủ điều kiện theo policy ordered/delivered; chốt giá/thuế trên phiên bản. | Giao 6/10 chỉ lập 6 nếu dùng delivered policy; gửi lại lệnh không tạo hóa đơn trùng. |
| BIL-RQ-CORE-02 / BIL-MF-02 | Invoice version, tổng trước/sau thuế, người duyệt và số hóa đơn. | Validate tổng và quyền; phát hành đúng một lần, không tự nhận là hóa đơn điện tử hợp pháp. | Hai lần phát hành cùng version cho một số; lỗi nhà cung cấp tích hợp phải giữ trạng thái chờ đối soát. |
| BIL-RQ-CORE-03 / BIL-MF-03 | Tệp nguồn, vendor, PO/receipt, header và dòng trích xuất. | Giữ tệp và confidence; 3-way matching/sai lệch phải hiển thị trước xác nhận. | Dòng OCR sai 1 đơn vị làm lệch tổng phải bị giữ nháp; cùng vendor+invoice number cần kiểm tra trùng. |
| BIL-RQ-CORE-04 / BIL-MF-04 | Payment ID, invoice IDs, currency, số tiền phân bổ. | Cho partial và multi-invoice; chống trùng callback, không dùng float. | Thu 150 cho hai hóa đơn 100+100: còn mở tổng 50; callback ba lần không thu thành 450. |
| BIL-RQ-CORE-05 / BIL-MF-05 | Invoice gốc, phần cần giảm, lý do, credit note và trạng thái thanh toán. | Không sửa trực tiếp số đã phát hành; tổng giảm không vượt căn cứ hợp lệ. | Hoàn một phần đã thanh toán phải truy được invoice/credit note/payment và không hoàn hai lần. |

Không đạt nếu chỉ có tạo/sửa/xóa bảng: phải trình diễn từng điều kiện trên, cập nhật trạng thái và tích hợp với hồ sơ nguồn thực; chỗ tích hợp chưa có phải ghi pending và không tự đánh dấu thành công bằng mock. Mock chỉ dùng ở kiểm thử hợp đồng, không dùng để tuyên bố end-to-end hoàn tất.

## 13. Hai chức năng AI bắt buộc do sinh viên tự build model

Áp dụng toàn bộ [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md): tự huấn luyện/fine-tune tham số, có checkpoint, hai baseline, hai ablation, data split chống leakage, metric/slices/CI, 30 ca tích hợp cho mỗi chức năng và vận hành nội bộ. Các ngưỡng là yêu cầu đề bài chưa có kết quả đo; chỉ được điều chỉnh qua G0 trước train.

### 13.1. BIL-AI-01 — Trích xuất hóa đơn nhiều mẫu và nhiều dòng

- **Yêu cầu chức năng:** BIL-FR-06; main flow BIL-MF-06; nghiệm thu BIL-AC-06.
- **Phần mềm và dẫn chứng:** [D365-INVOICE: Microsoft Dynamics 365 Finance — Invoice capture solution](https://learn.microsoft.com/en-us/dynamics365/finance/accounts-payable/invoice-capture-overview); [D365-INVOICE-FAQ: Microsoft Dynamics 365 Finance — Invoice capture FAQ](https://learn.microsoft.com/en-us/dynamics365/finance/accounts-payable/invoice-capture-faq).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| BIL-AI-01-RQ-01 — Dữ liệu và nhãn | **Input:** PDF/ảnh hóa đơn, OCR nội bộ với tọa độ token, schema hóa đơn và danh mục đơn vị tính đã phê duyệt. **Target/ground truth:** Header và từng ô bảng do người gán: số hóa đơn, bên bán, ngày, thuế, tổng, mô tả/số lượng/đơn giá từng dòng. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| BIL-AI-01-RQ-02 — Model phải tự học | Fine-tune mô hình token/layout hoặc encoder-decoder; học nhận dạng thực thể và quan hệ dòng bảng, không dùng regex là thành phần học duy nhất. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| BIL-AI-01-RQ-03 — Quy mô và split | Sàn: 500 tài liệu/record, 20 biến thể; 100 đối tượng test, gồm 5 biến thể chưa thấy. Group theo tài liệu gốc/hồ sơ; holdout layout/schema/nguồn chưa thấy, chia trước augment/OCR biến thể; ground truth có span và absent. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| BIL-AI-01-RQ-04 — Output và giải thích | JSON header/lines, confidence từng trường, page/bbox và cảnh báo kiểm tra tổng. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| BIL-AI-01-RQ-05 — Độ khó bắt buộc | Scan xoay; bảng qua trang; hai cột; dấu thập phân; giảm giá; thiếu mã hàng; nhà cung cấp chưa thấy. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| BIL-AI-01-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: OCR + regex/template và model nền chưa fine-tune. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| BIL-AI-01-RQ-07 — Chất lượng định lượng | Nhóm metric **Extraction**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| BIL-AI-01-RQ-08 — Gắn vào nghiệp vụ | BIL-MF-03: điền nháp, đánh dấu trường chưa chắc; không phát hành khi chưa đối chiếu tổng và người dùng xác nhận. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| BIL-AI-01-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| BIL-AI-01-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ BIL-FR-06 → BIL-MF-06 → BIL-AC-06 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### BIL-MF-06 — Trích xuất hóa đơn nhiều mẫu và nhiều dòng

- **Tác nhân chính:** Kế toán hóa đơn/công nợ và người duyệt hóa đơn; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại BIL-MF-03; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** BIL-FR-06, toàn bộ BIL-AI-01-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của PDF/ảnh hóa đơn, OCR nội bộ với tọa độ token, schema hóa đơn và danh mục đơn vị tính đã phê duyệt.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Header và từng ô bảng do người gán: số hóa đơn, bên bán, ngày, thuế, tổng, mô tả/số lượng/đơn giá từng dòng.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Fine-tune mô hình token/layout hoặc encoder-decoder; học nhận dạng thực thể và quan hệ dòng bảng, không dùng regex là thành phần học duy nhất.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm JSON header/lines, confidence từng trường, page/bbox và cảnh báo kiểm tra tổng; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: BIL-MF-03: điền nháp, đánh dấu trường chưa chắc; không phát hành khi chưa đối chiếu tổng và người dùng xác nhận.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Scan xoay; bảng qua trang; hai cột; dấu thập phân; giảm giá; thiếu mã hàng; nhà cung cấp chưa thấy; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận BIL-AC-06:** đáp ứng mười RQ của BIL-AI-01, ngưỡng nhóm Extraction đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.

### 13.2. BIL-AI-02 — Dự đoán chậm thanh toán theo hóa đơn

- **Yêu cầu chức năng:** BIL-FR-07; main flow BIL-MF-07; nghiệm thu BIL-AC-07.
- **Phần mềm và dẫn chứng:** [D365-PAY: Microsoft Dynamics 365 Finance — Customer payment predictions](https://learn.microsoft.com/en-us/dynamics365/finance/finance-insights/payment-insights-overview).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| BIL-AI-02-RQ-01 — Dữ liệu và nhãn | **Input:** Hóa đơn tại lúc phát hành, ngày đến hạn, lịch sử thanh toán đã quan sát và tranh chấp đã ghi nhận trước mốc dự đoán. **Target/ground truth:** Đúng hạn / trễ / rất trễ theo cửa sổ được chốt trước; hóa đơn chưa đủ thời gian quan sát bị censor/exclude. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| BIL-AI-02-RQ-02 — Model phải tự học | Huấn luyện classifier có calibration và cost-sensitive loss; cấm đưa số ngày trễ thực tế vào feature. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| BIL-AI-02-RQ-03 — Quy mô và split | Sàn: 2.000 đối tượng độc lập; phân bố lớp và positive/test tối thiểu theo DATA-04. Group theo đối tượng nguồn; task có kết quả tương lai phải split theo thời gian và đủ horizon, loại/censor mẫu chưa đủ quan sát; report rare/unknown/cold-start slices. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| BIL-AI-02-RQ-04 — Output và giải thích | Ba xác suất có tổng 1, nhóm rủi ro, yếu tố ảnh hưởng và model_version. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| BIL-AI-02-RQ-05 — Độ khó bắt buộc | Khách mới; trả một phần; mất cân bằng lớp; hóa đơn chưa đáo hạn; thay chính sách hạn thanh toán. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| BIL-AI-02-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Majority và logistic regression dùng lịch sử quá hạn. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| BIL-AI-02-RQ-07 — Chất lượng định lượng | Nhóm metric **Classification**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| BIL-AI-02-RQ-08 — Gắn vào nghiệp vụ | BIL-MF-04: xếp ưu tiên theo dõi công nợ, không khóa khách hoặc tự gửi nhắc nợ. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| BIL-AI-02-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| BIL-AI-02-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ BIL-FR-07 → BIL-MF-07 → BIL-AC-07 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### BIL-MF-07 — Dự đoán chậm thanh toán theo hóa đơn

- **Tác nhân chính:** Kế toán hóa đơn/công nợ và người duyệt hóa đơn; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại BIL-MF-04; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** BIL-FR-07, toàn bộ BIL-AI-02-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Hóa đơn tại lúc phát hành, ngày đến hạn, lịch sử thanh toán đã quan sát và tranh chấp đã ghi nhận trước mốc dự đoán.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Đúng hạn / trễ / rất trễ theo cửa sổ được chốt trước; hóa đơn chưa đủ thời gian quan sát bị censor/exclude.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Huấn luyện classifier có calibration và cost-sensitive loss; cấm đưa số ngày trễ thực tế vào feature.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Ba xác suất có tổng 1, nhóm rủi ro, yếu tố ảnh hưởng và model_version; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: BIL-MF-04: xếp ưu tiên theo dõi công nợ, không khóa khách hoặc tự gửi nhắc nợ.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Khách mới; trả một phần; mất cân bằng lớp; hóa đơn chưa đáo hạn; thay chính sách hạn thanh toán; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận BIL-AC-07:** đáp ứng mười RQ của BIL-AI-02, ngưỡng nhóm Classification đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.
