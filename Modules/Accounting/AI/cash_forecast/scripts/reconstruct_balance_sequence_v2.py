from pathlib import Path
from datetime import date
from decimal import Decimal, getcontext
from collections import defaultdict, Counter
from itertools import permutations
import csv

getcontext().prec = 50

ROOT = Path(__file__).resolve().parents[1]
RAW = ROOT / "data" / "raw" / "berka"
DOCS = ROOT / "docs"
PROCESSED = ROOT / "data" / "processed"

ZERO = Decimal("0")
MAX_DAILY_TRANSACTIONS = 8

UNIQUE_STATUSES = {
    "COMPLETE_ANCHORED_UNIQUE",
    "COMPLETE_INFERRED_UNIQUE",
}

STATUSES = [
    "COMPLETE_ANCHORED_UNIQUE",
    "COMPLETE_INFERRED_UNIQUE",
    "AMBIGUOUS_ANCHORED",
    "AMBIGUOUS_INFERRED",
    "ANCHOR_MISMATCH",
    "NO_COMPLETE_CHAIN",
    "SEARCH_LIMIT",
]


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


def source_rows(name, expected_columns, required):

    paths = list(RAW.rglob(f"{name}.csv"))

    require(
        len(paths) == 1,
        f"Expected one source file: {name}",
    )

    with paths[0].open(
        "r",
        encoding="utf-8-sig",
        newline="",
    ) as stream:

        header = stream.readline()

        valid = []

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
                len(fields) == expected_columns
                and len(set(fields)) == expected_columns
                and set(required).issubset(fields)
            ):
                valid.append((separator, fields))

        require(
            len(valid) == 1,
            f"Invalid source schema: {name}",
        )

        separator, fields = valid[0]

        reader = csv.DictReader(
            stream,
            fieldnames=fields,
            delimiter=separator,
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
        f"Invalid date: {value}",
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
        "Invalid monetary value",
    )

    return result


def complete_chains(transactions, anchor=None):

    # Exhaustive search for small same-day groups.
    # No transaction ID ordering is assumed.
    #
    # Stop after two valid chains because this
    # is sufficient to establish ambiguity.

    found = []

    for sequence in permutations(transactions):

        if (
            anchor is not None
            and sequence[0]["before"] != anchor
        ):
            continue

        valid = all(
            left["after"] == right["before"]
            for left, right in zip(
                sequence,
                sequence[1:],
            )
        )

        if valid:

            found.append(sequence)

            if len(found) >= 2:
                break

    return found


# ==========================================
# 1. LOAD FIXED PILOT
# ==========================================

candidates = read_csv(
    DOCS / "candidate_accounts.csv"
)

selection = read_csv(
    DOCS / "candidate_selection_summary.csv"
)

require(
    len(selection) == 1,
    "Invalid selection summary",
)

selection = selection[0]

ids = {
    row["account_id"]
    for row in candidates
}

require(
    len(candidates) == 20
    and len(ids) == 20,
    "Invalid pilot account count",
)

require(
    selection["selection_status"] == "PILOT_ONLY"
    and selection["training_authorized"] == "False",
    "Invalid pilot authorization",
)

cutoff = date.fromisoformat(
    selection["selection_cutoff"]
)

pilot_end = date.fromisoformat(
    selection["provisional_pilot_end"]
)

require(
    cutoff == date(1998, 1, 25)
    and pilot_end == date(1998, 12, 27),
    "Unexpected pilot dates",
)

# ==========================================
# 2. ACCOUNT OPENING DATES
# ==========================================

opening_dates = {}

for row in source_rows(
    "account",
    4,
    {"account_id", "date"},
):

    account = row["account_id"].strip()

    require(
        account not in opening_dates,
        "Duplicate source account",
    )

    opening_dates[account] = source_date(
        row["date"]
    )

require(
    len(opening_dates) == 4500
    and ids.issubset(opening_dates),
    "Invalid account inventory",
)

# ==========================================
# 3. LOAD SELECTED SOURCE TRANSACTIONS
# ==========================================

groups = defaultdict(list)

seen = set()

source_count = 0
selected_count = 0
excluded_after_pilot = 0
included_count = 0

for row in source_rows(
    "trans",
    10,
    {
        "trans_id",
        "account_id",
        "date",
        "type",
        "amount",
        "balance",
    },
):

    source_count += 1

    account = row["account_id"].strip()

    if account not in ids:
        continue

    selected_count += 1

    transaction_id = row["trans_id"].strip()

    require(
        bool(transaction_id)
        and transaction_id not in seen,
        "Duplicate or empty transaction ID",
    )

    seen.add(transaction_id)

    day = source_date(row["date"])

    require(
        day >= opening_dates[account],
        "Transaction before account opening",
    )

    if day > pilot_end:

        excluded_after_pilot += 1
        continue

    amount = money(row["amount"])
    balance = money(row["balance"])

    direction = row["type"].strip().upper()

    require(
        amount >= ZERO,
        "Negative source amount",
    )

    require(
        direction in {
            "PRIJEM",
            "VYDAJ",
            "VYBER",
        },
        "Unknown transaction direction",
    )

    signed = (
        amount
        if direction == "PRIJEM"
        else -amount
    )

    groups[(account, day)].append({
        "trans_id": transaction_id,
        "direction": direction,
        "amount": amount,
        "signed": signed,
        "before": balance - signed,
        "after": balance,
    })

    included_count += 1

require(
    source_count == 1056320,
    "Unexpected source transaction count",
)

require(
    selected_count == 8835,
    "Unexpected selected transaction count",
)

require(
    included_count + excluded_after_pilot
    == selected_count,
    "Transaction scope mismatch",
)

print("[PASS] Source accounts: 4500")
print(f"[PASS] Source transactions: {source_count}")
print(f"[PASS] Selected transactions: {selected_count}")
print(f"Balance scope transactions: {included_count}")
print(f"Excluded after pilot end: {excluded_after_pilot}")

# ==========================================
# 4. RECONSTRUCT DAILY CHAINS
# ==========================================

daily_rows = []
transaction_rows = []

previous_account = None
previous_day = None
previous_close = None
previous_chain_origin = None

status_counts = Counter()
status_transaction_counts = Counter()

for account, day in sorted(
    groups,
    key=lambda key: (int(key[0]), key[1]),
):

    transactions = groups[(account, day)]

    if account != previous_account:

        previous_day = None
        previous_close = None
        previous_chain_origin = None

    anchor = previous_close

    opening_balance = None
    closing_balance = None
    sequence = None
    chain_origin = None

    candidate_count_capped = None
    unanchored_count_capped = None

    if len(transactions) > MAX_DAILY_TRANSACTIONS:

        status = "SEARCH_LIMIT"

    else:

        chains = complete_chains(
            transactions,
            anchor,
        )

        candidate_count_capped = len(chains)

        if len(chains) == 1:

            sequence = chains[0]

            if anchor is not None:

                status = "COMPLETE_ANCHORED_UNIQUE"

                chain_origin = previous_chain_origin

            else:

                status = "COMPLETE_INFERRED_UNIQUE"

                chain_origin = day.isoformat()

            opening_balance = sequence[0]["before"]
            closing_balance = sequence[-1]["after"]

        elif len(chains) >= 2:

            status = (
                "AMBIGUOUS_ANCHORED"
                if anchor is not None
                else "AMBIGUOUS_INFERRED"
            )

        elif anchor is not None:

            alternatives = complete_chains(
                transactions,
                None,
            )

            unanchored_count_capped = len(alternatives)

            status = (
                "ANCHOR_MISMATCH"
                if alternatives
                else "NO_COMPLETE_CHAIN"
            )

        else:

            status = "NO_COMPLETE_CHAIN"

    net = sum(
        (
            transaction["signed"]
            for transaction in transactions
        ),
        ZERO,
    )

    if sequence is not None:

        require(
            closing_balance - opening_balance == net,
            "Internal daily balance equation failed",
        )

        ordered = {
            transaction["trans_id"]: index
            for index, transaction in enumerate(
                sequence,
                start=1,
            )
        }

    else:

        ordered = {}

    gap_days = (
        (day - previous_day).days - 1
        if previous_day is not None
        else None
    )

    daily_rows.append({
        "account_id": account,
        "date": day.isoformat(),
        "transaction_count": len(transactions),
        "net_cashflow": net,
        "previous_observed_date": (
            previous_day.isoformat()
            if previous_day is not None
            else ""
        ),
        "gap_calendar_days": gap_days,
        "anchor_balance": anchor,
        "opening_balance": opening_balance,
        "closing_balance": closing_balance,
        "chain_origin_date": chain_origin,
        "candidate_count_capped_at_2": (
            candidate_count_capped
        ),
        "unanchored_candidate_count_capped_at_2": (
            unanchored_count_capped
        ),
        "status": status,
        "sequence_unique": sequence is not None,
        "external_opening_verified": False,
        "is_post_selection_cutoff": day > cutoff,
    })

    for transaction in transactions:

        transaction_rows.append({
            "account_id": account,
            "date": day.isoformat(),
            "trans_id": transaction["trans_id"],
            "transaction_type": transaction["direction"],
            "amount": transaction["amount"],
            "signed_amount": transaction["signed"],
            "implied_before_balance": (
                transaction["before"]
            ),
            "reported_after_balance": (
                transaction["after"]
            ),
            "sequence_index": ordered.get(
                transaction["trans_id"]
            ),
            "daily_status": status,
            "sequence_unique": sequence is not None,
        })

    status_counts[status] += 1

    status_transaction_counts[status] += len(
        transactions
    )

    # Do not carry a closing balance through
    # an unresolved or ambiguous day.
    #
    # A later day may establish a new inferred
    # segment, but that is not an external anchor.

    previous_close = closing_balance
    previous_chain_origin = chain_origin
    previous_day = day
    previous_account = account

# ==========================================
# 5. VERIFY RECONSTRUCTION OUTPUT
# ==========================================

require(
    len(transaction_rows) == included_count,
    "Reconstruction transaction count mismatch",
)

require(
    sum(
        row["transaction_count"]
        for row in daily_rows
    ) == included_count,
    "Daily transaction count mismatch",
)

require(
    len({
        row["trans_id"]
        for row in transaction_rows
    }) == included_count,
    "Duplicate reconstructed transaction IDs",
)

require(
    len({
        (row["account_id"], row["date"])
        for row in daily_rows
    }) == len(daily_rows),
    "Duplicate daily keys",
)

summary_rows = []

for status in STATUSES:

    summary_rows.append({
        "status": status,
        "account_days": status_counts[status],
        "transactions": (
            status_transaction_counts[status]
        ),
        "account_day_percent": round(
            status_counts[status]
            / len(daily_rows) * 100,
            6,
        ),
        "transaction_percent": round(
            status_transaction_counts[status]
            / included_count * 100,
            6,
        ),
    })

write_csv(
    PROCESSED / "balance_daily_reconstruction.csv",
    daily_rows,
)

write_csv(
    PROCESSED / "balance_transaction_reconstruction.csv",
    transaction_rows,
)

write_csv(
    DOCS / "balance_reconstruction_summary.csv",
    summary_rows,
)

print("\n========== RECONSTRUCTION STATUS ==========")

for row in summary_rows:

    print(
        f"{row['status']}: "
        f"{row['account_days']} days; "
        f"{row['transactions']} transactions"
    )

print(f"Account-days: {len(daily_rows)}")
print(f"Transactions reconstructed: {len(transaction_rows)}")
print("[PASS] G5.1 RECONSTRUCTION EXECUTED")
print("Balance validation: PENDING INDEPENDENT AUDIT")