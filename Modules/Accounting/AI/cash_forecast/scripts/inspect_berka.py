from pathlib import Path
import pandas as pd

# Xac dinh thu muc du an
BASE_DIR = Path(__file__).resolve().parents[1]

# Thu muc dataset Berka
DATA_DIR = BASE_DIR / "data" / "raw" / "berka"

# Thu muc bao cao
DOCS_DIR = BASE_DIR / "docs"
DOCS_DIR.mkdir(parents=True, exist_ok=True)

# Kiem tra thu muc du lieu
if not DATA_DIR.is_dir():
    raise FileNotFoundError(DATA_DIR)

# Tim tat ca file CSV
files = sorted(DATA_DIR.rglob("*.csv"))

if not files:
    raise FileNotFoundError("No CSV files found")

results = []

print("=" * 60)
print("BERKA DATASET INSPECTION")
print("=" * 60)

for file in files:
    print(f"\nFILE: {file.name}")

    try:
        # Tu dong nhan dien dau phan cach
        df = pd.read_csv(
            file,
            sep=None,
            engine="python"
        )

        print("Rows:", len(df))
        print("Columns:", len(df.columns))
        print("Column names:", df.columns.tolist())
        print("Missing cells:", df.isna().sum().sum())
        print("Duplicate rows:", df.duplicated().sum())

        results.append({
            "file": str(file.relative_to(DATA_DIR)),
            "rows": len(df),
            "columns": len(df.columns),
            "column_names": ", ".join(df.columns),
            "missing_cells": int(
                df.isna().sum().sum()
            ),
            "duplicate_rows": int(
                df.duplicated().sum()
            ),
            "status": "OK"
        })

    except Exception as error:
        print("ERROR:", error)

        results.append({
            "file": str(file.relative_to(DATA_DIR)),
            "status": "ERROR",
            "error": str(error)
        })

# Xuat bao cao
report = pd.DataFrame(results)

output_path = DOCS_DIR / "berka_inventory.csv"

report.to_csv(
    output_path,
    index=False,
    encoding="utf-8-sig"
)

print("\n" + "=" * 60)
print("Files inspected:", len(files))
print("Report saved:", output_path)
print("=" * 60)