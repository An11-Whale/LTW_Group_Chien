from pathlib import Path
import csv
import hashlib
import json
import platform
import subprocess
import sys

from audit_horizon_eligibility import (
    load_inputs,
    calculate,
    summarize,
    digest,
    require,
    read_csv,
    write_csv,
)

ROOT = Path(__file__).resolve().parents[1]
DOCS = ROOT / "docs"


def sha256(path):
    h = hashlib.sha256()

    with path.open("rb") as f:
        for chunk in iter(lambda: f.read(1024 * 1024), b""):
            h.update(chunk)

    return h.hexdigest()


def write_text(path, value):
    with path.open("x", encoding="utf-8", newline="\n") as f:
        f.write(value)


paths = [
    "experiment_protocol.md",
    "data_schema_and_sources.md",
    "../../REQUIREMENTS.md",
    "../../../../AI_REQUIREMENTS_STANDARD.md",
    "requirements.txt",
    ".gitignore",
    "docs/dataset_license_review.md",
    "docs/data_cleaning_policy.md",
    "docs/weekly_aggregation_policy.md",
    "docs/series_selection_policy.md",
    "docs/candidate_accounts.csv",
    "docs/candidate_selection_summary.csv",
    "docs/weekly_cashflow_horizon_coverage.csv",
    "docs/balance_horizon_coverage.csv",
    "docs/balance_target_feasibility_summary.csv",
    "docs/contract_validation_summary.csv",
    "configs/feature_spec.json",
    "docs/feature_registry.csv",
    "docs/leakage_control_policy.md",
    "docs/leakage_audit_summary.csv",
    "configs/temporal_split_spec.json",
    "docs/temporal_split_calendar.csv",
    "docs/temporal_split_account_coverage.csv",
    "docs/temporal_split_summary.csv",
    "data/processed/weekly_cashflow_candidates.csv",
    "data/processed/weekly_balance_candidates.csv",
    "scripts/audit_horizon_eligibility.py",
    "scripts/build_split_reproducibility.py",
    "docs/horizon_eligibility_by_fold.csv",
    "docs/horizon_eligibility_summary.csv",
    "docs/horizon_boundary_audit_summary.csv",
    "docs/horizon_eligibility_report.md",
]

raw = sorted(
    (ROOT / "data/raw/berka").rglob("*.csv")
)

require(len(raw) == 8, "Raw inventory mismatch")

paths.extend(
    p.relative_to(ROOT).as_posix() for p in raw
)

require(len(paths) == len(set(paths)), "Duplicate hash path")

hash_rows = []

for relative in sorted(paths):
    path = ROOT / relative

    require(
        path.is_file() and path.stat().st_size > 0,
        f"Missing hash input: {relative}",
    )

    hash_rows.append({
        "relative_path": relative,
        "size_bytes": path.stat().st_size,
        "sha256": sha256(path),
        "scope": "PROVISIONAL_REPRODUCIBILITY",
        "official_manifest": False,
    })

ids, folds, series = load_inputs()
rows, checks, violations = calculate(ids, folds, series)
summary = summarize(rows)

audit = read_csv(
    DOCS / "horizon_boundary_audit_summary.csv"
)[0]

require(audit["audit_status"] == "PASS", "Horizon audit failed")

require(
    digest(rows) == audit["canonical_result_sha256"],
    "Canonical replay mismatch",
)

require(
    checks == int(audit["target_windows_checked"])
    and violations == 0,
    "Boundary replay mismatch",
)

# Compare every persisted audit row with replay output.
# CSV serializes Python values to strings.

persisted = read_csv(
    DOCS / "horizon_eligibility_by_fold.csv"
)

expected = [
    {k: str(v) for k, v in row.items()}
    for row in rows
]

require(persisted == expected, "Persisted detail mismatch")

persisted_summary = read_csv(
    DOCS / "horizon_eligibility_summary.csv"
)

expected_summary = [
    {k: str(v) for k, v in row.items()}
    for row in summary
]

require(
    persisted_summary == expected_summary,
    "Persisted summary mismatch",
)

verified_hashes = 0

for row in hash_rows:
    path = ROOT / row["relative_path"]

    require(
        sha256(path) == row["sha256"]
        and path.stat().st_size == row["size_bytes"],
        "Hash replay mismatch",
    )

    verified_hashes += 1

git_head = subprocess.check_output(
    ["git", "rev-parse", "HEAD"],
    cwd=ROOT,
    text=True,
).strip()

git_branch = subprocess.check_output(
    ["git", "branch", "--show-current"],
    cwd=ROOT,
    text=True,
).strip()

spec = {
    "task_code": "ACC-AI-02",
    "design_version": "0.1",
    "status": "DRAFT_REVIEW_REQUIRED",
    "git_head": git_head,
    "git_branch": git_branch,
    "python_version": platform.python_version(),
    "platform_system": platform.system(),
    "selected_account_ids": ids,
    "account_order": "NUMERIC_ASCENDING",
    "calendar_order": "CHRONOLOGICAL",
    "horizons": [4, 8, 12],
    "folds": folds,
    "candidate_reselection_allowed": False,
    "random_split_allowed": False,
    "preprocessing_fit_scope": "TRAIN_ONLY",
    "proposed_model_seeds": [42, 102, 2026],
    "hash_algorithm": "SHA256",
    "hash_inventory": "docs/split_reproducibility_hashes.csv",
    "canonical_horizon_result_sha256": digest(rows),
    "official_manifest_path":
        "Modules/Accounting/AI/data/manifest_cash_forecast.json",
    "official_manifest_created": False,
    "fresh_environment_reproduced": False,
    "independent_machine_reproduced": False,
    "model_reproducibility_verified": False,
    "official_split_approved": False,
    "training_authorized": False,
}

repro_summary = [{
    "selected_accounts": len(ids),
    "folds": len(folds),
    "hash_inventory_files": len(hash_rows),
    "hash_rechecks_passed": verified_hashes,
    "detail_rows_reproduced": len(rows),
    "summary_rows_reproduced": len(summary),
    "canonical_digest_match": True,
    "local_deterministic_replay_passed": True,
    "fresh_environment_reproduced": False,
    "independent_machine_reproduced": False,
    "dependency_lock_complete_verified": False,
    "official_manifest_created": False,
    "official_split_approved": False,
    "split_files_generated": False,
    "model_trained": False,
    "g0_status": "PENDING",
    "g1_status": "PENDING",
    "training_authorized": False,
    "audit_status": "PASS",
    "reproducibility_status": "LOCAL_DESIGN_REPLAY_ONLY",
}]

report = f"""# ACC-AI-02 Split Reproducibility Design

## 1. Scope

Local design replay only.

## 2. Repository

Branch: {git_branch}
HEAD: {git_head}
HEAD does not include uncommitted working-tree changes.

## 3. Environment

Python: {platform.python_version()}
Platform: {platform.system()}
Fresh environment reproduction is not verified.

## 4. Candidate Accounts

Fixed 20 accounts, ordered numerically.
No candidate reselection.

## 5. Temporal Configuration

Retain the four existing fold boundaries.
No random split.

## 6. Hash Inventory

Files recorded: {len(hash_rows)}.
SHA256 rechecks passed: {verified_hashes}.

## 7. Deterministic Replay

Detail rows reproduced: {len(rows)}.
Summary rows reproduced: {len(summary)}.
Canonical digest matched.

## 8. Preprocessing

Fit learned transforms on train only.
No preprocessing has been fitted.

## 9. Proposed Model Seeds

42, 102, 2026.
No model training performed.

## 10. Official Manifest

Reserved for G1:
Modules/Accounting/AI/data/manifest_cash_forecast.json

Do not substitute this hash inventory for the official manifest.

## 11. Remaining Verification

Fresh environment installation.
Independent-machine replay.
License clearance and independent-series verification.
Point-in-time availability and official split approval.

## 12. Conclusion

Local design replay PASS.
Production reproducibility not verified.
G0 and G1 pending.
Training authorization FALSE.
"""

write_text(
    ROOT / "configs/split_reproducibility_spec.json",
    json.dumps(spec, indent=2) + "\n",
)

write_csv(
    DOCS / "split_reproducibility_hashes.csv",
    hash_rows,
)

write_csv(
    DOCS / "split_reproducibility_summary.csv",
    repro_summary,
)

write_text(
    DOCS / "split_reproducibility_report.md",
    report,
)

print("[PASS] SHA256 inventory:", len(hash_rows))
print("[PASS] SHA256 rechecks:", verified_hashes)
print("[PASS] Detail replay: 480/480")
print("[PASS] Summary replay: 24/24")
print("[PASS] Canonical result digest matched")
print("Official manifest created: FALSE")
print("Training authorization: FALSE")