import hashlib
import json
import sys
from datetime import datetime, timezone
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
from models.baselines import rule_baseline_predict

MODEL_VERSION = "baseline-rule-v0.1"
SCHEMA_VERSION = "1.0.0"

def predict(payload: dict, confidence_threshold: float = 0.55) -> dict:
    clause = payload.get("clause_text", "")
    playbook = payload.get("playbook_text", "")
    label = rule_baseline_predict(payload)
    confidence = 0.62 if label != "insufficient-context" else 0.45
    abstained = confidence < confidence_threshold or label == "insufficient-context"

    snapshot_raw = json.dumps(payload, ensure_ascii=False, sort_keys=True)
    snapshot_hash = hashlib.sha256(snapshot_raw.encode("utf-8")).hexdigest()

    return {
        "predicted_label": label,
        "confidence": round(confidence, 4),
        "abstained": abstained,
        "rationale": f"Predicted '{label}' using local rule baseline (replace with fine-tuned checkpoint).",
        "source_clause_span": clause[:200],
        "playbook_span": playbook[:200],
        "input_snapshot_sha256": snapshot_hash,
        "cutoff": datetime.now(timezone.utc).isoformat(),
        "model_version": MODEL_VERSION,
        "schema_version": SCHEMA_VERSION,
    }

if __name__ == "__main__":
    sample = {
        "clause_text": "Phat vi pham hop dong la 20% gia tri phan nghia vu bi vi pham.",
        "playbook_text": "Muc phat vi pham toi da khong qua 8% gia tri phan nghia vu bi vi pham.",
        "contract_type": "service",
        "playbook_version": "v1.0",
        "check_condition": "penalty_cap",
    }
    print(json.dumps(predict(sample), ensure_ascii=False, indent=2))