from pathlib import Path
from datetime import date
import pandas as pd

ROOT = Path(__file__).resolve().parents[1]
RAW_DIR = ROOT / "data" / "raw" / "mendeley"
DOCS_DIR = ROOT / "docs"

files = sorted(RAW_DIR.rglob("*.csv"))

if len(files) != 1:
    raise ValueError(f"Expected one CSV, found {len(files)}")

df = pd.read_csv(files[0], low_memory=False)

print("=" * 70)
print("MENDELEY FINAL QUALITY AUDIT")
print("=" * 70)

# 1. Parse dates independently of pandas timestamp limits

def parse_date(value):
    try:
        return date.fromisoformat(str(value))
    except (ValueError, TypeError):
        return None

issue = df["issue_date"].map(parse_date)
due = df["due_date"].map(parse_date)

terms = pd.Series([
    (d - i).days
    if i is not None and d is not None
    else None
    for i, d in zip(issue, due)
], index=df.index)

issue_year = issue.map(
    lambda x: x.year if x is not None else None
)

due_year = due.map(
    lambda x: x.year if x is not None else None
)

cohort = pd.to_numeric(
    df["issue_cohort"],
    errors="coerce"
)

quality = {
    "total_rows": len(df),
    "invalid_issue_dates": int(issue.isna().sum()),
    "invalid_due_dates": int(due.isna().sum()),
    "negative_terms": int((terms < 0).sum()),
    "zero_day_terms": int((terms == 0).sum()),
    "terms_over_365_days": int((terms > 365).sum()),
    "terms_over_1825_days": int((terms > 1825).sum()),
    "due_year_over_2100": int((due_year > 2100).sum()),
    "due_year_over_2200": int((due_year > 2200).sum()),
    "cohort_year_mismatch": int(
        (cohort != issue_year).sum()
    ),
    "max_payment_term_days": terms.max()
}

print("\nDATE AND COHORT QUALITY")

for key, value in quality.items():
    print(f"{key}: {value}")

pd.DataFrame([quality]).to_csv(
    DOCS_DIR / "mendeley_final_quality.csv",
    index=False,
    encoding="utf-8-sig"
)

# 2. Report extreme due dates without entity identifiers

extreme = df.loc[
    due_year > 2200,
    ["issue_date", "due_date"]
].copy()

extreme["payment_term_days"] = terms.loc[extreme.index]

extreme.to_csv(
    DOCS_DIR / "mendeley_extreme_dates.csv",
    index=False,
    encoding="utf-8-sig"
)

print("\nEXTREME DUE DATES")
print(extreme.to_string(index=False))

# 3. Compare AP and AR observed weeks

main = df.loc[
    df["analysis_role"] == "issue_cohort"
].copy()

main["issue_parsed"] = pd.to_datetime(
    main["issue_date"],
    format="%Y-%m-%d",
    errors="coerce"
)

main = main.dropna(subset=["issue_parsed"])

main["week"] = (
    main["issue_parsed"]
    .dt.to_period("W-SUN")
    .astype("int64")
)

ap = main[
    ["debtor_code", "week"]
].rename(
    columns={"debtor_code": "entity_code"}
).drop_duplicates()

ar = main[
    ["creditor_code", "week"]
].rename(
    columns={"creditor_code": "entity_code"}
).drop_duplicates()

ap_counts = (
    ap.groupby("entity_code")["week"]
    .nunique()
    .rename("ap_weeks")
)

ar_counts = (
    ar.groupby("entity_code")["week"]
    .nunique()
    .rename("ar_weeks")
)

dual = pd.concat(
    [ap_counts, ar_counts],
    axis=1,
    join="inner"
)

common = ap.merge(
    ar,
    on=["entity_code", "week"],
    how="inner"
)

common_counts = (
    common.groupby("entity_code")["week"]
    .nunique()
    .rename("common_weeks")
)

dual = dual.join(common_counts)

dual["common_weeks"] = (
    dual["common_weeks"]
    .fillna(0)
    .astype(int)
)

eligible = dual[
    (dual["ap_weeks"] >= 104)
    & (dual["ar_weeks"] >= 104)
]

overlap_summary = {
    "main_records": len(main),
    "codes_in_both_roles": len(dual),
    "codes_104_weeks_in_each_role": len(eligible),
    "codes_104_common_weeks": int(
        (dual["common_weeks"] >= 104).sum()
    ),
    "max_common_weeks": int(
        dual["common_weeks"].max()
    )
}

print("\nAR/AP OVERLAP SUMMARY")

for key, value in overlap_summary.items():
    print(f"{key}: {value}")

pd.DataFrame([overlap_summary]).to_csv(
    DOCS_DIR / "mendeley_overlap_summary.csv",
    index=False,
    encoding="utf-8-sig"
)

print("\n[PASS] Mendeley final quality audit completed")
