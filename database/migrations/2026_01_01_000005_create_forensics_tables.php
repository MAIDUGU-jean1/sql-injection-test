<?php

use App\Support\SqlScriptRunner;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        SqlScriptRunner::run('mysql', <<<'SQL'
            CREATE TABLE IF NOT EXISTS security_events (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id BIGINT UNSIGNED NULL,
                event_type VARCHAR(80) NOT NULL,
                severity ENUM('info', 'low', 'medium', 'high', 'critical') NOT NULL DEFAULT 'info',
                event_description TEXT NOT NULL,
                source_ip VARCHAR(45) NOT NULL,
                user_agent VARCHAR(512) NULL,
                request_path VARCHAR(255) NULL,
                request_method VARCHAR(12) NULL,
                object_type VARCHAR(60) NULL,
                object_id VARCHAR(64) NULL,
                payload_excerpt TEXT NULL,
                investigation_status ENUM('unreviewed', 'investigating', 'confirmed_incident', 'benign', 'resolved') NOT NULL DEFAULT 'unreviewed',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_se_type (event_type, created_at),
                KEY idx_se_severity (severity, created_at),
                KEY idx_se_user (user_id, created_at),
                KEY idx_se_status (investigation_status),
                CONSTRAINT fk_se_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS audit_logs (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id BIGINT UNSIGNED NULL,
                action VARCHAR(100) NOT NULL,
                entity_type VARCHAR(60) NOT NULL,
                entity_id VARCHAR(64) NULL,
                metadata_json JSON NULL,
                ip_address VARCHAR(45) NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_al_user (user_id, created_at),
                KEY idx_al_action (action, created_at),
                CONSTRAINT fk_al_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS security_incidents (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                incident_code VARCHAR(32) NOT NULL,
                title VARCHAR(180) NOT NULL,
                severity ENUM('low', 'medium', 'high', 'critical') NOT NULL DEFAULT 'medium',
                status ENUM('open', 'investigating', 'contained', 'closed') NOT NULL DEFAULT 'open',
                opened_by BIGINT UNSIGNED NULL,
                assigned_to BIGINT UNSIGNED NULL,
                summary TEXT NOT NULL,
                root_cause TEXT NULL,
                impact_assessment TEXT NULL,
                remediation TEXT NULL,
                opened_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                closed_at DATETIME NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uk_si_code (incident_code),
                KEY idx_si_status (status, severity),
                CONSTRAINT fk_si_opened FOREIGN KEY (opened_by) REFERENCES users (id) ON DELETE SET NULL,
                CONSTRAINT fk_si_assigned FOREIGN KEY (assigned_to) REFERENCES users (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS incident_evidence (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                incident_id BIGINT UNSIGNED NOT NULL,
                security_event_id BIGINT UNSIGNED NOT NULL,
                added_by BIGINT UNSIGNED NULL,
                evidence_summary VARCHAR(255) NULL,
                attached_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_ie_pair (incident_id, security_event_id),
                CONSTRAINT fk_ie_incident FOREIGN KEY (incident_id) REFERENCES security_incidents (id) ON DELETE CASCADE,
                CONSTRAINT fk_ie_event FOREIGN KEY (security_event_id) REFERENCES security_events (id) ON DELETE CASCADE,
                CONSTRAINT fk_ie_added FOREIGN KEY (added_by) REFERENCES users (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS investigation_notes (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                incident_id BIGINT UNSIGNED NOT NULL,
                author_id BIGINT UNSIGNED NULL,
                note_body TEXT NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_in_incident (incident_id, created_at),
                CONSTRAINT fk_in_incident FOREIGN KEY (incident_id) REFERENCES security_incidents (id) ON DELETE CASCADE,
                CONSTRAINT fk_in_author FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS evidence_exports (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                incident_id BIGINT UNSIGNED NULL,
                exported_by BIGINT UNSIGNED NULL,
                file_name VARCHAR(180) NOT NULL,
                file_path VARCHAR(255) NOT NULL,
                format ENUM('json', 'csv') NOT NULL DEFAULT 'json',
                sha256_hash CHAR(64) NOT NULL,
                record_count INT UNSIGNED NOT NULL DEFAULT 0,
                exported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_ee_incident (incident_id),
                CONSTRAINT fk_ee_incident FOREIGN KEY (incident_id) REFERENCES security_incidents (id) ON DELETE SET NULL,
                CONSTRAINT fk_ee_exporter FOREIGN KEY (exported_by) REFERENCES users (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS forensic_access_logs (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id BIGINT UNSIGNED NULL,
                action VARCHAR(100) NOT NULL,
                resource VARCHAR(150) NOT NULL,
                ip_address VARCHAR(45) NOT NULL,
                accessed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_fal_user (user_id, accessed_at),
                CONSTRAINT fk_fal_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        SQL);
    }

    public function down(): void
    {
        SqlScriptRunner::run('mysql', <<<'SQL'
            SET FOREIGN_KEY_CHECKS = 0;
            DROP TABLE IF EXISTS forensic_access_logs;
            DROP TABLE IF EXISTS evidence_exports;
            DROP TABLE IF EXISTS investigation_notes;
            DROP TABLE IF EXISTS incident_evidence;
            DROP TABLE IF EXISTS security_incidents;
            DROP TABLE IF EXISTS audit_logs;
            DROP TABLE IF EXISTS security_events;
            SET FOREIGN_KEY_CHECKS = 1;
        SQL);
    }
};

