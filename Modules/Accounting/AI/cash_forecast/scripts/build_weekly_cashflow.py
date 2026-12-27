from pathlib import Path
from decimal import Decimal, InvalidOperation, localcontext
import pandas as pd

ROOT = Path(__file__).resolve().parents[1]
RAW = ROOT / "data" / "raw" / "berka"
DOCS = ROOT / "docs"
PROCESSED = ROOT / "data" / "processed"

ZERO = Decimal("0")

SOURCE_START = pd.Timestamp("1993-01-01")
SOURCE_END = pd.Timestamp("1998-12-31")

DIRECTION_MAP = {
    "PRIJEM": "INFLOW",
    "VYDAJ": "OUTFLOW",
    "VYBER": "OUTFLOW",
}

# ------------------------------------------
# 1. CSV loader
# ------------------------------------------

def load_table(name, expected_columns, required):

    matches = list(RAW.rglob(f"{name}.csv"))

    if len(matches) != 1:
        raise RuntimeError(
            f"Expected exactly one {name}.csv"
        )

    path = matches[0]
    valid = []

    for sep in [",", ";", "\t", "|"]:
        try:
            header = pd.read_csv(
                path,
                sep=sep,
                nrows=0,
                encoding="utf-8-sig",
            )

            columns = [
                str(c).strip().lower()
                for c in header.columns
            ]

            if (
                len(columns) == expected_columns
                and len(set(columns)) == expected_columns
                and set(required).issubset(columns)
            ):
                valid.append(sep)

        except (
            ValueError,
            UnicodeError,
            pd.errors.ParserError,
        ):
            continue

    if len(valid) != 1:
        raise RuntimeError(
            f"Cannot detect delimiter for {name}"
        )

    frame = pd.read_csv(
        path,
        sep=valid[0],
        dtype=str,
        encoding="utf-8-sig",
        on_bad_lines="error",
    )

    frame.columns = (
        frame.columns.str.strip().str.lower()
    )

    print(
        f"[LOADED] {name}: {len(frame)} rows, "
        f"delimiter={valid[0]!r}"
    )

    return frame


def normalize(series):

    return (
        series.astype("string")
        .str.strip()
        .replace("", pd.NA)
    )


def parse_dates(series):

    text = normalize(series)

    valid_format = text.str.fullmatch(
        r"\d{6}",
        na=False,
    )

    parsed = pd.to_datetime(
        "19" + text.where(valid_format),
        format="%Y%m%d",
        errors="coerce",
    )

    if parsed.isna().any():
        raise RuntimeError("Invalid source date")

    return parsed


def parse_money(value):

    if pd.isna(value):
        raise RuntimeError("Missing monetary value")

    try:
        amount = Decimal(str(value).strip())
    except InvalidOperation as exc:
        raise RuntimeError(
            f"Invalid monetary value: {value}"
        ) from exc

    if not amount.is_finite():
        raise RuntimeError("Nonfinite monetary value")

    if amount < ZERO:
        raise RuntimeError("Negative transaction amount")

    return amount


def exact_sum(values):

    with localcontext() as context:
        context.prec = 50
        return sum(values, ZERO)


def money_text(value):

    if pd.isna(value):
        return ""

    return format(value, "f")


def monday(date):

    return date - pd.Timedelta(
        days=date.day_of_week
    )


# ------------------------------------------
# 2. Load selected accounts
# ------------------------------------------

candidates = pd.read_csv(
    DOCS / "candidate_accounts.csv",
    dtype={"account_id": str},
)

selection = pd.read_csv(
    DOCS / "candidate_selection_summary.csv",
    dtype=str,
)

if len(selection) != 1:
    raise RuntimeError("Invalid selection summary")

meta = selection.iloc[0]

cutoff = pd.Timestamp(
    meta["selection_cutoff"]
)

pilot_end = pd.Timestamp(
    meta["provisional_pilot_end"]
)

if cutoff.day_of_week != 6:
    raise RuntimeError("Cutoff must be Sunday")

if pilot_end.day_of_week != 6:
    raise RuntimeError("Pilot end must be Sunday")

if (pilot_end - cutoff).days != 48 * 7:
    raise RuntimeError("Invalid reserved period")

if pilot_end > SOURCE_END:
    raise RuntimeError("Pilot exceeds source end")

candidates["account_id"] = normalize(
    candidates["account_id"]
)

if (
    len(candidates) != 20
    or candidates["account_id"].isna().any()
    or candidates["account_id"].nunique() != 20
):
    raise RuntimeError("Invalid candidate inventory")

if not candidates["selection_status"].eq(
    "PILOT_ONLY"
).all():
    raise RuntimeError("Invalid candidate status")

selected_ids = set(
    candidates["account_id"]
)

# ------------------------------------------
# 3. Load source tables
# ------------------------------------------

accounts = load_table(
    "account",
    4,
    {"account_id", "date"},
)

transactions = load_table(
    "trans",
    10,
    {
        "trans_id",
        "account_id",
        "date",
        "type",
        "amount",
    },
)

if len(accounts) != 4500:
    raise RuntimeError("Unexpected source account count")

if len(transactions) != 1056320:
    raise RuntimeError("Unexpected transaction count")

accounts["account_id"] = normalize(
    accounts["account_id"]
)

transactions["account_id"] = normalize(
    transactions["account_id"]
)

transactions["trans_id"] = normalize(
    transactions["trans_id"]
)

if (
    accounts["account_id"].isna().any()
    or accounts["account_id"].duplicated().any()
):
    raise RuntimeError("Invalid account keys")

if (
    transactions["account_id"].isna().any()
    or transactions["trans_id"].isna().any()
    or transactions["trans_id"].duplicated().any()
):
    raise RuntimeError("Invalid transaction keys")

accounts["opening_date"] = parse_dates(
    accounts["date"]
)

transactions["posting_date"] = parse_dates(
    transactions["date"]
)

if not selected_ids.issubset(
    set(accounts["account_id"])
):
    raise RuntimeError("Selected account missing")

# ------------------------------------------
# 4. Filter fixed pilot accounts
# ------------------------------------------

selected = transactions.loc[
    transactions["account_id"].isin(
        selected_ids
    ),
    [
        "trans_id",
        "account_id",
        "posting_date",
        "type",
        "amount",
    ],
].copy()

if selected["account_id"].nunique() != 20:
    raise RuntimeError("Missing pilot transactions")

selected = selected.merge(
    accounts[
        ["account_id", "opening_date"]
    ],
    on="account_id",
    how="left",
    validate="many_to_one",
)

if selected["opening_date"].isna().any():
    raise RuntimeError("Missing account opening date")

if (
    selected["posting_date"]
    < selected["opening_date"]
).any():
    raise RuntimeError("Transaction before opening")

if (
    selected["posting_date"].lt(SOURCE_START).any()
    or selected["posting_date"].gt(SOURCE_END).any()
):
    raise RuntimeError("Transaction outside source period")

selected["type_normalized"] = (
    normalize(selected["type"]).str.upper()
)

selected["direction"] = (
    selected["type_normalized"]
    .map(DIRECTION_MAP)
)

if selected["direction"].isna().any():
    raise RuntimeError("Unmapped transaction direction")

selected["amount_decimal"] = (
    selected["amount"].map(parse_money)
)

selected["week_start"] = (
    selected["posting_date"]
    - pd.to_timedelta(
        selected["posting_date"].dt.day_of_week,
        unit="D",
    )
)

selected["week_end"] = (
    selected["week_start"]
    + pd.Timedelta(days=6)
)

# ------------------------------------------
# 5. Define pilot scope
# ------------------------------------------

# Retain complete calendar weeks only.
# Excluded source boundary transactions are
# counted separately, not silently discarded.

eligible = (
    selected["week_start"].ge(
        selected["opening_date"]
    )
    & selected["week_start"].ge(SOURCE_START)
    & selected["week_end"].le(pilot_end)
)

scoped = selected.loc[eligible].copy()

excluded = selected.loc[~eligible].copy()

if len(scoped) + len(excluded) != len(selected):
    raise RuntimeError("Scope counts do not reconcile")

if scoped["account_id"].nunique() != 20:
    raise RuntimeError("Account lost after scope filtering")

if scoped["posting_date"].max() > pilot_end:
    raise RuntimeError("Pilot end exceeded")

# ------------------------------------------
# 6. Aggregate observed weeks
# ------------------------------------------

scoped["inflow_amount"] = [
    amount if direction == "INFLOW" else ZERO
    for amount, direction in zip(
        scoped["amount_decimal"],
        scoped["direction"],
    )
]

scoped["outflow_amount"] = [
    amount if direction == "OUTFLOW" else ZERO
    for amount, direction in zip(
        scoped["amount_decimal"],
        scoped["direction"],
    )
]

scoped["is_inflow"] = (
    scoped["direction"].eq("INFLOW").astype(int)
)

scoped["is_outflow"] = (
    scoped["direction"].eq("OUTFLOW").astype(int)
)

observed = (
    scoped.groupby(
        ["account_id", "week_start"],
        sort=True,
    )
    .agg(
        inflow_actual=(
            "inflow_amount",
            exact_sum,
        ),
        outflow_actual=(
            "outflow_amount",
            exact_sum,
        ),
        transaction_count=(
            "trans_id",
            "size",
        ),
        inflow_count=(
            "is_inflow",
            "sum",
        ),
        outflow_count=(
            "is_outflow",
            "sum",
        ),
    )
    .reset_index()
)

observed["net_cashflow"] = [
    inflow - outflow
    for inflow, outflow in zip(
        observed["inflow_actual"],
        observed["outflow_actual"],
    )
]

if observed.duplicated(
    ["account_id", "week_start"]
).any():
    raise RuntimeError("Duplicate observed weekly keys")

# ------------------------------------------
# G4.6 - Build continuous weekly calendars
# ------------------------------------------

print("\n========== G4.6 OBSERVATION HANDLING ==========")

weekly_frames = []
coverage_rows = []

for candidate in candidates.itertuples(index=False):

    account_id = candidate.account_id

    account_observed = observed.loc[
        observed["account_id"].eq(account_id)
    ].copy()

    account_source = scoped.loc[
        scoped["account_id"].eq(account_id)
    ]

    account_excluded = excluded.loc[
        excluded["account_id"].eq(account_id)
    ]

    if account_observed.empty:
        raise RuntimeError(
            f"No observations: {account_id}"
        )

    first_week = pd.Timestamp(
        candidate.first_week
    )

    last_week = monday(pilot_end)

    if first_week.day_of_week != 0:
        raise RuntimeError("Invalid first week")

    if (
        account_observed["week_start"].min()
        != first_week
    ):
        raise RuntimeError(
            f"Selection first week mismatch: {account_id}"
        )

    calendar = pd.DataFrame({
        "week_start": pd.date_range(
            first_week,
            last_week,
            freq="W-MON",
        )
    })

    calendar.insert(
        0,
        "account_id",
        account_id,
    )

    frame = calendar.merge(
        account_observed,
        on=["account_id", "week_start"],
        how="left",
        validate="one_to_one",
        indicator=True,
    )

    frame["week_end"] = (
        frame["week_start"]
        + pd.Timedelta(days=6)
    )

    frame["has_transaction"] = (
        frame["_merge"].eq("both")
    )

    frame["observation_status"] = (
        frame["has_transaction"].map({
            True: "OBSERVED",
            False: "UNOBSERVED",
        })
    )

    frame = frame.drop(columns="_merge")

    # Fill observed record counts only.
    # Monetary values remain missing for
    # unobserved weeks.

    for column in [
        "transaction_count",
        "inflow_count",
        "outflow_count",
    ]:
        frame[column] = (
            frame[column]
            .fillna(0)
            .astype(int)
        )

    first_observed = (
        account_observed["week_start"].min()
    )

    last_observed = (
        account_observed["week_start"].max()
    )

    frame["is_boundary_week"] = (
        frame["week_start"].eq(first_observed)
        | frame["week_start"].eq(last_observed)
        | frame["week_start"].eq(last_week)
    )

    frame["is_post_selection_cutoff"] = (
        frame["week_end"].gt(cutoff)
    )

    frame["currency_candidate"] = "CZK"
    frame["currency_verified"] = False

    pre = frame.loc[
        ~frame["is_post_selection_cutoff"]
    ]

    post = frame.loc[
        frame["is_post_selection_cutoff"]
    ]

    pre_observed = int(
        pre["has_transaction"].sum()
    )

    if len(pre) != int(candidate.calendar_weeks):
        raise RuntimeError(
            f"Pre-cutoff calendar mismatch: {account_id}"
        )

    if pre_observed != int(candidate.observed_weeks):
        raise RuntimeError(
            f"Pre-cutoff observation mismatch: {account_id}"
        )

    if len(post) != 48:
        raise RuntimeError(
            f"Reserved calendar mismatch: {account_id}"
        )

    observed_count = int(
        frame["has_transaction"].sum()
    )

    missing_count = (
        len(frame) - observed_count
    )

    coverage_rows.append({
        "account_id": account_id,
        "first_week": first_week,
        "last_calendar_week": last_week,
        "last_observed_week": last_observed,
        "calendar_weeks": len(frame),
        "observed_weeks": observed_count,
        "unobserved_weeks": missing_count,
        "coverage_percent": round(
            observed_count / len(frame) * 100,
            6,
        ),
        "pre_cutoff_calendar_weeks": len(pre),
        "pre_cutoff_observed_weeks": pre_observed,
        "post_cutoff_calendar_weeks": len(post),
        "post_cutoff_observed_weeks": int(
            post["has_transaction"].sum()
        ),
        "source_transactions_in_scope": len(
            account_source
        ),
        "excluded_boundary_transactions": len(
            account_excluded
        ),
        "boundary_weeks_flagged": int(
            frame["is_boundary_week"].sum()
        ),
        "training_authorized": False,
    })

    weekly_frames.append(frame)

weekly = pd.concat(
    weekly_frames,
    ignore_index=True,
)

coverage = pd.DataFrame(coverage_rows)

weekly = weekly.sort_values(
    ["account_id", "week_start"],
    kind="stable",
).reset_index(drop=True)

# ------------------------------------------
# 7. Validate weekly keys and observations
# ------------------------------------------

money_columns = [
    "inflow_actual",
    "outflow_actual",
    "net_cashflow",
]

if weekly.duplicated(
    ["account_id", "week_start"]
).any():
    raise RuntimeError("Duplicate weekly keys")

if weekly["account_id"].nunique() != 20:
    raise RuntimeError("Unexpected weekly account count")

if not weekly["week_start"].dt.day_of_week.eq(0).all():
    raise RuntimeError("Non-Monday week start")

if not weekly["week_end"].dt.day_of_week.eq(6).all():
    raise RuntimeError("Non-Sunday week end")

obs = weekly.loc[
    weekly["has_transaction"]
].copy()

missing = weekly.loc[
    ~weekly["has_transaction"]
].copy()

if obs[money_columns].isna().any().any():
    raise RuntimeError("Missing observed monetary value")

if not missing[money_columns].isna().all().all():
    raise RuntimeError(
        "Unobserved week contains monetary values"
    )

if not missing["transaction_count"].eq(0).all():
    raise RuntimeError("Invalid unobserved record count")

if not obs["transaction_count"].gt(0).all():
    raise RuntimeError("Observed week without transactions")

if not (
    weekly["inflow_count"]
    + weekly["outflow_count"]
).eq(
    weekly["transaction_count"]
).all():
    raise RuntimeError("Direction count mismatch")

if not (
    obs["inflow_actual"]
    - obs["outflow_actual"]
).eq(
    obs["net_cashflow"]
).all():
    raise RuntimeError("Net cash flow mismatch")

if (
    obs["inflow_actual"].lt(ZERO).any()
    or obs["outflow_actual"].lt(ZERO).any()
):
    raise RuntimeError("Negative flow magnitude")

if len(obs) + len(missing) != len(weekly):
    raise RuntimeError("Observation counts mismatch")

# ------------------------------------------
# 8. Preliminary reconciliation
# ------------------------------------------

source_inflow = exact_sum(
    scoped["inflow_amount"]
)

source_outflow = exact_sum(
    scoped["outflow_amount"]
)

weekly_inflow = exact_sum(
    obs["inflow_actual"]
)

weekly_outflow = exact_sum(
    obs["outflow_actual"]
)

weekly_net = exact_sum(
    obs["net_cashflow"]
)

if source_inflow != weekly_inflow:
    raise RuntimeError("Inflow total mismatch")

if source_outflow != weekly_outflow:
    raise RuntimeError("Outflow total mismatch")

if source_inflow - source_outflow != weekly_net:
    raise RuntimeError("Net total mismatch")

if int(weekly["transaction_count"].sum()) != len(scoped):
    raise RuntimeError("Transaction total mismatch")

# ------------------------------------------
# 9. Observation classifications
# ------------------------------------------

zero_inflow = obs["inflow_actual"].eq(ZERO)

zero_outflow = obs["outflow_actual"].eq(ZERO)

both_zero = zero_inflow & zero_outflow

inflow_only = ~zero_inflow & zero_outflow

outflow_only = zero_inflow & ~zero_outflow

both_positive = ~zero_inflow & ~zero_outflow

observation_summary = pd.DataFrame([
    {
        "classification": "OBSERVED_BOTH_POSITIVE",
        "weekly_rows": int(both_positive.sum()),
        "monetary_values_missing": False,
    },
    {
        "classification": "OBSERVED_INFLOW_ONLY",
        "weekly_rows": int(inflow_only.sum()),
        "monetary_values_missing": False,
    },
    {
        "classification": "OBSERVED_OUTFLOW_ONLY",
        "weekly_rows": int(outflow_only.sum()),
        "monetary_values_missing": False,
    },
    {
        "classification": "OBSERVED_BOTH_ZERO",
        "weekly_rows": int(both_zero.sum()),
        "monetary_values_missing": False,
    },
    {
        "classification": "UNOBSERVED",
        "weekly_rows": len(missing),
        "monetary_values_missing": True,
    },
])

if int(
    observation_summary["weekly_rows"].sum()
) != len(weekly):
    raise RuntimeError("Classification totals mismatch")

# ------------------------------------------
# 10. Build summary
# ------------------------------------------

summary = pd.DataFrame([{
    "source_accounts": len(accounts),
    "source_transactions": len(transactions),
    "selected_accounts": 20,
    "selected_source_transactions": len(selected),
    "transactions_in_pilot_scope": len(scoped),
    "excluded_boundary_transactions": len(excluded),
    "excluded_boundary_amount": money_text(
        exact_sum(excluded["amount_decimal"])
    ),
    "selection_cutoff": cutoff.date().isoformat(),
    "pilot_end": pilot_end.date().isoformat(),
    "weekly_rows": len(weekly),
    "observed_weeks": len(obs),
    "unobserved_weeks": len(missing),
    "observed_both_zero_weeks": int(both_zero.sum()),
    "observed_zero_net_weeks": int(
        obs["net_cashflow"].eq(ZERO).sum()
    ),
    "unobserved_weeks_with_money": 0,
    "duplicate_weekly_keys": 0,
    "minimum_calendar_weeks": int(
        coverage["calendar_weeks"].min()
    ),
    "maximum_calendar_weeks": int(
        coverage["calendar_weeks"].max()
    ),
    "minimum_observed_weeks": int(
        coverage["observed_weeks"].min()
    ),
    "maximum_observed_weeks": int(
        coverage["observed_weeks"].max()
    ),
    "post_cutoff_calendar_rows": int(
        weekly["is_post_selection_cutoff"].sum()
    ),
    "post_cutoff_observed_rows": int(
        (
            weekly["is_post_selection_cutoff"]
            & weekly["has_transaction"]
        ).sum()
    ),
    "source_inflow_total": money_text(source_inflow),
    "source_outflow_total": money_text(source_outflow),
    "weekly_inflow_total": money_text(weekly_inflow),
    "weekly_outflow_total": money_text(weekly_outflow),
    "weekly_net_total": money_text(weekly_net),
    "preliminary_reconciliation_passed": True,
    "independent_reconciliation_completed": False,
    "missing_money_imputed": False,
    "candidate_reselection_performed": False,
    "balance_reconciliation_completed": False,
    "currency_verified": False,
    "independent_series_verified": False,
    "source_license_cleared": False,
    "raw_data_modified": False,
    "training_authorized": False,
    "dataset_status": "PILOT_ONLY",
}])

# ------------------------------------------
# 11. Export output files
# ------------------------------------------

columns = [
    "account_id",
    "week_start",
    "week_end",
    "inflow_actual",
    "outflow_actual",
    "net_cashflow",
    "transaction_count",
    "inflow_count",
    "outflow_count",
    "has_transaction",
    "observation_status",
    "is_boundary_week",
    "is_post_selection_cutoff",
    "currency_candidate",
    "currency_verified",
]

output = weekly[columns].copy()

for column in money_columns:
    output[column] = output[column].map(money_text)

output_path = (
    PROCESSED / "weekly_cashflow_candidates.csv"
)

output.to_csv(
    output_path,
    index=False,
    encoding="utf-8",
    date_format="%Y-%m-%d",
)

coverage.to_csv(
    DOCS / "weekly_cashflow_coverage.csv",
    index=False,
    encoding="utf-8",
    date_format="%Y-%m-%d",
)

observation_summary.to_csv(
    DOCS / "weekly_cashflow_observation_summary.csv",
    index=False,
    encoding="utf-8",
)

summary.to_csv(
    DOCS / "weekly_cashflow_build_summary.csv",
    index=False,
    encoding="utf-8",
)

# ------------------------------------------
# 12. Verify saved CSV
# ------------------------------------------

saved = pd.read_csv(
    output_path,
    dtype=str,
    keep_default_na=False,
)

if len(saved) != len(weekly):
    raise RuntimeError("Saved row count mismatch")

if list(saved.columns) != columns:
    raise RuntimeError("Saved schema mismatch")

if saved.duplicated(
    ["account_id", "week_start"]
).any():
    raise RuntimeError("Duplicate saved weekly keys")

saved_missing = saved.loc[
    saved["observation_status"].eq("UNOBSERVED")
]

saved_observed = saved.loc[
    saved["observation_status"].eq("OBSERVED")
]

if len(saved_missing) != len(missing):
    raise RuntimeError("Saved missing count mismatch")

if len(saved_observed) != len(obs):
    raise RuntimeError("Saved observed count mismatch")

if not saved_missing[money_columns].eq("").all().all():
    raise RuntimeError("Missing values were not preserved")

if saved_observed[money_columns].eq("").any().any():
    raise RuntimeError("Observed monetary value lost")

for column in money_columns:

    original_total = exact_sum(obs[column])

    saved_total = exact_sum(
        Decimal(value)
        for value in saved_observed[column]
    )

    if original_total != saved_total:
        raise RuntimeError(
            f"Saved monetary total mismatch: {column}"
        )

# ------------------------------------------
# 13. Display results
# ------------------------------------------

print("\n========== WEEKLY COVERAGE ==========")

print(
    coverage[
        [
            "account_id",
            "calendar_weeks",
            "observed_weeks",
            "unobserved_weeks",
            "coverage_percent",
        ]
    ].to_string(index=False)
)

print("\n========== OBSERVATION SUMMARY ==========")

print(
    observation_summary.to_string(
        index=False
    )
)

print("\n========== BUILD SUMMARY ==========")

print(
    summary.T.to_string(
        header=False
    )
)

print("\n[PASS] Weekly aggregation completed")
print("[PASS] Unique account-week keys")
print("[PASS] Preliminary exact monetary reconciliation")
print("[PASS] Missing monetary values preserved")
print("[PASS] Saved CSV verification")

print("Dataset status: PILOT_ONLY")
print("Training authorization: FALSE")