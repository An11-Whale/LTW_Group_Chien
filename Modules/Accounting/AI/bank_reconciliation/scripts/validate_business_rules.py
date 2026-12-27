"""Grouped week-one workflows. Select a workflow before its original CLI options."""
import sys

def run_validate_benchrec_business_rules():
    import argparse
    import json
    from collections import Counter
    from decimal import Decimal, InvalidOperation
    from pathlib import Path

    import pandas as pd


    def parse_amount(value):
        try:
            amount = Decimal(str(value))

            if not amount.is_finite():
                return None

            return amount

        except (InvalidOperation, ValueError):
            return None


    def parse_date(value):
        return pd.to_datetime(
            value,
            errors="coerce",
            utc=True
        )


    def read_csv(path):
        return pd.read_csv(
            path,
            dtype=str,
            keep_default_na=False,
            low_memory=False
        )


    def main():

        parser = argparse.ArgumentParser()

        parser.add_argument(
            "--data-root",
            required=True
        )

        args = parser.parse_args()

        base_dir = Path(args.data_root) / "BenchRec"

        transformed = base_dir / "transformed"
        reports = base_dir / "reports"

        reports.mkdir(
            parents=True,
            exist_ok=True
        )

        side_a = read_csv(
            transformed / "benchrec_train_side_a.csv"
        )

        side_b = read_csv(
            transformed / "benchrec_train_side_b.csv"
        )

        decoded = read_csv(
            transformed / "decoded_allocation_references.csv"
        )

        required = {
            "transaction_id",
            "amount",
            "currency",
            "value_date",
            "import_date"
        }

        for name, frame in [
            ("Side A", side_a),
            ("Side B", side_b)
        ]:

            missing = required - set(frame.columns)

            if missing:
                raise ValueError(
                    f"{name}: Missing columns {missing}"
                )

            if frame["transaction_id"].duplicated().any():
                raise ValueError(
                    f"{name}: Duplicate transaction IDs."
                )

        # Prepare values once to improve performance.

        for frame in [side_a, side_b]:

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

        a_index = side_a.set_index(
            "transaction_id"
        ).to_dict("index")

        b_index = side_b.set_index(
            "transaction_id"
        ).to_dict("index")

        resolved = decoded[
            decoded["historical_status"]
            == "HISTORICAL_REFERENCE_RESOLVED"
        ].copy()

        reference_usage = Counter()

        for value in resolved[
            "historical_reference_ids"
        ]:

            ledger_ids = json.loads(value)

            reference_usage.update(
                set(ledger_ids)
            )

        results = []

        for row in resolved.itertuples(index=False):

            ledger_ids = json.loads(
                row.historical_reference_ids
            )

            bank = b_index.get(
                row.transaction_id
            )

            if bank is None:
                raise ValueError(
                    "Missing Side B transaction."
                )

            if not ledger_ids:
                raise ValueError(
                    "Empty resolved reference set."
                )

            missing_ids = [
                ledger_id
                for ledger_id in ledger_ids
                if ledger_id not in a_index
            ]

            if missing_ids:
                raise ValueError(
                    "Resolved ledger reference missing."
                )

            ledgers = [
                a_index[ledger_id]
                for ledger_id in ledger_ids
            ]

            bank_amount = bank["parsed_amount"]

            ledger_amounts = [
                item["parsed_amount"]
                for item in ledgers
            ]

            amount_valid = (
                bank_amount is not None
                and all(
                    value is not None
                    for value in ledger_amounts
                )
            )

            ledger_total = None
            amount_difference = None
            opposite_sign_balanced = False

            if amount_valid:

                ledger_total = sum(
                    ledger_amounts,
                    Decimal("0")
                )

                amount_difference = abs(
                    bank_amount + ledger_total
                )

                # Provisional sign convention:
                # Side A and Side B have opposite signs.

                opposite_sign_balanced = (
                    amount_difference == Decimal("0")
                )

            bank_currency = bank[
                "currency"
            ].strip().upper()

            currency_match = (
                bool(bank_currency)
                and all(
                    item["currency"].strip().upper()
                    == bank_currency
                    for item in ledgers
                )
            )

            bank_value_date = bank[
                "parsed_value_date"
            ]

            bank_import_date = bank[
                "parsed_import_date"
            ]

            dates_valid = (
                pd.notna(bank_value_date)
                and pd.notna(bank_import_date)
                and all(
                    pd.notna(item["parsed_value_date"])
                    and pd.notna(item["parsed_import_date"])
                    for item in ledgers
                )
            )

            future_value_date_count = 0
            late_import_count = 0

            if dates_valid:

                future_value_date_count = sum(
                    item["parsed_value_date"]
                    > bank_value_date
                    for item in ledgers
                )

                late_import_count = sum(
                    item["parsed_import_date"]
                    > bank_import_date
                    for item in ledgers
                )

            shared_ledger_count = sum(
                reference_usage[ledger_id] > 1
                for ledger_id in ledger_ids
            )

            reasons = []

            if not amount_valid:
                reasons.append("INVALID_AMOUNT")

            elif not opposite_sign_balanced:
                reasons.append("AMOUNT_NOT_BALANCED")

            if not currency_match:
                reasons.append("CURRENCY_MISMATCH")

            if not dates_valid:
                reasons.append("INVALID_DATE")

            if future_value_date_count:
                reasons.append("FUTURE_VALUE_DATE")

            if late_import_count:
                reasons.append("LATE_LEDGER_IMPORT")

            if shared_ledger_count:
                reasons.append("SHARED_LEDGER_REFERENCE")

            status = (
                "PRELIMINARY_CHECKS_PASSED"
                if not reasons
                else "NEEDS_REVIEW"
            )

            results.append({
                "source": "BenchRec",
                "context_id": row.transaction_id,
                "source_group_id": row.source_group_id,
                "candidate_type": (
                    "ONE_TO_ONE"
                    if len(ledger_ids) == 1
                    else "ONE_TO_MANY"
                ),
                "ledger_ids": json.dumps(ledger_ids),
                "ledger_count": len(ledger_ids),
                "bank_amount": (
                    str(bank_amount)
                    if bank_amount is not None
                    else ""
                ),
                "ledger_total": (
                    str(ledger_total)
                    if ledger_total is not None
                    else ""
                ),
                "amount_difference": (
                    str(amount_difference)
                    if amount_difference is not None
                    else ""
                ),
                "amount_valid": amount_valid,
                "opposite_sign_balanced": (
                    opposite_sign_balanced
                ),
                "currency_match": currency_match,
                "dates_valid": dates_valid,
                "future_value_date_count": (
                    future_value_date_count
                ),
                "late_import_count": late_import_count,
                "shared_ledger_count": shared_ledger_count,
                "preliminary_status": status,
                "review_reasons": "|".join(reasons),
                "open_balance_status": "UNVERIFIED",
                "cutoff_status": "PROVISIONAL",
                "review_status": "PENDING",
                "relevance_label": pd.NA
            })

        result = pd.DataFrame(results)

        if len(result) != len(resolved):
            raise ValueError("Unexpected output row count.")

        if result.empty:
            raise ValueError("No resolved references.")

        passed = result[
            result["preliminary_status"]
            == "PRELIMINARY_CHECKS_PASSED"
        ]

        reason_counts = Counter()

        for value in result["review_reasons"]:

            if value:
                reason_counts.update(
                    value.split("|")
                )

        summary = {
            "source": "BenchRec",
            "status": "DRAFT_PENDING_G0",
            "total_side_b": len(side_b),
            "historically_resolved": len(resolved),
            "audited_contexts": len(result),
            "amount_balanced": int(
                result["opposite_sign_balanced"].sum()
            ),
            "currency_matched": int(
                result["currency_match"].sum()
            ),
            "valid_dates": int(
                result["dates_valid"].sum()
            ),
            "preliminary_passed": len(passed),
            "needs_review": len(result) - len(passed),
            "passed_one_to_one": int(
                (
                    passed["candidate_type"]
                    == "ONE_TO_ONE"
                ).sum()
            ),
            "passed_one_to_many": int(
                (
                    passed["candidate_type"]
                    == "ONE_TO_MANY"
                ).sum()
            ),
            "review_reasons": dict(reason_counts),
            "verified_positive_labels": 0,
            "verified_negative_labels": 0,
            "open_balance_verified": False,
            "official_cutoff_verified": False
        }

        output_path = (
            transformed
            / "business_rule_audit.csv"
        )

        report_path = (
            reports
            / "business_rule_audit_summary.json"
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

        print("=" * 65)
        print("BENCHREC BUSINESS RULE AUDIT")
        print("=" * 65)

        print("\n1. DATA OVERVIEW")
        print("Total Side B:", len(side_b))
        print("Historically resolved:", len(resolved))
        print("Audited contexts:", len(result))

        print("\n2. AMOUNT AND CURRENCY")

        print(
            "Amount balanced:",
            summary["amount_balanced"]
        )

        print(
            "Currency matched:",
            summary["currency_matched"]
        )

        print("\n3. REVIEW REASONS")

        for reason, count in reason_counts.most_common():
            print(f"{reason}: {count}")

        print("\n4. PRELIMINARY RESULTS")

        print(
            "Preliminary passed:",
            len(passed)
        )

        print(
            "Needs review:",
            len(result) - len(passed)
        )

        print(
            "Passed one-to-one:",
            summary["passed_one_to_one"]
        )

        print(
            "Passed one-to-many:",
            summary["passed_one_to_many"]
        )

        print("\n5. OUTPUT FILES")
        print(output_path)
        print(report_path)

        print("\n" + "=" * 65)
        print("BUSINESS RULE AUDIT COMPLETED")
        print("No raw data modified.")
        print("No verified labels generated.")
        print("Open balance: UNVERIFIED")
        print("Cutoff: PROVISIONAL")
        print("Status: DRAFT_PENDING_G0")
        print("=" * 65)


    main()


def run_diagnose_benchrec_amounts():
    import argparse
    import json
    from collections import Counter
    from decimal import Decimal, InvalidOperation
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

            if amount.is_finite():
                return amount

        except (InvalidOperation, ValueError):
            pass

        return None


    def compare_amounts(a, b):

        if a is None or b is None:
            return "INVALID_AMOUNT"

        if a == 0 and b == 0:
            return "BOTH_ZERO"

        if a + b == 0:
            return "OPPOSITE_SIGN_EQUAL"

        if a == b:
            return "SAME_SIGN_EQUAL"

        return "NOT_EQUAL"


    def print_distribution(title, counter):

        print("\n" + title)

        for name, count in counter.most_common():
            print(f"{name}: {count}")


    def main():

        parser = argparse.ArgumentParser()

        parser.add_argument(
            "--data-root",
            required=True
        )

        args = parser.parse_args()

        base = Path(args.data_root) / "BenchRec"

        transformed = base / "transformed"
        reports = base / "reports"

        reports.mkdir(
            parents=True,
            exist_ok=True
        )

        audit = read_csv(
            transformed / "business_rule_audit.csv"
        )

        references = read_csv(
            transformed / "benchrec_train_references.csv"
        )

        side_a = read_csv(
            transformed / "benchrec_train_side_a.csv"
        )

        side_b = read_csv(
            transformed / "benchrec_train_side_b.csv"
        )

        print("=" * 65)
        print("BENCHREC AMOUNT DIAGNOSTIC")
        print("=" * 65)

        print("\n1. DATA OVERVIEW")
        print("Audited contexts:", len(audit))
        print("Side A:", len(side_a))
        print("Side B:", len(side_b))

        # --------------------------------------------------
        # TEST 1: Compare sign conventions
        # --------------------------------------------------

        sign_counts = Counter()
        single_counts = Counter()
        group_counts = Counter()

        ratios = []
        differences = []

        ratio_factors = [
            Decimal("0.001"),
            Decimal("0.01"),
            Decimal("0.1"),
            Decimal("1"),
            Decimal("10"),
            Decimal("100"),
            Decimal("1000")
        ]

        scale_counts = Counter({
            str(factor): 0
            for factor in ratio_factors
        })

        for row in audit.itertuples(index=False):

            bank = parse_amount(row.bank_amount)
            ledger = parse_amount(row.ledger_total)

            status = compare_amounts(
                bank,
                ledger
            )

            sign_counts[status] += 1

            if row.candidate_type == "ONE_TO_ONE":
                single_counts[status] += 1
            else:
                group_counts[status] += 1

            if bank is None or ledger is None:
                continue

            differences.append(
                float(abs(abs(bank) - abs(ledger)))
            )

            if bank == 0 or ledger == 0:
                continue

            ratio = abs(bank) / abs(ledger)

            ratios.append(float(ratio))

            for factor in ratio_factors:

                if abs(bank) == abs(ledger) * factor:
                    scale_counts[str(factor)] += 1

        print_distribution(
            "2. SIGN CONVENTION CHECK",
            sign_counts
        )

        print_distribution(
            "3. ONE-TO-ONE CHECK",
            single_counts
        )

        print_distribution(
            "4. ONE-TO-MANY CHECK",
            group_counts
        )

        print_distribution(
            "5. EXACT AMOUNT SCALE CHECK",
            scale_counts
        )

        # --------------------------------------------------
        # TEST 2: Amount ratio and difference statistics
        # --------------------------------------------------

        ratio_stats = {}
        difference_stats = {}

        print("\n6. AMOUNT RATIO STATISTICS")

        if ratios:

            series = pd.Series(
                ratios,
                dtype="float64"
            )

            ratio_stats = {
                "minimum": float(series.min()),
                "q1": float(series.quantile(0.25)),
                "median": float(series.median()),
                "q3": float(series.quantile(0.75)),
                "maximum": float(series.max())
            }

            for key, value in ratio_stats.items():
                print(f"{key}: {value:.8f}")

        print("\n7. ABSOLUTE AMOUNT DIFFERENCE")

        if differences:

            series = pd.Series(
                differences,
                dtype="float64"
            )

            difference_stats = {
                "minimum": float(series.min()),
                "q1": float(series.quantile(0.25)),
                "median": float(series.median()),
                "q3": float(series.quantile(0.75)),
                "maximum": float(series.max())
            }

            for key, value in difference_stats.items():
                print(f"{key}: {value:.2f}")

        # --------------------------------------------------
        # TEST 3: Historical matchId group totals
        # --------------------------------------------------

        a_amounts = {
            row.transaction_id: parse_amount(row.amount)
            for row in side_a.itertuples(index=False)
        }

        b_amounts = {
            row.transaction_id: parse_amount(row.amount)
            for row in side_b.itertuples(index=False)
        }

        valid_references = references[
            references["matchId"].str.strip() != ""
        ]

        group_types = Counter()
        group_balance = Counter()
        group_type_balance = Counter()

        for match_id, group in valid_references.groupby(
            "matchId",
            sort=False
        ):

            a_ids = set(
                group.loc[
                    group["transaction_side"] == "A",
                    "A_id"
                ]
            )

            b_ids = set(
                group.loc[
                    group["transaction_side"] == "B",
                    "B_id"
                ]
            )

            a_ids.discard("")
            b_ids.discard("")

            if not a_ids or not b_ids:
                group_types["MISSING_SIDE"] += 1
                continue

            if len(a_ids) == 1 and len(b_ids) == 1:
                group_type = "ONE_TO_ONE"

            elif len(a_ids) > 1 and len(b_ids) == 1:
                group_type = "ONE_BANK_MANY_LEDGER"

            elif len(a_ids) == 1 and len(b_ids) > 1:
                group_type = "MANY_BANK_ONE_LEDGER"

            else:
                group_type = "MANY_TO_MANY"

            group_types[group_type] += 1

            a_values = [
                a_amounts.get(item)
                for item in a_ids
            ]

            b_values = [
                b_amounts.get(item)
                for item in b_ids
            ]

            if (
                any(value is None for value in a_values)
                or any(value is None for value in b_values)
            ):
                status = "INVALID_AMOUNT"

            else:

                a_total = sum(
                    a_values,
                    Decimal("0")
                )

                b_total = sum(
                    b_values,
                    Decimal("0")
                )

                status = compare_amounts(
                    a_total,
                    b_total
                )

            group_balance[status] += 1

            group_type_balance[
                (group_type, status)
            ] += 1

        print_distribution(
            "8. HISTORICAL MATCH GROUP TYPES",
            group_types
        )

        print_distribution(
            "9. HISTORICAL MATCH GROUP BALANCE",
            group_balance
        )

        print("\n10. BALANCE BY GROUP TYPE")

        for (group_type, status), count in sorted(
            group_type_balance.items()
        ):

            print(
                f"{group_type} | "
                f"{status}: {count}"
            )

        # --------------------------------------------------
        # Save diagnostic report
        # --------------------------------------------------

        summary = {
            "source": "BenchRec",
            "status": "DRAFT_PENDING_G0",
            "audited_contexts": len(audit),
            "sign_convention": dict(sign_counts),
            "one_to_one": dict(single_counts),
            "one_to_many": dict(group_counts),
            "exact_scale_matches": dict(scale_counts),
            "amount_ratio_statistics": ratio_stats,
            "amount_difference_statistics": difference_stats,
            "historical_group_types": dict(group_types),
            "historical_group_balance": dict(group_balance),
            "group_type_balance": [
                {
                    "group_type": group_type,
                    "balance_status": status,
                    "count": count
                }
                for (group_type, status), count
                in sorted(group_type_balance.items())
            ],
            "amount_semantics_verified": False,
            "verified_labels_generated": 0
        }

        output = (
            reports
            / "amount_diagnostic_report.json"
        )

        output.write_text(
            json.dumps(
                summary,
                indent=4,
                ensure_ascii=False,
                allow_nan=False
            ),
            encoding="utf-8"
        )

        print("\n11. OUTPUT FILE")
        print(output)

        print("\n" + "=" * 65)
        print("AMOUNT DIAGNOSTIC COMPLETED")
        print("No raw data modified.")
        print("No amount values corrected.")
        print("No labels generated.")
        print("Status: DRAFT_PENDING_G0")
        print("=" * 65)


    main()


def run_validate_benchrec_business_rules_v2():
    import argparse
    import json
    from collections import Counter
    from decimal import Decimal, InvalidOperation
    from pathlib import Path

    import pandas as pd


    def parse_amount(value):
        try:
            amount = Decimal(str(value))
            return amount if amount.is_finite() else None
        except (InvalidOperation, ValueError):
            return None


    def main():

        parser = argparse.ArgumentParser()
        parser.add_argument("--data-root", required=True)
        args = parser.parse_args()

        base = Path(args.data_root) / "BenchRec"
        transformed = base / "transformed"
        reports = base / "reports"

        reports.mkdir(parents=True, exist_ok=True)

        audit = pd.read_csv(
            transformed / "business_rule_audit.csv",
            dtype=str,
            keep_default_na=False,
            low_memory=False
        )

        references = pd.read_csv(
            transformed / "benchrec_train_references.csv",
            dtype=str,
            keep_default_na=False,
            low_memory=False
        )

        required = {
            "context_id",
            "source_group_id",
            "candidate_type",
            "ledger_ids",
            "bank_amount",
            "ledger_total",
            "currency_match",
            "dates_valid",
            "future_value_date_count",
            "late_import_count",
            "shared_ledger_count"
        }

        missing = required - set(audit.columns)

        if missing:
            raise ValueError(f"Missing columns: {missing}")

        if audit["context_id"].duplicated().any():
            raise ValueError("Duplicate context IDs.")

        # Count all transactions in each historical group.
        # Historical information is for label auditing only.

        valid_refs = references[
            references["matchId"].str.strip() != ""
        ]

        group_index = {}

        for match_id, group in valid_refs.groupby(
            "matchId", sort=False
        ):

            a_ids = set(
                group.loc[
                    group["transaction_side"] == "A",
                    "A_id"
                ]
            ) - {""}

            b_ids = set(
                group.loc[
                    group["transaction_side"] == "B",
                    "B_id"
                ]
            ) - {""}

            group_index[match_id] = {
                "a_ids": a_ids,
                "b_ids": b_ids
            }

        results = []
        reason_counts = Counter()

        for row in audit.itertuples(index=False):

            bank = parse_amount(row.bank_amount)
            ledger = parse_amount(row.ledger_total)

            reasons = []
            difference = None
            amount_status = "INVALID_AMOUNT"

            if bank is None or ledger is None:

                reasons.append("INVALID_AMOUNT")

            else:

                difference = abs(bank - ledger)

                if bank == 0 and ledger == 0:

                    amount_status = "BOTH_ZERO"
                    reasons.append("ZERO_AMOUNT_REVIEW")

                elif difference == Decimal("0"):

                    amount_status = "SAME_SIGN_EQUAL"

                elif bank + ledger == Decimal("0"):

                    amount_status = "OPPOSITE_SIGN_EQUAL"
                    reasons.append("SIGN_CONVENTION_REVIEW")

                else:

                    amount_status = "NOT_EQUAL"
                    reasons.append("AMOUNT_NOT_BALANCED")

            if row.currency_match.lower() != "true":
                reasons.append("CURRENCY_MISMATCH")

            if row.dates_valid.lower() != "true":
                reasons.append("INVALID_DATE")

            if int(row.future_value_date_count) > 0:
                reasons.append("FUTURE_VALUE_DATE")

            if int(row.late_import_count) > 0:
                reasons.append("LATE_LEDGER_IMPORT")

            if int(row.shared_ledger_count) > 0:
                reasons.append("SHARED_LEDGER_REFERENCE")

            ledger_ids = json.loads(row.ledger_ids)

            if (
                not isinstance(ledger_ids, list)
                or not ledger_ids
                or len(ledger_ids) != len(set(ledger_ids))
            ):
                raise ValueError("Invalid ledger reference set.")

            historical = group_index.get(
                row.source_group_id
            )

            group_a_count = 0
            group_b_count = 0

            if historical is None:

                reasons.append("MISSING_HISTORICAL_GROUP")

            else:

                group_a_count = len(historical["a_ids"])
                group_b_count = len(historical["b_ids"])

                if group_b_count != 1:
                    reasons.append("MULTIPLE_BANK_TRANSACTIONS")

                if row.context_id not in historical["b_ids"]:
                    reasons.append("BANK_GROUP_MISMATCH")

                if set(ledger_ids) != historical["a_ids"]:
                    reasons.append("INCOMPLETE_HISTORICAL_GROUP")

            status = (
                "PRELIMINARY_CHECKS_PASSED"
                if not reasons
                else "NEEDS_REVIEW"
            )

            reason_counts.update(reasons)

            results.append({
                "source": "BenchRec",
                "context_id": row.context_id,
                "source_group_id": row.source_group_id,
                "candidate_type": row.candidate_type,
                "ledger_ids": json.dumps(ledger_ids),
                "ledger_count": len(ledger_ids),
                "historical_a_count": group_a_count,
                "historical_b_count": group_b_count,
                "bank_amount": row.bank_amount,
                "ledger_total": row.ledger_total,
                "amount_difference": (
                    str(difference)
                    if difference is not None
                    else ""
                ),
                "amount_status": amount_status,
                "currency_match": row.currency_match,
                "dates_valid": row.dates_valid,
                "future_value_date_count": (
                    row.future_value_date_count
                ),
                "late_import_count": row.late_import_count,
                "shared_ledger_count": row.shared_ledger_count,
                "preliminary_status": status,
                "review_reasons": "|".join(reasons),
                "amount_rule_status": "EMPIRICAL_PROVISIONAL",
                "open_balance_status": "UNVERIFIED",
                "cutoff_status": "PROVISIONAL",
                "review_status": "PENDING",
                "relevance_label": pd.NA
            })

        result = pd.DataFrame(results)

        if len(result) != len(audit):
            raise ValueError("Unexpected row count.")

        passed = result[
            result["preliminary_status"]
            == "PRELIMINARY_CHECKS_PASSED"
        ]

        amount_distribution = {
            str(key): int(value)
            for key, value in
            result["amount_status"].value_counts().items()
        }

        summary = {
            "source": "BenchRec",
            "audit_version": "2.0",
            "status": "DRAFT_PENDING_G0",
            "amount_formula": "abs(bank_amount - ledger_total)",
            "amount_rule_status": "EMPIRICAL_PROVISIONAL",
            "audited_contexts": len(result),
            "amount_distribution": amount_distribution,
            "preliminary_passed": len(passed),
            "needs_review": len(result) - len(passed),
            "passed_one_to_one": int(
                (passed["candidate_type"] == "ONE_TO_ONE").sum()
            ),
            "passed_one_to_many": int(
                (passed["candidate_type"] == "ONE_TO_MANY").sum()
            ),
            "review_reasons": dict(reason_counts),
            "verified_positive_labels": 0,
            "verified_negative_labels": 0,
            "open_balance_verified": False,
            "official_cutoff_verified": False
        }

        output_path = (
            transformed / "business_rule_audit_v2.csv"
        )

        report_path = (
            reports / "business_rule_audit_v2_summary.json"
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

        print("=" * 65)
        print("BENCHREC BUSINESS RULE AUDIT V2")
        print("=" * 65)

        print("\n1. DATA OVERVIEW")
        print("Audited contexts:", len(result))

        print("\n2. AMOUNT DISTRIBUTION")

        for key, value in amount_distribution.items():
            print(f"{key}: {value}")

        print("\n3. REVIEW REASONS")

        for key, value in reason_counts.most_common():
            print(f"{key}: {value}")

        print("\n4. PRELIMINARY RESULTS")

        print("Preliminary passed:", len(passed))
        print("Needs review:", len(result) - len(passed))

        print(
            "Passed one-to-one:",
            summary["passed_one_to_one"]
        )

        print(
            "Passed one-to-many:",
            summary["passed_one_to_many"]
        )

        print("\n5. OUTPUT FILES")
        print(output_path)
        print(report_path)

        print("\n" + "=" * 65)
        print("BUSINESS RULE AUDIT V2 COMPLETED")
        print("No raw data modified.")
        print("No verified labels generated.")
        print("Amount rule: EMPIRICAL_PROVISIONAL")
        print("Open balance: UNVERIFIED")
        print("Cutoff: PROVISIONAL")
        print("Status: DRAFT_PENDING_G0")
        print("=" * 65)


    main()


WORKFLOWS = {
    'validate_benchrec_business_rules': run_validate_benchrec_business_rules,
    'diagnose_benchrec_amounts': run_diagnose_benchrec_amounts,
    'validate_benchrec_business_rules_v2': run_validate_benchrec_business_rules_v2,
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
