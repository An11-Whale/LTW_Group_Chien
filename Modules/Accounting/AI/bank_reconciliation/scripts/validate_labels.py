"""Grouped week-one workflows. Select a workflow before its original CLI options."""
import sys

def run_validate_benchrec_labels():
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

    id_types = {
        "A_id": "string",
        "B_id": "string",
        "matchId": "string",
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
    print("BENCHREC LABEL VALIDATION - ACC-AI-01")
    print("=" * 65)

    # 1. Tach giao dich A va B
    train_a = train[train["A_id"].notna()].copy()
    train_b = train[train["B_id"].notna()].copy()

    eval_a = eval_df[eval_df["A_id"].notna()].copy()
    eval_b = eval_df[eval_df["B_id"].notna()].copy()

    # 2. Kiem tra targetAllocation trong Train
    print("\nTRAIN LABEL STATISTICS")

    print("Tong giao dich B:", len(train_b))

    print(
        "B co targetAllocation:",
        train_b["targetAllocation"].notna().sum(),
    )

    print(
        "B thieu targetAllocation:",
        train_b["targetAllocation"].isna().sum(),
    )

    # 3. Kiem tra A_allocation
    print("\nA_ALLOCATION STATISTICS")

    for name, df in [("TRAIN", train_a), ("EVAL", eval_a)]:

        print("\nDATASET:", name)

        print("Tong giao dich A:", len(df))

        print(
            "Allocation duy nhat:",
            df["A_allocation"].nunique(),
        )

        print(
            "Allocation trung lap:",
            df["A_allocation"].dropna().duplicated().sum(),
        )

    # 4. Lien ket dap an Eval
    eval_labeled = eval_b.drop(
        columns=["targetAllocation"]
    ).merge(
        solution,
        on="B_id",
        how="left",
        validate="one_to_one",
    )

    print("\nEVAL LABEL JOIN")
    print("So dong sau khi join:", len(eval_labeled))

    # 5. Kiem tra allocation khop chinh xac
    for name, a_df, b_df in [
        ("TRAIN", train_a, train_b),
        ("EVAL", eval_a, eval_labeled),
    ]:

        allocation_counts = (
            a_df["A_allocation"]
            .dropna()
            .value_counts()
        )

        labeled = b_df[
            b_df["targetAllocation"].notna()
        ].copy()

        counts = (
            labeled["targetAllocation"]
            .map(allocation_counts)
            .fillna(0)
            .astype(int)
        )

        print("\nEXACT ALLOCATION CHECK:", name)

        print("B co nhan:", len(labeled))
        print("Khop dung 1 A:", (counts == 1).sum())
        print("Khop nhieu A:", (counts > 1).sum())
        print("Khong khop chinh xac:", (counts == 0).sum())

        # In mau khong khop de phan tich sau
        unmatched = labeled.loc[
            counts == 0,
            ["B_id", "targetAllocation"],
        ]

        print("\n3 MAU KHONG KHOP CHINH XAC:")
        print(unmatched.head(3).to_string(index=False))

    print("\n" + "=" * 65)
    print("HOAN THANH KIEM TRA NHAN")
    print("=" * 65)


def run_validate_moteml_labels():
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
    from decimal import Decimal
    import pandas as pd

    DATA_DIR = Path(str(_tv4_data_root / 'MoteML' / 'raw'))

    REGIONS = ["baton-rouge", "urbana"]

    print("=" * 65)
    print("MOTEML LABEL VALIDATION - ACC-AI-01")
    print("=" * 65)

    for region in REGIONS:

        folder = DATA_DIR / region

        payments = pd.read_csv(
            folder / "payments.csv",
            dtype="string",
        )

        bank = pd.read_csv(
            folder / "payments_bank.csv",
            dtype="string",
        )

        invoices = pd.read_csv(
            folder / "open_invoices.csv",
            dtype="string",
        )

        answers = pd.read_csv(
            folder / "answer_key.csv",
            dtype="string",
        )

        print("\n" + "=" * 65)
        print("REGION:", region.upper())
        print("=" * 65)

        # 1. Kiem tra lien ket payment_id

        payment_ids = set(payments["payment_id"])
        bank_ids = set(bank["payment_id"])
        answer_ids = set(answers["payment_id"])

        print("\nPAYMENT ID CHECK")

        print("Tong payments:", len(payments))
        print("Tong bank payments:", len(bank))
        print("Tong answers:", len(answers))

        print(
            "Payment thieu bank:",
            len(payment_ids - bank_ids),
        )

        print(
            "Bank thieu answer:",
            len(bank_ids - answer_ids),
        )

        print(
            "Answer khong co bank:",
            len(answer_ids - bank_ids),
        )

        # 2. Kiem tra khoa hoa don

        print("\nINVOICE KEY CHECK")

        print(
            "Invoice ID trung:",
            invoices["invoice_id"].duplicated().sum(),
        )

        print(
            "Vendor + Invoice ID trung:",
            invoices.duplicated(
                subset=["vendor", "invoice_id"]
            ).sum(),
        )

        # 3. Phan tich nhom hoa don

        invoice_counts = answers["invoice_ids"].apply(
            lambda value: len(
                [x for x in value.split(";") if x.strip()]
            )
        )

        print("\nMATCH GROUP STATISTICS")

        print("1 hoa don:", (invoice_counts == 1).sum())
        print("2-5 hoa don:", invoice_counts.between(2, 5).sum())
        print("6+ hoa don:", (invoice_counts >= 6).sum())
        print("So hoa don lon nhat:", invoice_counts.max())

        # 4. Tao bang tra cuu

        invoice_lookup = {}

        for row in invoices.itertuples(index=False):

            key = (row.vendor, row.invoice_id)

            invoice_lookup.setdefault(key, []).append(row)

        payment_lookup = payments.set_index(
            "payment_id"
        ).to_dict("index")

        bank_lookup = bank.set_index(
            "payment_id"
        ).to_dict("index")

        # 5. Kiem tra ground truth

        missing_invoice = 0
        ambiguous_invoice = 0
        missing_payment = 0
        duplicate_answer_ids = 0
        amount_match = 0
        amount_mismatch = 0
        future_invoice = 0
        bank_amount_mismatch = 0

        for answer in answers.itertuples(index=False):

            payment = payment_lookup.get(answer.payment_id)
            bank_row = bank_lookup.get(answer.payment_id)

            if payment is None or bank_row is None:
                missing_payment += 1
                continue

            invoice_ids = [
                x.strip()
                for x in answer.invoice_ids.split(";")
                if x.strip()
            ]

            if len(invoice_ids) != len(set(invoice_ids)):
                duplicate_answer_ids += 1
                continue

            payment_amount = Decimal(payment["amount"])
            bank_amount = Decimal(bank_row["amount"])

            if payment_amount != -bank_amount:
                bank_amount_mismatch += 1

            total_amount = Decimal("0")
            has_missing = False
            has_ambiguous = False
            has_future = False

            for invoice_id in invoice_ids:

                key = (answer.vendor, invoice_id)
                matches = invoice_lookup.get(key, [])

                if len(matches) == 0:
                    has_missing = True
                    continue

                if len(matches) > 1:
                    has_ambiguous = True
                    continue

                invoice = matches[0]

                total_amount += Decimal(invoice.amount)

                if invoice.invoice_date > bank_row["date"]:
                    has_future = True

            if has_missing:
                missing_invoice += 1

            if has_ambiguous:
                ambiguous_invoice += 1

            if has_future:
                future_invoice += 1

            if has_missing or has_ambiguous:
                continue

            if total_amount == payment_amount:
                amount_match += 1
            else:
                amount_mismatch += 1

        print("\nGROUND TRUTH VALIDATION")

        print("Thieu payment/bank:", missing_payment)
        print("Nhom co invoice ID lap:", duplicate_answer_ids)
        print("Nhom thieu hoa don:", missing_invoice)
        print("Nhom co hoa don mo ho:", ambiguous_invoice)
        print("Nhom khop tong tien:", amount_match)
        print("Nhom lech tong tien:", amount_mismatch)
        print("Nhom co hoa don sau cutoff:", future_invoice)
        print("Bank lech so tien goc:", bank_amount_mismatch)

    print("\n" + "=" * 65)
    print("HOAN THANH KIEM TRA NHAN MOTEML")
    print("=" * 65)


WORKFLOWS = {
    'validate_benchrec_labels': run_validate_benchrec_labels,
    'validate_moteml_labels': run_validate_moteml_labels,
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
