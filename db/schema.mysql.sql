-- ===== طبقة IFTTT لـ Whats360 — MySQL =====
-- جداول جديدة بس. مفيش أي تعديل على جداول الخدمة الموجودة.
-- التشغيل: mysql -u USER -p DBNAME < schema.mysql.sql

CREATE TABLE IF NOT EXISTS ifttt_accounts (
  account_id     VARCHAR(64)  NOT NULL,
  instance_id    VARCHAR(64)  NOT NULL DEFAULT '',
  api_token_enc  TEXT         NOT NULL,
  name           VARCHAR(190) NOT NULL DEFAULT '',
  webhook_secret VARCHAR(64)  NOT NULL DEFAULT '',
  created_at     VARCHAR(32)  NOT NULL,
  PRIMARY KEY (account_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ifttt_tokens (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  token_hash   CHAR(64)     NOT NULL,
  account_id   VARCHAR(64)  NOT NULL,
  created_at   VARCHAR(32)  NOT NULL,
  last_used_at VARCHAR(32)  NULL,
  revoked_at   VARCHAR(32)  NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_token_hash (token_hash),
  KEY idx_account (account_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ifttt_auth_codes (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  code_hash    CHAR(64)      NOT NULL,
  account_id   VARCHAR(64)   NOT NULL,
  state        VARCHAR(190)  NULL,
  redirect_uri VARCHAR(255)  NULL,
  created_at   VARCHAR(32)   NOT NULL,
  used_at      VARCHAR(32)   NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_code_hash (code_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ifttt_events (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  account_id  VARCHAR(64)   NOT NULL,
  instance_id VARCHAR(64)   NOT NULL DEFAULT '',
  event_type  VARCHAR(16)   NOT NULL,
  message_id  VARCHAR(128)  NOT NULL,
  phone       VARCHAR(32)   NOT NULL DEFAULT '',
  message     TEXT          NULL,
  sender_name VARCHAR(190)  NOT NULL DEFAULT '',
  chat_jid    VARCHAR(128)  NOT NULL DEFAULT '',
  media_url   VARCHAR(512)  NOT NULL DEFAULT '',
  ts          INT UNSIGNED  NOT NULL,
  created_at  VARCHAR(32)   NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_account_message (account_id, message_id),
  KEY idx_feed (account_id, event_type, ts),
  KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
