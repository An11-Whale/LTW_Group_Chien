# Bộ yêu cầu phân hệ Kế toán (Accounting)

> **BẮT BUỘC ĐỌC TRƯỚC KHI LÀM:** [Hướng dẫn kỹ thuật custom ERP.Core](../../CUSTOMIZATION_GUIDE.md). Phải khai báo thay đổi, nguồn nghiệp vụ và mã FR/MF/AC trước khi code. Thành viên commit trên fork; **chỉ Leader được ghi/tích hợp vào repo gốc**.

> **Bắt buộc bổ sung:** [Chuẩn AI tự build model](../../AI_REQUIREMENTS_STANDARD.md), [nguồn phần mềm](../../REFERENCE_SOURCES.md) và [hiện trạng triển khai](../../IMPLEMENTATION_AUDIT.md). CRUD hoặc hai nút gọi model tải sẵn không đạt nghiệm thu.

> **Đọc code mẫu trước khi sửa:** [Hướng dẫn thực hành 24 module](../../STUDENT_EXAMPLES.md) và [chú thích riêng của phân hệ](Examples/README.md).

- Phiên bản tài liệu: 2.0, rà soát ngày 15/12/2026 (bản đầu 14/12/2026).
- Trạng thái: Dự thảo yêu cầu nghiệp vụ; dùng để thống nhất phạm vi và thiết kế, không xác nhận tính năng đã triển khai.
- Mã yêu cầu: ACC; nơi lưu: Modules/Accounting/REQUIREMENTS.md.

## 1. Mục tiêu và phạm vi

Quản lý bút toán, công nợ, đối soát và khóa kỳ. Bút toán đã ghi sổ phải cân đối, truy vết tới chứng từ và được điều chỉnh bằng hồ sơ riêng.

Năm luồng ở mục 6 và hai luồng AI ở mục 13 là phạm vi chức năng bắt buộc; mục 12 làm rõ hợp đồng dữ liệu và độ khó của từng luồng gốc. Dữ liệu nghiệp vụ thuộc doanh nghiệp/đơn vị được cấp quyền; mã định danh phải truy vết được về hồ sơ nguồn.

## 2. Căn cứ và truy vết nguồn

- Đặc tả ERP.Core, mục 4: xác định phân hệ và phạm vi nghiệp vụ; mục 5–7: module, phân quyền, dữ liệu và triển khai.
- Phiếu Phieu_SP27SE047.docx, mục 3.2(c), 3.2(d), 3.2(f): tham khảo cách tách tác nhân, yêu cầu chức năng, phi chức năng, tính nhất quán và đầu ra.
- Phiếu đăng ký mô tả Cronks; không coi nghiệp vụ game/IoT hoặc stack trong phiếu là yêu cầu ERP. Phạm vi ERP được đối chiếu thêm phần mềm chính thức tại mục 11/13. Quy tắc doanh nghiệp chưa có căn cứ phải chốt ở G0, không được tự hiện thực như nghiệp vụ mặc định.
- Xem [nguồn, quy ước và mục lục chung](../../REQUIREMENTS.md).

## 3. Tác nhân và phân quyền

| Tác nhân | Quyền và phạm vi |
| --- | --- |
| Kế toán viên | Lập chứng từ trong đơn vị được giao. |
| Kế toán trưởng | Duyệt, ghi sổ và khóa kỳ theo hạn mức. |
| Kiểm soát viên | Đọc sổ và nhật ký; không tự sửa bút toán. |

Mọi thao tác được kiểm tra quyền tại máy chủ, kể cả mở trực tiếp đường dẫn, tải file, xuất báo cáo và tác vụ nền. Tắt phân hệ phải chặn truy cập mới; tác vụ đang xử lý phải có trạng thái truy vết.

## 4. Dữ liệu và vòng đời nghiệp vụ

| Hồ sơ/dữ liệu | Thông tin tối thiểu | Trạng thái hoặc vòng đời |
| --- | --- | --- |
| Bút toán | Số, ngày, kỳ, tài khoản, đối tượng, tiền tệ, dòng Nợ/Có | Nháp → Chờ duyệt → Đã ghi sổ; Điều chỉnh bằng bút toán mới |
| Kỳ kế toán | Đơn vị, thời gian, người khóa | Mở → Đang đối soát → Đã khóa |
| Đối soát ngân hàng | Dòng sao kê, tham chiếu thu/chi, chênh lệch | Chưa ghép → Đã ghép hoặc Cần kiểm tra |

Các nhánh hủy, từ chối hoặc điều chỉnh phải giữ lý do và liên kết bản gốc. Chuyển trạng thái đã xác nhận cần kiểm tra phiên bản hồ sơ để tránh ghi đè thay đổi đồng thời.

## 5. Yêu cầu chức năng và quy tắc

| Mã | Yêu cầu | Luồng truy vết |
| --- | --- | --- |
| ACC-FR-01 | Hệ thống phải hỗ trợ lập và duyệt bút toán thủ công. Bút toán đã ghi sổ xuất hiện trong sổ tài khoản. | ACC-MF-01 |
| ACC-FR-02 | Hệ thống phải hỗ trợ ghi nhận công nợ từ hóa đơn. Công nợ gắn với hóa đơn và bút toán nguồn. | ACC-MF-02 |
| ACC-FR-03 | Hệ thống phải hỗ trợ duyệt chi trả công nợ nhà cung cấp. Khoản chi và phân bổ công nợ được lưu có chứng cứ. | ACC-MF-03 |
| ACC-FR-04 | Hệ thống phải hỗ trợ đối soát sao kê ngân hàng. Các dòng đã ghép và chênh lệch được phân biệt rõ. | ACC-MF-04 |
| ACC-FR-05 | Hệ thống phải hỗ trợ khóa kỳ và lập báo cáo tài chính nội bộ. Kỳ khóa và báo cáo tái lập được từ cùng ảnh chụp. | ACC-MF-05 |
| ACC-FR-06 | Hệ thống phải hỗ trợ xếp hạng phương án đối soát ngân hàng bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | ACC-MF-06 |
| ACC-FR-07 | Hệ thống phải hỗ trợ dự báo dòng tiền theo đơn vị và kịch bản bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | ACC-MF-07 |

1. Tổng Nợ phải bằng tổng Có theo tiền hạch toán và chính sách làm tròn đã chốt.
2. Không sửa hoặc xóa trực tiếp bút toán đã ghi sổ; kỳ đã khóa chặn phát sinh mới nếu chưa được mở lại có lý do.
3. Một chứng từ nguồn và phiên bản chỉ được hạch toán một lần; người lập/duyệt tách biệt nếu chính sách yêu cầu.

## 6. Main flows

### ACC-MF-01 — Lập và duyệt bút toán thủ công

- **Tác nhân chính:** Kế toán viên, Kế toán trưởng.
- **Kích hoạt:** Có chứng từ cần hạch toán.
- **Tiền điều kiện:** Kỳ còn mở; tài khoản được phép dùng.
- **Yêu cầu liên quan:** ACC-FR-01.

**Luồng chính**

1. Chọn kỳ và chứng từ gốc.
2. Nhập các dòng Nợ/Có và đối tượng.
3. Hệ thống kiểm tra cân đối và quyền hạch toán.
4. Gửi duyệt; người có quyền xem chứng từ.
5. Duyệt ghi sổ và cấp số bút toán.

**Hậu điều kiện:** Bút toán đã ghi sổ xuất hiện trong sổ tài khoản.

**Nhánh thay thế và ngoại lệ**

- Lệch Nợ/Có: chặn gửi duyệt.
- Kỳ bị khóa khi duyệt: giữ hồ sơ chờ xử lý.

**Tiêu chí chấp nhận ACC-AC-01:** Bút toán cân đối được ghi sổ đúng một lần; bút toán lệch không làm đổi số dư.

### ACC-MF-02 — Ghi nhận công nợ từ hóa đơn

- **Tác nhân chính:** Kế toán viên.
- **Kích hoạt:** Nhận yêu cầu hạch toán hóa đơn.
- **Tiền điều kiện:** Hóa đơn hợp lệ; kỳ và đối tượng đã xác định.
- **Yêu cầu liên quan:** ACC-FR-02.

**Luồng chính**

1. Mở hóa đơn nguồn và kiểm tra tham chiếu.
2. Chọn sơ đồ tài khoản theo loại hóa đơn.
3. Kiểm tra thuế, tiền tệ và tổng phải thu/phải trả.
4. Duyệt bút toán công nợ.
5. Trả mã hạch toán về phân hệ hóa đơn.

**Hậu điều kiện:** Công nợ gắn với hóa đơn và bút toán nguồn.

**Nhánh thay thế và ngoại lệ**

- Sự kiện gửi lại: trả kết quả đã có.
- Thiếu tài khoản: treo xử lý, không tự suy đoán.

**Tiêu chí chấp nhận ACC-AC-02:** Gửi cùng hóa đơn hai lần chỉ tạo một khoản công nợ.

### ACC-MF-03 — Duyệt chi trả công nợ nhà cung cấp

- **Tác nhân chính:** Kế toán viên, Người duyệt chi.
- **Kích hoạt:** Có đề nghị thanh toán.
- **Tiền điều kiện:** Có công nợ còn phải trả và quyền duyệt.
- **Yêu cầu liên quan:** ACC-FR-03.

**Luồng chính**

1. Chọn nhà cung cấp và khoản nợ.
2. Nhập số tiền, tài khoản chi và chứng từ.
3. Kiểm tra hạn mức, dư nợ và thông tin thụ hưởng.
4. Người có quyền xác nhận đề nghị chi.
5. Xác nhận bằng chứng chi, bàn giao Invoicing phân bổ công nợ.

**Hậu điều kiện:** Khoản chi và phân bổ công nợ được lưu có chứng cứ.

**Nhánh thay thế và ngoại lệ**

- Chưa có xác nhận ngân hàng: giữ chờ chi.
- Số tiền vượt dư nợ: yêu cầu xử lý khoản trả trước riêng.

**Tiêu chí chấp nhận ACC-AC-03:** Một bằng chứng chi không được phân bổ hai lần vào cùng khoản nợ.

### ACC-MF-04 — Đối soát sao kê ngân hàng

- **Tác nhân chính:** Kế toán viên.
- **Kích hoạt:** Người dùng bắt đầu kỳ đối soát.
- **Tiền điều kiện:** Có dữ liệu sao kê và danh sách thu/chi.
- **Yêu cầu liên quan:** ACC-FR-04.

**Luồng chính**

1. Nhập sao kê và kiểm tra dòng trùng.
2. Gợi ý ghép theo số tiền, ngày, tham chiếu.
3. Người dùng xác nhận hoặc điều chỉnh cặp ghép.
4. Phân loại các dòng còn chênh lệch.
5. Chốt kết quả đối soát và xuất danh sách tồn.

**Hậu điều kiện:** Các dòng đã ghép và chênh lệch được phân biệt rõ.

**Nhánh thay thế và ngoại lệ**

- Nhiều giao dịch cùng phù hợp: yêu cầu chọn.
- Sao kê tải lại: bỏ qua dòng đã ghi nhận.

**Tiêu chí chấp nhận ACC-AC-04:** Tổng đã ghép cộng chưa ghép bằng tổng sao kê trong phạm vi đối soát.

### ACC-MF-05 — Khóa kỳ và lập báo cáo tài chính nội bộ

- **Tác nhân chính:** Kế toán trưởng.
- **Kích hoạt:** Đến thời điểm chốt kỳ.
- **Tiền điều kiện:** Đã hoàn thành đối soát bắt buộc của kỳ.
- **Yêu cầu liên quan:** ACC-FR-05.

**Luồng chính**

1. Chọn đơn vị và kỳ cần khóa.
2. Kiểm tra chứng từ chờ duyệt và số dư bất thường.
3. Xử lý hoặc ghi nhận ngoại lệ được phê duyệt.
4. Xác nhận khóa kỳ và tạo ảnh chụp số liệu.
5. Lập báo cáo và lưu phiên bản đã chốt.

**Hậu điều kiện:** Kỳ khóa và báo cáo tái lập được từ cùng ảnh chụp.

**Nhánh thay thế và ngoại lệ**

- Còn lỗi bắt buộc: chặn khóa.
- Mở lại kỳ: cần quyền, lý do và phiên bản báo cáo mới.

**Tiêu chí chấp nhận ACC-AC-05:** Giao dịch phát sinh sau khóa bị chặn; báo cáo cũ không bị ghi đè.

## 7. Tích hợp liên phân hệ

| Phân hệ liên quan | Hợp đồng nghiệp vụ và trách nhiệm dữ liệu |
| --- | --- |
| Invoicing | Nhận hóa đơn và phân bổ thanh toán; trả mã bút toán, không tự đổi nội dung hóa đơn. |
| Purchase / Sales | Truy vết nghĩa vụ phải trả/phải thu về đơn nguồn. |
| Dashboard | Cung cấp số liệu theo kỳ đã ghi sổ và trạng thái khóa. |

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

- Kiểm tra tình huống hóa đơn gửi lại và lỗi khi ghi sổ để bảo đảm không nhân đôi số dư.
- Đối chiếu số dư đầu kỳ, phát sinh và cuối kỳ trên bộ dữ liệu đã duyệt.

## 9. Giả định, giới hạn và điểm cần chốt

- Hệ thống tài khoản, thuế, tiền tệ và mẫu báo cáo do doanh nghiệp cung cấp.
- Nộp báo cáo cơ quan quản lý và kết nối ngân hàng trực tiếp cần phạm vi tích hợp riêng.
- Các ngưỡng, biểu mẫu, chính sách và phân quyền chi tiết cần chủ nghiệp vụ phê duyệt trước khi triển khai hoặc nghiệm thu.
- Các yêu cầu cần đối chiếu quy định chuyên ngành hoặc nhà cung cấp phải được xác nhận riêng; tài liệu này không xác nhận tuân thủ pháp lý hay chứng nhận tích hợp.

## 10. Điều kiện hoàn thành bộ yêu cầu

- Chủ nghiệp vụ duyệt 7 main flow (5 nghiệp vụ và 2 AI), các nhánh lỗi và các mã ACC-AC tương ứng.
- Thiết kế màn hình, API và dữ liệu phải truy vết về mã FR/MF; các trường hợp chưa hỗ trợ được ghi nhận rõ.
- Nghiệm thu phải có dữ liệu mẫu, kết quả mong đợi, bằng chứng phân quyền, chống trùng và xử lý lỗi; mô tả yêu cầu không thay thế bằng chứng kiểm thử.

<!-- ERP_AI_AUDIT_V2 -->

## 11. Phần mềm tham khảo, phạm vi và hiện trạng

**Phạm vi phải triển khai:** 5 luồng nghiệp vụ gốc với hợp đồng RQ-CORE ở mục 12 và đúng 2 chức năng AI tự build model ở mục 13; phải chạy end-to-end trên dữ liệu/nguồn có quyền, không chỉ CRUD. Các policy chưa chốt không được tự đặt để lấp chỗ trống.

**Hiện trạng 15/12/2026:** đã có [tính năng mẫu có chú thích](Examples/README.md), [workflow](Examples/Workflow.php), bản nháp có revision/ACL/audit và kiểm tra qua queue tại `/modules/accounting/examples`. Đây là vùng đào tạo `training_*`, chưa phải triển khai đủ 5 luồng nghiệp vụ thật hoặc hai model tự huấn luyện. Tài liệu yêu cầu không phải biên bản nghiệm thu.

| Yêu cầu / luồng nền | Phần mềm và dẫn chứng cụ thể | Cách sử dụng và giới hạn |
| --- | --- | --- |
| ACC-FR-01 / ACC-MF-01 | [Odoo 18: Accounting cheat sheet](https://www.odoo.com/documentation/18.0/applications/finance/accounting/get_started/cheat_sheet.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-01 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| ACC-FR-02 / ACC-MF-02 | [Odoo 18: Customer invoices](https://www.odoo.com/documentation/18.0/applications/finance/accounting/customer_invoices.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-02 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| ACC-FR-03 / ACC-MF-03 | [Odoo 18: Payments](https://www.odoo.com/documentation/18.0/applications/finance/accounting/payments.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-03 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| ACC-FR-04 / ACC-MF-04 | [Odoo 18: Bank reconciliation](https://www.odoo.com/documentation/18.0/applications/finance/accounting/bank/reconciliation.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-04 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| ACC-FR-05 / ACC-MF-05 | [Odoo 18: Year-end closing](https://www.odoo.com/documentation/18.0/applications/finance/accounting/reporting/year_end.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-05 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |

**Các điểm phải có xác nhận G0:** Sơ đồ tài khoản, chuẩn kế toán/thuế áp dụng, hạn mức và tách người lập–duyệt, precision/tolerance và quyền mở lại kỳ. Không mặc định quy trình duyệt của doanh nghiệp là chức năng đã được chứng minh bởi trang hạch toán Odoo.

Nguồn/cảnh báo vòng đời được quản lý tại [REFERENCE_SOURCES.md](../../REFERENCE_SOURCES.md). Các nguồn chỉ là mục lục không được dùng làm bằng chứng cho approval, công thức hoặc chính sách chi tiết. Với phần chuyển thể từ phần mềm khác, chỉ kế thừa hành vi đã nêu, không tuyên bố target giống toàn bộ sản phẩm.

## 12. RQ nghiệp vụ làm rõ độ sâu triển khai

Mỗi dòng là hợp đồng bổ sung bắt buộc cho MF tương ứng. Dữ liệu/khóa/version phải có trong thiết kế; mẫu số dưới đây là dữ liệu kiểm tra, không phải định mức doanh nghiệp. Áp dụng transaction, idempotency, ACL và audit theo hướng dẫn custom.

| Mã RQ / main flow | Input và đối tượng cần thiết kế | Ràng buộc và logic phải hiện thực | Tình huống nghiệm thu bổ sung |
| --- | --- | --- | --- |
| ACC-RQ-CORE-01 / ACC-MF-01 | Ngày hạch toán, đơn vị, tiền tệ, dòng Nợ/Có và chứng từ nguồn. | Cân đối theo precision; kiểm tra kỳ và phiên bản khi ghi sổ, cấp số trong transaction. | Hai lần duyệt cùng bản nháp chỉ ghi một bút toán; lệch 0,01 vượt tolerance đã duyệt phải bị chặn. |
| ACC-RQ-CORE-02 / ACC-MF-02 | Invoice ID/version, đối tượng, tài khoản, kỳ và cấu hình thuế đã chốt. | Khóa duy nhất nguồn–phiên bản; nhận lại sự kiện không nhân đôi công nợ. | Gửi cùng sự kiện ba lần và kiểm tra sổ chỉ phát sinh một lần; sửa nguồn đã ghi sổ phải đi qua điều chỉnh. |
| ACC-RQ-CORE-03 / ACC-MF-03 | Khoản phải trả, phần còn mở, lệnh chi và người duyệt. | Không phân bổ vượt số dư; quyền lập/duyệt và hạn mức là policy cần xác nhận. | Hai người cùng phân bổ phần còn lại: chỉ một giao dịch thành công, tổng phân bổ không vượt công nợ. |
| ACC-RQ-CORE-04 / ACC-MF-04 | Statement line ID, ledger IDs, ngày, tiền tệ và phí. | Hỗ trợ unmatched/partial/group match; validator tiền độc lập model. | Một khoản thu cho hai hóa đơn và một khoản phí: số dư từng dòng đối chiếu được, lỗi giữa bước không ghi dở. |
| ACC-RQ-CORE-05 / ACC-MF-05 | Kỳ, checklist đối soát, snapshot sổ và người khóa. | Kiểm tra lại trạng thái kỳ trong transaction; số liệu báo cáo truy về bút toán. | Yêu cầu ghi sổ đến đồng thời lúc khóa kỳ không lọt qua; báo cáo cùng snapshot cho cùng kết quả. |

Không đạt nếu chỉ có tạo/sửa/xóa bảng: phải trình diễn từng điều kiện trên, cập nhật trạng thái và tích hợp với hồ sơ nguồn thực; chỗ tích hợp chưa có phải ghi pending và không tự đánh dấu thành công bằng mock. Mock chỉ dùng ở kiểm thử hợp đồng, không dùng để tuyên bố end-to-end hoàn tất.

## 13. Hai chức năng AI bắt buộc do sinh viên tự build model

Áp dụng toàn bộ [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md): tự huấn luyện/fine-tune tham số, có checkpoint, hai baseline, hai ablation, data split chống leakage, metric/slices/CI, 30 ca tích hợp cho mỗi chức năng và vận hành nội bộ. Các ngưỡng là yêu cầu đề bài chưa có kết quả đo; chỉ được điều chỉnh qua G0 trước train.

### 13.1. ACC-AI-01 — Xếp hạng phương án đối soát ngân hàng

- **Yêu cầu chức năng:** ACC-FR-06; main flow ACC-MF-06; nghiệm thu ACC-AC-06.
- **Phần mềm và dẫn chứng:** [BC-RECON: Microsoft Dynamics 365 Business Central — Reconcile bank accounts with Copilot](https://learn.microsoft.com/en-us/dynamics365/business-central/bank-reconciliation-with-copilot).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| ACC-AI-01-RQ-01 — Dữ liệu và nhãn | **Input:** Dòng sao kê: ngày, tiền tệ, số tiền, diễn giải; bút toán còn mở và phân bổ trước thời điểm đối soát. **Target/ground truth:** Nhóm dòng sao kê–bút toán đã được kế toán xác nhận; có nhãn không có cặp đúng. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| ACC-AI-01-RQ-02 — Model phải tự học | Huấn luyện pairwise/listwise ranker từ đặc trưng số/ngày và encoder diễn giải; sinh ứng viên một–một, một–nhiều có giới hạn rồi xếp hạng. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| ACC-AI-01-RQ-03 — Quy mô và split | Sàn: 500 contexts, 2.000 candidates, 5.000 cặp có nhãn, 100 contexts test và ≥30% hard negatives. Group split theo nguồn query/context và thực thể; recommendation dùng chronological holdout theo user/session; không để cùng giao dịch/tài liệu/paraphrase xuất hiện ở hai tập. Đánh giá thêm cold-start/no-match; công bố candidate pool. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| ACC-AI-01-RQ-04 — Output và giải thích | Top-3 nhóm ứng viên với ledger_ids, score, chênh lệch tiền/ngày và lý do dựa dữ liệu. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| ACC-AI-01-RQ-05 — Độ khó bắt buộc | Phí ngân hàng; cùng số tiền khác khách; gộp nhiều hóa đơn; sai tiền tệ; chưa có bút toán. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| ACC-AI-01-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Exact amount/date + fuzzy text; ranker tuyến tính. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| ACC-AI-01-RQ-07 — Chất lượng định lượng | Nhóm metric **Ranking / semantic search**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| ACC-AI-01-RQ-08 — Gắn vào nghiệp vụ | ACC-MF-04: chỉ tạo đề nghị ghép, kế toán duyệt; validator số dư/tiền tệ chặn ghép quá phần còn mở. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| ACC-AI-01-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| ACC-AI-01-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ ACC-FR-06 → ACC-MF-06 → ACC-AC-06 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### ACC-MF-06 — Xếp hạng phương án đối soát ngân hàng

- **Tác nhân chính:** Kế toán viên và kế toán trưởng trong phạm vi đơn vị được giao; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại ACC-MF-04; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** ACC-FR-06, toàn bộ ACC-AI-01-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Dòng sao kê: ngày, tiền tệ, số tiền, diễn giải.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Nhóm dòng sao kê–bút toán đã được kế toán xác nhận; có nhãn không có cặp đúng.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Huấn luyện pairwise/listwise ranker từ đặc trưng số/ngày và encoder diễn giải; sinh ứng viên một–một, một–nhiều có giới hạn rồi xếp hạng.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Top-3 nhóm ứng viên với ledger_ids, score, chênh lệch tiền/ngày và lý do dựa dữ liệu; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: ACC-MF-04: chỉ tạo đề nghị ghép, kế toán duyệt; validator số dư/tiền tệ chặn ghép quá phần còn mở.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Phí ngân hàng; cùng số tiền khác khách; gộp nhiều hóa đơn; sai tiền tệ; chưa có bút toán; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận ACC-AC-06:** đáp ứng mười RQ của ACC-AI-01, ngưỡng nhóm Ranking / semantic search đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.

### 13.2. ACC-AI-02 — Dự báo dòng tiền theo đơn vị và kịch bản

- **Yêu cầu chức năng:** ACC-FR-07; main flow ACC-MF-07; nghiệm thu ACC-AC-07.
- **Phần mềm và dẫn chứng:** [D365-CASH: Microsoft Dynamics 365 Finance — Cash forecast](https://learn.microsoft.com/en-us/dynamics365/finance/finance-insights/cash-flow-forecast-intro).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| ACC-AI-02-RQ-01 — Dữ liệu và nhãn | **Input:** Dòng thu/chi theo tuần, hóa đơn mở, hạn thanh toán và số dư tại ngày chốt; lịch thu chỉ dùng thông tin đã biết. **Target/ground truth:** Tổng thu, chi và số dư thực tế của từng tuần tương lai; không dùng hóa đơn được tạo sau ngày dự báo. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| ACC-AI-02-RQ-02 — Model phải tự học | Huấn luyện mô hình đa chuỗi có biến ngoại sinh và quantile loss, dự báo thu/chi riêng rồi đối chiếu số dư. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| ACC-AI-02-RQ-03 — Quy mô và split | Sàn: 20 chuỗi × 104 mốc tuần hoặc tương đương hai mùa; ba rolling folds và ≥12 mốc test cuối. As-of feature snapshot; ba rolling-origin folds và tập test cuối, không random split; normalize/fit trên train, đo từng horizon và từng nhóm chuỗi. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| ACC-AI-02-RQ-04 — Output và giải thích | Forecast 4/8/12 tuần, p10/p50/p90, phiên bản dữ liệu và so sánh kế hoạch–thực tế. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| ACC-AI-02-RQ-05 — Độ khó bắt buộc | Khách trả một phần; kỳ nghỉ; khoản lớn không lặp; thiếu lịch sử; thay đổi kỳ kế toán. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| ACC-AI-02-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Seasonal naive và kế hoạch thu/chi theo ngày đến hạn. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| ACC-AI-02-RQ-07 — Chất lượng định lượng | Nhóm metric **Forecast**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| ACC-AI-02-RQ-08 — Gắn vào nghiệp vụ | ACC-MF-05: kịch bản trên snapshot, không tạo bút toán và không tự sửa sổ. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| ACC-AI-02-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| ACC-AI-02-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ ACC-FR-07 → ACC-MF-07 → ACC-AC-07 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### ACC-MF-07 — Dự báo dòng tiền theo đơn vị và kịch bản

- **Tác nhân chính:** Kế toán viên và kế toán trưởng trong phạm vi đơn vị được giao; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại ACC-MF-05; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** ACC-FR-07, toàn bộ ACC-AI-02-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Dòng thu/chi theo tuần, hóa đơn mở, hạn thanh toán và số dư tại ngày chốt.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Tổng thu, chi và số dư thực tế của từng tuần tương lai; không dùng hóa đơn được tạo sau ngày dự báo.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Huấn luyện mô hình đa chuỗi có biến ngoại sinh và quantile loss, dự báo thu/chi riêng rồi đối chiếu số dư.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Forecast 4/8/12 tuần, p10/p50/p90, phiên bản dữ liệu và so sánh kế hoạch–thực tế; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: ACC-MF-05: kịch bản trên snapshot, không tạo bút toán và không tự sửa sổ.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Khách trả một phần; kỳ nghỉ; khoản lớn không lặp; thiếu lịch sử; thay đổi kỳ kế toán; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận ACC-AC-07:** đáp ứng mười RQ của ACC-AI-02, ngưỡng nhóm Forecast đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.
