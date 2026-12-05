"""Standalone SQLite checks for the migration (no Laravel dependencies)."""
import sqlite3
import unittest
from pathlib import Path

SQL = (Path(__file__).resolve().parents[2] / 'database/migrations/sql/expand_club_sqlite.sql').read_text(encoding='utf-8')
OLD_SCHEMA = '''
CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR NOT NULL, email VARCHAR NOT NULL UNIQUE,
 email_verified_at DATETIME, password VARCHAR NOT NULL, role VARCHAR NOT NULL DEFAULT 'client' CHECK(role IN ('admin','client')),
 remember_token VARCHAR, created_at DATETIME, updated_at DATETIME);
CREATE TABLE computers (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR NOT NULL UNIQUE, description TEXT,
 is_active BOOLEAN NOT NULL DEFAULT 1, created_at DATETIME, updated_at DATETIME);
CREATE TABLE bookings (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
 computer_id INTEGER NOT NULL REFERENCES computers(id) ON DELETE RESTRICT, starts_at DATETIME NOT NULL, ends_at DATETIME NOT NULL,
 created_at DATETIME, updated_at DATETIME);
CREATE INDEX bookings_computer_id_starts_at_ends_at_index ON bookings(computer_id,starts_at,ends_at);
CREATE INDEX bookings_user_id_starts_at_index ON bookings(user_id,starts_at);
'''

class MigrationTest(unittest.TestCase):
    def setUp(self):
        self.db = sqlite3.connect(':memory:')
        self.db.execute('PRAGMA foreign_keys=ON')
        self.db.executescript(OLD_SCHEMA)

    def tearDown(self):
        self.db.close()

    def migrate(self):
        self.db.commit()
        self.db.execute('PRAGMA foreign_keys=OFF')
        self.db.executescript('BEGIN;\n' + SQL)
        self.assertEqual(self.db.execute('PRAGMA foreign_key_check').fetchall(), [])
        self.db.commit()
        self.db.execute('PRAGMA foreign_keys=ON')

    def test_empty_database_can_migrate_and_new_role_is_allowed(self):
        self.migrate()
        self.db.execute("INSERT INTO users(name,email,password,role) VALUES('Manager','manager@test','hash','manager')")
        self.assertEqual(self.db.execute('SELECT role FROM users').fetchone()[0], 'manager')
        with self.assertRaises(sqlite3.IntegrityError):
            self.db.execute("INSERT INTO users(name,email,password,role) VALUES('Invalid','invalid@test','hash','superadmin')")

    def test_legacy_rows_are_preserved(self):
        self.db.execute("INSERT INTO users(id,name,email,password,role) VALUES(7,'Client','client@test','old-hash','client')")
        self.db.execute("INSERT INTO computers(id,name,is_active) VALUES(9,'Old PC',1)")
        self.db.execute("INSERT INTO bookings(id,user_id,computer_id,starts_at,ends_at) VALUES(12,7,9,'2030-01-01 10:00:00','2030-01-01 11:00:00')")
        self.migrate()
        self.assertEqual(self.db.execute('SELECT id,user_id,computer_id,hall_id,status FROM bookings').fetchone(), (12,7,9,None,'confirmed'))
        self.assertEqual(self.db.execute('SELECT id,password,role FROM users').fetchone(), (7,'old-hash','client'))
        self.assertEqual(self.db.execute('SELECT id,is_vip,hourly_rate FROM computers').fetchone(), (9,0,150))
        with self.assertRaises(sqlite3.IntegrityError):
            self.db.execute('DELETE FROM users WHERE id=7')
        with self.assertRaises(sqlite3.IntegrityError):
            self.db.execute('DELETE FROM computers WHERE id=9')

    def test_resource_exclusivity_and_foreign_keys(self):
        self.migrate()
        self.db.execute("INSERT INTO users(name,email,password) VALUES('Client','a@test','hash')")
        self.db.execute("INSERT INTO halls(name) VALUES('Arena')")
        self.db.execute("INSERT INTO computers(name,hall_id) VALUES('PC',1)")
        self.db.execute("INSERT INTO bookings(user_id,hall_id,starts_at,ends_at) VALUES(1,1,'2030-01-01 10:00:00','2030-01-01 11:00:00')")
        self.assertEqual(self.db.execute('SELECT status,computer_id FROM bookings').fetchone(), ('pending',None))
        for pc, hall in [(None,None),(1,1),(999,None)]:
            with self.assertRaises(sqlite3.IntegrityError):
                self.db.execute("INSERT INTO bookings(user_id,computer_id,hall_id,starts_at,ends_at) VALUES(1,?,?,'2030-01-01 10:00:00','2030-01-01 11:00:00')", (pc,hall))
        with self.assertRaises(sqlite3.IntegrityError):
            self.db.execute('DELETE FROM halls WHERE id=1')
        self.db.execute("INSERT INTO repair_reports(computer_id,user_id,description) VALUES(1,1,'Broken keyboard')")
        self.assertEqual(self.db.execute('SELECT status FROM repair_reports').fetchone()[0], 'new')

if __name__ == '__main__':
    unittest.main(verbosity=2)
