-- ===== طبقة IFTTT لـ Whats360 — SQLite (للاختبار المحلي بس) =====

CREATE TABLE IF NOT EXISTS ifttt_accounts (
  account_id     TEXT PRIMARY KEY,
  instance_id    TEXT NOT NULL DEFAULT '',
  api_token_enc  TEXT NOT NULL,
  name           TEXT NOT NULL DEFAULT '',
  webhook_secret TEXT NOT NULL DEFAULT '',
  created_at     TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS ifttt_tokens (
  id           INTEGER PRIMARY KEY AUTOINCREMENT,
  token_hash   TEXT NOT NULL UNIQUE,
  account_id   TEXT NOT NULL,
  created_at   TEXT NOT NULL,
  last_used_at TEXT,
  revoked_at   TEXT
);

CREATE TABLE IF NOT EXISTS ifttt_auth_codes (
  id           INTEGER PRIMARY KEY AUTOINCREMENT,
  code_hash    TEXT NOT NULL UNIQUE,
  account_id   TEXT NOT NULL,
  state        TEXT,
  redirect_uri TEXT,
  created_at   TEXT NOT NULL,
  used_at      TEXT
);

CREATE TABLE IF NOT EXISTS ifttt_events (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  account_id  TEXT NOT NULL,
  instance_id TEXT NOT NULL DEFAULT '',
  event_type  TEXT NOT NULL,
  message_id  TEXT NOT NULL,
  phone       TEXT NOT NULL DEFAULT '',
  message     TEXT,
  sender_name TEXT NOT NULL DEFAULT '',
  chat_jid    TEXT NOT NULL DEFAULT '',
  media_url   TEXT NOT NULL DEFAULT '',
  ts          INTEGER NOT NULL,
  created_at  TEXT NOT NULL,
  UNIQUE (account_id, message_id)
);

CREATE INDEX IF NOT EXISTS idx_feed ON ifttt_events (account_id, event_type, ts);
CREATE INDEX IF NOT EXISTS idx_created ON ifttt_events (created_at);
