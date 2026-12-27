# G0 Feasibility Report — CRM-AI-01

- **Ngày lập:** 27/12/2026 (bù PR G0)
- **Kết luận G0:** **ĐẠT CÓ ĐIỀU KIỆN** (chuyển tiếp sang G1 sau khi chốt 3 điểm schema với TV1/TV2).

## 1. Mức độ sẵn sàng của repo
- Đã có migration `2026_12_22_010000_create_crm_core_tables.php` gồm `crm_leads`, `crm_customers`, `crm_opportunities`, `crm_activities`, `crm_ai_predictions`.
- Đã có `StoreLeadRequest.php` và `ai_contract.json` (xác nhận `third_party_api_allowed: false`, yêu cầu `dataset_manifest`, `split_hashes`, `train_code`, `checkpoint_sha256`, `evaluation_report`, `baseline_and_ablation`).

## 2. Rủi ro chính & hướng giảm thiểu
- **Nguồn dữ liệu `DATA-04`:** chưa chốt file dữ liệu thực đủ `>= 2.000` thực thể độc lập và `>= 100` positive → khóa nguồn dữ liệu hợp pháp ngay đầu Tuần 2 (G1).
- **Leakage nhãn & cửa sổ `horizon`:** chưa chốt quy tắc `won/lost` → bắt buộc kiểm chứng bằng `leakage_audit` ở G1.
- **Môi trường Docker & UTF-8:** `docker-compose.yml` yêu cầu `--profile mysql` để có `db_mysql`; luôn đọc/lưu file với UTF-8 chuẩn khi kiểm tra trên Windows.
- **Hiệu năng vận hành (`SYS-04` / `LOCAL-03`):** kiểm tra RAM/CPU và chạy offline ở G3–G4.
