from pathlib import Path
from datetime import date, timedelta
from decimal import Decimal, getcontext
from collections import defaultdict, Counter
import csv

getcontext().prec = 50

ROOT = Path(__file__).resolve().parents[1]
DOCS = ROOT / "docs"
PROCESSED = ROOT / "data" / "processed"

ZERO = Decimal("0")

UNIQUE = {
    "COMPLETE_ANCHORED_UNIQUE",
    "COMPLETE_INFERRED_UNIQUE",
}

HORIZONS = (4, 8, 12)


def require(condition, message):

    if not condition:
        raise RuntimeError(message)


def read_csv(path):

    with path.open(
        "r",
        encoding="utf-8-sig",
        newline="",
    ) as stream:

        return list(csv.DictReader(stream))


def write_csv(path, rows):

    require(bool(rows), f"Empty output: {path.name}")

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


def money(value):

    result = Decimal(str(value).strip())

    require(
        result.is_finite(),
        "Invalid monetary value",
    )

    return result


def pct(part, total):

    return round(
        part / total * 100,
        6,
    ) if total else 0


def monday(day):

    return day - timedelta(days=day.weekday())


def sunday(day):

    return monday(day) + timedelta(days=6)


# ==========================================
# 1. LOAD FIXED PILOT
# ==========================================

candidates = read_csv(
    DOCS / "candidate_accounts.csv"
)

selection = read_csv(
    DOCS / "candidate_selection_summary.csv"
)[0]

audit = read_csv(
    DOCS / "balance_audit_summary.csv"
)[0]

g4 = read_csv(
    DOCS / "weekly_cashflow_feasibility_summary.csv"
)[0]

weekly = read_csv(
    PROCESSED / "weekly_cashflow_candidates.csv"
)

daily = read_csv(
    PROCESSED / "balance_daily_reconstruction.csv"
)

ids = {
    row["account_id"]
    for row in candidates
}

cutoff = date.fromisoformat(
    selection["selection_cutoff"]
)

pilot_end = date.fromisoformat(
    selection["provisional_pilot_end"]
)

require(
    len(ids) == 20
    and len(candidates) == 20,
    "Invalid candidate count",
)

require(
    cutoff == date(1998, 1, 25)
    and pilot_end == date(1998, 12, 27),
    "Unexpected pilot dates",
)

require(
    len(weekly) == 4814
    and len(daily) == 6964,
    "Unexpected input inventory",
)

require(
    audit["audit_execution_status"] == "PASS"
    and audit["ending_balance_target_approved"] == "False"
    and audit["training_authorized"] == "False",
    "Invalid balance authorization",
)

require(
    g4["official_dataset_requirements_satisfied"] == "False"
    and g4["training_authorized"] == "False",
    "Invalid dataset authorization",
)

weekly_keys = {
    (row["account_id"], row["week_start"])
    for row in weekly
}

daily_keys = {
    (row["account_id"], row["date"])
    for row in daily
}

require(
    len(weekly_keys) == len(weekly),
    "Duplicate weekly keys",
)

require(
    len(daily_keys) == len(daily),
    "Duplicate daily keys",
)

require(
    {row["account_id"] for row in weekly} == ids
    and {row["account_id"] for row in daily} == ids,
    "Pilot account mismatch",
)

require(
    sum(
        row["status"] in UNIQUE
        for row in daily
    ) == 6617,
    "Unexpected unique daily count",
)

print("[PASS] Fixed pilot and input inventory")

# ==========================================
# 2. INDEX DAILY RECONSTRUCTION
# ==========================================

daily_by_week = defaultdict(list)

for row in daily:

    day = date.fromisoformat(row["date"])

    require(
        day <= pilot_end,
        "Unexpected transaction after pilot end",
    )

    key = (
        row["account_id"],
        monday(day),
    )

    daily_by_week[key].append(row)

for rows in daily_by_week.values():

    rows.sort(
        key=lambda row: row["date"]
    )

# ==========================================
# 3. BUILD WEEKLY BALANCE CANDIDATES
# ==========================================

balance_rows = []
status_counts = Counter()

for source in sorted(
    weekly,
    key=lambda row: (
        int(row["account_id"]),
        row["week_start"],
    ),
):

    account = source["account_id"]

    start = date.fromisoformat(
        source["week_start"]
    )

    end = date.fromisoformat(
        source["week_end"]
    )

    require(
        start.weekday() == 0
        and end == start + timedelta(days=6),
        "Invalid weekly calendar",
    )

    group = daily_by_week[
        (account, start)
    ]

    observed = (
        source["observation_status"] == "OBSERVED"
    )

    boundary = (
        source["is_boundary_week"] == "True"
    )

    require(
        observed == bool(group),
        f"Weekly observation mismatch: {account}, {start}",
    )

    transaction_count = sum(
        int(row["transaction_count"])
        for row in group
    )

    require(
        transaction_count
        == int(source["transaction_count"]),
        "Weekly transaction count mismatch",
    )

    unique_count = sum(
        row["status"] in UNIQUE
        for row in group
    )

    unresolved_count = (
        len(group) - unique_count
    )

    internal_opening = None
    internal_closing = None

    first_observed_date = ""
    last_observed_date = ""

    equation_verified = False
    internal_links_verified = False
    same_segment = False

    if not observed:

        require(
            source["observation_status"] == "UNOBSERVED"
            and source["net_cashflow"] == ""
            and source["inflow_actual"] == ""
            and source["outflow_actual"] == "",
            "Invalid unobserved monetary values",
        )

        status = "UNOBSERVED"

    else:

        first_observed_date = group[0]["date"]
        last_observed_date = group[-1]["date"]

        net = sum(
            (
                money(row["net_cashflow"])
                for row in group
            ),
            ZERO,
        )

        require(
            net == money(source["net_cashflow"]),
            "Weekly net mismatch",
        )

        if unresolved_count:

            status = "UNRESOLVED_DAILY_CHAIN"

        else:

            same_segment = (
                len({
                    row["chain_origin_date"]
                    for row in group
                }) == 1
            )

            internal_links_verified = all(
                money(left["closing_balance"])
                == money(right["opening_balance"])
                and right["status"]
                == "COMPLETE_ANCHORED_UNIQUE"
                for left, right in zip(
                    group,
                    group[1:],
                )
            )

            if (
                not same_segment
                or not internal_links_verified
            ):

                status = "DISCONTINUOUS_DAILY_CHAIN"

            else:

                internal_opening = money(
                    group[0]["opening_balance"]
                )

                internal_closing = money(
                    group[-1]["closing_balance"]
                )

                equation_verified = (
                    internal_closing - internal_opening
                    == net
                )

                if not equation_verified:

                    internal_opening = None
                    internal_closing = None

                    status = "WEEKLY_EQUATION_MISMATCH"

                elif boundary:

                    status = "BOUNDARY_WEEK"

                else:

                    status = "CONDITIONAL_INTERNAL_BALANCE"

    conditional = (
        status == "CONDITIONAL_INTERNAL_BALANCE"
    )

    balance_rows.append({
        "account_id": account,
        "week_start": start.isoformat(),
        "week_end": end.isoformat(),
        "observation_status": source["observation_status"],
        "is_boundary_week": boundary,
        "observed_days": len(group),
        "unique_days": unique_count,
        "unresolved_days": unresolved_count,
        "transaction_count": transaction_count,
        "first_observed_date": first_observed_date,
        "last_observed_date": last_observed_date,
        "observed_opening_balance_candidate": internal_opening,
        "observed_closing_balance_candidate": internal_closing,
        "weekly_net_cashflow": source["net_cashflow"],
        "weekly_equation_verified": equation_verified,
        "internal_links_verified": internal_links_verified,
        "same_reconstructed_segment": same_segment,
        "chain_origin_date": (
            group[0]["chain_origin_date"]
            if conditional else ""
        ),
        "conditional_balance_available": conditional,
        "calendar_week_end_balance_verified": False,
        "external_opening_verified": False,
        "point_in_time_availability_verified": False,
        "ending_balance_target_approved": False,
        "balance_status": status,
        "is_post_selection_cutoff": end > cutoff,
        "currency_candidate": source["currency_candidate"],
        "currency_verified": False,
    })

    status_counts[status] += 1

require(
    len(balance_rows) == 4814,
    "Weekly balance row count mismatch",
)

require(
    status_counts["UNOBSERVED"] == 808,
    "Unobserved weekly count mismatch",
)

require(
    sum(
        row["transaction_count"]
        for row in balance_rows
    ) == 8793,
    "Weekly scope transaction count mismatch",
)

require(
    all(
        row["observed_closing_balance_candidate"] is None
        and row["observed_opening_balance_candidate"] is None
        for row in balance_rows
        if row["observation_status"] == "UNOBSERVED"
    ),
    "Unsupported missing-week balance",
)

balance_map = {
    (
        row["account_id"],
        date.fromisoformat(row["week_start"]),
    ): row
    for row in balance_rows
}

print("\n========== WEEKLY BALANCE STATUS ==========")

for status, count in sorted(
    status_counts.items()
):

    print(f"{status}: {count}")

# ==========================================
# 4. CUTOFF BALANCE COVERAGE
# ==========================================

cutoff_rows = []

cutoff_week = monday(cutoff)

for account in sorted(ids, key=int):

    row = balance_map.get(
        (account, cutoff_week)
    )

    require(
        row is not None,
        "Missing cutoff calendar row",
    )

    available = row[
        "conditional_balance_available"
    ]

    last_day = row[
        "last_observed_date"
    ]

    age = (
        (
            cutoff - date.fromisoformat(last_day)
        ).days
        if last_day else None
    )

    require(
        age is None or age >= 0,
        "Future balance at cutoff",
    )

    cutoff_rows.append({
        "account_id": account,
        "cutoff_date": cutoff.isoformat(),
        "cutoff_week_start": cutoff_week.isoformat(),
        "last_observed_date_in_cutoff_week": last_day,
        "days_since_last_observed_transaction": age,
        "conditional_balance_available": available,
        "transaction_observed_on_cutoff_date": (
            last_day == cutoff.isoformat()
        ),
        "cutoff_week_status": row["balance_status"],
        "verified_cutoff_balance_available": False,
        "external_opening_verified": False,
        "future_transactions_used": False,
        "point_in_time_availability_verified": False,
        "training_authorized": False,
    })

# ==========================================
# 5. DEFINE PROVISIONAL PERIODS
# ==========================================

periods = [
    (
        "PRE_CUTOFF",
        None,
        cutoff,
    )
]

for index in range(3):

    start = cutoff + timedelta(
        weeks=12 * index,
        days=1,
    )

    end = cutoff + timedelta(
        weeks=12 * (index + 1),
    )

    periods.append((
        f"VAL_{index + 1}",
        start,
        end,
    ))

test_start = cutoff + timedelta(
    weeks=36,
    days=1,
)

periods.append((
    "FINAL_TEST",
    test_start,
    pilot_end,
))

require(
    (pilot_end - cutoff).days == 48 * 7,
    "Reserved period mismatch",
)

# ==========================================
# 6. HORIZON BALANCE COVERAGE
# ==========================================

horizon_rows = []

for account in sorted(ids, key=int):

    account_weeks = sorted(
        [
            row
            for row in balance_rows
            if row["account_id"] == account
        ],
        key=lambda row: row["week_start"],
    )

    for period, period_start, period_end in periods:

        eligible = [
            row
            for row in account_weeks
            if (
                period_start is None
                or date.fromisoformat(
                    row["week_start"]
                ) >= period_start
            )
            and date.fromisoformat(
                row["week_end"]
            ) <= period_end
        ]

        if period != "PRE_CUTOFF":

            require(
                len(eligible) == 12,
                "Invalid reserved period length",
            )

        for horizon in HORIZONS:

            possible = 0
            complete_cashflow = 0
            complete_balance = 0
            continuous_balance = 0
            origin_available = 0
            conditional_joint = 0

            for index in range(
                max(
                    0,
                    len(eligible) - horizon + 1,
                )
            ):

                window = eligible[
                    index:index + horizon
                ]

                possible += 1

                starts = [
                    date.fromisoformat(
                        row["week_start"]
                    )
                    for row in window
                ]

                require(
                    all(
                        right - left
                        == timedelta(days=7)
                        for left, right in zip(
                            starts,
                            starts[1:],
                        )
                    ),
                    "Nonconsecutive horizon calendar",
                )

                cashflow_ok = all(
                    row["observation_status"] == "OBSERVED"
                    and not row["is_boundary_week"]
                    for row in window
                )

                balance_ok = all(
                    row["conditional_balance_available"]
                    for row in window
                )

                continuous_ok = False

                if balance_ok:

                    continuous_ok = all(
                        left["observed_closing_balance_candidate"]
                        == right["observed_opening_balance_candidate"]
                        and left["chain_origin_date"]
                        == right["chain_origin_date"]
                        for left, right in zip(
                            window,
                            window[1:],
                        )
                    )

                origin_week = (
                    starts[0] - timedelta(days=7)
                )

                origin = balance_map.get(
                    (account, origin_week)
                )

                origin_ok = (
                    origin is not None
                    and origin["conditional_balance_available"]
                )

                if origin_ok:

                    require(
                        date.fromisoformat(
                            origin["week_end"]
                        ) < starts[0],
                        "Forecast origin leakage",
                    )

                joint_ok = False

                if (
                    cashflow_ok
                    and balance_ok
                    and continuous_ok
                    and origin_ok
                ):

                    origin_link = (
                        origin[
                            "observed_closing_balance_candidate"
                        ]
                        == window[0][
                            "observed_opening_balance_candidate"
                        ]
                        and origin["chain_origin_date"]
                        == window[0]["chain_origin_date"]
                    )

                    if origin_link:

                        net = sum(
                            (
                                money(
                                    row["weekly_net_cashflow"]
                                )
                                for row in window
                            ),
                            ZERO,
                        )

                        joint_ok = (
                            origin[
                                "observed_closing_balance_candidate"
                            ] + net
                            == window[-1][
                                "observed_closing_balance_candidate"
                            ]
                        )

                complete_cashflow += int(cashflow_ok)
                complete_balance += int(balance_ok)
                continuous_balance += int(continuous_ok)
                origin_available += int(origin_ok)
                conditional_joint += int(joint_ok)

            require(
                conditional_joint
                <= continuous_balance
                <= complete_balance
                <= complete_cashflow
                <= possible,
                "Invalid horizon count hierarchy",
            )

            horizon_rows.append({
                "account_id": account,
                "period": period,
                "horizon_weeks": horizon,
                "calendar_weeks": len(eligible),
                "possible_windows": possible,
                "complete_cashflow_windows": complete_cashflow,
                "complete_balance_windows": complete_balance,
                "continuous_balance_windows": continuous_balance,
                "origin_balance_available_windows": origin_available,
                "conditional_joint_windows": conditional_joint,
                "conditional_joint_percent": pct(
                    conditional_joint,
                    possible,
                ),
                "verified_target_windows": 0,
                "official_split_approved": False,
                "feature_eligibility_verified": False,
                "ending_balance_target_approved": False,
            })

require(
    len(horizon_rows) == 300,
    "Unexpected horizon audit size",
)

# ==========================================
# 7. CROSS-CHECK G4 HORIZON AUDIT
# ==========================================

g4_horizon = read_csv(
    DOCS / "weekly_cashflow_horizon_coverage.csv"
)

require(
    len(g4_horizon) == 300,
    "Unexpected G4 horizon audit size",
)

g4_map = {
    (
        row["account_id"],
        row["period"],
        int(row["horizon_weeks"]),
    ): row
    for row in g4_horizon
}

require(
    len(g4_map) == 300,
    "Duplicate G4 horizon keys",
)

g4_test_checks = 0

for horizon in HORIZONS:

    rows = [
        row
        for row in horizon_rows
        if row["period"] == "FINAL_TEST"
        and row["horizon_weeks"] == horizon
    ]

    accounts_with_window = sum(
        row["complete_cashflow_windows"] > 0
        for row in rows
    )

    windows = sum(
        row["complete_cashflow_windows"]
        for row in rows
    )

    require(
        accounts_with_window
        == int(
            g4[
                f"test_h{horizon}_accounts_with_complete_window"
            ]
        ),
        f"G4 H{horizon} account coverage mismatch",
    )

    require(
        windows
        == int(
            g4[f"test_h{horizon}_complete_windows"]
        ),
        f"G4 H{horizon} window coverage mismatch",
    )

    g4_test_checks += 1

# ==========================================
# 8. FEASIBILITY SUMMARY
# ==========================================

conditional_weeks = sum(
    row["conditional_balance_available"]
    for row in balance_rows
)

conditional_cutoffs = sum(
    row["conditional_balance_available"]
    for row in cutoff_rows
)

cutoff_day_observed = sum(
    row["transaction_observed_on_cutoff_date"]
    for row in cutoff_rows
)

summary = {
    "selected_accounts": len(ids),
    "weekly_rows": len(balance_rows),
    "daily_rows": len(daily),
    "observed_weeks": 4006,
    "unobserved_weeks": 808,
    "conditional_balance_weeks": conditional_weeks,
    "conditional_balance_week_percent": pct(
        conditional_weeks,
        len(balance_rows),
    ),
    "conditional_balance_observed_week_percent": pct(
        conditional_weeks,
        4006,
    ),
    "unresolved_daily_chain_weeks": (
        status_counts["UNRESOLVED_DAILY_CHAIN"]
    ),
    "discontinuous_daily_chain_weeks": (
        status_counts["DISCONTINUOUS_DAILY_CHAIN"]
    ),
    "weekly_equation_mismatch_weeks": (
        status_counts["WEEKLY_EQUATION_MISMATCH"]
    ),
    "boundary_status_weeks": (
        status_counts["BOUNDARY_WEEK"]
    ),
    "cutoff_accounts_checked": len(cutoff_rows),
    "conditional_cutoff_accounts": conditional_cutoffs,
    "cutoff_day_observed_accounts": cutoff_day_observed,
    "verified_cutoff_accounts": 0,
    "horizon_audit_rows": len(horizon_rows),
    "g4_test_horizon_checks": g4_test_checks,
}

test_table_rows = []

for horizon in HORIZONS:

    rows = [
        row
        for row in horizon_rows
        if row["period"] == "FINAL_TEST"
        and row["horizon_weeks"] == horizon
    ]

    cashflow_accounts = sum(
        row["complete_cashflow_windows"] > 0
        for row in rows
    )

    balance_accounts = sum(
        row["complete_balance_windows"] > 0
        for row in rows
    )

    joint_accounts = sum(
        row["conditional_joint_windows"] > 0
        for row in rows
    )

    joint_windows = sum(
        row["conditional_joint_windows"]
        for row in rows
    )

    summary[
        f"test_h{horizon}_cashflow_accounts"
    ] = cashflow_accounts

    summary[
        f"test_h{horizon}_balance_accounts"
    ] = balance_accounts

    summary[
        f"test_h{horizon}_joint_accounts"
    ] = joint_accounts

    summary[
        f"test_h{horizon}_joint_windows"
    ] = joint_windows

    test_table_rows.append(
        f"| {horizon} | {cashflow_accounts}/20 | "
        f"{balance_accounts}/20 | "
        f"{joint_accounts}/20 | "
        f"{joint_windows} | 0 |"
    )

summary.update({
    "external_opening_verified": False,
    "calendar_week_end_balance_verified": False,
    "point_in_time_availability_verified": False,
    "independent_series_verified": False,
    "currency_verified": False,
    "source_license_cleared": False,
    "official_split_approved": False,
    "historical_open_ar_ap_available": False,
    "ending_balance_target_approved": False,
    "official_dataset_requirements_satisfied": False,
    "candidate_reselection_performed": False,
    "missing_balance_imputed": False,
    "raw_data_modified": False,
    "feasibility_audit_status": "PASS",
    "balance_target_status": (
        "CONDITIONAL_INTERNAL_ONLY"
    ),
    "g0_status": "PENDING",
    "g1_status": "PENDING",
    "training_authorized": False,
})

# ==========================================
# 9. CREATE FEASIBILITY REPORT
# ==========================================

status_table = "\n".join(
    f"| {status} | {count} | "
    f"{pct(count, len(balance_rows))}% |"
    for status, count in sorted(
        status_counts.items()
    )
)

test_table = "\n".join(
    test_table_rows
)

s = summary

report = f"""# ACC-AI-02 Balance Target Feasibility

## 1. General Information

- Project: ERP.Core
- Module: Accounting
- Owner: TV5
- Stage: Week 1 - G5.3
- Version: 0.1
- Date: {date.today().isoformat()}
- Dataset strategy: Option B
- G0: PENDING
- G1: PENDING
- Training authorization: FALSE

## 2. Objective

Assess the feasibility of using reconstructed
Berka balances for cutoff features and future
weekly ending balance targets.

The official ending balance requirement is retained.

## 3. Previous Audit Evidence

- Selected accounts: 20.
- Balance scope transactions: 8812.
- Account-days: 6964.
- Unique reconstructed days: 6617.
- Unresolved days: 347.
- Unique transactions: 8152.
- Unresolved transactions: 660.
- Independent audit execution: PASS.
- Balance quality: REVIEW_REQUIRED.

## 4. Weekly Dataset Scope

- Weekly rows: 4814.
- Observed weeks: 4006.
- Unobserved weeks: 808.
- G4 scoped transactions: 8793.

The original G4 dataset remains unchanged.

## 5. Weekly Balance Candidate Policy

Use the first observed reconstructed opening
and last observed reconstructed closing balance
only when all observed daily chains are unique,
internally connected and in the same segment.

Check the exact weekly balance equation.

Boundary weeks are excluded from conditional
target eligibility.

## 6. Weekly Balance Status Distribution

| Status | Weeks | Percentage |
|---|---:|---:|
{status_table}

Status categories are mutually exclusive.

## 7. Conditional Weekly Balance Coverage

Conditional balance weeks: {conditional_weeks}.

Percentage of calendar weeks:
{s['conditional_balance_week_percent']}%.

Percentage of observed weeks:
{s['conditional_balance_observed_week_percent']}%.

These are internally reconstructed candidates,
not independently verified calendar-end balances.

## 8. Missing and Boundary Policy

Unobserved weeks have no monetary balance candidate.

Unresolved daily chains are not repaired.

No forward-fill, backward-fill or zero imputation
is applied to missing balances.

Boundary-week candidates are not eligible for
the conditional horizon evaluation.

## 9. Cutoff Balance Assessment

Selection cutoff: {cutoff.isoformat()}.

Accounts checked: {len(cutoff_rows)}.

Conditional cutoff accounts: {conditional_cutoffs}.

Accounts with an observed transaction on cutoff day:
{cutoff_day_observed}.

Verified cutoff balances: 0.

A last observed transaction balance does not prove
the actual balance at the calendar cutoff.

## 10. Provisional Evaluation Periods

Three consecutive 12-week validation periods
and one 12-week final test period are reserved.

Final test: {test_start.isoformat()}
through {pilot_end.isoformat()}.

These periods are feasibility windows only.
Official rolling-origin splits remain pending G8.

## 11. Horizon Eligibility

Each horizon must contain consecutive calendar
weeks with observed nonboundary cash flow.

Conditional balance windows also require valid
internal balance candidates in every target week.

Joint windows additionally require an immediately
preceding eligible origin balance, continuous
balance links and an exact cumulative equation.

This is a conservative feasibility screen,
not a final instructor-approved target policy.

## 12. Final Test Horizon Coverage

| Horizon | Cashflow accounts | Balance accounts | Joint accounts | Joint windows | Verified windows |
|---:|---:|---:|---:|---:|---:|
{test_table}

No account is reselected based on these results.

## 13. Ground Truth and Leakage Limitations

Transaction dates are available, but verified
creation timestamps are not.

The reported balances do not establish external
opening balances or complete calendar-day coverage.

Conditional candidates must not be presented
as independently verified ground truth.

No future balance enters an earlier origin.

## 14. Dataset and Baseline Limitations

Historical open AR/AP snapshots remain unavailable.

B2 and ABL1 remain blocked by missing AR/AP.

Currency, source license, independence and
point-in-time availability remain unverified.

The three datasets must not be artificially joined.

## 15. Decision and Escalation

Balance target status: CONDITIONAL_INTERNAL_ONLY.

Ending balance target approval: FALSE.

Official dataset requirements satisfied: FALSE.

Present the missing target coverage and AR/AP
limitations to the Leader and instructor.

Do not remove the ending balance requirement,
change the selected accounts, or lower the
official acceptance thresholds without approval.

## 16. Final Status

G5.3 feasibility audit execution: PASS.

G5 balance reconstruction and feasibility work:
COMPLETED FOR REVIEW.

Full balance reconciliation: NOT ESTABLISHED.

G0: PENDING.

G1: PENDING.

Training authorization: FALSE.
"""

require(
    sum(
        line.startswith("## ")
        for line in report.splitlines()
    ) == 16,
    "Invalid feasibility report structure",
)

# ==========================================
# 10. SAVE PRODUCTS
# ==========================================

write_csv(
    PROCESSED / "weekly_balance_candidates.csv",
    balance_rows,
)

write_csv(
    DOCS / "balance_cutoff_coverage.csv",
    cutoff_rows,
)

write_csv(
    DOCS / "balance_horizon_coverage.csv",
    horizon_rows,
)

write_csv(
    DOCS / "balance_target_feasibility_summary.csv",
    [summary],
)

with (
    DOCS / "balance_target_feasibility.md"
).open(
    "x",
    encoding="utf-8",
    newline="\n",
) as stream:

    stream.write(report)

require(
    len(read_csv(
        PROCESSED / "weekly_balance_candidates.csv"
    )) == 4814,
    "Saved weekly balance inventory mismatch",
)

require(
    len(read_csv(
        DOCS / "balance_cutoff_coverage.csv"
    )) == 20,
    "Saved cutoff inventory mismatch",
)

require(
    len(read_csv(
        DOCS / "balance_horizon_coverage.csv"
    )) == 300,
    "Saved horizon inventory mismatch",
)

print("\n========== G5.3 RESULTS ==========")

for field, value in summary.items():

    print(f"{field}: {value}")

print("[PASS] G5.3 BALANCE TARGET FEASIBILITY")
print("Training authorization: FALSE")