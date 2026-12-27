from pathlib import Path
from datetime import date, timedelta
from copy import deepcopy
import csv
import json
import re
import sys

ROOT = Path(__file__).resolve().parents[1]

sys.path.insert(0, str(ROOT / "src"))

from contract_validator import (
    INPUT_KEYS,
    OUTPUT_KEYS,
    HISTORY_KEYS,
    INVOICE_KEYS,
    FORECAST_KEYS,
    EVIDENCE_KEYS,
    QUANTILE_KEYS,
    MONEY_PATTERN,
    CURRENCY_PATTERN,
    SHA256_PATTERN,
    validate_exchange,
)

DOCS = ROOT / "docs"
CONFIGS = ROOT / "configs"
FIXTURES = ROOT / "tests" / "fixtures"


def require(condition, message):
    if not condition:
        raise RuntimeError(message)


def read_csv(path):
    with path.open("r", encoding="utf-8-sig", newline="") as f:
        return list(csv.DictReader(f))


def write_csv(path, rows):
    with path.open("x", encoding="utf-8", newline="") as f:
        writer = csv.DictWriter(f, fieldnames=list(rows[0]))
        writer.writeheader()
        writer.writerows(rows)


def write_text(path, value):
    with path.open("x", encoding="utf-8", newline="\n") as f:
        f.write(value)


def write_json(path, value):
    write_text(
        path,
        json.dumps(value, indent=2, ensure_ascii=False) + "\n",
    )


def obj(properties):
    return {
        "type": "object",
        "properties": properties,
        "required": list(properties),
        "additionalProperties": False,
    }


def arr(items):
    return {
        "type": "array",
        "items": items,
    }


def string():
    return {"type": "string", "minLength": 1}


def integer(minimum=0):
    return {"type": "integer", "minimum": minimum}


def decimal_string(nonnegative=False):
    pattern = (
        r"^[0-9]+(?:\.[0-9]+)?$"
        if nonnegative
        else MONEY_PATTERN
    )

    return {
        "type": "string",
        "pattern": pattern,
    }


def quantiles(nonnegative=False):
    return obj({
        q: decimal_string(nonnegative)
        for q in ("p10", "p50", "p90")
    })


DATE = {"type": "string", "format": "date"}

TIMESTAMP = {"type": "string", "format": "date-time"}

BOOL = {"type": "boolean"}

CURRENCY = {
    "type": "string",
    "pattern": CURRENCY_PATTERN,
}

SHA256 = {
    "type": "string",
    "pattern": SHA256_PATTERN,
}

# ==========================================
# 1. OFFICIAL SCHEMA REVIEW
# ==========================================

official = (
    ROOT / "data_schema_and_sources.md"
).read_text(encoding="utf-8-sig")

blocks = re.findall(
    r"```json[ \t]*\r?\n(.*?)```",
    official,
    flags=re.DOTALL | re.IGNORECASE,
)

examples = [json.loads(block) for block in blocks]

require(len(examples) == 2, "Expected two official JSON examples")

official_request = next(
    value for value in examples if "request_id" in value
)

official_response = next(
    value for value in examples if "forecasts" in value
)

require(set(official_request) == INPUT_KEYS, "Input keys changed")

require(set(official_response) == OUTPUT_KEYS, "Output keys changed")

require(
    set(official_request["weekly_history"][0]) == HISTORY_KEYS,
    "History keys changed",
)

require(
    set(official_request["open_invoices_as_of_cutoff"][0])
    == INVOICE_KEYS,
    "Invoice keys changed",
)

require(
    set(official_response["forecasts"][0]) == FORECAST_KEYS,
    "Forecast keys changed",
)

require(
    set(official_response["evidence_summary"]) == EVIDENCE_KEYS,
    "Evidence keys changed",
)

for field in ("inflow", "outflow", "ending_balance"):
    require(
        set(official_response["forecasts"][0][field])
        == QUANTILE_KEYS,
        f"Quantile keys changed: {field}",
    )

mapping = read_csv(DOCS / "schema_field_mapping.csv")

require(len(mapping) == 58, "Unexpected mapping inventory")

extra_fields = {
    row["target_field"]
    for row in mapping
    if row["schema_group"] == "OFFICIAL_EXAMPLE_REVIEW"
}

require(
    extra_fields == {
        "forecasts.inflow",
        "forecasts.outflow",
        "forecasts.ending_balance",
    },
    "Unexpected additional JSON fields",
)

# ==========================================
# 2. INPUT JSON SCHEMA
# ==========================================

history_schema = obj({
    "week_start": DATE,
    "inflow_actual": decimal_string(True),
    "outflow_actual": decimal_string(True),
    "is_holiday_week": BOOL,
    "is_period_change": BOOL,
})

invoice_schema = obj({
    "invoice_ref": string(),
    "direction": {
        "enum": ["receivable", "payable"],
    },
    "due_date": DATE,
    "open_amount": decimal_string(True),
    "is_partial_paid": BOOL,
    "created_at": TIMESTAMP,
})

input_schema = {
    "$schema": "https://json-schema.org/draft/2020-12/schema",
    "title": "ACC-AI-02 Input Contract - Draft",
    "description": "Proposed contract pending G0 and integration review.",
    **obj({
        "request_id": string(),
        "idempotency_key": string(),
        "entity_id": integer(1),
        "currency": CURRENCY,
        "cutoff_date": DATE,
        "period_snapshot_version": integer(1),
        "opening_cash_balance": decimal_string(),
        "horizons_weeks": {"const": [4, 8, 12]},
        "weekly_history": arr(history_schema),
        "open_invoices_as_of_cutoff": arr(invoice_schema),
    }),
}

# ==========================================
# 3. OUTPUT JSON SCHEMA
# ==========================================

forecast_schema = obj({
    "horizon_weeks": {"enum": [4, 8, 12]},
    "inflow": quantiles(True),
    "outflow": quantiles(True),
    "ending_balance": quantiles(),
    "planned_net_from_due_dates": decimal_string(),
})

evidence_schema = obj({
    "history_weeks_used": integer(),
    "open_ar_count": integer(),
    "open_ap_count": integer(),
    "data_completeness_ratio": {
        "type": "number",
        "minimum": 0,
        "maximum": 1,
    },
})

output_schema = {
    "$schema": "https://json-schema.org/draft/2020-12/schema",
    "title": "ACC-AI-02 Output Contract - Draft",
    "description": "Proposed and abstained response design.",
    **obj({
        "status": {"enum": ["proposed", "abstained"]},
        "task_code": {"const": "ACC-AI-02"},
        "model_version": {
            "anyOf": [string(), {"type": "null"}],
        },
        "checkpoint_sha256": {
            "anyOf": [SHA256, {"type": "null"}],
        },
        "schema_version": {"const": "1.0"},
        "cutoff_date": DATE,
        "entity_id": integer(1),
        "currency": CURRENCY,
        "abstain_reason": {
            "anyOf": [string(), {"type": "null"}],
        },
        "forecasts": arr(forecast_schema),
        "warnings": arr(string()),
        "evidence_summary": evidence_schema,
    }),
    "allOf": [
        {
            "if": {
                "properties": {
                    "status": {"const": "proposed"},
                },
            },
            "then": {
                "properties": {
                    "model_version": string(),
                    "checkpoint_sha256": SHA256,
                    "abstain_reason": {"type": "null"},
                    "forecasts": {
                        "minItems": 3,
                        "maxItems": 3,
                        "prefixItems": [
                            {
                                "properties": {
                                    "horizon_weeks": {"const": h},
                                },
                            }
                            for h in (4, 8, 12)
                        ],
                    },
                },
            },
            "else": {
                "properties": {
                    "abstain_reason": string(),
                    "forecasts": {"maxItems": 0},
                },
            },
        },
    ],
}

require(
    set(input_schema["properties"]) == INPUT_KEYS,
    "Input schema mismatch",
)

require(
    set(output_schema["properties"]) == OUTPUT_KEYS,
    "Output schema mismatch",
)

# ==========================================
# 4. SYNTHETIC CONTRACT FIXTURES ONLY
# ==========================================

request = deepcopy(official_request)

request["request_id"] = "FIXTURE-ONLY-REQUEST-001"
request["idempotency_key"] = "FIXTURE-ONLY-KEY-001"

request["weekly_history"] = []

cutoff = date.fromisoformat(request["cutoff_date"])

for index in range(12):
    start = cutoff - timedelta(
        days=6,
        weeks=11 - index,
    )

    request["weekly_history"].append({
        "week_start": start.isoformat(),
        "inflow_actual": "1000.00",
        "outflow_actual": "800.00",
        "is_holiday_week": False,
        "is_period_change": False,
    })

request["open_invoices_as_of_cutoff"] = [
    {
        "invoice_ref": "FIXTURE-AR-001",
        "direction": "receivable",
        "due_date": "2027-01-10",
        "open_amount": "150.00",
        "is_partial_paid": True,
        "created_at": "2026-12-10T09:15:00+07:00",
    },
    {
        "invoice_ref": "FIXTURE-AP-001",
        "direction": "payable",
        "due_date": "2027-01-12",
        "open_amount": "40.00",
        "is_partial_paid": False,
        "created_at": "2026-12-11T09:15:00+07:00",
    },
]

request["opening_cash_balance"] = "10000.00"

proposed = deepcopy(official_response)

proposed["model_version"] = "FIXTURE-ONLY-NOT-A-TRAINED-MODEL"

# Format test placeholder only. Not an artifact hash.
proposed["checkpoint_sha256"] = "0" * 64

proposed["warnings"] = [
    "SYNTHETIC CONTRACT FIXTURE ONLY - NOT A MODEL PREDICTION"
]

proposed["evidence_summary"] = {
    "history_weeks_used": 12,
    "open_ar_count": 1,
    "open_ap_count": 1,
    "data_completeness_ratio": 1.0,
}

proposed["forecasts"] = []

for h in (4, 8, 12):
    proposed["forecasts"].append({
        "horizon_weeks": h,
        "inflow": {
            "p10": str(900 * h) + ".00",
            "p50": str(1000 * h) + ".00",
            "p90": str(1100 * h) + ".00",
        },
        "outflow": {
            "p10": str(700 * h) + ".00",
            "p50": str(800 * h) + ".00",
            "p90": str(900 * h) + ".00",
        },
        "ending_balance": {
            "p10": "10000.00",
            "p50": str(10000 + 200 * h) + ".00",
            "p90": str(10000 + 400 * h) + ".00",
        },
        "planned_net_from_due_dates": "110.00",
    })

abstained = deepcopy(proposed)

abstained["status"] = "abstained"
abstained["abstain_reason"] = "insufficient_history"
abstained["model_version"] = None
abstained["checkpoint_sha256"] = None
abstained["forecasts"] = []
abstained["evidence_summary"]["history_weeks_used"] = 4

short_request = deepcopy(request)

short_request["weekly_history"] = (
    short_request["weekly_history"][-4:]
)

cutoff_timestamp = "2026-12-27T23:59:59.999999+07:00"

validate_exchange(request, proposed, cutoff_timestamp)

validate_exchange(short_request, abstained, cutoff_timestamp)

# ==========================================
# 5. FIELD REVIEW
# ==========================================

review_rows = []

for field in sorted(extra_fields):
    review_rows.append({
        "field": field,
        "classification": "OFFICIAL_QUANTILE_OBJECT",
        "proposed_type": "object",
        "required_children": "p10;p50;p90",
        "resolution": "CLASSIFIED",
        "approval": "PENDING",
    })

for field, resolution in (
    ("input_snapshot", "PRESERVE_IN_TRUSTED_JOB_CONTEXT"),
    ("source_version", "AGREE_VERSION_METADATA_WITH_ERP"),
    ("uncertainty", "QUANTILES_AND_CALIBRATION_REQUIRED"),
    ("plan_actual_comparison", "SEPARATE_REVIEW_WORKFLOW"),
):
    review_rows.append({
        "field": field,
        "classification": "REQUIREMENT_CONCEPT",
        "proposed_type": "NOT_NEW_JSON_FIELD",
        "required_children": "",
        "resolution": resolution,
        "approval": "PENDING",
    })

# ==========================================
# 6. DOCUMENTATION HELPERS
# ==========================================

def field_table(schema, prefix=""):
    rows = []

    for key, definition in schema.get("properties", {}).items():
        path = f"{prefix}.{key}" if prefix else key

        kind = definition.get("type")

        if kind is None:
            if "enum" in definition:
                kind = "enum"
            elif "const" in definition:
                kind = "constant"
            elif "anyOf" in definition:
                kind = "nullable"
            else:
                kind = "review"

        rows.append(f"| `{path}` | {kind} | Yes |")

        if kind == "object":
            rows.extend(field_table(definition, path))

        elif kind == "array":
            child = definition.get("items", {})

            if child.get("type") == "object":
                rows.extend(field_table(child, path + "[]"))

    return rows


input_table = "\n".join(field_table(input_schema))

output_table = "\n".join(field_table(output_schema))

input_doc = f"""# ACC-AI-02 Input Contract

## 1. Status

Week 1 - G6.2. Draft pending G0 and integration approval.

## 2. Official Reference

data_schema_and_sources.md, section 2.
The original JSON field names are preserved.

## 3. Input Field Register

| Field | Type | Required in draft |
|---|---|---|
{input_table}

## 4. Request Identity

request_id and idempotency_key must be nonempty.
Production uniqueness and retry behavior require ERP persistence.

## 5. Entity and Currency

entity_id and snapshot version are positive integers.
Currency uses a three-uppercase-letter format.
Format validation does not establish source currency,
ISO membership, authorization or economic independence.

## 6. Monetary Values

Money uses finite decimal strings.
Inflow and outflow are nonnegative.
Open invoice amounts must be positive.
Opening balance may be negative.
Currency precision and maximum amounts require agreement.

## 7. Calendar and Cutoff

History uses Monday through Sunday calendar weeks.
Only completed weeks at or before cutoff are accepted.
The trusted cutoff timestamp is supplied by ERP job context,
not added to the official request JSON.
Historical posting and creation timestamps must be checked
upstream before aggregation.

## 8. Weekly History

History must be ordered and contain unique week keys.
Missing weeks must not be silently converted to zero.
Explicit zero is permitted only for verified observed zero.
A stale or discontinuous history is provisionally ineligible.

## 9. Open AR/AP

Direction is receivable or payable.
Invoice creation timestamps must include timezone and
must not exceed the trusted cutoff timestamp.
Future due dates and overdue invoices are both allowed.
Historical outstanding amount and settlement state
must be established by the ERP snapshot provider.
An empty invoice array does not prove that AR/AP is zero.

## 10. Eligibility and Abstention

The fixture policy uses 12 weeks as a provisional minimum.
Short history returns insufficient_history.
Gaps or stale history return incomplete_history.
The final threshold and completeness denominator
remain pending G0.
Structural invalidity is a ContractError, not a forecast.

## 11. Dataset Limitations

Berka lacks verified historical availability and linked AR/AP.
The balance target and source currency remain unapproved.
No cross-dataset entity linkage is fabricated.

## 12. Verification Boundary

The local validator checks shape and selected business rules.
It cannot establish ACL, source truth, snapshot completeness,
actual invoice state or production currency policy.
No training or inference is performed.
"""

output_doc = f"""# ACC-AI-02 Output Contract

## 1. Status

Week 1 - G6.3. Draft pending approval.

## 2. Official Reference

data_schema_and_sources.md, section 3.
Output payload is intended for acc_ai_predictions.

## 3. Output Field Register

| Field | Type | Required in draft |
|---|---|---|
{output_table}

## 4. Proposed Status

A proposed response contains H4, H8 and H12.
All forecast monetary values use decimal strings.
abstain_reason is null.

## 5. Abstained Status

An abstained response contains no forecasts.
abstain_reason must be nonempty.
Model metadata may be null when no model was used.
These nullability rules are proposed, not approved.

## 6. Quantile Objects

inflow, outflow and ending_balance are official objects.
Each contains p10, p50 and p90.
The validator rejects crossing quantiles.
Negative ending balances are allowed.

## 7. Horizon Semantics

The proposed API reports cumulative inflow and outflow
over the next 4, 8 and 12 weeks.
Weekly training targets remain separate.
Cumulative nonnegative flow quantiles must not decrease
with horizon. This is a proposed consistency rule.

## 8. Ending Balance Uncertainty

Ending balance must be derived from a coherent joint
cashflow distribution and a verified origin balance.
Subtracting corresponding marginal quantiles does not
establish the quantiles of net cashflow or ending balance.
The aggregation and calibration method remains pending G0.

## 9. Model Metadata

model_version and checkpoint_sha256 identify an artifact.
The local validator checks checksum syntax only.
Production must verify the actual registered checkpoint.
The all-zero fixture checksum is not a real artifact hash.

## 10. Evidence and Warnings

Evidence contains history count, AR/AP counts and
a completeness ratio between zero and one.
The final ratio denominator requires approval.
Request identity fields must match the original request.

## 11. Planned Net Cashflow

planned_net_from_due_dates requires a verified due schedule.
Missing historical AR/AP cannot be replaced with zero.
The fixture value is synthetic and does not implement B2.

## 12. Verification Boundary

No trained model, prediction quality, calibrated interval,
production response or integration acceptance is claimed.
The examples are synthetic contract fixtures only.
"""

integration_doc = """# ACC-AI-02 Integration Contract

## 1. Status

Week 1 design draft. Pending team and instructor review.

## 2. Traceability

ACC-FR-07 -> ACC-MF-07 -> ACC-AC-07.
Integration dependency: ACC-MF-05.

## 3. Snapshot Provider

Laravel creates an authorized immutable scenario snapshot.
Persist entity, currency, version, request ID, idempotency
key, source version and trusted cutoff timestamp.

## 4. Input Validation

Validate before enqueueing and again in the local service.
Verify posting date and creation time upstream.
Do not infer missing amounts or invoice state.

## 5. Queue and Idempotency

Bind idempotency keys to immutable request content.
Repeated identical requests reuse the existing job/result.
A reused key with different content must be rejected.
Retry limits and timeout policy require team agreement.

## 6. Local Inference

The service must run locally without third-party AI APIs.
No inference is implemented in this stage.

## 7. Output Validation

Check contract shape, horizon, quantile ordering,
request identity and actual checkpoint registry.
Reject invalid responses before persistence.

## 8. Authorization and Version Revalidation

Recheck ACL and snapshot version before showing,
accepting or rejecting a prediction.
A changed snapshot invalidates the stale result.
Expired is a proposed ERP lifecycle state, not a new
status inserted into the official AI output JSON.

## 9. Human Review

Authorized accounting reviewers accept or reject scenarios.
No automatic journal entry or ledger modification.

## 10. Failure Handling

Distinguish invalid input, insufficient data, timeout,
model unavailable, expired snapshot and unauthorized access.
Do not fabricate a fallback prediction.

## 11. Testing Scope

Contract unit tests use synthetic fixtures.
They do not count as the 30 real ERP integration tests,
20 actual model errors or the final real holdout evaluation.

## 12. Pending Decisions

Approve money precision, timezone policy, identifier types,
history eligibility, completeness denominator, lifecycle,
source version metadata and model registry verification.

G0: PENDING.
G1: PENDING.
Training authorization: FALSE.
"""

# ==========================================
# 7. SAVE NEW PRODUCTS
# ==========================================

write_json(
    CONFIGS / "input_contract.schema.json",
    input_schema,
)

write_json(
    CONFIGS / "output_contract.schema.json",
    output_schema,
)

write_json(
    FIXTURES / "forecast_request_example.json",
    request,
)

write_json(
    FIXTURES / "forecast_proposed_example.json",
    proposed,
)

write_json(
    FIXTURES / "forecast_abstained_example.json",
    abstained,
)

write_csv(
    DOCS / "contract_field_review.csv",
    review_rows,
)

write_text(DOCS / "input_contract.md", input_doc)

write_text(DOCS / "output_contract.md", output_doc)

write_text(
    DOCS / "integration_contract.md",
    integration_doc,
)

print("[PASS] Official JSON examples: 2/2")
print("[PASS] Input and output field names preserved")
print("[PASS] Additional object fields classified: 3/3")
print("[PASS] Requirement concepts reviewed: 4/4")
print("[PASS] Contract schemas created: 2/2")
print("[PASS] Synthetic fixtures created: 3/3")
print("[PASS] Contract documents created: 3/3")
print("Contract approval: PENDING")
print("Training authorization: FALSE")