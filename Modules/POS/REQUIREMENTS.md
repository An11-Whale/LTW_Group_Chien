# Bộ yêu cầu phân hệ Điểm bán hàng (POS)

> **BẮT BUỘC ĐỌC TRƯỚC KHI LÀM:** [Hướng dẫn kỹ thuật custom ERP.Core](../../CUSTOMIZATION_GUIDE.md). Phải khai báo thay đổi, nguồn nghiệp vụ và mã FR/MF/AC trước khi code. Thành viên commit trên fork; **chỉ Leader được ghi/tích hợp vào repo gốc**.

> **Bắt buộc bổ sung:** [Chuẩn AI tự build model](../../AI_REQUIREMENTS_STANDARD.md), [nguồn phần mềm](../../REFERENCE_SOURCES.md) và [hiện trạng triển khai](../../IMPLEMENTATION_AUDIT.md). CRUD hoặc hai nút gọi model tải sẵn không đạt nghiệm thu.

> **Đọc code mẫu trước khi sửa:** [Hướng dẫn thực hành 24 module](../../STUDENT_EXAMPLES.md) và [chú thích riêng của phân hệ](Examples/README.md).

- Phiên bản tài liệu: 2.0, rà soát ngày 15/12/2026 (bản đầu 14/12/2026).
- Trạng thái: Dự thảo yêu cầu nghiệp vụ; dùng để thống nhất phạm vi và thiết kế, không xác nhận tính năng đã triển khai.
- Mã yêu cầu: POS; nơi lưu: Modules/POS/REQUIREMENTS.md.

## 1. Mục tiêu và phạm vi

Hỗ trợ ca bán, thanh toán tại quầy, trả hàng và chốt tiền; đồng bộ đơn bán, kho và hóa đơn theo từng giao dịch.

Năm luồng ở mục 6 và hai luồng AI ở mục 13 là phạm vi chức năng bắt buộc; mục 12 làm rõ hợp đồng dữ liệu và độ khó của từng luồng gốc. Dữ liệu nghiệp vụ thuộc doanh nghiệp/đơn vị được cấp quyền; mã định danh phải truy vết được về hồ sơ nguồn.

## 2. Căn cứ và truy vết nguồn

- Đặc tả ERP.Core, mục 4: xác định phân hệ và phạm vi nghiệp vụ; mục 5–7: module, phân quyền, dữ liệu và triển khai.
- Phiếu Phieu_SP27SE047.docx, mục 3.2(c), 3.2(d), 3.2(f): tham khảo cách tách tác nhân, yêu cầu chức năng, phi chức năng, tính nhất quán và đầu ra.
- Phiếu đăng ký mô tả Cronks; không coi nghiệp vụ game/IoT hoặc stack trong phiếu là yêu cầu ERP. Phạm vi ERP được đối chiếu thêm phần mềm chính thức tại mục 11/13. Quy tắc doanh nghiệp chưa có căn cứ phải chốt ở G0, không được tự hiện thực như nghiệp vụ mặc định.
- Xem [nguồn, quy ước và mục lục chung](../../REQUIREMENTS.md).

## 3. Tác nhân và phân quyền

| Tác nhân | Quyền và phạm vi |
| --- | --- |
| Thu ngân | Bán hàng trong ca và điểm bán được giao. |
| Quản lý cửa hàng | Duyệt giảm giá, trả hàng và chốt chênh lệch. |
| Khách hàng | Chọn hàng, thanh toán và nhận chứng từ. |

Mọi thao tác được kiểm tra quyền tại máy chủ, kể cả mở trực tiếp đường dẫn, tải file, xuất báo cáo và tác vụ nền. Tắt phân hệ phải chặn truy cập mới; tác vụ đang xử lý phải có trạng thái truy vết.

## 4. Dữ liệu và vòng đời nghiệp vụ

| Hồ sơ/dữ liệu | Thông tin tối thiểu | Trạng thái hoặc vòng đời |
| --- | --- | --- |
| Ca bán | Điểm bán, thu ngân, tiền đầu ca, số dự kiến/thực đếm | Chưa mở → Đang mở → Chờ chốt → Đã chốt |
| Giao dịch quầy | Giỏ hàng, giá chụp, phương thức trả, mã ngoài | Đang lập → Chờ thanh toán → Thành công; Lỗi/Cần đối soát |
| Phiếu trả | Giao dịch gốc, dòng trả, phương án hoàn | Nháp → Duyệt → Hoàn tất |

Các nhánh hủy, từ chối hoặc điều chỉnh phải giữ lý do và liên kết bản gốc. Chuyển trạng thái đã xác nhận cần kiểm tra phiên bản hồ sơ để tránh ghi đè thay đổi đồng thời.

## 5. Yêu cầu chức năng và quy tắc

| Mã | Yêu cầu | Luồng truy vết |
| --- | --- | --- |
| POS-FR-01 | Hệ thống phải hỗ trợ mở ca và kiểm tra quầy. Ca mở ghi nhận người phụ trách và tiền đầu ca. | POS-MF-01 |
| POS-FR-02 | Hệ thống phải hỗ trợ lập giỏ hàng và áp dụng ưu đãi. Giỏ hàng lưu giá và ưu đãi được phép. | POS-MF-02 |
| POS-FR-03 | Hệ thống phải hỗ trợ thu tiền và hoàn tất bán hàng. Giao dịch thành công có dấu vết tiền, đơn và kho. | POS-MF-03 |
| POS-FR-04 | Hệ thống phải hỗ trợ trả hàng và hoàn tiền tại quầy. Trả hàng liên kết giao dịch gốc, không vượt phần đã bán. | POS-MF-04 |
| POS-FR-05 | Hệ thống phải hỗ trợ chốt ca và đối soát tiền. Ca đã chốt có báo cáo và người xác nhận. | POS-MF-05 |
| POS-FR-06 | Hệ thống phải hỗ trợ gợi ý bổ sung giỏ hàng tại quầy bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | POS-MF-06 |
| POS-FR-07 | Hệ thống phải hỗ trợ tóm tắt sản phẩm có ràng buộc số liệu tại quầy bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | POS-MF-07 |

1. Chỉ bán trong ca hợp lệ; giảm giá và hoàn tiền vượt quyền phải được duyệt.
2. Callback hoặc thao tác lặp không tạo hai đơn, hai lần thu hoặc hai lần giảm kho.
3. Chưa rõ kết quả thanh toán phải giữ trạng thái đối soát, không yêu cầu khách trả lại ngay một cách tự động.

## 6. Main flows

### POS-MF-01 — Mở ca và kiểm tra quầy

- **Tác nhân chính:** Thu ngân.
- **Kích hoạt:** Bắt đầu ca làm việc.
- **Tiền điều kiện:** Được phân công tại điểm bán.
- **Yêu cầu liên quan:** POS-FR-01.

**Luồng chính**

1. Chọn quầy và đăng nhập đúng quyền.
2. Kiểm tra ca đang mở tránh chồng ca.
3. Nhập tiền đầu ca và thông tin bàn giao.
4. Kiểm tra phương thức thanh toán, bảng giá và kết nối.
5. Xác nhận mở ca để bắt đầu bán.

**Hậu điều kiện:** Ca mở ghi nhận người phụ trách và tiền đầu ca.

**Nhánh thay thế và ngoại lệ**

- Quầy đã có ca: chuyển bàn giao theo quyền.
- Thiếu cấu hình thanh toán: cảnh báo trước khi bán.

**Tiêu chí chấp nhận POS-AC-01:** Một quầy không có hai ca hoạt động trái chính sách.

### POS-MF-02 — Lập giỏ hàng và áp dụng ưu đãi

- **Tác nhân chính:** Thu ngân.
- **Kích hoạt:** Khách đưa hàng tới quầy.
- **Tiền điều kiện:** Ca đang mở và danh mục có hiệu lực.
- **Yêu cầu liên quan:** POS-FR-02.

**Luồng chính**

1. Quét mã hoặc tìm sản phẩm.
2. Chọn số lượng và đơn vị bán.
3. Kiểm tra khả dụng và giá hiện hành.
4. Áp ưu đãi, xin duyệt phần vượt quyền.
5. Chốt tổng cần thu và xác nhận với khách.

**Hậu điều kiện:** Giỏ hàng lưu giá và ưu đãi được phép.

**Nhánh thay thế và ngoại lệ**

- Không đủ hàng: điều chỉnh số lượng.
- Mã hàng không xác định: không tự tạo sản phẩm mới.

**Tiêu chí chấp nhận POS-AC-02:** Giá tính trên máy chủ khớp điều kiện ưu đãi đã phê duyệt.

### POS-MF-03 — Thu tiền và hoàn tất bán hàng

- **Tác nhân chính:** Thu ngân, Khách hàng.
- **Kích hoạt:** Chọn thanh toán.
- **Tiền điều kiện:** Giỏ hợp lệ và khách đồng ý trả tiền.
- **Yêu cầu liên quan:** POS-FR-03.

**Luồng chính**

1. Chọn phương thức và số tiền trả.
2. Tạo yêu cầu thanh toán có tham chiếu duy nhất.
3. Nhận và kiểm tra kết quả xác nhận.
4. Hoàn tất đơn, xuất kho và yêu cầu hóa đơn.
5. Gửi hoặc in biên nhận theo quyền khách hàng.

**Hậu điều kiện:** Giao dịch thành công có dấu vết tiền, đơn và kho.

**Nhánh thay thế và ngoại lệ**

- Thanh toán hết thời gian: kiểm tra lại tham chiếu cũ.
- Tiền đã thu nhưng kho lỗi: giữ giao dịch cần đối soát.

**Tiêu chí chấp nhận POS-AC-03:** Nhấn thanh toán hoặc nhận callback lặp không thu và xuất kho hai lần.

### POS-MF-04 — Trả hàng và hoàn tiền tại quầy

- **Tác nhân chính:** Thu ngân, Quản lý.
- **Kích hoạt:** Khách yêu cầu trả hàng.
- **Tiền điều kiện:** Có giao dịch gốc và điều kiện trả.
- **Yêu cầu liên quan:** POS-FR-04.

**Luồng chính**

1. Tìm giao dịch và phần còn được trả.
2. Kiểm tra hàng, thời hạn và chứng từ.
3. Xin duyệt số tiền và phương án hoàn.
4. Xác nhận hàng nhập lại/cách ly với kho.
5. Ghi nhận hoàn tiền và chứng từ điều chỉnh.

**Hậu điều kiện:** Trả hàng liên kết giao dịch gốc, không vượt phần đã bán.

**Nhánh thay thế và ngoại lệ**

- Không có giao dịch gốc: chuyển duyệt ngoại lệ.
- Dịch vụ hoàn tiền chưa xác nhận: giữ chờ hoàn.

**Tiêu chí chấp nhận POS-AC-04:** Tổng lượng và tiền hoàn không vượt phần đủ điều kiện của giao dịch.

### POS-MF-05 — Chốt ca và đối soát tiền

- **Tác nhân chính:** Thu ngân, Quản lý.
- **Kích hoạt:** Thu ngân đề nghị đóng ca.
- **Tiền điều kiện:** Ca kết thúc và các giao dịch đã phân loại.
- **Yêu cầu liên quan:** POS-FR-05.

**Luồng chính**

1. Ngừng nhận giao dịch mới trong ca.
2. Tổng hợp thu/chi theo phương thức.
3. Thu ngân nhập số tiền thực đếm.
4. Quản lý kiểm tra và ghi lý do chênh lệch.
5. Chốt ca, lưu báo cáo và bàn giao kế toán.

**Hậu điều kiện:** Ca đã chốt có báo cáo và người xác nhận.

**Nhánh thay thế và ngoại lệ**

- Còn thanh toán chưa rõ kết quả: chặn chốt hoặc ghi ngoại lệ có duyệt.
- Lệch tiền vượt ngưỡng: yêu cầu xử lý.

**Tiêu chí chấp nhận POS-AC-05:** Không sửa trực tiếp giao dịch của ca đã chốt để che chênh lệch.

## 7. Tích hợp liên phân hệ

| Phân hệ liên quan | Hợp đồng nghiệp vụ và trách nhiệm dữ liệu |
| --- | --- |
| Inventory | Lấy khả dụng, xuất và nhập hàng trả. |
| Sales / Invoicing | Tạo đơn quầy và chứng từ theo kết quả xác nhận. |
| Accounting | Nhận kết quả thu và chốt tiền ca. |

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

- Kiểm tra mất mạng ngay sau khi khách đã trả tiền.
- Đối soát báo cáo ca với thu thực tế, hoàn tiền và biến động kho.

## 9. Giả định, giới hạn và điểm cần chốt

- Bán hàng offline đầy đủ và đồng bộ xung đột chưa thuộc phạm vi mặc định.
- Thiết bị in/quét và cổng thanh toán phải chốt danh sách hỗ trợ.
- Các ngưỡng, biểu mẫu, chính sách và phân quyền chi tiết cần chủ nghiệp vụ phê duyệt trước khi triển khai hoặc nghiệm thu.
- Các yêu cầu cần đối chiếu quy định chuyên ngành hoặc nhà cung cấp phải được xác nhận riêng; tài liệu này không xác nhận tuân thủ pháp lý hay chứng nhận tích hợp.

## 10. Điều kiện hoàn thành bộ yêu cầu

- Chủ nghiệp vụ duyệt 7 main flow (5 nghiệp vụ và 2 AI), các nhánh lỗi và các mã POS-AC tương ứng.
- Thiết kế màn hình, API và dữ liệu phải truy vết về mã FR/MF; các trường hợp chưa hỗ trợ được ghi nhận rõ.
- Nghiệm thu phải có dữ liệu mẫu, kết quả mong đợi, bằng chứng phân quyền, chống trùng và xử lý lỗi; mô tả yêu cầu không thay thế bằng chứng kiểm thử.

<!-- ERP_AI_AUDIT_V2 -->

## 11. Phần mềm tham khảo, phạm vi và hiện trạng

**Phạm vi phải triển khai:** 5 luồng nghiệp vụ gốc với hợp đồng RQ-CORE ở mục 12 và đúng 2 chức năng AI tự build model ở mục 13; phải chạy end-to-end trên dữ liệu/nguồn có quyền, không chỉ CRUD. Các policy chưa chốt không được tự đặt để lấp chỗ trống.

**Hiện trạng 15/12/2026:** đã có [tính năng mẫu có chú thích](Examples/README.md), [workflow](Examples/Workflow.php), bản nháp có revision/ACL/audit và kiểm tra qua queue tại `/modules/pos/examples`. Đây là vùng đào tạo `training_*`, chưa phải triển khai đủ 5 luồng nghiệp vụ thật hoặc hai model tự huấn luyện. Tài liệu yêu cầu không phải biên bản nghiệm thu.

| Yêu cầu / luồng nền | Phần mềm và dẫn chứng cụ thể | Cách sử dụng và giới hạn |
| --- | --- | --- |
| POS-FR-01 / POS-MF-01 | [Odoo 18: Point of Sale](https://www.odoo.com/documentation/18.0/applications/sales/point_of_sale.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-01 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| POS-FR-02 / POS-MF-02 | [Odoo 18: Discounts](https://www.odoo.com/documentation/18.0/applications/sales/point_of_sale/pricing/discounts.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-02 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| POS-FR-03 / POS-MF-03 | [Odoo 18: Point of Sale](https://www.odoo.com/documentation/18.0/applications/sales/point_of_sale.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-03 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| POS-FR-04 / POS-MF-04 | [Odoo 18: Point of Sale](https://www.odoo.com/documentation/18.0/applications/sales/point_of_sale.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-04 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| POS-FR-05 / POS-MF-05 | [Odoo 18: Point of Sale](https://www.odoo.com/documentation/18.0/applications/sales/point_of_sale.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-05 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |

**Các điểm phải có xác nhận G0:** Phân quyền mở/chốt ca, duyệt chênh lệch/hoàn tiền, khuyến mại và offline policy. Mục tiêu latency và khả năng offline phải có kịch bản/phần cứng đã chốt.

Nguồn/cảnh báo vòng đời được quản lý tại [REFERENCE_SOURCES.md](../../REFERENCE_SOURCES.md). Các nguồn chỉ là mục lục không được dùng làm bằng chứng cho approval, công thức hoặc chính sách chi tiết. Với phần chuyển thể từ phần mềm khác, chỉ kế thừa hành vi đã nêu, không tuyên bố target giống toàn bộ sản phẩm.

## 12. RQ nghiệp vụ làm rõ độ sâu triển khai

Mỗi dòng là hợp đồng bổ sung bắt buộc cho MF tương ứng. Dữ liệu/khóa/version phải có trong thiết kế; mẫu số dưới đây là dữ liệu kiểm tra, không phải định mức doanh nghiệp. Áp dụng transaction, idempotency, ACL và audit theo hướng dẫn custom.

| Mã RQ / main flow | Input và đối tượng cần thiết kế | Ràng buộc và logic phải hiện thực | Tình huống nghiệm thu bổ sung |
| --- | --- | --- | --- |
| POS-RQ-CORE-01 / POS-MF-01 | Terminal, cashier, opening balance và session ID. | Một session hoạt động theo policy quầy; bàn giao và quyền chốt cần chốt. | Hai lần mở ca cùng terminal phát hiện xung đột; tài khoản không quyền không mở két. |
| POS-RQ-CORE-02 / POS-MF-02 | Cart version, scanned lines, price/promotion snapshot và quantity. | Tổng giá do service tính; kiểm tra ưu đãi hợp lệ, không tin tổng client/AI. | Quét thêm hàng sau khi tính giảm phải tính lại đúng version; gợi ý AI trùng SKU không tự thêm. |
| POS-RQ-CORE-03 / POS-MF-03 | Order ID, phương thức, số tiền và payment status reference. | Payment state machine và idempotency; timeout không đồng nghĩa thất bại. | Thanh toán thành công nhưng response mất: kiểm tra giao dịch gốc trước retry, không thu hai lần. |
| POS-RQ-CORE-04 / POS-MF-04 | Sale line gốc, quantity đã trả, lý do và phương thức hoàn. | Không hoàn quá lượng/tiền đủ điều kiện; policy phê duyệt có căn cứ. | Hàng mua 3 đã trả 1 chỉ còn tối đa 2; hai refund đồng thời không vượt giới hạn. |
| POS-RQ-CORE-05 / POS-MF-05 | Cash counted, expected cash, các payment/return và chênh lệch. | Khóa snapshot ca sau chốt, phân loại tiền mặt và điện tử; giữ reason. | Chốt lệch 50 phải lưu người duyệt/lý do theo policy; không sửa giao dịch cũ để làm khớp. |

Không đạt nếu chỉ có tạo/sửa/xóa bảng: phải trình diễn từng điều kiện trên, cập nhật trạng thái và tích hợp với hồ sơ nguồn thực; chỗ tích hợp chưa có phải ghi pending và không tự đánh dấu thành công bằng mock. Mock chỉ dùng ở kiểm thử hợp đồng, không dùng để tuyên bố end-to-end hoàn tất.

## 13. Hai chức năng AI bắt buộc do sinh viên tự build model

Áp dụng toàn bộ [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md): tự huấn luyện/fine-tune tham số, có checkpoint, hai baseline, hai ablation, data split chống leakage, metric/slices/CI, 30 ca tích hợp cho mỗi chức năng và vận hành nội bộ. Các ngưỡng là yêu cầu đề bài chưa có kết quả đo; chỉ được điều chỉnh qua G0 trước train.

### 13.1. POS-AI-01 — Gợi ý bổ sung giỏ hàng tại quầy

- **Yêu cầu chức năng:** POS-FR-06; main flow POS-MF-06; nghiệm thu POS-AC-06.
- **Phần mềm và dẫn chứng:** [D365-POS: Microsoft Dynamics 365 Commerce — Add product recommendations on POS](https://learn.microsoft.com/en-us/dynamics365/commerce/product).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| POS-AI-01-RQ-01 — Dữ liệu và nhãn | **Input:** Giỏ hiện tại theo thứ tự quét, lịch sử giỏ đã thanh toán, danh mục/chi nhánh; không cần danh tính khách. **Target/ground truth:** Sản phẩm tiếp theo hoặc sản phẩm được mua kèm trong giỏ đã hoàn tất, bỏ giỏ hủy khỏi positive. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| POS-AI-01-RQ-02 — Model phải tự học | Huấn luyện sequence/basket recommendation với negative sampling; giữ candidate filter tồn/giá ở ngoài model. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| POS-AI-01-RQ-03 — Quy mô và split | Sàn: 500 contexts, 2.000 candidates, 5.000 cặp có nhãn, 100 contexts test và ≥30% hard negatives. Group split theo nguồn query/context và thực thể; recommendation dùng chronological holdout theo user/session; không để cùng giao dịch/tài liệu/paraphrase xuất hiện ở hai tập. Đánh giá thêm cold-start/no-match; công bố candidate pool. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| POS-AI-01-RQ-04 — Output và giải thích | Top-5 item bổ sung, lý do tương quan giỏ và thời điểm dữ liệu giá. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| POS-AI-01-RQ-05 — Độ khó bắt buộc | Khách vãng lai; hàng hoàn; sản phẩm thay thế; trùng SKU; mất kết nối model. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| POS-AI-01-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Frequently bought together từ co-occurrence và popularity. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| POS-AI-01-RQ-07 — Chất lượng định lượng | Nhóm metric **Ranking / semantic search**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| POS-AI-01-RQ-08 — Gắn vào nghiệp vụ | POS-MF-02: thu ngân chọn thêm; timeout chỉ ẩn gợi ý, luồng thanh toán vẫn hoạt động. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| POS-AI-01-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| POS-AI-01-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ POS-FR-06 → POS-MF-06 → POS-AC-06 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### POS-MF-06 — Gợi ý bổ sung giỏ hàng tại quầy

- **Tác nhân chính:** Thu ngân và quản lý ca có quyền trên quầy; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại POS-MF-02; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** POS-FR-06, toàn bộ POS-AI-01-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Giỏ hiện tại theo thứ tự quét, lịch sử giỏ đã thanh toán, danh mục/chi nhánh.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Sản phẩm tiếp theo hoặc sản phẩm được mua kèm trong giỏ đã hoàn tất, bỏ giỏ hủy khỏi positive.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Huấn luyện sequence/basket recommendation với negative sampling; giữ candidate filter tồn/giá ở ngoài model.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Top-5 item bổ sung, lý do tương quan giỏ và thời điểm dữ liệu giá; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: POS-MF-02: thu ngân chọn thêm; timeout chỉ ẩn gợi ý, luồng thanh toán vẫn hoạt động.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Khách vãng lai; hàng hoàn; sản phẩm thay thế; trùng SKU; mất kết nối model; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận POS-AC-06:** đáp ứng mười RQ của POS-AI-01, ngưỡng nhóm Ranking / semantic search đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.

### 13.2. POS-AI-02 — Tóm tắt sản phẩm có ràng buộc số liệu tại quầy

- **Yêu cầu chức năng:** POS-FR-07; main flow POS-MF-07; nghiệm thu POS-AC-07.
- **Phần mềm và dẫn chứng:** [D365-POS-TEXT: Microsoft Dynamics 365 Commerce — Product insights by Copilot](https://learn.microsoft.com/en-us/dynamics365/commerce/copilot-product-insights).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| POS-AI-02-RQ-01 — Dữ liệu và nhãn | **Input:** Thông số SKU được duyệt, nguồn giá/khuyến mại/khả dụng có timestamp; câu hỏi tư vấn. **Target/ground truth:** Cặp ngữ cảnh–tóm tắt được người quản lý sản phẩm kiểm tra, kèm span bằng chứng cho từng claim. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| POS-AI-02-RQ-02 — Model phải tự học | Fine-tune model sinh bằng adapter/LoRA; decoding theo schema rồi validator số liệu và source grounding. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| POS-AI-02-RQ-03 — Quy mô và split | Sàn: 500 cặp có nguồn được review; 100 input test, ≥20% ca thiếu/mâu thuẫn nguồn. Group theo tài liệu/case/thread/record gốc và biến thể; giữ test riêng có human rubric, source spans và input no-answer; không dùng model ngoài làm judge. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| POS-AI-02-RQ-04 — Output và giải thích | Highlights, điều kiện áp dụng, nguồn từng claim; không tự sinh giá hoặc tồn. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| POS-AI-02-RQ-05 — Độ khó bắt buộc | Hai biến thể gần tên; khuyến mại hết hạn; dữ liệu xung đột; hàng hết; câu hỏi ngoài catalog. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| POS-AI-02-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Template theo thuộc tính và cùng model nền chưa fine-tune. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| POS-AI-02-RQ-07 — Chất lượng định lượng | Nhóm metric **Grounded generation**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| POS-AI-02-RQ-08 — Gắn vào nghiệp vụ | POS-MF-02: bảng tư vấn cho thu ngân, giá cuối cùng luôn từ nghiệp vụ POS. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| POS-AI-02-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| POS-AI-02-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ POS-FR-07 → POS-MF-07 → POS-AC-07 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### POS-MF-07 — Tóm tắt sản phẩm có ràng buộc số liệu tại quầy

- **Tác nhân chính:** Thu ngân và quản lý ca có quyền trên quầy; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại POS-MF-02; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** POS-FR-07, toàn bộ POS-AI-02-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Thông số SKU được duyệt, nguồn giá/khuyến mại/khả dụng có timestamp.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Cặp ngữ cảnh–tóm tắt được người quản lý sản phẩm kiểm tra, kèm span bằng chứng cho từng claim.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Fine-tune model sinh bằng adapter/LoRA; decoding theo schema rồi validator số liệu và source grounding.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Highlights, điều kiện áp dụng, nguồn từng claim; không tự sinh giá hoặc tồn; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: POS-MF-02: bảng tư vấn cho thu ngân, giá cuối cùng luôn từ nghiệp vụ POS.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Hai biến thể gần tên; khuyến mại hết hạn; dữ liệu xung đột; hàng hết; câu hỏi ngoài catalog; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận POS-AC-07:** đáp ứng mười RQ của POS-AI-02, ngưỡng nhóm Grounded generation đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.
