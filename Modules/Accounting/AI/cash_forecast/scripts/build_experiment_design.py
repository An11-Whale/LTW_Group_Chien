from pathlib import Path
from collections import Counter
import csv
import json
import re

ROOT = Path(__file__).resolve().parents[1]
DOCS = ROOT / "docs"
CONFIGS = ROOT / "configs"

HORIZONS = (4, 8, 12)
QUANTILES = (0.1, 0.5, 0.9)
METHODS = ("B1", "B2", "MAIN", "ABL1", "ABL2")


def require(condition, message):
    if not condition:
        raise RuntimeError(message)


def read_csv(path):
    with path.open(encoding="utf-8-sig", newline="") as f:
        return list(csv.DictReader(f))


def write_csv(path, rows):
    require(bool(rows), f"Empty output: {path}")

    with path.open("x", encoding="utf-8", newline="") as f:
        writer = csv.DictWriter(
            f, fieldnames=list(rows[0])
        )
        writer.writeheader()
        writer.writerows(rows)


def write_text(path, text):
    with path.open("x", encoding="utf-8", newline="\n") as f:
        f.write(text)


def write_json(path, data):
    write_text(
        path,
        json.dumps(data, indent=2, ensure_ascii=False) + "\n",
    )


def write_report(path, title, sections):
    content = [f"# {title}\n"]

    for i, (heading, body) in enumerate(sections, 1):
        content.append(f"\n## {i}. {heading}\n\n{body}\n")

    write_text(path, "".join(content))


def load_inputs():
    protocol = (
        ROOT / "experiment_protocol.md"
    ).read_text(encoding="utf-8-sig")

    # Map internal experiment IDs to official protocol IDs.
    official_method_ids = {
        "B1": "B1_SeasonalNaive",
        "B2": "B2_DueDateSchedule",
        "ABL1": "ABL-01",
        "ABL2": "ABL-02",
        "LightGBM": "LightGBM",
    }

    for token, official_token in official_method_ids.items():
        require(
            re.search(
                rf"(?<!\w){re.escape(official_token)}(?!\w)",
                protocol,
                re.IGNORECASE,
            ) is not None,
            f"Official protocol token missing: {official_token} (internal ID: {token})",
        )

    features = read_csv(DOCS / "feature_registry.csv")
    groups = read_csv(DOCS / "feature_group_summary.csv")
    folds = read_csv(DOCS / "temporal_split_calendar.csv")
    horizon = read_csv(DOCS / "horizon_eligibility_summary.csv")
    candidates = read_csv(DOCS / "candidate_accounts.csv")

    require(len(features) == 110, "Feature count mismatch")
    require(len(groups) == 9, "Feature group count mismatch")
    require(len(folds) == 4, "Fold count mismatch")
    require(len(horizon) == 24, "Horizon count mismatch")
    require(len(candidates) == 20, "Candidate count mismatch")

    group_counts = {
        r["feature_group"]: int(r["feature_count"])
        for r in groups
    }

    expected = {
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

    require(group_counts == expected, "Feature groups changed")

    names = [r["feature_name"] for r in features]
    require(len(set(names)) == 110, "Duplicate features")

    arap = sum(
        count for group, count in group_counts.items()
        if group.startswith("AR_AP_")
    )

    require(arap == 35, "AR/AP feature count mismatch")

    require(
        {r["fold_id"] for r in folds}
        == {"FOLD_1", "FOLD_2", "FOLD_3", "FINAL_TEST"},
        "Unexpected fold IDs",
    )

    index = {}

    for row in horizon:
        key = (
            row["fold_id"],
            row["role"],
            int(row["horizon_weeks"]),
        )

        require(key not in index, "Duplicate horizon key")
        index[key] = row

    expected_test = {
        4: (37, 18),
        8: (5, 1),
        12: (0, 0),
    }

    for h, expected_counts in expected_test.items():
        row = index[("FINAL_TEST", "EVALUATION", h)]

        actual = (
            int(row["complete_cashflow_windows"]),
            int(row["conditional_joint_windows"]),
        )

        require(
            actual == expected_counts,
            "Final test evidence mismatch",
        )

    return features, group_counts, folds, index, candidates


def main():
    features, groups, folds, horizon, candidates = load_inputs()

    # ----------------------------------------
    # TARGET REGISTRY
    # ----------------------------------------

    targets = []

    definitions = (
        ("inflow_actual", "PRIMARY", "NONNEGATIVE"),
        ("outflow_actual", "PRIMARY", "NONNEGATIVE"),
        ("net_cashflow", "ABLATION", "SIGNED"),
        ("ending_balance", "REQUIRED_OUTPUT", "SIGNED"),
    )

    for target, role, domain in definitions:
        for h in HORIZONS:
            if target == "ending_balance":
                aggregation = "ORIGIN_BALANCE_PLUS_CUMULATIVE_NET"
                status = "BLOCKED_VERIFIED_BALANCE"
            elif target == "net_cashflow":
                aggregation = "SUM_INFLOW_MINUS_OUTFLOW"
                status = "CONDITIONAL_PILOT_ONLY"
            else:
                aggregation = "SUM_WEEKLY_ACTUALS"
                status = "CONDITIONAL_PILOT_ONLY"

            targets.append({
                "target_name": target,
                "target_role": role,
                "horizon_weeks": h,
                "money_domain": domain,
                "aggregation": aggregation,
                "requires_complete_target_window": True,
                "requires_verified_origin_balance":
                    target == "ending_balance",
                "quantiles": "0.1|0.5|0.9",
                "status": status,
                "target_approved": False,
                "labels_generated": False,
                "training_authorized": False,
            })

    # ----------------------------------------
    # EXPERIMENT CONFIGURATION
    # ----------------------------------------

    experiment = {
        "task_code": "ACC-AI-02",
        "business_flow": "ACC-MF-07",
        "integration_flow": "MF-05",
        "design_version": "0.1",
        "status": "DRAFT_REVIEW_REQUIRED",
        "official_protocol": "experiment_protocol.md",
        "dataset": {
            "name": "Berka",
            "scope": "CONDITIONAL_PILOT_ONLY",
            "selected_accounts": 20,
            "account_is_entity_proxy": True,
            "license_cleared": False,
            "independent_series_verified": False,
            "currency_verified": False,
            "historical_open_ar_ap_available": False,
            "point_in_time_verified": False,
        },
        "forecast": {
            "frequency": "WEEKLY",
            "weekly_steps": list(range(1, 13)),
            "reporting_horizons": list(HORIZONS),
            "quantiles": list(QUANTILES),
            "primary_targets": [
                "inflow_actual",
                "outflow_actual",
            ],
            "required_derived_output": "ending_balance",
            "ablation_target": "net_cashflow",
            "quantile_crossing_allowed": False,
            "nonnegative_flow_required": True,
            "joint_uncertainty_method_approved": False,
            "marginal_quantile_subtraction_allowed": False,
            "marginal_quantile_summation_assumed_valid": False,
        },
        "model": {
            "preferred_candidate": "LightGBM Quantile Regression",
            "alternative_candidate":
                "PyTorch Multi-Horizon Quantile Forecaster",
            "weekly_step_strategy":
                "PROPOSED_DIRECT_STEP_SPECIFIC_MODELS",
            "final_model_selected": False,
            "model_trained": False,
        },
        "features": {
            "registry_count": 110,
            "ar_ap_count": 35,
            "without_ar_ap_count": 75,
            "approved_features": 0,
            "feature_matrix_generated": False,
        },
        "evaluation": {
            "folds": folds,
            "validation_folds": 3,
            "final_test_weeks": 12,
            "final_test_previously_inspected": True,
            "untouched_holdout_verified": False,
            "random_split_allowed": False,
            "test_tuning_allowed": False,
            "fit_scope": "TRAIN_ONLY",
            "common_evaluation_origins_required": True,
            "official_split_approved": False,
        },
        "output": {
            "statuses": ["proposed", "abstained"],
            "human_review_required": True,
            "ledger_write_allowed": False,
            "production_integration_implemented": False,
        },
        "g0_status": "PENDING",
        "g1_status": "PENDING",
        "training_authorized": False,
    }

    search_space = {
        "status": "PROPOSED_NOT_TUNED",
        "library": "LightGBM",
        "objective": "quantile",
        "alpha": list(QUANTILES),
        "device_type": "cpu",
        "search_candidates": {
            "learning_rate": [0.01, 0.03, 0.05, 0.1],
            "num_leaves": [7, 15, 31],
            "max_depth": [3, 5, 7],
            "min_child_samples": [10, 20, 50],
            "n_estimators": [100, 300, 500],
            "reg_alpha": [0, 0.1, 1],
            "reg_lambda": [0, 0.1, 1],
        },
        "proposed_seeds": [42, 102, 2026],
        "constraints": [
            "num_leaves <= 2 ** max_depth",
            "Fit preprocessing on training data only",
            "Tune using validation folds only",
            "Use no final test scores for model selection",
            "Use comparable origins across methods",
        ],
        "search_strategy": "BOUNDED_SEARCH_PROPOSED",
        "trial_budget_approved": False,
        "early_stopping_policy_approved": False,
        "cpu_benchmark_completed": False,
        "best_parameters": None,
        "tuning_executed": False,
        "training_authorized": False,
    }

    # ----------------------------------------
    # BASELINE AND ABLATION SPECIFICATION
    # ----------------------------------------

    methods = {
        "B1": {
            "name": "Seasonal Naive",
            "family": "BASELINE",
            "target": "INFLOW_OUTFLOW",
            "ar_ap_required": False,
            "feature_count": None,
            "seasonal_period_weeks": 52,
            "fallback_period_weeks": 4,
            "fallback_strategy": "RECURSIVE_SEASONAL_REPEAT",
            "fallback_requires_observed_history": True,
            "missing_history_policy": "ABSTAIN_NO_ZERO_FILL",
            "interval_method":
                "TRAIN_OR_VALIDATION_RESIDUAL_METHOD_PENDING",
            "status": "POTENTIAL_NOT_EVALUATED",
            "blocker":
                "Exact seasonal reference availability not audited",
        },
        "B2": {
            "name": "AR/AP Due Schedule",
            "family": "BASELINE",
            "target": "INFLOW_OUTFLOW",
            "ar_ap_required": True,
            "feature_count": None,
            "collection_ratio_scope": "PAST_KNOWN_SETTLEMENTS_ONLY",
            "recurring_expense_window_weeks": 4,
            "prevent_ap_double_counting": True,
            "interval_method": "PENDING_DESIGN",
            "status": "BLOCKED_HISTORICAL_AR_AP",
            "blocker":
                "Historical open AR/AP and settlement data missing",
        },
        "MAIN": {
            "name": "LightGBM Quantile Regression",
            "family": "MAIN",
            "target": "INFLOW_OUTFLOW",
            "ar_ap_required": True,
            "feature_count": 110,
            "quantiles": list(QUANTILES),
            "status": "BLOCKED_FULL_MODEL",
            "blocker":
                "Required AR/AP and approved balance inputs missing",
        },
        "ABL1": {
            "name": "Remove AR/AP",
            "family": "ABLATION",
            "target": "INFLOW_OUTFLOW",
            "ar_ap_required": False,
            "feature_count": 75,
            "removed_feature_groups": [
                "AR_AP_DUE",
                "AR_AP_AGING",
                "AR_AP_BEHAVIOR",
            ],
            "removed_feature_count": 35,
            "reference_method": "MAIN",
            "status": "BLOCKED_VALID_COMPARISON",
            "blocker":
                "Full MAIN unavailable; AR/AP contribution unmeasurable",
        },
        "ABL2": {
            "name": "Direct Net Quantile Forecast",
            "family": "ABLATION",
            "target": "NET_CASHFLOW",
            "ar_ap_required": True,
            "feature_count": 110,
            "reference_method": "MAIN",
            "quantiles": list(QUANTILES),
            "status": "BLOCKED_VALID_COMPARISON",
            "blocker":
                "Comparable MAIN feature set and net distribution missing",
        },
    }

    baseline_spec = {
        "status": "DRAFT_REVIEW_REQUIRED",
        "methods": methods,
        "comparison_rules": {
            "same_dataset_version": True,
            "same_candidate_accounts": True,
            "same_fold_boundaries": True,
            "same_evaluation_origins": True,
            "same_target_definition": True,
            "same_tuning_budget_where_applicable": True,
            "same_seed_policy_where_applicable": True,
            "report_method_specific_abstention": True,
            "report_common_origin_coverage": True,
            "allow_cross_dataset_merge": False,
            "allow_synthetic_ar_ap": False,
            "allow_test_driven_reselection": False,
        },
        "b1_eligibility_audited": False,
        "baseline_scores_available": False,
        "ablation_scores_available": False,
        "training_authorized": False,
    }

    registry = []

    for method_id in METHODS:
        m = methods[method_id]

        registry.append({
            "method_id": method_id,
            "method_name": m["name"],
            "family": m["family"],
            "target": m["target"],
            "ar_ap_required": m["ar_ap_required"],
            "design_feature_count":
                "" if m["feature_count"] is None
                else m["feature_count"],
            "status": m["status"],
            "blocker": m["blocker"],
            "method_approved": False,
            "experiment_executed": False,
            "training_authorized": False,
        })

    # ----------------------------------------
    # EXPERIMENT MATRIX
    # ----------------------------------------

    matrix = []
    feasibility = []

    for method_id in METHODS:
        method = methods[method_id]

        for fold in folds:
            fold_id = fold["fold_id"]

            for h in HORIZONS:
                train = horizon[(fold_id, "TRAIN", h)]
                evaluation = horizon[(fold_id, "EVALUATION", h)]

                experiment_id = f"{method_id}-{fold_id}-H{h:02d}"

                train_cash = int(
                    train["complete_cashflow_windows"]
                )

                eval_cash = int(
                    evaluation["complete_cashflow_windows"]
                )

                eval_joint = int(
                    evaluation["conditional_joint_windows"]
                )

                blockers = [
                    "G0_PENDING",
                    "G1_PENDING",
                    "SOURCE_LICENSE_PENDING",
                    "POINT_IN_TIME_UNVERIFIED",
                    "INDEPENDENT_SERIES_UNVERIFIED",
                    "FEATURE_ELIGIBILITY_UNVERIFIED",
                    "OFFICIAL_SPLIT_UNAPPROVED",
                ]

                if method["ar_ap_required"]:
                    blockers.append("HISTORICAL_AR_AP_MISSING")

                if method_id == "B1":
                    blockers.append(
                        "SEASONAL_REFERENCE_ELIGIBILITY_UNAUDITED"
                    )

                if method_id in ("MAIN", "ABL1", "ABL2"):
                    blockers.append("FEATURE_SET_UNAPPROVED")

                if method_id in ("ABL1", "ABL2"):
                    blockers.append("FULL_MAIN_COMPARATOR_UNAVAILABLE")

                if eval_cash == 0:
                    blockers.append("NO_COMPLETE_EVALUATION_TARGET")

                if eval_joint == 0:
                    blockers.append("NO_CONDITIONAL_JOINT_WINDOW")

                if fold_id == "FINAL_TEST":
                    blockers.append("UNTOUCHED_HOLDOUT_UNVERIFIED")

                matrix.append({
                    "experiment_id": experiment_id,
                    "method_id": method_id,
                    "fold_id": fold_id,
                    "horizon_weeks": h,
                    "target": method["target"],
                    "train_end": fold["train_end"],
                    "evaluation_start": fold["evaluation_start"],
                    "evaluation_end": fold["evaluation_end"],
                    "design_status": "DRAFT_REVIEW_REQUIRED",
                    "execution_status": "NOT_AUTHORIZED",
                    "training_executed": False,
                    "evaluation_executed": False,
                })

                feasibility.append({
                    "experiment_id": experiment_id,
                    "method_id": method_id,
                    "fold_id": fold_id,
                    "horizon_weeks": h,
                    "train_cashflow_window_upper_bound": train_cash,
                    "evaluation_cashflow_window_upper_bound": eval_cash,
                    "evaluation_conditional_joint_windows": eval_joint,
                    "verified_eligible_samples": 0,
                    "method_specific_eligibility_audited": False,
                    "method_status": method["status"],
                    "blocker_count": len(blockers),
                    "blockers": "|".join(blockers),
                    "execution_authorized": False,
                    "training_authorized": False,
                })

    require(len(targets) == 12, "Target registry mismatch")
    require(len(registry) == 5, "Method registry mismatch")
    require(len(matrix) == 60, "Experiment matrix mismatch")
    require(len(feasibility) == 60, "Feasibility matrix mismatch")

    require(
        len({r["experiment_id"] for r in matrix}) == 60,
        "Duplicate experiment IDs",
    )

    # ----------------------------------------
    # G9.1 REPORT
    # ----------------------------------------

    model_sections = [
        (
            "Scope",
            "ACC-AI-02 experimental design only. "
            "No model training or feature materialization.",
        ),
        (
            "Official Requirements",
            "Preserve experiment_protocol.md and the official "
            "input/output schema. Local design is not approval.",
        ),
        (
            "Business Objective",
            "Forecast cash flow for ACC-MF-07 integrated with "
            "MF-05. Human review is required.",
        ),
        (
            "Dataset",
            "Berka is a conditional pilot. Account IDs are "
            "entity proxies, not verified independent ERP entities.",
        ),
        (
            "Targets",
            "Separate weekly inflow and outflow targets. "
            "Net cashflow is an ablation target. "
            "Ending balance remains a required output.",
        ),
        (
            "Horizons",
            "Weekly steps 1 through 12; report cumulative "
            "horizons 4, 8 and 12 weeks.",
        ),
        (
            "Quantiles",
            "Estimate P10, P50 and P90 using quantile loss. "
            "Check noncrossing and calibration.",
        ),
        (
            "Preferred Model",
            "LightGBM Quantile Regression is a candidate, "
            "not a selected or validated final model.",
        ),
        (
            "Alternative Model",
            "PyTorch Multi-Horizon Quantile Forecaster "
            "remains an alternative requiring approval.",
        ),
        (
            "Weekly Model Strategy",
            "Propose direct step-specific models. "
            "Model count and deployment cost require review.",
        ),
        (
            "Feature Design",
            "110 designed features; 35 AR/AP features. "
            "No approved feature matrix exists.",
        ),
        (
            "Joint Uncertainty",
            "Do not add or subtract marginal quantiles as "
            "if they were joint quantiles. A coherent scenario "
            "or dependence-aware method must be approved.",
        ),
        (
            "Hyperparameters",
            "Candidate search space is recorded separately. "
            "No best parameters or tuning results exist.",
        ),
        (
            "Temporal Evaluation",
            "Use three expanding validation folds and a "
            "provisional 12-week final test. No random split.",
        ),
        (
            "Output Contract",
            "Return proposed or abstained. Do not create "
            "journals or modify the accounting ledger.",
        ),
        (
            "Approval",
            "G0 and G1 pending. Training authorization FALSE.",
        ),
    ]

    # ----------------------------------------
    # G9.2 BASELINE REPORT
    # ----------------------------------------

    baseline_sections = [
        (
            "Purpose",
            "Compare the candidate model with simple "
            "and business-informed reference methods.",
        ),
        (
            "B1 Seasonal Naive",
            "Use the corresponding historical week "
            "from a 52-week seasonal period.",
        ),
        (
            "B1 Fallback",
            "Propose four-week seasonal repetition when "
            "52-week history is unavailable. Recursive "
            "forecasts must not consume future actuals.",
        ),
        (
            "B1 Missing Data",
            "Missing historical references are not zero. "
            "Abstain when the approved fallback cannot run.",
        ),
        (
            "B1 Uncertainty",
            "A residual-based interval method must be "
            "designed using training or validation evidence.",
        ),
        (
            "B2 Due Schedule",
            "Estimate receivable collections and payable "
            "payments from invoices open at the cutoff.",
        ),
        (
            "B2 Collection Ratio",
            "Estimate collection behavior using historical "
            "settlements known before the forecast cutoff.",
        ),
        (
            "B2 Recurring Expenses",
            "Use recent four-week recurring expense history. "
            "Prevent overlap with scheduled payable amounts.",
        ),
        (
            "B2 Missing Data",
            "Historical open AR/AP is unavailable in Berka. "
            "Do not fabricate invoices or settlement history.",
        ),
        (
            "Fair Comparison",
            "Use common origins, target definitions, "
            "folds and comparable data versions.",
        ),
        (
            "Baseline Selection",
            "Select the strongest eligible baseline on "
            "validation only. Never select using final test.",
        ),
        (
            "Current Status",
            "B1 potential, not evaluated. B2 blocked. "
            "No baseline scores available.",
        ),
    ]

    # ----------------------------------------
    # G9.2 ABLATION REPORT
    # ----------------------------------------

    ablation_sections = [
        (
            "Purpose",
            "Measure the contribution of model components "
            "without changing unrelated experiment conditions.",
        ),
        (
            "Reference Model",
            "MAIN uses the full approved feature design "
            "when the required source data becomes available.",
        ),
        (
            "ABL1 Definition",
            "Remove AR_AP_DUE, AR_AP_AGING and "
            "AR_AP_BEHAVIOR feature groups.",
        ),
        (
            "ABL1 Feature Inventory",
            "Remove 35 of 110 designed features. "
            "75 designed features remain, not 75 approved features.",
        ),
        (
            "ABL1 Controlled Variables",
            "Retain target definitions, temporal folds, "
            "comparable origins and tuning budget.",
        ),
        (
            "ABL1 Limitation",
            "The full AR/AP model is unavailable. "
            "A cashflow-only pilot is not valid evidence "
            "of the AR/AP contribution.",
        ),
        (
            "ABL2 Definition",
            "Predict signed net cashflow directly instead "
            "of separate inflow and outflow distributions.",
        ),
        (
            "ABL2 Controlled Variables",
            "Use the same approved feature set as MAIN "
            "and compare a common net cashflow target.",
        ),
        (
            "ABL2 Limitation",
            "MAIN needs a valid net distribution. "
            "Subtracting corresponding marginal quantiles "
            "does not establish that distribution.",
        ),
        (
            "Required Output",
            "ABL2 is a research comparison and does not "
            "replace required inflow and outflow outputs.",
        ),
        (
            "Evaluation",
            "Report common-origin performance and "
            "method-specific coverage and abstention.",
        ),
        (
            "Current Status",
            "ABL1 and ABL2 comparisons are blocked. "
            "No ablation experiments executed.",
        ),
    ]

    write_json(CONFIGS / "experiment_design.json", experiment)
    write_json(CONFIGS / "model_search_space.json", search_space)
    write_json(
        CONFIGS / "baseline_ablation_spec.json",
        baseline_spec,
    )

    write_csv(DOCS / "forecast_target_registry.csv", targets)
    write_csv(DOCS / "experiment_method_registry.csv", registry)
    write_csv(DOCS / "experiment_matrix.csv", matrix)
    write_csv(DOCS / "experiment_feasibility_report.csv", feasibility)

    write_report(
        DOCS / "model_experiment_design.md",
        "ACC-AI-02 Model Experiment Design",
        model_sections,
    )

    write_report(
        DOCS / "baseline_design.md",
        "ACC-AI-02 Baseline Design",
        baseline_sections,
    )

    write_report(
        DOCS / "ablation_design.md",
        "ACC-AI-02 Ablation Design",
        ablation_sections,
    )

    print("[PASS] Official protocol method tokens: 5/5")
    print("[PASS] Feature inventory: 110/110")
    print("[PASS] AR/AP feature inventory: 35/35")
    print("[PASS] Target registry: 12/12")
    print("[PASS] Method registry: 5/5")
    print("[PASS] Experiment matrix: 60/60")
    print("[PASS] Feasibility matrix: 60/60")
    print("[PASS] Experiment configurations: 3/3")
    print("[PASS] Model and comparison documents: 3/3")
    print("Training authorization: FALSE")


if __name__ == "__main__":
    main()