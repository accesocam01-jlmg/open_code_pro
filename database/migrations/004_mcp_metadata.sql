SET NAMES utf8mb4;
ALTER TABLE mcp_servers ADD COLUMN metadata JSON NULL AFTER headers;
