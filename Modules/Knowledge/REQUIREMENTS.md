# Bộ yêu cầu phân hệ Kiến thức (Knowledge)

> **BẮT BUỘC ĐỌC TRƯỚC KHI LÀM:** [Hướng dẫn kỹ thuật custom ERP.Core](../../CUSTOMIZATION_GUIDE.md). Phải khai báo thay đổi, nguồn nghiệp vụ và mã FR/MF/AC trước khi code. Thành viên commit trên fork; **chỉ Leader được ghi/tích hợp vào repo gốc**.

> **Bắt buộc bổ sung:** [Chuẩn AI tự build model](../../AI_REQUIREMENTS_STANDARD.md), [nguồn phần mềm](../../REFERENCE_SOURCES.md) và [hiện trạng triển khai](../../IMPLEMENTATION_AUDIT.md). CRUD hoặc hai nút gọi model tải sẵn không đạt nghiệm thu.

> **Đọc code mẫu trước khi sửa:** [Hướng dẫn thực hành 24 module](../../STUDENT_EXAMPLES.md) và [chú thích riêng của phân hệ](Examples/README.md).

- Phiên bản tài liệu: 2.0, rà soát ngày 15/12/2026 (bản đầu 14/12/2026).
- Trạng thái: Dự thảo yêu cầu nghiệp vụ; dùng để thống nhất phạm vi và thiết kế, không xác nhận tính năng đã triển khai.
- Mã yêu cầu: KNW; nơi lưu: Modules/Knowledge/REQUIREMENTS.md.

## 1. Mục tiêu và phạm vi

Xây dựng kho tri thức nội bộ có biên soạn, duyệt, công bố, phân loại và lịch sử; hỗ trợ sử dụng lại kiến thức có nguồn.

Năm luồng ở mục 6 và hai luồng AI ở mục 13 là phạm vi chức năng bắt buộc; mục 12 làm rõ hợp đồng dữ liệu và độ khó của từng luồng gốc. Dữ liệu nghiệp vụ thuộc doanh nghiệp/đơn vị được cấp quyền; mã định danh phải truy vết được về hồ sơ nguồn.

## 2. Căn cứ và truy vết nguồn

- Đặc tả ERP.Core, mục 4: xác định phân hệ và phạm vi nghiệp vụ; mục 5–7: module, phân quyền, dữ liệu và triển khai.
- Phiếu Phieu_SP27SE047.docx, mục 3.2(c), 3.2(d), 3.2(f): tham khảo cách tách tác nhân, yêu cầu chức năng, phi chức năng, tính nhất quán và đầu ra.
- Phiếu đăng ký mô tả Cronks; không coi nghiệp vụ game/IoT hoặc stack trong phiếu là yêu cầu ERP. Phạm vi ERP được đối chiếu thêm phần mềm chính thức tại mục 11/13. Quy tắc doanh nghiệp chưa có căn cứ phải chốt ở G0, không được tự hiện thực như nghiệp vụ mặc định.
- Xem [nguồn, quy ước và mục lục chung](../../REQUIREMENTS.md).

## 3. Tác nhân và phân quyền

| Tác nhân | Quyền và phạm vi |
| --- | --- |
| Tác giả | Soạn bài trong phạm vi được giao. |
| Biên tập/Người duyệt | Kiểm tra và công bố tri thức. |
| Người đọc | Tìm và sử dụng bài đã có quyền xem. |

Mọi thao tác được kiểm tra quyền tại máy chủ, kể cả mở trực tiếp đường dẫn, tải file, xuất báo cáo và tác vụ nền. Tắt phân hệ phải chặn truy cập mới; tác vụ đang xử lý phải có trạng thái truy vết.

## 4. Dữ liệu và vòng đời nghiệp vụ

| Hồ sơ/dữ liệu | Thông tin tối thiểu | Trạng thái hoặc vòng đời |
| --- | --- | --- |
| Bài tri thức | Tiêu đề, nội dung, chủ đề, tác giả, nguồn tham khảo | Nháp → Chờ duyệt → Công bố → Lưu trữ |
| Phiên bản bài | Nội dung chụp, người sửa, lý do, hiệu lực | Đề xuất → Duyệt → Hiện hành/Lịch sử |
| Chủ đề/Liên kết | Phân loại, từ khóa, quan hệ bài, quyền | Đang dùng → Ngừng dùng |

Các nhánh hủy, từ chối hoặc điều chỉnh phải giữ lý do và liên kết bản gốc. Chuyển trạng thái đã xác nhận cần kiểm tra phiên bản hồ sơ để tránh ghi đè thay đổi đồng thời.

## 5. Yêu cầu chức năng và quy tắc

| Mã | Yêu cầu | Luồng truy vết |
| --- | --- | --- |
| KNW-FR-01 | Hệ thống phải hỗ trợ soạn bài tri thức có cấu trúc. Có bài nháp có cấu trúc và nguồn liên quan. | KNW-MF-01 |
| KNW-FR-02 | Hệ thống phải hỗ trợ rà soát và duyệt công bố bài. Bài có quyết định và phiên bản được công bố. | KNW-MF-02 |
| KNW-FR-03 | Hệ thống phải hỗ trợ tìm và đọc tri thức nội bộ. Người dùng tìm được tri thức có ngữ cảnh nguồn. | KNW-MF-03 |
| KNW-FR-04 | Hệ thống phải hỗ trợ cập nhật và đối chiếu phiên bản bài. Bản cũ được giữ, người đọc biết bản mới nhất. | KNW-MF-04 |
| KNW-FR-05 | Hệ thống phải hỗ trợ liên kết, phân loại và lưu trữ tri thức. Kho tri thức có tổ chức và trạng thái hiệu lực rõ ràng. | KNW-MF-05 |
| KNW-FR-06 | Hệ thống phải hỗ trợ tìm tri thức theo câu hỏi có phiên bản và quyền bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | KNW-MF-06 |
| KNW-FR-07 | Hệ thống phải hỗ trợ tạo đề xuất bài tri thức từ hồ sơ đã giải quyết bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | KNW-MF-07 |

1. Nội dung công bố phải chỉ rõ người chịu trách nhiệm và phiên bản.
2. Bài nháp và ghi chú biên tập không xuất hiện cho người chỉ có quyền đọc.
3. Liên kết tới bài/file khác không tự cấp quyền cho người đọc.

## 6. Main flows

### KNW-MF-01 — Soạn bài tri thức có cấu trúc

- **Tác nhân chính:** Tác giả.
- **Kích hoạt:** Cần ghi nhận kiến thức mới.
- **Tiền điều kiện:** Có chủ đề và quyền đóng góp.
- **Yêu cầu liên quan:** KNW-FR-01.

**Luồng chính**

1. Chọn chủ đề và tạo bài nháp.
2. Soạn heading, danh sách, bảng và ví dụ.
3. Gắn file/nguồn tham khảo phù hợp.
4. Xem trước nội dung và kiểm tra liên kết.
5. Lưu bản nháp cùng người chịu trách nhiệm.

**Hậu điều kiện:** Có bài nháp có cấu trúc và nguồn liên quan.

**Nhánh thay thế và ngoại lệ**

- Thiếu nguồn bắt buộc: đánh dấu cần bổ sung.
- Tệp riêng tư: không biến thành tệp công khai qua bài.

**Tiêu chí chấp nhận KNW-AC-01:** Người đọc thông thường không thấy bài nháp qua tìm kiếm hay URL.

### KNW-MF-02 — Rà soát và duyệt công bố bài

- **Tác nhân chính:** Người duyệt, Tác giả.
- **Kích hoạt:** Tác giả gửi duyệt.
- **Tiền điều kiện:** Bài nháp đã đủ thông tin tối thiểu.
- **Yêu cầu liên quan:** KNW-FR-02.

**Luồng chính**

1. Mở phiên bản trình duyệt.
2. Kiểm tra nội dung, nguồn và phạm vi quyền.
3. Ghi góp ý hoặc chấp nhận.
4. Chốt thời điểm công bố.
5. Công bố đúng phiên bản và cập nhật chỉ mục được phép.

**Hậu điều kiện:** Bài có quyết định và phiên bản được công bố.

**Nhánh thay thế và ngoại lệ**

- Tác giả sửa sau gửi: cần trình bản mới.
- Không đạt: trả về nháp với góp ý.

**Tiêu chí chấp nhận KNW-AC-02:** Bản công bố đúng bản được duyệt và truy được người quyết định.

### KNW-MF-03 — Tìm và đọc tri thức nội bộ

- **Tác nhân chính:** Người đọc.
- **Kích hoạt:** Người dùng cần hướng dẫn.
- **Tiền điều kiện:** Có quyền với chủ đề/bài.
- **Yêu cầu liên quan:** KNW-FR-03.

**Luồng chính**

1. Nhập từ khóa hoặc chọn chủ đề.
2. Lọc theo quyền và trạng thái công bố.
3. Hiển thị kết quả kèm phiên bản/thời điểm.
4. Mở bài và nguồn được phép.
5. Gửi phản hồi về chất lượng nếu cần.

**Hậu điều kiện:** Người dùng tìm được tri thức có ngữ cảnh nguồn.

**Nhánh thay thế và ngoại lệ**

- Không có kết quả: báo rõ phạm vi tìm.
- Mất quyền file nguồn: chặn mở file đó.

**Tiêu chí chấp nhận KNW-AC-03:** Kết quả không lộ nội dung bài nháp hoặc chủ đề bị giới hạn.

### KNW-MF-04 — Cập nhật và đối chiếu phiên bản bài

- **Tác nhân chính:** Tác giả, Người duyệt.
- **Kích hoạt:** Kiến thức hoặc quy trình thay đổi.
- **Tiền điều kiện:** Bài đã tồn tại và cần sửa.
- **Yêu cầu liên quan:** KNW-FR-04.

**Luồng chính**

1. Tạo bản sửa từ phiên bản hiện hành.
2. Ghi nội dung và lý do thay đổi.
3. So sánh với bản đã công bố.
4. Trình duyệt bản mới.
5. Công bố và ghi liên kết bản thay thế.

**Hậu điều kiện:** Bản cũ được giữ, người đọc biết bản mới nhất.

**Nhánh thay thế và ngoại lệ**

- Bản sửa chưa duyệt: bản cũ vẫn phục vụ.
- Sửa đồng thời: yêu cầu đối chiếu.

**Tiêu chí chấp nhận KNW-AC-04:** Lịch sử dẫn tới bản cũ không bị thay thành nội dung mới âm thầm.

### KNW-MF-05 — Liên kết, phân loại và lưu trữ tri thức

- **Tác nhân chính:** Biên tập viên.
- **Kích hoạt:** Cần tổ chức lại hoặc thu hồi bài.
- **Tiền điều kiện:** Có quyền quản trị tri thức trong phạm vi.
- **Yêu cầu liên quan:** KNW-FR-05.

**Luồng chính**

1. Rà soát chủ đề, từ khóa và bài liên quan.
2. Kiểm tra liên kết trùng hoặc hỏng.
3. Chỉnh phân loại và đề xuất bài thay thế.
4. Duyệt lưu trữ bài hết hiệu lực.
5. Cập nhật điều hướng, tìm kiếm và nguồn cho AI.

**Hậu điều kiện:** Kho tri thức có tổ chức và trạng thái hiệu lực rõ ràng.

**Nhánh thay thế và ngoại lệ**

- Đang được tham chiếu: giữ nhãn lịch sử và bài thay thế.
- Nguồn AI chưa dọn: vẫn loại qua trạng thái bài gốc.

**Tiêu chí chấp nhận KNW-AC-05:** Bài lưu trữ không được AI dùng như hướng dẫn hiện hành.

## 7. Tích hợp liên phân hệ

| Phân hệ liên quan | Hợp đồng nghiệp vụ và trách nhiệm dữ liệu |
| --- | --- |
| Documents | Liên kết đúng phiên bản file và quyền đọc. |
| AI | Cấp bài công bố theo quyền, cập nhật khi đổi hoặc lưu trữ. |
| Helpdesk / Discuss | Cho phép tham chiếu bài trong hỗ trợ và trao đổi. |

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

- Kiểm tra quyền xuyên bài, file đính kèm và AI.
- Kiểm tra render Markdown an toàn và điều hướng phiên bản lịch sử.

## 9. Giả định, giới hạn và điểm cần chốt

- Cần chốt chủ đề, người duyệt và chu kỳ rà soát kiến thức.
- Tự động tạo bài bằng AI không mặc nhiên thay quy trình duyệt chuyên môn.
- Các ngưỡng, biểu mẫu, chính sách và phân quyền chi tiết cần chủ nghiệp vụ phê duyệt trước khi triển khai hoặc nghiệm thu.
- Các yêu cầu cần đối chiếu quy định chuyên ngành hoặc nhà cung cấp phải được xác nhận riêng; tài liệu này không xác nhận tuân thủ pháp lý hay chứng nhận tích hợp.

## 10. Điều kiện hoàn thành bộ yêu cầu

- Chủ nghiệp vụ duyệt 7 main flow (5 nghiệp vụ và 2 AI), các nhánh lỗi và các mã KNW-AC tương ứng.
- Thiết kế màn hình, API và dữ liệu phải truy vết về mã FR/MF; các trường hợp chưa hỗ trợ được ghi nhận rõ.
- Nghiệm thu phải có dữ liệu mẫu, kết quả mong đợi, bằng chứng phân quyền, chống trùng và xử lý lỗi; mô tả yêu cầu không thay thế bằng chứng kiểm thử.

<!-- ERP_AI_AUDIT_V2 -->

## 11. Phần mềm tham khảo, phạm vi và hiện trạng

**Phạm vi phải triển khai:** 5 luồng nghiệp vụ gốc với hợp đồng RQ-CORE ở mục 12 và đúng 2 chức năng AI tự build model ở mục 13; phải chạy end-to-end trên dữ liệu/nguồn có quyền, không chỉ CRUD. Các policy chưa chốt không được tự đặt để lấp chỗ trống.

**Hiện trạng 15/12/2026:** đã có [tính năng mẫu có chú thích](Examples/README.md), [workflow](Examples/Workflow.php), bản nháp có revision/ACL/audit và kiểm tra qua queue tại `/modules/knowledge/examples`. Đây là vùng đào tạo `training_*`, chưa phải triển khai đủ 5 luồng nghiệp vụ thật hoặc hai model tự huấn luyện. Tài liệu yêu cầu không phải biên bản nghiệm thu.

| Yêu cầu / luồng nền | Phần mềm và dẫn chứng cụ thể | Cách sử dụng và giới hạn |
| --- | --- | --- |
| KNW-FR-01 / KNW-MF-01 | [Odoo 18: Knowledge](https://www.odoo.com/documentation/18.0/applications/productivity/knowledge.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-01 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| KNW-FR-02 / KNW-MF-02 | [Odoo 18: Knowledge](https://www.odoo.com/documentation/18.0/applications/productivity/knowledge.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-02 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| KNW-FR-03 / KNW-MF-03 | [Odoo 18: Knowledge](https://www.odoo.com/documentation/18.0/applications/productivity/knowledge.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-03 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| KNW-FR-04 / KNW-MF-04 | [Odoo 18: Knowledge](https://www.odoo.com/documentation/18.0/applications/productivity/knowledge.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-04 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| KNW-FR-05 / KNW-MF-05 | [Odoo 18: Knowledge](https://www.odoo.com/documentation/18.0/applications/productivity/knowledge.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-05 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |

**Các điểm phải có xác nhận G0:** Chính sách duyệt/công bố, taxonomy, quyền article/link và archival. Odoo chứng minh soạn/chia sẻ/lịch sử bài; tuyến review nhiều cấp là phần ERP.Core cần chốt.

Nguồn/cảnh báo vòng đời được quản lý tại [REFERENCE_SOURCES.md](../../REFERENCE_SOURCES.md). Các nguồn chỉ là mục lục không được dùng làm bằng chứng cho approval, công thức hoặc chính sách chi tiết. Với phần chuyển thể từ phần mềm khác, chỉ kế thừa hành vi đã nêu, không tuyên bố target giống toàn bộ sản phẩm.

## 12. RQ nghiệp vụ làm rõ độ sâu triển khai

Mỗi dòng là hợp đồng bổ sung bắt buộc cho MF tương ứng. Dữ liệu/khóa/version phải có trong thiết kế; mẫu số dưới đây là dữ liệu kiểm tra, không phải định mức doanh nghiệp. Áp dụng transaction, idempotency, ACL và audit theo hướng dẫn custom.

| Mã RQ / main flow | Input và đối tượng cần thiết kế | Ràng buộc và logic phải hiện thực | Tình huống nghiệm thu bổ sung |
| --- | --- | --- | --- |
| KNW-RQ-CORE-01 / KNW-MF-01 | Article tree, title/body, editor, source links và draft version. | Cấm cycle, sanitize rich text, lưu draft không lộ cho người chỉ đọc bài công bố. | Bài do AI đề nghị giữ draft và source spans; link nguồn không quyền phải được kiểm tra. |
| KNW-RQ-CORE-02 / KNW-MF-02 | Reviewer, draft snapshot, publication scope và policy approval. | Odoo chứng minh soạn/chia sẻ, tuyến duyệt nhiều cấp là policy ERP.Core cần xác nhận. | Draft sửa sau khi reviewer mở phải phát hiện version conflict, không publish bản chưa review. |
| KNW-RQ-CORE-03 / KNW-MF-03 | Query, published articles, locale, version và ACL. | Lọc quyền/hiệu lực trước retrieval/rerank, không chỉ lọc kết quả UI. | Bài private không lộ qua snippet, score hoặc gợi ý tiêu đề. |
| KNW-RQ-CORE-04 / KNW-MF-04 | Article version history, content diff, author và restore target. | Restore tạo revision mới, không xóa lịch sử hoặc hồi sinh quyền đã thu hồi. | Khôi phục text cũ không khôi phục share cũ; citation vẫn trỏ đúng version gốc. |
| KNW-RQ-CORE-05 / KNW-MF-05 | Related article links, taxonomy, archive status và inbound references. | Liên kết giữ nguồn và quyền; bài archive phải có trạng thái ở mọi chỗ tham chiếu. | Link tới bài archive hoặc mất quyền hiển thị unavailable, không tự trích nội dung cũ. |

Không đạt nếu chỉ có tạo/sửa/xóa bảng: phải trình diễn từng điều kiện trên, cập nhật trạng thái và tích hợp với hồ sơ nguồn thực; chỗ tích hợp chưa có phải ghi pending và không tự đánh dấu thành công bằng mock. Mock chỉ dùng ở kiểm thử hợp đồng, không dùng để tuyên bố end-to-end hoàn tất.

## 13. Hai chức năng AI bắt buộc do sinh viên tự build model

Áp dụng toàn bộ [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md): tự huấn luyện/fine-tune tham số, có checkpoint, hai baseline, hai ablation, data split chống leakage, metric/slices/CI, 30 ca tích hợp cho mỗi chức năng và vận hành nội bộ. Các ngưỡng là yêu cầu đề bài chưa có kết quả đo; chỉ được điều chỉnh qua G0 trước train.

### 13.1. KNW-AI-01 — Tìm tri thức theo câu hỏi có phiên bản và quyền

- **Yêu cầu chức năng:** KNW-FR-06; main flow KNW-MF-06; nghiệm thu KNW-AC-06.
- **Phần mềm và dẫn chứng:** [OPENSEARCH: OpenSearch, tài liệu latest kiểm tra 15/12/2026 — AI search](https://docs.opensearch.org/latest/search-plugins/neural-search/); [ODOO-AGENT: Odoo 19 AI — AI agents](https://www.odoo.com/documentation/19.0/applications/productivity/ai/agents.html).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| KNW-AI-01-RQ-01 — Dữ liệu và nhãn | **Input:** Câu hỏi, bài/đoạn tri thức đã công bố, taxonomy và version; nguồn cá nhân bị loại khi không có quyền. **Target/ground truth:** Question–article/chunk relevance do người dùng nghiệp vụ đánh giá, có no-answer. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| KNW-AI-01-RQ-02 — Model phải tự học | Fine-tune dual encoder hoặc learned sparse retrieval, hard negatives trùng từ khác điều kiện. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| KNW-AI-01-RQ-03 — Quy mô và split | Sàn: 500 contexts, 2.000 candidates, 5.000 cặp có nhãn, 100 contexts test và ≥30% hard negatives. Group split theo nguồn query/context và thực thể; recommendation dùng chronological holdout theo user/session; không để cùng giao dịch/tài liệu/paraphrase xuất hiện ở hai tập. Đánh giá thêm cold-start/no-match; công bố candidate pool. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| KNW-AI-01-RQ-04 — Output và giải thích | Top-k bài/đoạn và phần giải thích khớp ý, source/version và trạng thái thiếu kết quả. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| KNW-AI-01-RQ-05 — Độ khó bắt buộc | Bài bị thu hồi; hai phiên bản mâu thuẫn; câu hỏi Việt không dấu; hỏi nhiều ý; quyền vừa đổi. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| KNW-AI-01-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: BM25 và frozen dense retrieval. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| KNW-AI-01-RQ-07 — Chất lượng định lượng | Nhóm metric **Ranking / semantic search**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| KNW-AI-01-RQ-08 — Gắn vào nghiệp vụ | KNW-MF-03: trả đoạn có quyền và đường mở đúng phiên bản, không chỉ chọn theo keyword. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| KNW-AI-01-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| KNW-AI-01-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ KNW-FR-06 → KNW-MF-06 → KNW-AC-06 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### KNW-MF-06 — Tìm tri thức theo câu hỏi có phiên bản và quyền

- **Tác nhân chính:** Người đọc có quyền, biên tập viên và người duyệt tri thức; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại KNW-MF-03; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** KNW-FR-06, toàn bộ KNW-AI-01-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Câu hỏi, bài/đoạn tri thức đã công bố, taxonomy và version.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Question–article/chunk relevance do người dùng nghiệp vụ đánh giá, có no-answer.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Fine-tune dual encoder hoặc learned sparse retrieval, hard negatives trùng từ khác điều kiện.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Top-k bài/đoạn và phần giải thích khớp ý, source/version và trạng thái thiếu kết quả; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: KNW-MF-03: trả đoạn có quyền và đường mở đúng phiên bản, không chỉ chọn theo keyword.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Bài bị thu hồi; hai phiên bản mâu thuẫn; câu hỏi Việt không dấu; hỏi nhiều ý; quyền vừa đổi; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận KNW-AC-06:** đáp ứng mười RQ của KNW-AI-01, ngưỡng nhóm Ranking / semantic search đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.

### 13.2. KNW-AI-02 — Tạo đề xuất bài tri thức từ hồ sơ đã giải quyết

- **Yêu cầu chức năng:** KNW-FR-07; main flow KNW-MF-07; nghiệm thu KNW-AC-07.
- **Phần mềm và dẫn chứng:** [D365-KNOWLEDGE: Microsoft Dynamics 365 Customer Service — Enable Copilot to suggest knowledge from cases (preview)](https://learn.microsoft.com/en-us/dynamics365/customer-service/administer/enable-copilot-suggest-knowledge-from-cases).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| KNW-AI-02-RQ-01 — Dữ liệu và nhãn | **Input:** Ticket/case đã đóng có xác nhận, ghi chú xử lý và nguồn được cho phép công bố. **Target/ground truth:** Cặp case–article do biên tập viên duyệt, mỗi bước xử lý có source span và thông tin cần ẩn. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| KNW-AI-02-RQ-02 — Model phải tự học | Fine-tune model sinh cấu trúc vấn đề–điều kiện–cách xử lý–giới hạn; kiểm tra groundedness và ẩn dữ liệu riêng. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| KNW-AI-02-RQ-03 — Quy mô và split | Sàn: 500 cặp có nguồn được review; 100 input test, ≥20% ca thiếu/mâu thuẫn nguồn. Group theo tài liệu/case/thread/record gốc và biến thể; giữ test riêng có human rubric, source spans và input no-answer; không dùng model ngoài làm judge. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| KNW-AI-02-RQ-04 — Output và giải thích | Bài nháp, citations, redaction report và cảnh báo thiếu bước đã xác nhận. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| KNW-AI-02-RQ-05 — Độ khó bắt buộc | Case có PII; giải pháp thử thất bại; tài liệu hết hiệu lực; nhiều khách chung thread; nguyên nhân chưa xác định. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| KNW-AI-02-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Extractive summary/template và model nền chưa fine-tune. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| KNW-AI-02-RQ-07 — Chất lượng định lượng | Nhóm metric **Grounded generation**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| KNW-AI-02-RQ-08 — Gắn vào nghiệp vụ | KNW-MF-01/02: tạo bản nháp để biên tập, không tự công bố hay vượt quyền nguồn. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| KNW-AI-02-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| KNW-AI-02-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ KNW-FR-07 → KNW-MF-07 → KNW-AC-07 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### KNW-MF-07 — Tạo đề xuất bài tri thức từ hồ sơ đã giải quyết

- **Tác nhân chính:** Người đọc có quyền, biên tập viên và người duyệt tri thức; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại KNW-MF-01/02; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** KNW-FR-07, toàn bộ KNW-AI-02-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Ticket/case đã đóng có xác nhận, ghi chú xử lý và nguồn được cho phép công bố.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Cặp case–article do biên tập viên duyệt, mỗi bước xử lý có source span và thông tin cần ẩn.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Fine-tune model sinh cấu trúc vấn đề–điều kiện–cách xử lý–giới hạn; kiểm tra groundedness và ẩn dữ liệu riêng.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Bài nháp, citations, redaction report và cảnh báo thiếu bước đã xác nhận; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: KNW-MF-01/02: tạo bản nháp để biên tập, không tự công bố hay vượt quyền nguồn.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Case có PII; giải pháp thử thất bại; tài liệu hết hiệu lực; nhiều khách chung thread; nguyên nhân chưa xác định; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận KNW-AC-07:** đáp ứng mười RQ của KNW-AI-02, ngưỡng nhóm Grounded generation đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.
