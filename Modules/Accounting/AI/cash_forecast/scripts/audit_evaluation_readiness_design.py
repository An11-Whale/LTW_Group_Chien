from pathlib import Path
import csv
import json
from collections import Counter

ROOT = Path.cwd()


def require(condition, message):
    if not condition:
        raise RuntimeError(message)


def rows(path):
    with (ROOT / path).open(
        encoding="utf-8-sig", newline=""
    ) as f:
        return list(csv.DictReader(f))


def config(path):
    return json.loads(
        (ROOT / path).read_text(encoding="utf-8-sig")
    )


def check_ids(items, key, expected):
    require(
        len(items) == expected,
        f"Unexpected row count: {key}"
    )

    require(
        len({row[key] for row in items}) == expected,
        f"Duplicate IDs: {key}"
    )


def main():
    metrics = rows("docs/metric_registry.csv")
    slices = rows("docs/evaluation_slice_registry.csv")
    hard = rows("docs/hard_case_registry.csv")
    errors = rows("docs/error_analysis_template.csv")
    integration = rows("docs/integration_test_plan.csv")
    manifest_review = rows("docs/manifest_field_review.csv")
    readiness = rows("docs/g0_g1_readiness_checklist.csv")

    check_ids(metrics, "metric_id", 12)
    check_ids(slices, "slice_id", 12)
    check_ids(hard, "case_id", 6)
    check_ids(errors, "error_slot", 20)
    check_ids(integration, "test_id", 30)
    check_ids(manifest_review, "field_name", 15)
    check_ids(readiness, "check_id", 27)

    ev = config("configs/evaluation_spec.json")
    abstain = config("configs/abstention_policy.json")
    runtime = config("configs/runtime_budget.json")

    require(ev["primary_metric"] == "WAPE", "WAPE missing")
    require(ev["fallback_metric"] == "MASE", "MASE missing")

    require(
        ev["relative_improvement_min"] == 0.10,
        "Improvement threshold mismatch"
    )

    require(
        ev["required_baselines"] == ["B1", "B2"],
        "Baseline requirement mismatch"
    )

    require(
        ev["baseline_selection"] == "VALIDATION_ONLY",
        "Baseline selection leakage"
    )

    require(
        ev["quantiles"] == [0.1, 0.5, 0.9],
        "Quantile mismatch"
    )

    require(
        ev["prediction_interval_nominal"] == 0.8
        and ev["empirical_coverage_min"] == 0.7
        and ev["empirical_coverage_max"] == 0.9,
        "Coverage threshold mismatch"
    )

    require(
        ev["confidence_level"] == 0.95,
        "Confidence level mismatch"
    )

    require(
        ev["model_seeds"] == [42, 102, 2026],
        "Seed mismatch"
    )

    require(
        ev["reporting_horizons"] == [4, 8, 12],
        "Horizon mismatch"
    )

    require(
        ev["bootstrap_block_length_weeks"] is None
        and not ev["bootstrap_block_rule_approved"],
        "Unapproved bootstrap rule"
    )

    require(
        ev["mase_scale_fit_scope"] == "TRAIN_ONLY",
        "MASE scaling leakage"
    )

    require(
        not ev["final_test_tuning_allowed"]
        and not ev["untouched_holdout_verified"]
        and ev["final_test_previously_inspected"],
        "Incorrect holdout claims"
    )

    require(
        not ev["joint_uncertainty_method_approved"],
        "Unapproved joint quantile method"
    )

    require(
        all(
            row["value"] == ""
            and row["computed"] == "False"
            and row["approved"] == "False"
            for row in metrics
        ),
        "Unexpected metric result"
    )

    expected_slices = {
        (h, group)
        for h in [4, 8, 12]
        for group in [
            "ALL", "STABLE",
            "HIGH_VOLATILITY", "SHORT_HISTORY"
        ]
    }

    actual_slices = {
        (int(row["horizon_weeks"]), row["series_group"])
        for row in slices
    }

    require(
        actual_slices == expected_slices,
        "Slice combinations mismatch"
    )

    horizon = rows("docs/horizon_eligibility_summary.csv")

    final_eval = {
        int(row["horizon_weeks"]): row
        for row in horizon
        if row["fold_id"] == "FINAL_TEST"
        and row["role"] == "EVALUATION"
    }

    coverage_checks = 0

    for row in slices:
        require(
            row["verified_eligible_samples"] == "0"
            and row["metric_value"] == ""
            and row["evaluation_status"] == "NOT_EVALUATED",
            "Unexpected slice evaluation"
        )

        if row["series_group"] == "ALL":
            h = int(row["horizon_weeks"])

            require(
                row["final_test_conditional_cashflow_windows"]
                == final_eval[h]["complete_cashflow_windows"],
                "Cashflow coverage mismatch"
            )

            require(
                row["final_test_conditional_joint_windows"]
                == final_eval[h]["conditional_joint_windows"],
                "Joint coverage mismatch"
            )

            coverage_checks += 2

    require(
        abstain["minimum_history_weeks_proposed"] == 12
        and not abstain["minimum_history_approved"]
        and abstain["maximum_missing_ratio"] is None
        and not abstain["maximum_missing_ratio_approved"],
        "Unapproved abstention threshold"
    )

    require(
        abstain["abstained_forecasts"] == []
        and not abstain["external_api_fallback_allowed"],
        "Unsafe abstention policy"
    )

    require(
        runtime["train_fold_seconds_exclusive_limit"] == 300
        and runtime["inference_seconds_exclusive_limit"] == 2,
        "Runtime budget mismatch"
    )

    require(
        runtime["offline_acceptance_required"]
        and runtime["network_trace_required"]
        and runtime["deny_logs_required"]
        and not runtime["external_inference_api_allowed"],
        "Offline requirement mismatch"
    )

    require(
        not runtime["runtime_measured"]
        and not runtime["offline_execution_verified"],
        "Unexpected runtime evidence"
    )

    require(
        {row["case_group"] for row in hard} == {
            "PARTIAL_PAYMENT",
            "HOLIDAY_TET",
            "ONE_OFF_SPIKE",
            "SHORT_HISTORY",
            "PERIOD_BOUNDARY",
            "COMBINED_CONDITIONS"
        },
        "Hard-case groups mismatch"
    )

    require(
        all(
            row["executed"] == "False"
            and row["real_test_sample_verified"] == "False"
            and row["fixture_replaces_real_holdout"] == "False"
            for row in hard
        ),
        "Unexpected hard-case result"
    )

    require(
        all(
            row["sample_id"] == ""
            and row["actual_value"] == ""
            and row["p50"] == ""
            and row["status"] == "AWAITING_ACTUAL_MODEL_ERROR"
            for row in errors
        ),
        "Fabricated error analysis"
    )

    require(
        all(
            row["executed"] == "False"
            and row["actual_result"] == ""
            and row["status"] == "PLANNED_NOT_RUN"
            for row in integration
        ),
        "Unexpected integration execution"
    )

    required_categories = {
        "REQUEST", "ABSTENTION", "OUTPUT",
        "REVIEW", "ACL", "SNAPSHOT",
        "RETRY", "FAILURE", "OFFLINE",
        "ACCOUNTING_SAFETY"
    }

    require(
        {row["category"] for row in integration}
        == required_categories,
        "Integration categories mismatch"
    )

    manifest = config(
        "configs/manifest_cash_forecast.template.json"
    )

    expected_manifest_fields = {
        "dataset_name", "source_url", "license",
        "collected_at", "time_range_start",
        "time_range_end", "num_series",
        "min_weeks_per_series", "raw_row_count",
        "clean_row_count", "dropped_row_count",
        "drop_reasons", "rolling_folds",
        "final_test_range", "files_sha256"
    }

    require(
        set(manifest) == expected_manifest_fields,
        "Manifest field mismatch"
    )

    require(
        all(
            value is None
            for key, value in manifest.items()
            if key != "rolling_folds"
        ),
        "Manifest contains unverified values"
    )

    require(
        len(manifest["rolling_folds"]) == 3,
        "Manifest fold template mismatch"
    )

    for fold in manifest["rolling_folds"]:
        require(
            set(fold) == {
                "train_end", "val_start", "val_end"
            }
            and all(value is None for value in fold.values()),
            "Unverified manifest fold values"
        )

    require(
        not (
            ROOT / "../data/manifest_cash_forecast.json"
        ).exists(),
        "Official manifest unexpectedly exists"
    )

    require(
        all(
            row["value_verified"] == "False"
            and row["official_manifest_created"] == "False"
            for row in manifest_review
        ),
        "Unexpected manifest approval"
    )

    require(
        all(
            row["gate_requirement_satisfied"] == "False"
            and row["training_authorized"] == "False"
            and row["approval_evidence"] == ""
            for row in readiness
        ),
        "Unexpected gate approval"
    )

    counts = Counter(row["status"] for row in readiness)

    report_checks = 0

    for path, expected in [
        ("docs/evaluation_plan.md", 17),
        ("docs/hard_case_test_plan.md", 10),
        ("docs/g0_g1_readiness_report.md", 16)
    ]:
        text = (ROOT / path).read_text(encoding="utf-8")

        actual = sum(
            line.startswith("## ")
            for line in text.splitlines()
        )

        require(
            actual == expected,
            f"Report section mismatch: {path}"
        )

        report_checks += actual

    for spec in (ev, abstain, runtime):
        require(
            spec["training_authorized"] is False,
            "Unexpected training authorization"
        )

    summary = {
        "metric_definitions": len(metrics),
        "evaluation_slices": len(slices),
        "coverage_crosschecks": coverage_checks,
        "model_seeds": len(ev["model_seeds"]),
        "hard_case_groups": 5,
        "combined_hard_cases": 1,
        "hard_case_design_rows": len(hard),
        "real_hard_cases_verified": 0,
        "error_analysis_slots": len(errors),
        "actual_model_errors_analyzed": 0,
        "integration_test_plans": len(integration),
        "integration_test_categories": len(required_categories),
        "integration_tests_executed": 0,
        "manifest_fields": len(manifest),
        "manifest_values_verified": 0,
        "readiness_controls": len(readiness),
        "design_completed_controls": counts["DESIGN_COMPLETED"],
        "blocked_controls": counts["BLOCKED"],
        "pending_approval_controls": counts["PENDING_APPROVAL"],
        "pending_implementation_controls": counts[
            "PENDING_IMPLEMENTATION"
        ],
        "report_sections_verified": report_checks,
        "verified_eligible_samples": 0,
        "metrics_computed": False,
        "bootstrap_executed": False,
        "evaluation_thresholds_approved": False,
        "runtime_measured": False,
        "offline_execution_verified": False,
        "untouched_holdout_verified": False,
        "official_manifest_created": False,
        "model_trained": False,
        "g0_status": "PENDING",
        "g1_status": "PENDING",
        "training_authorized": False,
        "audit_status": "PASS",
        "design_status": "DRAFT_REVIEW_REQUIRED"
    }

    with (
        ROOT / "docs/evaluation_readiness_summary.csv"
    ).open("x", encoding="utf-8", newline="") as f:
        writer = csv.DictWriter(
            f, fieldnames=list(summary)
        )
        writer.writeheader()
        writer.writerow(summary)

    for key, value in summary.items():
        print(f"{key}: {value}")

    print("[PASS] Evaluation readiness design audit")


if __name__ == "__main__":
    main()