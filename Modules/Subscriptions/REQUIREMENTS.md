# Bộ yêu cầu phân hệ Gói đăng ký (Subscriptions)

> **BẮT BUỘC ĐỌC TRƯỚC KHI LÀM:** [Hướng dẫn kỹ thuật custom ERP.Core](../../CUSTOMIZATION_GUIDE.md). Phải khai báo thay đổi, nguồn nghiệp vụ và mã FR/MF/AC trước khi code. Thành viên commit trên fork; **chỉ Leader được ghi/tích hợp vào repo gốc**.

> **Bắt buộc bổ sung:** [Chuẩn AI tự build model](../../AI_REQUIREMENTS_STANDARD.md), [nguồn phần mềm](../../REFERENCE_SOURCES.md) và [hiện trạng triển khai](../../IMPLEMENTATION_AUDIT.md). CRUD hoặc hai nút gọi model tải sẵn không đạt nghiệm thu.

> **Đọc code mẫu trước khi sửa:** [Hướng dẫn thực hành 24 module](../../STUDENT_EXAMPLES.md) và [chú thích riêng của phân hệ](Examples/README.md).

- Phiên bản tài liệu: 2.0, rà soát ngày 15/12/2026 (bản đầu 14/12/2026).
- Trạng thái: Dự thảo yêu cầu nghiệp vụ; dùng để thống nhất phạm vi và thiết kế, không xác nhận tính năng đã triển khai.
- Mã yêu cầu: SUB; nơi lưu: Modules/Subscriptions/REQUIREMENTS.md.

## 1. Mục tiêu và phạm vi

Quản lý hợp đồng định kỳ, chu kỳ thu phí, gia hạn, thay gói và ngừng dịch vụ; đối soát với hóa đơn và quyền sử dụng.

Năm luồng ở mục 6 và hai luồng AI ở mục 13 là phạm vi chức năng bắt buộc; mục 12 làm rõ hợp đồng dữ liệu và độ khó của từng luồng gốc. Dữ liệu nghiệp vụ thuộc doanh nghiệp/đơn vị được cấp quyền; mã định danh phải truy vết được về hồ sơ nguồn.

## 2. Căn cứ và truy vết nguồn

- Đặc tả ERP.Core, mục 4: xác định phân hệ và phạm vi nghiệp vụ; mục 5–7: module, phân quyền, dữ liệu và triển khai.
- Phiếu Phieu_SP27SE047.docx, mục 3.2(c), 3.2(d), 3.2(f): tham khảo cách tách tác nhân, yêu cầu chức năng, phi chức năng, tính nhất quán và đầu ra.
- Phiếu đăng ký mô tả Cronks; không coi nghiệp vụ game/IoT hoặc stack trong phiếu là yêu cầu ERP. Phạm vi ERP được đối chiếu thêm phần mềm chính thức tại mục 11/13. Quy tắc doanh nghiệp chưa có căn cứ phải chốt ở G0, không được tự hiện thực như nghiệp vụ mặc định.
- Xem [nguồn, quy ước và mục lục chung](../../REQUIREMENTS.md).

## 3. Tác nhân và phân quyền

| Tác nhân | Quyền và phạm vi |
| --- | --- |
| Nhân viên hợp đồng | Tạo và theo dõi gói/hợp đồng. |
| Khách hàng | Xem và yêu cầu thay đổi hợp đồng của mình. |
| Người duyệt/Kế toán | Duyệt thay đổi và đối soát thu phí. |

Mọi thao tác được kiểm tra quyền tại máy chủ, kể cả mở trực tiếp đường dẫn, tải file, xuất báo cáo và tác vụ nền. Tắt phân hệ phải chặn truy cập mới; tác vụ đang xử lý phải có trạng thái truy vết.

## 4. Dữ liệu và vòng đời nghiệp vụ

| Hồ sơ/dữ liệu | Thông tin tối thiểu | Trạng thái hoặc vòng đời |
| --- | --- | --- |
| Gói dịch vụ | Quyền lợi, giá, chu kỳ, điều kiện | Nháp → Hiệu lực → Ngừng bán |
| Hợp đồng | Khách, gói, ngày bắt đầu/kết thúc, phiên bản điều khoản | Nháp → Chờ xác nhận → Hoạt động → Tạm dừng/Kết thúc |
| Kỳ thu phí | Hợp đồng, khoảng kỳ, số tiền, hóa đơn | Dự kiến → Đã lập hóa đơn → Đã thu/Quá hạn |

Các nhánh hủy, từ chối hoặc điều chỉnh phải giữ lý do và liên kết bản gốc. Chuyển trạng thái đã xác nhận cần kiểm tra phiên bản hồ sơ để tránh ghi đè thay đổi đồng thời.

## 5. Yêu cầu chức năng và quy tắc

| Mã | Yêu cầu | Luồng truy vết |
| --- | --- | --- |
| SUB-FR-01 | Hệ thống phải hỗ trợ thiết lập gói dịch vụ định kỳ. Gói có phiên bản và thời điểm áp dụng. | SUB-MF-01 |
| SUB-FR-02 | Hệ thống phải hỗ trợ ký và kích hoạt hợp đồng đăng ký. Hợp đồng hoạt động có lịch kỳ và căn cứ xác nhận. | SUB-MF-02 |
| SUB-FR-03 | Hệ thống phải hỗ trợ tạo hóa đơn và theo dõi thu theo kỳ. Kỳ thu phí truy được hóa đơn và kết quả. | SUB-MF-03 |
| SUB-FR-04 | Hệ thống phải hỗ trợ thay gói hoặc tạm dừng hợp đồng. Thay đổi có hiệu lực được truy vết theo phiên bản. | SUB-MF-04 |
| SUB-FR-05 | Hệ thống phải hỗ trợ gia hạn hoặc kết thúc đăng ký. Hợp đồng được gia hạn hoặc kết thúc với quyền phù hợp. | SUB-MF-05 |
| SUB-FR-06 | Hệ thống phải hỗ trợ dự đoán nguy cơ không gia hạn theo cửa sổ bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | SUB-MF-06 |
| SUB-FR-07 | Hệ thống phải hỗ trợ xếp hạng gói nâng cấp phù hợp lịch sử sử dụng bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | SUB-MF-07 |

1. Mỗi hợp đồng–kỳ thu phí chỉ phát sinh một nghĩa vụ hợp lệ cho cùng loại thu.
2. Đổi gói phải có ngày hiệu lực và quy tắc tính phần chênh lệch đã duyệt.
3. Không tự động trừ tiền khi chưa có cơ chế ủy quyền thanh toán được xác nhận riêng.

## 6. Main flows

### SUB-MF-01 — Thiết lập gói dịch vụ định kỳ

- **Tác nhân chính:** Nhân viên hợp đồng, Người duyệt.
- **Kích hoạt:** Cần công bố gói mới.
- **Tiền điều kiện:** Có chính sách dịch vụ và giá.
- **Yêu cầu liên quan:** SUB-FR-01.

**Luồng chính**

1. Nhập tên gói và quyền lợi.
2. Chọn chu kỳ, giá và điều kiện gia hạn.
3. Khai báo giới hạn và chính sách tạm dừng.
4. Duyệt phiên bản cấu hình gói.
5. Công bố để lập hợp đồng mới.

**Hậu điều kiện:** Gói có phiên bản và thời điểm áp dụng.

**Nhánh thay thế và ngoại lệ**

- Thiếu điều kiện thu phí: giữ nháp.
- Thay giá: tạo phiên bản, không đổi hợp đồng cũ ngầm.

**Tiêu chí chấp nhận SUB-AC-01:** Hợp đồng hiện hành giữ đúng điều khoản đã chốt.

### SUB-MF-02 — Ký và kích hoạt hợp đồng đăng ký

- **Tác nhân chính:** Nhân viên, Khách hàng.
- **Kích hoạt:** Khách đăng ký dịch vụ.
- **Tiền điều kiện:** Có gói hiệu lực và khách đã xác minh.
- **Yêu cầu liên quan:** SUB-FR-02.

**Luồng chính**

1. Chọn gói và thông tin khách.
2. Chốt thời hạn, chu kỳ và điều kiện.
3. Ghi nhận xác nhận/ký theo quy trình.
4. Kiểm tra điều kiện kích hoạt như khoản thu đầu.
5. Kích hoạt quyền và lịch thu phí.

**Hậu điều kiện:** Hợp đồng hoạt động có lịch kỳ và căn cứ xác nhận.

**Nhánh thay thế và ngoại lệ**

- Chưa đạt điều kiện kích hoạt: giữ chờ.
- Yêu cầu lặp: trả hợp đồng đã tạo.

**Tiêu chí chấp nhận SUB-AC-02:** Không cấp quyền hoạt động khi điều kiện kích hoạt bắt buộc chưa đạt.

### SUB-MF-03 — Tạo hóa đơn và theo dõi thu theo kỳ

- **Tác nhân chính:** Hệ thống, Kế toán.
- **Kích hoạt:** Tác vụ lịch chạy đến kỳ.
- **Tiền điều kiện:** Hợp đồng hoạt động và đến mốc thu.
- **Yêu cầu liên quan:** SUB-FR-03.

**Luồng chính**

1. Xác định kỳ chưa được xử lý.
2. Kiểm tra tạm dừng và điều khoản hiệu lực.
3. Tính phần phải thu theo quy tắc.
4. Gửi yêu cầu hóa đơn có mã kỳ duy nhất.
5. Nhận kết quả và cập nhật đã thu/quá hạn.

**Hậu điều kiện:** Kỳ thu phí truy được hóa đơn và kết quả.

**Nhánh thay thế và ngoại lệ**

- Tác vụ chạy lại: không tạo hóa đơn trùng.
- Hóa đơn lỗi: giữ kỳ chờ và cho thử lại.

**Tiêu chí chấp nhận SUB-AC-03:** Chạy lịch hai lần vẫn chỉ có một hóa đơn cho cùng kỳ và loại phí.

### SUB-MF-04 — Thay gói hoặc tạm dừng hợp đồng

- **Tác nhân chính:** Khách hàng, Nhân viên, Người duyệt.
- **Kích hoạt:** Có yêu cầu thay gói/tạm dừng.
- **Tiền điều kiện:** Hợp đồng cho phép thay đổi theo chính sách.
- **Yêu cầu liên quan:** SUB-FR-04.

**Luồng chính**

1. Ghi yêu cầu và ngày hiệu lực.
2. Đối chiếu kỳ đã lập hóa đơn và quyền đang dùng.
3. Tính chênh lệch hoặc khoảng được tạm dừng.
4. Trình duyệt và xác nhận với khách.
5. Lưu điều khoản mới, cập nhật quyền/lịch kỳ sau.

**Hậu điều kiện:** Thay đổi có hiệu lực được truy vết theo phiên bản.

**Nhánh thay thế và ngoại lệ**

- Ngày hồi tố ảnh hưởng hóa đơn: chuyển điều chỉnh riêng.
- Điều kiện không cho phép: từ chối có lý do.

**Tiêu chí chấp nhận SUB-AC-04:** Thay gói không ghi đè hóa đơn kỳ đã chốt.

### SUB-MF-05 — Gia hạn hoặc kết thúc đăng ký

- **Tác nhân chính:** Nhân viên, Khách hàng.
- **Kích hoạt:** Đến mốc gia hạn/kết thúc.
- **Tiền điều kiện:** Sắp hết hạn hoặc có yêu cầu kết thúc.
- **Yêu cầu liên quan:** SUB-FR-05.

**Luồng chính**

1. Rà soát thời hạn và công nợ.
2. Thông báo phương án gia hạn theo kênh cho phép.
3. Ghi quyết định và điều khoản kỳ mới.
4. Xử lý nghĩa vụ còn lại hoặc thu hồi quyền.
5. Chốt hợp đồng và lưu lịch sử.

**Hậu điều kiện:** Hợp đồng được gia hạn hoặc kết thúc với quyền phù hợp.

**Nhánh thay thế và ngoại lệ**

- Khách chưa đồng ý gia hạn: không tự thu ngoài điều khoản.
- Còn công nợ: giữ nghĩa vụ đối soát sau kết thúc.

**Tiêu chí chấp nhận SUB-AC-05:** Kết thúc hợp đồng không xóa công nợ hoặc lịch sử sử dụng.

## 7. Tích hợp liên phân hệ

| Phân hệ liên quan | Hợp đồng nghiệp vụ và trách nhiệm dữ liệu |
| --- | --- |
| Invoicing | Lập hóa đơn theo kỳ và nhận trạng thái thanh toán. |
| CRM / Sales | Nhận khách hàng và điều khoản đã bán. |
| Dashboard / Helpdesk | Cung cấp gia hạn, quá hạn và quyền dịch vụ theo hợp đồng. |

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

- Kiểm thử cuối tháng, năm nhuận và chạy lịch thu phí lặp.
- Đối chiếu quyền sử dụng với các lần tạm dừng, hết hạn và gia hạn.

## 9. Giả định, giới hạn và điểm cần chốt

- Cần chốt cách tính chênh lệch, tự gia hạn và xử lý quá hạn.
- Thu tiền tự động và cổng cấp phép ngoài ERP cần hợp đồng tích hợp riêng.
- Các ngưỡng, biểu mẫu, chính sách và phân quyền chi tiết cần chủ nghiệp vụ phê duyệt trước khi triển khai hoặc nghiệm thu.
- Các yêu cầu cần đối chiếu quy định chuyên ngành hoặc nhà cung cấp phải được xác nhận riêng; tài liệu này không xác nhận tuân thủ pháp lý hay chứng nhận tích hợp.

## 10. Điều kiện hoàn thành bộ yêu cầu

- Chủ nghiệp vụ duyệt 7 main flow (5 nghiệp vụ và 2 AI), các nhánh lỗi và các mã SUB-AC tương ứng.
- Thiết kế màn hình, API và dữ liệu phải truy vết về mã FR/MF; các trường hợp chưa hỗ trợ được ghi nhận rõ.
- Nghiệm thu phải có dữ liệu mẫu, kết quả mong đợi, bằng chứng phân quyền, chống trùng và xử lý lỗi; mô tả yêu cầu không thay thế bằng chứng kiểm thử.

<!-- ERP_AI_AUDIT_V2 -->

## 11. Phần mềm tham khảo, phạm vi và hiện trạng

**Phạm vi phải triển khai:** 5 luồng nghiệp vụ gốc với hợp đồng RQ-CORE ở mục 12 và đúng 2 chức năng AI tự build model ở mục 13; phải chạy end-to-end trên dữ liệu/nguồn có quyền, không chỉ CRUD. Các policy chưa chốt không được tự đặt để lấp chỗ trống.

**Hiện trạng 15/12/2026:** đã có [tính năng mẫu có chú thích](Examples/README.md), [workflow](Examples/Workflow.php), bản nháp có revision/ACL/audit và kiểm tra qua queue tại `/modules/subscriptions/examples`. Đây là vùng đào tạo `training_*`, chưa phải triển khai đủ 5 luồng nghiệp vụ thật hoặc hai model tự huấn luyện. Tài liệu yêu cầu không phải biên bản nghiệm thu.

| Yêu cầu / luồng nền | Phần mềm và dẫn chứng cụ thể | Cách sử dụng và giới hạn |
| --- | --- | --- |
| SUB-FR-01 / SUB-MF-01 | [Odoo 18: Subscriptions](https://www.odoo.com/documentation/18.0/applications/sales/subscriptions.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-01 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| SUB-FR-02 / SUB-MF-02 | [Odoo 18: Subscriptions](https://www.odoo.com/documentation/18.0/applications/sales/subscriptions.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-02 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| SUB-FR-03 / SUB-MF-03 | [Odoo 18: Scheduled actions](https://www.odoo.com/documentation/18.0/applications/sales/subscriptions/scheduled_actions.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-03 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| SUB-FR-04 / SUB-MF-04 | [Odoo 18: Upsell subscriptions](https://www.odoo.com/documentation/18.0/applications/sales/subscriptions/upselling.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-04 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| SUB-FR-05 / SUB-MF-05 | [Odoo 18: Renew subscriptions](https://www.odoo.com/documentation/18.0/applications/sales/subscriptions/renewals.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-05 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |

**Các điểm phải có xác nhận G0:** Grace window, proration giữa kỳ, tạm dừng so với churn, consent theo dõi usage và eligibility gói. Số ngày trong ví dụ Contoso không phải policy ERP.Core.

Nguồn/cảnh báo vòng đời được quản lý tại [REFERENCE_SOURCES.md](../../REFERENCE_SOURCES.md). Các nguồn chỉ là mục lục không được dùng làm bằng chứng cho approval, công thức hoặc chính sách chi tiết. Với phần chuyển thể từ phần mềm khác, chỉ kế thừa hành vi đã nêu, không tuyên bố target giống toàn bộ sản phẩm.

## 12. RQ nghiệp vụ làm rõ độ sâu triển khai

Mỗi dòng là hợp đồng bổ sung bắt buộc cho MF tương ứng. Dữ liệu/khóa/version phải có trong thiết kế; mẫu số dưới đây là dữ liệu kiểm tra, không phải định mức doanh nghiệp. Áp dụng transaction, idempotency, ACL và audit theo hướng dẫn custom.

| Mã RQ / main flow | Input và đối tượng cần thiết kế | Ràng buộc và logic phải hiện thực | Tình huống nghiệm thu bổ sung |
| --- | --- | --- | --- |
| SUB-RQ-CORE-01 / SUB-MF-01 | Plan/version, billing cycle, price, entitlements và validity. | Không sửa giá lịch sử; chu kỳ và làm tròn theo policy có căn cứ. | Đổi giá gói không đổi invoice kỳ cũ; gói hết hiệu lực không nhận đăng ký mới. |
| SUB-RQ-CORE-02 / SUB-MF-02 | Customer, plan version, start/end và điều kiện chấp thuận. | Activation có idempotency; quyền lợi theo trạng thái hợp đồng đã xác nhận. | Hai callback kích hoạt cùng giao dịch tạo một subscription, không nhân đôi quyền lợi. |
| SUB-RQ-CORE-03 / SUB-MF-03 | Subscription, billing-period key, invoice và collection status. | Unique subscription–period; kỳ lỗi retry có truy vết, không tạo invoice mới vô hạn. | Scheduler cùng chạy hai worker chỉ lập một hóa đơn cho kỳ. |
| SUB-RQ-CORE-04 / SUB-MF-04 | Plan change, effective date, usage và price/proration policy. | Chốt xử lý giữa kỳ và hiệu lực; recommendation không được thay plan trực tiếp. | Đổi gói giữa kỳ có preview phí và quyền lợi; từ chối preview không làm đổi hợp đồng. |
| SUB-RQ-CORE-05 / SUB-MF-05 | Renewal/cancel intent, grace window, outstanding invoices và reason. | Hủy, hết hạn, tạm dừng, chuyển gói phân biệt; churn label theo định nghĩa duyệt. | Thanh toán trễ rồi gia hạn không bị coi churn nếu còn grace window; quyền lợi thu hồi đúng mốc. |

Không đạt nếu chỉ có tạo/sửa/xóa bảng: phải trình diễn từng điều kiện trên, cập nhật trạng thái và tích hợp với hồ sơ nguồn thực; chỗ tích hợp chưa có phải ghi pending và không tự đánh dấu thành công bằng mock. Mock chỉ dùng ở kiểm thử hợp đồng, không dùng để tuyên bố end-to-end hoàn tất.

## 13. Hai chức năng AI bắt buộc do sinh viên tự build model

Áp dụng toàn bộ [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md): tự huấn luyện/fine-tune tham số, có checkpoint, hai baseline, hai ablation, data split chống leakage, metric/slices/CI, 30 ca tích hợp cho mỗi chức năng và vận hành nội bộ. Các ngưỡng là yêu cầu đề bài chưa có kết quả đo; chỉ được điều chỉnh qua G0 trước train.

### 13.1. SUB-AI-01 — Dự đoán nguy cơ không gia hạn theo cửa sổ

- **Yêu cầu chức năng:** SUB-FR-06; main flow SUB-MF-06; nghiệm thu SUB-AC-06.
- **Phần mềm và dẫn chứng:** [D365-CHURN: Microsoft Dynamics 365 Customer Insights – Data — Subscription churn prediction sample guide](https://learn.microsoft.com/en-us/dynamics365/customer-insights/data/sample-guide-predict-subscription-churn).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| SUB-AI-01-RQ-01 — Dữ liệu và nhãn | **Input:** Subscription snapshot, kỳ phí, lịch sử gia hạn/thanh toán và mức sử dụng trước ngày chấm. **Target/ground truth:** Gia hạn / không gia hạn sau grace window đã xác nhận; trường hợp chưa đủ quan sát bị censor. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| SUB-AI-01-RQ-02 — Model phải tự học | Huấn luyện calibrated churn classifier hoặc survival model; không dùng lý do hủy được nhập sau cutoff. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| SUB-AI-01-RQ-03 — Quy mô và split | Sàn: 2.000 đối tượng độc lập; phân bố lớp và positive/test tối thiểu theo DATA-04. Group theo đối tượng nguồn; task có kết quả tương lai phải split theo thời gian và đủ horizon, loại/censor mẫu chưa đủ quan sát; report rare/unknown/cold-start slices. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| SUB-AI-01-RQ-04 — Output và giải thích | P(churn), horizon, ngày hết hiệu lực dự báo và yếu tố ảnh hưởng. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| SUB-AI-01-RQ-05 — Độ khó bắt buộc | Gói mới; chuyển gói không phải churn; tạm dừng; thanh toán trễ nhưng gia hạn; tài khoản mới. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| SUB-AI-01-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Logistic regression/RFM với cùng cửa sổ. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| SUB-AI-01-RQ-07 — Chất lượng định lượng | Nhóm metric **Classification**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| SUB-AI-01-RQ-08 — Gắn vào nghiệp vụ | SUB-MF-05: ưu tiên rà soát gia hạn, không tự hủy hợp đồng hay áp ưu đãi. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| SUB-AI-01-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| SUB-AI-01-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ SUB-FR-06 → SUB-MF-06 → SUB-AC-06 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### SUB-MF-06 — Dự đoán nguy cơ không gia hạn theo cửa sổ

- **Tác nhân chính:** Nhân viên quản lý đăng ký và người có quyền quyết định gia hạn/thay gói; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại SUB-MF-05; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** SUB-FR-06, toàn bộ SUB-AI-01-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Subscription snapshot, kỳ phí, lịch sử gia hạn/thanh toán và mức sử dụng trước ngày chấm.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Gia hạn / không gia hạn sau grace window đã xác nhận; trường hợp chưa đủ quan sát bị censor.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Huấn luyện calibrated churn classifier hoặc survival model; không dùng lý do hủy được nhập sau cutoff.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm P(churn), horizon, ngày hết hiệu lực dự báo và yếu tố ảnh hưởng; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: SUB-MF-05: ưu tiên rà soát gia hạn, không tự hủy hợp đồng hay áp ưu đãi.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Gói mới; chuyển gói không phải churn; tạm dừng; thanh toán trễ nhưng gia hạn; tài khoản mới; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận SUB-AC-06:** đáp ứng mười RQ của SUB-AI-01, ngưỡng nhóm Classification đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.

### 13.2. SUB-AI-02 — Xếp hạng gói nâng cấp phù hợp lịch sử sử dụng

- **Yêu cầu chức năng:** SUB-FR-07; main flow SUB-MF-07; nghiệm thu SUB-AC-07.
- **Phần mềm và dẫn chứng:** [D365-RECO: Microsoft Dynamics 365 Commerce — Enable personalized recommendations](https://learn.microsoft.com/en-us/dynamics365/commerce/personalized-recommendations).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| SUB-AI-02-RQ-01 — Dữ liệu và nhãn | **Input:** Gói hiện tại, usage đến cutoff, catalog quyền lợi và lịch sử đổi gói/ưu tiên đã đồng ý. **Target/ground truth:** Gói được người dùng chọn sau đề nghị; giữ cả không đổi gói và gói không đủ điều kiện. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| SUB-AI-02-RQ-02 — Model phải tự học | Huấn luyện context-aware ranker theo usage và nội dung gói; ràng buộc eligibility do service kiểm tra. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| SUB-AI-02-RQ-03 — Quy mô và split | Sàn: 500 contexts, 2.000 candidates, 5.000 cặp có nhãn, 100 contexts test và ≥30% hard negatives. Group split theo nguồn query/context và thực thể; recommendation dùng chronological holdout theo user/session; không để cùng giao dịch/tài liệu/paraphrase xuất hiện ở hai tập. Đánh giá thêm cold-start/no-match; công bố candidate pool. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| SUB-AI-02-RQ-04 — Output và giải thích | Top-3 gói với quyền lợi thêm, chênh phí do pricing service và mức phù hợp. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| SUB-AI-02-RQ-05 — Độ khó bắt buộc | Usage bùng ngắn hạn; gói hết hiệu lực; chưa đủ kỳ quan sát; downgrade phù hợp hơn; không có gói đủ điều kiện. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| SUB-AI-02-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Rule threshold usage và popularity theo nhóm gói. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| SUB-AI-02-RQ-07 — Chất lượng định lượng | Nhóm metric **Ranking / semantic search**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| SUB-AI-02-RQ-08 — Gắn vào nghiệp vụ | SUB-MF-04: biến thể từ product recommendation áp cho catalog gói; người dùng xác nhận trước khi tạo yêu cầu thay gói. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| SUB-AI-02-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| SUB-AI-02-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ SUB-FR-07 → SUB-MF-07 → SUB-AC-07 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### SUB-MF-07 — Xếp hạng gói nâng cấp phù hợp lịch sử sử dụng

- **Tác nhân chính:** Nhân viên quản lý đăng ký và người có quyền quyết định gia hạn/thay gói; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại SUB-MF-04; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** SUB-FR-07, toàn bộ SUB-AI-02-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Gói hiện tại, usage đến cutoff, catalog quyền lợi và lịch sử đổi gói/ưu tiên đã đồng ý.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Gói được người dùng chọn sau đề nghị; giữ cả không đổi gói và gói không đủ điều kiện.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Huấn luyện context-aware ranker theo usage và nội dung gói; ràng buộc eligibility do service kiểm tra.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Top-3 gói với quyền lợi thêm, chênh phí do pricing service và mức phù hợp; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: SUB-MF-04: biến thể từ product recommendation áp cho catalog gói; người dùng xác nhận trước khi tạo yêu cầu thay gói.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Usage bùng ngắn hạn; gói hết hiệu lực; chưa đủ kỳ quan sát; downgrade phù hợp hơn; không có gói đủ điều kiện; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận SUB-AC-07:** đáp ứng mười RQ của SUB-AI-02, ngưỡng nhóm Ranking / semantic search đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.
