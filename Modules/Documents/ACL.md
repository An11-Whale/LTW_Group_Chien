# Quyết định quyền · DOC-MF-04

**Đề xuất chờ xác nhận G0** cho ma trận và mọi quy tắc cụ thể ngoài [yêu cầu](../REQUIREMENTS.md). Mỗi thao tác có quyền riêng. Mọi gói quyền trong thiết kế đều cần view. Biết đường dẫn không cấp quyền.

|Mã|Phạm vi và điều kiện|
|---|---|
|view|Xem tên, metadata và preview bản hiện hành hoặc mở đúng nút thư mục. Không cấp tải gốc.|
|download|Đọc byte gốc của phiên bản được phép. Không tải trọn thư mục bằng quyền của nút.|
|update|Sửa metadata của đối tượng đang hoạt động, kiểm tra revision.|
|delete|Yêu cầu xóa đúng đối tượng sau khi qua kiểm tra retention của nhóm phụ trách.|
|share|Quản lý ACL trên đối tượng đang hoạt động, không tự cấp hoặc cấp vượt quyền.|
|history|Xem lịch sử tài liệu, bản cũ phải còn được công bố. Tải bản cũ cần thêm download.|
|move|Di chuyển đối tượng có move ở nguồn, update ở đích và không sinh chu trình.|
|export|Xuất metadata từng bản được xem. Nếu kèm tệp cần cả download. Kiểm tra từng dòng khi xuất.|

## Ma trận mẫu cho đối tượng hoạt động cùng doanh nghiệp

Y là có, – là không, * tùy gói cấp còn hiệu lực. Vai trò nghiệp vụ là mẫu chọn quyền, không tự tạo role Spatie. Với thư mục, download và history trong gói chỉ dùng khi truyền xuống tài liệu.

|Vai trò|view|download|update|delete|share|history|move|export|
|---|---|---|---|---|---|---|---|---|
|Chủ sở hữu|Y|Y|Y|Y|Y|Y|Y|Y|
|Quản lý thư mục|Y|Y|Y|–|Y|Y|Y|Y|
|Người đóng góp|Y|Y|Y|–|–|Y|–|–|
|Người đọc|Y|–|–|–|–|–|–|–|
|Được chia sẻ|*|*|*|*|*|*|*|*|
|Không có quyền|–|–|–|–|–|–|–|–|
|Super Admin|Y|Y|Y|Y|Y|Y|Y|Y|

Ví dụ An sở hữu D01. Bình nhận view riêng và download kèm view qua nhóm. Rút nhóm chỉ mất tải. Quản lý thư mục có thể di chuyển nhưng không xóa. Super Admin có đủ quyền trong doanh nghiệp đã chọn sau kiểm tra trạng thái. Gate::before của lõi cho qua Gate nên cần kiểm tra phạm vi độc lập ngoài Gate.

## Nguồn và biên

- Cá nhân khớp user đang hoạt động. Nhóm khớp thành viên hiện tại, rời nhóm mất nguồn ngay. Không coi role là nhóm. Chủ thể, người cấp, đối tượng và đường dẫn đều thuộc cùng doanh nghiệp đang được phép. Không có ngữ cảnh thì từ chối.
- document chỉ đúng một tài liệu. folder chỉ nút. children gồm nút và tài liệu trực thuộc, không lan tới thư mục con. tree gồm nút và toàn bộ hậu duệ kể cả đối tượng thêm sau này. Kiểm tra cây hiện tại, chặn vòng lặp và không tiết lộ tên tổ tiên chưa được cấp.
- Khi một người nhận quyền từ nhiều nguồn, xét từng nguồn độc lập. Ví dụ, nếu chỉ có quyền xem trực tiếp và được tải qua nhóm thì sau khi rời nhóm người đó vẫn được xem nhưng không còn được tải.
- Người có quyền chia sẻ chỉ được cấp trong phạm vi mình quản lý. Việc chia sẻ lại và mức kế thừa mặc định cần được nhóm xác nhận tại G0.
