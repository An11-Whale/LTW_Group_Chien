# Bộ yêu cầu phân hệ Quản lý tài liệu (Documents)

> **BẮT BUỘC ĐỌC TRƯỚC KHI LÀM:** [Hướng dẫn kỹ thuật custom ERP.Core](../../CUSTOMIZATION_GUIDE.md). Phải khai báo thay đổi, nguồn nghiệp vụ và mã FR/MF/AC trước khi code. Thành viên commit trên fork; **chỉ Leader được ghi/tích hợp vào repo gốc**.

> **Bắt buộc bổ sung:** [Chuẩn AI tự build model](../../AI_REQUIREMENTS_STANDARD.md), [nguồn phần mềm](../../REFERENCE_SOURCES.md) và [hiện trạng triển khai](../../IMPLEMENTATION_AUDIT.md). CRUD hoặc hai nút gọi model tải sẵn không đạt nghiệm thu.

> **Đọc code mẫu trước khi sửa:** [Hướng dẫn thực hành 24 module](../../STUDENT_EXAMPLES.md) và [chú thích riêng của phân hệ](Examples/README.md).

- Phiên bản tài liệu: 2.0, rà soát ngày 15/12/2026 (bản đầu 14/12/2026).
- Trạng thái: Dự thảo yêu cầu nghiệp vụ; dùng để thống nhất phạm vi và thiết kế, không xác nhận tính năng đã triển khai.
- Mã yêu cầu: DOC; nơi lưu: Modules/Documents/REQUIREMENTS.md.

## 1. Mục tiêu và phạm vi

Quản lý cây thư mục, file gốc, phiên bản và quyền tài liệu; hỗ trợ tìm kiếm, xem Markdown và cung cấp nguồn có truy vết cho các phân hệ khác.

Năm luồng ở mục 6 và hai luồng AI ở mục 13 là phạm vi chức năng bắt buộc; mục 12 làm rõ hợp đồng dữ liệu và độ khó của từng luồng gốc. Dữ liệu nghiệp vụ thuộc doanh nghiệp/đơn vị được cấp quyền; mã định danh phải truy vết được về hồ sơ nguồn.

## 2. Căn cứ và truy vết nguồn

- Đặc tả ERP.Core, mục 4: xác định phân hệ và phạm vi nghiệp vụ; mục 5–7: module, phân quyền, dữ liệu và triển khai.
- Phiếu Phieu_SP27SE047.docx, mục 3.2(c), 3.2(d), 3.2(f): tham khảo cách tách tác nhân, yêu cầu chức năng, phi chức năng, tính nhất quán và đầu ra.
- Phiếu đăng ký mô tả Cronks; không coi nghiệp vụ game/IoT hoặc stack trong phiếu là yêu cầu ERP. Phạm vi ERP được đối chiếu thêm phần mềm chính thức tại mục 11/13. Quy tắc doanh nghiệp chưa có căn cứ phải chốt ở G0, không được tự hiện thực như nghiệp vụ mặc định.
- Xem [nguồn, quy ước và mục lục chung](../../REQUIREMENTS.md).

## 3. Tác nhân và phân quyền

| Tác nhân | Quyền và phạm vi |
| --- | --- |
| Người sở hữu/Quản lý thư mục | Tổ chức dữ liệu và cấp quyền trong phạm vi. |
| Người đóng góp | Tải lên/cập nhật theo quyền được giao. |
| Người đọc | Tìm, xem và tải bản được phép. |

Mọi thao tác được kiểm tra quyền tại máy chủ, kể cả mở trực tiếp đường dẫn, tải file, xuất báo cáo và tác vụ nền. Tắt phân hệ phải chặn truy cập mới; tác vụ đang xử lý phải có trạng thái truy vết.

## 4. Dữ liệu và vòng đời nghiệp vụ

| Hồ sơ/dữ liệu | Thông tin tối thiểu | Trạng thái hoặc vòng đời |
| --- | --- | --- |
| Thư mục/Tệp | Tên, cha, chủ, phân loại, quyền, liên kết nghiệp vụ | Đang dùng → Lưu trữ/Thùng rác theo chính sách |
| Phiên bản | Số bản, file riêng tư, checksum, người tạo, ngày, bản Markdown | Đang nhận → Xử lý → Sẵn sàng/Lỗi → Lịch sử |
| Quyền/Chia sẻ | Chủ thể, tài nguyên, hành động, thời hạn | Hiệu lực → Thu hồi/Hết hạn |

Các nhánh hủy, từ chối hoặc điều chỉnh phải giữ lý do và liên kết bản gốc. Chuyển trạng thái đã xác nhận cần kiểm tra phiên bản hồ sơ để tránh ghi đè thay đổi đồng thời.

## 5. Yêu cầu chức năng và quy tắc

| Mã | Yêu cầu | Luồng truy vết |
| --- | --- | --- |
| DOC-FR-01 | Hệ thống phải hỗ trợ tổ chức cây thư mục và di chuyển tài liệu. Cây có đường dẫn và quyền phù hợp. | DOC-MF-01 |
| DOC-FR-02 | Hệ thống phải hỗ trợ tải file và xử lý bản xem markdown. Có file gốc và biểu diễn dẫn xuất truy vết được. | DOC-MF-02 |
| DOC-FR-03 | Hệ thống phải hỗ trợ cập nhật, so sánh và chọn phiên bản. Lịch sử bản và phiên bản được dùng hiện tại xác định rõ. | DOC-MF-03 |
| DOC-FR-04 | Hệ thống phải hỗ trợ chia sẻ, tìm và đọc tài liệu theo quyền. Quyền có hiệu lực nhất quán ở mọi kênh. | DOC-MF-04 |
| DOC-FR-05 | Hệ thống phải hỗ trợ lưu trữ, thu hồi và xử lý xóa tài liệu. Tài liệu không còn được dùng trái trạng thái; lịch sử tham chiếu được giải thích. | DOC-MF-05 |
| DOC-FR-06 | Hệ thống phải hỗ trợ phân loại tài liệu và đề xuất vị trí trong cây thư mục bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | DOC-MF-06 |
| DOC-FR-07 | Hệ thống phải hỗ trợ trích metadata có schema theo loại tài liệu bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | DOC-MF-07 |

1. Cây thư mục không được có vòng lặp; di chuyển không mặc nhiên mở rộng quyền truy cập.
2. Phiên bản đã dùng làm chứng cứ được giữ truy vết; không ghi đè nội dung file gốc.
3. Quyền xem, tải, cập nhật, xóa và chia sẻ phải tách rõ; link trực tiếp không bỏ qua quyền.
4. Bản Markdown là biểu diễn dẫn xuất có nguồn và cảnh báo, không thay thế file gốc.

## 6. Main flows

### DOC-MF-01 — Tổ chức cây thư mục và di chuyển tài liệu

- **Tác nhân chính:** Quản lý thư mục.
- **Kích hoạt:** Cần cấu trúc lưu trữ mới.
- **Tiền điều kiện:** Có quyền tạo hoặc tổ chức trong vùng dữ liệu.
- **Yêu cầu liên quan:** DOC-FR-01.

**Luồng chính**

1. Chọn thư mục cha và tạo nhãn.
2. Kiểm tra tên trùng và vòng lặp.
3. Thiết lập quyền mặc định theo chính sách.
4. Di chuyển tài liệu hoặc thư mục cần tổ chức.
5. Kiểm tra quyền sau chuyển và hiển thị cây mới.

**Hậu điều kiện:** Cây có đường dẫn và quyền phù hợp.

**Nhánh thay thế và ngoại lệ**

- Nguồn/đích ngoài quyền: từ chối.
- Di chuyển làm thay quyền nhạy cảm: yêu cầu xác nhận có quyền và ghi lịch sử.

**Tiêu chí chấp nhận DOC-AC-01:** Không di chuyển thư mục vào chính nó hoặc nhánh con của nó.

### DOC-MF-02 — Tải file và xử lý bản xem Markdown

- **Tác nhân chính:** Người đóng góp, Hệ thống.
- **Kích hoạt:** Người dùng thêm tài liệu.
- **Tiền điều kiện:** Có quyền ghi và file đúng giới hạn.
- **Yêu cầu liên quan:** DOC-FR-02.

**Luồng chính**

1. Chọn thư mục và thông tin tài liệu.
2. Kiểm tra định dạng, dung lượng và tên.
3. Lưu file riêng tư, tính checksum và cấp phiên bản.
4. Parse nền, giữ cấu trúc và vị trí nguồn.
5. Hiển thị kết quả sẵn sàng hoặc lỗi cần xử lý.

**Hậu điều kiện:** Có file gốc và biểu diễn dẫn xuất truy vết được.

**Nhánh thay thế và ngoại lệ**

- File hỏng/không hỗ trợ: báo lỗi rõ.
- Nguồn có ít chữ hoặc ký hiệu lỗi: cảnh báo cần OCR/đối chiếu.

**Tiêu chí chấp nhận DOC-AC-02:** Không đánh dấu parse thành công chỉ vì đã tải file xong.

### DOC-MF-03 — Cập nhật, so sánh và chọn phiên bản

- **Tác nhân chính:** Người đóng góp, Chủ tài liệu.
- **Kích hoạt:** Có nội dung mới hoặc cần đối chiếu lịch sử.
- **Tiền điều kiện:** Có tài liệu và quyền cập nhật.
- **Yêu cầu liên quan:** DOC-FR-03.

**Luồng chính**

1. Mở hồ sơ tài liệu và phiên bản hiện hành.
2. Tải bản mới kèm lý do thay đổi.
3. Xử lý và kiểm tra bản mới.
4. So sánh metadata/nội dung khi định dạng hỗ trợ.
5. Công bố bản mới, giữ bản trước và thông báo bên dùng.

**Hậu điều kiện:** Lịch sử bản và phiên bản được dùng hiện tại xác định rõ.

**Nhánh thay thế và ngoại lệ**

- Bản mới lỗi: không thay bản hiện hành.
- Hai người cùng cập nhật: yêu cầu đối chiếu thay vì ghi đè.

**Tiêu chí chấp nhận DOC-AC-03:** Trích dẫn về bản cũ vẫn xác định đúng nội dung lịch sử.

### DOC-MF-04 — Chia sẻ, tìm và đọc tài liệu theo quyền

- **Tác nhân chính:** Chủ tài liệu, Người đọc.
- **Kích hoạt:** Cần chia sẻ hoặc tìm tài liệu.
- **Tiền điều kiện:** Có người nhận/nhóm và quyền chia sẻ hợp lệ.
- **Yêu cầu liên quan:** DOC-FR-04.

**Luồng chính**

1. Chọn người nhận và hành động được phép.
2. Kiểm tra phạm vi, thời hạn và quyền kế thừa.
3. Áp dụng chia sẻ và lưu người cấp.
4. Người đọc tìm/lọc và mở bản được phép.
5. Kiểm tra lại quyền khi tải, xem nguồn hoặc dùng qua AI.

**Hậu điều kiện:** Quyền có hiệu lực nhất quán ở mọi kênh.

**Nhánh thay thế và ngoại lệ**

- Người nhận không hợp lệ: không cấp quyền.
- Quyền bị thu hồi: chặn truy cập tiếp theo, kể cả URL đã lưu.

**Tiêu chí chấp nhận DOC-AC-04:** Tìm kiếm, cây thư mục và AI không lộ tên/nội dung tài liệu ngoài quyền.

### DOC-MF-05 — Lưu trữ, thu hồi và xử lý xóa tài liệu

- **Tác nhân chính:** Chủ tài liệu, Người có quyền lưu giữ.
- **Kích hoạt:** Tài liệu hết hiệu lực hoặc cần thu hồi.
- **Tiền điều kiện:** Có chính sách lưu và thông tin hồ sơ đang tham chiếu.
- **Yêu cầu liên quan:** DOC-FR-05.

**Luồng chính**

1. Chọn tài liệu và lý do xử lý.
2. Kiểm tra liên kết, thời hạn lưu và hạn chế xóa.
3. Chọn lưu trữ, đưa thùng rác hoặc đề nghị xóa theo quyền.
4. Thu hồi truy cập/chỉ mục theo chính sách.
5. Lưu bằng chứng xử lý và cho khôi phục khi còn được phép.

**Hậu điều kiện:** Tài liệu không còn được dùng trái trạng thái; lịch sử tham chiếu được giải thích.

**Nhánh thay thế và ngoại lệ**

- Còn ràng buộc lưu: chặn xóa vĩnh viễn.
- Dọn chỉ mục lỗi: vẫn chặn truy xuất bằng kiểm tra hồ sơ gốc.

**Tiêu chí chấp nhận DOC-AC-05:** Xóa/lưu trữ không làm link nguồn bị hiểu nhầm là tài liệu còn hiệu lực.

## 7. Tích hợp liên phân hệ

| Phân hệ liên quan | Hợp đồng nghiệp vụ và trách nhiệm dữ liệu |
| --- | --- |
| AI / Knowledge | Cấp nguồn theo quyền và thông báo đổi phiên bản/thu hồi. |
| Sign | Cấp đúng phiên bản file cần ký và lưu kết quả dưới phiên bản mới. |
| Project / Employees / Discuss | Liên kết hồ sơ nghiệp vụ với file, không tự mở quyền qua liên kết. |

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

- Kiểm tra tên file dài, cây sâu, di chuyển và quyền kế thừa.
- Kiểm tra Markdown độc hại, link tải trực tiếp, file riêng tư và nguồn lịch sử.

## 9. Giả định, giới hạn và điểm cần chốt

- Thùng rác, lưu giữ và xóa vĩnh viễn là yêu cầu đích cần thiết kế; không mặc định đã có trong kho tài liệu riêng của AI.
- Tích hợp nguồn Documents–AI cần thống nhất mã phiên bản, quyền và cơ chế thu hồi.
- OCR, DLP và kho lưu trữ ngoài cần được chốt riêng.
- Các ngưỡng, biểu mẫu, chính sách và phân quyền chi tiết cần chủ nghiệp vụ phê duyệt trước khi triển khai hoặc nghiệm thu.
- Các yêu cầu cần đối chiếu quy định chuyên ngành hoặc nhà cung cấp phải được xác nhận riêng; tài liệu này không xác nhận tuân thủ pháp lý hay chứng nhận tích hợp.

## 10. Điều kiện hoàn thành bộ yêu cầu

- Chủ nghiệp vụ duyệt 7 main flow (5 nghiệp vụ và 2 AI), các nhánh lỗi và các mã DOC-AC tương ứng.
- Thiết kế màn hình, API và dữ liệu phải truy vết về mã FR/MF; các trường hợp chưa hỗ trợ được ghi nhận rõ.
- Nghiệm thu phải có dữ liệu mẫu, kết quả mong đợi, bằng chứng phân quyền, chống trùng và xử lý lỗi; mô tả yêu cầu không thay thế bằng chứng kiểm thử.

<!-- ERP_AI_AUDIT_V2 -->

## 11. Phần mềm tham khảo, phạm vi và hiện trạng

**Phạm vi phải triển khai:** 5 luồng nghiệp vụ gốc với hợp đồng RQ-CORE ở mục 12 và đúng 2 chức năng AI tự build model ở mục 13; phải chạy end-to-end trên dữ liệu/nguồn có quyền, không chỉ CRUD. Các policy chưa chốt không được tự đặt để lấp chỗ trống.

**Hiện trạng 15/12/2026:** đã có [tính năng mẫu có chú thích](Examples/README.md), [workflow](Examples/Workflow.php), bản nháp có revision/ACL/audit và kiểm tra qua queue tại `/modules/documents/examples`. Đây là vùng đào tạo `training_*`, chưa phải triển khai đủ 5 luồng nghiệp vụ thật hoặc hai model tự huấn luyện. Tài liệu yêu cầu không phải biên bản nghiệm thu.

| Yêu cầu / luồng nền | Phần mềm và dẫn chứng cụ thể | Cách sử dụng và giới hạn |
| --- | --- | --- |
| DOC-FR-01 / DOC-MF-01 | [Odoo 18: Documents](https://www.odoo.com/documentation/18.0/applications/productivity/documents.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-01 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| DOC-FR-02 / DOC-MF-02 | [Odoo 18: Documents](https://www.odoo.com/documentation/18.0/applications/productivity/documents.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-02 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| DOC-FR-03 / DOC-MF-03 | [Odoo 18: Documents](https://www.odoo.com/documentation/18.0/applications/productivity/documents.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-03 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| DOC-FR-04 / DOC-MF-04 | [Odoo 18: Documents](https://www.odoo.com/documentation/18.0/applications/productivity/documents.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-04 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| DOC-FR-05 / DOC-MF-05 | [Odoo 18: Documents](https://www.odoo.com/documentation/18.0/applications/productivity/documents.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-05 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |

**Các điểm phải có xác nhận G0:** Taxonomy/folder ACL, retention/xóa, định nghĩa metadata từng loại, parser warnings và quyền di chuyển. Markdown/OCR là yêu cầu kỹ thuật ERP.Core, không gán mọi khả năng parse cho Documents tham khảo.

Nguồn/cảnh báo vòng đời được quản lý tại [REFERENCE_SOURCES.md](../../REFERENCE_SOURCES.md). Các nguồn chỉ là mục lục không được dùng làm bằng chứng cho approval, công thức hoặc chính sách chi tiết. Với phần chuyển thể từ phần mềm khác, chỉ kế thừa hành vi đã nêu, không tuyên bố target giống toàn bộ sản phẩm.

## 12. RQ nghiệp vụ làm rõ độ sâu triển khai

Mỗi dòng là hợp đồng bổ sung bắt buộc cho MF tương ứng. Dữ liệu/khóa/version phải có trong thiết kế; mẫu số dưới đây là dữ liệu kiểm tra, không phải định mức doanh nghiệp. Áp dụng transaction, idempotency, ACL và audit theo hướng dẫn custom.

| Mã RQ / main flow | Input và đối tượng cần thiết kế | Ràng buộc và logic phải hiện thực | Tình huống nghiệm thu bổ sung |
| --- | --- | --- | --- |
| DOC-RQ-CORE-01 / DOC-MF-01 | Folder ID/parent, owner, inherited ACL và move request. | Cấm cycle, kiểm tra quyền nguồn/đích và inheritance trước move. | Di chuyển folder vào con của nó bị chặn; AI không tự đổi ACL khi đề nghị folder. |
| DOC-RQ-CORE-02 / DOC-MF-02 | Original file, sha256, parser version, MIME/size và parse status. | Lưu tệp riêng tư, parse nền, Markdown sanitize; lỗi không công bố text hỏng là đúng. | File scan/parser lỗi có cảnh báo; HTML/script trong Markdown không được chạy. |
| DOC-RQ-CORE-03 / DOC-MF-03 | Document ID, version number, file hash và current-version pointer. | Version bất biến; cập nhật con trỏ nguyên tử, job cũ không thay version mới. | Hai upload đồng thời giữ hai version có số không trùng; parse chậm của bản cũ không ghi đè bản mới. |
| DOC-RQ-CORE-04 / DOC-MF-04 | User/ACL snapshot, search query, document/version và share scope. | ACL áp dụng search, preview, raw download và export; cache gắn phạm vi. | Đổi ID trên link download không mở file khác chủ; thu hồi share vô hiệu cả search và cache. |
| DOC-RQ-CORE-05 / DOC-MF-05 | Archive/revoke/delete request, retention policy và dependent indexes. | Thu hồi quyền trước dọn index; retention không tự đặt số ngày; xóa có đối soát. | File bị thu hồi không còn dùng cho RAG kể cả vector chưa dọn; job retry không hồi sinh file. |

Không đạt nếu chỉ có tạo/sửa/xóa bảng: phải trình diễn từng điều kiện trên, cập nhật trạng thái và tích hợp với hồ sơ nguồn thực; chỗ tích hợp chưa có phải ghi pending và không tự đánh dấu thành công bằng mock. Mock chỉ dùng ở kiểm thử hợp đồng, không dùng để tuyên bố end-to-end hoàn tất.

## 13. Hai chức năng AI bắt buộc do sinh viên tự build model

Áp dụng toàn bộ [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md): tự huấn luyện/fine-tune tham số, có checkpoint, hai baseline, hai ablation, data split chống leakage, metric/slices/CI, 30 ca tích hợp cho mỗi chức năng và vận hành nội bộ. Các ngưỡng là yêu cầu đề bài chưa có kết quả đo; chỉ được điều chỉnh qua G0 trước train.

### 13.1. DOC-AI-01 — Phân loại tài liệu và đề xuất vị trí trong cây thư mục

- **Yêu cầu chức năng:** DOC-FR-06; main flow DOC-MF-06; nghiệm thu DOC-AC-06.
- **Phần mềm và dẫn chứng:** [ODOO-SORT: Odoo 19 Documents / AI — AI document sort](https://www.odoo.com/documentation/19.0/applications/productivity/ai/document_sort.html).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| DOC-AI-01-RQ-01 — Dữ liệu và nhãn | **Input:** Text/layout của phiên bản file, taxonomy loại tài liệu và cây thư mục được phép quản lý. **Target/ground truth:** Loại tài liệu và folder đích được người quản trị xác nhận; có unknown và phân quyền đích. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| DOC-AI-01-RQ-02 — Model phải tự học | Fine-tune hierarchical classifier cho loại/folder; tách taxonomy mới và ngưỡng reject. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| DOC-AI-01-RQ-03 — Quy mô và split | Sàn: 2.000 đối tượng độc lập; phân bố lớp và positive/test tối thiểu theo DATA-04. Group theo đối tượng nguồn; task có kết quả tương lai phải split theo thời gian và đủ horizon, loại/censor mẫu chưa đủ quan sát; report rare/unknown/cold-start slices. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| DOC-AI-01-RQ-04 — Output và giải thích | Loại, folder candidate IDs, confidence, source spans và unknown reason. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| DOC-AI-01-RQ-05 — Độ khó bắt buộc | File chứa nhiều loại; scan lỗi; folder đổi tên; nhầm hóa đơn–đơn mua; không có quyền thư mục đích. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| DOC-AI-01-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: TF-IDF classifier và keyword/template rules. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| DOC-AI-01-RQ-07 — Chất lượng định lượng | Nhóm metric **Classification**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| DOC-AI-01-RQ-08 — Gắn vào nghiệp vụ | DOC-MF-01/02: đề nghị di chuyển có preview và quyền đích; không tự chia sẻ hoặc thay ACL. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| DOC-AI-01-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| DOC-AI-01-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ DOC-FR-06 → DOC-MF-06 → DOC-AC-06 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### DOC-MF-06 — Phân loại tài liệu và đề xuất vị trí trong cây thư mục

- **Tác nhân chính:** Chủ tài liệu, người quản lý thư mục và biên tập metadata có quyền; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại DOC-MF-01/02; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** DOC-FR-06, toàn bộ DOC-AI-01-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Text/layout của phiên bản file, taxonomy loại tài liệu và cây thư mục được phép quản lý.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Loại tài liệu và folder đích được người quản trị xác nhận; có unknown và phân quyền đích.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Fine-tune hierarchical classifier cho loại/folder; tách taxonomy mới và ngưỡng reject.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Loại, folder candidate IDs, confidence, source spans và unknown reason; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: DOC-MF-01/02: đề nghị di chuyển có preview và quyền đích; không tự chia sẻ hoặc thay ACL.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** File chứa nhiều loại; scan lỗi; folder đổi tên; nhầm hóa đơn–đơn mua; không có quyền thư mục đích; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận DOC-AC-06:** đáp ứng mười RQ của DOC-AI-01, ngưỡng nhóm Classification đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.

### 13.2. DOC-AI-02 — Trích metadata có schema theo loại tài liệu

- **Yêu cầu chức năng:** DOC-FR-07; main flow DOC-MF-07; nghiệm thu DOC-AC-07.
- **Phần mềm và dẫn chứng:** [SAP-DOC: SAP Document AI — Schema Configuration](https://help.sap.com/docs/document-information-extraction/document-information-extraction/using-schema-configuration).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| DOC-AI-02-RQ-01 — Dữ liệu và nhãn | **Input:** PDF/DOCX/Markdown phiên bản đã parse, page/token offsets, schema đã duyệt theo loại. **Target/ground truth:** Field/value/span do người gán; tối thiểu ba schema với trường bắt buộc, lặp và thiếu. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| DOC-AI-02-RQ-02 — Model phải tự học | Fine-tune span/layout extractor hoặc schema-conditioned decoder; normalize theo loại trường. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| DOC-AI-02-RQ-03 — Quy mô và split | Sàn: 500 tài liệu/record, 20 biến thể; 100 đối tượng test, gồm 5 biến thể chưa thấy. Group theo tài liệu gốc/hồ sơ; holdout layout/schema/nguồn chưa thấy, chia trước augment/OCR biến thể; ground truth có span và absent. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| DOC-AI-02-RQ-04 — Output và giải thích | JSON typed fields, provenance page/span, confidence và lỗi schema. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| DOC-AI-02-RQ-05 — Độ khó bắt buộc | Ngày mơ hồ; nhiều bên ký; bảng lặp; trường không tồn tại; parser làm mất công thức. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| DOC-AI-02-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Regex/template và model nền chưa fine-tune. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| DOC-AI-02-RQ-07 — Chất lượng định lượng | Nhóm metric **Extraction**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| DOC-AI-02-RQ-08 — Gắn vào nghiệp vụ | DOC-MF-02/03: lưu metadata nháp theo version, không thay file gốc hoặc suy diễn trường không có nguồn. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| DOC-AI-02-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| DOC-AI-02-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ DOC-FR-07 → DOC-MF-07 → DOC-AC-07 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### DOC-MF-07 — Trích metadata có schema theo loại tài liệu

- **Tác nhân chính:** Chủ tài liệu, người quản lý thư mục và biên tập metadata có quyền; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại DOC-MF-02/03; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** DOC-FR-07, toàn bộ DOC-AI-02-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của PDF/DOCX/Markdown phiên bản đã parse, page/token offsets, schema đã duyệt theo loại.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Field/value/span do người gán; tối thiểu ba schema với trường bắt buộc, lặp và thiếu.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Fine-tune span/layout extractor hoặc schema-conditioned decoder; normalize theo loại trường.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm JSON typed fields, provenance page/span, confidence và lỗi schema; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: DOC-MF-02/03: lưu metadata nháp theo version, không thay file gốc hoặc suy diễn trường không có nguồn.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Ngày mơ hồ; nhiều bên ký; bảng lặp; trường không tồn tại; parser làm mất công thức; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận DOC-AC-07:** đáp ứng mười RQ của DOC-AI-02, ngưỡng nhóm Extraction đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.
