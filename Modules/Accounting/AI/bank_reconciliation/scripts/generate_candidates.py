"""Grouped week-one workflows. Select a workflow before its original CLI options."""
import sys

def run_generate_benchrec_candidates():
    import argparse
    import hashlib
    import json
    from collections import Counter
    from decimal import Decimal, InvalidOperation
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


    def parse_amount(value):
        try:
            amount = Decimal(str(value))
            return amount if amount.is_finite() else None

        except (InvalidOperation, ValueError):
            return None


    def make_candidate_id(context_id, ledger_ids):

        payload = json.dumps(
            ["BenchRec", context_id, sorted(ledger_ids)],
            ensure_ascii=False,
            separators=(",", ":")
        )

        return hashlib.sha256(
            payload.encode("utf-8")
        ).hexdigest()


    def prepare_ledger(frame):

        frame = frame.copy()

        frame["parsed_amount"] = frame[
            "amount"
        ].map(parse_amount)

        frame["parsed_value_date"] = pd.to_datetime(
            frame["value_date"],
            errors="coerce",
            utc=True,
            format="mixed"
        )

        frame["parsed_import_date"] = pd.to_datetime(
            frame["import_date"],
            errors="coerce",
            utc=True,
            format="mixed"
        )

        frame["currency"] = (
            frame["currency"]
            .str.strip()
            .str.upper()
        )

        valid = (
            frame["parsed_amount"].notna()
            & frame["parsed_value_date"].notna()
            & frame["parsed_import_date"].notna()
            & frame["currency"].ne("")
        )

        return frame.loc[valid].copy()


    def create_candidate(
        context_id,
        bank_amount,
        bank_date,
        currency,
        ledger_rows
    ):

        ledger_ids = sorted([
            item.transaction_id
            for item in ledger_rows
        ])

        total = sum(
            (
                item.parsed_amount
                for item in ledger_rows
            ),
            Decimal("0")
        )

        difference = abs(bank_amount - total)

        date_difference = max(
            (
                bank_date - item.parsed_value_date
            ).total_seconds() / 86400
            for item in ledger_rows
        )

        relative_difference = (
            difference / abs(bank_amount)
            if bank_amount != 0
            else None
        )

        return {
            "source": "BenchRec",
            "context_id": context_id,
            "candidate_id": make_candidate_id(
                context_id,
                ledger_ids
            ),
            "candidate_type": (
                "ONE_TO_ONE"
                if len(ledger_ids) == 1
                else "ONE_TO_MANY"
            ),
            "ledger_ids": json.dumps(ledger_ids),
            "ledger_count": len(ledger_ids),
            "currency": currency,
            "currency_match": True,
            "bank_amount": str(bank_amount),
            "ledger_total": str(total),
            "amount_difference": str(difference),
            "relative_amount_difference": (
                str(relative_difference)
                if relative_difference is not None
                else ""
            ),
            "date_difference_days": round(
                date_difference, 6
            ),
            "cutoff_status": "PROVISIONAL",
            "open_balance_status": "UNVERIFIED",
            "candidate_status": "DRAFT_PENDING_G0"
        }


    def candidate_sort_key(item):

        return (
            Decimal(item["amount_difference"]),
            item["date_difference_days"],
            item["ledger_count"],
            item["candidate_id"]
        )


    def main():

        parser = argparse.ArgumentParser()

        parser.add_argument(
            "--data-root",
            required=True
        )

        parser.add_argument(
            "--window-days",
            type=int,
            default=30
        )

        parser.add_argument(
            "--max-single",
            type=int,
            default=20
        )

        parser.add_argument(
            "--group-pool-size",
            type=int,
            default=20
        )

        parser.add_argument(
            "--max-group",
            type=int,
            default=10
        )

        args = parser.parse_args()

        if min(
            args.window_days,
            args.max_single,
            args.group_pool_size,
            args.max_group
        ) <= 0:
            raise ValueError(
                "All candidate parameters must be positive."
            )

        if args.group_pool_size > 30:
            raise ValueError(
                "Group pool size must not exceed 30."
            )

        base = Path(args.data_root) / "BenchRec"

        transformed = base / "transformed"
        prepared = base / "candidate_preparation"
        reports = base / "reports"

        reports.mkdir(
            parents=True,
            exist_ok=True
        )

        contexts = read_csv(
            prepared / "draft_contexts.csv"
        )

        ledger_raw = read_csv(
            transformed / "benchrec_train_side_a.csv"
        )

        if contexts["context_id"].duplicated().any():
            raise ValueError("Duplicate context IDs.")

        if ledger_raw["transaction_id"].duplicated().any():
            raise ValueError("Duplicate ledger IDs.")

        # No historical reference file is loaded.
        # Candidate generation uses only context
        # and transaction information.

        ledger = prepare_ledger(ledger_raw)

        ledger_by_currency = {
            currency: group.copy()
            for currency, group
            in ledger.groupby("currency")
        }

        results = []
        context_statistics = []

        print("=" * 65)
        print("BENCHREC CANDIDATE GENERATION")
        print("=" * 65)

        print("\n1. INPUT OVERVIEW")
        print("Contexts:", len(contexts))
        print("Ledger rows:", len(ledger_raw))
        print("Valid ledger rows:", len(ledger))

        print("\n2. GENERATION CONFIGURATION")
        print("Date window:", args.window_days)
        print("Max single:", args.max_single)
        print("Group pool size:", args.group_pool_size)
        print("Max group:", args.max_group)
        print("Group sizes: 2 and 3")

        print("\n3. GENERATING CANDIDATES")

        for index, context in enumerate(
            contexts.itertuples(index=False),
            start=1
        ):

            context_id = context.context_id

            bank_amount = parse_amount(
                context.bank_amount
            )

            bank_date = pd.to_datetime(
                context.transaction_date,
                errors="coerce",
                utc=True
            )

            cutoff = pd.to_datetime(
                context.provisional_cutoff,
                errors="coerce",
                utc=True
            )

            currency = (
                context.bank_currency
                .strip()
                .upper()
            )

            if (
                bank_amount is None
                or pd.isna(bank_date)
                or pd.isna(cutoff)
                or not currency
            ):

                context_statistics.append({
                    "context_id": context_id,
                    "eligible_ledger_count": 0,
                    "single_candidates": 0,
                    "group_candidates": 0,
                    "total_candidates": 0,
                    "status": "INVALID_CONTEXT"
                })

                continue

            currency_ledger = ledger_by_currency.get(
                currency
            )

            if currency_ledger is None:

                context_statistics.append({
                    "context_id": context_id,
                    "eligible_ledger_count": 0,
                    "single_candidates": 0,
                    "group_candidates": 0,
                    "total_candidates": 0,
                    "status": "EMPTY_POOL"
                })

                continue

            earliest_date = (
                bank_date
                - pd.Timedelta(days=args.window_days)
            )

            eligible = currency_ledger.loc[
                (
                    currency_ledger["parsed_import_date"]
                    <= cutoff
                )
                & (
                    currency_ledger["parsed_value_date"]
                    <= bank_date
                )
                & (
                    currency_ledger["parsed_value_date"]
                    >= earliest_date
                )
            ].copy()

            if eligible.empty:

                context_statistics.append({
                    "context_id": context_id,
                    "eligible_ledger_count": 0,
                    "single_candidates": 0,
                    "group_candidates": 0,
                    "total_candidates": 0,
                    "status": "EMPTY_POOL"
                })

                continue

            eligible["amount_gap"] = eligible[
                "parsed_amount"
            ].map(
                lambda value: abs(bank_amount - value)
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

            # One-to-one candidates.

            single_rows = list(
                eligible.head(
                    args.max_single
                ).itertuples(index=False)
            )

            singles = [
                create_candidate(
                    context_id,
                    bank_amount,
                    bank_date,
                    currency,
                    [item]
                )
                for item in single_rows
            ]

            # One-to-many candidates.
            # Use a bounded search to avoid
            # combinatorial explosion.

            group_pool = eligible.loc[
                eligible["parsed_amount"].map(
                    lambda value: (
                        value != 0
                        and bank_amount != 0
                        and value * bank_amount > 0
                        and abs(value) <= abs(bank_amount)
                    )
                )
            ].head(args.group_pool_size)

            group_rows = list(
                group_pool.itertuples(index=False)
            )

            group_options = []

            for size in [2, 3]:

                for members in combinations(
                    group_rows,
                    size
                ):

                    total = sum(
                        (
                            item.parsed_amount
                            for item in members
                        ),
                        Decimal("0")
                    )

                    difference = abs(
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

                    group_options.append((
                        difference,
                        date_gap,
                        member_ids,
                        members
                    ))

            group_options.sort(
                key=lambda item: (
                    item[0],
                    item[1],
                    item[2]
                )
            )

            groups = [
                create_candidate(
                    context_id,
                    bank_amount,
                    bank_date,
                    currency,
                    option[3]
                )
                for option in group_options[
                    :args.max_group
                ]
            ]

            candidates = singles + groups

            candidates.sort(
                key=candidate_sort_key
            )

            for rank, candidate in enumerate(
                candidates,
                start=1
            ):

                candidate["heuristic_rank"] = rank

            results.extend(candidates)

            context_statistics.append({
                "context_id": context_id,
                "eligible_ledger_count": len(eligible),
                "single_candidates": len(singles),
                "group_candidates": len(groups),
                "total_candidates": len(candidates),
                "status": (
                    "POOL_CREATED"
                    if candidates
                    else "EMPTY_POOL"
                )
            })

            if index % 100 == 0:
                print(
                    f"Processed {index}/{len(contexts)}"
                )

        if not results:
            raise ValueError(
                "No candidate objects generated."
            )

        candidates = pd.DataFrame(results)

        stats = pd.DataFrame(
            context_statistics
        )

        if candidates["candidate_id"].duplicated().any():
            raise ValueError(
                "Duplicate candidate IDs."
            )

        if len(stats) != len(contexts):
            raise ValueError(
                "Context statistics row mismatch."
            )

        if not set(
            candidates["context_id"]
        ).issubset(set(contexts["context_id"])):
            raise ValueError(
                "Unknown context in candidate pool."
            )

        forbidden_columns = {
            "matchId",
            "source_group_id",
            "targetAllocation",
            "A_allocation",
            "reference_ledger_ids",
            "relevance_label"
        }

        if forbidden_columns & set(candidates.columns):
            raise ValueError(
                "Historical columns in candidate pool."
            )

        type_counts = Counter(
            candidates["candidate_type"]
        )

        exact_amount_count = sum(
            Decimal(value) == 0
            for value in candidates["amount_difference"]
        )

        summary = {
            "source": "BenchRec",
            "status": "DRAFT_PENDING_G0",
            "configuration": {
                "window_days": args.window_days,
                "max_single": args.max_single,
                "group_pool_size": args.group_pool_size,
                "max_group": args.max_group,
                "group_sizes": [2, 3]
            },
            "total_contexts": len(contexts),
            "contexts_with_candidates": int(
                stats["total_candidates"].gt(0).sum()
            ),
            "empty_contexts": int(
                stats["total_candidates"].eq(0).sum()
            ),
            "candidate_objects": len(candidates),
            "one_to_one_candidates": int(
                type_counts["ONE_TO_ONE"]
            ),
            "one_to_many_candidates": int(
                type_counts["ONE_TO_MANY"]
            ),
            "exact_amount_candidates": int(
                exact_amount_count
            ),
            "minimum_candidates_per_context": int(
                stats["total_candidates"].min()
            ),
            "maximum_candidates_per_context": int(
                stats["total_candidates"].max()
            ),
            "mean_candidates_per_context": float(
                stats["total_candidates"].mean()
            ),
            "historical_reference_file_loaded": False,
            "verified_labels_generated": 0,
            "open_balance_verified": False,
            "official_cutoff_verified": False,
            "candidate_recall_measured": False,
            "official_training_split": False
        }

        candidates_path = (
            prepared / "draft_candidate_pool.csv"
        )

        stats_path = (
            prepared / "candidate_context_statistics.csv"
        )

        report_path = (
            reports / "candidate_generation_summary.json"
        )

        candidates.to_csv(
            candidates_path,
            index=False,
            encoding="utf-8-sig"
        )

        stats.to_csv(
            stats_path,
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

        print("\n4. CANDIDATE RESULTS")

        for key in [
            "total_contexts",
            "contexts_with_candidates",
            "empty_contexts",
            "candidate_objects",
            "one_to_one_candidates",
            "one_to_many_candidates",
            "exact_amount_candidates",
            "minimum_candidates_per_context",
            "maximum_candidates_per_context",
            "mean_candidates_per_context"
        ]:

            print(f"{key}: {summary[key]}")

        print("\n5. OUTPUT FILES")
        print(candidates_path)
        print(stats_path)
        print(report_path)

        print("\n" + "=" * 65)
        print("CANDIDATE GENERATION COMPLETED")
        print("Historical reference file loaded: False")
        print("Duplicate candidate IDs: 0")
        print("Verified labels generated: 0")
        print("No raw data modified.")
        print("No model training performed.")
        print("Status: DRAFT_PENDING_G0")
        print("=" * 65)


    main()


def run_generate_benchrec_candidates_v2():
    import argparse
    import hashlib
    import json
    from collections import Counter
    from decimal import Decimal, InvalidOperation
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


    def parse_amount(value):
        try:
            amount = Decimal(str(value))
            return amount if amount.is_finite() else None

        except (InvalidOperation, ValueError):
            return None


    def make_candidate_id(context_id, ledger_ids):

        payload = json.dumps(
            ["BenchRec", context_id, sorted(ledger_ids)],
            ensure_ascii=False,
            separators=(",", ":")
        )

        return hashlib.sha256(
            payload.encode("utf-8")
        ).hexdigest()


    def prepare_ledger(frame):

        frame = frame.copy()

        frame["parsed_amount"] = frame[
            "amount"
        ].map(parse_amount)

        frame["parsed_value_date"] = pd.to_datetime(
            frame["value_date"],
            errors="coerce",
            utc=True,
            format="mixed"
        )

        frame["parsed_import_date"] = pd.to_datetime(
            frame["import_date"],
            errors="coerce",
            utc=True,
            format="mixed"
        )

        frame["currency"] = (
            frame["currency"]
            .str.strip()
            .str.upper()
        )

        valid = (
            frame["parsed_amount"].notna()
            & frame["parsed_value_date"].notna()
            & frame["parsed_import_date"].notna()
            & frame["currency"].ne("")
        )

        return frame.loc[valid].copy()


    def create_candidate(
        context_id,
        bank_amount,
        bank_date,
        currency,
        ledger_rows
    ):

        ledger_ids = sorted([
            item.transaction_id
            for item in ledger_rows
        ])

        total = sum(
            (
                item.parsed_amount
                for item in ledger_rows
            ),
            Decimal("0")
        )

        difference = abs(bank_amount - total)

        date_difference = max(
            (
                bank_date - item.parsed_value_date
            ).total_seconds() / 86400
            for item in ledger_rows
        )

        relative_difference = (
            difference / abs(bank_amount)
            if bank_amount != 0
            else None
        )

        return {
            "source": "BenchRec",
            "context_id": context_id,
            "candidate_id": make_candidate_id(
                context_id,
                ledger_ids
            ),
            "candidate_type": (
                "ONE_TO_ONE"
                if len(ledger_ids) == 1
                else "ONE_TO_MANY"
            ),
            "ledger_ids": json.dumps(ledger_ids),
            "ledger_count": len(ledger_ids),
            "currency": currency,
            "currency_match": True,
            "bank_amount": str(bank_amount),
            "ledger_total": str(total),
            "amount_difference": str(difference),
            "relative_amount_difference": (
                str(relative_difference)
                if relative_difference is not None
                else ""
            ),
            "date_difference_days": round(
                date_difference, 6
            ),
            "cutoff_status": "PROVISIONAL",
            "open_balance_status": "UNVERIFIED",
            "candidate_status": "DRAFT_PENDING_G0"
        }


    def candidate_sort_key(item):

        return (
            Decimal(item["amount_difference"]),
            item["date_difference_days"],
            item["ledger_count"],
            item["candidate_id"]
        )


    def main():

        parser = argparse.ArgumentParser()

        parser.add_argument(
            "--data-root",
            required=True
        )

        parser.add_argument(
            "--window-days",
            type=int,
            default=30
        )

        parser.add_argument(
            "--max-single",
            type=int,
            default=20
        )

        parser.add_argument(
            "--group-pool-size",
            type=int,
            default=20
        )

        parser.add_argument(
            "--max-group",
            type=int,
            default=10
        )

        args = parser.parse_args()

        if min(
            args.window_days,
            args.max_single,
            args.group_pool_size,
            args.max_group
        ) <= 0:
            raise ValueError(
                "All candidate parameters must be positive."
            )

        if args.group_pool_size > 30:
            raise ValueError(
                "Group pool size must not exceed 30."
            )

        base = Path(args.data_root) / "BenchRec"

        transformed = base / "transformed"
        prepared = base / "candidate_preparation"
        reports = base / "reports"

        reports.mkdir(
            parents=True,
            exist_ok=True
        )

        contexts = read_csv(
            prepared / "draft_contexts.csv"
        )

        ledger_raw = read_csv(
            transformed / "benchrec_train_side_a.csv"
        )

        if contexts["context_id"].duplicated().any():
            raise ValueError("Duplicate context IDs.")

        if ledger_raw["transaction_id"].duplicated().any():
            raise ValueError("Duplicate ledger IDs.")

        # No historical reference file is loaded.
        # Candidate generation uses only context
        # and transaction information.

        ledger = prepare_ledger(ledger_raw)

        ledger_by_currency = {
            currency: group.copy()
            for currency, group
            in ledger.groupby("currency")
        }

        results = []
        context_statistics = []

        print("=" * 65)
        print("BENCHREC CANDIDATE GENERATION V2")
        print("=" * 65)

        print("\n1. INPUT OVERVIEW")
        print("Contexts:", len(contexts))
        print("Ledger rows:", len(ledger_raw))
        print("Valid ledger rows:", len(ledger))

        print("\n2. GENERATION CONFIGURATION")
        print("Date window:", args.window_days)
        print("Max single:", args.max_single)
        print("Group pool size:", args.group_pool_size)
        print("Max group:", args.max_group)
        print("Group sizes: 2 and 3")

        print("\n3. GENERATING CANDIDATES")

        for index, context in enumerate(
            contexts.itertuples(index=False),
            start=1
        ):

            context_id = context.context_id

            bank_amount = parse_amount(
                context.bank_amount
            )

            bank_date = pd.to_datetime(
                context.transaction_date,
                errors="coerce",
                utc=True
            )

            cutoff = pd.to_datetime(
                context.provisional_cutoff,
                errors="coerce",
                utc=True
            )

            currency = (
                context.bank_currency
                .strip()
                .upper()
            )

            if (
                bank_amount is None
                or pd.isna(bank_date)
                or pd.isna(cutoff)
                or not currency
            ):

                context_statistics.append({
                    "context_id": context_id,
                    "eligible_ledger_count": 0,
                    "single_candidates": 0,
                    "group_candidates": 0,
                    "total_candidates": 0,
                    "status": "INVALID_CONTEXT"
                })

                continue

            currency_ledger = ledger_by_currency.get(
                currency
            )

            if currency_ledger is None:

                context_statistics.append({
                    "context_id": context_id,
                    "eligible_ledger_count": 0,
                    "single_candidates": 0,
                    "group_candidates": 0,
                    "total_candidates": 0,
                    "status": "EMPTY_POOL"
                })

                continue

            earliest_date = (
                bank_date
                - pd.Timedelta(days=args.window_days)
            )

            eligible = currency_ledger.loc[
                (
                    currency_ledger["parsed_import_date"]
                    <= cutoff
                )
                & (
                    currency_ledger["parsed_value_date"]
                    <= bank_date
                )
                & (
                    currency_ledger["parsed_value_date"]
                    >= earliest_date
                )
            ].copy()

            if eligible.empty:

                context_statistics.append({
                    "context_id": context_id,
                    "eligible_ledger_count": 0,
                    "single_candidates": 0,
                    "group_candidates": 0,
                    "total_candidates": 0,
                    "status": "EMPTY_POOL"
                })

                continue

            eligible["amount_gap"] = eligible[
                "parsed_amount"
            ].map(
                lambda value: abs(bank_amount - value)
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

            # One-to-one candidates.

            single_rows = list(
                eligible.head(
                    args.max_single
                ).itertuples(index=False)
            )

            singles = [
                create_candidate(
                    context_id,
                    bank_amount,
                    bank_date,
                    currency,
                    [item]
                )
                for item in single_rows
            ]

            # One-to-many candidates.
            # Use a bounded search to avoid
            # combinatorial explosion.

            group_pool = eligible.loc[
                eligible["parsed_amount"].map(
                    lambda value: (
                        value != 0 and bank_amount != 0
                    )
                )
            ].head(args.group_pool_size)

            group_rows = list(
                group_pool.itertuples(index=False)
            )

            group_options = []

            for size in [2, 3]:

                for members in combinations(
                    group_rows,
                    size
                ):

                    total = sum(
                        (
                            item.parsed_amount
                            for item in members
                        ),
                        Decimal("0")
                    )

                    difference = abs(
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

                    group_options.append((
                        difference,
                        date_gap,
                        member_ids,
                        members
                    ))

            group_options.sort(
                key=lambda item: (
                    item[0],
                    item[1],
                    item[2]
                )
            )

            groups = [
                create_candidate(
                    context_id,
                    bank_amount,
                    bank_date,
                    currency,
                    option[3]
                )
                for option in group_options[
                    :args.max_group
                ]
            ]

            candidates = singles + groups

            candidates.sort(
                key=candidate_sort_key
            )

            for rank, candidate in enumerate(
                candidates,
                start=1
            ):

                candidate["heuristic_rank"] = rank

            results.extend(candidates)

            context_statistics.append({
                "context_id": context_id,
                "eligible_ledger_count": len(eligible),
                "single_candidates": len(singles),
                "group_candidates": len(groups),
                "total_candidates": len(candidates),
                "status": (
                    "POOL_CREATED"
                    if candidates
                    else "EMPTY_POOL"
                )
            })

            if index % 100 == 0:
                print(
                    f"Processed {index}/{len(contexts)}"
                )

        if not results:
            raise ValueError(
                "No candidate objects generated."
            )

        candidates = pd.DataFrame(results)

        stats = pd.DataFrame(
            context_statistics
        )

        if candidates["candidate_id"].duplicated().any():
            raise ValueError(
                "Duplicate candidate IDs."
            )

        if len(stats) != len(contexts):
            raise ValueError(
                "Context statistics row mismatch."
            )

        if not set(
            candidates["context_id"]
        ).issubset(set(contexts["context_id"])):
            raise ValueError(
                "Unknown context in candidate pool."
            )

        forbidden_columns = {
            "matchId",
            "source_group_id",
            "targetAllocation",
            "A_allocation",
            "reference_ledger_ids",
            "relevance_label"
        }

        if forbidden_columns & set(candidates.columns):
            raise ValueError(
                "Historical columns in candidate pool."
            )

        type_counts = Counter(
            candidates["candidate_type"]
        )

        exact_amount_count = sum(
            Decimal(value) == 0
            for value in candidates["amount_difference"]
        )

        summary = {
            "source": "BenchRec",
            "status": "DRAFT_PENDING_G0",
            "configuration": {
                "window_days": args.window_days,
                "max_single": args.max_single,
                "group_pool_size": args.group_pool_size,
                "max_group": args.max_group,
                "group_sizes": [2, 3], "allow_mixed_sign": True, "allow_oversized_members": True
            },
            "total_contexts": len(contexts),
            "contexts_with_candidates": int(
                stats["total_candidates"].gt(0).sum()
            ),
            "empty_contexts": int(
                stats["total_candidates"].eq(0).sum()
            ),
            "candidate_objects": len(candidates),
            "one_to_one_candidates": int(
                type_counts["ONE_TO_ONE"]
            ),
            "one_to_many_candidates": int(
                type_counts["ONE_TO_MANY"]
            ),
            "exact_amount_candidates": int(
                exact_amount_count
            ),
            "minimum_candidates_per_context": int(
                stats["total_candidates"].min()
            ),
            "maximum_candidates_per_context": int(
                stats["total_candidates"].max()
            ),
            "mean_candidates_per_context": float(
                stats["total_candidates"].mean()
            ),
            "historical_reference_file_loaded": False,
            "verified_labels_generated": 0,
            "open_balance_verified": False,
            "official_cutoff_verified": False,
            "candidate_recall_measured": False,
            "official_training_split": False
        }

        candidates_path = (
            prepared / "draft_candidate_pool_v2.csv"
        )

        stats_path = (
            prepared / "candidate_context_statistics_v2.csv"
        )

        report_path = (
            reports / "candidate_generation_v2_summary.json"
        )

        candidates.to_csv(
            candidates_path,
            index=False,
            encoding="utf-8-sig"
        )

        stats.to_csv(
            stats_path,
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

        print("\n4. CANDIDATE RESULTS")

        for key in [
            "total_contexts",
            "contexts_with_candidates",
            "empty_contexts",
            "candidate_objects",
            "one_to_one_candidates",
            "one_to_many_candidates",
            "exact_amount_candidates",
            "minimum_candidates_per_context",
            "maximum_candidates_per_context",
            "mean_candidates_per_context"
        ]:

            print(f"{key}: {summary[key]}")

        print("\n5. OUTPUT FILES")
        print(candidates_path)
        print(stats_path)
        print(report_path)

        print("\n" + "=" * 65)
        print("CANDIDATE GENERATION COMPLETED")
        print("Historical reference file loaded: False")
        print("Duplicate candidate IDs: 0")
        print("Verified labels generated: 0")
        print("No raw data modified.")
        print("No model training performed.")
        print("Status: DRAFT_PENDING_G0")
        print("=" * 65)


    main()


WORKFLOWS = {
    'generate_benchrec_candidates': run_generate_benchrec_candidates,
    'generate_benchrec_candidates_v2': run_generate_benchrec_candidates_v2,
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
