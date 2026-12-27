from pathlib import Path
from collections import Counter
from itertools import product
from datetime import date
import csv
import json
import re

ROOT = Path(__file__).resolve().parents[1]
DOCS = ROOT / "docs"
CONFIGS = ROOT / "configs"


def require(condition, message):
    if not condition:
        raise RuntimeError(message)


def read_csv(path):
    with path.open(encoding="utf-8-sig", newline="") as f:
        return list(csv.DictReader(f))


def read_json(path):
    return json.loads(path.read_text(encoding="utf-8-sig"))


def write_csv(path, rows):
    with path.open("x", encoding="utf-8", newline="") as f:
        writer = csv.DictWriter(f, fieldnames=list(rows[0]))
        writer.writeheader()
        writer.writerows(rows)


def false(value):
    return str(value).lower() == "false"


def main():
    config = read_json(CONFIGS / "experiment_design.json")
    search = read_json(CONFIGS / "model_search_space.json")
    spec = read_json(CONFIGS / "baseline_ablation_spec.json")

    targets = read_csv(DOCS / "forecast_target_registry.csv")
    methods = read_csv(DOCS / "experiment_method_registry.csv")
    matrix = read_csv(DOCS / "experiment_matrix.csv")
    feasibility = read_csv(DOCS / "experiment_feasibility_report.csv")

    folds = read_csv(DOCS / "temporal_split_calendar.csv")
    horizon = read_csv(DOCS / "horizon_eligibility_summary.csv")
    groups = read_csv(DOCS / "feature_group_summary.csv")

    method_ids = {"B1", "B2", "MAIN", "ABL1", "ABL2"}
    fold_ids = {"FOLD_1", "FOLD_2", "FOLD_3", "FINAL_TEST"}
    horizons = {4, 8, 12}

    require(len(targets) == 12, "Target count mismatch")
    require(len(methods) == 5, "Method count mismatch")
    require(len(matrix) == 60, "Matrix count mismatch")
    require(len(feasibility) == 60, "Feasibility count mismatch")

    expected_targets = set(product(
        {
            "inflow_actual",
            "outflow_actual",
            "net_cashflow",
            "ending_balance",
        },
        horizons,
    ))

    actual_targets = {
        (r["target_name"], int(r["horizon_weeks"]))
        for r in targets
    }

    require(
        actual_targets == expected_targets,
        "Target registry incomplete",
    )

    require(
        {r["method_id"] for r in methods} == method_ids,
        "Method registry incomplete",
    )

    require(
        set(spec["methods"]) == method_ids,
        "Method configuration incomplete",
    )

    expected_combinations = set(
        product(method_ids, fold_ids, horizons)
    )

    actual_combinations = {
        (
            r["method_id"],
            r["fold_id"],
            int(r["horizon_weeks"]),
        )
        for r in matrix
    }

    require(
        actual_combinations == expected_combinations,
        "Experiment combinations mismatch",
    )

    ids = {r["experiment_id"] for r in matrix}

    require(len(ids) == 60, "Duplicate experiment ID")

    feasible_index = {
        r["experiment_id"]: r for r in feasibility
    }

    require(
        len(feasible_index) == 60
        and set(feasible_index) == ids,
        "Feasibility experiment mismatch",
    )

    fold_index = {r["fold_id"]: r for r in folds}

    horizon_index = {
        (
            r["fold_id"],
            r["role"],
            int(r["horizon_weeks"]),
        ): r
        for r in horizon
    }

    require(len(horizon_index) == 24, "Horizon index mismatch")

    method_index = {r["method_id"]: r for r in methods}

    boundary_checks = 0
    coverage_checks = 0
    blocked_checks = 0
    zero_target_rows = 0

    for row in matrix:
        fold = fold_index[row["fold_id"]]
        method = method_index[row["method_id"]]
        h = int(row["horizon_weeks"])
        f = feasible_index[row["experiment_id"]]

        for field in (
            "train_end",
            "evaluation_start",
            "evaluation_end",
        ):
            require(
                row[field] == fold[field],
                "Fold boundary changed",
            )

        require(
            date.fromisoformat(row["train_end"])
            < date.fromisoformat(row["evaluation_start"]),
            "Train evaluation overlap",
        )

        require(
            row["target"] == method["target"],
            "Method target mismatch",
        )

        boundary_checks += 1

        train = horizon_index[(row["fold_id"], "TRAIN", h)]
        evaluation = horizon_index[
            (row["fold_id"], "EVALUATION", h)
        ]

        require(
            int(f["train_cashflow_window_upper_bound"])
            == int(train["complete_cashflow_windows"]),
            "Train coverage mismatch",
        )

        require(
            int(f["evaluation_cashflow_window_upper_bound"])
            == int(evaluation["complete_cashflow_windows"]),
            "Evaluation coverage mismatch",
        )

        require(
            int(f["evaluation_conditional_joint_windows"])
            == int(evaluation["conditional_joint_windows"]),
            "Joint coverage mismatch",
        )

        coverage_checks += 1

        blockers = set(f["blockers"].split("|"))

        require(
            len(blockers) == int(f["blocker_count"]),
            "Blocker count mismatch",
        )

        require(
            {"G0_PENDING", "G1_PENDING"} <= blockers,
            "Approval blocker missing",
        )

        if int(evaluation["complete_cashflow_windows"]) == 0:
            zero_target_rows += 1

            require(
                "NO_COMPLETE_EVALUATION_TARGET" in blockers,
                "Zero target blocker missing",
            )

        if row["method_id"] in ("B2", "MAIN", "ABL2"):
            require(
                "HISTORICAL_AR_AP_MISSING" in blockers,
                "AR/AP blocker missing",
            )

        if row["method_id"] in ("ABL1", "ABL2"):
            require(
                "FULL_MAIN_COMPARATOR_UNAVAILABLE" in blockers,
                "Ablation blocker missing",
            )

        require(
            row["execution_status"] == "NOT_AUTHORIZED"
            and false(row["training_executed"])
            and false(row["evaluation_executed"])
            and false(f["execution_authorized"])
            and false(f["training_authorized"])
            and int(f["verified_eligible_samples"]) == 0,
            "Unauthorized execution state",
        )

        blocked_checks += 1

    # Check feature counts independently from the group report.

    total_features = sum(
        int(r["feature_count"]) for r in groups
    )

    arap_features = sum(
        int(r["feature_count"])
        for r in groups
        if r["feature_group"].startswith("AR_AP_")
    )

    require(total_features == 110, "Feature inventory mismatch")
    require(arap_features == 35, "AR/AP inventory mismatch")

    require(
        spec["methods"]["ABL1"]["feature_count"]
        == total_features - arap_features
        == 75,
        "ABL1 feature count mismatch",
    )

    require(
        spec["methods"]["ABL1"]["reference_method"] == "MAIN"
        and spec["methods"]["ABL2"]["reference_method"] == "MAIN",
        "Ablation reference mismatch",
    )

    require(
        spec["methods"]["B1"]["seasonal_period_weeks"] == 52
        and spec["methods"]["B1"]["fallback_period_weeks"] == 4,
        "B1 seasonal configuration mismatch",
    )

    require(
        spec["methods"]["B2"]["recurring_expense_window_weeks"] == 4,
        "B2 recurring expense configuration mismatch",
    )

    require(
        config["forecast"]["weekly_steps"] == list(range(1, 13))
        and config["forecast"]["reporting_horizons"] == [4, 8, 12]
        and config["forecast"]["quantiles"] == [0.1, 0.5, 0.9],
        "Forecast configuration mismatch",
    )

    require(
        not config["forecast"]["marginal_quantile_subtraction_allowed"]
        and not config["forecast"]["marginal_quantile_summation_assumed_valid"],
        "Unsafe quantile aggregation",
    )

    require(
        search["objective"] == "quantile"
        and search["alpha"] == [0.1, 0.5, 0.9]
        and search["proposed_seeds"] == [42, 102, 2026]
        and search["best_parameters"] is None
        and not search["tuning_executed"],
        "Model search configuration mismatch",
    )

    for data in (config, search, spec):
        require(
            data["training_authorized"] is False,
            "Unexpected training authorization",
        )

    require(
        config["model"]["model_trained"] is False
        and config["model"]["final_model_selected"] is False
        and config["features"]["feature_matrix_generated"] is False
        and config["features"]["approved_features"] == 0
        and config["evaluation"]["test_tuning_allowed"] is False
        and config["evaluation"]["official_split_approved"] is False,
        "Unexpected model readiness",
    )

    for row in targets:
        require(
            false(row["target_approved"])
            and false(row["labels_generated"])
            and false(row["training_authorized"]),
            "Target incorrectly approved",
        )

    for row in methods:
        require(
            false(row["method_approved"])
            and false(row["experiment_executed"])
            and false(row["training_authorized"]),
            "Method incorrectly approved",
        )

    require(
        zero_target_rows == 10,
        "Zero-target matrix row count mismatch",
    )

    # Verify documentation structure.

    reports = {
        "model_experiment_design.md": 16,
        "baseline_design.md": 12,
        "ablation_design.md": 12,
    }

    for filename, expected in reports.items():
        text = (DOCS / filename).read_text(encoding="utf-8")

        count = len(re.findall(r"^## \d+\.", text, re.M))

        require(
            count == expected,
            f"Report section mismatch: {filename}",
        )

    summary = [{
        "selected_accounts": 20,
        "feature_registry_count": total_features,
        "ar_ap_features": arap_features,
        "abl1_remaining_design_features": 75,
        "approved_features": 0,
        "target_types": 4,
        "target_registry_rows": len(targets),
        "weekly_forecast_steps": 12,
        "reporting_horizons": 3,
        "quantiles": 3,
        "experiment_methods": len(methods),
        "baseline_methods": 2,
        "main_methods": 1,
        "ablation_methods": 2,
        "fold_configurations": 4,
        "experiment_matrix_rows": len(matrix),
        "feasibility_rows": len(feasibility),
        "fold_boundary_checks": boundary_checks,
        "coverage_crosschecks": coverage_checks,
        "blocker_checks": blocked_checks,
        "zero_target_experiment_rows": zero_target_rows,
        "authorized_experiments": 0,
        "executed_experiments": 0,
        "verified_eligible_samples": 0,
        "b1_eligibility_audited": False,
        "historical_open_ar_ap_available": False,
        "ending_balance_target_approved": False,
        "joint_uncertainty_method_approved": False,
        "point_in_time_verified": False,
        "feature_matrix_generated": False,
        "official_split_approved": False,
        "model_selected": False,
        "hyperparameter_tuning_executed": False,
        "model_trained": False,
        "baseline_scores_available": False,
        "ablation_scores_available": False,
        "official_protocol_modified": False,
        "official_manifest_created": False,
        "g0_status": "PENDING",
        "g1_status": "PENDING",
        "training_authorized": False,
        "audit_status": "PASS",
        "experiment_design_status": "DRAFT_REVIEW_REQUIRED",
    }]

    report = """# ACC-AI-02 Experiment Feasibility Report

## 1. Scope

Design audit only. No experiments executed.

## 2. Evidence

G8 horizon coverage and reproducibility evidence retained.

## 3. Target Inventory

Four target types and three reporting horizons.
Twelve target registry rows.

## 4. Method Inventory

B1, B2, MAIN, ABL1 and ABL2.

## 5. Experiment Matrix

Five methods, four folds and three horizons.
Sixty design combinations.

## 6. B1 Readiness

Potential seasonal naive pilot.
Exact seasonal reference eligibility remains unaudited.

## 7. B2 Readiness

Blocked by missing historical open AR/AP and settlements.

## 8. MAIN Readiness

Full model blocked by missing required inputs and approvals.

## 9. ABL1 Readiness

35 AR/AP features removed in design.
75 designed features remain.
Valid full-model comparison unavailable.

## 10. ABL2 Readiness

Direct net target has conditional pilot evidence.
Comparable MAIN net distribution is unavailable.

## 11. Evaluation Coverage

Final test cashflow windows: H4=37, H8=5, H12=0.
Conditional joint windows: H4=18, H8=1, H12=0.
These are not verified model-eligible samples.

## 12. Zero Target Combinations

FOLD_2 H12 and FINAL_TEST H12 have zero complete
cashflow target windows. Across five methods this
produces ten zero-target experiment design rows.

## 13. Fair Comparison

Common evaluation origins and comparable target
definitions are required. No final-test-driven tuning.

## 14. Uncertainty

Marginal quantile addition or subtraction does not
establish a valid cumulative or net quantile.
Joint uncertainty method approval remains pending.

## 15. Remaining Blockers

License, independent series, currency, point-in-time
availability, AR/AP, verified balances, feature approval,
official split approval and untouched holdout evidence.

## 16. Conclusion

Design audit PASS. Authorized experiments: zero.
G0 and G1 pending. Training authorization FALSE.
"""

    write_csv(DOCS / "experiment_design_summary.csv", summary)

    with (DOCS / "experiment_feasibility_report.md").open(
        "x", encoding="utf-8", newline="\n"
    ) as f:
        f.write(report)

    print("[PASS] Target combinations: 12/12")
    print("[PASS] Method configurations: 5/5")
    print("[PASS] Experiment combinations: 60/60")
    print("[PASS] Fold boundary checks:", boundary_checks)
    print("[PASS] Coverage crosschecks:", coverage_checks)
    print("[PASS] Blocker checks:", blocked_checks)
    print("[PASS] Zero-target experiment rows:", zero_target_rows)
    print("[PASS] ABL1 feature removal: 35")
    print("[PASS] ABL1 remaining design features: 75")
    print("[PASS] Unsafe quantile aggregation prohibited")
    print("[PASS] Report structures verified")
    print("Authorized experiments: 0")
    print("Executed experiments: 0")
    print("Training authorization: FALSE")


if __name__ == "__main__":
    main()