# LABELING GUIDANCE — CRM-AI-02

## 1. Mục đích

Tài liệu này quy định cách gán nhãn dữ liệu cho chức năng phát hiện lead/khách hàng trùng lặp có sai khác thông tin (CRM-AI-02).

Mục tiêu là đảm bảo nhãn dữ liệu chính xác, nhất quán và có thể kiểm tra lại.

## 2. Đơn vị gán nhãn

Đơn vị gán nhãn là một cặp hồ sơ khách hàng:

- Record A: Hồ sơ thứ nhất.
- Record B: Hồ sơ thứ hai.

Người gán nhãn phải đánh giá liệu hai hồ sơ có thuộc cùng một thực thể hay không.

## 3. Các loại nhãn

### 3.1. Positive

Sử dụng khi có đủ căn cứ xác nhận hai hồ sơ thuộc cùng một thực thể.

Ví dụ:
- Hai hồ sơ có mã định danh khách hàng giống nhau và được xác minh.
- Hai hồ sơ có thông tin thay đổi nhưng được xác nhận thuộc cùng khách hàng.

### 3.2. Negative

Sử dụng khi có đủ căn cứ xác nhận hai hồ sơ thuộc hai thực thể khác nhau.

Ví dụ:
- Hai người có cùng họ tên nhưng mã định danh khác nhau.
- Hai người làm việc trong cùng một công ty nhưng là hai cá nhân khác nhau.

### 3.3. Unknown

Sử dụng khi không đủ thông tin để kết luận.

Ví dụ:
- Hai hồ sơ chỉ trùng tên.
- Hai hồ sơ dùng chung email nhưng chưa xác định được chủ thể.
- Thông tin liên hệ thiếu hoặc mâu thuẫn.

Không ép các trường hợp thiếu căn cứ vào Positive hoặc Negative.

## 4. Nguyên tắc gán nhãn

1. Không kết luận hai hồ sơ là cùng người chỉ vì trùng tên.
2. Không kết luận hai hồ sơ là cùng người chỉ vì cùng công ty.
3. Email dùng chung không mặc định là cùng khách hàng.
4. Số điện thoại thay đổi không mặc định là khách hàng mới.
5. Tên tiếng Việt có dấu và không dấu cần được xem xét trong ngữ cảnh.
6. Công ty mẹ và công ty con phải được phân biệt.
7. Ưu tiên bằng chứng có nguồn gốc và khả năng xác minh.
8. Không sử dụng dự đoán của mô hình làm ground truth.

## 5. Các trường hợp khó cần kiểm tra

| Trường hợp | Cách đánh giá |
|---|---|
| Tên có dấu và không dấu | Kiểm tra thêm thông tin định danh |
| Email dùng chung | Không kết luận chỉ dựa vào email |
| Thay đổi số điện thoại | Kiểm tra lịch sử và bằng chứng liên quan |
| Hai người cùng tên | Xác minh các thông tin phân biệt |
| Công ty con | Phân biệt tổ chức và cá nhân |
| Nhiều điều kiện khó đồng thời | Đánh giá tổng hợp, không dựa vào một trường |

## 6. Quy trình gán nhãn

Bước 1: Nhận cặp hồ sơ và mã định danh đã được ẩn thông tin nhạy cảm.

Bước 2: Kiểm tra các trường dữ liệu được phép sử dụng.

Bước 3: Đối chiếu thông tin và bằng chứng có nguồn.

Bước 4: Chọn một trong ba nhãn Positive, Negative hoặc Unknown.

Bước 5: Ghi lý do và nguồn bằng chứng.

Bước 6: Chuyển các trường hợp không chắc chắn sang người có thẩm quyền xem xét.

## 7. Kiểm tra chất lượng nhãn

- Ít nhất 20% mẫu được hai người gán nhãn độc lập.
- Hai người không xem nhãn của nhau trước khi hoàn thành.
- Ghi nhận tỷ lệ đồng thuận.
- Có thể sử dụng Cohen's Kappa khi phù hợp.
- Các trường hợp bất đồng phải được ghi nhận và giải quyết.
- Lưu lại nhãn ban đầu và nhãn cuối cùng sau khi phân xử.

## 8. Cấu trúc dữ liệu nhãn đề xuất

| Trường | Mô tả |
|---|---|
| pair_id | Mã cặp hồ sơ |
| record_a_id | Mã hồ sơ A |
| record_b_id | Mã hồ sơ B |
| label | Positive / Negative / Unknown |
| evidence_source | Nguồn bằng chứng |
| reason | Lý do gán nhãn |
| annotator_id | Mã người gán nhãn |
| reviewed | Trạng thái kiểm tra |
| final_label | Nhãn cuối cùng |

Không đưa dữ liệu cá nhân thật, email, số điện thoại hoặc thông tin khách hàng nhạy cảm vào Git.

## 9. Xử lý trường hợp bất đồng

Khi hai người gán nhãn khác nhau:

1. Đánh dấu trạng thái Disputed.
2. Ghi lại nhãn ban đầu của từng người.
3. Kiểm tra lại nguồn bằng chứng.
4. Chuyển người có thẩm quyền phân xử.
5. Cập nhật final_label và lý do.
6. Lưu lịch sử thay đổi để kiểm tra.

Nếu không đủ bằng chứng, giữ nhãn Unknown.

## 10. Điều kiện hoàn thành

- [ ] Có hướng dẫn Positive, Negative và Unknown.
- [ ] Có quy tắc xử lý các trường hợp khó.
- [ ] Có quy trình gán nhãn độc lập.
- [ ] Có kiểm tra tối thiểu 20% mẫu.
- [ ] Có báo cáo mức độ đồng thuận.
- [ ] Có quy trình xử lý bất đồng.
- [ ] Không sử dụng dữ liệu cá nhân trái phép.

**Status:** Draft — Chờ review và phê duyệt G0.