import json
from pathlib import Path
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.linear_model import LogisticRegression
from sklearn.metrics import classification_report, f1_score
from sklearn.pipeline import Pipeline

LABELS = ["compliant", "deviation", "missing", "insufficient-context"]

def load_jsonl(path: Path):
    with path.open("r", encoding="utf-8-sig") as f:
        return [json.loads(line) for line in f if line.strip()]

def rule_baseline_predict(row: dict) -> str:
    c = row["clause_text"].lower()
    if any(k in c for k in ["khong de cap", "khong co dieu khoan", "thieu"]):
        return "missing"
    if any(k in c for k in ["phu luc", "xac nhan sau", "het hieu luc", "chinh sach cu"]):
        return "insufficient-context"
    if any(k in c for k in ["khong gioi han", "20%", "ngay lap tuc", "khong can bao truoc"]):
        return "deviation"
    return "compliant"

def run_baselines():
    base = Path("Modules/Sign/AI/PlaybookReview/dataset/processed")
    train = load_jsonl(base / "train.jsonl")
    test = load_jsonl(base / "test.jsonl")

    y_test = [r["label"] for r in test]

    # Baseline 1: Rule keyword
    b1_preds = [rule_baseline_predict(r) for r in test]
    b1_f1 = f1_score(y_test, b1_preds, average="macro", zero_division=0)
    print(f"=== Baseline 1 (Rule Keyword) | Macro-F1: {b1_f1:.4f} ===")
    print(classification_report(y_test, b1_preds, zero_division=0))

    # Baseline 2: TF-IDF + Logistic Regression
    def make_text(r):
        return f"[{r['contract_type']}|{r['playbook_version']}|{r['check_condition']}] {r['clause_text']} [SEP] {r['playbook_text']}"

    X_train = [make_text(r) for r in train]
    y_train = [r["label"] for r in train]
    X_test = [make_text(r) for r in test]

    clf = Pipeline([
        ("tfidf", TfidfVectorizer(ngram_range=(1, 2), max_features=5000)),
        ("lr", LogisticRegression(max_iter=1000, random_state=42)),
    ])
    clf.fit(X_train, y_train)
    b2_preds = clf.predict(X_test)
    b2_f1 = f1_score(y_test, b2_preds, average="macro", zero_division=0)
    print(f"=== Baseline 2 (TF-IDF + LogReg) | Macro-F1: {b2_f1:.4f} ===")
    print(classification_report(y_test, b2_preds, zero_division=0))

if __name__ == "__main__":
    run_baselines()