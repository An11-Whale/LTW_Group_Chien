# 01. Phạm vi công việc và sản phẩm Tuần 1

**Người thực hiện:** Thành viên 3  
**Phân hệ:** Accounting  
**Chức năng:** ACC-MF-03 và ACC-MF-04  
**Giai đoạn:** Tuần 1 – Khảo sát, phân tích và thiết kế sơ bộ

## 1. Mục tiêu
Phân tích quy trình nghiệp vụ, xác định dữ liệu cần quản lý, phác thảo giao diện và thống nhất phương án trao đổi dữ liệu với chức năng AI-01. Kết quả là bộ tài liệu đầu vào cho giai đoạn phát triển tiếp theo.

## 2. Phạm vi thực hiện

| STT | Hạng mục | Nội dung | Sản phẩm |
|---|---|---|---|
| 1 | Phân tích MF-03 | Tác nhân, luồng xử lý, trạng thái, quy tắc nghiệp vụ | `02_mf03_payment_approval.md` |
| 2 | Phân tích MF-04 | Nhập sao kê, phát hiện trùng, ghép giao dịch, xử lý chênh lệch | `03_mf04_bank_reconciliation.md` |
| 3 | Thiết kế dữ liệu | Nhóm dữ liệu, thuộc tính chính, khóa và quan hệ dự kiến | `04_database_design.md`, `05_erd.md` |
| 4 | Phác thảo giao diện | Danh sách màn hình và bố cục chức năng | `06_wireframes.md` |
| 5 | Phối hợp AI-01 | Dữ liệu đầu vào, đầu ra và nguyên tắc sử dụng gợi ý AI | `07_ai01_integration_contract.md` |
| 6 | Tổng hợp | Các nội dung cần Leader/nhóm xác nhận | `08_open_questions.md` |

| 7 | Kiểm thử dự kiến | Kịch bản nghiệp vụ và tích hợp | `09_acceptance_test_cases.md` |

## 3. Tác nhân chính

| Tác nhân | Vai trò |
|---|---|
| Kế toán viên | Lập đề nghị thanh toán; tải sao kê; thực hiện đối soát |
| Kế toán trưởng/người duyệt được phân quyền | Duyệt hoặc từ chối đề nghị thanh toán |
| Người phụ trách đối soát | Kiểm tra, ghép, hủy ghép và xác nhận kết quả theo quyền |
| Hệ thống Accounting | Kiểm tra dữ liệu, trạng thái, trùng lặp, lưu lịch sử |
| AI-01 (Thành viên 4) | Xếp hạng phương án ghép để tham khảo; không quyết định thay người dùng |

## 4. Nguyên tắc thiết kế
- Kiểm tra quyền ở phía máy chủ, không chỉ ẩn/hiện nút trên giao diện.
- Dữ liệu tiền tệ sử dụng kiểu thập phân chính xác; không sử dụng `float`.
- Các thao tác ghi nhận tài chính phải có kiểm tra giao dịch và tính nhất quán.
- Chống gửi lặp yêu cầu và chống phân bổ/ghép trùng.
- Ghi nhận người thực hiện, thời điểm và nội dung thay đổi.
- Bút toán đã ghi sổ không được sửa/xóa trực tiếp; xử lý bằng nghiệp vụ điều chỉnh.
- Kỳ đã khóa không tiếp nhận giao dịch mới.
- AI chỉ cung cấp gợi ý; người dùng có thẩm quyền quyết định.
- Nghiệp vụ chính vẫn hoạt động khi AI không khả dụng.
- Thiết kế dữ liệu phải xem xét khả năng tương thích MySQL, PostgreSQL và SQL Server.

