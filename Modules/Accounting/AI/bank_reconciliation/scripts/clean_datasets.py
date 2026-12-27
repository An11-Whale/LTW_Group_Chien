"""Grouped week-one workflows. Select a workflow before its original CLI options."""
import sys

def run_clean_benchrec():
    import argparse as _tv4_argparse
    from pathlib import Path as _tv4_Path

    _tv4_parser = _tv4_argparse.ArgumentParser(
        description="Bank reconciliation dataset preparation"
    )

    _tv4_parser.add_argument(
        "--data-root",
        required=True,
        type=_tv4_Path,
        help="Directory containing BenchRec and MoteML"
    )

    _tv4_args = _tv4_parser.parse_args()
    _tv4_data_root = _tv4_args.data_root.resolve()

    if not _tv4_data_root.is_dir():
        raise FileNotFoundError(_tv4_data_root)


    from pathlib import Path
    from decimal import Decimal, InvalidOperation
    import pandas as pd

    # =====================================================
    # 1. CONFIGURATION
    # =====================================================

    BASE_DIR = Path(str(_tv4_data_root / 'BenchRec'))

    RAW_DIR = BASE_DIR / "raw"
    PROCESSED_DIR = BASE_DIR / "processed"
    REPORT_DIR = BASE_DIR / "reports"

    FILES = {
        "train": "BenchRec_cash_v1.0_train.csv",
        "eval": "BenchRec_cash_v1.0_eval.csv",
        "solution": "BenchRec_cash_v1.0_solution.csv",
    }

    PROCESSED_DIR.mkdir(parents=True, exist_ok=True)
    REPORT_DIR.mkdir(parents=True, exist_ok=True)


    # =====================================================
    # 2. VALIDATION FUNCTIONS
    # =====================================================

    def valid_amount(value):
        if pd.isna(value):
            return False

        try:
            return Decimal(str(value)).is_finite()
        except (InvalidOperation, ValueError):
            return False


    def normalize_text(df):
        for column in df.columns:
            df[column] = df[column].str.strip()

        return df.replace("", pd.NA)


    def add_issue(df, mask, reason):
        df.loc[mask, "cleaning_reason"] = (
            df.loc[mask, "cleaning_reason"] + reason + ";"
        )


    # =====================================================
    # 3. CLEAN TRANSACTION DATA
    # =====================================================

    def clean_transactions(df, dataset_name):

        required_columns = [
            "A_id",
            "B_id",
            "A_amount",
            "B_amount",
            "A_valueDate",
            "B_valueDate",
            "A_currencyCode",
            "B_currencyCode",
        ]

        missing_columns = [
            col for col in required_columns
            if col not in df.columns
        ]

        if missing_columns:
            raise ValueError(
                f"{dataset_name}: Missing columns {missing_columns}"
            )

        duplicate_rows = int(df.duplicated().sum())
        duplicate_mask = df.duplicated(keep=False)

        df["cleaning_reason"] = ""

        has_a = df["A_id"].notna()
        has_b = df["B_id"].notna()

        a_only = has_a & ~has_b
        b_only = ~has_a & has_b
        both = has_a & has_b
        neither = ~has_a & ~has_b

        df["transaction_side"] = "UNKNOWN"

        df.loc[a_only, "transaction_side"] = "A"
        df.loc[b_only, "transaction_side"] = "B"
        df.loc[both, "transaction_side"] = "BOTH"

        add_issue(df, both, "BOTH_SIDE_IDS")
        add_issue(df, neither, "MISSING_SIDE_ID")
        add_issue(df, duplicate_mask, "DUPLICATE_ROW")

        missing_required = pd.Series(False, index=df.index)
        invalid_amounts = pd.Series(False, index=df.index)
        invalid_dates = pd.Series(False, index=df.index)
        duplicate_ids = pd.Series(False, index=df.index)
        invalid_currency = pd.Series(False, index=df.index)

        for side, active_mask in [
            ("A", has_a),
            ("B", has_b),
        ]:

            id_col = f"{side}_id"
            amount_col = f"{side}_amount"
            date_col = f"{side}_valueDate"
            currency_col = f"{side}_currencyCode"

            # Required fields on the active side only
            for col in [
                amount_col,
                date_col,
                currency_col,
            ]:
                mask = active_mask & df[col].isna()
                missing_required |= mask
                add_issue(df, mask, f"MISSING_{col}")

            # Validate amounts without floating-point conversion
            amount_mask = (
                active_mask
                & df[amount_col].notna()
                & ~df[amount_col].apply(valid_amount)
            )

            invalid_amounts |= amount_mask
            add_issue(df, amount_mask, f"INVALID_{amount_col}")

            # Check date format without discarding timestamps
            parsed_dates = pd.to_datetime(
                df[date_col],
                format="mixed",
                errors="coerce",
                utc=True,
            )

            date_mask = (
                active_mask
                & df[date_col].notna()
                & parsed_dates.isna()
            )

            invalid_dates |= date_mask
            add_issue(df, date_mask, f"INVALID_{date_col}")

            # Normalize currency code
            df[currency_col] = df[currency_col].str.upper()

            currency_mask = (
                active_mask
                & df[currency_col].notna()
                & ~df[currency_col].str.fullmatch(
                    r"[A-Z]{3}", na=False
                )
            )

            invalid_currency |= currency_mask
            add_issue(
                df,
                currency_mask,
                f"INVALID_{currency_col}"
            )

            # Check duplicate transaction IDs
            id_mask = (
                active_mask
                & df[id_col].duplicated(keep=False)
            )

            duplicate_ids |= id_mask
            add_issue(df, id_mask, f"DUPLICATE_{id_col}")

        # Missing target is not automatically a negative label
        missing_targets = 0

        if "targetAllocation" in df.columns:

            target_mask = (
                b_only & df["targetAllocation"].isna()
            )

            missing_targets = int(target_mask.sum())

            df["label_availability"] = "NOT_APPLICABLE"

            df.loc[
                b_only & df["targetAllocation"].notna(),
                "label_availability"
            ] = "AVAILABLE_UNVERIFIED"

            df.loc[
                target_mask,
                "label_availability"
            ] = (
                "WITHHELD_OR_UNKNOWN"
                if dataset_name == "eval"
                else "UNKNOWN"
            )

        df["cleaning_status"] = "VALID_FORMAT"

        df.loc[
            df["cleaning_reason"].ne(""),
            "cleaning_status"
        ] = "NEEDS_REVIEW"

        return df, {
            "a_only": int(a_only.sum()),
            "b_only": int(b_only.sum()),
            "both": int(both.sum()),
            "neither": int(neither.sum()),
            "duplicate_rows": duplicate_rows,
            "duplicate_ids": int(duplicate_ids.sum()),
            "missing_required_rows": int(
                missing_required.sum()
            ),
            "invalid_amounts": int(invalid_amounts.sum()),
            "invalid_dates": int(invalid_dates.sum()),
            "invalid_currency": int(invalid_currency.sum()),
            "missing_targets": missing_targets,
        }


    # =====================================================
    # 4. CLEAN SOLUTION DATA
    # =====================================================

    def clean_solution(df):

        required_columns = [
            "B_id",
            "targetAllocation",
            "Usage",
        ]

        for col in required_columns:
            if col not in df.columns:
                raise ValueError(f"Missing column: {col}")

        duplicate_rows = int(df.duplicated().sum())
        duplicate_mask = df.duplicated(keep=False)

        df["cleaning_reason"] = ""

        missing_id = df["B_id"].isna()

        duplicate_ids = (
            df["B_id"].notna()
            & df["B_id"].duplicated(keep=False)
        )

        missing_targets = df["targetAllocation"].isna()

        add_issue(df, missing_id, "MISSING_B_ID")
        add_issue(df, duplicate_ids, "DUPLICATE_B_ID")
        add_issue(df, duplicate_mask, "DUPLICATE_ROW")
        add_issue(df, missing_targets, "UNKNOWN_TARGET")

        df["cleaning_status"] = "VALID_FORMAT"

        df.loc[
            df["cleaning_reason"].ne(""),
            "cleaning_status"
        ] = "NEEDS_REVIEW"

        return df, {
            "duplicate_rows": duplicate_rows,
            "duplicate_ids": int(duplicate_ids.sum()),
            "missing_required_rows": int(missing_id.sum()),
            "missing_targets": int(missing_targets.sum()),
        }


    # =====================================================
    # 5. CLEANING PIPELINE
    # =====================================================

    def main():

        reports = []

        print("=" * 65)
        print("BENCHREC DATA CLEANING")
        print("=" * 65)

        for dataset_name, filename in FILES.items():

            input_path = RAW_DIR / filename

            if not input_path.exists():
                raise FileNotFoundError(input_path)

            print(f"\nDATASET: {dataset_name.upper()}")

            df = pd.read_csv(
                input_path,
                dtype=str,
                keep_default_na=False,
                low_memory=False,
            )

            original_rows = len(df)

            df = normalize_text(df)

            missing_cells = int(df.isna().sum().sum())

            if dataset_name == "solution":
                df, stats = clean_solution(df)
            else:
                df, stats = clean_transactions(
                    df,
                    dataset_name
                )

            needs_review = int(
                df["cleaning_status"].eq("NEEDS_REVIEW").sum()
            )

            output_path = (
                PROCESSED_DIR
                / f"benchrec_{dataset_name}_cleaned.csv"
            )

            df.to_csv(
                output_path,
                index=False,
                encoding="utf-8-sig",
            )

            report = {
                "dataset": dataset_name,
                "original_rows": original_rows,
                "processed_rows": len(df),
                "missing_cells": missing_cells,
                **stats,
                "needs_review": needs_review,
                "removed_rows": original_rows - len(df),
            }

            reports.append(report)

            for key, value in report.items():
                print(f"{key}: {value}")

            print("Saved:", output_path)

        report_df = pd.DataFrame(reports)

        report_path = REPORT_DIR / "cleaning_report.csv"

        report_df.to_csv(
            report_path,
            index=False,
            encoding="utf-8-sig",
        )

        print("\n" + "=" * 65)
        print("CLEANING SUMMARY")
        print("=" * 65)

        for col in [
            "original_rows",
            "processed_rows",
            "needs_review",
            "removed_rows",
        ]:
            print(f"Total {col}: {report_df[col].sum()}")

        print("\nReport:", report_path)
        print("Raw data preserved.")
        print("Train, eval and solution remain separate.")
        print("No model training performed.")


    main()


def run_clean_moteml():
    import argparse as _tv4_argparse
    from pathlib import Path as _tv4_Path

    _tv4_parser = _tv4_argparse.ArgumentParser(
        description="Bank reconciliation dataset preparation"
    )

    _tv4_parser.add_argument(
        "--data-root",
        required=True,
        type=_tv4_Path,
        help="Directory containing BenchRec and MoteML"
    )

    _tv4_args = _tv4_parser.parse_args()
    _tv4_data_root = _tv4_args.data_root.resolve()

    if not _tv4_data_root.is_dir():
        raise FileNotFoundError(_tv4_data_root)


    from pathlib import Path
    from decimal import Decimal, InvalidOperation

    import pandas as pd


    # Duong dan du lieu
    BASE_DIR = Path(str(_tv4_data_root / 'MoteML'))

    RAW_DIR = BASE_DIR / "raw"
    PROCESSED_DIR = BASE_DIR / "processed"
    REPORT_DIR = BASE_DIR / "reports"

    REGIONS = ["baton-rouge", "urbana"]

    FILES = {
        "payments.csv": ["payment_id", "date", "amount", "payee"],
        "payments_bank.csv": ["payment_id", "date", "amount", "payee"],
        "open_invoices.csv": [
            "invoice_id", "invoice_date", "amount", "vendor"
        ],
        "answer_key.csv": ["payment_id", "vendor", "invoice_ids"]
    }


    def is_valid_amount(value):
        if pd.isna(value):
            return False

        try:
            return Decimal(str(value)).is_finite()
        except (InvalidOperation, ValueError):
            return False


    def clean_file(region, filename, required_columns):
        input_path = RAW_DIR / region / filename

        df = pd.read_csv(
            input_path,
            dtype=str,
            keep_default_na=False
        )

        original_rows = len(df)

        # Kiem tra cac cot bat buoc
        missing_columns = [
            col for col in required_columns
            if col not in df.columns
        ]

        if missing_columns:
            raise ValueError(
                f"{filename}: thieu cot {missing_columns}"
            )

        # Chuan hoa khoang trang
        for col in df.columns:
            df[col] = df[col].str.strip()

        # Chuyen chuoi rong thanh gia tri thieu
        df = df.replace("", pd.NA)

        # Kiem tra du lieu thieu va trung
        missing_cells = int(df.isna().sum().sum())
        duplicate_rows = int(df.duplicated().sum())

        missing_mask = df[required_columns].isna().any(axis=1)

        invalid_date_mask = pd.Series(False, index=df.index)
        invalid_amount_mask = pd.Series(False, index=df.index)

        # Kiem tra dinh dang ngay
        for col in ["date", "invoice_date"]:
            if col in df.columns:
                parsed_dates = pd.to_datetime(
                    df[col],
                    format="%Y-%m-%d",
                    errors="coerce"
                )

                invalid_date_mask |= (
                    df[col].notna() & parsed_dates.isna()
                )

                valid_dates = parsed_dates.notna()

                df.loc[valid_dates, col] = (
                    parsed_dates[valid_dates]
                    .dt.strftime("%Y-%m-%d")
                )

        # Kiem tra so tien bang Decimal
        if "amount" in df.columns:
            invalid_amount_mask = (
                df["amount"].notna()
                & ~df["amount"].apply(is_valid_amount)
            )

        # Danh dau ban ghi can review
        review_mask = (
            missing_mask
            | invalid_date_mask
            | invalid_amount_mask
            | df.duplicated(keep=False)
        )

        df["cleaning_status"] = "VALID_FORMAT"
        df.loc[review_mask, "cleaning_status"] = "NEEDS_REVIEW"

        # Luu du lieu da chuan hoa
        output_dir = PROCESSED_DIR / region
        output_dir.mkdir(parents=True, exist_ok=True)

        output_path = output_dir / filename

        df.to_csv(
            output_path,
            index=False,
            encoding="utf-8-sig"
        )

        result = {
            "region": region,
            "file": filename,
            "original_rows": original_rows,
            "processed_rows": len(df),
            "missing_cells": missing_cells,
            "duplicate_rows": duplicate_rows,
            "invalid_dates": int(invalid_date_mask.sum()),
            "invalid_amounts": int(invalid_amount_mask.sum()),
            "needs_review": int(review_mask.sum()),
            "removed_rows": original_rows - len(df)
        }

        return result


    def main():
        results = []

        print("=" * 65)
        print("MOTEML DATA CLEANING")
        print("=" * 65)

        for region in REGIONS:
            print(f"\nREGION: {region}")

            for filename, columns in FILES.items():
                result = clean_file(
                    region,
                    filename,
                    columns
                )

                results.append(result)

                print(f"\nFile: {filename}")
                print("Original rows:", result["original_rows"])
                print("Processed rows:", result["processed_rows"])
                print("Missing cells:", result["missing_cells"])
                print("Duplicate rows:", result["duplicate_rows"])
                print("Invalid dates:", result["invalid_dates"])
                print("Invalid amounts:", result["invalid_amounts"])
                print("Needs review:", result["needs_review"])
                print("Removed rows:", result["removed_rows"])

        # Luu bao cao cleaning
        REPORT_DIR.mkdir(parents=True, exist_ok=True)

        report = pd.DataFrame(results)

        report.to_csv(
            REPORT_DIR / "cleaning_report.csv",
            index=False,
            encoding="utf-8-sig"
        )

        print("\n" + "=" * 65)
        print("CLEANING SUMMARY")
        print("=" * 65)

        print("Total original rows:", report["original_rows"].sum())
        print("Total processed rows:", report["processed_rows"].sum())
        print("Total needs review:", report["needs_review"].sum())
        print("Total removed rows:", report["removed_rows"].sum())

        print("\nCleaning report:")
        print(REPORT_DIR / "cleaning_report.csv")


    main()


WORKFLOWS = {
    'clean_benchrec': run_clean_benchrec,
    'clean_moteml': run_clean_moteml,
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
