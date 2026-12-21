# Bộ yêu cầu phân hệ Báo cáo tổng quan (Dashboard)

> **BẮT BUỘC ĐỌC TRƯỚC KHI LÀM:** [Hướng dẫn kỹ thuật custom ERP.Core](../../CUSTOMIZATION_GUIDE.md). Phải khai báo thay đổi, nguồn nghiệp vụ và mã FR/MF/AC trước khi code. Thành viên commit trên fork; **chỉ Leader được ghi/tích hợp vào repo gốc**.

> **Bắt buộc bổ sung:** [Chuẩn AI tự build model](../../AI_REQUIREMENTS_STANDARD.md), [nguồn phần mềm](../../REFERENCE_SOURCES.md) và [hiện trạng triển khai](../../IMPLEMENTATION_AUDIT.md). CRUD hoặc hai nút gọi model tải sẵn không đạt nghiệm thu.

> **Đọc code mẫu trước khi sửa:** [Hướng dẫn thực hành 24 module](../../STUDENT_EXAMPLES.md) và [chú thích riêng của phân hệ](Examples/README.md).

- Phiên bản tài liệu: 2.0, rà soát ngày 15/12/2026 (bản đầu 14/12/2026).
- Trạng thái: Dự thảo yêu cầu nghiệp vụ; dùng để thống nhất phạm vi và thiết kế, không xác nhận tính năng đã triển khai.
- Mã yêu cầu: DASH; nơi lưu: Modules/Dashboard/REQUIREMENTS.md.

## 1. Mục tiêu và phạm vi

Tổng hợp chỉ số ERP theo quyền, cho truy ngược hồ sơ và xuất báo cáo có thời điểm dữ liệu; không thay đổi nghiệp vụ nguồn.

Năm luồng ở mục 6 và hai luồng AI ở mục 13 là phạm vi chức năng bắt buộc; mục 12 làm rõ hợp đồng dữ liệu và độ khó của từng luồng gốc. Dữ liệu nghiệp vụ thuộc doanh nghiệp/đơn vị được cấp quyền; mã định danh phải truy vết được về hồ sơ nguồn.

## 2. Căn cứ và truy vết nguồn

- Đặc tả ERP.Core, mục 4: xác định phân hệ và phạm vi nghiệp vụ; mục 5–7: module, phân quyền, dữ liệu và triển khai.
- Phiếu Phieu_SP27SE047.docx, mục 3.2(c), 3.2(d), 3.2(f): tham khảo cách tách tác nhân, yêu cầu chức năng, phi chức năng, tính nhất quán và đầu ra.
- Phiếu đăng ký mô tả Cronks; không coi nghiệp vụ game/IoT hoặc stack trong phiếu là yêu cầu ERP. Phạm vi ERP được đối chiếu thêm phần mềm chính thức tại mục 11/13. Quy tắc doanh nghiệp chưa có căn cứ phải chốt ở G0, không được tự hiện thực như nghiệp vụ mặc định.
- Xem [nguồn, quy ước và mục lục chung](../../REQUIREMENTS.md).

## 3. Tác nhân và phân quyền

| Tác nhân | Quyền và phạm vi |
| --- | --- |
| Người quản lý | Xem chỉ số theo đơn vị được cấp quyền. |
| Người phân tích | Tạo bộ lọc, bố cục và bản xuất trong phạm vi. |
| Quản trị báo cáo | Quản lý định nghĩa chỉ số, lịch và quyền chia sẻ. |

Mọi thao tác được kiểm tra quyền tại máy chủ, kể cả mở trực tiếp đường dẫn, tải file, xuất báo cáo và tác vụ nền. Tắt phân hệ phải chặn truy cập mới; tác vụ đang xử lý phải có trạng thái truy vết.

## 4. Dữ liệu và vòng đời nghiệp vụ

| Hồ sơ/dữ liệu | Thông tin tối thiểu | Trạng thái hoặc vòng đời |
| --- | --- | --- |
| Chỉ số | Tên, công thức, nguồn, đơn vị, kỳ, thời điểm cập nhật | Nháp → Duyệt → Sử dụng → Ngừng |
| Bố cục báo cáo | Chủ sở hữu, widget, bộ lọc, người được xem | Riêng tư → Chia sẻ theo quyền |
| Tác vụ báo cáo/Cảnh báo | Bộ lọc, thời điểm chụp, người yêu cầu/nhận, kết quả | Chờ → Xử lý → Hoàn tất/Lỗi |

Các nhánh hủy, từ chối hoặc điều chỉnh phải giữ lý do và liên kết bản gốc. Chuyển trạng thái đã xác nhận cần kiểm tra phiên bản hồ sơ để tránh ghi đè thay đổi đồng thời.

## 5. Yêu cầu chức năng và quy tắc

| Mã | Yêu cầu | Luồng truy vết |
| --- | --- | --- |
| DASH-FR-01 | Hệ thống phải hỗ trợ xem tổng quan theo phạm vi và kỳ. Tổng quan có ngữ cảnh và mức cập nhật rõ ràng. | DASH-MF-01 |
| DASH-FR-02 | Hệ thống phải hỗ trợ truy ngược từ chỉ số đến hồ sơ. Chỉ số truy được về dữ liệu làm cơ sở. | DASH-MF-02 |
| DASH-FR-03 | Hệ thống phải hỗ trợ tạo và chia sẻ bố cục dashboard. Bố cục dùng lại được nhưng không cấp thêm quyền dữ liệu. | DASH-MF-03 |
| DASH-FR-04 | Hệ thống phải hỗ trợ xuất hoặc lập lịch báo cáo. Bản xuất có truy vết và không bị đổi ngầm bởi dữ liệu sau đó. | DASH-MF-04 |
| DASH-FR-05 | Hệ thống phải hỗ trợ cảnh báo khi chỉ số vượt điều kiện. Cảnh báo có giá trị, thời điểm và căn cứ nguồn. | DASH-MF-05 |
| DASH-FR-06 | Hệ thống phải hỗ trợ dự báo kpi có phân cấp và khoảng tin cậy bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | DASH-MF-06 |
| DASH-FR-07 | Hệ thống phải hỗ trợ phát hiện và giải thích bất thường kpi bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | DASH-MF-07 |

1. Phải công khai định nghĩa chỉ số và phạm vi thời gian; không trộn dự kiến với đã ghi nhận.
2. Cache, drill-down và bản xuất phải áp dụng cùng quyền như truy vấn nguồn.
3. Thiếu hoặc cũ dữ liệu phải hiển thị trạng thái, không giả thành số không.

## 6. Main flows

### DASH-MF-01 — Xem tổng quan theo phạm vi và kỳ

- **Tác nhân chính:** Người quản lý.
- **Kích hoạt:** Mở dashboard hoặc đổi kỳ.
- **Tiền điều kiện:** Có quyền đối với nguồn của chỉ số.
- **Yêu cầu liên quan:** DASH-FR-01.

**Luồng chính**

1. Chọn đơn vị, khoảng thời gian và bố cục.
2. Kiểm tra quyền trên từng nguồn.
3. Tổng hợp chỉ số theo định nghĩa đã duyệt.
4. Hiển thị đơn vị, kỳ và thời điểm dữ liệu.
5. Cho lọc và lưu lựa chọn cá nhân.

**Hậu điều kiện:** Tổng quan có ngữ cảnh và mức cập nhật rõ ràng.

**Nhánh thay thế và ngoại lệ**

- Nguồn bị tắt/lỗi: hiện thiếu dữ liệu.
- Không có quyền: ẩn hoặc báo không được xem, không rò giá trị.

**Tiêu chí chấp nhận DASH-AC-01:** Hai người khác quyền không nhận cùng dữ liệu chỉ vì dùng chung cache.

### DASH-MF-02 — Truy ngược từ chỉ số đến hồ sơ

- **Tác nhân chính:** Người quản lý/Phân tích.
- **Kích hoạt:** Người dùng chọn điểm dữ liệu.
- **Tiền điều kiện:** Được đọc chỉ số và hồ sơ phù hợp.
- **Yêu cầu liên quan:** DASH-FR-02.

**Luồng chính**

1. Nhận chỉ số và bộ lọc đang xem.
2. Giải thích công thức và phạm vi.
3. Lấy danh sách hồ sơ đóng góp.
4. Kiểm tra lại quyền từng hồ sơ.
5. Mở hồ sơ nguồn hoặc bản đối chiếu tương ứng.

**Hậu điều kiện:** Chỉ số truy được về dữ liệu làm cơ sở.

**Nhánh thay thế và ngoại lệ**

- Hồ sơ bị xóa/đổi trạng thái: hiện chênh lệch thời điểm.
- Mất quyền sau xem biểu đồ: chặn mở chi tiết.

**Tiêu chí chấp nhận DASH-AC-02:** Tổng danh sách có quyền khớp phần giá trị được phép giải thích.

### DASH-MF-03 — Tạo và chia sẻ bố cục dashboard

- **Tác nhân chính:** Người phân tích, Quản trị.
- **Kích hoạt:** Cần góc nhìn báo cáo mới.
- **Tiền điều kiện:** Có chỉ số và quyền thiết kế.
- **Yêu cầu liên quan:** DASH-FR-03.

**Luồng chính**

1. Chọn các chỉ số và cách hiển thị.
2. Đặt bộ lọc mặc định và thứ tự.
3. Kiểm tra định nghĩa và dữ liệu thiếu.
4. Chọn người/nhóm được xem bố cục.
5. Lưu và mở theo quyền của từng người nhận.

**Hậu điều kiện:** Bố cục dùng lại được nhưng không cấp thêm quyền dữ liệu.

**Nhánh thay thế và ngoại lệ**

- Chỉ số chưa duyệt: không công bố.
- Người nhận thiếu quyền nguồn: hiển thị hạn chế phù hợp.

**Tiêu chí chấp nhận DASH-AC-03:** Chia sẻ bố cục không làm người nhận xem được dữ liệu ngoài quyền.

### DASH-MF-04 — Xuất hoặc lập lịch báo cáo

- **Tác nhân chính:** Người phân tích, Hệ thống.
- **Kích hoạt:** Yêu cầu xuất hoặc đến lịch.
- **Tiền điều kiện:** Có bộ lọc và quyền xuất dữ liệu.
- **Yêu cầu liên quan:** DASH-FR-04.

**Luồng chính**

1. Chọn mẫu, định dạng và kỳ dữ liệu.
2. Xác định người nhận trong phạm vi cho phép.
3. Tạo tác vụ nền và chụp phạm vi dữ liệu.
4. Kiểm tra lại quyền trước cung cấp kết quả.
5. Lưu bản xuất có thời điểm và thời hạn tải.

**Hậu điều kiện:** Bản xuất có truy vết và không bị đổi ngầm bởi dữ liệu sau đó.

**Nhánh thay thế và ngoại lệ**

- Người nhận mất quyền: không cung cấp file.
- Tác vụ lỗi: giữ mã và cho thử lại có kiểm soát.

**Tiêu chí chấp nhận DASH-AC-04:** File xuất không chứa cột nhạy cảm bị ẩn bởi quyền người yêu cầu.

### DASH-MF-05 — Cảnh báo khi chỉ số vượt điều kiện

- **Tác nhân chính:** Quản trị báo cáo, Người nhận.
- **Kích hoạt:** Đến lần đánh giá chỉ số.
- **Tiền điều kiện:** Có định nghĩa ngưỡng và người nhận hợp lệ.
- **Yêu cầu liên quan:** DASH-FR-05.

**Luồng chính**

1. Chọn chỉ số, ngưỡng và cửa sổ đánh giá.
2. Kiểm tra dữ liệu đủ mới để so sánh.
3. Đánh giá điều kiện và tránh cảnh báo lặp.
4. Gửi thông báo nội bộ theo quyền.
5. Ghi nhận xem/xử lý hoặc kết thúc đợt cảnh báo.

**Hậu điều kiện:** Cảnh báo có giá trị, thời điểm và căn cứ nguồn.

**Nhánh thay thế và ngoại lệ**

- Dữ liệu cũ: báo thiếu dữ liệu thay vì vượt ngưỡng giả.
- Job chạy lại: không gửi trùng cùng đợt.

**Tiêu chí chấp nhận DASH-AC-05:** Một điều kiện kéo dài không tạo vô hạn cảnh báo giống nhau.

## 7. Tích hợp liên phân hệ

| Phân hệ liên quan | Hợp đồng nghiệp vụ và trách nhiệm dữ liệu |
| --- | --- |
| Accounting / Invoicing / Sales | Lấy số liệu tài chính và thương mại theo trạng thái nguồn. |
| Inventory / Manufacturing / Purchase | Lấy số liệu vận hành có đơn vị và thời điểm. |
| Employees / Project / Timesheets / Helpdesk | Lấy chỉ số nhân sự, tiến độ và dịch vụ theo quyền. |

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

- Đối chiếu từng chỉ số với báo cáo nguồn cùng kỳ và trạng thái.
- Kiểm thử cache, drill-down và xuất file sau khi thu hồi quyền.

## 9. Giả định, giới hạn và điểm cần chốt

- Công thức chỉ số, lịch cập nhật và người nhận phải được chủ nghiệp vụ duyệt.
- Dự báo và phân tích nguyên nhân tự động là phạm vi mở rộng.
- Các ngưỡng, biểu mẫu, chính sách và phân quyền chi tiết cần chủ nghiệp vụ phê duyệt trước khi triển khai hoặc nghiệm thu.
- Các yêu cầu cần đối chiếu quy định chuyên ngành hoặc nhà cung cấp phải được xác nhận riêng; tài liệu này không xác nhận tuân thủ pháp lý hay chứng nhận tích hợp.

## 10. Điều kiện hoàn thành bộ yêu cầu

- Chủ nghiệp vụ duyệt 7 main flow (5 nghiệp vụ và 2 AI), các nhánh lỗi và các mã DASH-AC tương ứng.
- Thiết kế màn hình, API và dữ liệu phải truy vết về mã FR/MF; các trường hợp chưa hỗ trợ được ghi nhận rõ.
- Nghiệm thu phải có dữ liệu mẫu, kết quả mong đợi, bằng chứng phân quyền, chống trùng và xử lý lỗi; mô tả yêu cầu không thay thế bằng chứng kiểm thử.

<!-- ERP_AI_AUDIT_V2 -->

## 11. Phần mềm tham khảo, phạm vi và hiện trạng

**Phạm vi phải triển khai:** 5 luồng nghiệp vụ gốc với hợp đồng RQ-CORE ở mục 12 và đúng 2 chức năng AI tự build model ở mục 13; phải chạy end-to-end trên dữ liệu/nguồn có quyền, không chỉ CRUD. Các policy chưa chốt không được tự đặt để lấp chỗ trống.

**Hiện trạng 15/12/2026:** đã có [tính năng mẫu có chú thích](Examples/README.md), [workflow](Examples/Workflow.php), bản nháp có revision/ACL/audit và kiểm tra qua queue tại `/modules/dashboard/examples`. Đây là vùng đào tạo `training_*`, chưa phải triển khai đủ 5 luồng nghiệp vụ thật hoặc hai model tự huấn luyện. Tài liệu yêu cầu không phải biên bản nghiệm thu.

| Yêu cầu / luồng nền | Phần mềm và dẫn chứng cụ thể | Cách sử dụng và giới hạn |
| --- | --- | --- |
| DASH-FR-01 / DASH-MF-01 | [Odoo 18: Dashboards](https://www.odoo.com/documentation/18.0/applications/productivity/dashboards.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-01 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| DASH-FR-02 / DASH-MF-02 | [Odoo 18: Build and customize dashboards](https://www.odoo.com/documentation/18.0/applications/productivity/dashboards/build_and_customize_dashboards.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-02 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| DASH-FR-03 / DASH-MF-03 | [Odoo 18: Build and customize dashboards](https://www.odoo.com/documentation/18.0/applications/productivity/dashboards/build_and_customize_dashboards.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-03 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| DASH-FR-04 / DASH-MF-04 | [Odoo 18: Build and customize dashboards](https://www.odoo.com/documentation/18.0/applications/productivity/dashboards/build_and_customize_dashboards.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-04 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| DASH-FR-05 / DASH-MF-05 | [PBI-ALERT: Microsoft Power BI service — Set data alerts in the Power BI service](https://learn.microsoft.com/en-us/power-bi/create-reports/service-set-data-alerts) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-05 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |

**Các điểm phải có xác nhận G0:** Định nghĩa KPI, cộng gộp/rounding, freshness, quyền chiều phân tích, lịch export và nơi nhận alert. Odoo dashboard không tự chứng minh toàn bộ scheduler/export; Power BI chứng minh threshold alerts trong phạm vi được nêu.

Nguồn/cảnh báo vòng đời được quản lý tại [REFERENCE_SOURCES.md](../../REFERENCE_SOURCES.md). Các nguồn chỉ là mục lục không được dùng làm bằng chứng cho approval, công thức hoặc chính sách chi tiết. Với phần chuyển thể từ phần mềm khác, chỉ kế thừa hành vi đã nêu, không tuyên bố target giống toàn bộ sản phẩm.

## 12. RQ nghiệp vụ làm rõ độ sâu triển khai

Mỗi dòng là hợp đồng bổ sung bắt buộc cho MF tương ứng. Dữ liệu/khóa/version phải có trong thiết kế; mẫu số dưới đây là dữ liệu kiểm tra, không phải định mức doanh nghiệp. Áp dụng transaction, idempotency, ACL và audit theo hướng dẫn custom.

| Mã RQ / main flow | Input và đối tượng cần thiết kế | Ràng buộc và logic phải hiện thực | Tình huống nghiệm thu bổ sung |
| --- | --- | --- | --- |
| DASH-RQ-CORE-01 / DASH-MF-01 | KPI definition/version, dimensions, filters, period/timezone và permissions. | Định nghĩa mẫu số/tử số, currency và cutoff; missing khác zero. | Cùng snapshot/filter cho cùng KPI; dữ liệu đến trễ có nhãn không tự biến thành 0. |
| DASH-RQ-CORE-02 / DASH-MF-02 | KPI cell, aggregation query, source record IDs và access scope. | Drill-down dùng cùng filter/quyền, tổng cộng được đối soát. | KPI doanh thu drill xuống các dòng có tổng khớp theo rounding policy; record ngoài quyền không lộ. |
| DASH-RQ-CORE-03 / DASH-MF-03 | Layout revision, widget queries, owner và share recipients. | Chia sẻ bố cục không cấp quyền dữ liệu; widget/field allowlist. | Người nhận layout chỉ thấy phần dữ liệu mình có quyền, kể cả cached chart. |
| DASH-RQ-CORE-04 / DASH-MF-04 | Report snapshot, export type, requester, schedule và expiry. | Nguồn chứng minh dashboard/share; lịch gửi/export cụ thể là policy cần xác nhận. | Export nền đọc lại quyền trước giao file; người bị thu hồi quyền không nhận link còn hiệu lực. |
| DASH-RQ-CORE-05 / DASH-MF-05 | KPI series, threshold/anomaly model version và alert rule. | Rule deterministic khác ML; debounce/dedup, quyền người nhận và lịch im lặng được chốt. | Một sự kiện bất thường không tạo 20 alert khi scheduler retry; lời giải thích không lộ dimension riêng. |

Không đạt nếu chỉ có tạo/sửa/xóa bảng: phải trình diễn từng điều kiện trên, cập nhật trạng thái và tích hợp với hồ sơ nguồn thực; chỗ tích hợp chưa có phải ghi pending và không tự đánh dấu thành công bằng mock. Mock chỉ dùng ở kiểm thử hợp đồng, không dùng để tuyên bố end-to-end hoàn tất.

## 13. Hai chức năng AI bắt buộc do sinh viên tự build model

Áp dụng toàn bộ [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md): tự huấn luyện/fine-tune tham số, có checkpoint, hai baseline, hai ablation, data split chống leakage, metric/slices/CI, 30 ca tích hợp cho mỗi chức năng và vận hành nội bộ. Các ngưỡng là yêu cầu đề bài chưa có kết quả đo; chỉ được điều chỉnh qua G0 trước train.

### 13.1. DASH-AI-01 — Dự báo KPI có phân cấp và khoảng tin cậy

- **Yêu cầu chức năng:** DASH-FR-06; main flow DASH-MF-06; nghiệm thu DASH-AC-06.
- **Phần mềm và dẫn chứng:** [PBI-FORECAST: Microsoft Power BI Desktop/service — Use the Analytics pane](https://learn.microsoft.com/en-us/power-bi/transform-model/desktop-analytics-pane).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| DASH-AI-01-RQ-01 — Dữ liệu và nhãn | **Input:** KPI theo thời gian và chiều phân tích có quyền, snapshot definition/formula, lịch đầy đủ và điểm thay đổi định nghĩa. **Target/ground truth:** Giá trị KPI các kỳ tương lai tính bằng cùng formula/version; không nối chuỗi khác định nghĩa như cùng KPI. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| DASH-AI-01-RQ-02 — Model phải tự học | Huấn luyện multi-series quantile forecaster, reconciliation theo dimension khi là chỉ tiêu cộng được. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| DASH-AI-01-RQ-03 — Quy mô và split | Sàn: 20 chuỗi × 104 mốc tuần hoặc tương đương hai mùa; ba rolling folds và ≥12 mốc test cuối. As-of feature snapshot; ba rolling-origin folds và tập test cuối, không random split; normalize/fit trên train, đo từng horizon và từng nhóm chuỗi. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| DASH-AI-01-RQ-04 — Output và giải thích | Forecast 4/8/12 kỳ, interval, definition_version, cutoff và chất lượng theo từng nhóm. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| DASH-AI-01-RQ-05 — Độ khó bắt buộc | Đổi công thức KPI; số 0; missing kỳ; chuỗi ngắn; dimension mới; KPI không cộng được. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| DASH-AI-01-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Seasonal naive và ETS/linear trend. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| DASH-AI-01-RQ-07 — Chất lượng định lượng | Nhóm metric **Forecast**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| DASH-AI-01-RQ-08 — Gắn vào nghiệp vụ | DASH-MF-01: hiển thị dự báo tách actual, không thay số liệu nguồn hoặc cộng các tỷ lệ sai cách. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| DASH-AI-01-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| DASH-AI-01-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ DASH-FR-06 → DASH-MF-06 → DASH-AC-06 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### DASH-MF-06 — Dự báo KPI có phân cấp và khoảng tin cậy

- **Tác nhân chính:** Analyst và người quản lý KPI theo quyền dữ liệu; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại DASH-MF-01; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** DASH-FR-06, toàn bộ DASH-AI-01-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của KPI theo thời gian và chiều phân tích có quyền, snapshot definition/formula, lịch đầy đủ và điểm thay đổi định nghĩa.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Giá trị KPI các kỳ tương lai tính bằng cùng formula/version; không nối chuỗi khác định nghĩa như cùng KPI.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Huấn luyện multi-series quantile forecaster, reconciliation theo dimension khi là chỉ tiêu cộng được.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Forecast 4/8/12 kỳ, interval, definition_version, cutoff và chất lượng theo từng nhóm; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: DASH-MF-01: hiển thị dự báo tách actual, không thay số liệu nguồn hoặc cộng các tỷ lệ sai cách.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Đổi công thức KPI; số 0; missing kỳ; chuỗi ngắn; dimension mới; KPI không cộng được; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận DASH-AC-06:** đáp ứng mười RQ của DASH-AI-01, ngưỡng nhóm Forecast đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.

### 13.2. DASH-AI-02 — Phát hiện và giải thích bất thường KPI

- **Yêu cầu chức năng:** DASH-FR-07; main flow DASH-MF-07; nghiệm thu DASH-AC-07.
- **Phần mềm và dẫn chứng:** [PBI-ANOMALY: Microsoft Power BI Desktop/service — Anomaly detection tutorial](https://learn.microsoft.com/en-us/power-bi/visuals/power-bi-visualization-anomaly-detection).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| DASH-AI-02-RQ-01 — Dữ liệu và nhãn | **Input:** Chuỗi KPI và các chiều phân rã được phép đọc, formula/version và lịch sự kiện đã biết. **Target/ground truth:** Event/interval bất thường được analyst xác minh; có nhãn vận hành bình thường và sự cố dữ liệu. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| DASH-AI-02-RQ-02 — Model phải tự học | Huấn luyện temporal anomaly model; học nền mùa vụ, threshold trên validation, phân rã đóng góp theo dimension. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| DASH-AI-02-RQ-03 — Quy mô và split | Sàn: 20 chuỗi × 180 mốc, 100 sự kiện xác minh và ≥30 sự kiện test. Split theo thời gian và nhóm chuỗi; threshold trên validation, event matching khóa trước; synthetic anomaly chỉ báo riêng. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| DASH-AI-02-RQ-04 — Output và giải thích | Anomaly score, khoảng kỳ, expected band và các chiều liên quan kèm chứng cứ drill-down. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| DASH-AI-02-RQ-05 — Độ khó bắt buộc | Ngày lễ; chiến dịch hợp lệ; dữ liệu về trễ; thay formula; dimension ít mẫu; nhiều cảnh báo tương quan. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| DASH-AI-02-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Rolling MAD/z-score và seasonal residual threshold. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| DASH-AI-02-RQ-07 — Chất lượng định lượng | Nhóm metric **Anomaly**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| DASH-AI-02-RQ-08 — Gắn vào nghiệp vụ | DASH-MF-05: đề nghị điều tra; giải thích chỉ là tương quan, không khẳng định nguyên nhân hoặc gửi cảnh báo trái quyền. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| DASH-AI-02-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| DASH-AI-02-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ DASH-FR-07 → DASH-MF-07 → DASH-AC-07 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### DASH-MF-07 — Phát hiện và giải thích bất thường KPI

- **Tác nhân chính:** Analyst và người quản lý KPI theo quyền dữ liệu; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại DASH-MF-05; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** DASH-FR-07, toàn bộ DASH-AI-02-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Chuỗi KPI và các chiều phân rã được phép đọc, formula/version và lịch sự kiện đã biết.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Event/interval bất thường được analyst xác minh; có nhãn vận hành bình thường và sự cố dữ liệu.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Huấn luyện temporal anomaly model; học nền mùa vụ, threshold trên validation, phân rã đóng góp theo dimension.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Anomaly score, khoảng kỳ, expected band và các chiều liên quan kèm chứng cứ drill-down; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: DASH-MF-05: đề nghị điều tra; giải thích chỉ là tương quan, không khẳng định nguyên nhân hoặc gửi cảnh báo trái quyền.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Ngày lễ; chiến dịch hợp lệ; dữ liệu về trễ; thay formula; dimension ít mẫu; nhiều cảnh báo tương quan; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận DASH-AC-07:** đáp ứng mười RQ của DASH-AI-02, ngưỡng nhóm Anomaly đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.
