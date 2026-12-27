"""Grouped week-one workflows. Select a workflow before its original CLI options."""
import sys

def run_inspect_benchrec():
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
    import pandas as pd


    # 1. Duong dan thu muc du lieu goc
    DATA_DIR = Path(
        str(_tv4_data_root / 'BenchRec' / 'raw')
    )

    # 2. Danh sach cac file can khao sat
    FILES = [
        "BenchRec_cash_v1.0_train.csv",
        "BenchRec_cash_v1.0_eval.csv",
        "BenchRec_cash_v1.0_solution.csv",
    ]

    print("=" * 70)
    print("BENCHREC DATA INSPECTION - ACC-AI-01")
    print("=" * 70)

    # 3. Doc lan luot tung file
    for filename in FILES:

        file_path = DATA_DIR / filename

        print("\n" + "=" * 70)
        print("FILE:", filename)
        print("=" * 70)

        # 4. Kiem tra file ton tai
        if not file_path.exists():
            print("Khong tim thay file!")
            continue

        # 5. Doc du lieu CSV
        df = pd.read_csv(file_path, low_memory=False)

        # 6. Kich thuoc du lieu
        print("\nSo dong:", df.shape[0])
        print("So cot:", df.shape[1])

        # 7. Danh sach ten cot
        print("\nDANH SACH COT:")
        for index, column in enumerate(df.columns, start=1):
            print(f"{index}. {column}")

        # 8. Kieu du lieu
        print("\nKIEU DU LIEU:")
        print(df.dtypes.to_string())

        # 9. Nam dong du lieu dau tien
        print("\n5 DONG DAU TIEN:")
        print(df.head(5).to_string(index=False))

        # 10. Thong ke gia tri thieu
        print("\nSO LUONG GIA TRI THIEU:")
        print(df.isnull().sum().to_string())

    print("\n" + "=" * 70)
    print("HOAN THANH KHAO SAT DU LIEU")
    print("=" * 70)


def run_analyze_benchrec():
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
    import pandas as pd

    DATA_DIR = Path(str(_tv4_data_root / 'BenchRec' / 'raw'))

    # Doc ID duoi dang chuoi de bao toan ma giao dich
    id_types = {
        "matchId": "string",
        "A_id": "string",
        "B_id": "string",
    }

    train = pd.read_csv(
        DATA_DIR / "BenchRec_cash_v1.0_train.csv",
        dtype=id_types,
        low_memory=False,
    )

    eval_df = pd.read_csv(
        DATA_DIR / "BenchRec_cash_v1.0_eval.csv",
        dtype=id_types,
        low_memory=False,
    )

    solution = pd.read_csv(
        DATA_DIR / "BenchRec_cash_v1.0_solution.csv",
        dtype={"B_id": "string"},
    )

    print("=" * 65)
    print("BENCHREC STRUCTURE ANALYSIS - ACC-AI-01")
    print("=" * 65)

    # 1. Kiem tra giao dich hai phia
    for name, df in [("TRAIN", train), ("EVAL", eval_df)]:

        print("\nDATASET:", name)

        a = df["A_id"].notna()
        b = df["B_id"].notna()

        print("Chi co A:", (a & ~b).sum())
        print("Chi co B:", (~a & b).sum())
        print("Co ca A va B:", (a & b).sum())
        print("Khong co A lan B:", (~a & ~b).sum())

        print("A_id duy nhat:", df["A_id"].nunique())
        print("B_id duy nhat:", df["B_id"].nunique())

        print("A_id trung:", df.loc[a, "A_id"].duplicated().sum())
        print("B_id trung:", df.loc[b, "B_id"].duplicated().sum())

    # 2. Phan tich nhom doi soat trong train
    groups = train.groupby("matchId").agg(
        count_A=("A_id", "nunique"),
        count_B=("B_id", "nunique"),
    )

    print("\nTONG SO NHOM DOI SOAT:", len(groups))

    a = groups["count_A"]
    b = groups["count_B"]

    print("1 A - 1 B:", ((a == 1) & (b == 1)).sum())
    print("1 A - Nhieu B:", ((a == 1) & (b > 1)).sum())
    print("Nhieu A - 1 B:", ((a > 1) & (b == 1)).sum())
    print("Nhieu A - Nhieu B:", ((a > 1) & (b > 1)).sum())
    print("Nhom thieu mot phia:", ((a == 0) | (b == 0)).sum())

    # 3. Kiem tra lien ket Eval va Solution
    eval_ids = set(eval_df["B_id"].dropna())
    solution_ids = set(solution["B_id"].dropna())

    print("\nKIEM TRA EVAL VA SOLUTION:")
    print("Eval B_id duy nhat:", len(eval_ids))
    print("Solution B_id duy nhat:", len(solution_ids))
    print("ID khop:", len(eval_ids & solution_ids))
    print("Eval ID thieu dap an:", len(eval_ids - solution_ids))
    print("Solution ID khong co trong Eval:", len(solution_ids - eval_ids))
    print("Solution B_id trung:", solution["B_id"].duplicated().sum())

    # 4. Kiem tra nhan
    print("\nTHONG KE NHAN:")
    print("Co targetAllocation:", solution["targetAllocation"].notna().sum())
    print("Thieu targetAllocation:", solution["targetAllocation"].isna().sum())

    print("\nPHAN BO USAGE:")
    print(solution["Usage"].value_counts(dropna=False).to_string())

    # 5. Kiem tra trung ID giua train va eval
    print("\nKIEM TRA TRUNG ID TRAIN - EVAL:")

    for column in ["A_id", "B_id"]:
        train_ids = set(train[column].dropna())
        eval_ids = set(eval_df[column].dropna())

        print(column, "trung:", len(train_ids & eval_ids))

    print("\n" + "=" * 65)
    print("HOAN THANH PHAN TICH CAU TRUC")
    print("=" * 65)


def run_inspect_moteml():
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
    import pandas as pd

    DATA_DIR = Path(str(_tv4_data_root / 'MoteML' / 'raw'))

    REGIONS = [
        "baton-rouge",
        "urbana",
    ]

    FILES = [
        "payments.csv",
        "payments_bank.csv",
        "open_invoices.csv",
        "answer_key.csv",
    ]

    print("=" * 65)
    print("MOTEML DATA INSPECTION - ACC-AI-01")
    print("=" * 65)

    for region in REGIONS:

        print("\n" + "=" * 65)
        print("REGION:", region.upper())
        print("=" * 65)

        for filename in FILES:

            file_path = DATA_DIR / region / filename

            print("\n" + "-" * 65)
            print("FILE:", filename)
            print("-" * 65)

            if not file_path.exists():
                print("Khong tim thay file!")
                continue

            # Doc dang chuoi de bao toan du lieu goc va ID
            df = pd.read_csv(
                file_path,
                dtype="string",
                low_memory=False,
            )

            print("\nSo dong:", df.shape[0])
            print("So cot:", df.shape[1])

            print("\nDANH SACH COT:")

            for index, column in enumerate(
                df.columns,
                start=1,
            ):
                print(f"{index}. {column}")

            print("\n3 DONG DAU TIEN:")
            print(df.head(3).to_string(index=False))

            print("\nSO LUONG GIA TRI THIEU:")
            print(df.isna().sum().to_string())

            print("\nSO GIA TRI DUY NHAT:")
            print(df.nunique().to_string())

            print("\nSO DONG TRUNG LAP:")
            print(df.duplicated().sum())

    print("\n" + "=" * 65)
    print("HOAN THANH KHAO SAT MOTEML")
    print("=" * 65)


def run_inspect_allocation_structure():
    import argparse
    from pathlib import Path

    import pandas as pd


    def main():
        parser = argparse.ArgumentParser()
        parser.add_argument("--data-root", required=True)
        args = parser.parse_args()

        data_root = Path(args.data_root)

        file_path = (
            data_root
            / "BenchRec"
            / "transformed"
            / "benchrec_train_references.csv"
        )

        df = pd.read_csv(
            file_path,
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

        missing_columns = required_columns - set(df.columns)

        if missing_columns:
            raise ValueError(
                f"Missing columns: {missing_columns}"
            )

        side_a = df[
            df["transaction_side"] == "A"
        ].copy()

        side_b = df[
            df["transaction_side"] == "B"
        ].copy()

        allocations = side_a["A_allocation"].str.strip()
        targets = side_b["targetAllocation"].str.strip()

        allocations = allocations[allocations != ""]
        valid_targets = targets[targets != ""]

        grouped_targets = valid_targets[
            valid_targets.str.startswith("[")
            & valid_targets.str.endswith("]")
        ]

        print("=" * 65)
        print("BENCHREC ALLOCATION STRUCTURE AUDIT")
        print("=" * 65)

        print("\n1. DATA OVERVIEW")

        print("Side A rows:", len(side_a))
        print("Side B rows:", len(side_b))
        print("Non-empty allocations:", len(allocations))
        print("Non-empty targets:", len(valid_targets))
        print("Missing targets:", (targets == "").sum())

        print("\n2. ALLOCATION STRUCTURE")

        print(
            "Allocations containing commas:",
            allocations.str.contains(
                ",", regex=False
            ).sum()
        )

        print(
            "Allocations containing brackets:",
            allocations.str.contains(
                r"[\[\]]", regex=True
            ).sum()
        )

        print(
            "Allocations containing semicolons:",
            allocations.str.contains(
                ";", regex=False
            ).sum()
        )

        print("\n3. TARGET STRUCTURE")

        print(
            "Targets containing commas:",
            valid_targets.str.contains(
                ",", regex=False
            ).sum()
        )

        print(
            "Targets enclosed in square brackets:",
            len(grouped_targets)
        )

        print(
            "Targets containing double quotes:",
            valid_targets.str.contains(
                '"', regex=False
            ).sum()
        )

        print(
            "Targets containing single quotes:",
            valid_targets.str.contains(
                "'", regex=False
            ).sum()
        )

        print("\n4. EXACT ALLOCATION REFERENCES")

        allocation_counts = allocations.value_counts()

        exact_counts = (
            valid_targets.map(allocation_counts)
            .fillna(0)
            .astype(int)
        )

        print(
            "Unique exact references:",
            (exact_counts == 1).sum()
        )

        print(
            "Multiple exact references:",
            (exact_counts > 1).sum()
        )

        print(
            "No exact reference:",
            (exact_counts == 0).sum()
        )

        print("\n5. SAMPLE A ALLOCATIONS")

        for i, value in enumerate(
            allocations.head(3), start=1
        ):
            print(f"\nSample A{i}:")
            print(repr(value)[:1000])

        print("\n6. SAMPLE GROUPED TARGETS")

        for i, value in enumerate(
            grouped_targets.head(3), start=1
        ):
            print(f"\nSample B{i}:")
            print(repr(value)[:1500])

        print("\n" + "=" * 65)
        print("STRUCTURE AUDIT COMPLETED")
        print("No raw data modified.")
        print("No labels generated.")
        print("=" * 65)


    main()


WORKFLOWS = {
    'inspect_benchrec': run_inspect_benchrec,
    'analyze_benchrec': run_analyze_benchrec,
    'inspect_moteml': run_inspect_moteml,
    'inspect_allocation_structure': run_inspect_allocation_structure,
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
