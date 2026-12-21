# Bộ yêu cầu phân hệ Marketing qua email (EmailMarketing)

> **BẮT BUỘC ĐỌC TRƯỚC KHI LÀM:** [Hướng dẫn kỹ thuật custom ERP.Core](../../CUSTOMIZATION_GUIDE.md). Phải khai báo thay đổi, nguồn nghiệp vụ và mã FR/MF/AC trước khi code. Thành viên commit trên fork; **chỉ Leader được ghi/tích hợp vào repo gốc**.

> **Bắt buộc bổ sung:** [Chuẩn AI tự build model](../../AI_REQUIREMENTS_STANDARD.md), [nguồn phần mềm](../../REFERENCE_SOURCES.md) và [hiện trạng triển khai](../../IMPLEMENTATION_AUDIT.md). CRUD hoặc hai nút gọi model tải sẵn không đạt nghiệm thu.

> **Đọc code mẫu trước khi sửa:** [Hướng dẫn thực hành 24 module](../../STUDENT_EXAMPLES.md) và [chú thích riêng của phân hệ](Examples/README.md).

- Phiên bản tài liệu: 2.0, rà soát ngày 15/12/2026 (bản đầu 14/12/2026).
- Trạng thái: Dự thảo yêu cầu nghiệp vụ; dùng để thống nhất phạm vi và thiết kế, không xác nhận tính năng đã triển khai.
- Mã yêu cầu: EMK; nơi lưu: Modules/EmailMarketing/REQUIREMENTS.md.

## 1. Mục tiêu và phạm vi

Quản lý tệp nhận hợp lệ, nội dung chiến dịch, gửi có kiểm soát và đo kết quả; bảo đảm từ chối nhận được áp dụng trước khi gửi.

Năm luồng ở mục 6 và hai luồng AI ở mục 13 là phạm vi chức năng bắt buộc; mục 12 làm rõ hợp đồng dữ liệu và độ khó của từng luồng gốc. Dữ liệu nghiệp vụ thuộc doanh nghiệp/đơn vị được cấp quyền; mã định danh phải truy vết được về hồ sơ nguồn.

## 2. Căn cứ và truy vết nguồn

- Đặc tả ERP.Core, mục 4: xác định phân hệ và phạm vi nghiệp vụ; mục 5–7: module, phân quyền, dữ liệu và triển khai.
- Phiếu Phieu_SP27SE047.docx, mục 3.2(c), 3.2(d), 3.2(f): tham khảo cách tách tác nhân, yêu cầu chức năng, phi chức năng, tính nhất quán và đầu ra.
- Phiếu đăng ký mô tả Cronks; không coi nghiệp vụ game/IoT hoặc stack trong phiếu là yêu cầu ERP. Phạm vi ERP được đối chiếu thêm phần mềm chính thức tại mục 11/13. Quy tắc doanh nghiệp chưa có căn cứ phải chốt ở G0, không được tự hiện thực như nghiệp vụ mặc định.
- Xem [nguồn, quy ước và mục lục chung](../../REQUIREMENTS.md).

## 3. Tác nhân và phân quyền

| Tác nhân | Quyền và phạm vi |
| --- | --- |
| Nhân viên marketing | Chuẩn bị tệp nhận và nội dung. |
| Người duyệt chiến dịch | Duyệt phạm vi, nội dung và lịch gửi. |
| Người nhận | Nhận thư, phản hồi hoặc hủy đăng ký. |

Mọi thao tác được kiểm tra quyền tại máy chủ, kể cả mở trực tiếp đường dẫn, tải file, xuất báo cáo và tác vụ nền. Tắt phân hệ phải chặn truy cập mới; tác vụ đang xử lý phải có trạng thái truy vết.

## 4. Dữ liệu và vòng đời nghiệp vụ

| Hồ sơ/dữ liệu | Thông tin tối thiểu | Trạng thái hoặc vòng đời |
| --- | --- | --- |
| Địa chỉ nhận | Email, nguồn, phạm vi đồng ý, trạng thái chặn | Đủ điều kiện → Hủy nhận/Bị chặn/Không hợp lệ |
| Chiến dịch | Tệp nhận, mẫu, phiên bản, lịch, người duyệt | Nháp → Chờ duyệt → Lên lịch → Đang gửi → Hoàn tất/Tạm dừng |
| Lần gửi/Sự kiện | Chiến dịch, người nhận, mã nhà cung cấp, loại, thời điểm | Chờ → Chấp nhận gửi → Kết quả được xác minh |

Các nhánh hủy, từ chối hoặc điều chỉnh phải giữ lý do và liên kết bản gốc. Chuyển trạng thái đã xác nhận cần kiểm tra phiên bản hồ sơ để tránh ghi đè thay đổi đồng thời.

## 5. Yêu cầu chức năng và quy tắc

| Mã | Yêu cầu | Luồng truy vết |
| --- | --- | --- |
| EMK-FR-01 | Hệ thống phải hỗ trợ xây dựng tệp nhận và điều kiện tham gia. Tệp nhận truy được nguồn và điều kiện sử dụng. | EMK-MF-01 |
| EMK-FR-02 | Hệ thống phải hỗ trợ soạn nội dung và duyệt chiến dịch. Chiến dịch có nội dung và phạm vi đã duyệt. | EMK-MF-02 |
| EMK-FR-03 | Hệ thống phải hỗ trợ lên lịch và xử lý gửi nền. Theo dõi được số đã xử lý và phần cần thử lại. | EMK-MF-03 |
| EMK-FR-04 | Hệ thống phải hỗ trợ nhận sự kiện và đánh giá kết quả. Chỉ số có nguồn và thời gian cập nhật rõ ràng. | EMK-MF-04 |
| EMK-FR-05 | Hệ thống phải hỗ trợ hủy nhận và xử lý địa chỉ bị chặn. Địa chỉ không nhận thêm chiến dịch thuộc phạm vi đã hủy. | EMK-MF-05 |
| EMK-FR-06 | Hệ thống phải hỗ trợ gợi ý khung giờ gửi từ lịch sử tương tác bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | EMK-MF-06 |
| EMK-FR-07 | Hệ thống phải hỗ trợ soạn email cá nhân hóa có ràng buộc nguồn và consent bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | EMK-MF-07 |

1. Danh sách hủy nhận/chặn được kiểm tra ngay trước gửi, kể cả thư đã xếp hàng.
2. Mỗi chiến dịch–người nhận–phiên bản chỉ có một lần gửi theo chính sách chống trùng.
3. Chỉ số mở/nhấp là tín hiệu theo dõi, không mặc định là giao dịch mua hoặc sự đồng ý mới.

## 6. Main flows

### EMK-MF-01 — Xây dựng tệp nhận và điều kiện tham gia

- **Tác nhân chính:** Nhân viên marketing.
- **Kích hoạt:** Chuẩn bị đối tượng cho chiến dịch.
- **Tiền điều kiện:** Có nguồn dữ liệu và quyền sử dụng phù hợp.
- **Yêu cầu liên quan:** EMK-FR-01.

**Luồng chính**

1. Chọn nguồn hoặc nhập danh sách.
2. Kiểm tra định dạng, trùng và nguồn đồng ý.
3. Loại địa chỉ hủy nhận hoặc bị chặn.
4. Lọc theo tiêu chí được phép.
5. Lưu phiên bản tệp cùng số lượng đủ điều kiện.

**Hậu điều kiện:** Tệp nhận truy được nguồn và điều kiện sử dụng.

**Nhánh thay thế và ngoại lệ**

- Không có căn cứ sử dụng: loại khỏi tệp.
- Trùng email: giữ một bản đủ điều kiện.

**Tiêu chí chấp nhận EMK-AC-01:** Email đã hủy nhận không nằm trong số có thể gửi.

### EMK-MF-02 — Soạn nội dung và duyệt chiến dịch

- **Tác nhân chính:** Marketing, Người duyệt.
- **Kích hoạt:** Cần chiến dịch mới.
- **Tiền điều kiện:** Có tệp nhận và cấu hình người gửi.
- **Yêu cầu liên quan:** EMK-FR-02.

**Luồng chính**

1. Chọn mẫu và tiêu đề thư.
2. Soạn nội dung và trường cá nhân hóa.
3. Kiểm tra liên kết, hủy nhận và dữ liệu thiếu.
4. Gửi thử tới danh sách kiểm tra được phép.
5. Trình duyệt đúng phiên bản nội dung.

**Hậu điều kiện:** Chiến dịch có nội dung và phạm vi đã duyệt.

**Nhánh thay thế và ngoại lệ**

- Trường cá nhân hóa thiếu: dùng quy tắc đã chốt hoặc loại địa chỉ.
- Sửa nội dung sau duyệt: cần duyệt lại.

**Tiêu chí chấp nhận EMK-AC-02:** Thư thử không gửi nhầm tới toàn bộ tệp chiến dịch.

### EMK-MF-03 — Lên lịch và xử lý gửi nền

- **Tác nhân chính:** Người duyệt, Hệ thống.
- **Kích hoạt:** Đến lịch gửi hoặc bắt đầu gửi ngay.
- **Tiền điều kiện:** Nội dung và phạm vi đã được duyệt.
- **Yêu cầu liên quan:** EMK-FR-03.

**Luồng chính**

1. Chọn thời điểm và hạn mức gửi.
2. Tạo tác vụ nền theo nhóm người nhận.
3. Kiểm tra lại quyền nhận ngay trước gửi.
4. Gửi với mã tham chiếu chống trùng.
5. Cập nhật tiến độ và lỗi theo từng nhóm.

**Hậu điều kiện:** Theo dõi được số đã xử lý và phần cần thử lại.

**Nhánh thay thế và ngoại lệ**

- Nhà cung cấp lỗi: tạm dừng/thử lại có giới hạn.
- Không rõ kết quả gửi: tra theo tham chiếu trước gửi lại.

**Tiêu chí chấp nhận EMK-AC-03:** Chạy lại job không gửi hai thư giống nhau cho cùng lần gửi đã xác nhận.

### EMK-MF-04 — Nhận sự kiện và đánh giá kết quả

- **Tác nhân chính:** Hệ thống, Marketing.
- **Kích hoạt:** Nhà cung cấp trả kết quả.
- **Tiền điều kiện:** Có mã lần gửi và cấu hình xác thực nguồn sự kiện.
- **Yêu cầu liên quan:** EMK-FR-04.

**Luồng chính**

1. Xác minh nguồn callback và loại sự kiện.
2. Ghép với lần gửi đã có.
3. Loại sự kiện lặp hoặc không hợp lệ.
4. Cập nhật chỉ số theo định nghĩa chiến dịch.
5. Cho xem báo cáo và danh sách cần xử lý.

**Hậu điều kiện:** Chỉ số có nguồn và thời gian cập nhật rõ ràng.

**Nhánh thay thế và ngoại lệ**

- Callback không xác thực: không cập nhật số liệu.
- Sự kiện đến muộn: giữ thời điểm gốc và không cộng trùng.

**Tiêu chí chấp nhận EMK-AC-04:** Một sự kiện gửi lại nhiều lần chỉ được tính một lần.

### EMK-MF-05 — Hủy nhận và xử lý địa chỉ bị chặn

- **Tác nhân chính:** Người nhận, Marketing.
- **Kích hoạt:** Có yêu cầu hủy nhận hoặc phản hồi lỗi.
- **Tiền điều kiện:** Có địa chỉ hoặc mã hủy nhận hợp lệ.
- **Yêu cầu liên quan:** EMK-FR-05.

**Luồng chính**

1. Xác minh phạm vi yêu cầu hủy/chặn.
2. Cập nhật trạng thái và thời điểm.
3. Đưa vào danh sách loại trừ hiệu lực.
4. Ngăn các lần gửi chưa thực hiện.
5. Ghi xác nhận và lịch sử thay đổi.

**Hậu điều kiện:** Địa chỉ không nhận thêm chiến dịch thuộc phạm vi đã hủy.

**Nhánh thay thế và ngoại lệ**

- Mã hủy không hợp lệ: không lộ thông tin địa chỉ.
- Đăng ký lại: cần căn cứ xác nhận mới.

**Tiêu chí chấp nhận EMK-AC-05:** Địa chỉ hủy sau khi xếp hàng vẫn bị loại trước thời điểm gửi thực tế.

## 7. Tích hợp liên phân hệ

| Phân hệ liên quan | Hợp đồng nghiệp vụ và trách nhiệm dữ liệu |
| --- | --- |
| CRM | Nhận người liên hệ theo phạm vi được phép sử dụng. |
| Website | Cung cấp biểu mẫu đăng ký/hủy nhận. |
| Dashboard | Cung cấp chỉ số tổng hợp có định nghĩa rõ ràng. |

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

- Kiểm thử hủy nhận đồng thời với job gửi.
- Kiểm thử callback giả mạo, lặp và không tìm thấy mã lần gửi.

## 9. Giả định, giới hạn và điểm cần chốt

- Chính sách đồng ý, thời hạn lưu và phạm vi hủy nhận phải được xác nhận.
- Nhà cung cấp email, giới hạn gửi và cơ chế đo lường cần được chọn riêng.
- Các ngưỡng, biểu mẫu, chính sách và phân quyền chi tiết cần chủ nghiệp vụ phê duyệt trước khi triển khai hoặc nghiệm thu.
- Các yêu cầu cần đối chiếu quy định chuyên ngành hoặc nhà cung cấp phải được xác nhận riêng; tài liệu này không xác nhận tuân thủ pháp lý hay chứng nhận tích hợp.

## 10. Điều kiện hoàn thành bộ yêu cầu

- Chủ nghiệp vụ duyệt 7 main flow (5 nghiệp vụ và 2 AI), các nhánh lỗi và các mã EMK-AC tương ứng.
- Thiết kế màn hình, API và dữ liệu phải truy vết về mã FR/MF; các trường hợp chưa hỗ trợ được ghi nhận rõ.
- Nghiệm thu phải có dữ liệu mẫu, kết quả mong đợi, bằng chứng phân quyền, chống trùng và xử lý lỗi; mô tả yêu cầu không thay thế bằng chứng kiểm thử.

<!-- ERP_AI_AUDIT_V2 -->

## 11. Phần mềm tham khảo, phạm vi và hiện trạng

**Phạm vi phải triển khai:** 5 luồng nghiệp vụ gốc với hợp đồng RQ-CORE ở mục 12 và đúng 2 chức năng AI tự build model ở mục 13; phải chạy end-to-end trên dữ liệu/nguồn có quyền, không chỉ CRUD. Các policy chưa chốt không được tự đặt để lấp chỗ trống.

**Hiện trạng 15/12/2026:** đã có [tính năng mẫu có chú thích](Examples/README.md), [workflow](Examples/Workflow.php), bản nháp có revision/ACL/audit và kiểm tra qua queue tại `/modules/emailmarketing/examples`. Đây là vùng đào tạo `training_*`, chưa phải triển khai đủ 5 luồng nghiệp vụ thật hoặc hai model tự huấn luyện. Tài liệu yêu cầu không phải biên bản nghiệm thu.

| Yêu cầu / luồng nền | Phần mềm và dẫn chứng cụ thể | Cách sử dụng và giới hạn |
| --- | --- | --- |
| EMK-FR-01 / EMK-MF-01 | [Odoo 18: Mailing lists](https://www.odoo.com/documentation/18.0/applications/marketing/email_marketing/mailing_lists.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-01 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| EMK-FR-02 / EMK-MF-02 | [Odoo 18: Email Marketing](https://www.odoo.com/documentation/18.0/applications/marketing/email_marketing.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-02 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| EMK-FR-03 / EMK-MF-03 | [Odoo 18: Email Marketing](https://www.odoo.com/documentation/18.0/applications/marketing/email_marketing.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-03 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| EMK-FR-04 / EMK-MF-04 | [Odoo 18: Analyze metrics](https://www.odoo.com/documentation/18.0/applications/marketing/email_marketing/analyze_metrics.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-04 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| EMK-FR-05 / EMK-MF-05 | [Odoo 18: Manage unsubscriptions (blacklist)](https://www.odoo.com/documentation/18.0/applications/marketing/email_marketing/unsubscriptions.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-05 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |

**Các điểm phải có xác nhận G0:** Consent/suppression, attribution/click bot, giờ yên lặng, scope hủy nhận và quyền duyệt chiến dịch. Không dùng AI để suy consent hoặc tự gửi nội dung chưa duyệt.

Nguồn/cảnh báo vòng đời được quản lý tại [REFERENCE_SOURCES.md](../../REFERENCE_SOURCES.md). Các nguồn chỉ là mục lục không được dùng làm bằng chứng cho approval, công thức hoặc chính sách chi tiết. Với phần chuyển thể từ phần mềm khác, chỉ kế thừa hành vi đã nêu, không tuyên bố target giống toàn bộ sản phẩm.

## 12. RQ nghiệp vụ làm rõ độ sâu triển khai

Mỗi dòng là hợp đồng bổ sung bắt buộc cho MF tương ứng. Dữ liệu/khóa/version phải có trong thiết kế; mẫu số dưới đây là dữ liệu kiểm tra, không phải định mức doanh nghiệp. Áp dụng transaction, idempotency, ACL và audit theo hướng dẫn custom.

| Mã RQ / main flow | Input và đối tượng cần thiết kế | Ràng buộc và logic phải hiện thực | Tình huống nghiệm thu bổ sung |
| --- | --- | --- | --- |
| EMK-RQ-CORE-01 / EMK-MF-01 | Audience snapshot, consent, mailing list, exclusion và timezone. | Không suy consent từ việc có email; suppression áp dụng lúc gửi, không chỉ lúc tạo list. | Người opt-out sau khi lên lịch không được gửi; import lại không tự gỡ blacklist. |
| EMK-RQ-CORE-02 / EMK-MF-02 | Campaign revision, subject/body, offer sources và review policy. | Personalization whitelist; unsubscribe link bắt buộc theo policy áp dụng. | Preview với khách thiếu tên không lộ placeholder/data khách khác; AI không bịa ưu đãi. |
| EMK-RQ-CORE-03 / EMK-MF-03 | Campaign ID, recipient key, send time và delivery job status. | Unique campaign–recipient–version; retry có đối soát, không bỏ consent check. | Hai worker nhận cùng recipient chỉ gửi một lần; model lỗi vẫn có lịch được người duyệt. |
| EMK-RQ-CORE-04 / EMK-MF-04 | Provider event ID, delivery/open/click/bounce và attribution window. | Chống trùng event và phân biệt bot/privacy opens; không coi mọi open là người đọc. | Callback lặp không tăng click; event tới trễ vẫn gắn đúng campaign/version. |
| EMK-RQ-CORE-05 / EMK-MF-05 | Unsubscribe scope, request token, reason và blacklist state. | Thực thi từ chối nhận nhất quán; unblacklist có quyền/lý do riêng. | Hủy nhận rồi import lại vẫn bị chặn; link hủy không làm lộ danh sách email. |

Không đạt nếu chỉ có tạo/sửa/xóa bảng: phải trình diễn từng điều kiện trên, cập nhật trạng thái và tích hợp với hồ sơ nguồn thực; chỗ tích hợp chưa có phải ghi pending và không tự đánh dấu thành công bằng mock. Mock chỉ dùng ở kiểm thử hợp đồng, không dùng để tuyên bố end-to-end hoàn tất.

## 13. Hai chức năng AI bắt buộc do sinh viên tự build model

Áp dụng toàn bộ [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md): tự huấn luyện/fine-tune tham số, có checkpoint, hai baseline, hai ablation, data split chống leakage, metric/slices/CI, 30 ca tích hợp cho mỗi chức năng và vận hành nội bộ. Các ngưỡng là yêu cầu đề bài chưa có kết quả đo; chỉ được điều chỉnh qua G0 trước train.

### 13.1. EMK-AI-01 — Gợi ý khung giờ gửi từ lịch sử tương tác

- **Yêu cầu chức năng:** EMK-FR-06; main flow EMK-MF-06; nghiệm thu EMK-AC-06.
- **Phần mềm và dẫn chứng:** [D365-SEND: Microsoft Dynamics 365 Customer Insights – Journeys — Outreach Optimization Agent (preview)](https://learn.microsoft.com/dynamics365/customer-insights/journeys/outreach-optimization-agent).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| EMK-AI-01-RQ-01 — Dữ liệu và nhãn | **Input:** Email đã consent, timestamp gửi/click hợp lệ, timezone và campaign metadata biết trước gửi; open bị privacy proxy đánh dấu riêng. **Target/ground truth:** Khung giờ có tương tác trong cửa sổ đo đã chốt; phân biệt delayed click và bot click. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| EMK-AI-01-RQ-02 — Model phải tự học | Huấn luyện contextual response model/ranker cho time slots, calibration; không suy diễn quan hệ nhân quả từ log quan sát. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| EMK-AI-01-RQ-03 — Quy mô và split | Sàn: 500 contexts, 2.000 candidates, 5.000 cặp có nhãn, 100 contexts test và ≥30% hard negatives. Group split theo nguồn query/context và thực thể; recommendation dùng chronological holdout theo user/session; không để cùng giao dịch/tài liệu/paraphrase xuất hiện ở hai tập. Đánh giá thêm cold-start/no-match; công bố candidate pool. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| EMK-AI-01-RQ-04 — Output và giải thích | Top-3 time slots theo timezone, expected score, confidence và fallback cold-start. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| EMK-AI-01-RQ-05 — Độ khó bắt buộc | Địa chỉ mới; timezone thiếu; mùa vụ; bot; opt-out sau khi đã lên lịch; thay giờ mùa hè. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| EMK-AI-01-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Giờ gửi phổ biến và best slot theo cohort. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| EMK-AI-01-RQ-07 — Chất lượng định lượng | Nhóm metric **Ranking / semantic search**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| EMK-AI-01-RQ-08 — Gắn vào nghiệp vụ | EMK-MF-03: marketer duyệt lịch, kiểm tra blacklist/consent ngay lúc gửi; không chứng minh uplift bằng offline metric. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| EMK-AI-01-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| EMK-AI-01-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ EMK-FR-06 → EMK-MF-06 → EMK-AC-06 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### EMK-MF-06 — Gợi ý khung giờ gửi từ lịch sử tương tác

- **Tác nhân chính:** Marketer và người duyệt chiến dịch trong phạm vi consent; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại EMK-MF-03; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** EMK-FR-06, toàn bộ EMK-AI-01-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Email đã consent, timestamp gửi/click hợp lệ, timezone và campaign metadata biết trước gửi.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Khung giờ có tương tác trong cửa sổ đo đã chốt; phân biệt delayed click và bot click.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Huấn luyện contextual response model/ranker cho time slots, calibration; không suy diễn quan hệ nhân quả từ log quan sát.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Top-3 time slots theo timezone, expected score, confidence và fallback cold-start; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: EMK-MF-03: marketer duyệt lịch, kiểm tra blacklist/consent ngay lúc gửi; không chứng minh uplift bằng offline metric.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Địa chỉ mới; timezone thiếu; mùa vụ; bot; opt-out sau khi đã lên lịch; thay giờ mùa hè; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận EMK-AC-06:** đáp ứng mười RQ của EMK-AI-01, ngưỡng nhóm Ranking / semantic search đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.

### 13.2. EMK-AI-02 — Soạn email cá nhân hóa có ràng buộc nguồn và consent

- **Yêu cầu chức năng:** EMK-FR-07; main flow EMK-MF-07; nghiệm thu EMK-AC-07.
- **Phần mềm và dẫn chứng:** [ODOO-WRITE: Odoo 19 AI — Write and improve text with AI](https://www.odoo.com/documentation/19.0/applications/productivity/ai/improve_text.html); [ODOO-FIELD: Odoo 19 AI / Studio — AI fields](https://www.odoo.com/documentation/19.0/applications/productivity/ai/fields.html).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| EMK-AI-02-RQ-01 — Dữ liệu và nhãn | **Input:** Brief chiến dịch đã duyệt, phân khúc có consent, dữ liệu ưu đãi còn hiệu lực và trường cho phép cá nhân hóa. **Target/ground truth:** Email/subject được biên tập viên duyệt, source spans và trường cá nhân hóa được phép. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| EMK-AI-02-RQ-02 — Model phải tự học | Fine-tune conditional generator/LoRA; tách factual slots khỏi wording và validator consent/offer. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| EMK-AI-02-RQ-03 — Quy mô và split | Sàn: 500 cặp có nguồn được review; 100 input test, ≥20% ca thiếu/mâu thuẫn nguồn. Group theo tài liệu/case/thread/record gốc và biến thể; giữ test riêng có human rubric, source spans và input no-answer; không dùng model ngoài làm judge. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| EMK-AI-02-RQ-04 — Output và giải thích | Subject, body, source references và warnings; không sinh nội dung theo dữ liệu nhạy cảm. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| EMK-AI-02-RQ-05 — Độ khó bắt buộc | Ưu đãi hết hạn; thiếu tên; phân khúc quá nhỏ; injection từ CRM note; thông tin khách khác. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| EMK-AI-02-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Template mail-merge và model nền chưa fine-tune. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| EMK-AI-02-RQ-07 — Chất lượng định lượng | Nhóm metric **Grounded generation**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| EMK-AI-02-RQ-08 — Gắn vào nghiệp vụ | EMK-MF-02: bản nháp cần duyệt; giữ unsubscribe link, không tự gửi hàng loạt. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| EMK-AI-02-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| EMK-AI-02-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ EMK-FR-07 → EMK-MF-07 → EMK-AC-07 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### EMK-MF-07 — Soạn email cá nhân hóa có ràng buộc nguồn và consent

- **Tác nhân chính:** Marketer và người duyệt chiến dịch trong phạm vi consent; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại EMK-MF-02; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** EMK-FR-07, toàn bộ EMK-AI-02-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Brief chiến dịch đã duyệt, phân khúc có consent, dữ liệu ưu đãi còn hiệu lực và trường cho phép cá nhân hóa.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Email/subject được biên tập viên duyệt, source spans và trường cá nhân hóa được phép.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Fine-tune conditional generator/LoRA; tách factual slots khỏi wording và validator consent/offer.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Subject, body, source references và warnings; không sinh nội dung theo dữ liệu nhạy cảm; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: EMK-MF-02: bản nháp cần duyệt; giữ unsubscribe link, không tự gửi hàng loạt.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Ưu đãi hết hạn; thiếu tên; phân khúc quá nhỏ; injection từ CRM note; thông tin khách khác; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận EMK-AC-07:** đáp ứng mười RQ của EMK-AI-02, ngưỡng nhóm Grounded generation đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.
