
import argparse
import json
from decimal import Decimal
from pathlib import Path

import pandas as pd


def read_csv(path):
    return pd.read_csv(
        path,
        dtype=str,
        keep_default_na=False,
        low_memory=False
    )


def read_json(path):
    return json.loads(
        path.read_text(encoding="utf-8-sig")
    )


def main():

    parser = argparse.ArgumentParser()
    parser.add_argument("--data-root", required=True)
    args = parser.parse_args()

    root = Path(args.data_root)

    bench = root / "BenchRec"
    mote = root / "MoteML"

    reports = root / "assessment_reports"
    reports.mkdir(parents=True, exist_ok=True)

    # BENCHREC

    decoded = read_csv(
        bench / "transformed"
        / "decoded_allocation_references.csv"
    )

    business = read_csv(
        bench / "transformed"
        / "business_rule_audit_v2.csv"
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

    coverage = read_csv(
        bench / "candidate_preparation"
        / "candidate_reference_coverage_v2.csv"
    )

    ledger = read_csv(
        bench / "transformed"
        / "benchrec_train_side_a.csv"
    )

    if candidates["candidate_id"].duplicated().any():
        raise ValueError("Duplicate candidate IDs.")

    if labels["candidate_id"].duplicated().any():
        raise ValueError("Duplicate label IDs.")

    if set(candidates["candidate_id"]) != set(
        labels["candidate_id"]
    ):
        raise ValueError("Candidate/label mismatch.")

    # Unknown targets are not confirmed no-match.

    unknown_targets = int(
        decoded["target_type"]
        .eq("UNKNOWN_TARGET")
        .sum()
    )

    group_targets = int(
        decoded["target_type"]
        .eq("GROUP_TARGET")
        .sum()
    )

    missing_allocation_members = int(
        pd.to_numeric(
            decoded["missing_members"],
            errors="raise"
        ).gt(0).sum()
    )

    ambiguous_references = int(
        decoded["reference_status"]
        .eq("AMBIGUOUS_ALLOCATION")
        .sum()
    )

    passed = business[
        business["preliminary_status"]
        == "PRELIMINARY_CHECKS_PASSED"
    ]

    passed_groups = int(
        passed["candidate_type"]
        .eq("ONE_TO_MANY")
        .sum()
    )

    joined = candidates.merge(
        labels[
            [
                "candidate_id",
                "draft_label_status",
                "historical_reference_overlap"
            ]
        ],
        on="candidate_id",
        how="inner",
        validate="one_to_one"
    )

    exact_amount = joined[
        joined["amount_difference"].map(
            lambda value: Decimal(value) == 0
        )
    ].copy()

    # Same-amount alternatives require review.
    # They are not automatically different customers.

    exact_alternatives = exact_amount[
        exact_amount["draft_label_status"]
        == "HARD_NEGATIVE_REVIEW_CANDIDATE"
    ]

    exact_alternative_contexts = int(
        exact_alternatives["context_id"].nunique()
    )

    currencies = sorted(
        set(ledger["currency"]) - {""}
    )

    missing_group_references = int(
        (
            coverage["reference_type"]
            .eq("ONE_TO_MANY")
            & coverage["reference_found"]
            .str.lower().eq("false")
        ).sum()
    )

    # Multiple simultaneous audit conditions.

    combined = business.copy()

    combined["review_condition_count"] = (
        combined["review_reasons"].map(
            lambda value: len({
                item for item in value.split("|")
                if item
            })
        )
    )

    combined_review_contexts = int(
        combined["review_condition_count"]
        .ge(2).sum()
    )

    # These are audit conditions, not confirmed
    # combined business hard cases.

    # MOTEML

    mote_bank = read_csv(
        mote / "transformed"
        / "bank_transactions.csv"
    )

    mote_ledger = read_csv(
        mote / "transformed"
        / "ledger_invoices.csv"
    )

    mote_refs = read_csv(
        mote / "transformed"
        / "matching_references.csv"
    )

    if mote_refs["context_id"].duplicated().any():
        raise ValueError(
            "Duplicate MoteML context references."
        )

    if set(mote_bank["context_id"]) != set(
        mote_refs["context_id"]
    ):
        raise ValueError(
            "MoteML context/reference mismatch."
        )

    mote_refs["reference_group_size"] = (
        mote_refs["reference_ledger_ids"].map(
            lambda value: len(json.loads(value))
        )
    )

    complete = mote_refs[
        mote_refs["reference_status"]
        == "REFERENCES_PRESENT"
    ]

    incomplete = mote_refs[
        mote_refs["reference_status"]
        == "INCOMPLETE_GROUND_TRUTH"
    ]

    mote_multi = int(
        complete["reference_group_size"]
        .gt(1).sum()
    )

    mote_large_groups = int(
        complete["reference_group_size"]
        .gt(3).sum()
    )

    # Find equal recorded invoice amounts
    # belonging to different vendors.

    invoices = mote_ledger.copy()

    invoices["amount_key"] = invoices[
        "recorded_amount"
    ].map(
        lambda value: str(
            Decimal(value).normalize()
        )
    )

    amount_groups = (
        invoices.groupby(
            ["region", "amount_key"]
        )["vendor"]
        .nunique()
        .reset_index(name="vendor_count")
    )

    repeated_amount_groups = amount_groups[
        amount_groups["vendor_count"] > 1
    ]

    # Evidence matrix.

    evidence = [
        {
            "case_id": "HC01",
            "hard_case": "BANK_FEE",
            "source": "BenchRec / MoteML",
            "observed_count": None,
            "evidence_status": "NOT_VERIFIED",
            "note": (
                "Amount differences alone do not "
                "prove the existence of bank fees."
            )
        },
        {
            "case_id": "HC02",
            "hard_case": "SAME_AMOUNT_DIFFERENT_ENTITY",
            "source": "BenchRec",
            "observed_count": len(exact_alternatives),
            "evidence_status": "REVIEW_REQUIRED",
            "note": (
                "Exact-amount alternatives; "
                "entity identity not verified."
            )
        },
        {
            "case_id": "HC02",
            "hard_case": "SAME_AMOUNT_DIFFERENT_ENTITY",
            "source": "MoteML",
            "observed_count": len(
                repeated_amount_groups
            ),
            "evidence_status": "STRUCTURAL_EVIDENCE",
            "note": (
                "Region/amount groups containing "
                "multiple distinct vendor names; "
                "not verified negative candidates."
            )
        },
        {
            "case_id": "HC03",
            "hard_case": "GROUPED_INVOICES",
            "source": "BenchRec",
            "observed_count": passed_groups,
            "evidence_status": "PRELIMINARY_REFERENCE",
            "note": (
                "Multi-ledger references passing "
                "preliminary business checks."
            )
        },
        {
            "case_id": "HC03",
            "hard_case": "GROUPED_INVOICES",
            "source": "MoteML",
            "observed_count": mote_multi,
            "evidence_status": "REFERENCE_PRESENT",
            "note": (
                "Complete multi-invoice references; "
                "open balances not verified."
            )
        },
        {
            "case_id": "HC04",
            "hard_case": "WRONG_CURRENCY",
            "source": "BenchRec / MoteML",
            "observed_count": None,
            "evidence_status": "NOT_VERIFIED",
            "note": (
                "BenchRec observed currencies: "
                + ", ".join(currencies)
                + ". MoteML currency unverified."
            )
        },
        {
            "case_id": "HC05",
            "hard_case": "MISSING_LEDGER",
            "source": "MoteML",
            "observed_count": len(incomplete),
            "evidence_status": "INCOMPLETE_REFERENCE",
            "note": (
                "Incomplete reference does not "
                "prove a genuine missing-ledger case."
            )
        },
        {
            "case_id": "HC06",
            "hard_case": "NO_MATCH",
            "source": "BenchRec",
            "observed_count": unknown_targets,
            "evidence_status": "UNKNOWN_TARGET",
            "note": (
                "Missing target is not confirmed "
                "no-match ground truth."
            )
        },
        {
            "case_id": "HC07",
            "hard_case": "COMBINED_HARD_CASES",
            "source": "BenchRec",
            "observed_count": combined_review_contexts,
            "evidence_status": "REVIEW_REQUIRED",
            "note": (
                "Multiple audit conditions; "
                "business hard cases not verified."
            )
        }
    ]

    evidence_frame = pd.DataFrame(evidence)

    summary = {
        "status": "DRAFT_PENDING_G0",
        "benchrec": {
            "unknown_targets": unknown_targets,
            "group_targets": group_targets,
            "ambiguous_references": ambiguous_references,
            "missing_allocation_member_contexts": (
                missing_allocation_members
            ),
            "preliminary_passed_group_contexts": (
                passed_groups
            ),
            "exact_amount_alternative_candidates": (
                len(exact_alternatives)
            ),
            "exact_amount_alternative_contexts": (
                exact_alternative_contexts
            ),
            "observed_currencies": currencies,
            "group_references_missing_from_pool": (
                missing_group_references
            ),
            "multiple_audit_condition_contexts": (
                combined_review_contexts
            )
        },
        "moteml": {
            "total_contexts": len(mote_bank),
            "ledger_rows": len(mote_ledger),
            "complete_references": len(complete),
            "incomplete_references": len(incomplete),
            "complete_multi_invoice_references": (
                mote_multi
            ),
            "complete_groups_larger_than_three": (
                mote_large_groups
            ),
            "same_amount_multiple_vendor_groups": (
                len(repeated_amount_groups)
            )
        },
        "verified_no_match_contexts": 0,
        "verified_hard_negative_labels": 0,
        "verified_bank_fee_cases": 0,
        "verified_wrong_currency_cases": 0,
        "verified_combined_hard_cases": 0,
        "all_required_hard_cases_verified": False,
        "synthetic_cases_generated": 0,
        "verified_labels_generated": 0
    }

    evidence_path = (
        reports / "hard_case_evidence_matrix.csv"
    )

    summary_path = (
        reports / "hard_case_audit_summary.json"
    )

    evidence_frame.to_csv(
        evidence_path,
        index=False,
        encoding="utf-8-sig"
    )

    summary_path.write_text(
        json.dumps(
            summary,
            indent=4,
            ensure_ascii=False
        ),
        encoding="utf-8"
    )

    print("=" * 65)
    print("HARD CASE AND NO-MATCH AUDIT")
    print("=" * 65)

    print("\n1. BENCHREC EVIDENCE")

    for key, value in summary["benchrec"].items():
        print(f"{key}: {value}")

    print("\n2. MOTEML EVIDENCE")

    for key, value in summary["moteml"].items():
        print(f"{key}: {value}")

    print("\n3. HARD CASE EVIDENCE MATRIX")

    for item in evidence:

        print(
            f"{item['case_id']} | "
            f"{item['source']} | "
            f"{item['observed_count']} | "
            f"{item['evidence_status']}"
        )

    print("\n4. VERIFIED RESULTS")
    print("Verified no-match contexts: 0")
    print("Verified hard negatives: 0")
    print("All required hard cases verified: False")

    print("\n5. OUTPUT FILES")
    print(evidence_path)
    print(summary_path)

    print("\n" + "=" * 65)
    print("HARD CASE AUDIT COMPLETED")
    print("No synthetic cases generated.")
    print("No raw data modified.")
    print("No verified labels generated.")
    print("Status: DRAFT_PENDING_G0")
    print("=" * 65)


if __name__ == "__main__":
    main()
