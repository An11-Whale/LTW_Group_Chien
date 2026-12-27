# ANNOTATION GUIDELINE – AI-01

**Phiên bản:** 0.1  
**Phạm vi:** W1-D2 – Thiết kế schema nhãn và hướng dẫn gán nhãn hóa đơn  
**Trạng thái:** Bản dự thảo chờ rà soát và thống nhất

---

## 1. Mục đích

Tài liệu này quy định cấu trúc dữ liệu và nguyên tắc gán nhãn cho hóa đơn đầu vào của AI-01.

Mục tiêu:
- Xác định các trường thông tin cần trích xuất từ hóa đơn.
- Thống nhất cách lưu nội dung gốc và giá trị đã chuẩn hóa.
- Quy định cách đánh dấu trường bị thiếu hoặc không đọc được.
- Xác định tọa độ của thông tin trên từng trang hóa đơn.
- Đảm bảo các dòng sản phẩm được ghi nhận riêng biệt.
- Hỗ trợ kiểm tra và đánh giá chất lượng dữ liệu gán nhãn.

## 2. Phạm vi trường thông tin

### 2.1. Thông tin chung của hóa đơn (Header)

| Tên trường | Ý nghĩa | Kiểu dữ liệu dự kiến |
|---|---|---|
| `invoice_number` | Số hóa đơn | String |
| `seller_name` | Tên người bán | String |
| `invoice_date` | Ngày lập hóa đơn | Date |
| `tax` | Thông tin thuế | Number hoặc cấu trúc phù hợp sau khi thống nhất |
| `total` | Tổng tiền hóa đơn | Number |

### 2.2. Thông tin từng dòng sản phẩm (Line Items)

| Tên trường | Ý nghĩa | Kiểu dữ liệu dự kiến |
|---|---|---|
| `description` | Tên hoặc mô tả sản phẩm/dịch vụ | String |
| `quantity` | Số lượng | Number |
| `unit_price` | Đơn giá | Number |

Mỗi sản phẩm hoặc dịch vụ xuất hiện trên một dòng hóa đơn được ghi nhận thành một phần tử riêng trong `line_items`.

Không gộp nhiều sản phẩm thành một phần tử.

## 3. Cấu trúc dữ liệu gán nhãn

### 3.1. Cấu trúc tổng thể

```json
{
  "document_id": "HD001",
  "pages": 2,
  "header": {
    "invoice_number": {},
    "seller_name": {},
    "invoice_date": {},
    "tax": {},
    "total": {}
  },
  "line_items": [
    {
      "description": {},
      "quantity": {},
      "unit_price": {}
    }
  ],
  "annotation_metadata": {
    "guideline_version": "0.1"
  }
}
```

### 3.2. Cấu trúc của một trường thông tin

Các trường trong `header` và `line_items` sử dụng cấu trúc thống nhất:

```json
{
  "raw_text": "1.500.000đ",
  "value": 1500000,
  "status": "present",
  "page": 1,
  "bbox": [120, 80, 220, 110]
}
```

| Thuộc tính | Ý nghĩa |
|---|---|
| `raw_text` | Nội dung gốc xuất hiện trên hóa đơn |
| `value` | Giá trị sau khi chuẩn hóa |
| `status` | Trạng thái của trường |
| `page` | Trang chứa thông tin |
| `bbox` | Tọa độ vùng chứa thông tin |

**Nguyên tắc:** Không thay thế nội dung gốc bằng giá trị đã chuẩn hóa. Phải giữ cả `raw_text` và `value` để có thể đối chiếu.

## 4. Quy tắc xác định trạng thái trường

Sử dụng ba trạng thái:

| Status | Ý nghĩa | Cách xử lý |
|---|---|---|
| `present` | Trường có xuất hiện và đọc được | Ghi `raw_text`, `value` và thông tin vị trí |
| `missing` | Trường không xuất hiện trên hóa đơn | `raw_text = null`, `value = null` |
| `unreadable` | Trường có xuất hiện nhưng không thể đọc được | `raw_text = null` nếu không đọc được, `value = null` |

### 4.1. Trường hợp present

Ví dụ: Hóa đơn ghi số `HD001`.

```json
{
  "raw_text": "HD001",
  "value": "HD001",
  "status": "present",
  "page": 1,
  "bbox": [120, 80, 220, 110]
}
```

### 4.2. Trường hợp missing

Ví dụ: Hóa đơn không có thông tin thuế.

```json
{
  "raw_text": null,
  "value": null,
  "status": "missing",
  "page": null,
  "bbox": null
}
```

### 4.3. Trường hợp unreadable

Ví dụ: Số lượng sản phẩm xuất hiện nhưng bị nhòe, không thể xác định.

```json
{
  "raw_text": null,
  "value": null,
  "status": "unreadable",
  "page": 1,
  "bbox": [300, 200, 350, 225]
}
```

Nếu biết vị trí vùng thông tin bị mờ, vẫn phải ghi nhận `page` và `bbox`.

Nếu không thể xác định vị trí vùng thông tin, để `page` và `bbox` là `null`.

**Lưu ý:** Không được tự suy đoán giá trị để thay thế dữ liệu bị thiếu hoặc không đọc được.

## 5. Quy tắc raw_text và value

### 5.1. raw_text

- Ghi lại nội dung đúng như xuất hiện trên hóa đơn.
- Giữ nguyên cách viết, dấu phân cách và đơn vị tiền tệ.
- Không tự sửa lỗi chính tả hoặc thay đổi nội dung gốc.
- Nếu không đọc được nội dung, sử dụng `null`.

### 5.2. value

- Lưu giá trị đã được chuẩn hóa theo kiểu dữ liệu của trường.
- Chỉ chuẩn hóa khi có đủ căn cứ từ nội dung hóa đơn.
- Không tự suy luận giá trị còn thiếu.

Ví dụ:

**Ngày tháng**

```json
{
  "raw_text": "25/12/2026",
  "value": "2026-12-25",
  "status": "present"
}
```

**Tiền tệ**

```json
{
  "raw_text": "1.500.000đ",
  "value": 1500000,
  "status": "present"
}
```

**Tên người bán**

```json
{
  "raw_text": "Công ty An Phát",
  "value": "Công ty An Phát",
  "status": "present"
}
```

Không tự ý quy đổi tiền tệ hoặc thay đổi ý nghĩa của giá trị gốc.

## 6. Quy tắc page và bbox

### 6.1. page

- Xác định trang chứa trường thông tin.
- Sử dụng cách đánh số trang bắt đầu từ `1`.
- Mỗi trường phải ghi đúng trang xuất hiện.
- Không mặc định tất cả trường đều nằm trên trang đầu tiên.

### 6.2. bbox

`bbox` (Bounding Box) là khung chữ nhật bao quanh vùng thông tin cần gán nhãn.

Cấu trúc:

```json
"bbox": [x0, y0, x1, y1]
```

| Thành phần | Ý nghĩa |
|---|---|
| `x0` | Tọa độ mép trái |
| `y0` | Tọa độ mép trên |
| `x1` | Tọa độ mép phải |
| `y1` | Tọa độ mép dưới |

Quy tắc:
- Tọa độ được tính bằng pixel trên ảnh trang hóa đơn đã render.
- Gốc tọa độ đặt tại góc trên bên trái.
- `x0 < x1` và `y0 < y1`.
- Khung bao quanh đúng vùng chứa thông tin, không lấy quá rộng nếu không cần thiết.
- Không tạo bbox cho trường `missing`.
- Với trường `unreadable`, vẫn ghi bbox nếu xác định được vùng thông tin.

Ví dụ:

```json
{
  "raw_text": "HD001",
  "value": "HD001",
  "status": "present",
  "page": 1,
  "bbox": [120, 80, 220, 110]
}
```

## 7. Quy tắc gán nhãn dòng sản phẩm và hóa đơn nhiều trang

### 7.1. Nhiều dòng sản phẩm

- Mỗi dòng sản phẩm được ghi nhận thành một object riêng.
- Giữ nguyên thứ tự xuất hiện trên hóa đơn.
- Không tự tính lại số lượng hoặc đơn giá.
- Không xóa dòng sản phẩm chỉ vì một hoặc nhiều trường không đọc được.
- Các trường bị thiếu hoặc không đọc được phải được đánh dấu riêng.

Ví dụ:

```json
{
  "line_items": [
    {
      "description": {
        "raw_text": "Bút bi xanh",
        "value": "Bút bi xanh",
        "status": "present",
        "page": 1,
        "bbox": [100, 150, 230, 180]
      },
      "quantity": {
        "raw_text": "10",
        "value": 10,
        "status": "present",
        "page": 1,
        "bbox": [250, 150, 275, 180]
      },
      "unit_price": {
        "raw_text": "5.000đ",
        "value": 5000,
        "status": "present",
        "page": 1,
        "bbox": [300, 150, 360, 180]
      }
    }
  ]
}
```

### 7.2. Dòng sản phẩm có trường không đọc được

Nếu một dòng sản phẩm xuất hiện nhưng không đọc được số lượng:

- Vẫn giữ dòng sản phẩm trong `line_items`.
- Chỉ đánh dấu trường `quantity` là `unreadable`.
- Không tự đoán số lượng dựa trên tổng tiền hoặc các dòng khác.

### 7.3. Hóa đơn nhiều trang

- Thông tin ở trang nào phải ghi `page` tương ứng với trang đó.
- Dòng sản phẩm tiếp tục ở trang sau vẫn thuộc cùng hóa đơn.
- Giữ đúng thứ tự các dòng sản phẩm xuyên suốt các trang.
- Không tạo một hóa đơn mới chỉ vì bảng sản phẩm tiếp tục ở trang tiếp theo.

## 8. Kiểm tra chất lượng dữ liệu (Quality Control – QC)

Sau khi hoàn thành gán nhãn, cần kiểm tra:

| STT | Nội dung kiểm tra | Yêu cầu |
|---|---|---|
| 1 | Trường thông tin | Không bỏ sót trường trong schema |
| 2 | Trạng thái | Phân biệt đúng `present`, `missing`, `unreadable` |
| 3 | raw_text | Khớp nội dung trên hóa đơn |
| 4 | value | Chuẩn hóa đúng, không tự suy đoán |
| 5 | bbox | Bao quanh đúng vùng thông tin |
| 6 | page | Ghi đúng trang xuất hiện |
| 7 | line_items | Không bỏ sót hoặc gộp nhầm dòng sản phẩm |
| 8 | JSON | Đúng cú pháp và kiểu dữ liệu |
| 9 | Tính nhất quán | Các trường tuân theo cùng một quy tắc gán nhãn |

Nếu phát hiện lỗi, cần sửa nhãn và kiểm tra lại trước khi đưa dữ liệu vào tập dữ liệu sử dụng cho AI-01.

---

## 9. Các vấn đề cần Leader xác nhận

Một số quy tắc cần được thống nhất trước khi áp dụng chính thức:

| STT | Vấn đề | Nội dung cần xác nhận |
|---|---|---|
| 1 | Ngày tháng | Có bắt buộc chuẩn hóa về `YYYY-MM-DD` không? |
| 2 | Tiền tệ | Có thống nhất lưu số tiền dưới dạng số nguyên và quy định đơn vị VND không? |
| 3 | Thuế | Trường `tax` biểu diễn tiền thuế, thuế suất hay cần hỗ trợ cả hai? |
| 4 | Nhiều mức thuế | Cách biểu diễn hóa đơn có nhiều mức thuế khác nhau |
| 5 | Dòng sản phẩm | Có bổ sung mã hàng, đơn vị tính và thành tiền dòng không? |
| 6 | Nhiều trang | Quy tắc liên kết các dòng sản phẩm tiếp nối qua nhiều trang |
| 7 | Tọa độ | Thống nhất độ phân giải ảnh render và cách lưu tọa độ bbox |

Các nội dung trên chưa được tự ý quyết định trong bản dự thảo này.

---

## 10. Kết luận

Tài liệu này cung cấp schema nhãn ban đầu và quy tắc gán nhãn cho các trường thông tin chính của hóa đơn, bao gồm thông tin chung và từng dòng sản phẩm.

Phiên bản 0.1 được sử dụng làm cơ sở để rà soát, thử nghiệm gán nhãn trên hóa đơn mẫu và tiếp tục điều chỉnh sau khi Leader thống nhất các vấn đề còn mở.

**Trạng thái hiện tại:** Draft – Chờ rà soát và xác nhận trước khi áp dụng chính thức.

## 11. Điều kiện sử dụng dữ liệu cho AI-01

Việc gán nhãn và chuẩn bị dữ liệu phải tuân thủ chuẩn AI DATA-01.

### 11.1. Điều kiện lựa chọn dữ liệu

- Dataset phải phù hợp với bài toán trích xuất thông tin hóa đơn.
- Phải xác định được nguồn dữ liệu, giấy phép hoặc sự đồng ý sử dụng.
- Phải kiểm tra khả năng ánh xạ nhãn của dataset với schema AI-01.
- Phải ghi nhận số lượng tài liệu, số biến thể biểu mẫu và nguy cơ chứa thông tin cá nhân.
- Không mặc định dataset OCR có thể dùng làm dữ liệu huấn luyện trích xuất ngữ nghĩa.

### 11.2. Dữ liệu tổng hợp

- Dữ liệu tổng hợp chỉ được sử dụng để bổ sung tập huấn luyện, stress test và fixture theo quy định dự án.
- Không sử dụng tập test chỉ gồm dữ liệu tự sinh theo chính các quy tắc của mô hình đang được huấn luyện để chứng minh hiệu quả thực tế.

### 11.3. Điều kiện huấn luyện

Nếu chưa có đủ dữ liệu thật hoặc benchmark hợp pháp, phải ghi rõ:

**“Chưa đủ điều kiện huấn luyện.”**

Không tự tuyên bố dataset đã đáp ứng yêu cầu huấn luyện khi chưa có bằng chứng.

### 11.4. Trạng thái tài liệu

Các quy tắc gán nhãn trong tài liệu này là cơ sở chuẩn bị dữ liệu. Việc thay đổi schema hoặc bổ sung trường ngoài phạm vi phải được thống nhất trước khi áp dụng.