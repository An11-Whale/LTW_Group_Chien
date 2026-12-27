from pathlib import Path
import pandas as pd

ROOT = Path(__file__).resolve().parents[1]
RAW_DIR = ROOT / "data" / "raw" / "mendeley"
DOCS_DIR = ROOT / "docs"

DOCS_DIR.mkdir(parents=True, exist_ok=True)

files = sorted(RAW_DIR.rglob("*.csv"))

if len(files) != 1:
    raise ValueError(f"Expected one CSV, found {len(files)}")

df = pd.read_csv(files[0], low_memory=False)

print("=" * 70)
print("MENDELEY ADVANCED ANALYSIS")
print("=" * 70)

print("Total rows:", len(df))

# 1. Analysis roles and yearly distribution

role_report = (
    df["analysis_role"]
    .value_counts(dropna=False)
    .rename_axis("analysis_role")
    .reset_index(name="rows")
)

year_report = (
    df.groupby(
        ["issue_cohort", "analysis_role"],
        dropna=False
    )
    .size()
    .reset_index(name="rows")
)

print("\nANALYSIS ROLES")
print(role_report.to_string(index=False))

print("\nYEARLY DISTRIBUTION")
print(year_report.to_string(index=False))

# 2. Amount analysis

amount = pd.to_numeric(
    df["amount_cents"],
    errors="coerce"
)

amount_report = pd.DataFrame([{
    "total_rows": len(df),
    "missing_or_invalid": int(amount.isna().sum()),
    "negative_amounts": int((amount < 0).sum()),
    "zero_amounts": int((amount == 0).sum()),
    "min_cents": amount.min(),
    "median_cents": amount.median(),
    "mean_cents": amount.mean(),
    "p95_cents": amount.quantile(0.95),
    "p99_cents": amount.quantile(0.99),
    "max_cents": amount.max()
}])

print("\nAMOUNT QUALITY")
print(amount_report.to_string(index=False))

# 3. Date analysis

date_records = []
anomaly_records = []

for column in ["issue_date", "due_date"]:

    original = df[column].copy()

    parsed = pd.to_datetime(
        original,
        format="%Y-%m-%d",
        errors="coerce"
    )

    invalid = original.notna() & parsed.isna()

    date_records.append({
        "column": column,
        "min_date": parsed.min(),
        "max_date": parsed.max(),
        "missing_original": int(original.isna().sum()),
        "unparseable_dates": int(invalid.sum())
    })

    counts = original[invalid].value_counts()

    for value, count in counts.items():
        anomaly_records.append({
            "column": column,
            "original_value": value,
            "count": int(count),
            "reason": "Unparseable or out-of-range date"
        })

    df[column + "_parsed"] = parsed

date_report = pd.DataFrame(date_records)

anomaly_report = pd.DataFrame(
    anomaly_records,
    columns=[
        "column",
        "original_value",
        "count",
        "reason"
    ]
)

print("\nDATE QUALITY")
print(date_report.to_string(index=False))

print("\nUNPARSEABLE DATE VALUES")
print(anomaly_report.to_string(index=False))

# 4. Payment terms analysis

terms = (
    df["due_date_parsed"]
    - df["issue_date_parsed"]
).dt.days

terms_report = pd.DataFrame([{
    "valid_terms": int(terms.notna().sum()),
    "unknown_terms": int(terms.isna().sum()),
    "negative_terms": int((terms < 0).sum()),
    "zero_day_terms": int((terms == 0).sum()),
    "over_365_days": int((terms > 365).sum()),
    "over_1825_days": int((terms > 1825).sum()),
    "median_days": terms.median(),
    "max_days": terms.max()
}])

print("\nPAYMENT TERMS")
print(terms_report.to_string(index=False))

# 5. Entity checks

entity_report = pd.DataFrame([{
    "unique_debtors": df["debtor_code"].nunique(),
    "unique_creditors": df["creditor_code"].nunique(),
    "codes_in_both_roles": len(
        set(df["debtor_code"].dropna())
        & set(df["creditor_code"].dropna())
    ),
    "same_debtor_creditor": int(
        (df["debtor_code"] == df["creditor_code"]).sum()
    ),
    "duplicate_invoice_codes": int(
        df["invoice_code"].duplicated().sum()
    )
}])

print("\nENTITY QUALITY")
print(entity_report.to_string(index=False))

# 6. Weekly coverage
# Issue dates are used for invoice activity only.
# They are not actual cash-payment dates.

coverage_records = []
dual_role_records = []

def calculate_coverage(data, entity_column):

    valid = data.dropna(
        subset=[entity_column, "issue_date_parsed"]
    ).copy()

    valid["week"] = (
        valid["issue_date_parsed"]
        .dt.to_period("W-SUN")
        .astype("int64")
    )

    result = valid.groupby(entity_column)["week"].agg(
        first_week="min",
        last_week="max",
        observed_weeks="nunique"
    )

    result["calendar_weeks"] = (
        result["last_week"]
        - result["first_week"]
        + 1
    )

    return result

scopes = {
    "all_records": df,
    "main_issue_cohort": df[
        df["analysis_role"] == "issue_cohort"
    ]
}

for scope, data in scopes.items():

    print("\n" + "=" * 60)
    print("SCOPE:", scope)
    print("Rows:", len(data))

    ap = calculate_coverage(data, "debtor_code")
    ar = calculate_coverage(data, "creditor_code")

    for role, coverage in [("AP", ap), ("AR", ar)]:

        record = {
            "scope": scope,
            "role": role,
            "unique_entities": len(coverage),
            "calendar_104": int(
                (coverage["calendar_weeks"] >= 104).sum()
            ),
            "observed_104": int(
                (coverage["observed_weeks"] >= 104).sum()
            ),
            "max_observed_weeks": int(
                coverage["observed_weeks"].max()
            )
        }

        coverage_records.append(record)

        print("\nROLE:", role)

        for key, value in record.items():
            print(f"{key}: {value}")

    dual = pd.concat(
        [
            ap["observed_weeks"].rename("ap_weeks"),
            ar["observed_weeks"].rename("ar_weeks")
        ],
        axis=1,
        join="inner"
    )

    eligible = (
        (dual["ap_weeks"] >= 104)
        & (dual["ar_weeks"] >= 104)
    )

    dual_record = {
        "scope": scope,
        "codes_in_both_roles": len(dual),
        "codes_observed_104_in_both_roles": int(
            eligible.sum()
        )
    }

    dual_role_records.append(dual_record)

    print("\nDUAL ROLE COVERAGE")
    print("Codes in both roles:", len(dual))
    print("Codes >=104 weeks in both roles:", eligible.sum())

# 7. Save aggregate reports only

reports = {
    "mendeley_role_distribution.csv": role_report,
    "mendeley_year_distribution.csv": year_report,
    "mendeley_amount_quality.csv": amount_report,
    "mendeley_date_quality.csv": date_report,
    "mendeley_date_anomalies.csv": anomaly_report,
    "mendeley_payment_terms.csv": terms_report,
    "mendeley_entity_summary.csv": entity_report,
    "mendeley_weekly_coverage.csv": pd.DataFrame(
        coverage_records
    ),
    "mendeley_dual_role_coverage.csv": pd.DataFrame(
        dual_role_records
    )
}

print("\nGENERATED REPORTS")

for name, report in reports.items():

    report.to_csv(
        DOCS_DIR / name,
        index=False,
        encoding="utf-8-sig"
    )

    print("docs/" + name)

print("\n[PASS] Mendeley advanced analysis completed")
