"""Grouped week-one workflows. Select a workflow before its original CLI options."""
import sys

def run_assess_data_feasibility():
    import argparse
    import json
    from decimal import Decimal, InvalidOperation
    from pathlib import Path

    import pandas as pd


    def read_table(path):
        return pd.read_csv(
            path,
            dtype=str,
            keep_default_na=False,
            low_memory=False
        ).replace("", pd.NA)


    def parse_date(series):
        return pd.to_datetime(
            series,
            format="mixed",
            errors="coerce",
            utc=True
        )


    def parse_amount(value):
        try:
            result = Decimal(str(value))

            if result.is_finite():
                return result

        except (InvalidOperation, ValueError):
            pass

        return None


    def assess_benchrec(data_root):

        base = (
            data_root / "BenchRec" / "transformed"
        )

        results = {}

        print("\n" + "=" * 60)
        print("BENCHREC FEASIBILITY ASSESSMENT")
        print("=" * 60)

        for side in ["a", "b"]:

            df = read_table(
                base / f"benchrec_train_side_{side}.csv"
            )

            print(f"\nSIDE {side.upper()}")
            print("Transactions:", len(df))

            print(
                "Distinct accounts:",
                df["account"].nunique()
            )

            print("\nDebit/Credit distribution:")

            print(
                df["debit_credit"]
                .value_counts(dropna=False)
                .to_string()
            )

            amounts = pd.to_numeric(
                df["amount"],
                errors="coerce"
            )

            print(
                "Positive amounts:",
                int((amounts > 0).sum())
            )

            print(
                "Negative amounts:",
                int((amounts < 0).sum())
            )

            print(
                "Zero amounts:",
                int((amounts == 0).sum())
            )

            value_dates = parse_date(
                df["value_date"]
            )

            import_dates = parse_date(
                df["import_date"]
            )

            valid_dates = (
                value_dates.notna()
                & import_dates.notna()
            )

            delays = (
                import_dates - value_dates
            ).dt.total_seconds() / 86400

            print(
                "Invalid date pairs:",
                int((~valid_dates).sum())
            )

            print(
                "Import before value date:",
                int(
                    (valid_dates & (delays < 0)).sum()
                )
            )

            print(
                "Import after value date:",
                int(
                    (valid_dates & (delays > 0)).sum()
                )
            )

            print("\nImport delay statistics:")

            print(
                delays[valid_dates]
                .describe()
                .to_string()
            )

            results[side] = {
                "rows": len(df),
                "distinct_accounts": int(
                    df["account"].nunique()
                ),
                "invalid_date_pairs": int(
                    (~valid_dates).sum()
                ),
                "import_before_value_date": int(
                    (valid_dates & (delays < 0)).sum()
                ),
                "business_role": "UNVERIFIED"
            }

        refs = read_table(
            base / "benchrec_train_references.csv"
        )

        side_a = refs[
            refs["transaction_side"] == "A"
        ]

        side_b = refs[
            refs["transaction_side"] == "B"
        ]

        allocation_counts = (
            side_a["A_allocation"]
            .dropna()
            .value_counts()
        )

        targets = side_b[
            "targetAllocation"
        ].dropna()

        exact_counts = targets.map(
            allocation_counts
        ).fillna(0)

        mapping_summary = {
            "missing_target": int(
                side_b["targetAllocation"].isna().sum()
            ),
            "exact_unique_allocation": int(
                (exact_counts == 1).sum()
            ),
            "exact_multiple_allocations": int(
                (exact_counts > 1).sum()
            ),
            "no_exact_allocation": int(
                (exact_counts == 0).sum()
            )
        }

        print("\nAllocation mapping:")

        for name, value in mapping_summary.items():
            print(f"{name}: {value}")

        print(
            "\nExact allocation matching is diagnostic only."
        )

        print(
            "Business roles and label semantics "
            "require source verification."
        )

        results["allocation_mapping"] = mapping_summary

        return results


    def assess_moteml(data_root):

        base = (
            data_root / "MoteML" / "transformed"
        )

        bank = read_table(
            base / "bank_transactions.csv"
        )

        ledger = read_table(
            base / "ledger_invoices.csv"
        )

        payments = read_table(
            base / "payment_references.csv"
        )

        refs = read_table(
            base / "matching_references.csv"
        )

        print("\n" + "=" * 60)
        print("MOTEML FEASIBILITY ASSESSMENT")
        print("=" * 60)

        for table, key in [
            (bank, "context_id"),
            (payments, "context_id"),
            (refs, "context_id"),
            (ledger, "ledger_id")
        ]:
            if table[key].isna().any():
                raise ValueError(
                    f"Missing key: {key}"
                )

            if table[key].duplicated().any():
                raise ValueError(
                    f"Duplicate key: {key}"
                )

        bank_lookup = bank.set_index(
            "context_id"
        ).to_dict("index")

        payment_lookup = payments.set_index(
            "context_id"
        ).to_dict("index")

        ledger_lookup = ledger.set_index(
            "ledger_id"
        ).to_dict("index")

        usage = {}

        summary = {
            "contexts": len(bank),
            "complete_reference_groups": 0,
            "incomplete_reference_groups": 0,
            "amount_consistent_groups": 0,
            "amount_inconsistent_groups": 0,
            "future_invoice_groups": 0,
            "invalid_date_groups": 0,
            "bank_payment_amount_mismatch": 0,
            "duplicate_reference_groups": 0,
            "currency_unverified": int(
                bank["currency"].isna().sum()
            ),
            "open_amount_unverified": int(
                ledger["open_amount"].isna().sum()
            )
        }

        for row in refs.itertuples(index=False):

            context_id = row.context_id

            transaction = bank_lookup[context_id]

            payment = payment_lookup[context_id]

            bank_amount = parse_amount(
                transaction["amount"]
            )

            payment_amount = parse_amount(
                payment["payment_amount"]
            )

            if (
                bank_amount is None
                or payment_amount is None
                or bank_amount != -payment_amount
            ):
                summary[
                    "bank_payment_amount_mismatch"
                ] += 1

            keys = json.loads(
                row.reference_ledger_ids
            )

            for key in set(keys):
                usage.setdefault(
                    key, set()
                ).add(context_id)

            if len(keys) != len(set(keys)):
                summary[
                    "duplicate_reference_groups"
                ] += 1
                continue

            if not keys or not all(
                key in ledger_lookup for key in keys
            ):
                summary[
                    "incomplete_reference_groups"
                ] += 1
                continue

            summary[
                "complete_reference_groups"
            ] += 1

            invoices = [
                ledger_lookup[key]
                for key in keys
            ]

            invoice_amounts = [
                parse_amount(item["recorded_amount"])
                for item in invoices
            ]

            if (
                payment_amount is not None
                and all(
                    amount is not None
                    for amount in invoice_amounts
                )
                and sum(
                    invoice_amounts, Decimal("0")
                ) == payment_amount
            ):
                summary[
                    "amount_consistent_groups"
                ] += 1

            else:
                summary[
                    "amount_inconsistent_groups"
                ] += 1

            bank_date = pd.to_datetime(
                transaction["transaction_date"],
                errors="coerce",
                utc=True
            )

            invoice_dates = pd.to_datetime(
                [
                    item["invoice_date"]
                    for item in invoices
                ],
                errors="coerce",
                utc=True
            )

            if (
                pd.isna(bank_date)
                or invoice_dates.isna().any()
            ):
                summary["invalid_date_groups"] += 1

            elif (invoice_dates > bank_date).any():
                summary["future_invoice_groups"] += 1

        shared_keys = {
            key: contexts
            for key, contexts in usage.items()
            if len(contexts) > 1
        }

        summary["shared_invoice_keys"] = len(
            shared_keys
        )

        affected_contexts = set()

        for contexts in shared_keys.values():
            affected_contexts.update(contexts)

        summary["contexts_with_shared_invoices"] = len(
            affected_contexts
        )

        for name, value in summary.items():
            print(f"{name}: {value}")

        print(
            "\nInvoice date checks use bank date "
            "as a provisional cutoff."
        )

        print(
            "Amount consistency does not verify "
            "historical open balances."
        )

        return summary


    def main():

        parser = argparse.ArgumentParser()

        parser.add_argument(
            "--data-root",
            type=Path,
            required=True
        )

        args = parser.parse_args()

        data_root = args.data_root.resolve()

        report = {
            "assessment_status": "DRAFT_PENDING_G0",
            "BenchRec": assess_benchrec(data_root),
            "MoteML": assess_moteml(data_root),
            "unresolved_requirements": [
                "Source usage and publication rights",
                "BenchRec business role mapping",
                "Ground truth semantics",
                "Historical open ledger balances",
                "Currency verification",
                "Snapshot cutoff verification",
                "Verified no-match contexts",
                "Hard-negative coverage"
            ]
        }

        output_dir = (
            data_root / "assessment_reports"
        )

        output_dir.mkdir(
            parents=True,
            exist_ok=True
        )

        output_path = (
            output_dir
            / "data_feasibility_report.json"
        )

        with output_path.open(
            "w", encoding="utf-8"
        ) as file:

            json.dump(
                report,
                file,
                ensure_ascii=False,
                indent=4
            )

        print("\n" + "=" * 60)
        print("ASSESSMENT COMPLETED")
        print("=" * 60)

        print("Report:", output_path)
        print("Status: DRAFT_PENDING_G0")
        print("No source records modified.")
        print("No training labels generated.")


    main()


def run_prepare_benchrec_contexts():
    import argparse
    import json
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

        parser.add_argument(
            "--data-root",
            required=True
        )

        parser.add_argument(
            "--sample-size",
            type=int,
            default=1000
        )

        parser.add_argument(
            "--seed",
            type=int,
            default=42
        )

        args = parser.parse_args()

        if args.sample_size <= 0:
            raise ValueError(
                "Sample size must be positive."
            )

        base = Path(args.data_root) / "BenchRec"

        transformed = base / "transformed"
        reports = base / "reports"
        output_dir = base / "candidate_preparation"

        reports.mkdir(
            parents=True,
            exist_ok=True
        )

        output_dir.mkdir(
            parents=True,
            exist_ok=True
        )

        audit = read_csv(
            transformed / "business_rule_audit_v2.csv"
        )

        bank = read_csv(
            transformed / "benchrec_train_side_b.csv"
        )

        eligible = audit[
            audit["preliminary_status"]
            == "PRELIMINARY_CHECKS_PASSED"
        ].copy()

        if eligible["context_id"].duplicated().any():
            raise ValueError(
                "Duplicate eligible context IDs."
            )

        single = eligible[
            eligible["candidate_type"]
            == "ONE_TO_ONE"
        ].sort_values("context_id")

        multiple = eligible[
            eligible["candidate_type"]
            == "ONE_TO_MANY"
        ].sort_values("context_id")

        target_size = min(
            args.sample_size,
            len(eligible)
        )

        multiple_count = min(
            len(multiple),
            target_size
        )

        single_count = target_size - multiple_count

        selected_multiple = multiple.sample(
            n=multiple_count,
            random_state=args.seed
        )

        selected_single = single.sample(
            n=single_count,
            random_state=args.seed
        )

        selected = pd.concat(
            [
                selected_single,
                selected_multiple
            ],
            ignore_index=True
        ).sort_values("context_id")

        if len(selected) != target_size:
            raise ValueError(
                "Unexpected selected context count."
            )

        if selected["context_id"].duplicated().any():
            raise ValueError(
                "Duplicate selected context IDs."
            )

        required_bank = [
            "transaction_id",
            "transaction_type",
            "amount",
            "currency",
            "value_date",
            "import_date",
            "transaction_references",
            "transaction_attributes"
        ]

        missing = (
            set(required_bank) - set(bank.columns)
        )

        if missing:
            raise ValueError(
                f"Missing bank columns: {missing}"
            )

        bank_input = bank[
            required_bank
        ].copy()

        bank_input = bank_input.rename(
            columns={
                "transaction_id": "context_id",
                "amount": "bank_amount",
                "currency": "bank_currency",
                "value_date": "transaction_date",
                "import_date": "provisional_cutoff"
            }
        )

        # Keep model-input preparation separate
        # from historical reference information.

        contexts = selected[
            ["context_id"]
        ].merge(
            bank_input,
            on="context_id",
            how="left",
            validate="one_to_one",
            indicator=True
        )

        if not contexts["_merge"].eq("both").all():
            raise ValueError(
                "Missing bank transaction."
            )

        contexts = contexts.drop(
            columns="_merge"
        )

        contexts.insert(
            0,
            "source",
            "BenchRec"
        )

        contexts["source_version"] = "Cash_v1.0"

        contexts["cutoff_status"] = "PROVISIONAL"

        contexts["open_balance_status"] = "UNVERIFIED"

        contexts["input_status"] = "DRAFT_PENDING_G0"

        # Historical references are stored separately.
        # They must not be used to generate model features
        # or to force the correct answer into the pool.

        reference = selected[
            [
                "context_id",
                "source_group_id",
                "candidate_type",
                "ledger_ids",
                "ledger_count",
                "preliminary_status"
            ]
        ].copy()

        reference = reference.rename(
            columns={
                "candidate_type": "reference_type",
                "ledger_ids": "reference_ledger_ids"
            }
        )

        reference["reference_status"] = (
            "PRELIMINARY_REFERENCE"
        )

        reference["review_status"] = "PENDING"

        reference["relevance_label"] = pd.NA

        if set(contexts["context_id"]) != set(
            reference["context_id"]
        ):
            raise ValueError(
                "Context/reference ID mismatch."
            )

        historical_columns = {
            "source_group_id",
            "matchId",
            "targetAllocation",
            "A_allocation",
            "reference_ledger_ids",
            "relevance_label",
            "reference_type"
        }

        if historical_columns & set(contexts.columns):
            raise ValueError(
                "Historical information in context input."
            )

        contexts_path = (
            output_dir / "draft_contexts.csv"
        )

        reference_path = (
            output_dir / "draft_context_references.csv"
        )

        contexts.to_csv(
            contexts_path,
            index=False,
            encoding="utf-8-sig"
        )

        reference.to_csv(
            reference_path,
            index=False,
            encoding="utf-8-sig"
        )

        summary = {
            "source": "BenchRec",
            "status": "DRAFT_PENDING_G0",
            "purpose": "candidate_pool_feasibility",
            "sampling_method": (
                "retain_multi_reference_contexts_"
                "and_sample_single_reference_contexts"
            ),
            "representative_sample": False,
            "random_seed": args.seed,
            "eligible_contexts": len(eligible),
            "eligible_one_to_one": len(single),
            "eligible_one_to_many": len(multiple),
            "selected_contexts": len(contexts),
            "selected_one_to_one": len(selected_single),
            "selected_one_to_many": len(selected_multiple),
            "candidate_objects_generated": 0,
            "verified_labels_generated": 0,
            "historical_references_separated": True,
            "official_training_split": False,
            "open_balance_verified": False,
            "official_cutoff_verified": False
        }

        report_path = (
            reports / "context_preparation_summary.json"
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
        print("BENCHREC CONTEXT PREPARATION")
        print("=" * 65)

        print("\n1. ELIGIBLE CONTEXTS")
        print("Total:", len(eligible))
        print("One-to-one:", len(single))
        print("One-to-many:", len(multiple))

        print("\n2. SELECTED CONTEXTS")
        print("Total:", len(contexts))
        print("One-to-one:", len(selected_single))
        print("One-to-many:", len(selected_multiple))
        print("Random seed:", args.seed)

        print("\n3. VALIDATION")
        print("Duplicate context IDs: 0")
        print("Missing bank transactions: 0")
        print("Context/reference ID mismatch: 0")
        print("Historical columns in context input: 0")
        print("Candidate objects generated: 0")
        print("Verified labels generated: 0")

        print("\n4. OUTPUT FILES")
        print(contexts_path)
        print(reference_path)
        print(report_path)

        print("\n" + "=" * 65)
        print("CONTEXT PREPARATION COMPLETED")
        print("No raw data modified.")
        print("No model training performed.")
        print("Status: DRAFT_PENDING_G0")
        print("=" * 65)


    main()


WORKFLOWS = {
    'assess_data_feasibility': run_assess_data_feasibility,
    'prepare_benchrec_contexts': run_prepare_benchrec_contexts,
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
