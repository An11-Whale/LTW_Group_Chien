# Bộ yêu cầu phân hệ Nhân sự (Employees)

> **BẮT BUỘC ĐỌC TRƯỚC KHI LÀM:** [Hướng dẫn kỹ thuật custom ERP.Core](../../CUSTOMIZATION_GUIDE.md). Phải khai báo thay đổi, nguồn nghiệp vụ và mã FR/MF/AC trước khi code. Thành viên commit trên fork; **chỉ Leader được ghi/tích hợp vào repo gốc**.

> **Bắt buộc bổ sung:** [Chuẩn AI tự build model](../../AI_REQUIREMENTS_STANDARD.md), [nguồn phần mềm](../../REFERENCE_SOURCES.md) và [hiện trạng triển khai](../../IMPLEMENTATION_AUDIT.md). CRUD hoặc hai nút gọi model tải sẵn không đạt nghiệm thu.

> **Đọc code mẫu trước khi sửa:** [Hướng dẫn thực hành 24 module](../../STUDENT_EXAMPLES.md) và [chú thích riêng của phân hệ](Examples/README.md).

- Phiên bản tài liệu: 2.0, rà soát ngày 15/12/2026 (bản đầu 14/12/2026).
- Trạng thái: Dự thảo yêu cầu nghiệp vụ; dùng để thống nhất phạm vi và thiết kế, không xác nhận tính năng đã triển khai.
- Mã yêu cầu: HR; nơi lưu: Modules/Employees/REQUIREMENTS.md.

## 1. Mục tiêu và phạm vi

Quản lý hồ sơ nhân viên, cơ cấu tổ chức, hợp đồng và vòng đời làm việc; cung cấp thông tin nguồn lực có kiểm soát cho các phân hệ khác.

Năm luồng ở mục 6 và hai luồng AI ở mục 13 là phạm vi chức năng bắt buộc; mục 12 làm rõ hợp đồng dữ liệu và độ khó của từng luồng gốc. Dữ liệu nghiệp vụ thuộc doanh nghiệp/đơn vị được cấp quyền; mã định danh phải truy vết được về hồ sơ nguồn.

## 2. Căn cứ và truy vết nguồn

- Đặc tả ERP.Core, mục 4: xác định phân hệ và phạm vi nghiệp vụ; mục 5–7: module, phân quyền, dữ liệu và triển khai.
- Phiếu Phieu_SP27SE047.docx, mục 3.2(c), 3.2(d), 3.2(f): tham khảo cách tách tác nhân, yêu cầu chức năng, phi chức năng, tính nhất quán và đầu ra.
- Phiếu đăng ký mô tả Cronks; không coi nghiệp vụ game/IoT hoặc stack trong phiếu là yêu cầu ERP. Phạm vi ERP được đối chiếu thêm phần mềm chính thức tại mục 11/13. Quy tắc doanh nghiệp chưa có căn cứ phải chốt ở G0, không được tự hiện thực như nghiệp vụ mặc định.
- Xem [nguồn, quy ước và mục lục chung](../../REQUIREMENTS.md).

## 3. Tác nhân và phân quyền

| Tác nhân | Quyền và phạm vi |
| --- | --- |
| Nhân viên | Xem hồ sơ cá nhân và gửi yêu cầu được phép. |
| Chuyên viên nhân sự | Quản lý hồ sơ theo đơn vị được giao. |
| Quản lý/Người duyệt | Duyệt thay đổi và tiếp nhận bàn giao. |

Mọi thao tác được kiểm tra quyền tại máy chủ, kể cả mở trực tiếp đường dẫn, tải file, xuất báo cáo và tác vụ nền. Tắt phân hệ phải chặn truy cập mới; tác vụ đang xử lý phải có trạng thái truy vết.

## 4. Dữ liệu và vòng đời nghiệp vụ

| Hồ sơ/dữ liệu | Thông tin tối thiểu | Trạng thái hoặc vòng đời |
| --- | --- | --- |
| Nhân viên | Mã, thông tin liên hệ, đơn vị, chức danh, ngày hiệu lực | Chờ tiếp nhận → Đang làm → Tạm ngưng/Đã nghỉ |
| Hợp đồng | Nhân viên, thời hạn, loại, file, người duyệt | Nháp → Chờ duyệt → Hiệu lực → Hết hạn/Chấm dứt |
| Biến động nhân sự | Loại thay đổi, ngày hiệu lực, lý do, người duyệt | Đề nghị → Duyệt/Từ chối → Áp dụng |

Các nhánh hủy, từ chối hoặc điều chỉnh phải giữ lý do và liên kết bản gốc. Chuyển trạng thái đã xác nhận cần kiểm tra phiên bản hồ sơ để tránh ghi đè thay đổi đồng thời.

## 5. Yêu cầu chức năng và quy tắc

| Mã | Yêu cầu | Luồng truy vết |
| --- | --- | --- |
| HR-FR-01 | Hệ thống phải hỗ trợ tiếp nhận nhân viên mới. Nhân viên có hồ sơ hợp lệ và mốc bắt đầu làm việc. | HR-MF-01 |
| HR-FR-02 | Hệ thống phải hỗ trợ điều chuyển hoặc thay đổi hồ sơ công việc. Xem được thông tin trước/sau và thời gian hiệu lực. | HR-MF-02 |
| HR-FR-03 | Hệ thống phải hỗ trợ lập và gia hạn hợp đồng lao động. Hợp đồng có trạng thái ký và lịch hiệu lực rõ ràng. | HR-MF-03 |
| HR-FR-04 | Hệ thống phải hỗ trợ duyệt nghỉ và cập nhật khả dụng nguồn lực. Khoảng nghỉ được duyệt phản ánh trên lịch nguồn lực. | HR-MF-04 |
| HR-FR-05 | Hệ thống phải hỗ trợ thực hiện nghỉ việc và bàn giao. Nhân viên ngừng hoạt động nhưng lịch sử nghiệp vụ được giữ. | HR-MF-05 |
| HR-FR-06 | Hệ thống phải hỗ trợ trích và chuẩn hóa kỹ năng từ hồ sơ có consent bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | HR-MF-06 |
| HR-FR-07 | Hệ thống phải hỗ trợ gợi ý đào tạo theo kỹ năng còn thiếu bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | HR-MF-07 |

1. Thông tin nhạy cảm phải có quyền riêng; quản lý trực tiếp không mặc nhiên xem toàn bộ hồ sơ.
2. Thay đổi cơ cấu và hợp đồng giữ lịch sử hiệu lực, không ghi đè quá khứ.
3. Trạng thái nghỉ việc phải được chuyển tới quy trình thu hồi tài khoản và nguồn lực.

## 6. Main flows

### HR-MF-01 — Tiếp nhận nhân viên mới

- **Tác nhân chính:** Nhân sự, Quản lý.
- **Kích hoạt:** Bắt đầu thủ tục tiếp nhận.
- **Tiền điều kiện:** Có đơn vị và vị trí đã được chấp thuận.
- **Yêu cầu liên quan:** HR-FR-01.

**Luồng chính**

1. Tạo hồ sơ và kiểm tra mã trùng.
2. Ghi thông tin làm việc và ngày bắt đầu.
3. Thu thập hồ sơ bắt buộc theo danh mục.
4. Trình người có quyền xác nhận tiếp nhận.
5. Kích hoạt hồ sơ và bàn giao cấp quyền.

**Hậu điều kiện:** Nhân viên có hồ sơ hợp lệ và mốc bắt đầu làm việc.

**Nhánh thay thế và ngoại lệ**

- Thiếu hồ sơ: giữ chờ tiếp nhận.
- Trùng định danh: đối chiếu trước khi tạo.

**Tiêu chí chấp nhận HR-AC-01:** Cùng một hồ sơ tiếp nhận gửi lại không tạo hai nhân viên.

### HR-MF-02 — Điều chuyển hoặc thay đổi hồ sơ công việc

- **Tác nhân chính:** Nhân sự, Quản lý.
- **Kích hoạt:** Có quyết định thay đổi.
- **Tiền điều kiện:** Nhân viên đang có hồ sơ hiệu lực.
- **Yêu cầu liên quan:** HR-FR-02.

**Luồng chính**

1. Chọn nhân viên và loại biến động.
2. Nhập đơn vị/chức danh mới, ngày hiệu lực.
3. Kiểm tra xung đột quyết định và cấp quản lý.
4. Trình duyệt cùng căn cứ thay đổi.
5. Áp dụng đúng ngày và lưu lịch sử.

**Hậu điều kiện:** Xem được thông tin trước/sau và thời gian hiệu lực.

**Nhánh thay thế và ngoại lệ**

- Ngày hiệu lực chồng lấn: chặn áp dụng.
- Thay đổi hồi tố: yêu cầu duyệt và đối soát liên quan.

**Tiêu chí chấp nhận HR-AC-02:** Báo cáo tại ngày quá khứ vẫn trả cơ cấu có hiệu lực lúc đó.

### HR-MF-03 — Lập và gia hạn hợp đồng lao động

- **Tác nhân chính:** Nhân sự, Người duyệt.
- **Kích hoạt:** Cần ký mới hoặc gia hạn.
- **Tiền điều kiện:** Có nhân viên và loại hợp đồng được cấu hình.
- **Yêu cầu liên quan:** HR-FR-03.

**Luồng chính**

1. Chọn hồ sơ và thời hạn hợp đồng.
2. Soạn điều khoản theo mẫu được duyệt.
3. Kiểm tra thời gian và hợp đồng liên quan.
4. Trình duyệt/ký qua quy trình được phép.
5. Ghi nhận hiệu lực và nhắc thời hạn.

**Hậu điều kiện:** Hợp đồng có trạng thái ký và lịch hiệu lực rõ ràng.

**Nhánh thay thế và ngoại lệ**

- Chưa ký đủ: không đánh dấu hoàn tất ký.
- Mốc hợp đồng bất hợp lệ: yêu cầu sửa.

**Tiêu chí chấp nhận HR-AC-03:** Lưu được hợp đồng gốc và bản gia hạn, không ghi đè file đã ký.

### HR-MF-04 — Duyệt nghỉ và cập nhật khả dụng nguồn lực

- **Tác nhân chính:** Nhân viên, Quản lý.
- **Kích hoạt:** Nhân viên gửi yêu cầu nghỉ.
- **Tiền điều kiện:** Có lịch làm việc và chính sách nghỉ đã chốt.
- **Yêu cầu liên quan:** HR-FR-04.

**Luồng chính**

1. Chọn loại nghỉ và khoảng thời gian.
2. Kiểm tra trùng lịch và điều kiện được nghỉ.
3. Chuyển người duyệt phù hợp.
4. Xác nhận kết quả và lý do.
5. Cập nhật khả dụng cho Planning và thông báo người liên quan.

**Hậu điều kiện:** Khoảng nghỉ được duyệt phản ánh trên lịch nguồn lực.

**Nhánh thay thế và ngoại lệ**

- Không đủ điều kiện: từ chối có lý do.
- Hủy nghỉ đã duyệt: đối soát lịch trước khi thay đổi.

**Tiêu chí chấp nhận HR-AC-04:** Không phân công như người hoàn toàn khả dụng trong thời gian nghỉ đã duyệt.

### HR-MF-05 — Thực hiện nghỉ việc và bàn giao

- **Tác nhân chính:** Nhân sự, Quản lý.
- **Kích hoạt:** Mở hồ sơ nghỉ việc.
- **Tiền điều kiện:** Có quyết định và ngày kết thúc làm việc.
- **Yêu cầu liên quan:** HR-FR-05.

**Luồng chính**

1. Xác nhận nhân viên và ngày kết thúc.
2. Lập danh sách công việc, tài sản và quyền cần bàn giao.
3. Các bên xác nhận phần trách nhiệm.
4. Thu hồi quyền theo thời điểm được duyệt.
5. Đóng hồ sơ và giữ lịch sử theo chính sách.

**Hậu điều kiện:** Nhân viên ngừng hoạt động nhưng lịch sử nghiệp vụ được giữ.

**Nhánh thay thế và ngoại lệ**

- Bàn giao chưa xong: ghi việc còn tồn, không che dữ liệu.
- Có hợp đồng/nhiệm vụ đang mở: chuyển người phụ trách.

**Tiêu chí chấp nhận HR-AC-05:** Nhân viên đã thu hồi tài khoản không truy cập được dữ liệu bảo vệ.

## 7. Tích hợp liên phân hệ

| Phân hệ liên quan | Hợp đồng nghiệp vụ và trách nhiệm dữ liệu |
| --- | --- |
| Planning | Cung cấp ngày hiệu lực làm việc và khả dụng, không tiết lộ hồ sơ nhạy cảm. |
| Timesheets / Project | Cung cấp mã nhân viên, đơn vị và quan hệ quản lý. |
| Documents / Sign | Giữ tệp hợp đồng và kết quả ký theo quyền. |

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

- Kiểm tra quyền tự xem hồ sơ so với quyền của quản lý và nhân sự.
- Kiểm tra thay đổi hiệu lực trong tương lai và hồi tố mà không mất lịch sử.

## 9. Giả định, giới hạn và điểm cần chốt

- Chính sách nghỉ, dữ liệu nhạy cảm và thời hạn lưu phải được doanh nghiệp phê duyệt.
- Tính lương, bảo hiểm và quyết toán chuyên ngành không nằm trong phạm vi mặc định.
- Các ngưỡng, biểu mẫu, chính sách và phân quyền chi tiết cần chủ nghiệp vụ phê duyệt trước khi triển khai hoặc nghiệm thu.
- Các yêu cầu cần đối chiếu quy định chuyên ngành hoặc nhà cung cấp phải được xác nhận riêng; tài liệu này không xác nhận tuân thủ pháp lý hay chứng nhận tích hợp.

## 10. Điều kiện hoàn thành bộ yêu cầu

- Chủ nghiệp vụ duyệt 7 main flow (5 nghiệp vụ và 2 AI), các nhánh lỗi và các mã HR-AC tương ứng.
- Thiết kế màn hình, API và dữ liệu phải truy vết về mã FR/MF; các trường hợp chưa hỗ trợ được ghi nhận rõ.
- Nghiệm thu phải có dữ liệu mẫu, kết quả mong đợi, bằng chứng phân quyền, chống trùng và xử lý lỗi; mô tả yêu cầu không thay thế bằng chứng kiểm thử.

<!-- ERP_AI_AUDIT_V2 -->

## 11. Phần mềm tham khảo, phạm vi và hiện trạng

**Phạm vi phải triển khai:** 5 luồng nghiệp vụ gốc với hợp đồng RQ-CORE ở mục 12 và đúng 2 chức năng AI tự build model ở mục 13; phải chạy end-to-end trên dữ liệu/nguồn có quyền, không chỉ CRUD. Các policy chưa chốt không được tự đặt để lấp chỗ trống.

**Hiện trạng 15/12/2026:** đã có [tính năng mẫu có chú thích](Examples/README.md), [workflow](Examples/Workflow.php), bản nháp có revision/ACL/audit và kiểm tra qua queue tại `/modules/employees/examples`. Đây là vùng đào tạo `training_*`, chưa phải triển khai đủ 5 luồng nghiệp vụ thật hoặc hai model tự huấn luyện. Tài liệu yêu cầu không phải biên bản nghiệm thu.

| Yêu cầu / luồng nền | Phần mềm và dẫn chứng cụ thể | Cách sử dụng và giới hạn |
| --- | --- | --- |
| HR-FR-01 / HR-MF-01 | [Odoo 18: New employees](https://www.odoo.com/documentation/18.0/applications/hr/employees/new_employee.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-01 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| HR-FR-02 / HR-MF-02 | [Odoo 18: Departments](https://www.odoo.com/documentation/18.0/applications/hr/employees/departments.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-02 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| HR-FR-03 / HR-MF-03 | [Odoo 18: Contracts](https://www.odoo.com/documentation/18.0/applications/hr/payroll/contracts.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-03 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| HR-FR-04 / HR-MF-04 | [Odoo 18: Time off](https://www.odoo.com/documentation/18.0/applications/hr/time_off.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-04 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| HR-FR-05 / HR-MF-05 | [Odoo 18: Offboarding](https://www.odoo.com/documentation/18.0/applications/hr/employees/offboarding.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-05 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |

**Các điểm phải có xác nhận G0:** Hiệu lực điều chuyển, hợp đồng, loại nghỉ, quyền PII và consent kỹ năng/đào tạo. Hợp đồng/nghỉ phép tham khảo Odoo Payroll/Time off, không giả định tất cả là tính năng Employees gốc.

Nguồn/cảnh báo vòng đời được quản lý tại [REFERENCE_SOURCES.md](../../REFERENCE_SOURCES.md). Các nguồn chỉ là mục lục không được dùng làm bằng chứng cho approval, công thức hoặc chính sách chi tiết. Với phần chuyển thể từ phần mềm khác, chỉ kế thừa hành vi đã nêu, không tuyên bố target giống toàn bộ sản phẩm.

## 12. RQ nghiệp vụ làm rõ độ sâu triển khai

Mỗi dòng là hợp đồng bổ sung bắt buộc cho MF tương ứng. Dữ liệu/khóa/version phải có trong thiết kế; mẫu số dưới đây là dữ liệu kiểm tra, không phải định mức doanh nghiệp. Áp dụng transaction, idempotency, ACL và audit theo hướng dẫn custom.

| Mã RQ / main flow | Input và đối tượng cần thiết kế | Ràng buộc và logic phải hiện thực | Tình huống nghiệm thu bổ sung |
| --- | --- | --- | --- |
| HR-RQ-CORE-01 / HR-MF-01 | Employee profile, company, department, manager và ngày hiệu lực. | PII theo quyền; resume và kỹ năng có consent; không tự lấy skill AI làm dữ kiện. | Nhân viên tự xem đúng phạm vi; resume riêng không bị dùng cho model khi chưa đồng ý. |
| HR-RQ-CORE-02 / HR-MF-02 | Department/job/manager change, effective date và history. | Lưu hiệu lực thay đổi, không sửa mất lịch sử; đồng bộ Planning theo mốc. | Điều chuyển tương lai không đổi owner/quyền hiện tại sớm hơn ngày hiệu lực. |
| HR-RQ-CORE-03 / HR-MF-03 | Contract version, effective dates, loại và chữ ký/approval reference. | Odoo Payroll Contracts là nguồn bổ trợ; policy pháp lý/duyệt phải xác nhận riêng. | Hai hợp đồng giao nhau bị phát hiện theo policy, không tự kết luận hiệu lực pháp lý. |
| HR-RQ-CORE-04 / HR-MF-04 | Time-off type, interval/timezone, balance và approver. | Nguồn nghiệp vụ Odoo Time off; chống trùng và kiểm tra khả dụng sau duyệt. | Nghỉ giao với ca đã công bố phải xuất cảnh báo và sự kiện, không âm thầm xóa lịch. |
| HR-RQ-CORE-05 / HR-MF-05 | Exit date, handover list, account access và asset references. | Thu hồi theo mốc, giữ lịch sử hồ sơ được phép giữ; không hard-delete hàng loạt. | Offboarding retry không thu hồi/ghi nhận trả tài sản hai lần; hồ sơ lịch sử vẫn truy vết được. |

Không đạt nếu chỉ có tạo/sửa/xóa bảng: phải trình diễn từng điều kiện trên, cập nhật trạng thái và tích hợp với hồ sơ nguồn thực; chỗ tích hợp chưa có phải ghi pending và không tự đánh dấu thành công bằng mock. Mock chỉ dùng ở kiểm thử hợp đồng, không dùng để tuyên bố end-to-end hoàn tất.

## 13. Hai chức năng AI bắt buộc do sinh viên tự build model

Áp dụng toàn bộ [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md): tự huấn luyện/fine-tune tham số, có checkpoint, hai baseline, hai ablation, data split chống leakage, metric/slices/CI, 30 ca tích hợp cho mỗi chức năng và vận hành nội bộ. Các ngưỡng là yêu cầu đề bài chưa có kết quả đo; chỉ được điều chỉnh qua G0 trước train.

### 13.1. HR-AI-01 — Trích và chuẩn hóa kỹ năng từ hồ sơ có consent

- **Yêu cầu chức năng:** HR-FR-06; main flow HR-MF-06; nghiệm thu HR-AC-06.
- **Phần mềm và dẫn chứng:** [SAP-SKILL: SAP SuccessFactors Talent Intelligence Hub, 2H 2026 — Adding Skills from Resume Using AI](https://help.sap.com/docs/successfactors-release-information/8e0d540f96474717bbf18df51e54e522/4289c888a9ab4f5087cbdda9058b9f4e.html).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| HR-AI-01-RQ-01 — Dữ liệu và nhãn | **Input:** Resume/chứng chỉ/đào tạo được phép dùng, taxonomy skill có phiên bản; loại trường nhạy cảm không cần thiết. **Target/ground truth:** Span kỹ năng và canonical_skill_id do nhân viên/chuyên viên xác nhận; không gán kỹ năng chỉ vì xuất hiện ở mục sở thích. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| HR-AI-01-RQ-02 — Model phải tự học | Fine-tune NER/span extractor kết hợp learned entity linker, có lớp unknown và căn cứ theo trang. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| HR-AI-01-RQ-03 — Quy mô và split | Sàn: 500 tài liệu/record, 20 biến thể; 100 đối tượng test, gồm 5 biến thể chưa thấy. Group theo tài liệu gốc/hồ sơ; holdout layout/schema/nguồn chưa thấy, chia trước augment/OCR biến thể; ground truth có span và absent. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| HR-AI-01-RQ-04 — Output và giải thích | Skill, canonical_id, source span/page, confidence và cờ cần nhân viên xác nhận. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| HR-AI-01-RQ-05 — Độ khó bắt buộc | Viết tắt; kỹ năng phủ định/chưa học; tên công cụ giống công ty; CV song ngữ; taxonomy mới. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| HR-AI-01-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Dictionary/fuzzy linking và frozen NER. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| HR-AI-01-RQ-07 — Chất lượng định lượng | Nhóm metric **Extraction**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| HR-AI-01-RQ-08 — Gắn vào nghiệp vụ | HR-MF-01/02: thêm đề nghị hồ sơ kỹ năng; không chấm tuyển dụng/sa thải/hiệu suất. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| HR-AI-01-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| HR-AI-01-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ HR-FR-06 → HR-MF-06 → HR-AC-06 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### HR-MF-06 — Trích và chuẩn hóa kỹ năng từ hồ sơ có consent

- **Tác nhân chính:** Nhân viên sở hữu hồ sơ, chuyên viên nhân sự/đào tạo theo consent; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại HR-MF-01/02; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** HR-FR-06, toàn bộ HR-AI-01-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Resume/chứng chỉ/đào tạo được phép dùng, taxonomy skill có phiên bản.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Span kỹ năng và canonical_skill_id do nhân viên/chuyên viên xác nhận; không gán kỹ năng chỉ vì xuất hiện ở mục sở thích.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Fine-tune NER/span extractor kết hợp learned entity linker, có lớp unknown và căn cứ theo trang.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Skill, canonical_id, source span/page, confidence và cờ cần nhân viên xác nhận; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: HR-MF-01/02: thêm đề nghị hồ sơ kỹ năng; không chấm tuyển dụng/sa thải/hiệu suất.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Viết tắt; kỹ năng phủ định/chưa học; tên công cụ giống công ty; CV song ngữ; taxonomy mới; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận HR-AC-06:** đáp ứng mười RQ của HR-AI-01, ngưỡng nhóm Extraction đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.

### 13.2. HR-AI-02 — Gợi ý đào tạo theo kỹ năng còn thiếu

- **Yêu cầu chức năng:** HR-FR-07; main flow HR-MF-07; nghiệm thu HR-AC-07.
- **Phần mềm và dẫn chứng:** [SAP-LEARN: SAP SuccessFactors Learning, 2H 2026 — Enabling Personalized Recommendations from Admin Center](https://help.sap.com/docs/SAP_SUCCESSFACTORS_LEARNING/7cfc08e8202d4898ae59a3d124d46de2/enabling-personalized-recommendations-from-admin-center).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| HR-AI-02-RQ-01 — Dữ liệu và nhãn | **Input:** Kỹ năng đã xác nhận, mục tiêu tự chọn, khóa học có skill/prerequisite, tương tác consent trước cutoff. **Target/ground truth:** Khóa học được lựa chọn/hoàn tất cùng phản hồi phù hợp; không coi thiếu click là không đủ năng lực. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| HR-AI-02-RQ-02 — Model phải tự học | Huấn luyện hybrid skill-gap và user–course recommender; học ranking từ lịch sử và nội dung course. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| HR-AI-02-RQ-03 — Quy mô và split | Sàn: 500 contexts, 2.000 candidates, 5.000 cặp có nhãn, 100 contexts test và ≥30% hard negatives. Group split theo nguồn query/context và thực thể; recommendation dùng chronological holdout theo user/session; không để cùng giao dịch/tài liệu/paraphrase xuất hiện ở hai tập. Đánh giá thêm cold-start/no-match; công bố candidate pool. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| HR-AI-02-RQ-04 — Output và giải thích | Top-5 khóa, skill mục tiêu, điều kiện tiên quyết và lý do phù hợp. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| HR-AI-02-RQ-05 — Độ khó bắt buộc | Nhân viên mới; course mới; thiếu điều kiện học; khóa ngừng mở; opt-out. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| HR-AI-02-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Content skill overlap và popularity theo nhóm kỹ năng. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| HR-AI-02-RQ-07 — Chất lượng định lượng | Nhóm metric **Ranking / semantic search**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| HR-AI-02-RQ-08 — Gắn vào nghiệp vụ | HR-MF-02: danh sách phát triển tự nguyện; không tự thay hợp đồng hoặc lịch làm. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| HR-AI-02-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| HR-AI-02-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ HR-FR-07 → HR-MF-07 → HR-AC-07 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### HR-MF-07 — Gợi ý đào tạo theo kỹ năng còn thiếu

- **Tác nhân chính:** Nhân viên sở hữu hồ sơ, chuyên viên nhân sự/đào tạo theo consent; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại HR-MF-02; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** HR-FR-07, toàn bộ HR-AI-02-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Kỹ năng đã xác nhận, mục tiêu tự chọn, khóa học có skill/prerequisite, tương tác consent trước cutoff.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Khóa học được lựa chọn/hoàn tất cùng phản hồi phù hợp; không coi thiếu click là không đủ năng lực.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Huấn luyện hybrid skill-gap và user–course recommender; học ranking từ lịch sử và nội dung course.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Top-5 khóa, skill mục tiêu, điều kiện tiên quyết và lý do phù hợp; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: HR-MF-02: danh sách phát triển tự nguyện; không tự thay hợp đồng hoặc lịch làm.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Nhân viên mới; course mới; thiếu điều kiện học; khóa ngừng mở; opt-out; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận HR-AC-07:** đáp ứng mười RQ của HR-AI-02, ngưỡng nhóm Ranking / semantic search đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.
