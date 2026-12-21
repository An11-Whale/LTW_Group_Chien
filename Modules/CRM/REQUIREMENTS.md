# Bộ yêu cầu phân hệ Quản trị quan hệ khách hàng (CRM)

> **BẮT BUỘC ĐỌC TRƯỚC KHI LÀM:** [Hướng dẫn kỹ thuật custom ERP.Core](../../CUSTOMIZATION_GUIDE.md). Phải khai báo thay đổi, nguồn nghiệp vụ và mã FR/MF/AC trước khi code. Thành viên commit trên fork; **chỉ Leader được ghi/tích hợp vào repo gốc**.

> **Bắt buộc bổ sung:** [Chuẩn AI tự build model](../../AI_REQUIREMENTS_STANDARD.md), [nguồn phần mềm](../../REFERENCE_SOURCES.md) và [hiện trạng triển khai](../../IMPLEMENTATION_AUDIT.md). CRUD hoặc hai nút gọi model tải sẵn không đạt nghiệm thu.

> **Đọc code mẫu trước khi sửa:** [Hướng dẫn thực hành 24 module](../../STUDENT_EXAMPLES.md) và [chú thích riêng của phân hệ](Examples/README.md).

- Phiên bản tài liệu: 2.0, rà soát ngày 15/12/2026 (bản đầu 14/12/2026).
- Trạng thái: Dự thảo yêu cầu nghiệp vụ; dùng để thống nhất phạm vi và thiết kế, không xác nhận tính năng đã triển khai.
- Mã yêu cầu: CRM; nơi lưu: Modules/CRM/REQUIREMENTS.md.

## 1. Mục tiêu và phạm vi

Theo dõi khách hàng tiềm năng, cơ hội, hoạt động chăm sóc và bàn giao bán hàng; kiểm soát trùng hồ sơ và phạm vi phụ trách.

Năm luồng ở mục 6 và hai luồng AI ở mục 13 là phạm vi chức năng bắt buộc; mục 12 làm rõ hợp đồng dữ liệu và độ khó của từng luồng gốc. Dữ liệu nghiệp vụ thuộc doanh nghiệp/đơn vị được cấp quyền; mã định danh phải truy vết được về hồ sơ nguồn.

## 2. Căn cứ và truy vết nguồn

- Đặc tả ERP.Core, mục 4: xác định phân hệ và phạm vi nghiệp vụ; mục 5–7: module, phân quyền, dữ liệu và triển khai.
- Phiếu Phieu_SP27SE047.docx, mục 3.2(c), 3.2(d), 3.2(f): tham khảo cách tách tác nhân, yêu cầu chức năng, phi chức năng, tính nhất quán và đầu ra.
- Phiếu đăng ký mô tả Cronks; không coi nghiệp vụ game/IoT hoặc stack trong phiếu là yêu cầu ERP. Phạm vi ERP được đối chiếu thêm phần mềm chính thức tại mục 11/13. Quy tắc doanh nghiệp chưa có căn cứ phải chốt ở G0, không được tự hiện thực như nghiệp vụ mặc định.
- Xem [nguồn, quy ước và mục lục chung](../../REQUIREMENTS.md).

## 3. Tác nhân và phân quyền

| Tác nhân | Quyền và phạm vi |
| --- | --- |
| Nhân viên kinh doanh | Quản lý lead và cơ hội được giao. |
| Quản lý kinh doanh | Phân công, duyệt ngoại lệ và xem pipeline của đội. |
| Nhân viên chăm sóc | Ghi hoạt động và lịch hẹn theo quyền. |

Mọi thao tác được kiểm tra quyền tại máy chủ, kể cả mở trực tiếp đường dẫn, tải file, xuất báo cáo và tác vụ nền. Tắt phân hệ phải chặn truy cập mới; tác vụ đang xử lý phải có trạng thái truy vết.

## 4. Dữ liệu và vòng đời nghiệp vụ

| Hồ sơ/dữ liệu | Thông tin tối thiểu | Trạng thái hoặc vòng đời |
| --- | --- | --- |
| Lead | Tên, nguồn, liên hệ, người phụ trách, nhu cầu | Mới → Đã liên hệ → Đủ điều kiện/Không phù hợp |
| Khách hàng/Cơ hội | Định danh khách, nhu cầu, giá trị dự kiến, giai đoạn | Khảo sát → Đề xuất → Đàm phán → Thắng/Thua |
| Hoạt động | Người thực hiện, lịch, nội dung, kết quả | Dự kiến → Hoàn thành/Hủy |

Các nhánh hủy, từ chối hoặc điều chỉnh phải giữ lý do và liên kết bản gốc. Chuyển trạng thái đã xác nhận cần kiểm tra phiên bản hồ sơ để tránh ghi đè thay đổi đồng thời.

## 5. Yêu cầu chức năng và quy tắc

| Mã | Yêu cầu | Luồng truy vết |
| --- | --- | --- |
| CRM-FR-01 | Hệ thống phải hỗ trợ tiếp nhận và phân công lead. Lead có nguồn và người chịu trách nhiệm. | CRM-MF-01 |
| CRM-FR-02 | Hệ thống phải hỗ trợ đánh giá lead và tạo cơ hội. Lead chuyển trạng thái và cơ hội có nguồn rõ ràng. | CRM-MF-02 |
| CRM-FR-03 | Hệ thống phải hỗ trợ quản lý pipeline và giai đoạn cơ hội. Pipeline phản ánh giai đoạn và giá trị dự kiến hiện hành. | CRM-MF-03 |
| CRM-FR-04 | Hệ thống phải hỗ trợ lập và hoàn thành hoạt động chăm sóc. Hoạt động và kết quả được liên kết khách hàng. | CRM-MF-04 |
| CRM-FR-05 | Hệ thống phải hỗ trợ bàn giao cơ hội cho báo giá và hợp nhất hồ sơ. Hồ sơ khách thống nhất, báo giá truy được cơ hội. | CRM-MF-05 |
| CRM-FR-06 | Hệ thống phải hỗ trợ chấm xác suất chuyển đổi lead theo snapshot bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | CRM-MF-06 |
| CRM-FR-07 | Hệ thống phải hỗ trợ phát hiện lead/khách trùng có sai khác thông tin bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | CRM-MF-07 |

1. Kiểm tra trùng theo định danh đã chốt; không gộp chỉ vì trùng tên.
2. Thắng cơ hội cần căn cứ; không tự coi là đã có doanh thu hoặc đã thu tiền.
3. Dữ liệu liên hệ và lịch sử khách hàng chỉ hiển thị theo quyền sở hữu/đội.

## 6. Main flows

### CRM-MF-01 — Tiếp nhận và phân công lead

- **Tác nhân chính:** Nhân viên, Quản lý.
- **Kích hoạt:** Nhận liên hệ hoặc nhập danh sách.
- **Tiền điều kiện:** Có nguồn lead và quy tắc phân công.
- **Yêu cầu liên quan:** CRM-FR-01.

**Luồng chính**

1. Ghi thông tin và nguồn tiếp nhận.
2. Kiểm tra trường bắt buộc và dấu hiệu trùng.
3. Xác định đội hoặc người phụ trách.
4. Lưu lead và hạn liên hệ đầu tiên.
5. Thông báo người nhận để bắt đầu chăm sóc.

**Hậu điều kiện:** Lead có nguồn và người chịu trách nhiệm.

**Nhánh thay thế và ngoại lệ**

- Bản nhập lỗi: trả danh sách dòng cần sửa.
- Có hồ sơ nghi trùng: chuyển kiểm tra, không tự gộp.

**Tiêu chí chấp nhận CRM-AC-01:** Nhập lại cùng định danh nguồn không tạo lead trùng.

### CRM-MF-02 — Đánh giá lead và tạo cơ hội

- **Tác nhân chính:** Nhân viên kinh doanh.
- **Kích hoạt:** Đã có đủ thông tin nhu cầu.
- **Tiền điều kiện:** Lead thuộc quyền xử lý.
- **Yêu cầu liên quan:** CRM-FR-02.

**Luồng chính**

1. Mở lead và lịch sử trao đổi.
2. Ghi nhu cầu, thời điểm và mức phù hợp.
3. Xác minh khách hàng mới hoặc đã có.
4. Quyết định đủ điều kiện hoặc lý do loại.
5. Tạo cơ hội liên kết nếu được chấp nhận.

**Hậu điều kiện:** Lead chuyển trạng thái và cơ hội có nguồn rõ ràng.

**Nhánh thay thế và ngoại lệ**

- Chưa đủ dữ liệu: giữ chờ đánh giá.
- Khách đã có: liên kết hồ sơ hiện hữu.

**Tiêu chí chấp nhận CRM-AC-02:** Chuyển lead lặp không tạo nhiều khách hàng hay cơ hội ngoài ý muốn.

### CRM-MF-03 — Quản lý pipeline và giai đoạn cơ hội

- **Tác nhân chính:** Nhân viên, Quản lý.
- **Kích hoạt:** Cơ hội có tiến triển mới.
- **Tiền điều kiện:** Có cơ hội và quy tắc chuyển giai đoạn.
- **Yêu cầu liên quan:** CRM-FR-03.

**Luồng chính**

1. Ghi tình hình và giá trị dự kiến.
2. Kiểm tra điều kiện chuyển giai đoạn.
3. Cập nhật người liên quan và bước tiếp theo.
4. Xác nhận thắng/thua kèm căn cứ khi kết thúc.
5. Cập nhật pipeline và lịch sử thay đổi.

**Hậu điều kiện:** Pipeline phản ánh giai đoạn và giá trị dự kiến hiện hành.

**Nhánh thay thế và ngoại lệ**

- Thiếu điều kiện: không chuyển bước.
- Mở lại cơ hội: giữ kết quả cũ và lý do.

**Tiêu chí chấp nhận CRM-AC-03:** Lịch sử cho biết ai chuyển giai đoạn, khi nào và dựa trên căn cứ nào.

### CRM-MF-04 — Lập và hoàn thành hoạt động chăm sóc

- **Tác nhân chính:** Nhân viên chăm sóc.
- **Kích hoạt:** Cần gọi, họp hoặc nhắc việc.
- **Tiền điều kiện:** Được đọc hồ sơ khách hàng.
- **Yêu cầu liên quan:** CRM-FR-04.

**Luồng chính**

1. Chọn khách/cơ hội và loại hoạt động.
2. Đặt lịch, người thực hiện và mục tiêu.
3. Gửi nhắc theo quyền và kênh cho phép.
4. Ghi kết quả sau hoạt động.
5. Tạo bước tiếp theo hoặc đóng việc.

**Hậu điều kiện:** Hoạt động và kết quả được liên kết khách hàng.

**Nhánh thay thế và ngoại lệ**

- Lịch xung đột: gợi ý đổi giờ.
- Người phụ trách nghỉ: chuyển giao có ghi nhận.

**Tiêu chí chấp nhận CRM-AC-04:** Không đánh dấu hoàn thành chỉ vì đã đến lịch nhắc.

### CRM-MF-05 — Bàn giao cơ hội cho báo giá và hợp nhất hồ sơ

- **Tác nhân chính:** Nhân viên, Quản lý.
- **Kích hoạt:** Cần báo giá hoặc phát hiện hồ sơ trùng.
- **Tiền điều kiện:** Khách/cơ hội đã được xác minh.
- **Yêu cầu liên quan:** CRM-FR-05.

**Luồng chính**

1. Kiểm tra thông tin cần bàn giao.
2. Xử lý hồ sơ trùng bằng đối chiếu có duyệt.
3. Gửi nhu cầu cùng mã khách/cơ hội sang Sales.
4. Nhận tham chiếu báo giá hoặc lỗi cần bổ sung.
5. Lưu liên kết và theo dõi kết quả bán hàng.

**Hậu điều kiện:** Hồ sơ khách thống nhất, báo giá truy được cơ hội.

**Nhánh thay thế và ngoại lệ**

- Hồ sơ có giao dịch xung đột: không gộp tự động.
- Sales tắt/lỗi: giữ yêu cầu bàn giao chờ xử lý.

**Tiêu chí chấp nhận CRM-AC-05:** Gửi lại bàn giao không tạo báo giá hoặc khách hàng trùng.

## 7. Tích hợp liên phân hệ

| Phân hệ liên quan | Hợp đồng nghiệp vụ và trách nhiệm dữ liệu |
| --- | --- |
| Sales | Bàn giao khách hàng, nhu cầu và cơ hội; nhận kết quả báo giá/đơn. |
| EmailMarketing | Cung cấp tệp khách đủ điều kiện sử dụng theo phạm vi đồng ý. |
| Helpdesk / Dashboard | Liên kết yêu cầu hỗ trợ và cung cấp số liệu pipeline theo quyền. |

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

- Kiểm thử gộp hồ sơ có giao dịch đang mở và khả năng truy vết sau gộp.
- Không tính giá trị pipeline thành doanh thu đã ghi sổ.

## 9. Giả định, giới hạn và điểm cần chốt

- Cần chốt giai đoạn cơ hội, cách ước tính giá trị và quy tắc chống trùng.
- Chấm điểm lead tự động và nhập dữ liệu từ mạng xã hội cần phạm vi riêng.
- Các ngưỡng, biểu mẫu, chính sách và phân quyền chi tiết cần chủ nghiệp vụ phê duyệt trước khi triển khai hoặc nghiệm thu.
- Các yêu cầu cần đối chiếu quy định chuyên ngành hoặc nhà cung cấp phải được xác nhận riêng; tài liệu này không xác nhận tuân thủ pháp lý hay chứng nhận tích hợp.

## 10. Điều kiện hoàn thành bộ yêu cầu

- Chủ nghiệp vụ duyệt 7 main flow (5 nghiệp vụ và 2 AI), các nhánh lỗi và các mã CRM-AC tương ứng.
- Thiết kế màn hình, API và dữ liệu phải truy vết về mã FR/MF; các trường hợp chưa hỗ trợ được ghi nhận rõ.
- Nghiệm thu phải có dữ liệu mẫu, kết quả mong đợi, bằng chứng phân quyền, chống trùng và xử lý lỗi; mô tả yêu cầu không thay thế bằng chứng kiểm thử.

<!-- ERP_AI_AUDIT_V2 -->

## 11. Phần mềm tham khảo, phạm vi và hiện trạng

**Phạm vi phải triển khai:** 5 luồng nghiệp vụ gốc với hợp đồng RQ-CORE ở mục 12 và đúng 2 chức năng AI tự build model ở mục 13; phải chạy end-to-end trên dữ liệu/nguồn có quyền, không chỉ CRUD. Các policy chưa chốt không được tự đặt để lấp chỗ trống.

**Hiện trạng 15/12/2026:** đã có [tính năng mẫu có chú thích](Examples/README.md), [workflow](Examples/Workflow.php), bản nháp có revision/ACL/audit và kiểm tra qua queue tại `/modules/crm/examples`. Đây là vùng đào tạo `training_*`, chưa phải triển khai đủ 5 luồng nghiệp vụ thật hoặc hai model tự huấn luyện. Tài liệu yêu cầu không phải biên bản nghiệm thu.

| Yêu cầu / luồng nền | Phần mềm và dẫn chứng cụ thể | Cách sử dụng và giới hạn |
| --- | --- | --- |
| CRM-FR-01 / CRM-MF-01 | [Odoo 18: Create leads (from email or manually)](https://www.odoo.com/documentation/18.0/applications/sales/crm/acquire_leads/email_manual.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-01 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| CRM-FR-02 / CRM-MF-02 | [Odoo 18: Convert leads into opportunities](https://www.odoo.com/documentation/18.0/applications/sales/crm/acquire_leads/convert.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-02 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| CRM-FR-03 / CRM-MF-03 | [Odoo 18: Assign leads with predictive lead scoring](https://www.odoo.com/documentation/18.0/applications/sales/crm/track_leads/lead_scoring.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-03 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| CRM-FR-04 / CRM-MF-04 | [Odoo 18: Utilize activities for sales teams](https://www.odoo.com/documentation/18.0/applications/sales/crm/optimize/utilize_activities.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-04 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| CRM-FR-05 / CRM-MF-05 | [Odoo 18: Create and send quotations](https://www.odoo.com/documentation/18.0/applications/sales/crm/acquire_leads/send_quotes.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-05 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |

**Các điểm phải có xác nhận G0:** Tiêu chí qualification, stage/lost reason, cửa sổ chuyển đổi, quyền merge và consent. Các mốc/thang điểm không có căn cứ chưa được phép hard-code.

Nguồn/cảnh báo vòng đời được quản lý tại [REFERENCE_SOURCES.md](../../REFERENCE_SOURCES.md). Các nguồn chỉ là mục lục không được dùng làm bằng chứng cho approval, công thức hoặc chính sách chi tiết. Với phần chuyển thể từ phần mềm khác, chỉ kế thừa hành vi đã nêu, không tuyên bố target giống toàn bộ sản phẩm.

## 12. RQ nghiệp vụ làm rõ độ sâu triển khai

Mỗi dòng là hợp đồng bổ sung bắt buộc cho MF tương ứng. Dữ liệu/khóa/version phải có trong thiết kế; mẫu số dưới đây là dữ liệu kiểm tra, không phải định mức doanh nghiệp. Áp dụng transaction, idempotency, ACL và audit theo hướng dẫn custom.

| Mã RQ / main flow | Input và đối tượng cần thiết kế | Ràng buộc và logic phải hiện thực | Tình huống nghiệm thu bổ sung |
| --- | --- | --- | --- |
| CRM-RQ-CORE-01 / CRM-MF-01 | Nguồn lead, thông tin liên hệ tối thiểu, consent và owner/team. | Tiếp nhận có idempotency; kiểm tra trùng trước tạo; không gán ngoài phạm vi. | Cùng lead gửi form hai lần không tạo hai bản; email dùng chung cần review chứ không tự merge. |
| CRM-RQ-CORE-02 / CRM-MF-02 | Lead snapshot, nhu cầu, tiêu chí qualification và thông tin còn thiếu. | Không coi AI score là quyền chuyển trạng thái; giữ lý do quyết định con người. | Lead score cao nhưng thiếu trường bắt buộc không tự qualified; lead chưa đủ cửa sổ không bị coi lost. |
| CRM-RQ-CORE-03 / CRM-MF-03 | Pipeline stage, probability, expected close date và lịch sử chuyển. | Stage change kiểm tra version; lost reason và reopen policy cần chốt. | Hai người kéo cùng cơ hội sang hai stage khác nhau phải phát hiện xung đột, giữ lịch sử. |
| CRM-RQ-CORE-04 / CRM-MF-04 | Activity type, due date/timezone, assignee và trạng thái. | Lịch sử hoàn tất/bỏ qua có lý do; chống tạo task lặp khi chạy lịch. | Cùng lời nhắc chạy lại không tạo thêm hoạt động; người ngoài team không đọc ghi chú riêng. |
| CRM-RQ-CORE-05 / CRM-MF-05 | Opportunity, customer master và quote/merge proposal. | Giữ toàn bộ tham chiếu khi merge và bàn giao; preview trước hợp nhất. | Sau merge, activity/quote vẫn trỏ đúng customer; không hợp nhất hai người chỉ vì cùng công ty. |

Không đạt nếu chỉ có tạo/sửa/xóa bảng: phải trình diễn từng điều kiện trên, cập nhật trạng thái và tích hợp với hồ sơ nguồn thực; chỗ tích hợp chưa có phải ghi pending và không tự đánh dấu thành công bằng mock. Mock chỉ dùng ở kiểm thử hợp đồng, không dùng để tuyên bố end-to-end hoàn tất.

## 13. Hai chức năng AI bắt buộc do sinh viên tự build model

Áp dụng toàn bộ [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md): tự huấn luyện/fine-tune tham số, có checkpoint, hai baseline, hai ablation, data split chống leakage, metric/slices/CI, 30 ca tích hợp cho mỗi chức năng và vận hành nội bộ. Các ngưỡng là yêu cầu đề bài chưa có kết quả đo; chỉ được điều chỉnh qua G0 trước train.

### 13.1. CRM-AI-01 — Chấm xác suất chuyển đổi lead theo snapshot

- **Yêu cầu chức năng:** CRM-FR-06; main flow CRM-MF-06; nghiệm thu CRM-AC-06.
- **Phần mềm và dẫn chứng:** [ODOO-LEAD: Odoo 18 CRM — Assign leads with predictive lead scoring](https://www.odoo.com/documentation/18.0/applications/sales/crm/track_leads/lead_scoring.html).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| CRM-AI-01-RQ-01 — Dữ liệu và nhãn | **Input:** Lead/cơ hội: nguồn, ngành, loại nhu cầu, độ đầy đủ và hoạt động trước mốc chấm; không dùng trạng thái thắng/thua tương lai. **Target/ground truth:** Won/lost sau một cửa sổ đủ quan sát; lead còn mở chưa đủ cửa sổ không bị gán lost. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| CRM-AI-01-RQ-02 — Model phải tự học | Huấn luyện classifier cho dữ liệu bảng kết hợp nội dung nhu cầu; calibration và giải thích theo feature. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| CRM-AI-01-RQ-03 — Quy mô và split | Sàn: 2.000 đối tượng độc lập; phân bố lớp và positive/test tối thiểu theo DATA-04. Group theo đối tượng nguồn; task có kết quả tương lai phải split theo thời gian và đủ horizon, loại/censor mẫu chưa đủ quan sát; report rare/unknown/cold-start slices. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| CRM-AI-01-RQ-04 — Output và giải thích | P(won), confidence, top factors, cutoff_at và cảnh báo thiếu dữ liệu. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| CRM-AI-01-RQ-05 — Độ khó bắt buộc | Lead mới không có lịch sử; đổi nguồn chiến dịch; ít won; cùng khách ở nhiều cơ hội. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| CRM-AI-01-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Naive Bayes như nguồn Odoo và logistic regression. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| CRM-AI-01-RQ-07 — Chất lượng định lượng | Nhóm metric **Classification**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| CRM-AI-01-RQ-08 — Gắn vào nghiệp vụ | CRM-MF-02/03: hỗ trợ ưu tiên chăm sóc, nhân viên sửa đánh giá có lưu lý do; không tự đóng lost. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| CRM-AI-01-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| CRM-AI-01-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ CRM-FR-06 → CRM-MF-06 → CRM-AC-06 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### CRM-MF-06 — Chấm xác suất chuyển đổi lead theo snapshot

- **Tác nhân chính:** Nhân viên kinh doanh và quản lý team CRM; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại CRM-MF-02/03; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** CRM-FR-06, toàn bộ CRM-AI-01-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Lead/cơ hội: nguồn, ngành, loại nhu cầu, độ đầy đủ và hoạt động trước mốc chấm.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Won/lost sau một cửa sổ đủ quan sát; lead còn mở chưa đủ cửa sổ không bị gán lost.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Huấn luyện classifier cho dữ liệu bảng kết hợp nội dung nhu cầu; calibration và giải thích theo feature.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm P(won), confidence, top factors, cutoff_at và cảnh báo thiếu dữ liệu; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: CRM-MF-02/03: hỗ trợ ưu tiên chăm sóc, nhân viên sửa đánh giá có lưu lý do; không tự đóng lost.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Lead mới không có lịch sử; đổi nguồn chiến dịch; ít won; cùng khách ở nhiều cơ hội; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận CRM-AC-06:** đáp ứng mười RQ của CRM-AI-01, ngưỡng nhóm Classification đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.

### 13.2. CRM-AI-02 — Phát hiện lead/khách trùng có sai khác thông tin

- **Yêu cầu chức năng:** CRM-FR-07; main flow CRM-MF-07; nghiệm thu CRM-AC-07.
- **Phần mềm và dẫn chứng:** [D365-DUP: Microsoft Dynamics 365 Sales — Enable duplicate lead detection](https://learn.microsoft.com/en-us/dynamics365/sales/enable-duplicate-lead-detection).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| CRM-AI-02-RQ-01 — Dữ liệu và nhãn | **Input:** Tên, công ty, email/điện thoại chuẩn hóa, địa chỉ; chỉ hồ sơ trong phạm vi được phép tìm trùng. **Target/ground truth:** Cặp cùng thực thể / khác thực thể do người duyệt; cùng công ty không mặc định cùng người. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| CRM-AI-02-RQ-02 — Model phải tự học | Huấn luyện Siamese encoder hoặc pair classifier; blocking sinh ứng viên, learned reranking và ngưỡng abstain. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| CRM-AI-02-RQ-03 — Quy mô và split | Sàn: 500 contexts, 2.000 candidates, 5.000 cặp có nhãn, 100 contexts test và ≥30% hard negatives. Group split theo nguồn query/context và thực thể; recommendation dùng chronological holdout theo user/session; không để cùng giao dịch/tài liệu/paraphrase xuất hiện ở hai tập. Đánh giá thêm cold-start/no-match; công bố candidate pool. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| CRM-AI-02-RQ-04 — Output và giải thích | Top-k lead nghi trùng, matched fields, score và bằng chứng khác biệt. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| CRM-AI-02-RQ-05 — Độ khó bắt buộc | Tên Việt có/không dấu; email dùng chung; đổi số điện thoại; hai người cùng tên; công ty con. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| CRM-AI-02-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Exact email/phone và Jaro-Winkler/fuzzy weighted rules. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| CRM-AI-02-RQ-07 — Chất lượng định lượng | Nhóm metric **Ranking / semantic search**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| CRM-AI-02-RQ-08 — Gắn vào nghiệp vụ | CRM-MF-05: xem trước bản hợp nhất, người dùng chọn bản gốc; không tự xóa hồ sơ. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| CRM-AI-02-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| CRM-AI-02-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ CRM-FR-07 → CRM-MF-07 → CRM-AC-07 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### CRM-MF-07 — Phát hiện lead/khách trùng có sai khác thông tin

- **Tác nhân chính:** Nhân viên kinh doanh và quản lý team CRM; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại CRM-MF-05; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** CRM-FR-07, toàn bộ CRM-AI-02-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Tên, công ty, email/điện thoại chuẩn hóa, địa chỉ.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Cặp cùng thực thể / khác thực thể do người duyệt; cùng công ty không mặc định cùng người.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Huấn luyện Siamese encoder hoặc pair classifier; blocking sinh ứng viên, learned reranking và ngưỡng abstain.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Top-k lead nghi trùng, matched fields, score và bằng chứng khác biệt; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: CRM-MF-05: xem trước bản hợp nhất, người dùng chọn bản gốc; không tự xóa hồ sơ.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Tên Việt có/không dấu; email dùng chung; đổi số điện thoại; hai người cùng tên; công ty con; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận CRM-AC-07:** đáp ứng mười RQ của CRM-AI-02, ngưỡng nhóm Ranking / semantic search đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.
