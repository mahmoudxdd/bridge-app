<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250118000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create bureaux and users tables for authentication system';
    }

    public function up(Schema $schema): void
    {
        // Create bureaux table
        $this->addSql('CREATE TABLE bureaux (
            id INT AUTO_INCREMENT NOT NULL, 
            code VARCHAR(20) NOT NULL, 
            name VARCHAR(255) NOT NULL, 
            license_number VARCHAR(50) NOT NULL, 
            address VARCHAR(255) NOT NULL, 
            city VARCHAR(100) NOT NULL, 
            postal_code VARCHAR(20) DEFAULT NULL, 
            phone VARCHAR(20) DEFAULT NULL, 
            fax VARCHAR(20) DEFAULT NULL, 
            email VARCHAR(255) DEFAULT NULL, 
            manager_name VARCHAR(255) DEFAULT NULL, 
            manager_phone VARCHAR(20) DEFAULT NULL, 
            is_active TINYINT(1) NOT NULL, 
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', 
            license_expiry_date DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', 
            UNIQUE INDEX UNIQ_8F5A6F7777153098 (code), 
            UNIQUE INDEX UNIQ_8F5A6F77460F904B (license_number), 
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Create users table
        $this->addSql('CREATE TABLE users (
            id INT AUTO_INCREMENT NOT NULL, 
            bureau_id INT NOT NULL, 
            username VARCHAR(180) NOT NULL, 
            email VARCHAR(255) NOT NULL, 
            roles JSON NOT NULL, 
            password VARCHAR(255) NOT NULL, 
            first_name VARCHAR(255) NOT NULL, 
            last_name VARCHAR(255) NOT NULL, 
            phone VARCHAR(20) DEFAULT NULL, 
            is_active TINYINT(1) NOT NULL, 
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', 
            last_login_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', 
            UNIQUE INDEX UNIQ_1483A5E9F85E0677 (username), 
            UNIQUE INDEX UNIQ_1483A5E9E7927C74 (email), 
            INDEX IDX_1483A5E95C2B72A8 (bureau_id), 
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Add foreign key constraint
        $this->addSql('ALTER TABLE users ADD CONSTRAINT FK_1483A5E95C2B72A8 FOREIGN KEY (bureau_id) REFERENCES bureaux (id)');
    }

    public function down(Schema $schema): void
    {
        // Drop foreign key constraint
        $this->addSql('ALTER TABLE users DROP FOREIGN KEY FK_1483A5E95C2B72A8');
        
        // Drop tables
        $this->addSql('DROP TABLE users');
        $this->addSql('DROP TABLE bureaux');
    }
}
