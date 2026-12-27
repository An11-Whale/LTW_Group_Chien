# ACC-AI-01 — Bank Reconciliation Ranking

**Accounting | Thành viên 4 | Tuần 1 | G0 PENDING, G1 NOT_COMPLETED**

Chuẩn bị dữ liệu và khảo sát tính khả thi cho ACC-FR-06 → ACC-MF-06 → ACC-AC-06. Chưa huấn luyện, chưa chạy baseline chính thức, chưa tích hợp ACC-MF-04.

## Hồ sơ

- [Báo cáo tuần 1](reports/TV4_week1_report.md)
- [Schema và nguồn dữ liệu](data_schema_and_sources.md)
- [Kế hoạch thực nghiệm](experiment_protocol.md)
- [Hướng dẫn gán nhãn](labeling_guidelines.md)
- [Manifest 0.2](../data/manifest_bank_reconciliation.json)

## Môi trường và dữ liệu

Môi trường khảo sát: Windows, Python 3.13.5, pandas 3.1.2, NumPy 2.5.5, Matplotlib 3.11.2. Tạo môi trường ảo ngoài repository và cài các thư viện tương ứng. Hai nguồn dữ liệu BenchRec Cash v1.0 và MoteML được lưu riêng ngoài repository; xem tài liệu schema để biết nguồn, cấu trúc và giới hạn quyền sử dụng. Không đưa dữ liệu thô, trung gian, nhãn hoặc split IDs lên GitHub. Chỉ tái lập khi có quyền sử dụng phù hợp.

## Chạy từ thư mục gốc repository (PowerShell)

```powershell
$s = "Modules/Accounting/AI/bank_reconciliation/scripts"
$d = Read-Host "Nhap duong dan thu muc datasets"
$m = "Modules/Accounting/AI/data/manifest_bank_reconciliation.json"
python -B "$s/build_dataset_manifest.py" --data-root $d --output $m --verify-only
```

Lệnh trên kiểm tra bằng chứng hiện có, không tạo lại manifest. Khi chạy lại các bước xử lý, dùng bản sao dữ liệu riêng để tránh ghi đè snapshot đã xác minh. Các lệnh dưới đây là quy trình khảo sát, không phải pipeline huấn luyện chính thức.

```powershell
# $d phải trỏ tới bản sao dữ liệu có cấu trúc tương ứng
python -B "$s/inspect_datasets.py" inspect_benchrec --data-root $d
python -B "$s/inspect_datasets.py" analyze_benchrec --data-root $d
python -B "$s/inspect_datasets.py" inspect_moteml --data-root $d
python -B "$s/inspect_datasets.py" inspect_allocation_structure --data-root $d
python -B "$s/validate_labels.py" validate_benchrec_labels --data-root $d
python -B "$s/validate_labels.py" validate_moteml_labels --data-root $d
python -B "$s/clean_datasets.py" clean_benchrec --data-root $d
python -B "$s/clean_datasets.py" clean_moteml --data-root $d
python -B "$s/transform_datasets.py" transform_benchrec --data-root $d
python -B "$s/transform_datasets.py" transform_moteml --data-root $d
python -B "$s/prepare_contexts.py" assess_data_feasibility --data-root $d
python -B "$s/analyze_references.py" classify_ground_truth --data-root $d
python -B "$s/analyze_references.py" decode_benchrec_allocations --data-root $d
python -B "$s/validate_business_rules.py" validate_benchrec_business_rules --data-root $d
python -B "$s/validate_business_rules.py" diagnose_benchrec_amounts --data-root $d
python -B "$s/validate_business_rules.py" validate_benchrec_business_rules_v2 --data-root $d
python -B "$s/prepare_contexts.py" prepare_benchrec_contexts --sample-size 1000 --seed 42 --data-root $d
python -B "$s/generate_candidates.py" generate_benchrec_candidates --window-days 30 --max-single 20 --group-pool-size 20 --max-group 10 --data-root $d
python -B "$s/audit_candidates.py" audit_candidate_coverage --hard-amount-ratio 0.01 --hard-date-days 3 --data-root $d
python -B "$s/audit_candidates.py" diagnose_group_candidate_misses --data-root $d
python -B "$s/generate_candidates.py" generate_benchrec_candidates_v2 --window-days 30 --max-single 20 --group-pool-size 20 --max-group 10 --data-root $d
python -B "$s/audit_candidates.py" audit_candidate_coverage_v2 --hard-amount-ratio 0.01 --hard-date-days 3 --data-root $d
python -B "$s/audit_hard_cases.py"  --data-root $d
python -B "$s/prepare_group_split.py" prepare_group_split --data-root $d
python -B "$s/prepare_group_split.py" audit_benchrec_split_groups --data-root $d
python -B "$s/prepare_group_split.py" prepare_benchrec_group_split --seed 42 --data-root $d
python -B "$s/audit_dataset_requirements.py"  --data-root $d
```

## Tái lập 8 biểu đồ

```powershell
$f = Join-Path ([System.IO.Path]::GetTempPath()) ("bank_reconciliation_figures_" + (Get-Date -Format "yyyyMMdd_HHmmss"))
python -B "$s/plot_dataset_analysis.py" eda_bank_reconciliation --data-root $d --output-dir $f
python -B "$s/plot_dataset_analysis.py" plot_reference_distribution --data-root $d --output-dir $f
python -B "$s/plot_dataset_analysis.py" plot_week1_summary --data-root $d --manifest $m --output-dir $f
```

Biểu đồ tổng hợp sử dụng snapshot đã xác minh trong manifest. Chỉ sử dụng manifest tương ứng với dữ liệu đầu vào.

## Kết quả và giới hạn

BenchRec: 1.000 context khảo sát, 30.000 candidate V2, coverage 94,9% trên mẫu chọn theo tham chiếu. MoteML: 2.485 context đủ tham chiếu. 30 phép kiểm tra overlap không phát hiện giao nhau trong phạm vi đã kiểm tra. 81 checksum hợp lệ. Verified labels: 0; chưa có test độc lập chính thức. Quyền sử dụng, số dư mở, cutoff, hard negatives, no-match và khả năng sinh nhóm nhiều ledger cần xác minh. Không dùng kết quả khảo sát làm kết quả mô hình.
