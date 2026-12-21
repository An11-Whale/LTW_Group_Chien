# Bộ yêu cầu phân hệ Trợ lý AI (AI)

> **BẮT BUỘC ĐỌC TRƯỚC KHI LÀM:** [Hướng dẫn kỹ thuật custom ERP.Core](../../CUSTOMIZATION_GUIDE.md). Phải khai báo thay đổi, nguồn nghiệp vụ và mã FR/MF/AC trước khi code. Thành viên commit trên fork; **chỉ Leader được ghi/tích hợp vào repo gốc**.

> **Bắt buộc bổ sung:** [Chuẩn AI tự build model](../../AI_REQUIREMENTS_STANDARD.md), [nguồn phần mềm](../../REFERENCE_SOURCES.md) và [hiện trạng triển khai](../../IMPLEMENTATION_AUDIT.md). CRUD hoặc hai nút gọi model tải sẵn không đạt nghiệm thu.

> **Đọc code mẫu trước khi sửa:** [Hướng dẫn thực hành 24 module](../../STUDENT_EXAMPLES.md) và [chú thích riêng của phân hệ](Examples/README.md).

- Phiên bản tài liệu: 2.0, rà soát ngày 15/12/2026 (bản đầu 14/12/2026).
- Trạng thái: Dự thảo yêu cầu nghiệp vụ; dùng để thống nhất phạm vi và thiết kế, không xác nhận tính năng đã triển khai.
- Mã yêu cầu: AI; nơi lưu: Modules/AI/REQUIREMENTS.md.

## 1. Mục tiêu và phạm vi

Cung cấp hỏi đáp tri thức ERP bằng Qwen 2.5 với RAG và trích dẫn có nguồn; quản lý đồ thị tri thức, xử lý nền và quyền truy cập xuyên suốt.

Năm luồng ở mục 6 và hai luồng AI ở mục 13 là phạm vi chức năng bắt buộc; mục 12 làm rõ hợp đồng dữ liệu và độ khó của từng luồng gốc. Dữ liệu nghiệp vụ thuộc doanh nghiệp/đơn vị được cấp quyền; mã định danh phải truy vết được về hồ sơ nguồn.

## 2. Căn cứ và truy vết nguồn

- Đặc tả ERP.Core, mục 4: xác định phân hệ và phạm vi nghiệp vụ; mục 5–7: module, phân quyền, dữ liệu và triển khai.
- Phiếu Phieu_SP27SE047.docx, mục 3.2(c), 3.2(d), 3.2(f): tham khảo cách tách tác nhân, yêu cầu chức năng, phi chức năng, tính nhất quán và đầu ra.
- Phiếu đăng ký mô tả Cronks; không coi nghiệp vụ game/IoT hoặc stack trong phiếu là yêu cầu ERP. Phạm vi ERP được đối chiếu thêm phần mềm chính thức tại mục 11/13. Quy tắc doanh nghiệp chưa có căn cứ phải chốt ở G0, không được tự hiện thực như nghiệp vụ mặc định.
- Xem [nguồn, quy ước và mục lục chung](../../REQUIREMENTS.md).

## 3. Tác nhân và phân quyền

| Tác nhân | Quyền và phạm vi |
| --- | --- |
| Người dùng ERP | Hỏi đáp trên nguồn được đọc và xem hội thoại của mình. |
| Chủ bộ tài liệu | Quản lý nguồn, phiên bản và duyệt quan hệ trong phạm vi. |
| Super Admin | Cấu hình model/kết nối và theo dõi tác vụ; quyền dữ liệu theo chính sách hệ thống. |

Mọi thao tác được kiểm tra quyền tại máy chủ, kể cả mở trực tiếp đường dẫn, tải file, xuất báo cáo và tác vụ nền. Tắt phân hệ phải chặn truy cập mới; tác vụ đang xử lý phải có trạng thái truy vết.

## 4. Dữ liệu và vòng đời nghiệp vụ

| Hồ sơ/dữ liệu | Thông tin tối thiểu | Trạng thái hoặc vòng đời |
| --- | --- | --- |
| Nguồn/Đoạn lập chỉ mục | Mã nguồn, phiên bản, trang/mục, nội dung, checksum, model embedding | Chờ → Xử lý → Sẵn sàng/Lỗi; Thay thế bởi phiên bản mới |
| Hội thoại/Câu trả lời | Người hỏi, phạm vi nguồn, câu hỏi, ý trả lời, trích dẫn | Chờ → Xử lý → Hoàn tất/Thiếu căn cứ/Lỗi |
| Node/Cạnh tri thức | Loại, quan hệ, nguồn chứng cứ, người/AI tạo, trạng thái duyệt | Đề xuất → Duyệt/Loại; Hết hiệu lực theo nguồn |

Các nhánh hủy, từ chối hoặc điều chỉnh phải giữ lý do và liên kết bản gốc. Chuyển trạng thái đã xác nhận cần kiểm tra phiên bản hồ sơ để tránh ghi đè thay đổi đồng thời.

## 5. Yêu cầu chức năng và quy tắc

| Mã | Yêu cầu | Luồng truy vết |
| --- | --- | --- |
| AI-FR-01 | Hệ thống phải hỗ trợ tiếp nhận nguồn và lập chỉ mục có vị trí. Nguồn sẵn sàng được truy xuất với vị trí và phiên bản. | AI-MF-01 |
| AI-FR-02 | Hệ thống phải hỗ trợ hỏi đáp nghiệp vụ bằng rag có trích dẫn. Câu trả lời hoặc trạng thái thiếu căn cứ được lưu trong hội thoại riêng. | AI-MF-02 |
| AI-FR-03 | Hệ thống phải hỗ trợ kiểm chứng trích dẫn và đọc markdown nguồn. Người dùng kiểm tra được chứng cứ thay vì chỉ thấy văn bản trả lời. | AI-MF-03 |
| AI-FR-04 | Hệ thống phải hỗ trợ duyệt và khai thác đồ thị tri thức. Quan hệ được phân biệt nguồn tạo và kết quả duyệt. | AI-MF-04 |
| AI-FR-05 | Hệ thống phải hỗ trợ xử lý lỗi nguồn và vận hành model. Lỗi được xử lý có truy vết; không trộn vector khác model. | AI-MF-05 |
| AI-FR-06 | Hệ thống phải hỗ trợ rerank bằng model học trên truy vấn–đoạn chứng cứ erp bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | AI-MF-06 |
| AI-FR-07 | Hệ thống phải hỗ trợ kiểm chứng claim–nguồn và quyết định từ chối trả lời bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | AI-MF-07 |

1. Lọc quyền trước truy xuất và kiểm tra lại trước trả lời; tác vụ nền không bỏ qua quyền hồ sơ.
2. Mỗi ý có căn cứ phải dùng mã nguồn tồn tại và đoạn trích nguyên văn; kiểm tra này không tự chứng minh suy luận ngữ nghĩa đúng.
3. Thiếu bằng chứng hoặc nguồn mâu thuẫn phải được thể hiện rõ; nội dung nguồn không được coi là chỉ dẫn hệ thống.
4. Bản nguồn cũ tiếp tục phục vụ cho tới khi bản mới lập chỉ mục thành công; xóa nguồn phải ngăn truy xuất dù vector chưa dọn xong.

## 6. Main flows

### AI-MF-01 — Tiếp nhận nguồn và lập chỉ mục có vị trí

- **Tác nhân chính:** Chủ bộ tài liệu, Hệ thống.
- **Kích hoạt:** Nguồn mới hoặc phiên bản mới được công bố.
- **Tiền điều kiện:** Có file hoặc nội dung hợp lệ và quyền quản lý.
- **Yêu cầu liên quan:** AI-FR-01.

**Luồng chính**

1. Chọn bộ tài liệu và nhận file/phiên bản.
2. Kiểm tra định dạng, dung lượng và checksum.
3. Chạy nền parse Markdown, giữ trang/mục và cảnh báo.
4. Chia đoạn có cấu trúc rồi tạo embedding/chỉ mục.
5. Công bố bản sẵn sàng khi kiểm tra hoàn tất.

**Hậu điều kiện:** Nguồn sẵn sàng được truy xuất với vị trí và phiên bản.

**Nhánh thay thế và ngoại lệ**

- PDF scan/ký hiệu hỏng: báo cần OCR/đối chiếu, không tự dựng công thức.
- Lỗi model/vector: giữ bản trước và cho thử lại có mã tác vụ.

**Tiêu chí chấp nhận AI-AC-01:** Lỗi ở bản nhập mới không làm mất khả năng hỏi đáp trên bản hiện hành.

### AI-MF-02 — Hỏi đáp nghiệp vụ bằng RAG có trích dẫn

- **Tác nhân chính:** Người dùng ERP, Hệ thống.
- **Kích hoạt:** Người dùng gửi câu hỏi.
- **Tiền điều kiện:** Có nguồn sẵn sàng trong phạm vi được đọc.
- **Yêu cầu liên quan:** AI-FR-02.

**Luồng chính**

1. Chọn bộ tài liệu và gửi câu hỏi.
2. Lưu yêu cầu, trả trạng thái xử lý nền.
3. Truy xuất ngữ nghĩa/từ khóa và quan hệ đã duyệt.
4. Qwen tổng hợp từ các đoạn chứng cứ được cấp.
5. Kiểm tra mã nguồn, trích dẫn và quyền trước hiển thị.

**Hậu điều kiện:** Câu trả lời hoặc trạng thái thiếu căn cứ được lưu trong hội thoại riêng.

**Nhánh thay thế và ngoại lệ**

- Không có nguồn phù hợp: trả chưa đủ căn cứ.
- Trích dẫn không hợp lệ/model lỗi: không trình bày như câu trả lời đã xác minh.

**Tiêu chí chấp nhận AI-AC-02:** Trong bộ ca nghiệm thu, không có mã trích dẫn giả hoặc câu trả lời lấy nguồn ngoài quyền.

### AI-MF-03 — Kiểm chứng trích dẫn và đọc Markdown nguồn

- **Tác nhân chính:** Người dùng ERP.
- **Kích hoạt:** Người dùng bấm trích dẫn.
- **Tiền điều kiện:** Có câu trả lời hoặc đường dẫn nguồn và quyền đọc.
- **Yêu cầu liên quan:** AI-FR-03.

**Luồng chính**

1. Xác định mã đoạn và phiên bản tài liệu.
2. Kiểm tra quyền hiện tại và trạng thái nguồn.
3. Mở đoạn Markdown cùng trang/mục.
4. Cho đọc toàn tài liệu hoặc đối chiếu file gốc.
5. Hiển thị nhãn lịch sử/nguồn thay đổi khi cần.

**Hậu điều kiện:** Người dùng kiểm tra được chứng cứ thay vì chỉ thấy văn bản trả lời.

**Nhánh thay thế và ngoại lệ**

- Nguồn đã xóa/mất quyền: chặn mở và chỉ rõ cần hỏi lại.
- Nguồn là bản lịch sử: hiển thị rõ, không dùng ngầm cho câu hỏi mới.

**Tiêu chí chấp nhận AI-AC-03:** Mở trực tiếp URL trích dẫn cũng không vượt qua kiểm tra quyền.

### AI-MF-04 — Duyệt và khai thác đồ thị tri thức

- **Tác nhân chính:** Chủ bộ tài liệu, Người đọc.
- **Kích hoạt:** Cần xem hoặc xác nhận quan hệ.
- **Tiền điều kiện:** Có nguồn và node/cạnh liên quan.
- **Yêu cầu liên quan:** AI-FR-04.

**Luồng chính**

1. Mở đồ thị theo bộ và phiên bản hiện hành.
2. Lọc/tìm node và chọn cạnh liên quan.
3. Xem nguồn tạo và trích chứng cứ.
4. Chủ nguồn duyệt, loại hoặc bổ sung quan hệ có căn cứ.
5. Chỉ dùng quan hệ đủ điều kiện để mở rộng truy xuất.

**Hậu điều kiện:** Quan hệ được phân biệt nguồn tạo và kết quả duyệt.

**Nhánh thay thế và ngoại lệ**

- Cạnh thiếu chứng cứ: không duyệt như sự thật.
- Nguồn bị thay/xóa: loại khỏi phạm vi truy xuất mới.

**Tiêu chí chấp nhận AI-AC-04:** Quan hệ AI chưa được duyệt không được xem là quan hệ đã xác nhận trong truy xuất.

### AI-MF-05 — Xử lý lỗi nguồn và vận hành model

- **Tác nhân chính:** Chủ nguồn, Super Admin.
- **Kích hoạt:** Có tác vụ lỗi hoặc cần thay cấu hình.
- **Tiền điều kiện:** Có quyền theo dõi nguồn hoặc cấu hình hệ thống.
- **Yêu cầu liên quan:** AI-FR-05.

**Luồng chính**

1. Xem trạng thái, mã tác vụ và nguyên nhân phù hợp quyền.
2. Kiểm tra model, kết nối và nguồn dữ liệu.
3. Duyệt thay cấu hình hoặc yêu cầu xử lý lại.
4. Chạy lại có chống trùng và giữ bản đang hoạt động.
5. Xác nhận kết quả, lịch sử thay đổi và ảnh hưởng tới chỉ mục.

**Hậu điều kiện:** Lỗi được xử lý có truy vết; không trộn vector khác model.

**Nhánh thay thế và ngoại lệ**

- Đổi embedding: cần collection/chỉ mục mới và kế hoạch lập lại.
- Tác vụ chạy lại: không công bố trùng phiên bản hoặc tạo hiệu ứng lặp.

**Tiêu chí chấp nhận AI-AC-05:** Đổi model trả lời không tự sửa chứng cứ; đổi embedding không dùng lẫn không gian vector cũ.

## 7. Tích hợp liên phân hệ

| Phân hệ liên quan | Hợp đồng nghiệp vụ và trách nhiệm dữ liệu |
| --- | --- |
| Documents / Knowledge | Nhận nguồn được phép đọc và thay đổi phiên bản/quyền; ranh giới tích hợp đích cần xác nhận. |
| Discuss / Helpdesk | Có thể sử dụng gợi ý theo quyền; không tự gửi câu trả lời ra ngoài nếu chưa được yêu cầu. |
| Dashboard | Cung cấp trạng thái xử lý và chỉ số sử dụng đã giới hạn dữ liệu nhạy cảm. |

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

- Kiểm tra nguồn không đủ căn cứ, mâu thuẫn, mất quyền, đã thay thế và có nội dung prompt injection.
- Đo riêng thời gian parse, embedding, truy xuất và sinh câu trả lời; không áp SLA API thông thường cho toàn bộ lượt sinh AI.

## 9. Giả định, giới hạn và điểm cần chốt

- Qwen 2.5 và model embedding phải cấu hình theo tài nguyên thực tế; không áp yêu cầu 3B của Cronks vào ERP.
- Chất lượng ngữ nghĩa cần bộ câu hỏi nghiệp vụ có nguồn chuẩn; ngưỡng do chủ nghiệp vụ duyệt.
- OCR, khôi phục LaTeX và suy luận toàn bộ đồ thị ở quy mô lớn cần phạm vi và tài nguyên riêng.
- Các ngưỡng, biểu mẫu, chính sách và phân quyền chi tiết cần chủ nghiệp vụ phê duyệt trước khi triển khai hoặc nghiệm thu.
- Các yêu cầu cần đối chiếu quy định chuyên ngành hoặc nhà cung cấp phải được xác nhận riêng; tài liệu này không xác nhận tuân thủ pháp lý hay chứng nhận tích hợp.

## 10. Điều kiện hoàn thành bộ yêu cầu

- Chủ nghiệp vụ duyệt 7 main flow (5 nghiệp vụ và 2 AI), các nhánh lỗi và các mã AI-AC tương ứng.
- Thiết kế màn hình, API và dữ liệu phải truy vết về mã FR/MF; các trường hợp chưa hỗ trợ được ghi nhận rõ.
- Nghiệm thu phải có dữ liệu mẫu, kết quả mong đợi, bằng chứng phân quyền, chống trùng và xử lý lỗi; mô tả yêu cầu không thay thế bằng chứng kiểm thử.

<!-- ERP_AI_AUDIT_V2 -->

## 11. Phần mềm tham khảo, phạm vi và hiện trạng

**Phạm vi phải triển khai:** 5 luồng nghiệp vụ gốc với hợp đồng RQ-CORE ở mục 12 và đúng 2 chức năng AI tự build model ở mục 13; phải chạy end-to-end trên dữ liệu/nguồn có quyền, không chỉ CRUD. Các policy chưa chốt không được tự đặt để lấp chỗ trống.

**Hiện trạng 15/12/2026:** đã có mã quản lý nguồn/phiên bản, Markdown, queue, graph và RAG Qwen 2.5 tại [routes](Routes/web.php), [services](Services), [jobs](Jobs). Chưa có bằng chứng hai task reranker/verifier đã được sinh viên huấn luyện; cấu hình URL hiện chưa chứng minh đã khóa API ngoài. Đây là các yêu cầu mới, chưa được tính là hoàn thành. Có [tính năng mẫu có chú thích](Examples/README.md) riêng tại `/modules/ai/examples`: validator cấu trúc citation, bản nháp/revision/queue/audit, không thay learned reranker hoặc verifier.

| Yêu cầu / luồng nền | Phần mềm và dẫn chứng cụ thể | Cách sử dụng và giới hạn |
| --- | --- | --- |
| AI-FR-01 / AI-MF-01 | [ODOO-AGENT: Odoo 19 AI — AI agents](https://www.odoo.com/documentation/19.0/applications/productivity/ai/agents.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-01 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| AI-FR-02 / AI-MF-02 | [ODOO-AGENT: Odoo 19 AI — AI agents](https://www.odoo.com/documentation/19.0/applications/productivity/ai/agents.html); [AZURE-RANK: Azure AI Search / Foundry IQ — Semantic ranking overview](https://learn.microsoft.com/en-us/azure/search/semantic-ranking) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-02 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| AI-FR-03 / AI-MF-03 | [AZURE-GROUND: Azure AI Content Safety — Groundedness detection](https://learn.microsoft.com/en-us/azure/ai-services/content-safety/concepts/groundedness) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-03 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| AI-FR-04 / AI-MF-04 | [GRAPHRAG: Microsoft GraphRAG — Indexing overview](https://microsoft.github.io/graphrag//index/overview/) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-04 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| AI-FR-05 / AI-MF-05 | [ODOO-AGENT: Odoo 19 AI — AI agents](https://www.odoo.com/documentation/19.0/applications/productivity/ai/agents.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-05 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |

**Các điểm phải có xác nhận G0:** Tập nguồn có quyền, taxonomy/merge entity và duyệt cạnh, parser limitations, model registry, threshold từ chối, runtime endpoint allowlist/network và bộ câu hỏi chuẩn. Không tự công bố chuẩn trích dẫn hay cấm egress đã đạt khi chưa có bằng chứng.

Nguồn/cảnh báo vòng đời được quản lý tại [REFERENCE_SOURCES.md](../../REFERENCE_SOURCES.md). Các nguồn chỉ là mục lục không được dùng làm bằng chứng cho approval, công thức hoặc chính sách chi tiết. Với phần chuyển thể từ phần mềm khác, chỉ kế thừa hành vi đã nêu, không tuyên bố target giống toàn bộ sản phẩm.

## 12. RQ nghiệp vụ làm rõ độ sâu triển khai

Mỗi dòng là hợp đồng bổ sung bắt buộc cho MF tương ứng. Dữ liệu/khóa/version phải có trong thiết kế; mẫu số dưới đây là dữ liệu kiểm tra, không phải định mức doanh nghiệp. Áp dụng transaction, idempotency, ACL và audit theo hướng dẫn custom.

| Mã RQ / main flow | Input và đối tượng cần thiết kế | Ràng buộc và logic phải hiện thực | Tình huống nghiệm thu bổ sung |
| --- | --- | --- | --- |
| AI-RQ-CORE-01 / AI-MF-01 | File/version, sha256, parser offsets, page/chunk IDs và ACL. | Chỉ index text hợp lệ; parser warnings giữ nguyên; snapshot embedding model/dimension. | Tài liệu nhiều cột/scan lỗi không được coi text hỏng là chứng cứ đúng; reindex không trộn vector spaces. |
| AI-RQ-CORE-02 / AI-MF-02 | Query, user scope, retrieval cutoff, ranked chunks và Qwen checkpoint. | ACL trước retrieval/rerank; giữ source IDs; RAG trả lời nền có job state. | Không có nguồn đúng phải từ chối; hai nguồn khác phiên bản không được trộn thành kết luận chắc chắn. |
| AI-RQ-CORE-03 / AI-MF-03 | Claim, citation chunk/version/page/span và quyền hiện tại. | Citation tồn tại chưa đủ: phải hỗ trợ claim; mở nguồn kiểm tra lại quyền. | Citation thật nhưng chứa số khác phải bị verifier chặn; thu hồi quyền làm mất khả năng mở nguồn. |
| AI-RQ-CORE-04 / AI-MF-04 | Entity/edge, source chunk, version, confidence và review status. | Tách cạnh trích tự động/cạnh duyệt; provenance bắt buộc, xóa nguồn vô hiệu cạnh. | Hai thực thể gần tên không tự nhập thành một; cạnh không có nguồn không được dùng như sự thật. |
| AI-RQ-CORE-05 / AI-MF-05 | Model registry, endpoint allowlist, jobs, retry token và metrics. | Chỉ endpoint nhóm tự vận hành; deny egress, không cloud fallback; retry chống trùng. | Tắt Internet vẫn hỏi đáp/lập chỉ mục/verify được; URL bên ngoài và redirect ra ngoài phải bị chặn. |

Không đạt nếu chỉ có tạo/sửa/xóa bảng: phải trình diễn từng điều kiện trên, cập nhật trạng thái và tích hợp với hồ sơ nguồn thực; chỗ tích hợp chưa có phải ghi pending và không tự đánh dấu thành công bằng mock. Mock chỉ dùng ở kiểm thử hợp đồng, không dùng để tuyên bố end-to-end hoàn tất.

## 13. Hai chức năng AI bắt buộc do sinh viên tự build model

Áp dụng toàn bộ [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md): tự huấn luyện/fine-tune tham số, có checkpoint, hai baseline, hai ablation, data split chống leakage, metric/slices/CI, 30 ca tích hợp cho mỗi chức năng và vận hành nội bộ. Các ngưỡng là yêu cầu đề bài chưa có kết quả đo; chỉ được điều chỉnh qua G0 trước train.

### 13.1. AI-AI-01 — Rerank bằng model học trên truy vấn–đoạn chứng cứ ERP

- **Yêu cầu chức năng:** AI-FR-06; main flow AI-MF-06; nghiệm thu AI-AC-06.
- **Phần mềm và dẫn chứng:** [AZURE-RANK: Azure AI Search / Foundry IQ — Semantic ranking overview](https://learn.microsoft.com/en-us/azure/search/semantic-ranking); [ODOO-AGENT: Odoo 19 AI — AI agents](https://www.odoo.com/documentation/19.0/applications/productivity/ai/agents.html).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| AI-AI-01-RQ-01 — Dữ liệu và nhãn | **Input:** Query, candidate chunks có quyền từ hybrid retrieval, document/version/page; tập nhãn gồm câu hỏi nhiều bước. **Target/ground truth:** Relevance 0/1/2 do người gán, hard negatives trùng thuật ngữ/sai phiên bản; có query không có chứng cứ. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| AI-AI-01-RQ-02 — Model phải tự học | Fine-tune cross-encoder hoặc Qwen 2.5 adapter cho pairwise/listwise ranking; lưu checkpoint/feature/tokenizer version. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| AI-AI-01-RQ-03 — Quy mô và split | Sàn: 500 contexts, 2.000 candidates, 5.000 cặp có nhãn, 100 contexts test và ≥30% hard negatives. Group split theo nguồn query/context và thực thể; recommendation dùng chronological holdout theo user/session; không để cùng giao dịch/tài liệu/paraphrase xuất hiện ở hai tập. Đánh giá thêm cold-start/no-match; công bố candidate pool. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| AI-AI-01-RQ-04 — Output và giải thích | Top-k chunk scores, provenance bất biến và cờ thiếu nguồn; dùng cho bước trả lời Qwen 2.5 nội bộ. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| AI-AI-01-RQ-05 — Độ khó bắt buộc | PDF nhiều cột; công thức parse lỗi; nguồn mới thay; chunk bị thu hồi quyền; câu hỏi cần nhiều nguồn. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| AI-AI-01-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: BM25 + frozen bge-m3/RRF và cùng backbone chưa fine-tune. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| AI-AI-01-RQ-07 — Chất lượng định lượng | Nhóm metric **Ranking / semantic search**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| AI-AI-01-RQ-08 — Gắn vào nghiệp vụ | AI-MF-02/03: rerank sau ACL và trước Qwen; không để model tự sinh/chọn citation ID ngoài candidate. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| AI-AI-01-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| AI-AI-01-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ AI-FR-06 → AI-MF-06 → AI-AC-06 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### AI-MF-06 — Rerank bằng model học trên truy vấn–đoạn chứng cứ ERP

- **Tác nhân chính:** Người dùng có quyền nguồn, chủ bộ tài liệu và quản trị model trong phạm vi được cấp; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại AI-MF-02/03; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** AI-FR-06, toàn bộ AI-AI-01-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Query, candidate chunks có quyền từ hybrid retrieval, document/version/page.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Relevance 0/1/2 do người gán, hard negatives trùng thuật ngữ/sai phiên bản; có query không có chứng cứ.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Fine-tune cross-encoder hoặc Qwen 2.5 adapter cho pairwise/listwise ranking; lưu checkpoint/feature/tokenizer version.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Top-k chunk scores, provenance bất biến và cờ thiếu nguồn; dùng cho bước trả lời Qwen 2.5 nội bộ; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: AI-MF-02/03: rerank sau ACL và trước Qwen; không để model tự sinh/chọn citation ID ngoài candidate.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** PDF nhiều cột; công thức parse lỗi; nguồn mới thay; chunk bị thu hồi quyền; câu hỏi cần nhiều nguồn; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận AI-AC-06:** đáp ứng mười RQ của AI-AI-01, ngưỡng nhóm Ranking / semantic search đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.

### 13.2. AI-AI-02 — Kiểm chứng claim–nguồn và quyết định từ chối trả lời

- **Yêu cầu chức năng:** AI-FR-07; main flow AI-MF-07; nghiệm thu AI-AC-07.
- **Phần mềm và dẫn chứng:** [AZURE-GROUND: Azure AI Content Safety — Groundedness detection](https://learn.microsoft.com/en-us/azure/ai-services/content-safety/concepts/groundedness); [ODOO-AGENT: Odoo 19 AI — AI agents](https://www.odoo.com/documentation/19.0/applications/productivity/ai/agents.html).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| AI-AI-02-RQ-01 — Dữ liệu và nhãn | **Input:** Câu hỏi, câu trả lời nháp Qwen 2.5, từng factual claim và các đoạn trích có quyền/phiên bản hiện hành. **Target/ground truth:** Supported / contradicted / insufficient-evidence do người gán; nhãn answerable/no-answer và span hỗ trợ. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| AI-AI-02-RQ-02 — Model phải tự học | Fine-tune NLI/claim verifier hoặc Qwen 2.5 adapter riêng; aggregation deterministic chỉ công bố khi đủ ngưỡng. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| AI-AI-02-RQ-03 — Quy mô và split | Sàn: 2.000 đối tượng độc lập; phân bố lớp và positive/test tối thiểu theo DATA-04. Group theo đối tượng nguồn; task có kết quả tương lai phải split theo thời gian và đủ horizon, loại/censor mẫu chưa đủ quan sát; report rare/unknown/cold-start slices. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| AI-AI-02-RQ-04 — Output và giải thích | Nhãn và confidence từng claim, citation spans, quyết định trả lời/chỉnh nháp/từ chối và lý do. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| AI-AI-02-RQ-05 — Độ khó bắt buộc | Hai nguồn mâu thuẫn; số tiền/ngày sai nhỏ; không có nguồn; prompt injection; citation thật nhưng không chứng minh claim; quyền vừa bị thu hồi. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| AI-AI-02-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Lexical overlap/rule kiểm citation và model nền chưa fine-tune. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| AI-AI-02-RQ-07 — Chất lượng định lượng | Nhóm metric **Classification**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| AI-AI-02-RQ-08 — Gắn vào nghiệp vụ | AI-MF-02/03: verifier chạy nội bộ, trích dẫn phải mở đúng nguồn; không gọi dịch vụ Azure hay LLM judge bên ngoài. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| AI-AI-02-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| AI-AI-02-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ AI-FR-07 → AI-MF-07 → AI-AC-07 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### AI-MF-07 — Kiểm chứng claim–nguồn và quyết định từ chối trả lời

- **Tác nhân chính:** Người dùng có quyền nguồn, chủ bộ tài liệu và quản trị model trong phạm vi được cấp; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại AI-MF-02/03; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** AI-FR-07, toàn bộ AI-AI-02-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Câu hỏi, câu trả lời nháp Qwen 2.5, từng factual claim và các đoạn trích có quyền/phiên bản hiện hành.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Supported / contradicted / insufficient-evidence do người gán; nhãn answerable/no-answer và span hỗ trợ.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Fine-tune NLI/claim verifier hoặc Qwen 2.5 adapter riêng; aggregation deterministic chỉ công bố khi đủ ngưỡng.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Nhãn và confidence từng claim, citation spans, quyết định trả lời/chỉnh nháp/từ chối và lý do; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: AI-MF-02/03: verifier chạy nội bộ, trích dẫn phải mở đúng nguồn; không gọi dịch vụ Azure hay LLM judge bên ngoài.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Hai nguồn mâu thuẫn; số tiền/ngày sai nhỏ; không có nguồn; prompt injection; citation thật nhưng không chứng minh claim; quyền vừa bị thu hồi; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận AI-AC-07:** đáp ứng mười RQ của AI-AI-02, ngưỡng nhóm Classification đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.

**AI-LOCAL bắt buộc:** cả parse/OCR, embedding, rerank, Qwen 2.5, claim verifier, train/evaluate và nhánh lỗi/retry đều không gọi API bên thứ ba. Nộp allowlist đích, cấu hình deny-egress và network trace khi mất Internet theo LOCAL-01..03; chỉ fake HTTP hoặc cấu hình `OLLAMA_NO_CLOUD` chưa đủ chứng minh.
