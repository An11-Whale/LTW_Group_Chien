"""Grouped week-one workflows. Select a workflow before its original CLI options."""
import sys

def run_transform_benchrec():
    import argparse
    from pathlib import Path

    import pandas as pd


    COMMON_FIELDS = [
        "id",
        "transactionType",
        "importDate",
        "debitOrCredit",
        "amount",
        "valueDate",
        "currencyCode",
        "account",
        "transactionReferences",
        "transactionAttributes"
    ]

    RENAME_FIELDS = {
        "id": "transaction_id",
        "transactionType": "transaction_type",
        "importDate": "import_date",
        "debitOrCredit": "debit_credit",
        "amount": "amount",
        "valueDate": "value_date",
        "currencyCode": "currency",
        "account": "account",
        "transactionReferences": "transaction_references",
        "transactionAttributes": "transaction_attributes"
    }

    REQUIRED_FIELDS = [
        "transaction_id",
        "amount",
        "value_date",
        "currency"
    ]


    def transform_side(df, side):

        prefix = f"{side}_"

        source_columns = [
            prefix + field for field in COMMON_FIELDS
        ]

        missing_columns = [
            col for col in source_columns
            if col not in df.columns
        ]

        if missing_columns:
            raise ValueError(
                f"Missing columns: {missing_columns}"
            )

        result = df.loc[
            df["transaction_side"] == side,
            source_columns
        ].copy()

        result.columns = [
            RENAME_FIELDS[field]
            for field in COMMON_FIELDS
        ]

        result.insert(0, "source", "BenchRec")
        result.insert(1, "transaction_side", side)

        result["attributes_missing"] = (
            result["transaction_attributes"]
            .isna()
            .astype(int)
        )

        result["references_missing"] = (
            result["transaction_references"]
            .isna()
            .astype(int)
        )

        required_missing = (
            result[REQUIRED_FIELDS]
            .isna()
            .any(axis=1)
        )

        result["validation_status"] = "VALID_FORMAT"

        result.loc[
            required_missing,
            "validation_status"
        ] = "MISSING_REQUIRED_FIELD"

        return result.reset_index(drop=True)


    def build_reference_table(df):

        columns = [
            "transaction_side",
            "A_id",
            "B_id",
            "matchId",
            "matchDate",
            "matchRule",
            "matchedBy",
            "wasPreviouslyMismatched",
            "A_allocation",
            "targetAllocation",
            "label_availability"
        ]

        references = df[columns].copy()

        references.insert(
            0,
            "source",
            "BenchRec"
        )

        return references


    def build_missing_report(df, side):

        report = pd.DataFrame({
            "side": side,
            "column": df.columns,
            "total_rows": len(df),
            "missing_count": df.isna().sum().values,
            "missing_percent": (
                df.isna().mean().values * 100
            ).round(4)
        })

        return report.sort_values(
            "missing_percent",
            ascending=False
        )


    def main():

        parser = argparse.ArgumentParser()

        parser.add_argument(
            "--data-root",
            type=Path,
            required=True
        )

        args = parser.parse_args()

        base_dir = args.data_root / "BenchRec"

        input_path = (
            base_dir
            / "processed"
            / "benchrec_train_cleaned.csv"
        )

        output_dir = base_dir / "transformed"
        report_dir = base_dir / "reports"

        output_dir.mkdir(
            parents=True,
            exist_ok=True
        )

        report_dir.mkdir(
            parents=True,
            exist_ok=True
        )

        print("=" * 60)
        print("BENCHREC DATA TRANSFORMATION")
        print("=" * 60)

        df = pd.read_csv(
            input_path,
            dtype=str,
            keep_default_na=False,
            low_memory=False
        )

        df = df.replace("", pd.NA)

        side_a = transform_side(df, "A")
        side_b = transform_side(df, "B")

        references = build_reference_table(df)

        if len(side_a) + len(side_b) != len(df):
            raise ValueError(
                "Transaction count mismatch."
            )

        for side, table in [
            ("A", side_a),
            ("B", side_b)
        ]:

            if table["transaction_id"].isna().any():
                raise ValueError(
                    f"Missing transaction ID: Side {side}"
                )

            if table["transaction_id"].duplicated().any():
                raise ValueError(
                    f"Duplicate transaction ID: Side {side}"
                )

        side_a.to_csv(
            output_dir / "benchrec_train_side_a.csv",
            index=False,
            encoding="utf-8-sig"
        )

        side_b.to_csv(
            output_dir / "benchrec_train_side_b.csv",
            index=False,
            encoding="utf-8-sig"
        )

        references.to_csv(
            output_dir / "benchrec_train_references.csv",
            index=False,
            encoding="utf-8-sig"
        )

        report_a = build_missing_report(side_a, "A")
        report_b = build_missing_report(side_b, "B")

        report = pd.concat(
            [report_a, report_b],
            ignore_index=True
        )

        report.to_csv(
            report_dir / "transformation_missing_report.csv",
            index=False,
            encoding="utf-8-sig"
        )

        print(f"\nOriginal rows: {len(df):,}")
        print(f"Side A rows: {len(side_a):,}")
        print(f"Side B rows: {len(side_b):,}")
        print(f"Reference rows: {len(references):,}")

        print("\nMissing attributes:")
        print(
            "Side A:",
            side_a["attributes_missing"].sum()
        )
        print(
            "Side B:",
            side_b["attributes_missing"].sum()
        )

        print("\nMissing required fields:")
        print(
            "Side A:",
            side_a["validation_status"]
            .ne("VALID_FORMAT").sum()
        )
        print(
            "Side B:",
            side_b["validation_status"]
            .ne("VALID_FORMAT").sum()
        )

        print("\nMissing targets in Side B:")

        print(
            df.loc[
                df["transaction_side"] == "B",
                "targetAllocation"
            ].isna().sum()
        )

        print("\nMissing data after transformation:")

        print(
            report.loc[
                report["missing_count"] > 0
            ].to_string(index=False)
        )

        print("\nOutput directory:", output_dir)
        print("Report directory:", report_dir)

        print("\nTransaction count verified.")
        print("Reference fields stored separately.")
        print("No missing values fabricated.")
        print("No rows removed.")


    main()


def run_transform_moteml():
    import argparse
    import json
    from pathlib import Path

    import pandas as pd


    SOURCE = "MoteML"

    REGIONS = [
        "baton-rouge",
        "urbana"
    ]


    def read_table(path):
        df = pd.read_csv(
            path,
            dtype=str,
            keep_default_na=False
        )

        return df.replace("", pd.NA)


    def make_key(*parts):
        return json.dumps(
            list(parts),
            ensure_ascii=False,
            separators=(",", ":")
        )


    def payment_key(region, payment_id):
        return make_key(
            SOURCE,
            region,
            payment_id
        )


    def invoice_key(region, vendor, invoice_id):
        return make_key(
            SOURCE,
            region,
            vendor,
            invoice_id
        )


    def validate_key(df, column):
        if df[column].isna().any():
            raise ValueError(
                f"Missing key: {column}"
            )

        if df[column].duplicated().any():
            raise ValueError(
                f"Duplicate key: {column}"
            )


    def validate_columns(df, columns, table_name):
        missing = [
            col for col in columns
            if col not in df.columns
        ]

        if missing:
            raise ValueError(
                f"{table_name}: Missing columns {missing}"
            )

        if df[columns].isna().any().any():
            raise ValueError(
                f"{table_name}: Missing required values"
            )


    def transform_region(base_dir, region):

        region_dir = (
            base_dir / "processed" / region
        )

        payments = read_table(
            region_dir / "payments.csv"
        )

        bank = read_table(
            region_dir / "payments_bank.csv"
        )

        invoices = read_table(
            region_dir / "open_invoices.csv"
        )

        answers = read_table(
            region_dir / "answer_key.csv"
        )

        validate_columns(
            payments,
            ["payment_id", "date", "amount", "payee"],
            "payments"
        )

        validate_columns(
            bank,
            ["payment_id", "date", "amount", "payee"],
            "payments_bank"
        )

        validate_columns(
            invoices,
            ["invoice_id", "invoice_date", "amount", "vendor"],
            "open_invoices"
        )

        validate_columns(
            answers,
            ["payment_id", "vendor", "invoice_ids"],
            "answer_key"
        )

        bank_transactions = pd.DataFrame({
            "source": SOURCE,
            "region": region,
            "context_id": bank["payment_id"].map(
                lambda x: payment_key(region, x)
            ),
            "transaction_id": bank["payment_id"],
            "transaction_date": bank["date"],
            "amount": bank["amount"],
            "description": bank["payee"],
            "currency": pd.NA,
            "currency_status": "UNVERIFIED",
            "data_origin": "RECONSTRUCTED_BANK"
        })

        ledger_invoices = pd.DataFrame({
            "source": SOURCE,
            "region": region,
            "ledger_id": [
                invoice_key(region, vendor, invoice_id)
                for vendor, invoice_id in zip(
                    invoices["vendor"],
                    invoices["invoice_id"]
                )
            ],
            "invoice_id": invoices["invoice_id"],
            "invoice_date": invoices["invoice_date"],
            "recorded_amount": invoices["amount"],
            "vendor": invoices["vendor"],
            "currency": pd.NA,
            "open_amount": pd.NA,
            "balance_status": "UNVERIFIED"
        })

        payment_references = pd.DataFrame({
            "source": SOURCE,
            "region": region,
            "context_id": payments["payment_id"].map(
                lambda x: payment_key(region, x)
            ),
            "payment_id": payments["payment_id"],
            "payment_date": payments["date"],
            "payment_amount": payments["amount"],
            "payee": payments["payee"]
        })

        matching_references = pd.DataFrame({
            "source": SOURCE,
            "region": region,
            "context_id": answers["payment_id"].map(
                lambda x: payment_key(region, x)
            ),
            "reference_vendor": answers["vendor"],
            "reference_invoice_ids": answers["invoice_ids"]
        })

        matching_references["reference_ledger_ids"] = [
            json.dumps(
                [
                    invoice_key(region, vendor, item.strip())
                    for item in invoice_ids.split(";")
                    if item.strip()
                ],
                ensure_ascii=False
            )
            for vendor, invoice_ids in zip(
                answers["vendor"],
                answers["invoice_ids"]
            )
        ]

        validate_key(
            bank_transactions,
            "context_id"
        )

        validate_key(
            ledger_invoices,
            "ledger_id"
        )

        validate_key(
            payment_references,
            "context_id"
        )

        validate_key(
            matching_references,
            "context_id"
        )

        bank_keys = set(
            bank_transactions["context_id"]
        )

        payment_keys = set(
            payment_references["context_id"]
        )

        answer_keys = set(
            matching_references["context_id"]
        )

        if not bank_keys == payment_keys == answer_keys:
            raise ValueError(
                f"Payment reference mismatch: {region}"
            )

        ledger_keys = set(
            ledger_invoices["ledger_id"]
        )

        statuses = []

        for value in matching_references[
            "reference_ledger_ids"
        ]:

            keys = json.loads(value)

            if not keys:
                status = "UNKNOWN"

            elif len(keys) != len(set(keys)):
                status = "DUPLICATE_REFERENCE"

            elif not all(
                key in ledger_keys for key in keys
            ):
                status = "INCOMPLETE_GROUND_TRUTH"

            else:
                status = "REFERENCES_PRESENT"

            statuses.append(status)

        matching_references["reference_status"] = statuses

        print(f"\nRegion: {region}")
        print("Bank transactions:", len(bank_transactions))
        print("Ledger invoices:", len(ledger_invoices))
        print("Payment references:", len(payment_references))
        print("Matching references:", len(matching_references))

        print("\nReference status:")

        print(
            matching_references["reference_status"]
            .value_counts()
            .to_string()
        )

        return {
            "bank_transactions": bank_transactions,
            "ledger_invoices": ledger_invoices,
            "payment_references": payment_references,
            "matching_references": matching_references
        }


    def main():

        parser = argparse.ArgumentParser()

        parser.add_argument(
            "--data-root",
            type=Path,
            required=True
        )

        args = parser.parse_args()

        base_dir = args.data_root / SOURCE

        output_dir = base_dir / "transformed"
        report_dir = base_dir / "reports"

        output_dir.mkdir(
            parents=True,
            exist_ok=True
        )

        report_dir.mkdir(
            parents=True,
            exist_ok=True
        )

        print("=" * 60)
        print("MOTEML DATA TRANSFORMATION")
        print("=" * 60)

        regional_results = [
            transform_region(base_dir, region)
            for region in REGIONS
        ]

        report = []

        print("\n" + "=" * 60)
        print("TRANSFORMATION SUMMARY")
        print("=" * 60)

        for table_name in regional_results[0]:

            combined = pd.concat(
                [
                    result[table_name]
                    for result in regional_results
                ],
                ignore_index=True
            )

            key_column = (
                "ledger_id"
                if table_name == "ledger_invoices"
                else "context_id"
            )

            validate_key(
                combined,
                key_column
            )

            output_path = (
                output_dir / f"{table_name}.csv"
            )

            combined.to_csv(
                output_path,
                index=False,
                encoding="utf-8-sig"
            )

            report.append({
                "table": table_name,
                "rows": len(combined),
                "duplicate_keys": 0,
                "removed_rows": 0
            })

            print(f"{table_name}: {len(combined):,}")

            if table_name == "matching_references":
                combined["reference_status"].value_counts().rename_axis(
                    "reference_status"
                ).reset_index(
                    name="count"
                ).to_csv(
                    report_dir / "reference_status_report.csv",
                    index=False,
                    encoding="utf-8-sig"
                )

                print(
                    combined["reference_status"]
                    .value_counts()
                    .to_string()
                )

        pd.DataFrame(report).to_csv(
            report_dir / "transformation_report.csv",
            index=False,
            encoding="utf-8-sig"
        )

        print("\nOutput directory:", output_dir)
        print("Report directory:", report_dir)

        print("\nComposite keys verified.")
        print("Reference data stored separately.")
        print("Currency and open balance remain unverified.")
        print("No rows removed.")


    main()


WORKFLOWS = {
    'transform_benchrec': run_transform_benchrec,
    'transform_moteml': run_transform_moteml,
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
