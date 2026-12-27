# EXPERIMENT PROTOCOL — CRM-AI-02
## Phát hiện lead/khách hàng trùng có sai khác thông tin

- Module: CRM
- Feature: CRM-FR-07
- Main Flow: CRM-MF-07
- Acceptance: CRM-AC-07
- AI Function: CRM-AI-02
- Owner: Thành viên 5 — AI Engineer 2
- Version: 0.1 — Draft G0
- Status: Chờ xác nhận dữ liệu và phê duyệt G0

---

## 1. Mục tiêu thực nghiệm

Xây dựng mô hình học máy nội bộ nhằm phát hiện các
lead/khách hàng có khả năng thuộc cùng một thực thể
dù thông tin có sự khác biệt.

Mô hình phải hỗ trợ:
- Phát hiện hồ sơ có thông tin gần giống nhau.
- Xếp hạng Top-k hồ sơ nghi trùng.
- Giải thích các trường thông tin trùng khớp.
- Hiển thị các trường thông tin khác biệt.
- Từ chối đưa ra kết luận khi không đủ căn cứ.

Không tự động xóa hoặc hợp nhất hồ sơ.

## 2. Phạm vi dữ liệu đầu vào

Các trường dữ liệu dự kiến:

- Tên khách hàng.
- Tên công ty.
- Email.
- Số điện thoại.
- Địa chỉ.

Chỉ sử dụng hồ sơ mà người yêu cầu
được cấp quyền đọc.

Không sử dụng dữ liệu cá nhân thật
khi chưa có quyền và căn cứ sử dụng.

## 3. Định nghĩa nhãn

Đơn vị đánh giá: Một cặp hồ sơ.

Positive:
Hai hồ sơ được người có thẩm quyền xác nhận
thuộc cùng một thực thể.

Negative:
Hai hồ sơ được xác nhận thuộc hai thực thể khác nhau.

Unknown:
Không đủ thông tin để xác định.

Không tự động gán nhãn dựa trên output của model.

Lưu ý:
- Cùng công ty không mặc định cùng người.
- Trùng tên không đồng nghĩa trùng khách hàng.
- Email dùng chung không mặc định là cùng thực thể.

## 4. Quy mô dataset

Mức sàn theo CRM-AI-02-RQ-03:

- Ít nhất 500 contexts.
- Ít nhất 2.000 candidates.
- Ít nhất 5.000 cặp có nhãn.
- Ít nhất 100 contexts test.
- Ít nhất 30% hard negatives.

Các nhóm hard negatives:

1. Tên tiếng Việt có dấu và không dấu.
2. Email dùng chung.
3. Khách hàng thay đổi số điện thoại.
4. Hai người có cùng tên.
5. Khách hàng thuộc công ty con.

Nếu không có dữ liệu hợp pháp và đủ chất lượng,
phải ghi nhận chưa đủ điều kiện huấn luyện.

Không tạo dữ liệu ngẫu nhiên để tuyên bố đạt yêu cầu.

## 5. Quy trình gán nhãn

- Xây dựng hướng dẫn gán nhãn.
- Ghi nhận nguồn và căn cứ xác định nhãn.
- Tối thiểu 20% mẫu kiểm tra được hai người
  gán nhãn độc lập.
- Báo cáo mức độ đồng thuận.
- Lưu lại các trường hợp bất đồng.
- Người có thẩm quyền quyết định nhãn cuối.

## 6. Chia tập dữ liệu

Dự kiến:

- Train: 70%.
- Validation: 15%.
- Test: 15%.

Phải group split theo context và thực thể.

Không để cùng một thực thể hoặc context
xuất hiện ở nhiều tập gây rò rỉ dữ liệu.

Việc chia tập phải thực hiện trước augmentation
và học normalizer/vocabulary.

Lưu hash của các tập dữ liệu để tái lập.

## 7. Baseline bắt buộc

Baseline 1:
Exact email/phone matching.

Baseline 2:
Jaro-Winkler và fuzzy weighted rules.

Cần bổ sung đối chứng thống kê hoặc backbone
đóng băng theo yêu cầu CRM-AI-02-RQ-06.

Tất cả baseline phải sử dụng cùng:
- Dataset.
- Split.
- Candidate pool.
- Input features.

## 8. Phương pháp đề xuất

Kiến trúc dự kiến:

1. Chuẩn hóa dữ liệu.
2. Blocking để sinh ứng viên.
3. Siamese encoder hoặc pair classifier.
4. Learned reranking.
5. Calibration và ngưỡng abstain.
6. Xếp hạng Top-k kết quả.

Model phải được huấn luyện và vận hành nội bộ.

Không gọi API AI bên thứ ba để thay thế
phần huấn luyện hoặc suy luận chính.

## 9. Chỉ số đánh giá

Metric chính:

- NDCG@5 >= 0.65.
- Recall@5 >= 0.80.

Metric phụ:

- MRR.
- No-match precision.
- No-match recall.
- Confidence/coverage khi có score.
- Confidence interval 95%.

Mô hình đề xuất phải vượt baseline mạnh nhất
ít nhất 5 điểm phần trăm trên metric chính,
theo tiêu chuẩn đã khóa tại G0.

Đây là ngưỡng mục tiêu, chưa phải kết quả đo.

## 10. Ablation study

Tối thiểu hai thí nghiệm ablation:

Ablation 1:
Loại bỏ hard negatives.

Ablation 2:
Loại bỏ learned reranking.

Mục tiêu:
Xác định đóng góp thực tế của từng thành phần.

## 11. Phân tích lỗi

Phải phân tích ít nhất 20 lỗi thực.

Mỗi lỗi ghi nhận:
- Input ID.
- Prediction.
- Ground truth.
- Nguyên nhân giả thuyết.
- Phạm vi ảnh hưởng.
- Hướng xử lý.

Không sử dụng test cuối để điều chỉnh model.

## 12. Quyền và an toàn dữ liệu

- Kiểm tra quyền truy cập phía server.
- Chỉ tìm kiếm trong phạm vi được phép.
- Không đưa PII hoặc secret lên Git.
- Không tự động xóa hồ sơ.
- Kết quả chỉ là đề xuất để người dùng xem xét.
- Kiểm tra lại quyền và version nguồn trước khi áp dụng.

## 13. Điều kiện G0

Các nội dung cần xác nhận trước khi huấn luyện:

- [ ] Nguồn dữ liệu hợp pháp.
- [ ] Schema dataset.
- [ ] Quy trình gán nhãn.
- [ ] Quy mô dataset khả thi.
- [ ] Phương pháp group split.
- [ ] Candidate pool.
- [ ] Baseline.
- [ ] Metric và ngưỡng đánh giá.
- [ ] Phương pháp đề xuất.
- [ ] Người review và phê duyệt.

Trạng thái hiện tại:
DRAFT — CHƯA PHÊ DUYỆT G0.

Không tuyên bố model đã huấn luyện
hoặc đạt chỉ tiêu khi chưa có bằng chứng thực nghiệm.