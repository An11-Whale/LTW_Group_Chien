from pathlib import Path
import pandas as pd

ROOT = Path(__file__).resolve().parents[1]
RAW_DIR = ROOT / "data" / "raw" / "barnet"
DOCS_DIR = ROOT / "docs"

DOCS_DIR.mkdir(parents=True, exist_ok=True)

files = sorted(RAW_DIR.rglob("*.xlsx"))

if not files:
    raise FileNotFoundError("No Barnet Excel files found")

inventory = []
missing_report = []
schema_report = []
failed = []

print("=" * 70)
print("BARNET DATASET INSPECTION")
print("=" * 70)
print("Total Excel files:", len(files))

for file in files:
    print("\n" + "=" * 70)
    print("FILE:", file.name)

    try:
        with pd.ExcelFile(file, engine="openpyxl") as excel:

            for sheet in excel.sheet_names:
                df = pd.read_excel(
                    excel,
                    sheet_name=sheet
                )

                rows, columns = df.shape

                missing_cells = int(
                    df.isna().sum().sum()
                )

                duplicate_rows = int(
                    df.duplicated().sum()
                )

                print("Sheet:", sheet)
                print("Rows:", f"{rows:,}")
                print("Columns:", columns)
                print("Missing cells:", f"{missing_cells:,}")
                print("Duplicate rows:", f"{duplicate_rows:,}")

                inventory.append({
                    "file_name": file.name,
                    "sheet_name": sheet,
                    "file_size_bytes": file.stat().st_size,
                    "rows": rows,
                    "columns": columns,
                    "missing_cells": missing_cells,
                    "duplicate_rows": duplicate_rows
                })

                for column in df.columns:
                    missing_count = int(
                        df[column].isna().sum()
                    )

                    missing_percent = (
                        missing_count / rows * 100
                        if rows else 0
                    )

                    missing_report.append({
                        "file_name": file.name,
                        "sheet_name": sheet,
                        "column": column,
                        "missing_count": missing_count,
                        "missing_percent": round(
                            missing_percent, 4
                        )
                    })

                    schema_report.append({
                        "file_name": file.name,
                        "sheet_name": sheet,
                        "column": column,
                        "data_type": str(df[column].dtype),
                        "non_null_count": int(
                            df[column].notna().sum()
                        ),
                        "unique_count": int(
                            df[column].nunique()
                        )
                    })

                print("[PASS] Full sheet inspected")

    except Exception as error:
        failed.append(file.name)
        print("[FAIL]", str(error))

if failed:
    raise RuntimeError(
        f"Inspection failed for: {failed}"
    )

inventory_df = pd.DataFrame(inventory)
missing_df = pd.DataFrame(missing_report)
schema_df = pd.DataFrame(schema_report)

inventory_df.to_csv(
    DOCS_DIR / "barnet_inventory.csv",
    index=False,
    encoding="utf-8-sig"
)

missing_df.to_csv(
    DOCS_DIR / "barnet_missing_values.csv",
    index=False,
    encoding="utf-8-sig"
)

schema_df.to_csv(
    DOCS_DIR / "barnet_schema.csv",
    index=False,
    encoding="utf-8-sig"
)

print("\n" + "=" * 70)
print("SUMMARY")
print("=" * 70)

print("Total files:", len(files))
print("Total sheets:", len(inventory_df))
print("Total source rows:", f"{inventory_df['rows'].sum():,}")
print("Total missing cells:", f"{inventory_df['missing_cells'].sum():,}")
print("Total duplicate rows:", f"{inventory_df['duplicate_rows'].sum():,}")

print("\nGenerated reports:")
print("docs/barnet_inventory.csv")
print("docs/barnet_missing_values.csv")
print("docs/barnet_schema.csv")

print("\n[PASS] Barnet inspection completed")
