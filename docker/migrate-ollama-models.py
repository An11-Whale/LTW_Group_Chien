"""Move native models on the same filesystem, without copying or overwriting."""
from pathlib import Path
import json
import os
import sys

source = Path(sys.argv[1]).expanduser().resolve()
destination = Path(sys.argv[2]).expanduser().resolve()
if not source.is_dir() or source == destination:
    raise SystemExit("Native models source is missing or invalid.")
if destination.exists():
    raise SystemExit("Destination already exists; no files were changed.")
destination.parent.mkdir(parents=True, exist_ok=True)
if source.stat().st_dev != destination.parent.stat().st_dev:
    raise SystemExit("Different filesystems: stopped to avoid a large copy.")

def inventory(root):
    return {
        str(path.relative_to(root)): [path.stat().st_ino, path.stat().st_size]
        for path in root.rglob("*") if path.is_file()
    }

before = inventory(source)
if not before:
    raise SystemExit("Source has no model files.")
os.rename(source, destination)
after = inventory(destination)
if before != after:
    # Restore immediately if metadata changed during the move.
    os.rename(destination, source)
    raise SystemExit("Model inventory mismatch; native directory restored.")
manifest = destination.parent / "migration-inventory.json"
manifest.write_text(json.dumps({"source": str(source), "destination": str(destination),
    "files": before}, indent=2))
print(f"Moved {len(after)} model files; sizes and inodes unchanged. Inventory: {manifest}")
