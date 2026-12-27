# HỒ SƠ DUYỆT BÀI TOÁN – ACCOUNTING

**Dự án:** ERP.Core  
**Phân hệ:** Accounting (Kế toán)  
**Phiên bản:** 1.0  
**Ngày lập:** 22/12/2026  
**Nhóm thực hiện:** 05 thành viên  
**Trạng thái:** Dự thảo – Chờ chủ nghiệp vụ xác nhận G0.

---

## 1. MỤC ĐÍCH

Phân hệ Accounting được xây dựng nhằm quản lý các hoạt động kế toán trong doanh nghiệp, bao gồm lập và duyệt bút toán, ghi nhận công nợ, chi trả công nợ, đối soát ngân hàng, khóa kỳ và lập báo cáo tài chính nội bộ.

Các mục tiêu chính:

- Quản lý tập trung dữ liệu và nghiệp vụ kế toán.
- Đảm bảo bút toán cân đối giữa tổng Nợ và tổng Có.
- Liên kết công nợ với hóa đơn và chứng từ nguồn.
- Kiểm soát thao tác theo quyền người dùng.
- Lưu lịch sử hoạt động và truy vết các thay đổi.
- Hạn chế ghi nhận trùng và sai lệch dữ liệu.
- Hỗ trợ tích hợp với các phân hệ ERP.Core khác.

## 2. PHẠM VI NGHIỆP VỤ

### 2.1. Phạm vi tổng thể

Theo `Modules/Accounting/REQUIREMENTS.md`, phân hệ Accounting có 5 luồng nghiệp vụ và 2 chức năng AI bắt buộc.

| Mã | Tên luồng nghiệp vụ |
|---|---|
| ACC-MF-01 | Lập và duyệt bút toán thủ công |
| ACC-MF-02 | Ghi nhận công nợ từ hóa đơn |
| ACC-MF-03 | Duyệt chi trả công nợ nhà cung cấp |
| ACC-MF-04 | Đối soát sao kê ngân hàng |
| ACC-MF-05 | Khóa kỳ và lập báo cáo tài chính nội bộ |

Hai chức năng AI:

- ACC-AI-01: Xếp hạng phương án đối soát ngân hàng.
- ACC-AI-02: Dự báo dòng tiền theo đơn vị và kịch bản.

### 2.2. Phạm vi triển khai giai đoạn 1

Nhóm lựa chọn triển khai trước 4/5 luồng nghiệp vụ:

| Mã | Luồng nghiệp vụ | Phạm vi |
|---|---|---|
| ACC-MF-01 | Lập và duyệt bút toán thủ công | Giai đoạn 1 |
| ACC-MF-02 | Ghi nhận công nợ từ hóa đơn | Giai đoạn 1 |
| ACC-MF-03 | Duyệt chi trả công nợ nhà cung cấp | Giai đoạn 1 |
| ACC-MF-04 | Đối soát sao kê ngân hàng | Giai đoạn 1 |
| ACC-MF-05 | Khóa kỳ và lập báo cáo tài chính nội bộ | Giai đoạn sau |

Hai chức năng AI được thực hiện theo kế hoạch AI riêng.

**Lưu ý:** Việc phân kỳ không loại bỏ yêu cầu hoàn thành cuối cùng của dự án ERP.Core.

## 3. ĐỐI TƯỢNG SỬ DỤNG VÀ PHÂN QUYỀN

| Vai trò | Trách nhiệm |
|---|---|
| Kế toán viên | Lập chứng từ, nhập bút toán và thực hiện nghiệp vụ được giao. |
| Kế toán trưởng | Duyệt, ghi sổ và thực hiện thao tác quản lý theo thẩm quyền. |
| Kiểm soát viên | Đọc sổ kế toán, kiểm tra và theo dõi nhật ký; không tự sửa bút toán. |

Nguyên tắc phân quyền:

- Kiểm tra quyền tại máy chủ và cấp bản ghi.
- Giới hạn dữ liệu theo đơn vị được phân công.
- Ghi nhận người thực hiện và thời điểm thao tác.
- Tách biệt người lập và người duyệt theo chính sách được xác nhận.

## 4. MÔ TẢ NGHIỆP VỤ GIAI ĐOẠN 1

### 4.1. ACC-MF-01 – Lập và duyệt bút toán thủ công

**Mục tiêu:** Hỗ trợ lập bút toán từ chứng từ gốc, kiểm tra cân đối và gửi duyệt trước khi ghi sổ.

**Tác nhân:** Kế toán viên, Kế toán trưởng.

**Điều kiện đầu vào:**

- Có chứng từ cần hạch toán.
- Kỳ kế toán còn mở.
- Tài khoản kế toán được phép sử dụng.

**Quy trình:**

1. Chọn kỳ kế toán và chứng từ gốc.
2. Nhập tài khoản Nợ, Có và thông tin đối tượng.
3. Hệ thống kiểm tra tính cân đối và quyền hạch toán.
4. Gửi bút toán chờ duyệt.
5. Người có thẩm quyền kiểm tra và duyệt ghi sổ.
6. Hệ thống cấp số bút toán và cập nhật sổ tài khoản.

**Kết quả:** Bút toán được ghi sổ, có thông tin người lập, người duyệt và chứng từ nguồn.

**Ngoại lệ:**

- Bút toán lệch Nợ/Có bị chặn.
- Kỳ bị khóa khi duyệt thì hồ sơ được giữ để xử lý.
- Yêu cầu gửi trùng không tạo thêm bút toán.

**Tiêu chí nghiệm thu:** ACC-AC-01.

### 4.2. ACC-MF-02 – Ghi nhận công nợ từ hóa đơn

**Mục tiêu:** Ghi nhận công nợ phải thu/phải trả từ hóa đơn và liên kết với bút toán nguồn.

**Tác nhân:** Kế toán viên.

**Điều kiện đầu vào:**

- Hóa đơn hợp lệ.
- Kỳ kế toán và đối tượng được xác định.
- Có thông tin tài khoản và cấu hình thuế phù hợp.

**Quy trình:**

1. Mở hóa đơn nguồn và kiểm tra tham chiếu.
2. Chọn sơ đồ tài khoản theo loại hóa đơn.
3. Kiểm tra thuế, tiền tệ và tổng số tiền.
4. Thực hiện quy trình duyệt bút toán công nợ.
5. Ghi nhận công nợ và liên kết hóa đơn, bút toán nguồn.
6. Trả mã hạch toán về phân hệ Invoicing.

**Kết quả:** Công nợ được ghi nhận và truy vết về hóa đơn nguồn.

**Ngoại lệ:**

- Hóa đơn gửi lại không tạo công nợ trùng.
- Thiếu tài khoản thì giữ hồ sơ để xử lý, không tự suy đoán.

**Tiêu chí nghiệm thu:** ACC-AC-02.

### 4.3. ACC-MF-03 – Duyệt chi trả công nợ nhà cung cấp

**Mục tiêu:** Kiểm soát đề nghị chi trả công nợ nhà cung cấp và lưu bằng chứng thanh toán.

**Tác nhân:** Kế toán viên, Người duyệt chi.

**Điều kiện đầu vào:**

- Có công nợ phải trả còn tồn tại.
- Có thông tin nhà cung cấp.
- Người thực hiện có quyền tương ứng.

**Quy trình:**

1. Chọn nhà cung cấp và khoản nợ.
2. Nhập số tiền, tài khoản chi và chứng từ.
3. Kiểm tra hạn mức, dư nợ và thông tin thụ hưởng.
4. Người có thẩm quyền xác nhận đề nghị chi.
5. Lưu bằng chứng chi trả.
6. Bàn giao thông tin cho Invoicing để phân bổ công nợ.

**Kết quả:** Khoản chi và thông tin phân bổ được lưu kèm chứng cứ.

**Ngoại lệ:**

- Chưa có xác nhận ngân hàng thì giữ trạng thái chờ chi.
- Số tiền vượt dư nợ cần xử lý theo chính sách trả trước được xác nhận.
- Không phân bổ trùng một bằng chứng chi vào cùng khoản nợ.

**Tiêu chí nghiệm thu:** ACC-AC-03.

### 4.4. ACC-MF-04 – Đối soát sao kê ngân hàng

**Mục tiêu:** Đối chiếu dòng sao kê ngân hàng với danh sách thu/chi và bút toán trên sổ, phân biệt rõ dòng đã ghép, ghép một phần, ghép nhóm và chênh lệch.

**Tác nhân:** Kế toán viên.

**Điều kiện đầu vào:**

- Có dữ liệu sao kê ngân hàng và danh sách thu/chi tương ứng.
- Người thực hiện có quyền đối soát trong đơn vị được giao.

**Quy trình:**

1. Nhập sao kê ngân hàng và kiểm tra loại bỏ dòng trùng.
2. Gợi ý ghép theo số tiền, ngày và tham chiếu (hoặc nhận đề nghị xếp hạng từ ACC-AI-01 ở giai đoạn tích hợp AI).
3. Kế toán viên xác nhận hoặc điều chỉnh cặp ghép (hỗ trợ 1–1, ghép một phần và ghép nhóm nhiều hóa đơn kèm phí ngân hàng).
4. Phân loại các dòng còn chênh lệch hoặc chưa ghép.
5. Chốt kết quả đối soát và xuất danh sách tồn.

**Kết quả:** Các dòng đã ghép và chênh lệch được phân biệt rõ; tổng đã ghép cộng chưa ghép bằng tổng sao kê trong phạm vi đối soát.

**Ngoại lệ:**

- Nhiều giao dịch cùng phù hợp: yêu cầu kế toán viên lựa chọn rõ.
- Sao kê tải lại: bỏ qua các dòng đã được ghi nhận.
- Lỗi giữa các bước không được ghi dở dang; validator số tiền hoạt động độc lập với mô hình AI.

**Tiêu chí nghiệm thu:** ACC-AC-04.

## 5. DỮ LIỆU VÀ QUY TẮC NGHIỆP VỤ

### 5.1. Nhóm dữ liệu chính

| Nhóm dữ liệu | Nội dung |
|---|---|
| Bút toán | Số bút toán, ngày hạch toán, kỳ, tài khoản, tiền tệ, dòng Nợ/Có. |
| Hóa đơn | Mã hóa đơn, phiên bản, đối tượng, tài khoản, kỳ, thuế. |
| Công nợ | Đối tượng, số tiền, số dư còn lại và hóa đơn nguồn. |
| Đề nghị chi | Nhà cung cấp, khoản nợ, số tiền, tài khoản chi. |
| Phân bổ thanh toán | Khoản chi, khoản công nợ và chứng cứ tương ứng. |
| Đối soát ngân hàng | Dòng sao kê, tham chiếu thu/chi, phí ngân hàng, chênh lệch và trạng thái ghép. |
| Nhật ký | Người thao tác, thời điểm, trạng thái trước/sau và lý do. |

### 5.2. Quy tắc bắt buộc

- Tổng Nợ phải bằng tổng Có theo precision và chính sách làm tròn đã xác nhận.
- Không sửa hoặc xóa trực tiếp bút toán đã ghi sổ.
- Một chứng từ nguồn và phiên bản chỉ được hạch toán một lần.
- Không phân bổ vượt số dư công nợ còn lại.
- Kiểm soát giao dịch đồng thời và xử lý trùng.
- Mọi điều chỉnh phải liên kết với hồ sơ gốc và có lý do.

## 6. TÍCH HỢP LIÊN PHÂN HỆ

| Phân hệ | Nội dung tích hợp |
|---|---|
| Invoicing | Nhận hóa đơn và thông tin phân bổ thanh toán; trả mã bút toán. |
| Purchase | Truy vết nghĩa vụ phải trả về đơn mua. |
| Sales | Truy vết nghĩa vụ phải thu về đơn bán. |
| Dashboard | Cung cấp số liệu kế toán theo kỳ và trạng thái khóa. |

Nguyên tắc:

- Có mã hồ sơ nguồn và phiên bản dữ liệu.
- Không tạo trùng dữ liệu gốc của phân hệ khác.
- Chống xử lý trùng khi gửi lại yêu cầu.
- Lưu trạng thái và lý do khi phân hệ phụ thuộc gặp lỗi.

## 7. YÊU CẦU PHI CHỨC NĂNG

### 7.1. Bảo mật

- Kiểm tra quyền tại máy chủ.
- Không để lộ mật khẩu, token và thông tin kết nối.
- Hạn chế truy cập trái phép vào dữ liệu kế toán.

### 7.2. Toàn vẹn dữ liệu

- Sử dụng transaction cho các thao tác liên quan.
- Chống ghi nhận trùng.
- Phát hiện xung đột khi nhiều người cùng thao tác.

### 7.3. Truy vết

- Lưu người thao tác và thời điểm.
- Ghi nhận trạng thái trước/sau.
- Lưu lý do điều chỉnh.

### 7.4. Hiệu năng và khả chuyển

- Mục tiêu tham khảo: 90% API thông thường hoàn tất trong 5 giây với 100 người dùng đồng thời trên cấu hình kiểm thử đã thống nhất.
- Tác vụ lâu chạy qua queue và có trạng thái theo dõi.
- Hướng tới tương thích MySQL, PostgreSQL và SQL Server.

## 8. CÁC VẤN ĐỀ CẦN XÁC NHẬN TẠI G0 (KÈM ĐỀ XUẤT CỦA NHÓM)

| STT | Nội dung cần xác nhận | Đề xuất của nhóm trình Chủ nghiệp vụ duyệt | Trạng thái |
|---|---|---|---|
| 1 | Hệ thống tài khoản kế toán | Áp dụng **Thông tư 200 (TT200)**, nạp sẵn 10–12 tài khoản cốt lõi (`111`, `112`, `131`, `133`, `331`, `3331`, `511`, `632`, `641`, `642`, `635`) trong bảng `acc_accounts`, cho phép cấu hình thêm/sửa. | Pending G0 |
| 2 | Chuẩn mực và chế độ kế toán | Hạch toán cơ bản theo **TT200**; không bao gồm nộp báo cáo điện tử cơ quan thuế. | Pending G0 |
| 3 | Quy định thuế và xử lý hóa đơn | Thuế GTGT mặc định phổ thông **`10%`** (đồng bộ tham số `tax_bps = 1000` của phân hệ `Invoicing`), hỗ trợ cấu hình thêm `0%`, `5%`, `8%` và `Không chịu thuế`. Khi nhận hóa đơn điều chỉnh/hủy (Credit Note – `BIL-MF-05`) cho hóa đơn đã ghi sổ, tạo **bút toán điều chỉnh/đảo mới**, không sửa trực tiếp bút toán gốc. | Pending G0 |
| 4 | Quy trình duyệt và phân tách người lập/duyệt | Bắt buộc tách biệt: `Kế toán viên` lập chứng từ **không được tự duyệt** hồ sơ của chính mình; `Kế toán trưởng` duyệt ghi sổ. | Pending G0 |
| 5 | Hạn mức phê duyệt chi trả | `Kế toán trưởng` (kiêm `Người duyệt chi`) duyệt theo hạn mức cấu hình trong DB/config, đề xuất mặc định **`100.000.000 VND`** (không hard-code). | Pending G0 |
| 6 | Precision, tolerance và quy tắc làm tròn | Lưu tiền tệ **`decimal(18, 2)`**, làm tròn **`half-up`** (khớp `App\Training\FixedPoint`), sai số lệch Nợ/Có tuyệt đối **`tolerance = 0.00`** (cấu hình được; lệch `0,01` bị chặn). | Pending G0 |
| 7 | Chính sách xử lý khoản trả trước | Chặn phân bổ vượt dư nợ hóa đơn; phần tiền chi vượt dư nợ tách riêng thành bản ghi **Trả trước cho người bán** (theo dõi dư Nợ TK `331`) để cấn trừ vào các hóa đơn phát sinh sau. | Pending G0 |
| 8 | Quyền mở lại kỳ kế toán | Chỉ **`Kế toán trưởng`** có quyền mở lại kỳ đã khóa, bắt buộc nhập lý do (ghi `acc_audit_logs`) và sinh **phiên bản báo cáo mới** (không ghi đè báo cáo cũ). | Pending G0 |
| 9 | Mẫu báo cáo tài chính nội bộ | Bảng cân đối phát sinh tài khoản và Báo cáo thu–chi/công nợ theo kỳ chốt, tái lập từ ảnh chụp số liệu bất biến (`acc_period_snapshots`). | Pending G0 |
| 10 | Tiền tệ, tỷ giá và thời điểm ghi nhận | Đồng tiền hạch toán mặc định **`VND`**, múi giờ **`Asia/Ho_Chi_Minh`** (Việt Nam); giao dịch ngoại tệ (nếu có) quy đổi theo tỷ giá tại ngày hạch toán. | Pending G0 |

Nhóm không tự áp dụng cứng các chính sách trên khi chưa có xác nhận; toàn bộ tham số được thiết kế dạng cấu hình và chỉ chuyển sang `Đã duyệt G0` sau khi chủ nghiệp vụ xác nhận.

## 9. PHẠM VI CHƯA TRIỂN KHAI

### 9.1. ACC-MF-05 – Khóa kỳ và lập báo cáo tài chính nội bộ

Chưa triển khai trong giai đoạn 1. Phạm vi cuối cùng gồm kiểm tra trước khóa, tạo snapshot và lập báo cáo có thể tái lập.

### 9.2. Hai chức năng AI

- ACC-AI-01: Xếp hạng phương án đối soát ngân hàng.
- ACC-AI-02: Dự báo dòng tiền theo đơn vị và kịch bản.

Hai chức năng phải có model do sinh viên tự huấn luyện, dữ liệu, checkpoint, baseline, ablation và đánh giá riêng. Không thay thế bằng prompt hoặc model tải sẵn nguyên trạng.

## 10. ĐIỀU KIỆN NGHIỆM THU GIAI ĐOẠN 1

| Mã | Tiêu chí |
|---|---|
| ACC-AC-01 | Bút toán cân đối ghi sổ đúng một lần; bút toán lệch không làm thay đổi số dư. |
| ACC-AC-02 | Gửi cùng hóa đơn nhiều lần chỉ tạo một khoản công nợ. |
| ACC-AC-03 | Một bằng chứng chi không được phân bổ hai lần vào cùng khoản nợ. |
| ACC-AC-04 | Tổng đã ghép cộng chưa ghép bằng tổng sao kê trong phạm vi đối soát; lỗi giữa bước không ghi dở dang. |

Bằng chứng nghiệm thu gồm:

- Dữ liệu kiểm thử và kết quả mong đợi.
- Kiểm tra phân quyền.
- Kiểm tra xử lý trùng.
- Kiểm tra lỗi và xung đột.
- Kiểm tra tích hợp.
- Lịch sử thao tác và truy vết chứng từ.

**Lưu ý:** Các bảng `training_*` chỉ là vùng thực hành, không phải dữ liệu nghiệp vụ thật hoặc bằng chứng hoàn thành các luồng.

## 11. KẾT LUẬN VÀ ĐỀ NGHỊ PHÊ DUYỆT

Nhóm đề nghị chủ nghiệp vụ xem xét và xác nhận:

1. Mục tiêu và phạm vi của phân hệ Accounting.
2. Bốn luồng nghiệp vụ ưu tiên trong giai đoạn 1 (`ACC-MF-01` đến `ACC-MF-04`).
3. Vai trò và trách nhiệm người sử dụng.
4. Dữ liệu đầu vào, đầu ra và nguyên tắc kiểm soát.
5. Các chính sách kế toán cần xác nhận.
6. Phạm vi tích hợp với các phân hệ khác.
7. Tiêu chí nghiệm thu giai đoạn 1.

Sau khi được xác nhận, nhóm sử dụng hồ sơ làm căn cứ thiết kế database, API, giao diện, phân quyền và triển khai nghiệp vụ.

Việc phê duyệt giai đoạn 1 không thay thế yêu cầu hoàn thành 5 luồng nghiệp vụ và 2 chức năng AI của ERP.Core.

## 12. XÁC NHẬN VÀ PHÊ DUYỆT

### Đại diện nhóm phát triển

- Nhóm trưởng:
- Ngày lập:
- Chữ ký:

### Chủ nghiệp vụ

- Họ và tên:
- Chức vụ:

**Ý kiến:**

- [ ] Đồng ý với phạm vi đề xuất.
- [ ] Đồng ý nhưng yêu cầu điều chỉnh.
- [ ] Chưa đồng ý, cần bổ sung thông tin.

- Chính sách đã xác nhận:
- Nội dung còn chờ xác nhận:
- Ngày phê duyệt:
- Chữ ký:

**Trạng thái:** Chỉ chuyển thành Đã duyệt khi có xác nhận thực tế của người có thẩm quyền.
