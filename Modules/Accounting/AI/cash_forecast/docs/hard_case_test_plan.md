# ACC-AI-02 Hard Case Test Plan

Status: DRAFT_REVIEW_REQUIRED

## Purpose

Cover five official hard-case groups and one combined-condition case.

## HC01 Partial payment

Require invoice settlement history and verified remaining open amount at cutoff.

## HC02 Holiday

Require a versioned calendar applicable to the entity and historical period.

## HC03 One-off spike

Use actual observed transactions. Define spike thresholds using training data only.

## HC04 Short history

Check abstention behavior with insufficient history.

## HC05 Period boundary

Require ERP period and snapshot version evidence.

## HC06 Combined

Partial payment plus holiday in the same case.

## Real test versus fixture

Fixtures may supplement stress and integration tests. They must not replace real holdout data.

## Error analysis

Collect at least 20 actual model errors after authorized evaluation. Template rows are empty slots.

## Current evidence

Zero real hard-case samples verified by this design. Zero hard-case tests executed.

