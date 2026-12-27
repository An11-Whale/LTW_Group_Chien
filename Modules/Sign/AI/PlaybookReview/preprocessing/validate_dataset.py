import hashlib, json, sys
from collections import Counter
from pathlib import Path

REQUIRED_FIELDS = {"id","document_id","clause_text","playbook_text","contract_type","playbook_version","check_condition","label"}
VALID_LABELS = {"compliant","deviation","missing","insufficient-context"}

def text_hash(clause: str, playbook: str) -> str:
    norm = f"{' '.join(clause.lower().split())}|||{' '.join(playbook.lower().split())}"
    return hashlib.sha256(norm.encode("utf-8")).hexdigest()

def validate(path: Path) -> int:
    if not path.exists():
        print(f"[ERROR] File not found: {path}")
        return 1
    seen_ids, seen_hashes, dup_count, errors = set(), set(), 0, []
    label_counts, hard_case_counts, doc_ids, total = Counter(), Counter(), set(), 0
    with path.open("r", encoding="utf-8-sig") as f:
        for line_no, line in enumerate(f, start=1):
            line = line.strip()
            if not line: continue
            total += 1
            try: row = json.loads(line)
            except json.JSONDecodeError as e:
                errors.append(f"Line {line_no}: invalid JSON ({e})"); continue
            missing = REQUIRED_FIELDS - set(row.keys())
            if missing:
                errors.append(f"Line {line_no}: missing fields {sorted(missing)}"); continue
            if row["id"] in seen_ids:
                errors.append(f"Line {line_no}: duplicate id '{row['id']}'")
            seen_ids.add(row["id"])
            label = row["label"]
            if label not in VALID_LABELS:
                errors.append(f"Line {line_no}: invalid label '{label}'")
            else: label_counts[label] += 1
            h = text_hash(str(row["clause_text"]), str(row["playbook_text"]))
            if h in seen_hashes: dup_count += 1
            seen_hashes.add(h)
            doc_ids.add(row["document_id"])
            for tag in row.get("hard_cases", []): hard_case_counts[tag] += 1
    print(f"Total rows: {total} | Unique docs: {len(doc_ids)} | Duplicate pairs: {dup_count}")
    print(f"Labels: {dict(label_counts)} | Hard cases: {dict(hard_case_counts)}")
    if errors:
        print(f"[FAIL] {len(errors)} errors:"); [print(" -", e) for e in errors[:10]]; return 1
    if total < 2000: print(f"[WARN] Total ({total}) < 2000 floor (DATA-04).")
    for lbl in sorted(VALID_LABELS):
        if label_counts[lbl] < 100: print(f"[WARN] Label '{lbl}' has {label_counts[lbl]} (< 100 floor).")
    print("[OK] Schema validation passed.")
    return 0

if __name__ == "__main__":
    p = Path(sys.argv[1]) if len(sys.argv) > 1 else Path("Modules/Sign/AI/PlaybookReview/dataset/raw/samples.jsonl")
    sys.exit(validate(p))