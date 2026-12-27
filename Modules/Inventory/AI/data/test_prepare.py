import csv
import tempfile
import unittest
from pathlib import Path
from prepare import prepare

SOURCE = Path(__file__).with_name('fixture.csv')


class TestPreparation(unittest.TestCase):
    def setUp(self):
        tmp = tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        self.root = Path(tmp.name)
        self.out = self.root / 'out'

    def rows(self, name):
        with (self.out / name).open(encoding='utf8') as f:
            return list(csv.DictReader(f))

    def test_fixture(self):
        s = prepare(SOURCE, self.out)
        self.assertEqual([s[k] for k in ('rows', 'kept', 'excluded', 'daily', 'weekly')], [8,6,2,6,3])
        self.assertFalse(s['training_ready'])
        self.assertEqual([x['reason'] for x in self.rows('excluded.csv')], ['duplicate','negative_sync'])
        weekly = self.rows('weekly.csv')
        self.assertEqual((weekly[0]['sold'], weekly[0]['returned']), ('4','1'))
        self.assertEqual(weekly[1]['stockout_seen'], '1')
        self.assertEqual(self.rows('daily.csv')[3]['adjustment'], '-1')
        self.assertNotIn('label', self.rows('daily.csv')[0])
        with self.assertRaises(FileExistsError):
            prepare(SOURCE, self.out)

    def test_conflict(self):
        src = self.root / 'bad.csv'
        src.write_text(SOURCE.read_text().replace('E3,', 'E2,'), encoding='utf8')
        with self.assertRaisesRegex(ValueError, 'Conflicting'):
            prepare(src, self.out)
        self.assertFalse(self.out.exists())

    def test_bad_date(self):
        src = self.root / 'bad.csv'
        src.write_text(SOURCE.read_text().replace('2026-11-30', '2026-11-31'), encoding='utf8')
        self.assertEqual(prepare(src, self.out)['kept'], 5)
        self.assertEqual(self.rows('excluded.csv')[0]['reason'], 'date')


if __name__ == '__main__':
    unittest.main()
