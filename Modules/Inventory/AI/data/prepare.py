"""WHS-AI-01/02. Offline CSV profiling only. No model fitting."""
import csv
import hashlib
import json
import re
from collections import Counter, defaultdict
from datetime import date, timedelta
from decimal import Decimal
from pathlib import Path
from sys import argv

FIELDS = 'event_id sku warehouse day kind qty stockout promo reason label synthetic'.split()
KINDS = 'sale return receipt adjustment transfer_in transfer_out'.split()


def validate(row):
    if set(row) != set(FIELDS) or not all(row.values()):
        return 'missing'
    if not all(re.fullmatch(r'[A-Za-z0-9][A-Za-z0-9_.-]{0,63}', row[k])
               for k in ('sku', 'warehouse', 'event_id', 'reason')):
        return 'code'
    try:
        if date.fromisoformat(row['day']).isoformat() != row['day']:
            return 'date'
    except ValueError:
        return 'date'
    if row['kind'] not in KINDS or row['label'] not in ('unknown', 'normal', 'anomaly'):
        return 'category'
    if row['synthetic'] not in ('0', '1') or any(
            row[k] not in ('0', '1', 'unknown') for k in ('stockout', 'promo')):
        return 'flag'
    if not re.fullmatch(r'-?[0-9]{1,14}(?:[.][0-9]{1,6})?', row['qty']):
        return 'quantity'
    if Decimal(row['qty']) < 0 and row['kind'] != 'adjustment':
        return 'negative_sync'
    return None


def prepare(src, out):
    days, weeks = defaultdict(Counter), defaultdict(Counter)
    seen, rejects, labels = {}, [], Counter()
    flags, reasons = defaultdict(set), defaultdict(set)
    with src.open(encoding='utf-8-sig', newline='') as stream:
        reader = csv.DictReader(stream)
        if reader.fieldnames != FIELDS:
            raise ValueError('Header must match fixture.csv')
        for line, row in enumerate(reader, 2):
            error = validate(row)
            if error:
                rejects.append((line, error))
                continue
            key = row['event_id']
            if key in seen:
                if seen[key] != row:
                    raise ValueError(f'Conflicting event_id at row {line}')
                rejects.append((line, 'duplicate'))
                continue
            seen[key] = row
            day = date.fromisoformat(row['day'])
            base = row['sku'], row['warehouse'], row['synthetic']
            dk = (*base, day)
            wk = (*base, day - timedelta(days=day.weekday()))
            kind, qty = row['kind'], Decimal(row['qty'])
            days[dk][kind] += qty
            reasons[dk].add(row['reason'])
            weeks[wk][kind] += qty
            for k in ('stockout', 'promo'):
                flags[wk, k].add(row[k])
            labels[row['synthetic'] + '/' + row['label']] += 1
    # No row for unobserved days. A partial week is never assumed complete.
    def flag(wk, k):
        v = flags[wk, k]
        return '1' if '1' in v else 'unknown' if 'unknown' in v else '0'

    out.mkdir(parents=True, exist_ok=False)
    def export(name, header, rows):
        with (out / name).open('w', newline='', encoding='utf-8') as fp:
            writer = csv.writer(fp, lineterminator='\n')
            writer.writerow(header.split())
            writer.writerows(rows)

    export('daily.csv', 'sku warehouse synthetic day ' + ' '.join(KINDS) + ' reasons',
           [(*k, *(values[x] for x in KINDS), '|'.join(sorted(reasons[k])))
            for k, values in sorted(days.items())])
    export('weekly.csv', 'sku warehouse synthetic monday sold returned stockout_seen promo_seen',
           [(*k, v['sale'], v['return'], flag(k, 'stockout'), flag(k, 'promo'))
            for k, v in sorted(weeks.items())])
    export('excluded.csv', 'row reason', rejects)
    export('labels.csv', 'event_id sku warehouse day synthetic label',
           [(k, v['sku'], v['warehouse'], v['day'], v['synthetic'], v['label'])
            for k, v in sorted(seen.items())])
    dates = [k[-1].isoformat() for k in days]
    summary = dict(schema='WHS-events-v1', sha256=hashlib.sha256(src.read_bytes()).hexdigest(),
                   rows=len(seen)+len(rejects), kept=len(seen), excluded=len(rejects),
                   first=min(dates, default=None), last=max(dates, default=None),
                   daily=len(days), weekly=len(weeks), labels=labels, training_ready=False)
    (out / 'profile.json').write_text(json.dumps(summary, indent=2)+'\n', encoding='utf-8')
    print(json.dumps(summary))
    return summary


if __name__ == '__main__':
    if len(argv) != 3:
        raise SystemExit('Usage: python prepare.py input.csv NEW_OUTPUT_DIR')
    prepare(Path(argv[1]), Path(argv[2]))
