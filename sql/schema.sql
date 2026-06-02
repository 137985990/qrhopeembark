-- QR Redirect Analytics schema

CREATE TABLE IF NOT EXISTS counselors (
  id INT AUTO_INCREMENT,
  code VARCHAR(16) NOT NULL,
  name VARCHAR(128) NULL,
  remarks TEXT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  password_hash VARCHAR(255) NULL,
  must_change_password TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @col_active := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'counselors' AND COLUMN_NAME = 'active');
SET @sql_active := IF(@col_active = 0, 'ALTER TABLE counselors ADD COLUMN active TINYINT(1) NOT NULL DEFAULT 1 AFTER remarks', 'SELECT 1');
PREPARE stmt_active FROM @sql_active; EXECUTE stmt_active; DEALLOCATE PREPARE stmt_active;

SET @col_hash := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'counselors' AND COLUMN_NAME = 'password_hash');
SET @sql_hash := IF(@col_hash = 0, 'ALTER TABLE counselors ADD COLUMN password_hash VARCHAR(255) NULL AFTER active', 'SELECT 1');
PREPARE stmt_hash FROM @sql_hash; EXECUTE stmt_hash; DEALLOCATE PREPARE stmt_hash;

SET @col_change := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'counselors' AND COLUMN_NAME = 'must_change_password');
SET @sql_change := IF(@col_change = 0, 'ALTER TABLE counselors ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 1 AFTER password_hash', 'SELECT 1');
PREPARE stmt_change FROM @sql_change; EXECUTE stmt_change; DEALLOCATE PREPARE stmt_change;

SET @col_login := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'counselors' AND COLUMN_NAME = 'last_login_at');
SET @sql_login := IF(@col_login = 0, 'ALTER TABLE counselors ADD COLUMN last_login_at DATETIME NULL AFTER must_change_password', 'SELECT 1');
PREPARE stmt_login FROM @sql_login; EXECUTE stmt_login; DEALLOCATE PREPARE stmt_login;

CREATE TABLE IF NOT EXISTS scans_raw (
  id BIGINT AUTO_INCREMENT,
  counselor_code VARCHAR(16) NULL,
  device_fingerprint VARCHAR(128) NULL,
  ip VARCHAR(45) NULL,
  user_agent TEXT NULL,
  ts TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_counselor_code (counselor_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS unique_counts (
  id BIGINT AUTO_INCREMENT,
  counselor_code VARCHAR(16) NULL,
  device_fingerprint VARCHAR(128) NULL,
  first_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_counselor_device (counselor_code, device_fingerprint)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS lead_submissions (
  id BIGINT AUTO_INCREMENT,
  submission_no VARCHAR(32) NULL,
  form_month VARCHAR(7) NULL,
  channel_key VARCHAR(64) NULL,
  counselor_code VARCHAR(16) NOT NULL,
  answers_json JSON NULL,
  answer_summary TEXT NULL,
  device_fingerprint VARCHAR(128) NULL,
  ip VARCHAR(45) NULL,
  user_agent TEXT NULL,
  submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_submission_no (submission_no),
  INDEX idx_lead_form_month (form_month),
  INDEX idx_lead_channel (channel_key),
  INDEX idx_lead_counselor (counselor_code),
  INDEX idx_lead_submitted_at (submitted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @lead_submission_no := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lead_submissions' AND COLUMN_NAME = 'submission_no');
SET @sql_submission_no := IF(@lead_submission_no = 0, 'ALTER TABLE lead_submissions ADD COLUMN submission_no VARCHAR(32) NULL AFTER id', 'SELECT 1');
PREPARE stmt_submission_no FROM @sql_submission_no; EXECUTE stmt_submission_no; DEALLOCATE PREPARE stmt_submission_no;

SET @lead_submission_no_index := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lead_submissions' AND INDEX_NAME = 'uniq_submission_no'
);
SET @sql_submission_no_index := IF(@lead_submission_no_index = 0, 'ALTER TABLE lead_submissions ADD UNIQUE KEY uniq_submission_no (submission_no)', 'SELECT 1');
PREPARE stmt_submission_no_index FROM @sql_submission_no_index; EXECUTE stmt_submission_no_index; DEALLOCATE PREPARE stmt_submission_no_index;

SET @lead_form_month := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lead_submissions' AND COLUMN_NAME = 'form_month');
SET @sql_form_month := IF(@lead_form_month = 0, 'ALTER TABLE lead_submissions ADD COLUMN form_month VARCHAR(7) NULL AFTER submission_no', 'SELECT 1');
PREPARE stmt_form_month FROM @sql_form_month; EXECUTE stmt_form_month; DEALLOCATE PREPARE stmt_form_month;

SET @lead_form_month_index := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lead_submissions' AND INDEX_NAME = 'idx_lead_form_month'
);
SET @sql_form_month_index := IF(@lead_form_month_index = 0, 'ALTER TABLE lead_submissions ADD INDEX idx_lead_form_month (form_month)', 'SELECT 1');
PREPARE stmt_form_month_index FROM @sql_form_month_index; EXECUTE stmt_form_month_index; DEALLOCATE PREPARE stmt_form_month_index;

SET @lead_channel_key := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lead_submissions' AND COLUMN_NAME = 'channel_key');
SET @sql_channel_key := IF(@lead_channel_key = 0, 'ALTER TABLE lead_submissions ADD COLUMN channel_key VARCHAR(64) NULL AFTER form_month', 'SELECT 1');
PREPARE stmt_channel_key FROM @sql_channel_key; EXECUTE stmt_channel_key; DEALLOCATE PREPARE stmt_channel_key;

SET @lead_channel_index := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lead_submissions' AND INDEX_NAME = 'idx_lead_channel'
);
SET @sql_channel_index := IF(@lead_channel_index = 0, 'ALTER TABLE lead_submissions ADD INDEX idx_lead_channel (channel_key)', 'SELECT 1');
PREPARE stmt_channel_index FROM @sql_channel_index; EXECUTE stmt_channel_index; DEALLOCATE PREPARE stmt_channel_index;

SET @lead_answers_json := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lead_submissions' AND COLUMN_NAME = 'answers_json');
SET @sql_answers_json := IF(@lead_answers_json = 0, 'ALTER TABLE lead_submissions ADD COLUMN answers_json JSON NULL AFTER counselor_code', 'SELECT 1');
PREPARE stmt_answers_json FROM @sql_answers_json; EXECUTE stmt_answers_json; DEALLOCATE PREPARE stmt_answers_json;

SET @lead_answer_summary := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lead_submissions' AND COLUMN_NAME = 'answer_summary');
SET @sql_answer_summary := IF(@lead_answer_summary = 0, 'ALTER TABLE lead_submissions ADD COLUMN answer_summary TEXT NULL AFTER answers_json', 'SELECT 1');
PREPARE stmt_answer_summary FROM @sql_answer_summary; EXECUTE stmt_answer_summary; DEALLOCATE PREPARE stmt_answer_summary;

CREATE TABLE IF NOT EXISTS mail_templates (
  id BIGINT AUTO_INCREMENT,
  name VARCHAR(160) NOT NULL,
  subject VARCHAR(255) NOT NULL,
  html_body MEDIUMTEXT NOT NULL,
  text_body MEDIUMTEXT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_mail_templates_active (active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS mail_campaigns (
  id BIGINT AUTO_INCREMENT,
  name VARCHAR(180) NOT NULL,
  template_id BIGINT NOT NULL,
  filters_json JSON NULL,
  created_by VARCHAR(64) NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'pending',
  total_count INT NOT NULL DEFAULT 0,
  pending_count INT NOT NULL DEFAULT 0,
  sent_count INT NOT NULL DEFAULT 0,
  failed_count INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_mail_campaigns_status (status),
  INDEX idx_mail_campaigns_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS mail_campaign_recipients (
  id BIGINT AUTO_INCREMENT,
  campaign_id BIGINT NOT NULL,
  submission_no VARCHAR(32) NULL,
  channel_key VARCHAR(64) NULL,
  counselor_code VARCHAR(16) NULL,
  recipient_email VARCHAR(255) NOT NULL,
  recipient_name VARCHAR(160) NULL,
  subject_line VARCHAR(255) NOT NULL,
  html_body MEDIUMTEXT NOT NULL,
  text_body MEDIUMTEXT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'pending',
  attempts INT NOT NULL DEFAULT 0,
  last_error TEXT NULL,
  sent_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_campaign_recipients_campaign (campaign_id),
  INDEX idx_campaign_recipients_status (status),
  INDEX idx_campaign_recipients_email (recipient_email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS mail_send_logs (
  id BIGINT AUTO_INCREMENT,
  source VARCHAR(32) NOT NULL,
  status VARCHAR(24) NOT NULL,
  recipient_email VARCHAR(255) NOT NULL,
  recipient_name VARCHAR(160) NULL,
  subject_line VARCHAR(255) NULL,
  submission_no VARCHAR(32) NULL,
  counselor_code VARCHAR(16) NULL,
  channel_key VARCHAR(64) NULL,
  campaign_id BIGINT NULL,
  campaign_recipient_id BIGINT NULL,
  html_body MEDIUMTEXT NULL,
  text_body MEDIUMTEXT NULL,
  error_message TEXT NULL,
  created_by VARCHAR(64) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_mail_send_logs_created_at (created_at),
  INDEX idx_mail_send_logs_source (source),
  INDEX idx_mail_send_logs_status (status),
  INDEX idx_mail_send_logs_email (recipient_email),
  INDEX idx_mail_send_logs_submission (submission_no),
  INDEX idx_mail_send_logs_campaign (campaign_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
