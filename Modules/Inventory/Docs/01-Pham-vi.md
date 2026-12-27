# Tuần 1 · Phạm vi, tác nhân và tiêu chí kiểm thử

Từ [REQUIREMENTS.md](../REQUIREMENTS.md) §§3–13. Mỗi dòng dưới đây là một ca **dự kiến**, chưa chạy trên nghiệp vụ thật. Nguồn tham khảo chứng minh thao tác tương ứng. Các quy tắc toàn vẹn và ngưỡng thuộc đề ERP.Core.

| Nhóm chức năng | Yêu cầu → luồng → nghiệm thu | Dữ kiện, hành động và kết quả cần kiểm chứng |
|---|---|---|
| Nghiệp vụ chung | WHS-FR-01 → WHS-MF-01 → WHS-AC-01 · WHS-RQ-CORE-01 | Thủ kho đối chiếu đơn mua, vị trí và serial. Nhận 9/10, gửi lại cùng mã chỉ tăng 9. Chặn serial trùng, chuyển duyệt nếu vượt dung sai. |
| Xuất kho | WHS-FR-02 → WHS-MF-02 → WHS-AC-02 · WHS-RQ-CORE-02 | Nhân viên đề nghị, thủ kho giữ rồi xuất. Hai đơn cùng giữ 4 khi còn 5, tổng giữ tối đa 5. Xuất lại cùng mã chỉ trừ một lần. |
| Nghiệp vụ chung | WHS-FR-03 → WHS-MF-03 → WHS-AC-03 · WHS-RQ-CORE-03 | A có 10, gửi 4 sang B. Trước nhận còn 6 tại A, 4 đang đi, B chưa tăng. B nhận 3 thì 1 chờ đối soát. Hủy sau xuất phải có phiếu hoàn chuyển. |
| Kiểm kê | WHS-FR-04 → WHS-MF-04 → WHS-AC-04 · WHS-RQ-CORE-04 | Thủ kho chụp sổ 20, có xuất 3 trước đếm, thực đếm 16. Đối soát còn 17 trước so sánh. Chênh −1 chỉ được ghi qua phiếu có quản lý duyệt và lý do. |
| Nghiệp vụ chung | WHS-FR-05 → WHS-MF-05 → WHS-AC-05 · WHS-RQ-CORE-05 | Từ serial đã xuất truy ngược nhập và chuyển. Hàng trả lỗi, quá hạn hoặc chưa rõ nguồn phải tách khỏi lượng bán được. Quản lý duyệt phân loại. |
| Xuất kho | WHS-FR-06 → WHS-MF-06 → WHS-AC-06 · WHS-AI-01-RQ-01..10 | Nhân viên kế hoạch chọn SKU và kho. Dự báo 4/8/12 tuần có khoảng bất định. Thiếu dữ liệu thì từ chối dự đoán, không tự mua hoặc giữ hàng. |
| Kiểm kê | WHS-FR-07 → WHS-MF-07 → WHS-AC-07 · WHS-AI-02-RQ-01..10 | Quản lý xem cảnh báo có hồ sơ nguồn và độ tin cậy. Điều chỉnh hợp lệ giữa mùa cao điểm cần đối soát. Không kết luận gian lận hoặc tự điều chỉnh. |

## Nguyên tắc đối soát

Khả dụng = thực tế − đang giữ − không được sử dụng. Hàng đang đi chỉ nằm ở một trạng thái. Sổ biến động là nguồn tái lập số dư. Phiếu nháp → chờ xử lý → hoàn tất. Chỉ hủy trước hoàn tất và luôn lưu lý do, phiên bản, người thao tác và liên kết gốc. Kiểm tra thêm gửi trùng, lỗi giữa transaction, hai người cùng thao tác, truy cập sai kho, tắt module và nguồn thay đổi khi job đang chờ.

## Cần chốt tại G0

1. Chủ nghiệp vụ xác nhận quyền kho, người duyệt, tồn âm, dung sai nhận, ngưỡng đếm lại và cách xử lý giao dịch trong khi kiểm kê.
2. Chốt danh mục SKU, đơn vị và quy đổi, khóa duy nhất serial, thời hạn lưu lịch sử, nguồn đơn hàng và thay đổi phiên bản.
3. Xác nhận quyền dữ liệu, nhãn, phần cứng và phương pháp đánh giá trước train. G0 chưa đạt. G1 cần manifest, checksum, split và kiểm tra rò rỉ. Mỗi AI về sau cần 30 ca tích hợp, phân tích ít nhất 20 lỗi, hai đối chứng, hai ablation và checkpoint riêng.

## Đối chiếu theo mục 11 và 13 của đề

- WHS-FR-01 · [Odoo 18: One-step receipt and delivery](https://www.odoo.com/documentation/18.0/applications/inventory_and_mrp/inventory/shipping_receiving/daily_operations/receipts_delivery_one_step.html) — nhận và giao một bước.

- WHS-FR-02 · [Odoo 18: At confirmation reservation](https://www.odoo.com/documentation/18.0/applications/inventory_and_mrp/inventory/shipping_receiving/reservation_methods/at_confirmation.html) — giữ hàng khi xác nhận.

- WHS-FR-03 · [Odoo 18: Process batch transfers](https://www.odoo.com/documentation/18.0/applications/inventory_and_mrp/barcode/operations/process_transfers.html) — xử lý chuyển theo đợt.

- WHS-FR-04 · [Odoo 18: Inventory adjustments](https://www.odoo.com/documentation/18.0/applications/inventory_and_mrp/inventory/warehouses_storage/inventory_management/count_products.html) — kiểm kê và điều chỉnh.

- WHS-FR-05 · [Odoo 18: Product tracking](https://www.odoo.com/documentation/18.0/applications/inventory_and_mrp/inventory/product_management/product_tracking.html) — theo dõi sản phẩm.

- WHS-FR-06 · [D365-DEMAND: Microsoft Dynamics 365 Supply Chain Management — Demand forecasting algorithms](https://learn.microsoft.com/en-us/dynamics365/supply-chain/demand-planning/forecast-algorithm-types) — tham khảo dự báo nhu cầu.

- WHS-FR-07 · [PBI-ANOMALY: Microsoft Power BI Desktop/service — Anomaly detection tutorial](https://learn.microsoft.com/en-us/power-bi/visuals/power-bi-visualization-anomaly-detection) — hiển thị bất thường trên chuỗi.
