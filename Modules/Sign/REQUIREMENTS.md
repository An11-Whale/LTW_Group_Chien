# Bộ yêu cầu phân hệ Ký tên (Sign)

> **BẮT BUỘC ĐỌC TRƯỚC KHI LÀM:** [Hướng dẫn kỹ thuật custom ERP.Core](../../CUSTOMIZATION_GUIDE.md). Phải khai báo thay đổi, nguồn nghiệp vụ và mã FR/MF/AC trước khi code. Thành viên commit trên fork; **chỉ Leader được ghi/tích hợp vào repo gốc**.

> **Bắt buộc bổ sung:** [Chuẩn AI tự build model](../../AI_REQUIREMENTS_STANDARD.md), [nguồn phần mềm](../../REFERENCE_SOURCES.md) và [hiện trạng triển khai](../../IMPLEMENTATION_AUDIT.md). CRUD hoặc hai nút gọi model tải sẵn không đạt nghiệm thu.

> **Đọc code mẫu trước khi sửa:** [Hướng dẫn thực hành 24 module](../../STUDENT_EXAMPLES.md) và [chú thích riêng của phân hệ](Examples/README.md).

- Phiên bản tài liệu: 2.0, rà soát ngày 15/12/2026 (bản đầu 14/12/2026).
- Trạng thái: Dự thảo yêu cầu nghiệp vụ; dùng để thống nhất phạm vi và thiết kế, không xác nhận tính năng đã triển khai.
- Mã yêu cầu: SIG; nơi lưu: Modules/Sign/REQUIREMENTS.md.

## 1. Mục tiêu và phạm vi

Điều phối hồ sơ ký, thứ tự người ký, xác minh và lưu bộ chứng cứ; phân biệt quy trình ký điện tử với dịch vụ chữ ký số được tích hợp riêng.

Năm luồng ở mục 6 và hai luồng AI ở mục 13 là phạm vi chức năng bắt buộc; mục 12 làm rõ hợp đồng dữ liệu và độ khó của từng luồng gốc. Dữ liệu nghiệp vụ thuộc doanh nghiệp/đơn vị được cấp quyền; mã định danh phải truy vết được về hồ sơ nguồn.

## 2. Căn cứ và truy vết nguồn

- Đặc tả ERP.Core, mục 4: xác định phân hệ và phạm vi nghiệp vụ; mục 5–7: module, phân quyền, dữ liệu và triển khai.
- Phiếu Phieu_SP27SE047.docx, mục 3.2(c), 3.2(d), 3.2(f): tham khảo cách tách tác nhân, yêu cầu chức năng, phi chức năng, tính nhất quán và đầu ra.
- Phiếu đăng ký mô tả Cronks; không coi nghiệp vụ game/IoT hoặc stack trong phiếu là yêu cầu ERP. Phạm vi ERP được đối chiếu thêm phần mềm chính thức tại mục 11/13. Quy tắc doanh nghiệp chưa có căn cứ phải chốt ở G0, không được tự hiện thực như nghiệp vụ mặc định.
- Xem [nguồn, quy ước và mục lục chung](../../REQUIREMENTS.md).

## 3. Tác nhân và phân quyền

| Tác nhân | Quyền và phạm vi |
| --- | --- |
| Người khởi tạo | Chuẩn bị hồ sơ và mời người ký theo quyền. |
| Người ký/Người duyệt | Kiểm tra và quyết định trên đúng phiên bản. |
| Quản lý hồ sơ | Theo dõi, thu hồi và lưu chứng cứ theo chính sách. |

Mọi thao tác được kiểm tra quyền tại máy chủ, kể cả mở trực tiếp đường dẫn, tải file, xuất báo cáo và tác vụ nền. Tắt phân hệ phải chặn truy cập mới; tác vụ đang xử lý phải có trạng thái truy vết.

## 4. Dữ liệu và vòng đời nghiệp vụ

| Hồ sơ/dữ liệu | Thông tin tối thiểu | Trạng thái hoặc vòng đời |
| --- | --- | --- |
| Hồ sơ ký | Tài liệu/phiên bản, checksum, mục đích, người khởi tạo | Nháp → Chờ ký → Đang ký → Hoàn tất; Từ chối/Hết hạn/Thu hồi |
| Lượt ký | Người ký, vai trò, thứ tự, vị trí, xác minh | Chưa đến lượt → Sẵn sàng → Đã ký/Từ chối |
| Bộ chứng cứ | Phiên bản, quyết định, thời điểm, kết quả xác minh, file kết quả | Ghi nối tiếp và giữ bất biến theo chính sách |

Các nhánh hủy, từ chối hoặc điều chỉnh phải giữ lý do và liên kết bản gốc. Chuyển trạng thái đã xác nhận cần kiểm tra phiên bản hồ sơ để tránh ghi đè thay đổi đồng thời.

## 5. Yêu cầu chức năng và quy tắc

| Mã | Yêu cầu | Luồng truy vết |
| --- | --- | --- |
| SIG-FR-01 | Hệ thống phải hỗ trợ chuẩn bị hồ sơ và tuyến ký. Hồ sơ ghi rõ nội dung và trách nhiệm ký. | SIG-MF-01 |
| SIG-FR-02 | Hệ thống phải hỗ trợ phát hành lời mời và xác minh người ký. Người ký được xác minh trong phạm vi hồ sơ. | SIG-MF-02 |
| SIG-FR-03 | Hệ thống phải hỗ trợ xem và thực hiện quyết định ký. Quyết định gắn đúng người và bản tài liệu. | SIG-MF-03 |
| SIG-FR-04 | Hệ thống phải hỗ trợ hoàn thành tuyến và lưu bộ chứng cứ. Hồ sơ hoàn tất truy được toàn bộ quyết định ký. | SIG-MF-04 |
| SIG-FR-05 | Hệ thống phải hỗ trợ từ chối, hết hạn hoặc thu hồi hồ sơ ký. Hồ sơ kết thúc có lý do, không làm mất các quyết định đã xảy ra. | SIG-MF-05 |
| SIG-FR-06 | Hệ thống phải hỗ trợ trích điều khoản và thông tin quan trọng trước ký bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | SIG-MF-06 |
| SIG-FR-07 | Hệ thống phải hỗ trợ đánh dấu sai khác điều khoản so với playbook đã duyệt bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | SIG-MF-07 |

1. Không đổi file gốc của hồ sơ đang ký; thay nội dung phải tạo hồ sơ/phiên bản mới.
2. Chỉ người đúng lượt và đủ xác minh mới được quyết định ký.
3. Giao diện phải nêu loại ký và mức xác minh; không tự tuyên bố mọi cách ký có giá trị như nhau.

## 6. Main flows

### SIG-MF-01 — Chuẩn bị hồ sơ và tuyến ký

- **Tác nhân chính:** Người khởi tạo.
- **Kích hoạt:** Có tài liệu cần ký.
- **Tiền điều kiện:** Có quyền dùng đúng phiên bản tài liệu.
- **Yêu cầu liên quan:** SIG-FR-01.

**Luồng chính**

1. Chọn tài liệu và chụp checksum.
2. Xác định người ký, vai trò và thứ tự.
3. Đánh dấu vị trí hoặc phần cần xác nhận.
4. Chọn phương thức xác minh và hạn ký.
5. Kiểm tra rồi lưu hồ sơ nháp.

**Hậu điều kiện:** Hồ sơ ghi rõ nội dung và trách nhiệm ký.

**Nhánh thay thế và ngoại lệ**

- Người ký không hợp lệ: yêu cầu sửa.
- File đang thay đổi: chọn phiên bản ổn định trước.

**Tiêu chí chấp nhận SIG-AC-01:** Tuyến ký luôn gắn với một phiên bản/checksum xác định.

### SIG-MF-02 — Phát hành lời mời và xác minh người ký

- **Tác nhân chính:** Người khởi tạo, Người ký.
- **Kích hoạt:** Người khởi tạo phát hành.
- **Tiền điều kiện:** Hồ sơ hoàn chỉnh và phương thức xác minh đã cấu hình.
- **Yêu cầu liên quan:** SIG-FR-02.

**Luồng chính**

1. Kiểm tra quyền phát hành và dữ liệu bắt buộc.
2. Chuyển hồ sơ sang chờ ký.
3. Tạo lời mời hoặc liên kết có thời hạn.
4. Người ký xác minh bằng phương thức đã chốt.
5. Cấp quyền xem và thao tác đúng lượt.

**Hậu điều kiện:** Người ký được xác minh trong phạm vi hồ sơ.

**Nhánh thay thế và ngoại lệ**

- Lời mời hết hạn: yêu cầu cấp lại theo quyền.
- Xác minh thất bại: giới hạn thử và không cấp quyền.

**Tiêu chí chấp nhận SIG-AC-02:** Biết URL hồ sơ không đủ để thực hiện ký trái danh tính.

### SIG-MF-03 — Xem và thực hiện quyết định ký

- **Tác nhân chính:** Người ký.
- **Kích hoạt:** Người ký mở yêu cầu.
- **Tiền điều kiện:** Đúng lượt và đã đủ xác minh.
- **Yêu cầu liên quan:** SIG-FR-03.

**Luồng chính**

1. Đọc tài liệu và loại ký được yêu cầu.
2. Kiểm tra thông tin người ký và vị trí.
3. Xác nhận đồng ý hoặc chọn từ chối.
4. Thực hiện giao dịch ký theo phương thức đã chốt.
5. Lưu kết quả và chứng cứ của lượt.

**Hậu điều kiện:** Quyết định gắn đúng người và bản tài liệu.

**Nhánh thay thế và ngoại lệ**

- Checksum thay đổi: chặn ký.
- Chưa rõ kết quả từ nhà cung cấp: giữ chờ xác minh, không ký lại mù.

**Tiêu chí chấp nhận SIG-AC-03:** Gửi lại cùng quyết định không tạo hai lượt ký cho một người và phiên bản.

### SIG-MF-04 — Hoàn thành tuyến và lưu bộ chứng cứ

- **Tác nhân chính:** Hệ thống, Quản lý hồ sơ.
- **Kích hoạt:** Một lượt ký hoàn tất.
- **Tiền điều kiện:** Có lượt ký đã xác nhận.
- **Yêu cầu liên quan:** SIG-FR-04.

**Luồng chính**

1. Xác minh kết quả lượt vừa nhận.
2. Kiểm tra các lượt còn bắt buộc.
3. Mở lượt tiếp theo hoặc chờ các nhánh song song.
4. Khi đủ điều kiện, tạo file kết quả và bộ chứng cứ.
5. Lưu tại Documents và trả trạng thái cho hồ sơ nguồn.

**Hậu điều kiện:** Hồ sơ hoàn tất truy được toàn bộ quyết định ký.

**Nhánh thay thế và ngoại lệ**

- Thiếu lượt bắt buộc: không đánh dấu hoàn tất.
- Callback lặp: không nhân đôi chứng cứ hoặc gửi lại lượt kế.

**Tiêu chí chấp nhận SIG-AC-04:** Chỉ hồ sơ đủ các lượt bắt buộc mới được coi hoàn tất.

### SIG-MF-05 — Từ chối, hết hạn hoặc thu hồi hồ sơ ký

- **Tác nhân chính:** Người ký, Quản lý hồ sơ.
- **Kích hoạt:** Có từ chối, hết hạn hay cần sửa nội dung.
- **Tiền điều kiện:** Hồ sơ chưa hoàn tất hoặc được phép thu hồi theo chính sách.
- **Yêu cầu liên quan:** SIG-FR-05.

**Luồng chính**

1. Ghi lý do và người yêu cầu xử lý.
2. Kiểm tra trạng thái các lượt đã ký.
3. Duyệt việc thu hồi nếu cần.
4. Ngăn các lượt chưa hoàn thành tiếp tục ký.
5. Lưu chứng cứ và tạo hồ sơ thay thế khi cần.

**Hậu điều kiện:** Hồ sơ kết thúc có lý do, không làm mất các quyết định đã xảy ra.

**Nhánh thay thế và ngoại lệ**

- Hồ sơ đã hoàn tất: không sửa bằng cách thu hồi lịch sử.
- Lượt ký đến muộn: không áp vào hồ sơ thay thế.

**Tiêu chí chấp nhận SIG-AC-05:** Liên kết cũ không cho ký thêm sau khi hồ sơ bị thu hồi.

## 7. Tích hợp liên phân hệ

| Phân hệ liên quan | Hợp đồng nghiệp vụ và trách nhiệm dữ liệu |
| --- | --- |
| Documents | Khóa tham chiếu bản cần ký và lưu file kết quả mới. |
| Employees / Sales / Purchase | Nhận hồ sơ cần ký và trả kết quả theo mã nguồn. |
| Nhà cung cấp ký được chọn | Xác minh giao dịch/chứng thư theo hợp đồng tích hợp khi áp dụng. |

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

- Kiểm thử thay file, lời mời hết hạn, callback lặp và ký sai lượt.
- Xác minh truy được checksum bản gốc và file hoàn tất từ cùng bộ hồ sơ.

## 9. Giả định, giới hạn và điểm cần chốt

- Phương thức ký, xác minh, thời hạn và chính sách lưu chứng cứ cần được chốt.
- Hiệu lực pháp lý và tích hợp chứng thư phải được đơn vị có trách nhiệm và nhà cung cấp xác nhận.
- Ảnh chữ ký đơn thuần không được mô tả mặc nhiên là chữ ký số có chứng thư.
- Các ngưỡng, biểu mẫu, chính sách và phân quyền chi tiết cần chủ nghiệp vụ phê duyệt trước khi triển khai hoặc nghiệm thu.
- Các yêu cầu cần đối chiếu quy định chuyên ngành hoặc nhà cung cấp phải được xác nhận riêng; tài liệu này không xác nhận tuân thủ pháp lý hay chứng nhận tích hợp.

## 10. Điều kiện hoàn thành bộ yêu cầu

- Chủ nghiệp vụ duyệt 7 main flow (5 nghiệp vụ và 2 AI), các nhánh lỗi và các mã SIG-AC tương ứng.
- Thiết kế màn hình, API và dữ liệu phải truy vết về mã FR/MF; các trường hợp chưa hỗ trợ được ghi nhận rõ.
- Nghiệm thu phải có dữ liệu mẫu, kết quả mong đợi, bằng chứng phân quyền, chống trùng và xử lý lỗi; mô tả yêu cầu không thay thế bằng chứng kiểm thử.

<!-- ERP_AI_AUDIT_V2 -->

## 11. Phần mềm tham khảo, phạm vi và hiện trạng

**Phạm vi phải triển khai:** 5 luồng nghiệp vụ gốc với hợp đồng RQ-CORE ở mục 12 và đúng 2 chức năng AI tự build model ở mục 13; phải chạy end-to-end trên dữ liệu/nguồn có quyền, không chỉ CRUD. Các policy chưa chốt không được tự đặt để lấp chỗ trống.

**Hiện trạng 15/12/2026:** đã có [tính năng mẫu có chú thích](Examples/README.md), [workflow](Examples/Workflow.php), bản nháp có revision/ACL/audit và kiểm tra qua queue tại `/modules/sign/examples`. Đây là vùng đào tạo `training_*`, chưa phải triển khai đủ 5 luồng nghiệp vụ thật hoặc hai model tự huấn luyện. Tài liệu yêu cầu không phải biên bản nghiệm thu.

| Yêu cầu / luồng nền | Phần mềm và dẫn chứng cụ thể | Cách sử dụng và giới hạn |
| --- | --- | --- |
| SIG-FR-01 / SIG-MF-01 | [Odoo 18: Sign](https://www.odoo.com/documentation/18.0/applications/productivity/sign.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-01 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| SIG-FR-02 / SIG-MF-02 | [Odoo 18: Sign](https://www.odoo.com/documentation/18.0/applications/productivity/sign.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-02 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| SIG-FR-03 / SIG-MF-03 | [Odoo 18: Sign](https://www.odoo.com/documentation/18.0/applications/productivity/sign.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-03 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| SIG-FR-04 / SIG-MF-04 | [Odoo 18: Sign](https://www.odoo.com/documentation/18.0/applications/productivity/sign.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-04 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| SIG-FR-05 / SIG-MF-05 | [Odoo 18: Sign](https://www.odoo.com/documentation/18.0/applications/productivity/sign.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-05 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |

**Các điểm phải có xác nhận G0:** Mức xác minh người ký, thứ tự, expiry/revoke race, playbook và yêu cầu pháp lý/nhà cung cấp chữ ký số. Không suy tính năng e-sign có chứng nhận pháp lý ở mọi quốc gia.

Nguồn/cảnh báo vòng đời được quản lý tại [REFERENCE_SOURCES.md](../../REFERENCE_SOURCES.md). Các nguồn chỉ là mục lục không được dùng làm bằng chứng cho approval, công thức hoặc chính sách chi tiết. Với phần chuyển thể từ phần mềm khác, chỉ kế thừa hành vi đã nêu, không tuyên bố target giống toàn bộ sản phẩm.

## 12. RQ nghiệp vụ làm rõ độ sâu triển khai

Mỗi dòng là hợp đồng bổ sung bắt buộc cho MF tương ứng. Dữ liệu/khóa/version phải có trong thiết kế; mẫu số dưới đây là dữ liệu kiểm tra, không phải định mức doanh nghiệp. Áp dụng transaction, idempotency, ACL và audit theo hướng dẫn custom.

| Mã RQ / main flow | Input và đối tượng cần thiết kế | Ràng buộc và logic phải hiện thực | Tình huống nghiệm thu bổ sung |
| --- | --- | --- | --- |
| SIG-RQ-CORE-01 / SIG-MF-01 | File hash/version, signer roles/order, fields và expiry. | Khóa đúng bản gửi ký; sửa nội dung cần quy trình phát hành lại đã chốt. | Đổi file sau khi mời ký làm yêu cầu cũ không còn áp dụng cho bản mới; model không tự thêm signer. |
| SIG-RQ-CORE-02 / SIG-MF-02 | Invitation token, recipient identity reference và authentication policy. | Token có hạn và không ghi secret vào log; mức xác minh theo nhà cung cấp/chủ nghiệp vụ. | Token hết hạn hoặc đã dùng không ký lại; gửi lại lời mời không tạo người ký trùng. |
| SIG-RQ-CORE-03 / SIG-MF-03 | Document version, signer decision, required fields và time. | Không ký khi thiếu trường bắt buộc; AI review là gợi ý không có quyền ký. | Hai request ký cùng token chỉ ghi một quyết định, chữ ký không áp sang version khác. |
| SIG-RQ-CORE-04 / SIG-MF-04 | Signer decisions, final document hash và audit evidence. | Chỉ complete khi đủ tuyến và chứng cứ; không tự tuyên bố đạt chứng thư/chữ ký số pháp lý. | Một signer từ chối thì hồ sơ không complete; tải bộ chứng cứ theo quyền và hash kiểm tra được. |
| SIG-RQ-CORE-05 / SIG-MF-05 | Reject/expire/revoke event, actor và reason. | Trạng thái terminal và race ký–thu hồi phải xử lý nguyên tử theo policy. | Thu hồi và ký đồng thời có kết quả cuối duy nhất, không cùng tồn tại signed và revoked không giải thích. |

Không đạt nếu chỉ có tạo/sửa/xóa bảng: phải trình diễn từng điều kiện trên, cập nhật trạng thái và tích hợp với hồ sơ nguồn thực; chỗ tích hợp chưa có phải ghi pending và không tự đánh dấu thành công bằng mock. Mock chỉ dùng ở kiểm thử hợp đồng, không dùng để tuyên bố end-to-end hoàn tất.

## 13. Hai chức năng AI bắt buộc do sinh viên tự build model

Áp dụng toàn bộ [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md): tự huấn luyện/fine-tune tham số, có checkpoint, hai baseline, hai ablation, data split chống leakage, metric/slices/CI, 30 ca tích hợp cho mỗi chức năng và vận hành nội bộ. Các ngưỡng là yêu cầu đề bài chưa có kết quả đo; chỉ được điều chỉnh qua G0 trước train.

### 13.1. SIG-AI-01 — Trích điều khoản và thông tin quan trọng trước ký

- **Yêu cầu chức năng:** SIG-FR-06; main flow SIG-MF-06; nghiệm thu SIG-AC-06.
- **Phần mềm và dẫn chứng:** [DOCUSIGN-EXTRACT: Docusign eSignature/IAM, guide cập nhật 07/07/2026 — Use Docusign AI-Assisted Signing Features](https://support.docusign.com/s/document-item?bundleId=yca1573855023892&language=en_US&topicId=dvd1751051359819.html).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| SIG-AI-01-RQ-01 — Dữ liệu và nhãn | **Input:** Hợp đồng PDF/DOCX đúng version, schema bên ký/ngày/giá trị/nghĩa vụ đã duyệt, text và page spans. **Target/ground truth:** Span/field do người đọc hợp đồng gán; trường thiếu phải có nhãn absent. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| SIG-AI-01-RQ-02 — Model phải tự học | Fine-tune clause/span extractor và entity linker, tách party role với tên thực thể. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| SIG-AI-01-RQ-03 — Quy mô và split | Sàn: 500 tài liệu/record, 20 biến thể; 100 đối tượng test, gồm 5 biến thể chưa thấy. Group theo tài liệu gốc/hồ sơ; holdout layout/schema/nguồn chưa thấy, chia trước augment/OCR biến thể; ground truth có span và absent. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| SIG-AI-01-RQ-04 — Output và giải thích | Trường và điều khoản kèm page/span/confidence; cảnh báo thiếu hoặc mâu thuẫn. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| SIG-AI-01-RQ-05 — Độ khó bắt buộc | Nhiều bên; phụ lục sửa điều khoản; số tiền chữ khác số; ngày ký khác ngày hiệu lực; scan kém. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| SIG-AI-01-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Keyword/regex extraction và model nền chưa fine-tune. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| SIG-AI-01-RQ-07 — Chất lượng định lượng | Nhóm metric **Extraction**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| SIG-AI-01-RQ-08 — Gắn vào nghiệp vụ | SIG-MF-01/03: màn hình kiểm tra trước ký, không kết luận chữ ký thật hoặc hợp đồng có hiệu lực. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| SIG-AI-01-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| SIG-AI-01-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ SIG-FR-06 → SIG-MF-06 → SIG-AC-06 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### SIG-MF-06 — Trích điều khoản và thông tin quan trọng trước ký

- **Tác nhân chính:** Người chuẩn bị hợp đồng, người review được ủy quyền và người ký có quyền xem; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại SIG-MF-01/03; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** SIG-FR-06, toàn bộ SIG-AI-01-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Hợp đồng PDF/DOCX đúng version, schema bên ký/ngày/giá trị/nghĩa vụ đã duyệt, text và page spans.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Span/field do người đọc hợp đồng gán; trường thiếu phải có nhãn absent.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Fine-tune clause/span extractor và entity linker, tách party role với tên thực thể.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Trường và điều khoản kèm page/span/confidence; cảnh báo thiếu hoặc mâu thuẫn; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: SIG-MF-01/03: màn hình kiểm tra trước ký, không kết luận chữ ký thật hoặc hợp đồng có hiệu lực.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Nhiều bên; phụ lục sửa điều khoản; số tiền chữ khác số; ngày ký khác ngày hiệu lực; scan kém; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận SIG-AC-06:** đáp ứng mười RQ của SIG-AI-01, ngưỡng nhóm Extraction đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.

### 13.2. SIG-AI-02 — Đánh dấu sai khác điều khoản so với playbook đã duyệt

- **Yêu cầu chức năng:** SIG-FR-07; main flow SIG-MF-07; nghiệm thu SIG-AC-07.
- **Phần mềm và dẫn chứng:** [DOCUSIGN-REVIEW: Docusign IAM — AI-Assisted Review](https://www.docusign.com/products/ai-assisted-review).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| SIG-AI-02-RQ-01 — Dữ liệu và nhãn | **Input:** Clause và playbook có phiên bản, loại hợp đồng, điều kiện kiểm tra do người có thẩm quyền xác nhận. **Target/ground truth:** Compliant / deviation / missing / insufficient-context trên mỗi điều kiện; có rationale/source do người gán. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| SIG-AI-02-RQ-02 — Model phải tự học | Fine-tune clause–policy pair classifier/NLI, calibration và reject khi playbook không áp dụng. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| SIG-AI-02-RQ-03 — Quy mô và split | Sàn: 2.000 đối tượng độc lập; phân bố lớp và positive/test tối thiểu theo DATA-04. Group theo đối tượng nguồn; task có kết quả tương lai phải split theo thời gian và đủ horizon, loại/censor mẫu chưa đủ quan sát; report rare/unknown/cold-start slices. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| SIG-AI-02-RQ-04 — Output và giải thích | Danh sách điều kiện, predicted label, source clause và playbook span, confidence. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| SIG-AI-02-RQ-05 — Độ khó bắt buộc | Phủ định kép; ngoại lệ trong phụ lục; điều khoản tương đương từ khác; playbook hết hiệu lực; thiếu ngữ cảnh. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| SIG-AI-02-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Rule keyword và frozen NLI/model nền. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| SIG-AI-02-RQ-07 — Chất lượng định lượng | Nhóm metric **Classification**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| SIG-AI-02-RQ-08 — Gắn vào nghiệp vụ | SIG-MF-01/03: người phụ trách xem xét trước gửi/ký; không tự từ chối hợp đồng hoặc đưa tư vấn pháp lý. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| SIG-AI-02-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| SIG-AI-02-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ SIG-FR-07 → SIG-MF-07 → SIG-AC-07 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### SIG-MF-07 — Đánh dấu sai khác điều khoản so với playbook đã duyệt

- **Tác nhân chính:** Người chuẩn bị hợp đồng, người review được ủy quyền và người ký có quyền xem; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại SIG-MF-01/03; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** SIG-FR-07, toàn bộ SIG-AI-02-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Clause và playbook có phiên bản, loại hợp đồng, điều kiện kiểm tra do người có thẩm quyền xác nhận.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Compliant / deviation / missing / insufficient-context trên mỗi điều kiện; có rationale/source do người gán.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Fine-tune clause–policy pair classifier/NLI, calibration và reject khi playbook không áp dụng.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Danh sách điều kiện, predicted label, source clause và playbook span, confidence; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: SIG-MF-01/03: người phụ trách xem xét trước gửi/ký; không tự từ chối hợp đồng hoặc đưa tư vấn pháp lý.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Phủ định kép; ngoại lệ trong phụ lục; điều khoản tương đương từ khác; playbook hết hiệu lực; thiếu ngữ cảnh; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận SIG-AC-07:** đáp ứng mười RQ của SIG-AI-02, ngưỡng nhóm Classification đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.
