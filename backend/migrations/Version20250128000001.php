<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration pour créer la table declaration_files
 */
final class Version20250128000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Création de la table declaration_files pour la validation des fichiers BCT';
    }

    public function up(Schema $schema): void
    {
        // Création de la table declaration_files
        $this->addSql('CREATE TABLE declaration_files (
            id INT AUTO_INCREMENT NOT NULL,
            bureau_id INT NOT NULL,
            uploaded_by_id INT NOT NULL,
            filename VARCHAR(255) NOT NULL,
            file_type VARCHAR(50) NOT NULL,
            file_size INT NOT NULL,
            file_path VARCHAR(255) NOT NULL,
            validation_status VARCHAR(50) NOT NULL,
            validation_errors JSON DEFAULT NULL,
            validation_warnings JSON DEFAULT NULL,
            extracted_data JSON DEFAULT NULL,
            declaration_period VARCHAR(6) NOT NULL,
            operations_count INT DEFAULT NULL,
            total_amount NUMERIC(15, 3) DEFAULT NULL,
            uploaded_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            validated_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            INDEX IDX_declaration_files_bureau_id (bureau_id),
            INDEX IDX_declaration_files_uploaded_by_id (uploaded_by_id),
            INDEX IDX_declaration_files_validation_status (validation_status),
            INDEX IDX_declaration_files_declaration_period (declaration_period),
            INDEX IDX_declaration_files_uploaded_at (uploaded_at),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Ajout des contraintes de clés étrangères
        $this->addSql('ALTER TABLE declaration_files 
            ADD CONSTRAINT FK_declaration_files_bureau_id 
            FOREIGN KEY (bureau_id) REFERENCES bureaux (id) ON DELETE CASCADE');

        $this->addSql('ALTER TABLE declaration_files 
            ADD CONSTRAINT FK_declaration_files_uploaded_by_id 
            FOREIGN KEY (uploaded_by_id) REFERENCES users (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // Suppression des contraintes de clés étrangères
        $this->addSql('ALTER TABLE declaration_files DROP FOREIGN KEY FK_declaration_files_bureau_id');
        $this->addSql('ALTER TABLE declaration_files DROP FOREIGN KEY FK_declaration_files_uploaded_by_id');
        
        // Suppression de la table
        $this->addSql('DROP TABLE declaration_files');
    }
}
