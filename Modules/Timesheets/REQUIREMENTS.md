# Bộ yêu cầu phân hệ Bảng chấm công (Timesheets)

> **BẮT BUỘC ĐỌC TRƯỚC KHI LÀM:** [Hướng dẫn kỹ thuật custom ERP.Core](../../CUSTOMIZATION_GUIDE.md). Phải khai báo thay đổi, nguồn nghiệp vụ và mã FR/MF/AC trước khi code. Thành viên commit trên fork; **chỉ Leader được ghi/tích hợp vào repo gốc**.

> **Bắt buộc bổ sung:** [Chuẩn AI tự build model](../../AI_REQUIREMENTS_STANDARD.md), [nguồn phần mềm](../../REFERENCE_SOURCES.md) và [hiện trạng triển khai](../../IMPLEMENTATION_AUDIT.md). CRUD hoặc hai nút gọi model tải sẵn không đạt nghiệm thu.

> **Đọc code mẫu trước khi sửa:** [Hướng dẫn thực hành 24 module](../../STUDENT_EXAMPLES.md) và [chú thích riêng của phân hệ](Examples/README.md).

- Phiên bản tài liệu: 2.0, rà soát ngày 15/12/2026 (bản đầu 14/12/2026).
- Trạng thái: Dự thảo yêu cầu nghiệp vụ; dùng để thống nhất phạm vi và thiết kế, không xác nhận tính năng đã triển khai.
- Mã yêu cầu: TSH; nơi lưu: Modules/Timesheets/REQUIREMENTS.md.

## 1. Mục tiêu và phạm vi

Ghi nhận và duyệt thời gian làm việc theo dự án/công việc; cung cấp giờ công được chấp nhận cho theo dõi chi phí và lập hóa đơn theo hợp đồng.

Năm luồng ở mục 6 và hai luồng AI ở mục 13 là phạm vi chức năng bắt buộc; mục 12 làm rõ hợp đồng dữ liệu và độ khó của từng luồng gốc. Dữ liệu nghiệp vụ thuộc doanh nghiệp/đơn vị được cấp quyền; mã định danh phải truy vết được về hồ sơ nguồn.

## 2. Căn cứ và truy vết nguồn

- Đặc tả ERP.Core, mục 4: xác định phân hệ và phạm vi nghiệp vụ; mục 5–7: module, phân quyền, dữ liệu và triển khai.
- Phiếu Phieu_SP27SE047.docx, mục 3.2(c), 3.2(d), 3.2(f): tham khảo cách tách tác nhân, yêu cầu chức năng, phi chức năng, tính nhất quán và đầu ra.
- Phiếu đăng ký mô tả Cronks; không coi nghiệp vụ game/IoT hoặc stack trong phiếu là yêu cầu ERP. Phạm vi ERP được đối chiếu thêm phần mềm chính thức tại mục 11/13. Quy tắc doanh nghiệp chưa có căn cứ phải chốt ở G0, không được tự hiện thực như nghiệp vụ mặc định.
- Xem [nguồn, quy ước và mục lục chung](../../REQUIREMENTS.md).

## 3. Tác nhân và phân quyền

| Tác nhân | Quyền và phạm vi |
| --- | --- |
| Nhân viên | Ghi thời gian của mình. |
| Quản lý dự án | Duyệt giờ thuộc dự án phụ trách. |
| Người tổng hợp | Xem và xuất giờ theo phạm vi được cấp. |

Mọi thao tác được kiểm tra quyền tại máy chủ, kể cả mở trực tiếp đường dẫn, tải file, xuất báo cáo và tác vụ nền. Tắt phân hệ phải chặn truy cập mới; tác vụ đang xử lý phải có trạng thái truy vết.

## 4. Dữ liệu và vòng đời nghiệp vụ

| Hồ sơ/dữ liệu | Thông tin tối thiểu | Trạng thái hoặc vòng đời |
| --- | --- | --- |
| Dòng giờ công | Nhân viên, dự án, công việc, ngày, thời lượng, mô tả | Nháp → Gửi duyệt → Duyệt/Từ chối → Khóa |
| Bộ đếm thời gian | Người chạy, công việc, thời điểm bắt đầu/kết thúc | Đang chạy → Đã dừng → Đã ghi dòng |
| Kỳ giờ công | Khoảng ngày, phạm vi, tổng được duyệt | Mở → Chờ duyệt → Chốt |

Các nhánh hủy, từ chối hoặc điều chỉnh phải giữ lý do và liên kết bản gốc. Chuyển trạng thái đã xác nhận cần kiểm tra phiên bản hồ sơ để tránh ghi đè thay đổi đồng thời.

## 5. Yêu cầu chức năng và quy tắc

| Mã | Yêu cầu | Luồng truy vết |
| --- | --- | --- |
| TSH-FR-01 | Hệ thống phải hỗ trợ ghi giờ thủ công theo công việc. Dòng giờ có người, công việc và trạng thái. | TSH-MF-01 |
| TSH-FR-02 | Hệ thống phải hỗ trợ dùng bộ đếm thời gian làm việc. Có một dòng giờ liên kết lần chạy bộ đếm. | TSH-MF-02 |
| TSH-FR-03 | Hệ thống phải hỗ trợ nộp và duyệt bảng giờ theo kỳ. Mỗi dòng có kết quả duyệt rõ ràng. | TSH-MF-03 |
| TSH-FR-04 | Hệ thống phải hỗ trợ điều chỉnh giờ đã duyệt hoặc khóa. Xem được giờ gốc và ảnh hưởng điều chỉnh. | TSH-MF-04 |
| TSH-FR-05 | Hệ thống phải hỗ trợ tổng hợp và bàn giao giờ có thể thu phí. Giờ bàn giao có báo cáo và mã nguồn rõ ràng. | TSH-MF-05 |
| TSH-FR-06 | Hệ thống phải hỗ trợ gợi ý công việc cho bản ghi giờ nháp bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | TSH-MF-06 |
| TSH-FR-07 | Hệ thống phải hỗ trợ sinh mô tả công việc khách hàng từ log có nguồn bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | TSH-MF-07 |

1. Giờ công thực tế tách khỏi lịch dự kiến trong Planning.
2. Không ghi thời lượng âm; phát hiện khoảng thời gian trùng hoặc bộ đếm chưa dừng.
3. Giờ đã lập hóa đơn hoặc khóa không được sửa trực tiếp; điều chỉnh phải truy vết.

## 6. Main flows

### TSH-MF-01 — Ghi giờ thủ công theo công việc

- **Tác nhân chính:** Nhân viên.
- **Kích hoạt:** Kết thúc một phần công việc.
- **Tiền điều kiện:** Được tham gia dự án và kỳ chưa khóa.
- **Yêu cầu liên quan:** TSH-FR-01.

**Luồng chính**

1. Chọn ngày, dự án và công việc.
2. Nhập thời lượng và mô tả.
3. Kiểm tra khoảng trùng và giới hạn giờ.
4. Lưu dòng nháp hoặc gửi duyệt.
5. Cập nhật tổng giờ cá nhân và dự án.

**Hậu điều kiện:** Dòng giờ có người, công việc và trạng thái.

**Nhánh thay thế và ngoại lệ**

- Ngày ngoài phạm vi làm việc: yêu cầu giải trình.
- Trùng thời gian: yêu cầu sửa trước gửi.

**Tiêu chí chấp nhận TSH-AC-01:** Giờ âm hoặc trùng trái quy tắc không được gửi duyệt.

### TSH-MF-02 — Dùng bộ đếm thời gian làm việc

- **Tác nhân chính:** Nhân viên.
- **Kích hoạt:** Người dùng bắt đầu làm việc.
- **Tiền điều kiện:** Có công việc được phép ghi giờ.
- **Yêu cầu liên quan:** TSH-FR-02.

**Luồng chính**

1. Chọn công việc và bắt đầu bộ đếm.
2. Kiểm tra bộ đếm đang chạy khác.
3. Ghi mốc bắt đầu theo thời gian hệ thống.
4. Dừng bộ đếm và kiểm tra thời lượng.
5. Xác nhận chuyển thành dòng giờ nháp.

**Hậu điều kiện:** Có một dòng giờ liên kết lần chạy bộ đếm.

**Nhánh thay thế và ngoại lệ**

- Mất kết nối: giữ mốc đã lưu để phục hồi.
- Bấm dừng lặp: trả dòng giờ đã tạo.

**Tiêu chí chấp nhận TSH-AC-02:** Một lần chạy không sinh nhiều dòng giờ sau gửi lại yêu cầu.

### TSH-MF-03 — Nộp và duyệt bảng giờ theo kỳ

- **Tác nhân chính:** Nhân viên, Quản lý.
- **Kích hoạt:** Đến kỳ nộp giờ.
- **Tiền điều kiện:** Có dòng giờ đầy đủ và người duyệt.
- **Yêu cầu liên quan:** TSH-FR-03.

**Luồng chính**

1. Chọn kỳ và rà soát các dòng.
2. Hệ thống kiểm tra giờ thiếu và bất thường.
3. Nhân viên gửi bảng giờ.
4. Quản lý duyệt hoặc trả lại từng phần.
5. Ghi tổng giờ được chấp nhận và thông báo kết quả.

**Hậu điều kiện:** Mỗi dòng có kết quả duyệt rõ ràng.

**Nhánh thay thế và ngoại lệ**

- Người duyệt không còn quyền: chuyển lại tuyến duyệt.
- Dòng bị từ chối: cho sửa và gửi lại.

**Tiêu chí chấp nhận TSH-AC-03:** Tổng duyệt bằng tổng các dòng thực sự được chấp nhận.

### TSH-MF-04 — Điều chỉnh giờ đã duyệt hoặc khóa

- **Tác nhân chính:** Nhân viên, Người có quyền điều chỉnh.
- **Kích hoạt:** Phát hiện sai giờ.
- **Tiền điều kiện:** Có lý do và hồ sơ gốc.
- **Yêu cầu liên quan:** TSH-FR-04.

**Luồng chính**

1. Chọn dòng cần điều chỉnh.
2. Ghi lượng sửa và căn cứ.
3. Kiểm tra việc đã lập hóa đơn hoặc phân bổ chi phí.
4. Xin phê duyệt phương án điều chỉnh.
5. Lưu phiên bản/phiếu điều chỉnh và cập nhật tổng liên quan.

**Hậu điều kiện:** Xem được giờ gốc và ảnh hưởng điều chỉnh.

**Nhánh thay thế và ngoại lệ**

- Đã thu phí: phối hợp điều chỉnh hóa đơn.
- Không đủ quyền: không mở khóa trực tiếp.

**Tiêu chí chấp nhận TSH-AC-04:** Điều chỉnh không làm mất dấu dòng giờ đã dùng cho hóa đơn.

### TSH-MF-05 — Tổng hợp và bàn giao giờ có thể thu phí

- **Tác nhân chính:** Quản lý dự án, Người lập hóa đơn.
- **Kích hoạt:** Đến mốc báo cáo hoặc thu phí.
- **Tiền điều kiện:** Có giờ đã duyệt và quy tắc hợp đồng.
- **Yêu cầu liên quan:** TSH-FR-05.

**Luồng chính**

1. Chọn dự án, kỳ và phạm vi giờ.
2. Phân loại có thể thu phí hoặc nội bộ.
3. Đối chiếu đơn giá và phần đã bàn giao.
4. Xác nhận báo cáo hoặc yêu cầu hóa đơn.
5. Khóa phần đã chuyển và lưu tham chiếu.

**Hậu điều kiện:** Giờ bàn giao có báo cáo và mã nguồn rõ ràng.

**Nhánh thay thế và ngoại lệ**

- Thiếu đơn giá: giữ chờ xử lý.
- Yêu cầu gửi lại: không ghi nhận thu phí trùng.

**Tiêu chí chấp nhận TSH-AC-05:** Một phần giờ không được tính vào hai yêu cầu hóa đơn khác nhau.

## 7. Tích hợp liên phân hệ

| Phân hệ liên quan | Hợp đồng nghiệp vụ và trách nhiệm dữ liệu |
| --- | --- |
| Project | Kiểm tra công việc và quyền tham gia. |
| Employees / Planning | Đối chiếu lịch làm việc và khả dụng. |
| Invoicing | Chỉ chuyển phần giờ đã duyệt và đủ điều kiện thu phí. |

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

- Kiểm tra dừng bộ đếm lặp, mất kết nối và thời gian qua nửa đêm.
- Đối chiếu tổng theo người, dự án, kỳ và giờ đã bàn giao hóa đơn.

## 9. Giả định, giới hạn và điểm cần chốt

- Cần chốt đơn vị nhỏ nhất, cách làm tròn và xử lý ca qua ngày.
- Chấm công sinh trắc học và tính lương không mặc định nằm trong phân hệ.
- Các ngưỡng, biểu mẫu, chính sách và phân quyền chi tiết cần chủ nghiệp vụ phê duyệt trước khi triển khai hoặc nghiệm thu.
- Các yêu cầu cần đối chiếu quy định chuyên ngành hoặc nhà cung cấp phải được xác nhận riêng; tài liệu này không xác nhận tuân thủ pháp lý hay chứng nhận tích hợp.

## 10. Điều kiện hoàn thành bộ yêu cầu

- Chủ nghiệp vụ duyệt 7 main flow (5 nghiệp vụ và 2 AI), các nhánh lỗi và các mã TSH-AC tương ứng.
- Thiết kế màn hình, API và dữ liệu phải truy vết về mã FR/MF; các trường hợp chưa hỗ trợ được ghi nhận rõ.
- Nghiệm thu phải có dữ liệu mẫu, kết quả mong đợi, bằng chứng phân quyền, chống trùng và xử lý lỗi; mô tả yêu cầu không thay thế bằng chứng kiểm thử.

<!-- ERP_AI_AUDIT_V2 -->

## 11. Phần mềm tham khảo, phạm vi và hiện trạng

**Phạm vi phải triển khai:** 5 luồng nghiệp vụ gốc với hợp đồng RQ-CORE ở mục 12 và đúng 2 chức năng AI tự build model ở mục 13; phải chạy end-to-end trên dữ liệu/nguồn có quyền, không chỉ CRUD. Các policy chưa chốt không được tự đặt để lấp chỗ trống.

**Hiện trạng 15/12/2026:** đã có [tính năng mẫu có chú thích](Examples/README.md), [workflow](Examples/Workflow.php), bản nháp có revision/ACL/audit và kiểm tra qua queue tại `/modules/timesheets/examples`. Đây là vùng đào tạo `training_*`, chưa phải triển khai đủ 5 luồng nghiệp vụ thật hoặc hai model tự huấn luyện. Tài liệu yêu cầu không phải biên bản nghiệm thu.

| Yêu cầu / luồng nền | Phần mềm và dẫn chứng cụ thể | Cách sử dụng và giới hạn |
| --- | --- | --- |
| TSH-FR-01 / TSH-MF-01 | [ERPNEXT-TIME: ERPNext, tài liệu online kiểm tra 15/12/2026 — Timesheet](https://docs.frappe.io/erpnext/timesheets) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-01 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| TSH-FR-02 / TSH-MF-02 | [ERPNEXT-TIME: ERPNext, tài liệu online kiểm tra 15/12/2026 — Timesheet](https://docs.frappe.io/erpnext/timesheets) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-02 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| TSH-FR-03 / TSH-MF-03 | [ERPNEXT-TIME: ERPNext, tài liệu online kiểm tra 15/12/2026 — Timesheet](https://docs.frappe.io/erpnext/timesheets) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-03 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| TSH-FR-04 / TSH-MF-04 | [ERPNEXT-AMEND: ERPNext, tài liệu online kiểm tra 15/12/2026 — Edit Submitted Document](https://docs.frappe.io/erpnext/edit-submitted-document) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-04 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| TSH-FR-05 / TSH-MF-05 | [ERPNEXT-TIME: ERPNext, tài liệu online kiểm tra 15/12/2026 — Timesheet](https://docs.frappe.io/erpnext/timesheets) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-05 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |

**Các điểm phải có xác nhận G0:** Nộp/duyệt nhiều cấp, khóa kỳ, timer đồng thời, correction sau invoice và billing rate. ERPNext submit/lock/amend có dẫn chứng; tuyến duyệt riêng phải chốt bằng policy.

Nguồn/cảnh báo vòng đời được quản lý tại [REFERENCE_SOURCES.md](../../REFERENCE_SOURCES.md). Các nguồn chỉ là mục lục không được dùng làm bằng chứng cho approval, công thức hoặc chính sách chi tiết. Với phần chuyển thể từ phần mềm khác, chỉ kế thừa hành vi đã nêu, không tuyên bố target giống toàn bộ sản phẩm.

## 12. RQ nghiệp vụ làm rõ độ sâu triển khai

Mỗi dòng là hợp đồng bổ sung bắt buộc cho MF tương ứng. Dữ liệu/khóa/version phải có trong thiết kế; mẫu số dưới đây là dữ liệu kiểm tra, không phải định mức doanh nghiệp. Áp dụng transaction, idempotency, ACL và audit theo hướng dẫn custom.

| Mã RQ / main flow | Input và đối tượng cần thiết kế | Ràng buộc và logic phải hiện thực | Tình huống nghiệm thu bổ sung |
| --- | --- | --- | --- |
| TSH-RQ-CORE-01 / TSH-MF-01 | User, project/task, date/timezone, duration và note. | Chỉ task có assignment/quyền, không ghi kỳ khóa; phân biệt giờ billable/nonbillable. | Giờ âm, task không quyền hoặc kỳ khóa bị từ chối; gợi ý task AI chỉ điền nháp. |
| TSH-RQ-CORE-02 / TSH-MF-02 | Timer ID, start/stop, task và draft time entry. | Idempotent stop, đồng bộ nhiều tab; policy một timer/người cần xác nhận. | Hai tab dừng cùng timer chỉ sinh một entry; mất mạng không cộng giờ hai lần. |
| TSH-RQ-CORE-03 / TSH-MF-03 | Period, entries, approver và policy validation. | Quy trình duyệt nội bộ là policy cần chốt; submission có snapshot và version. | Sửa entry sau khi submit làm hết hiệu lực approval cũ hoặc bị chặn theo policy đã chốt. |
| TSH-RQ-CORE-04 / TSH-MF-04 | Entry đã duyệt, reason, revision và liên kết invoice nếu đã tính phí. | Không sửa âm thầm giờ đã bàn giao; correction giữ bản gốc và lý do. | Giờ đã invoice muốn giảm phải đi qua điều chỉnh có tham chiếu; không làm lệch invoice cũ. |
| TSH-RQ-CORE-05 / TSH-MF-05 | Approved entries, rate version, billable flag và invoiced quantity. | Tách ghi giờ/duyệt/tính phí; export idempotent và theo hợp đồng. | Cùng entry không vào hai invoice cho cùng phần giờ; đổi rate không thay lịch sử đã invoice. |

Không đạt nếu chỉ có tạo/sửa/xóa bảng: phải trình diễn từng điều kiện trên, cập nhật trạng thái và tích hợp với hồ sơ nguồn thực; chỗ tích hợp chưa có phải ghi pending và không tự đánh dấu thành công bằng mock. Mock chỉ dùng ở kiểm thử hợp đồng, không dùng để tuyên bố end-to-end hoàn tất.

## 13. Hai chức năng AI bắt buộc do sinh viên tự build model

Áp dụng toàn bộ [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md): tự huấn luyện/fine-tune tham số, có checkpoint, hai baseline, hai ablation, data split chống leakage, metric/slices/CI, 30 ca tích hợp cho mỗi chức năng và vận hành nội bộ. Các ngưỡng là yêu cầu đề bài chưa có kết quả đo; chỉ được điều chỉnh qua G0 trước train.

### 13.1. TSH-AI-01 — Gợi ý công việc cho bản ghi giờ nháp

- **Yêu cầu chức năng:** TSH-FR-06; main flow TSH-MF-06; nghiệm thu TSH-AC-06.
- **Phần mềm và dẫn chứng:** [D365-TIME: Microsoft Dynamics 365 Project Operations — Use Copilot in time entry](https://learn.microsoft.com/en-us/dynamics365/project-operations/time/copilot-in-time-entry); [D365-TIME-FAQ: Microsoft Dynamics 365 Project Operations — Copilot in time entry responsible AI FAQ](https://learn.microsoft.com/en-us/dynamics365/project-operations/responsible-ai/copilot-in-time-entry-faqs).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| TSH-AI-01-RQ-01 — Dữ liệu và nhãn | **Input:** Ghi chú do người dùng cung cấp, assignment được phép xem, lịch sử time entry của chính người dùng trước cutoff. **Target/ground truth:** Task/project đúng do người dùng chọn khi nộp; một mô tả có thể chưa đủ để xác định. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| TSH-AI-01-RQ-02 — Model phải tự học | Huấn luyện text–task ranker với negative tasks gần nghĩa; ngưỡng abstain khi hai task sát điểm. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| TSH-AI-01-RQ-03 — Quy mô và split | Sàn: 500 contexts, 2.000 candidates, 5.000 cặp có nhãn, 100 contexts test và ≥30% hard negatives. Group split theo nguồn query/context và thực thể; recommendation dùng chronological holdout theo user/session; không để cùng giao dịch/tài liệu/paraphrase xuất hiện ở hai tập. Đánh giá thêm cold-start/no-match; công bố candidate pool. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| TSH-AI-01-RQ-04 — Output và giải thích | Top-3 task/project và nguồn assignment; không dự đoán giờ đã làm như sự thật. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| TSH-AI-01-RQ-05 — Độ khó bắt buộc | Task trùng tên khác dự án; assignment hết hạn; việc nội bộ không tính phí; ghi chú thiếu; kỳ đã khóa. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| TSH-AI-01-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: BM25 ghi chú–task và task dùng gần nhất. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| TSH-AI-01-RQ-07 — Chất lượng định lượng | Nhóm metric **Ranking / semantic search**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| TSH-AI-01-RQ-08 — Gắn vào nghiệp vụ | TSH-MF-01: chỉ điền project/task trên nháp, người dùng tự xác nhận thời lượng; kiểm tra tránh nháp trùng. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| TSH-AI-01-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| TSH-AI-01-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ TSH-FR-06 → TSH-MF-06 → TSH-AC-06 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### TSH-MF-06 — Gợi ý công việc cho bản ghi giờ nháp

- **Tác nhân chính:** Người ghi giờ và người duyệt/bàn giao tính phí; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại TSH-MF-01; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** TSH-FR-06, toàn bộ TSH-AI-01-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Ghi chú do người dùng cung cấp, assignment được phép xem, lịch sử time entry của chính người dùng trước cutoff.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Task/project đúng do người dùng chọn khi nộp; một mô tả có thể chưa đủ để xác định.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Huấn luyện text–task ranker với negative tasks gần nghĩa; ngưỡng abstain khi hai task sát điểm.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Top-3 task/project và nguồn assignment; không dự đoán giờ đã làm như sự thật; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: TSH-MF-01: chỉ điền project/task trên nháp, người dùng tự xác nhận thời lượng; kiểm tra tránh nháp trùng.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Task trùng tên khác dự án; assignment hết hạn; việc nội bộ không tính phí; ghi chú thiếu; kỳ đã khóa; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận TSH-AC-06:** đáp ứng mười RQ của TSH-AI-01, ngưỡng nhóm Ranking / semantic search đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.

### 13.2. TSH-AI-02 — Sinh mô tả công việc khách hàng từ log có nguồn

- **Yêu cầu chức năng:** TSH-FR-07; main flow TSH-MF-07; nghiệm thu TSH-AC-07.
- **Phần mềm và dẫn chứng:** [D365-TIME: Microsoft Dynamics 365 Project Operations — Use Copilot in time entry](https://learn.microsoft.com/en-us/dynamics365/project-operations/time/copilot-in-time-entry).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| TSH-AI-02-RQ-01 — Dữ liệu và nhãn | **Input:** Time entry nháp, note/task đã có quyền; danh sách nội dung nội bộ cấm xuất cho khách. **Target/ground truth:** Cặp note nội bộ–external comment được người phụ trách duyệt và gắn nguồn. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| TSH-AI-02-RQ-02 — Model phải tự học | Fine-tune model sinh có kiểm soát tiết lộ; học chuyển cách diễn đạt, giữ thời gian/tên mốc bằng validator. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| TSH-AI-02-RQ-03 — Quy mô và split | Sàn: 500 cặp có nguồn được review; 100 input test, ≥20% ca thiếu/mâu thuẫn nguồn. Group theo tài liệu/case/thread/record gốc và biến thể; giữ test riêng có human rubric, source spans và input no-answer; không dùng model ngoài làm judge. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| TSH-AI-02-RQ-04 — Output và giải thích | External comment, source note IDs và cảnh báo thiếu chứng cứ. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| TSH-AI-02-RQ-05 — Độ khó bắt buộc | Note có secret; tên khách khác; số giờ mâu thuẫn; không có note; công việc đang làm không phải đã xong. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| TSH-AI-02-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Template tóm ý và model nền chưa fine-tune. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| TSH-AI-02-RQ-07 — Chất lượng định lượng | Nhóm metric **Grounded generation**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| TSH-AI-02-RQ-08 — Gắn vào nghiệp vụ | TSH-MF-03/05: người dùng duyệt trước khi bàn giao tính phí, không tự sửa giờ hoặc trạng thái nghiệm thu. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| TSH-AI-02-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| TSH-AI-02-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ TSH-FR-07 → TSH-MF-07 → TSH-AC-07 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### TSH-MF-07 — Sinh mô tả công việc khách hàng từ log có nguồn

- **Tác nhân chính:** Người ghi giờ và người duyệt/bàn giao tính phí; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại TSH-MF-03/05; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** TSH-FR-07, toàn bộ TSH-AI-02-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Time entry nháp, note/task đã có quyền.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Cặp note nội bộ–external comment được người phụ trách duyệt và gắn nguồn.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Fine-tune model sinh có kiểm soát tiết lộ; học chuyển cách diễn đạt, giữ thời gian/tên mốc bằng validator.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm External comment, source note IDs và cảnh báo thiếu chứng cứ; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: TSH-MF-03/05: người dùng duyệt trước khi bàn giao tính phí, không tự sửa giờ hoặc trạng thái nghiệm thu.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Note có secret; tên khách khác; số giờ mâu thuẫn; không có note; công việc đang làm không phải đã xong; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận TSH-AC-07:** đáp ứng mười RQ của TSH-AI-02, ngưỡng nhóm Grounded generation đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.
