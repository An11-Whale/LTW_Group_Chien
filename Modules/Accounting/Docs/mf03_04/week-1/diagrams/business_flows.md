# Sơ đồ luồng nghiệp vụ Tuần 1

## ACC-MF-03 – Duyệt chi trả công nợ

```mermaid
flowchart TD
    A([Bắt đầu]) --> B[Kế toán tra cứu công nợ NCC]
    B --> C[Chọn khoản nợ và nhập đề nghị]
    C --> D{Dữ liệu hợp lệ?}
    D -- Không --> E[Thông báo lỗi và bổ sung]
    E --> C
    D -- Có --> F[Kiểm tra số dư, hạn mức, thụ hưởng]
    F --> G{Có phần vượt công nợ?}
    G -- Có --> H[Tách phần trả trước]
    G -- Không --> I[Gửi đề nghị duyệt]
    H --> I
    I --> J[Người có thẩm quyền xem xét]
    J --> K{Quyết định}
    K -- Từ chối --> L[Lưu lý do và lịch sử]
    K -- Duyệt --> M[Chuyển trạng thái chờ chi]
    M --> N{Có xác nhận ngân hàng hợp lệ?}
    N -- Chưa --> O[Tiếp tục chờ chi]
    N -- Có --> P[Ghi nhận thanh toán và cập nhật công nợ]
    L --> Q([Kết thúc])
    O --> Q
    P --> Q
```

## ACC-MF-04 – Đối soát sao kê ngân hàng

```mermaid
flowchart TD
    A([Bắt đầu]) --> B[Tải file sao kê]
    B --> C[Kiểm tra định dạng và dữ liệu]
    C --> D{File/dòng hợp lệ?}
    D -- Không --> E[Thông báo dòng lỗi]
    D -- Có --> F[Kiểm tra giao dịch trùng]
    F --> G[Lưu các dòng hợp lệ]
    G --> H[Tìm bút toán có thể đối chiếu]
    H --> I{AI-01 khả dụng?}
    I -- Có --> J[Nhận gợi ý Top 3]
    I -- Không --> K[Hiển thị tìm kiếm thủ công]
    J --> L[Người dùng kiểm tra ứng viên]
    K --> L
    L --> M{Người dùng xác nhận ghép?}
    M -- Không --> N[Giữ trạng thái chưa ghép/ngoại lệ]
    M -- Có --> O[Kiểm tra tiền tệ, số tiền và giới hạn ghép]
    O --> P{Hợp lệ?}
    P -- Không --> N
    P -- Có --> Q[Lưu kết quả ghép và audit]
    N --> R[Tổng hợp số đã ghép/chưa ghép]
    Q --> R
    R --> S[Kiểm tra tổng cân bằng với sao kê]
    S --> T([Kết thúc])
```
