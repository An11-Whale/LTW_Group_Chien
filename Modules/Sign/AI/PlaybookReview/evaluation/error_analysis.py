import argparse, json, joblib
from pathlib import Path

def load_jsonl(path: Path):
    with path.open("r", encoding="utf-8-sig") as f:
        return [json.loads(line) for line in f if line.strip()]

def format_text(r: dict, use_meta: bool = True) -> str:
    if use_meta:
        return f"[{r['contract_type']}|{r['playbook_version']}|{r['check_condition']}] {r['clause_text']} [SEP] {r['playbook_text']}"
    return f"{r['clause_text']} [SEP] {r['playbook_text']}"

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--model", required=True)
    parser.add_argument("--test-file", default="Modules/Sign/AI/PlaybookReview/dataset/processed/test.jsonl")
    parser.add_argument("--out", default="Modules/Sign/AI/PlaybookReview/evaluation/errors.jsonl")
    args = parser.parse_args()

    bundle = joblib.load(args.model)
    pipe, use_meta = bundle["pipeline"], bundle.get("use_meta", True)
    rows = load_jsonl(Path(args.test_file))
    X = [format_text(r, use_meta=use_meta) for r in rows]
    preds = list(pipe.predict(X))
    probs = pipe.predict_proba(X)

    errors = []
    for r, p, pr in zip(rows, preds, probs):
        if p != r["label"]:
            errors.append({
                "id": r["id"],
                "document_id": r["document_id"],
                "true_label": r["label"],
                "pred_label": p,
                "confidence": round(float(max(pr)), 4),
                "hard_cases": r.get("hard_cases", []),
                "clause_text": r["clause_text"][:160],
            })

    out_path = Path(args.out)
    out_path.parent.mkdir(parents=True, exist_ok=True)
    with out_path.open("w", encoding="utf-8") as f:
        for e in errors:
            f.write(json.dumps(e, ensure_ascii=False) + "\n")
    print(f"[OK] Saved {len(errors)} error cases to {out_path}")

if __name__ == "__main__":
    main()