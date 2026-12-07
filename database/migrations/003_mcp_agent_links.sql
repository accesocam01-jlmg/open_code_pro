SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS agent_mcp_servers (
    agent_id BIGINT UNSIGNED NOT NULL,
    mcp_server_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (agent_id, mcp_server_id),
    KEY idx_agent_mcp_servers_mcp (mcp_server_id),
    CONSTRAINT fk_agent_mcp_servers_agent FOREIGN KEY (agent_id) REFERENCES agents (id) ON DELETE CASCADE,
    CONSTRAINT fk_agent_mcp_servers_mcp FOREIGN KEY (mcp_server_id) REFERENCES mcp_servers (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
