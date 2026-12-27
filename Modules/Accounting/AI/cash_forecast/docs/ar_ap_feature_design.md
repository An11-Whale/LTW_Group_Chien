# ACC-AI-02 AR/AP Feature Design

## 1. Status

G7.2 draft. Historical linked AR/AP is unavailable.

## 2. Required Snapshot

Use verified open invoices as of forecast cutoff.
Require entity, currency, direction, due date, open amount,
creation time and immutable snapshot context.

## 3. Receivable Due Schedule

Sum receivable open amounts due in each of weeks 1 through 12.

## 4. Payable Due Schedule

Sum payable open amounts due in each of weeks 1 through 12.

## 5. Overdue Aging

Calculate cutoff date minus due date in calendar days.
Use buckets 1-30, 31-60 and greater than 60 days.
Due today is not overdue.

## 6. Partial Payments

Use outstanding amount after payments known at cutoff.
Do not use final settlement state from the future.

## 7. Collection Ratio

Use collected amount divided by eligible receivable amount.
The cohort, historical lookback and denominator require approval.

## 8. On-Time Payment

Use eligible matured invoice cohorts.
Exclude future settlements and immature cohorts.
Treatment of still-unpaid matured invoices requires agreement.

## 9. Missing Versus Zero

Unavailable snapshots and zero denominators produce NA.
An empty verified complete snapshot may represent zero.
An unavailable snapshot must never be represented as zero.

## 10. Source Assessment

Berka lacks verified linked historical open invoices.
Barnet provides separate AP reference information.
Mendeley provides separate invoice schedule information.
Neither reference is merged into Berka.

## 11. Baseline and Ablation

B2 and ABL1 remain blocked by historical AR/AP gaps.
B1 and ABL2 are potential designs, not evaluated results.

## 12. Pending Decisions

Approve snapshot provider, settlement event history,
currency, cohort rules, overdue treatment and feature policy.
No synthetic AR/AP is created.
