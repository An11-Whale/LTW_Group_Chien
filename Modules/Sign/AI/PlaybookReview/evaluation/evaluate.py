import argparse, json, joblib, numpy as np
from pathlib import Path
from sklearn.metrics import classification_report, f1_score

LABELS = ["compliant", "deviation", "missing", "insufficient-context"]

def load_jsonl(path: Path):
    with path.open("r", encoding="utf-8-sig") as f:
        return [json.loads(line) for line in f if line.strip()]

def format_text(r: dict, use_meta: bool = True) -> str:
    if use_meta:
        return f"[{r['contract_type']}|{r['playbook_version']}|{r['check_condition']}] {r['clause_text']} [SEP] {r['playbook_text']}"
    return f"{r['clause_text']} [SEP] {r['playbook_text']}"

def expected_calibration_error(y_true, y_pred, probs, n_bins=10):
    conf = np.max(probs, axis=1)
    acc = (np.array(y_true) == np.array(y_pred)).astype(float)
    ece = 0.0
    bins = np.linspace(0.0, 1.0, n_bins + 1)
    for i in range(n_bins):
        mask = (conf > bins[i]) & (conf <= bins[i + 1])
        if np.any(mask):
            ece += np.abs(np.mean(acc[mask]) - np.mean(conf[mask])) * np.mean(mask)
    return float(ece)

def bootstrap_macro_f1(y_true, y_pred, n_boot=500, seed=42):
    rng = np.random.default_rng(seed)
    n = len(y_true)
    if n == 0: return [0.0, 0.0]
    y_true, y_pred = np.array(y_true), np.array(y_pred)
    scores = []
    for _ in range(n_boot):
        idx = rng.integers(0, n, size=n)
        scores.append(f1_score(y_true[idx], y_pred[idx], average="macro", zero_division=0))
    return [round(float(np.percentile(scores, 2.5)), 4), round(float(np.percentile(scores, 97.5)), 4)]

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--model", required=True)
    parser.add_argument("--test-file", default="Modules/Sign/AI/PlaybookReview/dataset/processed/test.jsonl")
    parser.add_argument("--out", default="Modules/Sign/AI/PlaybookReview/evaluation/report.json")
    args = parser.parse_args()

    bundle = joblib.load(args.model)
    pipe = bundle["pipeline"]
    use_meta = bundle.get("use_meta", True)

    test_rows = load_jsonl(Path(args.test_file))
    X_test = [format_text(r, use_meta=use_meta) for r in test_rows]
    y_true = [r["label"] for r in test_rows]

    y_pred = list(pipe.predict(X_test))
    probs = pipe.predict_proba(X_test)

    macro_f1 = float(f1_score(y_true, y_pred, average="macro", zero_division=0))
    ece = expected_calibration_error(y_true, y_pred, probs)
    ci95 = bootstrap_macro_f1(y_true, y_pred)
    report = classification_report(y_true, y_pred, output_dict=True, zero_division=0)

    out_data = {
        "model": Path(args.model).name,
        "test_samples": len(test_rows),
        "macro_f1": round(macro_f1, 4),
        "macro_f1_ci95": ci95,
        "ece": round(ece, 4),
        "per_class": {k: report[k] for k in LABELS if k in report},
    }
    Path(args.out).write_text(json.dumps(out_data, ensure_ascii=False, indent=2), encoding="utf-8")
    print(json.dumps(out_data, ensure_ascii=False, indent=2))
    print(f"[OK] Saved report to {args.out}")

if __name__ == "__main__":
    main()