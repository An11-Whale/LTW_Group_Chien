
import argparse
import json
from pathlib import Path

import pandas as pd


def read_json(path):
    if not path.is_file():
        raise FileNotFoundError(path)

    return json.loads(
        path.read_text(encoding="utf-8-sig")
    )


def read_csv(path):
    if not path.is_file():
        raise FileNotFoundError(path)

    return pd.read_csv(
        path,
        dtype=str,
        keep_default_na=False
    )


def main():

    parser = argparse.ArgumentParser()

    parser.add_argument(
        "--data-root",
        required=True
    )

    args = parser.parse_args()

    root = Path(args.data_root)

    bench = root / "BenchRec"
    mote = root / "MoteML"
    reports = root / "assessment_reports"

    reports.mkdir(
        parents=True,
        exist_ok=True
    )

    # Load existing evidence.

    generation = read_json(
        bench / "reports"
        / "candidate_generation_v2_summary.json"
    )

    coverage = read_json(
        bench / "reports"
        / "candidate_coverage_v2_summary.json"
    )

    components = read_json(
        bench / "reports"
        / "split_group_feasibility_summary.json"
    )

    bench_split = read_json(
        bench / "splits"
        / "split_metadata.json"
    )

    mote_split = read_json(
        mote / "splits"
        / "split_metadata.json"
    )

    hard_cases = read_json(
        reports / "hard_case_audit_summary.json"
    )

    bench_distribution = read_csv(
        bench / "splits"
        / "split_summary.csv"
    )

    mote_distribution = read_csv(
        mote / "splits"
        / "split_summary.csv"
    )

    bench_leakage = read_csv(
        bench / "splits"
        / "leakage_report.csv"
    )

    mote_leakage = read_csv(
        mote / "splits"
        / "leakage_report.csv"
    )

    contexts = read_csv(
        bench / "candidate_preparation"
        / "draft_contexts.csv"
    )

    candidates = read_csv(
        bench / "candidate_preparation"
        / "draft_candidate_pool_v2.csv"
    )

    labels = read_csv(
        bench / "candidate_preparation"
        / "draft_candidate_label_audit_v2.csv"
    )

    # Validate consistency across evidence.

    if contexts["context_id"].duplicated().any():
        raise ValueError("Duplicate context IDs.")

    if candidates["candidate_id"].duplicated().any():
        raise ValueError("Duplicate candidate IDs.")

    if labels["candidate_id"].duplicated().any():
        raise ValueError("Duplicate label IDs.")

    if len(contexts) != generation["total_contexts"]:
        raise ValueError("Context count mismatch.")

    if len(candidates) != generation["candidate_objects"]:
        raise ValueError("Candidate count mismatch.")

    if len(candidates) != coverage["total_candidates"]:
        raise ValueError("Coverage count mismatch.")

    if set(candidates["candidate_id"]) != set(
        labels["candidate_id"]
    ):
        raise ValueError("Candidate/label mismatch.")

    candidate_context_map = candidates.set_index(
        "candidate_id"
    )["context_id"]

    expected_contexts = labels[
        "candidate_id"
    ].map(candidate_context_map)

    if not expected_contexts.eq(
        labels["context_id"]
    ).all():
        raise ValueError(
            "Candidate/label context mismatch."
        )

    if not set(candidates["context_id"]).issubset(
        set(contexts["context_id"])
    ):
        raise ValueError("Unknown candidate context.")

    if pd.to_numeric(
        bench_distribution["contexts"]
    ).sum() != len(contexts):
        raise ValueError("Split context count mismatch.")

    if pd.to_numeric(
        bench_distribution["candidate_objects"]
    ).sum() != len(candidates):
        raise ValueError("Split candidate count mismatch.")

    # Count only explicitly verified labels.

    verified = labels[
        labels["review_status"]
        .str.upper().eq("VERIFIED")
        & labels["relevance_label"].isin(["0", "1"])
    ]

    verified_positive = int(
        verified["relevance_label"].eq("1").sum()
    )

    verified_negative = int(
        verified["relevance_label"].eq("0").sum()
    )

    verified_hard = int(
        (
            verified["relevance_label"].eq("0")
            & verified["is_hard_negative"]
            .str.lower().eq("true")
        ).sum()
    )

    hard_percent = (
        verified_hard / verified_negative * 100
        if verified_negative
        else None
    )

    draft_distribution = {
        str(key): int(value)
        for key, value in labels[
            "draft_label_status"
        ].value_counts().items()
    }

    if draft_distribution != coverage[
        "draft_label_distribution"
    ]:
        raise ValueError(
            "Draft label distribution mismatch."
        )

    # Verify recorded ID overlap checks.

    def check_leakage(frame):

        if frame.empty:
            raise ValueError("Empty leakage report.")

        columns = set(frame.columns)

        # BenchRec: one row per leakage check.

        bench_columns = {
            "split_a",
            "split_b",
            "check_type",
            "overlap_count",
            "passed"
        }

        # MoteML: three checks per split pair.

        mote_overlap_columns = [
            "context_overlap",
            "entity_overlap",
            "reference_ledger_overlap"
        ]

        mote_columns = {
            "split_a",
            "split_b",
            *mote_overlap_columns
        }

        def validate_counts(values):

            numbers = pd.to_numeric(
                values,
                errors="raise"
            )

            if (
                numbers.isna().any()
                or numbers.lt(0).any()
                or numbers.mod(1).ne(0).any()
            ):
                raise ValueError(
                    "Invalid leakage overlap count."
                )

            return numbers

        def validate_split_pairs(data, expected_pairs):

            actual_pairs = [
                frozenset((a, b))
                for a, b in zip(
                    data["split_a"],
                    data["split_b"]
                )
            ]

            if set(actual_pairs) != expected_pairs:
                raise ValueError(
                    "Unexpected or missing split pairs."
                )

            return actual_pairs

        # FORMAT 1: BenchRec.

        if bench_columns.issubset(columns):

            expected_pairs = {
                frozenset((
                    "draft_train",
                    "draft_validation"
                )),
                frozenset((
                    "draft_train",
                    "draft_test"
                )),
                frozenset((
                    "draft_validation",
                    "draft_test"
                ))
            }

            expected_checks = {
                "context_id",
                "strict_component_id",
                "historical_group_id",
                "reference_ledger_id",
                "candidate_ledger_id",
                "combined_ledger_id",
                "candidate_id"
            }

            pairs = validate_split_pairs(
                frame,
                expected_pairs
            )

            actual_checks = list(zip(
                pairs,
                frame["check_type"]
            ))

            required_checks = {
                (pair, check)
                for pair in expected_pairs
                for check in expected_checks
            }

            if (
                len(actual_checks) != 21
                or set(actual_checks) != required_checks
            ):
                raise ValueError(
                    "Incomplete or duplicate BenchRec checks."
                )

            overlaps = validate_counts(
                frame["overlap_count"]
            )

            passed_values = (
                frame["passed"]
                .str.strip()
                .str.lower()
            )

            if not passed_values.isin(
                ["true", "false"]
            ).all():
                raise ValueError(
                    "Invalid BenchRec passed value."
                )

            return {
                "checks": len(frame),
                "total_overlap": int(
                    overlaps.sum()
                ),
                "passed": bool(
                    overlaps.eq(0).all()
                    and passed_values.eq("true").all()
                )
            }

        # FORMAT 2: MoteML.

        if mote_columns.issubset(columns):

            expected_pairs = {
                frozenset((
                    "train",
                    "validation"
                )),
                frozenset((
                    "train",
                    "test"
                )),
                frozenset((
                    "validation",
                    "test"
                ))
            }

            pairs = validate_split_pairs(
                frame,
                expected_pairs
            )

            if (
                len(pairs) != 3
                or len(set(pairs)) != 3
            ):
                raise ValueError(
                    "Incomplete or duplicate MoteML pairs."
                )

            overlap_data = frame[
                mote_overlap_columns
            ].apply(validate_counts)

            total_overlap = int(
                overlap_data.sum().sum()
            )

            check_count = int(
                overlap_data.size
            )

            return {
                "checks": check_count,
                "total_overlap": total_overlap,
                "passed": bool(
                    overlap_data.eq(0).all().all()
                )
            }

        # Never assume missing evidence means zero overlap.

        raise ValueError(
            "Unsupported leakage report schema: "
            + str(sorted(columns))
        )


    bench_checks = check_leakage(
        bench_leakage
    )

    mote_checks = check_leakage(
        mote_leakage
    )

    bench_draft_test = int(
        bench_split["draft_test_contexts"]
    )

    mote_eligible = int(
        pd.to_numeric(
            mote_distribution["contexts"]
        ).sum()
    )

    # Support draft split names used by
    # either source.

    mote_test_rows = mote_distribution[
        mote_distribution["split"]
        .str.lower()
        .isin(["test", "draft_test"])
    ]

    if len(mote_test_rows) != 1:
        raise ValueError(
            "Cannot identify MoteML draft test."
        )

    mote_draft_test = int(
        mote_test_rows.iloc[0]["contexts"]
    )

    # No exploratory partition is accepted
    # as an official independent test set.

    official_test_contexts = 0

    requirements = [
        {
            "requirement_id": "DATA-CONTEXT",
            "requirement": "Context count",
            "threshold": ">=500",
            "observed": len(contexts),
            "status": (
                "DRAFT_COUNT_MET"
                if len(contexts) >= 500
                else "NOT_MET"
            ),
            "note": (
                "Reference-conditioned exploratory "
                "sample; not an approved dataset."
            )
        },
        {
            "requirement_id": "DATA-CANDIDATE",
            "requirement": "Candidate objects",
            "threshold": ">=2000",
            "observed": len(candidates),
            "status": (
                "DRAFT_COUNT_MET"
                if len(candidates) >= 2000
                else "NOT_MET"
            ),
            "note": (
                "V2 pool; open balance and cutoff "
                "remain unverified."
            )
        },
        {
            "requirement_id": "DATA-LABEL",
            "requirement": "Verified labeled pairs",
            "threshold": ">=5000",
            "observed": len(verified),
            "status": (
                "MET"
                if len(verified) >= 5000
                else "NOT_MET"
            ),
            "note": (
                "Draft reference labels are excluded."
            )
        },
        {
            "requirement_id": "DATA-TEST",
            "requirement": "Official test contexts",
            "threshold": ">=100",
            "observed": official_test_contexts,
            "status": "NOT_MET",
            "note": (
                "Draft test partitions are not "
                "independent official test sets."
            )
        },
        {
            "requirement_id": "DATA-HARD-NEGATIVE",
            "requirement": "Verified hard negatives",
            "threshold": ">=30%",
            "observed": hard_percent,
            "status": (
                "NOT_MEASURABLE"
                if hard_percent is None
                else (
                    "MET"
                    if hard_percent >= 30
                    else "NOT_MET"
                )
            ),
            "note": (
                "Requires verified negative labels."
            )
        },
        {
            "requirement_id": "DATA-GROUP-SPLIT",
            "requirement": "Group split",
            "threshold": "Required",
            "observed": "Both sources",
            "status": "DRAFT_COMPLETED",
            "note": (
                "Official split not approved."
            )
        },
        {
            "requirement_id": "DATA-LEAKAGE",
            "requirement": "Leakage audit",
            "threshold": "Required",
            "observed": (
                bench_checks["checks"]
                + mote_checks["checks"]
            ),
            "status": (
                "PARTIAL_CHECKS_PASSED"
                if (
                    bench_checks["passed"]
                    and mote_checks["passed"]
                )
                else "FAILED"
            ),
            "note": (
                "Entity aliases, duplicate text "
                "and remaining leakage risks "
                "require review."
            )
        },
        {
            "requirement_id": "DATA-HARD-CASES",
            "requirement": "Required hard cases",
            "threshold": "Required",
            "observed": (
                hard_cases[
                    "all_required_hard_cases_verified"
                ]
            ),
            "status": "NOT_VERIFIED",
            "note": (
                "Evidence matrix available."
            )
        },
        {
            "requirement_id": "DATA-NO-MATCH",
            "requirement": "Verified no-match",
            "threshold": "Required",
            "observed": (
                hard_cases[
                    "verified_no_match_contexts"
                ]
            ),
            "status": "NOT_VERIFIED",
            "note": (
                "Missing target is not no-match."
            )
        },
        {
            "requirement_id": "DATA-LICENSE",
            "requirement": "Source usage rights",
            "threshold": "Required",
            "observed": "Pending",
            "status": "NOT_VERIFIED",
            "note": (
                "Full source-specific rights "
                "require confirmation."
            )
        },
        {
            "requirement_id": "DATA-MANIFEST",
            "requirement": "Manifest and SHA256",
            "threshold": "Required",
            "observed": "Existing manifest",
            "status": "UPDATE_REQUIRED",
            "note": (
                "Supplementary evidence must be "
                "included and rehashed."
            )
        }
    ]

    matrix = pd.DataFrame(requirements)

    summary = {
        "task_id": "ACC-AI-01",
        "flow_id": "ACC-MF-06",
        "status": "DRAFT_PENDING_G0",
        "scope": "WEEK_1_DATA_PREPARATION",
        "sources": [
            "BenchRec",
            "MoteML"
        ],
        "benchrec": {
            "exploratory_contexts": len(contexts),
            "candidate_objects": len(candidates),
            "strict_components": components[
                "strict_ledger_components"
            ]["component_count"],
            "reference_coverage_percent": coverage[
                "reference_coverage_percent"
            ],
            "coverage_by_reference_type": coverage[
                "coverage_by_reference_type"
            ],
            "draft_label_distribution": (
                draft_distribution
            ),
            "draft_test_contexts": bench_draft_test,
            "leakage": bench_checks
        },
        "moteml": {
            "eligible_draft_contexts": mote_eligible,
            "draft_test_contexts": mote_draft_test,
            "leakage": mote_checks,
            "candidate_pool_created": False
        },
        "verified_labels": {
            "positive": verified_positive,
            "negative": verified_negative,
            "hard_negative": verified_hard,
            "total": len(verified),
            "hard_negative_percent": hard_percent
        },
        "official_test_contexts": (
            official_test_contexts
        ),
        "official_training_split": False,
        "entity_mapping_fully_verified": False,
        "source_rights_fully_verified": False,
        "open_balance_verified": False,
        "official_cutoff_verified": False,
        "requirements_satisfied": False,
        "approval": {
            "G0": "PENDING",
            "G1": "NOT_COMPLETED"
        },
        "requirements": requirements
    }

    matrix_path = (
        reports / "dataset_requirement_matrix.csv"
    )

    summary_path = (
        reports / "dataset_requirement_summary.json"
    )

    matrix.to_csv(
        matrix_path,
        index=False,
        encoding="utf-8-sig"
    )

    summary_path.write_text(
        json.dumps(
            summary,
            indent=4,
            ensure_ascii=False,
            allow_nan=False
        ),
        encoding="utf-8"
    )

    print("=" * 65)
    print("ACC-AI-01 DATASET REQUIREMENT AUDIT")
    print("=" * 65)

    print("\n1. EVIDENCE CONSISTENCY")
    print("Context consistency: PASSED")
    print("Candidate consistency: PASSED")
    print("Label consistency: PASSED")
    print("Split consistency: PASSED")

    print("\n2. DATASET OVERVIEW")
    print("BenchRec contexts:", len(contexts))
    print("BenchRec candidates:", len(candidates))
    print("MoteML eligible contexts:", mote_eligible)

    print("\n3. VERIFIED LABELS")
    print("Positive:", verified_positive)
    print("Negative:", verified_negative)
    print("Hard negative:", verified_hard)
    print("Total:", len(verified))
    print("Hard negative percent:", hard_percent)

    print("\n4. SPLIT AND LEAKAGE")
    print("BenchRec:", bench_checks)
    print("MoteML:", mote_checks)
    print("BenchRec draft test:", bench_draft_test)
    print("MoteML draft test:", mote_draft_test)
    print("Official test contexts:", official_test_contexts)

    print("\n5. REQUIREMENT MATRIX")

    print(
        matrix[
            [
                "requirement_id",
                "threshold",
                "observed",
                "status"
            ]
        ].to_string(index=False)
    )

    print("\n6. OUTPUT FILES")
    print(matrix_path)
    print(summary_path)

    print("\n" + "=" * 65)
    print("DATASET REQUIREMENT AUDIT COMPLETED")
    print("Requirements satisfied: False")
    print("G0: PENDING")
    print("G1: NOT_COMPLETED")
    print("No raw data modified.")
    print("No model training performed.")
    print("=" * 65)


if __name__ == "__main__":
    main()
