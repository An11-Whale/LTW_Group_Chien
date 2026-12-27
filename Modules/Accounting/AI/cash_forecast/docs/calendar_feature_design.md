# ACC-AI-02 Calendar Feature Design

## 1. Status

Draft calendar feature specification.

## 2. Calendar Week

Use Monday-Sunday calendar weeks.

## 3. Week Number

Use ISO week number of the target week Monday.

## 4. Month and Quarter

Use the target week Monday as the proposed reference date.

## 5. Month-End and Quarter-End

Flag target weeks containing Gregorian month or quarter end.

## 6. Year-End

Flag a target week containing December 31.

## 7. Holidays

Require an applicable, versioned holiday calendar.
Do not assume Czech or Vietnamese holidays without verification.

## 8. Accounting Period Change

Require ERP period history known at forecast cutoff.
Gregorian month end is not a substitute for fiscal period change.

## 9. Future Calendar Information

Deterministic future calendar dates are permitted.
Future actual cashflow and unknown future period changes are not.

## 10. Pending Decisions

Approve fiscal calendar, holiday jurisdiction,
timezone, calendar version and horizon semantics.
