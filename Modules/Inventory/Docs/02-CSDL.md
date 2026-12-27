# Tuần 1 · Thiết kế dữ liệu Inventory

Thiết kế logic 24 bảng theo mục 3 của kế hoạch. Tiền tố inv_ tránh trùng tên. Chưa tạo bảng thật. Nếu ERP.Core đã quản lý SKU chung thì dùng tham chiếu nguồn và chỉ lưu thuộc tính kho. Phải chốt chủ dữ liệu trước khi tạo migration.

## Quy ước

Mỗi bảng có id BIGINT khóa chính, org_id BIGINT phạm vi tổ chức, version INT để kiểm soát đồng thời, created_at và updated_at theo UTC. Các cột *_id nội bộ là BIGINT tham chiếu id cùng tổ chức. Mỗi cặp (org_id, id) duy nhất để hỗ trợ FK ghép. Mỗi khóa U dưới đây bao gồm org_id. Số lượng DECIMAL(20,6) theo đơn vị cơ sở. Lưu thêm lượng gốc, đơn vị và hệ số quy đổi chốt tại thời điểm lập dòng. Mã dùng VARCHAR(64), trạng thái VARCHAR(24) được service kiểm soát, thời điểm lưu UTC và hiển thị theo Asia/Ho_Chi_Minh. Dấu ? chỉ trường tùy tình huống.

Mỗi đầu phiếu có code, status, source_module, source_ref, source_version, request_key, payload_hash, actor_id, reason? và original_ref?. U(code), U(request_key) theo từng loại phiếu. Dòng chứng từ có line_no và U(phiếu, line_no). Audit lưu trạng thái cũ/mới, người, thời điểm, lý do và correlation_id. Đầu phiếu và chi tiết là quan hệ 1–n. Không xóa dây chuyền lịch sử.

## Danh mục và sổ · WHS-MF-01..05

| # | Bảng | Trường đặc thù và khóa |
|---|---|---|
| 1 | inv_categories | code, name, parent_id? → categories, U(code) |
| 2 | inv_products | category_id → categories, sku, name, base_uom, tracking_mode, source_ref, U(sku) |
| 3 | inv_warehouses | code, name, timezone, active, U(code) |
| 4 | inv_warehouse_locations | warehouse_id → warehouses, code, usage, U(warehouse_id, code) |
| 5 | inv_inventories | product_id, location_id, batch_id?, serial_id?, tracking_key bắt buộc, on_hand, reserved, blocked, U(product_id, location_id, tracking_key) |
| 6 | inv_stock_movements | inventory_id → inventories, event_key, leg_no, source_type, source_ref, source_line, source_version, posted_at, effective_at, delta_on_hand, delta_reserved, delta_blocked, delta_transit, actor_id, reason, reversal_of_id?, U(event_key, leg_no) |
| 7 | inv_stock_receipts | Đầu phiếu, warehouse_id, purchase_ref, received_at? |
| 8 | inv_stock_receipt_details | receipt_id → stock_receipts, inventory_id, expected_qty, received_qty, accepted_qty, rejected_qty |
| 9 | inv_stock_transfers | Đầu phiếu, from_warehouse_id, to_warehouse_id, sent_at?, received_at? |
| 10 | inv_stock_transfer_details | transfer_id → stock_transfers, from_inventory_id, to_inventory_id, sent_qty, received_qty, disputed_qty |
| 11 | inv_product_batches | product_id → products, lot_code, expires_on?, U(product_id, lot_code) |
| 12 | inv_product_serials | product_id, batch_id?, serial_code, status, U(phạm vi đã duyệt, serial_code) |
| 13 | inv_stock_returns | Một dòng trả theo chứng từ gốc, code, line_no, original_issue_line_id?, inventory_id, qty, reason, inspection, decision, approved_by?, request_key, status, U(code, line_no), U(request_key, line_no) thay khóa đầu phiếu |

tracking_key là mã chuẩn hóa từ lô và serial, có giá trị riêng cho hàng không theo dõi. Kiểm tra cùng sản phẩm, vị trí thuộc kho và serial thuộc lô liên quan. Không phụ thuộc cách từng DB xử lý NULL trong unique. Tồn khả dụng tính khi đọc. Chuyển 4 ghi −4 thực tế và +4 đang đi. Nhận 3 ghi +3 thực tế và −3 đang đi, 1 còn lại chờ đối soát. Không cộng phần chênh lệch lần hai. Lập chỉ mục (org_id, inventory_id, posted_at, id) và (org_id, source_type, source_ref) để tái lập sổ và truy vết.

## Đặt giữ, xuất và dự báo · WHS-MF-02/06

| # | Bảng | Trường đặc thù và khóa |
|---|---|---|
| 14 | inv_reservations | Đầu phiếu, warehouse_id, order_ref, expires_at? |
| 15 | inv_reservation_details | reservation_id → reservations, inventory_id, requested_qty, held_qty, released_qty, issued_qty |
| 16 | inv_stock_issues | Đầu phiếu, warehouse_id, order_ref, issued_at? |
| 17 | inv_stock_issue_details | issue_id → stock_issues, reservation_detail_id → reservation_details, inventory_id, issued_qty |
| 18 | inv_demand_forecasts | Yêu cầu AI, warehouse_id, as_of, horizon_set, U(request_key) |
| 19 | inv_forecast_results | forecast_id → demand_forecasts, product_id, horizon_weeks, target_week, p10?, p50?, p90?, censored, U(forecast_id, product_id, horizon_weeks, target_week) |

Giữ còn lại = held_qty lũy kế − released_qty − issued_qty. Không đồng thời tính lượng xuất là giải phóng do hủy. Một dòng giữ có thể xuất nhiều lần. Khóa dòng giữ và số dư liên quan theo thứ tự ổn định, kiểm tra phiên bản, chống trùng, cập nhật cùng sổ. Dự báo phải thỏa p10 ≤ p50 ≤ p90 khi có kết quả. Không đủ căn cứ thì lưu abstained và lý do.

## Kiểm kê và bất thường · WHS-MF-04/07

| # | Bảng | Trường đặc thù và khóa |
|---|---|---|
| 20 | inv_stock_counts | Đầu phiếu, warehouse_id, scope_ref, snapshot_at, last_movement_id?, cutoff_rule |
| 21 | inv_stock_count_details | count_id → stock_counts, inventory_id, attempt, snapshot_qty, movement_delta, counted_qty?, counted_at?, counter_id, U(count_id, inventory_id, attempt) |
| 22 | inv_stock_adjustments | Đầu phiếu, count_detail_id → stock_count_details, approved_delta, approver_id?, approved_at?, movement_id?, U(count_detail_id) cho phiếu hiệu lực |
| 23 | inv_anomaly_detections | Yêu cầu AI, warehouse_id, window_start, window_end, threshold_version, U(request_key) |
| 24 | inv_anomaly_alerts | detection_id → anomaly_detections, product_id, event_ref, score, indicator, evidence_ref, start_at, end_at, review_status, U(detection_id, event_ref, product_id) |

Khi duyệt khóa cả dòng theo kho và đợt, kiểm tra lần đếm cuối, không tạo điều chỉnh cho hai lần đếm cùng một dòng. Số dư chỉ đổi qua sổ. Chốt chiến lược unique cho điều chỉnh đã từ chối trước migration, ưu tiên một hồ sơ cập nhật có version và lịch sử.

Yêu cầu AI dùng chung request_key, actor_id, input_snapshot, source_version, schema_version, cutoff, model_version, artifact_checksum, job_ref, status, error_code?. Mỗi kết quả lưu uncertainty, decision?, decided_by?, decided_at?, reason?. Worker cần kiểm tra lại quyền và nguồn, hết hiệu lực khi thay đổi. Không đưa nhãn xác minh vào đầu vào suy luận.

## Quan hệ chính

~~~mermaid
erDiagram
  inv_categories ||--o{ inv_products : contains
  inv_warehouses ||--o{ inv_warehouse_locations : contains
  inv_warehouse_locations ||--o{ inv_inventories : stores
  inv_products ||--o{ inv_inventories : stocked
  inv_products ||--o{ inv_product_batches : tracked
  inv_products ||--o{ inv_product_serials : identified
  inv_product_batches o|--o{ inv_inventories : lot
  inv_product_serials o|--o{ inv_inventories : serial
  inv_inventories ||--o{ inv_stock_movements : ledger
~~~

~~~mermaid
erDiagram
  inv_stock_receipts ||--|{ inv_stock_receipt_details : lines
  inv_stock_transfers ||--|{ inv_stock_transfer_details : lines
  inv_reservations ||--|{ inv_reservation_details : lines
  inv_reservation_details ||--o{ inv_stock_issue_details : fulfilled
  inv_stock_issues ||--|{ inv_stock_issue_details : lines
  inv_stock_issue_details o|--o{ inv_stock_returns : returned
  inv_stock_counts ||--|{ inv_stock_count_details : attempts
  inv_stock_count_details ||--o| inv_stock_adjustments : approved
  inv_demand_forecasts ||--o{ inv_forecast_results : predicts
  inv_anomaly_detections ||--o{ inv_anomaly_alerts : flags
~~~

## Hợp đồng dự kiến khi triển khai

Tên dưới đây chỉ để review. Chưa đăng ký route. Tiền tố /modules/inventory, mọi yêu cầu qua auth, access Inventory, kiểm tra bản ghi và module đang bật. POST dùng CSRF web, request_key, source_ref và expected_version. Tổ chức lấy từ phiên xác thực. Mã lỗi dự kiến 403/404 khi trái quyền, 409 khi xung đột, 422 khi dữ liệu không hợp lệ.

| Luồng | Màn hình và thao tác dự kiến | Phản hồi |
|---|---|---|
| 01 | Phiếu nhập · POST receipts/{id}/confirm | Số nhận hợp lệ, mã giao dịch |
| 02 | Giữ và xuất · POST reservations, POST issues/{id}/confirm | Đã giữ, đã xuất, còn lại |
| 03 | Chuyển · POST transfers/{id}/dispatch và /receive | Đang đi, đã nhận, cần đối soát |
| 04 | Kiểm kê · POST counts/{id}/lines và POST adjustments/{id}/approve | Bản đếm, phiếu duyệt |
| 05 | Truy vết · GET trace, POST returns | Lịch sử, trạng thái cách ly |
| 06–07 | Dự báo và cảnh báo · POST forecasts, POST detections | 202 và mã job, truy vấn trạng thái có ACL |
