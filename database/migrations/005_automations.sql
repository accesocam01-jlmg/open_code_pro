SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS automations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(160) NOT NULL,
    description TEXT NULL,
    command_text TEXT NULL,
    schedule_text VARCHAR(120) NULL,
    enabled TINYINT(1) NOT NULL DEFAULT 1,
    status ENUM('idle','running','success','failed','disabled') NOT NULL DEFAULT 'idle',
    last_run_at DATETIME NULL,
    last_result TEXT NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_automations_status (status),
    KEY idx_automations_enabled (enabled),
    CONSTRAINT fk_automations_user FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE executions
    ADD COLUMN automation_id INT UNSIGNED NULL AFTER project_id,
    ADD COLUMN trigger_type VARCHAR(40) NULL AFTER agent_id,
    ADD KEY idx_executions_automation (automation_id);
