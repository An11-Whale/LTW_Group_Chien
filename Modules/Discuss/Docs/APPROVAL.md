# Discuss — G0 và điểm cần xác nhận

**Trạng thái:** Bản tổng hợp yêu cầu; các câu trả lời chưa được chủ nghiệp vụ xác nhận đều là `OPEN`. Không điền giả định thay cho quyết định.

**Nguồn chuẩn:** [REQUIREMENTS.md](../REQUIREMENTS.md), nhất là mục 6, 9, 10, 12 và 13.

## Các điểm G0 cần xác nhận và nhóm tracking

| ID | Điểm cần xác nhận | Căn cứ trong yêu cầu | Trạng thái / người xác nhận |
| --- | --- | --- | --- |
| G0-01 | Privacy của kênh và quyền truy cập chi tiết | Mục 5, DSC-MF-01, DSC-RQ-CORE-01; mục 11 yêu cầu xác nhận privacy | OPEN |
| G0-02 | Chính sách lịch sử khi thêm/rời kênh và retention | Mục 9; mục 11 yêu cầu xác nhận retention | OPEN |
| G0-03 | Quyền sửa/thu hồi tin và thời hạn lưu | Mục 5, DSC-RQ-CORE-02; mục 9 và 11 | OPEN |
| G0-04 | External guest | Mục 11, các điểm cần xác nhận G0 | OPEN |
| G0-05 | Chuyển action draft thành task và người xác nhận | Mục 11, DSC-RQ-CORE-04, DSC-AI-02-RQ-08 | OPEN |
| G0-06 | Chi tiết phân quyền, biểu mẫu và policy chưa được đặc tả | Mục 9: cần chủ nghiệp vụ phê duyệt trước triển khai/nghiệm thu | OPEN |
| G0-07 (theo dõi nhóm) | Nguồn dữ liệu, quyền sử dụng và phạm vi lưu/đưa dữ liệu vào pipeline AI-01/02 | DSC-AI-01/02-RQ-01/03/09; mục 9–11. Nhóm gom các yêu cầu này thành một dòng theo dõi, không phải mã G0 nguyên văn trong đặc tả. | OPEN |

G0-01..06 tổng hợp các điểm cần xác nhận được nêu trong đặc tả; G0-07 là dòng tracking do nhóm thêm để theo dõi điều kiện nguồn/quyền AI. Không thêm giá trị privacy, role, thời hạn, route hay mã lỗi vào cột quyết định nếu chưa có xác nhận.

## Phạm vi báo cáo Tuần 1 (21–27/12/2026)

- Rà yêu cầu và truy vết DSC-MF-01..05 tới FR, AC và RQ-CORE; rà kế hoạch dữ liệu/quyền AI-01/02.
- Chuẩn bị bản nháp ERD, thiết kế màn hình/API/dữ liệu theo mục 10; mọi chi tiết do nhóm đề xuất phải ghi rõ là đề xuất và có căn cứ.
- Lập tiêu chí kiểm tra từ AC/RQ; không tự thêm policy nghiệp vụ.
- Ghi trạng thái Docker chỉ khi có kết quả chạy thực tế.

## Cổng review

- [ ] G0-01..07 được xác nhận hoặc vẫn được ghi rõ `OPEN`.
- [ ] Mỗi phần thiết kế được truy vết tới yêu cầu; điểm đặc tả không nêu được đánh dấu `TBD` hoặc “đề xuất của nhóm”.
- [ ] ERD/API không trình bày tên cột, route, payload, response hay mã HTTP do người viết tự suy ra như yêu cầu của thầy.
- [ ] Mỗi AC liên quan có tiêu chí kiểm tra và bằng chứng dự kiến.
- [ ] Báo cáo tuần ghi đúng PR, người phụ trách, phần hoàn thành và phần còn lại.

## Báo cáo tiến độ tối Chủ nhật

| Người | Đầu việc | Evidence (PR/file/kết quả) | Tổng checklist | Đã xong | Tiến độ |
| --- | --- | --- | ---: | ---: | --- |
| Nguyễn Minh Chung (Leader) | G0, review thiết kế, tổng hợp | Cập nhật sau | 0 | 0 | Chưa đánh giá |
| Nguyễn Mai Nam Hải | DSC-MF-01/02, AI-01 planning | Cập nhật sau | 0 | 0 | Chưa đánh giá |
| Phan Đình Phát | DSC-MF-03/04, AI-02 planning | Cập nhật sau | 0 | 0 | Chưa đánh giá |

Tính tiến độ theo checklist đã thống nhất và evidence có thể review; không tính bản nháp có sẵn là đóng góp mới của owner.
