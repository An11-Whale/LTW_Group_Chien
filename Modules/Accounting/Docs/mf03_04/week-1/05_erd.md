# 05. Sơ đồ quan hệ dữ liệu (ERD) đề xuất (đã đồng bộ `CORE_ERD.md`)


```mermaid
erDiagram
    ACC_ENTITIES ||--o{ ACC_PAYMENT_REQUESTS : owns
    ACC_ENTITIES ||--o{ ACC_BANK_STATEMENT_IMPORTS : owns
    ACC_ENTITIES ||--o{ ACC_RECONCILIATION_SESSIONS : owns
    ACC_ENTITIES ||--o{ ACC_AUDIT_LOGS : tracks

    ACC_PAYMENT_REQUESTS ||--o{ ACC_PAYMENT_REQUEST_ALLOCATIONS : contains
    ACC_PAYMENT_REQUESTS ||--o{ ACC_PAYMENT_CONFIRMATIONS : has
    ACC_PAYMENT_REQUESTS ||--o{ ACC_PAYMENT_APPROVAL_HISTORIES : records

    ACC_BANK_STATEMENT_IMPORTS ||--o{ ACC_BANK_TRANSACTIONS : imports
    ACC_RECONCILIATION_SESSIONS ||--o{ ACC_RECONCILIATION_MATCHES : groups
    ACC_BANK_TRANSACTIONS ||--o{ ACC_RECONCILIATION_MATCHES : reconciled_by
    ACC_RECONCILIATION_MATCHES ||--o{ ACC_RECONCILIATION_MATCH_ITEMS : contains

    ACC_ENTITIES {
        bigint id PK
        string code UK
        string base_currency
    }
    ACC_PAYMENT_REQUESTS {
        bigint id PK
        bigint entity_id FK
        string request_no UK
        bigint vendor_id FK
        decimal total_amount "decimal(18,2)"
        decimal debt_payment_amount "decimal(18,2)"
        decimal advance_amount "decimal(18,2)"
        string currency_code
        string status
        string idempotency_key UK
        uint version
    }
    ACC_PAYMENT_REQUEST_ALLOCATIONS {
        bigint id PK
        bigint payment_request_id FK
        string payable_reference_id
        decimal allocated_amount "decimal(18,2)"
        string currency_code
    }
    ACC_PAYMENT_CONFIRMATIONS {
        bigint id PK
        bigint entity_id FK
        bigint payment_request_id FK
        string bank_transaction_ref
        decimal paid_amount "decimal(18,2)"
        datetime paid_at
        string idempotency_key UK
        string verification_status
    }
    ACC_PAYMENT_APPROVAL_HISTORIES {
        bigint id PK
        bigint payment_request_id FK
        string action
        bigint actor_id
        datetime action_at
    }
    ACC_BANK_STATEMENT_IMPORTS {
        bigint id PK
        bigint entity_id FK
        string bank_account_ref
        string source_file_name
        string file_checksum
        string idempotency_key UK
        date period_from
        date period_to
        string status
    }
    ACC_BANK_TRANSACTIONS {
        bigint id PK
        bigint entity_id FK
        bigint statement_import_id FK
        string external_transaction_id
        date transaction_date
        string direction
        decimal amount "decimal(18,2)"
        string currency_code
        string duplicate_fingerprint
        string reconciliation_status
    }
    ACC_RECONCILIATION_SESSIONS {
        bigint id PK
        bigint entity_id FK
        bigint period_id FK
        string bank_account_ref
        date period_from
        date period_to
        string status
        uint version
    }
    ACC_RECONCILIATION_MATCHES {
        bigint id PK
        bigint reconciliation_session_id FK
        bigint bank_transaction_id FK
        bigint ai_prediction_id FK
        string match_status
        uint version
        bigint confirmed_by
        datetime confirmed_at
    }
    ACC_RECONCILIATION_MATCH_ITEMS {
        bigint id PK
        bigint reconciliation_match_id FK
        string ledger_entry_line_ref
        decimal matched_amount "decimal(18,2)"
        decimal fee_amount "decimal(18,2)"
        string currency_code
    }
    ACC_AUDIT_LOGS {
        bigint id PK
        bigint entity_id FK
        string auditable_type
        bigint auditable_id
        string action
        bigint actor_id
        datetime created_at
    }
```

## Quan hệ chính
- Toàn bộ chứng từ/phiên đều gắn `entity_id` về bảng lõi `acc_entities` và ghi nhật ký nhạy cảm về bảng lõi dùng chung `acc_audit_logs`.
- Một đề nghị thanh toán (`acc_payment_requests`) có nhiều dòng phân bổ, nhiều lịch sử duyệt và có thể có một hoặc nhiều xác nhận thanh toán (có `idempotency_key` chống phân bổ trùng bằng chứng chi và `version` kiểm soát đồng thời).
- Một lần nhập sao kê (`acc_bank_statement_imports`) có nhiều dòng giao dịch ngân hàng (`acc_bank_transactions`).
- Một phiên đối soát (`acc_reconciliation_sessions`) có nhiều nhóm ghép (`acc_reconciliation_matches`, liên kết tùy chọn `ai_prediction_id` với `acc_ai_predictions` của `ACC-AI-01`).
- Một nhóm ghép có nhiều dòng chi tiết (`acc_reconciliation_match_items`) tham chiếu đến `acc_journal_lines` kèm `fee_amount` (phí ngân hàng).

## Ghi chú
Các bảng lõi dùng chung (`acc_entities`, `acc_accounts`, `acc_periods`, `acc_audit_logs`, `acc_ai_predictions`) do Thành viên 1 sở hữu theo `Modules/Accounting/Docs/CORE_ERD.md`.
