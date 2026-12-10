import json
import sqlite3
import unittest
from datetime import date, timedelta
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]


class DirectorySchemaTest(unittest.TestCase):
    def setUp(self):
        self.db = sqlite3.connect(":memory:")
        self.addCleanup(self.db.close)
        self.db.execute("PRAGMA foreign_keys=ON")
        self.db.executescript((ROOT / "database/schema.sql").read_text())
        self.db.executescript("""
            INSERT INTO organizations (id,name) VALUES (1,'Provider A'),(2,'Provider B');
            INSERT INTO places (id,organization_id,name,area,address,consent) VALUES
                (1,1,'First','Dhaka','Address A',1),(2,1,'Second','Dhaka','Address B',1);
            INSERT INTO services (id,organization_id,title,category,details) VALUES
                (1,1,'Training','training','Course'),(2,2,'Other','education','School');
            INSERT INTO offerings (id,organization_id,place_id,service_id,hours,contact,active) VALUES
                (1,1,1,1,'9AM','Central contact',1),(2,1,2,1,'10AM','Other contact',1);
        """)

    def test_service_cannot_be_linked_to_another_providers_branch(self):
        with self.assertRaises(sqlite3.IntegrityError):
            self.db.execute("INSERT INTO offerings VALUES (3,1,1,2,'9AM','Contact',NULL,NULL,NULL,1)")

    def test_consent_and_archiving_remove_public_rows(self):
        self.assertEqual(self.db.execute("SELECT COUNT(*) FROM public_offerings").fetchone()[0], 2)
        self.db.execute("UPDATE places SET consent=0 WHERE id=1")
        self.assertEqual(self.db.execute("SELECT id FROM public_offerings").fetchall(), [(2,)])
        self.db.execute("UPDATE organizations SET archived_at=CURRENT_TIMESTAMP WHERE id=1")
        self.assertEqual(self.db.execute("SELECT COUNT(*) FROM public_offerings").fetchone()[0], 0)

    def test_score_and_assessment_scope(self):
        now = date.today().isoformat()
        valid = (1, 1, "form", now, now, 9, "Reviewer", "Evidence", "v1")
        self.db.execute("INSERT INTO assessments VALUES (?,?,?,?,?,?,?,?,?)", valid)
        for score in [5, 11, 9.5]:
            with self.assertRaises(sqlite3.IntegrityError):
                self.db.execute("INSERT INTO assessments VALUES (?,?,?,?,?,?,?,?,?)", (2, *valid[1:5], score, *valid[6:]))
        with self.assertRaises(sqlite3.IntegrityError):
            self.db.execute("INSERT INTO approved_assessments VALUES (2,1)")
        with self.assertRaises(sqlite3.IntegrityError):
            self.db.execute("INSERT INTO findings VALUES (1,1,2,'toilet','available','')")

    def test_expired_rating_is_not_public(self):
        yesterday = (date.today() - timedelta(days=1)).isoformat()
        self.db.execute("INSERT INTO assessments VALUES (1,1,'visit',?,?,8,'Reviewer','Evidence','v1')", (yesterday, yesterday))
        self.db.execute("INSERT INTO approved_assessments VALUES (1,1)")
        self.assertEqual(self.db.execute("SELECT half_stars FROM public_offerings WHERE id=1").fetchone()[0], None)

    def test_taxonomy(self):
        terms = json.loads((ROOT / "database/catalogue.json").read_text())
        self.assertEqual(len(terms["categories"]), 8)
        self.assertEqual([names[1] for names in terms["entertainment"].values()], [
            "রেস্তোরাঁ বা ক্যাফে", "পার্ক বা পর্যটন স্থান", "সিনেমা হল বা থিয়েটার",
            "জাদুঘর বা সাংস্কৃতিক কেন্দ্র", "ঐতিহাসিক স্থান", "অন্যান্য",
        ])


if __name__ == "__main__":
    unittest.main()
