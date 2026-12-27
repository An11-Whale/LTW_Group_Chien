# ACC-AI-02 Evaluation Plan

Status: DRAFT_REVIEW_REQUIRED

## Scope

Design only. No training, predictions or scores.

## Primary metric

Use WAPE on comparable observed actuals. Use MASE when WAPE is undefined.

## MASE denominator

Fit naive scale on train only. Seasonal periods 52 and 4 are proposed. Zero scale yields NA.

## Baseline comparison

Select the strongest baseline on validation only. Both B1 and B2 remain required. B2 is blocked.

## Acceptance threshold

Relative error reduction >= 10%. No threshold changes after final test.

## Quantile metrics

Evaluate pinball loss at 0.10, 0.50 and 0.90.

## Interval coverage

Nominal 80%; target empirical coverage 70%-90%. Report width and sample count.

## Confidence intervals

Use paired series/time block bootstrap. 2000 replicates proposed. Block length pending. Do not treat seeds or overlapping windows as independent observations.

## Random seeds

42, 102 and 2026. Report individual runs and aggregation rule before evaluation.

## Reporting slices

Report horizons 4, 8 and 12 weeks, stable, volatile and short-history series. Classification thresholds are pending.

## Comparable samples

Compare methods on the same target, origin, horizon and actual availability. Report exclusions.

## Aggregation

Weekly and cumulative targets must be distinguished. Do not sum or subtract marginal quantiles as a substitute for joint uncertainty.

## Abstention

Report abstention rate and reason distribution. Do not hide poor coverage by dropping requests.

## Final test

Pilot coverage has already been inspected. Untouched holdout is not verified. No final-test tuning or candidate reselection.

## Runtime

CPU train fold <300 seconds; inference <2 seconds. Measure queue wait and end-to-end latency separately.

## Offline acceptance

No external inference APIs. Require actual offline execution, network trace and deny logs.

## Current limitations

No verified eligible samples. No actual metrics. G0/G1 pending; training unauthorized.

