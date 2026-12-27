import argparse
import hashlib
import json
from collections import defaultdict
from pathlib import Path


def sha256_file(path: Path) -> str:
    h = hashlib.sha256()
    with path.open("rb") as f:
        for chunk in iter(lambda: f.read(1024 * 1024), b""):
            h.update(chunk)
    return h.hexdigest()


def assign_splits(records: list[dict], ratios=(0.7, 0.15, 0.15)) -> list[dict]:
    groups = defaultdict(list)
    for rec in records:
        groups[rec["doc_group_id"]].append(rec)

    # Sắp xếp deterministic theo group_id để tái lập được giữa các lần chạy
    group_ids = sorted(groups.keys())
    total = len(records)
    target_train = int(total * ratios[0])
    target_val = int(total * ratios[1])

    counts = {"train": 0, "val": 0, "test": 0}
    out = []

    for gid in group_ids:
        items = groups[gid]
        n = len(items)
        if counts["train"] + n <= target_train or counts["train"] == 0:
            split = "train"
        elif counts["val"] + n <= target_val:
            split = "val"
        else:
            split = "test"

        counts[split] += n
        for item in items:
            item_copy = dict(item)
            item_copy["split"] = split
            out.append(item_copy)

    return out


def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("--input", required=True, help="Path to manifest JSON")
    parser.add_argument("--output", required=True, help="Path to output split JSON")
    parser.add_argument("--dataset-dir", default="", help="Optional folder to verify sha256")
    args = parser.parse_args()

    data = json.loads(Path(args.input).read_text(encoding="utf-8"))
    records = data.get("records", [])

    if args.dataset_dir:
        base = Path(args.dataset_dir)
        for rec in records:
            file_path = base / rec.get("filename", "")
            if file_path.exists():
                rec["sha256"] = sha256_file(file_path)

    split_records = assign_splits(records)
    data["records"] = split_records

    out_path = Path(args.output)
    out_path.parent.mkdir(parents=True, exist_ok=True)
    out_path.write_text(json.dumps(data, ensure_ascii=False, indent=2), encoding="utf-8")
    print(f"Wrote {len(split_records)} records -> {out_path}")


if __name__ == "__main__":
    main()