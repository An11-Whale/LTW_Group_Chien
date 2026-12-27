from pathlib import Path
from collections import Counter, defaultdict
from datetime import date, timedelta
from decimal import Decimal
import csv
import json

ROOT = Path(__file__).resolve().parents[1]
DOCS = ROOT / "docs"

CUTOFF = date(1998, 1, 25)

EXPECTED_GROUPS = {
    "LAG": 14,
    "ROLLING": 48,
    "MISSINGNESS": 4,
    "BALANCE": 1,
    "AR_AP_DUE": 24,
    "AR_AP_AGING": 6,
    "AR_AP_BEHAVIOR": 5,
    "CALENDAR": 6,
    "CALENDAR_EXTERNAL": 2,
}


def require(condition, message):
    if not condition:
        raise RuntimeError(message)


def read_csv(path):
    with path.open("r", encoding="utf-8-sig", newline="") as f:
        return list(csv.DictReader(f))


def write_csv(path, rows):
    with path.open("x", encoding="utf-8", newline="") as f:
        writer = csv.DictWriter(f, fieldnames=list(rows[0]))
        writer.writeheader()
        writer.writerows(rows)


def flag(value):
    require(
        str(value).lower() in ("true", "false"),
        f"Invalid boolean: {value}",
    )
    return str(value).lower() == "true"


def percent(numerator, denominator):
    return round(100 * numerator / denominator, 6) if denominator else ""


registry = read_csv(DOCS / "feature_registry.csv")
mapping = read_csv(DOCS / "feature_source_mapping.csv")

spec = json.loads(
    (ROOT / "configs/feature_spec.json").read_text(
        encoding="utf-8"
    )
)

names = {row["feature_name"] for row in registry}

require(len(registry) == 110, "Registry count mismatch")
require(len(names) == 110, "Duplicate feature name")
require(len(mapping) == 110, "Mapping count mismatch")

require(
    {row["feature_name"] for row in mapping} == names,
    "Mapping key mismatch",
)

groups = Counter(row["feature_group"] for row in registry)

require(dict(groups) == EXPECTED_GROUPS, "Feature group mismatch")

require(spec["feature_count"] == 110, "Spec count mismatch")
require(spec["training_authorized"] is False, "Training gate violated")
require(spec["feature_approved"] is False, "Feature approval mismatch")

expected_lags = {
    f"{target}_lag_{lag:02d}"
    for target in ("inflow", "outflow")
    for lag in (1, 2, 4, 8, 13, 26, 52)
}

actual_lags = {
    row["feature_name"]
    for row in registry
    if row["feature_group"] == "LAG"
}

require(expected_lags == actual_lags, "Lag inventory mismatch")

expected_rolling = {
    f"{target}_rolling_{stat}_{window:02d}"
    for target in ("inflow", "outflow")
    for window in (4, 8, 13, 26)
    for stat in ("mean", "std", "median", "min", "max", "zero_ratio")
}

actual_rolling = {
    row["feature_name"]
    for row in registry
    if row["feature_group"] == "ROLLING"
}

require(
    expected_rolling == actual_rolling,
    "Rolling inventory mismatch",
)

expected_due = {
    f"{prefix}_due_h{h:02d}"
    for prefix in ("ar", "ap")
    for h in range(1, 13)
}

actual_due = {
    row["feature_name"]
    for row in registry
    if row["feature_group"] == "AR_AP_DUE"
}

require(expected_due == actual_due, "Due schedule mismatch")

for row in registry:
    require(
        not flag(row["feature_approved"]),
        "Unexpected approved feature",
    )
    require(
        not flag(row["training_authorized"]),
        "Unexpected training authorization",
    )
    require(
        not flag(row["point_in_time_verified"]),
        "Unexpected historical availability approval",
    )

for row in mapping:
    require(
        not flag(row["cross_dataset_merge_allowed"]),
        "Unexpected cross-dataset merge permission",
    )

# ------------------------------------------
# AUDIT REAL WEEKLY PILOT INVENTORY
# ------------------------------------------

weekly = read_csv(
    ROOT / "data/processed/weekly_cashflow_candidates.csv"
)

candidates = read_csv(DOCS / "candidate_accounts.csv")

candidate_ids = {row["account_id"] for row in candidates}

require(len(candidate_ids) == 20, "Candidate count mismatch")
require(len(weekly) == 4814, "Weekly row count mismatch")

series = defaultdict(dict)
observed_count = 0
missing_count = 0
boundary_count = 0

for row in weekly:
    account = row["account_id"]
    start = date.fromisoformat(row["week_start"])
    end = date.fromisoformat(row["week_end"])

    require(account in candidate_ids, "Unexpected account")
    require(start.weekday() == 0, "Non-Monday week")
    require(end == start + timedelta(days=6), "Invalid week end")
    require(start not in series[account], "Duplicate weekly key")

    observed = flag(row["has_transaction"])
    boundary = flag(row["is_boundary_week"])

    if observed:
        observed_count += 1

        for field in ("inflow_actual", "outflow_actual"):
            value = Decimal(row[field])
            require(
                value.is_finite() and value >= 0,
                "Invalid observed cashflow",
            )
    else:
        missing_count += 1

        require(
            not row["inflow_actual"].strip()
            and not row["outflow_actual"].strip()
            and not row["net_cashflow"].strip(),
            "Unobserved week contains monetary value",
        )

    boundary_count += int(boundary)

    series[account][start] = {
        "observed": observed,
        "boundary": boundary,
        "end": end,
    }

require(observed_count == 4006, "Observed count mismatch")
require(missing_count == 808, "Missing count mismatch")
require(set(series) == candidate_ids, "Series inventory mismatch")

for account, weeks in series.items():
    dates = sorted(weeks)

    require(
        all(
            right - left == timedelta(days=7)
            for left, right in zip(dates, dates[1:])
        ),
        f"Calendar gap in account {account}",
    )

# ------------------------------------------
# AVAILABILITY MASK AUDIT
#
# No feature values or model matrix are saved.
# Each origin is evaluated using history only.
# ------------------------------------------

origins = []

for account, weeks in series.items():
    for start, row in sorted(weeks.items()):
        origins.append((account, start, row["end"]))

pre_origins = [
    item for item in origins if item[2] <= CUTOFF
]

post_origins = [
    item for item in origins if item[2] > CUTOFF
]

require(len(pre_origins) == 3854, "Pre-cutoff count mismatch")
require(len(post_origins) == 960, "Post-cutoff count mismatch")


def available_source(weeks, start):
    row = weeks.get(start)

    return bool(
        row
        and row["observed"]
        and not row["boundary"]
    )


def feature_available(row, account, origin):
    weeks = series[account]
    group = row["feature_group"]

    if group == "LAG":
        lag = int(row["lag_weeks"])

        source = origin - timedelta(weeks=lag - 1)

        require(source <= origin, "Future lag source")

        return available_source(weeks, source)

    if group in ("ROLLING", "MISSINGNESS"):
        window = int(row["window_weeks"])

        dates = [
            origin - timedelta(weeks=offset)
            for offset in range(window)
        ]

        require(max(dates) <= origin, "Future rolling source")

        if group == "MISSINGNESS":
            return all(start in weeks for start in dates)

        return all(
            available_source(weeks, start)
            for start in dates
        )

    if group == "CALENDAR":
        return True

    # Balance is deliberately not approved here.
    # AR/AP and external calendar features remain blocked.
    return False


availability = []

for row in registry:
    pre_count = sum(
        feature_available(row, account, start)
        for account, start, end in pre_origins
    )

    post_count = sum(
        feature_available(row, account, start)
        for account, start, end in post_origins
    )

    total = pre_count + post_count

    availability.append({
        "feature_name": row["feature_name"],
        "feature_group": row["feature_group"],
        "availability_status": row["availability_status"],
        "calendar_origins": len(origins),
        "conditionally_available_origins": total,
        "unavailable_origins": len(origins) - total,
        "conditional_coverage_percent": percent(total, len(origins)),
        "pre_cutoff_origins": len(pre_origins),
        "pre_cutoff_available": pre_count,
        "pre_cutoff_coverage_percent": percent(
            pre_count, len(pre_origins)
        ),
        "post_cutoff_origins": len(post_origins),
        "post_cutoff_available": post_count,
        "post_cutoff_coverage_percent": percent(
            post_count, len(post_origins)
        ),
        "feature_values_generated": False,
        "point_in_time_verified": False,
        "approved_training_origins": 0,
    })

require(len(availability) == 110, "Availability inventory mismatch")

# ------------------------------------------
# INTERNAL CONSISTENCY CHECKS
# ------------------------------------------

by_name = {
    row["feature_name"]: row
    for row in availability
}

monotonic_checks = 0

for target in ("inflow", "outflow"):
    for stat in ("mean", "std", "median", "min", "max", "zero_ratio"):
        counts = [
            by_name[
                f"{target}_rolling_{stat}_{window:02d}"
            ]["conditionally_available_origins"]
            for window in (4, 8, 13, 26)
        ]

        require(
            all(a >= b for a, b in zip(counts, counts[1:])),
            "Longer strict window has higher coverage",
        )

        monotonic_checks += 1

for row in availability:
    group = row["feature_group"]

    if group in (
        "BALANCE",
        "AR_AP_DUE",
        "AR_AP_AGING",
        "AR_AP_BEHAVIOR",
        "CALENDAR_EXTERNAL",
    ):
        require(
            row["conditionally_available_origins"] == 0,
            "Blocked feature marked available",
        )

# ------------------------------------------
# GROUP SUMMARY
# ------------------------------------------

group_rows = []

for group, count in EXPECTED_GROUPS.items():
    subset = [
        row for row in availability
        if row["feature_group"] == group
    ]

    cells = sum(
        row["conditionally_available_origins"]
        for row in subset
    )

    possible = count * len(origins)

    group_rows.append({
        "feature_group": group,
        "feature_count": count,
        "possible_feature_origin_pairs": possible,
        "conditionally_available_pairs": cells,
        "conditional_pair_coverage_percent": percent(cells, possible),
        "approved_features": 0,
        "training_authorized": False,
    })

# ------------------------------------------
# SAVE AUDIT PRODUCTS
# ------------------------------------------

summary = [{
    "feature_count": len(registry),
    "feature_groups": len(groups),
    "unique_feature_names": len(names),
    "source_mappings": len(mapping),
    "lag_features": groups["LAG"],
    "rolling_features": groups["ROLLING"],
    "missingness_features": groups["MISSINGNESS"],
    "balance_features": groups["BALANCE"],
    "ar_ap_features": (
        groups["AR_AP_DUE"]
        + groups["AR_AP_AGING"]
        + groups["AR_AP_BEHAVIOR"]
    ),
    "calendar_features": (
        groups["CALENDAR"] + groups["CALENDAR_EXTERNAL"]
    ),
    "conditional_pilot_features": 66,
    "deterministic_calendar_features": 6,
    "conditional_unapproved_balance_features": 1,
    "blocked_features": 37,
    "selected_accounts": len(candidate_ids),
    "calendar_origins": len(origins),
    "observed_weeks": observed_count,
    "unobserved_weeks": missing_count,
    "boundary_weeks": boundary_count,
    "pre_cutoff_origins": len(pre_origins),
    "post_cutoff_origins": len(post_origins),
    "availability_checks": len(availability),
    "rolling_monotonicity_checks": monotonic_checks,
    "approved_features": 0,
    "approved_training_origins": 0,
    "historical_ar_ap_available": False,
    "ending_balance_target_approved": False,
    "currency_verified": False,
    "source_license_cleared": False,
    "independent_series_verified": False,
    "point_in_time_verified": False,
    "feature_matrix_generated": False,
    "feature_values_generated": False,
    "cross_dataset_merge_performed": False,
    "missing_money_imputed": False,
    "synthetic_ar_ap_created": False,
    "fit_transform_performed": False,
    "model_trained": False,
    "b1_status": "POTENTIAL_NOT_EVALUATED",
    "b2_status": "BLOCKED_BY_AR_AP",
    "abl1_status": "BLOCKED_BY_AR_AP",
    "abl2_status": "POTENTIAL_NOT_EVALUATED",
    "g0_status": "PENDING",
    "g1_status": "PENDING",
    "training_authorized": False,
    "design_status": "DRAFT_REVIEW_REQUIRED",
    "audit_status": "PASS",
}]

report = f"""# ACC-AI-02 Feature Feasibility Report

## 1. Status

G7.1 and G7.2 design audit completed.
Feature approval remains pending.

## 2. Feature Inventory

110 unique features in 9 groups.
All features have a source mapping.

## 3. Pilot Inventory

Accounts: {len(candidate_ids)}
Calendar weeks: {len(origins)}
Observed weeks: {observed_count}
Unobserved weeks: {missing_count}
Flagged boundary weeks: {boundary_count}

## 4. Lag Design

14 lag features use exact calendar offsets.

## 5. Rolling Design

48 rolling features use strict complete historical windows.
All 12 window monotonicity checks passed.

## 6. Missingness

Four proposed missingness features are registered.
Missing monetary observations are not converted to zero.

## 7. Balance

One cutoff balance feature remains conditional and unapproved.
No verified balance availability is claimed by this audit.

## 8. AR/AP Due Schedule

24 due schedule features are blocked.

## 9. AR/AP Aging

Six overdue aging features are blocked.

## 10. Payment Behavior

Five payment behavior features are blocked.

## 11. Calendar

Six deterministic calendar features are registered.
Holiday and ERP period features remain blocked.

## 12. Availability Measurement

The report counts historical source availability masks.
It does not compute or save feature values.
Calendar origins are diagnostic origins, not approved samples.
Boundary weeks are excluded from monetary availability masks.

## 13. Pre and Post Cutoff

Pre-cutoff origins: {len(pre_origins)}
Post-cutoff origins: {len(post_origins)}

Post-cutoff statistics are descriptive diagnostics only.
Do not use them to tune or select features.
The existing pilot cutoff is not an approved split.

## 14. Baseline Feasibility

B1 remains a potential design, not evaluated.
B2 remains blocked by historical AR/AP.

## 15. Ablation Feasibility

ABL1 remains blocked by the unavailable full AR/AP model.
ABL2 remains a potential design, not evaluated.

## 16. Leakage Boundary

All lag and rolling availability checks use weeks through origin.
Full source timestamp and point-in-time audits remain G7.3 work.
No fit, scaling, imputation or training is performed.

## 17. Outstanding Blockers

Historical AR/AP, verified cutoff balance, currency, license,
entity independence, historical availability and horizon coverage.

## 18. Conclusion

Design audit: PASS.
Feature design: DRAFT_REVIEW_REQUIRED.
G0: PENDING.
G1: PENDING.
Training authorization: FALSE.
"""

write_csv(DOCS / "feature_availability_report.csv", availability)
write_csv(DOCS / "feature_group_summary.csv", group_rows)
write_csv(DOCS / "feature_design_summary.csv", summary)

with (DOCS / "feature_feasibility_report.md").open(
    "x", encoding="utf-8", newline="\n"
) as f:
    f.write(report)

print("[PASS] Feature inventory: 110/110")
print("[PASS] Feature groups: 9/9")
print("[PASS] Source mappings: 110/110")
print("[PASS] Availability checks: 110/110")
print("[PASS] Rolling monotonicity checks: 12/12")
print("[PASS] Pilot accounts: 20/20")
print("[PASS] Calendar origins: 4814/4814")
print("[PASS] Missing money preserved")
print("[PASS] Blocked features not marked available")
print("Feature approval: PENDING")
print("Training authorization: FALSE")