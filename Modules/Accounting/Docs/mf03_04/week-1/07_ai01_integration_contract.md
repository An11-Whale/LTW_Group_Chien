# 07. Đặc tả trao đổi dữ liệu MF-04 và AI-01
## 1. Phạm vi
AI-01 xếp hạng các phương án ghép giữa giao dịch ngân hàng và bút toán kế toán. MF-04 chuẩn bị dữ liệu, gửi yêu cầu và hiển thị kết quả. AI không tự ghi sổ, không tự xác nhận ghép.

## 2. Dữ liệu đầu vào đề xuất

### 2.1 Giao dịch ngân hàng
| Trường | Kiểu logic | Bắt buộc | Mô tả |
|---|---|---:|---|
| transaction_id | string | Có | ID nội bộ của dòng sao kê |
| transaction_date | date/datetime | Có | Ngày giao dịch |
| amount | decimal string | Có | Số tiền dạng chuỗi thập phân chính xác |
| currency_code | string | Có | Mã tiền tệ |
| direction | enum | Có | IN hoặc OUT |
| description | string | Không | Nội dung giao dịch |
| beneficiary_or_counterparty | string | Không | Người nhận/người gửi |
| reference_code | string | Không | Mã tham chiếu ngân hàng |

### 2.2 Ứng viên bút toán kế toán
| Trường | Kiểu logic | Bắt buộc | Mô tả |
|---|---|---:|---|
| ledger_entry_id | string | Có | ID bút toán/dòng bút toán |
| entry_date | date/datetime | Có | Ngày ghi nhận |
| amount | decimal string | Có | Số tiền còn có thể đối chiếu |
| currency_code | string | Có | Mã tiền tệ |
| direction | enum | Có | Chiều thu/chi hoặc loại tương ứng |
| description | string | Không | Diễn giải bút toán |
| vendor_or_counterparty | string | Không | Nhà cung cấp/đối tượng liên quan |
| invoice_reference | string | Không | Số hóa đơn/mã tham chiếu |

## 3. Đầu ra đề xuất (ACC-AI-01-RQ-04)

| Trường | Kiểu logic | Mô tả |
|---|---|---|
| request_id, transaction_id | string | Liên kết yêu cầu và dòng sao kê |
| input_snapshot | string | Tham chiếu snapshot đầu vào bất biến |
| cutoff | datetime | Mốc dữ liệu được phép sử dụng |
| source_version, schema_version, model_version | string | Phiên bản nguồn, schema và model |
| status | enum | success / no_match / insufficient_data / error |
| abstained | boolean | Không đủ căn cứ để đưa ra gợi ý sử dụng được |
| candidates | array | Tối đa 3 nhóm ứng viên, xếp theo score giảm dần |
| ledger_ids | array of string | ID các bút toán trong một nhóm; không trùng ID |
| score | number | Điểm xếp hạng |
| confidence_score | number | Độ tin cậy, đề xuất 0–1; không mặc định bằng score |
| amount_difference | decimal string | Số tiền sao kê trừ tổng số tiền ứng viên, cùng tiền tệ |
| date_difference | array of integer | Chênh lệch ngày của từng ledger ID so với ngày sao kê |
| reasons | array of string | Lý do dựa trên dữ liệu |

Request bổ sung input_snapshot, cutoff, source_version, schema_version; snapshot chứa bút toán còn mở và phân bổ trước cutoff. Chỉ gửi dữ liệu trong phạm vi quyền. Các quy ước tên trường và đơn vị trên là đề xuất, không phải schema đã thống nhất.

## 4. Ví dụ payload minh họa (không phải kết quả model thật)

### Request
```json
{
  "request_id": "REQ-RECON-0001",
  "transaction": {
    "transaction_id": "BANK-TXN-1001",
    "transaction_date": "2026-12-20",
    "amount": "30000000.00",
    "currency_code": "VND",
    "direction": "OUT",
    "description": "Thanh toan hoa don XYZ",
    "beneficiary_or_counterparty": "Nha cung cap XYZ",
    "reference_code": "REF-8891"
  },
  "ledger_candidates": [
    {
      "ledger_entry_id": "JE-LINE-001",
      "entry_date": "2026-12-20",
      "amount": "20000000.00",
      "currency_code": "VND",
      "direction": "OUT",
      "description": "Thanh toan NCC XYZ",
      "vendor_or_counterparty": "Nha cung cap XYZ",
      "invoice_reference": "INV-XYZ-01"
    },
    {
      "ledger_entry_id": "JE-LINE-002",
      "entry_date": "2026-12-20",
      "amount": "10000000.00",
      "currency_code": "VND",
      "direction": "OUT",
      "description": "Thanh toan NCC XYZ",
      "vendor_or_counterparty": "Nha cung cap XYZ",
      "invoice_reference": "INV-XYZ-02"
    }
  ],
  "input_snapshot": "SNAP-001",
  "cutoff": "2026-12-20T12:00:00+07:00",
  "source_version": "example-v1",
  "schema_version": "draft-1"
}
```

### Response
```json
{
  "request_id": "REQ-RECON-0001",
  "input_snapshot": "SNAP-001",
  "cutoff": "2026-12-20T12:00:00+07:00",
  "source_version": "example-v1",
  "schema_version": "draft-1",
  "transaction_id": "BANK-TXN-1001",
  "model_version": "example-model",
  "status": "success",
  "abstained": false,
  "candidates": [
    {
      "ledger_ids": [
        "JE-LINE-001",
        "JE-LINE-002"
      ],
      "score": 0.98,
      "confidence_score": 0.9,
      "amount_difference": "0.00",
      "date_difference": [
        0,
        0
      ],
      "reasons": [
        "Tổng số tiền hai bút toán bằng số tiền sao kê",
        "Cùng ngày và tiền tệ"
      ]
    }
  ]
}
```

## 5. Nguyên tắc tích hợp
- MF-04 chỉ gửi dữ liệu cần thiết cho việc xếp hạng.
- Số tiền truyền dạng chuỗi thập phân để tránh sai số số thực.
- Phản hồi phải có `request_id` và `transaction_id` để ghép đúng kết quả.
- AI trả tối đa ba nhóm ứng viên; không có cặp phù hợp trả `no_match`, thiếu căn cứ trả `insufficient_data` và `abstained=true`; không cho áp dụng gợi ý abstained.
- Điểm tin cậy chỉ mang tính tham khảo; không được xem là xác nhận nghiệp vụ.
- MF-04 phải tự kiểm tra số tiền, tiền tệ, trạng thái, kỳ kế toán và giới hạn phân bổ trước khi cho phép xác nhận.
- Khi AI lỗi/timeout, MF-04 vẫn cho phép tìm kiếm và ghép thủ công.
- Việc gọi AI phải tuân thủ yêu cầu AI nội bộ Docker/offline của dự án; không gửi dữ liệu sang dịch vụ AI bên thứ ba.
- Không gửi thông tin tài khoản nhạy cảm hoặc dữ liệu cá nhân không cần thiết.

## 6. Nội dung cần Thành viên 4 xác nhận
1. Endpoint hoặc cơ chế gọi AI nội bộ.
2. Tên trường và kiểu dữ liệu cuối cùng của request/response.
3. Điểm tin cậy dùng thang 0–1 hay 0–100.
4. Số lượng ứng viên tối đa và cách sắp xếp.
5. Quy ước phản hồi khi không có kết quả, thiếu dữ liệu hoặc lỗi.
6. Giới hạn sinh nhóm một–nhiều và cách biểu diễn phân bổ một phần; ghép nhóm là yêu cầu bắt buộc.
7. Giới hạn kích thước request, thời gian phản hồi và cách xử lý timeout.

## 7. Kiểm soát áp dụng gợi ý (RQ-08/09)
- Lưu đề nghị ghép riêng với chứng từ gốc; AI không thay đổi trạng thái ghi sổ. Đề xuất trạng thái đề nghị: Pending, Accepted, Rejected, Expired.
- Khi xác nhận: kiểm tra quyền hiện tại, snapshot/phiên bản nguồn và schema, số dư còn mở, tiền tệ, kỳ kế toán và trùng ghép. Dữ liệu hoặc ACL thay đổi làm gợi ý hết hiệu lực; yêu cầu tạo lại.
- Validator tiền độc lập model; kế toán nhập/xác nhận phân bổ và phí theo policy. Lưu kết quả trong transaction, chống ghi dở và gửi lặp.
- Job AI nội bộ có idempotency, retry giới hạn, timeout/failed state; lưu phiên bản model và tham chiếu registry/checksum. Không dùng API ngoài.

