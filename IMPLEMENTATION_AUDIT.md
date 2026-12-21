# ERP.Core — Rà soát yêu cầu và hiện trạng triển khai

Rà soát mã nguồn ngày 15/12/2026. Rà soát đặc tả kèm triển khai vùng thực hành và kiểm tra runtime mẫu trên Docker/MySQL. Kết quả này **không chứng nhận đầy đủ nghiệp vụ hoặc chất lượng model AI**; xem [hướng dẫn và phạm vi mẫu](STUDENT_EXAMPLES.md).

## 1. Kết quả rà soát tài liệu

- 24 bộ yêu cầu riêng; mỗi bộ giữ 5 luồng nghiệp vụ và bổ sung 2 luồng AI: 168 main flow.
- 48 task AI có nguồn phần mềm cụ thể, input/target, model phải học, baseline, ca khó, tích hợp và AC.
- 120 hợp đồng RQ-CORE làm rõ dữ liệu, invariant, đồng thời và ca nghiệm thu; 480 RQ-AI cùng chuẩn chung làm rõ phần tự huấn luyện và đánh giá.
- Mọi bộ có mục 11 phân biệt căn cứ, policy chưa chốt và hiện trạng; mục 12 làm rõ nghiệp vụ; mục 13 đặc tả hai AI.
- Quy mô và ngưỡng trong [chuẩn AI](AI_REQUIREMENTS_STANDARD.md) là yêu cầu đề bài; không phải số liệu thực nghiệm đã đạt.
- [Nguồn tham khảo](REFERENCE_SOURCES.md) ghi rõ tài liệu chính thức, mục lục chỉ chứng minh phạm vi, chức năng chuyển thể và các cảnh báo preview/deprecated. Không dùng phiếu Cronks làm bằng chứng nghiệp vụ ERP.

## 2. Những gì mã nguồn hiện có và phần còn phải làm

| Nhóm | Bằng chứng trong workspace | Kết luận và phần phải triển khai |
| --- | --- | --- |
| Lõi module | [scanner](app/Providers/ModuleServiceProvider.php), [registry](app/Services/ModuleRegistry.php), [middleware](app/Http/Middleware/EnsureModuleIsActive.php) | Có nạp module/metadata, cấu hình và bật/tắt runtime. Không chứng minh nghiệp vụ 24 phân hệ đã hoàn thành. |
| 23 phân hệ ngoài AI | `Modules/<TênModule>/Routes/web.php` nạp `ExampleRoutes`, `Examples/Workflow.php` chứa validator riêng và README có chú thích. | Có tạo/sửa bản nháp, revision/ACL/idempotency/audit và kiểm tra nền trong `training_*`. Chưa hoàn thành entity/chứng từ thật của 5 luồng hoặc hai model AI tự huấn luyện; các ví dụ không thay điều kiện nghiệm thu. |
| AI nguồn/RAG | [routes](Modules/AI/Routes/web.php), [CollectionController](Modules/AI/Http/Controllers/CollectionController.php), [services](Modules/AI/Services), [jobs](Modules/AI/Jobs) | Có mã quản lý collection/file/version, parse/Markdown, queue, graph và hỏi đáp Qwen 2.5 có nguồn. Chưa xác nhận mọi AC trong bản yêu cầu 2.0 bằng runtime. |
| AI tự build model | Trong module hiện chưa thấy pipeline train/evaluate/checkpoint học cho hai task mới. | Reranker tự huấn luyện và claim verifier là yêu cầu mới; cài Qwen/bge-m3 hoặc prompt/RAG có sẵn chưa đáp ứng. |
| API nội bộ | [Config/rag.php](Modules/AI/Config/rag.php), [Compose](docker-compose.yml) dùng Ollama và Qdrant nội bộ mặc định. | Điểm xuất phát phù hợp, chưa chứng minh không có đường gọi bên ngoài trong mọi cấu hình/nhánh lỗi. |
| URL model | [SettingsController](Modules/AI/Http/Controllers/SettingsController.php) validate URL HTTP/HTTPS; [Settings](Modules/AI/Services/Settings.php) đọc URL từ DB; [Ollama](Modules/AI/Services/Ollama.php) dùng URL đó. | Chưa có allowlist đích theo yêu cầu LOCAL. Phải chặn endpoint/redirect ngoài và kiểm tra service thuộc nhóm vận hành. |
| Mạng runtime | Compose chưa cung cấp bằng chứng deny-egress hoặc network trace cho toàn bộ đường xử lý. | Phải có network policy, offline run và trace/deny logs theo LOCAL-02/03; không tuyên bố đã cấm API ngoài chỉ vì có `OLLAMA_NO_CLOUD`. |
| Kiểm tra AI hiện hữu | [verify.php](Modules/AI/Tests/verify.php), [live.php](Modules/AI/Tests/live.php) | Hữu ích cho phạm vi script hiện tại; không thay dataset holdout, model evaluation, 30 ca/task hoặc kiểm chứng không gọi API ngoài. |

## 3. Bảng nhiệm vụ từng phân hệ

Các module đều có ví dụ trong vùng thực hành riêng; hai AI và toàn bộ nghiệp vụ ghi dưới đây vẫn là **phạm vi phải xây**, không phải đã hoàn thành từ validator mẫu. Đọc mục 11–13 trong bộ riêng để biết nguồn và giới hạn.

| Phân hệ | Nghiệp vụ phải hiện thực | Hai task AI phải huấn luyện |
| --- | --- | --- |
| Accounting | Bút toán, công nợ, chi trả, đối soát, khóa kỳ | Xếp hạng ghép ngân hàng; dự báo dòng tiền |
| Invoicing | Lập/phát hành/đối chiếu/thu/điều chỉnh hóa đơn | Trích header/dòng; dự đoán chậm trả |
| CRM | Lead, qualification, pipeline, hoạt động, bàn giao/merge | Lead conversion; duplicate matching |
| Sales | Báo giá, xác nhận, giao từng phần, hóa đơn, đổi/hủy | Dự báo doanh thu; gợi ý bán kèm báo giá |
| Purchase | Nhu cầu/RFQ, chọn vendor, PO, nhận/đối chiếu, thay đổi | Trễ giao PO; ghép invoice–PO lines |
| Inventory | Nhận, đặt giữ/xuất, chuyển kho, kiểm kê, truy vết | Dự báo nhu cầu; anomaly luân chuyển |
| POS | Mở ca, giỏ, thu, trả/hoàn, chốt ca | Gợi ý giỏ; tóm tắt sản phẩm có nguồn |
| Ecommerce | Catalog, checkout, thanh toán, fulfillment, trả hàng | Semantic search sản phẩm; cá nhân hóa |
| Subscriptions | Gói, kích hoạt, kỳ phí, thay gói, gia hạn/kết thúc | Churn; xếp hạng gói phù hợp |
| Employees | Tiếp nhận, điều chuyển, hợp đồng, nghỉ, offboarding | Trích kỹ năng; gợi ý học tập |
| Timesheets | Ghi giờ, timer, submit/duyệt, correction, bàn giao phí | Gợi ý task; external comment có nguồn |
| Planning | Khả dụng, xếp lịch, publish, đổi ca, so actual | Ước lượng duration; learned resource ranking |
| Project | Khởi tạo, WBS, theo dõi, mốc nghiệm thu, đóng | WBS có nguồn; rủi ro tiến độ |
| Manufacturing | BoM, kế hoạch, cấp vật tư, sản lượng/QC, đóng lệnh | Lỗi ảnh ngoại quan; duration công đoạn |
| Helpdesk | Tiếp nhận, phân công, xử lý, SLA, đóng/mở lại | Phân loại/queue; truy xuất lời giải |
| Documents | Cây, upload/parse, version, ACL/tìm, thu hồi/xóa | Loại/folder; metadata theo schema |
| Knowledge | Soạn, review/publish, tìm, version, liên kết/lưu trữ | Semantic retrieval; đề xuất bài từ case |
| Discuss | Kênh, tin nhắn, file, mention, tìm/lưu trữ | Tóm thread; trích action–owner–deadline |
| Sign | Chuẩn bị, mời/xác minh, quyết định, chứng cứ, thu hồi | Trích clause/field; so playbook |
| Website | Soạn, publish, URL/SEO, form, restore | Semantic search trang; sinh trang nháp có nguồn |
| EmailMarketing | Audience, nội dung, lịch gửi, kết quả, unsubscribe | Send-time ranking; email nháp cá nhân hóa |
| Dashboard | KPI, drill-down, layout/share, export, alert | Dự báo KPI; anomaly/explanation |
| Studio | Field, form, validation/workflow, publish, restore | NL→schema DSL; typed-field extraction |
| AI | Củng cố nguồn/RAG/citation/graph/vận hành theo AC mới | Learned reranker; claim verifier/no-answer |

## 4. Những điểm không được tự suy diễn

1. Quy trình duyệt, hạn mức, thuế/chuẩn kế toán, điều kiện hợp đồng, SLA, consent và retention chưa được nguồn/chủ nghiệp vụ xác nhận phải khóa tại G0.
2. Chức năng nguồn dùng cloud không cho phép target gọi API vendor. Thuật toán/model cụ thể của sinh viên là phần phải thiết kế và chứng minh, không gán cho vendor.
3. Nguồn chỉ có scope/index không chứng minh chi tiết thao tác. Tìm thêm tài liệu cụ thể hoặc có policy được xác nhận trước code; không biến thiếu bằng chứng thành quyền tự nghĩ nghiệp vụ.
4. Recommendation không chứng minh tăng doanh số, anomaly không chứng minh gian lận, feature attribution không chứng minh nhân quả, trích hợp đồng không chứng minh giá trị pháp lý.
5. G2 phải có artifact huấn luyện thực; G3/G4 cần hệ thống chạy thật. Fixture/mock không thay được liên kết chứng từ và đối soát end-to-end.

Đường dẫn đầu vào: [Bộ yêu cầu chung](REQUIREMENTS.md) → từng phân hệ → [chuẩn AI](AI_REQUIREMENTS_STANDARD.md) → [nguồn](REFERENCE_SOURCES.md) → [khai báo custom và quy trình Leader](CUSTOMIZATION_GUIDE.md).

Kết quả kiểm tra cấu trúc tài liệu, mã truy vết và liên kết: [validation.json](docs/requirements/validation.json). Báo cáo này không kiểm thử ứng dụng, chất lượng model hoặc mạng runtime.

## 5. Vùng thực hành có chú thích

[Tài liệu mẫu](STUDENT_EXAMPLES.md) nối 24 workflow riêng với runtime chung `app/Training`. Đã thêm bốn bảng `training_records/revisions/runs/audits`, gồm snapshot đầu vào bất biến và migration nâng cấp signature tạo bất biến; dùng `examples-worker` riêng. Các script [verify](tests/Training/verify.php) và [live](tests/Training/live.php) kiểm tra fixture/ACL/revision, database queue và HTTP thật, không đánh giá model. Kết quả chạy được lưu trong [báo cáo mẫu](docs/requirements/examples_validation.json).
