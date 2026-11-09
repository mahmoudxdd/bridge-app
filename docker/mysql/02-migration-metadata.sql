CREATE TABLE doctrine_migration_versions (
    version VARCHAR(191) NOT NULL,
    executed_at DATETIME DEFAULT NULL,
    execution_time INT DEFAULT NULL,
    PRIMARY KEY (version)
) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB;

INSERT INTO doctrine_migration_versions (version, executed_at, execution_time) VALUES
    ('DoctrineMigrations\\Version20250118000001', NOW(), 0),
    ('DoctrineMigrations\\Version20250128000001', NOW(), 0),
    ('DoctrineMigrations\\Version20250130000001', NOW(), 0),
    ('DoctrineMigrations\\Version20250829_BCT2025_Schema_Update', NOW(), 0),
    ('DoctrineMigrations\\Version20250830174149', NOW(), 0),
    ('DoctrineMigrations\\Version20250831000001', NOW(), 0),
    ('DoctrineMigrations\\Version20260715110000', NOW(), 0);
