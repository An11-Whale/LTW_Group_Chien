# HỒ SƠ SCHEMA VÀ KHẢO SÁT NGUỒN DỮ LIỆU – ACC-AI-02

- **Mã chức năng:** `ACC-AI-02` (Dự báo dòng tiền theo đơn vị và kịch bản)
- **Người phụ trách:** Thành viên 5
- **Giai đoạn:** Tuần 1 (Khảo sát nguồn hợp pháp & khóa Schema đầu vào/đầu ra; hoàn thiện bộ dữ liệu sàn ở Tuần 2 – Cổng G1)

---

## 1. Khảo sát nguồn dữ liệu hợp pháp và phương án mapping sang ERP.Core

Theo `DATA-01` và `DATA-04` trong `AI_REQUIREMENTS_STANDARD.md`, dữ liệu huấn luyện phải có nguồn hợp pháp, không chứa PII nhạy cảm của doanh nghiệp thật chưa được cấp phép, và **không được dùng tập test toàn dữ liệu tự sinh theo đúng quy tắc mô hình đang học**.

### 1.1. Các nguồn dữ liệu công khai đang khảo sát (chốt nguồn chính thức tại G0/G1)

| STT | Nhóm nguồn công khai (giấy phép mở) | Quy mô tiềm năng | Cách ánh xạ sang thực thể ERP.Core (`ACC-AI-02`) | Lưu ý kiểm tra trước khi chốt G1 |
|---|---|---|---|---|
| 1 | **Dữ liệu thanh toán hóa đơn B2B công khai** (ví dụ: bộ dữ liệu `Accounts Receivable / Late Payment` trên Kaggle/UCI với ngày lập hóa đơn, hạn thanh toán, ngày thực trả, số tiền, mã khách hàng/đơn vị) | Hàng chục nghìn hóa đơn qua nhiều năm | Gom theo `(entity_id, week)` để tạo chuỗi `inflow` thực tế + `AR` mở theo hạn thanh toán tại mỗi `cutoff_date`. | Kiểm tra giấy phép sử dụng, độ dài tối thiểu ≥ 104 tuần và số lượng đơn vị/nhóm ≥ 20 chuỗi. |
| 2 | **Dữ liệu chi ngân sách / chi tiêu công khai theo đơn vị** (ví dụ: dữ liệu thu/chi ngân sách thành phố/bang mở theo tuần/ngày từ cổng dữ liệu mở chính phủ – Open Data portals, giấy phép CC0/Public Domain) | > 20 phòng ban/đơn vị, độ dài 3–5 năm (156–260 tuần) | Mỗi phòng ban/quỹ ánh xạ thành 1 `entity_id`; giao dịch thu → `inflow`, giao dịch chi → `outflow`, tính số dư tích lũy theo tuần. | Kiểm tra giá trị thiếu (`missing ≠ 0`), loại bỏ chuỗi có quá nhiều tuần trống hoặc thay đổi định nghĩa quỹ. |
| 3 | **Dữ liệu bổ sung stress-test ca khó (chỉ dùng cho stress-test & fixture)** | Kịch bản kiểm thử riêng | Dùng để kiểm thử bổ sung các ca khó (trả một phần, khoản lớn không lặp, đổi kỳ kế toán) — **không dùng thay thế tập test thực tế**. | Phải tách riêng báo cáo stress-test và báo cáo tập holdout thật. |

> **Quyết định G0:** Cuối Tuần 1 / đầu Tuần 2, Thành viên 5 chọn nguồn công khai đáp ứng đầy đủ **≥ 20 chuỗi × 104 mốc tuần**, ghi rõ URL tải, giấy phép, ngày tải, số dòng gốc/sau làm sạch và mã băm SHA256 vào `Modules/Accounting/AI/data/manifest_cash_forecast.json` (Cổng G1). Nếu nguồn công khai chưa đạt ngưỡng, báo cáo ngay tại G0 để xin hướng dẫn chốt lại.

---

## 2. Schema dữ liệu đầu vào (Input Snapshot tại `cutoff_date`)

Dữ liệu gửi từ Laravel (`ACC-MF-05`) sang dịch vụ suy luận nội bộ `ACC-AI-02` thông qua hàng đợi nền:

```json
{
  "request_id": "cf_req_20261223_0001",
  "idempotency_key": "acc-ai02-ent01-2026W52-v1",
  "entity_id": 1,
  "currency": "VND",
  "cutoff_date": "2026-12-27",
  "period_snapshot_version": 3,
  "opening_cash_balance": "1250000000.00",
  "horizons_weeks": [4, 8, 12],
  "weekly_history": [
    {
      "week_start": "2026-12-14",
      "inflow_actual": "320500000.00",
      "outflow_actual": "280000000.00",
      "is_holiday_week": false,
      "is_period_change": false
    }
  ],
  "open_invoices_as_of_cutoff": [
    {
      "invoice_ref": "INV-2026-0891",
      "direction": "receivable",
      "due_date": "2027-01-10",
      "open_amount": "150000000.00",
      "is_partial_paid": true,
      "created_at": "2026-12-10T09:15:00+07:00"
    }
  ]
}
```

**Kiểm tra đầu vào bắt buộc (Validator phía server & model):**
- Mọi hóa đơn trong `open_invoices_as_of_cutoff` phải có `created_at <= cutoff_date` (chặn rò rỉ dữ liệu tương lai).
- Tiền tệ truyền dạng chuỗi số thập phân (`string`), không dùng `float`.
- Nếu `weekly_history` có ít hơn ngưỡng tối thiểu (ví dụ `< 12` tuần) → dịch vụ trả về trạng thái `abstained` kèm lý do `insufficient_history`.

---

## 3. Schema dữ liệu đầu ra (Output Payload lưu vào `acc_ai_predictions`)

```json
{
  "status": "proposed",
  "task_code": "ACC-AI-02",
  "model_version": "cash-forecast-lgbm-q-v1.0.0",
  "checkpoint_sha256": "<sha256_sau_khi_train_G2>",
  "schema_version": "1.0",
  "cutoff_date": "2026-12-27",
  "entity_id": 1,
  "currency": "VND",
  "abstain_reason": null,
  "forecasts": [
    {
      "horizon_weeks": 4,
      "inflow":  { "p10": "980000000.00",  "p50": "1150000000.00", "p90": "1320000000.00" },
      "outflow": { "p10": "890000000.00",  "p50": "1020000000.00", "p90": "1180000000.00" },
      "ending_balance": { "p10": "1120000000.00", "p50": "1380000000.00", "p90": "1610000000.00" },
      "planned_net_from_due_dates": "110000000.00"
    }
  ],
  "warnings": [
    "Tuần 2027-W05 có kỳ nghỉ lễ dài; độ rộng khoảng tin cậy tăng."
  ],
  "evidence_summary": {
    "history_weeks_used": 104,
    "open_ar_count": 18,
    "open_ap_count": 11,
    "data_completeness_ratio": 0.98
  }
}
```

---

## 4. Mẫu bảng kê dữ liệu (`manifest_cash_forecast.json` – hoàn thiện ở Tuần 2 / G1)

Khi hoàn tất thu thập và làm sạch dữ liệu ở Tuần 2, Thành viên 5 điền đầy đủ và lưu tại `Modules/Accounting/AI/data/manifest_cash_forecast.json`:

- `dataset_name`, `source_url`, `license`, `collected_at`
- `time_range_start`, `time_range_end`, `num_series`, `min_weeks_per_series`
- `raw_row_count`, `clean_row_count`, `dropped_row_count`, `drop_reasons`
- `rolling_folds` (ngày `train_end`, `val_start`, `val_end` cho Fold 1, 2, 3) và `final_test_range`
- `files_sha256` (mã băm SHA256 của từng tệp CSV/Parquet đã chia, lưu tệp dữ liệu lớn ngoài Git nếu vượt giới hạn)
