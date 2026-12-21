# Bộ yêu cầu phân hệ Sản xuất (Manufacturing)

> **BẮT BUỘC ĐỌC TRƯỚC KHI LÀM:** [Hướng dẫn kỹ thuật custom ERP.Core](../../CUSTOMIZATION_GUIDE.md). Phải khai báo thay đổi, nguồn nghiệp vụ và mã FR/MF/AC trước khi code. Thành viên commit trên fork; **chỉ Leader được ghi/tích hợp vào repo gốc**.

> **Bắt buộc bổ sung:** [Chuẩn AI tự build model](../../AI_REQUIREMENTS_STANDARD.md), [nguồn phần mềm](../../REFERENCE_SOURCES.md) và [hiện trạng triển khai](../../IMPLEMENTATION_AUDIT.md). CRUD hoặc hai nút gọi model tải sẵn không đạt nghiệm thu.

> **Đọc code mẫu trước khi sửa:** [Hướng dẫn thực hành 24 module](../../STUDENT_EXAMPLES.md) và [chú thích riêng của phân hệ](Examples/README.md).

- Phiên bản tài liệu: 2.0, rà soát ngày 15/12/2026 (bản đầu 14/12/2026).
- Trạng thái: Dự thảo yêu cầu nghiệp vụ; dùng để thống nhất phạm vi và thiết kế, không xác nhận tính năng đã triển khai.
- Mã yêu cầu: MFG; nơi lưu: Modules/Manufacturing/REQUIREMENTS.md.

## 1. Mục tiêu và phạm vi

Quản lý định mức, nhu cầu nguyên liệu, lệnh sản xuất và ghi nhận sản lượng; truy vết tiêu hao, phế phẩm và lô thành phẩm.

Năm luồng ở mục 6 và hai luồng AI ở mục 13 là phạm vi chức năng bắt buộc; mục 12 làm rõ hợp đồng dữ liệu và độ khó của từng luồng gốc. Dữ liệu nghiệp vụ thuộc doanh nghiệp/đơn vị được cấp quyền; mã định danh phải truy vết được về hồ sơ nguồn.

## 2. Căn cứ và truy vết nguồn

- Đặc tả ERP.Core, mục 4: xác định phân hệ và phạm vi nghiệp vụ; mục 5–7: module, phân quyền, dữ liệu và triển khai.
- Phiếu Phieu_SP27SE047.docx, mục 3.2(c), 3.2(d), 3.2(f): tham khảo cách tách tác nhân, yêu cầu chức năng, phi chức năng, tính nhất quán và đầu ra.
- Phiếu đăng ký mô tả Cronks; không coi nghiệp vụ game/IoT hoặc stack trong phiếu là yêu cầu ERP. Phạm vi ERP được đối chiếu thêm phần mềm chính thức tại mục 11/13. Quy tắc doanh nghiệp chưa có căn cứ phải chốt ở G0, không được tự hiện thực như nghiệp vụ mặc định.
- Xem [nguồn, quy ước và mục lục chung](../../REQUIREMENTS.md).

## 3. Tác nhân và phân quyền

| Tác nhân | Quyền và phạm vi |
| --- | --- |
| Kỹ thuật sản xuất | Quản lý BOM và quy trình. |
| Điều độ/Quản đốc | Lập, duyệt và điều hành lệnh. |
| Nhân viên sản xuất/Kiểm tra | Ghi tiêu hao, sản lượng và kết quả kiểm tra. |

Mọi thao tác được kiểm tra quyền tại máy chủ, kể cả mở trực tiếp đường dẫn, tải file, xuất báo cáo và tác vụ nền. Tắt phân hệ phải chặn truy cập mới; tác vụ đang xử lý phải có trạng thái truy vết.

## 4. Dữ liệu và vòng đời nghiệp vụ

| Hồ sơ/dữ liệu | Thông tin tối thiểu | Trạng thái hoặc vòng đời |
| --- | --- | --- |
| BOM/Quy trình | Thành phẩm, phiên bản, nguyên liệu, định mức, hiệu lực | Nháp → Duyệt → Hiệu lực → Ngừng dùng |
| Lệnh sản xuất | Sản phẩm, lượng, BOM chụp, lịch, nguồn nhu cầu | Kế hoạch → Duyệt → Đang chạy → Hoàn tất/Đóng |
| Ghi nhận sản xuất | Lô, tiêu hao, đạt, lỗi, phế phẩm, người ghi | Nháp → Xác nhận → Đối soát |

Các nhánh hủy, từ chối hoặc điều chỉnh phải giữ lý do và liên kết bản gốc. Chuyển trạng thái đã xác nhận cần kiểm tra phiên bản hồ sơ để tránh ghi đè thay đổi đồng thời.

## 5. Yêu cầu chức năng và quy tắc

| Mã | Yêu cầu | Luồng truy vết |
| --- | --- | --- |
| MFG-FR-01 | Hệ thống phải hỗ trợ soạn và duyệt định mức sản xuất. BOM có phiên bản và hiệu lực truy vết được. | MFG-MF-01 |
| MFG-FR-02 | Hệ thống phải hỗ trợ lập kế hoạch và tính thiếu hụt nguyên liệu. Có kế hoạch và danh sách thiếu hụt có nguồn tính. | MFG-MF-02 |
| MFG-FR-03 | Hệ thống phải hỗ trợ phát hành lệnh và cấp nguyên liệu. Lệnh đang chạy truy được nguyên liệu đã cấp. | MFG-MF-03 |
| MFG-FR-04 | Hệ thống phải hỗ trợ ghi sản lượng và kiểm tra thành phẩm. Thành phẩm nhập kho liên kết lệnh và lô nguyên liệu. | MFG-MF-04 |
| MFG-FR-05 | Hệ thống phải hỗ trợ đóng lệnh và đối soát tiêu hao. Lệnh đóng có số liệu cân đối và chênh lệch được giải thích. | MFG-MF-05 |
| MFG-FR-06 | Hệ thống phải hỗ trợ phát hiện lỗi ngoại quan từ ảnh kiểm tra thành phẩm bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | MFG-MF-06 |
| MFG-FR-07 | Hệ thống phải hỗ trợ dự báo thời lượng công đoạn và ảnh hưởng chi phí bằng model sinh viên tự huấn luyện, có nguồn, đánh giá và kiểm tra quyền theo mục 13. | MFG-MF-07 |

1. Lệnh dùng phiên bản BOM đã chốt; thay BOM không sửa ngầm lệnh đang chạy.
2. Nhập/xuất kho nguyên liệu và thành phẩm phải qua Inventory.
3. Sản lượng đạt, lỗi và phế phẩm phải có số lượng, đơn vị và căn cứ; không mặc định hàng đã đạt kiểm tra.

## 6. Main flows

### MFG-MF-01 — Soạn và duyệt định mức sản xuất

- **Tác nhân chính:** Kỹ thuật, Người duyệt.
- **Kích hoạt:** Có sản phẩm mới hoặc thay định mức.
- **Tiền điều kiện:** Có danh mục sản phẩm và đơn vị quy đổi.
- **Yêu cầu liên quan:** MFG-FR-01.

**Luồng chính**

1. Chọn thành phẩm và phiên bản BOM.
2. Nhập nguyên liệu, lượng chuẩn và công đoạn.
3. Kiểm tra đơn vị, vòng lặp và hiệu lực.
4. Trình người có quyền duyệt.
5. Công bố phiên bản để dùng cho lệnh mới.

**Hậu điều kiện:** BOM có phiên bản và hiệu lực truy vết được.

**Nhánh thay thế và ngoại lệ**

- BOM vòng lặp: chặn duyệt.
- Thiếu nguyên liệu/đơn vị: yêu cầu bổ sung.

**Tiêu chí chấp nhận MFG-AC-01:** Lệnh cũ giữ đúng BOM đã chụp dù có bản mới.

### MFG-MF-02 — Lập kế hoạch và tính thiếu hụt nguyên liệu

- **Tác nhân chính:** Điều độ.
- **Kích hoạt:** Đến kỳ lập kế hoạch hoặc có đơn mới.
- **Tiền điều kiện:** Có nhu cầu thành phẩm và BOM hiệu lực.
- **Yêu cầu liên quan:** MFG-FR-02.

**Luồng chính**

1. Tổng hợp nhu cầu và ngày cần.
2. Tính nguyên liệu theo BOM được chọn.
3. Đối chiếu tồn khả dụng và lệnh đang có.
4. Xác định thiếu hụt cùng năng lực sản xuất.
5. Lập đề xuất lệnh và nhu cầu mua bổ sung.

**Hậu điều kiện:** Có kế hoạch và danh sách thiếu hụt có nguồn tính.

**Nhánh thay thế và ngoại lệ**

- Dữ liệu tồn thay đổi: tính lại trước duyệt.
- Không có BOM: giữ nhu cầu chưa lập kế hoạch.

**Tiêu chí chấp nhận MFG-AC-02:** Không đề xuất mua trùng phần đã có nguồn đáp ứng hợp lệ.

### MFG-MF-03 — Phát hành lệnh và cấp nguyên liệu

- **Tác nhân chính:** Quản đốc, Thủ kho.
- **Kích hoạt:** Chuẩn bị chạy sản xuất.
- **Tiền điều kiện:** Lệnh được duyệt và nguồn lực đủ điều kiện.
- **Yêu cầu liên quan:** MFG-FR-03.

**Luồng chính**

1. Chọn lệnh và lịch dự kiến.
2. Xác nhận BOM chụp và lượng cần làm.
3. Yêu cầu kho giữ/cấp nguyên liệu theo lô.
4. Đối chiếu lượng được cấp và thiếu còn lại.
5. Cho chạy lệnh khi đạt điều kiện bắt đầu.

**Hậu điều kiện:** Lệnh đang chạy truy được nguyên liệu đã cấp.

**Nhánh thay thế và ngoại lệ**

- Thiếu nguyên liệu: giữ chờ hoặc duyệt chạy từng phần.
- Cấp sai lô: yêu cầu điều chỉnh trước dùng.

**Tiêu chí chấp nhận MFG-AC-03:** Xác nhận cấp lại không làm xuất kho nguyên liệu hai lần.

### MFG-MF-04 — Ghi sản lượng và kiểm tra thành phẩm

- **Tác nhân chính:** Nhân viên sản xuất, Kiểm tra.
- **Kích hoạt:** Hoàn thành một đợt sản xuất.
- **Tiền điều kiện:** Có lệnh đang chạy và công đoạn được giao.
- **Yêu cầu liên quan:** MFG-FR-04.

**Luồng chính**

1. Ghi số lượng làm ra theo lô.
2. Ghi tiêu hao thực tế và phế phẩm.
3. Thực hiện kiểm tra theo tiêu chí đã chốt.
4. Phân loại đạt, cần xử lý hoặc cách ly.
5. Yêu cầu nhập kho lượng được chấp nhận.

**Hậu điều kiện:** Thành phẩm nhập kho liên kết lệnh và lô nguyên liệu.

**Nhánh thay thế và ngoại lệ**

- Sản lượng vượt dung sai: cần duyệt.
- Chưa kiểm tra: không tự thành tồn khả dụng.

**Tiêu chí chấp nhận MFG-AC-04:** Lượng chưa đạt kiểm tra không được xuất bán như hàng đạt.

### MFG-MF-05 — Đóng lệnh và đối soát tiêu hao

- **Tác nhân chính:** Quản đốc, Kế toán sản xuất.
- **Kích hoạt:** Lệnh hoàn thành hoặc bị dừng.
- **Tiền điều kiện:** Các đợt ghi nhận đã được rà soát.
- **Yêu cầu liên quan:** MFG-FR-05.

**Luồng chính**

1. Đối chiếu sản lượng và mục tiêu lệnh.
2. Tổng hợp nguyên liệu cấp, dùng và trả.
3. So sánh định mức với thực tế.
4. Duyệt chênh lệch và bàn giao số liệu chi phí.
5. Đóng lệnh, lưu truy vết và việc còn tồn.

**Hậu điều kiện:** Lệnh đóng có số liệu cân đối và chênh lệch được giải thích.

**Nhánh thay thế và ngoại lệ**

- Còn nguyên liệu chưa xử lý: không bỏ qua đối soát.
- Ghi nhận đến muộn: mở điều chỉnh có quyền.

**Tiêu chí chấp nhận MFG-AC-05:** Truy ngược được lô thành phẩm tới lệnh và nguyên liệu liên quan.

## 7. Tích hợp liên phân hệ

| Phân hệ liên quan | Hợp đồng nghiệp vụ và trách nhiệm dữ liệu |
| --- | --- |
| Inventory | Đặt giữ/xuất nguyên liệu, nhập thành phẩm và hàng cách ly. |
| Purchase | Bàn giao thiếu hụt nguyên liệu thành nhu cầu mua. |
| Planning / Accounting | Bố trí năng lực và nhận số liệu để đối soát chi phí. |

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

- Kiểm thử lệnh chạy từng phần, dừng giữa chừng và trả nguyên liệu dư.
- Đối chiếu sản lượng đạt/lỗi và biến động kho từ một lệnh.

## 9. Giả định, giới hạn và điểm cần chốt

- Cần chốt dung sai, công đoạn và quy tắc kiểm tra chất lượng.
- Điều khiển máy, firmware và tối ưu kế hoạch nâng cao không thuộc phạm vi mặc định.
- Các ngưỡng, biểu mẫu, chính sách và phân quyền chi tiết cần chủ nghiệp vụ phê duyệt trước khi triển khai hoặc nghiệm thu.
- Các yêu cầu cần đối chiếu quy định chuyên ngành hoặc nhà cung cấp phải được xác nhận riêng; tài liệu này không xác nhận tuân thủ pháp lý hay chứng nhận tích hợp.

## 10. Điều kiện hoàn thành bộ yêu cầu

- Chủ nghiệp vụ duyệt 7 main flow (5 nghiệp vụ và 2 AI), các nhánh lỗi và các mã MFG-AC tương ứng.
- Thiết kế màn hình, API và dữ liệu phải truy vết về mã FR/MF; các trường hợp chưa hỗ trợ được ghi nhận rõ.
- Nghiệm thu phải có dữ liệu mẫu, kết quả mong đợi, bằng chứng phân quyền, chống trùng và xử lý lỗi; mô tả yêu cầu không thay thế bằng chứng kiểm thử.

<!-- ERP_AI_AUDIT_V2 -->

## 11. Phần mềm tham khảo, phạm vi và hiện trạng

**Phạm vi phải triển khai:** 5 luồng nghiệp vụ gốc với hợp đồng RQ-CORE ở mục 12 và đúng 2 chức năng AI tự build model ở mục 13; phải chạy end-to-end trên dữ liệu/nguồn có quyền, không chỉ CRUD. Các policy chưa chốt không được tự đặt để lấp chỗ trống.

**Hiện trạng 15/12/2026:** đã có [tính năng mẫu có chú thích](Examples/README.md), [workflow](Examples/Workflow.php), bản nháp có revision/ACL/audit và kiểm tra qua queue tại `/modules/manufacturing/examples`. Đây là vùng đào tạo `training_*`, chưa phải triển khai đủ 5 luồng nghiệp vụ thật hoặc hai model tự huấn luyện. Tài liệu yêu cầu không phải biên bản nghiệm thu.

| Yêu cầu / luồng nền | Phần mềm và dẫn chứng cụ thể | Cách sử dụng và giới hạn |
| --- | --- | --- |
| MFG-FR-01 / MFG-MF-01 | [Odoo 18: Bill of materials](https://www.odoo.com/documentation/18.0/applications/inventory_and_mrp/manufacturing/basic_setup/bill_configuration.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-01 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| MFG-FR-02 / MFG-MF-02 | [Odoo 18: Master production schedule](https://www.odoo.com/documentation/18.0/applications/inventory_and_mrp/manufacturing/workflows/use_mps.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-02 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| MFG-FR-03 / MFG-MF-03 | [Odoo 18: Two-step manufacturing](https://www.odoo.com/documentation/18.0/applications/inventory_and_mrp/manufacturing/basic_setup/two_step_manufacturing.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-03 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| MFG-FR-04 / MFG-MF-04 | [Odoo 18: Quality checks](https://www.odoo.com/documentation/18.0/applications/inventory_and_mrp/quality/quality_management/quality_checks.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-04 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |
| MFG-FR-05 / MFG-MF-05 | [Odoo 18: Manufacturing order costs](https://www.odoo.com/documentation/18.0/applications/inventory_and_mrp/manufacturing/basic_setup/mo_costs.html) | Dùng làm căn cứ đối tượng/thao tác liên quan; RQ-CORE-05 bên dưới là hợp đồng hiện thực ERP.Core. Chi tiết policy chưa được nguồn chứng minh phải chốt trước code. |

**Các điểm phải có xác nhận G0:** BoM effectivity, yield/scrap/rework, tolerance vật tư, đơn vị thời lượng và quyền kết luận kiểm định. ML duration nhiều biến là giải pháp ERP.Core, không phải tuyên bố thuật toán duration Odoo.

Nguồn/cảnh báo vòng đời được quản lý tại [REFERENCE_SOURCES.md](../../REFERENCE_SOURCES.md). Các nguồn chỉ là mục lục không được dùng làm bằng chứng cho approval, công thức hoặc chính sách chi tiết. Với phần chuyển thể từ phần mềm khác, chỉ kế thừa hành vi đã nêu, không tuyên bố target giống toàn bộ sản phẩm.

## 12. RQ nghiệp vụ làm rõ độ sâu triển khai

Mỗi dòng là hợp đồng bổ sung bắt buộc cho MF tương ứng. Dữ liệu/khóa/version phải có trong thiết kế; mẫu số dưới đây là dữ liệu kiểm tra, không phải định mức doanh nghiệp. Áp dụng transaction, idempotency, ACL và audit theo hướng dẫn custom.

| Mã RQ / main flow | Input và đối tượng cần thiết kế | Ràng buộc và logic phải hiện thực | Tình huống nghiệm thu bổ sung |
| --- | --- | --- | --- |
| MFG-RQ-CORE-01 / MFG-MF-01 | BoM/version, components, yield/scrap policy và operations. | Không vòng BoM, UoM hợp lệ; version đã dùng bởi lệnh không sửa âm thầm. | Thay BoM không đổi nhu cầu lệnh đang chạy; thành phần vòng bị phát hiện. |
| MFG-RQ-CORE-02 / MFG-MF-02 | MO demand, stock/reservation, work centers và operation dependency. | Chạy mô phỏng trước phát hành; phần thiếu không được coi sẵn có. | Hai MO tranh cùng nguyên liệu không được reserve vượt tồn; duration AI là estimate có interval. |
| MFG-RQ-CORE-03 / MFG-MF-03 | MO version, pick components, lot và số lượng cấp. | Phiếu cấp và MO liên kết, retry không cấp lặp; phần thiếu phải theo backorder. | Cấp từng phần và lỗi giữa bước không làm mất dấu lượng đã cấp. |
| MFG-RQ-CORE-04 / MFG-MF-04 | Produced quantity, lot/serial, inspection evidence và defect labels. | Phân biệt đạt/chờ kiểm/lỗi; model ảnh chỉ đề nghị cho người kiểm định. | Ảnh dự đoán đạt nhưng người kiểm định từ chối phải giữ quyết định cuối và trace model. |
| MFG-RQ-CORE-05 / MFG-MF-05 | Consumed/produced/scrap/rework, actual duration và cost rates. | Đối soát input/output theo policy; khóa kết quả và truy tới chứng từ kho. | Hoàn tất hai lần không tiêu hao lần hai; chênh tiêu hao/định mức phải có reason. |

Không đạt nếu chỉ có tạo/sửa/xóa bảng: phải trình diễn từng điều kiện trên, cập nhật trạng thái và tích hợp với hồ sơ nguồn thực; chỗ tích hợp chưa có phải ghi pending và không tự đánh dấu thành công bằng mock. Mock chỉ dùng ở kiểm thử hợp đồng, không dùng để tuyên bố end-to-end hoàn tất.

## 13. Hai chức năng AI bắt buộc do sinh viên tự build model

Áp dụng toàn bộ [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md): tự huấn luyện/fine-tune tham số, có checkpoint, hai baseline, hai ablation, data split chống leakage, metric/slices/CI, 30 ca tích hợp cho mỗi chức năng và vận hành nội bộ. Các ngưỡng là yêu cầu đề bài chưa có kết quả đo; chỉ được điều chỉnh qua G0 trước train.

### 13.1. MFG-AI-01 — Phát hiện lỗi ngoại quan từ ảnh kiểm tra thành phẩm

- **Yêu cầu chức năng:** MFG-FR-06; main flow MFG-MF-06; nghiệm thu MFG-AC-06.
- **Phần mềm và dẫn chứng:** [SAP-VISUAL: SAP Digital Manufacturing — Visual Inspection – Process Overview](https://help.sap.com/docs/SAP_DIGITAL_MANUFACTURING/ai-ml-scenarios-management/vi-prerequisites); [SAP-VISUAL-MODE: SAP Digital Manufacturing — Visual Inspection Modes](https://help.sap.com/docs/sap-digital-manufacturing/ai-ml-scenarios-management/visual-inspection-mode).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| MFG-AI-01-RQ-01 — Dữ liệu và nhãn | **Input:** Ảnh sản phẩm/lô ở điểm kiểm tra, loại sản phẩm và điều kiện chụp; có quyền dùng ảnh. **Target/ground truth:** Ảnh/bbox/mask lỗi do người kiểm định gán; ít nhất ba dạng lỗi và lớp đạt. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| MFG-AI-01-RQ-02 — Model phải tự học | Fine-tune CNN/ViT detector hoặc segmenter; augment chỉ trong train, hiệu chỉnh ngưỡng theo loại lỗi. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| MFG-AI-01-RQ-03 — Quy mô và split | Sàn: 1.000 ảnh từ ≥200 sản phẩm/lô, ba loại lỗi + đạt; ≥30 sản phẩm/lô test mỗi lớp. Group theo cùng sản phẩm/lô trước augment, holdout điều kiện chụp/nhóm phù hợp; không chia ảnh gần trùng sang train và test. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| MFG-AI-01-RQ-04 — Output và giải thích | Loại lỗi, bbox/mask, confidence, ảnh gốc và model_version. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| MFG-AI-01-RQ-05 — Độ khó bắt buộc | Vết bẩn giống lỗi; ánh sáng đổi; loại hàng mới; khuyết tật nhỏ; nhiều ảnh cùng một sản phẩm. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| MFG-AI-01-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Feature + linear classifier và backbone pretrained chưa fine-tune. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| MFG-AI-01-RQ-07 — Chất lượng định lượng | Nhóm metric **Vision**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| MFG-AI-01-RQ-08 — Gắn vào nghiệp vụ | MFG-MF-04: chế độ assisted, người kiểm định xác nhận; không tự chứng nhận hay loại bỏ lô. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| MFG-AI-01-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| MFG-AI-01-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ MFG-FR-06 → MFG-MF-06 → MFG-AC-06 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### MFG-MF-06 — Phát hiện lỗi ngoại quan từ ảnh kiểm tra thành phẩm

- **Tác nhân chính:** Người lập kế hoạch sản xuất, người kiểm định và quản lý sản xuất; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại MFG-MF-04; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** MFG-FR-06, toàn bộ MFG-AI-01-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Ảnh sản phẩm/lô ở điểm kiểm tra, loại sản phẩm và điều kiện chụp.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Ảnh/bbox/mask lỗi do người kiểm định gán; ít nhất ba dạng lỗi và lớp đạt.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Fine-tune CNN/ViT detector hoặc segmenter; augment chỉ trong train, hiệu chỉnh ngưỡng theo loại lỗi.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm Loại lỗi, bbox/mask, confidence, ảnh gốc và model_version; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: MFG-MF-04: chế độ assisted, người kiểm định xác nhận; không tự chứng nhận hay loại bỏ lô.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Vết bẩn giống lỗi; ánh sáng đổi; loại hàng mới; khuyết tật nhỏ; nhiều ảnh cùng một sản phẩm; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận MFG-AC-06:** đáp ứng mười RQ của MFG-AI-01, ngưỡng nhóm Vision đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.

### 13.2. MFG-AI-02 — Dự báo thời lượng công đoạn và ảnh hưởng chi phí

- **Yêu cầu chức năng:** MFG-FR-07; main flow MFG-MF-07; nghiệm thu MFG-AC-07.
- **Phần mềm và dẫn chứng:** [ODOO-MO: Odoo 18 Manufacturing — Manufacturing order costs](https://www.odoo.com/documentation/18.0/applications/inventory_and_mrp/manufacturing/basic_setup/mo_costs.html).
- **Ranh giới tham khảo:** nguồn chứng minh hành vi nêu ở registry; model tự huấn luyện, cách gán nhãn và ngưỡng là yêu cầu ERP.Core. Mọi biến thể áp vào thực thể ERP phải giữ ranh giới dữ liệu và policy tại mục 11.

| Mã RQ | Yêu cầu bắt buộc, có thể kiểm chứng |
| --- | --- |
| MFG-AI-02-RQ-01 — Dữ liệu và nhãn | **Input:** Operation/BoM version, work center, quantity, setup time và lịch sử chạy trước lúc phát lệnh. **Target/ground truth:** Giờ setup/chạy thực tế theo operation sau đóng; downtime và chờ được tách nhãn. Chốt schema, cutoff/horizon, nguồn và quyền trong manifest; không suy nhãn từ output model. |
| MFG-AI-02-RQ-02 — Model phải tự học | Huấn luyện quantile model theo operation/work center, có tác động batch size và nhánh cold-start. Phải nộp train code, objective/loss, cấu hình, seed, artifact checksum và checkpoint/adapter thay đổi. Đây là phương án kỹ thuật ERP.Core, không khẳng định vendor dùng đúng kiến trúc này. |
| MFG-AI-02-RQ-03 — Quy mô và split | Sàn: 2.000 đối tượng đủ kết quả, ≥20 nhóm; holdout thời gian và nhóm mới. Split theo thời gian phát sinh và holdout nhóm mới; chỉ feature đã biết lúc ước lượng, nhãn censored/partial không thay bằng 0. Áp dụng DATA-01..04; nếu chưa có dữ liệu đủ phải dừng G0, không dựng test ngẫu nhiên để đạt số lượng. |
| MFG-AI-02-RQ-04 — Output và giải thích | p50/p90 giờ công đoạn và ước tính chi phí dùng đơn giá nghiệp vụ đã chốt. Output có input_snapshot, cutoff, model_version, source/schema version, confidence/uncertainty phù hợp và trạng thái abstained khi không đủ căn cứ. |
| MFG-AI-02-RQ-05 — Độ khó bắt buộc | Đổi BoM; batch nhỏ; máy dừng; rework; chạy nhiều lệnh song song. Phải có dữ liệu và kết quả mong đợi cho từng nhóm; ngoài happy path phải xử lý ít nhất hai điều kiện khó cùng xuất hiện, không chỉ test từng lỗi đơn lẻ. |
| MFG-AI-02-RQ-06 — So sánh công bằng | Hai baseline tối thiểu: Default Duration/rolling mean như nguồn Odoo và hồi quy tuyến tính theo lượng. Cùng split/input/candidate pool; ít nhất hai ablation theo EXP-03. Nếu baseline liệt kê một họ rule/model, phải triển khai thêm đối chứng thống kê hoặc backbone đóng băng để đủ hai. |
| MFG-AI-02-RQ-07 — Chất lượng định lượng | Nhóm metric **Regression**, ngưỡng tại mục 5 chuẩn AI: nộp metric chính/phụ, CI/slices, calibration/coverage nếu có. Cải thiện so baseline mạnh nhất đã khóa; không tự hạ ngưỡng sau khi mở test. Ngưỡng là yêu cầu đề bài, chưa phải kết quả đo. |
| MFG-AI-02-RQ-08 — Gắn vào nghiệp vụ | MFG-MF-02/05: mô phỏng kế hoạch/chi phí; nguồn không gọi đây là ML, phần học nhiều biến là yêu cầu kỹ thuật ERP.Core. Giữ trạng thái đề nghị và chứng từ gốc riêng; áp dụng kết quả phải qua quyền, version check, validator và xác nhận con người. |
| MFG-AI-02-RQ-09 — Chạy nội bộ và vận hành | Train/infer/evaluate bằng model nhóm tự vận hành; không dùng API ngoài để thay phần học. Job có idempotency, retry/timeout/failed state, model registry/checksum; stale source/ACL làm kết quả hết hiệu lực. Áp dụng SYS-01..04 và LOCAL-01..03 khi xử lý qua Module AI. |
| MFG-AI-02-RQ-10 — Bằng chứng nghiệm thu | Ít nhất 30 ca tích hợp theo SYS-05, ≥20 lỗi model được phân tích, dữ liệu test độc lập và chạy lại được từ checkout sạch; demo chấp nhận/từ chối và model down. Ánh xạ MFG-FR-07 → MFG-MF-07 → MFG-AC-07 trong test matrix; thiếu artifact hoặc một gate G0..G4 thì chưa đạt. |

### MFG-MF-07 — Dự báo thời lượng công đoạn và ảnh hưởng chi phí

- **Tác nhân chính:** Người lập kế hoạch sản xuất, người kiểm định và quản lý sản xuất; role cụ thể áp dụng theo từng thao tác, không cấp tất cả quyền cho mọi tác nhân.
- **Kích hoạt:** người dùng yêu cầu gợi ý tại MFG-MF-02/05; batch chỉ được chạy theo lịch/phạm vi đã duyệt.
- **Tiền điều kiện:** G0/G1 đã chốt; model qua G2, có checkpoint nội bộ; nguồn và người yêu cầu còn quyền; dữ liệu đáp ứng schema/cutoff.
- **Yêu cầu liên quan:** MFG-FR-07, toàn bộ MFG-AI-02-RQ-01..10 và chuẩn AI chung.

**Luồng chính**

1. Chọn hồ sơ/phạm vi; server xác minh quyền và chốt snapshot của Operation/BoM version, work center, quantity, setup time và lịch sử chạy trước lúc phát lệnh.
2. Kiểm tra schema/chất lượng dữ liệu, tính feature tại cutoff; thiếu dữ kiện thì trả reason, không bịa target: Giờ setup/chạy thực tế theo operation sau đóng; downtime và chờ được tách nhãn.
3. Tạo prediction request với idempotency key, input/source/model version; đưa job vào queue phù hợp và trả mã theo dõi.
4. Worker kiểm tra lại nguồn/quyền rồi chạy checkpoint do sinh viên huấn luyện: Huấn luyện quantile model theo operation/work center, có tác động batch size và nhánh cold-start.
5. Validate kết quả và ngưỡng đã khóa; tạo đề nghị gồm p50/p90 giờ công đoạn và ước tính chi phí dùng đơn giá nghiệp vụ đã chốt; output không đủ chắc được abstain.
6. Hiển thị dữ liệu gốc, gợi ý, bằng chứng và mức chắc chắn; người dùng so sánh, sửa hoặc từ chối với lý do.
7. Khi chấp nhận, kiểm tra lại quyền/version/validator và thực hiện đúng ranh giới: MFG-MF-02/05: mô phỏng kế hoạch/chi phí; nguồn không gọi đây là ML, phần học nhiều biến là yêu cầu kỹ thuật ERP.Core.
8. Lưu quyết định và artifact/source trace; thu hồi quyền hoặc đổi nguồn làm đề nghị cũ expired; feedback chỉ vào bộ dữ liệu phiên bản sau khi review.

**Hậu điều kiện:** có kết quả proposed/abstained/failed hoặc quyết định accepted/rejected có truy vết; không thay chứng từ khi model lỗi hoặc người dùng chưa chấp nhận.

**Nhánh thay thế và ngoại lệ**

- **Ca khó nghiệp vụ:** Đổi BoM; batch nhỏ; máy dừng; rework; chạy nhiều lệnh song song; trả cảnh báo/unknown hoặc đề nghị phù hợp, không tự bỏ guardrail.
- **Nguồn/quyền đã thay:** dừng hoặc đánh dấu expired; không áp kết quả từ snapshot cũ vào bản mới.
- **Model timeout/down/OOM:** job failed có mã theo dõi, retry chống trùng; luồng nghiệp vụ gốc vẫn dùng được.
- **Chấp nhận đồng thời/retry:** một hiệu ứng nghiệp vụ duy nhất; người còn lại nhận conflict hoặc kết quả đã áp.

**Tiêu chí chấp nhận MFG-AC-07:** đáp ứng mười RQ của MFG-AI-02, ngưỡng nhóm Regression đã khóa từ G0, các ca khó có dữ liệu thật/benchmark thích hợp và 30 ca tích hợp; có checkpoint học được và bằng chứng so sánh baseline/ablation. Không nghiệm thu bằng prompt, screenshot hoặc output ghi cứng.
