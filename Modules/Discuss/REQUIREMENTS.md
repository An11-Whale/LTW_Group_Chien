# Bộ yêu cầu phân hệ Thảo luận nội bộ (Discuss)

> **BẮT BUỘC ĐỌC TRƯỚC KHI LÀM:** [Hướng dẫn kỹ thuật custom ERP.Core](../../CUSTOMIZATION_GUIDE.md). Phải khai báo thay đổi, nguồn nghiệp vụ và mã FR/MF/AC trước khi code. Thành viên commit trên fork; **chỉ Leader được ghi/tích hợp vào repo gốc**.

> **Bắt buộc bổ sung:** [Chuẩn AI tự build model](../../AI_REQUIREMENTS_STANDARD.md), [nguồn phần mềm](../../REFERENCE_SOURCES.md) và [hiện trạng triển khai](../../IMPLEMENTATION_AUDIT.md). CRUD hoặc hai nút gọi model tải sẵn không đạt nghiệm thu.

> **Đọc code mẫu trước khi sửa:** [Hướng dẫn thực hành 24 module](../../STUDENT_EXAMPLES.md) và [chú thích riêng của phân hệ](Examples/README.md).

- Phiên bản tài liệu: 2.0, rà soát ngày 15/12/2026 (bản đầu 14/12/2026).
- Trạng thái: Dự thảo yêu cầu nghiệp vụ; dùng để thống nhất phạm vi và thiết kế, không xác nhận tính năng đã triển khai.
- Mã yêu cầu: DSC; nơi lưu: Modules/Discuss/REQUIREMENTS.md.

## 1. Mục tiêu và phạm vi

Tổ chức kênh trao đổi, tin nhắn, file đính kèm và thông báo nội bộ có phạm vi thành viên rõ ràng.

Năm luồng ở mục 6 và hai luồng AI ở mục 13 là phạm vi chức năng bắt buộc; mục 12 làm rõ hợp đồng dữ liệu và độ khó của từng luồng gốc. Dữ liệu nghiệp vụ thuộc doanh nghiệp/đơn vị được cấp quyền; mã định danh phải truy vết được về hồ sơ nguồn.

## 2. Căn cứ và truy vết nguồn

- Đặc tả ERP.Core, mục 4: xác định phân hệ và phạm vi nghiệp vụ; mục 5–7: module, phân quyền, dữ liệu và triển khai.
- Phiếu Phieu_SP27SE047.docx, mục 3.2(c), 3.2(d), 3.2(f): tham khảo cách tách tác nhân, yêu cầu chức năng, phi chức năng, tính nhất quán và đầu ra.
- Phiếu đăng ký mô tả Cronks; không coi nghiệp vụ game/IoT hoặc stack trong phiếu là yêu cầu ERP. Phạm vi ERP được đối chiếu thêm phần mềm chính thức tại mục 11/13. Quy tắc doanh nghiệp chưa có căn cứ phải chốt ở G0, không được tự hiện thực như nghiệp vụ mặc định.
- Xem [nguồn, quy ước và mục lục chung](../../REQUIREMENTS.md).

## 3. Tác nhân và phân quyền

| Tác nhân | Quyền và phạm vi |
| --- | --- |
| Thành viên | Trao đổi trong hội thoại/kênh được tham gia. |
| Chủ kênh/Điều phối | Quản lý thành viên và nội quy kênh. |
| Quản trị hệ thống | Thiết lập chính sách lưu và xử lý sự cố theo quyền riêng. |

Mọi thao tác được kiểm tra quyền tại máy chủ, kể cả mở trực tiếp đường dẫn, tải file, xuất báo cáo và tác vụ nền. Tắt phân hệ phải chặn truy cập mới; tác vụ đang xử lý phải có trạng thái truy vết.

## 4. Dữ liệu và vòng đời nghiệp vụ

| Hồ sơ/dữ liệu | Thông tin tối thiểu | Trạng thái hoặc vòng đời |
| --- | --- | --- |
| Kênh/Hội thoại | Tên, loại, chủ, thành viên, mục đích | Hoạt động → Lưu trữ |
| Tin nhắn | Người gửi, nội dung, thời điểm, luồng trả lời, phiên bản | Đã nhận → Đã gửi; Sửa/Thu hồi theo chính sách |
| Thông báo/Tệp | Người nhận, sự kiện nguồn, trạng thái xem, quyền file | Chờ → Cung cấp → Đã đọc hoặc Hết hiệu lực |

Các nhánh hủy, từ chối hoặc điều chỉnh phải giữ lý do và liên kết bản gốc. Chuyển trạng thái đã xác nhận cần kiểm tra phiên bản hồ sơ để tránh ghi đè thay đổi đồng thời.

## 5. Yêu cầu chức năng và quy tắc

| Mã | Yêu cầu | Luồng truy vết |
| --- | --- | --- |
| DSC-FR-01 | Hệ thống phải hỗ trợ tạo kênh và quản lý thành viên. Kênh có danh sách thành viên và chính sách rõ ràng. | DSC-MF-01 |
| DSC-FR-02 | Hệ thống phải hỗ trợ gửi tin nhắn và trả lời theo luồng. Tin nhắn có tác giả, thời điểm và luồng liên quan. | DSC-MF-02 |
| DSC-FR-03 | Hệ thống phải hỗ trợ chia sẻ và mở file trong hội thoại. File được liên kết mà không phá vỡ quyền nguồn. | DSC-MF-03 |
| DSC-FR-04 | Hệ thống phải hỗ trợ nhận đề cập và thông báo nghiệp vụ. Thông báo đúng đối tượng và truy được sự kiện. | DSC-MF-04 |
| DSC-FR-05 | Hệ thống phải hỗ trợ tìm lịch sử và lưu trữ kênh. Lịch sử có thể tra cứu theo quyền và trạng thái kênh. | DSC-MF-05 |
| DSC-FR-06 | Hệ thống phải hỗ trợ tóm tắt luồng thảo luận có trích dẫn tin nhắn bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | DSC-MF-06 |
| DSC-FR-07 | Hệ thống phải hỗ trợ trích hành động, người nhận và thời hạn từ hội thoại bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | DSC-MF-07 |

1. Kênh riêng không được lộ lịch sử cho người ngoài hoặc người đã bị thu hồi quyền.
2. Sửa/thu hồi tin nhắn phải theo chính sách và không được che dấu vết cần lưu.
3. Đính kèm file không tự mở quyền đọc của file gốc cho mọi thành viên.

## 6. Main flows

### DSC-MF-01 — Tạo kênh và quản lý thành viên

- **Tác nhân chính:** Chủ kênh.
- **Kích hoạt:** Cần không gian trao đổi nhóm.
- **Tiền điều kiện:** Có quyền tạo kênh trong đơn vị.
- **Yêu cầu liên quan:** DSC-FR-01.

**Luồng chính**

1. Nhập tên, mục đích và loại kênh.
2. Chọn thành viên được phép tham gia.
3. Kiểm tra phạm vi riêng tư và quyền mời.
4. Tạo kênh và ghi chủ sở hữu.
5. Thông báo thành viên theo phạm vi kênh.

**Hậu điều kiện:** Kênh có danh sách thành viên và chính sách rõ ràng.

**Nhánh thay thế và ngoại lệ**

- Người được mời không hợp lệ: không thêm.
- Kênh riêng bị đổi công khai: cần quyền và ghi nhận quyết định.

**Tiêu chí chấp nhận DSC-AC-01:** Người ngoài không mở được kênh riêng bằng đường dẫn trực tiếp.

### DSC-MF-02 — Gửi tin nhắn và trả lời theo luồng

- **Tác nhân chính:** Thành viên.
- **Kích hoạt:** Người dùng gửi nội dung.
- **Tiền điều kiện:** Đang có quyền gửi trong hội thoại.
- **Yêu cầu liên quan:** DSC-FR-02.

**Luồng chính**

1. Nhập tin nhắn hoặc chọn luồng trả lời.
2. Kiểm tra độ dài và nội dung được phép.
3. Gửi với mã yêu cầu của lần gửi.
4. Lưu xác nhận và cung cấp cho thành viên có quyền.
5. Cập nhật trạng thái gửi/đã đọc theo chính sách.

**Hậu điều kiện:** Tin nhắn có tác giả, thời điểm và luồng liên quan.

**Nhánh thay thế và ngoại lệ**

- Mất mạng: giữ trạng thái chưa xác nhận.
- Gửi lại cùng mã: trả tin đã nhận.

**Tiêu chí chấp nhận DSC-AC-02:** Một lần gửi không xuất hiện thành nhiều tin sau khi mạng phục hồi.

### DSC-MF-03 — Chia sẻ và mở file trong hội thoại

- **Tác nhân chính:** Thành viên.
- **Kích hoạt:** Người dùng đính kèm file.
- **Tiền điều kiện:** Có quyền với hội thoại và file định chia sẻ.
- **Yêu cầu liên quan:** DSC-FR-03.

**Luồng chính**

1. Chọn file gốc hoặc tải file hợp lệ.
2. Kiểm tra quyền chia sẻ và giới hạn file.
3. Gắn tham chiếu file vào tin nhắn.
4. Người nhận yêu cầu mở/tải.
5. Kiểm tra quyền file hiện tại trước cung cấp.

**Hậu điều kiện:** File được liên kết mà không phá vỡ quyền nguồn.

**Nhánh thay thế và ngoại lệ**

- Thành viên không được đọc file: hiển thị giới hạn.
- File bị thu hồi: không phục vụ từ link cũ.

**Tiêu chí chấp nhận DSC-AC-03:** Đường dẫn tải file không hoạt động với người đã bị rút quyền.

### DSC-MF-04 — Nhận đề cập và thông báo nghiệp vụ

- **Tác nhân chính:** Thành viên, Hệ thống.
- **Kích hoạt:** Có đề cập hoặc cập nhật hồ sơ.
- **Tiền điều kiện:** Có sự kiện nguồn và người nhận hợp lệ.
- **Yêu cầu liên quan:** DSC-FR-04.

**Luồng chính**

1. Xác định người cần nhận theo sự kiện.
2. Kiểm tra quyền xem hồ sơ nguồn.
3. Tạo thông báo có mã sự kiện.
4. Hiển thị nội dung tối thiểu và liên kết.
5. Ghi nhận đã xem hoặc tắt nhắc cá nhân.

**Hậu điều kiện:** Thông báo đúng đối tượng và truy được sự kiện.

**Nhánh thay thế và ngoại lệ**

- Sự kiện lặp: không nhân đôi thông báo.
- Mất quyền trước khi đọc: che nội dung và chặn mở.

**Tiêu chí chấp nhận DSC-AC-04:** Nội dung preview thông báo không tiết lộ hồ sơ ngoài quyền.

### DSC-MF-05 — Tìm lịch sử và lưu trữ kênh

- **Tác nhân chính:** Thành viên, Chủ kênh.
- **Kích hoạt:** Cần tìm nội dung cũ hoặc kết thúc kênh.
- **Tiền điều kiện:** Có quyền đọc lịch sử hoặc lưu trữ.
- **Yêu cầu liên quan:** DSC-FR-05.

**Luồng chính**

1. Chọn phạm vi và từ khóa tìm kiếm.
2. Lọc theo quyền hiện tại và chính sách lịch sử.
3. Mở kết quả cùng ngữ cảnh luồng.
4. Chủ kênh xác nhận lưu trữ khi kết thúc.
5. Giữ lịch sử được phép và khóa gửi mới.

**Hậu điều kiện:** Lịch sử có thể tra cứu theo quyền và trạng thái kênh.

**Nhánh thay thế và ngoại lệ**

- Kết quả chứa tin đã thu hồi: áp chính sách hiển thị.
- Người rời kênh: không mặc nhiên giữ quyền đọc.

**Tiêu chí chấp nhận DSC-AC-05:** Kênh lưu trữ không nhận tin mới trừ khi được mở lại theo quyền.

## 7. Tích hợp liên phân hệ

| Phân hệ liên quan | Hợp đồng nghiệp vụ và trách nhiệm dữ liệu |
| --- | --- |
| Documents | Giữ file riêng tư và kiểm tra quyền tải. |
| Project / Helpdesk | Liên kết trao đổi với hồ sơ và quyền tương ứng. |
| Core/Thông báo | Nhận sự kiện và phân phối nội bộ chống trùng. |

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

- Kiểm thử mất mạng, gửi lặp và thu hồi thành viên khi đang có kết nối.
- Kiểm tra tìm kiếm, preview và file không vượt quyền kênh/hồ sơ.

## 9. Giả định, giới hạn và điểm cần chốt

- Cần chốt chính sách lịch sử khi thêm/rời kênh, sửa tin và thời hạn lưu.
- Cuộc gọi thoại/video và nhắn tới dịch vụ ngoài chưa thuộc phạm vi mặc định.
- Các ngưỡng, biểu mẫu, chính sách và phân quyền chi tiết cần chủ nghiệp vụ phê duyệt trước khi triển khai hoặc nghiệm thu.
- Các yêu cầu cần đối chiếu quy định chuyên ngành hoặc nhà cung cấp phải được xác nhận riêng; tài liệu này không xác nhận tuân thủ pháp lý hay chứng nhận tích hợp.

## 10. Điều kiện hoàn thành bộ yêu cầu

- Chủ nghiệp vụ duyệt 7 main flow (5 nghiệp vụ và 2 AI), các nhánh lỗi và các mã DSC-AC tương ứng.
- Thiết kế màn hình, API và dữ liệu phải truy vết về mã FR/MF; các trường hợp chưa hỗ trợ được ghi nhận rõ.
- Nghiệm thu phải có dữ liệu mẫu, kết quả mong đợi, bằng chứng phân quyền, chống trùng và xử lý lỗi; mô tả yêu cầu không thay thế bằng chứng kiểm thử.

<!-- ERP_AI_AUDIT_V2 -->

## 11. Phần mềm tham khảo, phạm vi và hiện trạng

**Phạm vi phải triển khai:** 5 luồng nghiệp vụ gốc với hợp đồng RQ-CORE ở mục 12 và đúng 2 chức năng AI tự build model ở mục 13; phải chạy end-to-end trên dữ liệu/nguồn có quyền, không chỉ CRUD. Các policy chưa chốt không được tự đặt để lấp chỗ trống.

**Hiện trạng 15/12/2026:** đã có [tính năng mẫu có chú thích](Examples/README.md), [workflow](Examples/Workflow.php), bản nháp có revision/ACL/audit và kiểm tra qua queue tại `/modules/discuss/examples`. Đây là vùng đào tạo `training_*`, chưa phải triển khai đủ 5 luồng nghiệp vụ thật hoặc hai model tự huấn luyện. Tài liệu yêu cầu không phải biên bản nghiệm thu.

| Yêu cầu / luồng nền | Phần mềm và dẫn chứng cụ thể | Cách sử dụng và giới hạn |
| --- | --- | --- |
| DSC-FR-01 / DSC-MF-01 | [Odoo 18: Use channels for team communication](https://www.odoo.com/documentation/18.0/applications/productivity/discuss/team_communication.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-01 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| DSC-FR-02 / DSC-MF-02 | [Odoo 18: Discuss](https://www.odoo.com/documentation/18.0/applications/productivity/discuss.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-02 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| DSC-FR-03 / DSC-MF-03 | [Odoo 18: Chatter](https://www.odoo.com/documentation/18.0/applications/productivity/discuss/chatter.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-03 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| DSC-FR-04 / DSC-MF-04 | [Odoo 18: Discuss](https://www.odoo.com/documentation/18.0/applications/productivity/discuss.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-04 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| DSC-FR-05 / DSC-MF-05 | [Odoo 18: Discuss](https://www.odoo.com/documentation/18.0/applications/productivity/discuss.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-05 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |

**Các điểm phải có xác nhận G0:** Privacy/retention, quyền edit/delete, external guest và chuyển action draft thành task. Nguồn Teams áp cho transcript/meeting; target chuyển thể vào thread văn bản và không mặc định cần ghi âm.

Nguồn/cảnh báo vòng đời được quản lý tại [REFERENCE_SOURCES.md](../../REFERENCE_SOURCES.md). Các nguồn chỉ là mục lục không được dùng làm bằng chứng cho approval, công thức hoặc chính sách chi tiết. Với phần chuyển thể từ phần mềm khác, chỉ kế thừa hành vi đã nêu, không tuyên bố target giống toàn bộ sản phẩm.

## 12. RQ nghiệp vụ làm rõ độ sâu triển khai

Mỗi dòng là hợp đồng bổ sung bắt buộc cho MF tương ứng. Dữ liệu/khóa/version phải có trong thiết kế; mẫu số dưới đây là dữ liệu kiểm tra, không phải định mức doanh nghiệp. Áp dụng transaction, idempotency, ACL và audit theo hướng dẫn custom.

| Mã RQ / main flow | Input và đối tượng cần thiết kế | Ràng buộc và logic phải hiện thực | Tình huống nghiệm thu bổ sung |
| --- | --- | --- | --- |
| DSC-RQ-CORE-01 / DSC-MF-01 | Channel, privacy, members và role changes. | Kênh private kiểm tra thành viên ở server; đồng bộ thay đổi quyền/cache. | Người bị xóa khỏi kênh không đọc thread summary hoặc attachment qua link cũ. |
| DSC-RQ-CORE-02 / DSC-MF-02 | Message ID, thread/reply ID, text, timestamp và edit version. | Chống gửi lặp và kiểm tra quyền edit/delete; history theo policy được duyệt. | Retry gửi do mất response không tạo hai tin; người khác không sửa tin ngoài quyền. |
| DSC-RQ-CORE-03 / DSC-MF-03 | Attachment/document version, sender và channel scope. | Không coi có link trong chat là được quyền tài liệu; kiểm tra download độc lập. | Chia sẻ file private không tự cấp quyền cả kênh nếu chưa thao tác share hợp lệ. |
| DSC-RQ-CORE-04 / DSC-MF-04 | Mention user IDs, event/action draft và notification scope. | Không nhầm mention với giao việc; AI action phải được xác nhận trước tạo task. | Hủy/đổi deadline trong tin sau làm cũ đề nghị trước, không tạo nhắc việc sai. |
| DSC-RQ-CORE-05 / DSC-MF-05 | Query/time range, member visibility và archive state. | Search/summary có cutoff và provenance; archive không tự mất retention/history. | Summary sau khi xóa/thu hồi tin không trích tin đó; tìm trong kênh ngoài quyền trả rỗng. |

Không đạt nếu chỉ có tạo/sửa/xóa bảng: phải trình diễn từng điều kiện trên, cập nhật trạng thái và tích hợp với hồ sơ nguồn thực; chỗ tích hợp chưa có phải ghi pending và không tự đánh dấu thành công bằng mock. Mock chỉ dùng ở kiểm thử hợp đồng, không dùng để tuyên bố end-to-end hoàn tất.

## 13. Hai chức năng AI bắt buộc do sinh viên tự build model

Áp dụng toàn bộ [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md): tự huấn luyện/fine-tune tham số, có checkpoint, hai baseline, hai ablation, data split chống leakage, metric/slices/CI, 30 ca tích hợp cho mỗi chức năng và vận hành nội bộ. Các ngưỡng là yêu cầu đề bài chưa có kết quả đo; chỉ được điều chỉnh qua G0 trước train.

### 13.1. DSC-AI-01 — Tóm tắt luồng thảo luận có trích dẫn tin nhắn

- **Yêu cầu chức năng:** DSC-FR-06; main flow DSC-MF-06; nghiệm thu DSC-AC-06.
- **Phần mềm và dẫn chứng:** [TEAMS-RECAP: Microsoft Teams — Intelligent recap for calls, meetings, and events](https://learn.microsoft.com/en-us/Microsoftteams/intelligent-recap-calls-meetings).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| DSC-AI-01-RQ-01 — Dữ liệu và nhãn | **Input:** Message thread có quyền đọc tại snapshot, author/time, reply links và tệp đã được phép sử dụng. **Target/ground truth:** Tóm tắt quyết định/ý kiến chưa thống nhất do người đọc gán, dẫn message IDs cho từng ý. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| DSC-AI-01-RQ-02 — Model phải tự học | Fine-tune dialogue summarizer/LoRA, xử lý chunk hội thoại dài và attribution người nói. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| DSC-AI-01-RQ-03 — Quy mô và split | Sàn: 500 cặp có nguồn được review; 100 input test, ≥20% ca thiếu/mâu thuẫn nguồn. Group theo tài liệu/case/thread/record gốc và biến thể; giữ test riêng có human rubric, source spans và input no-answer; không dùng model ngoài làm judge. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| DSC-AI-01-RQ-04 — Output và giải thích | Summary bullets với message_ids, disagreement/open issues và cutoff. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| DSC-AI-01-RQ-05 — Độ khó bắt buộc | Nói đùa; phủ định; sửa quyết định sau đó; tin đã xóa; trộn nhiều chủ đề; thành viên mất quyền. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| DSC-AI-01-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Lead/last-message extractive summary và model nền chưa fine-tune. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| DSC-AI-01-RQ-07 — Chất lượng định lượng | Nhóm metric **Grounded generation**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| DSC-AI-01-RQ-08 — Gắn vào nghiệp vụ | DSC-MF-05: chỉ hiển thị cho thành viên được quyền nguồn, không đưa sang kênh khác tự động. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| DSC-AI-01-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| DSC-AI-01-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ DSC-FR-06 → DSC-MF-06 → DSC-AC-06 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### DSC-MF-06 — Tóm tắt luồng thảo luận có trích dẫn tin nhắn

- **Tác nhân chính:** Thành viên kênh có quyền đọc thread; người được quyền xác nhận task; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại DSC-MF-05; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** DSC-FR-06, toàn bộ DSC-AI-01-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Message thread có quyền đọc tại snapshot, author/time, reply links và tệp đã được phép sử dụng.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Tóm tắt quyết định/ý kiến chưa thống nhất do người đọc gán, dẫn message IDs cho từng ý.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Fine-tune dialogue summarizer/LoRA, xử lý chunk hội thoại dài và attribution người nói.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Summary bullets với message_ids, disagreement/open issues và cutoff; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: DSC-MF-05: chỉ hiển thị cho thành viên được quyền nguồn, không đưa sang kênh khác tự động.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Nói đùa; phủ định; sửa quyết định sau đó; tin đã xóa; trộn nhiều chủ đề; thành viên mất quyền; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận DSC-AC-06:** đáp ứng mười RQ của DSC-AI-01, ngưỡng nhóm Grounded generation đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.

### 13.2. DSC-AI-02 — Trích hành động, người nhận và thời hạn từ hội thoại

- **Yêu cầu chức năng:** DSC-FR-07; main flow DSC-MF-07; nghiệm thu DSC-AC-07.
- **Phần mềm và dẫn chứng:** [TEAMS-RECAP: Microsoft Teams — Intelligent recap for calls, meetings, and events](https://learn.microsoft.com/en-us/Microsoftteams/intelligent-recap-calls-meetings).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| DSC-AI-02-RQ-01 — Dữ liệu và nhãn | **Input:** Thread văn bản, mention user IDs, timestamp/múi giờ và danh sách project có quyền. **Target/ground truth:** Span hành động và quan hệ owner/due do người gán; phân biệt đề nghị/đồng ý/hủy/đã hoàn thành. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| DSC-AI-02-RQ-02 — Model phải tự học | Fine-tune span+relation model hoặc structured decoder cho action–owner–due–status; normalize ngày theo timezone. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| DSC-AI-02-RQ-03 — Quy mô và split | Sàn: 500 thread và ≥1.000 action instances; ≥100 thread test có cả no-action. Group theo thread/cuộc trao đổi, không cắt các reply cùng thread sang hai tập; giữ cả task đổi/hủy và no-action trong test. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| DSC-AI-02-RQ-04 — Output và giải thích | Action draft, owner_id hoặc unknown, due_at hoặc null, bằng chứng message IDs. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| DSC-AI-02-RQ-05 — Độ khó bắt buộc | Ngày tương đối; giao người không được mention; đổi deadline; việc đã hủy; câu hỏi chưa phải cam kết. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| DSC-AI-02-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Rule mention/date parser và frozen structured model. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| DSC-AI-02-RQ-07 — Chất lượng định lượng | Nhóm metric **Action extraction**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| DSC-AI-02-RQ-08 — Gắn vào nghiệp vụ | DSC-MF-04: người dùng xác nhận trước khi tạo task/nhắc việc; không mặc định người được nhắc là người chịu trách nhiệm. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| DSC-AI-02-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| DSC-AI-02-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ DSC-FR-07 → DSC-MF-07 → DSC-AC-07 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### DSC-MF-07 — Trích hành động, người nhận và thời hạn từ hội thoại

- **Tác nhân chính:** Thành viên kênh có quyền đọc thread; người được quyền xác nhận task; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại DSC-MF-04; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** DSC-FR-07, toàn bộ DSC-AI-02-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Thread văn bản, mention user IDs, timestamp/múi giờ và danh sách project có quyền.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Span hành động và quan hệ owner/due do người gán; phân biệt đề nghị/đồng ý/hủy/đã hoàn thành.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Fine-tune span+relation model hoặc structured decoder cho action–owner–due–status; normalize ngày theo timezone.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Action draft, owner_id hoặc unknown, due_at hoặc null, bằng chứng message IDs; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: DSC-MF-04: người dùng xác nhận trước khi tạo task/nhắc việc; không mặc định người được nhắc là người chịu trách nhiệm.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Ngày tương đối; giao người không được mention; đổi deadline; việc đã hủy; câu hỏi chưa phải cam kết; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận DSC-AC-07:** đáp ứng mười RQ của DSC-AI-02, ngưỡng nhóm Action extraction đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.
