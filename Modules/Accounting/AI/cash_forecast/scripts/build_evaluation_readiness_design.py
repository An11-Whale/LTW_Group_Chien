from pathlib import Path
import csv
import json
import re

ROOT = Path.cwd()
HORIZONS = [4, 8, 12]
SEEDS = [42, 102, 2026]
STATUS = "DRAFT_REVIEW_REQUIRED"


def require(condition, message):
    if not condition:
        raise RuntimeError(message)


def read_csv(path):
    with (ROOT / path).open(
        encoding="utf-8-sig", newline=""
    ) as f:
        return list(csv.DictReader(f))


def read_json(path):
    return json.loads(
        (ROOT / path).read_text(encoding="utf-8-sig")
    )


def write_json(path, data):
    with (ROOT / path).open(
        "x", encoding="utf-8"
    ) as f:
        json.dump(data, f, ensure_ascii=False, indent=2)
        f.write("\n")


def write_csv(path, rows):
    require(bool(rows), f"Empty output: {path}")

    with (ROOT / path).open(
        "x", encoding="utf-8", newline=""
    ) as f:
        writer = csv.DictWriter(
            f, fieldnames=list(rows[0])
        )
        writer.writeheader()
        writer.writerows(rows)


def write_md(path, title, sections):
    with (ROOT / path).open(
        "x", encoding="utf-8"
    ) as f:
        f.write(f"# {title}\n\n")
        f.write(f"Status: {STATUS}\n\n")

        for heading, body in sections:
            f.write(f"## {heading}\n\n{body}\n\n")


def main():
    protocol = (
        ROOT / "experiment_protocol.md"
    ).read_text(encoding="utf-8-sig")

    schema_doc = (
        ROOT / "data_schema_and_sources.md"
    ).read_text(encoding="utf-8-sig")

    tokens = [
        "WAPE", "MASE", "Pinball",
        "bootstrap", "abstained",
        "42", "102", "2026",
        "SYS-05", "LOCAL-01",
        "G0", "G1"
    ]

    for token in tokens:
        require(
            token.casefold() in protocol.casefold(),
            f"Protocol evidence missing: {token}"
        )

    previous = read_csv(
        "docs/experiment_design_summary.csv"
    )

    require(len(previous) == 1, "Invalid G9 summary")

    previous = previous[0]

    require(
        previous["audit_status"] == "PASS",
        "Previous audit failed"
    )

    require(
        previous["training_authorized"] == "False",
        "Unexpected training authorization"
    )

    require(
        int(previous["executed_experiments"]) == 0,
        "Unexpected executed experiments"
    )

    require(
        int(previous["verified_eligible_samples"]) == 0,
        "Unexpected verified samples"
    )

    candidates = read_csv("docs/candidate_accounts.csv")

    require(len(candidates) == 20, "Candidate count mismatch")

    account_ids = [
        int(row["account_id"]) for row in candidates
    ]

    require(
        len(set(account_ids)) == 20,
        "Duplicate candidate accounts"
    )

    folds = read_csv("docs/temporal_split_calendar.csv")
    horizon = read_csv("docs/horizon_eligibility_summary.csv")

    require(len(folds) == 4, "Fold count mismatch")
    require(len(horizon) == 24, "Horizon summary mismatch")

    final_eval = {
        int(row["horizon_weeks"]): row
        for row in horizon
        if row["fold_id"] == "FINAL_TEST"
        and row["role"] == "EVALUATION"
    }

    require(
        set(final_eval) == set(HORIZONS),
        "Final evaluation horizons missing"
    )

    # ------------------------------------------
    # G9.3: EVALUATION CONFIGURATION
    # ------------------------------------------

    evaluation = {
        "task_code": "ACC-AI-02",
        "design_version": "0.1",
        "status": STATUS,
        "primary_metric": "WAPE",
        "fallback_metric": "MASE",
        "relative_improvement_min": 0.10,
        "baseline_selection": "VALIDATION_ONLY",
        "required_baselines": ["B1", "B2"],
        "quantiles": [0.10, 0.50, 0.90],
        "prediction_interval_nominal": 0.80,
        "empirical_coverage_min": 0.70,
        "empirical_coverage_max": 0.90,
        "confidence_level": 0.95,
        "bootstrap_method": "PAIRED_SERIES_TIME_BLOCK",
        "bootstrap_replicates_proposed": 2000,
        "bootstrap_block_length_weeks": None,
        "bootstrap_block_rule_approved": False,
        "model_seeds": SEEDS,
        "reporting_horizons": HORIZONS,
        "weekly_forecast_steps": list(range(1, 13)),
        "target_types": [
            "INFLOW", "OUTFLOW",
            "NET_CASHFLOW", "ENDING_BALANCE"
        ],
        "mase_seasonal_period_proposed": 52,
        "mase_short_history_period_proposed": 4,
        "mase_scale_fit_scope": "TRAIN_ONLY",
        "zero_mase_scale_policy": "UNDEFINED_REPORT_NA",
        "zero_baseline_error_policy": "UNDEFINED_REPORT_NA",
        "comparison_scope": "COMMON_ELIGIBLE_SAMPLES",
        "missing_actual_policy": "EXCLUDE_AND_REPORT",
        "empty_slice_policy": "NOT_EVALUABLE",
        "aggregation_policy": "REVIEW_REQUIRED",
        "slice_threshold_fit_scope": "TRAIN_ONLY",
        "slice_thresholds_approved": False,
        "minimum_evaluation_sample_count": None,
        "minimum_sample_count_approved": False,
        "joint_uncertainty_method_approved": False,
        "final_test_previously_inspected": True,
        "untouched_holdout_verified": False,
        "final_test_tuning_allowed": False,
        "metrics_computed": False,
        "thresholds_approved": False,
        "training_authorized": False
    }

    write_json("configs/evaluation_spec.json", evaluation)

    abstention = {
        "task_code": "ACC-AI-02",
        "status": STATUS,
        "minimum_history_weeks_proposed": 12,
        "minimum_history_approved": False,
        "maximum_missing_ratio": None,
        "maximum_missing_ratio_approved": False,
        "missing_money_is_zero": False,
        "required_point_in_time_evidence": True,
        "reason_codes": [
            "insufficient_history",
            "incomplete_history",
            "missing_required_features",
            "unverified_snapshot",
            "unsupported_currency",
            "unverified_opening_balance",
            "invalid_prediction"
        ],
        "reason_code_contract_review_required": True,
        "invalid_request_policy": "VALIDATION_REJECT",
        "unauthorized_request_policy": "ACCESS_DENIED",
        "technical_failure_policy": "NO_FABRICATED_FORECAST",
        "abstained_forecasts": [],
        "external_api_fallback_allowed": False,
        "report_abstention_rate": True,
        "threshold_tuning_scope": "TRAIN_VALIDATION_ONLY",
        "implementation_verified": False,
        "training_authorized": False
    }

    write_json(
        "configs/abstention_policy.json", abstention
    )

    runtime = {
        "task_code": "ACC-AI-02",
        "status": STATUS,
        "python_minimum": "3.11",
        "execution_environment": "LOCAL_CPU_OR_DOCKER",
        "gpu_required": False,
        "train_fold_seconds_exclusive_limit": 300,
        "inference_seconds_exclusive_limit": 2,
        "queue": "Laravel Queue",
        "measure_training_per_fold_and_seed": True,
        "measure_total_search_runtime": True,
        "measure_queue_wait_separately": True,
        "measure_end_to_end_latency": True,
        "record_cpu_ram_os_dependencies": True,
        "record_peak_memory": True,
        "external_inference_api_allowed": False,
        "offline_acceptance_required": True,
        "network_trace_required": True,
        "deny_logs_required": True,
        "runtime_measured": False,
        "offline_execution_verified": False,
        "training_authorized": False
    }

    write_json("configs/runtime_budget.json", runtime)

    metric_defs = [
        (
            "M01", "WAPE",
            "sum(abs(y-p50))/sum(abs(y))",
            "LOWER",
            "NA when denominator is zero; use MASE"
        ),
        (
            "M02", "MASE",
            "mean(abs(y-p50))/train_naive_scale",
            "LOWER",
            "NA if train scale is zero or unavailable"
        ),
        (
            "M03", "RELATIVE_IMPROVEMENT",
            "(baseline_error-model_error)/baseline_error",
            "HIGHER",
            "Target >= 0.10; NA if baseline error is zero"
        ),
        (
            "M04", "PINBALL_P10",
            "mean(max(0.1*e,-0.9*e)); e=y-p10",
            "LOWER", "Quantile 0.10"
        ),
        (
            "M05", "PINBALL_P50",
            "mean(max(0.5*e,-0.5*e)); e=y-p50",
            "LOWER", "Quantile 0.50"
        ),
        (
            "M06", "PINBALL_P90",
            "mean(max(0.9*e,-0.1*e)); e=y-p90",
            "LOWER", "Quantile 0.90"
        ),
        (
            "M07", "INTERVAL_COVERAGE",
            "mean(p10<=y<=p90)",
            "RANGE", "Nominal 0.80; target 0.70 to 0.90"
        ),
        (
            "M08", "INTERVAL_WIDTH",
            "mean(p90-p10)",
            "DIAGNOSTIC", "Supplementary diagnostic"
        ),
        (
            "M09", "BOOTSTRAP_CI95",
            "paired block bootstrap percentile 2.5 and 97.5",
            "DIAGNOSTIC", "Preserve temporal dependence"
        ),
        (
            "M10", "ABSTENTION_RATE",
            "abstained_count/eligible_request_count",
            "DIAGNOSTIC", "Report denominator and reasons"
        ),
        (
            "M11", "QUANTILE_CROSSING_RATE",
            "crossing_count/proposed_forecast_count",
            "LOWER", "Target zero crossings"
        ),
        (
            "M12", "EVALUATION_COVERAGE",
            "evaluated_count/possible_sample_count",
            "DIAGNOSTIC", "Report excluded and missing samples"
        )
    ]

    metrics = [
        {
            "metric_id": mid,
            "metric_name": name,
            "formula": formula,
            "direction": direction,
            "rule": rule,
            "design_origin": (
                "SUPPLEMENTARY_DESIGN"
                if mid in ("M08", "M10", "M11", "M12")
                else "OFFICIAL_PROTOCOL"
            ),
            "value": "",
            "computed": False,
            "approved": False
        }
        for mid, name, formula, direction, rule
        in metric_defs
    ]

    write_csv("docs/metric_registry.csv", metrics)

    slices = []

    for h in HORIZONS:
        for group in [
            "ALL",
            "STABLE",
            "HIGH_VOLATILITY",
            "SHORT_HISTORY"
        ]:
            slices.append({
                "slice_id": f"H{h:02d}_{group}",
                "horizon_weeks": h,
                "series_group": group,
                "classification_rule": (
                    "ALL_ELIGIBLE"
                    if group == "ALL"
                    else "TRAIN_ONLY_THRESHOLD_PENDING"
                ),
                "final_test_conditional_cashflow_windows": (
                    final_eval[h]["complete_cashflow_windows"]
                    if group == "ALL" else ""
                ),
                "final_test_conditional_joint_windows": (
                    final_eval[h]["conditional_joint_windows"]
                    if group == "ALL" else ""
                ),
                "verified_eligible_samples": 0,
                "metric_value": "",
                "evaluation_status": "NOT_EVALUATED",
                "approved": False
            })

    write_csv("docs/evaluation_slice_registry.csv", slices)

    write_md(
        "docs/evaluation_plan.md",
        "ACC-AI-02 Evaluation Plan",
        [
            ("Scope",
             "Design only. No training, predictions or scores."),
            ("Primary metric",
             "Use WAPE on comparable observed actuals. "
             "Use MASE when WAPE is undefined."),
            ("MASE denominator",
             "Fit naive scale on train only. Seasonal periods "
             "52 and 4 are proposed. Zero scale yields NA."),
            ("Baseline comparison",
             "Select the strongest baseline on validation only. "
             "Both B1 and B2 remain required. B2 is blocked."),
            ("Acceptance threshold",
             "Relative error reduction >= 10%. "
             "No threshold changes after final test."),
            ("Quantile metrics",
             "Evaluate pinball loss at 0.10, 0.50 and 0.90."),
            ("Interval coverage",
             "Nominal 80%; target empirical coverage 70%-90%. "
             "Report width and sample count."),
            ("Confidence intervals",
             "Use paired series/time block bootstrap. "
             "2000 replicates proposed. Block length pending. "
             "Do not treat seeds or overlapping windows "
             "as independent observations."),
            ("Random seeds",
             "42, 102 and 2026. Report individual runs "
             "and aggregation rule before evaluation."),
            ("Reporting slices",
             "Report horizons 4, 8 and 12 weeks, stable, "
             "volatile and short-history series. "
             "Classification thresholds are pending."),
            ("Comparable samples",
             "Compare methods on the same target, origin, "
             "horizon and actual availability. Report exclusions."),
            ("Aggregation",
             "Weekly and cumulative targets must be distinguished. "
             "Do not sum or subtract marginal quantiles "
             "as a substitute for joint uncertainty."),
            ("Abstention",
             "Report abstention rate and reason distribution. "
             "Do not hide poor coverage by dropping requests."),
            ("Final test",
             "Pilot coverage has already been inspected. "
             "Untouched holdout is not verified. "
             "No final-test tuning or candidate reselection."),
            ("Runtime",
             "CPU train fold <300 seconds; inference <2 seconds. "
             "Measure queue wait and end-to-end latency separately."),
            ("Offline acceptance",
             "No external inference APIs. Require actual offline "
             "execution, network trace and deny logs."),
            ("Current limitations",
             "No verified eligible samples. No actual metrics. "
             "G0/G1 pending; training unauthorized.")
        ]
    )

    # ------------------------------------------
    # G9.4: HARD CASE DESIGN
    # ------------------------------------------

    hard_defs = [
        (
            "HC01", "PARTIAL_PAYMENT",
            "Historical invoice settlement and open amount as-of",
            "Do not count paid portion as outstanding",
            "BLOCKED_HISTORICAL_AR_AP"
        ),
        (
            "HC02", "HOLIDAY_TET",
            "Versioned applicable holiday calendar",
            "Use only calendar information available at cutoff",
            "BLOCKED_CALENDAR_EVIDENCE"
        ),
        (
            "HC03", "ONE_OFF_SPIKE",
            "Observed unusual inflow or outflow",
            "Evaluate spike error without future-based filtering",
            "POTENTIAL_NOT_VERIFIED"
        ),
        (
            "HC04", "SHORT_HISTORY",
            "New entity or insufficient historical weeks",
            "Abstain when approved minimum is not met",
            "FIXTURE_DESIGN_ONLY"
        ),
        (
            "HC05", "PERIOD_BOUNDARY",
            "ERP period change and snapshot version history",
            "Reject stale snapshot and avoid future period leakage",
            "BLOCKED_ERP_HISTORY"
        ),
        (
            "HC06", "COMBINED_CONDITIONS",
            "Partial payment plus holiday",
            "Apply both as-of and calendar controls",
            "BLOCKED_MULTIPLE_SOURCES"
        )
    ]

    hard_cases = [
        {
            "case_id": cid,
            "case_group": group,
            "required_evidence": evidence,
            "expected_control": expected,
            "availability_status": availability,
            "real_test_sample_verified": False,
            "fixture_allowed_for_stress_test": True,
            "fixture_replaces_real_holdout": False,
            "executed": False,
            "result": "NOT_RUN"
        }
        for cid, group, evidence, expected, availability
        in hard_defs
    ]

    write_csv("docs/hard_case_registry.csv", hard_cases)

    write_md(
        "docs/hard_case_test_plan.md",
        "ACC-AI-02 Hard Case Test Plan",
        [
            ("Purpose",
             "Cover five official hard-case groups and "
             "one combined-condition case."),
            ("HC01 Partial payment",
             "Require invoice settlement history and verified "
             "remaining open amount at cutoff."),
            ("HC02 Holiday",
             "Require a versioned calendar applicable "
             "to the entity and historical period."),
            ("HC03 One-off spike",
             "Use actual observed transactions. Define spike "
             "thresholds using training data only."),
            ("HC04 Short history",
             "Check abstention behavior with insufficient history."),
            ("HC05 Period boundary",
             "Require ERP period and snapshot version evidence."),
            ("HC06 Combined",
             "Partial payment plus holiday in the same case."),
            ("Real test versus fixture",
             "Fixtures may supplement stress and integration tests. "
             "They must not replace real holdout data."),
            ("Error analysis",
             "Collect at least 20 actual model errors after "
             "authorized evaluation. Template rows are empty slots."),
            ("Current evidence",
             "Zero real hard-case samples verified by this design. "
             "Zero hard-case tests executed.")
        ]
    )

    errors = [
        {
            "error_slot": f"ERR{i:02d}",
            "sample_id": "",
            "entity_id": "",
            "fold_id": "",
            "cutoff_date": "",
            "horizon_weeks": "",
            "target": "",
            "model_version": "",
            "seed": "",
            "actual_value": "",
            "p10": "",
            "p50": "",
            "p90": "",
            "absolute_error": "",
            "root_cause_hypothesis": "",
            "affected_scope": "",
            "mitigation": "",
            "evidence_reference": "",
            "status": "AWAITING_ACTUAL_MODEL_ERROR"
        }
        for i in range(1, 21)
    ]

    write_csv("docs/error_analysis_template.csv", errors)

    # ------------------------------------------
    # 30 PROPOSED ERP INTEGRATION TEST CASES
    # ------------------------------------------

    integration_defs = [
        ("REQUEST", "Valid request",
         "Create one authorized forecast job"),
        ("REQUEST", "Invalid schema",
         "Reject invalid request"),
        ("REQUEST", "Invalid monetary string",
         "Reject invalid monetary input"),
        ("REQUEST", "Unsupported horizon",
         "Reject invalid horizon configuration"),
        ("REQUEST", "Future-created invoice",
         "Reject future information"),
        ("REQUEST", "Duplicate invoice reference",
         "Reject duplicate input"),
        ("ABSTENTION", "Insufficient history",
         "Return abstained with reason"),
        ("ABSTENTION", "Incomplete weekly history",
         "Return abstained under approved policy"),
        ("ABSTENTION", "Missing required feature",
         "No fabricated prediction"),
        ("ABSTENTION", "Unverified opening balance",
         "No unsupported balance forecast"),
        ("OUTPUT", "Valid proposed response",
         "Persist valid prediction and evidence"),
        ("OUTPUT", "Crossed quantiles",
         "Reject invalid response"),
        ("OUTPUT", "Invalid checkpoint hash",
         "Reject invalid model metadata"),
        ("OUTPUT", "Mismatched entity or cutoff",
         "Reject mismatched response"),
        ("OUTPUT", "Abstained with forecast values",
         "Reject inconsistent response"),
        ("REVIEW", "Authorized acceptance",
         "Record authorized review decision"),
        ("REVIEW", "Authorized rejection",
         "Record rejection and audit trail"),
        ("REVIEW", "Repeated review decision",
         "Prevent conflicting duplicate decision"),
        ("ACL", "Unauthorized forecast request",
         "Deny access"),
        ("ACL", "Unauthorized acceptance",
         "Deny access"),
        ("ACL", "Cross-entity prediction access",
         "Deny cross-entity access"),
        ("SNAPSHOT", "Snapshot changes before review",
         "Mark stale prediction expired"),
        ("SNAPSHOT", "Snapshot changes during inference",
         "Prevent stale result from becoming active"),
        ("RETRY", "Duplicate idempotency key",
         "Do not create duplicate prediction"),
        ("RETRY", "Queue retry after interruption",
         "Preserve idempotent processing"),
        ("FAILURE", "Model service unavailable",
         "Record controlled technical failure"),
        ("FAILURE", "Inference timeout",
         "Record controlled timeout"),
        ("FAILURE", "Corrupt model checkpoint",
         "Reject checkpoint; no external fallback"),
        ("OFFLINE", "Internet disconnected",
         "Run local pipeline with network evidence"),
        ("ACCOUNTING_SAFETY", "Accepted forecast",
         "No automatic journal or ledger mutation")
    ]

    integration = [
        {
            "test_id": f"IT{i:02d}",
            "category": category,
            "scenario": scenario,
            "expected_result": expected,
            "requirement_reference": (
                "ACC-AI-02-RQ-08"
                if category == "ACCOUNTING_SAFETY"
                else "SYS-05"
            ),
            "execution_environment": "REAL_ERP_CORE",
            "expected_result_approved": False,
            "executed": False,
            "actual_result": "",
            "evidence_reference": "",
            "status": "PLANNED_NOT_RUN"
        }
        for i, (category, scenario, expected)
        in enumerate(integration_defs, 1)
    ]

    write_csv("docs/integration_test_plan.csv", integration)

    # ------------------------------------------
    # MANIFEST TEMPLATE ONLY
    # ------------------------------------------

    manifest_fields = [
        "dataset_name",
        "source_url",
        "license",
        "collected_at",
        "time_range_start",
        "time_range_end",
        "num_series",
        "min_weeks_per_series",
        "raw_row_count",
        "clean_row_count",
        "dropped_row_count",
        "drop_reasons",
        "rolling_folds",
        "final_test_range",
        "files_sha256"
    ]

    for field in manifest_fields:
        require(
            field in schema_doc,
            f"Manifest field evidence missing: {field}"
        )

    manifest = {
        field: None for field in manifest_fields
    }

    manifest["rolling_folds"] = [
        {
            "train_end": None,
            "val_start": None,
            "val_end": None
        }
        for _ in range(3)
    ]

    write_json(
        "configs/manifest_cash_forecast.template.json",
        manifest
    )

    manifest_review = [
        {
            "field_name": field,
            "required": True,
            "value_verified": False,
            "status": "PENDING_G1",
            "template_only": True,
            "official_manifest_created": False
        }
        for field in manifest_fields
    ]

    write_csv(
        "docs/manifest_field_review.csv", manifest_review
    )

    # ------------------------------------------
    # G0/G1 READINESS CHECKLIST
    # ------------------------------------------

    readiness_defs = [
        ("R01", "G0", "Dataset survey",
         "DESIGN_COMPLETED", "Review source comparison"),
        ("R02", "G0", "Dataset license and privacy",
         "BLOCKED", "Verify exact license and download provenance"),
        ("R03", "G0", "Dataset selection approval",
         "PENDING_APPROVAL", "Leader and lecturer decision"),
        ("R04", "G1", "20 independent series",
         "BLOCKED", "Verify independence and source semantics"),
        ("R05", "G1", "104 valid weekly observations",
         "BLOCKED", "Verify approved usable history"),
        ("R06", "G1", "Historical AR/AP",
         "BLOCKED", "Obtain as-of invoice and settlement data"),
        ("R07", "G1", "Currency verification",
         "BLOCKED", "Confirm source currency"),
        ("R08", "G1", "Opening and ending balance",
         "BLOCKED", "Verify external balance and target truth"),
        ("R09", "G1", "Point-in-time availability",
         "BLOCKED", "Verify creation and posting timestamps"),
        ("R10", "G0", "Input/output contract",
         "DESIGN_COMPLETED", "Review ERP contract"),
        ("R11", "G0", "Feature design",
         "DESIGN_COMPLETED", "Approve feature definitions"),
        ("R12", "G1", "Feature implementation",
         "PENDING_IMPLEMENTATION", "Build approved feature pipeline"),
        ("R13", "G0", "Temporal split design",
         "DESIGN_COMPLETED", "Review chronological folds"),
        ("R14", "G1", "Untouched final holdout",
         "BLOCKED", "Resolve previously inspected pilot holdout"),
        ("R15", "G1", "Horizon target eligibility",
         "BLOCKED", "Verify actual eligible samples"),
        ("R16", "G0", "Baseline and ablation design",
         "DESIGN_COMPLETED", "Approve comparison protocol"),
        ("R17", "G1", "B1/B2 comparable eligibility",
         "BLOCKED", "Verify both baselines on common samples"),
        ("R18", "G0", "Joint uncertainty method",
         "PENDING_APPROVAL", "Approve valid quantile aggregation"),
        ("R19", "G0", "Evaluation thresholds",
         "PENDING_APPROVAL", "Lock metrics and thresholds"),
        ("R20", "G0", "Abstention thresholds",
         "PENDING_APPROVAL", "Lock history and missingness rules"),
        ("R21", "G0", "Bootstrap and slice policy",
         "PENDING_APPROVAL", "Approve block and slice definitions"),
        ("R22", "G1", "Official dataset manifest",
         "PENDING_IMPLEMENTATION", "Fill verified manifest fields"),
        ("R23", "G1", "Reproducible data splits",
         "PENDING_IMPLEMENTATION", "Generate approved splits and hashes"),
        ("R24", "G1", "Real hard-case evidence",
         "BLOCKED", "Obtain real samples for five hard-case groups"),
        ("R25", "G0", "Runtime and offline plan",
         "DESIGN_COMPLETED", "Approve measurement procedure"),
        ("R26", "G0", "Formal G0 approval",
         "PENDING_APPROVAL", "Obtain recorded approval"),
        ("R27", "G1", "Formal G1 approval",
         "PENDING_APPROVAL", "Obtain recorded approval")
    ]

    readiness = [
        {
            "check_id": cid,
            "gate": gate,
            "requirement": requirement,
            "status": status,
            "remaining_action": action,
            "gate_requirement_satisfied": False,
            "approval_evidence": "",
            "training_authorized": False
        }
        for cid, gate, requirement, status, action
        in readiness_defs
    ]

    write_csv(
        "docs/g0_g1_readiness_checklist.csv", readiness
    )

    write_md(
        "docs/g0_g1_readiness_report.md",
        "ACC-AI-02 G0/G1 Readiness Report",
        [
            ("Current scope",
             "Week 1 design review only. G0 and G1 pending."),
            ("Dataset proposal",
             "Option B: Berka conditional pilot; Barnet and "
             "Mendeley separate reference sources. No merging."),
            ("License",
             "Exact source provenance and license evidence "
             "remain subject to review."),
            ("Series independence",
             "20 fixed candidate accounts do not prove "
             "20 independent approved series."),
            ("Cashflow eligibility",
             "Conditional final evaluation windows: "
             + ", ".join(
                 f"H{h}={final_eval[h]['complete_cashflow_windows']}"
                 for h in HORIZONS
             )),
            ("Joint balance eligibility",
             "Conditional final evaluation joint windows: "
             + ", ".join(
                 f"H{h}={final_eval[h]['conditional_joint_windows']}"
                 for h in HORIZONS
             )),
            ("Missing historical AR/AP",
             "B2 and full-model comparison remain blocked."),
            ("Balance and currency",
             "Ending balance, external opening balance and "
             "currency are not approved."),
            ("Point-in-time",
             "Source creation/posting availability not verified."),
            ("Holdout",
             "Pilot final-test coverage previously inspected. "
             "Do not claim untouched holdout."),
            ("Evaluation design",
             "Metric definitions and proposed policies prepared. "
             "No measured scores or acceptance result."),
            ("Hard cases",
             "Six planned cases, including one combined case. "
             "Real sample verification remains pending."),
            ("Manifest",
             "Template only. Official G1 manifest not created."),
            ("Later evidence",
             "20 actual errors and 30 ERP integration tests "
             "must be collected after authorized implementation."),
            ("Approval request",
             "Ask Leader/lecturer to approve dataset resolution, "
             "holdout, target definitions and evaluation policy."),
            ("Gate decision",
             "G0=PENDING; G1=PENDING. Training unauthorized.")
        ]
    )

    # Audit will create the final summary.

    print("[PASS] Protocol evidence checked")
    print("[PASS] Metric definitions: 12/12")
    print("[PASS] Evaluation slices: 12/12")
    print("[PASS] Hard-case designs: 6/6")
    print("[PASS] Error analysis slots: 20/20")
    print("[PASS] Integration test plans: 30/30")
    print("[PASS] Manifest fields: 15/15")
    print("[PASS] Readiness controls: 27/27")
    print("Actual experiments executed: 0")
    print("Training authorization: FALSE")


if __name__ == "__main__":
    main()