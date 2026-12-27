from datetime import date, datetime, timedelta
from decimal import Decimal
import re

HORIZONS = (4, 8, 12)

# Provisional fixture policy. Not approved at G0.
MIN_HISTORY_WEEKS = 12

MONEY_PATTERN = r"^-?[0-9]+(?:\.[0-9]+)?$"
CURRENCY_PATTERN = r"^[A-Z]{3}$"
SHA256_PATTERN = r"^[a-fA-F0-9]{64}$"

INPUT_KEYS = {
    "request_id",
    "idempotency_key",
    "entity_id",
    "currency",
    "cutoff_date",
    "period_snapshot_version",
    "opening_cash_balance",
    "horizons_weeks",
    "weekly_history",
    "open_invoices_as_of_cutoff",
}

HISTORY_KEYS = {
    "week_start",
    "inflow_actual",
    "outflow_actual",
    "is_holiday_week",
    "is_period_change",
}

INVOICE_KEYS = {
    "invoice_ref",
    "direction",
    "due_date",
    "open_amount",
    "is_partial_paid",
    "created_at",
}

OUTPUT_KEYS = {
    "status",
    "task_code",
    "model_version",
    "checkpoint_sha256",
    "schema_version",
    "cutoff_date",
    "entity_id",
    "currency",
    "abstain_reason",
    "forecasts",
    "warnings",
    "evidence_summary",
}

FORECAST_KEYS = {
    "horizon_weeks",
    "inflow",
    "outflow",
    "ending_balance",
    "planned_net_from_due_dates",
}

QUANTILE_KEYS = {"p10", "p50", "p90"}

EVIDENCE_KEYS = {
    "history_weeks_used",
    "open_ar_count",
    "open_ap_count",
    "data_completeness_ratio",
}


class ContractError(ValueError):
    pass


def require(condition, message):
    if not condition:
        raise ContractError(message)


def exact_keys(value, keys, name):
    require(type(value) is dict, f"{name}: object required")
    missing = keys - set(value)
    extra = set(value) - keys

    require(
        not missing,
        f"{name}: missing fields {sorted(missing)}",
    )

    require(
        not extra,
        f"{name}: unknown fields {sorted(extra)}",
    )


def nonempty(value, name):
    require(
        type(value) is str and bool(value.strip()),
        f"{name}: nonempty string required",
    )


def integer(value, name, minimum=0):
    require(
        type(value) is int and value >= minimum,
        f"{name}: invalid integer",
    )


def boolean(value, name):
    require(
        type(value) is bool,
        f"{name}: boolean required",
    )


def array(value, name):
    require(type(value) is list, f"{name}: array required")


def currency(value):
    require(
        type(value) is str
        and re.fullmatch(CURRENCY_PATTERN, value) is not None,
        "currency: invalid code format",
    )


def money(value, name, nonnegative=False, positive=False):
    require(
        type(value) is str
        and re.fullmatch(MONEY_PATTERN, value) is not None,
        f"{name}: decimal string required",
    )

    result = Decimal(value)

    require(result.is_finite(), f"{name}: nonfinite amount")

    if nonnegative:
        require(result >= 0, f"{name}: negative amount")

    if positive:
        require(result > 0, f"{name}: positive amount required")

    return result


def parse_date(value, name):
    require(
        type(value) is str
        and re.fullmatch(r"[0-9]{4}-[0-9]{2}-[0-9]{2}", value)
        is not None,
        f"{name}: YYYY-MM-DD required",
    )

    try:
        return date.fromisoformat(value)
    except ValueError as error:
        raise ContractError(f"{name}: invalid date") from error


def parse_timestamp(value, name):
    require(
        type(value) is str and "T" in value,
        f"{name}: timestamp required",
    )

    try:
        result = datetime.fromisoformat(value.replace("Z", "+00:00"))
    except ValueError as error:
        raise ContractError(f"{name}: invalid timestamp") from error

    require(
        result.tzinfo is not None
        and result.utcoffset() is not None,
        f"{name}: timezone required",
    )

    return result


def validate_request(
    payload,
    cutoff_timestamp,
    min_history_weeks=MIN_HISTORY_WEEKS,
):
    """
    Validate a draft request against the proposed contract.

    cutoff_timestamp is trusted external snapshot context.
    It is not an invented field in the official JSON payload.

    This function does not prove source authenticity,
    ACL, snapshot completeness or historical availability.
    """

    exact_keys(payload, INPUT_KEYS, "request")

    integer(min_history_weeks, "min_history_weeks", 1)

    nonempty(payload["request_id"], "request_id")
    nonempty(payload["idempotency_key"], "idempotency_key")

    integer(payload["entity_id"], "entity_id", 1)

    integer(
        payload["period_snapshot_version"],
        "period_snapshot_version",
        1,
    )

    currency(payload["currency"])

    cutoff = parse_date(payload["cutoff_date"], "cutoff_date")

    cutoff_time = parse_timestamp(
        cutoff_timestamp,
        "trusted cutoff_timestamp",
    )

    require(
        cutoff_time.date() == cutoff,
        "cutoff timestamp and date mismatch",
    )

    money(
        payload["opening_cash_balance"],
        "opening_cash_balance",
    )

    horizons = payload["horizons_weeks"]

    require(
        type(horizons) is list
        and all(type(h) is int for h in horizons)
        and horizons == list(HORIZONS),
        "horizons_weeks must be [4, 8, 12]",
    )

    history = payload["weekly_history"]

    array(history, "weekly_history")

    week_dates = []

    for row in history:
        exact_keys(row, HISTORY_KEYS, "weekly_history item")

        start = parse_date(row["week_start"], "week_start")

        require(start.weekday() == 0, "week_start must be Monday")

        require(
            start + timedelta(days=6) <= cutoff,
            "future or incomplete history week",
        )

        week_dates.append(start)

        money(row["inflow_actual"], "inflow_actual", nonnegative=True)
        money(row["outflow_actual"], "outflow_actual", nonnegative=True)

        boolean(row["is_holiday_week"], "is_holiday_week")
        boolean(row["is_period_change"], "is_period_change")

    require(
        len(week_dates) == len(set(week_dates)),
        "duplicate history week",
    )

    require(
        week_dates == sorted(week_dates),
        "history must be chronological",
    )

    invoices = payload["open_invoices_as_of_cutoff"]

    array(invoices, "open_invoices_as_of_cutoff")

    invoice_refs = set()
    ar_count = 0
    ap_count = 0

    for row in invoices:
        exact_keys(row, INVOICE_KEYS, "invoice item")

        nonempty(row["invoice_ref"], "invoice_ref")

        require(
            row["invoice_ref"] not in invoice_refs,
            "duplicate invoice_ref",
        )

        invoice_refs.add(row["invoice_ref"])

        require(
            row["direction"] in ("receivable", "payable"),
            "invalid invoice direction",
        )

        parse_date(row["due_date"], "due_date")

        money(row["open_amount"], "open_amount", positive=True)

        boolean(row["is_partial_paid"], "is_partial_paid")

        created = parse_timestamp(row["created_at"], "created_at")

        require(
            created <= cutoff_time,
            "future invoice creation timestamp",
        )

        if row["direction"] == "receivable":
            ar_count += 1
        else:
            ap_count += 1

    reasons = []

    if len(history) < min_history_weeks:
        reasons.append("insufficient_history")

    if week_dates:
        contiguous = all(
            right - left == timedelta(days=7)
            for left, right in zip(week_dates, week_dates[1:])
        )

        last_complete_sunday = cutoff - timedelta(
            days=(cutoff.weekday() + 1) % 7
        )

        recent = (
            week_dates[-1] + timedelta(days=6)
            == last_complete_sunday
        )

        if not contiguous or not recent:
            reasons.append("incomplete_history")

    return {
        "status": "abstained" if reasons else "eligible_for_review",
        "abstain_reason": reasons[0] if reasons else None,
        "all_reasons": reasons,
        "history_weeks_used": len(history),
        "open_ar_count": ar_count,
        "open_ap_count": ap_count,
        "source_availability_verified": False,
        "training_authorized": False,
    }


def validate_quantiles(value, name, nonnegative=False):
    exact_keys(value, QUANTILE_KEYS, name)

    values = [
        money(
            value[q],
            f"{name}.{q}",
            nonnegative=nonnegative,
        )
        for q in ("p10", "p50", "p90")
    ]

    require(
        values[0] <= values[1] <= values[2],
        f"{name}: crossing quantiles",
    )


def validate_response(payload, request=None):
    exact_keys(payload, OUTPUT_KEYS, "response")

    require(
        payload["status"] in ("proposed", "abstained"),
        "invalid response status",
    )

    require(
        payload["task_code"] == "ACC-AI-02",
        "invalid task_code",
    )

    require(
        payload["schema_version"] == "1.0",
        "unsupported schema_version",
    )

    parse_date(payload["cutoff_date"], "cutoff_date")

    integer(payload["entity_id"], "entity_id", 1)
    currency(payload["currency"])

    array(payload["forecasts"], "forecasts")
    array(payload["warnings"], "warnings")

    for warning in payload["warnings"]:
        nonempty(warning, "warning")

    evidence = payload["evidence_summary"]

    exact_keys(evidence, EVIDENCE_KEYS, "evidence_summary")

    for key in (
        "history_weeks_used",
        "open_ar_count",
        "open_ap_count",
    ):
        integer(evidence[key], key)

    ratio = evidence["data_completeness_ratio"]

    require(
        type(ratio) in (int, float)
        and 0 <= ratio <= 1,
        "invalid data_completeness_ratio",
    )

    if request is not None:
        for key in ("entity_id", "currency", "cutoff_date"):
            require(
                payload[key] == request[key],
                f"response request mismatch: {key}",
            )

        require(
            evidence["history_weeks_used"]
            <= len(request["weekly_history"]),
            "history evidence exceeds request",
        )

        for direction, key in (
            ("receivable", "open_ar_count"),
            ("payable", "open_ap_count"),
        ):
            expected = sum(
                row["direction"] == direction
                for row in request["open_invoices_as_of_cutoff"]
            )

            require(
                evidence[key] == expected,
                f"invoice evidence mismatch: {key}",
            )

    if payload["status"] == "abstained":
        nonempty(payload["abstain_reason"], "abstain_reason")

        require(
            payload["forecasts"] == [],
            "abstained response must not contain forecasts",
        )

        if payload["model_version"] is not None:
            nonempty(payload["model_version"], "model_version")

        if payload["checkpoint_sha256"] is not None:
            require(
                type(payload["checkpoint_sha256"]) is str
                and re.fullmatch(
                    SHA256_PATTERN,
                    payload["checkpoint_sha256"],
                ) is not None,
                "invalid checkpoint SHA256 format",
            )

        require(
            (payload["model_version"] is None)
            == (payload["checkpoint_sha256"] is None),
            "inconsistent abstained model metadata",
        )

        return True

    require(
        payload["abstain_reason"] is None,
        "proposed response cannot have abstain_reason",
    )

    nonempty(payload["model_version"], "model_version")

    require(
        type(payload["checkpoint_sha256"]) is str
        and re.fullmatch(
            SHA256_PATTERN,
            payload["checkpoint_sha256"],
        ) is not None,
        "invalid checkpoint SHA256 format",
    )

    seen_horizons = []

    for row in payload["forecasts"]:
        exact_keys(row, FORECAST_KEYS, "forecast item")

        integer(row["horizon_weeks"], "horizon_weeks", 1)

        seen_horizons.append(row["horizon_weeks"])

        validate_quantiles(row["inflow"], "inflow", nonnegative=True)

        validate_quantiles(row["outflow"], "outflow", nonnegative=True)

        validate_quantiles(row["ending_balance"], "ending_balance")

        money(
            row["planned_net_from_due_dates"],
            "planned_net_from_due_dates",
        )

    require(
        seen_horizons == list(HORIZONS),
        "proposed forecasts must contain ordered H4 H8 H12",
    )

    # Cumulative flow quantiles should not decrease
    # across increasing horizons.
    for left, right in zip(
        payload["forecasts"],
        payload["forecasts"][1:],
    ):
        for target in ("inflow", "outflow"):
            for q in ("p10", "p50", "p90"):
                require(
                    Decimal(left[target][q])
                    <= Decimal(right[target][q]),
                    "decreasing cumulative cashflow quantile",
                )

    return True


def validate_exchange(
    request,
    response,
    cutoff_timestamp,
    min_history_weeks=MIN_HISTORY_WEEKS,
):
    result = validate_request(
        request,
        cutoff_timestamp,
        min_history_weeks,
    )

    validate_response(response, request)

    if result["status"] == "abstained":
        require(
            response["status"] == "abstained",
            "ineligible request cannot produce forecast",
        )

        require(
            response["abstain_reason"] == result["abstain_reason"],
            "abstention reason mismatch",
        )

    return True