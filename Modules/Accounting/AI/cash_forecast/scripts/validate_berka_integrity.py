from pathlib import Path

import pandas as pd


ROOT = Path(__file__).resolve().parents[1]
RAW_DIR = ROOT / "data" / "raw" / "berka"
DOCS_DIR = ROOT / "docs"

DOCS_DIR.mkdir(parents=True, exist_ok=True)


TABLE_NAMES = [
    "account",
    "card",
    "client",
    "disp",
    "district",
    "loan",
    "order",
    "trans",
]


def load_table(table_name):

    expected_columns = {
        "account": 4,
        "card": 4,
        "client": 3,
        "disp": 4,
        "district": 16,
        "loan": 7,
        "order": 6,
        "trans": 10,
    }

    matches = list(
        RAW_DIR.rglob(f"{table_name}.csv")
    )

    if len(matches) != 1:
        raise RuntimeError(
            f"Expected one {table_name}.csv, "
            f"found {len(matches)}"
        )

    path = matches[0]
    expected = expected_columns[table_name]

    valid_delimiters = []

    for delimiter in [",", ";", "\t", "|"]:

        preview = pd.read_csv(
            path,
            sep=delimiter,
            nrows=0,
            encoding="utf-8-sig",
        )

        if len(preview.columns) == expected:
            valid_delimiters.append(delimiter)

    if len(valid_delimiters) != 1:
        raise RuntimeError(
            f"Cannot identify delimiter: {table_name}"
        )

    delimiter = valid_delimiters[0]

    df = pd.read_csv(
        path,
        sep=delimiter,
        encoding="utf-8-sig",
        dtype="string",
        low_memory=False,
    )

    df.columns = (
        df.columns.str.strip().str.lower()
    )

    if df.empty:
        raise RuntimeError(
            f"Empty table: {table_name}"
        )

    if df.columns.duplicated().any():
        raise RuntimeError(
            f"Duplicate columns: {table_name}"
        )

    if len(df.columns) != expected:
        raise RuntimeError(
            f"{table_name}: expected {expected} columns, "
            f"found {len(df.columns)}"
        )

    print(
        f"[LOADED] {table_name}: "
        f"{len(df):,} rows, "
        f"{len(df.columns)} columns, "
        f"delimiter={delimiter!r}"
    )

    return df


def normalize_key(series):

    result = series.astype("string").str.strip()

    return result.mask(result.eq(""))


print("\n========== LOAD BERKA TABLES ==========")

tables = {
    name: load_table(name)
    for name in TABLE_NAMES
}


PRIMARY_KEYS = {
    "account": "account_id",
    "card": "card_id",
    "client": "client_id",
    "disp": "disp_id",
    "district": "a1",
    "loan": "loan_id",
    "order": "order_id",
    "trans": "trans_id",
}


FOREIGN_KEYS = [
    ("trans", "account_id", "account", "account_id"),
    ("loan", "account_id", "account", "account_id"),
    ("order", "account_id", "account", "account_id"),
    ("disp", "account_id", "account", "account_id"),
    ("disp", "client_id", "client", "client_id"),
    ("card", "disp_id", "disp", "disp_id"),
    ("account", "district_id", "district", "a1"),
    ("client", "district_id", "district", "a1"),
]


def require_column(table_name, column):

    if column not in tables[table_name].columns:

        raise KeyError(
            f"Missing column: {table_name}.{column}"
        )


print("\n========== PRIMARY KEY VALIDATION ==========")

primary_results = []

for table_name, key in PRIMARY_KEYS.items():

    require_column(table_name, key)

    values = normalize_key(
        tables[table_name][key]
    )

    non_null = values.dropna()

    missing_count = int(
        values.isna().sum()
    )

    duplicate_count = int(
        non_null.duplicated().sum()
    )

    duplicate_affected_rows = int(
        non_null.duplicated(keep=False).sum()
    )

    unique_count = int(
        non_null.nunique()
    )

    status = (
        "PASS"
        if missing_count == 0
        and duplicate_count == 0
        else "FAIL"
    )

    primary_results.append({
        "table": table_name,
        "primary_key": key,
        "total_rows": len(values),
        "missing_keys": missing_count,
        "duplicate_keys": duplicate_count,
        "duplicate_affected_rows": duplicate_affected_rows,
        "unique_keys": unique_count,
        "status": status,
    })

    print(
        f"[{status}] {table_name}.{key} | "
        f"missing={missing_count:,} | "
        f"duplicates={duplicate_count:,}"
    )


print("\n========== FOREIGN KEY VALIDATION ==========")

foreign_results = []

for (
    child_table,
    child_key,
    parent_table,
    parent_key,
) in FOREIGN_KEYS:

    require_column(child_table, child_key)
    require_column(parent_table, parent_key)

    child_values = normalize_key(
        tables[child_table][child_key]
    )

    parent_values = normalize_key(
        tables[parent_table][parent_key]
    )

    parent_key_set = set(
        parent_values.dropna()
    )

    missing_mask = child_values.isna()

    orphan_mask = (
        child_values.notna()
        & ~child_values.isin(parent_key_set)
    )

    missing_count = int(
        missing_mask.sum()
    )

    orphan_count = int(
        orphan_mask.sum()
    )

    orphan_unique_count = int(
        child_values[orphan_mask].nunique()
    )

    matched_count = (
        len(child_values)
        - missing_count
        - orphan_count
    )

    parent_missing_count = int(
        parent_values.isna().sum()
    )

    parent_duplicate_count = int(
        parent_values.dropna().duplicated().sum()
    )

    status = (
        "PASS"
        if missing_count == 0
        and orphan_count == 0
        and parent_missing_count == 0
        and parent_duplicate_count == 0
        else "FAIL"
    )

    foreign_results.append({
        "child_table": child_table,
        "foreign_key": child_key,
        "parent_table": parent_table,
        "parent_key": parent_key,
        "total_child_rows": len(child_values),
        "matched_rows": matched_count,
        "missing_foreign_keys": missing_count,
        "orphan_rows": orphan_count,
        "unique_orphan_keys": orphan_unique_count,
        "parent_missing_keys": parent_missing_count,
        "parent_duplicate_keys": parent_duplicate_count,
        "status": status,
    })

    print(
        f"[{status}] "
        f"{child_table}.{child_key} -> "
        f"{parent_table}.{parent_key} | "
        f"matched={matched_count:,} | "
        f"missing={missing_count:,} | "
        f"orphans={orphan_count:,}"
    )


primary_df = pd.DataFrame(primary_results)

foreign_df = pd.DataFrame(foreign_results)


primary_path = (
    DOCS_DIR / "berka_primary_key_report.csv"
)

foreign_path = (
    DOCS_DIR / "berka_foreign_key_report.csv"
)

summary_path = (
    DOCS_DIR / "berka_integrity_report.csv"
)


primary_df.to_csv(
    primary_path,
    index=False,
)

foreign_df.to_csv(
    foreign_path,
    index=False,
)


primary_passed = int(
    primary_df["status"].eq("PASS").sum()
)

foreign_passed = int(
    foreign_df["status"].eq("PASS").sum()
)

primary_failed = (
    len(primary_df) - primary_passed
)

foreign_failed = (
    len(foreign_df) - foreign_passed
)

total_passed = primary_passed + foreign_passed

total_checks = len(primary_df) + len(foreign_df)

overall_status = (
    "PASS"
    if total_passed == total_checks
    else "FAIL"
)


summary_df = pd.DataFrame([{
    "tables_checked": len(tables),
    "total_source_rows": sum(
        len(df) for df in tables.values()
    ),
    "primary_key_checks": len(primary_df),
    "primary_key_passed": primary_passed,
    "primary_key_failed": primary_failed,
    "foreign_key_checks": len(foreign_df),
    "foreign_key_passed": foreign_passed,
    "foreign_key_failed": foreign_failed,
    "total_missing_primary_keys": int(
        primary_df["missing_keys"].sum()
    ),
    "total_duplicate_primary_keys": int(
        primary_df["duplicate_keys"].sum()
    ),
    "total_missing_foreign_keys": int(
        foreign_df["missing_foreign_keys"].sum()
    ),
    "total_orphan_references": int(
        foreign_df["orphan_rows"].sum()
    ),
    "total_checks": total_checks,
    "total_passed": total_passed,
    "overall_status": overall_status,
}])


summary_df.to_csv(
    summary_path,
    index=False,
)


print("\n========== INTEGRITY SUMMARY ==========")

print(f"Tables checked: {len(tables)}")

print(
    f"Primary key checks: "
    f"{primary_passed}/{len(primary_df)}"
)

print(
    f"Foreign key checks: "
    f"{foreign_passed}/{len(foreign_df)}"
)

print(
    f"Total checks passed: "
    f"{total_passed}/{total_checks}"
)

print(f"Overall integrity: {overall_status}")


print("\n========== GENERATED REPORTS ==========")

for path in [
    primary_path,
    foreign_path,
    summary_path,
]:
    print(f"[SAVED] {path.name}")


print("\n[COMPLETED] Berka integrity audit")

if overall_status != "PASS":
    print(
        "[WARNING] Integrity issues require investigation"
    )

print("Raw source data was not modified.")
