from pathlib import Path
import hashlib
import pandas as pd

ROOT = Path(__file__).resolve().parents[1]
RAW_DIR = ROOT / "data" / "raw" / "mendeley"
DOCS_DIR = ROOT / "docs"

DOCS_DIR.mkdir(parents=True, exist_ok=True)

files = sorted(RAW_DIR.rglob("*.csv"))

if len(files) != 1:
    raise ValueError(f"Expected one CSV, found {len(files)}")

file = files[0]

print("=" * 70)
print("MENDELEY DATASET INSPECTION")
print("=" * 70)

df = pd.read_csv(file, low_memory=False)

required = [
    "invoice_code",
    "debtor_code",
    "creditor_code",
    "amount_cents",
    "issue_date",
    "due_date",
    "issue_cohort",
    "analysis_role"
]

missing_columns = set(required) - set(df.columns)

if missing_columns:
    raise ValueError(f"Missing columns: {missing_columns}")

with file.open("rb") as f:
    sha256 = hashlib.file_digest(f, "sha256").hexdigest()

inventory = pd.DataFrame([{
    "file_name": file.name,
    "file_size_bytes": file.stat().st_size,
    "rows": len(df),
    "columns": len(df.columns),
    "missing_cells": int(df.isna().sum().sum()),
    "duplicate_rows": int(df.duplicated().sum()),
    "unique_invoice_codes": df["invoice_code"].nunique(),
    "duplicate_invoice_codes": int(
        df["invoice_code"].duplicated().sum()
    ),
    "sha256": sha256
}])

missing = pd.DataFrame({
    "column": df.columns,
    "missing_count": df.isna().sum().values,
    "missing_percent": (
        df.isna().mean().values * 100
    ).round(4)
})

schema = pd.DataFrame({
    "column": df.columns,
    "dtype": df.dtypes.astype(str).values,
    "unique_values": df.nunique().values
})

reports = {
    "mendeley_inventory.csv": inventory,
    "mendeley_missing_values.csv": missing,
    "mendeley_schema.csv": schema
}

print("File:", file.name)
print("Rows:", len(df))
print("Columns:", len(df.columns))
print("Missing cells:", int(df.isna().sum().sum()))
print("Duplicate rows:", int(df.duplicated().sum()))
print("Unique invoices:", df["invoice_code"].nunique())
print("Duplicate invoice IDs:", df["invoice_code"].duplicated().sum())
print("SHA256:", sha256)

print("\nMISSING VALUES")
print(missing.to_string(index=False))

print("\nSCHEMA")
print(schema.to_string(index=False))

for name, report in reports.items():
    report.to_csv(
        DOCS_DIR / name,
        index=False,
        encoding="utf-8-sig"
    )
    print("Generated: docs/" + name)

print("\n[PASS] Mendeley inspection completed")
