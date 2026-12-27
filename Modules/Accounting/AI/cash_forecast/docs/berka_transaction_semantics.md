# ACC-AI-02 Berka Transaction Semantics

## 1. General Information

- Project: ERP.Core
- Module: Accounting
- AI Task: ACC-AI-02
- Owner: TV5
- Stage: Week 1 - G4.1 and G4.2
- Version: 0.1
- Review date: 2026-12-25
- Dataset strategy: Option B
- G0 approval: PENDING
- Training authorization: NOT AUTHORIZED

## 2. Input Verification

- Required reports: 10/10
- Raw Berka tables: 8/8
- Accounts: 4500
- Transactions: 1056320
- G3 integrity checks: 16/16
- G3 blocker failures: 0
- G3 review findings: 7

G4.1 input verification: PASS.

## 3. Historical Coverage

- Accounts with at least 104 calendar weeks: 3620
- Accounts with at least 104 observed weeks: 2326
- Maximum calendar weeks: 314
- Maximum observed weeks: 264

| Minimum observed weeks | Minimum coverage | Accounts |
|---:|---:|---:|
| 104 | 50% | 2313 |
| 104 | 60% | 2137 |
| 104 | 70% | 1119 |
| 104 | 80% | 119 |
| 104 | 90% | 1 |
| 104 | 100% | 0 |

These are full-history descriptive statistics.

They must not be used to select final training
or test entities using future information.

Account independence has not been verified.

## 4. Reference Documentation

Primary-description mirror:

https://raw.githubusercontent.com/ldaniel/Predictive-Analytics/master/enunciation/PKDD%2799%C2%A0Discovery%C2%A0Challenge.pdf

Historical source reference:

http://lisp.vse.cz/pkdd99/Challenge/berka.htm

Academic dataset reference:

https://relational.fel.cvut.cz/dataset/Financial

University transaction preprocessing reference:

https://webpages.charlotte.edu/mirsad/itcs6265/group1/transaction_preprocessing.html

Secondary currency reference:

https://github.com/aganse/datasci_ipynbs/blob/master/pkdd99_bank_data.py

These references do not establish the exact download
provenance or licensing of the local CSV files.

## 5. Transaction Type Dictionary

| Type | Meaning | Proposed direction | Count | Verification |
|---|---|---|---:|---|
| PRIJEM | Credit | INFLOW | 405083 | DOCUMENTED |
| VYDAJ | Debit or withdrawal | OUTFLOW | 634571 | DOCUMENTED |
| VYBER | Withdrawal | OUTFLOW | 16666 | CROSSCHECK_SUPPORTED |

The historical description supports PRIJEM and VYDAJ
as transaction direction codes.

VYBER is described as a withdrawal operation.

Its occurrence in the local type column requires
additional cross-checking.

## 6. Type and Operation Cross-check

| Metric | Value |
|---|---:|
| VYBER type transactions | 16666 |
| VYBER cash operations | 16666 |
| VYBER card operations | 0 |
| VYBER missing operations | 0 |
| VYBER unconfirmed operations | 0 |
| Direction conflicts | 0 |
| Missing operations | 183114 |
| Unmapped transaction types | 0 |

Direction status: SUPPORTED_FOR_PRELIMINARY_REVIEW.

Missing operation values do not automatically
invalidate transaction direction.

Any conflicting evidence must be investigated.

## 7. Currency Semantics

Candidate currency: CZK.

Secondary documentation identifies the historical
dataset currency as Czech koruna.

The exact local CSV distribution has not been
independently verified for currency preservation.

Currency verification remains PENDING.

No exchange-rate conversion has been performed.

All monetary totals remain in source units.

## 8. Field Mapping

| Source field | Proposed target | Limitation |
|---|---|---|
| trans_id | transaction_id | Source identifier |
| account_id | entity_id | Account-level proxy only |
| date | posting_date | Date-level precision |
| type | direction | Provisional mapping |
| operation | operation_type | Optional cross-check |
| amount | transaction_amount | Source monetary units |
| balance | cash_balance | Requires reconciliation |

The balance field represents a post-transaction
balance according to source documentation.

Intraday transaction ordering remains unresolved.

## 9. Provisional Cash Flow Totals

| Metric | Source units |
|---|---:|
| Inflow | 3227472424.5 |
| Outflow | 3030321135.8 |
| Net cash flow | 197151288.7 |
| Gross amount | 6257793560.3 |

These totals are preliminary diagnostics.

They are not validated weekly targets.

The provisional mapping must not be treated as
final authorization for production processing.

## 10. Weekly Aggregation Preparation

Proposed weekly convention:

- Week starts on Monday.
- Week ends on Sunday.
- Inflow and outflow are aggregated separately.
- Net cash flow equals inflow minus outflow.
- Preserve account-level separation.
- Preserve valid zero-amount transactions.
- Do not automatically fill missing weeks with zero.
- Do not infer intraday transaction order.
- Do not derive verified ending balances yet.

Detailed aggregation rules are planned for G4.3.

## 11. Outstanding Requirements

- Confirm exact local dataset provenance.
- Confirm source-use authorization and licensing.
- Confirm currency semantics.
- Resolve any type-operation conflicts.
- Establish account independence.
- Define training-only series eligibility.
- Reconcile cash balance sequences.
- Resolve missing historical AR/AP information.
- Obtain G0 approval.

## 12. Final Status

G4.1 input and coverage verification: COMPLETED.

G4.2 semantics audit execution: COMPLETED.

Direction assessment: SUPPORTED_FOR_PRELIMINARY_REVIEW.

Final transaction dictionary verification: PENDING.

Currency verification: PENDING.

Raw data modified: False.

Official training: NOT AUTHORIZED.