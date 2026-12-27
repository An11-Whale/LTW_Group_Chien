"""Grouped week-one workflows. Select a workflow before its original CLI options."""
import sys

def run_audit_candidate_coverage():
    import argparse
    import json
    from collections import Counter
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


    def parse_ids(value):

        ids = json.loads(value)

        if not isinstance(ids, list):
            raise ValueError("Invalid ledger ID list.")

        if not ids or len(ids) != len(set(ids)):
            raise ValueError("Empty or duplicate ledger IDs.")

        return frozenset(ids)


    def percentage(value, total):

        return round(
            value / total * 100, 4
        ) if total else 0.0


    def main():

        parser = argparse.ArgumentParser()

        parser.add_argument(
            "--data-root",
            required=True
        )

        parser.add_argument(
            "--hard-amount-ratio",
            default="0.01"
        )

        parser.add_argument(
            "--hard-date-days",
            type=float,
            default=3
        )

        args = parser.parse_args()

        hard_ratio = Decimal(
            args.hard_amount_ratio
        )

        if (
            not hard_ratio.is_finite()
            or hard_ratio < 0
            or args.hard_date_days < 0
        ):
            raise ValueError("Invalid hard-negative settings.")

        base = Path(args.data_root) / "BenchRec"

        prepared = base / "candidate_preparation"
        transformed = base / "transformed"
        reports = base / "reports"

        reports.mkdir(
            parents=True,
            exist_ok=True
        )

        contexts = read_csv(
            prepared / "draft_contexts.csv"
        )

        references = read_csv(
            prepared / "draft_context_references.csv"
        )

        candidates = read_csv(
            prepared / "draft_candidate_pool.csv"
        )

        ledger = read_csv(
            transformed / "benchrec_train_side_a.csv"
        )

        if contexts["context_id"].duplicated().any():
            raise ValueError("Duplicate contexts.")

        if references["context_id"].duplicated().any():
            raise ValueError("Duplicate reference contexts.")

        if candidates["candidate_id"].duplicated().any():
            raise ValueError("Duplicate candidate IDs.")

        if ledger["transaction_id"].duplicated().any():
            raise ValueError("Duplicate ledger IDs.")

        context_ids = set(contexts["context_id"])

        if context_ids != set(references["context_id"]):
            raise ValueError("Context/reference mismatch.")

        if not set(candidates["context_id"]).issubset(
            context_ids
        ):
            raise ValueError("Unknown candidate context.")

        candidates["heuristic_rank"] = pd.to_numeric(
            candidates["heuristic_rank"],
            errors="raise"
        )

        ledger["parsed_value_date"] = pd.to_datetime(
            ledger["value_date"],
            format="mixed",
            errors="coerce",
            utc=True
        )

        ledger["parsed_import_date"] = pd.to_datetime(
            ledger["import_date"],
            format="mixed",
            errors="coerce",
            utc=True
        )

        ledger_index = ledger.set_index(
            "transaction_id"
        ).to_dict("index")

        context_index = contexts.set_index(
            "context_id"
        ).to_dict("index")

        reference_index = references.set_index(
            "context_id"
        ).to_dict("index")

        candidate_groups = {
            context_id: group.sort_values(
                "heuristic_rank"
            )
            for context_id, group in
            candidates.groupby("context_id")
        }

        label_rows = []
        coverage_rows = []

        coverage_by_type = Counter()
        totals_by_type = Counter()
        label_counts = Counter()
        miss_counts = Counter()

        covered_contexts = 0
        top5_reference_hits = 0
        top3_reference_hits = 0
        reciprocal_rank_sum = 0.0

        print("=" * 65)
        print("BENCHREC CANDIDATE COVERAGE AUDIT")
        print("=" * 65)

        print("\n1. INPUT OVERVIEW")
        print("Contexts:", len(contexts))
        print("References:", len(references))
        print("Candidates:", len(candidates))

        for context_id in sorted(context_ids):

            context = context_index[context_id]
            reference = reference_index[context_id]

            reference_ids = parse_ids(
                reference["reference_ledger_ids"]
            )

            reference_type = reference["reference_type"]

            totals_by_type[reference_type] += 1

            group = candidate_groups.get(context_id)

            group_rows = (
                list(group.itertuples(index=False))
                if group is not None
                else []
            )

            # Check ranks within each context.

            ranks = [
                int(row.heuristic_rank)
                for row in group_rows
            ]

            if ranks != list(
                range(1, len(group_rows) + 1)
            ):
                raise ValueError(
                    "Invalid candidate ranks."
                )

            candidate_sets = []

            for row in group_rows:

                candidate_ids = parse_ids(
                    row.ledger_ids
                )

                if not candidate_ids.issubset(
                    ledger_index.keys()
                ):
                    raise ValueError(
                        "Unknown candidate ledger."
                    )

                candidate_sets.append(
                    (row, candidate_ids)
                )

            # Find exact historical reference set.
            # Partial overlap is not a positive label.

            exact_hits = [
                row for row, ids in candidate_sets
                if ids == reference_ids
            ]

            if len(exact_hits) > 1:
                raise ValueError(
                    "Duplicate reference candidates."
                )

            reference_found = bool(exact_hits)

            reference_rank = (
                int(exact_hits[0].heuristic_rank)
                if reference_found
                else None
            )

            if reference_found:

                covered_contexts += 1

                coverage_by_type[
                    reference_type
                ] += 1

                reciprocal_rank_sum += (
                    1 / reference_rank
                )

                if reference_rank <= 5:
                    top5_reference_hits += 1

                if reference_rank <= 3:
                    top3_reference_hits += 1

            # Draft labels are historical comparisons.
            # They are not verified accounting labels.

            context_label_counts = Counter()

            for row, candidate_ids in candidate_sets:

                amount_gap = Decimal(
                    row.amount_difference
                )

                relative_gap = (
                    Decimal(
                        row.relative_amount_difference
                    )
                    if row.relative_amount_difference
                    else None
                )

                date_gap = float(
                    row.date_difference_days
                )

                overlap = len(
                    candidate_ids & reference_ids
                )

                exact_reference = (
                    candidate_ids == reference_ids
                )

                hard_negative_candidate = False

                if exact_reference:

                    draft_status = (
                        "HISTORICAL_POSITIVE_CANDIDATE"
                    )

                    draft_label = 1

                elif not reference_found:

                    draft_status = (
                        "UNKNOWN_REFERENCE_NOT_IN_POOL"
                    )

                    draft_label = pd.NA

                elif overlap > 0:

                    draft_status = (
                        "UNKNOWN_PARTIAL_REFERENCE"
                    )

                    draft_label = pd.NA

                else:

                    # A different candidate may still
                    # be a valid alternative.
                    # Do not assign verified negatives.

                    draft_label = pd.NA

                    hard_negative_candidate = (
                        amount_gap == 0
                        or (
                            relative_gap is not None
                            and relative_gap <= hard_ratio
                            and date_gap
                            <= args.hard_date_days
                        )
                    )

                    draft_status = (
                        "HARD_NEGATIVE_REVIEW_CANDIDATE"
                        if hard_negative_candidate
                        else "NEGATIVE_REVIEW_CANDIDATE"
                    )

                label_counts[draft_status] += 1

                context_label_counts[
                    draft_status
                ] += 1

                label_rows.append({
                    "source": "BenchRec",
                    "context_id": context_id,
                    "candidate_id": row.candidate_id,
                    "candidate_type": row.candidate_type,
                    "draft_reference_label": draft_label,
                    "draft_label_status": draft_status,
                    "historical_reference_overlap": overlap,
                    "hard_negative_candidate": (
                        hard_negative_candidate
                    ),
                    "review_status": "PENDING",
                    "relevance_label": pd.NA,
                    "is_hard_negative": pd.NA
                })

            # Diagnose missed reference sets.

            miss_reasons = []

            if not reference_found:

                if not group_rows:
                    miss_reasons.append("EMPTY_POOL")

                if len(reference_ids) > 3:
                    miss_reasons.append(
                        "GROUP_SIZE_EXCEEDS_LIMIT"
                    )

                bank_date = pd.to_datetime(
                    context["transaction_date"],
                    errors="coerce",
                    utc=True
                )

                cutoff = pd.to_datetime(
                    context["provisional_cutoff"],
                    errors="coerce",
                    utc=True
                )

                for ledger_id in reference_ids:

                    item = ledger_index.get(
                        ledger_id
                    )

                    if item is None:

                        miss_reasons.append(
                            "REFERENCE_LEDGER_MISSING"
                        )

                        continue

                    value_date = item[
                        "parsed_value_date"
                    ]

                    import_date = item[
                        "parsed_import_date"
                    ]

                    if (
                        item["currency"].strip().upper()
                        != context[
                            "bank_currency"
                        ].strip().upper()
                    ):
                        miss_reasons.append(
                            "CURRENCY_FILTER"
                        )

                    if (
                        pd.isna(value_date)
                        or pd.isna(import_date)
                        or pd.isna(bank_date)
                        or pd.isna(cutoff)
                    ):

                        miss_reasons.append(
                            "INVALID_DATE"
                        )

                        continue

                    if import_date > cutoff:

                        miss_reasons.append(
                            "CUTOFF_FILTER"
                        )

                    if value_date > bank_date:

                        miss_reasons.append(
                            "FUTURE_VALUE_DATE_FILTER"
                        )

                    if (
                        value_date
                        < bank_date
                        - pd.Timedelta(days=30)
                    ):

                        miss_reasons.append(
                            "OUTSIDE_30_DAY_WINDOW"
                        )

                if not miss_reasons:

                    miss_reasons.append(
                        "POOL_LIMIT_OR_SEARCH_RESTRICTION"
                    )

            miss_reasons = sorted(
                set(miss_reasons)
            )

            miss_counts.update(miss_reasons)

            coverage_rows.append({
                "source": "BenchRec",
                "context_id": context_id,
                "reference_type": reference_type,
                "reference_ledger_count": len(
                    reference_ids
                ),
                "candidate_count": len(group_rows),
                "reference_found": reference_found,
                "reference_rank": reference_rank,
                "miss_reasons": "|".join(
                    miss_reasons
                ),
                "positive_reference_candidates": (
                    context_label_counts[
                        "HISTORICAL_POSITIVE_CANDIDATE"
                    ]
                ),
                "negative_review_candidates": (
                    context_label_counts[
                        "NEGATIVE_REVIEW_CANDIDATE"
                    ]
                ),
                "hard_negative_review_candidates": (
                    context_label_counts[
                        "HARD_NEGATIVE_REVIEW_CANDIDATE"
                    ]
                ),
                "review_status": "PENDING"
            })

        labels = pd.DataFrame(label_rows)

        coverage = pd.DataFrame(
            coverage_rows
        )

        if len(labels) != len(candidates):
            raise ValueError(
                "Candidate/label count mismatch."
            )

        if len(coverage) != len(contexts):
            raise ValueError(
                "Coverage/context count mismatch."
            )

        if labels["candidate_id"].duplicated().any():
            raise ValueError("Duplicate label rows.")

        if labels["relevance_label"].notna().any():
            raise ValueError(
                "Unexpected verified labels."
            )

        negative_review = label_counts[
            "NEGATIVE_REVIEW_CANDIDATE"
        ]

        hard_review = label_counts[
            "HARD_NEGATIVE_REVIEW_CANDIDATE"
        ]

        total_negative_review = (
            negative_review + hard_review
        )

        type_results = []

        for reference_type, total in sorted(
            totals_by_type.items()
        ):

            found = coverage_by_type[
                reference_type
            ]

            type_results.append({
                "reference_type": reference_type,
                "total_contexts": total,
                "reference_found": found,
                "coverage_percent": percentage(
                    found, total
                )
            })

        summary = {
            "source": "BenchRec",
            "status": "DRAFT_PENDING_G0",
            "total_contexts": len(contexts),
            "total_candidates": len(candidates),
            "reference_found_contexts": covered_contexts,
            "reference_missing_contexts": (
                len(contexts) - covered_contexts
            ),
            "reference_coverage_percent": percentage(
                covered_contexts, len(contexts)
            ),
            "reference_hit_at_3_percent": percentage(
                top3_reference_hits, len(contexts)
            ),
            "reference_hit_at_5_percent": percentage(
                top5_reference_hits, len(contexts)
            ),
            "exploratory_reference_mrr": (
                reciprocal_rank_sum / len(contexts)
            ),
            "coverage_by_reference_type": type_results,
            "draft_label_distribution": dict(
                label_counts
            ),
            "negative_review_candidates": negative_review,
            "hard_negative_review_candidates": hard_review,
            "hard_negative_review_percent": percentage(
                hard_review, total_negative_review
            ),
            "hard_negative_rule": {
                "exact_amount": True,
                "relative_amount_threshold": str(
                    hard_ratio
                ),
                "date_threshold_days": (
                    args.hard_date_days
                )
            },
            "reference_miss_reasons": dict(
                miss_counts
            ),
            "verified_positive_labels": 0,
            "verified_negative_labels": 0,
            "verified_hard_negatives": 0,
            "official_test_evaluation": False,
            "official_training_split": False,
            "open_balance_verified": False,
            "official_cutoff_verified": False
        }

        labels_path = (
            prepared / "draft_candidate_label_audit.csv"
        )

        coverage_path = (
            prepared / "candidate_reference_coverage.csv"
        )

        report_path = (
            reports / "candidate_coverage_summary.json"
        )

        labels.to_csv(
            labels_path,
            index=False,
            encoding="utf-8-sig"
        )

        coverage.to_csv(
            coverage_path,
            index=False,
            encoding="utf-8-sig"
        )

        report_path.write_text(
            json.dumps(
                summary,
                indent=4,
                ensure_ascii=False,
                allow_nan=False
            ),
            encoding="utf-8"
        )

        print("\n2. REFERENCE COVERAGE")

        for key in [
            "reference_found_contexts",
            "reference_missing_contexts",
            "reference_coverage_percent",
            "reference_hit_at_3_percent",
            "reference_hit_at_5_percent",
            "exploratory_reference_mrr"
        ]:

            print(f"{key}: {summary[key]}")

        print("\n3. COVERAGE BY REFERENCE TYPE")

        for item in type_results:

            print(
                f"{item['reference_type']}: "
                f"{item['reference_found']}/"
                f"{item['total_contexts']} "
                f"({item['coverage_percent']}%)"
            )

        print("\n4. DRAFT LABEL DISTRIBUTION")

        for key, value in label_counts.most_common():
            print(f"{key}: {value}")

        print("\n5. HARD NEGATIVE REVIEW")

        print(
            "Negative review candidates:",
            negative_review
        )

        print(
            "Hard negative review candidates:",
            hard_review
        )

        print(
            "Hard negative review percent:",
            summary["hard_negative_review_percent"]
        )

        print("\n6. REFERENCE MISS REASONS")

        for key, value in miss_counts.most_common():
            print(f"{key}: {value}")

        print("\n7. OUTPUT FILES")
        print(labels_path)
        print(coverage_path)
        print(report_path)

        print("\n" + "=" * 65)
        print("CANDIDATE COVERAGE AUDIT COMPLETED")
        print("Verified positive labels: 0")
        print("Verified negative labels: 0")
        print("Verified hard negatives: 0")
        print("No raw data modified.")
        print("No model training performed.")
        print("Status: DRAFT_PENDING_G0")
        print("=" * 65)


    main()


def run_diagnose_group_candidate_misses():
    import argparse
    import json
    from collections import Counter
    from decimal import Decimal
    from itertools import combinations
    from pathlib import Path

    import pandas as pd


    def read_csv(path):
        return pd.read_csv(
            path,
            dtype=str,
            keep_default_na=False,
            low_memory=False
        )


    def main():

        parser = argparse.ArgumentParser()
        parser.add_argument("--data-root", required=True)
        args = parser.parse_args()

        base = Path(args.data_root) / "BenchRec"
        prepared = base / "candidate_preparation"
        reports = base / "reports"

        reports.mkdir(parents=True, exist_ok=True)

        contexts = read_csv(
            prepared / "draft_contexts.csv"
        )

        references = read_csv(
            prepared / "draft_context_references.csv"
        )

        coverage = read_csv(
            prepared / "candidate_reference_coverage.csv"
        )

        ledger = read_csv(
            base / "transformed"
            / "benchrec_train_side_a.csv"
        )

        config = json.loads(
            (
                reports / "candidate_generation_summary.json"
            ).read_text(encoding="utf-8")
        )["configuration"]

        window_days = config["window_days"]
        pool_size = config["group_pool_size"]
        max_group = config["max_group"]
        group_sizes = config["group_sizes"]

        ledger["parsed_amount"] = ledger[
            "amount"
        ].map(Decimal)

        ledger["parsed_value_date"] = pd.to_datetime(
            ledger["value_date"],
            format="mixed",
            errors="coerce",
            utc=True
        )

        ledger["parsed_import_date"] = pd.to_datetime(
            ledger["import_date"],
            format="mixed",
            errors="coerce",
            utc=True
        )

        ledger["currency"] = (
            ledger["currency"].str.strip().str.upper()
        )

        context_index = contexts.set_index(
            "context_id"
        ).to_dict("index")

        reference_index = references.set_index(
            "context_id"
        ).to_dict("index")

        missed = coverage[
            (
                coverage["reference_found"]
                .str.lower() == "false"
            )
            & (
                coverage["reference_type"]
                == "ONE_TO_MANY"
            )
        ]

        results = []
        reasons = Counter()

        print("=" * 65)
        print("GROUP CANDIDATE MISS DIAGNOSTIC")
        print("=" * 65)

        print("\n1. INPUT OVERVIEW")
        print("Missed group contexts:", len(missed))
        print("Date window:", window_days)
        print("Group pool size:", pool_size)
        print("Maximum group candidates:", max_group)

        for row in missed.itertuples(index=False):

            context_id = row.context_id

            context = context_index[context_id]
            reference = reference_index[context_id]

            reference_ids = set(
                json.loads(
                    reference["reference_ledger_ids"]
                )
            )

            bank_amount = Decimal(
                context["bank_amount"]
            )

            bank_date = pd.to_datetime(
                context["transaction_date"],
                utc=True
            )

            cutoff = pd.to_datetime(
                context["provisional_cutoff"],
                utc=True
            )

            currency = (
                context["bank_currency"]
                .strip()
                .upper()
            )

            earliest_date = (
                bank_date
                - pd.Timedelta(days=window_days)
            )

            eligible = ledger.loc[
                (ledger["currency"] == currency)
                & (
                    ledger["parsed_import_date"]
                    <= cutoff
                )
                & (
                    ledger["parsed_value_date"]
                    <= bank_date
                )
                & (
                    ledger["parsed_value_date"]
                    >= earliest_date
                )
            ].copy()

            eligible_ids = set(
                eligible["transaction_id"]
            )

            eligible["amount_gap"] = eligible[
                "parsed_amount"
            ].map(
                lambda amount: abs(
                    bank_amount - amount
                )
            )

            eligible["date_gap"] = (
                bank_date
                - eligible["parsed_value_date"]
            ).dt.total_seconds()

            eligible = eligible.sort_values(
                [
                    "amount_gap",
                    "date_gap",
                    "transaction_id"
                ]
            )

            group_eligible = eligible.loc[
                eligible["parsed_amount"].map(
                    lambda amount: (
                        amount != 0
                        and bank_amount != 0
                        and amount * bank_amount > 0
                        and abs(amount) <= abs(bank_amount)
                    )
                )
            ]

            group_eligible_ids = set(
                group_eligible["transaction_id"]
            )

            pool = group_eligible.head(pool_size)

            pool_ids = set(
                pool["transaction_id"]
            )

            positions = {
                ledger_id: index
                for index, ledger_id in enumerate(
                    group_eligible["transaction_id"],
                    start=1
                )
            }

            reference_positions = [
                positions.get(ledger_id)
                for ledger_id in sorted(reference_ids)
            ]

            reference_group_rank = None

            if not reference_ids.issubset(eligible_ids):

                reason = "BASE_FILTER_EXCLUSION"

            elif len(reference_ids) not in group_sizes:

                reason = "GROUP_SIZE_LIMIT"

            elif not reference_ids.issubset(
                group_eligible_ids
            ):

                reason = "SIGN_OR_AMOUNT_FILTER"

            elif not reference_ids.issubset(pool_ids):

                reason = "TOP_LEDGER_POOL_LIMIT"

            else:

                # Reproduce the original group search
                # and its deterministic ordering.

                options = []

                pool_rows = list(
                    pool.itertuples(index=False)
                )

                for size in group_sizes:

                    for members in combinations(
                        pool_rows, size
                    ):

                        total = sum(
                            (
                                item.parsed_amount
                                for item in members
                            ),
                            Decimal("0")
                        )

                        gap = abs(
                            bank_amount - total
                        )

                        date_gap = max(
                            (
                                bank_date
                                - item.parsed_value_date
                            ).total_seconds()
                            for item in members
                        )

                        member_ids = tuple(
                            sorted(
                                item.transaction_id
                                for item in members
                            )
                        )

                        options.append(
                            (gap, date_gap, member_ids)
                        )

                options.sort()

                for rank, option in enumerate(
                    options, start=1
                ):

                    if set(option[2]) == reference_ids:

                        reference_group_rank = rank
                        break

                if reference_group_rank is None:

                    reason = "GROUP_SEARCH_MISS"

                elif reference_group_rank > max_group:

                    reason = "TOP_GROUP_LIMIT"

                else:

                    reason = "UNEXPECTED_POOL_MISMATCH"

            reasons[reason] += 1

            results.append({
                "source": "BenchRec",
                "context_id": context_id,
                "reference_ledger_count": len(
                    reference_ids
                ),
                "eligible_ledger_count": len(
                    eligible
                ),
                "group_eligible_count": len(
                    group_eligible
                ),
                "reference_members_after_base_filter": len(
                    reference_ids & eligible_ids
                ),
                "reference_members_after_group_filter": len(
                    reference_ids & group_eligible_ids
                ),
                "reference_members_in_top_pool": len(
                    reference_ids & pool_ids
                ),
                "reference_member_positions": json.dumps(
                    reference_positions
                ),
                "reference_group_rank": reference_group_rank,
                "primary_miss_reason": reason,
                "review_status": "PENDING"
            })

        result = pd.DataFrame(results)

        if len(result) != len(missed):
            raise ValueError("Unexpected result count.")

        summary = {
            "source": "BenchRec",
            "status": "DRAFT_PENDING_G0",
            "missed_group_contexts": len(missed),
            "generation_configuration": config,
            "primary_miss_reasons": dict(reasons),
            "candidate_pool_modified": False,
            "verified_labels_generated": 0
        }

        output_path = (
            prepared / "group_candidate_miss_audit.csv"
        )

        report_path = (
            reports / "group_candidate_miss_summary.json"
        )

        result.to_csv(
            output_path,
            index=False,
            encoding="utf-8-sig"
        )

        report_path.write_text(
            json.dumps(
                summary,
                indent=4,
                ensure_ascii=False
            ),
            encoding="utf-8"
        )

        print("\n2. PRIMARY MISS REASONS")

        for reason, count in reasons.most_common():

            percent = (
                count / len(missed) * 100
                if len(missed)
                else 0
            )

            print(
                f"{reason}: {count} "
                f"({percent:.2f}%)"
            )

        print("\n3. REFERENCE MEMBER POSITIONS")

        valid_positions = []

        for item in results:

            positions = json.loads(
                item["reference_member_positions"]
            )

            valid_positions.extend(
                value for value in positions
                if value is not None
            )

        if valid_positions:

            stats = pd.Series(valid_positions)

            print("Minimum:", stats.min())
            print("Median:", stats.median())
            print("Maximum:", stats.max())

        print("\n4. OUTPUT FILES")
        print(output_path)
        print(report_path)

        print("\n" + "=" * 65)
        print("GROUP MISS DIAGNOSTIC COMPLETED")
        print("Candidate pool modified: False")
        print("No raw data modified.")
        print("No verified labels generated.")
        print("Status: DRAFT_PENDING_G0")
        print("=" * 65)


    main()


def run_audit_candidate_coverage_v2():
    import argparse
    import json
    from collections import Counter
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


    def parse_ids(value):

        ids = json.loads(value)

        if not isinstance(ids, list):
            raise ValueError("Invalid ledger ID list.")

        if not ids or len(ids) != len(set(ids)):
            raise ValueError("Empty or duplicate ledger IDs.")

        return frozenset(ids)


    def percentage(value, total):

        return round(
            value / total * 100, 4
        ) if total else 0.0


    def main():

        parser = argparse.ArgumentParser()

        parser.add_argument(
            "--data-root",
            required=True
        )

        parser.add_argument(
            "--hard-amount-ratio",
            default="0.01"
        )

        parser.add_argument(
            "--hard-date-days",
            type=float,
            default=3
        )

        args = parser.parse_args()

        hard_ratio = Decimal(
            args.hard_amount_ratio
        )

        if (
            not hard_ratio.is_finite()
            or hard_ratio < 0
            or args.hard_date_days < 0
        ):
            raise ValueError("Invalid hard-negative settings.")

        base = Path(args.data_root) / "BenchRec"

        prepared = base / "candidate_preparation"
        transformed = base / "transformed"
        reports = base / "reports"

        reports.mkdir(
            parents=True,
            exist_ok=True
        )

        contexts = read_csv(
            prepared / "draft_contexts.csv"
        )

        references = read_csv(
            prepared / "draft_context_references.csv"
        )

        candidates = read_csv(
            prepared / "draft_candidate_pool_v2.csv"
        )

        ledger = read_csv(
            transformed / "benchrec_train_side_a.csv"
        )

        if contexts["context_id"].duplicated().any():
            raise ValueError("Duplicate contexts.")

        if references["context_id"].duplicated().any():
            raise ValueError("Duplicate reference contexts.")

        if candidates["candidate_id"].duplicated().any():
            raise ValueError("Duplicate candidate IDs.")

        if ledger["transaction_id"].duplicated().any():
            raise ValueError("Duplicate ledger IDs.")

        context_ids = set(contexts["context_id"])

        if context_ids != set(references["context_id"]):
            raise ValueError("Context/reference mismatch.")

        if not set(candidates["context_id"]).issubset(
            context_ids
        ):
            raise ValueError("Unknown candidate context.")

        candidates["heuristic_rank"] = pd.to_numeric(
            candidates["heuristic_rank"],
            errors="raise"
        )

        ledger["parsed_value_date"] = pd.to_datetime(
            ledger["value_date"],
            format="mixed",
            errors="coerce",
            utc=True
        )

        ledger["parsed_import_date"] = pd.to_datetime(
            ledger["import_date"],
            format="mixed",
            errors="coerce",
            utc=True
        )

        ledger_index = ledger.set_index(
            "transaction_id"
        ).to_dict("index")

        context_index = contexts.set_index(
            "context_id"
        ).to_dict("index")

        reference_index = references.set_index(
            "context_id"
        ).to_dict("index")

        candidate_groups = {
            context_id: group.sort_values(
                "heuristic_rank"
            )
            for context_id, group in
            candidates.groupby("context_id")
        }

        label_rows = []
        coverage_rows = []

        coverage_by_type = Counter()
        totals_by_type = Counter()
        label_counts = Counter()
        miss_counts = Counter()

        covered_contexts = 0
        top5_reference_hits = 0
        top3_reference_hits = 0
        reciprocal_rank_sum = 0.0

        print("=" * 65)
        print("BENCHREC CANDIDATE COVERAGE AUDIT V2")
        print("=" * 65)

        print("\n1. INPUT OVERVIEW")
        print("Contexts:", len(contexts))
        print("References:", len(references))
        print("Candidates:", len(candidates))

        for context_id in sorted(context_ids):

            context = context_index[context_id]
            reference = reference_index[context_id]

            reference_ids = parse_ids(
                reference["reference_ledger_ids"]
            )

            reference_type = reference["reference_type"]

            totals_by_type[reference_type] += 1

            group = candidate_groups.get(context_id)

            group_rows = (
                list(group.itertuples(index=False))
                if group is not None
                else []
            )

            # Check ranks within each context.

            ranks = [
                int(row.heuristic_rank)
                for row in group_rows
            ]

            if ranks != list(
                range(1, len(group_rows) + 1)
            ):
                raise ValueError(
                    "Invalid candidate ranks."
                )

            candidate_sets = []

            for row in group_rows:

                candidate_ids = parse_ids(
                    row.ledger_ids
                )

                if not candidate_ids.issubset(
                    ledger_index.keys()
                ):
                    raise ValueError(
                        "Unknown candidate ledger."
                    )

                candidate_sets.append(
                    (row, candidate_ids)
                )

            # Find exact historical reference set.
            # Partial overlap is not a positive label.

            exact_hits = [
                row for row, ids in candidate_sets
                if ids == reference_ids
            ]

            if len(exact_hits) > 1:
                raise ValueError(
                    "Duplicate reference candidates."
                )

            reference_found = bool(exact_hits)

            reference_rank = (
                int(exact_hits[0].heuristic_rank)
                if reference_found
                else None
            )

            if reference_found:

                covered_contexts += 1

                coverage_by_type[
                    reference_type
                ] += 1

                reciprocal_rank_sum += (
                    1 / reference_rank
                )

                if reference_rank <= 5:
                    top5_reference_hits += 1

                if reference_rank <= 3:
                    top3_reference_hits += 1

            # Draft labels are historical comparisons.
            # They are not verified accounting labels.

            context_label_counts = Counter()

            for row, candidate_ids in candidate_sets:

                amount_gap = Decimal(
                    row.amount_difference
                )

                relative_gap = (
                    Decimal(
                        row.relative_amount_difference
                    )
                    if row.relative_amount_difference
                    else None
                )

                date_gap = float(
                    row.date_difference_days
                )

                overlap = len(
                    candidate_ids & reference_ids
                )

                exact_reference = (
                    candidate_ids == reference_ids
                )

                hard_negative_candidate = False

                if exact_reference:

                    draft_status = (
                        "HISTORICAL_POSITIVE_CANDIDATE"
                    )

                    draft_label = 1

                elif not reference_found:

                    draft_status = (
                        "UNKNOWN_REFERENCE_NOT_IN_POOL"
                    )

                    draft_label = pd.NA

                elif overlap > 0:

                    draft_status = (
                        "UNKNOWN_PARTIAL_REFERENCE"
                    )

                    draft_label = pd.NA

                else:

                    # A different candidate may still
                    # be a valid alternative.
                    # Do not assign verified negatives.

                    draft_label = pd.NA

                    hard_negative_candidate = (
                        amount_gap == 0
                        or (
                            relative_gap is not None
                            and relative_gap <= hard_ratio
                            and date_gap
                            <= args.hard_date_days
                        )
                    )

                    draft_status = (
                        "HARD_NEGATIVE_REVIEW_CANDIDATE"
                        if hard_negative_candidate
                        else "NEGATIVE_REVIEW_CANDIDATE"
                    )

                label_counts[draft_status] += 1

                context_label_counts[
                    draft_status
                ] += 1

                label_rows.append({
                    "source": "BenchRec",
                    "context_id": context_id,
                    "candidate_id": row.candidate_id,
                    "candidate_type": row.candidate_type,
                    "draft_reference_label": draft_label,
                    "draft_label_status": draft_status,
                    "historical_reference_overlap": overlap,
                    "hard_negative_candidate": (
                        hard_negative_candidate
                    ),
                    "review_status": "PENDING",
                    "relevance_label": pd.NA,
                    "is_hard_negative": pd.NA
                })

            # Diagnose missed reference sets.

            miss_reasons = []

            if not reference_found:

                if not group_rows:
                    miss_reasons.append("EMPTY_POOL")

                if len(reference_ids) > 3:
                    miss_reasons.append(
                        "GROUP_SIZE_EXCEEDS_LIMIT"
                    )

                bank_date = pd.to_datetime(
                    context["transaction_date"],
                    errors="coerce",
                    utc=True
                )

                cutoff = pd.to_datetime(
                    context["provisional_cutoff"],
                    errors="coerce",
                    utc=True
                )

                for ledger_id in reference_ids:

                    item = ledger_index.get(
                        ledger_id
                    )

                    if item is None:

                        miss_reasons.append(
                            "REFERENCE_LEDGER_MISSING"
                        )

                        continue

                    value_date = item[
                        "parsed_value_date"
                    ]

                    import_date = item[
                        "parsed_import_date"
                    ]

                    if (
                        item["currency"].strip().upper()
                        != context[
                            "bank_currency"
                        ].strip().upper()
                    ):
                        miss_reasons.append(
                            "CURRENCY_FILTER"
                        )

                    if (
                        pd.isna(value_date)
                        or pd.isna(import_date)
                        or pd.isna(bank_date)
                        or pd.isna(cutoff)
                    ):

                        miss_reasons.append(
                            "INVALID_DATE"
                        )

                        continue

                    if import_date > cutoff:

                        miss_reasons.append(
                            "CUTOFF_FILTER"
                        )

                    if value_date > bank_date:

                        miss_reasons.append(
                            "FUTURE_VALUE_DATE_FILTER"
                        )

                    if (
                        value_date
                        < bank_date
                        - pd.Timedelta(days=30)
                    ):

                        miss_reasons.append(
                            "OUTSIDE_30_DAY_WINDOW"
                        )

                if not miss_reasons:

                    miss_reasons.append(
                        "POOL_LIMIT_OR_SEARCH_RESTRICTION"
                    )

            miss_reasons = sorted(
                set(miss_reasons)
            )

            miss_counts.update(miss_reasons)

            coverage_rows.append({
                "source": "BenchRec",
                "context_id": context_id,
                "reference_type": reference_type,
                "reference_ledger_count": len(
                    reference_ids
                ),
                "candidate_count": len(group_rows),
                "reference_found": reference_found,
                "reference_rank": reference_rank,
                "miss_reasons": "|".join(
                    miss_reasons
                ),
                "positive_reference_candidates": (
                    context_label_counts[
                        "HISTORICAL_POSITIVE_CANDIDATE"
                    ]
                ),
                "negative_review_candidates": (
                    context_label_counts[
                        "NEGATIVE_REVIEW_CANDIDATE"
                    ]
                ),
                "hard_negative_review_candidates": (
                    context_label_counts[
                        "HARD_NEGATIVE_REVIEW_CANDIDATE"
                    ]
                ),
                "review_status": "PENDING"
            })

        labels = pd.DataFrame(label_rows)

        coverage = pd.DataFrame(
            coverage_rows
        )

        if len(labels) != len(candidates):
            raise ValueError(
                "Candidate/label count mismatch."
            )

        if len(coverage) != len(contexts):
            raise ValueError(
                "Coverage/context count mismatch."
            )

        if labels["candidate_id"].duplicated().any():
            raise ValueError("Duplicate label rows.")

        if labels["relevance_label"].notna().any():
            raise ValueError(
                "Unexpected verified labels."
            )

        negative_review = label_counts[
            "NEGATIVE_REVIEW_CANDIDATE"
        ]

        hard_review = label_counts[
            "HARD_NEGATIVE_REVIEW_CANDIDATE"
        ]

        total_negative_review = (
            negative_review + hard_review
        )

        type_results = []

        for reference_type, total in sorted(
            totals_by_type.items()
        ):

            found = coverage_by_type[
                reference_type
            ]

            type_results.append({
                "reference_type": reference_type,
                "total_contexts": total,
                "reference_found": found,
                "coverage_percent": percentage(
                    found, total
                )
            })

        summary = {
            "source": "BenchRec",
            "status": "DRAFT_PENDING_G0",
            "total_contexts": len(contexts),
            "total_candidates": len(candidates),
            "reference_found_contexts": covered_contexts,
            "reference_missing_contexts": (
                len(contexts) - covered_contexts
            ),
            "reference_coverage_percent": percentage(
                covered_contexts, len(contexts)
            ),
            "reference_hit_at_3_percent": percentage(
                top3_reference_hits, len(contexts)
            ),
            "reference_hit_at_5_percent": percentage(
                top5_reference_hits, len(contexts)
            ),
            "exploratory_reference_mrr": (
                reciprocal_rank_sum / len(contexts)
            ),
            "coverage_by_reference_type": type_results,
            "draft_label_distribution": dict(
                label_counts
            ),
            "negative_review_candidates": negative_review,
            "hard_negative_review_candidates": hard_review,
            "hard_negative_review_percent": percentage(
                hard_review, total_negative_review
            ),
            "hard_negative_rule": {
                "exact_amount": True,
                "relative_amount_threshold": str(
                    hard_ratio
                ),
                "date_threshold_days": (
                    args.hard_date_days
                )
            },
            "reference_miss_reasons": dict(
                miss_counts
            ),
            "verified_positive_labels": 0,
            "verified_negative_labels": 0,
            "verified_hard_negatives": 0,
            "official_test_evaluation": False,
            "official_training_split": False,
            "open_balance_verified": False,
            "official_cutoff_verified": False
        }

        labels_path = (
            prepared / "draft_candidate_label_audit_v2.csv"
        )

        coverage_path = (
            prepared / "candidate_reference_coverage_v2.csv"
        )

        report_path = (
            reports / "candidate_coverage_v2_summary.json"
        )

        labels.to_csv(
            labels_path,
            index=False,
            encoding="utf-8-sig"
        )

        coverage.to_csv(
            coverage_path,
            index=False,
            encoding="utf-8-sig"
        )

        report_path.write_text(
            json.dumps(
                summary,
                indent=4,
                ensure_ascii=False,
                allow_nan=False
            ),
            encoding="utf-8"
        )

        print("\n2. REFERENCE COVERAGE")

        for key in [
            "reference_found_contexts",
            "reference_missing_contexts",
            "reference_coverage_percent",
            "reference_hit_at_3_percent",
            "reference_hit_at_5_percent",
            "exploratory_reference_mrr"
        ]:

            print(f"{key}: {summary[key]}")

        print("\n3. COVERAGE BY REFERENCE TYPE")

        for item in type_results:

            print(
                f"{item['reference_type']}: "
                f"{item['reference_found']}/"
                f"{item['total_contexts']} "
                f"({item['coverage_percent']}%)"
            )

        print("\n4. DRAFT LABEL DISTRIBUTION")

        for key, value in label_counts.most_common():
            print(f"{key}: {value}")

        print("\n5. HARD NEGATIVE REVIEW")

        print(
            "Negative review candidates:",
            negative_review
        )

        print(
            "Hard negative review candidates:",
            hard_review
        )

        print(
            "Hard negative review percent:",
            summary["hard_negative_review_percent"]
        )

        print("\n6. REFERENCE MISS REASONS")

        for key, value in miss_counts.most_common():
            print(f"{key}: {value}")

        print("\n7. OUTPUT FILES")
        print(labels_path)
        print(coverage_path)
        print(report_path)

        print("\n" + "=" * 65)
        print("CANDIDATE COVERAGE AUDIT COMPLETED")
        print("Verified positive labels: 0")
        print("Verified negative labels: 0")
        print("Verified hard negatives: 0")
        print("No raw data modified.")
        print("No model training performed.")
        print("Status: DRAFT_PENDING_G0")
        print("=" * 65)


    main()


WORKFLOWS = {
    'audit_candidate_coverage': run_audit_candidate_coverage,
    'diagnose_group_candidate_misses': run_diagnose_group_candidate_misses,
    'audit_candidate_coverage_v2': run_audit_candidate_coverage_v2,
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
