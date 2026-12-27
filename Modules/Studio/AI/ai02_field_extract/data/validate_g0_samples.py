import json
import sys
from pathlib import Path


SAMPLES_PATH = Path(__file__).with_name("g0_samples.json")
REQUIRED_SAMPLE_KEYS = {
    "id",
    "record_snapshot",
    "field_schema",
    "authorized_context",
    "source_refs",
    "cutoff",
    "labels",
    "variant",
}
ALLOWED_STATUSES = {"present", "absent", "abstain"}


def fail(errors, message):
    errors.append(message)


def main():
    errors = []
    try:
        samples = json.loads(SAMPLES_PATH.read_text(encoding="utf-8"))
    except (OSError, json.JSONDecodeError) as exc:
        print(f"FAIL: cannot read valid JSON from {SAMPLES_PATH}: {exc}")
        return 1

    if not isinstance(samples, list):
        fail(errors, "top-level JSON value must be a list")
        print("\n".join(f"FAIL: {error}" for error in errors))
        return 1

    if not 10 <= len(samples) <= 20:
        fail(errors, f"expected 10-20 G0 samples, got {len(samples)}")

    ids = [sample.get("id") for sample in samples if isinstance(sample, dict)]
    if len(ids) != len(set(ids)):
        fail(errors, "sample IDs must be unique")

    variants = [sample.get("variant") for sample in samples if isinstance(sample, dict)]
    if len(variants) != len(set(variants)):
        fail(errors, "G0 variants must be unique")

    for sample in samples:
        if not isinstance(sample, dict):
            fail(errors, f"sample must be an object: {sample!r}")
            continue

        sample_id = sample.get("id", "<missing id>")
        missing = REQUIRED_SAMPLE_KEYS - sample.keys()
        if missing:
            fail(errors, f"{sample_id}: missing keys {sorted(missing)}")
            continue

        context = sample["authorized_context"]
        if not isinstance(context, str):
            fail(errors, f"{sample_id}: authorized_context must be text")
            continue

        source_by_id = {}
        for source in sample["source_refs"]:
            source_id = source.get("source_id")
            start = source.get("start")
            end = source.get("end")
            text = source.get("text")
            if source_id in source_by_id:
                fail(errors, f"{sample_id}: duplicate source_id {source_id}")
            source_by_id[source_id] = source

            if not isinstance(start, int) or not isinstance(end, int) or not isinstance(text, str):
                fail(errors, f"{sample_id}/{source_id}: span fields must be integers and text")
            elif start < 0 or end <= start or end > len(context):
                fail(errors, f"{sample_id}/{source_id}: span is outside authorized_context")
            elif context[start:end] != text:
                fail(errors, f"{sample_id}/{source_id}: span text mismatch: {context[start:end]!r} != {text!r}")

        field_schema = sample["field_schema"]
        if not isinstance(field_schema, dict) or "name" not in field_schema or "type" not in field_schema:
            fail(errors, f"{sample_id}: field_schema requires name and type")
            continue

        if field_schema.get("readonly") is True:
            for label in sample["labels"]:
                if label.get("status") == "present":
                    fail(errors, f"{sample_id}: readonly field cannot have present label")

        for label in sample["labels"]:
            status = label.get("status")
            if status not in ALLOWED_STATUSES:
                fail(errors, f"{sample_id}: invalid label status {status!r}")

            span = label.get("span")
            if span is not None:
                source_id = span.get("source_id")
                start = span.get("start")
                end = span.get("end")
                source = source_by_id.get(source_id)
                if source is None:
                    fail(errors, f"{sample_id}: label span references unknown source {source_id}")
                elif not (isinstance(start, int) and isinstance(end, int)):
                    fail(errors, f"{sample_id}: label span offsets must be integers")
                elif (start, end) != (source.get("start"), source.get("end")):
                    fail(errors, f"{sample_id}: label span offsets differ from source {source_id}")

            if field_schema.get("type") == "relation" and status == "present":
                if label.get("value") not in field_schema.get("candidates", []):
                    fail(errors, f"{sample_id}: relation value is outside candidate pool")

    if errors:
        print("\n".join(f"FAIL: {error}" for error in errors))
        return 1

    print(f"PASS: {len(samples)} G0 samples, unique IDs/variants, valid required fields and spans.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
