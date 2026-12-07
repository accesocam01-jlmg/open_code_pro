SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS project_tasks (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    project_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    description TEXT NULL,
    status ENUM('pending','in_progress','blocked','done','cancelled') NOT NULL DEFAULT 'pending',
    priority ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
    assigned_agent_id BIGINT UNSIGNED NULL,
    due_date DATE NULL,
    created_by BIGINT UNSIGNED NULL,
    completed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_project_tasks_project (project_id),
    KEY idx_project_tasks_status (status),
    KEY idx_project_tasks_agent (assigned_agent_id),
    CONSTRAINT fk_project_tasks_project FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE CASCADE,
    CONSTRAINT fk_project_tasks_agent FOREIGN KEY (assigned_agent_id) REFERENCES agents (id) ON DELETE SET NULL,
    CONSTRAINT fk_project_tasks_user FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
