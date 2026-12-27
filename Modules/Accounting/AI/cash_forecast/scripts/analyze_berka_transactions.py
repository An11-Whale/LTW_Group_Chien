from pathlib import Path
import pandas as pd

BASE_DIR = Path(__file__).resolve().parents[1]

DATA_DIR = BASE_DIR / "data" / "raw" / "berka"
DOCS_DIR = BASE_DIR / "docs"

DOCS_DIR.mkdir(parents=True, exist_ok=True)

# Tim file giao dich
files = list(DATA_DIR.rglob("trans.csv"))

if len(files) != 1:
    raise ValueError(
        f"Expected 1 trans.csv, found {len(files)}"
    )

df = pd.read_csv(
    files[0],
    sep=None,
    engine="python"
)

print("=" * 60)
print("BERKA TRANSACTION ANALYSIS")
print("=" * 60)

# 1. Thong tin tong quan
print("\n===== GENERAL INFORMATION =====")

print("Total transactions:", len(df))
print("Unique accounts:", df["account_id"].nunique())
print("Duplicate transaction IDs:",
      df["trans_id"].duplicated().sum())

# 2. Phan tich du lieu thieu
print("\n===== MISSING VALUES =====")

missing_report = pd.DataFrame({
    "column": df.columns,
    "missing_count": df.isna().sum().values,
    "missing_percent": (
        df.isna().mean().values * 100
    ).round(4)
})

print(missing_report.to_string(index=False))

missing_report.to_csv(
    DOCS_DIR / "berka_missing_values.csv",
    index=False,
    encoding="utf-8-sig"
)

# 3. Kiem tra cac cot quan trong
print("\n===== CORE FIELD CHECK =====")

core_fields = [
    "trans_id",
    "account_id",
    "date",
    "type",
    "amount",
    "balance"
]

for column in core_fields:
    missing = df[column].isna().sum()

    print(f"{column}: {missing} missing")

# 4. Chuyen doi ngay giao dich
# Berka su dung dinh dang YYMMDD

date_text = (
    df["date"]
    .astype("string")
    .str.zfill(6)
)

df["parsed_date"] = pd.to_datetime(
    date_text,
    format="%y%m%d",
    errors="coerce"
)

print("\n===== DATE RANGE =====")

print("Invalid dates:",
      df["parsed_date"].isna().sum())

print("First date:", df["parsed_date"].min())
print("Last date:", df["parsed_date"].max())

# 5. Phan loai giao dich
print("\n===== TRANSACTION TYPES =====")

print(df["type"].value_counts(dropna=False))

print("\n===== AMOUNT CHECK =====")

print("Minimum amount:", df["amount"].min())
print("Maximum amount:", df["amount"].max())
print("Negative amounts:",
      (df["amount"] < 0).sum())

# 6. Xac dinh tuan giao dich
valid = df.dropna(
    subset=["parsed_date", "account_id"]
).copy()

valid["week_start"] = (
    valid["parsed_date"]
    - pd.to_timedelta(
        valid["parsed_date"].dt.day_of_week,
        unit="D"
    )
)

# 7. Kiem tra lich su theo tai khoan
coverage = valid.groupby("account_id").agg(
    first_week=("week_start", "min"),
    last_week=("week_start", "max"),
    observed_weeks=("week_start", "nunique"),
    transactions=("trans_id", "count")
).reset_index()

coverage["calendar_weeks"] = (
    (
        coverage["last_week"]
        - coverage["first_week"]
    ).dt.days // 7
) + 1

coverage["unobserved_weeks"] = (
    coverage["calendar_weeks"]
    - coverage["observed_weeks"]
)

coverage["coverage_percent"] = (
    coverage["observed_weeks"]
    / coverage["calendar_weeks"]
    * 100
).round(2)

# 8. Danh gia nguong 104 tuan
calendar_eligible = coverage[
    coverage["calendar_weeks"] >= 104
]

observed_eligible = coverage[
    coverage["observed_weeks"] >= 104
]

print("\n===== ACCOUNT COVERAGE =====")

print("Total accounts:", len(coverage))

print(
    "Accounts with >=104 calendar weeks:",
    len(calendar_eligible)
)

print(
    "Accounts with >=104 observed weeks:",
    len(observed_eligible)
)

print(
    "Maximum calendar weeks:",
    coverage["calendar_weeks"].max()
)

print(
    "Maximum observed weeks:",
    coverage["observed_weeks"].max()
)

# 9. Xuat bao cao
coverage.to_csv(
    DOCS_DIR / "berka_account_coverage.csv",
    index=False,
    encoding="utf-8-sig"
)

print("\n===== REPORTS SAVED =====")

print(DOCS_DIR / "berka_missing_values.csv")
print(DOCS_DIR / "berka_account_coverage.csv")

print("\nANALYSIS COMPLETED")