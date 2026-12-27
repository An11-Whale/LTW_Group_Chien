# 04. Đề xuất thiết kế cơ sở dữ liệu

## 1. Mục tiêu thiết kế
Xác định các nhóm dữ liệu cần lưu cho MF-03 và MF-04. Đây là mô hình logic đề xuất ở Tuần 1, chưa phải migration hoặc schema được triển khai.

## 2. Nguyên tắc (đã đồng bộ với `CORE_ERD.md` của Leader)
- Tiền tố bảng thống nhất là **`acc_`**; khóa chính ổn định (`bigint`), khóa ngoại thể hiện quan hệ dữ liệu.
- Các trường tiền tệ thống nhất dùng **`decimal(18, 2)`**, làm tròn `half-up`, `tolerance = 0.00`; tuyệt đối không dùng `float`.
- Các bảng chứng từ/phiên chính bắt buộc có **`entity_id`** (FK → `acc_entities`) để kiểm soát phạm vi đơn vị, **`version`** (`unsignedInteger`) cho optimistic locking và **`idempotency_key`** (`unique`) chống xử lý trùng.
- Trạng thái dùng kiểu `string(30)` (không dùng `ENUM` ở tầng DB) để tương thích MySQL, PostgreSQL và SQL Server.
- Có `created_at`, `updated_at`, thông tin người tạo/cập nhật và đồng bộ nhật ký nhạy cảm vào bảng lõi dùng chung **`acc_audit_logs`**.
- Không sao chép dữ liệu nhà cung cấp, tài khoản, hóa đơn, bút toán nếu các dữ liệu này đã thuộc module khác; ưu tiên tham chiếu ID.

## 3. Nhóm dữ liệu MF-03

### 3.1 `acc_payment_requests` – Đề nghị thanh toán
| Trường đề xuất | Ý nghĩa |
|---|---|
| id | Khóa chính (`bigint`) |
| entity_id | Khóa ngoại → `acc_entities.id` (phạm vi đơn vị kế toán) |
| request_no | Mã đề nghị duy nhất theo đơn vị (`unique(entity_id, request_no)`) |
| vendor_id | Nhà cung cấp được tham chiếu từ module quản lý nhà cung cấp |
| request_date | Ngày lập đề nghị |
| currency_code | Mã tiền tệ (mặc định `VND` theo đề xuất G0) |
| total_amount | Tổng số tiền đề nghị (`decimal(18, 2)`) |
| debt_payment_amount | Phần phân bổ để thanh toán công nợ (`decimal(18, 2)`) |
| advance_amount | Phần trả trước cho người bán nếu chi vượt dư nợ (`decimal(18, 2)`) |
| beneficiary_account_ref | Tham chiếu tài khoản thụ hưởng đã được xác minh |
| payment_description | Nội dung thanh toán |
| status | Trạng thái đề nghị (`string(30)`) |
| idempotency_key | Khóa chống gửi trùng (`unique`, `string(80)`) |
| version | Phiên bản kiểm soát đồng thời (`unsignedInteger`, mặc định `1`) |
| created_by | Người lập |
| submitted_at | Thời điểm gửi duyệt |
| approved_by / approved_at | Người duyệt và thời điểm duyệt |
| rejected_reason | Lý do từ chối nếu có |

### 3.2 `acc_payment_request_allocations` – Chi tiết phân bổ thanh toán
| Trường đề xuất | Ý nghĩa |
|---|---|
| id | Khóa chính (`bigint`) |
| payment_request_id | Khóa ngoại → `acc_payment_requests.id` |
| payable_reference_id | Tham chiếu hóa đơn/khoản phải trả (`acc_open_items`) |
| allocated_amount | Số tiền phân bổ vào khoản nợ (`decimal(18, 2)`) |
| currency_code | Tiền tệ |
| created_at | Thời điểm tạo |

### 3.3 `acc_payment_confirmations` – Xác nhận thanh toán
| Trường đề xuất | Ý nghĩa |
|---|---|
| id | Khóa chính (`bigint`) |
| entity_id | Khóa ngoại → `acc_entities.id` |
| payment_request_id | Khóa ngoại → `acc_payment_requests.id` |
| bank_transaction_ref | Mã giao dịch ngân hàng/tham chiếu ngoài |
| paid_amount | Số tiền được xác nhận (`decimal(18, 2)`) |
| currency_code | Tiền tệ |
| paid_at | Thời điểm thanh toán |
| evidence_ref | Tham chiếu chứng từ/bằng chứng |
| idempotency_key | Khóa chống phân bổ trùng cùng một bằng chứng chi (`unique`, `string(80)`) |
| verification_status | Trạng thái xác minh (`string(30)`) |
| verified_by / verified_at | Người và thời điểm xác minh |

### 3.4 `acc_payment_approval_histories` – Lịch sử duyệt
| Trường đề xuất | Ý nghĩa |
|---|---|
| id | Khóa chính (`bigint`) |
| payment_request_id | Khóa ngoại → `acc_payment_requests.id` |
| action | Submitted / Approved / Rejected / Cancelled (`string(30)`) |
| actor_id | Người thực hiện |
| action_at | Thời điểm |
| note | Ghi chú/lý do |

*(Ghi chú: Mọi hành động duyệt/từ chối/xác nhận chi đồng thời được ghi vào bảng nhật ký kiểm toán dùng chung `acc_audit_logs` qua `AuditLogService`.)*

## 4. Nhóm dữ liệu MF-04

### 4.1 `acc_bank_statement_imports` – Lần nhập sao kê
| Trường đề xuất | Ý nghĩa |
|---|---|
| id | Khóa chính (`bigint`) |
| entity_id | Khóa ngoại → `acc_entities.id` |
| bank_account_ref | Tham chiếu tài khoản ngân hàng |
| source_file_name | Tên file nguồn |
| file_checksum | Dấu kiểm tra file (SHA256) phát hiện tải lại |
| idempotency_key | Khóa chống import trùng (`unique`, `string(80)`) |
| period_from / period_to | Khoảng thời gian sao kê |
| imported_by / imported_at | Người và thời điểm nhập |
| status | Trạng thái lần nhập (`string(30)`) |

### 4.2 `acc_bank_transactions` – Dòng giao dịch ngân hàng
| Trường đề xuất | Ý nghĩa |
|---|---|
| id | Khóa chính (`bigint`) |
| entity_id | Khóa ngoại → `acc_entities.id` |
| statement_import_id | Khóa ngoại → `acc_bank_statement_imports.id` |
| external_transaction_id | Mã giao dịch từ ngân hàng nếu có |
| transaction_date | Ngày giao dịch |
| value_date | Ngày giá trị nếu ngân hàng cung cấp |
| direction | `IN` hoặc `OUT` (`string(10)`) |
| amount | Số tiền giao dịch (`decimal(18, 2)`) |
| currency_code | Tiền tệ |
| description | Nội dung giao dịch |
| reference_code | Mã tham chiếu |
| counterparty_name | Tên đối tác nếu có |
| duplicate_fingerprint | Dấu nhận diện trùng được chuẩn hóa |
| reconciliation_status | `unmatched` / `partially_matched` / `matched` / `exception` (`string(30)`) |

### 4.3 `acc_reconciliation_sessions` – Phiên đối soát
| Trường đề xuất | Ý nghĩa |
|---|---|
| id | Khóa chính (`bigint`) |
| entity_id | Khóa ngoại → `acc_entities.id` |
| period_id | Khóa ngoại → `acc_periods.id` (tùy chọn gắn kỳ kế toán) |
| bank_account_ref | Tài khoản ngân hàng |
| period_from / period_to | Khoảng thời gian |
| status | `draft` / `in_progress` / `completed` (`string(30)`) |
| version | Phiên bản kiểm soát đồng thời (`unsignedInteger`, mặc định `1`) |
| created_by | Người tạo |
| started_at / completed_at | Thời điểm bắt đầu/kết thúc |

### 4.4 `acc_reconciliation_matches` – Nhóm/phiên ghép
| Trường đề xuất | Ý nghĩa |
|---|---|
| id | Khóa chính (`bigint`) |
| reconciliation_session_id | Khóa ngoại → `acc_reconciliation_sessions.id` |
| bank_transaction_id | Khóa ngoại → `acc_bank_transactions.id` |
| ai_prediction_id | Khóa ngoại → `acc_ai_predictions.id` (nullable, nếu ghép từ gợi ý `ACC-AI-01`) |
| match_status | `proposed` / `confirmed` / `reversed` (`string(30)`) |
| version | Phiên bản kiểm soát đồng thời (`unsignedInteger`, mặc định `1`) |
| confirmed_by / confirmed_at | Người và thời điểm xác nhận |
| note | Ghi chú |

### 4.5 `acc_reconciliation_match_items` – Chi tiết các khoản được ghép
| Trường đề xuất | Ý nghĩa |
|---|---|
| id | Khóa chính (`bigint`) |
| reconciliation_match_id | Khóa ngoại → `acc_reconciliation_matches.id` |
| ledger_entry_line_ref | Tham chiếu dòng bút toán sổ cái (`acc_journal_lines.id`) |
| matched_amount | Số tiền ghép (`decimal(18, 2)`) |
| fee_amount | Phí ngân hàng tách riêng nếu có (`decimal(18, 2)`) |
| currency_code | Tiền tệ |

### 4.6 Nhật ký kiểm toán đối soát (dùng chung bảng lõi `acc_audit_logs`)
Thay vì tạo bảng audit riêng rời rạc, các thao tác nhạy cảm của phiên đối soát (`MF-04`) ghi thống nhất vào bảng lõi **`acc_audit_logs`** (có `entity_id`, `auditable_type`, `auditable_id`, `action`, `before_state`, `after_state`, `reason`, `actor_id`, `created_at`) theo `CORE_ERD.md`.

## 5. Khóa, ràng buộc và chỉ mục đề xuất
- `acc_payment_requests`: unique `(entity_id, request_no)` và unique `idempotency_key`.
- `acc_payment_request_allocations.payment_request_id`: foreign key đến `acc_payment_requests.id`.
- `acc_payment_confirmations.payment_request_id`: foreign key đến `acc_payment_requests.id`; unique `idempotency_key` chặn phân bổ 2 lần cùng bằng chứng chi.
- `acc_bank_transactions.statement_import_id`: foreign key đến `acc_bank_statement_imports.id`.
- `acc_bank_transactions`: unique theo `(entity_id, bank_account_ref, external_transaction_id)` khi mã ngoài có giá trị; nếu không có mã ngoài, dùng `duplicate_fingerprint` theo chính sách đã thống nhất.
- `acc_reconciliation_matches.bank_transaction_id`: index; không đặt unique nếu nghiệp vụ cho phép một giao dịch ngân hàng được ghép nhiều phần.
- `acc_reconciliation_match_items.ledger_entry_line_ref`: index; kiểm soát tổng phân bổ bằng `DB::transaction()` và locking, không chỉ dựa vào kiểm tra ở giao diện.
- Index theo `entity_id`, nhà cung cấp, trạng thái, ngày giao dịch, tài khoản ngân hàng và phiên đối soát.

## 6. Những điểm cần chốt trước khi tạo schema thật
1. Tên và cấu trúc bảng công nợ/hóa đơn/bút toán hiện có trong các module liên quan.
2. ID tham chiếu dùng chung giữa các module.
3. Một đề nghị có thể được xác nhận thanh toán nhiều đợt hay không.
4. Chính sách nhận diện giao dịch trùng khi ngân hàng không cung cấp mã giao dịch ổn định.
5. Quy tắc phí ngân hàng và chênh lệch tỷ giá.
6. Quy tắc ghép nhiều giao dịch và hủy ghép.
7. Quy ước audit log chung của dự án.

