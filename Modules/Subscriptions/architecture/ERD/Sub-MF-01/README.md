I.Thành phần gồm 5 Thực Thể: 
1.1 sub_plans: Gói đăng ký gốc 
chức năng:tạo gói, sửa tên, mô tả và trạng thái gói 
Cột	Kiểu dữ liệu	Ý nghĩa
id	bigint	PK – ID gói
code	string	UK – Mã gói duy nhất
name	string	Tên gói
description	text	Mô tả gói
status	string	Trạng thái gói
active_version_id	bigint	ID phiên bản đang hoạt động
revision	int	Số lần chỉnh sửa/cập nhật
request_key	string	UK – Khóa chống xử lý trùng yêu cầu
created_by	bigint	Người tạo
updated_by	bigint	Người cập nhật
created_updated	timestamps	Thời điểm tạo/cập nhật theo sơ đồ
1.2 sub_plan_versions: Phiên bản gói 
chức năng: Tạo phiên bản mới, thay đổi giá, chu kỳ thanh toán, thời gian hiệu lực và chính sách.
Cột	Kiểu dữ liệu	Ý nghĩa
id	bigint	PK – ID phiên bản
plan_id	bigint	FK – Gói gốc
version_no	int	Số phiên bản
status	string	Trạng thái phiên bản
price	decimal	Giá gói
currency	string	Loại tiền tệ
billing_cycle	string	Chu kỳ thanh toán
effective_from	date	Ngày bắt đầu hiệu lực
effective_to	date	Ngày kết thúc hiệu lực
renewal_policy	text	Chính sách gia hạn
pause_policy	text	Chính sách tạm dừng
revision	int	Số lần chỉnh sửa
request_key	string	Khóa chống trùng yêu cầu
created_by	bigint	Người tạo
published_at	timestamp	Thời điểm xuất bản
created_updated	timestamps	Thời điểm tạo/cập nhật
1.3 sub_plan_entitlements:Quyền lợi gói 
chức năng:Thiết lập số người dùng, dung lượng, số dự án và các giới hạn dịch vụ.
Cột	Kiểu dữ liệu	Ý nghĩa
id	bigint	PK
plan_version_id	bigint	FK – Phiên bản gói
code	string	Mã quyền lợi
name	string	Tên quyền lợi
limit_value	string	Giá trị giới hạn
unit	string	Đơn vị
created_updated	timestamps	Thời điểm tạo/cập nhật
1.4 sub_plan_approvals:Lịch sử phê duyệt 
chức năng: Gửi duyệt, chấp thuận, từ chối và ghi nhận lịch sử chuyển trạng thái
Cột	Kiểu dữ liệu	Ý nghĩa
id	bigint	PK
plan_version_id	bigint	FK – Phiên bản được duyệt
action	string	Hành động
from_status	string	Trạng thái trước
to_status	string	Trạng thái sau
reason	text	Lý do
idempotency_key	string	UK – Chống xử lý trùng
acted_by	bigint	Người thực hiện
acted_at	timestamp	Thời điểm thực hiện
created_updated	timestamps	Thời điểm tạo/cập nhật
1.5 sub_audits: Nhật ký kiểm toán 
chức năng: Theo dõi ai thay đổi dữ liệu, thay đổi gì và thời điểm thay đổi
Cột	Kiểu dữ liệu	Ý nghĩa
id	bigint	PK
entity_type	string	Loại đối tượng bị thay đổi
entity_id	bigint	ID đối tượng
action	string	Hành động
before_state	json	Dữ liệu trước khi thay đổi
after_state	json	Dữ liệu sau khi thay đổi
reason	text	Lý do thay đổi
actor_id	bigint	Người thực hiện
created_at	timestamp	Thời điểm ghi nhận
II. Luồng hoạt động 
Tạo gói gốc -> Tạo phien ban -> khai bao quyen loi -> Gui phe duyet -> Phe duyet -> Xuat ban -> Ghi nhat ky 
Trong đó có các mối quan hệ:
Quan hệ	Cardinality	Ý nghĩa
sub_plans → sub_plan_versions	1-N	Một gói có nhiều phiên bản
sub_plan_versions → sub_plan_entitlements	1-N	Một phiên bản có nhiều quyền lợi
sub_plan_versions → sub_plan_approvals	1-N	Một phiên bản có nhiều lịch sử phê duyệt
