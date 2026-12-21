# Bộ yêu cầu phân hệ Hỗ trợ khách hàng (Helpdesk)

> **BẮT BUỘC ĐỌC TRƯỚC KHI LÀM:** [Hướng dẫn kỹ thuật custom ERP.Core](../../CUSTOMIZATION_GUIDE.md). Phải khai báo thay đổi, nguồn nghiệp vụ và mã FR/MF/AC trước khi code. Thành viên commit trên fork; **chỉ Leader được ghi/tích hợp vào repo gốc**.

> **Bắt buộc bổ sung:** [Chuẩn AI tự build model](../../AI_REQUIREMENTS_STANDARD.md), [nguồn phần mềm](../../REFERENCE_SOURCES.md) và [hiện trạng triển khai](../../IMPLEMENTATION_AUDIT.md). CRUD hoặc hai nút gọi model tải sẵn không đạt nghiệm thu.

> **Đọc code mẫu trước khi sửa:** [Hướng dẫn thực hành 24 module](../../STUDENT_EXAMPLES.md) và [chú thích riêng của phân hệ](Examples/README.md).

- Phiên bản tài liệu: 2.0, rà soát ngày 15/12/2026 (bản đầu 14/12/2026).
- Trạng thái: Dự thảo yêu cầu nghiệp vụ; dùng để thống nhất phạm vi và thiết kế, không xác nhận tính năng đã triển khai.
- Mã yêu cầu: HLP; nơi lưu: Modules/Helpdesk/REQUIREMENTS.md.

## 1. Mục tiêu và phạm vi

Tiếp nhận, phân công và xử lý yêu cầu hỗ trợ; theo dõi SLA, trao đổi với khách hàng và kết quả giải quyết.

Năm luồng ở mục 6 và hai luồng AI ở mục 13 là phạm vi chức năng bắt buộc; mục 12 làm rõ hợp đồng dữ liệu và độ khó của từng luồng gốc. Dữ liệu nghiệp vụ thuộc doanh nghiệp/đơn vị được cấp quyền; mã định danh phải truy vết được về hồ sơ nguồn.

## 2. Căn cứ và truy vết nguồn

- Đặc tả ERP.Core, mục 4: xác định phân hệ và phạm vi nghiệp vụ; mục 5–7: module, phân quyền, dữ liệu và triển khai.
- Phiếu Phieu_SP27SE047.docx, mục 3.2(c), 3.2(d), 3.2(f): tham khảo cách tách tác nhân, yêu cầu chức năng, phi chức năng, tính nhất quán và đầu ra.
- Phiếu đăng ký mô tả Cronks; không coi nghiệp vụ game/IoT hoặc stack trong phiếu là yêu cầu ERP. Phạm vi ERP được đối chiếu thêm phần mềm chính thức tại mục 11/13. Quy tắc doanh nghiệp chưa có căn cứ phải chốt ở G0, không được tự hiện thực như nghiệp vụ mặc định.
- Xem [nguồn, quy ước và mục lục chung](../../REQUIREMENTS.md).

## 3. Tác nhân và phân quyền

| Tác nhân | Quyền và phạm vi |
| --- | --- |
| Khách hàng/Người yêu cầu | Tạo và theo dõi ticket của mình. |
| Nhân viên hỗ trợ | Xử lý hàng đợi được giao. |
| Trưởng nhóm | Điều phối, xử lý quá hạn và duyệt đóng đặc biệt. |

Mọi thao tác được kiểm tra quyền tại máy chủ, kể cả mở trực tiếp đường dẫn, tải file, xuất báo cáo và tác vụ nền. Tắt phân hệ phải chặn truy cập mới; tác vụ đang xử lý phải có trạng thái truy vết.

## 4. Dữ liệu và vòng đời nghiệp vụ

| Hồ sơ/dữ liệu | Thông tin tối thiểu | Trạng thái hoặc vòng đời |
| --- | --- | --- |
| Ticket | Người gửi, dịch vụ, mức độ, hàng đợi, người xử lý | Mới → Phân công → Đang xử lý → Chờ thông tin → Đã giải quyết → Đóng |
| SLA | Loại yêu cầu, lịch làm việc, mốc phản hồi/giải quyết | Có hiệu lực theo chính sách |
| Trao đổi | Ticket, người gửi, nội dung, tệp, nội bộ/công khai | Đã gửi; chỉnh sửa theo quyền và có lịch sử |

Các nhánh hủy, từ chối hoặc điều chỉnh phải giữ lý do và liên kết bản gốc. Chuyển trạng thái đã xác nhận cần kiểm tra phiên bản hồ sơ để tránh ghi đè thay đổi đồng thời.

## 5. Yêu cầu chức năng và quy tắc

| Mã | Yêu cầu | Luồng truy vết |
| --- | --- | --- |
| HLP-FR-01 | Hệ thống phải hỗ trợ tiếp nhận và phân loại yêu cầu. Ticket có mã và thời điểm bắt đầu theo dõi. | HLP-MF-01 |
| HLP-FR-02 | Hệ thống phải hỗ trợ phân công và tiếp nhận xử lý. Ticket có chủ xử lý và hạn theo dõi. | HLP-MF-02 |
| HLP-FR-03 | Hệ thống phải hỗ trợ trao đổi và xử lý yêu cầu. Có diễn biến và kết quả rõ ràng theo từng bước. | HLP-MF-03 |
| HLP-FR-04 | Hệ thống phải hỗ trợ theo dõi sla và escalations. Ticket quá hạn có dấu vết cảnh báo và xử lý. | HLP-MF-04 |
| HLP-FR-05 | Hệ thống phải hỗ trợ xác nhận giải quyết, đóng và mở lại. Ticket giữ toàn bộ lịch sử và lý do đóng/mở lại. | HLP-MF-05 |
| HLP-FR-06 | Hệ thống phải hỗ trợ phân loại ticket đa nhãn và đề nghị hàng đợi bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | HLP-MF-06 |
| HLP-FR-07 | Hệ thống phải hỗ trợ truy xuất lời giải/tài liệu phù hợp ticket bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | HLP-MF-07 |

1. Ghi chú nội bộ không được lộ trong phản hồi hoặc xuất dữ liệu cho khách hàng.
2. Cách tính SLA, giờ làm việc và khoảng được tạm dừng phải có chính sách rõ ràng.
3. Đóng ticket cần kết quả xử lý; mở lại phải liên kết lịch sử cũ.

## 6. Main flows

### HLP-MF-01 — Tiếp nhận và phân loại yêu cầu

- **Tác nhân chính:** Người yêu cầu, Nhân viên hỗ trợ.
- **Kích hoạt:** Có yêu cầu hỗ trợ mới.
- **Tiền điều kiện:** Kênh tiếp nhận và quyền gửi đã được cấu hình.
- **Yêu cầu liên quan:** HLP-FR-01.

**Luồng chính**

1. Ghi nội dung, mức ảnh hưởng và người liên hệ.
2. Kiểm tra trường bắt buộc và file đính kèm.
3. Xác định khách hàng/dịch vụ liên quan.
4. Phân loại và gán chính sách SLA.
5. Cấp mã ticket và phản hồi tiếp nhận.

**Hậu điều kiện:** Ticket có mã và thời điểm bắt đầu theo dõi.

**Nhánh thay thế và ngoại lệ**

- Nghi trùng: gợi ý liên kết thay vì xóa yêu cầu.
- File không hợp lệ: từ chối file, giữ nội dung hợp lệ.

**Tiêu chí chấp nhận HLP-AC-01:** Người gửi chỉ xem được ticket thuộc quyền của mình.

### HLP-MF-02 — Phân công và tiếp nhận xử lý

- **Tác nhân chính:** Trưởng nhóm, Nhân viên hỗ trợ.
- **Kích hoạt:** Ticket cần người phụ trách.
- **Tiền điều kiện:** Ticket đã phân loại và có hàng đợi.
- **Yêu cầu liên quan:** HLP-FR-02.

**Luồng chính**

1. Xem mức ưu tiên và hạn xử lý.
2. Chọn nhóm/người phù hợp năng lực.
3. Kiểm tra tải và quyền dịch vụ.
4. Người được giao xác nhận tiếp nhận.
5. Ghi lịch sử phân công và mốc phản hồi.

**Hậu điều kiện:** Ticket có chủ xử lý và hạn theo dõi.

**Nhánh thay thế và ngoại lệ**

- Người được giao vắng mặt: chuyển người khác.
- Hai người nhận cùng lúc: giữ một kết quả phân công hợp lệ.

**Tiêu chí chấp nhận HLP-AC-02:** Mọi lần đổi người xử lý truy được người đổi và thời điểm.

### HLP-MF-03 — Trao đổi và xử lý yêu cầu

- **Tác nhân chính:** Nhân viên hỗ trợ, Người yêu cầu.
- **Kích hoạt:** Bắt đầu chẩn đoán hoặc có thông tin mới.
- **Tiền điều kiện:** Có quyền xử lý hoặc phản hồi ticket.
- **Yêu cầu liên quan:** HLP-FR-03.

**Luồng chính**

1. Rà soát lịch sử và chứng cứ.
2. Thêm ghi chú nội bộ khi cần.
3. Gửi yêu cầu bổ sung hoặc hướng dẫn công khai.
4. Cập nhật trạng thái chờ theo quy tắc SLA.
5. Ghi kết quả xử lý cùng tài liệu tham chiếu.

**Hậu điều kiện:** Có diễn biến và kết quả rõ ràng theo từng bước.

**Nhánh thay thế và ngoại lệ**

- Khách chưa trả lời: áp chính sách nhắc, không giả định đã giải quyết.
- Nguồn tri thức mất quyền: không đính kèm trái phép.

**Tiêu chí chấp nhận HLP-AC-03:** Ghi chú nội bộ không xuất hiện trong nội dung khách hàng nhận.

### HLP-MF-04 — Theo dõi SLA và escalations

- **Tác nhân chính:** Trưởng nhóm.
- **Kích hoạt:** Đến mốc cảnh báo hoặc quá hạn.
- **Tiền điều kiện:** Đã cấu hình SLA và lịch tính thời gian.
- **Yêu cầu liên quan:** HLP-FR-04.

**Luồng chính**

1. Tính hạn theo trạng thái và lịch làm việc.
2. Phát hiện ticket gần hạn/quá hạn.
3. Gửi cảnh báo đúng nhóm có quyền.
4. Điều phối lại người hoặc mức xử lý.
5. Ghi hành động khắc phục và thời gian phản hồi.

**Hậu điều kiện:** Ticket quá hạn có dấu vết cảnh báo và xử lý.

**Nhánh thay thế và ngoại lệ**

- Tác vụ cảnh báo chạy lại: không gửi trùng cùng mốc.
- Đổi SLA: giữ phiên bản và cách tính.

**Tiêu chí chấp nhận HLP-AC-04:** Khoảng chờ chỉ tạm dừng SLA khi chính sách cho phép.

### HLP-MF-05 — Xác nhận giải quyết, đóng và mở lại

- **Tác nhân chính:** Nhân viên hỗ trợ, Người yêu cầu.
- **Kích hoạt:** Đề nghị kết thúc hoặc phản ánh chưa đạt.
- **Tiền điều kiện:** Có kết quả xử lý để đối chiếu.
- **Yêu cầu liên quan:** HLP-FR-05.

**Luồng chính**

1. Gửi mô tả giải pháp và minh chứng.
2. Người yêu cầu xác nhận hoặc phản hồi chưa đạt.
3. Áp quy tắc chờ xác nhận/đóng đã chốt.
4. Đóng và ghi kết quả, đánh giá nếu có.
5. Mở lại theo quyền khi còn vấn đề liên quan.

**Hậu điều kiện:** Ticket giữ toàn bộ lịch sử và lý do đóng/mở lại.

**Nhánh thay thế và ngoại lệ**

- Không đồng ý kết quả: trả về xử lý.
- Vấn đề mới không liên quan: tạo ticket có liên kết.

**Tiêu chí chấp nhận HLP-AC-05:** Mở lại không xóa lịch sử SLA và giải pháp trước đó.

## 7. Tích hợp liên phân hệ

| Phân hệ liên quan | Hợp đồng nghiệp vụ và trách nhiệm dữ liệu |
| --- | --- |
| CRM | Xác minh khách hàng và dịch vụ liên quan. |
| Knowledge / AI | Gợi ý nội dung hỗ trợ trong phạm vi được đọc. |
| Documents / Discuss | Giữ file đính kèm và trao đổi nội bộ theo quyền. |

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

- Kiểm tra dữ liệu trả khách hàng và bản xuất không chứa ghi chú nội bộ.
- Kiểm thử SLA qua ngày nghỉ và các lần thay đổi trạng thái.

## 9. Giả định, giới hạn và điểm cần chốt

- Cần chốt mức ưu tiên, lịch SLA và thời gian chờ xác nhận.
- Tổng đài, mạng xã hội và hỗ trợ từ xa cần phạm vi tích hợp riêng.
- Các ngưỡng, biểu mẫu, chính sách và phân quyền chi tiết cần chủ nghiệp vụ phê duyệt trước khi triển khai hoặc nghiệm thu.
- Các yêu cầu cần đối chiếu quy định chuyên ngành hoặc nhà cung cấp phải được xác nhận riêng; tài liệu này không xác nhận tuân thủ pháp lý hay chứng nhận tích hợp.

## 10. Điều kiện hoàn thành bộ yêu cầu

- Chủ nghiệp vụ duyệt 7 main flow (5 nghiệp vụ và 2 AI), các nhánh lỗi và các mã HLP-AC tương ứng.
- Thiết kế màn hình, API và dữ liệu phải truy vết về mã FR/MF; các trường hợp chưa hỗ trợ được ghi nhận rõ.
- Nghiệm thu phải có dữ liệu mẫu, kết quả mong đợi, bằng chứng phân quyền, chống trùng và xử lý lỗi; mô tả yêu cầu không thay thế bằng chứng kiểm thử.

<!-- ERP_AI_AUDIT_V2 -->

## 11. Phần mềm tham khảo, phạm vi và hiện trạng

**Phạm vi phải triển khai:** 5 luồng nghiệp vụ gốc với hợp đồng RQ-CORE ở mục 12 và đúng 2 chức năng AI tự build model ở mục 13; phải chạy end-to-end trên dữ liệu/nguồn có quyền, không chỉ CRUD. Các policy chưa chốt không được tự đặt để lấp chỗ trống.

**Hiện trạng 15/12/2026:** đã có [tính năng mẫu có chú thích](Examples/README.md), [workflow](Examples/Workflow.php), bản nháp có revision/ACL/audit và kiểm tra qua queue tại `/modules/helpdesk/examples`. Đây là vùng đào tạo `training_*`, chưa phải triển khai đủ 5 luồng nghiệp vụ thật hoặc hai model tự huấn luyện. Tài liệu yêu cầu không phải biên bản nghiệm thu.

| Yêu cầu / luồng nền | Phần mềm và dẫn chứng cụ thể | Cách sử dụng và giới hạn |
| --- | --- | --- |
| HLP-FR-01 / HLP-MF-01 | [Odoo 18: Receiving tickets](https://www.odoo.com/documentation/18.0/applications/services/helpdesk/overview/receiving_tickets.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-01 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| HLP-FR-02 / HLP-MF-02 | [Odoo 18: Helpdesk](https://www.odoo.com/documentation/18.0/applications/services/helpdesk.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-02 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| HLP-FR-03 / HLP-MF-03 | [Odoo 18: Helpdesk](https://www.odoo.com/documentation/18.0/applications/services/helpdesk.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-03 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| HLP-FR-04 / HLP-MF-04 | [Odoo 18: Service level agreements (SLA)](https://www.odoo.com/documentation/18.0/applications/services/helpdesk/overview/sla.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-04 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| HLP-FR-05 / HLP-MF-05 | [Odoo 18: Close tickets](https://www.odoo.com/documentation/18.0/applications/services/helpdesk/advanced/close_tickets.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-05 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |

**Các điểm phải có xác nhận G0:** Taxonomy ticket, SLA business calendar và điều kiện pause/escalation, priority, quyền private note và reopen. Không cho model tự đặt SLA/hứa thời gian giải quyết.

Nguồn/cảnh báo vòng đời được quản lý tại [REFERENCE_SOURCES.md](../../REFERENCE_SOURCES.md). Các nguồn chỉ là mục lục không được dùng làm bằng chứng cho approval, công thức hoặc chính sách chi tiết. Với phần chuyển thể từ phần mềm khác, chỉ kế thừa hành vi đã nêu, không tuyên bố target giống toàn bộ sản phẩm.

## 12. RQ nghiệp vụ làm rõ độ sâu triển khai

Mỗi dòng là hợp đồng bổ sung bắt buộc cho MF tương ứng. Dữ liệu/khóa/version phải có trong thiết kế; mẫu số dưới đây là dữ liệu kiểm tra, không phải định mức doanh nghiệp. Áp dụng transaction, idempotency, ACL và audit theo hướng dẫn custom.

| Mã RQ / main flow | Input và đối tượng cần thiết kế | Ràng buộc và logic phải hiện thực | Tình huống nghiệm thu bổ sung |
| --- | --- | --- | --- |
| HLP-RQ-CORE-01 / HLP-MF-01 | Channel/source ID, subject, description, customer và received_at. | Chống tạo trùng nguồn; nhãn AI không thay scope/consent hoặc SLA. | Cùng email nhận lại chỉ tạo một ticket; email ngoài dịch vụ được review/unknown. |
| HLP-RQ-CORE-02 / HLP-MF-02 | Team/agent, skills, availability, queue và ownership version. | Assignment có quyền; manual override có lý do; không bỏ hàng đợi khi model lỗi. | Ticket phân công đồng thời không có hai owner trái policy; nhóm gợi ý hết khả dụng phải loại. |
| HLP-RQ-CORE-03 / HLP-MF-03 | Conversation, attachments, solution evidence và source visibility. | Public reply/private note tách biệt; tài liệu gợi ý vẫn kiểm tra ACL. | Nhân viên không được gửi private note hoặc nguồn khách B cho khách A. |
| HLP-RQ-CORE-04 / HLP-MF-04 | SLA calendar, start/pause/resume conditions, deadline và priority policy. | Business hours/timezone chuẩn; priority không tự suy ra từ cảm xúc model. | Ticket qua ngày nghỉ và pause vẫn tính đúng theo policy; retry escalation không gửi lặp. |
| HLP-RQ-CORE-05 / HLP-MF-05 | Resolution, customer confirmation, close/reopen reason và history. | Resolved và closed tách nếu policy yêu cầu; reopening giữ cùng hồ sơ. | Khách phản hồi sau close mở lại đúng ticket, không mất lịch sử và không giả SLA đã đạt. |

Không đạt nếu chỉ có tạo/sửa/xóa bảng: phải trình diễn từng điều kiện trên, cập nhật trạng thái và tích hợp với hồ sơ nguồn thực; chỗ tích hợp chưa có phải ghi pending và không tự đánh dấu thành công bằng mock. Mock chỉ dùng ở kiểm thử hợp đồng, không dùng để tuyên bố end-to-end hoàn tất.

## 13. Hai chức năng AI bắt buộc do sinh viên tự build model

Áp dụng toàn bộ [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md): tự huấn luyện/fine-tune tham số, có checkpoint, hai baseline, hai ablation, data split chống leakage, metric/slices/CI, 30 ca tích hợp cho mỗi chức năng và vận hành nội bộ. Các ngưỡng là yêu cầu đề bài chưa có kết quả đo; chỉ được điều chỉnh qua G0 trước train.

### 13.1. HLP-AI-01 — Phân loại ticket đa nhãn và đề nghị hàng đợi

- **Yêu cầu chức năng:** HLP-FR-06; main flow HLP-MF-06; nghiệm thu HLP-AC-06.
- **Phần mềm và dẫn chứng:** [ODOO-SUPPORT: Odoo 19 AI / Helpdesk — AI in support workflows](https://www.odoo.com/documentation/19.0/applications/productivity/ai/support_operations.html).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| HLP-AI-01-RQ-01 — Dữ liệu và nhãn | **Input:** Tiêu đề, nội dung và ngữ cảnh sản phẩm đã có tại lúc tiếp nhận; taxonomy nhóm hỗ trợ có phiên bản. **Target/ground truth:** Loại vấn đề và nhóm xử lý do điều phối viên xác nhận; ticket chuyển nhóm phải xác định nhãn chuẩn. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| HLP-AI-01-RQ-02 — Model phải tự học | Fine-tune text encoder multi-label với class imbalance; calibration và reject unknown. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| HLP-AI-01-RQ-03 — Quy mô và split | Sàn: 2.000 đối tượng độc lập; phân bố lớp và positive/test tối thiểu theo DATA-04. Group theo đối tượng nguồn; task có kết quả tương lai phải split theo thời gian và đủ horizon, loại/censor mẫu chưa đủ quan sát; report rare/unknown/cold-start slices. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| HLP-AI-01-RQ-04 — Output và giải thích | Nhãn, top queue candidates, confidence và đoạn văn giải thích. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| HLP-AI-01-RQ-05 — Độ khó bắt buộc | Ticket nhiều vấn đề; ngôn ngữ hỗn hợp; viết tắt; nhóm mới; yêu cầu ngoài dịch vụ. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| HLP-AI-01-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: TF-IDF + logistic regression và keyword routing. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| HLP-AI-01-RQ-07 — Chất lượng định lượng | Nhóm metric **Classification**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| HLP-AI-01-RQ-08 — Gắn vào nghiệp vụ | HLP-MF-01/02: gợi ý để điều phối xác nhận; SLA lấy từ policy, không do model tự suy diễn. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| HLP-AI-01-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| HLP-AI-01-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ HLP-FR-06 → HLP-MF-06 → HLP-AC-06 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### HLP-MF-06 — Phân loại ticket đa nhãn và đề nghị hàng đợi

- **Tác nhân chính:** Điều phối viên và kỹ thuật viên hỗ trợ trong team; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại HLP-MF-01/02; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** HLP-FR-06, toàn bộ HLP-AI-01-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Tiêu đề, nội dung và ngữ cảnh sản phẩm đã có tại lúc tiếp nhận.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Loại vấn đề và nhóm xử lý do điều phối viên xác nhận; ticket chuyển nhóm phải xác định nhãn chuẩn.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Fine-tune text encoder multi-label với class imbalance; calibration và reject unknown.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Nhãn, top queue candidates, confidence và đoạn văn giải thích; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: HLP-MF-01/02: gợi ý để điều phối xác nhận; SLA lấy từ policy, không do model tự suy diễn.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Ticket nhiều vấn đề; ngôn ngữ hỗn hợp; viết tắt; nhóm mới; yêu cầu ngoài dịch vụ; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận HLP-AC-06:** đáp ứng mười RQ của HLP-AI-01, ngưỡng nhóm Classification đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.

### 13.2. HLP-AI-02 — Truy xuất lời giải/tài liệu phù hợp ticket

- **Yêu cầu chức năng:** HLP-FR-07; main flow HLP-MF-07; nghiệm thu HLP-AC-07.
- **Phần mềm và dẫn chứng:** [ODOO-SUPPORT: Odoo 19 AI / Helpdesk — AI in support workflows](https://www.odoo.com/documentation/19.0/applications/productivity/ai/support_operations.html); [ODOO-AGENT: Odoo 19 AI — AI agents](https://www.odoo.com/documentation/19.0/applications/productivity/ai/agents.html).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| HLP-AI-02-RQ-01 — Dữ liệu và nhãn | **Input:** Ticket đang xử lý, bài tri thức và case đã giải quyết còn quyền đọc/hiệu lực. **Target/ground truth:** Ticket–solution relevance do chuyên viên gán; hard negatives cùng sản phẩm nhưng khác phiên bản. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| HLP-AI-02-RQ-02 — Model phải tự học | Fine-tune retrieval/reranker theo query ticket; chỉ đưa ứng viên đã lọc quyền và phiên bản vào model. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| HLP-AI-02-RQ-03 — Quy mô và split | Sàn: 500 contexts, 2.000 candidates, 5.000 cặp có nhãn, 100 contexts test và ≥30% hard negatives. Group split theo nguồn query/context và thực thể; recommendation dùng chronological holdout theo user/session; không để cùng giao dịch/tài liệu/paraphrase xuất hiện ở hai tập. Đánh giá thêm cold-start/no-match; công bố candidate pool. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| HLP-AI-02-RQ-04 — Output và giải thích | Top-5 lời giải có source/version/đoạn liên quan, cờ không đủ căn cứ. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| HLP-AI-02-RQ-05 — Độ khó bắt buộc | Tài liệu cũ; hai cách khắc phục mâu thuẫn; case riêng khách khác; câu hỏi không có nguồn. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| HLP-AI-02-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: BM25 và frozen embeddings. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| HLP-AI-02-RQ-07 — Chất lượng định lượng | Nhóm metric **Ranking / semantic search**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| HLP-AI-02-RQ-08 — Gắn vào nghiệp vụ | HLP-MF-03: hỗ trợ kỹ thuật viên, không tự gửi câu trả lời cho khách hoặc tự đóng ticket. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| HLP-AI-02-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| HLP-AI-02-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ HLP-FR-07 → HLP-MF-07 → HLP-AC-07 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### HLP-MF-07 — Truy xuất lời giải/tài liệu phù hợp ticket

- **Tác nhân chính:** Điều phối viên và kỹ thuật viên hỗ trợ trong team; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại HLP-MF-03; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** HLP-FR-07, toàn bộ HLP-AI-02-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Ticket đang xử lý, bài tri thức và case đã giải quyết còn quyền đọc/hiệu lực.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Ticket–solution relevance do chuyên viên gán; hard negatives cùng sản phẩm nhưng khác phiên bản.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Fine-tune retrieval/reranker theo query ticket; chỉ đưa ứng viên đã lọc quyền và phiên bản vào model.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Top-5 lời giải có source/version/đoạn liên quan, cờ không đủ căn cứ; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: HLP-MF-03: hỗ trợ kỹ thuật viên, không tự gửi câu trả lời cho khách hoặc tự đóng ticket.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Tài liệu cũ; hai cách khắc phục mâu thuẫn; case riêng khách khác; câu hỏi không có nguồn; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận HLP-AC-07:** đáp ứng mười RQ của HLP-AI-02, ngưỡng nhóm Ranking / semantic search đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.
