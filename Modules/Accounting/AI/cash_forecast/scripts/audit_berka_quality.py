from pathlib import Path

import numpy as np
import pandas as pd


ROOT = Path(__file__).resolve().parents[1]
RAW_DIR = ROOT / "data" / "raw" / "berka"
DOCS_DIR = ROOT / "docs"

DOCS_DIR.mkdir(parents=True, exist_ok=True)


# ==========================================
# 1. SAFE CSV READER
# ==========================================

def load_table(name, expected_columns, required_columns):

    matches = list(RAW_DIR.rglob(f"{name}.csv"))

    if len(matches) != 1:
        raise RuntimeError(
            f"Expected one {name}.csv, found {len(matches)}"
        )

    path = matches[0]
    valid_delimiters = []

    for delimiter in [",", ";", "\t", "|"]:

        try:
            preview = pd.read_csv(
                path,
                sep=delimiter,
                nrows=0,
                encoding="utf-8-sig",
            )
        except (ValueError, pd.errors.ParserError):
            continue

        columns = preview.columns.str.strip().str.lower()

        if (
            len(columns) == expected_columns
            and set(required_columns).issubset(columns)
        ):
            valid_delimiters.append(delimiter)

    if len(valid_delimiters) != 1:
        raise RuntimeError(
            f"Cannot identify CSV delimiter for {name}"
        )

    delimiter = valid_delimiters[0]

    df = pd.read_csv(
        path,
        sep=delimiter,
        encoding="utf-8-sig",
        dtype="string",
        low_memory=False,
    )

    df.columns = df.columns.str.strip().str.lower()

    if df.empty:
        raise RuntimeError(f"Empty table: {name}")

    if df.columns.duplicated().any():
        raise RuntimeError(f"Duplicate columns: {name}")

    if len(df.columns) != expected_columns:
        raise RuntimeError(f"Unexpected schema: {name}")

    if not set(required_columns).issubset(df.columns):
        raise RuntimeError(f"Missing required columns: {name}")

    print(
        f"[LOADED] {name}: {len(df):,} rows | "
        f"{len(df.columns)} columns | "
        f"delimiter={delimiter!r}"
    )

    return df


def normalize_text(series):

    result = series.astype("string").str.strip()

    return result.mask(result.eq(""))


def parse_berka_date(series):

    text = normalize_text(series)

    valid_format = text.str.fullmatch(
        r"[0-9]{6}",
        na=False,
    )

    text = text.where(valid_format)

    return pd.to_datetime(
        "19" + text,
        format="%Y%m%d",
        errors="coerce",
    )


def parse_number(series):

    result = pd.to_numeric(
        normalize_text(series),
        errors="coerce",
    )

    return result.where(np.isfinite(result))


def count(mask):
    return int(mask.fillna(False).sum())


def save_report(data, filename):

    if not isinstance(data, pd.DataFrame):
        data = pd.DataFrame([data])

    path = DOCS_DIR / filename

    data.to_csv(
        path,
        index=False,
        encoding="utf-8-sig",
    )

    print(f"[SAVED] {filename}")


# ==========================================
# 2. LOAD REQUIRED TABLES
# ==========================================

print("\n========== LOAD BERKA DATA ==========")

accounts = load_table(
    "account",
    4,
    ["account_id", "date"],
)

transactions = load_table(
    "trans",
    10,
    [
        "trans_id",
        "account_id",
        "date",
        "type",
        "amount",
        "balance",
    ],
)

account_ids = normalize_text(accounts["account_id"])
trans_account_ids = normalize_text(transactions["account_id"])
trans_ids = normalize_text(transactions["trans_id"])

total_accounts = len(accounts)
total_transactions = len(transactions)


# ==========================================
# 3. DATE QUALITY
# ==========================================

print("\n========== DATE QUALITY ==========")

opening_dates = parse_berka_date(accounts["date"])

transaction_dates = parse_berka_date(
    transactions["date"]
)

opening_map = pd.Series(
    opening_dates.to_numpy(),
    index=account_ids,
)

transaction_opening_dates = trans_account_ids.map(
    opening_map
)

invalid_account_dates = count(opening_dates.isna())

invalid_transaction_dates = count(
    transaction_dates.isna()
)

missing_opening_date = count(
    transaction_opening_dates.isna()
)

early_mask = (
    transaction_dates.notna()
    & transaction_opening_dates.notna()
    & (transaction_dates < transaction_opening_dates)
)

early_transactions = count(early_mask)

date_report = {
    "account_rows": total_accounts,
    "transaction_rows": total_transactions,
    "invalid_account_dates": invalid_account_dates,
    "invalid_transaction_dates": invalid_transaction_dates,
    "transactions_without_valid_opening_date": missing_opening_date,
    "transactions_before_account_opening": early_transactions,
    "accounts_affected_by_early_transactions":
        trans_account_ids[early_mask].nunique(),
    "first_account_opening": opening_dates.min(),
    "last_account_opening": opening_dates.max(),
    "first_transaction_date": transaction_dates.min(),
    "last_transaction_date": transaction_dates.max(),
}

save_report(
    date_report,
    "berka_date_quality.csv",
)


# ==========================================
# 4. TRANSACTION AMOUNT QUALITY
# ==========================================

print("\n========== AMOUNT QUALITY ==========")

amounts = parse_number(transactions["amount"])

valid_amounts = amounts.dropna()

invalid_amounts = count(amounts.isna())
negative_amounts = count(amounts.lt(0))
zero_amounts = count(amounts.eq(0))
positive_amounts = count(amounts.gt(0))

q1 = valid_amounts.quantile(0.25)
q3 = valid_amounts.quantile(0.75)

amount_iqr = q3 - q1

amount_upper = q3 + 1.5 * amount_iqr

high_amount_outliers = count(
    amounts.gt(amount_upper)
)

amount_report = {
    "total_transactions": total_transactions,
    "valid_amounts": len(valid_amounts),
    "invalid_amounts": invalid_amounts,
    "negative_amounts": negative_amounts,
    "zero_amounts": zero_amounts,
    "positive_amounts": positive_amounts,
    "minimum": valid_amounts.min(),
    "maximum": valid_amounts.max(),
    "mean": valid_amounts.mean(),
    "median": valid_amounts.median(),
    "standard_deviation": valid_amounts.std(),
    "p25": q1,
    "p75": q3,
    "p95": valid_amounts.quantile(0.95),
    "p99": valid_amounts.quantile(0.99),
    "iqr": amount_iqr,
    "iqr_upper_bound": amount_upper,
    "high_amount_outliers": high_amount_outliers,
}

save_report(
    amount_report,
    "berka_amount_statistics.csv",
)


# ==========================================
# 5. BALANCE QUALITY
# ==========================================

print("\n========== BALANCE QUALITY ==========")

balances = parse_number(transactions["balance"])

valid_balances = balances.dropna()

invalid_balances = count(balances.isna())
negative_balances = count(balances.lt(0))
zero_balances = count(balances.eq(0))
positive_balances = count(balances.gt(0))

balance_q1 = valid_balances.quantile(0.25)
balance_q3 = valid_balances.quantile(0.75)

balance_iqr = balance_q3 - balance_q1

balance_lower = balance_q1 - 1.5 * balance_iqr
balance_upper = balance_q3 + 1.5 * balance_iqr

balance_outliers = count(
    balances.lt(balance_lower)
    | balances.gt(balance_upper)
)

balance_report = {
    "total_transactions": total_transactions,
    "valid_balances": len(valid_balances),
    "invalid_balances": invalid_balances,
    "negative_balances": negative_balances,
    "zero_balances": zero_balances,
    "positive_balances": positive_balances,
    "accounts_with_negative_balance":
        trans_account_ids[balances.lt(0).fillna(False)].nunique(),
    "minimum": valid_balances.min(),
    "maximum": valid_balances.max(),
    "mean": valid_balances.mean(),
    "median": valid_balances.median(),
    "p95": valid_balances.quantile(0.95),
    "p99": valid_balances.quantile(0.99),
    "iqr_lower_bound": balance_lower,
    "iqr_upper_bound": balance_upper,
    "balance_outliers": balance_outliers,
}

save_report(
    balance_report,
    "berka_balance_statistics.csv",
)


# ==========================================
# 6. SAME-DAY TRANSACTION ANALYSIS
# ==========================================

print("\n========== SAME-DAY TRANSACTIONS ==========")

account_days = pd.DataFrame({
    "account_id": trans_account_ids,
    "transaction_date": transaction_dates,
}).dropna()

daily_counts = account_days.groupby(
    ["account_id", "transaction_date"]
).size()

multiple_days = daily_counts[daily_counts.gt(1)]

transactions_on_multi_days = int(
    multiple_days.sum()
)

same_day_report = {
    "total_account_days": len(daily_counts),
    "single_transaction_account_days":
        int(daily_counts.eq(1).sum()),
    "multiple_transaction_account_days":
        len(multiple_days),
    "transactions_on_multiple_transaction_days":
        transactions_on_multi_days,
    "accounts_with_multiple_transactions_per_day":
        multiple_days.index.get_level_values(0).nunique(),
    "maximum_transactions_per_account_day":
        int(daily_counts.max()) if len(daily_counts) else 0,
    "account_days_with_2_transactions":
        int(daily_counts.eq(2).sum()),
    "account_days_with_3_transactions":
        int(daily_counts.eq(3).sum()),
    "account_days_with_4_or_more_transactions":
        int(daily_counts.ge(4).sum()),
}

save_report(
    same_day_report,
    "berka_same_day_summary.csv",
)


# ==========================================
# 7. TRANSACTION TYPE ANALYSIS
# ==========================================

print("\n========== TRANSACTION TYPES ==========")

types = normalize_text(
    transactions["type"]
).str.upper()

# Provisional mapping only.
# Must be verified against source documentation.

direction_mapping = {
    "PRIJEM": "INFLOW",
    "VYDAJ": "OUTFLOW",
    "VYBER": "OUTFLOW",
}

directions = types.map(direction_mapping)

unknown_transaction_types = count(
    directions.isna()
)

type_data = pd.DataFrame({
    "type_normalized": types.fillna("<MISSING>"),
    "provisional_direction": directions.fillna("UNKNOWN"),
    "amount": amounts,
})

type_report = type_data.groupby(
    ["type_normalized", "provisional_direction"],
    dropna=False,
).agg(
    transaction_count=("amount", "size"),
    total_amount=("amount", lambda x: x.sum(min_count=1)),
    minimum_amount=("amount", "min"),
    maximum_amount=("amount", "max"),
    mean_amount=("amount", "mean"),
    median_amount=("amount", "median"),
).reset_index()

type_report["percentage"] = (
    type_report["transaction_count"]
    / total_transactions
    * 100
)

save_report(
    type_report,
    "berka_transaction_type_summary.csv",
)


# ==========================================
# 8. DUPLICATE CONTENT ANALYSIS
# ==========================================

print("\n========== DUPLICATE CONTENT ==========")

duplicate_transaction_ids = int(
    trans_ids.dropna().duplicated().sum()
)

content_columns = [
    column
    for column in transactions.columns
    if column != "trans_id"
]

identical_mask = transactions.duplicated(
    subset=content_columns,
    keep=False,
)

identical_content_affected_rows = int(
    identical_mask.sum()
)

identical_content_excess_rows = int(
    transactions.duplicated(
        subset=content_columns,
        keep="first",
    ).sum()
)

similar_data = pd.DataFrame({
    "account_id": trans_account_ids,
    "date": transaction_dates,
    "type": types,
    "amount": amounts,
})

valid_similar_data = similar_data.dropna()

similar_transaction_rows = int(
    valid_similar_data.duplicated(
        keep=False
    ).sum()
)

duplicate_report = {
    "total_transactions": total_transactions,
    "duplicate_transaction_ids": duplicate_transaction_ids,
    "identical_content_affected_rows":
        identical_content_affected_rows,
    "identical_content_excess_rows":
        identical_content_excess_rows,
    "similar_transaction_affected_rows":
        similar_transaction_rows,
    "accounts_with_identical_content":
        trans_account_ids[identical_mask].nunique(),
    "compared_source_fields":
        "|".join(content_columns),
}

save_report(
    duplicate_report,
    "berka_duplicate_content_summary.csv",
)


# ==========================================
# 9. QUALITY RULES
# ==========================================

print("\n========== QUALITY RULES ==========")

rules = [
    (
        "invalid_account_dates",
        invalid_account_dates,
        "BLOCKER",
    ),
    (
        "invalid_transaction_dates",
        invalid_transaction_dates,
        "BLOCKER",
    ),
    (
        "missing_valid_opening_date",
        missing_opening_date,
        "BLOCKER",
    ),
    (
        "transactions_before_account_opening",
        early_transactions,
        "BLOCKER",
    ),
    (
        "invalid_amounts",
        invalid_amounts,
        "BLOCKER",
    ),
    (
        "negative_amounts",
        negative_amounts,
        "BLOCKER",
    ),
    (
        "invalid_balances",
        invalid_balances,
        "BLOCKER",
    ),
    (
        "unknown_transaction_types",
        unknown_transaction_types,
        "BLOCKER",
    ),
    (
        "duplicate_transaction_ids",
        duplicate_transaction_ids,
        "BLOCKER",
    ),
    (
        "zero_amounts",
        zero_amounts,
        "REVIEW",
    ),
    (
        "high_amount_outliers",
        high_amount_outliers,
        "REVIEW",
    ),
    (
        "negative_balances",
        negative_balances,
        "REVIEW",
    ),
    (
        "balance_outliers",
        balance_outliers,
        "REVIEW",
    ),
    (
        "identical_content_rows",
        identical_content_affected_rows,
        "REVIEW",
    ),
    (
        "similar_transaction_rows",
        similar_transaction_rows,
        "REVIEW",
    ),
    (
        "transactions_on_multi_transaction_days",
        transactions_on_multi_days,
        "REVIEW",
    ),
]

quality_results = []

for name, affected_rows, severity in rules:

    if affected_rows == 0:
        status = "PASS"
    elif severity == "BLOCKER":
        status = "FAIL"
    else:
        status = "REVIEW"

    quality_results.append({
        "check": name,
        "affected_rows": int(affected_rows),
        "severity": severity,
        "status": status,
    })

    print(
        f"[{status}] {name}: "
        f"{affected_rows:,}"
    )

quality_df = pd.DataFrame(quality_results)

save_report(
    quality_df,
    "berka_quality_report.csv",
)


# ==========================================
# 10. ADVANCED QUALITY SUMMARY
# ==========================================

passed_checks = int(
    quality_df["status"].eq("PASS").sum()
)

failed_checks = int(
    quality_df["status"].eq("FAIL").sum()
)

review_checks = int(
    quality_df["status"].eq("REVIEW").sum()
)

if failed_checks > 0:
    overall_status = "BLOCKERS_FOUND"
elif review_checks > 0:
    overall_status = "REVIEW_REQUIRED"
else:
    overall_status = "PASS"

summary_report = {
    "total_accounts": total_accounts,
    "total_transactions": total_transactions,
    "total_quality_checks": len(quality_df),
    "passed_checks": passed_checks,
    "failed_checks": failed_checks,
    "review_checks": review_checks,
    "overall_status": overall_status,
    "raw_data_modified": False,
    "records_deleted": 0,
    "records_imputed": 0,
    "transaction_dictionary_verified": False,
    "balance_reconciliation_completed": False,
    "training_authorized": False,
}

save_report(
    summary_report,
    "berka_advanced_quality_summary.csv",
)

print("\n========== FINAL QUALITY SUMMARY ==========")

print(f"Accounts: {total_accounts:,}")
print(f"Transactions: {total_transactions:,}")
print(f"Total checks: {len(quality_df)}")
print(f"Passed checks: {passed_checks}")
print(f"Failed checks: {failed_checks}")
print(f"Review checks: {review_checks}")
print(f"Overall status: {overall_status}")

print("\n[COMPLETED] Advanced data quality audit")
print("Raw source data was not modified.")
print("No records were deleted or imputed.")
print("Training is not authorized.")