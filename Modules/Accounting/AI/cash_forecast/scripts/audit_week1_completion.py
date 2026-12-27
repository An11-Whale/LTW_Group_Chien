from pathlib import Path
from collections import Counter
import csv
import hashlib

ROOT = Path.cwd()


def require(condition, message):
    if not condition:
        raise RuntimeError(message)


def read_csv(path):
    with (ROOT / path).open(
        encoding="utf-8-sig", newline=""
    ) as f:
        return list(csv.DictReader(f))


def sha256(path):
    h = hashlib.sha256()

    with path.open("rb") as f:
        for block in iter(
            lambda: f.read(1024 * 1024), b""
        ):
            h.update(block)

    return h.hexdigest()


def pick_id(row):
    for name in [
        "check_id", "control_id", "requirement_id"
    ]:
        if name in row:
            return row[name]

    raise RuntimeError(
        "Cannot identify readiness control ID"
    )


def main():

    inventory = read_csv(
        "docs/week1_file_inventory.csv"
    )

    checks = read_csv(
        "docs/week1_verification_checklist.csv"
    )

    summaries = read_csv(
        "docs/week1_verification_summary.csv"
    )

    require(
        len(summaries) == 1,
        "Invalid summary row count"
    )

    summary = summaries[0]

    # ------------------------------------------
    # 1. INVENTORY INTEGRITY
    # ------------------------------------------

    require(
        len(inventory)
        == int(summary["inventory_files"]),
        "Inventory count mismatch"
    )

    require(
        len({
            r["relative_path"] for r in inventory
        }) == len(inventory),
        "Duplicate inventory paths"
    )

    for row in inventory:
        path = ROOT / row["relative_path"]

        require(
            path.is_file(),
            f"Inventory file missing: {path}"
        )

        require(
            path.stat().st_size == int(row["size_bytes"])
            and sha256(path) == row["sha256"],
            f"Inventory file changed: {path}"
        )

    print(
        f"[PASS] Inventory hash rechecks: "
        f"{len(inventory)}/{len(inventory)}"
    )

    # ------------------------------------------
    # 2. VERIFICATION CONSISTENCY
    # ------------------------------------------

    counts = Counter(
        r["status"] for r in checks
    )

    require(
        len(checks) == int(summary["checks_total"])
        and counts["PASS"]
        == int(summary["checks_passed"])
        and counts["FAIL"] == 0
        and counts["REVIEW_REQUIRED"]
        == int(summary["checks_requiring_review"]),
        "Verification count mismatch"
    )

    require(
        sum(counts.values()) == len(checks)
        and counts["PASS"] + counts["REVIEW_REQUIRED"]
        == len(checks),
        "Unexpected verification status"
    )

    print("[PASS] Verification summary consistency")

    # ------------------------------------------
    # 3. DELIVERABLE INVENTORY
    # ------------------------------------------

    deliverables = read_csv(
        "docs/week1_deliverables.csv"
    )

    expected = {
        r["relative_path"]: r["sha256"]
        for r in inventory
        if r["category"] in (
            "PROJECT_PRODUCT",
            "ROOT_OR_REFERENCE_FILE"
        )
    }

    actual = {
        r["relative_path"]: r["sha256"]
        for r in deliverables
    }

    require(
        actual == expected
        and len(actual) == len(deliverables),
        "Deliverable inventory mismatch"
    )

    require(
        all(
            r["git_upload_approved"] == "False"
            and r["delivery_status"] == "LOCAL_REVIEW_ONLY"
            for r in deliverables
        ),
        "Unexpected Git publication approval"
    )

    print("[PASS] Deliverable inventory consistency")

    # ------------------------------------------
    # 4. BLOCKER REGISTER
    # ------------------------------------------

    blockers = read_csv(
        "docs/week1_blockers.csv"
    )

    readiness = read_csv(
        "docs/g0_g1_readiness_checklist.csv"
    )

    expected_blockers = {
        pick_id(r): r["status"]
        for r in readiness
        if r["status"] != "DESIGN_COMPLETED"
    }

    actual_blockers = {
        r["blocker_id"]: r["status"]
        for r in blockers
    }

    require(
        actual_blockers == expected_blockers
        and len(blockers) == 21
        and len(actual_blockers) == 21,
        "Blocker inventory mismatch"
    )

    blocker_counts = Counter(
        r["status"] for r in blockers
    )

    require(
        blocker_counts["BLOCKED"] == 11
        and blocker_counts["PENDING_APPROVAL"] == 7
        and blocker_counts["PENDING_IMPLEMENTATION"] == 3,
        "Readiness status mismatch"
    )

    require(
        all(
            r["resolved"] == "False"
            and r["resolution_evidence"] == ""
            for r in blockers
        ),
        "Unexpected blocker resolution"
    )

    print("[PASS] Blocker records: 21/21")
    print("[PASS] Blocked controls: 11/11")
    print("[PASS] Pending approval controls: 7/7")
    print("[PASS] Pending implementation controls: 3/3")

    # ------------------------------------------
    # 5. REPORT STRUCTURE
    # ------------------------------------------

    reports = {
        "docs/week1_completion_report.md": 20,
        "docs/g0_review_request.md": 8,
        "reports/TV5_week1_report.md": 8,
        "reports/TV5_week1_presentation_notes.md": 12,
        "reports/TV5_week1_questions_and_answers.md": 15
    }

    sections = 0

    for rel, expected_count in reports.items():
        text = (ROOT / rel).read_text(
            encoding="utf-8"
        )

        actual_count = sum(
            line.startswith("## ")
            for line in text.splitlines()
        )

        require(
            actual_count == expected_count,
            f"Report section mismatch: {rel}"
        )

        require(
            "DRAFT_REVIEW_REQUIRED" in text,
            f"Missing draft status: {rel}"
        )

        forbidden = [
            "week2_implementation_plan",
            "week 2 implementation plan",
            "slide 12 - week 2",
            "ke hoach tuan 2",
            "kế hoạch tuần 2"
        ]

        require(
            not any(
                phrase in text.lower()
                for phrase in forbidden
            ),
            f"Excluded planning content detected: {rel}"
        )

        sections += actual_count

        print(
            f"[PASS] {rel}: "
            f"{actual_count}/{expected_count} sections"
        )

    require(
        sections == 63,
        "Total sections mismatch"
    )

    # ------------------------------------------
    # 6. REPORT DATA CROSSCHECK
    # ------------------------------------------

    completion_text = (
        ROOT / "docs/week1_completion_report.md"
    ).read_text(encoding="utf-8")

    for field in [
        "selected_accounts",
        "weekly_rows",
        "observed_weeks",
        "unobserved_weeks",
        "checks_passed",
        "checks_failed",
        "checks_requiring_review"
    ]:
        require(
            summary[field] in completion_text,
            f"Missing summary value: {field}"
        )

    final_rows = [
        r for r in read_csv(
            "docs/horizon_eligibility_summary.csv"
        )
        if r["fold_id"] == "FINAL_TEST"
        and r["role"] == "EVALUATION"
    ]

    require(
        len(final_rows) == 3,
        "Unexpected final horizon row count"
    )

    for row in final_rows:
        expected_line = (
            f"| {row['horizon_weeks']} weeks | "
            f"{row['complete_cashflow_windows']} | "
            f"{row['conditional_joint_windows']} |"
        )

        require(
            expected_line in completion_text,
            "Horizon report mismatch"
        )

    print("[PASS] Report data crosschecks")

    # ------------------------------------------
    # 7. GATE SAFETY AND EXCLUDED SCOPE
    # ------------------------------------------

    require(
        summary["g0_status"] == "PENDING"
        and summary["g1_status"] == "PENDING"
        and summary["training_authorized"] == "False"
        and summary["model_trained"] == "False"
        and summary["git_publication_deferred"] == "True",
        "Gate safety mismatch"
    )

    require(
        not (
            ROOT / "../data/manifest_cash_forecast.json"
        ).exists(),
        "Unexpected official manifest"
    )

    require(
        summary["week2_plan_created"] == "False"
        and not (
            ROOT / "docs/week2_implementation_plan.md"
        ).exists(),
        "Excluded planning product detected"
    )

    print("[PASS] Report sections: 63/63")
    print("[PASS] Week 2 implementation plan excluded")
    print("[PASS] G0/G1 safety restrictions")
    print("[PASS] Week 1 report audit completed")
    print("Human review required: TRUE")
    print("G10.2: DEFERRED")


if __name__ == "__main__":
    main()