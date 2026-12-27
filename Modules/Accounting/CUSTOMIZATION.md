# HỒ SƠ KHAI BÁO TÙY BIẾN – ACCOUNTING

**Mã thay đổi:** ACC-CUSTOM-001  
**Phân hệ:** Accounting  
**Người phụ trách:** Leader nhóm Accounting (Thành viên 1)  
**Repository:** `Khanhlinhnguyen10/LTW`  
**Nhánh tích hợp:** `main`  
**Phiên bản tài liệu:** 0.3  
**Ngày cập nhật:** 23/12/2026  
**Trạng thái:** Draft – Chờ review và phê duyệt G0  
**Kế hoạch tổng thể:** 05 tuần (Tuần 1: Chốt G0 & dựng nền tảng → Tuần 2–3: Code chức năng & huấn luyện AI → Tuần 4: Tích hợp & hoàn thiện cơ bản → Tuần 5: Tích hợp toàn bộ & kiểm thử lại hệ thống).

---

# 1. THÔNG TIN THAY ĐỔI

## 1.1. Mục tiêu tùy biến

Xây dựng và hoàn thiện phân hệ Accounting trên nền tảng ERP.Core nhằm hỗ trợ các nghiệp vụ kế toán, quản lý bút toán, công nợ, chi trả, đối soát ngân hàng, khóa kỳ và báo cáo tài chính nội bộ.

Phân hệ được phát triển theo kiến trúc và tiêu chuẩn kỹ thuật chung của ERP.Core, đồng thời tích hợp hai chức năng AI do sinh viên tự xây dựng và huấn luyện mô hình.

Việc tùy biến tập trung vào:

- Xây dựng khung phân hệ Accounting.
- Thiết kế nền tảng phân quyền ba vai trò.
- Thiết kế các bảng dữ liệu lõi dùng chung.
- Xây dựng các luồng nghiệp vụ kế toán.
- Thiết kế hợp đồng giao tiếp giữa các chức năng.
- Chuẩn bị dữ liệu và kế hoạch thực nghiệm cho hai chức năng AI.
- Đảm bảo khả năng truy vết, kiểm toán, kiểm thử và tích hợp vào hệ thống ERP.Core.

## 1.2. Phạm vi thay đổi

Phân hệ Accounting gồm 7 luồng chính:

- 5 luồng nghiệp vụ kế toán.
- 2 luồng chức năng AI.

Trong Tuần 1, nhóm tập trung thiết kế chi tiết MF-01, MF-02, MF-03 và MF-04; đồng thời chuẩn bị dữ liệu và kế hoạch thực nghiệm cho AI-01 và AI-02.

MF-05 vẫn thuộc phạm vi phát triển cuối cùng của phân hệ, không bị loại bỏ khỏi dự án.

## 1.3. Nguyên tắc thực hiện

- Mọi thay đổi phải có căn cứ từ tài liệu yêu cầu chính thức.
- Không tự ý thay đổi mã FR, MF, AC và RQ.
- Không tự đặt chính sách kế toán hoặc hạn mức phê duyệt khi chưa được chủ nghiệp vụ xác nhận.
- Không làm ảnh hưởng đến các phân hệ khác của ERP.Core.
- Không đưa dữ liệu thực hoặc thao tác kế toán thật vào môi trường thực hành.
- Các thay đổi phải được kiểm tra và gửi Pull Request theo quy định dự án.

---

# 2. CĂN CỨ VÀ YÊU CẦU NGHIỆP VỤ

## 2.1. Tài liệu bắt buộc

Việc phát triển Accounting phải tuân thủ các tài liệu sau:

1. `Modules/Accounting/REQUIREMENTS.md`: Yêu cầu nghiệp vụ, luồng chức năng, hợp đồng dữ liệu và đặc tả AI của Accounting.
2. `CUSTOMIZATION_GUIDE.md`: Hướng dẫn kỹ thuật tùy biến ERP.Core, cấu trúc module, quy trình làm việc và các quy định kỹ thuật.
3. `AI_REQUIREMENTS_STANDARD.md`: Tiêu chuẩn xây dựng, huấn luyện, đánh giá và triển khai mô hình AI.
4. `REFERENCE_SOURCES.md`: Nguồn tham khảo phần mềm và căn cứ nghiệp vụ.
5. `IMPLEMENTATION_AUDIT.md`: Hiện trạng triển khai và các chức năng đã có.
6. `STUDENT_EXAMPLES.md`: Hướng dẫn và mẫu thực hành dành cho sinh viên.
7. `Modules/Accounting/Examples/README.md`: Hướng dẫn mẫu thực hành riêng của Accounting.
8. `đặc-tả-kiến-trúc-ngữ-cảnh-dự-án-erp-core.md`: Đặc tả kiến trúc và ngữ cảnh dự án ERP.Core.
9. `README.md`: Hướng dẫn cài đặt, cấu hình và vận hành hệ thống.

Mọi thành viên phải đọc các tài liệu liên quan trước khi triển khai. Những thay đổi phải tuân thủ cả yêu cầu nghiệp vụ và hướng dẫn kỹ thuật chung.

## 2.2. Danh sách yêu cầu chức năng

| Mã yêu cầu | Nội dung | Luồng liên quan |
|---|---|---|
| ACC-FR-01 | Lập và duyệt bút toán thủ công | ACC-MF-01 |
| ACC-FR-02 | Ghi nhận công nợ từ hóa đơn | ACC-MF-02 |
| ACC-FR-03 | Duyệt chi trả công nợ nhà cung cấp | ACC-MF-03 |
| ACC-FR-04 | Đối soát sao kê ngân hàng | ACC-MF-04 |
| ACC-FR-05 | Khóa kỳ và lập báo cáo tài chính nội bộ | ACC-MF-05 |
| ACC-FR-06 | Xếp hạng phương án đối soát ngân hàng bằng AI tự huấn luyện | ACC-MF-06 |
| ACC-FR-07 | Dự báo dòng tiền theo đơn vị và kịch bản bằng AI tự huấn luyện | ACC-MF-07 |

Các mã yêu cầu trên phải được đối chiếu với `Modules/Accounting/REQUIREMENTS.md` trước khi thiết kế và triển khai.

Không tự ý đổi mã hoặc nội dung yêu cầu nếu chưa được thống nhất và phê duyệt.

### Phần mềm tham khảo và dẫn chứng chính thức

Căn cứ đối chiếu từ mục 11 và mục 13 của `Modules/Accounting/REQUIREMENTS.md` và `REFERENCE_SOURCES.md`:

| Mã yêu cầu / Luồng | Phần mềm, phiên bản và URL dẫn chứng chính thức | Hành vi được dẫn chứng và giới hạn áp dụng |
|---|---|---|
| ACC-FR-01 / ACC-MF-01 | Odoo 18 — [Accounting cheat sheet](https://www.odoo.com/documentation/18.0/applications/finance/accounting/get_started/cheat_sheet.html) | Căn cứ đối tượng bút toán, nguyên tắc Nợ/Có và thao tác hạch toán; chính sách duyệt và sơ đồ tài khoản chi tiết phải chốt tại G0. |
| ACC-FR-02 / ACC-MF-02 | Odoo 18 — [Customer invoices](https://www.odoo.com/documentation/18.0/applications/finance/accounting/customer_invoices.html) | Căn cứ quy trình ghi nhận công nợ từ hóa đơn; chi tiết thuế suất và tài khoản mặc định phải chốt tại G0. |
| ACC-FR-03 / ACC-MF-03 | Odoo 18 — [Payments](https://www.odoo.com/documentation/18.0/applications/finance/accounting/payments.html) | Căn cứ quy trình ghi nhận và phân bổ thanh toán; hạn mức duyệt chi, tách người lập–duyệt và xử lý trả trước phải chốt tại G0. |
| ACC-FR-04 / ACC-MF-04 | Odoo 18 — [Bank reconciliation](https://www.odoo.com/documentation/18.0/applications/finance/accounting/bank/reconciliation.html) | Căn cứ quy trình đối soát sao kê ngân hàng (ghép 1–1, một phần, nhiều dòng và phí); hợp đồng hiện thực tuân theo ACC-RQ-CORE-04. |
| ACC-FR-05 / ACC-MF-05 | Odoo 18 — [Year-end closing](https://www.odoo.com/documentation/18.0/applications/finance/accounting/reporting/year_end.html) | Căn cứ quy trình kiểm tra trước khóa kỳ và chốt sổ; quyền mở lại kỳ và mẫu báo cáo nội bộ phải chốt tại G0. |
| ACC-FR-06 / ACC-MF-06 (ACC-AI-01) | Microsoft Dynamics 365 Business Central — [BC-RECON: Reconcile bank accounts with Copilot](https://learn.microsoft.com/en-us/dynamics365/business-central/bank-reconciliation-with-copilot) | Chứng minh hành vi gợi ý đối soát ngân hàng; mô hình tự huấn luyện (pairwise/listwise ranker), cách gán nhãn, chạy nội bộ không gọi API ngoài và ngưỡng đánh giá là yêu cầu riêng của ERP.Core. |
| ACC-FR-07 / ACC-MF-07 (ACC-AI-02) | Microsoft Dynamics 365 Finance — [D365-CASH: Cash forecast](https://learn.microsoft.com/en-us/dynamics365/finance/finance-insights/cash-flow-forecast-intro) | Chứng minh hành vi dự báo dòng tiền theo kịch bản; mô hình đa chuỗi quantile loss tự huấn luyện, không tạo bút toán và ngưỡng đánh giá là yêu cầu riêng của ERP.Core. |

**Giới hạn sử dụng nguồn:** Phần mềm tham khảo chỉ chứng minh hành vi nghiệp vụ được nêu ở bảng trên, không chứng minh quy trình duyệt nội bộ, biểu mẫu thuế, hạn mức hay thuật toán bí mật của nhà cung cấp. Mọi chính sách chưa có căn cứ phải chờ xác nhận tại G0.

## 2.3. Lộ trình tổng thể 05 tuần và phạm vi Tuần 1

### Lộ trình 05 tuần (giãn nhịp để nắm chắc nền tảng trước khi code)

| Tuần | Mục tiêu chính & Cổng đánh giá | Trọng tâm triển khai |
|---|---|---|
| **Tuần 1** | Nắm chắc cốt lõi, dựng nền tảng & Chốt **G0** | Cài đặt Docker & chạy thử bài mẫu; chốt chính sách G0 với giảng viên; cấu hình repo & quy trình Fork/PR; dựng khung module & Seeder 3 vai trò; chốt ERD tổng thể, thiết kế dữ liệu/API/UI cho `MF-01..04`; soạn `experiment_protocol.md`, khảo sát nguồn dữ liệu hợp pháp & schema cho `AI-01`, `AI-02` *(chưa ép code sâu trong Tuần 1)*. |
| **Tuần 2** | Dựng CSDL, khung chức năng & Chốt dữ liệu AI (**G1**) | TV1–TV3 viết migrations, models, routes và khung giao diện cho `MF-01..04`; TV4 & TV5 hoàn thiện bộ dữ liệu sàn, hướng dẫn gán nhãn, chia tập chống rò rỉ, xuất manifest & checksum (**đạt G1**). |
| **Tuần 3** | Hoàn thiện 05 luồng nghiệp vụ & Huấn luyện AI (**G2**) | TV1 triển khai `MF-05` (khóa kỳ, snapshot, báo cáo); TV2 & TV3 hoàn thiện logic nghiệp vụ (`transaction`, khóa đồng thời, chống trùng) và giao diện `MF-01..04`; TV4 & TV5 chạy 2 baselines, huấn luyện 2 model (3 seeds), ≥2 ablations, báo cáo CI 95% & ≥20 phân tích lỗi (**đạt G2**). |
| **Tuần 4** | Tích hợp & hoàn thiện cơ bản (**G3**) | Đóng gói model server nội bộ trong Docker; tích hợp Queue Job & giao diện kiểm duyệt AI vào `MF-04`, `MF-05`; nối hợp đồng liên phân hệ; chạy kiểm thử `ACC-RQ-CORE-01..05` và 30 ca tích hợp/task AI (**đạt G3**). |
| **Tuần 5** | Tích hợp toàn bộ & kiểm thử lại toàn hệ thống (**G4**) | Hợp nhất trọn vẹn 7 luồng vào `main`; kiểm thử hồi quy, phân quyền 3 vai trò (IDOR, tắt module), chịu lỗi khi model down, chứng minh chạy ngoại tuyến (`LOCAL-03`); clone sạch dựng lại bằng Docker; hoàn thiện hồ sơ và diễn tập nghiệm thu (**đạt G4**). |

### Phạm vi công việc Tuần 1 (Chốt G0 & Nền tảng)

Tuần 1 tập trung hiểu sâu nghiệp vụ và thống nhất thiết kế nền tảng để các tuần 2–3 code trơn tru, không chồng chéo:

1. Chốt yêu cầu nghiệp vụ (`Pending G0`), cấu hình kho mã nguồn nhóm (`Khanhlinhnguyen10/LTW`), quy trình nhánh chức năng, dựng khung phân hệ và Seeder 3 vai trò.
2. Thống nhất sơ đồ ERD lõi, thiết kế bảng dữ liệu, hợp đồng giao tiếp (API contract) và phác thảo giao diện cho `ACC-MF-01` đến `ACC-MF-04`.
3. Soạn kế hoạch thực nghiệm (`experiment_protocol.md`), khảo sát nguồn dữ liệu hợp pháp, thiết kế schema đầu vào/đầu ra và phương án chống rò rỉ cho `AI-01`, `AI-02`.

### Phân công chính thức (Tuần 1 – Chốt nền tảng)

**Thành viên 1 – Nền tảng hệ thống và điều phối**

- Cấu hình kho mã nguồn nhóm và hướng dẫn 4 thành viên tạo Fork, kéo code từ `Khanhlinhnguyen10/LTW`.
- Hoàn thiện hồ sơ khai báo tùy biến (`CUSTOMIZATION.md`), hồ sơ duyệt G0 (`APPROVAL.md`) và tổng hợp các chính sách cần giảng viên xác nhận.
- Dựng khung phân hệ Accounting, Seeder phân quyền 3 vai trò và kiểm tra chạy thông trên Docker.
- Chủ trì thống nhất ERD dữ liệu lõi dùng chung (đơn vị, tài khoản, kỳ kế toán, nhật ký) và ranh giới sở hữu bảng.

**Thành viên 2 – Thiết kế sổ cái và công nợ (`MF-01`, `MF-02`)**

- Nắm chắc nghiệp vụ bút toán, cân đối Nợ/Có, khóa phiên bản và chống trùng hóa đơn (`ACC-RQ-CORE-01`, `02`).
- Thiết kế chi tiết bảng dữ liệu, hợp đồng giao tiếp và phác thảo giao diện cho `MF-01` và `MF-02`.
- *(Việc viết migration, model và code chức năng thực hiện từ Tuần 2–3 sau khi chốt thiết kế.)*

**Thành viên 3 – Thiết kế chi trả và đối soát (`MF-03`, `MF-04`)**

- Nắm chắc nghiệp vụ duyệt chi, khóa đồng thời phân bổ nợ và đối soát sao kê ngân hàng (`ACC-RQ-CORE-03`, `04`).
- Thiết kế chi tiết bảng dữ liệu, hợp đồng giao tiếp và phác thảo giao diện cho `MF-03` và `MF-04`.
- Thống nhất cấu trúc dữ liệu vào/ra với Thành viên 4 để phục vụ `AI-01`.
- *(Việc viết migration, model và code chức năng thực hiện từ Tuần 2–3 sau khi chốt thiết kế.)*

**Thành viên 4 – Khảo sát và thiết kế thực nghiệm `AI-01`**

- Soạn kế hoạch thực nghiệm (`experiment_protocol.md`) cho `AI-01` để duyệt G0.
- Khảo sát và xác minh nguồn dữ liệu hợp pháp, thiết kế schema đầu vào/đầu ra và quy trình gán nhãn.
- Phối hợp Thành viên 3 chốt định dạng dữ liệu với `MF-04`.
- *(Việc thu thập đủ quy mô sàn, chia tập chống rò rỉ và xuất manifest/checksum hoàn tất ở Tuần 2 – Cổng G1.)*

**Thành viên 5 – Khảo sát và thiết kế thực nghiệm `AI-02`**

- Soạn kế hoạch thực nghiệm (`experiment_protocol.md`) cho `AI-02` để duyệt G0.
- Khảo sát nguồn dữ liệu chuỗi thu/chi hợp pháp, thiết kế schema, đặc trưng theo thời điểm chốt (`as-of`) và phương án chia 3 vòng cuốn thời gian.
- *(Việc hoàn thiện đủ ≥20 chuỗi × 104 mốc tuần và xuất manifest/checksum hoàn tất ở Tuần 2 – Cổng G1.)*

### Nguyên tắc thực hiện

- Tuần 1 tập trung nắm cốt lõi, chốt G0 và thiết kế nền tảng; không ép hoàn thành code chức năng hay bộ dữ liệu huấn luyện đầy đủ trong Tuần 1.
- Mỗi thành viên làm việc trên **nhánh chức năng riêng** (theo mã `MF`/`AI`) trên Fork cá nhân, không dùng chung một nhánh theo tuần.
- `MF-01` đến `MF-04` là phạm vi thiết kế chi tiết Tuần 1 và triển khai trước ở Tuần 2–3; `MF-05` triển khai trong Tuần 3 và tích hợp đầy đủ cùng 2 chức năng AI ở Tuần 4–5.
- `AI-01` và `AI-02` phải tuân thủ `AI_REQUIREMENTS_STANDARD.md`, nguồn dữ liệu hợp pháp, không rò rỉ dữ liệu giữa train/validation/test.
- Các chính sách chưa được xác nhận phải ghi nhận `Pending G0`.

## 2.4. Nguyên tắc truy vết yêu cầu

Mọi chức năng phải có khả năng truy vết theo chuỗi:

**FR → MF → AC → RQ → Thiết kế → Code → Kiểm thử.**

Nguyên tắc:

- Sử dụng đúng mã FR, MF, AC và RQ trong tài liệu yêu cầu.
- Mỗi thay đổi phải xác định rõ yêu cầu nghiệp vụ tương ứng.
- Database, API, giao diện và kiểm thử phải liên kết với yêu cầu.
- Không tự tạo hoặc sửa mã yêu cầu.
- Mỗi Pull Request phải có nội dung thay đổi và bằng chứng kiểm tra tương ứng.

## 2.5. Nguyên tắc xử lý yêu cầu chưa được xác nhận

Các chính sách nghiệp vụ chưa được chủ nghiệp vụ xác nhận phải ghi trạng thái `Pending G0`.

Những nội dung cần xác nhận:

- Sơ đồ và hệ thống tài khoản kế toán.
- Chuẩn kế toán và chính sách thuế.
- Hạn mức duyệt.
- Nguyên tắc tách biệt người lập, người kiểm tra và người duyệt.
- Precision và tolerance khi xử lý tiền.
- Quyền mở lại kỳ kế toán sau khi khóa.
- Biểu mẫu và chính sách báo cáo.
- Phạm vi đơn vị kế toán.
- Quy tắc xử lý nghiệp vụ ngoại lệ.

Không tự đặt quy tắc nghiệp vụ để thay thế các nội dung chưa được xác nhận.

---

# 3. PHÂN CÔNG CÔNG VIỆC VÀ TRÁCH NHIỆM

## 3.1. Thành viên 1 – Nền tảng hệ thống và điều phối

### Phạm vi phụ trách

Cấu hình kho mã nguồn, xây dựng nền tảng Accounting, thiết kế phân quyền và dữ liệu lõi dùng chung.

### Công việc cụ thể

1. Kiểm tra và cấu hình repository gốc `Khanhlinhnguyen10/LTW`.
2. Thiết lập quy trình làm việc bằng fork riêng.
3. Hướng dẫn bốn thành viên tạo fork, clone repository, tạo branch và gửi Pull Request.
4. Bảo đảm chỉ Leader được push, merge, tích hợp và phát hành trên repository gốc.
5. Viết hồ sơ khai báo tùy biến `Modules/Accounting/CUSTOMIZATION.md`.
6. Kiểm tra kiến trúc module hiện tại và dựng khung Accounting theo cấu trúc ERP.Core.
7. Thiết kế nền tảng phân quyền ba vai trò.
8. Xác định các nhóm dữ liệu lõi dùng chung, bao gồm đơn vị kế toán, danh mục tài khoản và kỳ kế toán.
9. Lập danh sách thực thể dữ liệu, trường dữ liệu chính và quan hệ dự kiến.
10. Xây dựng bản thiết kế ERD ban đầu cho dữ liệu nền tảng.
11. Xác định khóa chính, khóa ngoại và ranh giới sở hữu dữ liệu.
12. Phối hợp với Thành viên 2 và Thành viên 3 để tránh trùng lặp cấu trúc.
13. Phối hợp với Thành viên 4 và Thành viên 5 để thống nhất cấu trúc dữ liệu cần thiết cho hai chức năng AI.
14. Kiểm tra khả năng nhận diện và vận hành Accounting trên Docker.
15. Tổng hợp vấn đề chưa được xác nhận và phối hợp hoàn thành hồ sơ duyệt G0.

### Nguyên tắc phân quyền

Ba vai trò nền tảng:

| Vai trò | Trách nhiệm chính |
|---|---|
| Kế toán viên | Lập chứng từ trong đơn vị được giao. |
| Kế toán trưởng | Duyệt, ghi sổ và khóa kỳ theo hạn mức được phê duyệt. |
| Kiểm soát viên | Đọc sổ và nhật ký; không tự sửa bút toán. |

Nguyên tắc bổ sung:

- Người duyệt chi trong MF-03 phải được đối chiếu với mô hình phân quyền chung.
- Không mặc định Người duyệt chi đồng nhất với Kế toán trưởng hoặc Kiểm soát viên.
- Hạn mức và quyền duyệt cụ thể phải được chủ nghiệp vụ xác nhận.
- Quyền phải được kiểm tra tại máy chủ và cấp bản ghi.
- Không chỉ dựa vào việc ẩn nút hoặc menu trên giao diện.

### Ma trận quyền dự kiến

Ma trận sau là đề xuất thiết kế ban đầu, chưa phải quyền chính thức đã được phê duyệt.

| Chức năng | Kế toán viên | Kế toán trưởng | Kiểm soát viên |
|---|---|---|---|
| Xem chứng từ | Theo phạm vi | Theo phạm vi | Theo quyền được cấp |
| Lập chứng từ | Dự kiến có | Theo phê duyệt | Không |
| Sửa chứng từ nháp | Dự kiến có | Theo phê duyệt | Không |
| Duyệt chứng từ | Không mặc định | Theo hạn mức | Không |
| Ghi sổ | Không mặc định | Theo phê duyệt | Không |
| Xem nhật ký | Theo quyền | Có | Có |
| Khóa kỳ | Không | Theo phê duyệt | Không |

Các quyền chi tiết và phạm vi đơn vị phải được xác nhận tại G0 trước khi hiện thực hóa thành chính sách nghiệp vụ chính thức.

### Kết quả cần đạt cuối Tuần 1

- Hoàn thành hồ sơ và phối hợp duyệt bài toán G0.
- Có bản đầu CUSTOMIZATION.md.
- Bốn thành viên được hướng dẫn tạo fork và thực hiện quy trình làm việc.
- Có khung Accounting được hệ thống nhận diện.
- Có thiết kế nền tảng phân quyền ba vai trò.
- Có thiết kế ERD và dữ liệu lõi dùng chung.
- Có ranh giới sở hữu dữ liệu rõ ràng.
- Khung Accounting chạy thông trên Docker.

## 3.2. Thành viên 2 – Thiết kế dữ liệu sổ cái và công nợ

### Phạm vi phụ trách

- ACC-MF-01: Lập và duyệt bút toán thủ công.
- ACC-MF-02: Ghi nhận công nợ từ hóa đơn.

### Công việc cụ thể

1. Phân tích yêu cầu nghiệp vụ, đầu vào, đầu ra và vòng đời xử lý của từng luồng.
2. Thiết kế bảng dữ liệu phục vụ sổ cái, bút toán và công nợ.
3. Xác định khóa chính, khóa ngoại, unique key, index và ràng buộc toàn vẹn.
4. Xác định quan hệ giữa bút toán, tài khoản kế toán, chứng từ và công nợ.
5. Xây dựng hợp đồng giao tiếp giữa Accounting và các phân hệ liên quan.
6. Mô tả route/API dự kiến, request, response, validation và trường hợp lỗi.
7. Phác thảo giao diện cho MF-01 và MF-02.
8. Viết migration và mô hình dữ liệu theo kiến trúc ERP.Core.
9. Kiểm tra transaction, optimistic revision, idempotency và audit theo yêu cầu.
10. Kiểm tra tương thích MySQL, PostgreSQL và SQL Server.
11. Gửi Pull Request để Leader review và tích hợp.

### Kết quả cần đạt cuối Tuần 1 (Thiết kế nền tảng)

- Hoàn thành thiết kế bảng dữ liệu sổ cái và công nợ (`MF-01`, `MF-02`).
- Có hợp đồng giao tiếp (API contract) và bản phác thảo giao diện.
- Đã thống nhất khóa ngoại và ranh giới bảng với Thành viên 1 và Thành viên 3.
- *(Migration, model và lập trình nghiệp vụ triển khai ở Tuần 2–3.)*

## 3.3. Thành viên 3 – Thiết kế dữ liệu chi trả và đối soát

### Phạm vi phụ trách

- ACC-MF-03: Duyệt chi trả công nợ nhà cung cấp.
- ACC-MF-04: Đối soát sao kê ngân hàng.

### Công việc cụ thể

1. Phân tích yêu cầu nghiệp vụ, đầu vào, đầu ra và vòng đời xử lý.
2. Thiết kế bảng dữ liệu phục vụ chi trả và đối soát ngân hàng.
3. Xác định khóa chính, khóa ngoại, unique key, index và ràng buộc dữ liệu.
4. Xác định quan hệ giữa chi trả, công nợ, chứng từ và sao kê ngân hàng.
5. Phối hợp với Thành viên 2 để thống nhất cấu trúc tham chiếu đến sổ cái và công nợ.
6. Thống nhất cấu trúc dữ liệu vào/ra với Thành viên 4 để phục vụ AI-01.
7. Xây dựng hợp đồng giao tiếp giữa các chức năng.
8. Mô tả route/API dự kiến, request, response, validation và các trường hợp lỗi.
9. Phác thảo giao diện cho MF-03 và MF-04.
10. Viết migration và mô hình dữ liệu theo kiến trúc ERP.Core.
11. Kiểm tra transaction, idempotency, audit và kiểm soát đồng thời.
12. Kiểm tra tương thích MySQL, PostgreSQL và SQL Server.
13. Gửi Pull Request để Leader review và tích hợp.

### Lưu ý về phân quyền MF-03

- Phải xác định rõ tác nhân Người duyệt chi.
- Làm rõ quan hệ giữa Người duyệt chi và ba vai trò nền tảng.
- Không tự đặt hạn mức duyệt chi hoặc quyền phê duyệt khi chưa được xác nhận.

### Kết quả cần đạt cuối Tuần 1 (Thiết kế nền tảng)

- Hoàn thành thiết kế bảng dữ liệu chi trả và đối soát (`MF-03`, `MF-04`).
- Có hợp đồng giao tiếp (API contract) và bản phác thảo giao diện.
- Đã thống nhất cấu trúc dữ liệu vào/ra với Thành viên 4 để phục vụ `AI-01`.
- *(Migration, model và lập trình nghiệp vụ triển khai ở Tuần 2–3.)*

## 3.4. Thành viên 4 – Chuẩn bị dữ liệu và kế hoạch thực nghiệm AI-01

### Phạm vi phụ trách

- ACC-AI-01 / ACC-MF-06: Xếp hạng phương án đối soát ngân hàng.

### Công việc cụ thể

1. Soạn kế hoạch thực nghiệm cho AI-01.
2. Xác định nguồn dữ liệu hợp pháp và quyền sử dụng dữ liệu.
3. Thiết kế schema dữ liệu đầu vào và đầu ra cho bài toán xếp hạng phương án đối soát.
4. Viết hướng dẫn gán nhãn các cặp sao kê ngân hàng và bút toán.
5. Phối hợp với Thành viên 3 để thống nhất cấu trúc dữ liệu vào/ra của MF-04.
6. Phân chia tập train, validation và test theo nhóm để chống rò rỉ dữ liệu.
7. Kiểm tra phân bố nhãn, hard negatives và trường hợp không có cặp phù hợp (no-match).
8. Kiểm tra sự trùng lặp giữa các tập dữ liệu.
9. Bảo đảm cùng một giao dịch, chứng từ hoặc nhóm dữ liệu liên quan không xuất hiện đồng thời ở các tập khác nhau theo cách gây leakage.
10. Xuất bảng kê dữ liệu (manifest) kèm mã băm (checksum).
11. Ghi nhận nguồn dữ liệu, phương pháp thu thập, quy trình gán nhãn và cách chia tập.
12. Báo cáo các vấn đề về chất lượng, tính hợp pháp và quy mô dữ liệu.

### Quy mô dữ liệu tối thiểu theo đặc tả AI-01

- 500 contexts.
- 2.000 candidates.
- 5.000 cặp có nhãn.
- Ít nhất 100 contexts test.
- Hard negatives chiếm tối thiểu 30%.

Các chỉ tiêu trên phải được đối chiếu với REQUIREMENTS.md và AI_REQUIREMENTS_STANDARD.md trước khi nghiệm thu.

### Nguyên tắc chống rò rỉ dữ liệu

- Chia tập theo nhóm giao dịch hoặc nhóm dữ liệu liên quan.
- Không chia ngẫu nhiên từng dòng nếu có nguy cơ trùng lặp.
- Không để cùng một giao dịch hoặc chứng từ liên quan xuất hiện ở cả train và test theo cách gây rò rỉ.
- Tập test độc lập với quá trình huấn luyện và lựa chọn mô hình.
- Nhãn phải được xác nhận theo quy trình gán nhãn.
- Hard negatives và no-match phải phản ánh trường hợp phù hợp với bài toán.
- Lưu manifest, nguồn dữ liệu, phương pháp chia tập và checksum.

### Kết quả cần đạt cuối Tuần 1 (Chốt thiết kế G0; hoàn thiện bộ dữ liệu sàn ở Tuần 2 – G1)

- Hoàn thành kế hoạch thực nghiệm `experiment_protocol.md` cho `AI-01`.
- Xác minh tính khả thi và quyền sử dụng của nguồn dữ liệu.
- Có schema dữ liệu đầu vào/đầu ra, hướng dẫn gán nhãn và phương án chia tập chống leakage.
- Đã thống nhất định dạng dữ liệu trao đổi với Thành viên 3 (`MF-04`).
- *(Việc thu thập đủ quy mô sàn 500 contexts / 2.000 candidates / 5.000 cặp, chạy chia tập và xuất manifest/checksum hoàn tất ở Tuần 2 để đạt Cổng G1.)*

Nếu dữ liệu không đáp ứng điều kiện hoặc không đủ quyền sử dụng, phải báo cáo tại G0; không tạo dữ liệu giả để đạt số lượng.

## 3.5. Thành viên 5 – Chuẩn bị dữ liệu và kế hoạch thực nghiệm AI-02

### Phạm vi phụ trách

- ACC-AI-02 / ACC-MF-07: Dự báo dòng tiền theo đơn vị và kịch bản.

### Công việc cụ thể

1. Soạn kế hoạch thực nghiệm cho AI-02.
2. Xác định nguồn dữ liệu thu/chi hợp pháp và quyền sử dụng dữ liệu.
3. Chuẩn bị dữ liệu chuỗi thu/chi theo tuần.
4. Thiết kế schema dữ liệu đầu vào và đầu ra cho bài toán dự báo dòng tiền.
5. Thiết kế đặc trưng theo thời điểm chốt dữ liệu (as-of snapshot).
6. Kiểm tra dữ liệu đầu vào, nhãn thực tế và các mốc thời gian.
7. Chia dữ liệu theo ba vòng cuốn thời gian (rolling-origin folds).
8. Phối hợp với Thành viên 1 để thống nhất đơn vị kế toán.
9. Phối hợp với Thành viên 2 và Thành viên 3 để xác định nguồn dữ liệu nghiệp vụ.
10. Kiểm tra nguy cơ rò rỉ dữ liệu tương lai.
11. Xuất bảng kê dữ liệu kèm mã băm.
12. Ghi nhận nguồn dữ liệu, thời điểm chốt, phương pháp xử lý và cách chia tập.
13. Báo cáo vấn đề về chất lượng, tính hợp pháp và quy mô dữ liệu.

### Quy mô dữ liệu tối thiểu theo đặc tả AI-02 (hoàn thiện ở Tuần 2 – Cổng G1)

- Ít nhất 20 chuỗi dữ liệu thu/chi.
- Mỗi chuỗi có tối thiểu 104 mốc tuần.
- Có đủ dữ liệu để xây dựng ba vòng đánh giá cuốn thời gian.
- Có ít nhất 12 mốc test cuối theo đặc tả đánh giá AI.
- Có bảng kê dữ liệu và mã băm để kiểm tra tính toàn vẹn.

### Nguyên tắc chống rò rỉ dữ liệu

- Mọi đặc trưng chỉ được sử dụng thông tin có sẵn tại thời điểm dự báo.
- Không sử dụng dữ liệu phát sinh sau thời điểm chốt để xây dựng đặc trưng quá khứ.
- Chuẩn hóa và fit đặc trưng chỉ trên tập huấn luyện.
- Lưu thời điểm cutoff và cách tạo từng rolling fold.
- Tập kiểm tra phải bảo đảm thứ tự thời gian.
- Không sử dụng kết quả tương lai để điều chỉnh đặc trưng quá khứ.
- Lưu manifest, cutoff, rolling folds và checksum.

### Kết quả cần đạt cuối Tuần 1 (Chốt thiết kế G0; hoàn thiện bộ dữ liệu sàn ở Tuần 2 – G1)

- Hoàn thành kế hoạch thực nghiệm `experiment_protocol.md` cho `AI-02`.
- Xác minh nguồn dữ liệu chuỗi thu/chi hợp pháp và tính khả thi.
- Có schema dữ liệu, thiết kế đặc trưng theo thời điểm chốt (`as-of`) và phương án chia 3 vòng cuốn thời gian.
- *(Việc hoàn thiện đủ ≥20 chuỗi × 104 mốc tuần, chạy chia tập và xuất manifest/checksum hoàn tất ở Tuần 2 để đạt Cổng G1.)*

Nếu dữ liệu không đáp ứng điều kiện hoặc không đủ quyền sử dụng, phải báo cáo tại G0; không tự tạo dữ liệu giả để đạt số lượng.

---

# 4. THIẾT KẾ PHÂN QUYỀN NỀN TẢNG

## 4.1. Ba vai trò chính

Phân hệ Accounting sử dụng ba vai trò nền tảng:

| Vai trò | Trách nhiệm |
|---|---|
| Kế toán viên | Lập chứng từ trong đơn vị được giao. |
| Kế toán trưởng | Duyệt, ghi sổ và khóa kỳ theo hạn mức được phê duyệt. |
| Kiểm soát viên | Đọc sổ và nhật ký; không tự sửa bút toán. |

## 4.2. Nguyên tắc phân quyền

- Kiểm tra quyền tại máy chủ và cấp bản ghi.
- Không dùng việc ẩn nút hoặc menu để thay thế kiểm tra quyền.
- Kiểm soát phạm vi đơn vị kế toán.
- Lưu lịch sử các thao tác nhạy cảm.
- Phân biệt quyền truy cập phân hệ và quyền thực hiện nghiệp vụ.
- Không tự đặt hạn mức duyệt, quyền mở kỳ hoặc quy trình phê duyệt khi chưa được chủ nghiệp vụ xác nhận.
- Quyền chi tiết chưa được xác nhận phải ghi Pending G0.

## 4.3. Ma trận quyền dự kiến

| Chức năng | Kế toán viên | Kế toán trưởng | Kiểm soát viên |
|---|---|---|---|
| Xem chứng từ | Theo phạm vi | Theo phạm vi | Theo quyền |
| Lập chứng từ | Dự kiến có | Theo phê duyệt | Không |
| Sửa chứng từ nháp | Dự kiến có | Theo phê duyệt | Không |
| Duyệt chứng từ | Không mặc định | Theo hạn mức | Không |
| Ghi sổ | Không mặc định | Theo phê duyệt | Không |
| Xem nhật ký | Theo quyền | Có | Có |
| Khóa kỳ | Không | Theo phê duyệt | Không |

Ma trận này là cơ sở thiết kế và thảo luận, không phải chính sách quyền đã được chủ nghiệp vụ phê duyệt.

## 4.4. Hiện trạng triển khai

Các công việc nền tảng đã thực hiện:

- Sử dụng cấu hình Spatie Laravel Permission mặc định của lõi ERP.Core (không ghi đè `config/permission.php` dùng chung).
- Đã xác nhận `App\Models\User` có sẵn trait `HasRoles` và bảng phân quyền từ lõi hệ thống.
- Đã tạo Seeder `Modules/Accounting/Database/Seeders/AccountingRoleSeeder.php` để khởi tạo ba Role (`Kế toán viên`, `Kế toán trưởng`, `Kiểm soát viên`) và gán quyền `access Accounting` (chạy lặp lại an toàn với `firstOrCreate`, không tự gán role cho tài khoản người dùng).

Trạng thái:

- Tạo Role: Đã thực hiện.
- Gán quyền truy cập Accounting: Đã thực hiện.
- Kiểm thử quyền nghiệp vụ chi tiết: Chưa thực hiện.
- Phê duyệt ma trận quyền chính thức: Pending G0.

Việc ba vai trò cùng có `access Accounting` chỉ thể hiện quyền truy cập phân hệ, không đồng nghĩa chúng có quyền nghiệp vụ giống nhau.

---

# 5. THIẾT KẾ DỮ LIỆU VÀ RANH GIỚI SỞ HỮU

## 5.1. Dữ liệu nền tảng do Thành viên 1 điều phối

Các nhóm dữ liệu nền tảng cần xem xét:

- Đơn vị kế toán.
- Danh mục tài khoản kế toán.
- Kỳ kế toán.
- Nhật ký thao tác và truy vết.
- Các khóa tham chiếu chung.
- Cơ chế phiên bản và kiểm soát đồng thời.

Tên bảng, trường dữ liệu, kiểu dữ liệu, khóa và quan hệ cụ thể phải được thống nhất trong thiết kế ERD.

## 5.2. Sản phẩm thiết kế dữ liệu lõi của Thành viên 1

Thành viên 1 chịu trách nhiệm:

1. Lập danh sách các thực thể dữ liệu nền tảng.
2. Mô tả mục đích của từng thực thể.
3. Xác định các trường dữ liệu chính dự kiến.
4. Xác định khóa chính, khóa ngoại và quan hệ.
5. Xây dựng ERD ban đầu.
6. Xác định quyền sở hữu dữ liệu giữa các thành viên.
7. Phối hợp tránh trùng lặp bảng.
8. Ghi nhận những nội dung chưa được xác nhận tại G0.

## 5.3. Phân công thiết kế dữ liệu

| Thành viên | Nhóm dữ liệu phụ trách |
|---|---|
| Thành viên 1 | Nền tảng và dữ liệu lõi dùng chung |
| Thành viên 2 | Sổ cái, bút toán và công nợ |
| Thành viên 3 | Chi trả và đối soát ngân hàng |
| Thành viên 4 | Schema, nhãn và dữ liệu AI-01 |
| Thành viên 5 | Schema, đặc trưng và dữ liệu AI-02 |

## 5.4. Nguyên tắc sở hữu dữ liệu

- Không tạo bảng trùng lặp cho cùng một thực thể nghiệp vụ.
- Bảng dữ liệu phải có chủ sở hữu rõ ràng.
- Các module khác chỉ tham chiếu qua hợp đồng giao tiếp được thống nhất.
- Các bảng nghiệp vụ phải có khóa, quan hệ, unique/index và phương án migration phù hợp.
- Thiết kế phải tương thích MySQL, PostgreSQL và SQL Server theo kiến trúc ERP.Core.
- Không tự ý sửa bảng dùng chung mà chưa có sự thống nhất của Leader.

---

# 6. ROUTE, API VÀ HỢP ĐỒNG GIAO TIẾP

Trong Tuần 1, các thành viên phải thiết kế hợp đồng giao tiếp trước khi triển khai API.

Mỗi hợp đồng cần mô tả:

- Tên chức năng và mã MF/FR.
- Tên route và HTTP method dự kiến.
- Điều kiện xác thực và permission.
- Dữ liệu đầu vào và đầu ra.
- Quy tắc validation.
- Mã lỗi và cách xử lý ngoại lệ.
- Cơ chế revision và idempotency nếu có.
- Quan hệ với module cung cấp dữ liệu.
- Quy tắc kiểm soát quyền truy cập bản ghi.

Route và API cụ thể sẽ được thống nhất sau khi hoàn thành thiết kế chi tiết.

Không tự tạo endpoint hoặc giả lập tích hợp để tuyên bố đã hoàn thành nghiệp vụ.

---

# 7. MIGRATION, TRANSACTION VÀ TÁC VỤ NỀN

Các thay đổi database phải:

- Có migration mới.
- Có phương án nâng cấp và khôi phục.
- Không sửa migration đã chạy trong môi trường chung.
- Không sử dụng SQL phụ thuộc riêng một hệ quản trị nếu có thể tránh.
- Kiểm tra transaction và tính toàn vẹn dữ liệu.
- Có ràng buộc phù hợp với nghiệp vụ.
- Có khả năng truy vết thay đổi.

Tác vụ dài phải xử lý qua queue và có:

- Trạng thái tác vụ.
- Timeout và retry có giới hạn.
- Idempotency.
- Audit và khả năng truy vết lỗi.
- Khả năng xử lý thất bại và chạy lại an toàn.

Code nghiệp vụ phải đặt trong module sở hữu dữ liệu.

---

# 8. YÊU CẦU RIÊNG ĐỐI VỚI HAI CHỨC NĂNG AI

## 8.1. AI-01 – Xếp hạng phương án đối soát ngân hàng

Mã truy vết:

ACC-FR-06 → ACC-MF-06 → ACC-AC-06.

Yêu cầu:

- Có dữ liệu và nhãn được xác nhận.
- Có group split chống leakage.
- Có hard negatives và no-match.
- Có hai baseline.
- Có ít nhất hai ablation.
- Có metric, CI và đánh giá theo nhóm dữ liệu.
- Có checkpoint model do sinh viên tự huấn luyện.
- Có ít nhất 30 ca kiểm thử tích hợp.

Các chỉ tiêu chi tiết phải được đối chiếu với tài liệu AI_REQUIREMENTS_STANDARD.md.

## 8.2. AI-02 – Dự báo dòng tiền

Mã truy vết:

ACC-FR-07 → ACC-MF-07 → ACC-AC-07.

Yêu cầu:

- Có chuỗi thu/chi và nhãn thực tế.
- Có đặc trưng theo thời điểm chốt.
- Có ba rolling-origin folds.
- Có hai baseline.
- Có ít nhất hai ablation.
- Có metric, CI và đánh giá theo từng horizon.
- Có checkpoint model do sinh viên tự huấn luyện.
- Có ít nhất 30 ca kiểm thử tích hợp.

Các chỉ tiêu chi tiết phải được đối chiếu với tài liệu AI_REQUIREMENTS_STANDARD.md.

## 8.3. Nguyên tắc chung

- Hai chức năng phải tuân thủ `AI_REQUIREMENTS_STANDARD.md`.
- Không sử dụng API AI bên thứ ba để thay thế yêu cầu tự huấn luyện mô hình.
- Không sử dụng dữ liệu không có quyền sử dụng.
- Không để dữ liệu tương lai lọt vào tập huấn luyện hoặc đặc trưng quá khứ.
- Có manifest và checksum.
- Có báo cáo thực nghiệm và bằng chứng đánh giá.
- Không tuyên bố AI hoàn thành nếu chưa có model do sinh viên tự huấn luyện và đánh giá đạt yêu cầu.

---

# 9. YÊU CẦU KIỂM THỬ VÀ NGHIỆM THU

Các thành viên phải cung cấp bằng chứng tương ứng với công việc phụ trách.

Nhóm kiểm tra:

1. Quyền truy cập và từ chối truy cập trái quyền.
2. Phạm vi dữ liệu theo đơn vị kế toán.
3. Transaction và chống xử lý trùng.
4. Xung đột revision.
5. Migration trên môi trường phát triển.
6. Khả năng tương thích hệ quản trị cơ sở dữ liệu.
7. Dữ liệu AI, nhãn và rò rỉ dữ liệu.
8. Ánh xạ FR/MF/AC/RQ với test case.
9. Kết quả chạy và bằng chứng kiểm tra.
10. Khả năng truy vết lỗi và audit.

### Nguyên tắc nghiệm thu

- Thiết kế không đồng nghĩa với code hoàn thành.
- Code không đồng nghĩa với kiểm thử đạt.
- Kiểm thử phải có kết quả và bằng chứng.
- Các chức năng chưa được triển khai phải ghi rõ trạng thái.
- Các chính sách chưa được duyệt phải ghi Pending G0.
- Không được tự xác nhận đạt yêu cầu nếu chưa có căn cứ.

---

# 10. ĐIỀU KIỆN HOÀN THÀNH TUẦN 1 (NỀN TẢNG & G0)

## 10.1. Sản phẩm chung cuối Tuần 1

Cuối Tuần 1, nhóm cần đạt:

- Hồ sơ `CUSTOMIZATION.md`, `APPROVAL.md` và danh sách chính sách `Pending G0` sẵn sàng trình duyệt.
- Repository nhóm (`Khanhlinhnguyen10/LTW`), quy trình Fork/PR và nhánh chức năng hoạt động thông suốt trên máy 5 thành viên.
- Môi trường Docker chạy được bài mẫu Accounting và Seeder 3 vai trò nền tảng.
- ERD dữ liệu lõi và ranh giới sở hữu bảng giữa 5 thành viên được thống nhất.
- Thiết kế bảng dữ liệu, hợp đồng giao tiếp (API contract) và phác thảo giao diện cho `MF-01` đến `MF-04` hoàn thành.
- Kế hoạch thực nghiệm (`experiment_protocol.md`), khảo sát nguồn dữ liệu hợp pháp và schema đầu vào/đầu ra cho `AI-01`, `AI-02` hoàn thành.

## 10.2. Sản phẩm từng thành viên (Tuần 1 vs Tuần 2–5)

| Thành viên | Sản phẩm bàn giao cuối Tuần 1 (Nền tảng & G0) | Giai đoạn triển khai tiếp theo (Tuần 2 – Tuần 5) |
|---|---|---|
| TV1 | Hồ sơ custom & duyệt G0, cấu hình repo/fork, khung module, Seeder 3 vai trò, ERD dữ liệu lõi, chạy Docker | Tuần 2–3: Code `MF-05` & review PR; Tuần 4: Hạ tầng Docker/Queue/Allowlist; Tuần 5: Offline proof (`LOCAL-03`) & tích hợp phát hành `main` |
| TV2 | Thiết kế bảng sổ cái & công nợ (`MF-01`, `MF-02`), API contract, phác thảo UI | Tuần 2–3: Migrations, Models, Services & UI `MF-01`, `MF-02`; Tuần 4–5: Tích hợp liên phân hệ & kiểm thử hồi quy |
| TV3 | Thiết kế bảng chi trả & đối soát (`MF-03`, `MF-04`), API contract, phác thảo UI, chốt schema với TV4 | Tuần 2–3: Migrations, Models, Services & UI `MF-03`, `MF-04`; Tuần 4–5: Gắn UI gợi ý `AI-01` & kiểm thử đồng thời |
| TV4 | `experiment_protocol.md` `AI-01`, khảo sát nguồn dữ liệu, schema & hướng dẫn gán nhãn | Tuần 2: Dataset sàn + group split + manifest (**G1**); Tuần 3: Baselines + Train + Ablation (**G2**); Tuần 4: Tích hợp Docker/Queue + 30 ca test (**G3**); Tuần 5: Test toàn hệ thống (**G4**) |
| TV5 | `experiment_protocol.md` `AI-02`, khảo sát nguồn dữ liệu, schema & thiết kế đặc trưng `as-of` | Tuần 2: Dataset sàn + rolling folds + manifest (**G1**); Tuần 3: Baselines + Train + Ablation (**G2**); Tuần 4: Tích hợp Docker/Queue/UI + 30 ca test (**G3**); Tuần 5: Chủ trì QA toàn hệ thống (**G4**) |

## 10.3. Điều kiện duyệt G0

Chủ nghiệp vụ và Leader phải xác nhận:

- Phạm vi nghiệp vụ.
- Tác nhân và quyền.
- Sơ đồ tài khoản.
- Chuẩn kế toán và chính sách thuế.
- Hạn mức và nguyên tắc duyệt.
- Precision và tolerance.
- Quyền mở lại kỳ.
- Nguồn và quyền sử dụng dữ liệu AI.
- Tính khả thi của dữ liệu.
- Phương án thực nghiệm.
- Ranh giới sở hữu dữ liệu giữa các thành viên.

Các nội dung chưa xác nhận phải ghi Pending G0 và không được tự hiện thực thành quy tắc nghiệp vụ.

---

# 11. QUY ĐỊNH TÍCH HỢP REPOSITORY

- Thành viên phát triển trên fork riêng.
- Mỗi thay đổi phải có mã FR/MF/AC và hồ sơ khai báo liên quan.
- Thành viên commit và push trên fork của mình.
- Thành viên gửi Pull Request về repository gốc để Leader review.
- Chỉ Leader được push, merge, tích hợp và phát hành trên repository gốc.
- Pull Request phải có mô tả thay đổi, diff, kết quả kiểm thử và kế hoạch migration nếu có.
- Không đưa mật khẩu, token, dữ liệu cá nhân, database dump hoặc model weights dung lượng lớn vào repository.
- Không tự ý sửa các thay đổi của thành viên khác khi chưa thống nhất.
- Các thay đổi phải tuân thủ CUSTOMIZATION_GUIDE.md.

---

# 12. TRẠNG THÁI HỒ SƠ

| Thuộc tính | Giá trị |
|---|---|
| Mã thay đổi | ACC-CUSTOM-001 |
| Phiên bản | 0.3 |
| Trạng thái | Draft – Chờ review và duyệt G0 |
| Người phụ trách | Leader nhóm Accounting |
| Repository | Khanhlinhnguyen10/LTW |
| Phân hệ | Accounting |
| Phạm vi tài liệu | Kế hoạch tổng thể 05 tuần và nền tảng triển khai Tuần 1 |

### Lịch sử cập nhật

| Phiên bản | Nội dung |
|---|---|
| 0.1 | Tạo bản đầu hồ sơ khai báo tùy biến Accounting. |
| 0.2 | Cập nhật kế hoạch Tuần 1 của năm thành viên; làm rõ phạm vi MF-01 đến MF-04, nhiệm vụ AI-01 và AI-02; bổ sung thiết kế dữ liệu lõi, ERD, ma trận quyền dự kiến và điều kiện nghiệm thu. |
| 0.3 | Điều chỉnh lộ trình sang 05 tuần giãn nhịp: Tuần 1 tập trung nắm cốt lõi, chốt G0 và thiết kế nền tảng; Tuần 2–3 xây dựng CSDL, chức năng và huấn luyện AI (G1–G2); Tuần 4 tích hợp cơ bản (G3); Tuần 5 tích hợp toàn bộ và kiểm thử hệ thống (G4). Bổ sung nguồn tham khảo chính thức và Seeder 3 vai trò. |

### Trạng thái phê duyệt

- Người lập: Leader nhóm Accounting.
- Người review kỹ thuật: Chờ xác nhận.
- Chủ nghiệp vụ: Chờ xác nhận.
- Phê duyệt G0: Pending.

**Lưu ý:** Phiên bản 0.2 là hồ sơ khai báo và kế hoạch triển khai. Những nội dung chưa được review hoặc phê duyệt không được xem là yêu cầu nghiệp vụ chính thức đã chốt.