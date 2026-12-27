# Inventory · Khai báo thay đổi WHS-T01

**Ca 2 • 012012103107-ca2 • G0 đang chờ duyệt.** Ghi người review và liên kết PR trên GitHub khi có thực tế.

## Phạm vi và bằng chứng

- Tuần 1 gồm hướng dẫn chạy mẫu, phân tích, nguồn và câu hỏi cần xác nhận. Xem [ma trận yêu cầu](Docs/01-Pham-vi.md), [môi trường](REPOSITORY_SETUP.md), [xuất kho](Docs/01-Xuat-kho.md) và [kiểm kê](Docs/01-Kiem-ke.md).
- Bộ thiết kế gồm từ điển 24 bảng, giao diện thử độc lập và hai quy trình chuẩn hóa CSV cục bộ. Không thay đổi runtime Laravel, không triển khai ghi sổ, không huấn luyện.
- Căn cứ chính là [yêu cầu phân hệ v2](REQUIREMENTS.md) §§3–13, [hướng dẫn custom](../../CUSTOMIZATION_GUIDE.md) §§1–4, 7, 11 và [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md). Mã và URL của từng hành vi ở ma trận. Chính sách chưa duyệt giữ trạng thái chờ tại G0.

## Ranh giới kỹ thuật

| Nội dung | Quyết định thiết kế |
|---|---|
| Mẫu hiện hữu | GET /modules/inventory (modules.inventory.index) chuyển sang /modules/inventory/examples. Không thêm route hoặc API. Ví dụ dùng JSON đã kiểm tra, bản nháp, revision và queue examples. Xem Routes/web.php và Examples/README.md. |
| Quyền | Scanner cấp web và module.active:Inventory, route yêu cầu auth và access Inventory. Bản nháp giới hạn người sở hữu. Nghiệp vụ thật sẽ kiểm tra tổ chức, kho, bản ghi và hành động ở server, kể cả tải file và job. Chưa chốt ma trận quyền chi tiết. |
| Dữ liệu | Inventory sở hữu số lượng, giữ hàng và lô. Đề xuất inv_* tách training_*. Mã hàng gốc, đơn vị, phạm vi serial và liên kết danh mục chung phải đối chiếu trước migration. Không đổi bảng lõi. |
| Tích hợp | Purchase cung cấp đơn mua. Sales/POS/Ecommerce cung cấp đơn bán và trả. Manufacturing cung cấp lệnh sản xuất. Gói tin dự kiến có tổ chức, loại và ID nguồn, phiên bản, event_id, số lượng và đơn vị. Khi lỗi giữ pending để đối soát. |
| Dịch vụ dự kiến | Một dịch vụ biến động duy nhất kiểm tra quyền, phiên bản và khóa số dư, ghi chứng từ, sổ và audit cùng transaction. Retry cùng khóa và payload trả lại kết quả cũ, payload khác báo xung đột. Job chỉ sau commit. |
| AI | WHS-AI-01/02 mới khảo sát nguồn. Dự kiến train và suy luận nội bộ, không API bên ngoài. Lưu snapshot, phiên bản, checksum checkpoint, quyền, trạng thái, thời hạn, quyết định có lý do. Timeout, retry và phần cứng chờ đo. Không tự sửa kho. |
| Vận hành | Không thêm config, secret, worker, provider, migration hoặc seeder. Script chỉ dùng Python chuẩn và dữ liệu giả. HTML mở riêng. Kiểm tra theo REPOSITORY_SETUP.md. Khôi phục bằng PR revert thay đổi của nhóm, không reset cơ sở dữ liệu. |
| Phiên bản sau | Schema Builder trong Database/Migrations, provider của module gọi loadMigrationsFrom. Mở rộng trước, sao lưu và thử phục hồi trước backfill. Kiểm tra MySQL, PostgreSQL, SQL Server độc lập. Chưa tuyên bố tương thích. |

## Điều kiện review

- [ ] Nhóm xác nhận đã đọc tài liệu, kiến trúc, yêu cầu chung, mẫu và phần được giao.
- [ ] Leader kiểm tra quyền GitHub, phạm vi diff, mô tả PR, nguồn và bằng chứng chạy trên máy nhóm.
- [ ] Chốt dữ liệu, quyền, ngưỡng và quy tắc G0 trước lập trình nghiệp vụ tương ứng. Chưa có chữ ký hay kết quả nghiệm thu.
