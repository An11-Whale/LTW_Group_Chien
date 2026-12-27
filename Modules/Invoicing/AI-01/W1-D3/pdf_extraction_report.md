# W1-D3 – Báo cáo thử nghiệm trích xuất văn bản và tọa độ PDF
## 1. Mục tiêu
Kiểm tra khả năng trích xuất văn bản và tọa độ vị trí của nội dung trên PDF bằng `pdftotext -bbox` trong Docker container.

## 2. Môi trường thử nghiệm

| Thành phần | Thông tin |
|---|---|
| Container | `ai01-pdf-test` |
| Image | `ubuntu:24.04` |
| Công cụ | Poppler `24.02.0-1ubuntu9.11` |
| File thử nghiệm | `mau-hoa-don.pdf` |
| Đường dẫn trong container | `/tmp/mau-hoa-don.pdf` |

## 3. Thông tin PDF

| Thuộc tính | Kết quả |
|---|---|
| Số trang | 1 |
| Kích thước | 594.96 × 841.92 points (A4) |
| Dung lượng | 227,668 bytes |
| Phiên bản PDF | 1.4 |
| Mã hóa | Không |

## 4. Các bước và kết quả

**Bước 1: Kiểm tra thông tin PDF**

```bash
pdfinfo /tmp/mau-hoa-don.pdf
```

Kết quả: PDF được đọc thành công, gồm 1 trang A4.

**Bước 2: Trích xuất văn bản**

```bash
pdftotext /tmp/mau-hoa-don.pdf -
```

Kết quả:
- Trích xuất được văn bản tiếng Việt có dấu.
- Nhận diện được tiêu đề hóa đơn, thông tin người bán, người mua, mã số thuế và tiêu đề bảng hàng hóa.
- Một số trường thông tin và dữ liệu bảng chưa có nội dung được trích xuất.

**Bước 3: Trích xuất văn bản kèm tọa độ**

```bash
pdftotext -bbox /tmp/mau-hoa-don.pdf /tmp/mau-hoa-don.html
```

Kết quả:
- Tạo thành công file HTML bbox, dung lượng khoảng 33 KB.
- Có thông tin kích thước trang.
- Mỗi từ được biểu diễn bằng thẻ `word` cùng tọa độ `xMin`, `yMin`, `xMax`, `yMax`.
- Ví dụ từ `HÓA` có bbox: `[203.708172, 55.970258, 230.550605, 69.020341]`.

**Bước 4: Đếm số đối tượng văn bản**

```bash
grep -c '<word ' /tmp/mau-hoa-don.html
```

Kết quả: **339 đối tượng văn bản (`word`)**.

## 5. Nhận xét

File PDF mẫu có lớp văn bản (text layer), không phải PDF chỉ chứa ảnh scan. Công cụ Poppler có thể trích xuất văn bản tiếng Việt và tọa độ từng từ mà không cần OCR cho mẫu này.

Tuy nhiên, kết quả trích xuất văn bản chưa đảm bảo tái dựng đầy đủ cấu trúc bảng hàng hóa hoặc nhận diện chính xác mọi trường nghiệp vụ. Cần xử lý cấu trúc và ánh xạ trường ở các bước tiếp theo.

## 6. Kết luận và kiến nghị

1. Đã thử nghiệm thành công `pdftotext` và `pdftotext -bbox` trong Docker container độc lập.
2. PDF mẫu có text layer; có thể lấy văn bản và bbox trực tiếp, chưa cần OCR.
3. Với PDF scan chỉ chứa hình ảnh, cần OCR để nhận dạng chữ và vị trí.
4. Đề xuất pipeline AI-01 phân biệt PDF có text layer và PDF scan để chọn phương pháp trích xuất phù hợp.
5. Cần kiểm thử thêm trên nhiều mẫu hóa đơn, đặc biệt hóa đơn scan và bảng có nhiều dòng sản phẩm.

**Phạm vi:** Đây là kết quả của một file PDF mẫu, không đại diện cho toàn bộ nguồn hóa đơn của dự án.