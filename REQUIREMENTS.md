# Bộ yêu cầu nghiệp vụ ERP.Core

> **BẮT BUỘC ĐỌC TRƯỚC KHI LÀM:** [Hướng dẫn kỹ thuật custom ERP.Core](CUSTOMIZATION_GUIDE.md). Mọi thành viên phải đọc, khai báo thay đổi và xác nhận trong PR trước khi code. **Chỉ Leader team được push/commit tích hợp, merge và phát hành trên repository gốc; thành viên làm trên fork riêng.**

Ngày lập: 14/12/2026. Rà soát: 15/12/2026. Phiên bản 2.0. Trạng thái: dự thảo để chủ nghiệp vụ xem xét và xác nhận.

Bộ tài liệu gồm 24 phân hệ, tổng cộng **168 main flow: 120 luồng nghiệp vụ và 48 luồng AI**. Mỗi phân hệ có **7 main flow và 2 chức năng AI bắt buộc do sinh viên tự huấn luyện model**; 120 RQ-CORE và 480 RQ-AI làm rõ độ sâu triển khai. Mỗi phân hệ có file REQUIREMENTS.md riêng trong thư mục Modules tương ứng.

## Tài liệu bắt buộc và tiêu chuẩn chống làm bài quá cơ bản

1. [Hướng dẫn kỹ thuật custom](CUSTOMIZATION_GUIDE.md): khai báo, code, quyền và chỉ Leader tích hợp repo gốc.
2. [Chuẩn AI tự build model](AI_REQUIREMENTS_STANDARD.md): dataset/nhãn/split, pipeline train, checkpoints, hai baseline, hai ablation, metric/slices/CI, 30 ca tích hợp mỗi chức năng và cổng G0–G4.
3. [Phần mềm và dẫn chứng chính thức](REFERENCE_SOURCES.md): nguồn cho 5 luồng nền và từng chức năng AI, phân biệt bằng chứng trực tiếp, chuyển thể và policy chưa chốt; có cảnh báo preview/deprecated.
4. [Rà soát hiện trạng và phần phải triển khai](IMPLEMENTATION_AUDIT.md): yêu cầu mới không phải tính năng đã hoàn thành.

Mỗi phân hệ phải đọc **mục 11–13** trong bộ riêng: phần mềm/dẫn chứng và giới hạn → hợp đồng RQ-CORE → hai task AI cùng dữ liệu, nhãn, model phải học, ca khó và AC. CRUD, prompt, notebook demo hoặc model tải sẵn nguyên trạng không đủ nghiệm thu. Các ngưỡng dữ liệu/chất lượng là tiêu chuẩn đề bài, chưa phải kết quả đo; thay đổi phải được chốt từ G0 trước train.

**Module AI không được gọi API bên thứ ba**, bao gồm inference, embedding, OCR, rerank, verifier, judge, telemetry và fallback. Dịch vụ model do nhóm tự vận hành trong Docker được phép. Nghiệm thu phải chạy khi Internet bị chặn và có network trace/allowlist theo LOCAL-01..03.

**Không tự nghĩ nghiệp vụ:** phần mềm tham khảo chỉ chứng minh hành vi được nêu, không chứng minh mọi tuyến duyệt, thuế, công thức hay mốc thời gian. Policy chưa có căn cứ phải được chủ nghiệp vụ xác nhận ở G0 trước code; không hard-code để lấp chỗ trống. Phiếu Cronks chỉ tham khảo cấu trúc, không làm nguồn nghiệp vụ ERP.

**[Code mẫu cho 24 module](STUDENT_EXAMPLES.md):** tham khảo trước khi code; mỗi phân hệ có README/Workflow/fixtures/AI contract riêng. Mẫu kỹ thuật trong `training_*` không thay các RQ, checkpoint và nghiệm thu của phân hệ.

## Căn cứ và phạm vi

- [Đặc tả ERP.Core](đặc-tả-kiến-trúc-ngữ-cảnh-dự-án-erp-core.md): mục 4 xác định 24 phân hệ; mục 5–7 xác định yêu cầu lõi, phân quyền và kiến trúc.
- [Phiếu đăng ký Phieu_SP27SE047.docx](/Users/chiennguyen/Downloads/Phieu_SP27SE047.docx): dùng cấu trúc mục 3.2(c) chức năng, 3.2(d) phi chức năng và 3.2(f) đầu ra làm tài liệu tham khảo.
- Phạm vi nghiệp vụ là 24 phân hệ ERP. Phiếu Cronks được tham khảo về cấu trúc và tính nhất quán; các luồng game/IoT và stack trong phiếu không được chuyển thành yêu cầu ERP.
- Đây là tài liệu yêu cầu; không phải danh sách tính năng đã hoàn thành hoặc cam kết nghiệm thu.

## Mục lục phân hệ

| STT | Phân hệ | Module | Main flow | Tài liệu |
| --- | --- | --- | --- | --- |
| 1 | Kế toán | Accounting | 7 | [Mở bộ yêu cầu](Modules/Accounting/REQUIREMENTS.md) |
| 2 | Kiến thức | Knowledge | 7 | [Mở bộ yêu cầu](Modules/Knowledge/REQUIREMENTS.md) |
| 3 | Ký tên | Sign | 7 | [Mở bộ yêu cầu](Modules/Sign/REQUIREMENTS.md) |
| 4 | Quản trị quan hệ khách hàng | CRM | 7 | [Mở bộ yêu cầu](Modules/CRM/REQUIREMENTS.md) |
| 5 | Tùy biến biểu mẫu và quy trình | Studio | 7 | [Mở bộ yêu cầu](Modules/Studio/REQUIREMENTS.md) |
| 6 | Gói đăng ký | Subscriptions | 7 | [Mở bộ yêu cầu](Modules/Subscriptions/REQUIREMENTS.md) |
| 7 | Trợ lý AI | AI | 7 | [Mở bộ yêu cầu](Modules/AI/REQUIREMENTS.md) |
| 8 | Điểm bán hàng | POS | 7 | [Mở bộ yêu cầu](Modules/POS/REQUIREMENTS.md) |
| 9 | Thảo luận nội bộ | Discuss | 7 | [Mở bộ yêu cầu](Modules/Discuss/REQUIREMENTS.md) |
| 10 | Quản lý tài liệu | Documents | 7 | [Mở bộ yêu cầu](Modules/Documents/REQUIREMENTS.md) |
| 11 | Dự án | Project | 7 | [Mở bộ yêu cầu](Modules/Project/REQUIREMENTS.md) |
| 12 | Bảng chấm công | Timesheets | 7 | [Mở bộ yêu cầu](Modules/Timesheets/REQUIREMENTS.md) |
| 13 | Hóa đơn | Invoicing | 7 | [Mở bộ yêu cầu](Modules/Invoicing/REQUIREMENTS.md) |
| 14 | Kế hoạch | Planning | 7 | [Mở bộ yêu cầu](Modules/Planning/REQUIREMENTS.md) |
| 15 | Hỗ trợ khách hàng | Helpdesk | 7 | [Mở bộ yêu cầu](Modules/Helpdesk/REQUIREMENTS.md) |
| 16 | Thương mại điện tử | Ecommerce | 7 | [Mở bộ yêu cầu](Modules/Ecommerce/REQUIREMENTS.md) |
| 17 | Trang web | Website | 7 | [Mở bộ yêu cầu](Modules/Website/REQUIREMENTS.md) |
| 18 | Marketing qua email | EmailMarketing | 7 | [Mở bộ yêu cầu](Modules/EmailMarketing/REQUIREMENTS.md) |
| 19 | Mua hàng | Purchase | 7 | [Mở bộ yêu cầu](Modules/Purchase/REQUIREMENTS.md) |
| 20 | Tồn kho | Inventory | 7 | [Mở bộ yêu cầu](Modules/Inventory/REQUIREMENTS.md) |
| 21 | Sản xuất | Manufacturing | 7 | [Mở bộ yêu cầu](Modules/Manufacturing/REQUIREMENTS.md) |
| 22 | Bán hàng | Sales | 7 | [Mở bộ yêu cầu](Modules/Sales/REQUIREMENTS.md) |
| 23 | Nhân sự | Employees | 7 | [Mở bộ yêu cầu](Modules/Employees/REQUIREMENTS.md) |
| 24 | Báo cáo tổng quan | Dashboard | 7 | [Mở bộ yêu cầu](Modules/Dashboard/REQUIREMENTS.md) |

## Quy ước đọc và sử dụng

- FR là yêu cầu chức năng; MF là main flow; AC là tiêu chí chấp nhận. Mã dùng tiền tố riêng để truy vết giữa thiết kế, API và kiểm thử.
- Mỗi main flow có tác nhân, kích hoạt, tiền điều kiện, ít nhất 5 bước chính, hậu điều kiện, nhánh lỗi và tiêu chí chấp nhận.
- Quyền phải áp dụng ở cấp hồ sơ và đơn vị, không chỉ ẩn nút hoặc icon trên launcher.
- Nguồn và giới hạn tại mục 11/13 có ưu tiên khi diễn giải luồng: thuật ngữ/trạng thái nội bộ hoặc policy chưa được chứng minh phải chốt G0. Không coi mô tả dự thảo là cho phép tự đặt nghiệp vụ. Chủ nghiệp vụ cần chốt biểu mẫu, quy tắc duyệt, ngưỡng và chính sách trước khi phát triển.
- Mục tiêu 90% API trong 5 giây với 100 người dùng đồng thời được đề xuất tham khảo phiếu; cần cấu hình, bộ dữ liệu và kịch bản tải đã thống nhất để đo.
- Dữ liệu hiển thị theo múi giờ doanh nghiệp; tiền tệ, số lượng và giờ công phải có đơn vị và quy tắc làm tròn.
- Các kết nối thanh toán, thuế, hóa đơn điện tử, chữ ký số và email phải được xác nhận bằng hợp đồng tích hợp và môi trường kiểm thử tương ứng.

## Ranh giới dữ liệu dùng chung

| Miền dữ liệu | Phân hệ giữ dữ liệu gốc | Bên sử dụng tiêu biểu |
| --- | --- | --- |
| Khách hàng/cơ hội | CRM | Sales, Helpdesk, EmailMarketing |
| Đơn bán và báo giá | Sales | POS, Ecommerce, Invoicing |
| Số lượng kho, đặt giữ, lô/serial | Inventory | Sales, Purchase, POS, Ecommerce, Manufacturing |
| Hóa đơn và phân bổ thanh toán | Invoicing | Accounting, Sales, Purchase, Subscriptions |
| Bút toán và kỳ kế toán | Accounting | Dashboard, Invoicing |
| Hồ sơ nhân viên | Employees | Planning, Timesheets, Project |
| Giờ công thực tế | Timesheets | Project, Invoicing |
| Tệp gốc, phiên bản và quyền tài liệu | Documents | AI, Knowledge, Sign, Discuss |
| Chỉ mục truy xuất và hội thoại | AI | Nguồn có quyền từ Documents/Knowledge |

Việc tích hợp Documents–AI là yêu cầu đích; module AI hiện có kho tài liệu riêng. Không mặc định hai kho đã được hợp nhất. Hệ thống phải dùng mã nguồn/phiên bản và quyền nhất quán trước khi tích hợp.

## Tình huống nghiệm thu xuyên phân hệ

1. CRM xác minh khách hàng, chốt cơ hội và bàn giao Sales; không tạo khách hàng trùng.
2. Sales xác nhận đơn → Inventory đặt giữ/xuất kho → Invoicing phát hành hóa đơn → Accounting ghi nhận bút toán; gửi lại sự kiện không tạo chứng từ trùng.
3. Purchase xác nhận đơn → Inventory nhận hàng → Invoicing ghi nhận hóa đơn nhà cung cấp → Accounting xử lý công nợ; sai lệch số lượng/giá phải được đối soát.
4. Project nhận công việc → Planning bố trí nguồn lực → Timesheets duyệt giờ thực tế → Invoicing lập phần có thể thu phí theo hợp đồng.
5. Documents công bố phiên bản → AI lập chỉ mục theo quyền → người dùng hỏi đáp có trích dẫn → thay/xóa nguồn phải cập nhật trạng thái trích dẫn.
6. Dashboard tổng hợp dữ liệu từ các module đang bật theo quyền; không làm lộ dữ liệu qua biểu đồ, drill-down, cache hoặc bản xuất.

<!-- AI_MATRIX_V2 -->

## Ma trận 48 chức năng AI bắt buộc

Chi tiết nguồn/model/dữ liệu/metric nằm trong mục 13 của từng bộ. Hai cột là hai task được huấn luyện và đánh giá riêng; không yêu cầu 48 LLM nền khác nhau.

| Phân hệ | Chức năng AI 01 | Chức năng AI 02 | Bộ yêu cầu |
| --- | --- | --- | --- |
| Accounting | Xếp hạng phương án đối soát ngân hàng | Dự báo dòng tiền theo đơn vị và kịch bản | [Chi tiết](Modules/Accounting/REQUIREMENTS.md#13-hai-chức-năng-ai-bắt-buộc-do-sinh-viên-tự-build-model) |
| Knowledge | Tìm tri thức theo câu hỏi có phiên bản và quyền | Tạo đề xuất bài tri thức từ hồ sơ đã giải quyết | [Chi tiết](Modules/Knowledge/REQUIREMENTS.md#13-hai-chức-năng-ai-bắt-buộc-do-sinh-viên-tự-build-model) |
| Sign | Trích điều khoản và thông tin quan trọng trước ký | Đánh dấu sai khác điều khoản so với playbook đã duyệt | [Chi tiết](Modules/Sign/REQUIREMENTS.md#13-hai-chức-năng-ai-bắt-buộc-do-sinh-viên-tự-build-model) |
| CRM | Chấm xác suất chuyển đổi lead theo snapshot | Phát hiện lead/khách trùng có sai khác thông tin | [Chi tiết](Modules/CRM/REQUIREMENTS.md#13-hai-chức-năng-ai-bắt-buộc-do-sinh-viên-tự-build-model) |
| Studio | Chuyển mô tả tùy biến thành schema/DSL an toàn | Gợi ý giá trị trường có kiểu từ ngữ cảnh hồ sơ | [Chi tiết](Modules/Studio/REQUIREMENTS.md#13-hai-chức-năng-ai-bắt-buộc-do-sinh-viên-tự-build-model) |
| Subscriptions | Dự đoán nguy cơ không gia hạn theo cửa sổ | Xếp hạng gói nâng cấp phù hợp lịch sử sử dụng | [Chi tiết](Modules/Subscriptions/REQUIREMENTS.md#13-hai-chức-năng-ai-bắt-buộc-do-sinh-viên-tự-build-model) |
| AI | Rerank bằng model học trên truy vấn–đoạn chứng cứ ERP | Kiểm chứng claim–nguồn và quyết định từ chối trả lời | [Chi tiết](Modules/AI/REQUIREMENTS.md#13-hai-chức-năng-ai-bắt-buộc-do-sinh-viên-tự-build-model) |
| POS | Gợi ý bổ sung giỏ hàng tại quầy | Tóm tắt sản phẩm có ràng buộc số liệu tại quầy | [Chi tiết](Modules/POS/REQUIREMENTS.md#13-hai-chức-năng-ai-bắt-buộc-do-sinh-viên-tự-build-model) |
| Discuss | Tóm tắt luồng thảo luận có trích dẫn tin nhắn | Trích hành động, người nhận và thời hạn từ hội thoại | [Chi tiết](Modules/Discuss/REQUIREMENTS.md#13-hai-chức-năng-ai-bắt-buộc-do-sinh-viên-tự-build-model) |
| Documents | Phân loại tài liệu và đề xuất vị trí trong cây thư mục | Trích metadata có schema theo loại tài liệu | [Chi tiết](Modules/Documents/REQUIREMENTS.md#13-hai-chức-năng-ai-bắt-buộc-do-sinh-viên-tự-build-model) |
| Project | Đề xuất phân rã WBS có cấu trúc và truy vết phạm vi | Nhận diện rủi ro tiến độ từ snapshot dự án | [Chi tiết](Modules/Project/REQUIREMENTS.md#13-hai-chức-năng-ai-bắt-buộc-do-sinh-viên-tự-build-model) |
| Timesheets | Gợi ý công việc cho bản ghi giờ nháp | Sinh mô tả công việc khách hàng từ log có nguồn | [Chi tiết](Modules/Timesheets/REQUIREMENTS.md#13-hai-chức-năng-ai-bắt-buộc-do-sinh-viên-tự-build-model) |
| Invoicing | Trích xuất hóa đơn nhiều mẫu và nhiều dòng | Dự đoán chậm thanh toán theo hóa đơn | [Chi tiết](Modules/Invoicing/REQUIREMENTS.md#13-hai-chức-năng-ai-bắt-buộc-do-sinh-viên-tự-build-model) |
| Planning | Ước lượng thời lượng công việc trước khi xếp lịch | Xếp hạng nguồn lực hợp lệ cho công việc | [Chi tiết](Modules/Planning/REQUIREMENTS.md#13-hai-chức-năng-ai-bắt-buộc-do-sinh-viên-tự-build-model) |
| Helpdesk | Phân loại ticket đa nhãn và đề nghị hàng đợi | Truy xuất lời giải/tài liệu phù hợp ticket | [Chi tiết](Modules/Helpdesk/REQUIREMENTS.md#13-hai-chức-năng-ai-bắt-buộc-do-sinh-viên-tự-build-model) |
| Ecommerce | Tìm sản phẩm theo ý nghĩa và điều kiện mua | Gợi ý sản phẩm cá nhân hóa theo phiên/khách | [Chi tiết](Modules/Ecommerce/REQUIREMENTS.md#13-hai-chức-năng-ai-bắt-buộc-do-sinh-viên-tự-build-model) |
| Website | Tìm nội dung website theo ý nghĩa và trạng thái công bố | Soạn nội dung trang theo brief và nguồn được duyệt | [Chi tiết](Modules/Website/REQUIREMENTS.md#13-hai-chức-năng-ai-bắt-buộc-do-sinh-viên-tự-build-model) |
| EmailMarketing | Gợi ý khung giờ gửi từ lịch sử tương tác | Soạn email cá nhân hóa có ràng buộc nguồn và consent | [Chi tiết](Modules/EmailMarketing/REQUIREMENTS.md#13-hai-chức-năng-ai-bắt-buộc-do-sinh-viên-tự-build-model) |
| Purchase | Dự báo trễ giao theo dòng đơn mua | Ghép dòng hóa đơn với dòng PO/phiếu nhận | [Chi tiết](Modules/Purchase/REQUIREMENTS.md#13-hai-chức-năng-ai-bắt-buộc-do-sinh-viên-tự-build-model) |
| Inventory | Dự báo nhu cầu đa SKU/kho có khoảng bất định | Phát hiện bất thường luân chuyển và điều chỉnh tồn | [Chi tiết](Modules/Inventory/REQUIREMENTS.md#13-hai-chức-năng-ai-bắt-buộc-do-sinh-viên-tự-build-model) |
| Manufacturing | Phát hiện lỗi ngoại quan từ ảnh kiểm tra thành phẩm | Dự báo thời lượng công đoạn và ảnh hưởng chi phí | [Chi tiết](Modules/Manufacturing/REQUIREMENTS.md#13-hai-chức-năng-ai-bắt-buộc-do-sinh-viên-tự-build-model) |
| Sales | Dự báo doanh thu theo pipeline và kỳ | Gợi ý bán kèm theo ngữ cảnh báo giá | [Chi tiết](Modules/Sales/REQUIREMENTS.md#13-hai-chức-năng-ai-bắt-buộc-do-sinh-viên-tự-build-model) |
| Employees | Trích và chuẩn hóa kỹ năng từ hồ sơ có consent | Gợi ý đào tạo theo kỹ năng còn thiếu | [Chi tiết](Modules/Employees/REQUIREMENTS.md#13-hai-chức-năng-ai-bắt-buộc-do-sinh-viên-tự-build-model) |
| Dashboard | Dự báo KPI có phân cấp và khoảng tin cậy | Phát hiện và giải thích bất thường KPI | [Chi tiết](Modules/Dashboard/REQUIREMENTS.md#13-hai-chức-năng-ai-bắt-buộc-do-sinh-viên-tự-build-model) |
