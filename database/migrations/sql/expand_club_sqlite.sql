-- SQLite: rebuild tables whose column constraints change, preserving existing IDs.
CREATE TABLE users_v2 (
    id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
    name VARCHAR NOT NULL,
    email VARCHAR NOT NULL UNIQUE,
    email_verified_at DATETIME NULL,
    password VARCHAR NOT NULL,
    role VARCHAR NOT NULL DEFAULT 'client' CHECK (role IN ('admin', 'client', 'manager')),
    remember_token VARCHAR NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL
);
INSERT INTO users_v2 (id, name, email, email_verified_at, password, role, remember_token, created_at, updated_at)
SELECT id, name, email, email_verified_at, password, role, remember_token, created_at, updated_at FROM users;
UPDATE sqlite_sequence SET seq = MAX(seq, COALESCE((SELECT seq FROM sqlite_sequence WHERE name = 'users'), 0)) WHERE name = 'users_v2';
DROP TABLE users;
ALTER TABLE users_v2 RENAME TO users;

CREATE TABLE halls (
    id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
    name VARCHAR(80) NOT NULL UNIQUE,
    description TEXT NULL,
    is_vip BOOLEAN NOT NULL DEFAULT 0,
    is_active BOOLEAN NOT NULL DEFAULT 1,
    capacity INTEGER NOT NULL DEFAULT 1 CHECK (capacity > 0),
    hourly_rate INTEGER NOT NULL DEFAULT 1000 CHECK (hourly_rate > 0),
    created_at DATETIME NULL,
    updated_at DATETIME NULL
);
ALTER TABLE computers ADD COLUMN hall_id INTEGER NULL REFERENCES halls(id) ON DELETE RESTRICT;
ALTER TABLE computers ADD COLUMN is_vip BOOLEAN NOT NULL DEFAULT 0;
ALTER TABLE computers ADD COLUMN hourly_rate INTEGER NOT NULL DEFAULT 150 CHECK (hourly_rate > 0);
CREATE INDEX computers_hall_id_index ON computers(hall_id);

CREATE TABLE bookings_v2 (
    id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    computer_id INTEGER NULL REFERENCES computers(id) ON DELETE RESTRICT,
    hall_id INTEGER NULL REFERENCES halls(id) ON DELETE RESTRICT,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    status VARCHAR NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'confirmed', 'rejected')),
    reviewed_by INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
    reviewed_at DATETIME NULL,
    review_note VARCHAR(500) NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    CHECK ((computer_id IS NULL) <> (hall_id IS NULL)),
    CHECK (ends_at > starts_at)
);
-- Old bookings had no approval step, so keep them effective as confirmed.
INSERT INTO bookings_v2 (id, user_id, computer_id, starts_at, ends_at, status, created_at, updated_at)
SELECT id, user_id, computer_id, starts_at, ends_at, 'confirmed', created_at, updated_at FROM bookings;
UPDATE sqlite_sequence SET seq = MAX(seq, COALESCE((SELECT seq FROM sqlite_sequence WHERE name = 'bookings'), 0)) WHERE name = 'bookings_v2';
DROP TABLE bookings;
ALTER TABLE bookings_v2 RENAME TO bookings;
CREATE INDEX bookings_computer_id_starts_at_ends_at_index ON bookings(computer_id, starts_at, ends_at);
CREATE INDEX bookings_hall_id_starts_at_ends_at_index ON bookings(hall_id, starts_at, ends_at);
CREATE INDEX bookings_user_id_starts_at_index ON bookings(user_id, starts_at);
CREATE INDEX bookings_status_index ON bookings(status);

CREATE TABLE repair_reports (
    id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
    computer_id INTEGER NOT NULL REFERENCES computers(id) ON DELETE RESTRICT,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    handled_by INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
    description TEXT NOT NULL,
    status VARCHAR NOT NULL DEFAULT 'new' CHECK (status IN ('new', 'seen', 'repairing', 'resolved')),
    manager_note TEXT NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL
);
CREATE INDEX repair_reports_computer_id_status_index ON repair_reports(computer_id, status);
CREATE TABLE club_write_lock (
    id INTEGER PRIMARY KEY NOT NULL,
    revision INTEGER NOT NULL DEFAULT 0
);
INSERT INTO club_write_lock (id, revision) VALUES (1, 0);
