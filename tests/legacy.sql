-- The table as the README gave it before v0, with one report, to test the upgrade.
CREATE TABLE system_specs (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    os           VARCHAR(100),
    version      VARCHAR(50),
    cpu          VARCHAR(100),
    cores        INT,
    threads      INT,
    gpu          VARCHAR(100),
    vram         INT,
    ram          INT,
    owner        VARCHAR(100),
    denomination VARCHAR(100),
    device       VARCHAR(50),
    timestamp    DATETIME DEFAULT CURRENT_TIMESTAMP
);
INSERT INTO system_specs (os, version, cpu, cores, threads, gpu, vram, ram, owner, denomination, device)
VALUES ('Linux', 'Debian GNU/Linux 12', 'AMD Athlon 64', 1, 1, 'ATI Rage', NULL, 2048, 'Before', 'Old box', 'desktop');
