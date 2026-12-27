from pathlib import Path
from collections import defaultdict
from datetime import date, timedelta
from decimal import Decimal
import csv
import hashlib
import json

ROOT = Path(__file__).resolve().parents[1]
DOCS = ROOT / "docs"
HORIZONS = (4, 8, 12)
WEEK = timedelta(days=7)


def require(condition, message):
    if not condition:
        raise RuntimeError(message)


def read_csv(path):
    with path.open(encoding="utf-8-sig", newline="") as f:
        return list(csv.DictReader(f))


def write_csv(path, rows):
    require(bool(rows), f"Empty output: {path}")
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


def pct(a, b):
    return round(100 * a / b, 6) if b else ""


def digest(rows):
    payload = json.dumps(
        rows, sort_keys=True, separators=(",", ":")
    ).encode("utf-8")
    return hashlib.sha256(payload).hexdigest()


def load_inputs():
    cash = read_csv(
        ROOT / "data/processed/weekly_cashflow_candidates.csv"
    )

    balance = read_csv(
        ROOT / "data/processed/weekly_balance_candidates.csv"
    )

    candidates = read_csv(DOCS / "candidate_accounts.csv")
    folds = read_csv(DOCS / "temporal_split_calendar.csv")

    ids = sorted(
        {row["account_id"] for row in candidates},
        key=int,
    )

    require(len(ids) == 20, "Account inventory mismatch")
    require(len(cash) == 4814, "Cashflow inventory mismatch")
    require(len(balance) == 4814, "Balance inventory mismatch")
    require(len(folds) == 4, "Fold inventory mismatch")

    series = defaultdict(dict)
    balance_map = {}

    for row in balance:
        key = (
            row["account_id"],
            date.fromisoformat(row["week_start"]),
        )

        require(key not in balance_map, "Duplicate balance key")
        balance_map[key] = row

    for row in cash:
        account = row["account_id"]
        start = date.fromisoformat(row["week_start"])
        end = date.fromisoformat(row["week_end"])

        require(account in ids, "Unexpected account")
        require(start.weekday() == 0, "Invalid Monday")
        require(end == start + timedelta(days=6), "Invalid Sunday")
        require(start not in series[account], "Duplicate cash key")

        key = (account, start)
        require(key in balance_map, "Missing balance key")

        b = balance_map[key]

        observed = flag(row["has_transaction"])
        boundary = flag(row["is_boundary_week"])

        require(
            flag(b["is_boundary_week"]) == boundary,
            "Cash and balance boundary mismatch",
        )

        require(
            b["week_end"] == row["week_end"],
            "Cash and balance date mismatch",
        )

        if not observed:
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

        cash_ok = observed and not boundary
        balance_ok = flag(b["conditional_balance_available"])

        if balance_ok:
            require(cash_ok, "Balance marked usable on invalid week")
            require(
                flag(b["weekly_equation_verified"]),
                "Balance equation not verified",
            )

        series[account][start] = {
            "cash_ok": cash_ok,
            "balance_ok": balance_ok,
            "end": end,
            "net": row["net_cashflow"],
            "opening": b["observed_opening_balance_candidate"],
            "closing": b["observed_closing_balance_candidate"],
            "segment": b["chain_origin_date"],
        }

    require(set(series) == set(ids), "Series inventory mismatch")

    for account in ids:
        dates = sorted(series[account])

        require(
            all(
                b - a == WEEK
                for a, b in zip(dates, dates[1:])
            ),
            f"Calendar gap: {account}",
        )

    return ids, folds, series


def linked(left, right):
    if not left or not right:
        return False

    if not left["balance_ok"] or not right["balance_ok"]:
        return False

    return (
        bool(left["segment"])
        and left["segment"] == right["segment"]
        and Decimal(left["closing"]) == Decimal(right["opening"])
    )


def calculate(ids, folds, series):
    result = []
    boundary_violations = 0
    evaluated_windows = 0

    for fold in folds:
        train_end = date.fromisoformat(fold["train_end"])
        eval_start = date.fromisoformat(fold["evaluation_start"])
        eval_end = date.fromisoformat(fold["evaluation_end"])

        for account in ids:
            weeks = series[account]

            periods = (
                (
                    "TRAIN",
                    min(weeks),
                    train_end,
                ),
                (
                    "EVALUATION",
                    eval_start,
                    eval_end,
                ),
            )

            for role, period_start, period_end in periods:
                dates = sorted(
                    day for day, row in weeks.items()
                    if day >= period_start
                    and row["end"] <= period_end
                )

                if role == "EVALUATION":
                    require(
                        len(dates) == 12,
                        "Evaluation calendar not 12 weeks",
                    )

                for horizon in HORIZONS:
                    possible = max(0, len(dates) - horizon + 1)
                    cash_count = 0
                    balance_count = 0
                    continuous_count = 0
                    joint_count = 0
                    history_origin_count = 0
                    joint_without_history = 0

                    for i in range(possible):
                        target_dates = dates[i:i + horizon]
                        target_start = target_dates[0]
                        target_end = weeks[target_dates[-1]]["end"]
                        origin = target_start - WEEK

                        evaluated_windows += 1

                        valid_boundary = (
                            target_start >= period_start
                            and target_end <= period_end
                            and origin + timedelta(days=6)
                            < target_start
                        )

                        if role == "TRAIN":
                            valid_boundary = (
                                valid_boundary
                                and target_end <= train_end
                            )

                        if not valid_boundary:
                            boundary_violations += 1

                        require(
                            valid_boundary,
                            "Target boundary violation",
                        )

                        require(
                            all(
                                b - a == WEEK
                                for a, b in zip(
                                    target_dates,
                                    target_dates[1:],
                                )
                            ),
                            "Noncontiguous target",
                        )

                        target = [weeks[d] for d in target_dates]

                        cash_ok = all(r["cash_ok"] for r in target)
                        balance_ok = all(
                            r["balance_ok"] for r in target
                        )

                        continuous = (
                            balance_ok
                            and all(
                                linked(a, b)
                                for a, b in zip(
                                    target, target[1:]
                                )
                            )
                        )

                        prior = weeks.get(origin)

                        cash_count += int(cash_ok)
                        balance_count += int(balance_ok)
                        continuous_count += int(continuous)

                        if prior is not None:
                            history_origin_count += 1

                        if cash_ok and continuous:
                            joint_without_history += 1

                            if linked(prior, target[0]):
                                opening = Decimal(prior["closing"])
                                ending = Decimal(target[-1]["closing"])

                                net = sum(
                                    (Decimal(r["net"]) for r in target),
                                    Decimal(0),
                                )

                                require(
                                    ending - opening == net,
                                    "Cumulative balance mismatch",
                                )

                                joint_count += 1

                    require(
                        0 <= joint_count <= continuous_count
                        <= balance_count <= possible,
                        "Balance count hierarchy mismatch",
                    )

                    require(
                        joint_count <= cash_count <= possible,
                        "Cashflow count hierarchy mismatch",
                    )

                    result.append({
                        "fold_id": fold["fold_id"],
                        "role": role,
                        "account_id": account,
                        "horizon_weeks": horizon,
                        "period_start": period_start.isoformat(),
                        "period_end": period_end.isoformat(),
                        "calendar_weeks": len(dates),
                        "possible_target_windows": possible,
                        "windows_with_prior_calendar_week":
                            history_origin_count,
                        "complete_cashflow_windows": cash_count,
                        "complete_balance_windows": balance_count,
                        "continuous_balance_windows": continuous_count,
                        "joint_without_origin_balance":
                            joint_without_history,
                        "conditional_joint_windows": joint_count,
                        "cashflow_coverage_percent":
                            pct(cash_count, possible),
                        "joint_coverage_percent":
                            pct(joint_count, possible),
                        "verified_target_windows": 0,
                        "feature_eligibility_verified": False,
                        "split_approved": False,
                        "training_authorized": False,
                    })

    require(len(result) == 480, "Account-fold-role-horizon mismatch")

    return result, evaluated_windows, boundary_violations


def summarize(rows):
    groups = defaultdict(list)

    for row in rows:
        key = (
            row["fold_id"],
            row["role"],
            row["horizon_weeks"],
        )
        groups[key].append(row)

    summary = []

    for (fold, role, horizon), group in groups.items():
        possible = sum(
            r["possible_target_windows"] for r in group
        )

        cash = sum(
            r["complete_cashflow_windows"] for r in group
        )

        joint = sum(
            r["conditional_joint_windows"] for r in group
        )

        summary.append({
            "fold_id": fold,
            "role": role,
            "horizon_weeks": horizon,
            "accounts": len(group),
            "possible_target_windows": possible,
            "cashflow_accounts": sum(
                r["complete_cashflow_windows"] > 0
                for r in group
            ),
            "balance_accounts": sum(
                r["complete_balance_windows"] > 0
                for r in group
            ),
            "joint_accounts": sum(
                r["conditional_joint_windows"] > 0
                for r in group
            ),
            "complete_cashflow_windows": cash,
            "conditional_joint_windows": joint,
            "cashflow_coverage_percent": pct(cash, possible),
            "joint_coverage_percent": pct(joint, possible),
            "verified_target_windows": 0,
            "training_authorized": False,
        })

    require(len(summary) == 24, "Summary group mismatch")
    return summary


def crosscheck_g4(rows, folds):
    previous = read_csv(
        DOCS / "weekly_cashflow_horizon_coverage.csv"
    )

    require(len(previous) == 300, "G4 horizon inventory mismatch")

    # Match the four evaluation periods by their existing labels.
    aliases = {
        "FOLD_1": (
            "VALIDATION_1_PROVISIONAL",
            "VAL_1",
            "VALIDATION_1",
        ),
        "FOLD_2": (
            "VALIDATION_2_PROVISIONAL",
            "VAL_2",
            "VALIDATION_2",
        ),
        "FOLD_3": (
            "VALIDATION_3_PROVISIONAL",
            "VAL_3",
            "VALIDATION_3",
        ),
        "FINAL_TEST": (
            "FINAL_TEST_PROVISIONAL",
            "FINAL_TEST",
        ),
    }

    index = {}

    for row in previous:
        key = (
            row["account_id"],
            row["period"],
            int(row["horizon_weeks"]),
        )

        require(key not in index, "Duplicate G4 horizon key")
        index[key] = row

    matches = 0

    for row in rows:
        if row["role"] != "EVALUATION":
            continue

        found = [
            index[
                (
                    row["account_id"],
                    label,
                    row["horizon_weeks"],
                )
            ]
            for label in aliases[row["fold_id"]]
            if (
                row["account_id"],
                label,
                row["horizon_weeks"],
            ) in index
        ]

        require(len(found) == 1, "G4 period label mismatch")

        old = found[0]

        require(
            int(old["possible_target_windows"])
            == row["possible_target_windows"],
            "G4 possible-window mismatch",
        )

        require(
            int(old["complete_target_windows"])
            == row["complete_cashflow_windows"],
            "G4 cashflow-window mismatch",
        )

        matches += 1

    require(matches == 240, "G4 crosscheck count mismatch")
    return matches


def main():
    ids, folds, series = load_inputs()

    rows, checks, violations = calculate(ids, folds, series)
    summary = summarize(rows)
    g4_matches = crosscheck_g4(rows, folds)

    evaluation = [
        r for r in rows if r["role"] == "EVALUATION"
    ]

    require(
        sum(r["possible_target_windows"] for r in evaluation)
        == 1200,
        "Evaluation window inventory mismatch",
    )

    expected = {
        4: (11, 37, 6, 18),
        8: (2, 5, 1, 1),
        12: (0, 0, 0, 0),
    }

    final_matches = 0

    for row in summary:
        if (
            row["fold_id"] == "FINAL_TEST"
            and row["role"] == "EVALUATION"
        ):
            actual = (
                row["cashflow_accounts"],
                row["complete_cashflow_windows"],
                row["joint_accounts"],
                row["conditional_joint_windows"],
            )

            require(
                actual == expected[row["horizon_weeks"]],
                f"Prior final test mismatch: {actual}",
            )

            final_matches += 1

    require(final_matches == 3, "Final test crosscheck mismatch")

    second, checks2, violations2 = calculate(ids, folds, series)

    require(
        rows == second
        and checks == checks2
        and violations == violations2,
        "Deterministic replay mismatch",
    )

    require(violations == 0, "Boundary violation found")

    audit = [{
        "selected_accounts": len(ids),
        "folds": len(folds),
        "account_fold_role_horizon_rows": len(rows),
        "summary_rows": len(summary),
        "target_windows_checked": checks,
        "evaluation_possible_windows": 1200,
        "target_boundary_violations": violations,
        "g4_evaluation_crosschecks": g4_matches,
        "prior_final_test_crosschecks": final_matches,
        "deterministic_replay_passed": True,
        "canonical_result_sha256": digest(rows),
        "verified_target_windows": 0,
        "actual_feature_eligibility_verified": False,
        "point_in_time_verified": False,
        "ending_balance_target_approved": False,
        "official_split_approved": False,
        "split_files_generated": False,
        "training_labels_generated": False,
        "candidate_reselection_performed": False,
        "missing_money_imputed": False,
        "model_trained": False,
        "g0_status": "PENDING",
        "g1_status": "PENDING",
        "training_authorized": False,
        "audit_status": "PASS",
        "eligibility_status": "CONDITIONAL_PILOT_ONLY",
    }]

    report = f"""# ACC-AI-02 Horizon Eligibility Audit

## 1. Scope

Conditional feasibility only. No training labels created.

## 2. Inventory

20 accounts, four folds, two roles, three horizons.
Account-fold-role-horizon rows: {len(rows)}.

## 3. Boundary Policy

All target weeks must lie inside their assigned period.
Training targets must end by the fold training cutoff.

## 4. Evaluation Windows

1200 possible evaluation windows before quality filtering.

## 5. Cashflow Eligibility

Every target week must be observed and nonboundary.

## 6. Balance Eligibility

Use conditional internally reconstructed balances only.
Require continuous segments and matching balance links.

## 7. Forecast Origin

Joint windows require the immediately preceding
conditional balance and an exact cumulative equation.

## 8. Crosschecks

G4 evaluation comparisons: {g4_matches}/240.
Prior final test aggregate comparisons: {final_matches}/3.

## 9. Boundary Audit

Target windows checked: {checks}.
Boundary violations: {violations}.

## 10. Final Test Limitation

H4 cashflow: 37 windows across 11 accounts.
H8 cashflow: 5 windows across 2 accounts.
H12 cashflow: zero windows.
Conditional joint windows: H4=18, H8=1, H12=0.

## 11. Feature Eligibility

Feature values and historical availability remain unverified.
Calendar and target coverage do not establish trainability.

## 12. Determinism

Repeated calculation on the same inputs matched exactly.
Canonical result SHA256: {digest(rows)}.

## 13. Test Exposure

Pilot test coverage was previously inspected.
No test-driven tuning or candidate reselection permitted.

## 14. Approval

Official split approval FALSE.
Verified target windows: zero.
G0 and G1 pending. Training authorization FALSE.
"""

    write_csv(DOCS / "horizon_eligibility_by_fold.csv", rows)
    write_csv(DOCS / "horizon_eligibility_summary.csv", summary)
    write_csv(DOCS / "horizon_boundary_audit_summary.csv", audit)

    with (DOCS / "horizon_eligibility_report.md").open(
        "x", encoding="utf-8", newline="\n"
    ) as f:
        f.write(report)

    print("[PASS] Account-fold-role-horizon rows: 480/480")
    print("[PASS] Summary rows: 24/24")
    print("[PASS] Evaluation possible windows: 1200/1200")
    print("[PASS] G4 crosschecks: 240/240")
    print("[PASS] Prior final test crosschecks: 3/3")
    print("[PASS] Deterministic calculation replay")
    print("Target windows checked:", checks)
    print("Target boundary violations:", violations)
    print("Training authorization: FALSE")


if __name__ == "__main__":
    main()