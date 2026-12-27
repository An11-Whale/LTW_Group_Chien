from pathlib import Path
import csv
import json

ROOT = Path(__file__).resolve().parents[1]
DOCS = ROOT / "docs"
CONFIGS = ROOT / "configs"

LAGS = (1, 2, 4, 8, 13, 26, 52)
WINDOWS = (4, 8, 13, 26)
STATS = ("mean", "std", "median", "min", "max", "zero_ratio")

rows = []


def require(condition, message):
    if not condition:
        raise RuntimeError(message)


def write_csv(path, values):
    with path.open("x", encoding="utf-8", newline="") as f:
        writer = csv.DictWriter(f, fieldnames=list(values[0]))
        writer.writeheader()
        writer.writerows(values)


def write_text(path, value):
    with path.open("x", encoding="utf-8", newline="\n") as f:
        f.write(value)


def add(
    name,
    group,
    source,
    formula,
    availability,
    missing_rule,
    availability_rule,
    origin="PROTOCOL",
    lag=0,
    window=0,
    statistic="",
    horizon=0,
):
    rows.append({
        "feature_name": name,
        "feature_group": group,
        "source_fields": source,
        "formula": formula,
        "lag_weeks": lag,
        "window_weeks": window,
        "statistic": statistic,
        "horizon_weeks": horizon,
        "availability_status": availability,
        "missing_rule": missing_rule,
        "point_in_time_rule": availability_rule,
        "design_origin": origin,
        "point_in_time_verified": False,
        "feature_approved": False,
        "training_authorized": False,
    })


# ------------------------------------------
# G7.1: LAG FEATURES
# ------------------------------------------

for target in ("inflow", "outflow"):
    source = f"{target}_actual"

    for lag in LAGS:
        add(
            f"{target}_lag_{lag:02d}",
            "LAG",
            source,
            f"{source} at calendar week t+1-{lag}",
            "CONDITIONAL_PILOT",
            "NA_IF_SOURCE_WEEK_UNOBSERVED",
            "Source week must end at or before origin t",
            lag=lag,
        )

# ------------------------------------------
# G7.1: ROLLING FEATURES
# ------------------------------------------

for target in ("inflow", "outflow"):
    source = f"{target}_actual"

    for window in WINDOWS:
        for stat in STATS:
            add(
                f"{target}_rolling_{stat}_{window:02d}",
                "ROLLING",
                source,
                f"{stat} over calendar weeks t-{window-1} through t",
                "CONDITIONAL_PILOT",
                "NA_UNLESS_ALL_WINDOW_WEEKS_OBSERVED",
                "All source weeks must end at or before origin t",
                window=window,
                statistic=stat,
            )

# ------------------------------------------
# G7.1: MISSINGNESS DIAGNOSTICS
# ------------------------------------------

for window in WINDOWS:
    add(
        f"missing_ratio_{window:02d}",
        "MISSINGNESS",
        "has_transaction;observation_status",
        f"Unobserved weeks divided by {window}",
        "CONDITIONAL_PILOT",
        "NA_IF_INSUFFICIENT_CALENDAR_HISTORY",
        "Count missingness using history through origin t",
        origin="PROPOSED_QUALITY_FEATURE",
        window=window,
    )

# ------------------------------------------
# G7.1: BALANCE
# ------------------------------------------

add(
    "opening_cash_balance_at_cutoff",
    "BALANCE",
    "opening_cash_balance",
    "Verified cash balance at forecast origin",
    "CONDITIONAL_UNAPPROVED_BALANCE",
    "NA_IF_CUTOFF_BALANCE_NOT_VERIFIED",
    "Balance must be available at cutoff; no future repair",
)

# ------------------------------------------
# G7.2: AR/AP DUE SCHEDULE
# ------------------------------------------

for direction, prefix in (
    ("receivable", "ar"),
    ("payable", "ap"),
):
    for horizon in range(1, 13):
        add(
            f"{prefix}_due_h{horizon:02d}",
            "AR_AP_DUE",
            "direction;due_date;open_amount;created_at",
            (
                f"Sum verified open {direction} amounts "
                f"due during future week {horizon}"
            ),
            "BLOCKED_HISTORICAL_AR_AP",
            "NA_IF_SNAPSHOT_UNAVAILABLE",
            "Use only invoices open and known at cutoff",
            horizon=horizon,
        )

# ------------------------------------------
# G7.2: OVERDUE AGING
# ------------------------------------------

for prefix in ("ar", "ap"):
    for bucket, rule in (
        ("1_30", "1 <= days_overdue <= 30"),
        ("31_60", "31 <= days_overdue <= 60"),
        ("gt60", "days_overdue > 60"),
    ):
        add(
            f"{prefix}_overdue_{bucket}",
            "AR_AP_AGING",
            "direction;due_date;open_amount;cutoff_date",
            f"Sum open amounts where {rule}",
            "BLOCKED_HISTORICAL_AR_AP",
            "NA_IF_SNAPSHOT_UNAVAILABLE",
            "Aging is calculated relative to cutoff date",
        )

# ------------------------------------------
# G7.2: PAYMENT BEHAVIOR
# ------------------------------------------

behavior = (
    (
        "ar_collection_ratio",
        "Collected amount / eligible receivable amount",
    ),
    (
        "ar_on_time_ratio",
        "On-time settled AR / eligible matured AR",
    ),
    (
        "ap_on_time_ratio",
        "On-time settled AP / eligible matured AP",
    ),
    (
        "ar_partial_paid_ratio",
        "Partially paid AR / eligible AR invoices",
    ),
    (
        "ap_partial_paid_ratio",
        "Partially paid AP / eligible AP invoices",
    ),
)

for name, formula in behavior:
    add(
        name,
        "AR_AP_BEHAVIOR",
        "invoice_history;settlement_events;event_timestamps",
        formula,
        "BLOCKED_SETTLEMENT_HISTORY",
        "NA_IF_HISTORY_MISSING_OR_DENOMINATOR_ZERO",
        "All settlement events and eligible cohorts known at cutoff",
    )

# ------------------------------------------
# G7.2: CALENDAR
# ------------------------------------------

calendar_features = (
    (
        "calendar_week_of_year",
        "ISO week number of target week Monday",
    ),
    (
        "calendar_month",
        "Month of target week Monday",
    ),
    (
        "calendar_quarter",
        "Quarter of target week Monday",
    ),
    (
        "calendar_is_month_end_week",
        "Target week contains a Gregorian month-end date",
    ),
    (
        "calendar_is_quarter_end_week",
        "Target week contains a Gregorian quarter-end date",
    ),
    (
        "calendar_is_year_end_week",
        "Target week contains December 31",
    ),
)

for name, formula in calendar_features:
    add(
        name,
        "CALENDAR",
        "forecast_origin;horizon_weeks",
        formula,
        "DETERMINISTIC_CALENDAR",
        "NA_IF_ORIGIN_OR_HORIZON_INVALID",
        "Calendar date must be determinable at cutoff",
    )

add(
    "is_holiday_week",
    "CALENDAR_EXTERNAL",
    "verified_holiday_calendar",
    "Target week contains an applicable public holiday",
    "BLOCKED_HOLIDAY_CALENDAR",
    "NA_IF_CALENDAR_UNVERIFIED",
    "Use applicable calendar version available at cutoff",
)

add(
    "is_period_change",
    "CALENDAR_EXTERNAL",
    "erp_period_calendar;period_snapshot_version",
    "Target week contains a known accounting period change",
    "BLOCKED_ERP_PERIOD_HISTORY",
    "NA_IF_PERIOD_HISTORY_UNAVAILABLE",
    "Only period information known at cutoff is eligible",
)

# ------------------------------------------
# FEATURE REGISTRY VALIDATION
# ------------------------------------------

names = [row["feature_name"] for row in rows]

require(len(names) == len(set(names)), "Duplicate feature name")
require(len(rows) == 110, "Unexpected feature inventory")

source_mapping = []

for row in rows:
    group = row["feature_group"]

    if group in ("LAG", "ROLLING", "MISSINGNESS"):
        source = "Berka weekly pilot"
        fields = row["source_fields"]
        limitation = "Historical availability not verified"

    elif group == "BALANCE":
        source = "Berka balance reconstruction; ERP snapshot"
        fields = "Conditional balance candidate; opening_cash_balance"
        limitation = "External cutoff balance not verified"

    elif group in ("AR_AP_DUE", "AR_AP_AGING"):
        source = "ERP historical invoice snapshot required"
        fields = row["source_fields"]
        limitation = (
            "Barnet and Mendeley are separate references; "
            "no verified linked historical open AR/AP"
        )

    elif group == "AR_AP_BEHAVIOR":
        source = "ERP invoice and settlement event history required"
        fields = row["source_fields"]
        limitation = "Point-in-time settlement history unavailable"

    elif group == "CALENDAR":
        source = "Gregorian calendar"
        fields = "Forecast origin and horizon"
        limitation = "Not equivalent to fiscal calendar"

    else:
        source = "Versioned holiday or ERP period calendar"
        fields = row["source_fields"]
        limitation = "Applicable calendar not verified"

    source_mapping.append({
        "feature_name": row["feature_name"],
        "source_dataset_or_provider": source,
        "source_fields": fields,
        "availability_status": row["availability_status"],
        "limitation": limitation,
        "cross_dataset_merge_allowed": False,
        "source_approved": False,
    })

spec = {
    "task_code": "ACC-AI-02",
    "design_version": "0.1",
    "design_status": "DRAFT_REVIEW_REQUIRED",
    "week_definition": "MONDAY_SUNDAY",
    "origin_definition": "End of last complete history week t",
    "first_target_week": "t+1",
    "lag_definition": "lag k uses calendar week t+1-k",
    "lag_weeks": list(LAGS),
    "rolling_windows": list(WINDOWS),
    "rolling_statistics": list(STATS),
    "target_columns": ["inflow_actual", "outflow_actual"],
    "forecast_horizons": [4, 8, 12],
    "internal_due_schedule_weeks": list(range(1, 13)),
    "rolling_std_ddof": 0,
    "rolling_missing_policy": "STRICT_COMPLETE_WINDOW_PROVISIONAL",
    "boundary_week_policy": "EXCLUDE_FROM_PILOT_FEATURE_AVAILABILITY",
    "zero_is_missing": False,
    "missing_is_zero": False,
    "feature_count": len(rows),
    "feature_approved": False,
    "historical_ar_ap_available": False,
    "ending_balance_target_approved": False,
    "cross_dataset_merge_performed": False,
    "fit_transform_performed": False,
    "feature_matrix_generated": False,
    "g0_status": "PENDING",
    "g1_status": "PENDING",
    "training_authorized": False,
}

time_series_doc = """# ACC-AI-02 Time Series Feature Design

## 1. Status

G7.1 draft design. G0 and G1 remain pending.

## 2. Forecast Origin

Origin t is the end of the last complete history week.
The first forecast target is week t+1.

## 3. Lag Features

Lag k uses calendar week t+1-k.
Use lags 1, 2, 4, 8, 13, 26 and 52.
Do not shift across observed rows while skipping missing weeks.

## 4. Rolling Windows

Use 4, 8, 13 and 26 calendar weeks ending at t.
Compute separately for inflow and outflow.

## 5. Rolling Statistics

Mean, population standard deviation, median, min, max,
and observed zero ratio.
Population standard deviation is a proposed design choice.

## 6. Missingness

Unobserved monetary values remain NA.
A missing week is not an observed zero.
Strict complete rolling windows are proposed for the pilot.
Missingness ratios are additional proposed diagnostics.

## 7. Boundary Weeks

Exclude flagged boundary weeks from pilot feature availability.
This conservative rule requires review at G0 and G8.

## 8. Balance Feature

A verified opening cash balance at cutoff is required.
A reconstructed balance is only a conditional candidate.
No future transaction may repair an earlier cutoff balance.

## 9. Point-in-Time Availability

Transaction dates alone do not prove historical availability.
Posting date and creation timestamp must be verified upstream.

## 10. Monetary Precision

Retain source precision and decimal semantics.
Model numeric conversion policy requires later approval.

## 11. Training Boundary

No feature matrix, imputation, scaling, fitting or training
is performed in this design stage.

## 12. Pending Decisions

Approve lag convention, rolling completeness, standard deviation,
boundary policy, currency, balance and historical availability.
"""

ar_ap_doc = """# ACC-AI-02 AR/AP Feature Design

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
"""

calendar_doc = """# ACC-AI-02 Calendar Feature Design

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
"""

write_csv(DOCS / "feature_registry.csv", rows)
write_csv(DOCS / "feature_source_mapping.csv", source_mapping)

write_text(
    CONFIGS / "feature_spec.json",
    json.dumps(spec, indent=2) + "\n",
)

write_text(DOCS / "time_series_feature_design.md", time_series_doc)
write_text(DOCS / "ar_ap_feature_design.md", ar_ap_doc)
write_text(DOCS / "calendar_feature_design.md", calendar_doc)

print("[PASS] Feature registry created")
print("[PASS] Unique feature names:", len(rows))
print("[PASS] Source mappings:", len(source_mapping))
print("[PASS] Feature specification created")
print("[PASS] Design documents: 3/3")
print("Feature approval: PENDING")
print("Training authorization: FALSE")