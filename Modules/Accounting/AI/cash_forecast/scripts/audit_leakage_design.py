from pathlib import Path
from collections import defaultdict, Counter
from datetime import date, timedelta
from decimal import Decimal
import csv
import json

ROOT = Path(__file__).resolve().parents[1]
DOCS = ROOT / "docs"
CUTOFF = date(1998, 1, 25)


def require(condition, message):
    if not condition:
        raise RuntimeError(message)


def read_csv(path):
    with path.open(encoding="utf-8-sig", newline="") as f:
        return list(csv.DictReader(f))


def write_csv(path, rows):
    with path.open("x", encoding="utf-8", newline="") as f:
        writer = csv.DictWriter(f, fieldnames=list(rows[0]))
        writer.writeheader()
        writer.writerows(rows)


def write_text(path, value):
    with path.open("x", encoding="utf-8", newline="\n") as f:
        f.write(value)


def flag(value):
    require(
        str(value).lower() in ("true", "false"),
        f"Invalid boolean: {value}",
    )
    return str(value).lower() == "true"


registry = read_csv(DOCS / "feature_registry.csv")
mapping = read_csv(DOCS / "feature_source_mapping.csv")
availability = read_csv(DOCS / "feature_availability_report.csv")
feature_summary = read_csv(DOCS / "feature_design_summary.csv")[0]
contract = read_csv(DOCS / "contract_validation_summary.csv")[0]
balance = read_csv(DOCS / "balance_target_feasibility_summary.csv")[0]
selection = read_csv(DOCS / "candidate_selection_summary.csv")[0]

spec = json.loads(
    (ROOT / "configs/feature_spec.json").read_text(
        encoding="utf-8-sig"
    )
)

require(len(registry) == 110, "Registry count mismatch")
require(len(mapping) == 110, "Mapping count mismatch")
require(len(availability) == 110, "Availability count mismatch")

require(
    spec["lag_weeks"] == [1, 2, 4, 8, 13, 26, 52],
    "Lag configuration mismatch",
)

require(
    spec["rolling_windows"] == [4, 8, 13, 26],
    "Rolling configuration mismatch",
)

require(
    spec["missing_is_zero"] is False,
    "Missing values cannot be zero",
)

require(
    spec["training_authorized"] is False,
    "Training gate violated",
)

require(
    not flag(feature_summary["feature_matrix_generated"]),
    "Unexpected feature matrix",
)

require(
    not flag(feature_summary["fit_transform_performed"]),
    "Unexpected preprocessing fit",
)

require(
    not flag(feature_summary["cross_dataset_merge_performed"]),
    "Unexpected dataset merge",
)

require(
    not flag(feature_summary["missing_money_imputed"]),
    "Unexpected monetary imputation",
)

require(
    not flag(feature_summary["synthetic_ar_ap_created"]),
    "Unexpected synthetic AR/AP",
)

require(
    all(
        not flag(row["cross_dataset_merge_allowed"])
        for row in mapping
    ),
    "Cross-dataset merge permission found",
)

require(
    all(
        not flag(row["feature_approved"])
        and not flag(row["training_authorized"])
        for row in registry
    ),
    "Unexpected approved feature",
)

weekly = read_csv(
    ROOT / "data/processed/weekly_cashflow_candidates.csv"
)

candidates = read_csv(DOCS / "candidate_accounts.csv")
candidate_ids = {row["account_id"] for row in candidates}

require(len(candidate_ids) == 20, "Candidate count mismatch")
require(len(weekly) == 4814, "Weekly inventory mismatch")

series = defaultdict(dict)
missing_money_checks = 0
observed_weeks = 0

for row in weekly:
    account = row["account_id"]
    start = date.fromisoformat(row["week_start"])
    end = date.fromisoformat(row["week_end"])

    require(account in candidate_ids, "Unexpected account")
    require(start.weekday() == 0, "Invalid week start")
    require(end == start + timedelta(days=6), "Invalid week end")
    require(start not in series[account], "Duplicate weekly key")

    observed = flag(row["has_transaction"])
    boundary = flag(row["is_boundary_week"])

    require(
        flag(row["is_post_selection_cutoff"]) == (end > CUTOFF),
        "Cutoff flag mismatch",
    )

    if observed:
        observed_weeks += 1

        for field in ("inflow_actual", "outflow_actual"):
            value = Decimal(row[field])

            require(
                value.is_finite() and value >= 0,
                "Invalid observed monetary value",
            )
    else:
        require(
            all(
                not row[field].strip()
                for field in (
                    "inflow_actual",
                    "outflow_actual",
                    "net_cashflow",
                )
            ),
            "Missing week contains money",
        )

        missing_money_checks += 1

    series[account][start] = (observed, boundary)

require(observed_weeks == 4006, "Observed count mismatch")
require(missing_money_checks == 808, "Missing count mismatch")
require(set(series) == candidate_ids, "Series mismatch")

for account, weeks in series.items():
    dates = sorted(weeks)

    require(
        all(
            b - a == timedelta(days=7)
            for a, b in zip(dates, dates[1:])
        ),
        f"Calendar gap: {account}",
    )

# Independent availability-mask reconstruction.
# No monetary feature values are generated.

origins = [
    (account, start)
    for account, weeks in series.items()
    for start in sorted(weeks)
]

lag_checks = 0
rolling_checks = 0
missingness_checks = 0
future_source_violations = 0
availability_matches = 0

availability_by_name = {
    row["feature_name"]: row
    for row in availability
}

require(
    len(availability_by_name) == 110,
    "Duplicate availability feature",
)


def usable(weeks, start):
    return weeks.get(start) == (True, False)


for feature in registry:
    name = feature["feature_name"]
    group = feature["feature_group"]

    pre_count = 0
    post_count = 0

    for account, origin in origins:
        weeks = series[account]
        origin_end = origin + timedelta(days=6)
        available = False

        if group == "LAG":
            lag = int(feature["lag_weeks"])

            source = origin - timedelta(weeks=lag - 1)

            lag_checks += 1

            if source + timedelta(days=6) > origin_end:
                future_source_violations += 1

            available = usable(weeks, source)

        elif group in ("ROLLING", "MISSINGNESS"):
            window = int(feature["window_weeks"])

            source_dates = [
                origin - timedelta(weeks=i)
                for i in range(window)
            ]

            if group == "ROLLING":
                rolling_checks += 1
                available = all(
                    usable(weeks, day)
                    for day in source_dates
                )
            else:
                missingness_checks += 1
                available = all(
                    day in weeks
                    for day in source_dates
                )

            if any(
                day + timedelta(days=6) > origin_end
                for day in source_dates
            ):
                future_source_violations += 1

        elif group == "CALENDAR":
            available = True

        if available:
            if origin_end <= CUTOFF:
                pre_count += 1
            else:
                post_count += 1

    previous = availability_by_name[name]

    require(
        pre_count == int(previous["pre_cutoff_available"])
        and post_count == int(previous["post_cutoff_available"])
        and pre_count + post_count
        == int(previous["conditionally_available_origins"]),
        f"Availability mismatch: {name}",
    )

    availability_matches += 1

require(
    future_source_violations == 0,
    "Future source date violation",
)

require(lag_checks == 14 * 4814, "Lag check count mismatch")
require(rolling_checks == 48 * 4814, "Rolling check count mismatch")
require(missingness_checks == 4 * 4814, "Missingness check mismatch")
require(availability_matches == 110, "Availability audit mismatch")

# Verify prior-stage evidence without treating it as
# proof of production point-in-time availability.

require(
    contract["validation_status"] == "PASS"
    and int(contract["unit_tests_passed"]) == 40,
    "Contract test evidence missing",
)

require(
    not flag(balance["point_in_time_availability_verified"]),
    "Unexpected verified historical balance",
)

require(
    not flag(balance["ending_balance_target_approved"]),
    "Unexpected approved balance target",
)

controls = [
    (
        "LC01", "Lag source dates",
        "PASS_DESIGN_CHECK",
        f"{lag_checks} feature-origin checks",
        "Recheck actual feature builder in G1/G2",
    ),
    (
        "LC02", "Rolling source dates",
        "PASS_DESIGN_CHECK",
        f"{rolling_checks} feature-origin checks",
        "Recheck actual feature builder in G1/G2",
    ),
    (
        "LC03", "Calendar alignment",
        "PASS_DESIGN_CHECK",
        "20 contiguous calendar grids",
        "Preserve calendar offsets",
    ),
    (
        "LC04", "Missing money",
        "PASS_DESIGN_CHECK",
        f"{missing_money_checks} blank monetary rows",
        "No implicit zero imputation",
    ),
    (
        "LC05", "Future actual exclusion",
        "PASS_DESIGN_CHECK",
        "Availability masks use source weeks through origin",
        "Actual feature-value pipeline not implemented",
    ),
    (
        "LC06", "Posting and creation timestamps",
        "BLOCKED_SOURCE_EVIDENCE",
        "Contract checks exist; source availability unverified",
        "Obtain point-in-time transaction evidence",
    ),
    (
        "LC07", "Historical open AR/AP",
        "BLOCKED_SOURCE_EVIDENCE",
        "Historical linked invoice snapshots unavailable",
        "Obtain verified historical snapshots",
    ),
    (
        "LC08", "Historical balance availability",
        "BLOCKED_SOURCE_EVIDENCE",
        "Internal reconstruction only",
        "Verify external balance and availability",
    ),
    (
        "LC09", "Train-only preprocessing",
        "PENDING_IMPLEMENTATION",
        "No preprocessing fit performed",
        "Test fit boundaries in training pipeline",
    ),
    (
        "LC10", "Cross-dataset merge",
        "PASS_DESIGN_CHECK",
        "110 source mappings prohibit unverified merges",
        "Verify future dataset assembly",
    ),
    (
        "LC11", "Temporal split",
        "PENDING_IMPLEMENTATION",
        "Calendar design only",
        "Approve and audit materialized split",
    ),
    (
        "LC12", "Target boundary",
        "PENDING_IMPLEMENTATION",
        "No training labels generated",
        "Audit horizon-specific label boundaries in G8.2",
    ),
    (
        "LC13", "Final test isolation",
        "PENDING_IMPLEMENTATION",
        "Post-cutoff feasibility aggregates already inspected",
        "Freeze decisions; no test-driven tuning",
    ),
    (
        "LC14", "Candidate selection",
        "REVIEW_PRIOR_EVIDENCE",
        "Existing G4 pre-cutoff selection retained",
        "Independently rerun selection audit before G1",
    ),
    (
        "LC15", "Calendar version",
        "BLOCKED_SOURCE_EVIDENCE",
        "Holiday and ERP period history unavailable",
        "Verify applicable versioned calendars",
    ),
]

checklist = [
    {
        "control_id": cid,
        "control": name,
        "status": status,
        "evidence": evidence,
        "remaining_action": action,
        "production_control_verified": False,
        "training_authorized": False,
    }
    for cid, name, status, evidence, action in controls
]

counts = Counter(row["status"] for row in checklist)

policy = """# ACC-AI-02 Leakage Control Policy

## 1. Scope

Draft policy for design and pilot feasibility only.

## 2. Forecast Origin

Use the end of the last complete history week.
The first forecast target is week t+1.

## 3. Transaction Availability

Require posting_date <= cutoff_date and creation timestamp
<= cutoff timestamp, using an agreed timezone.
Transaction date alone is not historical availability proof.

## 4. Lag Alignment

Lag k uses calendar week t+1-k.
Do not shift over observed rows while skipping missing weeks.

## 5. Rolling Alignment

Use only calendar weeks ending at or before origin.
Keep the existing strict-window policy pending review.

## 6. Missingness

Missing monetary values remain NA.
Observed zero and missing observations are distinct.

## 7. Invoice Availability

Use immutable open-invoice snapshots known at cutoff.
Future due dates are allowed when already known at cutoff.
Future payments and later invoice revisions are prohibited.

## 8. Balance Availability

Do not repair historical balances using future transactions.
Internal reconstruction does not prove external cutoff balance.

## 9. Calendar Availability

Deterministic dates are permitted.
Holiday and ERP period metadata require applicable versions.

## 10. Candidate Selection

Keep the pre-cutoff selected accounts fixed.
Do not reselect accounts using validation or final test outcomes.

## 11. Preprocessing

Fit all learned preprocessing on training data only.
Apply frozen transformations to validation and test data.

## 12. Target Boundaries

Training target windows must end within training.
Validation and test target windows must remain within
their assigned evaluation period.

## 13. Final Test

Do not tune features, thresholds or hyperparameters on test.
Existing post-cutoff feasibility inspection must be disclosed.
The pilot final test is not a completely untouched holdout.

## 14. Source Isolation

Do not merge unrelated Berka, Barnet and Mendeley entities.
Do not create synthetic AR/AP to fill missing real data.

## 15. Approval

G0 and G1 remain pending.
No production leakage-free claim or training authorization.
"""

summary = [{
    "controls_total": len(checklist),
    "design_checks_passed": counts["PASS_DESIGN_CHECK"],
    "blocked_source_controls": counts["BLOCKED_SOURCE_EVIDENCE"],
    "pending_implementation_controls": counts["PENDING_IMPLEMENTATION"],
    "prior_evidence_review_controls": counts["REVIEW_PRIOR_EVIDENCE"],
    "selected_accounts": len(candidate_ids),
    "calendar_origins": len(origins),
    "lag_origin_checks": lag_checks,
    "rolling_origin_checks": rolling_checks,
    "missingness_origin_checks": missingness_checks,
    "missing_money_checks": missing_money_checks,
    "availability_matches": availability_matches,
    "future_source_date_violations": future_source_violations,
    "production_controls_verified": 0,
    "point_in_time_verified": False,
    "actual_feature_pipeline_verified": False,
    "preprocessing_fit_verified": False,
    "final_test_previously_inspected": True,
    "untouched_holdout_verified": False,
    "historical_ar_ap_available": False,
    "ending_balance_target_approved": False,
    "feature_matrix_generated": False,
    "training_labels_generated": False,
    "model_trained": False,
    "g0_status": "PENDING",
    "g1_status": "PENDING",
    "training_authorized": False,
    "audit_status": "PASS",
    "leakage_control_status": "DRAFT_REVIEW_REQUIRED",
}]

report = f"""# ACC-AI-02 Leakage Design Audit

## 1. Scope

Design audit only, not production leakage certification.

## 2. Inventory

Accounts: {len(candidate_ids)}
Calendar origins: {len(origins)}

## 3. Lag Checks

Feature-origin checks: {lag_checks}

## 4. Rolling Checks

Feature-origin checks: {rolling_checks}

## 5. Missingness Checks

Feature-origin checks: {missingness_checks}
Blank monetary rows: {missing_money_checks}

## 6. Availability Reconciliation

Feature coverage matches: {availability_matches}/110

## 7. Future Date Checks

Future source date violations: {future_source_violations}

## 8. Control Status

Design checks passed: {counts["PASS_DESIGN_CHECK"]}
Blocked source controls: {counts["BLOCKED_SOURCE_EVIDENCE"]}
Pending implementation: {counts["PENDING_IMPLEMENTATION"]}
Prior evidence review: {counts["REVIEW_PRIOR_EVIDENCE"]}

## 9. Historical Availability

Posting and creation timestamps remain unverified.
Historical open AR/AP and external cutoff balance are blocked.

## 10. Final Test Exposure

Post-cutoff coverage has already been inspected.
Do not describe this pilot as an untouched holdout.
Any change informed by test evidence requires review.

## 11. Remaining Work

Audit actual feature computation, train-only preprocessing,
label boundaries and immutable split artifacts later.

## 12. Conclusion

Design audit PASS.
Production controls verified: 0.
G0 and G1 pending.
Training authorization FALSE.
"""

write_text(DOCS / "leakage_control_policy.md", policy)
write_csv(DOCS / "leakage_control_checklist.csv", checklist)
write_csv(DOCS / "leakage_audit_summary.csv", summary)
write_text(DOCS / "leakage_audit_report.md", report)

print("[PASS] Leakage control inventory: 15/15")
print("[PASS] Lag origin checks:", lag_checks)
print("[PASS] Rolling origin checks:", rolling_checks)
print("[PASS] Missingness origin checks:", missingness_checks)
print("[PASS] Availability matches:", availability_matches)
print("[PASS] Missing monetary rows:", missing_money_checks)
print("Future source date violations:", future_source_violations)
print("Production leakage certification: FALSE")
print("Training authorization: FALSE")