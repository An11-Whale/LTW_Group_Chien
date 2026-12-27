# Discuss — G0 và quyết định nghiệp vụ

**Trạng thái:** Đề xuất chờ nhóm/chủ nghiệp vụ xác nhận. Không coi các lựa chọn dưới đây là policy đã được duyệt.
**Mục tiêu tuần 1:** chốt phạm vi thiết kế `DSC-MF-01/02`, quyền truy cập, dữ liệu tối thiểu và bằng chứng nghiệm thu.
**Truy vết:** [REQUIREMENTS.md](../REQUIREMENTS.md), DSC-FR-01/02, DSC-MF-01/02, DSC-AC-01/02, DSC-RQ-CORE-01/02.

## Quyết định cần ghi nhận

Điền cột “Quyết định được duyệt” sau khi nhóm/chủ nghiệp vụ thống nhất. Nếu chưa thống nhất, giữ trạng thái `OPEN` và không hiện thực quy tắc đó.

| ID    | Câu hỏi G0                                               | Đề xuất để thảo luận                                                                     | Quyết định được duyệt / người xác nhận |
| ----- | -------------------------------------------------------- | ---------------------------------------------------------------------------------------- | -------------------------------------- |
| G0-01 | Ai được tạo kênh và trong phạm vi nào?                   | Phân biệt quyền tạo kênh với quyền tham gia; kiểm tra ở server.                          | OPEN                                   |
| G0-02 | Loại/visibility của kênh là gì? Ai được đổi visibility?  | Chỉ triển khai loại kênh sau khi chủ nghiệp vụ chốt định nghĩa và quyền đổi.             | OPEN                                   |
| G0-03 | Ai được mời, thêm hoặc xóa thành viên?                   | Chủ kênh/role được duyệt thực hiện; mọi thay đổi phải có hiệu lực với request tiếp theo. | OPEN                                   |
| G0-04 | Người bị xóa khỏi kênh có đọc lịch sử cũ không?          | Không mặc định giữ quyền; chốt rõ theo retention và chính sách lịch sử.                  | OPEN                                   |
| G0-05 | Ai được sửa/thu hồi tin nhắn, trong thời hạn nào?        | Phân biệt tác giả và vai trò điều phối; lưu dấu vết theo policy được duyệt.              | OPEN                                   |
| G0-06 | Kênh archive có được mở lại không, ai được mở?           | Archive khóa gửi mới; quyền mở lại phải được xác nhận.                                   | OPEN                                   |
| G0-07 | Quyền tạo thông báo/preview và retention áp dụng ra sao? | Ngoài phạm vi triển khai tuần 1; cần chốt trước MF-04.                                   | OPEN                                   |
| G0-08 | File trong chat dùng ACL nguồn nào?                      | Không suy ra quyền đọc file từ membership kênh; chốt với Documents trước MF-03.          | OPEN                                   |
| G0-09 | Hai task AI được dùng nguồn dữ liệu nào, ai duyệt nhãn?  | Chỉ lập kế hoạch; không thu thập/commit dữ liệu thật trước khi được phép.                | OPEN                                   |

## Phạm vi tuần 1

### Trong phạm vi

- Thiết kế Channel/Member cho MF-01.
- Thiết kế Message/Reply và idempotency cho MF-02.
- Xác định ACL server-side và test case nghiệm thu.
- Chạy thử môi trường theo README dự án nếu Docker khả dụng.

### Ngoài phạm vi

- Upload/download file, thông báo, search/archive implementation.
- Migration nghiệp vụ, dữ liệu cá nhân thật, model/checkpoint AI.
- Tuyên bố hoàn thành nghiệp vụ dựa trên workflow mẫu `training_*`.

## Cổng G0 — điều kiện để bắt đầu implementation

- [ ] Các quyết định G0-01..06 được ghi người xác nhận hoặc được đánh dấu rõ là chưa chốt.
- [ ] ERD được review và các invariant/unique key được thống nhất.
- [ ] Hợp đồng API MF-01 và MF-02 được thống nhất.
- [ ] Mỗi AC có test case, kết quả mong đợi và người phụ trách.
- [ ] Docker/app chỉ được báo “đã chạy” khi có lệnh và kết quả kiểm chứng.
- [ ] Phạm vi tiếp theo, rủi ro và phụ thuộc được ghi trong weekly report.

## Báo cáo tối Chủ nhật

| Người                      | Đầu việc                            | Bằng chứng (file/PR/test) | Tổng checklist | Đã xong |       Tiến độ |
| -------------------------- | ----------------------------------- | ------------------------- | -------------: | ------: | ------------: |
| Nguyễn Minh Chung (Leader) | G0, ERD tích hợp, môi trường/review | Điền sau                  |              0 |       0 | Chưa đánh giá |
| Nguyễn Mai Nam Hải         | DSC-MF-01                           | Điền sau                  |              0 |       0 | Chưa đánh giá |
| Phan Đình Phát             | DSC-MF-02                           | Điền sau                  |              0 |       0 | Chưa đánh giá |

Tính tiến độ theo checklist đã thống nhất: `đầu việc hoàn thành có bằng chứng / tổng đầu việc được giao`. Không tính đặc tả đã có sẵn trong repo là đóng góp mới của một thành viên.
