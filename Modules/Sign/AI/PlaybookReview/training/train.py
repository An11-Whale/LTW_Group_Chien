import argparse, hashlib, json, joblib
from datetime import datetime, timezone
from pathlib import Path
from sklearn.calibration import CalibratedClassifierCV
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.linear_model import LogisticRegression
from sklearn.pipeline import Pipeline

def load_jsonl(path: Path):
    with path.open("r", encoding="utf-8-sig") as f:
        return [json.loads(line) for line in f if line.strip()]

def format_text(r: dict, use_meta: bool = True) -> str:
    if use_meta:
        return f"[{r['contract_type']}|{r['playbook_version']}|{r['check_condition']}] {r['clause_text']} [SEP] {r['playbook_text']}"
    return f"{r['clause_text']} [SEP] {r['playbook_text']}"

def sha256_file(path: Path) -> str:
    h = hashlib.sha256()
    with path.open("rb") as f:
        for chunk in iter(lambda: f.read(8192), b""):
            h.update(chunk)
    return h.hexdigest()

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--data-dir", default="Modules/Sign/AI/PlaybookReview/dataset/processed")
    parser.add_argument("--out-dir", default="Modules/Sign/AI/PlaybookReview/checkpoints")
    parser.add_argument("--seed", type=int, default=42)
    parser.add_argument("--no-meta", action="store_true", help="Ablation 1: bo contract_type/playbook_version/check_condition")
    parser.add_argument("--no-calibration", action="store_true", help="Ablation 2: bo calibration xac suat")
    args = parser.parse_args()

    train_rows = load_jsonl(Path(args.data_dir) / "train.jsonl")
    X_train = [format_text(r, use_meta=not args.no_meta) for r in train_rows]
    y_train = [r["label"] for r in train_rows]

    base_lr = LogisticRegression(max_iter=1000, random_state=args.seed, class_weight="balanced")
    if args.no_calibration or len(train_rows) < 20:
        clf = base_lr
        calibrated = False
    else:
        clf = CalibratedClassifierCV(base_lr, method="sigmoid", cv=3)
        calibrated = True

    pipe = Pipeline([
        ("tfidf", TfidfVectorizer(ngram_range=(1, 2), max_features=20000, sublinear_tf=True)),
        ("clf", clf),
    ])
    pipe.fit(X_train, y_train)

    out_dir = Path(args.out_dir)
    out_dir.mkdir(parents=True, exist_ok=True)
    tag = f"model_seed{args.seed}"
    if args.no_meta: tag += "_nometa"
    if args.no_calibration: tag += "_nocalib"

    model_path = out_dir / f"{tag}.joblib"
    joblib.dump({"pipeline": pipe, "use_meta": not args.no_meta, "calibrated": calibrated, "seed": args.seed}, model_path)
    digest = sha256_file(model_path)

    meta = {
        "model_file": model_path.name,
        "sha256": digest,
        "seed": args.seed,
        "use_meta": not args.no_meta,
        "calibrated": calibrated,
        "train_samples": len(train_rows),
        "trained_at": datetime.now(timezone.utc).isoformat(),
    }
    (out_dir / f"{tag}_meta.json").write_text(json.dumps(meta, indent=2), encoding="utf-8")
    print(f"[OK] Saved {model_path} | sha256={digest[:16]}... | calibrated={calibrated}")

if __name__ == "__main__":
    main()