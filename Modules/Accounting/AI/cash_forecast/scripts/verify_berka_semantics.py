from pathlib import Path
import pandas as pd
import numpy as np

ROOT = Path(__file__).resolve().parents[1]
RAW = ROOT / "data" / "raw" / "berka"
DOCS = ROOT / "docs"

EXPECTED_COLUMNS = {
    "trans_id",
    "account_id",
    "date",
    "type",
    "operation",
    "amount",
    "balance",
    "k_symbol",
    "bank",
    "account",
}

# ------------------------------------------
# 1. Locate source file
# ------------------------------------------

matches = list(RAW.rglob("trans.csv"))

if len(matches) != 1:
    raise RuntimeError("Expected exactly one trans.csv")

source = matches[0]

# ------------------------------------------
# 2. Detect CSV delimiter
# ------------------------------------------

valid_delimiters = []

for sep in [",", ";", "\t", "|"]:
    try:
        header = pd.read_csv(
            source,
            sep=sep,
            nrows=0,
            encoding="utf-8-sig",
        )

        columns = [
            str(c).strip().lower()
            for c in header.columns
        ]

        if (
            len(columns) == 10
            and set(columns) == EXPECTED_COLUMNS
        ):
            valid_delimiters.append(sep)

    except (ValueError, UnicodeError, pd.errors.ParserError):
        continue

if len(valid_delimiters) != 1:
    raise RuntimeError(
        f"Cannot uniquely detect delimiter: {valid_delimiters}"
    )

delimiter = valid_delimiters[0]

print(f"Detected delimiter: {delimiter!r}")

# ------------------------------------------
# 3. Load required fields
# ------------------------------------------

df = pd.read_csv(
    source,
    sep=delimiter,
    encoding="utf-8-sig",
    dtype=str,
    on_bad_lines="error",
)

df.columns = df.columns.str.strip().str.lower()

if len(df) != 1056320:
    raise RuntimeError("Unexpected transaction count")

if set(df.columns) != EXPECTED_COLUMNS:
    raise RuntimeError("Unexpected transaction schema")

df["type_normalized"] = (
    df["type"]
    .astype("string")
    .str.strip()
    .str.upper()
)

df["operation_normalized"] = (
    df["operation"]
    .astype("string")
    .str.strip()
    .str.upper()
    .replace("", pd.NA)
    .fillna("<MISSING>")
)

amount = pd.to_numeric(df["amount"], errors="coerce")

invalid_amounts = int(
    (~np.isfinite(amount)).sum()
)

if invalid_amounts != 0:
    raise RuntimeError("Invalid monetary values")

if int((amount < 0).sum()) != 0:
    raise RuntimeError("Unexpected negative amount")

df["amount_numeric"] = amount

# ------------------------------------------
# 4. Verify transaction types
# ------------------------------------------

expected_counts = {
    "PRIJEM": 405083,
    "VYDAJ": 634571,
    "VYBER": 16666,
}

actual_counts = (
    df["type_normalized"]
    .value_counts(dropna=False)
    .to_dict()
)

if actual_counts != expected_counts:
    raise RuntimeError(
        f"Unexpected type distribution: {actual_counts}"
    )

direction_map = {
    "PRIJEM": "INFLOW",
    "VYDAJ": "OUTFLOW",
    "VYBER": "OUTFLOW",
}

df["provisional_direction"] = (
    df["type_normalized"].map(direction_map)
)

if df["provisional_direction"].isna().any():
    raise RuntimeError("Unmapped transaction types")

# ------------------------------------------
# 5. Cross-check previous audit
# ------------------------------------------

previous = pd.read_csv(
    DOCS / "berka_transaction_type_summary.csv"
)

previous_counts = dict(
    zip(
        previous["type_normalized"],
        previous["transaction_count"].astype(int),
    )
)

if previous_counts != actual_counts:
    raise RuntimeError(
        "Type counts differ from G3 audit"
    )

# ------------------------------------------
# 6. Cross-check type and operation
# ------------------------------------------

crosscheck = (
    df.groupby(
        ["type_normalized", "operation_normalized"],
        dropna=False,
    )
    .agg(
        transaction_count=("trans_id", "size"),
        total_amount=("amount_numeric", "sum"),
    )
    .reset_index()
)

if int(crosscheck["transaction_count"].sum()) != len(df):
    raise RuntimeError("Cross-check counts do not reconcile")

crosscheck["provisional_direction"] = (
    crosscheck["type_normalized"].map(direction_map)
)

# ------------------------------------------
# 7. Review type-level VYBER
# ------------------------------------------

vyber = df.loc[
    df["type_normalized"].eq("VYBER")
]

vyber_total = len(vyber)

vyber_cash_operation = int(
    vyber["operation_normalized"].eq("VYBER").sum()
)

vyber_card_operation = int(
    vyber["operation_normalized"]
    .eq("VYBER KARTOU")
    .sum()
)

vyber_missing_operation = int(
    vyber["operation_normalized"]
    .eq("<MISSING>")
    .sum()
)

vyber_supported = (
    vyber_cash_operation + vyber_card_operation
)

vyber_unconfirmed = vyber_total - vyber_supported

if vyber_unconfirmed == 0:
    vyber_status = "CROSSCHECK_SUPPORTED"
else:
    vyber_status = "REVIEW_REQUIRED"

# ------------------------------------------
# 8. Review obvious direction conflicts
# ------------------------------------------

known_inflow_operations = {
    "VKLAD",
    "PREVOD Z UCTU",
}

known_outflow_operations = {
    "VYBER",
    "VYBER KARTOU",
    "PREVOD NA UCET",
}

direction_conflict = (
    (
        df["provisional_direction"].eq("INFLOW")
        & df["operation_normalized"].isin(
            known_outflow_operations
        )
    )
    |
    (
        df["provisional_direction"].eq("OUTFLOW")
        & df["operation_normalized"].isin(
            known_inflow_operations
        )
    )
)

conflict_count = int(direction_conflict.sum())

# ------------------------------------------
# 9. Build transaction dictionary
# ------------------------------------------

dictionary = pd.DataFrame([
    {
        "source_field": "type",
        "source_value": "PRIJEM",
        "meaning": "Credit",
        "provisional_direction": "INFLOW",
        "transaction_count": actual_counts["PRIJEM"],
        "verification_status": "DOCUMENTED",
    },
    {
        "source_field": "type",
        "source_value": "VYDAJ",
        "meaning": "Debit or withdrawal",
        "provisional_direction": "OUTFLOW",
        "transaction_count": actual_counts["VYDAJ"],
        "verification_status": "DOCUMENTED",
    },
    {
        "source_field": "type",
        "source_value": "VYBER",
        "meaning": "Withdrawal",
        "provisional_direction": "OUTFLOW",
        "transaction_count": actual_counts["VYBER"],
        "verification_status": vyber_status,
    },
])

# ------------------------------------------
# 10. Calculate provisional totals
# ------------------------------------------

inflow_total = float(
    df.loc[
        df["provisional_direction"].eq("INFLOW"),
        "amount_numeric",
    ].sum()
)

outflow_total = float(
    df.loc[
        df["provisional_direction"].eq("OUTFLOW"),
        "amount_numeric",
    ].sum()
)

gross_total = float(df["amount_numeric"].sum())

if not np.isclose(
    inflow_total + outflow_total,
    gross_total,
    rtol=0,
    atol=0.01,
):
    raise RuntimeError("Provisional amount totals mismatch")

direction_status = (
    "SUPPORTED_FOR_PRELIMINARY_REVIEW"
    if vyber_unconfirmed == 0 and conflict_count == 0
    else "REVIEW_REQUIRED"
)

# ------------------------------------------
# 11. Build semantics summary
# ------------------------------------------

summary = pd.DataFrame([{
    "total_transactions": len(df),
    "unique_accounts": df["account_id"].nunique(),
    "transaction_types": len(actual_counts),
    "unmapped_types": 0,
    "invalid_amounts": invalid_amounts,
    "missing_operations": int(
        df["operation_normalized"]
        .eq("<MISSING>")
        .sum()
    ),
    "vyber_transactions": vyber_total,
    "vyber_cash_operation": vyber_cash_operation,
    "vyber_card_operation": vyber_card_operation,
    "vyber_missing_operation": vyber_missing_operation,
    "vyber_unconfirmed_operation": vyber_unconfirmed,
    "direction_conflicts": conflict_count,
    "provisional_inflow_total": round(inflow_total, 2),
    "provisional_outflow_total": round(outflow_total, 2),
    "provisional_net_total": round(
        inflow_total - outflow_total, 2
    ),
    "gross_amount_total": round(gross_total, 2),
    "currency_candidate": "CZK",
    "currency_verified": False,
    "direction_status": direction_status,
    "transaction_dictionary_final_verified": False,
    "balance_reconciliation_completed": False,
    "source_license_cleared": False,
    "raw_data_modified": False,
    "training_authorized": False,
}])

# ------------------------------------------
# 12. Export reports
# ------------------------------------------

crosscheck.to_csv(
    DOCS / "berka_type_operation_crosscheck.csv",
    index=False,
    encoding="utf-8",
)

dictionary.to_csv(
    DOCS / "berka_transaction_dictionary.csv",
    index=False,
    encoding="utf-8",
)

summary.to_csv(
    DOCS / "berka_semantics_summary.csv",
    index=False,
    encoding="utf-8",
)

# ------------------------------------------
# 13. Display results
# ------------------------------------------

print("\n========== TYPE / OPERATION CROSSCHECK ==========")
print(crosscheck.to_string(index=False))

print("\n========== TRANSACTION DICTIONARY ==========")
print(dictionary.to_string(index=False))

print("\n========== SEMANTICS SUMMARY ==========")
print(summary.T.to_string(header=False))

print("\n[PASS] Transaction semantics audit executed")

if direction_status == "REVIEW_REQUIRED":
    print("[REVIEW] Transaction direction needs investigation")

print("Currency candidate: CZK")
print("Currency verification: PENDING")
print("Final dictionary verification: PENDING")
print("Training authorization: FALSE")