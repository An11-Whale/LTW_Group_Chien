from pathlib import Path
from datetime import date, timedelta
from decimal import Decimal, getcontext
from collections import defaultdict, Counter
import csv
import hashlib

getcontext().prec = 50

ROOT = Path(__file__).resolve().parents[1]
RAW = ROOT / "data" / "raw" / "berka"
DOCS = ROOT / "docs"
PROCESSED = ROOT / "data" / "processed"

ZERO = Decimal("0")
DAY = timedelta(days=1)
WEEK = timedelta(days=7)

SOURCE_START = date(1993, 1, 1)
SOURCE_END = date(1998, 12, 31)

# ==========================================
# 1. GENERAL UTILITIES
# ==========================================

def require(condition, message):

    if not condition:
        raise RuntimeError(message)


def sha256(path):

    digest = hashlib.sha256()

    with path.open("rb") as stream:

        for block in iter(
            lambda: stream.read(1024 * 1024),
            b"",
        ):
            digest.update(block)

    return digest.hexdigest()


def read_csv(path):

    with path.open(
        "r",
        encoding="utf-8-sig",
        newline="",
    ) as stream:

        return list(csv.DictReader(stream))


def write_csv(path, rows):

    require(
        bool(rows),
        f"No output rows: {path.name}",
    )

    with path.open(
        "x",
        encoding="utf-8",
        newline="",
    ) as stream:

        writer = csv.DictWriter(
            stream,
            fieldnames=list(rows[0]),
        )

        writer.writeheader()
        writer.writerows(rows)


def source_path(name):

    paths = list(RAW.rglob(f"{name}.csv"))

    require(
        len(paths) == 1,
        f"Expected one source file: {name}",
    )

    return paths[0]


def source_rows(name, expected_columns, required):

    path = source_path(name)

    with path.open(
        "r",
        encoding="utf-8-sig",
        newline="",
    ) as stream:

        header = stream.readline()

        valid = []

        for sep in [",", ";", "\t", "|"]:

            fields = next(
                csv.reader(
                    [header],
                    delimiter=sep,
                )
            )

            fields = [
                field.strip().lower()
                for field in fields
            ]

            if (
                len(fields) == expected_columns
                and len(set(fields)) == expected_columns
                and set(required).issubset(fields)
            ):
                valid.append((sep, fields))

        require(
            len(valid) == 1,
            f"Cannot detect source schema: {name}",
        )

        sep, fields = valid[0]

        reader = csv.DictReader(
            stream,
            fieldnames=fields,
            delimiter=sep,
        )

        for row in reader:

            require(
                None not in row
                and all(
                    value is not None
                    for value in row.values()
                ),
                f"Malformed source row: {name}",
            )

            yield row


def source_date(value):

    value = value.strip()

    require(
        len(value) == 6 and value.isdigit(),
        f"Invalid source date: {value}",
    )

    return date(
        1900 + int(value[:2]),
        int(value[2:4]),
        int(value[4:6]),
    )


def money(value):

    result = Decimal(str(value).strip())

    require(
        result.is_finite(),
        "Nonfinite monetary value",
    )

    return result


def monday(day):

    return day - timedelta(
        days=day.weekday()
    )


def blank_totals():

    return [ZERO, ZERO, 0, 0, 0]


def pct(part, total):

    return round(
        part / total * 100,
        6,
    ) if total else 0


def money_text(value):

    return format(value, "f")


# ==========================================
# 2. RECORD PROTECTED FILE HASHES
# ==========================================

protected = sorted(
    RAW.rglob("*.csv")
)

require(
    len(protected) == 8,
    "Expected eight raw CSV files",
)

protected += [
    PROCESSED / "weekly_cashflow_candidates.csv",
    DOCS / "candidate_accounts.csv",
]

before_hashes = {
    path: sha256(path)
    for path in protected
}

# ==========================================
# 3. LOAD FIXED PILOT SELECTION
# ==========================================

candidates = read_csv(
    DOCS / "candidate_accounts.csv"
)

selection_rows = read_csv(
    DOCS / "candidate_selection_summary.csv"
)

build_rows = read_csv(
    DOCS / "weekly_cashflow_build_summary.csv"
)

require(
    len(selection_rows) == 1
    and len(build_rows) == 1,
    "Invalid summary structure",
)

selection = selection_rows[0]
build = build_rows[0]

candidate_map = {
    row["account_id"]: row
    for row in candidates
}

ids = set(candidate_map)

require(
    len(candidates) == 20
    and len(ids) == 20,
    "Invalid pilot selection",
)

require(
    selection["selection_status"] == "PILOT_ONLY"
    and selection["training_authorized"] == "False"
    and selection["future_transaction_history_used"] == "False",
    "Invalid selection authorization",
)

require(
    all(
        row["selection_status"] == "PILOT_ONLY"
        for row in candidates
    ),
    "Invalid candidate status",
)

cutoff = date.fromisoformat(
    selection["selection_cutoff"]
)

pilot_end = date.fromisoformat(
    selection["provisional_pilot_end"]
)

require(
    cutoff == date(1998, 1, 25)
    and pilot_end == date(1998, 12, 27)
    and (pilot_end - cutoff).days == 48 * 7,
    "Unexpected pilot dates",
)

print("[PASS] Fixed pilot selection: 20 accounts")

# ==========================================
# G4.7 - INDEPENDENT RECONCILIATION
# ==========================================

print("\n========== G4.7 INDEPENDENT RECONCILIATION ==========")

# ------------------------------------------
# 4. Load account opening dates
# ------------------------------------------

opening = {}

for row in source_rows(
    "account",
    4,
    {"account_id", "date"},
):

    account = row["account_id"].strip()

    require(
        bool(account) and account not in opening,
        "Invalid account key",
    )

    opening[account] = source_date(
        row["date"]
    )

require(
    len(opening) == 4500,
    "Unexpected source account count",
)

require(
    ids.issubset(opening),
    "Selected account missing",
)

print("[PASS] Source accounts: 4500")

# ------------------------------------------
# 5. Independent raw aggregation
# ------------------------------------------

expected = defaultdict(blank_totals)
source_totals = defaultdict(blank_totals)

excluded_counts = Counter()
excluded_amounts = defaultdict(lambda: ZERO)

selected_transaction_ids = set()

source_count = 0
selected_count = 0
scoped_count = 0
excluded_count = 0

for row in source_rows(
    "trans",
    10,
    {
        "trans_id",
        "account_id",
        "date",
        "type",
        "amount",
    },
):

    source_count += 1

    account = row["account_id"].strip()

    if account not in ids:
        continue

    selected_count += 1

    trans_id = row["trans_id"].strip()

    require(
        bool(trans_id)
        and trans_id not in selected_transaction_ids,
        "Invalid selected transaction ID",
    )

    selected_transaction_ids.add(trans_id)

    day = source_date(row["date"])

    require(
        opening[account] <= day
        and SOURCE_START <= day <= SOURCE_END,
        "Invalid selected transaction date",
    )

    amount = money(row["amount"])

    require(
        amount >= ZERO,
        "Negative source amount",
    )

    direction = row["type"].strip().upper()

    require(
        direction in {
            "PRIJEM",
            "VYDAJ",
            "VYBER",
        },
        "Unknown transaction type",
    )

    start = monday(day)
    end = start + 6 * DAY

    if (
        start < opening[account]
        or start < SOURCE_START
        or end > pilot_end
    ):

        excluded_count += 1
        excluded_counts[account] += 1
        excluded_amounts[account] += amount

        continue

    scoped_count += 1

    # Vector:
    # inflow, outflow, transaction count,
    # inflow count, outflow count.

    for totals in (
        expected[(account, start)],
        source_totals[account],
    ):

        totals[2] += 1

        if direction == "PRIJEM":

            totals[0] += amount
            totals[3] += 1

        else:

            totals[1] += amount
            totals[4] += 1

require(
    source_count == 1056320,
    "Unexpected source transaction count",
)

require(
    selected_count == scoped_count + excluded_count,
    "Source scope mismatch",
)

require(
    selected_count == 8835
    and scoped_count == 8793
    and excluded_count == 42,
    "Source counts differ from previous build",
)

print(f"[PASS] Source transactions: {source_count}")
print(f"[PASS] Selected transactions: {selected_count}")
print(f"[PASS] Scoped transactions: {scoped_count}")
print(f"[PASS] Excluded boundary transactions: {excluded_count}")

# ------------------------------------------
# 6. Read and verify saved weekly dataset
# ------------------------------------------

weekly = read_csv(
    PROCESSED / "weekly_cashflow_candidates.csv"
)

required_columns = {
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
}

require(
    bool(weekly)
    and set(weekly[0]) == required_columns,
    "Invalid weekly dataset schema",
)

saved_keys = set()
saved_observed_keys = set()

saved_totals = defaultdict(blank_totals)
saved_by_account = defaultdict(list)

mismatches = Counter()

money_fields = [
    "inflow_actual",
    "outflow_actual",
    "net_cashflow",
]

for row in weekly:

    account = row["account_id"]

    require(
        account in ids,
        "Unexpected weekly account",
    )

    start = date.fromisoformat(
        row["week_start"]
    )

    end = date.fromisoformat(
        row["week_end"]
    )

    key = (account, start)

    require(
        key not in saved_keys,
        "Duplicate weekly key",
    )

    saved_keys.add(key)

    require(
        start.weekday() == 0
        and end == start + 6 * DAY
        and end <= pilot_end,
        "Invalid weekly calendar",
    )

    if (
        row["is_post_selection_cutoff"]
        != str(end > cutoff)
    ):
        mismatches["cutoff_flag"] += 1

    if (
        row["currency_candidate"] != "CZK"
        or row["currency_verified"] != "False"
    ):
        mismatches["currency_flag"] += 1

    require(
        row["is_boundary_week"] in {
            "True",
            "False",
        },
        "Invalid boundary flag",
    )

    counts = [
        int(row["transaction_count"]),
        int(row["inflow_count"]),
        int(row["outflow_count"]),
    ]

    require(
        all(count >= 0 for count in counts),
        "Negative transaction count",
    )

    if key in expected:

        saved_observed_keys.add(key)

        if (
            row["observation_status"] != "OBSERVED"
            or row["has_transaction"] != "True"
        ):
            mismatches["observed_status"] += 1

        require(
            all(
                row[field] != ""
                for field in money_fields
            ),
            "Observed money missing",
        )

        inflow = money(row["inflow_actual"])
        outflow = money(row["outflow_actual"])
        net = money(row["net_cashflow"])

        actual = [
            inflow,
            outflow,
            *counts,
        ]

        if actual != expected[key]:
            mismatches["weekly_values"] += 1

        if net != inflow - outflow:
            mismatches["net_cashflow"] += 1

        if inflow < ZERO or outflow < ZERO:
            mismatches["negative_flow"] += 1

        totals = saved_totals[account]

        for index, value in enumerate(actual):
            totals[index] += value

    else:

        if (
            row["observation_status"] != "UNOBSERVED"
            or row["has_transaction"] != "False"
            or counts != [0, 0, 0]
            or any(
                row[field] != ""
                for field in money_fields
            )
        ):
            mismatches["unobserved_values"] += 1

    saved_by_account[account].append(row)

require(
    saved_observed_keys == set(expected),
    "Source and saved observed keys differ",
)

require(
    set(saved_by_account) == ids,
    "Missing selected accounts",
)

require(
    not mismatches,
    f"Weekly reconciliation failed: {dict(mismatches)}",
)

print(f"[PASS] Weekly keys verified: {len(saved_keys)}")
print("[PASS] Weekly monetary and count values")
print("[PASS] Missing and zero values remain distinct")

# ------------------------------------------
# 7. Account-level reconciliation
# ------------------------------------------

reconciliation = []

for account in sorted(ids, key=int):

    rows = sorted(
        saved_by_account[account],
        key=lambda row: row["week_start"],
    )

    candidate = candidate_map[account]

    first = date.fromisoformat(
        candidate["first_week"]
    )

    expected_calendar = set()

    cursor = first

    while cursor + 6 * DAY <= pilot_end:

        expected_calendar.add(cursor)
        cursor += WEEK

    actual_calendar = {
        date.fromisoformat(row["week_start"])
        for row in rows
    }

    require(
        actual_calendar == expected_calendar,
        f"Calendar gap or extra week: {account}",
    )

    observed_rows = [
        row for row in rows
        if row["observation_status"] == "OBSERVED"
    ]

    require(
        bool(observed_rows),
        f"No observations: {account}",
    )

    first_observed = observed_rows[0]["week_start"]
    last_observed = observed_rows[-1]["week_start"]

    boundary_dates = {
        first_observed,
        last_observed,
        monday(pilot_end).isoformat(),
    }

    for row in rows:

        expected_boundary = str(
            row["week_start"] in boundary_dates
        )

        require(
            row["is_boundary_week"] == expected_boundary,
            f"Boundary flag mismatch: {account}",
        )

    pre = [
        row for row in rows
        if row["is_post_selection_cutoff"] == "False"
    ]

    pre_observed = sum(
        row["observation_status"] == "OBSERVED"
        for row in pre
    )

    require(
        len(pre) == int(candidate["calendar_weeks"])
        and pre_observed == int(candidate["observed_weeks"])
        and len(rows) - len(pre) == 48,
        f"Selection coverage mismatch: {account}",
    )

    source = source_totals[account]
    actual = saved_totals[account]

    require(
        source == actual,
        f"Account reconciliation failed: {account}",
    )

    reconciliation.append({
        "account_id": account,
        "calendar_weeks": len(rows),
        "observed_weeks": len(observed_rows),
        "unobserved_weeks": (
            len(rows) - len(observed_rows)
        ),
        "source_transactions": source[2],
        "weekly_transactions": actual[2],
        "excluded_boundary_transactions": (
            excluded_counts[account]
        ),
        "excluded_boundary_amount": (
            excluded_amounts[account]
        ),
        "source_inflow": source[0],
        "weekly_inflow": actual[0],
        "inflow_difference": actual[0] - source[0],
        "source_outflow": source[1],
        "weekly_outflow": actual[1],
        "outflow_difference": actual[1] - source[1],
        "source_net": source[0] - source[1],
        "weekly_net": actual[0] - actual[1],
        "net_difference": (
            actual[0] - actual[1]
            - source[0] + source[1]
        ),
        "status": "PASS",
    })

    print(
        f"[PASS] Account {account}: "
        f"{source[2]} transactions; "
        f"{len(rows)} calendar weeks"
    )

# ------------------------------------------
# 8. Verify aggregate totals
# ------------------------------------------

total_inflow = sum(
    (
        row["source_inflow"]
        for row in reconciliation
    ),
    ZERO,
)

total_outflow = sum(
    (
        row["source_outflow"]
        for row in reconciliation
    ),
    ZERO,
)

total_net = total_inflow - total_outflow

excluded_amount = sum(
    excluded_amounts.values(),
    ZERO,
)

observed_count = len(expected)
unobserved_count = len(weekly) - observed_count

checks = {
    "selected_source_transactions": selected_count,
    "transactions_in_pilot_scope": scoped_count,
    "excluded_boundary_transactions": excluded_count,
    "weekly_rows": len(weekly),
    "observed_weeks": observed_count,
    "unobserved_weeks": unobserved_count,
}

for field, value in checks.items():

    require(
        int(build[field]) == value,
        f"Build summary mismatch: {field}",
    )

money_checks = {
    "source_inflow_total": total_inflow,
    "weekly_inflow_total": total_inflow,
    "source_outflow_total": total_outflow,
    "weekly_outflow_total": total_outflow,
    "weekly_net_total": total_net,
    "excluded_boundary_amount": excluded_amount,
}

for field, value in money_checks.items():

    require(
        money(build[field]) == value,
        f"Build monetary mismatch: {field}",
    )

require(
    len(weekly) == 4814
    and observed_count == 4006
    and unobserved_count == 808,
    "Unexpected weekly totals",
)

reconciliation_summary = {
    "source_accounts": len(opening),
    "source_transactions": source_count,
    "selected_accounts": len(ids),
    "selected_transactions": selected_count,
    "scoped_transactions": scoped_count,
    "excluded_boundary_transactions": excluded_count,
    "excluded_boundary_amount": excluded_amount,
    "weekly_rows": len(weekly),
    "observed_weeks": observed_count,
    "unobserved_weeks": unobserved_count,
    "account_checks_passed": len(reconciliation),
    "account_checks_failed": 0,
    "weekly_key_checks_passed": len(saved_keys),
    "weekly_value_mismatches": 0,
    "source_inflow_total": total_inflow,
    "source_outflow_total": total_outflow,
    "source_net_total": total_net,
    "inflow_difference": ZERO,
    "outflow_difference": ZERO,
    "net_difference": ZERO,
    "independent_reconciliation_completed": True,
    "status": "PASS",
    "training_authorized": False,
}

print("[PASS] Account reconciliation: 20/20")
print("[PASS] Exact inflow reconciliation")
print("[PASS] Exact outflow reconciliation")
print("[PASS] Exact net cash flow reconciliation")

# ==========================================
# G4.8 - FEASIBILITY AUDIT
# ==========================================

print("\n========== G4.8 FEASIBILITY AUDIT ==========")

# Diagnostic periods only.
# These are not approved model splits.

periods = [
    (
        "PRE_CUTOFF",
        None,
        cutoff,
    ),
    (
        "VALIDATION_1_PROVISIONAL",
        date(1998, 1, 26),
        date(1998, 4, 19),
    ),
    (
        "VALIDATION_2_PROVISIONAL",
        date(1998, 4, 20),
        date(1998, 7, 12),
    ),
    (
        "VALIDATION_3_PROVISIONAL",
        date(1998, 7, 13),
        date(1998, 10, 4),
    ),
    (
        "FINAL_TEST_PROVISIONAL",
        date(1998, 10, 5),
        pilot_end,
    ),
]

horizon_rows = []

# ------------------------------------------
# 9. Evaluate target-window availability
# ------------------------------------------

for account in sorted(ids, key=int):

    rows = sorted(
        saved_by_account[account],
        key=lambda row: row["week_start"],
    )

    for period_name, start, end in periods:

        segment = [
            row for row in rows
            if (
                start is None
                or date.fromisoformat(
                    row["week_start"]
                ) >= start
            )
            and date.fromisoformat(
                row["week_end"]
            ) <= end
        ]

        if period_name != "PRE_CUTOFF":

            require(
                len(segment) == 12,
                f"Invalid diagnostic period: {period_name}",
            )

        observed = sum(
            row["observation_status"] == "OBSERVED"
            for row in segment
        )

        usable = [
            row["observation_status"] == "OBSERVED"
            and row["is_boundary_week"] == "False"
            for row in segment
        ]

        for horizon in [4, 8, 12]:

            possible = max(
                0,
                len(segment) - horizon + 1,
            )

            complete = sum(
                all(
                    usable[index:index + horizon]
                )
                for index in range(possible)
            )

            horizon_rows.append({
                "account_id": account,
                "period": period_name,
                "horizon_weeks": horizon,
                "calendar_weeks": len(segment),
                "observed_weeks": observed,
                "nonboundary_observed_weeks": sum(usable),
                "coverage_percent": pct(
                    observed,
                    len(segment),
                ),
                "possible_target_windows": possible,
                "complete_target_windows": complete,
                "incomplete_target_windows": (
                    possible - complete
                ),
                "complete_window_percent": pct(
                    complete,
                    possible,
                ),
                "feature_eligibility_verified": False,
                "official_split_approved": False,
            })

require(
    len(horizon_rows) == 300,
    "Unexpected horizon report size",
)

# ------------------------------------------
# 10. Coverage and feasibility summary
# ------------------------------------------

pre_rows = [
    row for row in weekly
    if row["is_post_selection_cutoff"] == "False"
]

post_rows = [
    row for row in weekly
    if row["is_post_selection_cutoff"] == "True"
]

pre_observed = sum(
    row["observation_status"] == "OBSERVED"
    for row in pre_rows
)

post_observed = sum(
    row["observation_status"] == "OBSERVED"
    for row in post_rows
)

require(
    len(post_rows) == 960,
    "Unexpected post-cutoff calendar size",
)

require(
    pre_observed + post_observed == observed_count,
    "Coverage totals mismatch",
)

feasibility = {
    "selected_accounts": len(ids),
    "calendar_weeks_total": len(weekly),
    "observed_weeks_total": observed_count,
    "unobserved_weeks_total": unobserved_count,
    "overall_coverage_percent": pct(
        observed_count,
        len(weekly),
    ),
    "pre_cutoff_calendar_rows": len(pre_rows),
    "pre_cutoff_observed_rows": pre_observed,
    "pre_cutoff_coverage_percent": pct(
        pre_observed,
        len(pre_rows),
    ),
    "post_cutoff_calendar_rows": len(post_rows),
    "post_cutoff_observed_rows": post_observed,
    "post_cutoff_coverage_percent": pct(
        post_observed,
        len(post_rows),
    ),
    "boundary_weeks_flagged": sum(
        row["is_boundary_week"] == "True"
        for row in weekly
    ),
}

for horizon in [4, 8, 12]:

    test_rows = [
        row for row in horizon_rows
        if row["period"] == "FINAL_TEST_PROVISIONAL"
        and row["horizon_weeks"] == horizon
    ]

    eligible_accounts = sum(
        row["complete_target_windows"] > 0
        for row in test_rows
    )

    complete_windows = sum(
        row["complete_target_windows"]
        for row in test_rows
    )

    feasibility[
        f"test_h{horizon}_accounts_with_complete_window"
    ] = eligible_accounts

    feasibility[
        f"test_h{horizon}_complete_windows"
    ] = complete_windows

    print(
        f"Horizon {horizon}: "
        f"{eligible_accounts}/20 accounts; "
        f"{complete_windows} complete target windows"
    )

feasibility.update({
    "pilot_aggregation_verified": True,
    "official_dataset_requirements_satisfied": False,
    "independent_series_verified": False,
    "relationship_as_of_verified": False,
    "point_in_time_availability_verified": False,
    "balance_reconciliation_completed": False,
    "currency_verified": False,
    "source_license_cleared": False,
    "historical_open_ar_ap_available": False,
    "b1_status": "POTENTIAL_NOT_EVALUATED",
    "b2_status": "BLOCKED_BY_AR_AP",
    "abl1_status": "BLOCKED_BY_AR_AP",
    "abl2_status": "POTENTIAL_NOT_EVALUATED",
    "candidate_reselection_performed": False,
    "missing_money_imputed": False,
    "official_split_approved": False,
    "feasibility_status": "CONDITIONAL_PILOT_ONLY",
    "training_authorized": False,
})

# ------------------------------------------
# 11. Verify protected data hashes
# ------------------------------------------

hash_passed = 0

for path in protected:

    require(
        sha256(path) == before_hashes[path],
        f"Protected file changed: {path.name}",
    )

    hash_passed += 1

require(
    hash_passed == 10,
    "Protected hash count mismatch",
)

print("[PASS] Protected file hashes: 10/10")

# ------------------------------------------
# 12. Export independent audit CSV files
# ------------------------------------------

write_csv(
    DOCS / "weekly_cashflow_reconciliation.csv",
    reconciliation,
)

write_csv(
    DOCS / "weekly_cashflow_reconciliation_summary.csv",
    [reconciliation_summary],
)

write_csv(
    DOCS / "weekly_cashflow_horizon_coverage.csv",
    horizon_rows,
)

write_csv(
    DOCS / "weekly_cashflow_feasibility_summary.csv",
    [feasibility],
)

# ==========================================
# 13. BUILD MARKDOWN REPORT IN PYTHON
# ==========================================

# No PowerShell foreach expression is used.

horizon_table = []

for period_name, _, _ in periods:

    for horizon in [4, 8, 12]:

        rows = [
            row for row in horizon_rows
            if row["period"] == period_name
            and row["horizon_weeks"] == horizon
        ]

        possible = sum(
            row["possible_target_windows"]
            for row in rows
        )

        complete = sum(
            row["complete_target_windows"]
            for row in rows
        )

        eligible = sum(
            row["complete_target_windows"] > 0
            for row in rows
        )

        horizon_table.append(
            f"| {period_name} | {horizon} | "
            f"{possible} | {complete} | {eligible}/20 |"
        )

require(
    len(horizon_table) == 15,
    "Invalid horizon table",
)

horizon_table_text = "\n".join(
    horizon_table
)

a = reconciliation_summary
f = feasibility

report = f"""# ACC-AI-02 Weekly Cash Flow Feasibility Report

## 1. General Information

- Project: ERP.Core
- Module: Accounting
- AI task: ACC-AI-02
- Owner: TV5
- Stage: Week 1 - G4.7 and G4.8
- Version: 0.1
- Dataset strategy: Option B
- Report date: {date.today().isoformat()}
- G0 approval: PENDING
- Training authorization: NOT AUTHORIZED

## 2. Objective

Independently verify the weekly cash flow pilot
and assess its suitability for subsequent research.

This report does not approve an official dataset.

## 3. Dataset Scope

| Metric | Value |
|---|---:|
| Source accounts | {a['source_accounts']} |
| Source transactions | {a['source_transactions']} |
| Selected accounts | {a['selected_accounts']} |
| Selected transactions | {a['selected_transactions']} |
| Transactions in scope | {a['scoped_transactions']} |
| Excluded boundary transactions | {a['excluded_boundary_transactions']} |
| Selection cutoff | {cutoff.isoformat()} |
| Pilot end | {pilot_end.isoformat()} |

The selected accounts remain unchanged.

## 4. Independent Reconciliation Method

The audit uses Python standard-library CSV,
datetime and Decimal processing.

It does not import the original weekly builder.

Source transactions are aggregated independently
by account and Monday-start calendar week.

Every saved weekly record is checked individually.

## 5. Account-Level Reconciliation

| Metric | Result |
|---|---:|
| Passed accounts | {a['account_checks_passed']}/20 |
| Failed accounts | {a['account_checks_failed']} |
| Verified weekly keys | {a['weekly_key_checks_passed']} |
| Weekly value mismatches | {a['weekly_value_mismatches']} |

Every selected account passed exact reconciliation.

## 6. Monetary Reconciliation

| Metric | Total | Difference |
|---|---:|---:|
| Inflow | {money_text(total_inflow)} | 0 |
| Outflow | {money_text(total_outflow)} | 0 |
| Net cash flow | {money_text(total_net)} | 0 |

Source monetary units are preserved.

Currency candidate: CZK.

Currency verification remains PENDING.

## 7. Weekly Observation Coverage

| Metric | Value |
|---|---:|
| Calendar rows | {f['calendar_weeks_total']} |
| Observed rows | {f['observed_weeks_total']} |
| Unobserved rows | {f['unobserved_weeks_total']} |
| Overall coverage | {f['overall_coverage_percent']}% |
| Boundary weeks flagged | {f['boundary_weeks_flagged']} |

Observation coverage does not establish complete
real-world transaction capture.

## 8. Pre-Cutoff and Post-Cutoff Coverage

| Period | Calendar rows | Observed rows | Coverage |
|---|---:|---:|---:|
| Before or at cutoff | {f['pre_cutoff_calendar_rows']} | {f['pre_cutoff_observed_rows']} | {f['pre_cutoff_coverage_percent']}% |
| After cutoff | {f['post_cutoff_calendar_rows']} | {f['post_cutoff_observed_rows']} | {f['post_cutoff_coverage_percent']}% |

Post-cutoff coverage is diagnostic only.

Accounts must not be reselected based on these results.

## 9. Missing and Zero Observations

Unobserved weekly monetary targets remain missing.

Observed zero monetary values are retained.

No monetary imputation was performed.

The source does not establish whether all
unobserved weeks represent true zero activity.

## 10. Boundary Handling

Known partial calendar weeks are excluded from
the aggregation scope and counted separately.

Excluded source transactions:
{excluded_count}.

Excluded transaction amount:
{money_text(excluded_amount)}.

The raw records remain unchanged.

Potential observation boundary weeks are flagged.

## 11. Horizon Feasibility Method

Diagnostic target windows contain 4, 8 or 12
consecutive calendar weeks within one period.

A complete window requires observed monetary
targets in every week and no flagged boundary week.

These windows assess target availability only.

They do not establish valid forecast origins,
feature availability or approved model splits.

## 12. Horizon Coverage Results

| Period | Horizon | Possible windows | Complete windows | Accounts with complete window |
|---|---:|---:|---:|---:|
{horizon_table_text}

A zero complete-window count is a data limitation,
not a reason to invent targets or change accounts.

The provisional final test contains 12 calendar weeks.
Its last calendar week is flagged as a boundary under
the current pilot policy. Therefore, the strict H12
complete-window criterion cannot be satisfied.

This is a limitation of the current diagnostic design,
not proof that all Berka H12 forecasts are infeasible.

## 13. Target Feasibility

| Target | Status |
|---|---|
| Weekly inflow | Available for observed weeks |
| Weekly outflow | Available for observed weeks |
| Weekly net cash flow | Available for observed weeks |
| Ending cash balance | Pending G5 reconciliation |

The official ending balance target is retained.

## 14. Baseline and Ablation Feasibility

| Experiment | Status |
|---|---|
| B1 Seasonal naive | Potential, not evaluated |
| B2 Due-date schedule | Blocked by historical AR/AP gaps |
| ABL1 Remove AR/AP | Blocked by historical AR/AP gaps |
| ABL2 Direct net prediction | Potential, not evaluated |

Barnet and Mendeley remain separate references.

No artificial entity-level merge is authorized.

## 15. Leakage and Independence

Selection uses pre-cutoff transaction history.

Static client relationships have been screened.

Historical relationship availability and economic
independence remain unverified.

Verified creation timestamps are unavailable.

Final point-in-time feature eligibility is pending.

## 16. Outstanding Requirements

- Final transaction dictionary approval.
- Currency verification.
- Source license clearance.
- Independent entity verification.
- G5 balance reconstruction and reconciliation.
- Historical AR/AP availability.
- G8 rolling fold and final test approval.
- G0 and G1 approval.

## 17. Data Protection and Evidence

Protected files verified unchanged:
{hash_passed}/10.

The check includes eight raw Berka CSV files,
the selected account inventory and weekly dataset.

SHA256 hashes were compared before and after auditing.

No model training was executed.

Supporting files:

- weekly_cashflow_reconciliation.csv
- weekly_cashflow_reconciliation_summary.csv
- weekly_cashflow_horizon_coverage.csv
- weekly_cashflow_feasibility_summary.csv

Review derived account-level reports before sharing.

## 18. Final Decision

Independent reconciliation: PASS.

Weekly pilot construction: COMPLETED.

Dataset feasibility: CONDITIONAL_PILOT_ONLY.

Official dataset requirements satisfied: FALSE.

G0 approval: PENDING.

G1 approval: PENDING.

Training authorization: NOT AUTHORIZED.

Next stage: G5 Balance Reconstruction and Audit.
"""

report_path = (
    DOCS / "weekly_cashflow_feasibility.md"
)

with report_path.open(
    "x",
    encoding="utf-8",
    newline="\n",
) as stream:

    stream.write(report)

sections = sum(
    line.startswith("## ")
    for line in report.splitlines()
)

require(
    sections == 18,
    "Invalid report section count",
)

# ==========================================
# 14. VERIFY SAVED AUDIT PRODUCTS
# ==========================================

saved_reconciliation = read_csv(
    DOCS / "weekly_cashflow_reconciliation.csv"
)

saved_summary = read_csv(
    DOCS / "weekly_cashflow_reconciliation_summary.csv"
)

saved_horizons = read_csv(
    DOCS / "weekly_cashflow_horizon_coverage.csv"
)

saved_feasibility = read_csv(
    DOCS / "weekly_cashflow_feasibility_summary.csv"
)

require(
    len(saved_reconciliation) == 20
    and all(
        row["status"] == "PASS"
        for row in saved_reconciliation
    ),
    "Saved reconciliation verification failed",
)

require(
    len(saved_summary) == 1
    and saved_summary[0]["status"] == "PASS",
    "Saved summary verification failed",
)

require(
    len(saved_horizons) == 300,
    "Saved horizon report verification failed",
)

require(
    len(saved_feasibility) == 1
    and saved_feasibility[0]["training_authorized"] == "False",
    "Saved feasibility verification failed",
)

require(
    report_path.read_text(
        encoding="utf-8"
    ) == report,
    "Saved Markdown verification failed",
)

for path in protected:

    require(
        sha256(path) == before_hashes[path],
        f"Protected file changed after export: {path.name}",
    )

print("\n========== AUDIT PRODUCTS ==========")
print("[PASS] Account reconciliation rows: 20/20")
print("[PASS] Horizon report rows: 300/300")
print("[PASS] Feasibility report sections: 18/18")
print("[PASS] Protected file hashes: 10/10")
print("[PASS] All saved audit products verified")

print("\nDataset feasibility: CONDITIONAL_PILOT_ONLY")
print("Training authorization: FALSE")