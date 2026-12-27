# Tuần 1 · Chuẩn hóa dữ liệu dự báo và bất thường

Thực hiện WHS-AI-01 và WHS-AI-02, phần RQ-01/03 chuẩn bị dữ liệu. Dùng Python 3.10+ và thư viện chuẩn. Chạy ở gốc repo, đầu ra là thư mục mới ở ngoài Git.

~~~powershell
py -3 -B Modules/Inventory/AI/data/test_prepare.py
py -3 -B Modules/Inventory/AI/data/prepare.py Modules/Inventory/AI/data/fixture.csv ../WHS-demo-01
~~~

Lần sau đổi tên thư mục đầu ra. Không ghi đè thư mục đã có.

## Manifest thử nghiệm

- Nguồn fixture.csv là dữ liệu giả lập được tạo để kiểm tra công cụ. Phiên bản WHS-events-v1, 30/11–08/12/2026, ngày địa phương Việt Nam. Không chứa người dùng thật. Không có nhãn xác minh hoặc tập train/test. Thời điểm thu thập thực tế và consent không áp dụng cho mẫu giả.
- Mỗi dòng là một sự kiện cho một SKU, kho và ngày. Một tệp chỉ chứa một tổ chức và đơn vị chuẩn theo SKU. event_id duy nhất toàn tệp. Mã sự kiện, SKU, kho và lý do là mã ngắn không chứa PII. Ngày dạng YYYY-MM-DD. qty theo đơn vị gốc đã chuẩn hóa, tối đa 6 số lẻ. Loại gồm sale, return, receipt, adjustment, transfer_in, transfer_out.
- stockout và promo là các cờ 0, 1, unknown tại mốc quan sát. label dùng normal, anomaly hoặc unknown và chỉ xuất riêng ở labels.csv. synthetic=1 cho mẫu giả, 0 chỉ dành cho dữ liệu thật có quyền. Không trộn hai nhóm khi tổng hợp.
- Giữ dòng đầu khi trùng hệt. ID trùng khác nội dung hợp lệ dừng cả lượt. Loại ngày sai, thiếu trường, mã sai, lượng âm ngoài adjustment. excluded.csv lưu số dòng và lý do để đối soát. Lỗi đồng bộ âm phải được xử lý riêng khi phân tích bất thường.
- daily.csv tách nhập, bán, trả, chỉnh và hai chiều chuyển. weekly.csv nhóm theo thứ Hai, tách bán khỏi trả. Cờ tuần chỉ nói đã quan sát trong những dòng có mặt. Không bù ngày thiếu, không coi tuần thiếu là nhu cầu bằng 0. profile.json ghi SHA-256 tệp đầu vào, số dòng, khoảng thời gian và phân bố nhãn. Khác xuống dòng CRLF/LF làm thay đổi checksum byte.
- Kết quả mẫu 8 dòng → 6 hợp lệ, 1 trùng, 1 xuất âm. Có 6 dòng ngày, 3 dòng tuần, 6 nhãn unknown. SKU KB-01 ở BAC tuần 30/11 bán 4 và trả 1. Tuần 07/12 bán 2 có cờ hết hàng.

## Trước khi dùng dữ liệu thật

G0 chưa đạt. Chốt nguồn, quyền, chủ sở hữu, phiên bản và ngày trích xuất. Cần thêm timestamp khi dữ liệu được biết, lịch quan sát đầy đủ, kiểm tra đơn vị, lý do và người xác minh ẩn danh. Chốt ranh giới thời gian và nhóm chuỗi trước học, giữ ID split và kiểm tra leakage. Không đưa label hoặc thông tin sau cutoff vào feature. Không đưa tệp nhạy cảm lên Git. Không dùng fixture làm bằng chứng chất lượng AI. Xem Docs/01-Xuat-kho.md và Docs/01-Kiem-ke.md trong module.
