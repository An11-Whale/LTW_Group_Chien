from pathlib import Path
from collections import Counter
import csv

ROOT = Path.cwd()


def require(condition, message):
    if not condition:
        raise RuntimeError(message)


def read_csv(path):
    with (ROOT / path).open(
        encoding="utf-8-sig", newline=""
    ) as f:
        return list(csv.DictReader(f))


def one(path):
    rows = read_csv(path)

    require(
        len(rows) == 1,
        f"Expected one row: {path}"
    )

    return rows[0]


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
        f.write("Status: DRAFT_REVIEW_REQUIRED\n\n")

        for heading, body in sections:
            f.write(f"## {heading}\n\n{body}\n\n")


def pick_field(row, names, label):
    for name in names:
        if name in row:
            return row[name]

    raise RuntimeError(
        f"Cannot identify {label}. "
        f"Available fields: {list(row)}"
    )


def main():

    verification = one(
        "docs/week1_verification_summary.csv"
    )

    exp = one(
        "docs/experiment_design_summary.csv"
    )

    ev = one(
        "docs/evaluation_readiness_summary.csv"
    )

    inventory = read_csv(
        "docs/week1_file_inventory.csv"
    )

    readiness = read_csv(
        "docs/g0_g1_readiness_checklist.csv"
    )

    checks = read_csv(
        "docs/week1_verification_checklist.csv"
    )

    final = {
        int(r["horizon_weeks"]): r
        for r in read_csv(
            "docs/horizon_eligibility_summary.csv"
        )
        if r["fold_id"] == "FINAL_TEST"
        and r["role"] == "EVALUATION"
    }

    require(
        verification["checks_failed"] == "0",
        "Verification failed"
    )

    require(
        verification["training_authorized"] == "False",
        "Unexpected training authorization"
    )

    require(
        len(readiness) == 27,
        "Unexpected readiness control count"
    )

    # ------------------------------------------
    # 1. DELIVERABLE INVENTORY
    # ------------------------------------------

    deliverables = [
        {
            "relative_path": row["relative_path"],
            "category": row["category"],
            "size_bytes": row["size_bytes"],
            "sha256": row["sha256"],
            "delivery_status": "LOCAL_REVIEW_ONLY",
            "git_upload_approved": False
        }
        for row in inventory
        if row["category"] in (
            "PROJECT_PRODUCT",
            "ROOT_OR_REFERENCE_FILE"
        )
    ]

    # ------------------------------------------
    # 2. BLOCKER INVENTORY
    # ------------------------------------------

    blockers = []

    for row in readiness:
        if row["status"] == "DESIGN_COMPLETED":
            continue

        blockers.append({
            "blocker_id": pick_field(
                row,
                ["check_id", "control_id", "requirement_id"],
                "readiness identifier"
            ),
            "gate": pick_field(
                row,
                ["gate", "gate_id", "gate_scope"],
                "gate"
            ),
            "requirement": pick_field(
                row,
                ["requirement", "control", "control_name"],
                "requirement"
            ),
            "status": row["status"],
            "remaining_action": pick_field(
                row,
                ["remaining_action", "required_action",
                 "next_action"],
                "remaining action"
            ),
            "resolution_evidence": "",
            "resolved": False
        })

    counts = Counter(
        row["status"] for row in readiness
    )

    require(
        counts["DESIGN_COMPLETED"] == 6
        and counts["BLOCKED"] == 11
        and counts["PENDING_APPROVAL"] == 7
        and counts["PENDING_IMPLEMENTATION"] == 3
        and len(blockers) == 21,
        "Readiness status mismatch"
    )

    horizon_table = (
        "| Horizon | Conditional cashflow | Conditional joint |\n"
        "|---|---:|---:|\n"
        + "\n".join(
            f"| {h} weeks | "
            f"{final[h]['complete_cashflow_windows']} | "
            f"{final[h]['conditional_joint_windows']} |"
            for h in [4, 8, 12]
        )
    )

    review_text = "\n".join(
        f"- {row['check_name']}: "
        f"{row['evidence']}. {row['note']}"
        for row in checks
        if row["status"] == "REVIEW_REQUIRED"
    )

    blocker_text = "\n".join(
        f"- {row['blocker_id']} - "
        f"{row['requirement']}: "
        f"{row['remaining_action']}."
        for row in blockers
        if row["status"] == "BLOCKED"
    )

    approval_text = "\n".join(
        f"- {row['requirement']}: "
        f"{row['remaining_action']}."
        for row in blockers
        if row["status"] == "PENDING_APPROVAL"
    )

    implementation_text = "\n".join(
        f"- {row['requirement']}: "
        f"{row['remaining_action']}."
        for row in blockers
        if row["status"] == "PENDING_IMPLEMENTATION"
    )

    write_csv(
        "docs/week1_deliverables.csv",
        deliverables
    )

    write_csv(
        "docs/week1_blockers.csv",
        blockers
    )

    # ------------------------------------------
    # 3. WEEK 1 COMPLETION REPORT
    # 20 SECTIONS
    # ------------------------------------------

    write_md(
        "docs/week1_completion_report.md",
        "ACC-AI-02 - Bao cao tong ket tuan 1",
        [
            (
                "1. Pham vi nhiem vu",
                "TV5: Cash Forecast ACC-AI-02, "
                "ACC-MF-07 va tich hop MF-05. "
                "Pham vi bao cao gom khao sat, "
                "kiem tra du lieu va thiet ke tuan 1."
            ),

            (
                "2. Moi truong phat trien",
                "Python local va dependency consistency "
                "da duoc kiem tra. "
                f"Unit test: {verification['unit_test_result']}. "
                "Fresh environment reproduction "
                "chua thuc hien."
            ),

            (
                "3. Khao sat dataset",
                "Berka la nguon pilot co dieu kien. "
                "Barnet tham khao AP. "
                "Mendeley tham khao AR/AP. "
                "Khong ghep ba dataset. "
                "Chua co nguon du lieu duoc xac nhan "
                "dap ung day du yeu cau."
            ),

            (
                "4. Chat luong du lieu",
                "Berka da duoc kiem tra khoa, ngay, "
                "giao dich, gia tri thieu va tinh nhat quan. "
                "Bao cao chi tiet nam trong docs/. "
                "Day la bang chung audit da ghi nhan, "
                "khong phai ket qua chay lai toan bo pipeline."
            ),

            (
                "5. Weekly cashflow",
                f"Selected accounts: "
                f"{verification['selected_accounts']}. "
                f"Weekly rows: "
                f"{verification['weekly_rows']}. "
                f"Observed: "
                f"{verification['observed_weeks']}. "
                f"Unobserved: "
                f"{verification['unobserved_weeks']}. "
                f"Cashflow equation checks: "
                f"{verification['cashflow_equation_checks']}. "
                "Missing money is not zero."
            ),

            (
                "6. Balance reconstruction",
                "So du tai dung chi co gia tri "
                "kiem tra noi bo co dieu kien. "
                "Chua xac minh opening balance doc lap "
                "va target ending balance."
            ),

            (
                "7. Input and output contract",
                "Input/output contract va custom validator "
                "da duoc thiet ke. Unit test local "
                "khong thay the ERP integration test. "
                "JSON syntax validation khong dong nghia "
                "full JSON Schema engine validation."
            ),

            (
                "8. Feature engineering design",
                f"{exp['feature_registry_count']} features; "
                f"{exp['ar_ap_features']} AR/AP features; "
                f"{exp['approved_features']} approved features. "
                "Chua tao feature matrix."
            ),

            (
                "9. Temporal split design",
                "Ba validation folds va mot final test. "
                "Chronological expanding-window design. "
                "Final pilot coverage da duoc xem truoc; "
                "untouched holdout chua duoc xac minh."
            ),

            (
                "10. Horizon feasibility",
                horizon_table
                + "\n\nThese are conditional window counts, "
                "not verified independent training samples."
            ),

            (
                "11. Experiment design",
                f"{exp['experiment_methods']} methods; "
                f"{exp['experiment_matrix_rows']} combinations; "
                f"{exp['zero_target_experiment_rows']} "
                "zero-target rows. "
                "LightGBM la ung vien, chua chon model cuoi."
            ),

            (
                "12. Evaluation design",
                f"{ev['metric_definitions']} metrics; "
                f"{ev['evaluation_slices']} slices; "
                "seeds 42, 102, 2026. "
                "Chua co WAPE, MASE hay Pinball Loss thuc te."
            ),

            (
                "13. Hard cases and integration",
                f"{ev['hard_case_design_rows']} "
                "hard-case designs; "
                f"{ev['error_analysis_slots']} "
                "empty error slots; "
                f"{ev['integration_test_plans']} "
                "integration plans. "
                "Actual model errors and ERP tests executed: 0."
            ),

            (
                "14. Local verification",
                f"Pre-report inventory: "
                f"{verification['inventory_files']} files. "
                f"Passed checks: "
                f"{verification['checks_passed']}. "
                f"Failed checks: "
                f"{verification['checks_failed']}. "
                f"Manual reviews: "
                f"{verification['checks_requiring_review']}. "
                f"Historical hashes: "
                f"{verification['historical_hash_matches']}/"
                f"{verification['historical_hash_inventory']}."
            ),

            (
                "15. Remaining manual reviews",
                review_text
            ),

            (
                "16. Blocked controls",
                blocker_text
            ),

            (
                "17. Approvals and incomplete controls",
                approval_text
                + "\n\n"
                + implementation_text
            ),

            (
                "18. Publication status",
                "G10.2 deferred by user. "
                "No staging, commit, push or remote "
                "synchronization performed by this script. "
                "All products remain local."
            ),

            (
                "19. Gate status",
                "G0=PENDING. G1=PENDING. "
                "Training authorization=FALSE. "
                "Official manifest not created. "
                "No actual model trained."
            ),

            (
                "20. Week 1 conclusion",
                "Week 1 design and local verification "
                "evidence have been consolidated. "
                "The report remains a draft pending "
                "human review and a recorded G0 decision. "
                "No claim of final acceptance is made."
            )
        ]
    )

    # ------------------------------------------
    # 4. G0 REVIEW REQUEST
    # 8 SECTIONS
    # ------------------------------------------

    write_md(
        "docs/g0_review_request.md",
        "ACC-AI-02 - G0 Review Request",
        [
            (
                "Request",
                "Request Leader/lecturer review of "
                "Week 1 dataset survey and "
                "experimental design."
            ),

            (
                "Proposed dataset option",
                "Option B: Berka conditional "
                "feasibility pilot; Barnet and "
                "Mendeley separate reference sources."
            ),

            (
                "Evidence",
                "Dataset assessments, data quality reports, "
                "contract tests, feature registry, temporal "
                "split and experiment design documents."
            ),

            (
                "Known limitations",
                blocker_text
            ),

            (
                "Decisions requested",
                approval_text
            ),

            (
                "Dataset decision",
                "Request approval of the dataset proposal "
                "or an explicitly documented alternative. "
                "Do not silently remove required AR/AP "
                "or ending-balance targets."
            ),

            (
                "Approval record",
                "Reviewer: PENDING\n\n"
                "Decision: PENDING\n\n"
                "Conditions: PENDING\n\n"
                "Approval evidence: PENDING"
            ),

            (
                "Training restriction",
                "Training remains unauthorized. "
                "G0 and G1 approval evidence is absent. "
                "This document is a request, "
                "not an approval record."
            )
        ]
    )

    # ------------------------------------------
    # 5. LEADER REPORT
    # 8 SECTIONS
    # ------------------------------------------

    write_md(
        "reports/TV5_week1_report.md",
        "TV5 - Bao cao Leader tuan 1",
        [
            (
                "Nhiem vu",
                "ACC-AI-02: Du bao dong tien; "
                "thiet ke tich hop ACC-MF-07 vao MF-05."
            ),

            (
                "Cong viec da thuc hien",
                "Khao sat 3 dataset, kiem tra Berka, "
                "xay dung weekly cashflow, tai dung so du, "
                "thiet ke contract, feature, split "
                "va experiment."
            ),

            (
                "So lieu chinh",
                f"{verification['selected_accounts']} "
                "candidate accounts; "
                f"{verification['weekly_rows']} "
                "weekly rows; "
                f"{verification['observed_weeks']} "
                "observed weeks; "
                f"{verification['unobserved_weeks']} "
                "unobserved weeks; "
                f"{exp['feature_registry_count']} "
                "designed features; "
                f"{exp['experiment_matrix_rows']} "
                "experiment combinations."
            ),

            (
                "Ket qua kha thi",
                horizon_table
            ),

            (
                "Trang thai readiness",
                f"Design completed: "
                f"{counts['DESIGN_COMPLETED']}; "
                f"blocked: {counts['BLOCKED']}; "
                f"pending approval: "
                f"{counts['PENDING_APPROVAL']}; "
                f"pending implementation: "
                f"{counts['PENDING_IMPLEMENTATION']}."
            ),

            (
                "Phuong an dataset",
                "Option B: Berka conditional pilot, "
                "Barnet AP reference, "
                "Mendeley AR/AP reference. "
                "No cross-dataset merging."
            ),

            (
                "Gioi han cua ket qua",
                "Chua co model trained, metric thuc te "
                "hay ket qua integration test. "
                "G0/G1 chua duoc phe duyet."
            ),

            (
                "Ket luan va yeu cau review",
                "De nghi Leader review ho so tuan 1 "
                "va ghi nhan quyet dinh G0. "
                "Git publication deferred by TV5."
            )
        ]
    )

    # ------------------------------------------
    # 6. PRESENTATION NOTES
    # 12 SECTIONS
    # ------------------------------------------

    write_md(
        "reports/TV5_week1_presentation_notes.md",
        "TV5 - Week 1 Presentation Notes",
        [
            (
                "Slide 1 - Assignment",
                "Cash Forecast ACC-AI-02. "
                "Weekly forecast horizons 4/8/12."
            ),

            (
                "Slide 2 - Dataset survey",
                "Berka, Barnet, Mendeley. Explain why "
                "no source is fully compliant."
            ),

            (
                "Slide 3 - Dataset proposal",
                "Option B. Separate reference sources. "
                "No merging."
            ),

            (
                "Slide 4 - Data quality",
                "Show quality reports and "
                "missing-money policy."
            ),

            (
                "Slide 5 - Weekly cashflow",
                f"{verification['selected_accounts']} "
                "candidate accounts, "
                f"{verification['weekly_rows']} weekly rows, "
                f"{verification['observed_weeks']} observed, "
                f"{verification['unobserved_weeks']} unobserved."
            ),

            (
                "Slide 6 - Balance feasibility",
                "Conditional reconstruction is not "
                "verified accounting balance truth."
            ),

            (
                "Slide 7 - Contract and features",
                "Input/output validation; "
                f"{exp['feature_registry_count']} "
                "feature definitions."
            ),

            (
                "Slide 8 - Temporal split",
                "Three validation folds "
                "and one pilot final test."
            ),

            (
                "Slide 9 - Experiment protocol",
                "B1, B2, MAIN, ABL1, ABL2. "
                f"{exp['experiment_matrix_rows']} "
                "planned combinations."
            ),

            (
                "Slide 10 - Evaluation and hard cases",
                f"{ev['metric_definitions']} metrics, "
                f"{ev['hard_case_design_rows']} "
                "hard-case designs, "
                f"{ev['error_analysis_slots']} error slots "
                f"and {ev['integration_test_plans']} "
                "integration plans."
            ),

            (
                "Slide 11 - Blockers",
                f"Present {counts['BLOCKED']} "
                "blocked controls. Explain zero "
                "verified eligible samples."
            ),

            (
                "Slide 12 - Week 1 conclusion",
                "Summarize completed design evidence, "
                "known limitations and the G0 review request. "
                "No unauthorized training. "
                "No Git publication."
            )
        ]
    )

    # ------------------------------------------
    # 7. QUESTIONS AND ANSWERS
    # 15 SECTIONS
    # ------------------------------------------

    write_md(
        "reports/TV5_week1_questions_and_answers.md",
        "TV5 - Week 1 Review Questions",
        [
            (
                "Q1. Why Berka?",
                "It provides historical account transactions "
                "for conditional cashflow feasibility analysis."
            ),

            (
                "Q2. Does Berka meet all requirements?",
                "No. Historical AR/AP, independent series, "
                "license, currency and point-in-time "
                "need review."
            ),

            (
                "Q3. Why not merge the datasets?",
                "They lack verified shared entity, "
                "currency and temporal relationships."
            ),

            (
                "Q4. Why are missing weeks not zero?",
                "Absence of a transaction record does not "
                "prove a complete zero-cashflow week."
            ),

            (
                "Q5. Are 20 accounts independent companies?",
                "No such claim has been verified."
            ),

            (
                "Q6. Why LightGBM?",
                "It is a proposed CPU-friendly quantile "
                "regression candidate, not a selected model."
            ),

            (
                "Q7. What are B1 and B2?",
                "Seasonal naive and AR/AP due-date schedule."
            ),

            (
                "Q8. What are the ablations?",
                "Remove AR/AP features; forecast net directly."
            ),

            (
                "Q9. How is leakage controlled?",
                "Chronological splits, past-only features, "
                "train-only fitting and as-of requirements. "
                "Production controls are not yet verified."
            ),

            (
                "Q10. Is the final test untouched?",
                "Untouched holdout status is not verified. "
                "Pilot coverage has already been inspected."
            ),

            (
                "Q11. Why is H12 coverage zero?",
                "Under the current pilot observation and "
                "boundary rules no complete H12 final "
                "window exists."
            ),

            (
                "Q12. Can marginal quantiles be added?",
                "Not as a generally valid "
                "joint quantile method."
            ),

            (
                "Q13. Has the model achieved 10% improvement?",
                "No actual experiment has been executed."
            ),

            (
                "Q14. Are 30 integration tests passed?",
                "No. They are planned scenarios only."
            ),

            (
                "Q15. Has Week 1 been officially accepted?",
                "No. The local design package remains "
                "a draft. Human review and a recorded "
                "G0 decision are pending."
            )
        ]
    )

    print("[PASS] Deliverable inventory generated")
    print("[PASS] Blocker register:", len(blockers))
    print("[PASS] Week 1 completion report generated")
    print("[PASS] G0 review request generated")
    print("[PASS] Leader report generated")
    print("[PASS] Presentation notes generated")
    print("[PASS] Review questions generated")
    print("[PASS] Week 2 plan excluded")


if __name__ == "__main__":
    main()