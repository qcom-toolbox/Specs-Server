-- Specs Server: table for a new installation.
-- Already have a system_specs table? Use upgrade_legacy_to_v0.sql instead.

CREATE TABLE system_specs (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    format       VARCHAR(10)  NOT NULL DEFAULT 'legacy', -- 'legacy', 'v0', or a newer one
    os           VARCHAR(100),
    version      VARCHAR(100),
    cpu          VARCHAR(255),
    cores        INT,
    threads      INT,
    gpu          VARCHAR(255),
    vram         INT,
    ram          INT,
    owner        VARCHAR(100),
    denomination VARCHAR(100),
    device       VARCHAR(50),
    details      MEDIUMTEXT NULL,                        -- JSON, everything a v0 or newer report adds
    timestamp    DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX system_specs_format (format)
) DEFAULT CHARACTER SET utf8mb4;
