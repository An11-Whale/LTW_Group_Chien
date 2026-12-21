# Bộ yêu cầu phân hệ Trang web (Website)

> **BẮT BUỘC ĐỌC TRƯỚC KHI LÀM:** [Hướng dẫn kỹ thuật custom ERP.Core](../../CUSTOMIZATION_GUIDE.md). Phải khai báo thay đổi, nguồn nghiệp vụ và mã FR/MF/AC trước khi code. Thành viên commit trên fork; **chỉ Leader được ghi/tích hợp vào repo gốc**.

> **Bắt buộc bổ sung:** [Chuẩn AI tự build model](../../AI_REQUIREMENTS_STANDARD.md), [nguồn phần mềm](../../REFERENCE_SOURCES.md) và [hiện trạng triển khai](../../IMPLEMENTATION_AUDIT.md). CRUD hoặc hai nút gọi model tải sẵn không đạt nghiệm thu.

> **Đọc code mẫu trước khi sửa:** [Hướng dẫn thực hành 24 module](../../STUDENT_EXAMPLES.md) và [chú thích riêng của phân hệ](Examples/README.md).

- Phiên bản tài liệu: 2.0, rà soát ngày 15/12/2026 (bản đầu 14/12/2026).
- Trạng thái: Dự thảo yêu cầu nghiệp vụ; dùng để thống nhất phạm vi và thiết kế, không xác nhận tính năng đã triển khai.
- Mã yêu cầu: WEB; nơi lưu: Modules/Website/REQUIREMENTS.md.

## 1. Mục tiêu và phạm vi

Quản trị nội dung, trang và điều hướng website doanh nghiệp; công bố có kiểm soát và truy vết phiên bản.

Năm luồng ở mục 6 và hai luồng AI ở mục 13 là phạm vi chức năng bắt buộc; mục 12 làm rõ hợp đồng dữ liệu và độ khó của từng luồng gốc. Dữ liệu nghiệp vụ thuộc doanh nghiệp/đơn vị được cấp quyền; mã định danh phải truy vết được về hồ sơ nguồn.

## 2. Căn cứ và truy vết nguồn

- Đặc tả ERP.Core, mục 4: xác định phân hệ và phạm vi nghiệp vụ; mục 5–7: module, phân quyền, dữ liệu và triển khai.
- Phiếu Phieu_SP27SE047.docx, mục 3.2(c), 3.2(d), 3.2(f): tham khảo cách tách tác nhân, yêu cầu chức năng, phi chức năng, tính nhất quán và đầu ra.
- Phiếu đăng ký mô tả Cronks; không coi nghiệp vụ game/IoT hoặc stack trong phiếu là yêu cầu ERP. Phạm vi ERP được đối chiếu thêm phần mềm chính thức tại mục 11/13. Quy tắc doanh nghiệp chưa có căn cứ phải chốt ở G0, không được tự hiện thực như nghiệp vụ mặc định.
- Xem [nguồn, quy ước và mục lục chung](../../REQUIREMENTS.md).

## 3. Tác nhân và phân quyền

| Tác nhân | Quyền và phạm vi |
| --- | --- |
| Biên tập viên | Soạn nội dung được phân công. |
| Người duyệt nội dung | Duyệt và lên lịch công bố. |
| Quản trị website/Khách truy cập | Quản trị cấu hình hoặc đọc trang công khai theo vai trò. |

Mọi thao tác được kiểm tra quyền tại máy chủ, kể cả mở trực tiếp đường dẫn, tải file, xuất báo cáo và tác vụ nền. Tắt phân hệ phải chặn truy cập mới; tác vụ đang xử lý phải có trạng thái truy vết.

## 4. Dữ liệu và vòng đời nghiệp vụ

| Hồ sơ/dữ liệu | Thông tin tối thiểu | Trạng thái hoặc vòng đời |
| --- | --- | --- |
| Trang nội dung | Tiêu đề, đường dẫn, nội dung, phiên bản, tác giả | Nháp → Chờ duyệt → Công bố → Gỡ công bố/Lưu trữ |
| Điều hướng | Nhóm menu, thứ tự, đường dẫn, phạm vi hiển thị | Nháp → Có hiệu lực |
| Lịch công bố/Biểu mẫu | Thời điểm, trang đích, trường nhập, thông báo | Chờ → Áp dụng hoặc Lỗi |

Các nhánh hủy, từ chối hoặc điều chỉnh phải giữ lý do và liên kết bản gốc. Chuyển trạng thái đã xác nhận cần kiểm tra phiên bản hồ sơ để tránh ghi đè thay đổi đồng thời.

## 5. Yêu cầu chức năng và quy tắc

| Mã | Yêu cầu | Luồng truy vết |
| --- | --- | --- |
| WEB-FR-01 | Hệ thống phải hỗ trợ soạn trang và xem trước. Có bản nháp và lịch sử biên tập. | WEB-MF-01 |
| WEB-FR-02 | Hệ thống phải hỗ trợ duyệt và lên lịch công bố. Phiên bản được duyệt có quyết định công bố. | WEB-MF-02 |
| WEB-FR-03 | Hệ thống phải hỗ trợ quản lý điều hướng và khả năng tìm thấy. Menu chỉ dẫn tới nội dung được phép hiển thị. | WEB-MF-03 |
| WEB-FR-04 | Hệ thống phải hỗ trợ tiếp nhận biểu mẫu liên hệ. Liên hệ hợp lệ được truy vết tới biểu mẫu. | WEB-MF-04 |
| WEB-FR-05 | Hệ thống phải hỗ trợ gỡ công bố và phục hồi phiên bản. Nội dung sai được thu hồi, lịch sử vẫn còn. | WEB-MF-05 |
| WEB-FR-06 | Hệ thống phải hỗ trợ tìm nội dung website theo ý nghĩa và trạng thái công bố bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | WEB-MF-06 |
| WEB-FR-07 | Hệ thống phải hỗ trợ soạn nội dung trang theo brief và nguồn được duyệt bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | WEB-MF-07 |

1. Trang nháp không được lộ qua URL, tìm kiếm hoặc preview công khai không được phép.
2. Nội dung và tệp nhúng phải được xử lý an toàn; không cho chèn mã thực thi tùy ý.
3. Đường dẫn phải duy nhất trong phạm vi site/ngôn ngữ đã chốt.

## 6. Main flows

### WEB-MF-01 — Soạn trang và xem trước

- **Tác nhân chính:** Biên tập viên.
- **Kích hoạt:** Cần trang mới hoặc cập nhật.
- **Tiền điều kiện:** Có quyền với site hoặc nhóm nội dung.
- **Yêu cầu liên quan:** WEB-FR-01.

**Luồng chính**

1. Chọn mẫu và nhập tiêu đề/đường dẫn.
2. Soạn các phần nội dung.
3. Chọn tệp và kiểm tra quyền công bố.
4. Xem trước với trạng thái nháp.
5. Lưu phiên bản để trình duyệt.

**Hậu điều kiện:** Có bản nháp và lịch sử biên tập.

**Nhánh thay thế và ngoại lệ**

- Đường dẫn trùng: yêu cầu đổi.
- Nội dung/tệp không an toàn: từ chối phần vi phạm.

**Tiêu chí chấp nhận WEB-AC-01:** Người không có quyền không mở được preview trang nháp.

### WEB-MF-02 — Duyệt và lên lịch công bố

- **Tác nhân chính:** Người duyệt.
- **Kích hoạt:** Biên tập viên trình duyệt.
- **Tiền điều kiện:** Bản nháp đầy đủ và có người chịu trách nhiệm.
- **Yêu cầu liên quan:** WEB-FR-02.

**Luồng chính**

1. Mở phiên bản cùng thay đổi.
2. Kiểm tra nội dung và liên kết.
3. Duyệt hoặc trả nhận xét.
4. Chọn công bố ngay hoặc thời điểm hiệu lực.
5. Ghi kết quả và đưa vào lịch áp dụng.

**Hậu điều kiện:** Phiên bản được duyệt có quyết định công bố.

**Nhánh thay thế và ngoại lệ**

- Người soạn sửa sau duyệt: cần duyệt phiên bản mới.
- Lịch không hợp lệ: không đặt công bố.

**Tiêu chí chấp nhận WEB-AC-02:** Chỉ đúng phiên bản được duyệt xuất hiện khi đến thời điểm.

### WEB-MF-03 — Quản lý điều hướng và khả năng tìm thấy

- **Tác nhân chính:** Quản trị website.
- **Kích hoạt:** Cần cập nhật menu hoặc thông tin tìm kiếm.
- **Tiền điều kiện:** Có trang đích hợp lệ.
- **Yêu cầu liên quan:** WEB-FR-03.

**Luồng chính**

1. Chọn nhóm menu và phạm vi hiển thị.
2. Thêm trang, thứ tự và nhãn.
3. Kiểm tra đường dẫn và trang nháp.
4. Cấu hình mô tả/tiêu đề tìm kiếm theo quyền.
5. Công bố cấu hình và kiểm tra điều hướng.

**Hậu điều kiện:** Menu chỉ dẫn tới nội dung được phép hiển thị.

**Nhánh thay thế và ngoại lệ**

- Trang đích bị gỡ: xử lý liên kết hỏng.
- Menu vòng lặp hoặc quá mức lồng: yêu cầu sửa.

**Tiêu chí chấp nhận WEB-AC-03:** Điều hướng không làm lộ nội dung riêng tư hoặc trang nháp.

### WEB-MF-04 — Tiếp nhận biểu mẫu liên hệ

- **Tác nhân chính:** Khách truy cập, Nhân viên phụ trách.
- **Kích hoạt:** Khách gửi liên hệ.
- **Tiền điều kiện:** Biểu mẫu công khai đã được duyệt.
- **Yêu cầu liên quan:** WEB-FR-04.

**Luồng chính**

1. Khách nhập thông tin theo trường cho phép.
2. Kiểm tra dữ liệu và giới hạn gửi.
3. Ghi nhận mục đích sử dụng thông tin nếu cần.
4. Tạo yêu cầu hoặc lead với mã nguồn.
5. Phản hồi tiếp nhận và chuyển người xử lý.

**Hậu điều kiện:** Liên hệ hợp lệ được truy vết tới biểu mẫu.

**Nhánh thay thế và ngoại lệ**

- Dữ liệu lỗi: giữ thông báo từng trường.
- Gửi lại cùng yêu cầu: không tạo lead trùng.

**Tiêu chí chấp nhận WEB-AC-04:** Biểu mẫu không cho khách đặt vai trò hoặc trường quản trị qua dữ liệu ẩn.

### WEB-MF-05 — Gỡ công bố và phục hồi phiên bản

- **Tác nhân chính:** Người duyệt/Quản trị.
- **Kích hoạt:** Phát hiện nội dung sai hoặc cần thu hồi.
- **Tiền điều kiện:** Có trang đang công bố và lịch sử.
- **Yêu cầu liên quan:** WEB-FR-05.

**Luồng chính**

1. Chọn trang và phiên bản cần xử lý.
2. Xem ảnh hưởng tới menu và liên kết.
3. Xác nhận gỡ hoặc chọn bản phục hồi.
4. Thực hiện thay đổi và làm mới dữ liệu hiển thị.
5. Lưu lý do, người duyệt và kiểm tra trang công khai.

**Hậu điều kiện:** Nội dung sai được thu hồi, lịch sử vẫn còn.

**Nhánh thay thế và ngoại lệ**

- Khôi phục bản thiếu tệp: yêu cầu bổ sung.
- Đang có lịch công bố khác: xử lý xung đột trước.

**Tiêu chí chấp nhận WEB-AC-05:** Bản đã gỡ không tiếp tục lộ từ bộ nhớ đệm công khai sau xử lý.

## 7. Tích hợp liên phân hệ

| Phân hệ liên quan | Hợp đồng nghiệp vụ và trách nhiệm dữ liệu |
| --- | --- |
| Documents | Dùng tệp được phép công bố, không tự hạ quyền file riêng tư. |
| Ecommerce | Liên kết catalogue và trang mua hàng. |
| CRM | Chuyển biểu mẫu liên hệ hợp lệ thành lead có nguồn. |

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

- Kiểm tra nội dung HTML độc hại, liên kết file riêng tư và cache sau gỡ.
- Kiểm tra công bố theo lịch đúng múi giờ đã cấu hình.

## 9. Giả định, giới hạn và điểm cần chốt

- Cần chốt số site, ngôn ngữ và quy trình duyệt.
- Trình dựng web thực thi mã người dùng và mạng phân phối nội dung ngoài cần phạm vi riêng.
- Các ngưỡng, biểu mẫu, chính sách và phân quyền chi tiết cần chủ nghiệp vụ phê duyệt trước khi triển khai hoặc nghiệm thu.
- Các yêu cầu cần đối chiếu quy định chuyên ngành hoặc nhà cung cấp phải được xác nhận riêng; tài liệu này không xác nhận tuân thủ pháp lý hay chứng nhận tích hợp.

## 10. Điều kiện hoàn thành bộ yêu cầu

- Chủ nghiệp vụ duyệt 7 main flow (5 nghiệp vụ và 2 AI), các nhánh lỗi và các mã WEB-AC tương ứng.
- Thiết kế màn hình, API và dữ liệu phải truy vết về mã FR/MF; các trường hợp chưa hỗ trợ được ghi nhận rõ.
- Nghiệm thu phải có dữ liệu mẫu, kết quả mong đợi, bằng chứng phân quyền, chống trùng và xử lý lỗi; mô tả yêu cầu không thay thế bằng chứng kiểm thử.

<!-- ERP_AI_AUDIT_V2 -->

## 11. Phần mềm tham khảo, phạm vi và hiện trạng

**Phạm vi phải triển khai:** 5 luồng nghiệp vụ gốc với hợp đồng RQ-CORE ở mục 12 và đúng 2 chức năng AI tự build model ở mục 13; phải chạy end-to-end trên dữ liệu/nguồn có quyền, không chỉ CRUD. Các policy chưa chốt không được tự đặt để lấp chỗ trống.

**Hiện trạng 15/12/2026:** đã có [tính năng mẫu có chú thích](Examples/README.md), [workflow](Examples/Workflow.php), bản nháp có revision/ACL/audit và kiểm tra qua queue tại `/modules/website/examples`. Đây là vùng đào tạo `training_*`, chưa phải triển khai đủ 5 luồng nghiệp vụ thật hoặc hai model tự huấn luyện. Tài liệu yêu cầu không phải biên bản nghiệm thu.

| Yêu cầu / luồng nền | Phần mềm và dẫn chứng cụ thể | Cách sử dụng và giới hạn |
| --- | --- | --- |
| WEB-FR-01 / WEB-MF-01 | [Odoo 18: Pages](https://www.odoo.com/documentation/18.0/applications/websites/website/structure/pages.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-01 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| WEB-FR-02 / WEB-MF-02 | [Odoo 18: Pages](https://www.odoo.com/documentation/18.0/applications/websites/website/structure/pages.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-02 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| WEB-FR-03 / WEB-MF-03 | [Odoo 18: Search Engine Optimization (SEO)](https://www.odoo.com/documentation/18.0/applications/websites/website/structure/seo.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-03 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| WEB-FR-04 / WEB-MF-04 | [Odoo 18: Building blocks](https://www.odoo.com/documentation/18.0/applications/websites/website/web_design/building_blocks.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-04 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| WEB-FR-05 / WEB-MF-05 | [Odoo 18: Pages](https://www.odoo.com/documentation/18.0/applications/websites/website/structure/pages.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-05 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |

**Các điểm phải có xác nhận G0:** Tuyến duyệt trước publish, lịch/múi giờ, loại form, quyền preview và retention revision. Nguồn publish/unpublish không chứng minh mọi tuyến duyệt tùy biến.

Nguồn/cảnh báo vòng đời được quản lý tại [REFERENCE_SOURCES.md](../../REFERENCE_SOURCES.md). Các nguồn chỉ là mục lục không được dùng làm bằng chứng cho approval, công thức hoặc chính sách chi tiết. Với phần chuyển thể từ phần mềm khác, chỉ kế thừa hành vi đã nêu, không tuyên bố target giống toàn bộ sản phẩm.

## 12. RQ nghiệp vụ làm rõ độ sâu triển khai

Mỗi dòng là hợp đồng bổ sung bắt buộc cho MF tương ứng. Dữ liệu/khóa/version phải có trong thiết kế; mẫu số dưới đây là dữ liệu kiểm tra, không phải định mức doanh nghiệp. Áp dụng transaction, idempotency, ACL và audit theo hướng dẫn custom.

| Mã RQ / main flow | Input và đối tượng cần thiết kế | Ràng buộc và logic phải hiện thực | Tình huống nghiệm thu bổ sung |
| --- | --- | --- | --- |
| WEB-RQ-CORE-01 / WEB-MF-01 | Page draft, locale, blocks, asset references và revision. | Allowlist/sanitize nội dung; preview chỉ người có quyền, AI không sinh script thực thi. | Script trong nội dung import/model bị chặn; preview nháp không được index public. |
| WEB-RQ-CORE-02 / WEB-MF-02 | Publish revision, reviewer, scheduled_at/timezone và current version. | Nguồn Odoo chứng minh publish; tuyến duyệt riêng là policy cần chốt. | Scheduler chạy hai lần chỉ publish một version; bản sửa sau duyệt không lén được công bố. |
| WEB-RQ-CORE-03 / WEB-MF-03 | Slug, menu, redirect, SEO metadata và search index. | URL duy nhất theo phạm vi; không redirect loop; cập nhật index sau đổi slug. | Đổi slug giữ redirect đúng và không lộ trang private qua semantic search. |
| WEB-RQ-CORE-04 / WEB-MF-04 | Form schema, consent, submission key và lead/ticket target. | Validate/anti-spam ở server; idempotency liên hệ, không lấy hidden field client làm quyền. | Submit lại cùng key không tạo hai lead; payload ngoài schema bị từ chối. |
| WEB-RQ-CORE-05 / WEB-MF-05 | Published revision, rollback target, unpublish reason và links. | Thu hồi trang kéo theo cache/search; restore tạo revision và giữ audit. | Trang gỡ không còn trong search/model context; phục hồi không khôi phục script đã bị chặn. |

Không đạt nếu chỉ có tạo/sửa/xóa bảng: phải trình diễn từng điều kiện trên, cập nhật trạng thái và tích hợp với hồ sơ nguồn thực; chỗ tích hợp chưa có phải ghi pending và không tự đánh dấu thành công bằng mock. Mock chỉ dùng ở kiểm thử hợp đồng, không dùng để tuyên bố end-to-end hoàn tất.

## 13. Hai chức năng AI bắt buộc do sinh viên tự build model

Áp dụng toàn bộ [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md): tự huấn luyện/fine-tune tham số, có checkpoint, hai baseline, hai ablation, data split chống leakage, metric/slices/CI, 30 ca tích hợp cho mỗi chức năng và vận hành nội bộ. Các ngưỡng là yêu cầu đề bài chưa có kết quả đo; chỉ được điều chỉnh qua G0 trước train.

### 13.1. WEB-AI-01 — Tìm nội dung website theo ý nghĩa và trạng thái công bố

- **Yêu cầu chức năng:** WEB-FR-06; main flow WEB-MF-06; nghiệm thu WEB-AC-06.
- **Phần mềm và dẫn chứng:** [OPENSEARCH: OpenSearch, tài liệu latest kiểm tra 15/12/2026 — AI search](https://docs.opensearch.org/latest/search-plugins/neural-search/).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| WEB-AI-01-RQ-01 — Dữ liệu và nhãn | **Input:** Query người dùng, text trang đã công bố, taxonomy và locale; không đưa trang nháp/private vào index công khai. **Target/ground truth:** Query–page relevance nhiều mức do biên tập viên gán; gồm no-result và query khác locale. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| WEB-AI-01-RQ-02 — Model phải tự học | Fine-tune encoder semantic/hybrid với hard negatives trùng từ nhưng khác nội dung; lọc visibility trước retrieval. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| WEB-AI-01-RQ-03 — Quy mô và split | Sàn: 500 contexts, 2.000 candidates, 5.000 cặp có nhãn, 100 contexts test và ≥30% hard negatives. Group split theo nguồn query/context và thực thể; recommendation dùng chronological holdout theo user/session; không để cùng giao dịch/tài liệu/paraphrase xuất hiện ở hai tập. Đánh giá thêm cold-start/no-match; công bố candidate pool. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| WEB-AI-01-RQ-04 — Output và giải thích | Top-k page/section, snippet có nguồn và score; giữ URL hiện hành. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| WEB-AI-01-RQ-05 — Độ khó bắt buộc | Trang bị gỡ; slug đổi; trang gần giống; Việt không dấu; truy vấn có script; nội dung chưa công bố. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| WEB-AI-01-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: BM25 và frozen embedding search. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| WEB-AI-01-RQ-07 — Chất lượng định lượng | Nhóm metric **Ranking / semantic search**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| WEB-AI-01-RQ-08 — Gắn vào nghiệp vụ | WEB-MF-03: tìm kiếm trên public snapshot; xóa/thu hồi trang phải vô hiệu cache/index theo SLA đã chốt. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| WEB-AI-01-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| WEB-AI-01-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ WEB-FR-06 → WEB-MF-06 → WEB-AC-06 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### WEB-MF-06 — Tìm nội dung website theo ý nghĩa và trạng thái công bố

- **Tác nhân chính:** Người tìm nội dung công bố, biên tập viên và người duyệt website; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại WEB-MF-03; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** WEB-FR-06, toàn bộ WEB-AI-01-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Query người dùng, text trang đã công bố, taxonomy và locale.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Query–page relevance nhiều mức do biên tập viên gán; gồm no-result và query khác locale.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Fine-tune encoder semantic/hybrid với hard negatives trùng từ nhưng khác nội dung; lọc visibility trước retrieval.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Top-k page/section, snippet có nguồn và score; giữ URL hiện hành; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: WEB-MF-03: tìm kiếm trên public snapshot; xóa/thu hồi trang phải vô hiệu cache/index theo SLA đã chốt.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Trang bị gỡ; slug đổi; trang gần giống; Việt không dấu; truy vấn có script; nội dung chưa công bố; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận WEB-AC-06:** đáp ứng mười RQ của WEB-AI-01, ngưỡng nhóm Ranking / semantic search đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.

### 13.2. WEB-AI-02 — Soạn nội dung trang theo brief và nguồn được duyệt

- **Yêu cầu chức năng:** WEB-FR-07; main flow WEB-MF-07; nghiệm thu WEB-AC-07.
- **Phần mềm và dẫn chứng:** [ODOO-WRITE: Odoo 19 AI — Write and improve text with AI](https://www.odoo.com/documentation/19.0/applications/productivity/ai/improve_text.html); [ODOO-FIELD: Odoo 19 AI / Studio — AI fields](https://www.odoo.com/documentation/19.0/applications/productivity/ai/fields.html).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| WEB-AI-02-RQ-01 — Dữ liệu và nhãn | **Input:** Brief, thuộc tính sản phẩm/dịch vụ đã duyệt, tone/locale và bộ block cho phép; nguồn giá lấy theo timestamp. **Target/ground truth:** Cặp brief–page sections đã biên tập, mỗi claim số liệu có nguồn; có mẫu từ chối thiếu dữ liệu. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| WEB-AI-02-RQ-02 — Model phải tự học | Fine-tune model sinh section JSON/Markdown; render bằng allowlist block, kiểm tra grounding và sanitize. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| WEB-AI-02-RQ-03 — Quy mô và split | Sàn: 500 cặp có nguồn được review; 100 input test, ≥20% ca thiếu/mâu thuẫn nguồn. Group theo tài liệu/case/thread/record gốc và biến thể; giữ test riêng có human rubric, source spans và input no-answer; không dùng model ngoài làm judge. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| WEB-AI-02-RQ-04 — Output và giải thích | Draft sections, SEO description, source IDs và phần cần bổ sung. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| WEB-AI-02-RQ-05 — Độ khó bắt buộc | Yêu cầu bịa chứng nhận; nguồn mâu thuẫn; prompt injection trong file; link ngoài không duyệt; số liệu cũ. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| WEB-AI-02-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Template blocks và model nền chưa fine-tune. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| WEB-AI-02-RQ-07 — Chất lượng định lượng | Nhóm metric **Grounded generation**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| WEB-AI-02-RQ-08 — Gắn vào nghiệp vụ | WEB-MF-01/02: chỉ tạo bản nháp, biên tập duyệt; không tự public hoặc thực thi HTML/JS do model tạo. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| WEB-AI-02-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| WEB-AI-02-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ WEB-FR-07 → WEB-MF-07 → WEB-AC-07 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### WEB-MF-07 — Soạn nội dung trang theo brief và nguồn được duyệt

- **Tác nhân chính:** Người tìm nội dung công bố, biên tập viên và người duyệt website; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại WEB-MF-01/02; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** WEB-FR-07, toàn bộ WEB-AI-02-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Brief, thuộc tính sản phẩm/dịch vụ đã duyệt, tone/locale và bộ block cho phép.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Cặp brief–page sections đã biên tập, mỗi claim số liệu có nguồn; có mẫu từ chối thiếu dữ liệu.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Fine-tune model sinh section JSON/Markdown; render bằng allowlist block, kiểm tra grounding và sanitize.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Draft sections, SEO description, source IDs và phần cần bổ sung; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: WEB-MF-01/02: chỉ tạo bản nháp, biên tập duyệt; không tự public hoặc thực thi HTML/JS do model tạo.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Yêu cầu bịa chứng nhận; nguồn mâu thuẫn; prompt injection trong file; link ngoài không duyệt; số liệu cũ; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận WEB-AC-07:** đáp ứng mười RQ của WEB-AI-02, ngưỡng nhóm Grounded generation đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.
