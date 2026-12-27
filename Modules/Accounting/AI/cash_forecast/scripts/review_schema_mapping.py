from pathlib import Path
from datetime import date
from collections import Counter
import csv
import re
import json

ROOT = Path(__file__).resolve().parents[1]
DOCS = ROOT / "docs"
PROCESSED = ROOT / "data" / "processed"

REPOSITORY = ROOT.parents[3]

OFFICIAL = {
    "experiment_protocol": (
        ROOT / "experiment_protocol.md"
    ),
    "data_schema": (
        ROOT / "data_schema_and_sources.md"
    ),
    "accounting_requirements": (
        ROOT.parents[1] / "REQUIREMENTS.md"
    ),
    "ai_standard": (
        REPOSITORY / "AI_REQUIREMENTS_STANDARD.md"
    ),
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


# ==========================================
# 1. READ OFFICIAL REQUIREMENTS
# ==========================================

documents = {}

for name, path in OFFICIAL.items():

    require(
        path.is_file(),
        f"Missing official document: {path}",
    )

    documents[name] = path.read_text(
        encoding="utf-8-sig"
    )

    require(
        bool(documents[name].strip()),
        f"Empty official document: {name}",
    )

requirements = documents[
    "accounting_requirements"
]

schema_text = documents["data_schema"]

protocol = documents[
    "experiment_protocol"
]

standard = documents["ai_standard"]

for token in (
    "ACC-AI-02",
    "ACC-FR-07",
    "ACC-MF-07",
    "ACC-AC-07",
    "ACC-MF-05",
):

    require(
        token in requirements,
        f"Missing official requirement: {token}",
    )

for index in range(1, 11):

    token = f"ACC-AI-02-RQ-{index:02d}"

    require(
        token in requirements,
        f"Missing requirement: {token}",
    )

for token in (
    "DATA-01",
    "DATA-02",
    "DATA-03",
    "DATA-04",
    "EXP-01",
    "EXP-02",
    "EXP-03",
    "EXP-04",
    "SYS-01",
    "SYS-02",
    "SYS-03",
    "SYS-04",
    "SYS-05",
    "LOCAL-01",
    "LOCAL-02",
    "LOCAL-03",
):

    require(
        token in standard,
        f"Missing AI standard: {token}",
    )

print("[PASS] Official documents: 4/4")

# ==========================================
# 2. READ ACTUAL DATA SCHEMAS
# ==========================================

weekly = read_csv(
    PROCESSED / "weekly_cashflow_candidates.csv"
)

balances = read_csv(
    PROCESSED / "weekly_balance_candidates.csv"
)

balance_summary = read_csv(
    DOCS / "balance_target_feasibility_summary.csv"
)[0]

g4 = read_csv(
    DOCS / "weekly_cashflow_feasibility_summary.csv"
)[0]

require(
    len(weekly) == 4814
    and len(balances) == 4814,
    "Invalid pilot row counts",
)

weekly_fields = set(weekly[0])
balance_fields = set(balances[0])

require(
    {
        "account_id",
        "week_start",
        "week_end",
        "inflow_actual",
        "outflow_actual",
        "net_cashflow",
        "observation_status",
        "is_boundary_week",
        "currency_candidate",
        "currency_verified",
    }.issubset(weekly_fields),
    "Unexpected weekly schema",
)

require(
    {
        "observed_opening_balance_candidate",
        "observed_closing_balance_candidate",
        "conditional_balance_available",
        "calendar_week_end_balance_verified",
        "ending_balance_target_approved",
    }.issubset(balance_fields),
    "Unexpected balance schema",
)

require(
    {
        (
            row["account_id"],
            row["week_start"],
        )
        for row in weekly
    }
    == {
        (
            row["account_id"],
            row["week_start"],
        )
        for row in balances
    },
    "Weekly and balance keys differ",
)

require(
    balance_summary[
        "feasibility_audit_status"
    ] == "PASS",
    "G5.3 feasibility not verified",
)

require(
    balance_summary[
        "ending_balance_target_approved"
    ] == "False"
    and balance_summary[
        "training_authorized"
    ] == "False",
    "Invalid G5.3 approval",
)

# ==========================================
# 3. FIELD MAPPING REGISTER
# ==========================================

mapping = []


def add(
    group,
    field,
    source,
    source_field,
    status,
    limitation,
    action,
):

    mapping.append({
        "schema_group": group,
        "target_field": field,
        "source": source,
        "source_field": source_field,
        "mapping_status": status,
        "limitation": limitation,
        "required_action": action,
        "official_schema_token_present": (
            field.split(".")[-1] in schema_text
        ),
        "mapping_approved": False,
        "training_authorized": False,
    })


# Request metadata

add(
    "INPUT",
    "request_id",
    "ERP",
    "request identifier",
    "ERP_GENERATED",
    "Not a historical dataset field",
    "Generate and validate at request creation",
)

add(
    "INPUT",
    "idempotency_key",
    "ERP",
    "idempotency identifier",
    "ERP_GENERATED",
    "No integration implemented",
    "Define retry and duplicate request behavior",
)

add(
    "INPUT",
    "entity_id",
    "Berka",
    "account_id",
    "CONDITIONAL_PROXY",
    "Bank account is not a verified business entity",
    "Approve entity mapping and independence",
)

add(
    "INPUT",
    "currency",
    "Berka",
    "currency_candidate",
    "CONDITIONAL",
    "CZK candidate is not verified",
    "Verify source currency",
)

add(
    "INPUT",
    "cutoff_date",
    "Experiment design / ERP",
    "selection_cutoff or forecast origin",
    "DESIGN_ONLY",
    "Pilot selection cutoff is not every forecast origin",
    "Define per-request cutoff and as-of rules",
)

add(
    "INPUT",
    "period_snapshot_version",
    "ERP",
    "period snapshot version",
    "ERP_GENERATED",
    "Not available in historical datasets",
    "Integrate immutable versioned MF-05 snapshot",
)

add(
    "INPUT",
    "opening_cash_balance",
    "Berka / G5",
    "observed_closing_balance_candidate",
    "CONDITIONAL",
    "Not verified at calendar cutoff",
    "Resolve balance target and as-of approval",
)

add(
    "INPUT",
    "horizons_weeks",
    "Experiment protocol",
    "4, 8, 12",
    "DESIGN_ONLY",
    "H12 final test coverage is insufficient",
    "Review G8 split and target availability",
)

# Weekly history

add(
    "INPUT",
    "weekly_history",
    "Berka / G4",
    "account-week records",
    "CONDITIONAL",
    "Missing and boundary weeks remain",
    "Validate history completeness and cutoff",
)

add(
    "INPUT",
    "weekly_history.week_start",
    "Berka / G4",
    "week_start",
    "AVAILABLE_PILOT",
    "Monday calendar key",
    "Preserve date semantics",
)

add(
    "INPUT",
    "weekly_history.inflow_actual",
    "Berka / G4",
    "inflow_actual",
    "CONDITIONAL",
    "Observed totals with provisional direction",
    "Verify dictionary and source completeness",
)

add(
    "INPUT",
    "weekly_history.outflow_actual",
    "Berka / G4",
    "outflow_actual",
    "CONDITIONAL",
    "Observed nonnegative outflow totals",
    "Verify dictionary and source completeness",
)

add(
    "INPUT",
    "weekly_history.is_holiday_week",
    "Business calendar",
    "holiday calendar",
    "MISSING",
    "Applicable historical calendar not verified",
    "Define and verify calendar source",
)

add(
    "INPUT",
    "weekly_history.is_period_change",
    "ERP",
    "accounting period event",
    "MISSING",
    "Historical period changes unavailable",
    "Obtain actual accounting period metadata",
)

# Open invoices

add(
    "INPUT",
    "open_invoices_as_of_cutoff",
    "Barnet / Mendeley",
    "invoice records",
    "BLOCKED",
    "No complete historical open invoice snapshot",
    "Obtain linked as-of AR/AP data or approved scope",
)

add(
    "INPUT",
    "open_invoices_as_of_cutoff.invoice_ref",
    "Barnet / Mendeley",
    "Invoice Number / invoice_code",
    "CONDITIONAL_PROXY",
    "No verified link to Berka accounts",
    "Keep datasets separate",
)

add(
    "INPUT",
    "open_invoices_as_of_cutoff.direction",
    "Barnet / Mendeley",
    "supplier / debtor / creditor role",
    "CONDITIONAL_PROXY",
    "Role does not establish cashflow entity linkage",
    "Verify receivable and payable mapping",
)

add(
    "INPUT",
    "open_invoices_as_of_cutoff.due_date",
    "Barnet / Mendeley",
    "Due Date (Last) / due_date",
    "CONDITIONAL",
    "Latest due date may not be historical as-of value",
    "Verify original due dates and revisions",
)

add(
    "INPUT",
    "open_invoices_as_of_cutoff.open_amount",
    "Barnet / Mendeley",
    "invoice amount / payment records",
    "BLOCKED",
    "Historical outstanding amount cannot be established",
    "Obtain dated settlement events",
)

add(
    "INPUT",
    "open_invoices_as_of_cutoff.is_partial_paid",
    "Barnet / Mendeley",
    "payment information",
    "BLOCKED",
    "Partial payment state at cutoff unavailable",
    "Obtain payment history and snapshot state",
)

add(
    "INPUT",
    "open_invoices_as_of_cutoff.created_at",
    "Barnet / Mendeley",
    "Invoice Creation Date / issue_date",
    "BLOCKED",
    "Issue date is not verified creation timestamp",
    "Obtain reliable creation and availability timestamps",
)

# Training targets

add(
    "TARGET",
    "inflow_actual",
    "Berka / G4",
    "inflow_actual",
    "CONDITIONAL",
    "Incomplete target windows remain",
    "Lock eligible targets in G8",
)

add(
    "TARGET",
    "outflow_actual",
    "Berka / G4",
    "outflow_actual",
    "CONDITIONAL",
    "Incomplete target windows remain",
    "Lock eligible targets in G8",
)

add(
    "TARGET",
    "ending_balance",
    "Berka / G5",
    "observed_closing_balance_candidate",
    "BLOCKED",
    "Internal reconstruction is not verified ground truth",
    "Resolve target approval before G1",
)

# Output metadata

for field, source, action in [
    (
        "status",
        "proposed / abstained",
        "Implement prediction lifecycle",
    ),
    (
        "task_code",
        "ACC-AI-02",
        "Validate task identifier",
    ),
    (
        "model_version",
        "Model registry",
        "Register trained artifact after approval",
    ),
    (
        "checkpoint_sha256",
        "Artifact checksum",
        "Compute from actual trained checkpoint",
    ),
    (
        "schema_version",
        "Versioned contract",
        "Agree schema version with integration team",
    ),
    (
        "cutoff_date",
        "Input snapshot",
        "Preserve forecast cutoff",
    ),
    (
        "entity_id",
        "Input snapshot",
        "Preserve authorized entity identifier",
    ),
    (
        "currency",
        "Input snapshot",
        "Validate currency consistency",
    ),
    (
        "abstain_reason",
        "Eligibility validator",
        "Define insufficient data reasons",
    ),
    (
        "forecasts",
        "Model output",
        "Implement after G0 and G1 approval",
    ),
    (
        "forecasts.horizon_weeks",
        "Forecast contract",
        "Validate 4, 8 and 12 week outputs",
    ),
]:

    add(
        "OUTPUT",
        field,
        source,
        "",
        "DESIGN_ONLY",
        "No approved inference service",
        action,
    )

# Quantile outputs

for target in (
    "inflow",
    "outflow",
    "ending_balance",
):

    for quantile in (
        "p10",
        "p50",
        "p90",
    ):

        add(
            "OUTPUT",
            f"forecasts.{target}.{quantile}",
            "Future trained model",
            "quantile forecast",
            "NOT_IMPLEMENTED",
            "No trained or evaluated model",
            (
                "Define joint balance uncertainty "
                "without subtracting marginal quantiles"
                if target == "ending_balance"
                else "Train and evaluate after approval"
            ),
        )

add(
    "OUTPUT",
    "forecasts.planned_net_from_due_dates",
    "Historical AR/AP or ERP snapshot",
    "due schedule",
    "BLOCKED",
    "Historical open invoice snapshots unavailable",
    "Resolve B2 and due schedule inputs",
)

add(
    "OUTPUT",
    "warnings",
    "Validation and inference service",
    "warning codes",
    "DESIGN_ONLY",
    "Warning contract not implemented",
    "Define warning and abstention behavior",
)

add(
    "OUTPUT",
    "evidence_summary",
    "Input and model evidence",
    "evidence metadata",
    "DESIGN_ONLY",
    "Inference evidence not implemented",
    "Preserve source and snapshot traceability",
)

for field, source, action in [
    (
        "history_weeks_used",
        "Weekly history",
        "Count eligible historical weeks",
    ),
    (
        "open_ar_count",
        "Open receivable snapshot",
        "Count verified receivable records",
    ),
    (
        "open_ap_count",
        "Open payable snapshot",
        "Count verified payable records",
    ),
    (
        "data_completeness_ratio",
        "Input validation",
        "Define completeness denominator",
    ),
]:

    add(
        "OUTPUT",
        f"evidence_summary.{field}",
        source,
        "",
        "DESIGN_ONLY",
        "Final evidence semantics not approved",
        action,
    )

# Requirement-level metadata requiring contract review

for field, action in [
    (
        "input_snapshot",
        "Preserve immutable source snapshot reference",
    ),
    (
        "source_version",
        "Agree source version field and location",
    ),
    (
        "uncertainty",
        "Define quantile interpretation and calibration",
    ),
    (
        "plan_actual_comparison",
        "Define comparison against actual outcomes",
    ),
]:

    add(
        "REQUIREMENT_METADATA",
        field,
        "ACC-AI-02-RQ-04",
        "",
        "CONTRACT_REVIEW",
        "Requirement concept, not a confirmed JSON field name",
        action,
    )

# ==========================================
# 4. EXTRACT JSON FIELD PATHS
# ==========================================

# Extract parseable JSON examples from the
# official schema without editing the document.

official_json_paths = set()

json_blocks = re.findall(
    r"```(?:json)?[ \t]*\r?\n(.*?)```",
    schema_text,
    flags=re.DOTALL | re.IGNORECASE,
)


def collect_paths(value, prefix=""):

    if isinstance(value, dict):

        for key, child in value.items():

            path = (
                f"{prefix}.{key}"
                if prefix else key
            )

            official_json_paths.add(path)

            collect_paths(child, path)

    elif isinstance(value, list):

        for child in value:

            collect_paths(child, prefix)


parsed_json_blocks = 0

for block in json_blocks:

    try:

        payload = json.loads(
            block.strip()
        )

    except (
        json.JSONDecodeError,
        ValueError,
    ):

        continue

    parsed_json_blocks += 1

    collect_paths(payload)

mapped_paths = {
    row["target_field"]
    for row in mapping
}

unmapped_json_paths = sorted(
    official_json_paths - mapped_paths
)

for field in unmapped_json_paths:

    add(
        "OFFICIAL_EXAMPLE_REVIEW",
        field,
        "Official JSON example",
        "",
        "CONTRACT_REVIEW",
        "Automatically detected field needs manual classification",
        "Review actual schema before G6.2 or G6.3",
    )

for row in mapping:

    row["official_json_path_detected"] = (
        row["target_field"] in official_json_paths
    )

require(
    len({
        (
            row["schema_group"],
            row["target_field"],
        )
        for row in mapping
    }) == len(mapping),
    "Duplicate mapping keys",
)

# ==========================================
# 5. REQUIREMENT TRACEABILITY
# ==========================================

trace = []


def requirement(
    code,
    description,
    status,
    evidence,
    gap,
    next_stage,
):

    require(
        code in requirements,
        f"Unknown requirement: {code}",
    )

    trace.append({
        "requirement_id": code,
        "description": description,
        "current_status": status,
        "current_evidence": evidence,
        "remaining_gap": gap,
        "next_stage": next_stage,
        "requirement_satisfied": False,
    })


requirement(
    "ACC-AI-02-RQ-01",
    "Data and ground truth",
    "BLOCKED",
    "G4 cashflow and G5 balance audit",
    "AR/AP, verified balance, source rights and as-of availability",
    "G0/G1",
)

requirement(
    "ACC-AI-02-RQ-02",
    "Student-trained quantile model",
    "PLANNED",
    "experiment_protocol.md",
    "No training, objective results or checkpoint",
    "Week 3 / G2",
)

requirement(
    "ACC-AI-02-RQ-03",
    "Dataset scale and temporal split",
    "BLOCKED",
    "20 pilot accounts; G4/G5 horizon audits",
    "Independence and complete final test targets",
    "G8 / G0/G1",
)

requirement(
    "ACC-AI-02-RQ-04",
    "Forecast output and explanation",
    "DRAFT",
    "data_schema_and_sources.md",
    "Contract approval, quantile semantics and inference",
    "G6.3 / Week 4",
)

requirement(
    "ACC-AI-02-RQ-05",
    "Mandatory hard cases",
    "PLANNED",
    "experiment_protocol.md",
    "Real or suitable benchmark cases not established",
    "G9 / G1",
)

requirement(
    "ACC-AI-02-RQ-06",
    "Fair baselines and ablation",
    "BLOCKED",
    "G4 feasibility summary",
    "B2 and ABL1 blocked by AR/AP",
    "G9 / G0",
)

requirement(
    "ACC-AI-02-RQ-07",
    "Quantitative forecast quality",
    "PLANNED",
    "experiment_protocol.md",
    "No metrics, CI, slices or calibration results",
    "Week 3 / G2",
)

requirement(
    "ACC-AI-02-RQ-08",
    "Safe MF-05 scenario integration",
    "DRAFT",
    "Official requirement and schema",
    "ACL, version, validator and human review implementation",
    "Week 4 / G3",
)

requirement(
    "ACC-AI-02-RQ-09",
    "Local model operation",
    "PLANNED",
    "Local data processing scripts",
    "Inference service, job lifecycle and registry",
    "Week 3-4",
)

requirement(
    "ACC-AI-02-RQ-10",
    "Acceptance evidence",
    "PLANNED",
    "Week 1 audit documents",
    "30 integration tests, 20 model errors and gate evidence",
    "Week 4 / G4",
)

requirement(
    "ACC-FR-07",
    "Cash flow forecasting functional requirement",
    "DRAFT",
    "ACC-AI-02 design documents",
    "Full implementation and approval",
    "Week 4",
)

requirement(
    "ACC-MF-07",
    "Forecast main flow",
    "DRAFT",
    "Official main flow and schema",
    "End-to-end integration",
    "Week 4 / G3",
)

requirement(
    "ACC-AC-07",
    "Forecast acceptance criteria",
    "NOT_SATISFIED",
    "Week 1 feasibility evidence",
    "All ten RQ and quantitative acceptance evidence",
    "Final G4",
)

requirement(
    "ACC-MF-05",
    "Period snapshot and scenario integration",
    "DEPENDENCY",
    "Official integration boundary",
    "Agree snapshot and review interface with team",
    "G6 / Week 4",
)

require(
    len(trace) == 14,
    "Invalid traceability inventory",
)

# ==========================================
# 6. MAPPING SUMMARY
# ==========================================

status_counts = Counter(
    row["mapping_status"]
    for row in mapping
)

group_counts = Counter(
    row["schema_group"]
    for row in mapping
)

summary = {
    "official_documents_reviewed": 4,
    "weekly_schema_rows": len(weekly),
    "weekly_balance_schema_rows": len(balances),
    "mapping_rows": len(mapping),
    "input_mapping_rows": group_counts["INPUT"],
    "target_mapping_rows": group_counts["TARGET"],
    "output_mapping_rows": group_counts["OUTPUT"],
    "requirement_metadata_rows": (
        group_counts["REQUIREMENT_METADATA"]
    ),
    "additional_official_example_rows": (
        group_counts["OFFICIAL_EXAMPLE_REVIEW"]
    ),
    "available_pilot_fields": (
        status_counts["AVAILABLE_PILOT"]
    ),
    "conditional_fields": (
        status_counts["CONDITIONAL"]
        + status_counts["CONDITIONAL_PROXY"]
    ),
    "missing_fields": status_counts["MISSING"],
    "blocked_fields": status_counts["BLOCKED"],
    "erp_generated_fields": (
        status_counts["ERP_GENERATED"]
    ),
    "design_only_fields": status_counts["DESIGN_ONLY"],
    "not_implemented_fields": (
        status_counts["NOT_IMPLEMENTED"]
    ),
    "contract_review_fields": (
        status_counts["CONTRACT_REVIEW"]
    ),
    "official_json_blocks_parsed": parsed_json_blocks,
    "official_json_paths_detected": (
        len(official_json_paths)
    ),
    "official_json_paths_requiring_review": (
        len(unmapped_json_paths)
    ),
    "traceability_rows": len(trace),
    "ai_requirements_mapped": 10,
    "requirements_fully_satisfied": 0,
    "historical_open_ar_ap_available": False,
    "ending_balance_target_approved": False,
    "point_in_time_availability_verified": False,
    "currency_verified": False,
    "independent_series_verified": False,
    "official_schema_modified": False,
    "schema_contract_approved": False,
    "input_contract_implemented": False,
    "output_contract_implemented": False,
    "schema_review_status": "PASS",
    "mapping_status": "DRAFT_REVIEW_REQUIRED",
    "g0_status": "PENDING",
    "g1_status": "PENDING",
    "training_authorized": False,
}

require(
    sum(status_counts.values()) == len(mapping),
    "Mapping status count mismatch",
)

# ==========================================
# 7. BUILD SCHEMA REVIEW REPORT
# ==========================================

mapping_table = "\n".join(
    f"| {row['schema_group']} | "
    f"`{row['target_field']}` | "
    f"{row['source']} | "
    f"{row['mapping_status']} |"
    for row in mapping
)

trace_table = "\n".join(
    f"| {row['requirement_id']} | "
    f"{row['current_status']} | "
    f"{row['remaining_gap']} |"
    for row in trace
)

status_table = "\n".join(
    f"| {status} | {count} |"
    for status, count in sorted(
        status_counts.items()
    )
)

extra_fields = "\n".join(
    f"- `{field}`"
    for field in unmapped_json_paths
)

if not extra_fields:

    extra_fields = (
        "- No additional paths detected in "
        "successfully parsed JSON examples."
    )

report = f"""# ACC-AI-02 Schema Mapping Review

## 1. General Information

- Project: ERP.Core
- Module: Accounting
- Owner: TV5
- Stage: Week 1 - G6.1
- Version: 0.1
- Date: {date.today().isoformat()}
- Dataset strategy: Option B
- Mapping status: DRAFT_REVIEW_REQUIRED

## 2. Objective

Review source data availability and traceability
against the ACC-AI-02 input and output requirements.

This document does not replace the official schema.

## 3. Official Documents

- experiment_protocol.md
- data_schema_and_sources.md
- Modules/Accounting/REQUIREMENTS.md
- AI_REQUIREMENTS_STANDARD.md

All four documents were read from the local checkout.

## 4. Functional Traceability

ACC-FR-07 -> ACC-MF-07 -> ACC-AC-07.

The forecast is integrated with ACC-MF-05 as a
scenario based on a versioned snapshot.

It must not create journal entries or modify
the accounting ledger automatically.

## 5. Dataset Strategy

Berka is the conditional cashflow pilot.

Barnet is a separate AP reference dataset.

Mendeley is a separate AR/AP reference dataset.

There is no verified cross-dataset entity linkage.

Do not fabricate a joined training dataset.

## 6. Actual Weekly Dataset Schema

G4 weekly rows: {len(weekly)}.

G5 weekly balance rows: {len(balances)}.

The account-week keys match.

The processed schemas are internal pilot schemas,
not final ERP request or response contracts.

## 7. Input and Output Mapping Register

| Group | Field | Source | Status |
|---|---|---|---|
{mapping_table}

## 8. Mapping Status Distribution

| Status | Fields |
|---|---:|
{status_table}

Total mapping rows: {len(mapping)}.

AVAILABLE_PILOT does not imply production readiness.

## 9. Official JSON Example Review

Successfully parsed JSON blocks: {parsed_json_blocks}.

Detected JSON field paths: {len(official_json_paths)}.

Additional paths requiring review:
{len(unmapped_json_paths)}.

{extra_fields}

Nonparseable examples and prose requirements
still require manual contract review.

Token detection is not semantic schema validation.

## 10. Entity and Currency

Berka account_id is an entity proxy.

Economic independence remains unverified.

Currency candidate is CZK.

Currency approval remains pending.

## 11. Cutoff and Historical Availability

Transaction dates are available.

Verified historical creation timestamps
are not established.

The selection cutoff must not be confused
with every future forecast origin.

## 12. Balance Target

Conditional weekly balance candidates:
{balance_summary['conditional_balance_weeks']}.

Conditional cutoff accounts:
{balance_summary['conditional_cutoff_accounts']}/20.

Verified cutoff balances: 0.

The ending balance target remains mandatory
and unapproved.

## 13. Historical AR/AP Gap

Open invoice amounts, partial payment states,
creation timestamps and historical due-date
revisions cannot be fully established.

B2 and ABL1 remain blocked.

Do not substitute future settlement information
or treat due dates as actual payment dates.

## 14. Output and Quantile Semantics

The required horizons are 4, 8 and 12 weeks.

Quantile outputs must support p10, p50 and p90.

Marginal inflow and outflow quantiles cannot
simply be subtracted to establish the corresponding
ending balance quantiles.

Joint uncertainty and calibration require
an approved experimental design.

No model output has been generated.

## 15. Requirement Traceability Matrix

| Requirement | Status | Remaining gap |
|---|---|---|
{trace_table}

This is a progress and gap matrix,
not an acceptance test result.

## 16. Integration and Security Boundary

The ERP service must provide authorized,
versioned snapshots.

Request identity, idempotency, retry,
timeout and failure states must be implemented.

Results require ACL and version revalidation,
a validator and human review.

Model training and inference must run locally.

## 17. Next Actions

G6.2: finalize the proposed input contract,
field types, required fields and validation rules.

G6.3: finalize the proposed output contract,
abstention, evidence and integration agreement.

G7: feature engineering and leakage policy.

G8: temporal split and label eligibility.

G9: experiment protocol and G0 decision.

## 18. Final Status

G6.1 schema review execution: PASS.

Mapping approval: PENDING.

Official schema modified: FALSE.

Requirements fully satisfied: 0 in this review.

G0: PENDING.

G1: PENDING.

Training authorization: FALSE.
"""

require(
    sum(
        line.startswith("## ")
        for line in report.splitlines()
    ) == 18,
    "Invalid schema report structure",
)

# ==========================================
# 8. SAVE MAPPING PRODUCTS
# ==========================================

write_csv(
    DOCS / "schema_field_mapping.csv",
    mapping,
)

write_csv(
    DOCS / "requirement_traceability.csv",
    trace,
)

write_csv(
    DOCS / "schema_mapping_summary.csv",
    [summary],
)

with (
    DOCS / "schema_mapping_review.md"
).open(
    "x",
    encoding="utf-8",
    newline="\n",
) as stream:

    stream.write(report)

require(
    len(read_csv(
        DOCS / "schema_field_mapping.csv"
    )) == len(mapping),
    "Saved mapping inventory mismatch",
)

require(
    len(read_csv(
        DOCS / "requirement_traceability.csv"
    )) == 14,
    "Saved traceability inventory mismatch",
)

print("\n========== G6.1 RESULTS ==========")

for field, value in summary.items():

    print(f"{field}: {value}")

print("[PASS] G6.1 SCHEMA MAPPING REVIEW")
print("Schema contract approval: PENDING")
print("Training authorization: FALSE")