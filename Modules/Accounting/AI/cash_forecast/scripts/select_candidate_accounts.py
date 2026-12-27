from pathlib import Path
from collections import Counter
import pandas as pd

ROOT = Path(__file__).resolve().parents[1]
RAW = ROOT / "data" / "raw" / "berka"
DOCS = ROOT / "docs"

MIN_CALENDAR_WEEKS = 104
MIN_OBSERVED_WEEKS = 104
MIN_COVERAGE = 80.0
TARGET_ACCOUNTS = 20

# Fixed provisional dates based on the documented
# historical dataset period, not entity performance.
#
# Last complete calendar week ends 1998-12-27.
# Reserve 48 weeks after the selection cutoff:
# 3 x 12-week validation windows + 12-week test.
#
# Official split design remains subject to G8.

PILOT_END = pd.Timestamp("1998-12-27")
SELECTION_CUTOFF = pd.Timestamp("1998-01-25")
RESERVED_WEEKS = 48

if (
    PILOT_END - SELECTION_CUTOFF
).days != RESERVED_WEEKS * 7:
    raise RuntimeError("Invalid provisional cutoff")

# ------------------------------------------
# 1. Robust CSV loader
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
            f"Cannot detect delimiter for {name}: {valid}"
        )

    df = pd.read_csv(
        path,
        sep=valid[0],
        dtype=str,
        encoding="utf-8-sig",
        on_bad_lines="error",
    )

    df.columns = df.columns.str.strip().str.lower()

    print(
        f"[LOADED] {name}: {len(df)} rows, "
        f"delimiter={valid[0]!r}"
    )

    return df


def normalize(series):
    return (
        series.astype("string")
        .str.strip()
        .replace("", pd.NA)
    )


def parse_dates(series):
    text = normalize(series)

    valid_format = text.str.fullmatch(
        r"\d{6}", na=False
    )

    result = pd.to_datetime(
        "19" + text.where(valid_format),
        format="%Y%m%d",
        errors="coerce",
    )

    if result.isna().any():
        raise RuntimeError("Invalid source date")

    return result


# ------------------------------------------
# 2. Load source tables
# ------------------------------------------

accounts = load_table(
    "account",
    4,
    {"account_id", "date"},
)

transactions = load_table(
    "trans",
    10,
    {"trans_id", "account_id", "date", "type", "amount"},
)

disp = load_table(
    "disp",
    4,
    {"disp_id", "account_id", "client_id", "type"},
)

if len(accounts) != 4500:
    raise RuntimeError("Unexpected account count")

if len(transactions) != 1056320:
    raise RuntimeError("Unexpected transaction count")

if len(disp) != 5369:
    raise RuntimeError("Unexpected disposition count")

for frame in [accounts, transactions, disp]:
    frame["account_id"] = normalize(
        frame["account_id"]
    )

    if frame["account_id"].isna().any():
        raise RuntimeError("Missing account identifier")

if accounts["account_id"].duplicated().any():
    raise RuntimeError("Duplicate account IDs")

transactions["trans_id"] = normalize(
    transactions["trans_id"]
)

if (
    transactions["trans_id"].isna().any()
    or transactions["trans_id"].duplicated().any()
):
    raise RuntimeError("Invalid transaction identifiers")

accounts["opening_date"] = parse_dates(
    accounts["date"]
)

transactions["posting_date"] = parse_dates(
    transactions["date"]
)

disp["client_id"] = normalize(
    disp["client_id"]
)

disp["role"] = (
    normalize(disp["type"]).str.upper()
)

if (
    disp["client_id"].isna().any()
    or disp["role"].isna().any()
):
    raise RuntimeError("Invalid client relationships")

if not set(disp["role"]).issubset(
    {"OWNER", "DISPONENT"}
):
    raise RuntimeError("Unknown disposition roles")

account_ids = set(accounts["account_id"])

if not set(transactions["account_id"]).issubset(
    account_ids
):
    raise RuntimeError("Orphan transaction accounts")

if not set(disp["account_id"]).issubset(
    account_ids
):
    raise RuntimeError("Orphan disposition accounts")

# ------------------------------------------
# 3. Restrict selection to pre-cutoff history
# ------------------------------------------

history = transactions.loc[
    transactions["posting_date"].le(
        SELECTION_CUTOFF
    ),
    ["account_id", "posting_date"],
].copy()

history = history.merge(
    accounts[["account_id", "opening_date"]],
    on="account_id",
    how="left",
    validate="many_to_one",
)

if history["opening_date"].isna().any():
    raise RuntimeError("Missing opening date")

if (
    history["posting_date"]
    < history["opening_date"]
).any():
    raise RuntimeError("Transaction before account opening")

if history.empty:
    raise RuntimeError("No pre-cutoff history")

history["week_start"] = (
    history["posting_date"]
    - pd.to_timedelta(
        history["posting_date"].dt.day_of_week,
        unit="D",
    )
)

history["week_end"] = (
    history["week_start"]
    + pd.Timedelta(days=6)
)

# Exclude weeks intersecting the opening date
# or the beginning of the documented source period.
#
# This excludes known partial calendar boundaries.
# It does not prove complete source observation.

SOURCE_START = pd.Timestamp("1993-01-01")

history = history.loc[
    history["week_start"].ge(
        history["opening_date"]
    )
    & history["week_start"].ge(SOURCE_START)
    & history["week_end"].le(SELECTION_CUTOFF)
].copy()

if history.empty:
    raise RuntimeError("No eligible pre-cutoff weeks")

if history["posting_date"].max() > SELECTION_CUTOFF:
    raise RuntimeError("Future data entered selection")

# ------------------------------------------
# 4. Calculate pre-cutoff coverage
# ------------------------------------------

coverage = (
    history.groupby("account_id")
    .agg(
        first_week=("week_start", "min"),
        last_observed_week=("week_start", "max"),
        observed_weeks=("week_start", "nunique"),
        transactions=("posting_date", "size"),
    )
    .reset_index()
)

cutoff_week = (
    SELECTION_CUTOFF - pd.Timedelta(days=6)
)

# Measure coverage through the fixed cutoff,
# including any unobserved trailing weeks.

coverage["last_calendar_week"] = cutoff_week

coverage["calendar_weeks"] = (
    (
        coverage["last_calendar_week"]
        - coverage["first_week"]
    ).dt.days // 7 + 1
)

coverage["unobserved_weeks"] = (
    coverage["calendar_weeks"]
    - coverage["observed_weeks"]
)

coverage["coverage_percent"] = (
    coverage["observed_weeks"]
    / coverage["calendar_weeks"]
    * 100
)

if (
    coverage["unobserved_weeks"].lt(0).any()
    or coverage["coverage_percent"].gt(100).any()
):
    raise RuntimeError("Invalid coverage calculation")

# ------------------------------------------
# 5. Build account-client relationship checks
# ------------------------------------------

owners = disp.loc[
    disp["role"].eq("OWNER")
]

owner_counts = owners.groupby(
    "account_id"
)["client_id"].nunique()

client_sets = (
    disp.groupby("account_id")["client_id"]
    .agg(lambda values: frozenset(values))
    .to_dict()
)

coverage["owner_count"] = (
    coverage["account_id"]
    .map(owner_counts)
    .fillna(0)
    .astype(int)
)

coverage["linked_client_count"] = (
    coverage["account_id"]
    .map(
        lambda account: len(
            client_sets.get(account, frozenset())
        )
    )
)

# disp.csv is a static relationship snapshot.
# Historical availability dates are not established.
# It is used only as a conservative pilot
# relationship-screening constraint.

coverage["history_eligible"] = (
    coverage["calendar_weeks"].ge(
        MIN_CALENDAR_WEEKS
    )
    & coverage["observed_weeks"].ge(
        MIN_OBSERVED_WEEKS
    )
)

coverage["coverage_eligible"] = (
    coverage["coverage_percent"].ge(
        MIN_COVERAGE
    )
)

coverage["relationship_eligible"] = (
    coverage["owner_count"].eq(1)
    & coverage["linked_client_count"].ge(1)
)

coverage["eligible_for_pilot"] = (
    coverage["history_eligible"]
    & coverage["coverage_eligible"]
    & coverage["relationship_eligible"]
)

coverage["selection_cutoff"] = (
    SELECTION_CUTOFF.date().isoformat()
)

# ------------------------------------------
# 6. Rank eligible accounts
# ------------------------------------------

eligible = coverage.loc[
    coverage["eligible_for_pilot"]
].copy()

eligible["account_sort_key"] = pd.to_numeric(
    eligible["account_id"],
    errors="raise",
)

eligible = eligible.sort_values(
    [
        "coverage_percent",
        "observed_weeks",
        "account_sort_key",
    ],
    ascending=[False, False, True],
    kind="stable",
)

# ------------------------------------------
# 7. Select 20 non-overlapping accounts
# ------------------------------------------

selected_ids = []
used_clients = set()
shared_client_skips = 0

for row in eligible.itertuples(index=False):

    linked = client_sets[row.account_id]

    if used_clients.intersection(linked):
        shared_client_skips += 1
        continue

    selected_ids.append(row.account_id)
    used_clients.update(linked)

    if len(selected_ids) == TARGET_ACCOUNTS:
        break

if len(selected_ids) != TARGET_ACCOUNTS:
    raise RuntimeError(
        "Insufficient eligible pilot accounts. "
        f"Selected={len(selected_ids)}. "
        "Do not relax criteria automatically."
    )

selected = (
    coverage.set_index("account_id")
    .loc[selected_ids]
    .reset_index()
)

selected.insert(
    0,
    "selection_rank",
    range(1, len(selected) + 1),
)

selected["selection_status"] = "PILOT_ONLY"

selected["shared_client_overlap"] = False

selected["independence_verified"] = False

selected["training_authorized"] = False

selected["currency_candidate"] = "CZK"

selected["currency_verified"] = False

selected["future_transaction_history_used"] = False

selected["relationship_as_of_verified"] = False

coverage["selected_for_pilot"] = (
    coverage["account_id"].isin(selected_ids)
)

# ------------------------------------------
# 8. Independently verify selected accounts
# ------------------------------------------

if selected["account_id"].nunique() != TARGET_ACCOUNTS:
    raise RuntimeError("Duplicate selected accounts")

if not selected["eligible_for_pilot"].all():
    raise RuntimeError("Ineligible selected account")

client_occurrences = Counter(
    client
    for account in selected_ids
    for client in client_sets[account]
)

shared_clients = sum(
    count > 1
    for count in client_occurrences.values()
)

if shared_clients != 0:
    raise RuntimeError("Selected accounts share clients")

if selected["last_observed_week"].max() > cutoff_week:
    raise RuntimeError("Selection contains future weeks")

# ------------------------------------------
# 9. Create selection summary
# ------------------------------------------

summary = pd.DataFrame([{
    "source_accounts": len(accounts),
    "source_transactions": len(transactions),
    "selection_cutoff": (
        SELECTION_CUTOFF.date().isoformat()
    ),
    "provisional_pilot_end": (
        PILOT_END.date().isoformat()
    ),
    "reserved_future_calendar_weeks": RESERVED_WEEKS,
    "pre_cutoff_accounts": len(coverage),
    "pre_cutoff_eligible_transactions": len(history),
    "minimum_calendar_weeks": MIN_CALENDAR_WEEKS,
    "minimum_observed_weeks": MIN_OBSERVED_WEEKS,
    "minimum_coverage_percent": MIN_COVERAGE,
    "history_eligible_accounts": int(
        coverage["history_eligible"].sum()
    ),
    "history_and_coverage_eligible_accounts": int(
        (
            coverage["history_eligible"]
            & coverage["coverage_eligible"]
        ).sum()
    ),
    "fully_screened_pilot_candidates": len(eligible),
    "target_accounts": TARGET_ACCOUNTS,
    "selected_accounts": len(selected),
    "selected_unique_clients": len(used_clients),
    "shared_client_skips": shared_client_skips,
    "selected_shared_clients": shared_clients,
    "selected_min_calendar_weeks": int(
        selected["calendar_weeks"].min()
    ),
    "selected_min_observed_weeks": int(
        selected["observed_weeks"].min()
    ),
    "selected_min_coverage_percent": round(
        float(selected["coverage_percent"].min()),
        6,
    ),
    "selected_max_coverage_percent": round(
        float(selected["coverage_percent"].max()),
        6,
    ),
    "future_transaction_history_used": False,
    "relationship_as_of_verified": False,
    "point_in_time_availability_verified": False,
    "independent_series_verified": False,
    "official_split_approved": False,
    "currency_verified": False,
    "raw_data_modified": False,
    "training_authorized": False,
    "selection_status": "PILOT_ONLY",
}])

# ------------------------------------------
# 10. Export reports
# ------------------------------------------

coverage = coverage.sort_values(
    "account_id"
)

coverage.to_csv(
    DOCS / "berka_pre_cutoff_coverage.csv",
    index=False,
    encoding="utf-8",
    date_format="%Y-%m-%d",
    float_format="%.8f",
)

selected.to_csv(
    DOCS / "candidate_accounts.csv",
    index=False,
    encoding="utf-8",
    date_format="%Y-%m-%d",
    float_format="%.8f",
)

summary.to_csv(
    DOCS / "candidate_selection_summary.csv",
    index=False,
    encoding="utf-8",
)

# ------------------------------------------
# 11. Print results
# ------------------------------------------

print("\n========== SELECTED PILOT ACCOUNTS ==========")

print(
    selected[
        [
            "selection_rank",
            "account_id",
            "calendar_weeks",
            "observed_weeks",
            "coverage_percent",
            "owner_count",
            "linked_client_count",
        ]
    ].to_string(index=False)
)

print("\n========== SELECTION SUMMARY ==========")
print(summary.T.to_string(header=False))

print("\n[PASS] Selected 20 unique pilot accounts")
print("[PASS] No shared clients among selected accounts")
print("[PASS] No post-cutoff transaction history used")
print("Economic independence: NOT VERIFIED")
print("Selection status: PILOT_ONLY")
print("Training authorization: FALSE")