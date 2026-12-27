# ACC-AI-02 Model Experiment Design

## 1. Scope

ACC-AI-02 experimental design only. No model training or feature materialization.

## 2. Official Requirements

Preserve experiment_protocol.md and the official input/output schema. Local design is not approval.

## 3. Business Objective

Forecast cash flow for ACC-MF-07 integrated with MF-05. Human review is required.

## 4. Dataset

Berka is a conditional pilot. Account IDs are entity proxies, not verified independent ERP entities.

## 5. Targets

Separate weekly inflow and outflow targets. Net cashflow is an ablation target. Ending balance remains a required output.

## 6. Horizons

Weekly steps 1 through 12; report cumulative horizons 4, 8 and 12 weeks.

## 7. Quantiles

Estimate P10, P50 and P90 using quantile loss. Check noncrossing and calibration.

## 8. Preferred Model

LightGBM Quantile Regression is a candidate, not a selected or validated final model.

## 9. Alternative Model

PyTorch Multi-Horizon Quantile Forecaster remains an alternative requiring approval.

## 10. Weekly Model Strategy

Propose direct step-specific models. Model count and deployment cost require review.

## 11. Feature Design

110 designed features; 35 AR/AP features. No approved feature matrix exists.

## 12. Joint Uncertainty

Do not add or subtract marginal quantiles as if they were joint quantiles. A coherent scenario or dependence-aware method must be approved.

## 13. Hyperparameters

Candidate search space is recorded separately. No best parameters or tuning results exist.

## 14. Temporal Evaluation

Use three expanding validation folds and a provisional 12-week final test. No random split.

## 15. Output Contract

Return proposed or abstained. Do not create journals or modify the accounting ledger.

## 16. Approval

G0 and G1 pending. Training authorization FALSE.
