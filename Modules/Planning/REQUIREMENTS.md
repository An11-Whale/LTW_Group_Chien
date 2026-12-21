# Bộ yêu cầu phân hệ Kế hoạch (Planning)

> **BẮT BUỘC ĐỌC TRƯỚC KHI LÀM:** [Hướng dẫn kỹ thuật custom ERP.Core](../../CUSTOMIZATION_GUIDE.md). Phải khai báo thay đổi, nguồn nghiệp vụ và mã FR/MF/AC trước khi code. Thành viên commit trên fork; **chỉ Leader được ghi/tích hợp vào repo gốc**.

> **Bắt buộc bổ sung:** [Chuẩn AI tự build model](../../AI_REQUIREMENTS_STANDARD.md), [nguồn phần mềm](../../REFERENCE_SOURCES.md) và [hiện trạng triển khai](../../IMPLEMENTATION_AUDIT.md). CRUD hoặc hai nút gọi model tải sẵn không đạt nghiệm thu.

> **Đọc code mẫu trước khi sửa:** [Hướng dẫn thực hành 24 module](../../STUDENT_EXAMPLES.md) và [chú thích riêng của phân hệ](Examples/README.md).

- Phiên bản tài liệu: 2.0, rà soát ngày 15/12/2026 (bản đầu 14/12/2026).
- Trạng thái: Dự thảo yêu cầu nghiệp vụ; dùng để thống nhất phạm vi và thiết kế, không xác nhận tính năng đã triển khai.
- Mã yêu cầu: PLN; nơi lưu: Modules/Planning/REQUIREMENTS.md.

## 1. Mục tiêu và phạm vi

Lập lịch ca và phân bổ nguồn lực, kiểm soát xung đột và công bố lịch làm việc; giữ tách biệt với giờ làm thực tế.

Năm luồng ở mục 6 và hai luồng AI ở mục 13 là phạm vi chức năng bắt buộc; mục 12 làm rõ hợp đồng dữ liệu và độ khó của từng luồng gốc. Dữ liệu nghiệp vụ thuộc doanh nghiệp/đơn vị được cấp quyền; mã định danh phải truy vết được về hồ sơ nguồn.

## 2. Căn cứ và truy vết nguồn

- Đặc tả ERP.Core, mục 4: xác định phân hệ và phạm vi nghiệp vụ; mục 5–7: module, phân quyền, dữ liệu và triển khai.
- Phiếu Phieu_SP27SE047.docx, mục 3.2(c), 3.2(d), 3.2(f): tham khảo cách tách tác nhân, yêu cầu chức năng, phi chức năng, tính nhất quán và đầu ra.
- Phiếu đăng ký mô tả Cronks; không coi nghiệp vụ game/IoT hoặc stack trong phiếu là yêu cầu ERP. Phạm vi ERP được đối chiếu thêm phần mềm chính thức tại mục 11/13. Quy tắc doanh nghiệp chưa có căn cứ phải chốt ở G0, không được tự hiện thực như nghiệp vụ mặc định.
- Xem [nguồn, quy ước và mục lục chung](../../REQUIREMENTS.md).

## 3. Tác nhân và phân quyền

| Tác nhân | Quyền và phạm vi |
| --- | --- |
| Điều phối viên | Lập lịch cho phạm vi quản lý. |
| Quản lý | Duyệt công bố và ngoại lệ nguồn lực. |
| Nhân viên | Xem lịch của mình và phản hồi thay đổi. |

Mọi thao tác được kiểm tra quyền tại máy chủ, kể cả mở trực tiếp đường dẫn, tải file, xuất báo cáo và tác vụ nền. Tắt phân hệ phải chặn truy cập mới; tác vụ đang xử lý phải có trạng thái truy vết.

## 4. Dữ liệu và vòng đời nghiệp vụ

| Hồ sơ/dữ liệu | Thông tin tối thiểu | Trạng thái hoặc vòng đời |
| --- | --- | --- |
| Ca/lịch | Nguồn lực, vị trí, công việc, bắt đầu/kết thúc, múi giờ | Nháp → Chờ duyệt → Công bố → Kết thúc/Hủy |
| Khả dụng | Nhân viên/thiết bị, lịch chuẩn, nghỉ, sức chứa | Có hiệu lực theo khoảng thời gian |
| Thay đổi lịch | Lịch gốc, lý do, phương án thay thế | Đề nghị → Duyệt/Từ chối → Áp dụng |

Các nhánh hủy, từ chối hoặc điều chỉnh phải giữ lý do và liên kết bản gốc. Chuyển trạng thái đã xác nhận cần kiểm tra phiên bản hồ sơ để tránh ghi đè thay đổi đồng thời.

## 5. Yêu cầu chức năng và quy tắc

| Mã | Yêu cầu | Luồng truy vết |
| --- | --- | --- |
| PLN-FR-01 | Hệ thống phải hỗ trợ thiết lập khả dụng và năng lực nguồn lực. Có dữ liệu khả dụng dùng để kiểm tra lịch. | PLN-MF-01 |
| PLN-FR-02 | Hệ thống phải hỗ trợ lập lịch và phân công công việc. Lịch nháp gắn người, việc và thời gian. | PLN-MF-02 |
| PLN-FR-03 | Hệ thống phải hỗ trợ duyệt và công bố lịch. Người được phân công thấy đúng lịch công bố. | PLN-MF-03 |
| PLN-FR-04 | Hệ thống phải hỗ trợ xử lý đổi ca hoặc thay người. Lịch mới truy vết được lịch cũ và người phê duyệt. | PLN-MF-04 |
| PLN-FR-05 | Hệ thống phải hỗ trợ so sánh kế hoạch với thực tế. Báo cáo phân biệt rõ dự kiến, thực tế và thiếu dữ liệu. | PLN-MF-05 |
| PLN-FR-06 | Hệ thống phải hỗ trợ ước lượng thời lượng công việc trước khi xếp lịch bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | PLN-MF-06 |
| PLN-FR-07 | Hệ thống phải hỗ trợ xếp hạng nguồn lực hợp lệ cho công việc bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | PLN-MF-07 |

1. Không mặc định người nghỉ hoặc thiết bị bảo trì là nguồn lực sẵn sàng.
2. Xung đột vượt sức chứa phải được chặn hoặc có ngoại lệ được duyệt theo chính sách.
3. Lịch công bố đổi phải có phiên bản và thông báo; không tự sửa Timesheets.

## 6. Main flows

### PLN-MF-01 — Thiết lập khả dụng và năng lực nguồn lực

- **Tác nhân chính:** Điều phối viên.
- **Kích hoạt:** Bắt đầu kỳ lập kế hoạch.
- **Tiền điều kiện:** Có nguồn lực và quyền quản lý.
- **Yêu cầu liên quan:** PLN-FR-01.

**Luồng chính**

1. Chọn nguồn lực và khoảng ngày.
2. Ghi lịch chuẩn, năng lực và sức chứa.
3. Đối chiếu nghỉ phép và giới hạn làm việc.
4. Rà soát dữ liệu thiếu hoặc chồng lấn.
5. Lưu phiên bản khả dụng cho kỳ.

**Hậu điều kiện:** Có dữ liệu khả dụng dùng để kiểm tra lịch.

**Nhánh thay thế và ngoại lệ**

- Lịch hiệu lực chồng nhau: yêu cầu xử lý.
- Nhân viên đã nghỉ: không thêm khả dụng mới.

**Tiêu chí chấp nhận PLN-AC-01:** Khoảng nghỉ đã duyệt được trừ khỏi khả dụng.

### PLN-MF-02 — Lập lịch và phân công công việc

- **Tác nhân chính:** Điều phối viên.
- **Kích hoạt:** Có việc/ca cần bố trí.
- **Tiền điều kiện:** Có nhu cầu và dữ liệu khả dụng.
- **Yêu cầu liên quan:** PLN-FR-02.

**Luồng chính**

1. Chọn công việc và thời gian cần.
2. Tìm nguồn lực đúng năng lực.
3. Ước lượng tải và kiểm tra lịch trùng.
4. Chọn phương án phân công.
5. Lưu lịch nháp cùng các cảnh báo.

**Hậu điều kiện:** Lịch nháp gắn người, việc và thời gian.

**Nhánh thay thế và ngoại lệ**

- Không có người phù hợp: giữ nhu cầu chưa phân công.
- Vượt sức chứa: yêu cầu đổi hoặc duyệt ngoại lệ.

**Tiêu chí chấp nhận PLN-AC-02:** Lịch xung đột không được công bố như lịch hợp lệ bình thường.

### PLN-MF-03 — Duyệt và công bố lịch

- **Tác nhân chính:** Quản lý.
- **Kích hoạt:** Điều phối đề nghị công bố.
- **Tiền điều kiện:** Lịch nháp đã rà soát xung đột.
- **Yêu cầu liên quan:** PLN-FR-03.

**Luồng chính**

1. Mở lịch và danh sách cảnh báo.
2. Kiểm tra năng lực và các ngoại lệ.
3. Duyệt hoặc trả lại lịch.
4. Ghi phiên bản công bố.
5. Thông báo người liên quan và cho xem lịch theo quyền.

**Hậu điều kiện:** Người được phân công thấy đúng lịch công bố.

**Nhánh thay thế và ngoại lệ**

- Nguồn lực đổi khả dụng trước duyệt: kiểm tra lại.
- Thông báo lỗi: giữ kết quả công bố và cho gửi lại.

**Tiêu chí chấp nhận PLN-AC-03:** Nhân viên không thấy lịch nháp hoặc lịch ngoài quyền được cấp.

### PLN-MF-04 — Xử lý đổi ca hoặc thay người

- **Tác nhân chính:** Nhân viên, Điều phối, Quản lý.
- **Kích hoạt:** Phát sinh nghỉ đột xuất hoặc đề nghị đổi.
- **Tiền điều kiện:** Có ca công bố và lý do thay đổi.
- **Yêu cầu liên quan:** PLN-FR-04.

**Luồng chính**

1. Gửi yêu cầu thay ca/người.
2. Tìm phương án thay thế đủ năng lực.
3. Kiểm tra xung đột và điều kiện hai bên.
4. Người có quyền duyệt phương án.
5. Cập nhật phiên bản lịch và thông báo.

**Hậu điều kiện:** Lịch mới truy vết được lịch cũ và người phê duyệt.

**Nhánh thay thế và ngoại lệ**

- Chưa có người thay: giữ ca cần xử lý.
- Hai người cùng đổi một ca: kiểm tra phiên bản trước áp dụng.

**Tiêu chí chấp nhận PLN-AC-04:** Thay đổi cũ không ghi đè một lần đổi ca mới hơn.

### PLN-MF-05 — So sánh kế hoạch với thực tế

- **Tác nhân chính:** Quản lý.
- **Kích hoạt:** Đến kỳ đánh giá tải nguồn lực.
- **Tiền điều kiện:** Có lịch công bố và dữ liệu thực hiện.
- **Yêu cầu liên quan:** PLN-FR-05.

**Luồng chính**

1. Chọn kỳ, đội và loại nguồn lực.
2. Lấy lịch kế hoạch cùng giờ thực tế được duyệt.
3. Tính phần thiếu, vượt và chưa có dữ liệu.
4. Xem chi tiết nguyên nhân theo công việc.
5. Lưu báo cáo hoặc tạo nhu cầu điều chỉnh kỳ sau.

**Hậu điều kiện:** Báo cáo phân biệt rõ dự kiến, thực tế và thiếu dữ liệu.

**Nhánh thay thế và ngoại lệ**

- Chưa có giờ thực tế: hiển thị chưa ghi nhận.
- Khác múi giờ: chuẩn hóa trước so sánh.

**Tiêu chí chấp nhận PLN-AC-05:** Giờ thực tế thiếu không bị hiển thị thành số không đã xác nhận.

## 7. Tích hợp liên phân hệ

| Phân hệ liên quan | Hợp đồng nghiệp vụ và trách nhiệm dữ liệu |
| --- | --- |
| Employees | Nhận tình trạng làm việc, lịch nghỉ và phạm vi quản lý. |
| Project / Manufacturing | Nhận nhu cầu công việc và năng lực cần có. |
| Timesheets | Cung cấp kế hoạch để so sánh với giờ thực tế. |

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

- Kiểm thử lịch qua ngày, khác múi giờ và hai lần đổi ca đồng thời.
- Mọi ngoại lệ xung đột phải truy được người duyệt và lý do.

## 9. Giả định, giới hạn và điểm cần chốt

- Cần chốt lịch chuẩn, năng lực, giới hạn tải và tuyến duyệt.
- Tự động tối ưu lịch toàn cục không thuộc phạm vi mặc định.
- Các ngưỡng, biểu mẫu, chính sách và phân quyền chi tiết cần chủ nghiệp vụ phê duyệt trước khi triển khai hoặc nghiệm thu.
- Các yêu cầu cần đối chiếu quy định chuyên ngành hoặc nhà cung cấp phải được xác nhận riêng; tài liệu này không xác nhận tuân thủ pháp lý hay chứng nhận tích hợp.

## 10. Điều kiện hoàn thành bộ yêu cầu

- Chủ nghiệp vụ duyệt 7 main flow (5 nghiệp vụ và 2 AI), các nhánh lỗi và các mã PLN-AC tương ứng.
- Thiết kế màn hình, API và dữ liệu phải truy vết về mã FR/MF; các trường hợp chưa hỗ trợ được ghi nhận rõ.
- Nghiệm thu phải có dữ liệu mẫu, kết quả mong đợi, bằng chứng phân quyền, chống trùng và xử lý lỗi; mô tả yêu cầu không thay thế bằng chứng kiểm thử.

<!-- ERP_AI_AUDIT_V2 -->

## 11. Phần mềm tham khảo, phạm vi và hiện trạng

**Phạm vi phải triển khai:** 5 luồng nghiệp vụ gốc với hợp đồng RQ-CORE ở mục 12 và đúng 2 chức năng AI tự build model ở mục 13; phải chạy end-to-end trên dữ liệu/nguồn có quyền, không chỉ CRUD. Các policy chưa chốt không được tự đặt để lấp chỗ trống.

**Hiện trạng 15/12/2026:** đã có [tính năng mẫu có chú thích](Examples/README.md), [workflow](Examples/Workflow.php), bản nháp có revision/ACL/audit và kiểm tra qua queue tại `/modules/planning/examples`. Đây là vùng đào tạo `training_*`, chưa phải triển khai đủ 5 luồng nghiệp vụ thật hoặc hai model tự huấn luyện. Tài liệu yêu cầu không phải biên bản nghiệm thu.

| Yêu cầu / luồng nền | Phần mềm và dẫn chứng cụ thể | Cách sử dụng và giới hạn |
| --- | --- | --- |
| PLN-FR-01 / PLN-MF-01 | [Odoo 18: Planning](https://www.odoo.com/documentation/18.0/applications/services/planning.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-01 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| PLN-FR-02 / PLN-MF-02 | [Odoo 18: Planning](https://www.odoo.com/documentation/18.0/applications/services/planning.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-02 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| PLN-FR-03 / PLN-MF-03 | [Odoo 18: Planning](https://www.odoo.com/documentation/18.0/applications/services/planning.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-03 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| PLN-FR-04 / PLN-MF-04 | [Odoo 18: Planning](https://www.odoo.com/documentation/18.0/applications/services/planning.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-04 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| PLN-FR-05 / PLN-MF-05 | [Odoo 18: Planning](https://www.odoo.com/documentation/18.0/applications/services/planning.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-05 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |

**Các điểm phải có xác nhận G0:** Thời gian làm việc, timezone, chứng chỉ hợp lệ, đổi ca và điều kiện công bố; định nghĩa labor/elapsed time. Nguồn RSO là optimization, không được gán cho vendor một ML ranker chưa chứng minh.

Nguồn/cảnh báo vòng đời được quản lý tại [REFERENCE_SOURCES.md](../../REFERENCE_SOURCES.md). Các nguồn chỉ là mục lục không được dùng làm bằng chứng cho approval, công thức hoặc chính sách chi tiết. Với phần chuyển thể từ phần mềm khác, chỉ kế thừa hành vi đã nêu, không tuyên bố target giống toàn bộ sản phẩm.

## 12. RQ nghiệp vụ làm rõ độ sâu triển khai

Mỗi dòng là hợp đồng bổ sung bắt buộc cho MF tương ứng. Dữ liệu/khóa/version phải có trong thiết kế; mẫu số dưới đây là dữ liệu kiểm tra, không phải định mức doanh nghiệp. Áp dụng transaction, idempotency, ACL và audit theo hướng dẫn custom.

| Mã RQ / main flow | Input và đối tượng cần thiết kế | Ràng buộc và logic phải hiện thực | Tình huống nghiệm thu bổ sung |
| --- | --- | --- | --- |
| PLN-RQ-CORE-01 / PLN-MF-01 | Resource, skills/chứng chỉ, timezone, calendar và time off. | Không coi skill AI chưa xác nhận là năng lực hợp lệ; kiểm tra hiệu lực chứng chỉ. | Ca qua nửa đêm và ngày nghỉ vẫn tính đúng availability, chứng chỉ hết hạn bị loại. |
| PLN-RQ-CORE-02 / PLN-MF-02 | Task requirement, duration, candidate resources và schedule version. | Hard constraints trước learned ranking; không overlap và không vượt khả dụng. | Hai planner cùng gán một người vào hai ca giao nhau: chỉ một lịch được xác nhận. |
| PLN-RQ-CORE-03 / PLN-MF-03 | Schedule snapshot, resources được thông báo và trạng thái publish. | Chỉ publish version hợp lệ; notification chạy nền và chống trùng. | Retry publish không gửi lặp và không công bố lịch có xung đột mới phát sinh. |
| PLN-RQ-CORE-04 / PLN-MF-04 | Original shift, replacement candidates, reason và effective time. | Đổi ca kiểm tra lại quyền/năng lực/availability; source có switch và unassignment. | Người thay đã có ca giao nhau bị chặn dù AI xếp hạng cao. |
| PLN-RQ-CORE-05 / PLN-MF-05 | Planned hours, timesheet actual, cùng task/resource/time range. | Nguồn Planning + Timesheets; đối chiếu không sửa actual, thiếu liên kết phải cảnh báo. | Giờ dự kiến khác giờ thực tế được giải thích từ nguồn; không lấy elapsed time thay labor hours. |

Không đạt nếu chỉ có tạo/sửa/xóa bảng: phải trình diễn từng điều kiện trên, cập nhật trạng thái và tích hợp với hồ sơ nguồn thực; chỗ tích hợp chưa có phải ghi pending và không tự đánh dấu thành công bằng mock. Mock chỉ dùng ở kiểm thử hợp đồng, không dùng để tuyên bố end-to-end hoàn tất.

## 13. Hai chức năng AI bắt buộc do sinh viên tự build model

Áp dụng toàn bộ [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md): tự huấn luyện/fine-tune tham số, có checkpoint, hai baseline, hai ablation, data split chống leakage, metric/slices/CI, 30 ca tích hợp cho mỗi chức năng và vận hành nội bộ. Các ngưỡng là yêu cầu đề bài chưa có kết quả đo; chỉ được điều chỉnh qua G0 trước train.

### 13.1. PLN-AI-01 — Ước lượng thời lượng công việc trước khi xếp lịch

- **Yêu cầu chức năng:** PLN-FR-06; main flow PLN-MF-06; nghiệm thu PLN-AC-06.
- **Phần mềm và dẫn chứng:** [D365-PROJECT: Microsoft Dynamics 365 Project Operations — Copilot for project overview](https://learn.microsoft.com/en-us/dynamics365/project-operations/project-management/copilot-features).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| PLN-AI-01-RQ-01 — Dữ liệu và nhãn | **Input:** Mô tả task, loại dịch vụ, độ phức tạp, effort/khả dụng đã biết và lịch sử task hoàn tất; không lấy actual tương lai. **Target/ground truth:** Thời lượng thực tế theo loại task sau đóng; phân biệt elapsed time với giờ lao động. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| PLN-AI-01-RQ-02 — Model phải tự học | Huấn luyện duration regressor có quantile; đặc trưng text và loại công việc, báo uncertainty cho task mới. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| PLN-AI-01-RQ-03 — Quy mô và split | Sàn: 2.000 đối tượng đủ kết quả, ≥20 nhóm; holdout thời gian và nhóm mới. Split theo thời gian phát sinh và holdout nhóm mới; chỉ feature đã biết lúc ước lượng, nhãn censored/partial không thay bằng 0. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| PLN-AI-01-RQ-04 — Output và giải thích | p50/p90 duration, đơn vị và nhóm dữ liệu tham chiếu. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| PLN-AI-01-RQ-05 — Độ khó bắt buộc | Task bị chặn lâu; multi-resource; chưa có task tương tự; thiếu actual; thay scope. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| PLN-AI-01-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Median theo loại task và linear regression effort. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| PLN-AI-01-RQ-07 — Chất lượng định lượng | Nhóm metric **Regression**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| PLN-AI-01-RQ-08 — Gắn vào nghiệp vụ | PLN-MF-02: biến thể task duration của Project Operations cho lịch nội bộ; không tự đổi giờ công đã ghi. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| PLN-AI-01-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| PLN-AI-01-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ PLN-FR-06 → PLN-MF-06 → PLN-AC-06 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### PLN-MF-06 — Ước lượng thời lượng công việc trước khi xếp lịch

- **Tác nhân chính:** Người lập lịch và quản lý nguồn lực; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại PLN-MF-02; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** PLN-FR-06, toàn bộ PLN-AI-01-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Mô tả task, loại dịch vụ, độ phức tạp, effort/khả dụng đã biết và lịch sử task hoàn tất.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Thời lượng thực tế theo loại task sau đóng; phân biệt elapsed time với giờ lao động.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Huấn luyện duration regressor có quantile; đặc trưng text và loại công việc, báo uncertainty cho task mới.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm p50/p90 duration, đơn vị và nhóm dữ liệu tham chiếu; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: PLN-MF-02: biến thể task duration của Project Operations cho lịch nội bộ; không tự đổi giờ công đã ghi.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Task bị chặn lâu; multi-resource; chưa có task tương tự; thiếu actual; thay scope; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận PLN-AC-06:** đáp ứng mười RQ của PLN-AI-01, ngưỡng nhóm Regression đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.

### 13.2. PLN-AI-02 — Xếp hạng nguồn lực hợp lệ cho công việc

- **Yêu cầu chức năng:** PLN-FR-07; main flow PLN-MF-07; nghiệm thu PLN-AC-07.
- **Phần mềm và dẫn chứng:** [D365-RSO: Microsoft Dynamics 365 Field Service — Overview of Resource Scheduling Optimization](https://learn.microsoft.com/en-gb/dynamics365/field-service/rso-overview).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| PLN-AI-02-RQ-01 — Dữ liệu và nhãn | **Input:** Task requirement, skill đã xác nhận, lịch khả dụng/ca/nghỉ và địa điểm nếu có; không dùng thuộc tính nhạy cảm. **Target/ground truth:** Pairwise preference của người lập lịch giữa các ứng viên hợp lệ; lịch sử chọn chỉ là weak label cần kiểm tra bias. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| PLN-AI-02-RQ-02 — Model phải tự học | Huấn luyện learned ranker sau hard-filter; solver/validator xử lý xung đột và giới hạn ca, model không thay constraint. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| PLN-AI-02-RQ-03 — Quy mô và split | Sàn: 500 contexts, 2.000 candidates, 5.000 cặp có nhãn, 100 contexts test và ≥30% hard negatives. Group split theo nguồn query/context và thực thể; recommendation dùng chronological holdout theo user/session; không để cùng giao dịch/tài liệu/paraphrase xuất hiện ở hai tập. Đánh giá thêm cold-start/no-match; công bố candidate pool. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| PLN-AI-02-RQ-04 — Output và giải thích | Top-5 ứng viên với yếu tố phù hợp và lịch nháp, cờ không có lời giải. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| PLN-AI-02-RQ-05 — Độ khó bắt buộc | Skill chứng chỉ hết hạn; nghỉ được duyệt; đổi ca đồng thời; nhiều task cùng tranh nguồn lực; ứng viên mới. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| PLN-AI-02-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Greedy skill/availability và constraint optimizer không có learned score. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| PLN-AI-02-RQ-07 — Chất lượng định lượng | Nhóm metric **Ranking / semantic search**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| PLN-AI-02-RQ-08 — Gắn vào nghiệp vụ | PLN-MF-02/04: đề xuất lịch nháp để quản lý duyệt; nguồn mô tả optimization, learned ranker là yêu cầu kỹ thuật ERP.Core. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| PLN-AI-02-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| PLN-AI-02-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ PLN-FR-07 → PLN-MF-07 → PLN-AC-07 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### PLN-MF-07 — Xếp hạng nguồn lực hợp lệ cho công việc

- **Tác nhân chính:** Người lập lịch và quản lý nguồn lực; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại PLN-MF-02/04; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** PLN-FR-07, toàn bộ PLN-AI-02-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Task requirement, skill đã xác nhận, lịch khả dụng/ca/nghỉ và địa điểm nếu có.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Pairwise preference của người lập lịch giữa các ứng viên hợp lệ; lịch sử chọn chỉ là weak label cần kiểm tra bias.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Huấn luyện learned ranker sau hard-filter; solver/validator xử lý xung đột và giới hạn ca, model không thay constraint.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Top-5 ứng viên với yếu tố phù hợp và lịch nháp, cờ không có lời giải; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: PLN-MF-02/04: đề xuất lịch nháp để quản lý duyệt; nguồn mô tả optimization, learned ranker là yêu cầu kỹ thuật ERP.Core.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Skill chứng chỉ hết hạn; nghỉ được duyệt; đổi ca đồng thời; nhiều task cùng tranh nguồn lực; ứng viên mới; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận PLN-AC-07:** đáp ứng mười RQ của PLN-AI-02, ngưỡng nhóm Ranking / semantic search đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.
