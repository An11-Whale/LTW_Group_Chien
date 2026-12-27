# Khai báo custom Invoicing

- **Mã thay đổi / người phụ trách:** W1-INVOICING / Đào Mạnh Quốc Bảo (Leader, vai A). Vai B: Trần Huỳnh Gia An; C: Nguyễn Đoan Tiên; D: Yến Ngọc; E: Thanh Ngân.

- **FR, MF, AC liên quan:** BIL-FR-01..07, BIL-MF-01..07, BIL-AC-01..07; BIL-RQ-CORE-01..05, BIL-AI-01-RQ-01..10, BIL-AI-02-RQ-01..10.

- **Phần mềm tham khảo, phiên bản, URL, mục/trang và hành vi được dẫn chứng:** theo `Modules/Invoicing/REQUIREMENTS.md` mục 11 và 13. Xem bảng "Phần mềm tham khảo" bên dưới.

- **Phần giữ nguyên từ nguồn / phần cần chủ nghiệp vụ xác nhận:** chỉ kế thừa hành vi đã nêu trong nguồn. Chờ xác nhận: thuế, làm tròn, đánh số, ordered/delivered, điều kiện phát hành/điều chỉnh, hạn mức duyệt, hóa đơn điện tử, ngưỡng chênh lệch, tiền thừa, định nghĩa nhóm chậm trả.

- **Phạm vi triển khai đợt này; phần chưa triển khai:** Tuần 1 gồm khung module (`ModuleServiceProvider`), `InvoicingPermissionSeeder`, migration theo phân công, `.gitignore`, `CUSTOMIZATION.md`, mẫu PR. Chưa triển khai nghiệp vụ BIL-MF-01..07 và hai chức năng AI.

- **Route, method, tên route, request/response và lỗi:** tiền tố `/modules/invoicing`. MF-01, MF-02: bảng route tại `Docs/customization-phan-B.md` mục 2 (đề xuất). MF-04: `GET|POST /payments`, `POST /payments/{id}/allocations`, `POST /payments/allocations/{allocationId}/cancel` (`Docs/screen_05_mf04_spec.md`). Chưa triển khai.

- **Vai trò, permission, phạm vi doanh nghiệp/bản ghi:** `access Invoicing` (seeder lõi); thêm `invoicing.create`, `invoicing.approve`, `invoicing.issue`, `invoicing.allocate`, `invoicing.adjust`, `invoicing.use-ai` (guard `web`). Seeder không tự gán quyền; Leader phân vai. Phạm vi doanh nghiệp/bản ghi: chưa xác nhận; kiểm tra quyền tại máy chủ.

- **Bảng dữ liệu, khóa, trạng thái, unique/index, dữ liệu gốc thuộc module nào:** xem mục "Bảng dữ liệu dự kiến". Dữ liệu gốc đơn bán, đơn mua, phiếu nhận, kỳ thu phí, giờ công thuộc phân hệ tương ứng; Invoicing chỉ giữ tham chiếu và snapshot.

- **Migration mới, chuyển đổi dữ liệu cũ, phục hồi và tương thích phiên bản:** migration đặt trong `Modules/Invoicing/Database/Migrations`. Bảng tạo mới, không chuyển đổi dữ liệu cũ. Không sửa migration đã chạy ở môi trường chung. Cần kiểm tra trên MySQL, PostgreSQL, SQL Server.

- **Service, event/job, queue, timeout, retry, idempotency:** chưa triển khai. Dự kiến: `Services/Core` (idempotency, audit, revision) ở Tuần 2; job AI trên queue `default` ở Tuần 4. Timeout và retry: chưa xác nhận.

- **Config/env mới, giá trị mặc định; không ghi secret:** chưa thêm biến môi trường mới. Giá trị cấu hình nghiệp vụ: chưa xác nhận.

- **Module/API nội bộ phụ thuộc; hợp đồng tích hợp:** Sales, Purchase, Inventory, Accounting, Subscriptions, Timesheets. Dùng adapter và bảng snapshot, trạng thái "pending tích hợp". Trao đổi phải có mã hồ sơ nguồn, mã yêu cầu/sự kiện và phiên bản; chống xử lý trùng.

- **Kiểm tra ánh xạ từng AC, dữ liệu kiểm tra và kết quả:** Tuần 1 chưa có test AC. Đã chạy: `modules:list` (Invoicing enabled), `route:list --path=modules/invoicing` (9 route), `db:seed` cho `InvoicingPermissionSeeder` (thành công). Kế hoạch: AC-01, AC-02 ở Tuần 2; AC-03, AC-04 ở Tuần 3; AC-05 ở Tuần 4; AC-06, AC-07 ở Tuần 5.

- **Cách triển khai, smoke test và khôi phục:** Docker Compose profile `mysql`; chạy `php artisan migrate`, sau đó `php artisan db:seed --class="Modules\Invoicing\Database\Seeders\InvoicingPermissionSeeder"`. Smoke test: `modules:list`, `route:list`, mở `/modules/invoicing/examples`. Khôi phục: quay lại mã gốc (commit `98a1247`); sao lưu dữ liệu trước khi migrate trên môi trường chung.

- **Nếu có AI: hai chức năng, dữ liệu/nhãn, huấn luyện, checkpoint, metric/baseline, môi trường chạy nội bộ, kiểm tra không gọi API bên thứ ba:** xem mục "Khai báo AI".

- **Người review / Leader tích hợp / PR:** thành viên mở PR vào `main` của repo nhóm; review chéo; Đào Mạnh Quốc Bảo merge. Lưu ý: nhóm đang dùng nhánh trên repo chung, khác với quy trình fork trong `CUSTOMIZATION_GUIDE.md` mục 3.

## Phần mềm tham khảo

| Yêu cầu | Phần mềm và trang dẫn chứng |
|---|---|
| BIL-FR-01 | [Odoo 18: Invoicing policies](https://www.odoo.com/documentation/18.0/applications/sales/sales/invoicing/invoicing_policy.html) |
| BIL-FR-02 | [Odoo 18: Customer invoices](https://www.odoo.com/documentation/18.0/applications/finance/accounting/customer_invoices.html) |
| BIL-FR-03 | [Odoo 18: Document digitization](https://www.odoo.com/documentation/18.0/applications/finance/accounting/vendor_bills/invoice_digitization.html) |
| BIL-FR-04 | [Odoo 18: Payments](https://www.odoo.com/documentation/18.0/applications/finance/accounting/payments.html) |
| BIL-FR-05 | [Odoo 18: Credit notes and refunds](https://www.odoo.com/documentation/18.0/applications/finance/accounting/customer_invoices/credit_notes.html) |
| BIL-FR-06 | [Dynamics 365 Finance: Invoice capture](https://learn.microsoft.com/en-us/dynamics365/finance/accounts-payable/invoice-capture-overview), [FAQ](https://learn.microsoft.com/en-us/dynamics365/finance/accounts-payable/invoice-capture-faq) |
| BIL-FR-07 | [Dynamics 365 Finance: Customer payment predictions](https://learn.microsoft.com/en-us/dynamics365/finance/finance-insights/payment-insights-overview) |

Các nguồn chỉ dùng tham khảo hành vi; không gọi dịch vụ của bên thứ ba.

## Quy ước chung (W1-A5)

- **Tên bảng:** tiền tố `invoice_`. Riêng bảng `invoices`: chưa xác nhận có coi là ngoại lệ hay không.
- **Index/FK:** tên dưới 64 ký tự.
- **Trạng thái:** cột `string` kết hợp PHP Enum; không dùng `ENUM` ở cơ sở dữ liệu.
- **Tiền:** `DECIMAL`, không dùng `float`; tổng tiền và thuế tính phía máy chủ.
- **Mã lỗi:** 403 không có quyền; 404 module tắt hoặc không tìm thấy; 409 xung đột phiên bản; 422 dữ liệu không hợp lệ.
- **Idempotency:** khóa do client gửi, duy nhất theo người dùng và thao tác.

### Bảng chuyển trạng thái

| Hồ sơ | Trạng thái |
|---|---|
| Hóa đơn | `draft` → `pending_approval` → `issued` → `partially_paid` → `paid`; `pending_issue` khi dịch vụ ngoài lỗi; từ chối về `draft`, hủy sang `cancelled` (bắt buộc lý do). Chi tiết: `Docs/customization-phan-B.md` |
| Hóa đơn nhà cung cấp | Nháp → Đang đối chiếu → Chờ duyệt → Đã xác nhận nghĩa vụ phải trả |
| Phân bổ thanh toán | Chờ xác nhận → Đã phân bổ, hoặc Hủy có lý do |
| Hồ sơ điều chỉnh | Nháp → Duyệt → Áp dụng |

## Bảng dữ liệu dự kiến

| Người làm | Bảng |
|---|---|
| B | `invoices`, `invoice_items`, `invoice_taxes`, `invoice_sources`, `invoice_approvals`, `invoice_number_sequences`, `invoice_numbers`, `invoice_vendor_bills`, `invoice_vendor_bill_items`, `invoice_vendor_bill_matches` |
| C | `invoice_payments`, `invoice_payment_allocations`, `invoice_credit_notes`, `invoice_credit_note_items` |
| D | `invoice_attachments`, `invoice_ai_extractions` |
| E | `invoice_payment_predictions` |

Khóa và index chi tiết: bổ sung theo migration của từng người.

## Khai báo AI

| Nội dung | BIL-AI-01: trích xuất hóa đơn | BIL-AI-02: dự đoán chậm thanh toán |
|---|---|---|
| Đầu vào | PDF/ảnh hóa đơn, token kèm tọa độ | Hóa đơn, hạn trả, lịch sử thanh toán và tranh chấp trước mốc dự đoán |
| Đầu ra | Header và dòng hàng, confidence, bbox, cảnh báo tổng; được abstain | Ba xác suất (đúng hạn/trễ/rất trễ), yếu tố ảnh hưởng; được abstain |
| Huấn luyện | Fine-tune mô hình token/layout hoặc encoder-decoder | Classifier có calibration và cost-sensitive loss |
| Quy mô tối thiểu | 500 tài liệu, 20 biến thể, 100 mẫu test (5 biến thể chưa thấy) | 2.000 đối tượng, chia theo thời gian |
| Baseline | OCR + regex/template; model nền chưa fine-tune | Majority; logistic regression |
| Ngưỡng | Field F1 ≥ 0,85; cell F1 ≥ 0,75 | Macro-F1 ≥ 0,75; recall mỗi lớp ≥ 0,60; ECE ≤ 0,10 |

- Mỗi chức năng cần hai ablation, checkpoint kèm checksum và hơn baseline mạnh nhất ít nhất 5 điểm phần trăm.
- Nguồn dữ liệu, giấy phép, nhãn: chưa xác nhận (W1-D1, W1-E1..E3).
- Code đặt trong `Modules/Invoicing/Ai/`; trọng số lớn và dữ liệu riêng không đưa vào Git.
- Chạy nội bộ, không gọi API bên thứ ba; kiểm tra khi ngắt Internet, lưu log và danh sách endpoint.

## Biên bản chốt G0 (W1-A4)

| # | Quyết định | Giá trị nhóm chốt |
|---|---|---|
| 1 | Chính sách nghiệp vụ | Giá trị tạm, chưa xác nhận: tiền 2 số lẻ, làm tròn `half_up`. Thuế suất, tiền thừa, đánh số, ordered/delivered, hạn mức duyệt, ngưỡng chênh lệch: chưa xác nhận |
| 2 | Nhãn AI-02 và cửa sổ quan sát | Tạm theo đề xuất W1-E1: đúng hạn ≤ ngày đến hạn; trễ 1–30 ngày; rất trễ > 30 ngày; quan sát 90 ngày sau ngày đến hạn |
| 3 | Nguồn dữ liệu AI | **Chưa đủ điều kiện huấn luyện**: AI-01 chưa chốt nguồn; AI-02 thiếu mẫu “Rất trễ” ở Fold 3 (22/30), còn chờ bằng chứng giấy phép |
| 4 | Môi trường AI, OCR | Huấn luyện ngoài Docker; OCR giới hạn ở PDF có lớp chữ; cách chạy model: chưa xác nhận |
| 5 | Vị trí code AI | `Modules/Invoicing/Ai/`, không dùng `Modules/AI` |
| 6 | Bằng chứng chạy nội bộ | Chạy khi ngắt Internet, có log và danh sách endpoint |
| 7 | Dữ liệu phân hệ khác | Adapter và bảng snapshot, ghi "pending tích hợp" |
| 8 | Quyền | Seeder trong module, Leader phân vai |
| 9 | Git | Nộp vào nhánh `012012103107-ca2`; nếu không push được thì mở PR |
| 10 | Hạn nộp, mẫu PR | Hết 25/01/2027; `Modules/Invoicing/Docs/PR_TEMPLATE.md` |

**Cấu hình máy cả nhóm** (W1-ALL4; D và E là máy dùng để huấn luyện AI):

| Người | CPU | Nhân / luồng | RAM | GPU | Ổ đĩa |
|---|---|---|---|---|---|
| A (Đào Mạnh Quốc Bảo) | Intel Core i7-13620H | 10 / 16 | 15,7 GB | NVIDIA GeForce RTX 4050; Intel UHD Graphics | SSD NVMe; C: trống 28,8 / 463 GB |
| B (Trần Huỳnh Gia An) | Intel Core i5-12450H | 8 / 12 | 15,7 GB | NVIDIA GeForce RTX 4050; Intel UHD Graphics | SSD NVMe; C: trống 9,53 / 212 GB; D: trống 129 / 243 GB |
| C (Nguyễn Đoan Tiên) | Intel Core i5-1135G7 2.40 GHz | 4 / 8 | 7,7 GB | Intel Iris Xe (tích hợp) | SSD NVMe; C: trống 17,8 / 231 GB; D: trống 216 / 244 GB |
| D (Yến Ngọc) | Intel Core i5-12450H | 8 / 12 | 15,7 GB | Intel UHD Graphics (tích hợp) | SSD NVMe; C: trống 34,0 / 230 GB; D: trống 239 / 244 GB |
| E (Thanh Ngân) | Intel Core i5-6300U 2.40 GHz | 2 / 4 | 7,9 GB | Intel HD Graphics (tích hợp) | SSD; C: trống 7,14 / 133 GB; D: trống 52,2 / 104 GB |