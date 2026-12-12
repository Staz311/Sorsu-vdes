CREATE TABLE IF NOT EXISTS parent_registrations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    parent_psid TEXT NOT NULL,
    parent_name TEXT,
    student_id TEXT NOT NULL UNIQUE,
    student_name TEXT,
    registered_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    last_message_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    is_active INTEGER DEFAULT 1
);
CREATE TABLE IF NOT EXISTS gate_scans (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    student_id TEXT NOT NULL,
    direction TEXT NOT NULL CHECK(direction IN ('IN','OUT')),
    scan_timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
    alert_status TEXT DEFAULT 'PENDING',
    api_response TEXT,
    messenger_sent INTEGER DEFAULT 0
);
CREATE TABLE IF NOT EXISTS student_sessions (
    student_id TEXT PRIMARY KEY,
    last_direction TEXT,
    last_scan_time DATETIME,
    is_inside INTEGER DEFAULT 0 CHECK(is_inside IN (0,1))
);
