# Bộ yêu cầu phân hệ Mua hàng (Purchase)

> **BẮT BUỘC ĐỌC TRƯỚC KHI LÀM:** [Hướng dẫn kỹ thuật custom ERP.Core](../../CUSTOMIZATION_GUIDE.md). Phải khai báo thay đổi, nguồn nghiệp vụ và mã FR/MF/AC trước khi code. Thành viên commit trên fork; **chỉ Leader được ghi/tích hợp vào repo gốc**.

> **Bắt buộc bổ sung:** [Chuẩn AI tự build model](../../AI_REQUIREMENTS_STANDARD.md), [nguồn phần mềm](../../REFERENCE_SOURCES.md) và [hiện trạng triển khai](../../IMPLEMENTATION_AUDIT.md). CRUD hoặc hai nút gọi model tải sẵn không đạt nghiệm thu.

> **Đọc code mẫu trước khi sửa:** [Hướng dẫn thực hành 24 module](../../STUDENT_EXAMPLES.md) và [chú thích riêng của phân hệ](Examples/README.md).

- Phiên bản tài liệu: 2.0, rà soát ngày 15/12/2026 (bản đầu 14/12/2026).
- Trạng thái: Dự thảo yêu cầu nghiệp vụ; dùng để thống nhất phạm vi và thiết kế, không xác nhận tính năng đã triển khai.
- Mã yêu cầu: PUR; nơi lưu: Modules/Purchase/REQUIREMENTS.md.

## 1. Mục tiêu và phạm vi

Quản lý nhu cầu mua, hỏi giá, phê duyệt đơn mua và đối soát giao nhận với nhà cung cấp.

Năm luồng ở mục 6 và hai luồng AI ở mục 13 là phạm vi chức năng bắt buộc; mục 12 làm rõ hợp đồng dữ liệu và độ khó của từng luồng gốc. Dữ liệu nghiệp vụ thuộc doanh nghiệp/đơn vị được cấp quyền; mã định danh phải truy vết được về hồ sơ nguồn.

## 2. Căn cứ và truy vết nguồn

- Đặc tả ERP.Core, mục 4: xác định phân hệ và phạm vi nghiệp vụ; mục 5–7: module, phân quyền, dữ liệu và triển khai.
- Phiếu Phieu_SP27SE047.docx, mục 3.2(c), 3.2(d), 3.2(f): tham khảo cách tách tác nhân, yêu cầu chức năng, phi chức năng, tính nhất quán và đầu ra.
- Phiếu đăng ký mô tả Cronks; không coi nghiệp vụ game/IoT hoặc stack trong phiếu là yêu cầu ERP. Phạm vi ERP được đối chiếu thêm phần mềm chính thức tại mục 11/13. Quy tắc doanh nghiệp chưa có căn cứ phải chốt ở G0, không được tự hiện thực như nghiệp vụ mặc định.
- Xem [nguồn, quy ước và mục lục chung](../../REQUIREMENTS.md).

## 3. Tác nhân và phân quyền

| Tác nhân | Quyền và phạm vi |
| --- | --- |
| Nhân viên đề nghị | Đề xuất nhu cầu thuộc bộ phận mình. |
| Nhân viên mua hàng | Hỏi giá, chọn nhà cung cấp và theo dõi đơn. |
| Người duyệt | Duyệt hạn mức và chênh lệch mua hàng. |

Mọi thao tác được kiểm tra quyền tại máy chủ, kể cả mở trực tiếp đường dẫn, tải file, xuất báo cáo và tác vụ nền. Tắt phân hệ phải chặn truy cập mới; tác vụ đang xử lý phải có trạng thái truy vết.

## 4. Dữ liệu và vòng đời nghiệp vụ

| Hồ sơ/dữ liệu | Thông tin tối thiểu | Trạng thái hoặc vòng đời |
| --- | --- | --- |
| Đề nghị mua | Bộ phận, mặt hàng, số lượng, ngày cần, dự toán | Nháp → Gửi duyệt → Duyệt/Từ chối |
| Hỏi giá/Đơn mua | Nhà cung cấp, giá, điều kiện, lịch giao | Hỏi giá → Chọn báo giá → Đơn xác nhận → Giao một phần/Đủ |
| Đối chiếu mua | Đơn, phiếu nhận, hóa đơn, chênh lệch | Chờ đối chiếu → Khớp hoặc Chờ duyệt chênh lệch |

Các nhánh hủy, từ chối hoặc điều chỉnh phải giữ lý do và liên kết bản gốc. Chuyển trạng thái đã xác nhận cần kiểm tra phiên bản hồ sơ để tránh ghi đè thay đổi đồng thời.

## 5. Yêu cầu chức năng và quy tắc

| Mã | Yêu cầu | Luồng truy vết |
| --- | --- | --- |
| PUR-FR-01 | Hệ thống phải hỗ trợ lập và duyệt đề nghị mua. Đề nghị được duyệt hoặc từ chối có lý do. | PUR-MF-01 |
| PUR-FR-02 | Hệ thống phải hỗ trợ hỏi giá và lựa chọn nhà cung cấp. Báo giá được chọn có lịch sử so sánh. | PUR-MF-02 |
| PUR-FR-03 | Hệ thống phải hỗ trợ phê duyệt và phát hành đơn mua. Đơn mua xác nhận có nguồn và lịch nhận. | PUR-MF-03 |
| PUR-FR-04 | Hệ thống phải hỗ trợ theo dõi nhận hàng và đối soát hóa đơn. Có kết quả đối chiếu đơn–nhận–hóa đơn. | PUR-MF-04 |
| PUR-FR-05 | Hệ thống phải hỗ trợ điều chỉnh, trả hàng hoặc đóng đơn mua. Đơn được đóng hoặc còn việc cần xử lý rõ ràng. | PUR-MF-05 |
| PUR-FR-06 | Hệ thống phải hỗ trợ dự báo trễ giao theo dòng đơn mua bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | PUR-MF-06 |
| PUR-FR-07 | Hệ thống phải hỗ trợ ghép dòng hóa đơn với dòng po/phiếu nhận bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | PUR-MF-07 |

1. Người đề nghị không tự duyệt vượt quyền; phải lưu ngân sách hoặc lý do ngoại lệ nếu áp dụng.
2. Giá và điều kiện chốt trên đơn mua không bị đổi bởi cập nhật danh mục sau này.
3. Nhận hàng thuộc Inventory; thanh toán thuộc Invoicing/Accounting.

## 6. Main flows

### PUR-MF-01 — Lập và duyệt đề nghị mua

- **Tác nhân chính:** Người đề nghị, Người duyệt.
- **Kích hoạt:** Phát sinh nhu cầu mua.
- **Tiền điều kiện:** Có quyền đề nghị và danh mục hàng/dịch vụ.
- **Yêu cầu liên quan:** PUR-FR-01.

**Luồng chính**

1. Nhập mặt hàng, số lượng và ngày cần.
2. Gắn bộ phận, dự toán và lý do.
3. Kiểm tra nhu cầu trùng và tồn khả dụng nếu có.
4. Chuyển người có quyền duyệt.
5. Ghi nhận kết quả và bàn giao mua hàng.

**Hậu điều kiện:** Đề nghị được duyệt hoặc từ chối có lý do.

**Nhánh thay thế và ngoại lệ**

- Thiếu thông tin: trả bổ sung.
- Vượt ngân sách: chuyển duyệt ngoại lệ.

**Tiêu chí chấp nhận PUR-AC-01:** Đề nghị chưa duyệt không tự sinh đơn mua xác nhận.

### PUR-MF-02 — Hỏi giá và lựa chọn nhà cung cấp

- **Tác nhân chính:** Nhân viên mua hàng.
- **Kích hoạt:** Bắt đầu lựa chọn nguồn cung.
- **Tiền điều kiện:** Có nhu cầu đã duyệt.
- **Yêu cầu liên quan:** PUR-FR-02.

**Luồng chính**

1. Chọn nhu cầu và danh sách nhà cung cấp.
2. Gửi yêu cầu báo giá với cùng tiêu chí.
3. Nhập báo giá, hạn hiệu lực và lịch giao.
4. So sánh tổng chi phí và điều kiện.
5. Chốt lựa chọn cùng căn cứ phê duyệt.

**Hậu điều kiện:** Báo giá được chọn có lịch sử so sánh.

**Nhánh thay thế và ngoại lệ**

- Không có báo giá: kéo dài hoặc hủy hỏi giá.
- Báo giá hết hạn: cần xác nhận lại.

**Tiêu chí chấp nhận PUR-AC-02:** Xem được lý do chọn nhà cung cấp và phiên bản báo giá đã dùng.

### PUR-MF-03 — Phê duyệt và phát hành đơn mua

- **Tác nhân chính:** Nhân viên mua hàng, Người duyệt.
- **Kích hoạt:** Cần đặt hàng nhà cung cấp.
- **Tiền điều kiện:** Đã chọn báo giá và điều kiện mua.
- **Yêu cầu liên quan:** PUR-FR-03.

**Luồng chính**

1. Tạo đơn từ nhu cầu/báo giá.
2. Kiểm tra giá, số lượng và điều kiện giao.
3. Chuyển duyệt theo giá trị đơn.
4. Ghi nhận xác nhận với nhà cung cấp.
5. Bàn giao lịch dự kiến nhận cho kho.

**Hậu điều kiện:** Đơn mua xác nhận có nguồn và lịch nhận.

**Nhánh thay thế và ngoại lệ**

- Vượt hạn mức: không tự xác nhận.
- Nhà cung cấp chưa đồng ý: giữ chờ xác nhận.

**Tiêu chí chấp nhận PUR-AC-03:** Yêu cầu phát hành gửi lại không tạo thêm một đơn mua.

### PUR-MF-04 — Theo dõi nhận hàng và đối soát hóa đơn

- **Tác nhân chính:** Nhân viên mua hàng, Kho, Kế toán.
- **Kích hoạt:** Nhận hàng hoặc hóa đơn.
- **Tiền điều kiện:** Có đơn mua xác nhận.
- **Yêu cầu liên quan:** PUR-FR-04.

**Luồng chính**

1. Nhận kết quả kiểm hàng từ Inventory.
2. So sánh số nhận với đơn và phần còn lại.
3. Liên kết hóa đơn nhà cung cấp.
4. Chuyển chênh lệch giá/lượng để xử lý.
5. Xác nhận phần được thanh toán và phần cần bổ sung.

**Hậu điều kiện:** Có kết quả đối chiếu đơn–nhận–hóa đơn.

**Nhánh thay thế và ngoại lệ**

- Nhận thừa: cần duyệt theo dung sai.
- Hàng không đạt: lập hồ sơ trả, không coi nhận đủ.

**Tiêu chí chấp nhận PUR-AC-04:** Hóa đơn phần chưa nhận không tự trở thành khoản thanh toán đã duyệt.

### PUR-MF-05 — Điều chỉnh, trả hàng hoặc đóng đơn mua

- **Tác nhân chính:** Nhân viên mua hàng, Người duyệt.
- **Kích hoạt:** Có thay đổi hoặc kết thúc đơn.
- **Tiền điều kiện:** Biết phần đã nhận và nghĩa vụ còn lại.
- **Yêu cầu liên quan:** PUR-FR-05.

**Luồng chính**

1. Chọn phần cần đổi/hủy/trả.
2. Kiểm tra phiếu nhận và hóa đơn liên quan.
3. Duyệt phương án với nhà cung cấp.
4. Yêu cầu kho trả hàng và kế toán điều chỉnh khi cần.
5. Đóng đơn sau khi đối soát các phần còn lại.

**Hậu điều kiện:** Đơn được đóng hoặc còn việc cần xử lý rõ ràng.

**Nhánh thay thế và ngoại lệ**

- Đã thanh toán: bổ sung quy trình hoàn/khấu trừ.
- Còn chênh lệch chưa duyệt: không đóng.

**Tiêu chí chấp nhận PUR-AC-05:** Đóng đơn không xóa lịch sử nhận hàng và hóa đơn.

## 7. Tích hợp liên phân hệ

| Phân hệ liên quan | Hợp đồng nghiệp vụ và trách nhiệm dữ liệu |
| --- | --- |
| Inventory | Nhận nhu cầu bổ sung, gửi dự kiến nhận hàng và lấy phiếu nhận thực tế. |
| Invoicing | Cung cấp đơn/nhận hàng để đối chiếu hóa đơn nhà cung cấp. |
| Manufacturing | Nhận nhu cầu nguyên liệu và hạn cần cho sản xuất. |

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

- Kiểm tra nhận hàng nhiều đợt và trả hàng sau nhận.
- Tổng lượng đã nhận, trả và còn phải nhận phải đối chiếu được.

## 9. Giả định, giới hạn và điểm cần chốt

- Dung sai nhận hàng, số cấp duyệt và ngân sách do doanh nghiệp cấu hình.
- Đấu thầu có thủ tục chuyên ngành không mặc định nằm trong phiên bản đầu.
- Các ngưỡng, biểu mẫu, chính sách và phân quyền chi tiết cần chủ nghiệp vụ phê duyệt trước khi triển khai hoặc nghiệm thu.
- Các yêu cầu cần đối chiếu quy định chuyên ngành hoặc nhà cung cấp phải được xác nhận riêng; tài liệu này không xác nhận tuân thủ pháp lý hay chứng nhận tích hợp.

## 10. Điều kiện hoàn thành bộ yêu cầu

- Chủ nghiệp vụ duyệt 7 main flow (5 nghiệp vụ và 2 AI), các nhánh lỗi và các mã PUR-AC tương ứng.
- Thiết kế màn hình, API và dữ liệu phải truy vết về mã FR/MF; các trường hợp chưa hỗ trợ được ghi nhận rõ.
- Nghiệm thu phải có dữ liệu mẫu, kết quả mong đợi, bằng chứng phân quyền, chống trùng và xử lý lỗi; mô tả yêu cầu không thay thế bằng chứng kiểm thử.

<!-- ERP_AI_AUDIT_V2 -->

## 11. Phần mềm tham khảo, phạm vi và hiện trạng

**Phạm vi phải triển khai:** 5 luồng nghiệp vụ gốc với hợp đồng RQ-CORE ở mục 12 và đúng 2 chức năng AI tự build model ở mục 13; phải chạy end-to-end trên dữ liệu/nguồn có quyền, không chỉ CRUD. Các policy chưa chốt không được tự đặt để lấp chỗ trống.

**Hiện trạng 15/12/2026:** đã có [tính năng mẫu có chú thích](Examples/README.md), [workflow](Examples/Workflow.php), bản nháp có revision/ACL/audit và kiểm tra qua queue tại `/modules/purchase/examples`. Đây là vùng đào tạo `training_*`, chưa phải triển khai đủ 5 luồng nghiệp vụ thật hoặc hai model tự huấn luyện. Tài liệu yêu cầu không phải biên bản nghiệm thu.

| Yêu cầu / luồng nền | Phần mềm và dẫn chứng cụ thể | Cách sử dụng và giới hạn |
| --- | --- | --- |
| PUR-FR-01 / PUR-MF-01 | [Odoo 18: Requests for quotation](https://www.odoo.com/documentation/18.0/applications/inventory_and_mrp/purchase/manage_deals/rfq.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-01 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| PUR-FR-02 / PUR-MF-02 | [Odoo 18: Call for tenders](https://www.odoo.com/documentation/18.0/applications/inventory_and_mrp/purchase/manage_deals/calls_for_tenders.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-02 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| PUR-FR-03 / PUR-MF-03 | [Odoo 18: Manage vendor bills](https://www.odoo.com/documentation/18.0/applications/inventory_and_mrp/purchase/manage_deals/manage.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-03 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| PUR-FR-04 / PUR-MF-04 | [Odoo 18: Bill control policies](https://www.odoo.com/documentation/18.0/applications/inventory_and_mrp/purchase/manage_deals/control_bills.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-04 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| PUR-FR-05 / PUR-MF-05 | [Odoo 18: Manage vendor bills](https://www.odoo.com/documentation/18.0/applications/inventory_and_mrp/purchase/manage_deals/manage.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-05 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |

**Các điểm phải có xác nhận G0:** Đề nghị mua nội bộ và hạn mức duyệt, tolerance 3-way, quy đổi UoM, sửa/hủy PO và tiêu chí nhà cung cấp. Odoo RFQ là dẫn chứng đối tượng mua, không tự chứng minh mọi bước đề nghị nội bộ.

Nguồn/cảnh báo vòng đời được quản lý tại [REFERENCE_SOURCES.md](../../REFERENCE_SOURCES.md). Các nguồn chỉ là mục lục không được dùng làm bằng chứng cho approval, công thức hoặc chính sách chi tiết. Với phần chuyển thể từ phần mềm khác, chỉ kế thừa hành vi đã nêu, không tuyên bố target giống toàn bộ sản phẩm.

## 12. RQ nghiệp vụ làm rõ độ sâu triển khai

Mỗi dòng là hợp đồng bổ sung bắt buộc cho MF tương ứng. Dữ liệu/khóa/version phải có trong thiết kế; mẫu số dưới đây là dữ liệu kiểm tra, không phải định mức doanh nghiệp. Áp dụng transaction, idempotency, ACL và audit theo hướng dẫn custom.

| Mã RQ / main flow | Input và đối tượng cần thiết kế | Ràng buộc và logic phải hiện thực | Tình huống nghiệm thu bổ sung |
| --- | --- | --- | --- |
| PUR-RQ-CORE-01 / PUR-MF-01 | Nhu cầu, số lượng/UoM, thời hạn, ngân sách nếu policy có và người đề nghị. | RFQ là chứng từ nguồn tham khảo; bước đề nghị/duyệt nội bộ phải có policy được chốt. | Hai đề nghị cho cùng nhu cầu phải cảnh báo gộp/trùng; không tự đặt hạn mức duyệt. |
| PUR-RQ-CORE-02 / PUR-MF-02 | RFQ alternatives, vendor quote, thuế, vận chuyển và thời gian giao. | So sánh trên cùng UoM/currency và điều kiện; lưu lý do chọn, không chỉ so đơn giá. | Giá rẻ hơn nhưng phí/lead time khác phải thấy tổng quy đổi; báo giá hết hạn bị đánh dấu. |
| PUR-RQ-CORE-03 / PUR-MF-03 | PO version, vendor, approved lines, terms và người phát hành. | Confirm đúng version; tạo sửa đổi sau phát hành, không sửa âm thầm. | PO phát hành hai lần cùng idempotency key không tạo hai đơn; sửa lượng có dấu vết. |
| PUR-RQ-CORE-04 / PUR-MF-04 | PO line, receipt line, vendor invoice line và phần đã nhận. | Đối soát 3-way; partial receipt và tolerance do policy xác nhận. | Đặt 10 nhận 6 invoice 10 phải hiển thị sai lệch; match AI không được bỏ kiểm tra lượng. |
| PUR-RQ-CORE-05 / PUR-MF-05 | PO còn mở, lượng hủy/trả, receipt và credit/refund references. | Phần đã nhận đi theo return; đóng đơn không xóa phần đang đối soát. | Nhận 6/10 rồi trả 2: net receipt=4 và lịch sử 6 nhận/2 trả còn nguyên. |

Không đạt nếu chỉ có tạo/sửa/xóa bảng: phải trình diễn từng điều kiện trên, cập nhật trạng thái và tích hợp với hồ sơ nguồn thực; chỗ tích hợp chưa có phải ghi pending và không tự đánh dấu thành công bằng mock. Mock chỉ dùng ở kiểm thử hợp đồng, không dùng để tuyên bố end-to-end hoàn tất.

## 13. Hai chức năng AI bắt buộc do sinh viên tự build model

Áp dụng toàn bộ [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md): tự huấn luyện/fine-tune tham số, có checkpoint, hai baseline, hai ablation, data split chống leakage, metric/slices/CI, 30 ca tích hợp cho mỗi chức năng và vận hành nội bộ. Các ngưỡng là yêu cầu đề bài chưa có kết quả đo; chỉ được điều chỉnh qua G0 trước train.

### 13.1. PUR-AI-01 — Dự báo trễ giao theo dòng đơn mua

- **Yêu cầu chức năng:** PUR-FR-06; main flow PUR-MF-06; nghiệm thu PUR-AC-06.
- **Phần mềm và dẫn chứng:** [SAP-DELIVERY: SAP S/4HANA Cloud Public Edition, tài liệu 2608 — Sourcing and Procurement: Machine Learning](https://help.sap.com/docs/SAP_S4HANA_CLOUD/0e602d466b99490187fcbb30d1dc897c/9a7b1e15dc1a4f62bfeee55b71198b41.html).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| PUR-AI-01-RQ-01 — Dữ liệu và nhãn | **Input:** PO line: ngày đặt/hẹn, hàng, lượng, nhà cung cấp, lịch sử giao đã biết; lịch thay đổi hẹn được snapshot. **Target/ground truth:** Số ngày giao trễ tại lần nhận hoàn tất và cờ chưa hoàn tất; quy tắc partial receipt được chốt. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| PUR-AI-01-RQ-02 — Model phải tự học | Huấn luyện quantile regressor với nhóm supplier/item và uncertainty; không dùng ngày nhận thực tế làm input. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| PUR-AI-01-RQ-03 — Quy mô và split | Sàn: 2.000 đối tượng đủ kết quả, ≥20 nhóm; holdout thời gian và nhóm mới. Split theo thời gian phát sinh và holdout nhóm mới; chỉ feature đã biết lúc ước lượng, nhãn censored/partial không thay bằng 0. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| PUR-AI-01-RQ-04 — Output và giải thích | p50/p90 ngày trễ, khoảng ngày nhận và top factors cho mỗi PO line. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| PUR-AI-01-RQ-05 — Độ khó bắt buộc | Nhà cung cấp mới; nhiều đợt nhận; thay ngày hẹn; hàng mùa vụ; PO chưa đóng. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| PUR-AI-01-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Lead time trung vị theo supplier/item và quantile tuyến tính. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| PUR-AI-01-RQ-07 — Chất lượng định lượng | Nhóm metric **Regression**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| PUR-AI-01-RQ-08 — Gắn vào nghiệp vụ | PUR-MF-04: cảnh báo kế hoạch nhận, không tự đổi hạn hợp đồng hoặc đánh giá nhà cung cấp có tính chế tài. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| PUR-AI-01-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| PUR-AI-01-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ PUR-FR-06 → PUR-MF-06 → PUR-AC-06 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### PUR-MF-06 — Dự báo trễ giao theo dòng đơn mua

- **Tác nhân chính:** Nhân viên mua hàng, quản lý mua và kế toán đối chiếu; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại PUR-MF-04; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** PUR-FR-06, toàn bộ PUR-AI-01-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của PO line: ngày đặt/hẹn, hàng, lượng, nhà cung cấp, lịch sử giao đã biết.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Số ngày giao trễ tại lần nhận hoàn tất và cờ chưa hoàn tất; quy tắc partial receipt được chốt.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Huấn luyện quantile regressor với nhóm supplier/item và uncertainty; không dùng ngày nhận thực tế làm input.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm p50/p90 ngày trễ, khoảng ngày nhận và top factors cho mỗi PO line; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: PUR-MF-04: cảnh báo kế hoạch nhận, không tự đổi hạn hợp đồng hoặc đánh giá nhà cung cấp có tính chế tài.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Nhà cung cấp mới; nhiều đợt nhận; thay ngày hẹn; hàng mùa vụ; PO chưa đóng; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận PUR-AC-06:** đáp ứng mười RQ của PUR-AI-01, ngưỡng nhóm Regression đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.

### 13.2. PUR-AI-02 — Ghép dòng hóa đơn với dòng PO/phiếu nhận

- **Yêu cầu chức năng:** PUR-FR-07; main flow PUR-MF-07; nghiệm thu PUR-AC-07.
- **Phần mềm và dẫn chứng:** [BC-PO: Microsoft Dynamics 365 Business Central — Map e-documents to purchase order lines with Copilot](https://learn.microsoft.com/en-us/dynamics365/business-central/map-edocuments-with-copilot).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| PUR-AI-02-RQ-01 — Dữ liệu và nhãn | **Input:** Nội dung dòng hóa đơn đã trích, PO còn mở, mã hàng nhà cung cấp, đơn vị và số lượng đã nhận. **Target/ground truth:** Ánh xạ invoice_line tới một/nhiều PO_line do mua hàng/kế toán xác nhận, gồm unmatched. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| PUR-AI-02-RQ-02 — Model phải tự học | Huấn luyện text/tabular ranker; assignment solver chỉ áp ràng buộc số lượng/tiền sau learned score. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| PUR-AI-02-RQ-03 — Quy mô và split | Sàn: 500 contexts, 2.000 candidates, 5.000 cặp có nhãn, 100 contexts test và ≥30% hard negatives. Group split theo nguồn query/context và thực thể; recommendation dùng chronological holdout theo user/session; không để cùng giao dịch/tài liệu/paraphrase xuất hiện ở hai tập. Đánh giá thêm cold-start/no-match; công bố candidate pool. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| PUR-AI-02-RQ-04 — Output và giải thích | Đề xuất mapping kèm score, sai lệch giá/lượng và nguồn nhận hàng. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| PUR-AI-02-RQ-05 — Độ khó bắt buộc | Một dòng gộp nhiều PO; mô tả khác mã; quy đổi đơn vị; invoice trùng; PO khác đơn vị. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| PUR-AI-02-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Exact vendor item code và fuzzy description + amount. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| PUR-AI-02-RQ-07 — Chất lượng định lượng | Nhóm metric **Ranking / semantic search**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| PUR-AI-02-RQ-08 — Gắn vào nghiệp vụ | PUR-MF-04: giữ 3-way matching; người duyệt xác nhận, không tự thanh toán. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| PUR-AI-02-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| PUR-AI-02-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ PUR-FR-07 → PUR-MF-07 → PUR-AC-07 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### PUR-MF-07 — Ghép dòng hóa đơn với dòng PO/phiếu nhận

- **Tác nhân chính:** Nhân viên mua hàng, quản lý mua và kế toán đối chiếu; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại PUR-MF-04; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** PUR-FR-07, toàn bộ PUR-AI-02-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Nội dung dòng hóa đơn đã trích, PO còn mở, mã hàng nhà cung cấp, đơn vị và số lượng đã nhận.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Ánh xạ invoice_line tới một/nhiều PO_line do mua hàng/kế toán xác nhận, gồm unmatched.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Huấn luyện text/tabular ranker; assignment solver chỉ áp ràng buộc số lượng/tiền sau learned score.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Đề xuất mapping kèm score, sai lệch giá/lượng và nguồn nhận hàng; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: PUR-MF-04: giữ 3-way matching; người duyệt xác nhận, không tự thanh toán.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Một dòng gộp nhiều PO; mô tả khác mã; quy đổi đơn vị; invoice trùng; PO khác đơn vị; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận PUR-AC-07:** đáp ứng mười RQ của PUR-AI-02, ngưỡng nhóm Ranking / semantic search đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.
