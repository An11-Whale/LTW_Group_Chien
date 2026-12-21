# Bộ yêu cầu phân hệ Tồn kho (Inventory)

> **BẮT BUỘC ĐỌC TRƯỚC KHI LÀM:** [Hướng dẫn kỹ thuật custom ERP.Core](../../CUSTOMIZATION_GUIDE.md). Phải khai báo thay đổi, nguồn nghiệp vụ và mã FR/MF/AC trước khi code. Thành viên commit trên fork; **chỉ Leader được ghi/tích hợp vào repo gốc**.

> **Bắt buộc bổ sung:** [Chuẩn AI tự build model](../../AI_REQUIREMENTS_STANDARD.md), [nguồn phần mềm](../../REFERENCE_SOURCES.md) và [hiện trạng triển khai](../../IMPLEMENTATION_AUDIT.md). CRUD hoặc hai nút gọi model tải sẵn không đạt nghiệm thu.

> **Đọc code mẫu trước khi sửa:** [Hướng dẫn thực hành 24 module](../../STUDENT_EXAMPLES.md) và [chú thích riêng của phân hệ](Examples/README.md).

- Phiên bản tài liệu: 2.0, rà soát ngày 15/12/2026 (bản đầu 14/12/2026).
- Trạng thái: Dự thảo yêu cầu nghiệp vụ; dùng để thống nhất phạm vi và thiết kế, không xác nhận tính năng đã triển khai.
- Mã yêu cầu: WHS; nơi lưu: Modules/Inventory/REQUIREMENTS.md.

## 1. Mục tiêu và phạm vi

Là nguồn dữ liệu gốc cho tồn thực tế, tồn đặt giữ, nhập/xuất/chuyển kho và truy vết lô/serial.

Năm luồng ở mục 6 và hai luồng AI ở mục 13 là phạm vi chức năng bắt buộc; mục 12 làm rõ hợp đồng dữ liệu và độ khó của từng luồng gốc. Dữ liệu nghiệp vụ thuộc doanh nghiệp/đơn vị được cấp quyền; mã định danh phải truy vết được về hồ sơ nguồn.

## 2. Căn cứ và truy vết nguồn

- Đặc tả ERP.Core, mục 4: xác định phân hệ và phạm vi nghiệp vụ; mục 5–7: module, phân quyền, dữ liệu và triển khai.
- Phiếu Phieu_SP27SE047.docx, mục 3.2(c), 3.2(d), 3.2(f): tham khảo cách tách tác nhân, yêu cầu chức năng, phi chức năng, tính nhất quán và đầu ra.
- Phiếu đăng ký mô tả Cronks; không coi nghiệp vụ game/IoT hoặc stack trong phiếu là yêu cầu ERP. Phạm vi ERP được đối chiếu thêm phần mềm chính thức tại mục 11/13. Quy tắc doanh nghiệp chưa có căn cứ phải chốt ở G0, không được tự hiện thực như nghiệp vụ mặc định.
- Xem [nguồn, quy ước và mục lục chung](../../REQUIREMENTS.md).

## 3. Tác nhân và phân quyền

| Tác nhân | Quyền và phạm vi |
| --- | --- |
| Thủ kho | Thực hiện phiếu kho tại kho được phân quyền. |
| Quản lý kho | Duyệt điều chỉnh và kiểm kê. |
| Nhân viên nghiệp vụ | Yêu cầu giữ/nhận/xuất theo hồ sơ nguồn. |

Mọi thao tác được kiểm tra quyền tại máy chủ, kể cả mở trực tiếp đường dẫn, tải file, xuất báo cáo và tác vụ nền. Tắt phân hệ phải chặn truy cập mới; tác vụ đang xử lý phải có trạng thái truy vết.

## 4. Dữ liệu và vòng đời nghiệp vụ

| Hồ sơ/dữ liệu | Thông tin tối thiểu | Trạng thái hoặc vòng đời |
| --- | --- | --- |
| Tồn kho | Hàng, kho/vị trí, đơn vị, số thực tế, giữ, khả dụng | Tăng/giảm từ giao dịch đã xác nhận |
| Phiếu kho | Loại phiếu, dòng hàng, lô/serial, nguồn, người thực hiện | Nháp → Chờ xử lý → Hoàn tất; Hủy trước hoàn tất |
| Đợt kiểm kê | Phạm vi, số sổ, số đếm, chênh lệch | Lập đợt → Đếm → Duyệt → Điều chỉnh |

Các nhánh hủy, từ chối hoặc điều chỉnh phải giữ lý do và liên kết bản gốc. Chuyển trạng thái đã xác nhận cần kiểm tra phiên bản hồ sơ để tránh ghi đè thay đổi đồng thời.

## 5. Yêu cầu chức năng và quy tắc

| Mã | Yêu cầu | Luồng truy vết |
| --- | --- | --- |
| WHS-FR-01 | Hệ thống phải hỗ trợ nhận hàng vào kho. Tồn tăng đúng lượng được chấp nhận. | WHS-MF-01 |
| WHS-FR-02 | Hệ thống phải hỗ trợ đặt giữ và xuất hàng theo yêu cầu. Xuất hàng có truy vết và số giữ còn lại chính xác. | WHS-MF-02 |
| WHS-FR-03 | Hệ thống phải hỗ trợ chuyển hàng giữa kho hoặc vị trí. Hàng chuyển được theo dõi ở nguồn, đang chuyển và đích. | WHS-MF-03 |
| WHS-FR-04 | Hệ thống phải hỗ trợ kiểm kê và duyệt điều chỉnh tồn. Tồn sau kiểm kê đối chiếu được với chênh lệch đã duyệt. | WHS-MF-04 |
| WHS-FR-05 | Hệ thống phải hỗ trợ truy vết lô và xử lý hàng trả. Lô và hàng trả có lịch sử, trạng thái sử dụng rõ ràng. | WHS-MF-05 |
| WHS-FR-06 | Hệ thống phải hỗ trợ dự báo nhu cầu đa sku/kho có khoảng bất định bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | WHS-MF-06 |
| WHS-FR-07 | Hệ thống phải hỗ trợ phát hiện bất thường luân chuyển và điều chỉnh tồn bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | WHS-MF-07 |

1. Tồn khả dụng bằng tồn thực tế trừ đặt giữ và phần không được sử dụng; không cộng trùng hàng đang chuyển.
2. Mỗi biến động kho có chứng từ nguồn và mã chống trùng; không sửa số dư trực tiếp.
3. Theo dõi lô/serial và quy đổi đơn vị theo cấu hình; tồn âm chỉ được cho phép bằng chính sách đã duyệt.

## 6. Main flows

### WHS-MF-01 — Nhận hàng vào kho

- **Tác nhân chính:** Thủ kho.
- **Kích hoạt:** Hàng được giao tới kho.
- **Tiền điều kiện:** Có nguồn nhập được phép và vị trí nhận.
- **Yêu cầu liên quan:** WHS-FR-01.

**Luồng chính**

1. Mở đơn/phiếu nhập nguồn.
2. Đếm và kiểm tra hàng thực nhận.
3. Ghi lô, serial, hạn dùng và đơn vị nếu áp dụng.
4. Xử lý phần lệch hoặc hàng không đạt.
5. Xác nhận phiếu nhập và cập nhật tồn.

**Hậu điều kiện:** Tồn tăng đúng lượng được chấp nhận.

**Nhánh thay thế và ngoại lệ**

- Serial đã tồn tại: chặn nhập trùng.
- Nhận thừa ngoài dung sai: yêu cầu duyệt.

**Tiêu chí chấp nhận WHS-AC-01:** Gửi lại xác nhận nhập không làm tăng tồn lần hai.

### WHS-MF-02 — Đặt giữ và xuất hàng theo yêu cầu

- **Tác nhân chính:** Thủ kho, Nhân viên bán hàng.
- **Kích hoạt:** Đơn cần giữ hoặc giao hàng.
- **Tiền điều kiện:** Có yêu cầu xuất hợp lệ.
- **Yêu cầu liên quan:** WHS-FR-02.

**Luồng chính**

1. Kiểm tra hàng khả dụng theo kho.
2. Xác nhận lượng đặt giữ theo yêu cầu.
3. Chọn vị trí/lô phù hợp và chuẩn bị hàng.
4. Xác nhận lượng thực xuất.
5. Giảm tồn và giải phóng phần giữ tương ứng.

**Hậu điều kiện:** Xuất hàng có truy vết và số giữ còn lại chính xác.

**Nhánh thay thế và ngoại lệ**

- Thiếu hàng: trả phần có thể đáp ứng.
- Hai yêu cầu đồng thời: không giữ quá khả dụng.

**Tiêu chí chấp nhận WHS-AC-02:** Tổng giữ hợp lệ không vượt tồn được phép sử dụng.

### WHS-MF-03 — Chuyển hàng giữa kho hoặc vị trí

- **Tác nhân chính:** Thủ kho nguồn, Thủ kho đích.
- **Kích hoạt:** Phát sinh nhu cầu điều chuyển.
- **Tiền điều kiện:** Có quyền ở hai đầu theo quy trình.
- **Yêu cầu liên quan:** WHS-FR-03.

**Luồng chính**

1. Lập phiếu và chọn nguồn/đích.
2. Kiểm tra khả dụng và lô đi cùng.
3. Xác nhận xuất chuyển tại nguồn.
4. Kho đích kiểm nhận thực tế.
5. Xác nhận nhận hoặc ghi chênh lệch vận chuyển.

**Hậu điều kiện:** Hàng chuyển được theo dõi ở nguồn, đang chuyển và đích.

**Nhánh thay thế và ngoại lệ**

- Đích nhận thiếu: tạo việc đối soát.
- Hủy sau xuất: dùng phiếu hoàn chuyển.

**Tiêu chí chấp nhận WHS-AC-03:** Cùng một lượng hàng không đồng thời được tính khả dụng ở cả hai kho.

### WHS-MF-04 — Kiểm kê và duyệt điều chỉnh tồn

- **Tác nhân chính:** Thủ kho, Quản lý kho.
- **Kích hoạt:** Bắt đầu đợt kiểm kê.
- **Tiền điều kiện:** Đã chốt phạm vi và thời điểm kiểm kê.
- **Yêu cầu liên quan:** WHS-FR-04.

**Luồng chính**

1. Tạo đợt theo kho, hàng hoặc vị trí.
2. Chụp số sổ và quy tắc xử lý giao dịch đang chạy.
3. Ghi số đếm và đếm lại chênh lệch.
4. Quản lý duyệt lượng điều chỉnh và lý do.
5. Tạo giao dịch điều chỉnh có tham chiếu đợt.

**Hậu điều kiện:** Tồn sau kiểm kê đối chiếu được với chênh lệch đã duyệt.

**Nhánh thay thế và ngoại lệ**

- Giao dịch phát sinh trong khi đếm: đối soát trước duyệt.
- Chênh lệch lớn: yêu cầu đếm lại.

**Tiêu chí chấp nhận WHS-AC-04:** Không ai được thay trực tiếp số sổ thay cho phiếu điều chỉnh.

### WHS-MF-05 — Truy vết lô và xử lý hàng trả

- **Tác nhân chính:** Thủ kho, Quản lý kho.
- **Kích hoạt:** Có hàng trả hoặc yêu cầu truy vết.
- **Tiền điều kiện:** Xác định được lô/serial hoặc chứng từ giao nhận.
- **Yêu cầu liên quan:** WHS-FR-05.

**Luồng chính**

1. Tra cứu đường đi của lô/serial.
2. Liên kết chứng từ nhập, chuyển và xuất.
3. Ghi nhận hàng trả và nguyên nhân.
4. Phân loại tái nhập, cách ly hoặc loại bỏ.
5. Duyệt biến động và thông báo nghiệp vụ liên quan.

**Hậu điều kiện:** Lô và hàng trả có lịch sử, trạng thái sử dụng rõ ràng.

**Nhánh thay thế và ngoại lệ**

- Không xác minh được nguồn: giữ cách ly.
- Hàng đã hết hạn: không tự cộng tồn khả dụng.

**Tiêu chí chấp nhận WHS-AC-05:** Hàng cách ly không xuất cho đơn bán dù còn tồn thực tế.

## 7. Tích hợp liên phân hệ

| Phân hệ liên quan | Hợp đồng nghiệp vụ và trách nhiệm dữ liệu |
| --- | --- |
| Purchase | Nhận theo đơn mua và trả kết quả kiểm nhận. |
| Sales / POS / Ecommerce | Xác nhận đặt giữ, xuất, trả và khả dụng. |
| Manufacturing | Xuất nguyên liệu, nhập thành phẩm, truy vết lô. |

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

- Kiểm thử tranh chấp giữ/xuất và lỗi giữa hai đầu chuyển kho.
- Tái lập tồn từ giao dịch phải khớp số dư theo hàng, kho và lô.

## 9. Giả định, giới hạn và điểm cần chốt

- Danh mục kho, đơn vị, lô/serial và quy tắc tồn âm cần được cấu hình.
- Tối ưu kho tự động, thiết bị chuyên dụng và định giá kế toán chuyên sâu cần phạm vi riêng.
- Các ngưỡng, biểu mẫu, chính sách và phân quyền chi tiết cần chủ nghiệp vụ phê duyệt trước khi triển khai hoặc nghiệm thu.
- Các yêu cầu cần đối chiếu quy định chuyên ngành hoặc nhà cung cấp phải được xác nhận riêng; tài liệu này không xác nhận tuân thủ pháp lý hay chứng nhận tích hợp.

## 10. Điều kiện hoàn thành bộ yêu cầu

- Chủ nghiệp vụ duyệt 7 main flow (5 nghiệp vụ và 2 AI), các nhánh lỗi và các mã WHS-AC tương ứng.
- Thiết kế màn hình, API và dữ liệu phải truy vết về mã FR/MF; các trường hợp chưa hỗ trợ được ghi nhận rõ.
- Nghiệm thu phải có dữ liệu mẫu, kết quả mong đợi, bằng chứng phân quyền, chống trùng và xử lý lỗi; mô tả yêu cầu không thay thế bằng chứng kiểm thử.

<!-- ERP_AI_AUDIT_V2 -->

## 11. Phần mềm tham khảo, phạm vi và hiện trạng

**Phạm vi phải triển khai:** 5 luồng nghiệp vụ gốc với hợp đồng RQ-CORE ở mục 12 và đúng 2 chức năng AI tự build model ở mục 13; phải chạy end-to-end trên dữ liệu/nguồn có quyền, không chỉ CRUD. Các policy chưa chốt không được tự đặt để lấp chỗ trống.

**Hiện trạng 15/12/2026:** đã có [tính năng mẫu có chú thích](Examples/README.md), [workflow](Examples/Workflow.php), bản nháp có revision/ACL/audit và kiểm tra qua queue tại `/modules/inventory/examples`. Đây là vùng đào tạo `training_*`, chưa phải triển khai đủ 5 luồng nghiệp vụ thật hoặc hai model tự huấn luyện. Tài liệu yêu cầu không phải biên bản nghiệm thu.

| Yêu cầu / luồng nền | Phần mềm và dẫn chứng cụ thể | Cách sử dụng và giới hạn |
| --- | --- | --- |
| WHS-FR-01 / WHS-MF-01 | [Odoo 18: One-step receipt and delivery](https://www.odoo.com/documentation/18.0/applications/inventory_and_mrp/inventory/shipping_receiving/daily_operations/receipts_delivery_one_step.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-01 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| WHS-FR-02 / WHS-MF-02 | [Odoo 18: At confirmation reservation](https://www.odoo.com/documentation/18.0/applications/inventory_and_mrp/inventory/shipping_receiving/reservation_methods/at_confirmation.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-02 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| WHS-FR-03 / WHS-MF-03 | [Odoo 18: Process batch transfers](https://www.odoo.com/documentation/18.0/applications/inventory_and_mrp/barcode/operations/process_transfers.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-03 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| WHS-FR-04 / WHS-MF-04 | [Odoo 18: Inventory adjustments](https://www.odoo.com/documentation/18.0/applications/inventory_and_mrp/inventory/warehouses_storage/inventory_management/count_products.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-04 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| WHS-FR-05 / WHS-MF-05 | [Odoo 18: Product tracking](https://www.odoo.com/documentation/18.0/applications/inventory_and_mrp/inventory/product_management/product_tracking.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-05 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |

**Các điểm phải có xác nhận G0:** Quyền và tolerance kiểm kê, xử lý âm tồn, lot/serial, quy đổi UoM và retention truy vết. Cảnh báo anomaly không phải chứng cứ gian lận.

Nguồn/cảnh báo vòng đời được quản lý tại [REFERENCE_SOURCES.md](../../REFERENCE_SOURCES.md). Các nguồn chỉ là mục lục không được dùng làm bằng chứng cho approval, công thức hoặc chính sách chi tiết. Với phần chuyển thể từ phần mềm khác, chỉ kế thừa hành vi đã nêu, không tuyên bố target giống toàn bộ sản phẩm.

## 12. RQ nghiệp vụ làm rõ độ sâu triển khai

Mỗi dòng là hợp đồng bổ sung bắt buộc cho MF tương ứng. Dữ liệu/khóa/version phải có trong thiết kế; mẫu số dưới đây là dữ liệu kiểm tra, không phải định mức doanh nghiệp. Áp dụng transaction, idempotency, ACL và audit theo hướng dẫn custom.

| Mã RQ / main flow | Input và đối tượng cần thiết kế | Ràng buộc và logic phải hiện thực | Tình huống nghiệm thu bổ sung |
| --- | --- | --- | --- |
| WHS-RQ-CORE-01 / WHS-MF-01 | Source receipt, SKU, lot/serial, UoM, location và quantity. | Chống nhận trùng, serial duy nhất theo phạm vi đã chốt; cập nhật tồn trong transaction. | Hai lần xác nhận receipt cùng mã không tăng tồn hai lần; serial trùng bị chặn. |
| WHS-RQ-CORE-02 / WHS-MF-02 | Yêu cầu xuất, available/reserved, kho và version. | Đặt giữ và xuất là hai bước riêng; dùng khóa/atomic update để tránh oversell. | Hai đơn tranh 5 sản phẩm cuối chỉ đặt giữ tổng tối đa 5; xuất trùng không trừ thêm. |
| WHS-RQ-CORE-03 / WHS-MF-03 | Transfer source/destination, in-transit và lượng nhận thực. | Chuyển nội bộ không làm đổi tổng sở hữu; tách hai đầu và hàng đang đi. | Xuất đầu A thành công nhưng B chưa nhận phải hiện in-transit, không biến thành mất hàng. |
| WHS-RQ-CORE-04 / WHS-MF-04 | Count snapshot, counted qty, movements kể từ snapshot và reason. | So sánh với đúng mốc; duyệt điều chỉnh và audit, không sửa trực tiếp balance. | Có xuất hàng sau lúc bắt đầu đếm: phải xử lý chênh lệch theo cutoff, không tạo adjustment sai. |
| WHS-RQ-CORE-05 / WHS-MF-05 | Lot/serial, source moves, return reason và đơn gốc. | Truy vết đầu vào–đầu ra; phân loại hàng trả theo kiểm tra, không tự đưa vào available. | Từ serial đã bán truy ra receipt và return; trả hàng lỗi không tự tăng tồn bán được. |

Không đạt nếu chỉ có tạo/sửa/xóa bảng: phải trình diễn từng điều kiện trên, cập nhật trạng thái và tích hợp với hồ sơ nguồn thực; chỗ tích hợp chưa có phải ghi pending và không tự đánh dấu thành công bằng mock. Mock chỉ dùng ở kiểm thử hợp đồng, không dùng để tuyên bố end-to-end hoàn tất.

## 13. Hai chức năng AI bắt buộc do sinh viên tự build model

Áp dụng toàn bộ [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md): tự huấn luyện/fine-tune tham số, có checkpoint, hai baseline, hai ablation, data split chống leakage, metric/slices/CI, 30 ca tích hợp cho mỗi chức năng và vận hành nội bộ. Các ngưỡng là yêu cầu đề bài chưa có kết quả đo; chỉ được điều chỉnh qua G0 trước train.

### 13.1. WHS-AI-01 — Dự báo nhu cầu đa SKU/kho có khoảng bất định

- **Yêu cầu chức năng:** WHS-FR-06; main flow WHS-MF-06; nghiệm thu WHS-AC-06.
- **Phần mềm và dẫn chứng:** [D365-DEMAND: Microsoft Dynamics 365 Supply Chain Management — Demand forecasting algorithms](https://learn.microsoft.com/en-us/dynamics365/supply-chain/demand-planning/forecast-algorithm-types).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| WHS-AI-01-RQ-01 — Dữ liệu và nhãn | **Input:** Xuất bán/tiêu thụ theo SKU–kho–tuần, lịch hết hàng, khuyến mại đã biết, trả hàng tách riêng. **Target/ground truth:** Nhu cầu tuần tương lai; phân biệt lượng bán quan sát với nhu cầu bị mất do hết hàng. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| WHS-AI-01-RQ-02 — Model phải tự học | Huấn luyện global forecaster cho intermittent demand và quantile; đánh giá riêng slow/fast mover. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| WHS-AI-01-RQ-03 — Quy mô và split | Sàn: 20 chuỗi × 104 mốc tuần hoặc tương đương hai mùa; ba rolling folds và ≥12 mốc test cuối. As-of feature snapshot; ba rolling-origin folds và tập test cuối, không random split; normalize/fit trên train, đo từng horizon và từng nhóm chuỗi. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| WHS-AI-01-RQ-04 — Output và giải thích | Forecast 4/8/12 tuần, p10/p50/p90 và cờ nhu cầu bị censor. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| WHS-AI-01-RQ-05 — Độ khó bắt buộc | SKU mới; tuần không bán; hết hàng kéo dài; trả hàng lớn; đổi đơn vị tính. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| WHS-AI-01-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Seasonal naive, Croston/SBA và mô hình tuyến tính lag. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| WHS-AI-01-RQ-07 — Chất lượng định lượng | Nhóm metric **Forecast**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| WHS-AI-01-RQ-08 — Gắn vào nghiệp vụ | WHS-MF-02: hỗ trợ kế hoạch đặt giữ/bổ sung, không tự tạo đơn mua hoặc sửa tồn. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| WHS-AI-01-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| WHS-AI-01-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ WHS-FR-06 → WHS-MF-06 → WHS-AC-06 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### WHS-MF-06 — Dự báo nhu cầu đa SKU/kho có khoảng bất định

- **Tác nhân chính:** Thủ kho, nhân viên kế hoạch kho và người duyệt kiểm kê; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại WHS-MF-02; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** WHS-FR-06, toàn bộ WHS-AI-01-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Xuất bán/tiêu thụ theo SKU–kho–tuần, lịch hết hàng, khuyến mại đã biết, trả hàng tách riêng.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Nhu cầu tuần tương lai; phân biệt lượng bán quan sát với nhu cầu bị mất do hết hàng.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Huấn luyện global forecaster cho intermittent demand và quantile; đánh giá riêng slow/fast mover.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Forecast 4/8/12 tuần, p10/p50/p90 và cờ nhu cầu bị censor; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: WHS-MF-02: hỗ trợ kế hoạch đặt giữ/bổ sung, không tự tạo đơn mua hoặc sửa tồn.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** SKU mới; tuần không bán; hết hàng kéo dài; trả hàng lớn; đổi đơn vị tính; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận WHS-AC-06:** đáp ứng mười RQ của WHS-AI-01, ngưỡng nhóm Forecast đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.

### 13.2. WHS-AI-02 — Phát hiện bất thường luân chuyển và điều chỉnh tồn

- **Yêu cầu chức năng:** WHS-FR-07; main flow WHS-MF-07; nghiệm thu WHS-AC-07.
- **Phần mềm và dẫn chứng:** [PBI-ANOMALY: Microsoft Power BI Desktop/service — Anomaly detection tutorial](https://learn.microsoft.com/en-us/power-bi/visuals/power-bi-visualization-anomaly-detection).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| WHS-AI-02-RQ-01 — Dữ liệu và nhãn | **Input:** Chuỗi nhập/xuất/điều chỉnh theo SKU–kho–ngày; số lượng, lý do, thời điểm đã ghi; không dùng danh tính nhân viên làm nhãn gian lận. **Target/ground truth:** Sự kiện/đoạn bất thường do kiểm kho xác minh; dữ liệu lỗi tổng hợp có cờ riêng, không tính là bằng chứng thực tế. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| WHS-AI-02-RQ-02 — Model phải tự học | Huấn luyện model temporal reconstruction/density hoặc supervised anomaly model; threshold chọn trên validation. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| WHS-AI-02-RQ-03 — Quy mô và split | Sàn: 20 chuỗi × 180 mốc, 100 sự kiện xác minh và ≥30 sự kiện test. Split theo thời gian và nhóm chuỗi; threshold trên validation, event matching khóa trước; synthetic anomaly chỉ báo riêng. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| WHS-AI-02-RQ-04 — Output và giải thích | Anomaly score, khoảng thời gian, chỉ tiêu lệch, hồ sơ nguồn và mức chắc chắn. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| WHS-AI-02-RQ-05 — Độ khó bắt buộc | Điều chỉnh hợp lệ sau kiểm kê; mùa cao điểm; chuyển kho hai đầu; thiếu dữ liệu; số lượng âm do lỗi đồng bộ. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| WHS-AI-02-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Rolling z-score/MAD theo SKU–kho và isolation forest cơ sở. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| WHS-AI-02-RQ-07 — Chất lượng định lượng | Nhóm metric **Anomaly**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| WHS-AI-02-RQ-08 — Gắn vào nghiệp vụ | WHS-MF-04: mở danh sách cần đối soát, không tự điều chỉnh tồn hoặc kết luận gian lận. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| WHS-AI-02-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| WHS-AI-02-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ WHS-FR-07 → WHS-MF-07 → WHS-AC-07 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### WHS-MF-07 — Phát hiện bất thường luân chuyển và điều chỉnh tồn

- **Tác nhân chính:** Thủ kho, nhân viên kế hoạch kho và người duyệt kiểm kê; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại WHS-MF-04; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** WHS-FR-07, toàn bộ WHS-AI-02-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Chuỗi nhập/xuất/điều chỉnh theo SKU–kho–ngày.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Sự kiện/đoạn bất thường do kiểm kho xác minh; dữ liệu lỗi tổng hợp có cờ riêng, không tính là bằng chứng thực tế.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Huấn luyện model temporal reconstruction/density hoặc supervised anomaly model; threshold chọn trên validation.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Anomaly score, khoảng thời gian, chỉ tiêu lệch, hồ sơ nguồn và mức chắc chắn; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: WHS-MF-04: mở danh sách cần đối soát, không tự điều chỉnh tồn hoặc kết luận gian lận.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Điều chỉnh hợp lệ sau kiểm kê; mùa cao điểm; chuyển kho hai đầu; thiếu dữ liệu; số lượng âm do lỗi đồng bộ; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận WHS-AC-07:** đáp ứng mười RQ của WHS-AI-02, ngưỡng nhóm Anomaly đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.
