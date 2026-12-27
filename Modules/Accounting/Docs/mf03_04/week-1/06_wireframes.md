# 06. Phác thảo giao diện (Wireframe)

Các khung dưới đây mô tả bố cục và thành phần chính. Đây là bản phác thảo chức năng, chưa phải thiết kế UI hoàn chỉnh.

## MF-03 – Màn hình 1: Danh sách công nợ nhà cung cấp

```text
+------------------------------------------------------------------+
| ACCOUNTING / CONG NO NHA CUNG CAP                                |
+------------------------------------------------------------------+
| Tim nha cung cap [________________]  Trang thai [Tat ca v] [Tim] |
|                                                                  |
| Ma NCC | Ten nha cung cap | Tong no | Da tra | Con phai tra | ...|
| NCC01  | Cong ty XYZ      | 50 tr   | 10 tr  | 40 tr         | Xem|
| NCC02  | Cong ty ABC      | 20 tr   |  0 tr  | 20 tr         | Xem|
|                                                                  |
| [Tao de nghi thanh toan]                                         |
+------------------------------------------------------------------+
```

## MF-03 – Màn hình 2: Tạo đề nghị thanh toán

```text
+---------------------------------------------------------------+
| TAO DE NGHI THANH TOAN                                        |
+---------------------------------------------------------------+
| Nha cung cap:       [Chon nha cung cap v]                     |
| Khoan no/hoa don:   [Chon khoan can thanh toan v]              |
| So no con lai:      [Hien thi tu dong]                         |
| So tien de nghi:   [____________________]                     |
| Tien te:            [VND v]                                    |
| Tai khoan thu huong:[____________________]                     |
| Noi dung thanh toan:[____________________________________]    |
| Chung tu:           [Tai tep len]                              |
|                                                               |
| [Luu nhap]                                  [Gui duyet]        |
+---------------------------------------------------------------+
```

## MF-03 – Màn hình 3: Duyệt đề nghị

```text
+---------------------------------------------------------------+
| CHI TIET DE NGHI / CHO DUYET                                   |
+---------------------------------------------------------------+
| Ma de nghi: ...       Nguoi lap: ...                           |
| Nha cung cap: ...     Tong de nghi: ...                        |
| Phan tra no: ...      Phan tra truoc: ...                      |
| Tai khoan thu huong: ...                                       |
| Chung tu dinh kem: ...                                         |
|                                                               |
| [Xem lich su]                                                  |
| Ly do tu choi: [_________________________________________]    |
|                                                               |
| [Tu choi]                                      [Duyet]         |
+---------------------------------------------------------------+
```

## MF-03 – Màn hình 4: Theo dõi thanh toán

```text
+----------------------------------------------------------------+
| THEO DOI DE NGHI THANH TOAN                                    |
+----------------------------------------------------------------+
| Ma de nghi | Nha cung cap | So tien | Trang thai | Ngay cap nhat|
| PAY-001    | XYZ          | 30 tr   | Cho chi     | ...          |
| PAY-002    | ABC          | 20 tr   | Da thanh toan| ...         |
|                                                                |
| [Loc trang thai] [Tim kiem] [Xem chi tiet]                     |
+----------------------------------------------------------------+
```

## MF-04 – Màn hình 5: Tải sao kê ngân hàng

```text
+---------------------------------------------------------------+
| NHAP SAO KE NGAN HANG                                         |
+---------------------------------------------------------------+
| Tai khoan ngan hang: [Chon tai khoan v]                        |
| Tu ngay: [dd/mm/yyyy]     Den ngay: [dd/mm/yyyy]               |
| File sao ke: [Chon tep]                                        |
|                                                               |
| [Kiem tra tep]                               [Nhap sao ke]     |
|                                                               |
| Ket qua: So dong hop le ... | Dong trung ... | Dong loi ...   |
+---------------------------------------------------------------+
```

## MF-04 – Màn hình 6: Danh sách giao dịch ngân hàng

```text
+------------------------------------------------------------------+
| GIAO DICH SAO KE                                                 |
+------------------------------------------------------------------+
| Ngay | Ma giao dich | Noi dung | Thu | Chi | Trang thai doi soat |
| ...  | ...          | ...      | ... | ... | Chua ghep            |
| ...  | ...          | ...      | ... | ... | Da ghep              |
|                                                                  |
| [Loc trang thai] [Tim kiem] [Mo giao dich]                       |
+------------------------------------------------------------------+
```

## MF-04 – Màn hình 7: Ghép giao dịch

```text
+------------------------------------------------------------------+
| DOI SOAT GIAO DICH                                               |
+------------------------------------------------------------------+
| GIAO DICH NGAN HANG          | BUT TOAN KE TOAN                   |
| Ngay: ...                    | Ngay: ...                         |
| Noi dung: ...                | Noi dung: ...                     |
| So tien: ...                 | So tien: ...                      |
| Tien te: ...                 | Tien te: ...                      |
|                              |                                   |
| So tien con chua ghep: ...   | So tien con co the ghep: ...      |
|                              | [Chon but toan]                   |
| So tien ghep: [________]                                        |
| Chenh lech: [Hien thi]                                           |
|                                                                  |
| [Bo qua]                                  [Xac nhan ghep]        |
+------------------------------------------------------------------+
```

## MF-04 – Màn hình 8: Gợi ý AI-01

```text
+------------------------------------------------------------------+
| GOI Y GHEP GIAO DICH (AI-01)                                     |
+------------------------------------------------------------------+
| Giao dich can doi soat: ...                                      |
|                                                                  |
| Phuong an | But toan de xuat | Diem tin cay | Ly do              |
| 1         | JE-001           | 0.98         | Trung tham chieu    |
| 2         | JE-014           | 0.82         | Gan ngay/so tien    |
| 3         | JE-020           | 0.67         | Noi dung tuong tu   |
|                                                                  |
| [Tu choi goi y] [Chon phuong an] [Tu doi chieu thu cong]         |
| Luu y: AI chi goi y; nguoi dung phai kiem tra va xac nhan.       |
+------------------------------------------------------------------+
```

## Ghi chú giao diện
- Chỉ hiển thị nút thao tác theo quyền; máy chủ vẫn phải kiểm tra quyền khi nhận yêu cầu.
- Các giá trị tiền cần hiển thị rõ tiền tệ và số tiền chênh lệch.
- Trạng thái và thông báo lỗi cần rõ ràng.
- Các màn hình trên là danh sách đề xuất; cần xác nhận với Leader và quy chuẩn UI chung.
