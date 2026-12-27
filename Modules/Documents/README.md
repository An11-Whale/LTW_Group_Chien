# Documents · Tuần 1 · Thành viên 4

**Nhiệm vụ duy nhất trong tuần 1 là thiết kế ACL và phạm vi chia sẻ.**

[Thiết kế chi tiết](ACL.md) · [Khai báo](../CUSTOMIZATION.md) · [Yêu cầu gốc](../REQUIREMENTS.md)

## 1. Thiết kế ACL

ACL là danh sách xác định ai được làm gì trên một tài liệu hoặc thư mục. Mỗi lần chia sẻ cần chỉ rõ người cấp, người hoặc nhóm nhận, đối tượng, phạm vi và các thao tác được phép.

[Ma trận trong ACL.md](ACL.md) mô tả tám quyền cho bảy vai trò. Chẳng hạn, cấp quyền xem giúp người nhận đọc bản xem trước. Muốn tải tệp gốc, người nhận cần thêm quyền tải.

## 2. Phạm vi chia sẻ

Người nhận có thể là một cá nhân hoặc một nhóm trong cùng doanh nghiệp. Bảng sau minh họa bốn phạm vi đề xuất. Giả sử thư mục Dự án chứa tệp A và thư mục con Nghiên cứu chứa tệp B.

| Phạm vi cấp | Thấy Dự án | Thấy A | Thấy Nghiên cứu | Thấy B |
|---|---|---|---|---|
| Chỉ tệp A | Không | Có | Không | Không |
| Chỉ thư mục Dự án | Có | Không | Không | Không |
| Dự án và tệp trực tiếp | Có | Có | Không | Không |
| Toàn bộ cây Dự án | Có | Có | Có | Có |

Bảng giả định người nhận chỉ có một nguồn quyền. Nếu Bình được xem A trực tiếp và được xem toàn bộ cây qua nhóm, khi rời nhóm Bình vẫn xem được A. Quyền cá nhân ấy không cho Bình thấy tên thư mục cha.

## Nội dung cần nhóm xác nhận tại G0

- Nhóm người dùng thuộc đơn vị nào và ai có thẩm quyền cấp cho nhóm?
- Khi chia sẻ thư mục, mặc định chỉ cấp trên nút hay cho phép kế thừa?
- Người nhận có thể chia sẻ lại trong trường hợp nào? Super Admin có bị giới hạn theo doanh nghiệp không?

Tuần 1 bàn giao bản thiết kế để nhóm xem xét.
