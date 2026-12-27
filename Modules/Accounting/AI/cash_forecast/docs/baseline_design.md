# ACC-AI-02 Baseline Design

## 1. Purpose

Compare the candidate model with simple and business-informed reference methods.

## 2. B1 Seasonal Naive

Use the corresponding historical week from a 52-week seasonal period.

## 3. B1 Fallback

Propose four-week seasonal repetition when 52-week history is unavailable. Recursive forecasts must not consume future actuals.

## 4. B1 Missing Data

Missing historical references are not zero. Abstain when the approved fallback cannot run.

## 5. B1 Uncertainty

A residual-based interval method must be designed using training or validation evidence.

## 6. B2 Due Schedule

Estimate receivable collections and payable payments from invoices open at the cutoff.

## 7. B2 Collection Ratio

Estimate collection behavior using historical settlements known before the forecast cutoff.

## 8. B2 Recurring Expenses

Use recent four-week recurring expense history. Prevent overlap with scheduled payable amounts.

## 9. B2 Missing Data

Historical open AR/AP is unavailable in Berka. Do not fabricate invoices or settlement history.

## 10. Fair Comparison

Use common origins, target definitions, folds and comparable data versions.

## 11. Baseline Selection

Select the strongest eligible baseline on validation only. Never select using final test.

## 12. Current Status

B1 potential, not evaluated. B2 blocked. No baseline scores available.
