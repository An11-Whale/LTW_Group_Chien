from pathlib import Path
from datetime import date, timedelta
from decimal import Decimal, getcontext
from collections import defaultdict, Counter
import csv

getcontext().prec = 50

ROOT = Path(__file__).resolve().parents[1]
RAW = ROOT / "data" / "raw" / "berka"
DOCS = ROOT / "docs"
PROCESSED = ROOT / "data" / "processed"

ZERO = Decimal("0")

UNIQUE = {
    "COMPLETE_ANCHORED_UNIQUE",
    "COMPLETE_INFERRED_UNIQUE",
}

VALID_STATUSES = UNIQUE | {
    "AMBIGUOUS_ANCHORED",
    "AMBIGUOUS_INFERRED",
    "ANCHOR_MISMATCH",
    "NO_COMPLETE_CHAIN",
    "SEARCH_LIMIT",
}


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


def write_csv(path, rows, fields=None):

    if fields is None:

        require(
            bool(rows),
            f"Empty output: {path.name}",
        )

        fields = list(rows[0])

    with path.open(
        "x",
        encoding="utf-8",
        newline="",
    ) as stream:

        writer = csv.DictWriter(
            stream,
            fieldnames=fields,
        )

        writer.writeheader()
        writer.writerows(rows)


def money(value):

    result = Decimal(str(value).strip())

    require(
        result.is_finite(),
        "Nonfinite monetary value",
    )

    return result


def pct(part, total):

    return round(
        part / total * 100,
        6,
    ) if total else 0


def optional_money(value):

    return None if value == "" else money(value)


# Independent search using balance adjacency.
# Does not import the reconstruction script
# or use itertools.permutations.

def search_chains(rows, anchor=None):

    if len(rows) > 8:
        return None

    edges = defaultdict(list)

    for index, row in enumerate(rows):

        before = money(
            row["implied_before_balance"]
        )

        edges[before].append(index)

    ends = [
        money(row["reported_after_balance"])
        for row in rows
    ]

    count = 0
    first_path = None

    def walk(path, used, current):

        nonlocal count, first_path

        if count >= 2:
            return

        if len(path) == len(rows):

            count += 1

            if first_path is None:
                first_path = tuple(path)

            return

        for index in edges.get(current, []):

            if index not in used:

                walk(
                    path + [index],
                    used | {index},
                    ends[index],
                )

                if count >= 2:
                    return

    starts = (
        [anchor]
        if anchor is not None
        else list(edges)
    )

    for start in starts:

        walk([], set(), start)

        if count >= 2:
            break

    return count, first_path


# ==========================================
# 1. LOAD SAVED PRODUCTS
# ==========================================

daily = read_csv(
    PROCESSED / "balance_daily_reconstruction.csv"
)

transactions = read_csv(
    PROCESSED / "balance_transaction_reconstruction.csv"
)

reconstruction_summary = read_csv(
    DOCS / "balance_reconstruction_summary.csv"
)

candidates = read_csv(
    DOCS / "candidate_accounts.csv"
)

selection = read_csv(
    DOCS / "candidate_selection_summary.csv"
)[0]

weekly = read_csv(
    PROCESSED / "weekly_cashflow_candidates.csv"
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
    len(ids) == 20,
    "Invalid candidate inventory",
)

require(
    len(weekly) == 4814,
    "Unexpected weekly pilot size",
)

daily_map = {
    (row["account_id"], row["date"]): row
    for row in daily
}

transaction_map = {
    row["trans_id"]: row
    for row in transactions
}

require(
    len(daily_map) == len(daily),
    "Duplicate daily keys",
)

require(
    len(transaction_map) == len(transactions),
    "Duplicate transaction keys",
)

# ==========================================
# 2. INDEPENDENT SOURCE VERIFICATION
# ==========================================

paths = list(RAW.rglob("trans.csv"))

require(
    len(paths) == 1,
    "Expected one raw trans.csv",
)

verified_ids = set()

source_count = 0
selected_count = 0
excluded_after_pilot = 0

source_weekly = defaultdict(
    lambda: [ZERO, ZERO, 0]
)

observed_week_keys = {
    (
        row["account_id"],
        row["week_start"],
    )
    for row in weekly
    if row["observation_status"] == "OBSERVED"
}

with paths[0].open(
    "r",
    encoding="utf-8-sig",
    newline="",
) as stream:

    header = stream.readline()

    matches = []

    for separator in [",", ";", "\t", "|"]:

        fields = next(
            csv.reader(
                [header],
                delimiter=separator,
            )
        )

        fields = [
            field.strip().lower()
            for field in fields
        ]

        if (
            len(fields) == 10
            and len(set(fields)) == 10
            and {
                "trans_id",
                "account_id",
                "date",
                "type",
                "amount",
                "balance",
            }.issubset(fields)
        ):
            matches.append((separator, fields))

    require(
        len(matches) == 1,
        "Invalid raw transaction schema",
    )

    separator, fields = matches[0]

    reader = csv.DictReader(
        stream,
        fieldnames=fields,
        delimiter=separator,
    )

    for source in reader:

        source_count += 1

        account = source["account_id"].strip()

        if account not in ids:
            continue

        selected_count += 1

        raw_date = source["date"].strip()

        require(
            len(raw_date) == 6
            and raw_date.isdigit(),
            "Invalid raw date",
        )

        day = date(
            1900 + int(raw_date[:2]),
            int(raw_date[2:4]),
            int(raw_date[4:6]),
        )

        if day > pilot_end:

            excluded_after_pilot += 1
            continue

        transaction_id = source["trans_id"].strip()

        require(
            transaction_id in transaction_map
            and transaction_id not in verified_ids,
            "Missing or duplicate source transaction",
        )

        saved = transaction_map[transaction_id]

        amount = money(source["amount"])
        balance = money(source["balance"])
        direction = source["type"].strip().upper()

        require(
            direction in {
                "PRIJEM",
                "VYDAJ",
                "VYBER",
            },
            "Invalid transaction direction",
        )

        signed = (
            amount
            if direction == "PRIJEM"
            else -amount
        )

        require(
            saved["account_id"] == account
            and saved["date"] == day.isoformat()
            and saved["transaction_type"] == direction
            and money(saved["amount"]) == amount
            and money(saved["signed_amount"]) == signed
            and money(saved["reported_after_balance"]) == balance
            and money(saved["implied_before_balance"]) == balance - signed,
            f"Source mismatch: {transaction_id}",
        )

        verified_ids.add(transaction_id)

        start = day - timedelta(
            days=day.weekday()
        )

        key = (
            account,
            start.isoformat(),
        )

        if key in observed_week_keys:

            totals = source_weekly[key]

            if direction == "PRIJEM":
                totals[0] += amount
            else:
                totals[1] += amount

            totals[2] += 1

require(
    source_count == 1056320
    and selected_count == 8835,
    "Source inventory mismatch",
)

require(
    verified_ids == set(transaction_map),
    "Source transaction coverage mismatch",
)

require(
    len(verified_ids) + excluded_after_pilot
    == selected_count,
    "Balance scope mismatch",
)

print(
    f"[PASS] Independent source checks: "
    f"{len(verified_ids)}/{len(transactions)}"
)

# ==========================================
# 3. GROUP TRANSACTIONS BY DAY
# ==========================================

groups = defaultdict(list)

for row in transactions:

    groups[
        (row["account_id"], row["date"])
    ].append(row)

require(
    set(groups) == set(daily_map),
    "Daily and transaction keys differ",
)

# ==========================================
# 4. INDEPENDENT DAILY CHAIN AUDIT
# ==========================================

status_counts = Counter()
status_transactions = Counter()

account_stats = defaultdict(Counter)

failure_stats = defaultdict(Counter)

verified_daily = 0
verified_equations = 0
verified_links = 0
verified_anchor_links = 0

unique_days = 0
unique_transactions = 0

anchored_days = 0
inferred_days = 0

previous_account = None
previous_day = None
previous_close = None
previous_origin = None

for key in sorted(
    daily_map,
    key=lambda item: (int(item[0]), item[1]),
):

    account, day_text = key
    day = date.fromisoformat(day_text)

    row = daily_map[key]
    group = groups[key]

    if account != previous_account:

        previous_day = None
        previous_close = None
        previous_origin = None

    anchor = optional_money(
        row["anchor_balance"]
    )

    require(
        anchor == previous_close,
        f"Anchor mismatch: {key}",
    )

    expected_previous_day = (
        previous_day.isoformat()
        if previous_day is not None
        else ""
    )

    require(
        row["previous_observed_date"]
        == expected_previous_day,
        f"Previous date mismatch: {key}",
    )

    expected_gap = (
        str((day - previous_day).days - 1)
        if previous_day is not None
        else ""
    )

    require(
        row["gap_calendar_days"] == expected_gap,
        f"Gap mismatch: {key}",
    )

    require(
        row["status"] in VALID_STATUSES,
        "Unknown reconstruction status",
    )

    require(
        row["external_opening_verified"] == "False",
        "Unsupported external opening claim",
    )

    require(
        row["is_post_selection_cutoff"]
        == str(day > cutoff),
        "Cutoff flag mismatch",
    )

    require(
        len(group) == int(row["transaction_count"]),
        "Daily transaction count mismatch",
    )

    net = sum(
        (
            money(transaction["signed_amount"])
            for transaction in group
        ),
        ZERO,
    )

    require(
        net == money(row["net_cashflow"]),
        "Daily net mismatch",
    )

    result = search_chains(
        group,
        anchor,
    )

    expected_origin = None

    if result is None:

        expected_status = "SEARCH_LIMIT"

        require(
            row["candidate_count_capped_at_2"] == "",
            "Search limit count mismatch",
        )

    else:

        count, path = result

        require(
            int(row["candidate_count_capped_at_2"])
            == count,
            f"Independent chain count mismatch: {key}",
        )

        if count == 1:

            expected_status = (
                "COMPLETE_ANCHORED_UNIQUE"
                if anchor is not None
                else "COMPLETE_INFERRED_UNIQUE"
            )

            expected_origin = (
                previous_origin
                if anchor is not None
                else day_text
            )

        elif count >= 2:

            expected_status = (
                "AMBIGUOUS_ANCHORED"
                if anchor is not None
                else "AMBIGUOUS_INFERRED"
            )

        elif anchor is not None:

            alternative_count, _ = search_chains(
                group,
                None,
            )

            require(
                int(
                    row[
                        "unanchored_candidate_count_capped_at_2"
                    ]
                ) == alternative_count,
                "Alternative chain count mismatch",
            )

            expected_status = (
                "ANCHOR_MISMATCH"
                if alternative_count
                else "NO_COMPLETE_CHAIN"
            )

        else:

            expected_status = "NO_COMPLETE_CHAIN"

    require(
        row["status"] == expected_status,
        f"Classification mismatch: {key}",
    )

    require(
        row["sequence_unique"]
        == str(expected_status in UNIQUE),
        "Daily sequence flag mismatch",
    )

    require(
        all(
            transaction["daily_status"]
            == expected_status
            and transaction["sequence_unique"]
            == row["sequence_unique"]
            for transaction in group
        ),
        "Transaction status mismatch",
    )

    status_counts[expected_status] += 1

    status_transactions[expected_status] += len(
        group
    )

    stats = account_stats[account]

    stats["account_days"] += 1
    stats["transactions"] += len(group)

    if expected_status in UNIQUE:

        ordered = sorted(
            group,
            key=lambda transaction: int(
                transaction["sequence_index"]
            ),
        )

        require(
            [
                int(transaction["sequence_index"])
                for transaction in ordered
            ] == list(range(1, len(group) + 1)),
            "Invalid sequence positions",
        )

        independent_ids = [
            group[index]["trans_id"]
            for index in path
        ]

        require(
            [
                transaction["trans_id"]
                for transaction in ordered
            ] == independent_ids,
            "Independent sequence mismatch",
        )

        opening = money(row["opening_balance"])
        closing = money(row["closing_balance"])

        require(
            opening == money(
                ordered[0]["implied_before_balance"]
            )
            and closing == money(
                ordered[-1]["reported_after_balance"]
            ),
            "Daily opening or closing mismatch",
        )

        require(
            closing - opening == net,
            "Daily balance equation failed",
        )

        require(
            row["chain_origin_date"] == expected_origin,
            "Chain origin mismatch",
        )

        verified_equations += 1

        for left, right in zip(
            ordered,
            ordered[1:],
        ):

            require(
                money(left["reported_after_balance"])
                == money(right["implied_before_balance"]),
                "Within-day balance link failed",
            )

            verified_links += 1

        if anchor is not None:

            require(
                opening == anchor,
                "Cross-day balance link failed",
            )

            anchored_days += 1
            verified_anchor_links += 1

            stats["anchored_days"] += 1

        else:

            inferred_days += 1
            stats["inferred_days"] += 1

        unique_days += 1
        unique_transactions += len(group)

        stats["unique_days"] += 1
        stats["unique_transactions"] += len(group)

        previous_close = closing
        previous_origin = expected_origin

    else:

        require(
            row["opening_balance"] == ""
            and row["closing_balance"] == ""
            and row["chain_origin_date"] == "",
            "Unsupported balance on unresolved day",
        )

        require(
            all(
                transaction["sequence_index"] == ""
                for transaction in group
            ),
            "Unsupported sequence on unresolved day",
        )

        stats["unresolved_days"] += 1
        stats["unresolved_transactions"] += len(group)

        period = (
            "POST_CUTOFF"
            if day > cutoff
            else "PRE_CUTOFF"
        )

        failure = failure_stats[
            (expected_status, period)
        ]

        failure["account_days"] += 1
        failure["transactions"] += len(group)

        previous_close = None
        previous_origin = None

    previous_day = day
    previous_account = account

    verified_daily += 1

# ==========================================
# 5. VERIFY STATUS SUMMARY
# ==========================================

require(
    len(reconstruction_summary) == len(VALID_STATUSES),
    "Unexpected reconstruction summary size",
)

require(
    {
        row["status"]
        for row in reconstruction_summary
    } == VALID_STATUSES,
    "Incomplete reconstruction status summary",
)

for row in reconstruction_summary:

    status = row["status"]

    require(
        int(row["account_days"])
        == status_counts[status]
        and int(row["transactions"])
        == status_transactions[status],
        f"Summary mismatch: {status}",
    )

require(
    verified_daily == len(daily),
    "Incomplete daily verification",
)

require(
    unique_days == anchored_days + inferred_days,
    "Unique-day totals mismatch",
)

require(
    verified_equations == unique_days,
    "Balance equation coverage mismatch",
)

require(
    verified_links == unique_transactions - unique_days,
    "Within-day link count mismatch",
)

# ==========================================
# 6. CROSS-CHECK G4 WEEKLY CASH FLOW
# ==========================================

weekly_checks = 0
weekly_transaction_count = 0

require(
    set(source_weekly) == observed_week_keys,
    "Weekly observed source keys mismatch",
)

for row in weekly:

    key = (
        row["account_id"],
        row["week_start"],
    )

    if row["observation_status"] == "OBSERVED":

        inflow, outflow, count = source_weekly[key]

        require(
            inflow == money(row["inflow_actual"])
            and outflow == money(row["outflow_actual"])
            and inflow - outflow == money(row["net_cashflow"])
            and count == int(row["transaction_count"]),
            "G4 monetary reconciliation mismatch",
        )

        weekly_transaction_count += count

    else:

        require(
            row["observation_status"] == "UNOBSERVED"
            and row["inflow_actual"] == ""
            and row["outflow_actual"] == ""
            and row["net_cashflow"] == ""
            and int(row["transaction_count"]) == 0,
            "Invalid unobserved weekly row",
        )

    weekly_checks += 1

require(
    weekly_transaction_count == 8793,
    "Unexpected weekly scope transaction count",
)

# ==========================================
# 7. FAILURE DIAGNOSIS
# ==========================================

failure_rows = []

for (status, period), stats in sorted(
    failure_stats.items()
):

    failure_rows.append({
        "status": status,
        "period": period,
        "account_days": stats["account_days"],
        "transactions": stats["transactions"],
        "root_cause_verified": False,
        "action": (
            "REVIEW_WITHOUT_IMPUTATION"
        ),
    })

failure_fields = [
    "status",
    "period",
    "account_days",
    "transactions",
    "root_cause_verified",
    "action",
]

unresolved_days = len(daily) - unique_days

unresolved_transactions = (
    len(transactions) - unique_transactions
)

require(
    sum(
        row["account_days"]
        for row in failure_rows
    ) == unresolved_days,
    "Failure-day totals mismatch",
)

require(
    sum(
        row["transactions"]
        for row in failure_rows
    ) == unresolved_transactions,
    "Failure-transaction totals mismatch",
)

# ==========================================
# 8. ACCOUNT AUDIT
# ==========================================

account_rows = []

require(
    set(account_stats) == ids,
    "Account audit coverage mismatch",
)

for account in sorted(ids, key=int):

    stats = account_stats[account]

    account_rows.append({
        "account_id": account,
        "account_days": stats["account_days"],
        "transactions": stats["transactions"],
        "unique_days": stats["unique_days"],
        "anchored_days": stats["anchored_days"],
        "inferred_days": stats["inferred_days"],
        "unresolved_days": stats["unresolved_days"],
        "unique_transactions": (
            stats["unique_transactions"]
        ),
        "unresolved_transactions": (
            stats["unresolved_transactions"]
        ),
        "unique_day_percent": pct(
            stats["unique_days"],
            stats["account_days"],
        ),
        "unique_transaction_percent": pct(
            stats["unique_transactions"],
            stats["transactions"],
        ),
        "external_opening_verified": False,
        "ending_balance_target_approved": False,
        "audit_status": "PASS",
    })

require(
    sum(
        row["transactions"]
        for row in account_rows
    ) == len(transactions),
    "Account transaction totals mismatch",
)

require(
    sum(
        row["account_days"]
        for row in account_rows
    ) == len(daily),
    "Account day totals mismatch",
)

# ==========================================
# 9. FINAL AUDIT SUMMARY
# ==========================================

summary = {
    "selected_accounts": len(ids),
    "source_transactions": source_count,
    "selected_source_transactions": selected_count,
    "balance_scope_transactions": len(transactions),
    "excluded_after_pilot_end": excluded_after_pilot,
    "g4_weekly_scope_transactions": weekly_transaction_count,
    "balance_only_boundary_transactions": (
        len(transactions) - weekly_transaction_count
    ),
    "account_days": len(daily),
    "source_transaction_checks_passed": len(verified_ids),
    "daily_classification_checks_passed": verified_daily,
    "account_audits_passed": len(account_rows),
    "weekly_cashflow_checks_passed": weekly_checks,
    "unique_days": unique_days,
    "anchored_unique_days": anchored_days,
    "inferred_unique_days": inferred_days,
    "unresolved_days": unresolved_days,
    "unique_transactions": unique_transactions,
    "unresolved_transactions": unresolved_transactions,
    "unique_day_percent": pct(
        unique_days,
        len(daily),
    ),
    "unique_transaction_percent": pct(
        unique_transactions,
        len(transactions),
    ),
    "daily_equations_verified": verified_equations,
    "within_day_links_verified": verified_links,
    "cross_day_anchor_links_verified": verified_anchor_links,
    "external_opening_verified": False,
    "unobserved_day_completeness_verified": False,
    "ending_balance_target_approved": False,
    "records_deleted": 0,
    "records_imputed": 0,
    "audit_execution_status": "PASS",
    "balance_quality_status": (
        "REVIEW_REQUIRED"
        if unresolved_days
        else "CONDITIONAL_INTERNAL_MATCH"
    ),
    "training_authorized": False,
}

write_csv(
    DOCS / "balance_failure_diagnosis_v2.csv",
    failure_rows,
    failure_fields,
)

write_csv(
    DOCS / "balance_account_audit.csv",
    account_rows,
)

write_csv(
    DOCS / "balance_audit_summary.csv",
    [summary],
)

# ==========================================
# 10. CREATE MARKDOWN REPORT
# ==========================================

status_table = "\n".join(
    f"| {row['status']} | "
    f"{row['account_days']} | "
    f"{row['transactions']} | "
    f"{row['account_day_percent']}% |"
    for row in reconstruction_summary
)

failure_table = "\n".join(
    f"| {row['status']} | "
    f"{row['period']} | "
    f"{row['account_days']} | "
    f"{row['transactions']} |"
    for row in failure_rows
)

if not failure_table:
    failure_table = "| NONE | N/A | 0 | 0 |"

s = summary

report = f"""# ACC-AI-02 Balance Reconstruction and Audit

## 1. General Information

- Project: ERP.Core
- Module: Accounting
- Owner: TV5
- Stage: Week 1 - G5.1 and G5.2
- Version: 0.1
- Report date: {date.today().isoformat()}
- Dataset strategy: Option B
- G0 approval: PENDING
- Training authorization: NOT AUTHORIZED

## 2. Objective

Assess whether reported transaction balances can
support an internally consistent daily sequence.

This report does not approve the ending balance target.

## 3. Dataset Scope

| Metric | Value |
|---|---:|
| Selected accounts | {s['selected_accounts']} |
| Selected source transactions | {selected_count} |
| Balance scope transactions | {len(transactions)} |
| Transactions after pilot end excluded | {excluded_after_pilot} |
| Account-days | {len(daily)} |
| Selection cutoff | {cutoff.isoformat()} |
| Pilot end | {pilot_end.isoformat()} |

Transactions before the first complete aggregation
week are retained for balance reconstruction.

No transaction after the pilot end is used.

The balance scope therefore differs from G4.

## 4. Balance Equation

For each transaction:

balance_after = balance_before + signed_amount

PRIJEM is provisionally positive.
VYDAJ and VYBER are provisionally negative.

The final transaction dictionary remains pending.

## 5. Reconstruction Method

All possible transaction orders are examined for
daily groups containing up to eight transactions.

The search stops after two valid orders are found.

Transaction IDs are identifiers, not timestamps.

All monetary calculations use Decimal arithmetic.

## 6. Anchor and Inference Policy

A unique closing balance from the preceding
observed day may anchor the next observed day.

When no such anchor exists, a unique chain may
establish a new inferred segment.

An inferred opening is not an independently
verified opening balance.

Calendar gaps are recorded. They do not establish
that no omitted transactions occurred.

## 7. Reconstruction Status Distribution

| Status | Account-days | Transactions | Day percentage |
|---|---:|---:|---:|
{status_table}

## 8. Independent Audit Method

The audit uses an adjacency-based chain search
rather than the original permutation search.

It independently checks source transaction values,
chain classifications, sequence positions, daily
equations and cross-day links.

## 9. Independent Audit Results

| Check | Passed |
|---|---:|
| Source transaction checks | {len(verified_ids)} |
| Daily classification checks | {verified_daily} |
| Account audits | {len(account_rows)}/20 |
| Weekly cash flow checks | {weekly_checks}/4814 |
| Daily balance equations | {verified_equations} |
| Within-day links | {verified_links} |
| Cross-day anchor links | {verified_anchor_links} |

## 10. Unique Reconstruction Coverage

| Metric | Result |
|---|---:|
| Unique days | {unique_days} |
| Anchored unique days | {anchored_days} |
| Inferred unique days | {inferred_days} |
| Unique day coverage | {s['unique_day_percent']}% |
| Unique transactions | {unique_transactions} |
| Unique transaction coverage | {s['unique_transaction_percent']}% |

These percentages measure internal reconstruction,
not independently verified bank balances.

## 11. Unresolved Cases

| Status | Period | Account-days | Transactions |
|---|---|---:|---:|
{failure_table}

Unresolved days: {unresolved_days}.

Unresolved transactions: {unresolved_transactions}.

## 12. Failure Interpretation

Anchor mismatches indicate disagreement with the
preceding reconstructed closing balance.

Ambiguity indicates multiple internally consistent
transaction orders.

No complete chain indicates that the available
records cannot form a complete daily sequence.

These categories do not establish the root cause.

## 13. Missing and Ambiguous Balances

Unresolved daily opening and closing balances
remain missing.

No transaction is deleted or corrected.

No artificial sequence or balance is generated.

An unresolved day interrupts balance propagation.

## 14. Weekly Cash Flow Consistency

G4 weekly keys verified: {weekly_checks}/4814.

G4 scoped transactions: {weekly_transaction_count}.

Additional balance-only boundary transactions:
{s['balance_only_boundary_transactions']}.

The G4 dataset is not overwritten.

## 15. Limitations and Leakage

- No verified transaction timestamps within a day.
- No independent external opening balance.
- No proof of complete activity during calendar gaps.
- Currency and transaction dictionary remain pending.
- Post-cutoff results must not drive account reselection.
- Reconstructed features require separate as-of review.
- The ending balance target remains unapproved.

## 16. Final Decision

G5.1 reconstruction execution: PASS.

G5.2 independent audit execution: PASS.

Balance quality: {s['balance_quality_status']}.

Full balance reconciliation is not established.

Ending balance target approval: PENDING.

G0 approval: PENDING.

G1 approval: PENDING.

Training authorization: NOT AUTHORIZED.

Next: G5.3 Balance Target Feasibility.
"""

report_path = (
    DOCS / "balance_reconstruction_report.md"
)

with report_path.open(
    "x",
    encoding="utf-8",
    newline="\n",
) as stream:

    stream.write(report)

require(
    sum(
        line.startswith("## ")
        for line in report.splitlines()
    ) == 16,
    "Invalid report structure",
)

require(
    report_path.read_text(
        encoding="utf-8"
    ) == report,
    "Saved report verification failed",
)

require(
    len(
        read_csv(DOCS / "balance_account_audit.csv")
    ) == 20,
    "Saved account audit verification failed",
)

require(
    len(
        read_csv(DOCS / "balance_audit_summary.csv")
    ) == 1,
    "Saved audit summary verification failed",
)

print("\n========== INDEPENDENT AUDIT RESULTS ==========")

for field, value in summary.items():

    print(f"{field}: {value}")

print("[PASS] G5.2 INDEPENDENT AUDIT EXECUTED")
print("Training authorization: FALSE")