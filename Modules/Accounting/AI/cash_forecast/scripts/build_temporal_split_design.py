from pathlib import Path
from collections import defaultdict
from datetime import date, timedelta
import csv
import json

ROOT = Path(__file__).resolve().parents[1]
DOCS = ROOT / "docs"

SELECTION_CUTOFF = date(1998, 1, 25)
T = date(1998, 10, 4)
PILOT_END = date(1998, 12, 27)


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


def pct(a, b):
    return round(100 * a / b, 6) if b else ""


weekly = read_csv(
    ROOT / "data/processed/weekly_cashflow_candidates.csv"
)

candidates = read_csv(DOCS / "candidate_accounts.csv")
candidate_ids = {row["account_id"] for row in candidates}

leakage = read_csv(DOCS / "leakage_audit_summary.csv")[0]

require(leakage["audit_status"] == "PASS", "Leakage audit failed")
require(len(candidate_ids) == 20, "Candidate count mismatch")
require(len(weekly) == 4814, "Weekly inventory mismatch")

series = defaultdict(dict)

for row in weekly:
    account = row["account_id"]
    start = date.fromisoformat(row["week_start"])
    end = date.fromisoformat(row["week_end"])

    require(account in candidate_ids, "Unexpected account")
    require(start not in series[account], "Duplicate weekly key")
    require(start.weekday() == 0, "Invalid week start")
    require(end == start + timedelta(days=6), "Invalid week end")

    series[account][start] = {
        "end": end,
        "observed": flag(row["has_transaction"]),
        "boundary": flag(row["is_boundary_week"]),
    }

require(set(series) == candidate_ids, "Series inventory mismatch")

# T is the last pre-test Sunday.
# Three expanding validation folds of 12 weeks each.

folds = [
    ("FOLD_1", T - timedelta(weeks=36), "VALIDATION"),
    ("FOLD_2", T - timedelta(weeks=24), "VALIDATION"),
    ("FOLD_3", T - timedelta(weeks=12), "VALIDATION"),
    ("FINAL_TEST", T, "TEST"),
]

calendar = []

for fold_id, train_end, evaluation_type in folds:
    evaluation_start = train_end + timedelta(days=1)
    evaluation_end = train_end + timedelta(weeks=12)

    require(train_end.weekday() == 6, "Train end not Sunday")
    require(evaluation_start.weekday() == 0, "Invalid evaluation start")
    require(evaluation_end.weekday() == 6, "Invalid evaluation end")

    require(
        (evaluation_end - evaluation_start).days + 1 == 84,
        "Evaluation period not 12 weeks",
    )

    calendar.append({
        "fold_id": fold_id,
        "evaluation_type": evaluation_type,
        "train_start_policy": "ACCOUNT_FIRST_CALENDAR_WEEK",
        "train_end": train_end.isoformat(),
        "evaluation_start": evaluation_start.isoformat(),
        "evaluation_end": evaluation_end.isoformat(),
        "evaluation_weeks": 12,
        "expanding_window": True,
        "random_split": False,
        "split_approved": False,
        "training_authorized": False,
    })

require(
    date.fromisoformat(calendar[0]["train_end"]) == SELECTION_CUTOFF,
    "Selection cutoff mismatch",
)

require(
    date.fromisoformat(calendar[-1]["evaluation_end"]) == PILOT_END,
    "Pilot end mismatch",
)

for left, right in zip(calendar, calendar[1:]):
    require(
        date.fromisoformat(left["evaluation_end"])
        + timedelta(days=1)
        == date.fromisoformat(right["evaluation_start"]),
        "Evaluation overlap or gap",
    )

    require(
        left["evaluation_end"] == right["train_end"],
        "Expanding train boundary mismatch",
    )

coverage = []

for account in sorted(candidate_ids, key=int):
    weeks = series[account]
    starts = sorted(weeks)

    require(
        all(
            b - a == timedelta(days=7)
            for a, b in zip(starts, starts[1:])
        ),
        f"Calendar gap: {account}",
    )

    require(
        weeks[starts[-1]]["end"] == PILOT_END,
        f"Pilot end mismatch: {account}",
    )

    previous_train = set()

    for fold in calendar:
        train_end = date.fromisoformat(fold["train_end"])
        eval_start = date.fromisoformat(fold["evaluation_start"])
        eval_end = date.fromisoformat(fold["evaluation_end"])

        train = {
            start for start, row in weeks.items()
            if row["end"] <= train_end
        }

        evaluation = {
            start for start, row in weeks.items()
            if start >= eval_start and row["end"] <= eval_end
        }

        require(not train & evaluation, "Train/evaluation overlap")
        require(previous_train <= train, "Training window shrank")
        require(len(evaluation) == 12, "Evaluation calendar incomplete")
        require(len(train) >= 104, "Insufficient calendar history")

        previous_train = train

        train_observed = sum(
            weeks[start]["observed"] for start in train
        )

        train_nonboundary = sum(
            weeks[start]["observed"]
            and not weeks[start]["boundary"]
            for start in train
        )

        eval_observed = sum(
            weeks[start]["observed"] for start in evaluation
        )

        eval_nonboundary = sum(
            weeks[start]["observed"]
            and not weeks[start]["boundary"]
            for start in evaluation
        )

        coverage.append({
            "account_id": account,
            "fold_id": fold["fold_id"],
            "evaluation_type": fold["evaluation_type"],
            "train_start": min(train).isoformat(),
            "train_end": fold["train_end"],
            "evaluation_start": fold["evaluation_start"],
            "evaluation_end": fold["evaluation_end"],
            "train_calendar_weeks": len(train),
            "train_observed_weeks": train_observed,
            "train_nonboundary_observed_weeks": train_nonboundary,
            "train_observed_coverage_percent": pct(
                train_observed, len(train)
            ),
            "evaluation_calendar_weeks": len(evaluation),
            "evaluation_observed_weeks": eval_observed,
            "evaluation_nonboundary_observed_weeks": eval_nonboundary,
            "evaluation_observed_coverage_percent": pct(
                eval_observed, len(evaluation)
            ),
            "calendar_overlap_weeks": len(train & evaluation),
            "calendar_history_104_weeks": len(train) >= 104,
            "observed_history_104_weeks": train_observed >= 104,
            "target_window_eligibility_verified": False,
            "feature_eligibility_verified": False,
            "independent_series_verified": False,
            "split_approved": False,
            "training_authorized": False,
        })

require(len(coverage) == 80, "Account-fold inventory mismatch")

evaluation_rows = sum(
    row["evaluation_calendar_weeks"] for row in coverage
)

evaluation_observed = sum(
    row["evaluation_observed_weeks"] for row in coverage
)

require(evaluation_rows == 960, "Evaluation calendar mismatch")
require(evaluation_observed == 743, "Evaluation observed mismatch")

first_fold = [
    row for row in coverage if row["fold_id"] == "FOLD_1"
]

require(
    sum(row["train_calendar_weeks"] for row in first_fold) == 3854,
    "Pre-cutoff calendar mismatch",
)

require(
    sum(row["train_observed_weeks"] for row in first_fold) == 3263,
    "Pre-cutoff observed mismatch",
)

split_spec = {
    "task_code": "ACC-AI-02",
    "design_version": "0.1",
    "design_status": "DRAFT_REVIEW_REQUIRED",
    "strategy": "EXPANDING_WINDOW_ROLLING_ORIGIN",
    "week_definition": "MONDAY_SUNDAY",
    "selection_cutoff": SELECTION_CUTOFF.isoformat(),
    "last_pretest_week_end": T.isoformat(),
    "pilot_end": PILOT_END.isoformat(),
    "validation_folds": 3,
    "validation_weeks_per_fold": 12,
    "final_test_weeks": 12,
    "forecast_horizons": [4, 8, 12],
    "folds": calendar,
    "candidate_reselection_allowed": False,
    "random_split_allowed": False,
    "train_label_end_rule": "TARGET_END_LE_TRAIN_END",
    "evaluation_label_rule": "ALL_TARGET_WEEKS_INSIDE_EVALUATION",
    "historical_context_before_evaluation_allowed": True,
    "preprocessing_fit_scope": "TRAIN_ONLY",
    "post_cutoff_statistics_use": "FEASIBILITY_DESCRIPTION_ONLY",
    "final_test_previously_inspected": True,
    "untouched_holdout_verified": False,
    "horizon_eligibility_audited": False,
    "split_files_generated": False,
    "split_approved": False,
    "g0_status": "PENDING",
    "g1_status": "PENDING",
    "training_authorized": False,
}

summary = [{
    "selected_accounts": len(candidate_ids),
    "weekly_rows": len(weekly),
    "validation_folds": 3,
    "final_test_periods": 1,
    "calendar_design_rows": len(calendar),
    "account_fold_rows": len(coverage),
    "evaluation_calendar_rows": evaluation_rows,
    "evaluation_observed_rows": evaluation_observed,
    "evaluation_unobserved_rows": evaluation_rows - evaluation_observed,
    "calendar_overlap_violations": sum(
        row["calendar_overlap_weeks"] for row in coverage
    ),
    "expanding_window_checks_passed": len(coverage),
    "evaluation_period_checks_passed": len(coverage),
    "account_fold_calendar_history_104_weeks": sum(
        row["calendar_history_104_weeks"] for row in coverage
    ),
    "account_fold_observed_history_104_weeks": sum(
        row["observed_history_104_weeks"] for row in coverage
    ),
    "final_test_previously_inspected": True,
    "untouched_holdout_verified": False,
    "random_split_performed": False,
    "candidate_reselection_performed": False,
    "horizon_eligibility_audited": False,
    "feature_eligibility_verified": False,
    "split_files_generated": False,
    "training_labels_generated": False,
    "manifest_created": False,
    "official_split_approved": False,
    "official_dataset_requirements_satisfied": False,
    "model_trained": False,
    "g0_status": "PENDING",
    "g1_status": "PENDING",
    "training_authorized": False,
    "design_status": "DRAFT_REVIEW_REQUIRED",
    "audit_status": "PASS",
}]

document = """# ACC-AI-02 Temporal Split Design

## 1. Status

Provisional design for G8.1. No official split created.

## 2. Strategy

Three expanding-window validation folds and one final test.
No random splitting.

## 3. Selection Cutoff

1998-01-25. Keep the existing 20 selected accounts fixed.

## 4. Reference T

T is the last pre-test week end: 1998-10-04.

## 5. Fold 1

Train through 1998-01-25.
Validation: 1998-01-26 to 1998-04-19.

## 6. Fold 2

Train through 1998-04-19.
Validation: 1998-04-20 to 1998-07-12.

## 7. Fold 3

Train through 1998-07-12.
Validation: 1998-07-13 to 1998-10-04.

## 8. Final Test

Provisional final fit history through 1998-10-04.
Test: 1998-10-05 to 1998-12-27.
Final fit is not authorized at this stage.

## 9. Calendar History

Audit calendar and observed weeks separately.
Calendar length alone does not establish usable samples.

## 10. Target Boundaries

Training labels must end within training.
Evaluation target windows must remain within their period.
G8.2 will audit horizon-specific eligibility.

## 11. Historical Context

Evaluation features may use eligible history before evaluation.
Rolling-origin updates require a fixed evaluation policy.
No future actuals may enter a feature.

## 12. Final Test Isolation

Post-cutoff feasibility summaries have already been inspected.
No tuning or candidate reselection from test statistics.
Untouched holdout status cannot be claimed.

## 13. Existing Horizon Limitations

Prior G4/G5 reports show limited H4 and H8 coverage
and no complete H12 test windows under the current policy.
Calendar completeness is not target completeness.

## 14. Reproducibility

Retain calendar boundaries, account IDs and source hashes.
Official split artifacts and manifest belong to later G1 work.

## 15. Approval

G0 and G1 pending.
No split approval, training labels or model training.
"""

write_text(
    ROOT / "configs/temporal_split_spec.json",
    json.dumps(split_spec, indent=2) + "\n",
)

write_csv(DOCS / "temporal_split_calendar.csv", calendar)
write_csv(DOCS / "temporal_split_account_coverage.csv", coverage)
write_csv(DOCS / "temporal_split_summary.csv", summary)
write_text(DOCS / "temporal_split_design.md", document)

print("[PASS] Validation folds: 3/3")
print("[PASS] Final test calendar: 12 weeks")
print("[PASS] Account-fold checks: 80/80")
print("[PASS] Expanding window checks: 80/80")
print("[PASS] Evaluation calendar rows: 960/960")
print("Calendar overlap violations: 0")
print("Official split approved: FALSE")
print("Training authorization: FALSE")