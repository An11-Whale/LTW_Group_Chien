# Bộ yêu cầu phân hệ Dự án (Project)

> **BẮT BUỘC ĐỌC TRƯỚC KHI LÀM:** [Hướng dẫn kỹ thuật custom ERP.Core](../../CUSTOMIZATION_GUIDE.md). Phải khai báo thay đổi, nguồn nghiệp vụ và mã FR/MF/AC trước khi code. Thành viên commit trên fork; **chỉ Leader được ghi/tích hợp vào repo gốc**.

> **Bắt buộc bổ sung:** [Chuẩn AI tự build model](../../AI_REQUIREMENTS_STANDARD.md), [nguồn phần mềm](../../REFERENCE_SOURCES.md) và [hiện trạng triển khai](../../IMPLEMENTATION_AUDIT.md). CRUD hoặc hai nút gọi model tải sẵn không đạt nghiệm thu.

> **Đọc code mẫu trước khi sửa:** [Hướng dẫn thực hành 24 module](../../STUDENT_EXAMPLES.md) và [chú thích riêng của phân hệ](Examples/README.md).

- Phiên bản tài liệu: 2.0, rà soát ngày 15/12/2026 (bản đầu 14/12/2026).
- Trạng thái: Dự thảo yêu cầu nghiệp vụ; dùng để thống nhất phạm vi và thiết kế, không xác nhận tính năng đã triển khai.
- Mã yêu cầu: PRJ; nơi lưu: Modules/Project/REQUIREMENTS.md.

## 1. Mục tiêu và phạm vi

Quản lý dự án, công việc, mốc bàn giao và tiến độ; kết nối nguồn lực, giờ công và hồ sơ nghiệm thu.

Năm luồng ở mục 6 và hai luồng AI ở mục 13 là phạm vi chức năng bắt buộc; mục 12 làm rõ hợp đồng dữ liệu và độ khó của từng luồng gốc. Dữ liệu nghiệp vụ thuộc doanh nghiệp/đơn vị được cấp quyền; mã định danh phải truy vết được về hồ sơ nguồn.

## 2. Căn cứ và truy vết nguồn

- Đặc tả ERP.Core, mục 4: xác định phân hệ và phạm vi nghiệp vụ; mục 5–7: module, phân quyền, dữ liệu và triển khai.
- Phiếu Phieu_SP27SE047.docx, mục 3.2(c), 3.2(d), 3.2(f): tham khảo cách tách tác nhân, yêu cầu chức năng, phi chức năng, tính nhất quán và đầu ra.
- Phiếu đăng ký mô tả Cronks; không coi nghiệp vụ game/IoT hoặc stack trong phiếu là yêu cầu ERP. Phạm vi ERP được đối chiếu thêm phần mềm chính thức tại mục 11/13. Quy tắc doanh nghiệp chưa có căn cứ phải chốt ở G0, không được tự hiện thực như nghiệp vụ mặc định.
- Xem [nguồn, quy ước và mục lục chung](../../REQUIREMENTS.md).

## 3. Tác nhân và phân quyền

| Tác nhân | Quyền và phạm vi |
| --- | --- |
| Quản lý dự án | Lập kế hoạch, phân công và chốt mốc. |
| Thành viên | Thực hiện công việc được giao. |
| Người nghiệm thu | Đánh giá bàn giao trong phạm vi được phân quyền. |

Mọi thao tác được kiểm tra quyền tại máy chủ, kể cả mở trực tiếp đường dẫn, tải file, xuất báo cáo và tác vụ nền. Tắt phân hệ phải chặn truy cập mới; tác vụ đang xử lý phải có trạng thái truy vết.

## 4. Dữ liệu và vòng đời nghiệp vụ

| Hồ sơ/dữ liệu | Thông tin tối thiểu | Trạng thái hoặc vòng đời |
| --- | --- | --- |
| Dự án | Mục tiêu, chủ trì, thành viên, thời hạn, ngân sách tham chiếu | Nháp → Đang thực hiện → Tạm dừng → Hoàn tất/Hủy |
| Công việc | Người nhận, ưu tiên, hạn, phụ thuộc, ước lượng | Chờ làm → Đang làm → Chờ kiểm tra → Hoàn tất; Bị chặn |
| Mốc bàn giao | Phạm vi, minh chứng, người nghiệm thu | Dự kiến → Đề nghị nghiệm thu → Chấp nhận/Trả lại |

Các nhánh hủy, từ chối hoặc điều chỉnh phải giữ lý do và liên kết bản gốc. Chuyển trạng thái đã xác nhận cần kiểm tra phiên bản hồ sơ để tránh ghi đè thay đổi đồng thời.

## 5. Yêu cầu chức năng và quy tắc

| Mã | Yêu cầu | Luồng truy vết |
| --- | --- | --- |
| PRJ-FR-01 | Hệ thống phải hỗ trợ khởi tạo dự án và phân quyền. Dự án có người chịu trách nhiệm và phạm vi truy cập. | PRJ-MF-01 |
| PRJ-FR-02 | Hệ thống phải hỗ trợ phân rã công việc và lập kế hoạch. Công việc có người nhận và quan hệ phụ thuộc rõ ràng. | PRJ-MF-02 |
| PRJ-FR-03 | Hệ thống phải hỗ trợ theo dõi thực hiện và xử lý việc bị chặn. Tiến độ và vướng mắc có lịch sử cập nhật. | PRJ-MF-03 |
| PRJ-FR-04 | Hệ thống phải hỗ trợ nghiệm thu mốc bàn giao. Mốc có kết quả nghiệm thu và liên kết minh chứng. | PRJ-MF-04 |
| PRJ-FR-05 | Hệ thống phải hỗ trợ đóng dự án và tổng hợp kết quả. Dự án kết thúc có kết quả và phần tồn được công khai. | PRJ-MF-05 |
| PRJ-FR-06 | Hệ thống phải hỗ trợ đề xuất phân rã wbs có cấu trúc và truy vết phạm vi bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | PRJ-MF-06 |
| PRJ-FR-07 | Hệ thống phải hỗ trợ nhận diện rủi ro tiến độ từ snapshot dự án bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | PRJ-MF-07 |

1. Tiến độ tổng phải theo quy tắc được chốt, không chỉ đếm thao tác kéo thẻ.
2. Việc phụ thuộc hoặc bị chặn phải hiển thị nguyên nhân.
3. Hoàn tất dự án không xóa giờ công, tài liệu và chi phí đã phát sinh.

## 6. Main flows

### PRJ-MF-01 — Khởi tạo dự án và phân quyền

- **Tác nhân chính:** Quản lý dự án.
- **Kích hoạt:** Một dự án được phê duyệt khởi động.
- **Tiền điều kiện:** Có phạm vi và chủ trì được chấp thuận.
- **Yêu cầu liên quan:** PRJ-FR-01.

**Luồng chính**

1. Nhập mục tiêu và thời hạn dự án.
2. Xác định thành viên và quyền truy cập.
3. Khai báo mốc chính và tài liệu nền.
4. Kiểm tra dữ liệu bắt buộc.
5. Xác nhận đưa dự án vào thực hiện.

**Hậu điều kiện:** Dự án có người chịu trách nhiệm và phạm vi truy cập.

**Nhánh thay thế và ngoại lệ**

- Thiếu chủ trì: giữ nháp.
- Mời người ngoài phạm vi: yêu cầu cấp quyền phù hợp.

**Tiêu chí chấp nhận PRJ-AC-01:** Người ngoài dự án không đọc được công việc hay tài liệu riêng.

### PRJ-MF-02 — Phân rã công việc và lập kế hoạch

- **Tác nhân chính:** Quản lý dự án.
- **Kích hoạt:** Cần lập hoặc cập nhật kế hoạch.
- **Tiền điều kiện:** Dự án còn hoạt động.
- **Yêu cầu liên quan:** PRJ-FR-02.

**Luồng chính**

1. Tạo nhóm việc và nhiệm vụ.
2. Ghi kết quả mong đợi, ước lượng và hạn.
3. Khai báo phụ thuộc và mốc liên quan.
4. Phân công người thực hiện và kiểm tra tải.
5. Chốt kế hoạch làm cơ sở theo dõi.

**Hậu điều kiện:** Công việc có người nhận và quan hệ phụ thuộc rõ ràng.

**Nhánh thay thế và ngoại lệ**

- Phụ thuộc tạo vòng lặp: chặn lưu quan hệ.
- Người nhận quá tải: cần điều phối lại.

**Tiêu chí chấp nhận PRJ-AC-02:** Không tạo chuỗi phụ thuộc vòng hoặc giao cho người không có quyền tham gia.

### PRJ-MF-03 — Theo dõi thực hiện và xử lý việc bị chặn

- **Tác nhân chính:** Thành viên, Quản lý.
- **Kích hoạt:** Bắt đầu hoặc cập nhật tiến độ.
- **Tiền điều kiện:** Có công việc được phân công.
- **Yêu cầu liên quan:** PRJ-FR-03.

**Luồng chính**

1. Mở nhiệm vụ và đọc tiêu chí hoàn tất.
2. Cập nhật trạng thái cùng minh chứng.
3. Ghi giờ hoặc liên kết Timesheets.
4. Đánh dấu vướng mắc và người cần xử lý.
5. Quản lý theo dõi thay đổi và điều chỉnh ưu tiên.

**Hậu điều kiện:** Tiến độ và vướng mắc có lịch sử cập nhật.

**Nhánh thay thế và ngoại lệ**

- Không đủ điều kiện chuyển bước: hiển thị việc còn thiếu.
- Hai lần sửa đồng thời: yêu cầu tải bản mới.

**Tiêu chí chấp nhận PRJ-AC-03:** Công việc bị chặn không bị tính như đã hoàn thành.

### PRJ-MF-04 — Nghiệm thu mốc bàn giao

- **Tác nhân chính:** Thành viên, Người nghiệm thu.
- **Kích hoạt:** Đội thực hiện đề nghị nghiệm thu.
- **Tiền điều kiện:** Có mốc, tiêu chí và hồ sơ minh chứng.
- **Yêu cầu liên quan:** PRJ-FR-04.

**Luồng chính**

1. Chọn mốc và danh sách sản phẩm bàn giao.
2. Nộp tài liệu và kết quả liên quan.
3. Người có quyền kiểm tra từng tiêu chí.
4. Ghi chấp nhận hoặc yêu cầu sửa.
5. Chốt kết quả và bàn giao phần đủ điều kiện thu phí.

**Hậu điều kiện:** Mốc có kết quả nghiệm thu và liên kết minh chứng.

**Nhánh thay thế và ngoại lệ**

- Thiếu bằng chứng: trả bổ sung.
- Tài liệu bị đổi sau nộp: yêu cầu nộp phiên bản rõ ràng.

**Tiêu chí chấp nhận PRJ-AC-04:** Xác định được đúng phiên bản tài liệu đã được nghiệm thu.

### PRJ-MF-05 — Đóng dự án và tổng hợp kết quả

- **Tác nhân chính:** Quản lý dự án.
- **Kích hoạt:** Có yêu cầu kết thúc dự án.
- **Tiền điều kiện:** Các nghĩa vụ đã được đối chiếu.
- **Yêu cầu liên quan:** PRJ-FR-05.

**Luồng chính**

1. Rà soát việc và mốc còn mở.
2. Đối chiếu giờ công, chi phí và hóa đơn.
3. Ghi phần chuyển giao hoặc ngoại lệ được duyệt.
4. Chốt báo cáo kết quả dự án.
5. Đóng dự án và chuyển dữ liệu sang chế độ lưu trữ.

**Hậu điều kiện:** Dự án kết thúc có kết quả và phần tồn được công khai.

**Nhánh thay thế và ngoại lệ**

- Còn việc bắt buộc: chặn đóng hoặc chuyển giao có duyệt.
- Cần mở lại: lưu lý do và người thực hiện.

**Tiêu chí chấp nhận PRJ-AC-05:** Sau đóng, lịch sử vẫn xem được nhưng không phát sinh giờ mới trái quyền.

## 7. Tích hợp liên phân hệ

| Phân hệ liên quan | Hợp đồng nghiệp vụ và trách nhiệm dữ liệu |
| --- | --- |
| Planning | Bàn giao nhu cầu nguồn lực và lịch dự kiến. |
| Timesheets | Nhận giờ thực tế đã duyệt. |
| Documents / Discuss / Invoicing | Liên kết tài liệu, trao đổi và mốc đủ điều kiện thu phí. |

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

- Kiểm tra phân quyền khi đổi thành viên và khi xuất báo cáo.
- Đối chiếu tiến độ tổng với công việc và mốc đã chấp nhận.

## 9. Giả định, giới hạn và điểm cần chốt

- Cần chốt cách tính tiến độ và quy trình nghiệm thu của doanh nghiệp.
- Quản lý danh mục đầu tư và lập dự toán chuyên ngành là phạm vi mở rộng.
- Các ngưỡng, biểu mẫu, chính sách và phân quyền chi tiết cần chủ nghiệp vụ phê duyệt trước khi triển khai hoặc nghiệm thu.
- Các yêu cầu cần đối chiếu quy định chuyên ngành hoặc nhà cung cấp phải được xác nhận riêng; tài liệu này không xác nhận tuân thủ pháp lý hay chứng nhận tích hợp.

## 10. Điều kiện hoàn thành bộ yêu cầu

- Chủ nghiệp vụ duyệt 7 main flow (5 nghiệp vụ và 2 AI), các nhánh lỗi và các mã PRJ-AC tương ứng.
- Thiết kế màn hình, API và dữ liệu phải truy vết về mã FR/MF; các trường hợp chưa hỗ trợ được ghi nhận rõ.
- Nghiệm thu phải có dữ liệu mẫu, kết quả mong đợi, bằng chứng phân quyền, chống trùng và xử lý lỗi; mô tả yêu cầu không thay thế bằng chứng kiểm thử.

<!-- ERP_AI_AUDIT_V2 -->

## 11. Phần mềm tham khảo, phạm vi và hiện trạng

**Phạm vi phải triển khai:** 5 luồng nghiệp vụ gốc với hợp đồng RQ-CORE ở mục 12 và đúng 2 chức năng AI tự build model ở mục 13; phải chạy end-to-end trên dữ liệu/nguồn có quyền, không chỉ CRUD. Các policy chưa chốt không được tự đặt để lấp chỗ trống.

**Hiện trạng 15/12/2026:** đã có [tính năng mẫu có chú thích](Examples/README.md), [workflow](Examples/Workflow.php), bản nháp có revision/ACL/audit và kiểm tra qua queue tại `/modules/project/examples`. Đây là vùng đào tạo `training_*`, chưa phải triển khai đủ 5 luồng nghiệp vụ thật hoặc hai model tự huấn luyện. Tài liệu yêu cầu không phải biên bản nghiệm thu.

| Yêu cầu / luồng nền | Phần mềm và dẫn chứng cụ thể | Cách sử dụng và giới hạn |
| --- | --- | --- |
| PRJ-FR-01 / PRJ-MF-01 | [Odoo 18: Project management](https://www.odoo.com/documentation/18.0/applications/services/project/project_management.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-01 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| PRJ-FR-02 / PRJ-MF-02 | [Odoo 18: Sub-tasks](https://www.odoo.com/documentation/18.0/applications/services/project/tasks/sub-tasks.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-02 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| PRJ-FR-03 / PRJ-MF-03 | [Odoo 18: Task dependencies](https://www.odoo.com/documentation/18.0/applications/services/project/tasks/task_dependencies.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-03 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| PRJ-FR-04 / PRJ-MF-04 | [Odoo 18: Task stages and statuses](https://www.odoo.com/documentation/18.0/applications/services/project/tasks/task_stages_statuses.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-04 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| PRJ-FR-05 / PRJ-MF-05 | [Odoo 18: Project profitability](https://www.odoo.com/documentation/18.0/applications/services/project/project_management/project_profitability.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-05 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |

**Các điểm phải có xác nhận G0:** Mốc nghiệm thu và người có quyền xác nhận, baseline/scope change, reopen/close và visibility. Nguồn task done không chứng minh đã được khách nghiệm thu.

Nguồn/cảnh báo vòng đời được quản lý tại [REFERENCE_SOURCES.md](../../REFERENCE_SOURCES.md). Các nguồn chỉ là mục lục không được dùng làm bằng chứng cho approval, công thức hoặc chính sách chi tiết. Với phần chuyển thể từ phần mềm khác, chỉ kế thừa hành vi đã nêu, không tuyên bố target giống toàn bộ sản phẩm.

## 12. RQ nghiệp vụ làm rõ độ sâu triển khai

Mỗi dòng là hợp đồng bổ sung bắt buộc cho MF tương ứng. Dữ liệu/khóa/version phải có trong thiết kế; mẫu số dưới đây là dữ liệu kiểm tra, không phải định mức doanh nghiệp. Áp dụng transaction, idempotency, ACL và audit theo hướng dẫn custom.

| Mã RQ / main flow | Input và đối tượng cần thiết kế | Ràng buộc và logic phải hiện thực | Tình huống nghiệm thu bổ sung |
| --- | --- | --- | --- |
| PRJ-RQ-CORE-01 / PRJ-MF-01 | Project, customer/owner, team, visibility và deliverables. | Quyền theo thành viên và dữ liệu riêng; cấu hình không tự lộ qua báo cáo. | External collaborator chỉ đọc task được chia sẻ, không toàn bộ project. |
| PRJ-RQ-CORE-02 / PRJ-MF-02 | WBS tree, task IDs, dependencies, estimate và requirement links. | Không cycle; cha–con và dependencies được kiểm tra trước publish. | A phụ thuộc B và B phụ thuộc A bị chặn; WBS AI không tự vượt phạm vi brief. |
| PRJ-RQ-CORE-03 / PRJ-MF-03 | Task state/version, blocker, owner và progress evidence. | Cập nhật optimistic locking; blocked và done phân biệt, giữ lịch sử. | Hai người cập nhật cùng version phải nhận conflict; xóa blocker không tự complete task. |
| PRJ-RQ-CORE-04 / PRJ-MF-04 | Milestone, required tasks, acceptance criteria và evidence files. | Việc nghiệm thu khách hàng là policy cần chốt; task done không mặc định accepted. | Thiếu bằng chứng hoặc task bắt buộc chưa done phải chặn bàn giao theo checklist đã duyệt. |
| PRJ-RQ-CORE-05 / PRJ-MF-05 | Final snapshot, outstanding items, cost/time và archive policy. | Đóng không xóa time/expense/invoice; báo cáo truy về nguồn. | Dự án đóng vẫn drill-down được dữ liệu lịch sử; phát sinh mới bị chặn hoặc mở lại có lý do. |

Không đạt nếu chỉ có tạo/sửa/xóa bảng: phải trình diễn từng điều kiện trên, cập nhật trạng thái và tích hợp với hồ sơ nguồn thực; chỗ tích hợp chưa có phải ghi pending và không tự đánh dấu thành công bằng mock. Mock chỉ dùng ở kiểm thử hợp đồng, không dùng để tuyên bố end-to-end hoàn tất.

## 13. Hai chức năng AI bắt buộc do sinh viên tự build model

Áp dụng toàn bộ [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md): tự huấn luyện/fine-tune tham số, có checkpoint, hai baseline, hai ablation, data split chống leakage, metric/slices/CI, 30 ca tích hợp cho mỗi chức năng và vận hành nội bộ. Các ngưỡng là yêu cầu đề bài chưa có kết quả đo; chỉ được điều chỉnh qua G0 trước train.

### 13.1. PRJ-AI-01 — Đề xuất phân rã WBS có cấu trúc và truy vết phạm vi

- **Yêu cầu chức năng:** PRJ-FR-06; main flow PRJ-MF-06; nghiệm thu PRJ-AC-06.
- **Phần mềm và dẫn chứng:** [D365-PROJECT: Microsoft Dynamics 365 Project Operations — Copilot for project overview](https://learn.microsoft.com/en-us/dynamics365/project-operations/project-management/copilot-features).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| PRJ-AI-01-RQ-01 — Dữ liệu và nhãn | **Input:** Brief dự án đã duyệt, deliverable, mốc và WBS mẫu được phép dùng; giới hạn task/cấp được cấu hình. **Target/ground truth:** WBS chuẩn do người quản lý gán, từng node liên kết câu/đoạn brief và effort ước lượng. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| PRJ-AI-01-RQ-02 — Model phải tự học | Fine-tune encoder-decoder/LoRA sinh JSON WBS; constrained decoding, kiểm tra coverage và dependency DAG. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| PRJ-AI-01-RQ-03 — Quy mô và split | Sàn: 500 cặp input–schema độc lập, 20 biến thể; ≥100 input test và 5 biến thể chưa thấy. Group theo brief/schema family, giữ yêu cầu/biến thể mới cho test; validator độc lập kiểm semantic/type, không chỉ JSON parse. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| PRJ-AI-01-RQ-04 — Output và giải thích | Tree task/milestone, nguồn yêu cầu, duration/effort có nhãn ước lượng và danh sách thiếu thông tin. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| PRJ-AI-01-RQ-05 — Độ khó bắt buộc | Brief mâu thuẫn; milestone không đủ thời gian; nhiệm vụ lặp; dependency cycle; mô tả ngoài phạm vi. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| PRJ-AI-01-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: WBS template theo loại dự án và model nền chưa fine-tune. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| PRJ-AI-01-RQ-07 — Chất lượng định lượng | Nhóm metric **Structured schema**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| PRJ-AI-01-RQ-08 — Gắn vào nghiệp vụ | PRJ-MF-02: nhập nháp, quản lý xác nhận; không tự giao người hay tạo cam kết giao hàng. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| PRJ-AI-01-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| PRJ-AI-01-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ PRJ-FR-06 → PRJ-MF-06 → PRJ-AC-06 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### PRJ-MF-06 — Đề xuất phân rã WBS có cấu trúc và truy vết phạm vi

- **Tác nhân chính:** Quản lý dự án và thành viên được phân công; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại PRJ-MF-02; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** PRJ-FR-06, toàn bộ PRJ-AI-01-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Brief dự án đã duyệt, deliverable, mốc và WBS mẫu được phép dùng.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: WBS chuẩn do người quản lý gán, từng node liên kết câu/đoạn brief và effort ước lượng.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Fine-tune encoder-decoder/LoRA sinh JSON WBS; constrained decoding, kiểm tra coverage và dependency DAG.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Tree task/milestone, nguồn yêu cầu, duration/effort có nhãn ước lượng và danh sách thiếu thông tin; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: PRJ-MF-02: nhập nháp, quản lý xác nhận; không tự giao người hay tạo cam kết giao hàng.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Brief mâu thuẫn; milestone không đủ thời gian; nhiệm vụ lặp; dependency cycle; mô tả ngoài phạm vi; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận PRJ-AC-06:** đáp ứng mười RQ của PRJ-AI-01, ngưỡng nhóm Structured schema đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.

### 13.2. PRJ-AI-02 — Nhận diện rủi ro tiến độ từ snapshot dự án

- **Yêu cầu chức năng:** PRJ-FR-07; main flow PRJ-MF-07; nghiệm thu PRJ-AC-07.
- **Phần mềm và dẫn chứng:** [D365-PROJECT: Microsoft Dynamics 365 Project Operations — Copilot for project overview](https://learn.microsoft.com/en-us/dynamics365/project-operations/project-management/copilot-features).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| PRJ-AI-02-RQ-01 — Dữ liệu và nhãn | **Input:** Lịch task, dependency, cập nhật tiến độ, time/expense actual đã ghi trước ngày chấm. **Target/ground truth:** Task/mốc trễ sau horizon; chốt định nghĩa baseline plan và scope change, không gán lại lịch tương lai để làm đẹp nhãn. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| PRJ-AI-02-RQ-02 — Model phải tự học | Huấn luyện temporal/tabular classifier, calibration và feature attribution; có lớp thiếu dữ liệu. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| PRJ-AI-02-RQ-03 — Quy mô và split | Sàn: 2.000 đối tượng độc lập; phân bố lớp và positive/test tối thiểu theo DATA-04. Group theo đối tượng nguồn; task có kết quả tương lai phải split theo thời gian và đủ horizon, loại/censor mẫu chưa đủ quan sát; report rare/unknown/cold-start slices. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| PRJ-AI-02-RQ-04 — Output và giải thích | P(trễ) theo mốc, horizon, driver có nguồn và đề nghị kiểm tra. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| PRJ-AI-02-RQ-05 — Độ khó bắt buộc | Task mới; dự án ít actual; đổi baseline; task phụ thuộc ngoài dự án; trễ do nghỉ hợp lệ. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| PRJ-AI-02-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Earned-progress/overdue rules và logistic regression. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| PRJ-AI-02-RQ-07 — Chất lượng định lượng | Nhóm metric **Classification**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| PRJ-AI-02-RQ-08 — Gắn vào nghiệp vụ | PRJ-MF-03/04: bảng rủi ro để quản lý xử lý, không tự đổi deadline. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| PRJ-AI-02-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| PRJ-AI-02-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ PRJ-FR-07 → PRJ-MF-07 → PRJ-AC-07 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### PRJ-MF-07 — Nhận diện rủi ro tiến độ từ snapshot dự án

- **Tác nhân chính:** Quản lý dự án và thành viên được phân công; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại PRJ-MF-03/04; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** PRJ-FR-07, toàn bộ PRJ-AI-02-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Lịch task, dependency, cập nhật tiến độ, time/expense actual đã ghi trước ngày chấm.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Task/mốc trễ sau horizon; chốt định nghĩa baseline plan và scope change, không gán lại lịch tương lai để làm đẹp nhãn.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Huấn luyện temporal/tabular classifier, calibration và feature attribution; có lớp thiếu dữ liệu.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm P(trễ) theo mốc, horizon, driver có nguồn và đề nghị kiểm tra; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: PRJ-MF-03/04: bảng rủi ro để quản lý xử lý, không tự đổi deadline.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Task mới; dự án ít actual; đổi baseline; task phụ thuộc ngoài dự án; trễ do nghỉ hợp lệ; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận PRJ-AC-07:** đáp ứng mười RQ của PRJ-AI-02, ngưỡng nhóm Classification đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.
