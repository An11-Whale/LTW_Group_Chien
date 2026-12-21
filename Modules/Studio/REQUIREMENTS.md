# Bộ yêu cầu phân hệ Tùy biến biểu mẫu và quy trình (Studio)

> **BẮT BUỘC ĐỌC TRƯỚC KHI LÀM:** [Hướng dẫn kỹ thuật custom ERP.Core](../../CUSTOMIZATION_GUIDE.md). Phải khai báo thay đổi, nguồn nghiệp vụ và mã FR/MF/AC trước khi code. Thành viên commit trên fork; **chỉ Leader được ghi/tích hợp vào repo gốc**.

> **Bắt buộc bổ sung:** [Chuẩn AI tự build model](../../AI_REQUIREMENTS_STANDARD.md), [nguồn phần mềm](../../REFERENCE_SOURCES.md) và [hiện trạng triển khai](../../IMPLEMENTATION_AUDIT.md). CRUD hoặc hai nút gọi model tải sẵn không đạt nghiệm thu.

> **Đọc code mẫu trước khi sửa:** [Hướng dẫn thực hành 24 module](../../STUDENT_EXAMPLES.md) và [chú thích riêng của phân hệ](Examples/README.md).

- Phiên bản tài liệu: 2.0, rà soát ngày 15/12/2026 (bản đầu 14/12/2026).
- Trạng thái: Dự thảo yêu cầu nghiệp vụ; dùng để thống nhất phạm vi và thiết kế, không xác nhận tính năng đã triển khai.
- Mã yêu cầu: STD; nơi lưu: Modules/Studio/REQUIREMENTS.md.

## 1. Mục tiêu và phạm vi

Cho phép người được phân quyền cấu hình trường, bố cục và quy tắc nghiệp vụ trong giới hạn an toàn; quản lý phiên bản, xem trước và khôi phục cấu hình.

Năm luồng ở mục 6 và hai luồng AI ở mục 13 là phạm vi chức năng bắt buộc; mục 12 làm rõ hợp đồng dữ liệu và độ khó của từng luồng gốc. Dữ liệu nghiệp vụ thuộc doanh nghiệp/đơn vị được cấp quyền; mã định danh phải truy vết được về hồ sơ nguồn.

## 2. Căn cứ và truy vết nguồn

- Đặc tả ERP.Core, mục 4: xác định phân hệ và phạm vi nghiệp vụ; mục 5–7: module, phân quyền, dữ liệu và triển khai.
- Phiếu Phieu_SP27SE047.docx, mục 3.2(c), 3.2(d), 3.2(f): tham khảo cách tách tác nhân, yêu cầu chức năng, phi chức năng, tính nhất quán và đầu ra.
- Phiếu đăng ký mô tả Cronks; không coi nghiệp vụ game/IoT hoặc stack trong phiếu là yêu cầu ERP. Phạm vi ERP được đối chiếu thêm phần mềm chính thức tại mục 11/13. Quy tắc doanh nghiệp chưa có căn cứ phải chốt ở G0, không được tự hiện thực như nghiệp vụ mặc định.
- Xem [nguồn, quy ước và mục lục chung](../../REQUIREMENTS.md).

## 3. Tác nhân và phân quyền

| Tác nhân | Quyền và phạm vi |
| --- | --- |
| Người thiết kế nghiệp vụ | Đề xuất trường, giao diện và quy tắc trong phạm vi module. |
| Người duyệt cấu hình | Kiểm tra tác động và duyệt công bố. |
| Quản trị hệ thống | Quản lý giới hạn tùy biến và khôi phục theo quyền. |

Mọi thao tác được kiểm tra quyền tại máy chủ, kể cả mở trực tiếp đường dẫn, tải file, xuất báo cáo và tác vụ nền. Tắt phân hệ phải chặn truy cập mới; tác vụ đang xử lý phải có trạng thái truy vết.

## 4. Dữ liệu và vòng đời nghiệp vụ

| Hồ sơ/dữ liệu | Thông tin tối thiểu | Trạng thái hoặc vòng đời |
| --- | --- | --- |
| Định nghĩa trường | Mã, kiểu, nhãn, bắt buộc, giá trị mặc định, quyền | Nháp → Duyệt → Đang dùng → Ngừng hiển thị |
| Bố cục/Quy tắc | Module, màn hình, điều kiện, hành động cho phép | Nháp → Xem trước → Chờ duyệt → Công bố |
| Phiên bản cấu hình | Ảnh chụp, phụ thuộc, người duyệt, thời điểm | Dự thảo → Có hiệu lực → Được thay thế/Khôi phục |

Các nhánh hủy, từ chối hoặc điều chỉnh phải giữ lý do và liên kết bản gốc. Chuyển trạng thái đã xác nhận cần kiểm tra phiên bản hồ sơ để tránh ghi đè thay đổi đồng thời.

## 5. Yêu cầu chức năng và quy tắc

| Mã | Yêu cầu | Luồng truy vết |
| --- | --- | --- |
| STD-FR-01 | Hệ thống phải hỗ trợ đề xuất trường dữ liệu tùy biến. Có định nghĩa trường hợp lệ nhưng chưa tự áp dụng toàn hệ thống. | STD-MF-01 |
| STD-FR-02 | Hệ thống phải hỗ trợ thiết kế bố cục biểu mẫu. Bố cục có thể xem trước mà không đổi màn hình đang dùng. | STD-MF-02 |
| STD-FR-03 | Hệ thống phải hỗ trợ cấu hình kiểm tra và tuyến duyệt. Quy tắc có điều kiện, hành động và ví dụ đã rà soát. | STD-MF-03 |
| STD-FR-04 | Hệ thống phải hỗ trợ duyệt và công bố cấu hình. Bản công bố có người duyệt và thời điểm hiệu lực. | STD-MF-04 |
| STD-FR-05 | Hệ thống phải hỗ trợ khôi phục hoặc ngừng cấu hình. Hệ thống dùng cấu hình ổn định mà không mất dữ liệu lịch sử. | STD-MF-05 |
| STD-FR-06 | Hệ thống phải hỗ trợ chuyển mô tả tùy biến thành schema/dsl an toàn bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | STD-MF-06 |
| STD-FR-07 | Hệ thống phải hỗ trợ gợi ý giá trị trường có kiểu từ ngữ cảnh hồ sơ bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | STD-MF-07 |

1. Không cho cấu hình thực thi mã tùy ý, sửa quyền hệ thống hoặc bỏ qua các kiểm tra nghiệp vụ cốt lõi.
2. Ngừng hiển thị trường không đồng nghĩa xóa dữ liệu đã lưu.
3. Công bố và khôi phục phải kiểm tra phụ thuộc và tương thích dữ liệu.

## 6. Main flows

### STD-MF-01 — Đề xuất trường dữ liệu tùy biến

- **Tác nhân chính:** Người thiết kế.
- **Kích hoạt:** Nghiệp vụ cần thu thêm thông tin.
- **Tiền điều kiện:** Module cho phép mở rộng trường và người dùng có quyền.
- **Yêu cầu liên quan:** STD-FR-01.

**Luồng chính**

1. Chọn đối tượng và mã trường.
2. Chọn kiểu, nhãn và quy tắc dữ liệu.
3. Đặt quyền xem/sửa và giá trị mặc định.
4. Kiểm tra trùng mã và dữ liệu hiện có.
5. Lưu bản nháp để xem trước.

**Hậu điều kiện:** Có định nghĩa trường hợp lệ nhưng chưa tự áp dụng toàn hệ thống.

**Nhánh thay thế và ngoại lệ**

- Kiểu không hỗ trợ: từ chối.
- Trường bắt buộc mới thiếu dữ liệu cũ: cần phương án xử lý.

**Tiêu chí chấp nhận STD-AC-01:** Tạo trường không cho phép ghi đè trường hệ thống hoặc mở thêm quyền nhạy cảm.

### STD-MF-02 — Thiết kế bố cục biểu mẫu

- **Tác nhân chính:** Người thiết kế.
- **Kích hoạt:** Cần sắp xếp biểu mẫu nghiệp vụ.
- **Tiền điều kiện:** Có trường được phép dùng trên màn hình.
- **Yêu cầu liên quan:** STD-FR-02.

**Luồng chính**

1. Chọn màn hình và phiên bản nền.
2. Sắp trường, nhóm và thứ tự nhập.
3. Cấu hình hiển thị theo điều kiện được phép.
4. Xem trước bằng các vai trò mẫu.
5. Lưu bố cục cùng mô tả tác động.

**Hậu điều kiện:** Bố cục có thể xem trước mà không đổi màn hình đang dùng.

**Nhánh thay thế và ngoại lệ**

- Trường ẩn nhưng bắt buộc không có giá trị: cảnh báo chặn duyệt.
- Vai trò không được xem trường: không hiện dữ liệu trong preview.

**Tiêu chí chấp nhận STD-AC-02:** Xem trước bằng vai trò hạn chế không làm lộ dữ liệu bị bảo vệ.

### STD-MF-03 — Cấu hình kiểm tra và tuyến duyệt

- **Tác nhân chính:** Người thiết kế, Người duyệt.
- **Kích hoạt:** Cần quy tắc kiểm tra hoặc phê duyệt mới.
- **Tiền điều kiện:** Có danh sách điều kiện/hành động được hệ thống hỗ trợ.
- **Yêu cầu liên quan:** STD-FR-03.

**Luồng chính**

1. Chọn sự kiện và đối tượng áp dụng.
2. Khai báo điều kiện bằng các toán tử cho phép.
3. Chọn hành động hoặc tuyến người duyệt.
4. Chạy mô phỏng trên ca hợp lệ và không hợp lệ.
5. Lưu kết quả để trình duyệt cấu hình.

**Hậu điều kiện:** Quy tắc có điều kiện, hành động và ví dụ đã rà soát.

**Nhánh thay thế và ngoại lệ**

- Vòng lặp quy trình: chặn công bố.
- Hành động vượt điểm mở module: không cho cấu hình.

**Tiêu chí chấp nhận STD-AC-03:** Quy tắc tùy biến không vượt qua điều kiện an toàn bắt buộc của phân hệ.

### STD-MF-04 — Duyệt và công bố cấu hình

- **Tác nhân chính:** Người duyệt, Quản trị.
- **Kích hoạt:** Có yêu cầu áp dụng.
- **Tiền điều kiện:** Cấu hình nháp đã có mô phỏng và phạm vi tác động.
- **Yêu cầu liên quan:** STD-FR-04.

**Luồng chính**

1. So sánh bản nháp với bản đang dùng.
2. Kiểm tra phụ thuộc, quyền và dữ liệu cũ.
3. Duyệt thời điểm cùng phương án khôi phục.
4. Áp dụng phiên bản nhất quán trong phạm vi.
5. Kiểm tra kết quả và thông báo người sử dụng.

**Hậu điều kiện:** Bản công bố có người duyệt và thời điểm hiệu lực.

**Nhánh thay thế và ngoại lệ**

- Áp dụng lỗi: giữ hoặc phục hồi bản trước.
- Module bị tắt: không tự bật để áp dụng.

**Tiêu chí chấp nhận STD-AC-04:** Người dùng không gặp trạng thái nửa biểu mẫu cũ, nửa quy tắc mới cho cùng phiên bản.

### STD-MF-05 — Khôi phục hoặc ngừng cấu hình

- **Tác nhân chính:** Quản trị, Người duyệt.
- **Kích hoạt:** Cấu hình mới có lỗi hoặc không còn dùng.
- **Tiền điều kiện:** Có phiên bản trước và quyền khôi phục.
- **Yêu cầu liên quan:** STD-FR-05.

**Luồng chính**

1. Chọn phiên bản đích và lý do.
2. Đánh giá dữ liệu phát sinh sau công bố.
3. Xác định trường/quy tắc phải giữ để đọc lịch sử.
4. Duyệt và áp dụng khôi phục hoặc ngừng hiển thị.
5. Kiểm tra dữ liệu và lưu nhật ký thay đổi.

**Hậu điều kiện:** Hệ thống dùng cấu hình ổn định mà không mất dữ liệu lịch sử.

**Nhánh thay thế và ngoại lệ**

- Không tương thích dữ liệu: yêu cầu kế hoạch chuyển đổi riêng.
- Còn quy tắc phụ thuộc: không xóa đột ngột.

**Tiêu chí chấp nhận STD-AC-05:** Khôi phục giao diện không xóa giá trị trường đã được lưu trước đó.

## 7. Tích hợp liên phân hệ

| Phân hệ liên quan | Hợp đồng nghiệp vụ và trách nhiệm dữ liệu |
| --- | --- |
| Các module nghiệp vụ | Chỉ tùy biến các điểm mở được module công bố hỗ trợ. |
| Core phân quyền | Kiểm tra quyền thiết kế, duyệt và sử dụng; không tự cấp quyền cao hơn. |
| Documents / Dashboard | Liên kết mẫu biểu và định nghĩa hiển thị được phê duyệt khi có hỗ trợ. |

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

- Kiểm thử dữ liệu lịch sử, vai trò khác nhau và hai lần công bố cạnh tranh.
- Kiểm tra thao tác hủy/khôi phục không làm mất trường hoặc giá trị đã dùng trong chứng từ.

## 9. Giả định, giới hạn và điểm cần chốt

- Cần chốt loại trường, điểm mở module, toán tử và hành động được hỗ trợ.
- Thay đổi lược đồ phá vỡ tương thích, chạy mã tùy ý và tự sinh toàn bộ ứng dụng không thuộc phạm vi mặc định.
- Các ngưỡng, biểu mẫu, chính sách và phân quyền chi tiết cần chủ nghiệp vụ phê duyệt trước khi triển khai hoặc nghiệm thu.
- Các yêu cầu cần đối chiếu quy định chuyên ngành hoặc nhà cung cấp phải được xác nhận riêng; tài liệu này không xác nhận tuân thủ pháp lý hay chứng nhận tích hợp.

## 10. Điều kiện hoàn thành bộ yêu cầu

- Chủ nghiệp vụ duyệt 7 main flow (5 nghiệp vụ và 2 AI), các nhánh lỗi và các mã STD-AC tương ứng.
- Thiết kế màn hình, API và dữ liệu phải truy vết về mã FR/MF; các trường hợp chưa hỗ trợ được ghi nhận rõ.
- Nghiệm thu phải có dữ liệu mẫu, kết quả mong đợi, bằng chứng phân quyền, chống trùng và xử lý lỗi; mô tả yêu cầu không thay thế bằng chứng kiểm thử.

<!-- ERP_AI_AUDIT_V2 -->

## 11. Phần mềm tham khảo, phạm vi và hiện trạng

**Phạm vi phải triển khai:** 5 luồng nghiệp vụ gốc với hợp đồng RQ-CORE ở mục 12 và đúng 2 chức năng AI tự build model ở mục 13; phải chạy end-to-end trên dữ liệu/nguồn có quyền, không chỉ CRUD. Các policy chưa chốt không được tự đặt để lấp chỗ trống.

**Hiện trạng 15/12/2026:** đã có [tính năng mẫu có chú thích](Examples/README.md), [workflow](Examples/Workflow.php), bản nháp có revision/ACL/audit và kiểm tra qua queue tại `/modules/studio/examples`. Đây là vùng đào tạo `training_*`, chưa phải triển khai đủ 5 luồng nghiệp vụ thật hoặc hai model tự huấn luyện. Tài liệu yêu cầu không phải biên bản nghiệm thu.

| Yêu cầu / luồng nền | Phần mềm và dẫn chứng cụ thể | Cách sử dụng và giới hạn |
| --- | --- | --- |
| STD-FR-01 / STD-MF-01 | [Odoo 18: Fields and widgets](https://www.odoo.com/documentation/18.0/applications/studio/fields.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-01 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| STD-FR-02 / STD-MF-02 | [Odoo 18: Views](https://www.odoo.com/documentation/18.0/applications/studio/views.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-02 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| STD-FR-03 / STD-MF-03 | [Odoo 18: Approval rules](https://www.odoo.com/documentation/18.0/applications/studio/approval_rules.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-03 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| STD-FR-04 / STD-MF-04 | [Odoo 18: Models, modules, and apps](https://www.odoo.com/documentation/18.0/applications/studio/models_modules_apps.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-04 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| STD-FR-05 / STD-MF-05 | [Odoo 18: Models, modules, and apps](https://www.odoo.com/documentation/18.0/applications/studio/models_modules_apps.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-05 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |

**Các điểm phải có xác nhận G0:** Whitelist field/widget/DSL, review/publish, migration/backfill và rollback. Odoo export/import không tự chứng minh rollback runtime không mất dữ liệu; đây là extension kỹ thuật phải thiết kế và nghiệm thu.

Nguồn/cảnh báo vòng đời được quản lý tại [REFERENCE_SOURCES.md](../../REFERENCE_SOURCES.md). Các nguồn chỉ là mục lục không được dùng làm bằng chứng cho approval, công thức hoặc chính sách chi tiết. Với phần chuyển thể từ phần mềm khác, chỉ kế thừa hành vi đã nêu, không tuyên bố target giống toàn bộ sản phẩm.

## 12. RQ nghiệp vụ làm rõ độ sâu triển khai

Mỗi dòng là hợp đồng bổ sung bắt buộc cho MF tương ứng. Dữ liệu/khóa/version phải có trong thiết kế; mẫu số dưới đây là dữ liệu kiểm tra, không phải định mức doanh nghiệp. Áp dụng transaction, idempotency, ACL và audit theo hướng dẫn custom.

| Mã RQ / main flow | Input và đối tượng cần thiết kế | Ràng buộc và logic phải hiện thực | Tình huống nghiệm thu bổ sung |
| --- | --- | --- | --- |
| STD-RQ-CORE-01 / STD-MF-01 | Field technical name/type, target model, requirement link và current schema. | Tên duy nhất, type whitelist, không cho relation ngoài phạm vi. | Model đề nghị field trùng/kiểu không hỗ trợ phải bị validator từ chối, không sửa DB. |
| STD-RQ-CORE-02 / STD-MF-02 | Form/view schema, widgets, visibility rules và preview records. | Không render code tùy ý; rule phụ thuộc field phải type-check. | Biểu thức visibility tham chiếu field đã xóa bị báo lỗi trước publish. |
| STD-RQ-CORE-03 / STD-MF-03 | Validation/approval DSL, role/step, conditions và policy evidence. | Cấm eval/PHP/SQL; permission ở server, workflow cycle phải được phát hiện. | Người không quyền không thể duyệt bằng gọi API trực tiếp dù form có nút. |
| STD-RQ-CORE-04 / STD-MF-04 | Config revision, schema diff, migration plan, reviewer và sandbox result. | Dry-run và tương thích dữ liệu; publish nguyên tử hoặc rollback có trace. | Thêm required field trên dữ liệu cũ cần backfill, không làm hàng nghìn record lỗi khi publish. |
| STD-RQ-CORE-05 / STD-MF-05 | Previous revision, dependent fields/views và restore plan. | Nguồn Odoo mô tả export/import, rollback runtime là extension cần thiết kế; không hứa restore mất dữ liệu. | Rollback layout không xóa cột đã có dữ liệu; phát hiện dependency trước ngừng config. |

Không đạt nếu chỉ có tạo/sửa/xóa bảng: phải trình diễn từng điều kiện trên, cập nhật trạng thái và tích hợp với hồ sơ nguồn thực; chỗ tích hợp chưa có phải ghi pending và không tự đánh dấu thành công bằng mock. Mock chỉ dùng ở kiểm thử hợp đồng, không dùng để tuyên bố end-to-end hoàn tất.

## 13. Hai chức năng AI bắt buộc do sinh viên tự build model

Áp dụng toàn bộ [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md): tự huấn luyện/fine-tune tham số, có checkpoint, hai baseline, hai ablation, data split chống leakage, metric/slices/CI, 30 ca tích hợp cho mỗi chức năng và vận hành nội bộ. Các ngưỡng là yêu cầu đề bài chưa có kết quả đo; chỉ được điều chỉnh qua G0 trước train.

### 13.1. STD-AI-01 — Chuyển mô tả tùy biến thành schema/DSL an toàn

- **Yêu cầu chức năng:** STD-FR-06; main flow STD-MF-06; nghiệm thu STD-AC-06.
- **Phần mềm và dẫn chứng:** [POWERAPPS: Microsoft Power Apps — Copilot in Power Apps overview](https://learn.microsoft.com/en-us/power-apps/maker/canvas-apps/ai-overview).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| STD-AI-01-RQ-01 — Dữ liệu và nhãn | **Input:** Mô tả nhu cầu đã có FR/MF, schema hiện hữu, catalog kiểu trường/quan hệ/widget cho phép và quyền người thiết kế. **Target/ground truth:** Cặp mô tả–DSL đã review, cùng negative examples yêu cầu vượt quyền hoặc schema lỗi. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| STD-AI-01-RQ-02 — Model phải tự học | Fine-tune constrained semantic parser/LoRA sinh DSL có version; type-checker và compiler deterministic không nhận mã PHP/SQL. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| STD-AI-01-RQ-03 — Quy mô và split | Sàn: 500 cặp input–schema độc lập, 20 biến thể; ≥100 input test và 5 biến thể chưa thấy. Group theo brief/schema family, giữ yêu cầu/biến thể mới cho test; validator độc lập kiểm semantic/type, không chỉ JSON parse. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| STD-AI-01-RQ-04 — Output và giải thích | Schema diff, field/relation/view proposals, validation errors và nguồn câu yêu cầu. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| STD-AI-01-RQ-05 — Độ khó bắt buộc | Quan hệ vòng; trùng tên field; xóa trường có dữ liệu; yêu cầu chạy code tùy ý; prompt injection. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| STD-AI-01-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Rule/template schema và model nền chưa fine-tune. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| STD-AI-01-RQ-07 — Chất lượng định lượng | Nhóm metric **Structured schema**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| STD-AI-01-RQ-08 — Gắn vào nghiệp vụ | STD-MF-01/02/04: preview trong sandbox, Leader duyệt trước publish; không tự sửa database. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| STD-AI-01-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| STD-AI-01-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ STD-FR-06 → STD-MF-06 → STD-AC-06 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### STD-MF-06 — Chuyển mô tả tùy biến thành schema/DSL an toàn

- **Tác nhân chính:** Người thiết kế cấu hình và Leader có quyền review/publish; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại STD-MF-01/02/04; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** STD-FR-06, toàn bộ STD-AI-01-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Mô tả nhu cầu đã có FR/MF, schema hiện hữu, catalog kiểu trường/quan hệ/widget cho phép và quyền người thiết kế.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Cặp mô tả–DSL đã review, cùng negative examples yêu cầu vượt quyền hoặc schema lỗi.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Fine-tune constrained semantic parser/LoRA sinh DSL có version; type-checker và compiler deterministic không nhận mã PHP/SQL.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Schema diff, field/relation/view proposals, validation errors và nguồn câu yêu cầu; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: STD-MF-01/02/04: preview trong sandbox, Leader duyệt trước publish; không tự sửa database.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Quan hệ vòng; trùng tên field; xóa trường có dữ liệu; yêu cầu chạy code tùy ý; prompt injection; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận STD-AC-06:** đáp ứng mười RQ của STD-AI-01, ngưỡng nhóm Structured schema đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.

### 13.2. STD-AI-02 — Gợi ý giá trị trường có kiểu từ ngữ cảnh hồ sơ

- **Yêu cầu chức năng:** STD-FR-07; main flow STD-MF-07; nghiệm thu STD-AC-07.
- **Phần mềm và dẫn chứng:** [ODOO-FIELD: Odoo 19 AI / Studio — AI fields](https://www.odoo.com/documentation/19.0/applications/productivity/ai/fields.html).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| STD-AI-02-RQ-01 — Dữ liệu và nhãn | **Input:** Record snapshot, field schema đã duyệt, đoạn note/file có quyền và tập giá trị quan hệ hợp lệ. **Target/ground truth:** Field/value/span hoặc absent do người kiểm tra gán, bao gồm số/ngày/text/relation. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| STD-AI-02-RQ-02 — Model phải tự học | Fine-tune schema-conditioned extractor riêng hoặc adapter/head riêng với task schema generation; typed decoding và validation. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| STD-AI-02-RQ-03 — Quy mô và split | Sàn: 500 tài liệu/record, 20 biến thể; 100 đối tượng test, gồm 5 biến thể chưa thấy. Group theo tài liệu gốc/hồ sơ; holdout layout/schema/nguồn chưa thấy, chia trước augment/OCR biến thể; ground truth có span và absent. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| STD-AI-02-RQ-04 — Output và giải thích | Typed proposal, provenance, confidence; relation_id phải thuộc tập ứng viên hợp lệ. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| STD-AI-02-RQ-05 — Độ khó bắt buộc | Ngày mơ hồ; currency khác; lookup không tồn tại; note trái quyền; mâu thuẫn giữa nguồn; trường readonly. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| STD-AI-02-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Regex/type coercion và model nền chưa fine-tune. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| STD-AI-02-RQ-07 — Chất lượng định lượng | Nhóm metric **Extraction**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| STD-AI-02-RQ-08 — Gắn vào nghiệp vụ | STD-MF-03/04: người dùng chấp nhận từng giá trị, không vượt readonly/required/business validator. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| STD-AI-02-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| STD-AI-02-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ STD-FR-07 → STD-MF-07 → STD-AC-07 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### STD-MF-07 — Gợi ý giá trị trường có kiểu từ ngữ cảnh hồ sơ

- **Tác nhân chính:** Người thiết kế cấu hình và Leader có quyền review/publish; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại STD-MF-03/04; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** STD-FR-07, toàn bộ STD-AI-02-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Record snapshot, field schema đã duyệt, đoạn note/file có quyền và tập giá trị quan hệ hợp lệ.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Field/value/span hoặc absent do người kiểm tra gán, bao gồm số/ngày/text/relation.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Fine-tune schema-conditioned extractor riêng hoặc adapter/head riêng với task schema generation; typed decoding và validation.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Typed proposal, provenance, confidence; relation_id phải thuộc tập ứng viên hợp lệ; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: STD-MF-03/04: người dùng chấp nhận từng giá trị, không vượt readonly/required/business validator.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Ngày mơ hồ; currency khác; lookup không tồn tại; note trái quyền; mâu thuẫn giữa nguồn; trường readonly; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận STD-AC-07:** đáp ứng mười RQ của STD-AI-02, ngưỡng nhóm Extraction đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.
