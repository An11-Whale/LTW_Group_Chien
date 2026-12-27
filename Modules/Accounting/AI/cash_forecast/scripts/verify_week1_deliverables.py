from pathlib import Path
from collections import Counter
from decimal import Decimal
import ast
import csv
import hashlib
import json
import subprocess
import sys

ROOT = Path.cwd()
CHECKS = []


def require(condition, message):
    if not condition:
        raise RuntimeError(message)


def check(name, condition, evidence, note=""):
    status = "PASS" if condition else "FAIL"

    CHECKS.append({
        "check_id": f"V{len(CHECKS)+1:03d}",
        "check_name": name,
        "status": status,
        "evidence": str(evidence),
        "note": note
    })

    print(f"[{status}] {name}: {evidence}")

    require(condition, name)


def review(name, evidence, note):
    CHECKS.append({
        "check_id": f"V{len(CHECKS)+1:03d}",
        "check_name": name,
        "status": "REVIEW_REQUIRED",
        "evidence": str(evidence),
        "note": note
    })

    print(f"[REVIEW] {name}: {evidence}")


def read_csv(path):
    with (ROOT / path).open(
        encoding="utf-8-sig", newline=""
    ) as f:
        sample = f.read(65536)
        f.seek(0)

        try:
            dialect = csv.Sniffer().sniff(
                sample, delimiters=",;\t"
            )
        except csv.Error:
            dialect = csv.excel

        return list(csv.DictReader(f, dialect=dialect))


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


def sha256(path):
    h = hashlib.sha256()

    with path.open("rb") as f:
        for block in iter(
            lambda: f.read(1024 * 1024), b""
        ):
            h.update(block)

    return h.hexdigest()


def run(args):
    return subprocess.run(
        args,
        cwd=ROOT,
        capture_output=True,
        text=True,
        encoding="utf-8",
        errors="replace"
    )


def excluded(path):
    return (
        "__pycache__" in path.parts
        or ".pytest_cache" in path.parts
        or path.suffix == ".pyc"
    )


def main():

    # ------------------------------------------
    # 1. FILE INVENTORY
    # ------------------------------------------

    inventory = []

    folders = [
        "docs", "configs", "scripts", "src",
        "tests", "data", "reports", "artifacts"
    ]

    for folder in folders:
        for path in sorted(
            (ROOT / folder).rglob("*")
        ):
            if not path.is_file() or excluded(path):
                continue

            rel = path.relative_to(ROOT).as_posix()

            if path.suffix.lower() in (
                ".bak", ".tmp", ".log"
            ):
                category = "TEMPORARY_REVIEW"

            elif rel.startswith("data/raw/"):
                category = "RAW_DATA_LOCAL_ONLY"

            elif rel.startswith("data/processed/"):
                category = "PROCESSED_DATA_LOCAL_ONLY"

            elif rel.startswith("data/splits/"):
                category = "SPLIT_DATA_LOCAL_ONLY"

            elif rel.startswith("artifacts/"):
                category = "ARTIFACT_LOCAL_ONLY"

            else:
                category = "PROJECT_PRODUCT"

            inventory.append({
                "relative_path": rel,
                "category": category,
                "size_bytes": path.stat().st_size,
                "sha256": sha256(path),
                "git_upload_approved": False
            })

    for rel in [
        ".gitignore",
        "requirements.txt",
        "experiment_protocol.md",
        "data_schema_and_sources.md",
        "../../REQUIREMENTS.md",
        "../../../../AI_REQUIREMENTS_STANDARD.md"
    ]:
        path = ROOT / rel

        inventory.append({
            "relative_path": rel,
            "category": "ROOT_OR_REFERENCE_FILE",
            "size_bytes": path.stat().st_size,
            "sha256": sha256(path),
            "git_upload_approved": False
        })

    check(
        "Inventory generated",
        len(inventory) > 0,
        len(inventory),
        "Pre-report inventory; not a Git allowlist"
    )

    # ------------------------------------------
    # 2. PYTHON SYNTAX
    # ------------------------------------------

    python_files = []

    for folder in ["scripts", "src", "tests"]:
        python_files.extend(
            path
            for path in (ROOT / folder).rglob("*.py")
            if not excluded(path)
            and ".tmp." not in path.name
        )

    for path in python_files:
        ast.parse(
            path.read_text(encoding="utf-8-sig"),
            filename=str(path)
        )

    check(
        "Python syntax",
        len(python_files) > 0,
        f"{len(python_files)}/{len(python_files)}"
    )

    # ------------------------------------------
    # 3. ENVIRONMENT AND UNIT TESTS
    # ------------------------------------------

    check(
        "Python minimum version",
        sys.version_info >= (3, 11),
        sys.version.split()[0]
    )

    pip_check = run([
        sys.executable, "-m", "pip", "check"
    ])

    check(
        "Installed dependency consistency",
        pip_check.returncode == 0,
        pip_check.stdout.strip()
        or pip_check.stderr.strip()
    )

    pytest = run([
        sys.executable,
        "-m", "pytest",
        "tests",
        "-q",
        "-p", "no:cacheprovider"
    ])

    print(pytest.stdout)

    if pytest.stderr:
        print(pytest.stderr)

    test_result = (
        pytest.stdout.strip().splitlines()[-1]
        if pytest.stdout.strip()
        else pytest.stderr.strip()
    )

    check(
        "Existing unit test suite",
        pytest.returncode == 0,
        test_result,
        "Unit tests are not real ERP integration tests"
    )

    review(
        "Fresh environment reproduction",
        "NOT_EXECUTED",
        "pip check does not prove reproducible installation"
    )

    # ------------------------------------------
    # 4. JSON VALIDITY
    # ------------------------------------------

    json_files = []

    for folder in ["configs", "tests"]:
        json_files.extend(
            path
            for path in (ROOT / folder).rglob("*.json")
            if not excluded(path)
        )

    for path in json_files:
        json.loads(
            path.read_text(encoding="utf-8-sig")
        )

    check(
        "JSON syntax",
        len(json_files) > 0,
        f"{len(json_files)}/{len(json_files)}",
        "JSON syntax is not full JSON Schema validation"
    )

    # ------------------------------------------
    # 5. CSV STRUCTURAL VALIDATION
    # ------------------------------------------

    csv_files = sorted(
        (ROOT / "docs").rglob("*.csv")
    )

    csv_rows_checked = 0

    for path in csv_files:
        with path.open(
            encoding="utf-8-sig", newline=""
        ) as f:
            sample = f.read(65536)
            f.seek(0)

            try:
                dialect = csv.Sniffer().sniff(
                    sample, delimiters=",;\t"
                )
            except csv.Error:
                dialect = csv.excel

            reader = csv.reader(
                f, dialect=dialect, strict=True
            )

            header = next(reader, None)

            require(
                header
                and all(x.strip() for x in header),
                f"Invalid CSV header: {path}"
            )

            require(
                len(header) == len(set(header)),
                f"Duplicate CSV header: {path}"
            )

            for line, row in enumerate(reader, 2):
                if not row:
                    continue

                require(
                    len(row) == len(header),
                    f"CSV width mismatch: {path}:{line}"
                )

                csv_rows_checked += 1

    check(
        "Documentation CSV structure",
        len(csv_files) > 0,
        f"{len(csv_files)} files; "
        f"{csv_rows_checked} rows"
    )

    # ------------------------------------------
    # 6. IMPORTANT RECORD COUNTS
    # ------------------------------------------

    expected_counts = {
        "docs/candidate_accounts.csv": 20,
        "data/processed/weekly_cashflow_candidates.csv": 4814,
        "data/processed/weekly_balance_candidates.csv": 4814,
        "docs/weekly_cashflow_horizon_coverage.csv": 300,
        "docs/balance_horizon_coverage.csv": 300,
        "docs/schema_field_mapping.csv": 58,
        "docs/feature_registry.csv": 110,
        "docs/temporal_split_calendar.csv": 4,
        "docs/horizon_eligibility_by_fold.csv": 480,
        "docs/horizon_eligibility_summary.csv": 24,
        "docs/forecast_target_registry.csv": 12,
        "docs/experiment_method_registry.csv": 5,
        "docs/experiment_matrix.csv": 60,
        "docs/experiment_feasibility_report.csv": 60,
        "docs/metric_registry.csv": 12,
        "docs/evaluation_slice_registry.csv": 12,
        "docs/hard_case_registry.csv": 6,
        "docs/error_analysis_template.csv": 20,
        "docs/integration_test_plan.csv": 30,
        "docs/manifest_field_review.csv": 15,
        "docs/g0_g1_readiness_checklist.csv": 27
    }

    for path, expected in expected_counts.items():
        actual = len(read_csv(path))

        check(
            f"Record count: {path}",
            actual == expected,
            f"{actual}/{expected}"
        )

    # ------------------------------------------
    # 7. WEEKLY DATA CROSSCHECK
    # ------------------------------------------

    cash = read_csv(
        "data/processed/weekly_cashflow_candidates.csv"
    )

    balance = read_csv(
        "data/processed/weekly_balance_candidates.csv"
    )

    candidates = read_csv(
        "docs/candidate_accounts.csv"
    )

    ids = {r["account_id"] for r in candidates}

    cash_keys = {
        (r["account_id"], r["week_start"])
        for r in cash
    }

    balance_keys = {
        (r["account_id"], r["week_start"])
        for r in balance
    }

    check(
        "Weekly cashflow and balance keys",
        len(cash_keys) == len(cash)
        and len(balance_keys) == len(balance)
        and cash_keys == balance_keys,
        len(cash_keys)
    )

    check(
        "Fixed candidate account set",
        len(ids) == 20
        and {r["account_id"] for r in cash} == ids
        and {r["account_id"] for r in balance} == ids,
        len(ids)
    )

    observed = [
        r for r in cash
        if r["observation_status"].upper()
        == "OBSERVED"
    ]

    missing = [
        r for r in cash
        if r["observation_status"].upper()
        == "UNOBSERVED"
    ]

    check(
        "Weekly observation counts",
        len(observed) == 4006
        and len(missing) == 808
        and len(observed) + len(missing) == len(cash),
        f"observed={len(observed)}; "
        f"missing={len(missing)}"
    )

    check(
        "Missing money not imputed",
        all(
            r[field].strip() == ""
            for r in missing
            for field in [
                "inflow_actual",
                "outflow_actual",
                "net_cashflow"
            ]
        ),
        len(missing)
    )

    equation_checks = 0

    for row in observed:
        inflow = Decimal(row["inflow_actual"])
        outflow = Decimal(row["outflow_actual"])
        net = Decimal(row["net_cashflow"])

        require(
            inflow.is_finite()
            and outflow.is_finite()
            and net.is_finite(),
            "Non-finite observed money"
        )

        require(
            inflow >= 0
            and outflow >= 0
            and inflow - outflow == net,
            "Weekly cashflow equation mismatch"
        )

        equation_checks += 1

    check(
        "Observed cashflow equations",
        equation_checks == len(observed),
        equation_checks
    )

    # ------------------------------------------
    # 8. RECORDED DESIGN AUDITS
    # ------------------------------------------

    audit_files = [
        "docs/feature_design_summary.csv",
        "docs/leakage_audit_summary.csv",
        "docs/temporal_split_summary.csv",
        "docs/horizon_boundary_audit_summary.csv",
        "docs/split_reproducibility_summary.csv",
        "docs/experiment_design_summary.csv",
        "docs/evaluation_readiness_summary.csv"
    ]

    for path in audit_files:
        row = one(path)

        check(
            f"Recorded design audit: {path}",
            row.get("audit_status") == "PASS",
            row.get("audit_status"),
            "Reads previous audit evidence"
        )

        check(
            f"Training restriction: {path}",
            row.get("training_authorized") == "False",
            row.get("training_authorized")
        )

    contract = one(
        "docs/contract_validation_summary.csv"
    )

    check(
        "Recorded contract validation",
        contract.get("validation_status") == "PASS",
        contract.get("validation_status")
    )

    exp = one(
        "docs/experiment_design_summary.csv"
    )

    ev = one(
        "docs/evaluation_readiness_summary.csv"
    )

    check(
        "No executed experiments",
        exp["executed_experiments"] == "0"
        and exp["authorized_experiments"] == "0",
        "0 authorized; 0 executed"
    )

    check(
        "No fabricated evaluation results",
        ev["metrics_computed"] == "False"
        and ev["actual_model_errors_analyzed"] == "0"
        and ev["integration_tests_executed"] == "0",
        "No measured metrics or integration results"
    )

    # ------------------------------------------
    # 9. HORIZON COVERAGE
    # ------------------------------------------

    final_rows = [
        r for r in read_csv(
            "docs/horizon_eligibility_summary.csv"
        )
        if r["fold_id"] == "FINAL_TEST"
        and r["role"] == "EVALUATION"
    ]

    final = {
        int(r["horizon_weeks"]): r
        for r in final_rows
    }

    check(
        "Final evaluation horizons",
        len(final_rows) == 3
        and set(final) == {4, 8, 12},
        sorted(final)
    )

    expected_cash = {4: 37, 8: 5, 12: 0}
    expected_joint = {4: 18, 8: 1, 12: 0}

    for h in [4, 8, 12]:
        check(
            f"H{h} conditional coverage",
            int(final[h]["complete_cashflow_windows"])
            == expected_cash[h]
            and int(final[h]["conditional_joint_windows"])
            == expected_joint[h],
            f"cashflow={expected_cash[h]}; "
            f"joint={expected_joint[h]}"
        )

    # ------------------------------------------
    # 10. HISTORICAL SHA256 VERIFICATION
    # ------------------------------------------

    historical_hashes = read_csv(
        "docs/split_reproducibility_hashes.csv"
    )

    hash_matches = 0
    hash_mismatches = []

    for row in historical_hashes:
        rel = row["relative_path"]
        path = ROOT / rel

        if (
            path.is_file()
            and sha256(path).lower()
            == row["sha256"].lower()
        ):
            hash_matches += 1
        else:
            hash_mismatches.append(rel)

    check(
        "G8 hash inventory count",
        len(historical_hashes) == 40
        and len({
            r["relative_path"]
            for r in historical_hashes
        }) == 40,
        len(historical_hashes)
    )

    if hash_mismatches:
        review(
            "G8 historical hash verification",
            f"{hash_matches}/{len(historical_hashes)}; "
            + "; ".join(hash_mismatches),
            "Investigate differences; "
            "never rewrite historical hashes"
        )
    else:
        check(
            "G8 historical hash verification",
            True,
            f"{hash_matches}/{len(historical_hashes)}"
        )

    # ------------------------------------------
    # 11. OFFICIAL DOCUMENTS
    # ------------------------------------------

    official = [
        "experiment_protocol.md",
        "data_schema_and_sources.md",
        "../../REQUIREMENTS.md",
        "../../../../AI_REQUIREMENTS_STANDARD.md"
    ]

    tracked_official = run([
        "git", "ls-files",
        "--error-unmatch", "--", *official
    ])

    check(
        "Official documents tracked",
        tracked_official.returncode == 0,
        "4 official documents"
    )

    diff = run([
        "git", "diff", "--quiet",
        "HEAD", "--", *official
    ])

    check(
        "Official documents unchanged from HEAD",
        diff.returncode == 0,
        "4 official documents",
        "Local HEAD comparison only"
    )

    # ------------------------------------------
    # 12. LOCAL DATA PROTECTION
    # ------------------------------------------

    ignore_probes = [
        "data/raw/__week1_probe__.csv",
        "data/processed/__week1_probe__.csv",
        "data/splits/__week1_probe__.csv",
        "artifacts/__week1_probe__.pkl",
        ".venv/__week1_probe__.txt",
        ".env",
        "__week1_probe__.bak",
        "__week1_probe__.tmp",
        "__week1_probe__.log"
    ]

    for probe in ignore_probes:
        result = run([
            "git", "check-ignore", "-q",
            "--no-index", "--", probe
        ])

        check(
            f"Ignore protection: {probe}",
            result.returncode == 0,
            "IGNORED"
        )

    tracked = run([
        "git", "ls-files", "--",
        "data/raw",
        "data/processed",
        "data/splits",
        "artifacts",
        ".venv",
        ".env"
    ])

    require(
        tracked.returncode == 0,
        "Cannot inspect tracked data"
    )

    unsafe = [
        line for line in tracked.stdout.splitlines()
        if line.strip()
        and not line.endswith("/.gitkeep")
    ]

    check(
        "No tracked protected local data",
        not unsafe,
        len(unsafe)
    )

    temporary = [
        r["relative_path"]
        for r in inventory
        if r["category"] == "TEMPORARY_REVIEW"
    ]

    if temporary:
        review(
            "Temporary and backup files",
            "; ".join(temporary),
            "Preserved; not deleted"
        )
    else:
        check(
            "Temporary and backup files",
            True,
            0
        )

    review(
        "Privacy and secret review",
        "MANUAL_REVIEW_REQUIRED",
        "Ignore checks do not prove absence "
        "of sensitive content"
    )

    review(
        "Dataset license evidence",
        "APPROVAL_PENDING",
        "Preliminary license review is not final approval"
    )

    # ------------------------------------------
    # 13. GATE SAFETY
    # ------------------------------------------

    check(
        "Official manifest not created",
        not (
            ROOT / "../data/manifest_cash_forecast.json"
        ).exists(),
        "ABSENT"
    )

    check(
        "G0 and G1 remain pending",
        ev["g0_status"] == "PENDING"
        and ev["g1_status"] == "PENDING"
        and ev["training_authorized"] == "False"
        and ev["model_trained"] == "False",
        "G0=PENDING; G1=PENDING"
    )

    review(
        "Git synchronization and publication",
        "DEFERRED_BY_USER",
        "No fetch, stage, commit or push"
    )

    check(
        "Week 2 plan excluded",
        not (
            ROOT / "docs/week2_implementation_plan.md"
        ).exists(),
        "OUT_OF_SCOPE"
    )

    # ------------------------------------------
    # 14. SAVE VERIFICATION EVIDENCE
    # ------------------------------------------

    counts = Counter(
        r["status"] for r in CHECKS
    )

    summary = {
        "inventory_files": len(inventory),
        "python_files_checked": len(python_files),
        "json_files_checked": len(json_files),
        "csv_files_checked": len(csv_files),
        "csv_rows_checked": csv_rows_checked,
        "record_count_checks": len(expected_counts),
        "unit_test_exit_code": pytest.returncode,
        "unit_test_result": test_result,
        "dependency_check_exit_code": pip_check.returncode,
        "historical_hash_inventory": len(historical_hashes),
        "historical_hash_matches": hash_matches,
        "historical_hash_mismatches": len(hash_mismatches),
        "temporary_files_found": len(temporary),
        "selected_accounts": len(ids),
        "weekly_rows": len(cash),
        "observed_weeks": len(observed),
        "unobserved_weeks": len(missing),
        "cashflow_equation_checks": equation_checks,
        "checks_total": len(CHECKS),
        "checks_passed": counts["PASS"],
        "checks_failed": counts["FAIL"],
        "checks_requiring_review": counts["REVIEW_REQUIRED"],
        "official_documents_modified_from_head": False,
        "fresh_environment_reproduced": False,
        "privacy_review_completed": False,
        "dataset_license_approved": False,
        "git_publication_deferred": True,
        "week2_plan_created": False,
        "official_manifest_created": False,
        "model_trained": False,
        "g0_status": "PENDING",
        "g1_status": "PENDING",
        "training_authorized": False,
        "audit_status": "PASS_WITH_REVIEW"
    }

    write_csv(
        "docs/week1_file_inventory.csv",
        inventory
    )

    write_csv(
        "docs/week1_verification_checklist.csv",
        CHECKS
    )

    write_csv(
        "docs/week1_verification_summary.csv",
        [summary]
    )

    print("\n[PASS] Week 1 local verification completed")
    print(
        "Remaining manual reviews:",
        counts["REVIEW_REQUIRED"]
    )


if __name__ == "__main__":
    main()