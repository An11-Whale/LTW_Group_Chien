---
license: other
license_name: public-domain-and-cc-by
language: en
task_categories: [tabular-classification]
tags: [bank-reconciliation, cash-application, accounts-payable, invoice-matching, benchmark]
pretty_name: MoteML match-payment test registers
configs:
- config_name: payments
  data_files:
  - split: baton_rouge
    path: baton-rouge/payments.csv
  - split: urbana
    path: urbana/payments.csv
  default: true
- config_name: payments_bank
  data_files:
  - split: baton_rouge
    path: baton-rouge/payments_bank.csv
  - split: urbana
    path: urbana/payments_bank.csv
- config_name: open_invoices
  data_files:
  - split: baton_rouge
    path: baton-rouge/open_invoices.csv
  - split: urbana
    path: urbana/open_invoices.csv
- config_name: answer_key
  data_files:
  - split: baton_rouge
    path: baton-rouge/answer_key.csv
  - split: urbana
    path: urbana/answer_key.csv
- config_name: example_bank_statement
  data_files: examples/bank_statement.csv
- config_name: example_open_invoices
  data_files: examples/open_invoices.csv
---

# MoteML match-payment: which invoices does each payment settle?

A payment goes out (or comes in) for one or more invoices, often several at once, and the bank line says little
more than an amount and a name. `moteml match payment` pairs each payment with the open invoices it settles and
flags the ones a person should check.

```
pip install "moteml[match]"
moteml run bank-reconciliation examples/bank_statement.csv examples/open_invoices.csv --out matched.csv
python score.py        # recomputes the table below
```

## The test: real payment registers where the answer is in the data

US cities, counties and states publish their payment registers, and many record for every payment the invoice
numbers it paid. MoteML used 17 of them: 5 to design the method, 12 only for the test, scored once. On 93,412
test payments with their open invoices rebuilt for each payment date:

| Method | Matched exactly | 1 invoice | 2-5 invoices | 6+ invoices | Safe to post without review (99% right) |
|---|---|---|---|---|---|
| **moteml match payment** | **93.0%** | 96.7% | 89.4% | 52.4% | **81.2%** |
| dpss (free subset-sum tool, MIT) | 90.6% | 95.2% | 88.2% | 32.5% | 78.7% |
| invoice of the same amount | 72.5% | 96.9% | 0.0% | 0.0% | 65.3% |
| oldest invoices first | 71.2% | 75.9% | 62.4% | 36.4% | 0.0% |

The last column is after a bug fix found once the test was done (the search counted one answer several times,
which lowered confidence); the first run of the frozen version gave 72.6% there, with the same matches. Both runs
and every rule are in `results/test_record.md`.

## End to end on two public-domain registers (this folder)

The whole command path: payments in date order, invoices used up as they are matched, the payer found by name.
"bank line" shows the payee the way a bank statement would ("ACH PMT SOUTH CENTRAL PLANNING", capitals,
suffixes dropped, cut at 22 characters, date up to 3 days later). That rendering is ours; real bank text is messier.

| Portal | Payee as | Payments | Matched exactly | 2+ invoices | Payer found | Safe to post | Right among those |
|---|---|---|---|---|---|---|---|
| baton-rouge | register | 2,116 | 85.0% | 63.6% (558) | 100.0% | 81% | 98.1% |
| baton-rouge | bank line | 2,116 | 82.8% | 63.6% (558) | 100.0% | 80% | 97.9% |
| urbana | register | 370 | 98.1% | 95.2% (84) | 100.0% | 97% | 99.2% |
| urbana | bank line | 370 | 97.6% | 95.2% (84) | 100.0% | 97% | 98.9% |

## Files

- `baton-rouge/`, `urbana/`: `payments.csv`, `payments_bank.csv`, `open_invoices.csv`, `answer_key.csv`, `SOURCE.txt`
- `examples/`: a 40-line bank statement and the open invoices of those vendors, for the command above
- `score.py`, `results/end_to_end.json`, `results/test_record.md`

## Limits

- Government payers pay by invoice and amounts match to the cent. Customer payments with deductions, short pays
  and bank fees are not in this test.
- When a vendor bills the same amount several times, the data cannot say which bill a payment settled: about one
  payment in nine on the test, flagged for review (80% right when guessed).
- Payments to vendors with more than 300 open invoices (utilities) are matched only when one invoice has the same
  amount.

Sources: City of Baton Rouge / Parish of East Baton Rouge Open Checkbook (data.brla.gov) and City of Urbana Open
Expenditures (illinois-edp.data.socrata.com), both public domain. The test record also names the other 15 registers
used (their data is not redistributed here).

Part of [MoteML](https://huggingface.co/moteml): small models and methods for the read, match and label steps of a
data pipeline. Contact: support@vigilguard.com
