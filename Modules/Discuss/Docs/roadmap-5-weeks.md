# Discuss — Roadmap 5 tuần theo quy mô nhóm

- **Nhóm:** 3 người, tính cả Leader.
- **Kỳ dự kiến:** Tuần 1 là 21–27/12/2026; tuần 2–5 nối tiếp theo lịch dưới đây.
- **Cách chia:** áp dụng quy mô mẫu của thầy cho nhóm 3 người: Leader phụ trách G0/tích hợp/MF-05; Mai Nguyễn Nam Hải phụ trách MF-01/02 và AI-01 (DSC-MF-06); Phan Đình Phát phụ trách MF-03/04 và AI-02 (DSC-MF-07).
- **Nguồn phạm vi:** [REQUIREMENTS.md](../REQUIREMENTS.md), các mục 5–13; [CUSTOMIZATION_GUIDE.md](../../../CUSTOMIZATION_GUIDE.md); [STUDENT_EXAMPLES.md](../../../STUDENT_EXAMPLES.md).
- Đây là **kế hoạch phân công**, không phải bằng chứng task đã xong hoặc G0–G4 đã đạt. Báo cáo % theo evidence thật trong từng sprint.

## Vai trò xuyên suốt

| Người | Luồng phụ trách | Trách nhiệm xuyên suốt |
| --- | --- | --- |
| Nguyễn Minh Chung (Leader) | G0, DSC-MF-05, tích hợp 5 MF nghiệp vụ | Điều phối quyết định chưa chốt, review ACL/migration/integration, cập nhật báo cáo Chủ nhật và tích hợp lên repo giảng viên theo hướng dẫn |
| Mai Nguyễn Nam Hải | DSC-MF-01, DSC-MF-02, DSC-AI-01 | Phân tích/thiết kế rồi hiện thực MF-01/02; phụ trách data/label/train/evaluate task tóm tắt |
| Phan Đình Phát | DSC-MF-03, DSC-MF-04, DSC-AI-02 | Phân tích/thiết kế rồi hiện thực MF-03/04; phụ trách data/label/train/evaluate task trích hành động |

Người phụ trách là đầu mối, không làm mất trách nhiệm review tích hợp của Leader. Hợp đồng màn hình/API/data do nhóm đề xuất phải truy vết FR/MF/RQ; chi tiết đặc tả không nêu giữ `TBD` cho tới khi nhóm/chủ nghiệp vụ chốt. Không dùng route, schema, policy hoặc mã lỗi trong tài liệu nháp như thể thầy đã quy định.

## Kế hoạch theo tuần

| Tuần / ngày | Nguyễn Minh Chung — Leader | Mai Nguyễn Nam Hải | Phan Đình Phát | Cổng / evidence |
| --- | --- | --- | --- | --- |
| **W1: 21–27/12/2026 — G0** | Ghi quyết định/điểm OPEN; review ERD khái niệm; rà MF-05; xác minh Docker/repo; điều phối nguồn và quyền dữ liệu AI | Phân tích MF-01/02; chuẩn bị thiết kế có truy vết; lập kế hoạch nguồn/manifest/nhãn cho AI-01, chưa đưa dữ liệu thật vào repo | Phân tích MF-03/04; chuẩn bị thiết kế có truy vết; lập kế hoạch nguồn/manifest/nhãn cho AI-02, chưa đưa dữ liệu thật vào repo | G0, policy và quyền dữ liệu được xác nhận hoặc ghi OPEN; có weekly report |
| **W2: 28/12/2026–03/01/2027 — Nghiệp vụ core** | Chốt các quyết định cần cho code; tạo/đánh giá phần tích hợp module theo hướng dẫn dự án; review ACL và migration của A/B | Bắt đầu hiện thực MF-01/02 sau G0; test theo AC-01/02; tiếp tục xin phép/chuẩn bị dữ liệu AI-01 | Bắt đầu hiện thực MF-03/04 sau G0; test theo AC-03/04; tiếp tục xin phép/chuẩn bị dữ liệu AI-02 | PR nhỏ theo MF; không đưa policy chưa duyệt thành logic |
| **W3: 04–10/01/2027 — Hoàn thiện 5 MF** | Phụ trách hiện thực MF-05; tích hợp MF-01..04; rà tìm kiếm theo quyền và archive theo AC-05 | Hoàn tất/ổn định MF-01/02; hoàn thiện nhãn/split và 2 baseline AI-01 nếu data gate đạt | Hoàn tất/ổn định MF-03/04; hoàn thiện nhãn/split và 2 baseline AI-02 nếu data gate đạt | Demo 5 luồng nghiệp vụ trên nguồn có quyền; dữ liệu AI đạt điều kiện G0/G1 hoặc báo blocked |
| **W4: 11–17/01/2027 — AI G2 và tích hợp** | Tích hợp job/runtime nội bộ, kiểm tra quyền/snapshot; hỗ trợ review checkpoint/evidence, không thay model owner | Train/fine-tune AI-01, lưu train code/config/seed/checkpoint/checksum, ablation theo yêu cầu | Train/fine-tune AI-02, lưu train code/config/seed/checkpoint/checksum, ablation theo yêu cầu | Chỉ báo G2 khi có artifact học thật và đủ evidence; nếu chưa đủ data/compute thì ghi blocked |
| **W5: 18–24/01/2027 — Đánh giá/nghiệm thu** | Điều phối end-to-end, quyền/offline/error-path, smoke test, demo, báo cáo và tích hợp cuối | Đánh giá holdout AI-01, slices/CI, phân tích lỗi và ít nhất 30 ca tích hợp theo yêu cầu | Đánh giá holdout AI-02, slices/CI, phân tích lỗi và ít nhất 30 ca tích hợp theo yêu cầu | Báo đạt/chưa đạt theo AC-01..07 và gates; không hạ ngưỡng, không thay test bằng screenshot/mock |

Mỗi tuần tạo plan/report chi tiết theo mẫu trong `Docs/weekN/plans/` và `Docs/weekN/reports/`; cập nhật status/progress từ checklist đã review, không ghi theo tỷ lệ chia người.

## Ràng buộc AI không được nén/bỏ qua

- **AI-01:** tối thiểu 500 cặp có nguồn được review, 100 input test và ít nhất 20% ca thiếu/mâu thuẫn nguồn; hai baseline, hai ablation, checkpoint học được, metric/slices/CI, ít nhất 30 ca tích hợp và phân tích tối thiểu 20 lỗi.
- **AI-02:** tối thiểu 500 thread, ít nhất 1.000 action instances và 100 thread test có cả no-action; hai baseline, hai ablation, checkpoint học được, metric/slices/CI, ít nhất 30 ca tích hợp và phân tích tối thiểu 20 lỗi.
- Cả hai task phải train/evaluate trên dữ liệu được phép, split chống leakage, chạy nội bộ và giữ test độc lập. Nếu G0 không xác nhận được nguồn/quyền hoặc không đạt quy mô dữ liệu, dừng gate liên quan và báo blocker; **không tạo dữ liệu ngẫu nhiên để lấp số, không tuyên bố model hoàn tất**.
- Ngưỡng metric/baseline/split được khóa theo đặc tả và G0; không tự hạ ngưỡng sau khi mở holdout.

## Ghi chú khả thi

Đây là phạm vi lớn cho 3 người trong 5 tuần. Kế hoạch phân công không đảm bảo mọi gate sẽ đạt; Leader phải báo sớm thiếu nguồn dữ liệu, người gán nhãn, phần cứng hoặc tích hợp ngoài module. Các việc blocked phải được báo trung thực thay vì dồn thành kết quả giả ở tuần cuối.
