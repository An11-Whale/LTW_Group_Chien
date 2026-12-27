"""Grouped week-one workflows. Select a workflow before its original CLI options."""
import sys

def run_classify_ground_truth():
    import argparse
    from pathlib import Path

    import pandas as pd


    def read_table(path):
        return pd.read_csv(
            path,
            dtype=str,
            keep_default_na=False,
            low_memory=False
        ).replace("", pd.NA)


    def classify_benchrec(data_root):

        base = data_root / "BenchRec"

        refs = read_table(
            base / "transformed"
            / "benchrec_train_references.csv"
        )

        side_a = refs.loc[
            refs["transaction_side"].eq("A")
        ].copy()

        side_b = refs.loc[
            refs["transaction_side"].eq("B")
        ].copy()

        allocation_counts = (
            side_a["A_allocation"]
            .dropna()
            .value_counts()
        )

        targets = side_b["targetAllocation"]

        exact_counts = (
            targets.map(allocation_counts)
            .fillna(0)
            .astype(int)
        )

        has_brackets = targets.str.contains(
            r"\[|\]",
            regex=True,
            na=False
        )

        has_commas = targets.str.contains(
            ",",
            regex=False,
            na=False
        )

        no_exact_match = (
            targets.notna()
            & exact_counts.eq(0)
        )

        result = pd.DataFrame({
            "source": "BenchRec",
            "transaction_id": side_b["B_id"],
            "source_group_id": side_b["matchId"],
            "target_present": targets.notna(),
            "contains_brackets": has_brackets,
            "contains_commas": has_commas,
            "exact_allocation_count": exact_counts
        })

        result["reference_status"] = (
            "UNRESOLVED_ALLOCATION"
        )

        result.loc[
            exact_counts.eq(1),
            "reference_status"
        ] = "EXACT_UNIQUE_REFERENCE"

        result.loc[
            exact_counts.gt(1),
            "reference_status"
        ] = "AMBIGUOUS_REFERENCE"

        result.loc[
            has_brackets & no_exact_match,
            "reference_status"
        ] = "POSSIBLE_GROUP_REFERENCE"

        result.loc[
            targets.isna(),
            "reference_status"
        ] = "UNKNOWN_TARGET"

        # Reference status is not a training label.
        result["relevance_label"] = pd.NA
        result["review_status"] = "PENDING"

        print("\nBENCHREC GROUND TRUTH AUDIT")
        print("-" * 60)

        print("Total Side B records:", len(result))

        print(
            "Bracket targets without exact match:",
            int((has_brackets & no_exact_match).sum())
        )

        print(
            "Bracket targets with exact match:",
            int((has_brackets & exact_counts.gt(0)).sum())
        )

        print(
            "Unmatched targets without brackets:",
            int((no_exact_match & ~has_brackets).sum())
        )

        print("\nReference status distribution:")

        print(
            result["reference_status"]
            .value_counts()
            .to_string()
        )

        output_dir = base / "transformed"

        result.to_csv(
            output_dir / "ground_truth_audit.csv",
            index=False,
            encoding="utf-8-sig"
        )

        return result


    def classify_moteml(data_root):

        base = data_root / "MoteML"

        refs = read_table(
            base / "transformed"
            / "matching_references.csv"
        )

        result = refs[
            [
                "source",
                "region",
                "context_id",
                "reference_status"
            ]
        ].copy()

        result["relevance_label"] = pd.NA
        result["review_status"] = "PENDING"

        print("\nMOTEML GROUND TRUTH AUDIT")
        print("-" * 60)

        print("Total contexts:", len(result))

        print(
            result["reference_status"]
            .value_counts()
            .to_string()
        )

        result.to_csv(
            base / "transformed"
            / "ground_truth_audit.csv",
            index=False,
            encoding="utf-8-sig"
        )

        return result


    def summarize(result, source):

        summary = (
            result["reference_status"]
            .value_counts()
            .rename_axis("reference_status")
            .reset_index(name="count")
        )

        summary.insert(0, "source", source)

        summary["percentage"] = (
            summary["count"] / len(result) * 100
        ).round(4)

        return summary


    def main():

        parser = argparse.ArgumentParser()

        parser.add_argument(
            "--data-root",
            type=Path,
            required=True
        )

        args = parser.parse_args()

        benchrec = classify_benchrec(args.data_root)
        moteml = classify_moteml(args.data_root)

        report = pd.concat(
            [
                summarize(benchrec, "BenchRec"),
                summarize(moteml, "MoteML")
            ],
            ignore_index=True
        )

        output_dir = (
            args.data_root / "assessment_reports"
        )

        output_dir.mkdir(
            parents=True,
            exist_ok=True
        )

        output_path = (
            output_dir
            / "reference_distribution.csv"
        )

        report.to_csv(
            output_path,
            index=False,
            encoding="utf-8-sig"
        )

        print("\n" + "=" * 60)
        print("REFERENCE DISTRIBUTION SUMMARY")
        print("=" * 60)

        print(report.to_string(index=False))

        print("\nVerified positive labels: 0")
        print("Verified negative labels: 0")
        print("Verified hard-negative labels: 0")
        print("Status: PENDING_G0")
        print("Report:", output_path)

        print("\nNo source records modified.")
        print("No training labels fabricated.")


    main()


def run_decode_benchrec_allocations():
    import argparse
    import json
    from collections import defaultdict
    from pathlib import Path

    import pandas as pd


    def parse_target(value):
        value = str(value).strip()

        if not value:
            return [], "UNKNOWN_TARGET"

        if value.startswith("[") and value.endswith("]"):
            members = [
                item.strip()
                for item in value[1:-1].split(",")
            ]

            if (
                len(members) < 2
                or any(not item for item in members)
                or any("[" in item or "]" in item for item in members)
            ):
                return [], "INVALID_GROUP_FORMAT"

            return members, "GROUP_TARGET"

        if any(char in value for char in "[],"):
            return [], "INVALID_TARGET_FORMAT"

        return [value], "SINGLE_TARGET"


    def main():
        parser = argparse.ArgumentParser()

        parser.add_argument(
            "--data-root",
            required=True
        )

        args = parser.parse_args()

        base_dir = Path(args.data_root) / "BenchRec"

        transformed_dir = base_dir / "transformed"
        reports_dir = base_dir / "reports"

        reports_dir.mkdir(
            parents=True,
            exist_ok=True
        )

        reference_path = (
            transformed_dir
            / "benchrec_train_references.csv"
        )

        df = pd.read_csv(
            reference_path,
            dtype=str,
            keep_default_na=False,
            low_memory=False
        )

        required_columns = {
            "transaction_side",
            "A_id",
            "B_id",
            "A_allocation",
            "targetAllocation",
            "matchId"
        }

        missing = required_columns - set(df.columns)

        if missing:
            raise ValueError(
                f"Missing columns: {missing}"
            )

        side_a = df[
            df["transaction_side"] == "A"
        ].copy()

        side_b = df[
            df["transaction_side"] == "B"
        ].copy()

        if side_a["A_id"].duplicated().any():
            raise ValueError("Duplicate Side A IDs.")

        if side_b["B_id"].duplicated().any():
            raise ValueError("Duplicate Side B IDs.")

        if (
            side_a["A_id"].str.strip().eq("").any()
            or side_b["B_id"].str.strip().eq("").any()
        ):
            raise ValueError("Missing transaction IDs.")

        allocation_index = defaultdict(list)

        for row in side_a.itertuples(index=False):
            allocation = row.A_allocation.strip()

            if not allocation:
                continue

            if any(char in allocation for char in "[],"):
                raise ValueError(
                    "Unexpected allocation delimiter."
                )

            allocation_index[allocation].append({
                "ledger_id": row.A_id,
                "match_id": row.matchId
            })

        results = []

        for row in side_b.itertuples(index=False):

            members, target_type = parse_target(
                row.targetAllocation
            )

            missing_members = 0
            ambiguous_members = 0
            historical_missing = 0
            historical_ambiguous = 0

            repeated_members = (
                len(members) - len(set(members))
            )

            resolved_ids = []
            historical_ids = []

            for member in members:

                matches = allocation_index.get(
                    member,
                    []
                )

                if not matches:
                    missing_members += 1

                elif len(matches) > 1:
                    ambiguous_members += 1

                else:
                    resolved_ids.append(
                        matches[0]["ledger_id"]
                    )

                # Historical matchId is used only
                # for ground-truth auditing.
                # It must never be a model feature.

                same_group = [
                    item
                    for item in matches
                    if row.matchId
                    and item["match_id"] == row.matchId
                ]

                if not same_group:
                    historical_missing += 1

                elif len(same_group) > 1:
                    historical_ambiguous += 1

                else:
                    historical_ids.append(
                        same_group[0]["ledger_id"]
                    )

            if not members:
                status = target_type

            elif missing_members:
                status = "MISSING_ALLOCATION_MEMBER"

            elif repeated_members:
                status = "REPEATED_ALLOCATION_MEMBER"

            elif ambiguous_members:
                status = "AMBIGUOUS_ALLOCATION"

            elif len(set(resolved_ids)) != len(members):
                status = "DUPLICATE_LEDGER_REFERENCE"

            else:
                status = "UNIQUE_REFERENCE_SET"

            if not members:
                historical_status = "NOT_APPLICABLE"

            elif not row.matchId:
                historical_status = "MISSING_MATCH_ID"

            elif repeated_members:
                historical_status = "REPEATED_MEMBER"

            elif historical_missing:
                historical_status = "HISTORICAL_MEMBER_MISSING"

            elif historical_ambiguous:
                historical_status = "HISTORICAL_MEMBER_AMBIGUOUS"

            elif len(set(historical_ids)) != len(members):
                historical_status = "DUPLICATE_LEDGER_REFERENCE"

            else:
                historical_status = "HISTORICAL_REFERENCE_RESOLVED"

            results.append({
                "source": "BenchRec",
                "transaction_id": row.B_id,
                "source_group_id": row.matchId,
                "target_type": target_type,
                "allocation_member_count": len(members),
                "missing_members": missing_members,
                "ambiguous_members": ambiguous_members,
                "repeated_members": repeated_members,
                "reference_status": status,
                "unique_reference_ids": json.dumps(
                    resolved_ids
                    if status == "UNIQUE_REFERENCE_SET"
                    else []
                ),
                "historical_missing_members": historical_missing,
                "historical_ambiguous_members": historical_ambiguous,
                "historical_status": historical_status,
                "historical_reference_ids": json.dumps(
                    historical_ids
                    if historical_status
                    == "HISTORICAL_REFERENCE_RESOLVED"
                    else []
                ),
                "review_status": "PENDING",
                "relevance_label": pd.NA
            })

        result = pd.DataFrame(results)

        if len(result) != len(side_b):
            raise ValueError("Unexpected row count.")

        if result["transaction_id"].duplicated().any():
            raise ValueError("Duplicate result IDs.")

        output_path = (
            transformed_dir
            / "decoded_allocation_references.csv"
        )

        result.to_csv(
            output_path,
            index=False,
            encoding="utf-8-sig"
        )

        report = (
            result.groupby(
                [
                    "target_type",
                    "reference_status",
                    "historical_status"
                ],
                dropna=False
            )
            .size()
            .reset_index(name="count")
        )

        report["percentage"] = (
            report["count"]
            / len(result)
            * 100
        ).round(4)

        report_path = (
            reports_dir
            / "allocation_decoding_report.csv"
        )

        report.to_csv(
            report_path,
            index=False,
            encoding="utf-8-sig"
        )

        print("=" * 65)
        print("BENCHREC ALLOCATION DECODING")
        print("=" * 65)

        print("\n1. DATA OVERVIEW")
        print("Side A:", len(side_a))
        print("Side B:", len(side_b))
        print("Decoded rows:", len(result))
        print("Distinct allocations:", len(allocation_index))

        print("\n2. TARGET TYPES")

        print(
            result["target_type"]
            .value_counts()
            .to_string()
        )

        print("\n3. REFERENCE RESOLUTION")

        print(
            result["reference_status"]
            .value_counts()
            .to_string()
        )

        print("\n4. HISTORICAL GROUP RESOLUTION")

        print(
            result["historical_status"]
            .value_counts()
            .to_string()
        )

        print("\n5. GROUP TARGET DETAILS")

        groups = result[
            result["target_type"] == "GROUP_TARGET"
        ]

        print("Group targets:", len(groups))

        print(
            "Maximum allocation members:",
            groups["allocation_member_count"].max()
        )

        print(
            "Groups with missing members:",
            (groups["missing_members"] > 0).sum()
        )

        print(
            "Groups with ambiguous members:",
            (groups["ambiguous_members"] > 0).sum()
        )

        print(
            "Groups with repeated members:",
            (groups["repeated_members"] > 0).sum()
        )

        print(
            "Historically resolved group targets:",
            (
                groups["historical_status"]
                == "HISTORICAL_REFERENCE_RESOLVED"
            ).sum()
        )

        print("\n6. OUTPUT FILES")
        print(output_path)
        print(report_path)

        print("\n" + "=" * 65)
        print("ALLOCATION DECODING COMPLETED")
        print("No raw data modified.")
        print("No verified labels generated.")
        print("Status: DRAFT_PENDING_G0")
        print("=" * 65)


    main()


WORKFLOWS = {
    'classify_ground_truth': run_classify_ground_truth,
    'decode_benchrec_allocations': run_decode_benchrec_allocations,
}

def main():
    if len(sys.argv) < 2 or sys.argv[1] in ("-h", "--help"):
        print("Usage: python " + sys.argv[0] + " WORKFLOW [OPTIONS]")
        print("Workflows:")
        for name in WORKFLOWS:
            print("  " + name)
        return
    workflow = sys.argv.pop(1)
    if workflow not in WORKFLOWS:
        raise SystemExit("Unknown workflow: " + workflow)
    WORKFLOWS[workflow]()


if __name__ == "__main__":
    main()
