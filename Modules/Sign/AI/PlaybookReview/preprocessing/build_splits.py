import hashlib, json, random, sys
from collections import Counter, defaultdict
from pathlib import Path

SEED = 42

def load_rows(path: Path):
    with path.open("r", encoding="utf-8-sig") as f:
        return [json.loads(line) for line in f if line.strip()]

def group_split(rows, train_ratio=0.70, val_ratio=0.15, seed=SEED):
    groups = defaultdict(list)
    for r in rows: groups[r["document_id"]].append(r)
    doc_ids = sorted(groups.keys())
    random.Random(seed).shuffle(doc_ids)
    n = len(doc_ids)
    n_train, n_val = int(n * train_ratio), int(n * val_ratio)
    train_docs, val_docs, test_docs = set(doc_ids[:n_train]), set(doc_ids[n_train:n_train+n_val]), set(doc_ids[n_train+n_val:])
    assert train_docs.isdisjoint(val_docs) and train_docs.isdisjoint(test_docs) and val_docs.isdisjoint(test_docs)
    out = {"train": [], "val": [], "test": []}
    for doc_id, items in groups.items():
        if doc_id in train_docs: out["train"].extend(items)
        elif doc_id in val_docs: out["val"].extend(items)
        else: out["test"].extend(items)
    return out

def write_jsonl(path: Path, rows):
    path.parent.mkdir(parents=True, exist_ok=True)
    h = hashlib.sha256()
    with path.open("w", encoding="utf-8") as f:
        for r in rows:
            line = json.dumps(r, ensure_ascii=False) + "\n"
            f.write(line); h.update(line.encode("utf-8"))
    return h.hexdigest()

def main():
    base = Path("Modules/Sign/AI/PlaybookReview/dataset")
    src = Path(sys.argv[1]) if len(sys.argv) > 1 else base / "raw" / "samples.jsonl"
    summary = {"seed": SEED, "splits": {}}
    for name, items in group_split(load_rows(src)).items():
        sha = write_jsonl(base / "processed" / f"{name}.jsonl", items)
        dist = dict(Counter(r["label"] for r in items))
        summary["splits"][name] = {"count": len(items), "documents": len({r["document_id"] for r in items}), "label_distribution": dist, "sha256": sha}
        print(f"[{name}] {len(items)} rows | labels={dist} | sha256={sha[:12]}...")
    (base / "split_hashes.json").write_text(json.dumps(summary, ensure_ascii=False, indent=2), encoding="utf-8")
    print("[OK] Saved split_hashes.json")

if __name__ == "__main__":
    main()