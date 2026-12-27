# ACC-AI-02 Ablation Design

## 1. Purpose

Measure the contribution of model components without changing unrelated experiment conditions.

## 2. Reference Model

MAIN uses the full approved feature design when the required source data becomes available.

## 3. ABL1 Definition

Remove AR_AP_DUE, AR_AP_AGING and AR_AP_BEHAVIOR feature groups.

## 4. ABL1 Feature Inventory

Remove 35 of 110 designed features. 75 designed features remain, not 75 approved features.

## 5. ABL1 Controlled Variables

Retain target definitions, temporal folds, comparable origins and tuning budget.

## 6. ABL1 Limitation

The full AR/AP model is unavailable. A cashflow-only pilot is not valid evidence of the AR/AP contribution.

## 7. ABL2 Definition

Predict signed net cashflow directly instead of separate inflow and outflow distributions.

## 8. ABL2 Controlled Variables

Use the same approved feature set as MAIN and compare a common net cashflow target.

## 9. ABL2 Limitation

MAIN needs a valid net distribution. Subtracting corresponding marginal quantiles does not establish that distribution.

## 10. Required Output

ABL2 is a research comparison and does not replace required inflow and outflow outputs.

## 11. Evaluation

Report common-origin performance and method-specific coverage and abstention.

## 12. Current Status

ABL1 and ABL2 comparisons are blocked. No ablation experiments executed.
