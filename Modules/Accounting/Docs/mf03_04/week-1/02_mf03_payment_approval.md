# 02. Phân tích nghiệp vụ ACC-MF-03 – Duyệt chi trả công nợ nhà cung cấp

## 1. Mục đích
Hỗ trợ kế toán lập đề nghị thanh toán cho nhà cung cấp, kiểm tra số công nợ và thông tin thụ hưởng, trình người có thẩm quyền phê duyệt, đồng thời theo dõi tình trạng thực hiện thanh toán.

## 2. Phạm vi chức năng
- Tra cứu công nợ nhà cung cấp.
- Tạo và lưu đề nghị thanh toán.
- Phân bổ số tiền đề nghị vào một hoặc nhiều khoản công nợ/hóa đơn.
- Kiểm tra số dư công nợ, hạn mức và thông tin thụ hưởng.
- Trình duyệt, duyệt hoặc từ chối đề nghị.
- Ghi nhận xác nhận thanh toán và theo dõi trạng thái.
- Lưu lịch sử thao tác.

## 3. Tác nhân và trách nhiệm

| Tác nhân | Trách nhiệm |
|---|---|
| Kế toán viên | Tạo đề nghị, chọn khoản công nợ, nhập số tiền và gửi duyệt |
| Người duyệt | Kiểm tra thông tin, duyệt hoặc từ chối theo quyền |
| Hệ thống | Kiểm tra điều kiện, ngăn phân bổ vượt công nợ/trùng bằng chứng, lưu lịch sử |
| Dịch vụ/người cung cấp xác nhận thanh toán | Cung cấp thông tin xác nhận giao dịch ngân hàng theo tích hợp được nhóm thống nhất |

## 4. Luồng nghiệp vụ chính
1. Kế toán viên mở danh sách công nợ nhà cung cấp.
2. Chọn nhà cung cấp và các khoản công nợ cần thanh toán.
3. Nhập số tiền, thông tin tài khoản thụ hưởng, nội dung và chứng từ liên quan.
4. Hệ thống kiểm tra dữ liệu bắt buộc, trạng thái khoản nợ, kỳ kế toán, hạn mức, số dư còn có thể phân bổ và thông tin thụ hưởng.
5. Kế toán viên lưu nháp hoặc gửi đề nghị.
6. Người duyệt xem chi tiết và chọn duyệt hoặc từ chối; trường hợp từ chối phải lưu lý do.
7. Đề nghị được duyệt chuyển sang trạng thái chờ chi nếu chưa có xác nhận ngân hàng.
8. Khi nhận được xác nhận thanh toán hợp lệ, hệ thống ghi nhận kết quả theo quy trình được phê duyệt và cập nhật số tiền đã thanh toán/còn phải trả.
8a. Bàn giao bằng chứng chi hợp lệ cho Invoicing để phân bổ công nợ; chống phân bổ lặp khi gửi lại.
9. Toàn bộ thao tác được lưu lịch sử.

## 5. Quy tắc nghiệp vụ

| Mã | Quy tắc |
|---|---|
| MF03-BR-01 | Chỉ người dùng có quyền mới được lập, gửi duyệt hoặc phê duyệt đề nghị. |
| MF03-BR-02 | Số tiền phân bổ không được vượt số công nợ còn có thể thanh toán của khoản nợ, trừ phần vượt được tách thành khoản trả trước riêng theo nghiệp vụ. |
| MF03-BR-03 | Nếu tổng tiền đề nghị lớn hơn công nợ được chọn, phần vượt phải được thể hiện riêng là khoản trả trước; không được ghi nhận như thanh toán công nợ. |
| MF03-BR-04 | Một bằng chứng/giao dịch chi không được dùng để phân bổ trùng. |
| MF03-BR-05 | Hai yêu cầu đồng thời không được làm tổng phân bổ vượt số dư công nợ. Việc kiểm tra và cập nhật phải được bảo vệ bằng transaction/locking phù hợp. |
| MF03-BR-06 | Đề nghị đã duyệt nhưng chưa có xác nhận ngân hàng phải ở trạng thái chờ chi; không được coi là đã thanh toán. |
| MF03-BR-07 | Từ chối phải có lý do và được lưu lịch sử. |
| MF03-BR-08 | Kỳ kế toán đã khóa không tiếp nhận giao dịch mới thuộc kỳ đó. |
| MF03-BR-09 | Bút toán đã ghi sổ không được sửa/xóa trực tiếp; nếu cần thay đổi phải dùng nghiệp vụ điều chỉnh. |

## 6. Dữ liệu đầu vào và đầu ra

**Đầu vào dự kiến**
- Nhà cung cấp.
- Khoản công nợ/hóa đơn được thanh toán.
- Số tiền đề nghị và tiền tệ.
- Tài khoản thụ hưởng.
- Ngày dự kiến chi, nội dung thanh toán.
- Chứng từ đính kèm và thông tin tham chiếu.

**Đầu ra dự kiến**
- Mã đề nghị thanh toán.
- Tổng tiền đề nghị, phần phân bổ công nợ và phần trả trước (nếu có).
- Trạng thái xử lý.
- Người duyệt, thời điểm duyệt và lý do từ chối (nếu có).
- Thông tin xác nhận thanh toán.
- Số công nợ còn lại sau khi ghi nhận hợp lệ.

## 7. Trạng thái đề xuất

| Trạng thái | Ý nghĩa |
|---|---|
| Draft | Đang lập, chưa gửi duyệt |
| Pending Approval | Đã gửi, chờ người có thẩm quyền xử lý |
| Approved | Đã được duyệt |
| Rejected | Bị từ chối |
| Pending Payment | Đã duyệt, chờ xác nhận chi |
| Paid | Đã có xác nhận thanh toán hợp lệ |
| Cancelled | Đã hủy theo điều kiện và quyền được quy định |

Tên trạng thái và điều kiện chuyển trạng thái cần được xác nhận với Leader trước khi triển khai.

## 8. Tiêu chí nghiệm thu ở mức nghiệp vụ
- Người không có quyền không thể gửi hoặc phê duyệt đề nghị.
- Đề nghị thiếu dữ liệu bắt buộc không thể gửi duyệt.
- Hệ thống thể hiện riêng phần trả nợ và phần trả trước nếu vượt công nợ.
- Không thể phân bổ trùng bằng chứng chi.
- Không thể phân bổ vượt số dư khi có hai thao tác đồng thời.
- Đề nghị đã duyệt nhưng chưa có xác nhận ngân hàng không hiển thị là đã thanh toán.
- Có thể tra cứu lịch sử tạo, gửi, duyệt, từ chối và xác nhận thanh toán.
