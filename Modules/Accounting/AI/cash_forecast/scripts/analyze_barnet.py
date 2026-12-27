from pathlib import Path
import pandas as pd

ROOT = Path(__file__).resolve().parents[1]
RAW_DIR = ROOT / "data" / "raw" / "barnet"
DOCS_DIR = ROOT / "docs"

DOCS_DIR.mkdir(parents=True, exist_ok=True)

files = sorted(RAW_DIR.rglob("*.xlsx"))

if not files:
    raise FileNotFoundError("No Barnet files found")

core_columns = [
    "Supplier Number",
    "Invoice Number",
    "Business Unit",
    "Invoice Amount",
    "Total Paid",
    "Fully Paid",
    "Invoice Date",
    "Invoice Creation Date",
    "Due Date (Last)",
    "Payment Date (Last)",
    "Payment Status Flag"
]

date_columns = [
    "Invoice Date",
    "Invoice Creation Date",
    "Due Date (Last)",
    "Payment Date (Last)"
]

modern_frames = []
date_report = []
quality_report = []
legacy_report = []

print("=" * 70)
print("BARNET ADVANCED ANALYSIS")
print("=" * 70)

for file in files:

    df = pd.read_excel(
        file,
        engine="openpyxl"
    )

    print("\nFILE:", file.name)
    print("Rows:", len(df))

    # Group A: modern invoice schema
    if set(core_columns).issubset(df.columns):

        print("Schema: MODERN")

        data = df[core_columns].copy()
        data["source_file"] = file.name

        for column in date_columns:

            original = data[column].copy()

            parsed = pd.to_datetime(
                original,
                errors="coerce"
            )

            data[column] = parsed

            date_report.append({
                "file_name": file.name,
                "column": column,
                "min_date": parsed.min(),
                "max_date": parsed.max(),
                "missing_original": int(
                    original.isna().sum()
                ),
                "invalid_dates": int(
                    (original.notna()
                     & parsed.isna()).sum()
                )
            })

        modern_frames.append(data)

        for column in core_columns:

            quality_report.append({
                "file_name": file.name,
                "column": column,
                "missing_count": int(
                    data[column].isna().sum()
                ),
                "missing_percent": round(
                    data[column].isna().mean() * 100,
                    4
                )
            })

    # Group B: legacy accounting schema
    elif "Transaction Reference" in df.columns:

        print("Schema: LEGACY")

        groups = df.groupby(
            "Transaction Reference"
        )

        group_sizes = groups.size()

        repeated_value_groups = int(
            (groups["Local Value"].nunique()
             == 1).sum()
        )

        repeated_balance_groups = int(
            (groups["Balance Local"].nunique()
             == 1).sum()
        )

        legacy_report.append({
            "file_name": file.name,
            "rows": len(df),
            "unique_transactions": int(
                df["Transaction Reference"].nunique()
            ),
            "multi_line_transactions": int(
                (group_sizes > 1).sum()
            ),
            "consistent_local_value_groups":
                repeated_value_groups,
            "consistent_balance_groups":
                repeated_balance_groups,
            "unique_companies": int(
                df["Company Number"].nunique()
            ),
            "unique_suppliers": int(
                df["Supplier Number"].nunique()
            )
        })

        legacy_dates = [
            "Transaction Date",
            "Document Date",
            "Registration Date",
            "Date Due",
            "Clearance Date",
            "Clearance Date5"
        ]

        for column in legacy_dates:

            original = df[column]

            text = (
                original.astype("string")
                .str.replace(
                    r"\.0$", "",
                    regex=True
                )
            )

            parsed = pd.to_datetime(
                text,
                format="%Y%m%d",
                errors="coerce"
            )

            date_report.append({
                "file_name": file.name,
                "column": column,
                "min_date": parsed.min(),
                "max_date": parsed.max(),
                "missing_original": int(
                    original.isna().sum()
                ),
                "invalid_dates": int(
                    (original.notna()
                     & parsed.isna()).sum()
                )
            })

        print(
            "Unique transactions:",
            len(group_sizes)
        )

        print(
            "Multi-line transactions:",
            int((group_sizes > 1).sum())
        )

    else:
        raise ValueError(
            f"Unknown schema: {file.name}"
        )

if not modern_frames:
    raise ValueError("No modern invoice files found")

# Combine modern files in memory for inspection only.
modern = pd.concat(
    modern_frames,
    ignore_index=True
)

amount = pd.to_numeric(
    modern["Invoice Amount"],
    errors="coerce"
)

paid = pd.to_numeric(
    modern["Total Paid"],
    errors="coerce"
)

partial = (
    (amount > 0)
    & (paid > 0)
    & (paid < amount)
)

duplicate_keys = int(
    modern.duplicated(
        ["Supplier Number", "Invoice Number"]
    ).sum()
)

print("\n" + "=" * 70)
print("MODERN INVOICE SUMMARY")
print("=" * 70)

print("Total rows:", len(modern))

print(
    "Unique suppliers:",
    modern["Supplier Number"].nunique()
)

print(
    "Unique business units:",
    modern["Business Unit"].nunique()
)

print("Duplicate invoice keys:", duplicate_keys)

print(
    "Negative invoice amounts:",
    int((amount < 0).sum())
)

print(
    "Missing total paid:",
    int(paid.isna().sum())
)

print(
    "Missing last payment date:",
    int(modern["Payment Date (Last)"].isna().sum())
)

print(
    "Positive partial-payment candidates:",
    int(partial.sum())
)

print("\nFully Paid distribution:")
print(modern["Fully Paid"].value_counts(dropna=False))

# Weekly coverage
coverage_report = []

for column in date_columns:

    dates = modern[column].dropna()

    if dates.empty:
        continue

    weeks = dates.dt.to_period("W-SUN")

    calendar_weeks = (
        weeks.max().ordinal
        - weeks.min().ordinal
        + 1
    )

    observed_weeks = weeks.nunique()

    coverage_report.append({
        "date_field": column,
        "start_date": dates.min(),
        "end_date": dates.max(),
        "calendar_weeks": calendar_weeks,
        "observed_weeks": observed_weeks
    })

    print("\nDATE FIELD:", column)
    print("Start:", dates.min())
    print("End:", dates.max())
    print("Calendar weeks:", calendar_weeks)
    print("Observed weeks:", observed_weeks)

# Supplier coverage: diagnostic only.
valid = modern.dropna(
    subset=[
        "Supplier Number",
        "Invoice Creation Date"
    ]
).copy()

valid["week"] = (
    valid["Invoice Creation Date"]
    .dt.to_period("W-SUN")
    .astype("int64")
)

supplier_coverage = (
    valid.groupby("Supplier Number")["week"]
    .agg(
        first_week="min",
        last_week="max",
        observed_weeks="nunique"
    )
)

supplier_coverage["calendar_weeks"] = (
    supplier_coverage["last_week"]
    - supplier_coverage["first_week"]
    + 1
)

calendar_104 = int(
    (supplier_coverage["calendar_weeks"] >= 104)
    .sum()
)

observed_104 = int(
    (supplier_coverage["observed_weeks"] >= 104)
    .sum()
)

max_observed = int(
    supplier_coverage["observed_weeks"].max()
)

print("\nSUPPLIER COVERAGE")
print("Suppliers with >=104 calendar weeks:", calendar_104)
print("Suppliers with >=104 observed weeks:", observed_104)
print("Maximum observed weeks:", max_observed)

# Save aggregate reports only.
reports = {
    "barnet_core_quality.csv": quality_report,
    "barnet_date_quality.csv": date_report,
    "barnet_legacy_analysis.csv": legacy_report,
    "barnet_weekly_coverage.csv": coverage_report,
    "barnet_supplier_coverage_summary.csv": [{
        "unique_suppliers": len(supplier_coverage),
        "unique_business_units":
            modern["Business Unit"].nunique(),
        "suppliers_calendar_104": calendar_104,
        "suppliers_observed_104": observed_104,
        "max_observed_weeks": max_observed
    }],
    "barnet_payment_summary.csv": [{
        "total_rows": len(modern),
        "duplicate_invoice_keys": duplicate_keys,
        "negative_invoice_amounts":
            int((amount < 0).sum()),
        "fully_paid":
            int((modern["Fully Paid"] == "Y").sum()),
        "not_fully_paid":
            int((modern["Fully Paid"] == "N").sum()),
        "missing_total_paid":
            int(paid.isna().sum()),
        "missing_payment_date":
            int(modern["Payment Date (Last)"].isna().sum()),
        "positive_partial_payment_candidates":
            int(partial.sum())
    }]
}

print("\nGENERATED REPORTS")

for name, records in reports.items():

    pd.DataFrame(records).to_csv(
        DOCS_DIR / name,
        index=False,
        encoding="utf-8-sig"
    )

    print("docs/" + name)

print("\n[PASS] Barnet advanced analysis completed")
